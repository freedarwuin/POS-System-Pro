<?php
/**
 * Evalúa y registra la aceptación del contrato de licencia en Supabase.
 */
require_once __DIR__ . '/validar_licencia.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(array('status' => 'error', 'message' => 'Método no permitido'));
    exit();
}

try {
    $installation = posLicenseInstallationId($conexion);
    $licenseType = posLicenseType(isset($licenciaActual) && is_array($licenciaActual) ? $licenciaActual : array());

    $profile = posSupabaseCustomerProfile($installation['installation_id']);
    $payload = json_decode((string) file_get_contents('php://input'), true);
    $contractVersion = is_array($payload) ? trim((string) ($payload['contract_version'] ?? '')) : '';

    if ($contractVersion === '') {
        throw new RuntimeException('Versión del contrato no indicada.');
    }

    $result = posSupabaseLicenseRpc('pos_accept_license_contract', array(
        'p_installation_id' => $installation['installation_id'],
        'p_contract_version' => $contractVersion,
        'p_fullname' => $profile['fullname'],
        'p_company' => $profile['company'],
        'p_license_type' => $licenseType
    ));

    if (!is_array($result) || ($result['status'] ?? '') !== 'accepted') {
        http_response_code(409);
        echo json_encode(array(
            'status' => 'error',
            'message' => 'La licencia no está activa o el contrato no pudo registrarse.'
        ));
        exit();
    }

    echo json_encode(array('status' => 'accepted'));
} catch (Throwable $e) {
    error_log('[contrato licencia] ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(array(
        'status' => 'error',
        'message' => 'No fue posible registrar la aceptación del contrato.'
    ));
}
