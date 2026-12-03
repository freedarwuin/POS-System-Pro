<?php
/**
 * Panel administrativo para activar o finalizar el modo de mantenimiento.
 * El estado se comparte con los módulos mediante actualizacion_estado.php.
 */
session_start();

if (empty($_SESSION['usuario']) || strtolower(trim((string) ($_SESSION['rol'] ?? ''))) !== 'admin') {
    http_response_code(empty($_SESSION['usuario']) ? 401 : 403);
    exit('Acceso denegado. Inicia sesión con una cuenta de administrador.');
}

require_once __DIR__ . '/actualizacion_estado.php';

if (empty($_SESSION['pos_maintenance_csrf'])) {
    $_SESSION['pos_maintenance_csrf'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = 'info';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string) $_SESSION['pos_maintenance_csrf'], (string) ($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('Solicitud no válida. Recarga la página e inténtalo nuevamente.');
    }

    try {
        $action = (string) ($_POST['action'] ?? '');
        if ($action === 'start') {
            $state = posUpdateMaintenanceRead();
            if (!empty($state['active'])) {
                throw new RuntimeException('El modo de mantenimiento ya está activo.');
            }
            $version = trim((string) ($_POST['target_version'] ?? ''));
            if (strlen($version) > 100) {
                throw new RuntimeException('La versión indicada es demasiado larga.');
            }
            posUpdateMaintenanceSet($version, (string) $_SESSION['usuario']);
            $message = 'Modo de mantenimiento activado. Los módulos que consultan el estado ya pueden avisar a los usuarios.';
            $messageType = 'success';
        } elseif ($action === 'clear') {
            posUpdateMaintenanceClear();
            $message = 'Modo de mantenimiento finalizado.';
            $messageType = 'success';
        } else {
            throw new RuntimeException('Acción no válida.');
        }
    } catch (Throwable $e) {
        $message = $e->getMessage();
        $messageType = 'error';
    }
}

$state = posUpdateMaintenanceRead();
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Modo de mantenimiento | POS System Pro</title>
    <style>
        *{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:20px;background:#f4f7fb;color:#1e293b;font-family:Arial,sans-serif}.card{width:min(100%,620px);padding:28px;border:1px solid #e2e8f0;border-radius:16px;background:#fff;box-shadow:0 12px 32px rgba(15,23,42,.08)}h1{margin-top:0}.muted{color:#64748b;line-height:1.55}.status{margin:18px 0;padding:14px;border-radius:10px;background:#f1f5f9}.status.active{color:#854d0e;background:#fffbeb}.status.inactive{color:#166534;background:#f0fdf4}.notice{padding:12px;border-radius:9px}.notice.success{color:#166534;background:#f0fdf4}.notice.error{color:#991b1b;background:#fef2f2}label{display:block;margin:16px 0 6px;font-weight:700}input{width:100%;padding:11px;border:1px solid #cbd5e1;border-radius:8px;font:inherit}.actions{display:flex;flex-wrap:wrap;gap:10px;margin-top:16px}button{padding:11px 15px;border:0;border-radius:8px;color:#fff;background:#b45309;font:inherit;font-weight:700;cursor:pointer}button.clear{background:#15803d}a{color:#2563eb}
    </style>
</head>
<body>
<main class="card">
    <h1>Modo de mantenimiento</h1>
    <p class="muted">Esta bandera informa que se está interviniendo el sistema. Actívala antes de una actualización o tarea de mantenimiento y desactívala al terminar.</p>
    <?php if ($message !== ''): ?>
        <div class="notice <?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <section class="status <?= !empty($state['active']) ? 'active' : 'inactive' ?>" aria-live="polite">
        <strong>Estado: <?= !empty($state['active']) ? 'ACTIVO' : 'INACTIVO' ?></strong>
        <?php if (!empty($state['active'])): ?>
            <div>Versión objetivo: <?= htmlspecialchars((string) ($state['target_version'] ?? 'No especificada'), ENT_QUOTES, 'UTF-8') ?></div>
            <div>Iniciado por: <?= htmlspecialchars((string) ($state['started_by'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></div>
            <div>Inicio (UTC): <?= htmlspecialchars((string) ($state['started_at'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></div>
            <p><?= htmlspecialchars((string) ($state['message'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </section>
    <form method="post">
        <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['pos_maintenance_csrf'], ENT_QUOTES, 'UTF-8') ?>">
        <?php if (empty($state['active'])): ?>
            <label for="target-version">Versión objetivo (opcional)</label>
            <input id="target-version" name="target_version" maxlength="100" placeholder="Ej.: 2.4.0">
            <div class="actions"><button type="submit" name="action" value="start">Activar mantenimiento</button></div>
        <?php else: ?>
            <div class="actions"><button class="clear" type="submit" name="action" value="clear">Finalizar mantenimiento</button></div>
        <?php endif; ?>
    </form>
    <p class="muted"><small>El estado se guarda en <code>.pos_update_maintenance.json</code>. No cierres el mantenimiento sin verificar que la operación terminó.</small></p>
    <a href="actualizaciones.php">Volver a actualizaciones</a>
</main>
</body>
</html>
