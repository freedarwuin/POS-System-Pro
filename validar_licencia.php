<?php
// Validación del periodo demo y de licencias anuales mediante Supabase RPC.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($conexion)) {
    require_once __DIR__ . '/conexion.php';
}
require_once __DIR__ . '/supabase/license_client.php';
require_once __DIR__ . '/supabase/license_display.php';
require_once __DIR__ . '/supabase/customer_client.php';

$esSolicitudActivacion = $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['activar_licencia']);
if ($esSolicitudActivacion) {
    header('Content-Type: application/json; charset=utf-8');
    try {
        $installation = posLicenseInstallationId($conexion);
        $key = trim((string) (isset($_POST['key_cliente']) ? $_POST['key_cliente'] : ''));
        $license = posSupabaseLicenseRpc('pos_activate_annual_license', array(
            'p_installation_id' => $installation['installation_id'],
            'p_activation_key' => $key
        ));

        if (isset($license['status']) && $license['status'] === 'active') {
            $license['license_type'] = 'annual';
            posSyncLocalLicense($conexion, $installation, $license);
            echo json_encode(array(
                'status' => 'success',
                'message' => 'Licencia anual activa hasta el ' . date('d/m/Y', strtotime($license['expires_at']))
            ));
        } else {
            echo json_encode(array(
                'status' => 'error',
                'message' => isset($license['message']) ? $license['message'] : 'La clave no pudo ser activada.'
            ));
        }
    } catch (Throwable $e) {
        error_log('[licencia] ' . $e->getMessage());
        http_response_code(503);
        echo json_encode(array(
            'status' => 'error',
            'message' => 'No se pudo conectar con el servicio de licencias. Intente nuevamente más tarde.'
        ));
    }
    exit();
}

$bloqueado = false;
$mensajeError = '';
$licenciaActual = null;
$perfilCliente = array('company' => '', 'fullname' => '');
$contratoLicencia = null;
$paginaActual = basename(isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '');
$esLogin = ($paginaActual === 'login.php');

try {
    $installation = posLicenseInstallationId($conexion);
    $licenciaActual = posSupabaseLicenseRpc('pos_license_status', array(
        'p_installation_id' => $installation['installation_id']
    ));
    $licenciaActual['license_type'] = posLicenseType($licenciaActual);
    posSyncLocalLicense($conexion, $installation, $licenciaActual);

    if ($esLogin) {
        try {
            $perfilCliente = posSupabaseCustomerProfile($installation['installation_id']);
        } catch (Throwable $e) {
            error_log('[cliente Supabase] ' . $e->getMessage());
        }

        $tipoLicencia = (string) $licenciaActual['license_type'];
        $licenciaActivaPagada = isset($licenciaActual['status'])
            && $licenciaActual['status'] === 'active'
            && in_array($tipoLicencia, array('annual', 'vip'), true);

        if ($licenciaActivaPagada) {
            try {
                $versionContrato = '1.0';
                $estadoContrato = posSupabaseLicenseRpc('pos_contract_acceptance_status', array(
                    'p_installation_id' => $installation['installation_id'],
                    'p_contract_version' => $versionContrato
                ));
                $contratoLicencia = array(
                    'show' => empty($estadoContrato['accepted']),
                    'version' => $versionContrato,
                    'license_type' => $tipoLicencia,
                    'expires_at' => isset($licenciaActual['expires_at']) ? $licenciaActual['expires_at'] : ''
                );
            } catch (Throwable $e) {
                // No ocultar la pantalla de login si el contrato aún no está configurado.
                error_log('[contrato licencia] No se pudo consultar su aceptación: ' . $e->getMessage());
            }
        }
    }

    if (!isset($licenciaActual['status']) || $licenciaActual['status'] !== 'active') {
        $bloqueado = true;
        if (isset($licenciaActual['status']) && $licenciaActual['status'] === 'suspended') {
            $mensajeError = 'La licencia de esta instalación fue suspendida. Comuníquese con el proveedor para regularizarla.';
        } else {
            $mensajeError = 'El periodo demo de 15 días finalizó. Ingrese una licencia anual para continuar utilizando el sistema.';
        }
    }
} catch (Throwable $e) {
    error_log('[licencia] ' . $e->getMessage());
    $bloqueado = true;
    $mensajeError = 'No se pudo verificar la licencia en línea. Revise la conexión a Internet y la configuración del servicio de licencias.';
}

$esDemoActiva = is_array($licenciaActual)
    && isset($licenciaActual['status'], $licenciaActual['license_type'])
    && $licenciaActual['status'] === 'active'
    && $licenciaActual['license_type'] === 'demo';

if ($esLogin) {
    $datosLogin = array(
        'company' => $perfilCliente['company'],
        'fullname' => $perfilCliente['fullname'],
        'demo' => $esDemoActiva,
        'remainingDays' => isset($licenciaActual['remaining_days']) ? max(0, (int) $licenciaActual['remaining_days']) : null,
        'contract' => $contratoLicencia
    );

    register_shutdown_function(function () use ($datosLogin) {
        $datosJson = json_encode($datosLogin, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        if ($datosJson === false) {
            return;
        }
        echo '<script>(function(){var data=' . $datosJson . ';var logo=document.querySelector(".logo-text");if(data.company&&logo){var company=document.createElement("div");company.className="company-name";company.textContent=data.company;company.style.cssText="margin:-18px 0 18px;font-size:.95rem;font-weight:600;color:#fff;text-align:center;";logo.insertAdjacentElement("afterend",company);}if(data.demo&&logo){var card=document.createElement("aside");card.setAttribute("role","status");card.style.cssText="margin:-8px 0 22px;padding:14px 16px;border:1px solid rgba(251,191,36,.42);border-radius:14px;background:rgba(120,74,0,.2);color:#fff7d6;text-align:center;line-height:1.55;font-size:.82rem;";var greeting=data.fullname?"¡Hola, "+data.fullname+"! ":"";var days=data.remainingDays===null?"":" Te quedan "+data.remainingDays+(data.remainingDays===1?" día":" días")+" de prueba.";card.textContent=greeting+"Disfruta tu periodo demo."+days+" Adquiere tu licencia para continuar usando POS System Pro. Contacta al proveedor para conocer las opciones.";logo.insertAdjacentElement("afterend",card);}if(!data.contract||!data.contract.show){return;}var overlay=document.createElement("div");overlay.id="licenseContractModal";overlay.setAttribute("role","dialog");overlay.setAttribute("aria-modal","true");overlay.setAttribute("aria-labelledby","licenseContractTitle");overlay.style.cssText="position:fixed;inset:0;z-index:10000;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(0,0,0,.82);backdrop-filter:blur(8px);";var panel=document.createElement("section");panel.style.cssText="width:min(560px,100%);max-height:90vh;overflow:auto;padding:30px;border:1px solid rgba(255,255,255,.18);border-radius:22px;background:#111827;color:#fff;box-shadow:0 24px 70px rgba(0,0,0,.55);";var title=document.createElement("h2");title.id="licenseContractTitle";title.textContent="Contrato de licencia";title.style.cssText="margin:0 0 18px;font-size:1.4rem;";panel.appendChild(title);function addLine(label,value){var p=document.createElement("p");var strong=document.createElement("strong");strong.textContent=label+": ";p.appendChild(strong);p.appendChild(document.createTextNode(value||"No especificado"));p.style.cssText="margin:10px 0;color:#e5e7eb;";panel.appendChild(p);}addLine("Cliente",data.fullname);addLine("Empresa",data.company);addLine("Licencia",String(data.contract.license_type||"").toUpperCase());if(data.contract.expires_at){addLine("Válida hasta",new Date(data.contract.expires_at).toLocaleDateString("es-VE"));}var terms=document.createElement("p");terms.textContent="La licencia permite utilizar POS System Pro durante su vigencia. Incluye actualizaciones gratuitas durante el período contratado. Al vencimiento, deberá renovarse para mantener el acceso.";terms.style.cssText="margin:18px 0;color:#d1d5db;line-height:1.7;";panel.appendChild(terms);var cost=document.createElement("p");cost.textContent="Costo anual: consulte el monto vigente con el proveedor antes de realizar el pago.";cost.style.cssText="padding:13px;border-radius:12px;background:rgba(225,29,72,.14);color:#fecdd3;line-height:1.5;";panel.appendChild(cost);var feedback=document.createElement("p");feedback.setAttribute("role","status");feedback.style.cssText="min-height:20px;margin-top:12px;color:#fecaca;font-size:.85rem;";panel.appendChild(feedback);var button=document.createElement("button");button.type="button";button.textContent="Aceptar contrato";button.style.cssText="width:100%;margin-top:10px;padding:15px;border:0;border-radius:13px;background:#e11d48;color:#fff;font-weight:800;cursor:pointer;";button.addEventListener("click",async function(){button.disabled=true;button.textContent="Registrando aceptación…";feedback.textContent="";try{var response=await fetch("validar_contrato.php",{method:"POST",headers:{"Content-Type":"application/json","Accept":"application/json"},body:JSON.stringify({contract_version:data.contract.version})});var result=await response.json();if(!response.ok||result.status!=="accepted"){throw new Error(result.message||"No fue posible registrar la aceptación.");}overlay.remove();}catch(error){button.disabled=false;button.textContent="Aceptar contrato";feedback.textContent=error.message||"No fue posible registrar la aceptación. Intente nuevamente.";}});panel.appendChild(button);overlay.appendChild(panel);document.body.appendChild(overlay);}());</script>';
    });
}

if ($bloqueado && $paginaActual !== 'licencia_bloqueada.php' && $paginaActual !== 'licencia_suspendida.php') {
    $paginaBloqueo = isset($licenciaActual['status']) && $licenciaActual['status'] === 'suspended'
        ? 'licencia_suspendida.php'
        : 'licencia_bloqueada.php?msj=' . urlencode($mensajeError);
    header('Location: ' . $paginaBloqueo);
    exit();
}
?>
