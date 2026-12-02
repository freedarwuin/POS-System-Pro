<?php
/**
 * Lectura del perfil del cliente asociado a una instalación en Supabase.
 * Solo expone el nombre y la empresa necesarios para personalizar el login.
 */
function posSupabaseCustomerProfile($installationId)
{
    $baseUrl = rtrim((string) getenv('SUPABASE_URL'), '/');
    $apiKey = (string) getenv('SUPABASE_PUBLISHABLE_KEY');
    if ($apiKey === '') {
        $apiKey = (string) getenv('SUPABASE_ANON_KEY');
    }

    $urlParts = $baseUrl !== '' ? parse_url($baseUrl) : false;
    if ($urlParts === false || empty($urlParts['host']) || strtolower(isset($urlParts['scheme']) ? $urlParts['scheme'] : '') !== 'https'
        || isset($urlParts['user']) || isset($urlParts['pass']) || isset($urlParts['query']) || isset($urlParts['fragment'])) {
        throw new RuntimeException('SUPABASE_URL debe ser una URL HTTPS válida.');
    }
    if ($apiKey === '' || substr($apiKey, 0, 10) === 'sb_secret_') {
        throw new RuntimeException('Configura una clave publicable de Supabase válida.');
    }

    $keyParts = explode('.', $apiKey);
    if (count($keyParts) === 3) {
        $payloadPart = strtr($keyParts[1], '-_', '+/');
        $payloadPart .= str_repeat('=', (4 - strlen($payloadPart) % 4) % 4);
        $claims = json_decode(base64_decode($payloadPart), true);
        if (is_array($claims) && isset($claims['role']) && $claims['role'] === 'service_role') {
            throw new RuntimeException('No uses la clave service_role en la aplicación PHP.');
        }
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('La extensión PHP cURL es necesaria para consultar el cliente.');
    }

    // La columna de nombre en pos_customers se llama full_name (no fullname).
    $query = http_build_query(array(
        'select' => 'company,full_name',
        'installation_id' => 'eq.' . (string) $installationId,
        'limit' => '1'
    ), '', '&', PHP_QUERY_RFC3986);
    $curl = curl_init($baseUrl . '/rest/v1/pos_customers?' . $query);
    curl_setopt_array($curl, array(
        CURLOPT_HTTPGET => true,
        CURLOPT_HTTPHEADER => array(
            'apikey: ' . $apiKey,
            'Authorization: Bearer ' . $apiKey,
            'Accept: application/json'
        ),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 3,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ));

    $response = curl_exec($curl);
    $curlError = curl_error($curl);
    $httpStatus = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($response === false) {
        throw new RuntimeException('No fue posible consultar el cliente en Supabase: ' . $curlError);
    }
    $customers = json_decode($response, true);
    if ($httpStatus < 200 || $httpStatus >= 300 || !is_array($customers)) {
        error_log('[cliente Supabase] Consulta pos_customers devolvió HTTP ' . $httpStatus . ': ' . substr((string) $response, 0, 500));
        throw new RuntimeException('No se pudo consultar el perfil del cliente en Supabase.');
    }

    $customer = isset($customers[0]) && is_array($customers[0]) ? $customers[0] : array();
    return array(
        'company' => isset($customer['company']) && is_scalar($customer['company']) ? trim((string) $customer['company']) : '',
        'fullname' => isset($customer['full_name']) && is_scalar($customer['full_name']) ? trim((string) $customer['full_name']) : ''
    );
}
?>
