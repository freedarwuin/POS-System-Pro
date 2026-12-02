<?php
/** Registra en Supabase la aceptación del contrato de licencia vigente. */
require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/supabase/license_client.php';
require_once __DIR__ . '/supabase/license_display.php';
require_once __DIR__ . '/supabase/customer_client.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('status' => 'error', 'message' => 'Método no permitido.'));
    exit();
}

try {
    $installation = posLicenseInstallationId($conexion);
    $license = posSupabaseLicenseRpc('pos_license_status', array(
        'p_installation_id' => $installation['installation_id']
    ));
    $licenseType = posLicenseType($license);

    if (!isset($license['status']) || $license['status'] !== 'active'
        || !in_array($licenseType, array('annual', 'vip'), true)) {
        http_response_code(409);
        echo json_encode(array('status' => 'error', 'message' => 'Se requiere una licencia anual o VIP activa.'));
        exit();
    }

    $profile = posSupabaseCustomerProfile($installation['installation_id']);
    $contractVersion = '1.0';
    $result = posSupabaseLicenseRpc('pos_accept_license_contract', array(
        'p_installation_id' => $installation['installation_id'],
        'p_contract_version' => $contractVersion,
        'p_fullname' => $profile['fullname'],
        'p_company' => $profile['company'],
        'p_license_type' => $licenseType
    ));

    if (!is_array($result) || ($result['status'] ?? '') !== 'accepted') {
        http_response_code(409);
        echo json_encode(array('status' => 'error', 'message' => 'Supabase no registró la aceptación del contrato.'));
        exit();
    }

    echo json_encode(array('status' => 'accepted'));
} catch (Throwable $e) {
    error_log('[contrato licencia] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(array('status' => 'error', 'message' => 'No fue posible registrar la aceptación del contrato.'));
}
