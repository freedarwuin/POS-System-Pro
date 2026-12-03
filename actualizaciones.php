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
        $error = 'No fue posible consultar los releases de GitHub. Comprueba tu conexión e inténtalo de nuevo.';
    }
} catch (Throwable $e) {
    error_log('[actualizaciones] ' . $e->getMessage());
    $error = 'No fue posible consultar los releases de GitHub. Comprueba tu conexión e inténtalo de nuevo.';
}

$latestStableVersion = $stableReleases[0]['version'] ?? $localVersion;
$hasUpdate = version_compare($latestStableVersion, $localVersion, '>');
if (empty($_SESSION['pos_update_csrf'])) {
    $_SESSION['pos_update_csrf'] = bin2hex(random_bytes(32));
}

function posRenderRelease(array $release, string $channel, string $localVersion, string $csrf): void
{
    $isInstalled = version_compare($release['version'], $localVersion, '=');
    $isOlderStable = $channel === 'stable' && version_compare($release['version'], $localVersion, '<');
    $publishedAt = $release['published_at'] !== '' ? strtotime($release['published_at']) : false;
    ?>
    <article class="release-card<?= $isInstalled ? ' is-installed' : '' ?>">
        <div class="release-card__top">
            <div class="release-card__heading">
                <h3><?= htmlspecialchars($release['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                <span class="release-tag<?= $channel === 'development' ? ' release-tag--dev' : '' ?>">
                    <?= htmlspecialchars($release['tag'], ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>
            <?php if ($isInstalled): ?>
                <span class="installed-badge"><span aria-hidden="true">✓</span> Instalada</span>
            <?php endif; ?>
        </div>
        <?php if ($publishedAt !== false): ?>
            <p class="release-date">Publicada el <?= htmlspecialchars(date('d/m/Y H:i', $publishedAt), ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
        <?php if ($release['body'] !== ''): ?>
            <div class="release-notes"><?= htmlspecialchars($release['body'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php else: ?>
            <p class="release-notes release-notes--empty">Esta versión no incluye notas de publicación.</p>
        <?php endif; ?>
        <?php if ($channel === 'development'): ?>
            <div class="release-warning"><span aria-hidden="true">⚠</span> Versión de desarrollo: puede incluir errores o cambios incompatibles.</div>
            <?php if (!$isInstalled): ?>
                <form class="release-action" method="post" action="instalar_version_desarrollo.php" onsubmit="return confirm('Advertencia: vas a instalar una versión de desarrollo. ¿Deseas continuar?');">
                    <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="tag" value="<?= htmlspecialchars($release['tag'], ENT_QUOTES, 'UTF-8') ?>">
                    <button class="button button--development" type="submit" name="instalar" value="1">Instalar versión de desarrollo</button>
                </form>
            <?php endif; ?>
        <?php elseif ($isOlderStable): ?>
            <form class="release-action" method="post" action="instalar_version.php" onsubmit="return confirm('Vas a regresar el sistema a la versión <?= htmlspecialchars($release['tag'], ENT_QUOTES, 'UTF-8') ?>. Confirma que tienes un respaldo reciente. ¿Continuar?');">
                <input type="hidden" name="csrf" value="<?= htmlspecialchars($csrf, ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="tag" value="<?= htmlspecialchars($release['tag'], ENT_QUOTES, 'UTF-8') ?>">
                <button class="button button--secondary" type="submit" name="instalar" value="1">Volver a esta versión</button>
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
        :root {
            --update-bg: #f4f7fb;
            --update-card: #fff;
            --update-text: #172033;
            --update-muted: #64748b;
            --update-line: #e2e8f0;
            --update-blue: #2563eb;
            --update-green: #15803d;
            --update-shadow: 0 12px 32px rgba(15, 23, 42, .07);
        }
        *, *::before, *::after { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; background: var(--update-bg); color: var(--update-text); font-family: Inter, 'Segoe UI', Arial, sans-serif; }
        .updates-main { width: min(1180px, 100%); margin: 0 auto; padding: 38px 30px 60px; }
        .updates-header { display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; margin: 0 0 26px; }
        .eyebrow { margin: 0 0 7px; color: var(--update-blue); font-size: 12px; font-weight: 800; letter-spacing: .12em; text-transform: uppercase; }
        .updates-header h1 { margin: 0; font-size: clamp(28px, 4vw, 36px); letter-spacing: -.04em; }
        .updates-subtitle { max-width: 650px; margin: 9px 0 0; color: var(--update-muted); line-height: 1.6; }
        .admin-pill { flex: 0 0 auto; padding: 9px 13px; border: 1px solid #bfdbfe; border-radius: 999px; color: #1d4ed8; background: #eff6ff; font-size: 12px; font-weight: 700; }
        .notice { margin: 0 0 20px; padding: 14px 16px; border: 1px solid; border-radius: 12px; line-height: 1.5; }
        .notice--error { border-color: #fecaca; color: #991b1b; background: #fef2f2; }
        .notice--success { border-color: #bbf7d0; color: #166534; background: #f0fdf4; }
        .status-card { display: flex; align-items: center; justify-content: space-between; gap: 24px; margin-bottom: 30px; padding: 24px; border: 1px solid var(--update-line); border-radius: 18px; background: var(--update-card); box-shadow: var(--update-shadow); }
        .status-card--update { border-color: #bfdbfe; background: linear-gradient(120deg, #eff6ff, #fff 72%); }
        .status-copy h2 { margin: 0 0 6px; font-size: 18px; }
        .status-copy p { margin: 0; color: var(--update-muted); font-size: 14px; line-height: 1.5; }
        .version-pair { display: flex; flex-wrap: wrap; gap: 12px; margin-top: 16px; }
        .version-chip { min-width: 145px; padding: 10px 12px; border: 1px solid var(--update-line); border-radius: 11px; background: #fff; }
        .version-chip span { display: block; margin-bottom: 4px; color: var(--update-muted); font-size: 11px; }
        .version-chip strong { font-size: 15px; }
        .button { display: inline-flex; min-height: 44px; align-items: center; justify-content: center; gap: 8px; padding: 11px 16px; border: 0; border-radius: 10px; color: #fff; background: var(--update-blue); cursor: pointer; font: inherit; font-size: 13px; font-weight: 750; text-align: center; text-decoration: none; transition: transform .15s ease, background .15s ease, box-shadow .15s ease; }
        .button:hover { transform: translateY(-1px); background: #1d4ed8; box-shadow: 0 6px 14px rgba(37, 99, 235, .2); }
        .button--secondary { color: #334155; background: #e2e8f0; }
        .button--secondary:hover { color: #1e293b; background: #cbd5e1; box-shadow: none; }
        .button--development { background: #7c3aed; }
        .button--development:hover { background: #6d28d9; box-shadow: 0 6px 14px rgba(124, 58, 237, .2); }
        .release-section { margin-top: 34px; }
        .section-heading { display: flex; align-items: baseline; justify-content: space-between; gap: 14px; margin-bottom: 14px; }
        .section-heading h2 { margin: 0; font-size: 20px; letter-spacing: -.02em; }
        .section-count { color: var(--update-muted); font-size: 12px; }
        .release-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
        .release-card { min-width: 0; padding: 20px; border: 1px solid var(--update-line); border-radius: 16px; background: var(--update-card); box-shadow: 0 5px 18px rgba(15, 23, 42, .04); }
        .release-card.is-installed { border-color: #bbf7d0; }
        .release-card__top { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; }
        .release-card__heading { display: flex; flex-wrap: wrap; align-items: center; gap: 9px; }
        .release-card h3 { margin: 0; font-size: 16px; }
        .release-tag { display: inline-flex; padding: 5px 9px; border-radius: 999px; color: #1d4ed8; background: #eff6ff; font-size: 11px; font-weight: 800; }
        .release-tag--dev { color: #6d28d9; background: #f5f3ff; }
        .installed-badge { flex: 0 0 auto; color: var(--update-green); font-size: 11px; font-weight: 800; }
        .release-date { margin: 10px 0 0; color: var(--update-muted); font-size: 12px; }
        .release-notes { max-height: 190px; margin: 14px 0 0; overflow: auto; color: #475569; font-size: 13px; line-height: 1.6; white-space: pre-wrap; overflow-wrap: anywhere; }
        .release-notes--empty { color: #94a3b8; font-style: italic; }
        .release-warning { margin-top: 14px; padding: 10px 12px; border-radius: 9px; color: #854d0e; background: #fffbeb; font-size: 12px; line-height: 1.5; }
        .release-action { margin-top: 15px; }
        .empty-state { grid-column: 1 / -1; padding: 26px; border: 1px dashed #cbd5e1; border-radius: 14px; color: var(--update-muted); background: rgba(255,255,255,.7); text-align: center; }
        .backup-reminder { margin-top: 28px; padding: 14px 16px; border-left: 4px solid #f59e0b; border-radius: 8px; color: #713f12; background: #fffbeb; font-size: 13px; line-height: 1.55; }
        @media (max-width: 700px) {
            .updates-main { padding: 28px 16px 44px; }
            .updates-header { flex-direction: column; }
            .status-card { align-items: stretch; flex-direction: column; padding: 19px; }
            .status-card > .button { width: 100%; }
            .release-grid { grid-template-columns: 1fr; }
        }
        @media (prefers-reduced-motion: reduce) { .button { transition: none; } }
    </style>
</head>
<body>
<?php include_once __DIR__ . '/sidebar.php'; ?>
<main class="updates-main">
    <header class="updates-header">
        <div>
            <p class="eyebrow">Mantenimiento del sistema</p>
            <h1>Actualizaciones</h1>
            <p class="updates-subtitle">Consulta las versiones disponibles y revisa sus cambios antes de instalarlas.</p>
        </div>
        <span class="admin-pill">🔐 Acceso de administrador</span>
    </header>

    <?php if ($error !== ''): ?>
        <div class="notice notice--error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <section class="status-card<?= $hasUpdate ? ' status-card--update' : '' ?>" aria-label="Estado de versión">
        <div class="status-copy">
            <h2><?= $hasUpdate ? 'Hay una nueva versión estable' : 'Tu sistema está al día' ?></h2>
            <p><?= $hasUpdate ? 'Revisa las notas y elige cuándo aplicar la actualización.' : 'No hay una versión estable más reciente que la instalada.' ?></p>
            <div class="version-pair">
                <div class="version-chip"><span>Versión instalada</span><strong><?= htmlspecialchars($localVersion, ENT_QUOTES, 'UTF-8') ?></strong></div>
                <div class="version-chip"><span>Última versión estable</span><strong><?= htmlspecialchars($latestStableVersion, ENT_QUOTES, 'UTF-8') ?></strong></div>
            </div>
        </div>
        <?php if ($hasUpdate): ?>
            <a class="button" href="actualizar_sistema.php"><span aria-hidden="true">↻</span> Revisar e instalar</a>
        <?php endif; ?>
    </section>

    <section class="release-section" aria-labelledby="stable-title">
        <div class="section-heading"><h2 id="stable-title">Versiones estables</h2><span class="section-count"><?= count($stableReleases) ?> versión(es)</span></div>
        <div class="release-grid">
            <?php if (!$stableReleases): ?><div class="empty-state">No hay versiones estables disponibles.</div><?php endif; ?>
            <?php foreach ($stableReleases as $release): posRenderRelease($release, 'stable', $localVersion, (string) $_SESSION['pos_update_csrf']); endforeach; ?>
        </div>
    </section>

    <section class="release-section" aria-labelledby="development-title">
        <div class="section-heading"><h2 id="development-title">Versiones de desarrollo</h2><span class="section-count"><?= count($developmentReleases) ?> versión(es)</span></div>
        <div class="release-grid">
            <?php if (!$developmentReleases): ?><div class="empty-state">No hay versiones de desarrollo disponibles.</div><?php endif; ?>
            <?php foreach ($developmentReleases as $release): posRenderRelease($release, 'development', $localVersion, (string) $_SESSION['pos_update_csrf']); endforeach; ?>
        </div>
    </section>

    <aside class="backup-reminder"><strong>Antes de actualizar:</strong> realiza un respaldo reciente de la base de datos y de los archivos del servidor. Si hay cajeros trabajando, coordina la actualización para evitar interrumpir una venta.</aside>
</main>
</body>
</html>
