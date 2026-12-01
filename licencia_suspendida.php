<?php
// Pantalla específica para instalaciones cuya licencia fue suspendida.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$uuidInstalacion = '';
try {
    require_once __DIR__ . '/conexion.php';
    require_once __DIR__ . '/supabase/license_client.php';
    $instalacion = posLicenseInstallationId($conexion);
    $uuidInstalacion = (string) $instalacion['installation_id'];
} catch (Throwable $e) {
    error_log('[licencia_suspendida] No se pudo obtener el UUID de instalación: ' . $e->getMessage());
}

$uuidMostrar = htmlspecialchars($uuidInstalacion, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Instalación suspendida | POS System Pro</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root { color-scheme: dark; --bg: #111827; --card: #1f2937; --line: #374151; --text: #f9fafb; --muted: #9ca3af; --amber: #f59e0b; }
        * { box-sizing: border-box; }
        body { min-height: 100vh; margin: 0; padding: 24px; display: grid; place-items: center; background: radial-gradient(ellipse at top, #3b2b16 0, #111827 55%); color: var(--text); font-family: Inter, sans-serif; }
        .card { width: min(100%, 560px); padding: 42px; border: 1px solid var(--line); border-radius: 24px; background: rgba(31, 41, 55, .96); box-shadow: 0 24px 80px rgba(0,0,0,.4); text-align: center; }
        .icon { width: 82px; height: 82px; margin: 0 auto 22px; display: grid; place-items: center; border: 1px solid rgba(245,158,11,.4); border-radius: 24px; background: rgba(245,158,11,.12); color: var(--amber); font-size: 34px; }
        .eyebrow { margin: 0 0 10px; color: var(--amber); font-size: .75rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
        h1 { margin: 0 0 14px; font-size: clamp(1.7rem, 5vw, 2.2rem); }
        .intro { margin: 0; color: #d1d5db; line-height: 1.7; }
        .notice { margin: 26px 0; padding: 17px 18px; border: 1px solid rgba(245,158,11,.25); border-radius: 14px; background: rgba(245,158,11,.08); color: #f3f4f6; line-height: 1.6; text-align: left; }
        .notice i { margin-right: 8px; color: var(--amber); }
        .uuid-label { margin-bottom: 8px; color: var(--muted); font-size: .75rem; font-weight: 700; letter-spacing: .06em; text-align: left; }
        .uuid-row { display: flex; gap: 9px; }
        .uuid { min-width: 0; flex: 1; padding: 13px 14px; overflow-wrap: anywhere; border: 1px solid var(--line); border-radius: 11px; background: #111827; color: #fde68a; font-family: monospace; font-size: .9rem; text-align: left; }
        .copy { padding: 0 16px; border: 0; border-radius: 11px; background: #374151; color: white; font-weight: 700; cursor: pointer; }
        .copy:hover { background: #4b5563; }
        .copy:focus-visible { outline: 3px solid var(--amber); outline-offset: 3px; }
        .help { margin: 20px 0 0; color: var(--muted); font-size: .88rem; line-height: 1.6; }
        .footer { margin-top: 30px; color: #6b7280; font-size: .78rem; }
        @media (max-width: 480px) { .card { padding: 30px 22px; } .uuid-row { flex-direction: column; } .copy { min-height: 44px; } }
    </style>
</head>
<body>
    <main class="card">
        <div class="icon" aria-hidden="true"><i class="fa-solid fa-pause"></i></div>
        <p class="eyebrow">Estado de la cuenta</p>
        <h1>Instalación suspendida</h1>
        <p class="intro">El acceso al sistema POS está temporalmente suspendido por el proveedor de licencias.</p>

        <div class="notice"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>Para revisar el motivo y solicitar la reactivación, comuníquese directamente con su proveedor. Esta suspensión no se puede resolver ingresando una clave desde esta pantalla.</div>

        <div class="uuid-label">UUID DE ESTA INSTALACIÓN</div>
        <div class="uuid-row">
            <div class="uuid" id="installationUuid"><?php echo $uuidMostrar !== '' ? $uuidMostrar : 'No disponible; revise la conexión a la base de datos.'; ?></div>
            <?php if ($uuidInstalacion !== ''): ?>
                <button class="copy" type="button" id="copyUuid"><i class="fa-regular fa-copy" aria-hidden="true"></i> Copiar</button>
            <?php endif; ?>
        </div>
        <p class="help" id="copyFeedback" aria-live="polite">Al contactar al proveedor, comparta este UUID para que pueda identificar la instalación.</p>
        <div class="footer">POS System Pro © <?php echo date('Y'); ?> — Todos los derechos reservados</div>
    </main>
    <script>
        const copyButton = document.getElementById('copyUuid');
        if (copyButton) {
            copyButton.addEventListener('click', async () => {
                const uuid = document.getElementById('installationUuid').textContent.trim();
                const feedback = document.getElementById('copyFeedback');
                try {
                    await navigator.clipboard.writeText(uuid);
                    feedback.textContent = 'UUID copiado. Compártalo con su proveedor de licencias.';
                } catch (error) {
                    const field = document.createElement('textarea');
                    field.value = uuid;
                    field.style.position = 'fixed';
                    field.style.opacity = '0';
                    document.body.appendChild(field);
                    field.select();
                    document.execCommand('copy');
                    document.body.removeChild(field);
                    feedback.textContent = 'UUID copiado. Compártalo con su proveedor de licencias.';
                }
            });
        }
    </script>
</body>
</html>
