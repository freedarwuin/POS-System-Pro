<?php
/**
 * Consulta el perfil asociado al UUID mediante la RPC segura de Supabase.
 * No consulta directamente pos_customers, para no conceder SELECT general a anon.
 */
function posSupabaseCustomerProfile($installationId)
{
    $baseUrl = rtrim((string) getenv('SUPABASE_URL'), '/');
    $apiKey = (string) getenv('SUPABASE_PUBLISHABLE_KEY');
    if ($apiKey === '') {
        $apiKey = (string) getenv('SUPABASE_ANON_KEY');
    }

    $parts = $baseUrl !== '' ? parse_url($baseUrl) : false;
    if ($parts === false || empty($parts['host']) || strtolower(isset($parts['scheme']) ? $parts['scheme'] : '') !== 'https'
        || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
        throw new RuntimeException('SUPABASE_URL debe ser una URL HTTPS válida.');
    }
    if ($apiKey === '' || strpos($apiKey, 'sb_secret_') === 0) {
        throw new RuntimeException('Configura una clave publicable de Supabase válida.');
    }

    // Rechaza explícitamente service_role cuando se usa una clave JWT antigua.
    $jwtParts = explode('.', $apiKey);
    if (count($jwtParts) === 3) {
        $jwtPayload = strtr($jwtParts[1], '-_', '+/');
        $jwtPayload .= str_repeat('=', (4 - strlen($jwtPayload) % 4) % 4);
        $claims = json_decode(base64_decode($jwtPayload), true);
        if (is_array($claims) && isset($claims['role']) && $claims['role'] === 'service_role') {
            throw new RuntimeException('No uses la clave service_role en la aplicación PHP.');
        }
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('La extensión PHP cURL es necesaria para consultar el perfil.');
    }

    $uuid = strtolower(trim((string) $installationId));
    if (!preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $uuid)) {
        throw new RuntimeException('El identificador de instalación no es un UUID válido.');
    }

    $body = json_encode(array('p_installation_id' => $uuid));
    if ($body === false) {
        throw new RuntimeException('No se pudo preparar la consulta del perfil de cliente.');
    }

    $curl = curl_init($baseUrl . '/rest/v1/rpc/pos_customer_profile');
    curl_setopt_array($curl, array(
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $body,
        CURLOPT_HTTPHEADER => array(
            'apikey: ' . $apiKey,
            'Authorization: Bearer ' . $apiKey,
            'Content-Type: application/json',
            'Accept: application/json'
        ),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 5,
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2
    ));

    $response = curl_exec($curl);
    $error = curl_error($curl);
    $status = (int) curl_getinfo($curl, CURLINFO_HTTP_CODE);
    curl_close($curl);

    if ($response === false) {
        throw new RuntimeException('No fue posible consultar el perfil en Supabase: ' . $error);
    }

    $rows = json_decode($response, true);
    if ($status < 200 || $status >= 300 || !is_array($rows)) {
        error_log('[cliente Supabase] RPC pos_customer_profile HTTP ' . $status . ': ' . substr((string) $response, 0, 500));
        throw new RuntimeException('Supabase no permitió consultar el perfil de pos_customers. Verifica la RPC pos_customer_profile y sus permisos.');
    }

    // La función RETURNS TABLE devuelve una lista; sin perfil, la lista está vacía.
    $row = isset($rows[0]) && is_array($rows[0]) ? $rows[0] : array();
    return array(
        'fullname' => isset($row['full_name']) && is_scalar($row['full_name']) ? trim((string) $row['full_name']) : '',
        'company' => isset($row['company']) && is_scalar($row['company']) ? trim((string) $row['company']) : ''
    );
}
?>
