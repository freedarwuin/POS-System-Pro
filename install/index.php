<?php
/**
 * Instalador web de POS System Pro.
 * Solo se puede ejecutar mientras no exista conexion.php en la raíz.
 */
$root = dirname(__DIR__);
$configFile = $root . DIRECTORY_SEPARATOR . 'conexion.php';
$lockFile = $root . DIRECTORY_SEPARATOR . '.pos-installed';
$schemaFile = $root . DIRECTORY_SEPARATOR . 'puntodeventa_instalacion.sql';

if (is_file($configFile) || is_file($lockFile)) {
    http_response_code(200);
    ?><!doctype html>
    <html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>POS System Pro instalado</title></head>
    <body><main><h1>POS System Pro ya está instalado</h1><p>Se encontró <code>conexion.php</code> o el bloqueo de instalación. El instalador no realizará cambios.</p><p><a href="../login.php">Ir al inicio de sesión</a></p></main></body></html><?php
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
mysqli_report(MYSQLI_REPORT_OFF);
$errors = [];
$success = false;

if (empty($_SESSION['pos_install_csrf'])) {
    $_SESSION['pos_install_csrf'] = bin2hex(random_bytes(32));
}

function installEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals((string) $_SESSION['pos_install_csrf'], (string) ($_POST['csrf'] ?? ''))) {
        $errors[] = 'La sesión del formulario venció. Recarga la página e inténtalo nuevamente.';
    } elseif (version_compare(PHP_VERSION, '7.3.0', '<')) {
        $errors[] = 'Se requiere PHP 7.3 o posterior.';
    } elseif (!extension_loaded('mysqli')) {
        $errors[] = 'La extensión mysqli de PHP no está habilitada.';
    } elseif (!is_file($schemaFile) || !is_readable($schemaFile)) {
        $errors[] = 'No se encuentra puntodeventa_instalacion.sql o PHP no puede leerlo.';
    } elseif (!is_writable($root)) {
        $errors[] = 'PHP necesita permiso de escritura en la carpeta raíz para crear conexion.php.';
    } else {
        $host = trim((string) ($_POST['host'] ?? 'localhost'));
        $dbUser = trim((string) ($_POST['db_user'] ?? ''));
        $dbPass = (string) ($_POST['db_pass'] ?? '');
        $dbName = trim((string) ($_POST['db_name'] ?? 'puntodeventa'));
        $portText = trim((string) ($_POST['port'] ?? '3306'));
        $adminUser = trim((string) ($_POST['admin_user'] ?? 'admin'));
        $adminName = trim((string) ($_POST['admin_name'] ?? 'Administrador'));
        $adminPass = (string) ($_POST['admin_pass'] ?? '');

        if ($host === '' || $dbUser === '') {
            $errors[] = 'Indica el servidor y el usuario de MySQL.';
        }
        if (!preg_match('/^[A-Za-z0-9_]{1,64}$/', $dbName)) {
            $errors[] = 'El nombre de la base de datos solo puede incluir letras, números y guion bajo (máximo 64 caracteres).';
        }
        if (!ctype_digit($portText) || (int) $portText < 1 || (int) $portText > 65535) {
            $errors[] = 'El puerto de MySQL no es válido.';
        }
        if ($adminUser === '' || strlen($adminUser) > 50 || $adminName === '' || strlen($adminName) > 100) {
            $errors[] = 'El usuario administrador (máximo 50 caracteres) y su nombre (máximo 100) son obligatorios.';
        }
        if (strlen($adminPass) < 12) {
            $errors[] = 'La contraseña del administrador debe tener al menos 12 caracteres.';
        }

        if (!$errors) {
            $db = mysqli_init();
            $db->options(MYSQLI_OPT_CONNECT_TIMEOUT, 8);
            if (!@$db->real_connect($host, $dbUser, $dbPass, null, (int) $portText)) {
                $errors[] = 'No se pudo conectar con MySQL. Revisa host, puerto, usuario y contraseña.';
            } else {
                $quotedDb = '`' . $dbName . '`';
                if (!$db->query('CREATE DATABASE IF NOT EXISTS ' . $quotedDb . ' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci')) {
                    $errors[] = 'No se pudo crear la base de datos. Verifica los permisos del usuario MySQL.';
                } elseif (!$db->select_db($dbName)) {
                    $errors[] = 'No se pudo seleccionar la base de datos indicada.';
                } else {
                    $tables = $db->query('SHOW TABLES');
                    if (!$tables) {
                        $errors[] = 'No se pudo comprobar si la base de datos está vacía.';
                    } elseif ($tables->num_rows > 0) {
                        $errors[] = 'La base de datos ya contiene tablas. Para proteger sus datos, el instalador no modifica bases existentes; utiliza una base nueva o vacía.';
                        $tables->free();
                    } else {
                        $tables->free();
                        $sql = file_get_contents($schemaFile);
                        // El esquema distribuido fija puntodeventa; se omiten esas
                        // instrucciones porque ya seleccionamos la base indicada.
                        $sql = preg_replace('/^\s*CREATE\s+DATABASE\b.*?;\s*/ims', '', $sql, 1);
                        $sql = preg_replace('/^\s*USE\s+`?[^;]+;\s*/im', '', $sql, 1);

                        if ($sql === false || !$db->multi_query($sql)) {
                            $errors[] = 'No se pudo importar el esquema: ' . $db->error . '. Revisa la base de datos antes de volver a intentarlo.';
                        } else {
                            do {
                                if ($result = $db->store_result()) {
                                    $result->free();
                                }
                                if (!$db->more_results()) {
                                    break;
                                }
                            } while ($db->next_result());

                            if ($db->errno) {
                                $errors[] = 'La importación del esquema se detuvo: ' . $db->error . '. Limpia únicamente esta base nueva antes de volver a intentarlo.';
                            } else {
                                $passwordHash = password_hash($adminPass, PASSWORD_DEFAULT);
                                $stmt = $db->prepare("INSERT INTO usuarios (username, password, nombre, rol, p_pos, p_inventario, p_facturas, p_corte, p_config, estado) VALUES (?, ?, ?, 'Admin', 1, 1, 1, 1, 1, 'Activo')");
                                if (!$stmt) {
                                    $errors[] = 'No se pudo preparar la creación del administrador: ' . $db->error;
                                } else {
                                    $stmt->bind_param('sss', $adminUser, $passwordHash, $adminName);
                                    if (!$stmt->execute()) {
                                        $errors[] = 'No se pudo crear el usuario administrador: ' . $stmt->error;
                                    }
                                    $stmt->close();
                                }

                                if (!$errors) {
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
                                    $tmpFile = $configFile . '.tmp';
                                    if (file_put_contents($tmpFile, $config, LOCK_EX) === false || !@rename($tmpFile, $configFile)) {
                                        @unlink($tmpFile);
                                        $errors[] = 'La base de datos se creó, pero no se pudo guardar conexion.php. Revisa los permisos de la carpeta raíz.';
                                    } else {
                                        @chmod($configFile, 0640);
                                        @file_put_contents($lockFile, 'Instalado ' . date(DATE_ATOM) . PHP_EOL, LOCK_EX);
                                        @chmod($lockFile, 0640);
                                        $success = true;
                                    }
                                }
                            }
                        }
                    }
                }
                $db->close();
            }
        }
    }
}
?>
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalación | POS System Pro</title>
    <style>
        *{box-sizing:border-box}body{font:16px/1.5 Arial,sans-serif;background:#f1f5f9;color:#172033;margin:0;padding:24px}main{max-width:760px;margin:4vh auto;background:#fff;padding:30px;border-radius:16px;box-shadow:0 12px 36px #17203318}h1{margin-top:0}.grid{display:grid;grid-template-columns:1fr 1fr;gap:14px}.field{display:flex;flex-direction:column;gap:5px}.field input{padding:10px;border:1px solid #cbd5e1;border-radius:7px}.wide{grid-column:1/-1}button{margin-top:20px;padding:12px 18px;border:0;border-radius:8px;background:#2563eb;color:#fff;font-weight:bold;cursor:pointer}.notice{padding:12px 16px;border-radius:8px;margin:16px 0}.error{background:#fee2e2;color:#991b1b}.success{background:#dcfce7;color:#166534}.muted{color:#64748b;font-size:.95em}@media(max-width:600px){.grid{grid-template-columns:1fr}.wide{grid-column:auto}}
    </style>
</head>
<body><main>
    <h1>Instalación de POS System Pro</h1>
    <?php if ($success): ?>
        <div class="notice success"><strong>¡Instalación completada!</strong> Se importó el esquema, se creó el administrador y se generó <code>conexion.php</code>.</div>
        <p><a href="../login.php">Ir al inicio de sesión</a></p>
    <?php else: ?>
        <p class="muted">Configura la conexión a MySQL/MariaDB. Se requiere una base de datos nueva o vacía; el instalador no modifica bases que ya tengan tablas.</p>
        <?php if ($errors): ?><div class="notice error"><strong>No se pudo completar la instalación:</strong><ul><?php foreach ($errors as $error): ?><li><?= installEscape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= installEscape($_SESSION['pos_install_csrf']) ?>">
            <div class="grid">
                <div class="field"><label for="host">Servidor MySQL</label><input id="host" name="host" required value="<?= installEscape($_POST['host'] ?? 'localhost') ?>"></div>
                <div class="field"><label for="port">Puerto</label><input id="port" name="port" required value="<?= installEscape($_POST['port'] ?? '3306') ?>"></div>
                <div class="field"><label for="db_user">Usuario MySQL</label><input id="db_user" name="db_user" required value="<?= installEscape($_POST['db_user'] ?? '') ?>"></div>
                <div class="field"><label for="db_pass">Contraseña MySQL</label><input id="db_pass" name="db_pass" type="password" value=""></div>
                <div class="field wide"><label for="db_name">Nombre de la base de datos</label><input id="db_name" name="db_name" required value="<?= installEscape($_POST['db_name'] ?? 'puntodeventa') ?>"></div>
                <div class="field"><label for="admin_user">Usuario administrador</label><input id="admin_user" name="admin_user" required maxlength="50" value="<?= installEscape($_POST['admin_user'] ?? 'admin') ?>"></div>
                <div class="field"><label for="admin_name">Nombre del administrador</label><input id="admin_name" name="admin_name" required maxlength="100" value="<?= installEscape($_POST['admin_name'] ?? 'Administrador') ?>"></div>
                <div class="field wide"><label for="admin_pass">Contraseña del administrador (mínimo 12 caracteres)</label><input id="admin_pass" name="admin_pass" type="password" required minlength="12" autocomplete="new-password"></div>
            </div>
            <button type="submit">Probar conexión e instalar</button>
        </form>
    <?php endif; ?>
</main></body>
</html>
