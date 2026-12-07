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
    <html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>POS System Pro instalado</title><link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css"><style>*{box-sizing:border-box}body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;font:16px/1.6 Inter,Arial,sans-serif;color:#fff;background:#09090b url('../Imagenes/8.jpeg') center/cover fixed}body:before{content:"";position:fixed;inset:0;background:linear-gradient(120deg,rgba(3,7,18,.88),rgba(3,7,18,.65));}main{position:relative;width:min(560px,100%);padding:38px;border:1px solid #ffffff2b;border-radius:26px;background:rgba(8,8,14,.91);box-shadow:0 24px 80px #0008;text-align:center;backdrop-filter:blur(16px)}.icon{width:64px;height:64px;margin:0 auto 18px;display:grid;place-items:center;border-radius:20px;background:#e11d48;font-size:26px}h1{margin:0 0 12px;font-size:27px}p{color:#cbd5e1}.btn{display:inline-flex;align-items:center;gap:9px;margin-top:12px;padding:12px 18px;border-radius:12px;background:#e11d48;color:white;text-decoration:none;font-weight:700}.btn:hover{background:#be123c}</style></head><body><main><div class="icon"><i class="fa-solid fa-shield-halved"></i></div><h1>POS System Pro ya está instalado</h1><p>Se encontró <code>conexion.php</code> o el bloqueo de instalación. El instalador no realizará cambios.</p><a class="btn" href="../login.php"><i class="fa-solid fa-right-to-bracket"></i> Ir al inicio de sesión</a></main></body></html><?php
    exit;
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
if (extension_loaded('mysqli')) {
    mysqli_report(MYSQLI_REPORT_OFF);
}
$errors = [];
$success = false;
$installerRemoved = false;

if (empty($_SESSION['pos_install_csrf'])) {
    $_SESSION['pos_install_csrf'] = bin2hex(random_bytes(32));
}

function installEscape($value)
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

/** Elimina únicamente los archivos conocidos del instalador; conserva cualquier archivo ajeno. */
function removeInstallerDirectory($installDir)
{
    foreach (['index.php', 'README.md'] as $file) {
        $path = $installDir . DIRECTORY_SEPARATOR . $file;
        if (is_file($path) && !@unlink($path)) {
            return false;
        }
    }
    return @rmdir($installDir);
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
                                    } elseif (file_put_contents($lockFile, 'Instalado ' . date(DATE_ATOM) . PHP_EOL, LOCK_EX) === false) {
                                        $errors[] = 'Se generó conexion.php, pero no se pudo guardar el bloqueo de instalación. El instalador permanecerá bloqueado por conexion.php; crea .pos-installed manualmente.';
                                        @chmod($configFile, 0640);
                                    } else {
                                        @chmod($configFile, 0640);
                                        @chmod($lockFile, 0640);
                                        $success = true;
                                        // Se intenta borrar solo tras completar configuración y bloqueo.
                                        $installerRemoved = removeInstallerDirectory(__DIR__);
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
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root{--accent:#e11d48;--accent-hover:#be123c;--text:#fff;--muted:#cbd5e1}*{box-sizing:border-box}body{margin:0;min-height:100vh;padding:32px 18px;display:flex;align-items:center;justify-content:center;font:15px/1.55 Inter,Arial,sans-serif;color:var(--text);background:#09090b url('../Imagenes/8.jpeg') center/cover fixed}body:before{content:"";position:fixed;inset:0;background:linear-gradient(120deg,rgba(3,7,18,.86),rgba(3,7,18,.67));pointer-events:none}.installer{position:relative;width:min(880px,100%);padding:clamp(24px,5vw,46px);border:1px solid rgba(255,255,255,.16);border-radius:28px;background:rgba(8,8,14,.93);box-shadow:0 28px 90px rgba(0,0,0,.5);backdrop-filter:blur(18px)}.brand{display:flex;align-items:center;gap:12px;margin-bottom:26px}.brand-icon{width:48px;height:48px;display:grid;place-items:center;border-radius:15px;background:var(--accent);box-shadow:0 12px 30px rgba(225,29,72,.3);font-size:20px}.brand-name{font-size:1.35rem;font-weight:800;letter-spacing:-.5px}.brand-name span{color:var(--accent)}.eyebrow{margin:0 0 7px;color:#fb7185;font-size:.73rem;font-weight:800;letter-spacing:2px;text-transform:uppercase}h1{margin:0 0 10px;font-size:clamp(1.7rem,4vw,2.4rem);letter-spacing:-1px}.intro{max-width:680px;margin:0 0 25px;color:var(--muted)}.section-title{grid-column:1/-1;margin:8px 0 -3px;padding-bottom:8px;border-bottom:1px solid rgba(255,255,255,.12);font-size:.82rem;font-weight:800;letter-spacing:1px;text-transform:uppercase;color:#e2e8f0}.grid{display:grid;grid-template-columns:1fr 1fr;gap:15px}.field{display:flex;flex-direction:column;gap:7px}.wide{grid-column:1/-1}.field label{font-size:.75rem;font-weight:700;letter-spacing:.5px;color:#cbd5e1}.field input{width:100%;min-height:46px;padding:11px 13px;border:1px solid rgba(255,255,255,.18);border-radius:11px;background:rgba(255,255,255,.075);color:#fff;font:inherit;outline:none;transition:.2s}.field input:focus{border-color:var(--accent);background:rgba(255,255,255,.11);box-shadow:0 0 0 3px rgba(225,29,72,.2)}.hint{margin:0;color:#94a3b8;font-size:.8rem}.button{display:inline-flex;align-items:center;justify-content:center;gap:10px;width:100%;min-height:50px;margin-top:22px;border:0;border-radius:12px;background:var(--accent);color:#fff;font:inherit;font-weight:800;cursor:pointer;transition:.2s}.button:hover{background:var(--accent-hover);transform:translateY(-1px)}.notice{margin:18px 0;padding:14px 16px;border:1px solid transparent;border-radius:12px}.error{border-color:#f8717180;background:rgba(127,29,29,.35);color:#fecaca}.success{border-color:#4ade8080;background:rgba(20,83,45,.4);color:#dcfce7}.notice ul{margin:8px 0 0;padding-left:22px}.success-actions{display:flex;flex-wrap:wrap;gap:12px;margin-top:18px}.link-button{display:inline-flex;align-items:center;gap:9px;padding:12px 17px;border-radius:11px;background:var(--accent);color:#fff;text-decoration:none;font-weight:700}.security-note{margin-top:20px;padding-top:16px;border-top:1px solid rgba(255,255,255,.12);color:#94a3b8;font-size:.8rem}.badge{display:inline-flex;gap:7px;align-items:center;color:#cbd5e1;font-size:.78rem}.badge i{color:#4ade80}@media(max-width:600px){body{padding:15px}.installer{padding:24px 19px;border-radius:20px}.grid{grid-template-columns:1fr}.wide,.section-title{grid-column:auto}.brand{margin-bottom:20px}}
    </style>
</head>
<body><main class="installer">
    <div class="brand"><div class="brand-icon"><i class="fa-solid fa-cash-register"></i></div><div class="brand-name">POS <span>SystemPro</span></div></div>
    <p class="eyebrow">Asistente de configuración</p>
    <h1>Instala tu punto de venta</h1>
    <?php if ($success): ?>
        <div class="notice success"><strong><i class="fa-solid fa-circle-check"></i> ¡Instalación completada!</strong><br>Se importó el esquema, se creó el administrador y se generó <code>conexion.php</code>.<br><?php if ($installerRemoved): ?>La carpeta <code>install</code> se eliminó automáticamente por seguridad.<?php else: ?>No se pudo eliminar la carpeta <code>install</code>; elimínala manualmente antes de publicar el sitio.<?php endif; ?></div>
        <div class="success-actions"><a class="link-button" href="../login.php"><i class="fa-solid fa-right-to-bracket"></i> Ir al inicio de sesión</a></div>
    <?php else: ?>
        <p class="intro">Conecta POS System Pro con MySQL/MariaDB y crea la cuenta administradora. Para proteger tus datos, selecciona una base nueva o vacía; el instalador no modifica bases que ya tengan tablas.</p>
        <div class="badge"><i class="fa-solid fa-shield-halved"></i> Conexión segura · contraseña de administrador cifrada</div>
        <?php if ($errors): ?><div class="notice error"><strong>No se pudo completar la instalación:</strong><ul><?php foreach ($errors as $error): ?><li><?= installEscape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
        <form method="post" autocomplete="off">
            <input type="hidden" name="csrf" value="<?= installEscape($_SESSION['pos_install_csrf']) ?>">
            <div class="grid">
                <div class="section-title">Conexión a la base de datos</div>
                <div class="field"><label for="host">Servidor MySQL</label><input id="host" name="host" required value="<?= installEscape($_POST['host'] ?? 'localhost') ?>"></div>
                <div class="field"><label for="port">Puerto</label><input id="port" name="port" required value="<?= installEscape($_POST['port'] ?? '3306') ?>"></div>
                <div class="field"><label for="db_user">Usuario MySQL</label><input id="db_user" name="db_user" required value="<?= installEscape($_POST['db_user'] ?? '') ?>"></div>
                <div class="field"><label for="db_pass">Contraseña MySQL</label><input id="db_pass" name="db_pass" type="password" value="" autocomplete="new-password"></div>
                <div class="field wide"><label for="db_name">Nombre de la base de datos</label><input id="db_name" name="db_name" required value="<?= installEscape($_POST['db_name'] ?? 'puntodeventa') ?>"></div>
                <div class="section-title">Cuenta administradora</div>
                <div class="field"><label for="admin_user">Usuario administrador</label><input id="admin_user" name="admin_user" required maxlength="50" value="<?= installEscape($_POST['admin_user'] ?? 'admin') ?>"></div>
                <div class="field"><label for="admin_name">Nombre</label><input id="admin_name" name="admin_name" required maxlength="100" value="<?= installEscape($_POST['admin_name'] ?? 'Administrador') ?>"></div>
                <div class="field wide"><label for="admin_pass">Contraseña (mínimo 12 caracteres)</label><input id="admin_pass" name="admin_pass" type="password" required minlength="12" autocomplete="new-password"><p class="hint">Usa una contraseña única y difícil de adivinar.</p></div>
            </div>
            <button class="button" type="submit"><i class="fa-solid fa-wand-magic-sparkles"></i> Probar conexión e instalar</button>
        </form>
        <p class="security-note"><i class="fa-solid fa-circle-info"></i> El usuario MySQL necesita permisos para crear bases de datos y tablas. Al finalizar se intentará eliminar esta carpeta de instalación.</p>
    <?php endif; ?>
</main></body>
</html>
