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
$releases = [];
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
    $response = @file_get_contents(
        'https://api.github.com/repos/freedarwuin/POS-System-Pro/releases?per_page=100',
        false,
        $context
    );
    $candidate = $response !== false ? json_decode($response, true) : null;
    if (is_array($candidate)) {
        foreach ($candidate as $release) {
            if (!is_array($release) || !empty($release['draft']) || !empty($release['prerelease'])) {
                continue;
            }
            $tag = (string) ($release['tag_name'] ?? '');
            $version = ltrim($tag, 'vV');
            if ($tag !== '' && preg_match('/^\d+(?:\.\d+){1,3}(?:[-+][A-Za-z0-9.-]+)?$/', $version)) {
                $releases[] = [
                    'name' => (string) ($release['name'] ?? $tag),
                    'tag' => $tag,
                    'version' => $version,
                    'body' => (string) ($release['body'] ?? ''),
                    'url' => (string) ($release['html_url'] ?? 'https://github.com/freedarwuin/POS-System-Pro/releases'),
                    'published_at' => (string) ($release['published_at'] ?? ''),
                    'assets' => is_array($release['assets'] ?? null) ? $release['assets'] : [],
                ];
            }
        }
    } else {
        $error = 'No fue posible consultar los releases de GitHub.';
    }
} catch (Throwable $e) {
    error_log('[actualizaciones] ' . $e->getMessage());
    $error = 'No fue posible consultar los releases de GitHub.';
}

$latestVersion = $releases[0]['version'] ?? $localVersion;
$hasUpdate = version_compare($latestVersion, $localVersion, '>');
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Actualizaciones | POS System Pro</title>
    <style>
        :root{--bg:#f5f7fb;--card:#fff;--text:#1e293b;--muted:#64748b;--line:#e2e8f0;--blue:#2563eb;--green:#15803d}
        *{box-sizing:border-box}body{margin:0;background:var(--bg);color:var(--text);font-family:Inter,Arial,sans-serif}body.pos-sidebar-layout{min-height:100vh}.main{max-width:1100px;margin:0 auto;padding:38px 24px}.header{display:flex;align-items:center;justify-content:space-between;gap:16px;margin-bottom:24px}.header h1{margin:0;font-size:30px}.release-page-link{color:var(--blue);font-weight:700;text-decoration:none}.status-card{display:flex;align-items:center;justify-content:space-between;gap:20px;margin-bottom:24px;padding:22px;border:1px solid var(--line);border-radius:16px;background:var(--card);box-shadow:0 10px 30px rgba(15,23,42,.06)}.status-card.update{border-color:#93c5fd;background:#eff6ff}.versions{display:flex;flex-wrap:wrap;gap:18px}.version-item span{display:block;color:var(--muted);font-size:12px;text-transform:uppercase}.version-item strong{display:block;margin-top:4px;font-size:20px}.button{display:inline-flex;min-height:44px;align-items:center;justify-content:center;padding:11px 16px;border:0;border-radius:10px;color:#fff;background:var(--blue);font-weight:800;text-decoration:none}.button.secondary{color:#334155;background:#e2e8f0}.error{margin-bottom:24px;padding:16px;border-radius:12px;color:#991b1b;background:#fee2e2}.releases{display:grid;gap:16px}.release{padding:22px;border:1px solid var(--line);border-radius:16px;background:var(--card)}.release-head{display:flex;align-items:flex-start;justify-content:space-between;gap:16px}.release h2{margin:0;font-size:20px}.release-meta{margin-top:7px;color:var(--muted);font-size:13px}.tag{display:inline-block;padding:6px 10px;border-radius:999px;color:#1d4ed8;background:#dbeafe;font-weight:800}.release-body{margin-top:18px;line-height:1.65;color:#475569;white-space:pre-wrap;overflow-wrap:anywhere}.release-actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}.assets{display:flex;flex-wrap:wrap;gap:8px;margin-top:14px}.asset{padding:7px 9px;border:1px solid var(--line);border-radius:8px;color:#334155;background:#f8fafc;font-size:12px;text-decoration:none}.empty{text-align:center;padding:40px;color:var(--muted)}@media(max-width:700px){.header,.status-card,.release-head{align-items:flex-start;flex-direction:column}.main{padding:28px 14px}.header h1{font-size:24px}}
    </style>
</head>
<body>
<?php include_once __DIR__ . '/sidebar.php'; ?>
<main class="main">
    <div class="header">
        <h1>Actualizaciones</h1>
        <a class="release-page-link" href="https://github.com/freedarwuin/POS-System-Pro/releases" target="_blank" rel="noopener noreferrer">Ver en GitHub ↗</a>
    </div>

    <?php if ($error !== ''): ?>
        <div class="error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <section class="status-card<?= $hasUpdate ? ' update' : '' ?>">
        <div class="versions">
            <div class="version-item"><span>Versión instalada</span><strong><?= htmlspecialchars($localVersion, ENT_QUOTES, 'UTF-8') ?></strong></div>
            <div class="version-item"><span>Última versión</span><strong><?= htmlspecialchars($latestVersion, ENT_QUOTES, 'UTF-8') ?></strong></div>
        </div>
        <?php if ($hasUpdate && $isAdmin): ?>
            <a class="button" href="actualizar_sistema.php">Instalar actualización</a>
        <?php elseif ($hasUpdate): ?>
            <span class="version-item"><strong>Disponible para administrador</strong></span>
        <?php endif; ?>
    </section>

    <section class="releases" aria-label="Historial de releases">
        <?php if (!$releases): ?>
            <div class="empty">No hay releases disponibles para mostrar.</div>
        <?php endif; ?>
        <?php foreach ($releases as $index => $release): ?>
            <article class="release">
                <div class="release-head">
                    <div>
                        <h2><?= htmlspecialchars($release['name'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <div class="release-meta">
                            <?php if ($release['published_at'] !== ''): ?>
                                Publicado el <?= htmlspecialchars(date('d/m/Y H:i', strtotime($release['published_at'])), ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                            <?php if ($index === 0): ?> · Último release estable<?php endif; ?>
                        </div>
                    </div>
                    <span class="tag"><?= htmlspecialchars($release['tag'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>

                <?php if ($release['body'] !== ''): ?>
                    <div class="release-body"><?= htmlspecialchars($release['body'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>

                <?php if (!empty($release['assets'])): ?>
                    <div class="assets" aria-label="Archivos adjuntos">
                        <?php foreach ($release['assets'] as $asset): ?>
                            <?php if (!is_array($asset) || empty($asset['browser_download_url'])) continue; ?>
                            <a class="asset" href="<?= htmlspecialchars((string) $asset['browser_download_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">
                                <?= htmlspecialchars((string) ($asset['name'] ?? 'Descargar archivo'), ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <div class="release-actions">
                    <a class="button secondary" href="<?= htmlspecialchars($release['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Abrir release</a>
                </div>
            </article>
        <?php endforeach; ?>
    </section>
</main>
</body>
</html>
