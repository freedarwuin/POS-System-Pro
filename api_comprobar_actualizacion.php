<?php
/**
 * Endpoint de consulta usado por el modal común de actualización.
 * Las nuevas versiones solo se presentan a administradores.
 */
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

if (empty($_SESSION['usuario'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Sesión no iniciada.']);
    exit();
}

require_once __DIR__ . '/actualizacion_estado.php';

$versionFile = __DIR__ . '/version.json';
$localData = is_file($versionFile) ? json_decode((string) file_get_contents($versionFile), true) : null;
$currentVersion = is_array($localData) ? (string) ($localData['version'] ?? '0.0.0') : '0.0.0';
$isAdmin = strtolower(trim((string) ($_SESSION['rol'] ?? ''))) === 'admin';

$result = [
    'ok' => true,
    'available' => false,
    'maintenance_active' => false,
    'current_version' => $currentVersion,
    'can_install' => $isAdmin,
    'is_admin' => $isAdmin,
];

$maintenance = posUpdateMaintenanceRead();
if (!empty($maintenance['active'])) {
    $result['maintenance_active'] = true;
    $result['target_version'] = (string) ($maintenance['target_version'] ?? '');
    $result['release_notes'] = (string) ($maintenance['message'] ?? 'Actualización en ejecución.');
}

if ($isAdmin) {
    try {
        $context = stream_context_create([
            'http' => [
                'method' => 'GET',
                'timeout' => 5,
                'header' => "User-Agent: POS-System-Pro-Updater\r\nAccept: application/vnd.github+json\r\nX-GitHub-Api-Version: 2022-11-28\r\n",
            ],
            'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
        ]);
        $response = @file_get_contents('https://api.github.com/repos/freedarwuin/POS-System-Pro/releases/latest', false, $context);
        $release = $response !== false ? json_decode($response, true) : null;

        if (is_array($release) && empty($release['draft']) && empty($release['prerelease']) && !empty($release['tag_name'])) {
            $tag = (string) $release['tag_name'];
            $version = ltrim($tag, 'vV');
            if (preg_match('/^\d+(?:\.\d+){1,3}(?:[-+][A-Za-z0-9.-]+)?$/', $version)) {
                $result['available'] = version_compare($version, $currentVersion, '>');
                $result['version'] = $version;
                $result['tag'] = $tag;
                $result['release_notes'] = (string) ($release['body'] ?? '');
            }
        }
    } catch (Throwable $e) {
        error_log('[actualizaciones] ' . $e->getMessage());
    }
}

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
