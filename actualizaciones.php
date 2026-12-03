<?php
session_start();

if (empty($_SESSION['usuario'])) {
    header('Location: login.php');
    exit();
}

$versionFile = __DIR__ . '/version.json';
$localData = is_file($versionFile) ? json_decode((string) file_get_contents($versionFile), true) : null;
$localVersion = is_array($localData) ? (string) ($localData['version'] ?? '0.0.0') : '0.0.0';
$isAdmin = ($_SESSION['rol'] ?? '') === 'Admin';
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
            if (!is_array($release) || !empty($release['draft'])) {
                continue;
            }
            $tag = (string) ($release['tag_name'] ?? '');
            $version = ltrim($tag, 'vV');
            if ($tag === '' || !preg_match('/^\d+(?:\.\d+){1,3}(?:[-+][A-Za-z0-9.-]+)?$/', $version)) {
                continue;
            }
            $item = [
                'name' => (string) ($release['name'] ?? $tag),
                'tag' => $tag,
                'version' => $version,
                'body' => (string) ($release['body'] ?? ''),
                'published_at' => (string) ($release['published_at'] ?? ''),
            ];
            $isDevelopment = !empty($release['prerelease'])
                || preg_match('/[-+](?:alpha|beta|rc|dev|development|canary|preview)(?:[.-]|$)/i', $version);
            if ($isDevelopment) {
                $developmentReleases[] = $item;
            } else {
                $stableReleases[] = $item;
            }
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
if (empty($_SESSION['pos_update_csrf'])) {
    $_SESSION['pos_update_csrf'] = bin2hex(random_bytes(32));
}

function posRenderRelease(array $release, string $channel, string $localVersion, bool $isAdmin, string $csrf): void
{
    $isInstalled = version_compare($release['version'], $localVersion, '=');
    $isOlderStable = $channel === 'stable' && $isAdmin && version_compare($release['version'], $localVersion, '<');
    ?>
    <article class="release">
        <div class="release-head">
            <div>
                <h2><?= htmlspecialchars($release['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                <div class="release-meta">
                    <?php if ($release['published_at'] !== ''): ?>Publicado el <?= htmlspecialchars(date('d/m/Y H:i', strtotime($release['published_at'])), ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
                    <?php if ($isInstalled): ?> · Versión instalada<?php endif; ?>
                </div>
            </div>
            <span class="tag <?= $channel === 'development' ? 'tag-development' : '' ?>"><?= htmlspecialchars($release['tag'], ENT_QUOTES, 'UTF-8') ?> · <?= $channel === 'stable' ? 'Estable' : 'Desarrollo' ?></span>
        </div>
        <?php if ($release['body'] !== ''): ?>
            <div class="release-body"><?= htmlspecialchars($release['body'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <?php if ($channel === 'development'): ?>
            <div class="development-note">Versión de desarrollo: puede contener errores y cambios incompatibles. No se instala automáticamente.</div>
            <?php if ($isAdmin && !$isInstalled): ?>
                <form class="install-old" method="post" action="instalar_version_desarrollo.php" onsubmit="return confirm('ADVERTENCIA: vas a instalar la versión de desarrollo <?= htmlspecialchars($release['tag'], ENT_QUOTES, 'UTF-8') ?>. Puede contener errores, causar pérdida de datos o requerir cambios en la base de datos. Haz un respaldo completo antes de continuar. ¿Deseas instalarla de todos modos?');">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="tag" value="<?= htmlspecialchars($release['tag'], ENT_QUOTES, 'UTF-8') ?>">
                    <button class="button button-development" type="submit" name="instalar" value="1">Instalar versión de desarrollo de todos modos</button>
                </form>
            <?php endif; ?>
        <?php elseif ($isOlderStable): ?>
            <form class="install-old" method="post" action="instalar_version.php" onsubmit="return confirm('Vas a regresar el sistema a la versión <?= htmlspecialchars($release['tag'], ENT_QUOTES, 'UTF-8') ?>. Realiza un respaldo antes de continuar. ¿Deseas seguir?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="tag" value="<?= htmlspecialchars($release['tag'], ENT_QUOTES, 'UTF-8') ?>">
                <button class="button button-old" type="submit" name="instalar" value="1">Instalar esta versión estable antigua</button>
            </form>
        <?php endif; ?>
    </article>
    <?php
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Actualizaciones | POS System Pro</title>
    <style>
        :root{--bg:#f5f7fb;--card:#fff;--text:#1e293b;--muted:#64748b;--line:#e2e8f0;--blue:#2563eb}
        *{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font-family:Inter,Arial,sans-serif}.main{max-width:1100px;margin:0 auto;padding:38px 24px}.header{margin-bottom:24px}.header h1{margin:0;font-size:30px}.status-card{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:24px;padding:22px;border:1px solid var(--line);border-radius:16px;background:var(--card)}.status-card.update{border-color:#93c5fd;background:#eff6ff}.versions{display:flex;flex-wrap:wrap;gap:18px}.version-item span{display:block;color:var(--muted);font-size:12px;text-transform:uppercase}.version-item strong{display:block;margin-top:4px;font-size:20px}.button{display:inline-flex;min-height:44px;align-items:center;justify-content:center;padding:11px 16px;border:0;border-radius:10px;color:#fff;background:var(--blue);font-weight:800;text-decoration:none;cursor:pointer}.button-old{background:#475569}.button-development{background:#c2410c}.error{margin-bottom:24px;padding:16px;border-radius:12px;color:#991b1b;background:#fee2e2}.release-columns{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:18px}.release-column{min-width:0}.column-title{display:flex;align-items:center;justify-content:space-between;margin:0 0 12px;font-size:18px}.column-title span{color:var(--muted);font-size:13px;font-weight:500}.releases{display:grid;gap:16px}.release{padding:22px;border:1px solid var(--line);border-radius:16px;background:var(--card)}.release-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px}.release h2{margin:0;font-size:20px}.release-meta{margin-top:7px;color:var(--muted);font-size:13px}.tag{display:inline-block;padding:6px 10px;border-radius:999px;color:#166534;background:#dcfce7;font-weight:800;white-space:nowrap}.tag-development{color:#9a3412;background:#ffedd5}.release-body{margin-top:18px;line-height:1.65;color:#475569;white-space:pre-wrap;overflow-wrap:anywhere}.development-note{margin-top:14px;padding:12px;border-radius:8px;color:#9a3412;background:#fff7ed;font-size:13px;line-height:1.5}.install-old{margin-top:14px;padding-top:14px;border-top:1px solid var(--line)}.empty{text-align:center;padding:40px;color:var(--muted);border:1px dashed var(--line);border-radius:16px;background:var(--card)}@media(max-width:800px){.release-columns{grid-template-columns:1fr}.status-card,.release-head{align-items:flex-start;flex-direction:column}.main{padding:28px 14px}.header h1{font-size:24px}}
    </style>
</head>
<body>
<?php include_once __DIR__ . '/sidebar.php'; ?>
<main class="main">
    <div class="header"><h1>Actualizaciones</h1></div>
    <?php if ($error !== ''): ?><div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <section class="status-card<?= $hasUpdate ? ' update' : '' ?>">
        <div class="versions">
            <div class="version-item"><span>Versión instalada</span><strong><?= htmlspecialchars($localVersion, ENT_QUOTES, 'UTF-8') ?></strong></div>
            <div class="version-item"><span>Última versión estable</span><strong><?= htmlspecialchars($latestStableVersion, ENT_QUOTES, 'UTF-8') ?></strong></div>
        </div>
        <?php if ($hasUpdate && $isAdmin): ?><a class="button" href="actualizar_sistema.php">Instalar versión estable</a>
        <?php elseif ($hasUpdate): ?><span class="version-item"><strong>Disponible para administrador</strong></span><?php endif; ?>
    </section>
    <section class="release-columns" aria-label="Releases estables y de desarrollo">
        <div class="release-column">
            <h2 class="column-title">Estable <span><?= count($stableReleases) ?> versión(es)</span></h2>
            <div class="releases">
                <?php if (!$stableReleases): ?><div class="empty">No hay versiones estables disponibles.</div><?php endif; ?>
                <?php foreach ($stableReleases as $release): posRenderRelease($release, 'stable', $localVersion, $isAdmin, (string) $_SESSION['pos_update_csrf']); endforeach; ?>
            </div>
        </div>
        <div class="release-column">
            <h2 class="column-title">Desarrollo <span><?= count($developmentReleases) ?> versión(es)</span></h2>
            <div class="releases">
                <?php if (!$developmentReleases): ?><div class="empty">No hay versiones de desarrollo disponibles.</div><?php endif; ?>
                <?php foreach ($developmentReleases as $release): posRenderRelease($release, 'development', $localVersion, $isAdmin, (string) $_SESSION['pos_update_csrf']); endforeach; ?>
            </div>
        </div>
    </section>
</main>
</body>
</html>
