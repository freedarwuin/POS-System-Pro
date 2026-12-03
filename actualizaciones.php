<?php
session_start();

if (empty($_SESSION['usuario'])) {
    header('Location: login.php');
    exit();
}

$isAdmin = strtolower(trim((string) ($_SESSION['rol'] ?? ''))) === 'admin';
if (!$isAdmin) {
    http_response_code(403);
    exit('Acceso denegado. Las actualizaciones están disponibles solo para administradores.');
}

$versionFile = __DIR__ . '/version.json';
$localData = is_file($versionFile) ? json_decode((string) file_get_contents($versionFile), true) : null;
$localVersion = is_array($localData) ? (string) ($localData['version'] ?? '0.0.0') : '0.0.0';
$stableReleases = [];
$developmentReleases = [];
$error = '';

try {
    $context = stream_context_create([
        'http' => [
            'method' => 'GET',
            'timeout' => 10,
            'header' => "User-Agent: POS-System-Pro-Updater\r\nAccept: application/vnd.github+json\r\nX-GitHub-Api-Version: 2022-11-28\r\n",
        ],
        'ssl' => ['verify_peer' => true, 'verify_peer_name' => true],
    ]);
    $response = @file_get_contents('https://api.github.com/repos/freedarwuin/POS-System-Pro/releases?per_page=100', false, $context);
    $candidate = $response !== false ? json_decode($response, true) : null;

    if (is_array($candidate)) {
        foreach ($candidate as $release) {
            if (!is_array($release) || !empty($release['draft'])) continue;
            $tag = (string) ($release['tag_name'] ?? '');
            $version = ltrim($tag, 'vV');
            if ($tag === '' || !preg_match('/^\d+(?:\.\d+){1,3}(?:[-+][A-Za-z0-9.-]+)?$/', $version)) continue;

            $item = [
                'name' => (string) ($release['name'] ?? $tag),
                'tag' => $tag,
                'version' => $version,
                'body' => (string) ($release['body'] ?? ''),
                'published_at' => (string) ($release['published_at'] ?? ''),
            ];
            $isDevelopment = !empty($release['prerelease'])
                || preg_match('/[-+](?:alpha|beta|rc|dev|development|canary|preview)(?:[.-]|$)/i', $version);
            if ($isDevelopment) $developmentReleases[] = $item;
            else $stableReleases[] = $item;
        }
    } else {
        $error = 'No fue posible consultar los releases de GitHub.';
    }
} catch (Throwable $e) {
    error_log('[actualizaciones] ' . $e->getMessage());
    $error = 'No fue posible consultar los releases de GitHub.';
}

$latestStableVersion = $stableReleases[0]['version'] ?? $localVersion;
$hasUpdate = version_compare($latestStableVersion, $localVersion, '>');
if (empty($_SESSION['pos_update_csrf'])) $_SESSION['pos_update_csrf'] = bin2hex(random_bytes(32));

function posRenderRelease(array $release, string $channel, string $localVersion, bool $isAdmin, string $csrf): void
{
    $isInstalled = version_compare($release['version'], $localVersion, '=');
    $isOlderStable = $channel === 'stable' && $isAdmin && version_compare($release['version'], $localVersion, '<');
    ?>
    <article class="release">
        <div class="release-head">
            <div><h2><?= htmlspecialchars($release['name'], ENT_QUOTES, 'UTF-8') ?></h2><div class="release-meta"><?= $release['published_at'] !== '' ? 'Publicado el ' . htmlspecialchars(date('d/m/Y H:i', strtotime($release['published_at'])), ENT_QUOTES, 'UTF-8') : '' ?><?= $isInstalled ? ' · Versión instalada' : '' ?></div></div>
            <span class="tag <?= $channel === 'development' ? 'tag-development' : '' ?>"><?= htmlspecialchars($release['tag'], ENT_QUOTES, 'UTF-8') ?> · <?= $channel === 'stable' ? 'Estable' : 'Desarrollo' ?></span>
        </div>
        <?php if ($release['body'] !== ''): ?><div class="release-body"><?= htmlspecialchars($release['body'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if ($channel === 'development'): ?>
            <?php if ($isAdmin && !$isInstalled): ?>
                <form method="post" action="instalar_version_desarrollo.php" onsubmit="return confirm('ADVERTENCIA: vas a instalar una versión de desarrollo');">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="tag" value="<?= htmlspecialchars($release['tag'], ENT_QUOTES, 'UTF-8') ?>">
                    <button type="submit" name="instalar" value="1">Instalar versión de desarrollo</button>
                </form>
            <?php endif; ?>
        <?php elseif ($isOlderStable): ?>
            <form method="post" action="instalar_version.php" onsubmit="return confirm('¿Instalar la versión estable <?= htmlspecialchars($release['tag'], ENT_QUOTES, 'UTF-8') ?>?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="tag" value="<?= htmlspecialchars($release['tag'], ENT_QUOTES, 'UTF-8') ?>">
                <button type="submit" name="instalar" value="1">Instalar esta versión estable antigua</button>
            </form>
        <?php endif; ?>
    </article>
    <?php
}
?>
<!doctype html>
<html lang="es">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Actualizaciones | POS System Pro</title></head>
<body>
<?php include_once __DIR__ . '/sidebar.php'; ?>
<main style="padding:38px 24px">
    <h1>Actualizaciones</h1>
    <?php if ($error !== ''): ?><div role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <p>Versión instalada: <strong><?= htmlspecialchars($localVersion, ENT_QUOTES, 'UTF-8') ?></strong></p>
    <p>Última versión estable: <strong><?= htmlspecialchars($latestStableVersion, ENT_QUOTES, 'UTF-8') ?></strong></p>
    <?php if ($hasUpdate): ?><a href="actualizar_sistema.php">Instalar versión estable</a><?php endif; ?>
    <h2>Estable (<?= count($stableReleases) ?>)</h2>
    <?php foreach ($stableReleases as $release): posRenderRelease($release, 'stable', $localVersion, true, (string) $_SESSION['pos_update_csrf']); endforeach; ?>
    <h2>Desarrollo (<?= count($developmentReleases) ?>)</h2>
    <?php foreach ($developmentReleases as $release): posRenderRelease($release, 'development', $localVersion, true, (string) $_SESSION['pos_update_csrf']); endforeach; ?>
</main>
</body>
</html>
