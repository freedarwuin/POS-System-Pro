<?php
/**
 * Instalador web inicial de POS System Pro.
 * Acceso: /instal/ — solo importa el esquema cuando la BD elegida está vacía.
 */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$root = dirname(__DIR__);
$installDir = __DIR__;
$schemaFile = $root . DIRECTORY_SEPARATOR . 'puntodeventa_instalacion.sql';
$lockFile = $root . DIRECTORY_SEPARATOR . '.pos-installed';
$busyFile = $root . DIRECTORY_SEPARATOR . '.pos-installing';
$errors = [];
$success = false;
$installerRemoved = false;

if (empty($_SESSION['pos_instal_csrf'])) {
    $_SESSION['pos_instal_csrf'] = bin2hex(random_bytes(32));
}

function installEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function installRequirements($root, $schemaFile)
{
    $issues = [];
    if (version_compare(PHP_VERSION, '7.3.0', '<')) {
        $issues[] = 'Se requiere PHP 7.3 o posterior. Versión detectada: ' . PHP_VERSION;
    }
    if (!extension_loaded('mysqli')) {
        $issues[] = 'La extensión mysqli de PHP no está habilitada.';
    }
    if (!is_file($schemaFile) || !is_readable($schemaFile)) {
        $issues[] = 'No se encuentra puntodeventa_instalacion.sql o PHP no puede leerlo.';
    }
    if (!is_writable($root)) {
        $issues[] = 'PHP necesita permiso de escritura en la raíz para guardar conexion.php y el bloqueo de instalación.';
    }
    return $issues;
}

function installDatabase(mysqli $db, $databaseName, $schemaFile)
{
    if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $databaseName)) {
        throw new RuntimeException('El nombre de la base de datos solo puede incluir letras, números y guion bajo (máximo 64 caracteres).');
    }

    // No ejecutar CREATE DATABASE contra una existente: el usuario MySQL puede
    // tener únicamente permisos limitados sobre una base vacía ya creada.
    $stmt = $db->prepare('SELECT SCHEMA_NAME FROM INFORMATION_SCHEMA.SCHEMATA WHERE SCHEMA_NAME = ?');
    if (!$stmt) {
        throw new RuntimeException('No se pudo comprobar la base de datos: ' . $db->error);
    }
    $stmt->bind_param('s', $databaseName);
    if (!$stmt->execute()) {
        throw new RuntimeException('No se pudo comprobar la base de datos: ' . $stmt->error);
    }
    $stmt->store_result();
    $databaseExists = $stmt->num_rows > 0;
    $stmt->close();

    if (!$databaseExists) {
        $quotedName = '`' . $databaseName . '`';
        if (!$db->query('CREATE DATABASE ' . $quotedName . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')) {
            throw new RuntimeException('No se pudo crear la base de datos. Verifica los permisos del usuario MySQL.');
        }
    }
    if (!$db->select_db($databaseName)) {
        throw new RuntimeException('No se pudo seleccionar la base de datos indicada.');
    }

    $tables = $db->query('SHOW TABLES');
    if (!$tables) {
        throw new RuntimeException('No se pudo comprobar si la base de datos está vacía: ' . $db->error);
    }
    $hasTables = $tables->num_rows > 0;
    $tables->free();
    if ($hasTables) {
        throw new RuntimeException('La base de datos ya contiene tablas. Para proteger los datos, el instalador no importa el esquema sobre bases existentes; elige una base nueva o vacía.');
    }

    $sql = file_get_contents($schemaFile);
    if ($sql === false || trim($sql) === '') {
        throw new RuntimeException('No se pudo leer el esquema SQL de instalación.');
    }

    // El dump del proyecto selecciona una base fija. La conexión ya seleccionó
    // la base elegida en el formulario, así que se eliminan ambas instrucciones.
    $sql = preg_replace('/^\s*CREATE\s+DATABASE\b[^;]*;\s*/im', '', $sql);
    $sql = preg_replace('/^\s*USE\s+`?[^;`]+`?\s*;\s*/im', '', $sql);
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

function removeInstaller($installDir)
{
    // Solo se elimina este instalador; nunca se borran archivos desconocidos.
    $files = ['index.php', 'LEEME.md', '.htaccess'];
    foreach ($files as $file) {
        $path = $installDir . DIRECTORY_SEPARATOR . $file;
        if (is_file($path) && !@unlink($path)) {
            return false;
        }
    }
    return @rmdir($installDir);
}

$installed = is_file($lockFile);
$requirements = installRequirements($root, $schemaFile);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$installed) {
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
            // Exclusión mutua: evita que dos envíos simultáneos importen el esquema.
            $installHandle = @fopen($busyFile, 'x');
            if ($installHandle === false) {
                $errors[] = 'Ya hay una instalación en curso. Espera a que termine y vuelve a cargar la página.';
            } else {
                fclose($installHandle);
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
                            // Revalidar el marcador después de adquirir el bloqueo.
                            if (is_file($lockFile)) {
                                throw new RuntimeException('Este sistema ya está instalado. No se ejecutó el instalador.');
                            }
                            installDatabase($db, $dbName, $schemaFile);

                            $passwordHash = password_hash($adminPass, PASSWORD_DEFAULT);
                            $stmt = $db->prepare("INSERT INTO usuarios (username, password, nombre, rol, p_pos, p_inventario, p_facturas, p_corte, p_config, estado) VALUES (?, ?, ?, 'Admin', 1, 1, 1, 1, 1, 'Activo')");
                            if (!$stmt) {
                                throw new RuntimeException('No se pudo preparar la creación del administrador: ' . $db->error);
                            }
                            $stmt->bind_param('sss', $adminUser, $passwordHash, $adminName);
                            if (!$stmt->execute()) {
                                throw new RuntimeException('No se pudo crear el administrador: ' . $stmt->error);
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

                            // El repositorio incluye una conexion.php de ejemplo;
                            // se reemplaza únicamente después de instalar la BD.
                            if (file_put_contents($root . DIRECTORY_SEPARATOR . 'conexion.php', $config, LOCK_EX) === false) {
                                throw new RuntimeException('La base de datos se creó, pero no se pudo guardar conexion.php. Revisa los permisos de la carpeta raíz.');
                            }
                            @chmod($root . DIRECTORY_SEPARATOR . 'conexion.php', 0640);
                            if (file_put_contents($lockFile, 'Instalado ' . date(DATE_ATOM) . PHP_EOL, LOCK_EX) === false) {
                                throw new RuntimeException('La instalación terminó, pero no se pudo crear .pos-installed. Crea ese archivo en la raíz y retira el acceso público a /instal/.');
                            }
                            @chmod($lockFile, 0640);
                            $success = true;
                            $installerRemoved = removeInstaller($installDir);
                        } catch (Throwable $exception) {
                            $errors[] = $exception->getMessage();
                        }
                    }
                    $db->close();
                }
                @unlink($busyFile);
            }
        }
    }
}

$installed = $installed || is_file($lockFile);
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalación | POS System Pro</title>
    <style>
        *{box-sizing:border-box}body{margin:0;padding:24px;background:#f1f5f9;color:#172033;font:15px/1.55 Arial,sans-serif}.card{width:min(100%,760px);margin:3vh auto;padding:30px;background:#fff;border:1px solid #dbe3ee;border-radius:16px;box-shadow:0 12px 40px #0f172a18}h1{margin-top:0;color:#be123c}h2{margin:24px 0 12px;font-size:19px}.muted,.small{color:#64748b}.small{font-size:13px}.notice{padding:14px 16px;margin:16px 0;border-radius:10px}.success{background:#ecfdf5;color:#065f46}.error{background:#fef2f2;color:#991b1b}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.field label{display:block;font-weight:bold;margin-bottom:6px}.field input{width:100%;padding:11px;border:1px solid #cbd5e1;border-radius:8px;font:inherit}.field input:focus{outline:2px solid #fda4af;border-color:#e11d48}.check{display:flex;gap:10px;margin:20px 0;align-items:flex-start}.button{border:0;border-radius:9px;padding:13px 20px;background:#e11d48;color:white;font-weight:bold;font-size:15px;cursor:pointer}.button:disabled{opacity:.5;cursor:not-allowed}a{color:#be123c}@media(max-width:600px){body{padding:12px}.card{padding:20px}.grid{grid-template-columns:1fr}}
    </style>
</head>
<body>
<main class="card">
    <h1>Instalación de POS System Pro</h1>
    <p class="muted">Asistente de instalación inicial. El esquema solo se importa en una base vacía; no se borran ni reemplazan tablas existentes.</p>

    <?php if ($success): ?>
        <div class="notice success"><strong>¡Instalación completada!</strong><br>Se importó el esquema, se creó el administrador y se guardó conexion.php. <?php if ($installerRemoved): ?>El instalador se eliminó automáticamente.<?php else: ?>Elimina manualmente la carpeta <code>instal</code> antes de publicar el sitio.<?php endif; ?> El archivo <code>.pos-installed</code> impide volver a ejecutar la instalación.</div>
        <p><a href="../login.php">Ir al inicio de sesión</a></p>
    <?php elseif ($installed): ?>
        <div class="notice success"><strong>Este sistema ya está instalado.</strong><br>El instalador está bloqueado por <code>.pos-installed</code>; no se ejecutó ninguna operación.</div>
        <p><a href="../login.php">Ir al inicio de sesión</a></p>
    <?php else: ?>
        <?php if ($errors): ?>
            <div class="notice error"><strong>No se pudo completar la instalación:</strong><ul><?php foreach ($errors as $error): ?><li><?= installEscape($error) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <h2>1. Requisitos del servidor</h2>
        <?php if ($requirements): ?>
            <div class="notice error"><ul><?php foreach ($requirements as $issue): ?><li><?= installEscape($issue) ?></li><?php endforeach; ?></ul></div>
        <?php else: ?>
            <div class="notice success">PHP <?= installEscape(PHP_VERSION) ?>, mysqli, esquema SQL y permisos de escritura: listos.</div>
        <?php endif; ?>
        <form method="post" action="">
            <input type="hidden" name="csrf" value="<?= installEscape($_SESSION['pos_instal_csrf']) ?>">
            <h2>2. Conexión MySQL/MariaDB</h2>
            <div class="grid">
                <div class="field"><label for="db_host">Servidor</label><input id="db_host" name="db_host" required value="<?= installEscape($_POST['db_host'] ?? 'localhost') ?>" autocomplete="off"></div>
                <div class="field"><label for="db_port">Puerto</label><input id="db_port" name="db_port" required inputmode="numeric" value="<?= installEscape($_POST['db_port'] ?? '3306') ?>"></div>
                <div class="field"><label for="db_user">Usuario de base de datos</label><input id="db_user" name="db_user" required value="<?= installEscape($_POST['db_user'] ?? '') ?>" autocomplete="username"></div>
                <div class="field"><label for="db_pass">Contraseña de base de datos</label><input id="db_pass" name="db_pass" type="password" autocomplete="new-password"><span class="small">Puede dejarse vacía si el usuario MySQL no tiene contraseña.</span></div>
                <div class="field"><label for="db_name">Nombre de la base de datos</label><input id="db_name" name="db_name" required value="<?= installEscape($_POST['db_name'] ?? 'puntodeventa') ?>"></div>
            </div>
            <h2>3. Cuenta del administrador</h2>
            <div class="grid">
                <div class="field"><label for="admin_user">Usuario</label><input id="admin_user" name="admin_user" required maxlength="50" value="<?= installEscape($_POST['admin_user'] ?? 'admin') ?>" autocomplete="username"></div>
                <div class="field"><label for="admin_name">Nombre</label><input id="admin_name" name="admin_name" required maxlength="100" value="<?= installEscape($_POST['admin_name'] ?? 'Administrador') ?>"></div>
                <div class="field"><label for="admin_pass">Contraseña (mínimo 12 caracteres)</label><input id="admin_pass" name="admin_pass" type="password" required minlength="12" autocomplete="new-password"></div>
            </div>
            <label class="check"><input type="checkbox" name="confirmar_vacia" value="1" required><span>Confirmo que esta base es nueva o está vacía. Si contiene tablas, la instalación se detendrá sin importar el esquema.</span></label>
            <button class="button" type="submit" <?= $requirements ? 'disabled' : '' ?>>Probar conexión e instalar</button>
            <p class="small">El usuario MySQL requiere permisos de lectura de INFORMATION_SCHEMA, creación de base de datos (si aún no existe), creación de tablas e inserción de datos. La contraseña del administrador se almacena con password_hash().</p>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
