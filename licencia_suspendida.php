<?php
// Pantalla específica para instalaciones cuya licencia fue suspendida.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$uuidInstalacion = '';
$mensajeVerificacion = '';
$tipoMensaje = 'info';

if (empty($_SESSION['csrf_verificar_licencia'])) {
    $_SESSION['csrf_verificar_licencia'] = bin2hex(random_bytes(32));
}

try {
    require_once __DIR__ . '/conexion.php';
    require_once __DIR__ . '/supabase/license_client.php';
    $instalacion = posLicenseInstallationId($conexion);
    $uuidInstalacion = (string) $instalacion['installation_id'];

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verificar_estado'])) {
        $token = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';
        if (!hash_equals($_SESSION['csrf_verificar_licencia'], $token)) {
            http_response_code(400);
            $mensajeVerificacion = 'La solicitud no es válida. Recargue la página e intente nuevamente.';
            $tipoMensaje = 'error';
        } else {
            $licencia = posSupabaseLicenseRpc('pos_license_status', array(
                'p_installation_id' => $uuidInstalacion
            ));
            $licencia['license_type'] = posLicenseType($licencia);
            posSyncLocalLicense($conexion, $instalacion, $licencia);

            if (isset($licencia['status']) && $licencia['status'] === 'active') {
                // index.php continúa el flujo normal: inventario si hay sesión o inicio de sesión.
                header('Location: index.php');
                exit();
            }

            if (isset($licencia['status']) && $licencia['status'] === 'suspended') {
                $mensajeVerificacion = 'La instalación todavía aparece suspendida. Cuando el proveedor la reactive, vuelva a verificar.';
            } else {
                $mensajeVerificacion = 'La licencia ya no aparece suspendida, pero no está activa. Comuníquese con el proveedor para revisar su estado.';
            }
        }
    }
} catch (Throwable $e) {
    error_log('[licencia_suspendida] No se pudo verificar el estado de la licencia: ' . $e->getMessage());
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verificar_estado'])) {
        $mensajeVerificacion = 'No se pudo consultar el servicio de licencias. Revise su conexión e intente nuevamente.';
        $tipoMensaje = 'error';
    }
}

$uuidMostrar = htmlspecialchars($uuidInstalacion, ENT_QUOTES, 'UTF-8');
$mensajeMostrar = htmlspecialchars($mensajeVerificacion, ENT_QUOTES, 'UTF-8');
$tokenMostrar = htmlspecialchars($_SESSION['csrf_verificar_licencia'], ENT_QUOTES, 'UTF-8');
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
        .icon { width: 82px; height: 82px; margin: 0 auto 22px; display: grid; place-items: center; border: 1px solid rgba(245,158,11,.4); border-radius: 24px; background: rgba(245,158,11,.12); color: var(--amber); font-size: 2rem; }
        .eyebrow { margin: 0 0 10px; color: var(--amber); font-size: .75rem; font-weight: 800; letter-spacing: .14em; text-transform: uppercase; }
        h1 { margin: 0 0 14px; font-size: clamp(1.7rem, 5vw, 2.2rem); }
        .intro { margin: 0; color: #d1d5db; line-height: 1.7; }
        .notice { margin: 26px 0; padding: 17px 18px; border: 1px solid rgba(245,158,11,.25); border-radius: 14px; background: rgba(245,158,11,.08); color: #f3f4f6; line-height: 1.6; text-align: left; }
        .notice i { margin-right: 8px; color: var(--amber); }
        .uuid-label { margin-bottom: 8px; color: var(--muted); font-size: .75rem; font-weight: 700; letter-spacing: .06em; text-align: left; }
        .uuid-row { display: flex; gap: 9px; }
        .uuid { min-width: 0; flex: 1; padding: 13px 14px; overflow-wrap: anywhere; border: 1px solid var(--line); border-radius: 11px; background: #111827; color: #fde68a; font-family: monospace; text-align: left; }
        button { min-height: 46px; padding: 0 16px; border: 0; border-radius: 11px; color: white; font-weight: 700; cursor: pointer; }
        button:focus-visible { outline: 3px solid var(--amber); outline-offset: 3px; }
        .copy { background: #374151; }
        .copy:hover { background: #4b5563; }
        .verify { width: 100%; margin-top: 16px; background: #d97706; }
        .verify:hover { background: #b45309; }
        .verify:disabled { opacity: .7; cursor: wait; }
        .help { margin: 20px 0 0; color: var(--muted); font-size: .88rem; line-height: 1.6; }
        .feedback { margin: 18px 0 0; padding: 12px; border-radius: 10px; line-height: 1.5; }
        .feedback.info { background: rgba(245,158,11,.1); color: #fde68a; }
        .feedback.error { background: rgba(239,68,68,.12); color: #fecaca; }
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

        <div class="notice"><i class="fa-solid fa-circle-info" aria-hidden="true"></i>Para revisar el motivo y solicitar la reactivación, comuníquese directamente con su proveedor. La verificación comprueba si el proveedor ya reactivó la instalación; no elimina la suspensión por sí misma.</div>

        <div class="uuid-label">UUID DE ESTA INSTALACIÓN</div>
        <div class="uuid-row">
            <div class="uuid" id="installationUuid"><?php echo $uuidMostrar !== '' ? $uuidMostrar : 'No disponible; revise la conexión a la base de datos.'; ?></div>
            <?php if ($uuidInstalacion !== ''): ?>
                <button class="copy" type="button" id="copyUuid"><i class="fa-regular fa-copy" aria-hidden="true"></i> Copiar</button>
            <?php endif; ?>
        </div>

        <form method="post" action="licencia_suspendida.php">
            <input type="hidden" name="csrf_token" value="<?php echo $tokenMostrar; ?>">
            <button class="verify" type="submit" name="verificar_estado" value="1" id="verifyButton"><i class="fa-solid fa-rotate" aria-hidden="true"></i> Verificar estado</button>
        </form>
        <?php if ($mensajeVerificacion !== ''): ?>
            <p class="feedback <?php echo $tipoMensaje === 'error' ? 'error' : 'info'; ?>" role="status"><?php echo $mensajeMostrar; ?></p>
        <?php endif; ?>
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
                } catch (error) {
                    const field = document.createElement('textarea');
                    field.value = uuid;
                    field.style.position = 'fixed';
                    field.style.opacity = '0';
                    document.body.appendChild(field);
                    field.select();
                    document.execCommand('copy');
                    document.body.removeChild(field);
                }
                feedback.textContent = 'UUID copiado. Compártalo con su proveedor de licencias.';
            });
        }

        const verifyButton = document.getElementById('verifyButton');
        verifyButton.addEventListener('click', () => {
            verifyButton.disabled = true;
            verifyButton.innerHTML = '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Verificando...';
        });
    </script>
</body>
</html>
