<?php
// Validación del periodo demo y de licencias mediante Supabase RPC.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($conexion)) {
    require_once __DIR__ . '/conexion.php';
}
require_once __DIR__ . '/supabase/license_client.php';
require_once __DIR__ . '/supabase/license_display.php';
require_once __DIR__ . '/supabase/customer_client.php';

$esSolicitudActivacion = isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['activar_licencia']);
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
            echo json_encode(array('status' => 'success', 'message' => 'Licencia anual activa hasta el ' . date('d/m/Y', strtotime($license['expires_at']))));
        } else {
            echo json_encode(array('status' => 'error', 'message' => isset($license['message']) ? $license['message'] : 'La clave no pudo ser activada.'));
        }
    } catch (Throwable $e) {
        error_log('[licencia] ' . $e->getMessage());
        http_response_code(503);
        echo json_encode(array('status' => 'error', 'message' => 'No se pudo conectar con el servicio de licencias.'));
    }
    exit();
}

$bloqueado = false;
$mensajeError = '';
$licenciaActual = null;
$perfilCliente = array('fullname' => '', 'company' => '');
$contratoLicencia = null;
$paginaActual = basename(isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '');
$esLogin = ($paginaActual === 'login.php');

try {
    $installation = posLicenseInstallationId($conexion);
    $licenciaActual = posSupabaseLicenseRpc('pos_license_status', array('p_installation_id' => $installation['installation_id']));
    $licenciaActual['license_type'] = posLicenseType($licenciaActual);
    posSyncLocalLicense($conexion, $installation, $licenciaActual);

    if ($esLogin) {
        try {
            $perfilCliente = posSupabaseCustomerProfile($installation['installation_id']);
        } catch (Throwable $e) {
            error_log('[cliente Supabase] No se pudo cargar fullname/company: ' . $e->getMessage());
        }

        $tipo = (string) $licenciaActual['license_type'];
        if (isset($licenciaActual['status']) && $licenciaActual['status'] === 'active' && in_array($tipo, array('annual', 'vip'), true)) {
            try {
                $version = '1.0';
                $aceptacion = posSupabaseLicenseRpc('pos_contract_acceptance_status', array(
                    'p_installation_id' => $installation['installation_id'],
                    'p_contract_version' => $version
                ));
                $contratoLicencia = array(
                    'show' => empty($aceptacion['accepted']),
                    'version' => $version,
                    'license_type' => $tipo,
                    'expires_at' => isset($licenciaActual['expires_at']) ? $licenciaActual['expires_at'] : ''
                );
            } catch (Throwable $e) {
                error_log('[contrato licencia] No se pudo consultar la aceptación: ' . $e->getMessage());
            }
        }
    }

    if (!isset($licenciaActual['status']) || $licenciaActual['status'] !== 'active') {
        $bloqueado = true;
        $mensajeError = (isset($licenciaActual['status']) && $licenciaActual['status'] === 'suspended')
            ? 'La licencia de esta instalación fue suspendida. Comuníquese con el proveedor.'
            : 'El periodo demo finalizó. Ingrese una licencia anual para continuar.';
    }
} catch (Throwable $e) {
    error_log('[licencia] ' . $e->getMessage());
    $bloqueado = true;
    $mensajeError = 'No se pudo verificar la licencia en línea. Revise la conexión y la configuración del servicio.';
}

$esDemoActiva = is_array($licenciaActual) && isset($licenciaActual['status'], $licenciaActual['license_type'])
    && $licenciaActual['status'] === 'active' && $licenciaActual['license_type'] === 'demo';
if ($esLogin) {
    $datosLogin = array(
        'fullname' => $perfilCliente['fullname'],
        'company' => $perfilCliente['company'],
        'demo' => $esDemoActiva,
        'remainingDays' => isset($licenciaActual['remaining_days']) ? max(0, (int) $licenciaActual['remaining_days']) : null,
        'contract' => $contratoLicencia
    );
    // Se añade después del HTML del login para no depender de una plantilla truncada.
    register_shutdown_function(function () use ($datosLogin) {
        $json = json_encode($datosLogin, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        if ($json === false) return;
        echo '<script>(function(){var d=' . $json . ';var logo=document.querySelector(".logo-text");if(d.company&&logo){var c=document.createElement("div");c.textContent=d.company;c.style.cssText="margin:-18px 0 18px;text-align:center;color:#fff;font-weight:600";logo.insertAdjacentElement("afterend",c);}if(d.demo&&logo){var n=document.createElement("div");n.textContent=(d.fullname?"¡Hola, "+d.fullname+"! ":"")+"Tu demo está activa"+(d.remainingDays===null?"":" por "+d.remainingDays+" días")+". Contacta al proveedor para adquirir una licencia.";n.style.cssText="margin:0 0 18px;padding:12px;border:1px solid #fbbf24;border-radius:12px;color:#fff7d6;text-align:center;font-size:.82rem";logo.insertAdjacentElement("afterend",n);}var t=d.contract;if(!t||!t.show)return;var m=document.createElement("div");m.id="licenseContractModal";m.setAttribute("role","dialog");m.setAttribute("aria-modal","true");m.style.cssText="position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;padding:20px;background:rgba(0,0,0,.82);backdrop-filter:blur(8px)";var box=document.createElement("section");box.style.cssText="width:min(560px,100%);max-height:90vh;overflow:auto;padding:28px;border:1px solid #374151;border-radius:20px;background:#111827;color:#fff;box-shadow:0 24px 70px #0009";var h=document.createElement("h2");h.textContent="Contrato de licencia";h.style.margin="0 0 16px";box.appendChild(h);function line(label,value){var p=document.createElement("p");p.style.margin="9px 0";var b=document.createElement("strong");b.textContent=label+": ";p.appendChild(b);p.appendChild(document.createTextNode(value||"No especificado"));box.appendChild(p);}line("Cliente",d.fullname);line("Empresa",d.company);line("Licencia",String(t.license_type||"").toUpperCase());if(t.expires_at)line("Válida hasta",new Date(t.expires_at).toLocaleDateString("es-VE"));var terms=document.createElement("p");terms.textContent="La licencia permite utilizar POS System Pro durante su vigencia e incluye actualizaciones gratuitas durante el período contratado. Al vencimiento deberá renovarse para mantener el acceso.";terms.style.cssText="margin:18px 0;color:#d1d5db;line-height:1.6";box.appendChild(terms);var cost=document.createElement("p");cost.textContent="Costo anual: consulte el monto vigente con el proveedor antes de realizar el pago.";cost.style.cssText="padding:12px;border-radius:12px;background:#e11d4822;color:#fecdd3";box.appendChild(cost);var msg=document.createElement("p");msg.setAttribute("role","status");msg.style.cssText="min-height:20px;color:#fecaca;font-size:.85rem";box.appendChild(msg);var btn=document.createElement("button");btn.type="button";btn.textContent="Aceptar contrato";btn.style.cssText="width:100%;margin-top:8px;padding:14px;border:0;border-radius:12px;background:#e11d48;color:white;font-weight:800;cursor:pointer";btn.onclick=async function(){btn.disabled=true;btn.textContent="Registrando aceptación…";msg.textContent="";try{var r=await fetch("validar_contrato.php",{method:"POST",headers:{"Content-Type":"application/json","Accept":"application/json"},body:JSON.stringify({contract_version:t.version})});var result=await r.json();if(!r.ok||result.status!=="accepted")throw new Error(result.message||"No se pudo registrar la aceptación.");m.remove();}catch(e){btn.disabled=false;btn.textContent="Aceptar contrato";msg.textContent=e.message||"No fue posible registrar la aceptación.";}};box.appendChild(btn);m.appendChild(box);document.body.appendChild(m);}());</script>';
    });
}

if ($bloqueado && $paginaActual !== 'licencia_bloqueada.php' && $paginaActual !== 'licencia_suspendida.php') {
    $destino = isset($licenciaActual['status']) && $licenciaActual['status'] === 'suspended'
        ? 'licencia_suspendida.php'
        : 'licencia_bloqueada.php?msj=' . urlencode($mensajeError);
    header('Location: ' . $destino);
    exit();
}
?>
