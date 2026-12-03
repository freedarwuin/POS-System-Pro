<?php
/** Instalador manual y explícito de versiones prerelease. Solo administradores. */
session_start();

if (empty($_SESSION['usuario']) || ($_SESSION['rol'] ?? '') !== 'Admin') {
    http_response_code(403);
    exit('Acceso denegado. Inicia sesión con una cuenta de administrador.');
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['instalar'])) {
    http_response_code(405);
    exit('Método no permitido.');
}
if (!hash_equals((string) ($_SESSION['pos_update_csrf'] ?? ''), (string) ($_POST['csrf'] ?? ''))) {
    http_response_code(400);
    exit('Solicitud no válida. Recarga la página e inténtalo nuevamente.');
}

const POS_DEV_RELEASES_API = 'https://api.github.com/repos/freedarwuin/POS-System-Pro/releases/tags/';
const POS_DEV_REPO = 'freedarwuin/POS-System-Pro';

function posDevFetch(string $url, int $maxBytes): string
{
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 25,
            'follow_location' => 1,
            'max_redirects' => 3,
            'header' => "User-Agent: POS-System-Pro-Updater\r\nAccept: application/vnd.github+json\r\nX-GitHub-Api-Version: 2022-11-28\r\n",
        ],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $data = @file_get_contents($url, false, $context, 0, $maxBytes + 1);
    if ($data === false || strlen($data) > $maxBytes) {
        throw new RuntimeException('No se pudo consultar o descargar el release seleccionado.');
    }
    return $data;
}

function posDevSafePath(string $path): bool
{
    if ($path === '' || strpos($path, "\0") !== false) return false;
    $path = str_replace('\\', '/', $path);
    if (strpos($path, '/') === 0 || preg_match('/^[A-Za-z]:/', $path)) return false;
    foreach (explode('/', $path) as $part) if ($part === '..' || $part === '.') return false;
    return true;
}

function posDevSkip(string $path): bool
{
    $path = str_replace('\\', '/', $path);
    return $path === 'conexion.php' || $path === '.htaccess'
        || strpos($path, 'facturas_adjuntas/') === 0 || strpos($path, '.git/') === 0;
}

function posDevRemoveTree(string $path): void
{
    if (!is_dir($path) || is_link($path)) { @unlink($path); return; }
    foreach (scandir($path) ?: [] as $item) {
        if ($item !== '.' && $item !== '..') posDevRemoveTree($path . DIRECTORY_SEPARATOR . $item);
    }
    @rmdir($path);
}

$message = '';
$messageType = 'error';
$root = __DIR__;
$zipPath = '';
$stage = '';
$backup = '';
$zip = null;
$installed = [];
$backedUp = [];
$createdDirectories = [];

try {
    $tag = trim((string) ($_POST['tag'] ?? ''));
    if ($tag === '' || strlen($tag) > 100 || !preg_match('/^v?\d+(?:\.\d+){1,3}(?:[-+][A-Za-z0-9.-]+)$/i', $tag)) {
        throw new RuntimeException('El tag no tiene un formato de versión de desarrollo válido.');
    }

    $release = json_decode(posDevFetch(POS_DEV_RELEASES_API . rawurlencode($tag), 65536), true);
    if (!is_array($release) || !empty($release['draft']) || (string) ($release['tag_name'] ?? '') !== $tag) {
        throw new RuntimeException('No se encontró el release solicitado o todavía es un borrador.');
    }
    $version = ltrim($tag, 'vV');
    $hasDevelopmentSuffix = (bool) preg_match('/[-+](?:alpha|beta|rc|dev|development|canary|preview)(?:[.-]|$)/i', $version);
    if (empty($release['prerelease']) && !$hasDevelopmentSuffix) {
        throw new RuntimeException('El release seleccionado no está marcado como versión de desarrollo.');
    }

    $localData = is_file($root . '/version.json') ? json_decode((string) file_get_contents($root . '/version.json'), true) : null;
    $localVersion = is_array($localData) ? (string) ($localData['version'] ?? '0.0.0') : '0.0.0';
    if (version_compare($version, $localVersion, '<=')) {
        throw new RuntimeException('La versión seleccionada no es más nueva que la versión instalada.');
    }
    if (!class_exists('ZipArchive')) throw new RuntimeException('El servidor no tiene habilitada la extensión PHP ZipArchive.');

    $archiveUrl = 'https://codeload.github.com/' . POS_DEV_REPO . '/zip/refs/tags/' . rawurlencode($tag);
    $archive = posDevFetch($archiveUrl, 50 * 1024 * 1024);
    $tmp = tempnam(sys_get_temp_dir(), 'pos-dev-');
    if ($tmp === false) throw new RuntimeException('No se pudo crear un archivo temporal.');
    $zipPath = $tmp . '.zip';
    @unlink($tmp);
    if (file_put_contents($zipPath, $archive, LOCK_EX) === false) throw new RuntimeException('No se pudo guardar el paquete descargado.');
    @chmod($zipPath, 0600);

    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) throw new RuntimeException('El paquete descargado no es un ZIP válido.');
    $stage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pos-dev-stage-' . bin2hex(random_bytes(8));
    $backup = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pos-dev-backup-' . bin2hex(random_bytes(8));
    if (!mkdir($stage, 0700) || !mkdir($backup, 0700)) throw new RuntimeException('No se pudieron crear las carpetas temporales.');

    $staged = [];
    $totalBytes = 0;
    $archiveRoot = null;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entry = $zip->getNameIndex($i);
        if ($entry === false) throw new RuntimeException('El ZIP contiene una entrada ilegible.');
        $entry = str_replace('\\', '/', $entry);
        if (!posDevSafePath($entry)) throw new RuntimeException('El ZIP contiene una ruta no permitida.');
        $parts = explode('/', trim($entry, '/'));
        if (count($parts) < 2) continue;
        if ($archiveRoot === null) $archiveRoot = $parts[0];
        if ($parts[0] !== $archiveRoot) throw new RuntimeException('El ZIP tiene una estructura inesperada.');
        $relative = implode('/', array_slice($parts, 1));
        if ($relative === '' || substr($entry, -1) === '/' || posDevSkip($relative)) continue;
        $stat = $zip->statIndex($i);
        $size = (int) ($stat['size'] ?? 0);
        $totalBytes += $size;
        if ($size > 20 * 1024 * 1024 || $totalBytes > 150 * 1024 * 1024) throw new RuntimeException('El paquete excede el tamaño máximo permitido.');
        $stream = $zip->getStream($entry);
        if ($stream === false) throw new RuntimeException('No se pudo leer un archivo del paquete.');
        $destination = $stage . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $directory = dirname($destination);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) { fclose($stream); throw new RuntimeException('No se pudo preparar una carpeta temporal.'); }
        $output = fopen($destination, 'wb');
        if ($output === false) { fclose($stream); throw new RuntimeException('No se pudo preparar un archivo de instalación.'); }
        $copied = stream_copy_to_stream($stream, $output);
        fclose($stream); fclose($output);
        if ($copied === false) throw new RuntimeException('No se pudo extraer un archivo del paquete.');
        $staged[] = $relative;
    }
    $zip->close();
    $zip = null;
    @unlink($zipPath);
    $zipPath = '';
    if (!$staged) throw new RuntimeException('El paquete no contiene archivos instalables.');

    // Primero se respaldan todos los archivos existentes; se mantienen fuera del árbol público.
    foreach ($staged as $relative) {
        $target = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $cursor = $root;
        foreach (explode('/', str_replace('\\', '/', $relative)) as $part) {
            $cursor .= DIRECTORY_SEPARATOR . $part;
            if (is_link($cursor)) throw new RuntimeException('Se canceló la instalación: hay un enlace simbólico en el destino.');
        }
        if (is_file($target)) {
            $backupFile = $backup . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (!is_dir(dirname($backupFile)) && !mkdir(dirname($backupFile), 0700, true) && !is_dir(dirname($backupFile))) throw new RuntimeException('No se pudo crear el respaldo temporal.');
            if (!copy($target, $backupFile)) throw new RuntimeException('No se pudo respaldar un archivo; no se instaló ningún cambio.');
            $backedUp[$relative] = true;
        }
    }

    try {
        foreach ($staged as $relative) {
            $target = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            $directory = dirname($target);
            $missing = [];
            for ($cursor = $directory; $cursor !== $root && strpos($cursor, $root . DIRECTORY_SEPARATOR) === 0 && !is_dir($cursor); $cursor = dirname($cursor)) $missing[] = $cursor;
            if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) throw new RuntimeException('No se pudo crear una carpeta del proyecto.');
            foreach ($missing as $created) $createdDirectories[$created] = true;
            if (is_link($target) || (file_exists($target) && !is_file($target))) throw new RuntimeException('El destino de un archivo no es seguro.');
            $incoming = $stage . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            $temporary = $target . '.dev-install-' . bin2hex(random_bytes(4));
            if (!copy($incoming, $temporary) || !rename($temporary, $target)) { @unlink($temporary); throw new RuntimeException('No se pudo reemplazar ' . $relative . '.'); }
            $installed[] = $relative;
        }
    } catch (Throwable $installError) {
        foreach (array_reverse($installed) as $relative) {
            $target = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            $backupFile = $backup . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (isset($backedUp[$relative]) && is_file($backupFile)) @copy($backupFile, $target);
            else @unlink($target);
        }
        foreach (array_keys($createdDirectories) as $directory) @rmdir($directory);
        throw $installError;
    }

    $message = 'Se instaló la versión de desarrollo ' . $tag . '. Esta versión puede contener errores o requerir cambios en la base de datos. Verifica el sistema y conserva un respaldo externo.';
    $messageType = 'success';
} catch (Throwable $e) {
    error_log('[instalar_version_desarrollo] ' . $e->getMessage());
    $message = 'No se pudo instalar la versión de desarrollo: ' . $e->getMessage();
} finally {
    if ($zip instanceof ZipArchive && $zip->status === ZipArchive::ER_OPEN) $zip->close();
    if ($zipPath !== '') @unlink($zipPath);
    if ($stage !== '') posDevRemoveTree($stage);
    if ($backup !== '') posDevRemoveTree($backup);
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalar versión de desarrollo | POS System Pro</title>
    <style>*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:#f5f7fb;color:#1e293b;font-family:Arial,sans-serif}.card{width:min(100%,650px);padding:28px;border-radius:16px;background:#fff;box-shadow:0 12px 35px #0f172a18}h1{margin-top:0}.status{padding:16px;border-radius:10px;line-height:1.55}.success{color:#176b35;background:#e8f7ed}.error{color:#991b1b;background:#fee2e2}.warning{margin-top:16px;padding:14px;border-radius:10px;background:#fff7ed;color:#9a3412;line-height:1.5}.button{display:inline-block;margin-top:18px;padding:12px 16px;border-radius:9px;color:#fff;background:#2563eb;text-decoration:none;font-weight:700}</style>
</head>
<body>
<main class="card">
    <h1>Instalar versión de desarrollo</h1>
    <div class="status <?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
    <p class="warning"><strong>Importante:</strong> las versiones de desarrollo pueden ser inestables o incompatibles. Haz un respaldo externo de archivos y base de datos, y prueba el sistema antes de usarlo en producción.</p>
    <a class="button" href="actualizaciones.php">Volver a actualizaciones</a>
</main>
</body>
</html>
