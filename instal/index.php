<?php
/**
 * Instalador web de POS System Pro.
 * Abre /instal/ en el navegador después de copiar el proyecto al servidor.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$root = dirname(__DIR__);
$installDir = __DIR__;
$lockFile = $root . DIRECTORY_SEPARATOR . '.pos-installed';
$schemaFile = $root . DIRECTORY_SEPARATOR . 'puntodeventa_instalacion.sql';
$errors = [];
$success = false;

if (empty($_SESSION['pos_instal_csrf'])) {
    $_SESSION['pos_instal_csrf'] = bin2hex(random_bytes(32));
}

function e($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function installRequirements()
{
    $issues = [];
    if (version_compare(PHP_VERSION, '7.3.0', '<')) {
        $issues[] = 'Se requiere PHP 7.3 o posterior. Versión detectada: ' . PHP_VERSION;
    }
    if (!extension_loaded('mysqli')) {
        $issues[] = 'La extensión mysqli de PHP no está habilitada.';
    }
    if (!is_file(dirname(__DIR__) . '/puntodeventa_instalacion.sql') || !is_readable(dirname(__DIR__) . '/puntodeventa_instalacion.sql')) {
        $issues[] = 'No se encuentra puntodeventa_instalacion.sql o PHP no puede leerlo.';
    }
    if (!is_writable(dirname(__DIR__))) {
        $issues[] = 'PHP necesita permiso de escritura en la carpeta raíz para crear conexion.php y el bloqueo de instalación.';
    }
    return $issues;
}

function installDatabase(mysqli $db, $databaseName, $schemaFile)
{
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $databaseName)) {
        throw new RuntimeException('El nombre de la base de datos solo puede incluir letras, números y guion bajo (máximo 64 caracteres).');
    }

    $quotedName = '`' . $databaseName . '`';
    if (!$db->query('CREATE DATABASE IF NOT EXISTS ' . $quotedName . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')) {
        throw new RuntimeException('No se pudo crear la base de datos. Verifica los permisos del usuario MySQL.');
    }
    if (!$db->select_db($databaseName)) {
        throw new RuntimeException('No se pudo seleccionar la base de datos indicada.');
    }

    $tables = $db->query('SHOW TABLES');
    if (!$tables) {
        throw new RuntimeException('No se pudo comprobar si la base de datos está vacía.');
    }
    $hasTables = $tables->num_rows > 0;
    $tables->free();
    if ($hasTables) {
        throw new RuntimeException('La base de datos ya contiene tablas. Para proteger sus datos, el instalador no modifica bases de datos existentes; elige una base vacía o nueva.');
    }

    $sql = file_get_contents($schemaFile);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('No se pudo leer el esquema SQL de instalación.');
    }

    // El esquema distribuido incluye una base con nombre fijo; la instalación
    // permite un nombre elegido por el usuario y ya seleccionó esa base arriba.
    $sql = preg_replace('/^\s*CREATE\s+DATABASE\b.*?;\s*/ims', '', $sql, 1);
    $sql = preg_replace('/^\s*USE\s+`?[^;]+;\s*/im', '', $sql);

    if (!$db->multi_query($sql)) {
        throw new RuntimeException('Falló la importación del esquema: ' . $db->error);
    }
    do {
        $result = $db->store_result();
        if ($result instanceof mysqli_result) {
            $result->free();
        }
        if (!$db->more_results()) {
            break;
        }
        if (!$db->next_result()) {
            throw new RuntimeException('Falló la importación del esquema: ' . $db->error);
        }
    } while (true);

    $db->set_charset('utf8mb4');
}

function removeInstallerFiles($installDir)
{
    // Borrar solo los archivos que pertenecen al instalador; nunca eliminar
    // archivos desconocidos que alguien pudiera guardar en esta carpeta.
    foreach (['index.php', '.htaccess', 'LEEME.md'] as $file) {
        $path = $installDir . DIRECTORY_SEPARATOR . $file;
        if (is_file($path) && !@unlink($path)) {
            return false;
        }
    }
    return @rmdir($installDir);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !is_file($lockFile)) {
    $requirements = installRequirements();
    if ($requirements) {
        $errors = $requirements;
    } elseif (!hash_equals((string) $_SESSION['pos_instal_csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $errors[] = 'La sesión del formulario venció. Recarga la página e inténtalo nuevamente.';
    } elseif (empty($_POST['confirmar_vacia'])) {
        $errors[] = 'Confirma que elegiste una base de datos nueva o vacía.';
    } else {
        $host = trim((string) ($_POST['db_host'] ?? ''));
        $portText = trim((string) ($_POST['db_port'] ?? '3306'));
        $dbUser = trim((string) ($_POST['db_user'] ?? ''));
        $dbPass = (string) ($_POST['db_pass'] ?? '');
        $dbName = trim((string) ($_POST['db_name'] ?? 'puntodeventa'));
        $adminUser = trim((string) ($_POST['admin_user'] ?? 'admin'));
        $adminName = trim((string) ($_POST['admin_name'] ?? 'Administrador'));
        $adminPass = (string) ($_POST['admin_pass'] ?? '');

        if ($host === '' || $dbUser === '') {
            $errors[] = 'Indica el servidor y el usuario de MySQL.';
        }
        if (!ctype_digit($portText) || (int) $portText < 1 || (int) $portText > 65535) {
            $errors[] = 'El puerto MySQL no es válido.';
        }
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $dbName)) {
            $errors[] = 'El nombre de la base de datos solo puede incluir letras, números y guion bajo (máximo 64 caracteres).';
        }
        if ($adminUser === '' || strlen($adminUser) > 50) {
            $errors[] = 'El usuario administrador debe tener entre 1 y 50 caracteres.';
        }
        if ($adminName === '' || strlen($adminName) > 100) {
            $errors[] = 'El nombre del administrador debe tener entre 1 y 100 caracteres.';
        }
        if (strlen($adminPass) < 12) {
            $errors[] = 'La contraseña del administrador debe tener al menos 12 caracteres.';
        }

        if (!$errors) {
            mysqli_report(MYSQLI_REPORT_OFF);
            $db = mysqli_init();
            if (!$db) {
                $errors[] = 'No se pudo inicializar mysqli.';
            } else {
                $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 8);
                if (!@$db->real_connect($host, $dbUser, $dbPass, null, (int) $portText)) {
                    $errors[] = 'No se pudo conectar con MySQL. Revisa host, puerto, usuario y contraseña.';
                } else {
                    try {
                        installDatabase($db, $dbName, $schemaFile);

                        $passwordHash = password_hash($adminPass, PASSWORD_DEFAULT);
                        $stmt = $db->prepare('INSERT INTO usuarios (username, password, nombre, rol, p_pos, p_inventario, p_facturas, p_corte, p_config, estado) VALUES (?, ?, ?, \'Admin\', 1, 1, 1, 1, 1, \'Activo\')');
                        if (!$stmt) {
                            throw new RuntimeException('No se pudo preparar la creación del usuario administrador: ' . $db->error);
                        }
                        $stmt->bind_param('sss', $adminUser, $passwordHash, $adminName);
                        if (!$stmt->execute()) {
                            throw new RuntimeException('No se pudo crear el usuario administrador: ' . $stmt->error);
                        }
                        $stmt->close();

                        $config = "<?php\n";
                        $config .= '$host = ' . var_export($host, true) . ";\n";
                        $config .= '$user = ' . var_export($dbUser, true) . ";\n";
                        $config .= '$pass = ' . var_export($dbPass, true) . ";\n";
                        $config .= '$db   = ' . var_export($dbName, true) . ";\n";
                        $config .= '$port = ' . (int) $portText . ";\n\n";
                        $config .= "mysqli_report(MYSQLI_REPORT_OFF);\n";
                        $config .= '$conexion = mysqli_connect($host, $user, $pass, $db, $port);' . "\n";
                        $config .= "if (!\$conexion) {\n    error_log('Error de conexión a la base de datos: ' . mysqli_connect_error());\n    http_response_code(500);\n    exit('No se pudo conectar con la base de datos.');\n}\n";
                        $config .= "mysqli_set_charset(\$conexion, 'utf8mb4');\n";

                        $configTmp = $root . DIRECTORY_SEPARATOR . 'conexion.php.tmp';
                        if (file_put_contents($configTmp, $config, LOCK_EX) === false || !@rename($configTmp, $root . DIRECTORY_SEPARATOR . 'conexion.php')) {
                            @unlink($configTmp);
                            throw new RuntimeException('La base de datos se creó, pero no se pudo guardar conexion.php. Revisa los permisos de la carpeta raíz.');
                        }
                        @chmod($root . DIRECTORY_SEPARATOR . 'conexion.php', 0640);
                        if (file_put_contents($lockFile, 'Instalado ' . date(DATE_ATOM) . PHP_EOL, LOCK_EX) === false) {
                            throw new RuntimeException('La instalación terminó, pero no se pudo crear el bloqueo. Retira el acceso público a /instal/ y crea manualmente el archivo .pos-installed en la raíz.');
                        }
                        @chmod($lockFile, 0640);
                        $success = true;
                        $installerRemoved = removeInstallerFiles($installDir);
                    } catch (Throwable $exception) {
                        $errors[] = $exception->getMessage();
                    }
                    $db->close();
                }
            }
        }
    }
}

$requirements = installRequirements();
$installed = is_file($lockFile);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalador | POS System Pro</title>
    <style>
        *{box-sizing:border-box}body{margin:0;padding:28px;background:#f4f6fb;color:#172033;font:15px/1.55 Arial,sans-serif}.card{width:min(100%,760px);margin:3vh auto;padding:30px;background:#fff;border:1px solid #e4e8f0;border-radius:18px;box-shadow:0 12px 40px #17203312}h1{margin:0 0 8px;font-size:1.8rem}h2{font-size:1.1rem;margin:26px 0 12px}.muted{color:#64748b}.notice{padding:14px 16px;margin:16px 0;border-radius:10px;background:#eff6ff;color:#1e3a8a}.error{background:#fef2f2;color:#991b1b}.success{background:#ecfdf5;color:#065f46}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.field{margin-bottom:14px}label{display:block;margin-bottom:6px;font-weight:700}input{width:100%;padding:11px 12px;border:1px solid #cbd5e1;border-radius:9px;font:inherit}input:focus{outline:2px solid #93c5fd;border-color:#2563eb}.check{display:flex;gap:10px;align-items:flex-start;margin:18px 0}.check input{width:auto;margin-top:5px}.button{display:inline-block;border:0;border-radius:9px;background:#d81b60;color:#fff;padding:12px 18px;font:700 1rem Arial;cursor:pointer;text-decoration:none}.button:hover{background:#be185d}.button:disabled{opacity:.55;cursor:not-allowed}ul{padding-left:22px}.small{font-size:.88rem;color:#64748b}@media(max-width:600px){body{padding:12px}.card{padding:20px}.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<main class="card">
    <h1>Instalación de POS System Pro</h1>
    <p class="muted">Asistente de instalación inicial. Antes de continuar, respalda cualquier dato importante.</p>

    <?php if ($success): ?>
        <div class="notice success"><strong>¡Instalación completada!</strong><br>Se importó el esquema, se creó el administrador y se guardó conexion.php. <?php if ($installerRemoved): ?>La carpeta <b>instal</b> se eliminó automáticamente por seguridad.<?php else: ?>No se pudo eliminar la carpeta <b>instal</b> automáticamente; elimínala manualmente antes de publicar el sitio.<?php endif; ?></div>
        <p>Ya puedes <a href="../login.php">abrir el inicio de sesión</a> con el usuario administrador que acabas de configurar.</p>
    <?php elseif ($installed): ?>
        <div class="notice success"><strong>Este sistema ya está instalado.</strong><br>El instalador está bloqueado. No elimines <code>.pos-installed</code> si la aplicación está en uso.</div>
        <p><a href="../login.php">Ir al inicio de sesión</a></p>
    <?php else: ?>
        <?php if ($errors): ?>
            <div class="notice error"><strong>No se pudo completar la instalación:</strong><ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>

        <h2>1. Requisitos del servidor</h2>
        <?php if ($requirements): ?>
            <div class="notice error"><ul><?php foreach ($requirements as $issue): ?><li><?= e($issue) ?></li><?php endforeach; ?></ul></div>
        <?php else: ?>
            <div class="notice success">PHP <?= e(PHP_VERSION) ?>, mysqli, esquema SQL y permisos de escritura: listos.</div>
        <?php endif; ?>

        <form method="post" action="">
            <input type="hidden" name="csrf" value="<?= e($_SESSION['pos_instal_csrf']) ?>">
            <h2>2. Conexión MySQL/MariaDB</h2>
            <div class="grid">
                <div class="field"><label for="db_host">Servidor</label><input id="db_host" name="db_host" required value="<?= e($_POST['db_host'] ?? 'localhost') ?>" autocomplete="off"></div>
                <div class="field"><label for="db_port">Puerto</label><input id="db_port" name="db_port" required inputmode="numeric" value="<?= e($_POST['db_port'] ?? '3306') ?>"></div>
                <div class="field"><label for="db_user">Usuario de base de datos</label><input id="db_user" name="db_user" required value="<?= e($_POST['db_user'] ?? '') ?>" autocomplete="username"></div>
                <div class="field"><label for="db_pass">Contraseña de base de datos</label><input id="db_pass" name="db_pass" type="password" value="" autocomplete="new-password"><span class="small">Puede dejarse vacía si el usuario MySQL no tiene contraseña.</span></div>
                <div class="field"><label for="db_name">Nombre de la base de datos</label><input id="db_name" name="db_name" required value="<?= e($_POST['db_name'] ?? 'puntodeventa') ?>"></div>
            </div>

            <h2>3. Cuenta del administrador</h2>
            <div class="grid">
                <div class="field"><label for="admin_user">Usuario</label><input id="admin_user" name="admin_user" required maxlength="50" value="<?= e($_POST['admin_user'] ?? 'admin') ?>" autocomplete="username"></div>
                <div class="field"><label for="admin_name">Nombre</label><input id="admin_name" name="admin_name" required maxlength="100" value="<?= e($_POST['admin_name'] ?? 'Administrador') ?>"></div>
                <div class="field"><label for="admin_pass">Contraseña (mínimo 12 caracteres)</label><input id="admin_pass" name="admin_pass" type="password" required minlength="12" autocomplete="new-password"></div>
            </div>

            <label class="check"><input type="checkbox" name="confirmar_vacia" value="1" required><span>Confirmo que la base indicada es nueva o está vacía. El instalador no se ejecuta sobre bases con tablas existentes.</span></label>
            <button class="button" type="submit" <?= $requirements ? 'disabled' : '' ?>>Probar conexión e instalar</button>
            <p class="small">El instalador crea la base si hace falta; el usuario MySQL necesita permiso CREATE DATABASE y permisos para crear tablas. La contraseña del administrador se guarda con hash seguro.</p>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
