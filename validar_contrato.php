<?php
/** Endpoint del acuerdo: registra aceptación de la licencia activa en Supabase. */
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/supabase/license_client.php';
require_once __DIR__ . '/supabase/license_display.php';
require_once __DIR__ . '/supabase/customer_client.php';
header('Content-Type: application/json; charset=utf-8');

if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('status' => 'error', 'message' => 'Método no permitido.'));
    exit();
}

try {
    $body = json_decode((string) file_get_contents('php://input'), true);
    $version = is_array($body) ? trim((string) (isset($body['contract_version']) ? $body['contract_version'] : '')) : '';
    if ($version !== '1.0') {
        http_response_code(400);
        echo json_encode(array('status' => 'error', 'message' => 'Versión del contrato inválida.'));
        exit();
    }
    $installation = posLicenseInstallationId($conexion);
    $license = posSupabaseLicenseRpc('pos_license_status', array('p_installation_id' => $installation['installation_id']));
    $type = posLicenseType($license);
    if (!isset($license['status']) || $license['status'] !== 'active' || !in_array($type, array('annual', 'vip'), true)) {
        http_response_code(409);
        echo json_encode(array('status' => 'error', 'message' => 'La instalación no tiene una licencia anual o VIP activa.'));
        exit();
    }
    $profile = posSupabaseCustomerProfile($installation['installation_id']);
    $result = posSupabaseLicenseRpc('pos_accept_license_contract', array(
        'p_installation_id' => $installation['installation_id'],
        'p_contract_version' => $version,
        'p_fullname' => $profile['fullname'],
        'p_company' => $profile['company'],
        'p_license_type' => $type
    ));
    if (!is_array($result) || !isset($result['status']) || $result['status'] !== 'accepted') {
        http_response_code(409);
        echo json_encode(array('status' => 'error', 'message' => 'Supabase no confirmó la aceptación del contrato.'));
        exit();
    }
    echo json_encode(array('status' => 'accepted'));
} catch (Throwable $e) {
    error_log('[contrato licencia] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(array('status' => 'error', 'message' => 'No se pudo registrar en Supabase: ' . $e->getMessage()));
}
