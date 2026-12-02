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
$paginaActual = basename(isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '');
$esLogin = ($paginaActual === 'login.php');

try {
    $installation = posLicenseInstallationId($conexion);
    $licenciaActual = posSupabaseLicenseRpc('pos_license_status', array(
        'p_installation_id' => $installation['installation_id']
    ));
    $licenciaActual['license_type'] = posLicenseType($licenciaActual);
    posSyncLocalLicense($conexion, $installation, $licenciaActual);

    // La consulta del perfil es opcional; su fallo no debe afectar el acceso al POS.
    if ($esLogin) {
        try {
            $perfilCliente = posSupabaseCustomerProfile($installation['installation_id']);
        } catch (Throwable $e) {
            error_log('[cliente Supabase] ' . $e->getMessage());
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

// Personaliza la pantalla de login y muestra la invitación solo durante una demo activa.
$esDemoActiva = is_array($licenciaActual)
    && isset($licenciaActual['status'], $licenciaActual['license_type'])
    && $licenciaActual['status'] === 'active'
    && $licenciaActual['license_type'] === 'demo';
if ($esLogin && ($perfilCliente['company'] !== '' || $perfilCliente['fullname'] !== '' || $esDemoActiva)) {
    $datosLogin = array(
        'company' => $perfilCliente['company'],
        'fullname' => $perfilCliente['fullname'],
        'demo' => $esDemoActiva,
        'remainingDays' => isset($licenciaActual['remaining_days']) ? max(0, (int) $licenciaActual['remaining_days']) : null
    );
    register_shutdown_function(function () use ($datosLogin) {
        $datosJson = json_encode($datosLogin, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        if ($datosJson === false) {
            return;
        }
        echo '<script>(function(){var data=' . $datosJson . ';var logo=document.querySelector(".logo-text");if(!logo){return;}var anchor=logo;if(data.company){var company=document.createElement("div");company.className="company-name";company.textContent=data.company;company.style.cssText="margin:-18px 0 18px;font-size:.95rem;font-weight:600;color:#fff;text-align:center;";anchor.insertAdjacentElement("afterend",company);anchor=company;}if(data.demo){var card=document.createElement("aside");card.className="demo-purchase-invitation";card.setAttribute("role","status");card.style.cssText="margin:-8px 0 22px;padding:14px 16px;border:1px solid rgba(251,191,36,.42);border-radius:14px;background:rgba(120,74,0,.2);color:#fff7d6;text-align:center;line-height:1.55;font-size:.82rem;";var greeting=data.fullname?"¡Hola, "+data.fullname+"! ":"";var days=data.remainingDays===null?"":" Te quedan "+data.remainingDays+(data.remainingDays===1?" día":" días")+" de prueba.";card.textContent=greeting+"Disfruta tu periodo demo."+days+" Adquiere tu licencia para continuar usando POS System Pro. Contacta al proveedor para conocer las opciones.";anchor.insertAdjacentElement("afterend",card);}}());</script>';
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
