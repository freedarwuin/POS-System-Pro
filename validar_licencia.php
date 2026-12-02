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
$empresaCliente = '';

try {
    $installation = posLicenseInstallationId($conexion);
    $licenciaActual = posSupabaseLicenseRpc('pos_license_status', array(
        'p_installation_id' => $installation['installation_id']
    ));
    $licenciaActual['license_type'] = posLicenseType($licenciaActual);
    posSyncLocalLicense($conexion, $installation, $licenciaActual);

    // La consulta del nombre es opcional: un problema de lectura de pos_customers
    // no debe impedir que el usuario inicie sesión.
    if (basename(isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '') === 'login.php') {
        try {
            $empresaCliente = posSupabaseCustomerCompany($installation['installation_id']);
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

// Inserta el dato en la vista actual de login sin interferir con el HTML ni
// el diseño existente de login.php.
if ($empresaCliente !== '' && basename(isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '') === 'login.php') {
    register_shutdown_function(function () use ($empresaCliente) {
        $empresaJson = json_encode($empresaCliente, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
        if ($empresaJson === false) {
            return;
        }
        echo '<script>(function(){var logo=document.querySelector(".logo-text");if(!logo){return;}var label=document.createElement("div");label.className="company-name";label.setAttribute("aria-label","Empresa");label.textContent=' . $empresaJson . ';label.style.cssText="margin:-18px 0 22px;font-size:.95rem;font-weight:600;color:#fff;text-align:center;";logo.insertAdjacentElement("afterend",label);}());</script>';
    });
}

$paginaActual = basename(isset($_SERVER['PHP_SELF']) ? $_SERVER['PHP_SELF'] : '');
if ($bloqueado && $paginaActual !== 'licencia_bloqueada.php' && $paginaActual !== 'licencia_suspendida.php') {
    $paginaBloqueo = isset($licenciaActual['status']) && $licenciaActual['status'] === 'suspended'
        ? 'licencia_suspendida.php'
        : 'licencia_bloqueada.php?msj=' . urlencode($mensajeError);
    header('Location: ' . $paginaBloqueo);
    exit();
}
?>
