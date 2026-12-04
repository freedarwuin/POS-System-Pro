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
require_once __DIR__ . '/supabase/license_offline.php';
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
            posOfflineSave($conexion, $installation, $license);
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
$paginaActual = basename(isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '');
$esLogin = ($paginaActual === 'login.php');
$modoOffline = false;

try {
    $installation = posLicenseInstallationId($conexion);
    $licenciaActual = posSupabaseLicenseRpc('pos_license_status', array('p_installation_id' => $installation['installation_id']));
    $licenciaActual['license_type'] = posLicenseType($licenciaActual);
    posSyncLocalLicense($conexion, $installation, $licenciaActual);

    if (isset($licenciaActual['status']) && $licenciaActual['status'] === 'active') {
        posOfflineSave($conexion, $installation, $licenciaActual);
    } else {
        posOfflineClear($conexion);
    }

    if ($esLogin) {
        try {
            $perfilCliente = posSupabaseCustomerProfile($installation['installation_id']);
        } catch (Throwable $e) {
            error_log('[cliente Supabase] No se pudo cargar fullname/company: ' . $e->getMessage());
        }
    }

    if (!isset($licenciaActual['status']) || $licenciaActual['status'] !== 'active') {
        $bloqueado = true;
        $mensajeError = (isset($licenciaActual['status']) && $licenciaActual['status'] === 'suspended')
            ? 'La licencia de esta instalación fue suspendida. Comuníquese con el proveedor.'
            : 'El periodo demo finalizó. Ingrese una licencia anual para continuar.';
    }
} catch (Throwable $e) {
    error_log('[licencia] No se pudo validar en línea: ' . $e->getMessage());

    try {
        $installation = isset($installation) ? $installation : posLicenseInstallationId($conexion);
        $offlineLicense = posOfflineRead($conexion, $installation);
        if (is_array($offlineLicense)) {
            $licenciaActual = $offlineLicense;
            $modoOffline = true;
            $bloqueado = false;
        } else {
            $bloqueado = true;
            $mensajeError = 'No se pudo verificar la licencia en línea y no existe una caché offline vigente para esta instalación.';
        }
    } catch (Throwable $offlineError) {
        error_log('[licencia] Caché offline inválida: ' . $offlineError->getMessage());
        $bloqueado = true;
        $mensajeError = 'No se pudo verificar la licencia en línea ni validar una autorización offline guardada.';
    }
}

$esDemoActiva = is_array($licenciaActual) && isset($licenciaActual['status'], $licenciaActual['license_type'])
    && $licenciaActual['status'] === 'active' && $licenciaActual['license_type'] === 'demo';

if ($esLogin) {
    $datosLogin = array(
        'fullname' => $perfilCliente['fullname'],
        'company' => $perfilCliente['company'],
        'demo' => $esDemoActiva,
        'remainingDays' => isset($licenciaActual['remaining_days']) ? max(0, (int) $licenciaActual['remaining_days']) : null,
        'offline' => $modoOffline
    );

    register_shutdown_function(function () use ($datosLogin) {
        $json = json_encode($datosLogin, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        if ($json === false) {
            return;
        }
        echo '<script>(function(){var d=' . $json . ';var logo=document.querySelector(".logo-text");if(d.company&&logo){var c=document.createElement("div");c.textContent="Empresa: "+d.company;c.style.cssText="margin-top:8px;font-size:.72rem;color:#94a3b8";logo.insertAdjacentElement("afterend",c);}var logoText=document.querySelector(".logo-text");if(d.fullname&&logoText){logoText.title=d.fullname;}})();</script>';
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
