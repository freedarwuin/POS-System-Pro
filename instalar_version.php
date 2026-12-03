<?php
/**
 * Instalador de una versión estable anterior publicada como GitHub Release.
 * Conserva la configuración local y los archivos de datos del sistema.
 */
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

const POS_ROLLBACK_API_URL = 'https://api.github.com/repos/freedarwuin/POS-System-Pro/releases?per_page=100';
const POS_ROLLBACK_REPO = 'freedarwuin/POS-System-Pro';

function posRollbackFetch(string $url, int $maxBytes): string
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

function posRollbackSafePath(string $path): bool
{
    if ($path === '' || strpos($path, "\0") !== false) {
        return false;
    }
    $path = str_replace('\\', '/', $path);
    if (strpos($path, '/') === 0 || preg_match('/^[A-Za-z]:/', $path)) {
        return false;
    }
    foreach (explode('/', $path) as $part) {
        if ($part === '..' || $part === '.') {
            return false;
        }
    }
    return true;
}

function posRollbackSkip(string $path): bool
{
    $path = str_replace('\\', '/', $path);
    return $path === 'conexion.php'
        || $path === '.htaccess'
        || strpos($path, 'facturas_adjuntas/') === 0
        || strpos($path, '.git/') === 0;
}

function posRollbackRemoveTree(string $path): void
{
    if (!is_dir($path) || is_link($path)) {
        @unlink($path);
        return;
    }
    foreach (scandir($path) ?: [] as $item) {
        if ($item !== '.' && $item !== '..') {
            posRollbackRemoveTree($path . DIRECTORY_SEPARATOR . $item);
        }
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
$createdDirectories = [];
$installedFiles = [];
$backedUpFiles = [];

try {
    $selectedTag = trim((string) ($_POST['tag'] ?? ''));
    if ($selectedTag === '' || strlen($selectedTag) > 100) {
        throw new RuntimeException('La versión seleccionada no es válida.');
    }

    $releaseList = json_decode(posRollbackFetch(POS_ROLLBACK_API_URL, 2 * 1024 * 1024), true);
    if (!is_array($releaseList)) {
        throw new RuntimeException('La respuesta de GitHub no tiene un formato válido.');
    }
    $selectedRelease = null;
    foreach ($releaseList as $release) {
        if (!is_array($release) || !empty($release['draft']) || !empty($release['prerelease'])) {
            continue;
        }
        if ((string) ($release['tag_name'] ?? '') === $selectedTag) {
            $version = ltrim($selectedTag, 'vV');
            if (!preg_match('/^\d+(?:\.\d+){1,3}(?:[-+][A-Za-z0-9.-]+)?$/', $version)) {
                break;
            }
            $selectedRelease = ['version' => $version];
            break;
        }
    }
    if ($selectedRelease === null) {
        throw new RuntimeException('La versión seleccionada no existe o no es un release estable válido.');
    }

    $localData = is_file($root . '/version.json') ? json_decode((string) file_get_contents($root . '/version.json'), true) : null;
    $localVersion = is_array($localData) ? (string) ($localData['version'] ?? '0.0.0') : '0.0.0';
    if (version_compare($selectedRelease['version'], $localVersion, '>=')) {
        throw new RuntimeException('Esta opción solo permite instalar una versión anterior a la instalada.');
    }
    if (!class_exists('ZipArchive')) {
        throw new RuntimeException('El servidor no tiene habilitada la extensión PHP ZipArchive.');
    }

    $archiveUrl = 'https://codeload.github.com/' . POS_ROLLBACK_REPO . '/zip/refs/tags/' . rawurlencode($selectedTag);
    $archiveBytes = posRollbackFetch($archiveUrl, 50 * 1024 * 1024);
    $tempBase = tempnam(sys_get_temp_dir(), 'pos-rollback-');
    if ($tempBase === false) {
        throw new RuntimeException('No se pudo crear un archivo temporal.');
    }
    $zipPath = $tempBase . '.zip';
    @unlink($tempBase);
    if (file_put_contents($zipPath, $archiveBytes, LOCK_EX) === false) {
        throw new RuntimeException('No se pudo guardar el paquete descargado.');
    }
    @chmod($zipPath, 0600);

    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        throw new RuntimeException('El paquete descargado no es un ZIP válido.');
    }
    $stage = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pos-stage-' . bin2hex(random_bytes(8));
    $backup = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'pos-backup-' . bin2hex(random_bytes(8));
    if (!mkdir($stage, 0700) || !mkdir($backup, 0700)) {
        throw new RuntimeException('No se pudieron crear las carpetas temporales.');
    }

    $stagedFiles = [];
    $totalBytes = 0;
    $archiveRoot = null;
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $entry = $zip->getNameIndex($i);
        if ($entry === false) {
            throw new RuntimeException('El ZIP contiene una entrada ilegible.');
        }
        $entry = str_replace('\\', '/', $entry);
        if (!posRollbackSafePath($entry)) {
            throw new RuntimeException('El ZIP contiene una ruta no permitida.');
        }
        $parts = explode('/', trim($entry, '/'));
        if (count($parts) < 2) {
            continue;
        }
        if ($archiveRoot === null) {
            $archiveRoot = $parts[0];
        }
        if ($parts[0] !== $archiveRoot) {
            throw new RuntimeException('El ZIP tiene una estructura inesperada.');
        }
        $relative = implode('/', array_slice($parts, 1));
        if ($relative === '' || substr($entry, -1) === '/' || posRollbackSkip($relative)) {
            continue;
        }
        $stat = $zip->statIndex($i);
        $size = (int) ($stat['size'] ?? 0);
        $totalBytes += $size;
        if ($size > 20 * 1024 * 1024 || $totalBytes > 150 * 1024 * 1024) {
            throw new RuntimeException('El paquete excede el tamaño máximo permitido.');
        }
        $stream = $zip->getStream($entry);
        if ($stream === false) {
            throw new RuntimeException('No se pudo leer un archivo del paquete.');
        }
        $destination = $stage . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        $directory = dirname($destination);
        if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
            fclose($stream);
            throw new RuntimeException('No se pudo preparar una carpeta temporal.');
        }
        $output = fopen($destination, 'wb');
        if ($output === false) {
            fclose($stream);
            throw new RuntimeException('No se pudo preparar un archivo de instalación.');
        }
        if (stream_copy_to_stream($stream, $output) === false) {
            fclose($stream);
            fclose($output);
            throw new RuntimeException('No se pudo extraer un archivo del paquete.');
        }
        fclose($stream);
        fclose($output);
        $stagedFiles[] = $relative;
    }
    $zip->close();
    $zip = null;
    @unlink($zipPath);
    $zipPath = '';
    if (!$stagedFiles) {
        throw new RuntimeException('El paquete no contiene archivos instalables.');
    }

    // Respaldar todos los destinos antes de modificar cualquier archivo.
    foreach ($stagedFiles as $relative) {
        $target = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
        if (is_link($target)) {
            throw new RuntimeException('Se canceló la instalación: hay un enlace simbólico en el destino.');
        }
        if (is_file($target)) {
            $backupFile = $backup . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (!is_dir(dirname($backupFile)) && !mkdir(dirname($backupFile), 0700, true) && !is_dir(dirname($backupFile))) {
                throw new RuntimeException('No se pudo crear el respaldo temporal.');
            }
            if (!copy($target, $backupFile)) {
                throw new RuntimeException('No se pudo respaldar un archivo; no se instaló ningún cambio.');
            }
            $backedUpFiles[$relative] = true;
        }
    }

    try {
        foreach ($stagedFiles as $relative) {
            $target = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            $directory = dirname($target);
            $missing = [];
            for ($cursor = $directory; $cursor !== $root && strpos($cursor, $root . DIRECTORY_SEPARATOR) === 0 && !is_dir($cursor); $cursor = dirname($cursor)) {
                $missing[] = $cursor;
            }
            if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
                throw new RuntimeException('No se pudo crear una carpeta del proyecto.');
            }
            foreach ($missing as $created) {
                $createdDirectories[$created] = true;
            }
            if (is_link($target) || (file_exists($target) && !is_file($target))) {
                throw new RuntimeException('El destino de un archivo no es seguro.');
            }
            $incoming = $stage . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            $temporaryTarget = $target . '.rollback-' . bin2hex(random_bytes(4));
            if (!copy($incoming, $temporaryTarget) || !rename($temporaryTarget, $target)) {
                @unlink($temporaryTarget);
                throw new RuntimeException('No se pudo reemplazar ' . $relative . '.');
            }
            $installedFiles[] = $relative;
        }
    } catch (Throwable $installError) {
        foreach (array_reverse($installedFiles) as $relative) {
            $target = $root . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            $backupFile = $backup . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relative);
            if (isset($backedUpFiles[$relative]) && is_file($backupFile)) {
                @copy($backupFile, $target);
            } else {
                @unlink($target);
            }
        }
        foreach (array_keys($createdDirectories) as $directory) {
            @rmdir($directory);
        }
        throw $installError;
    }

    $message = 'Se instaló la versión ' . $selectedTag . ' correctamente. Se conservaron conexion.php, .htaccess y los datos de facturas_adjuntas. Realiza una comprobación del sistema y la base de datos.';
    $messageType = 'success';
} catch (Throwable $e) {
    error_log('[instalar_version] ' . $e->getMessage());
    $message = 'No se pudo instalar la versión seleccionada: ' . $e->getMessage();
} finally {
    if ($zip instanceof ZipArchive && $zip->status === ZipArchive::ER_OPEN) {
        $zip->close();
    }
    if ($zipPath !== '') {
        @unlink($zipPath);
    }
    if ($stage !== '') {
        posRollbackRemoveTree($stage);
    }
    if ($backup !== '') {
        posRollbackRemoveTree($backup);
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalar versión | POS System Pro</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:#f5f7fb;color:#1e293b;font-family:Arial,sans-serif}.card{width:min(100%,650px);padding:28px;border-radius:16px;background:#fff;box-shadow:0 12px 35px #0f172a18}h1{margin-top:0}.status{padding:16px;border-radius:10px;line-height:1.55}.success{color:#176b35;background:#e8f7ed}.error{color:#991b1b;background:#fee2e2}.button{display:inline-block;margin-top:18px;padding:12px 16px;border-radius:9px;color:#fff;background:#2563eb;text-decoration:none;font-weight:700}.muted{color:#64748b;line-height:1.5}
    </style>
</head>
<body>
<main class="card">
    <h1>Instalar versión anterior</h1>
    <div class="status <?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
    <p class="muted">Verifica el funcionamiento del sistema y la compatibilidad con la base de datos. Se recomienda conservar un respaldo externo.</p>
    <a class="button" href="actualizaciones.php">Volver a actualizaciones</a>
</main>
</body>
</html>
