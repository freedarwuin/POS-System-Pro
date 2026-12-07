<?php
/**
 * Entrada compatible del instalador en /install/.
 * El flujo existente se mantiene en /instal/ para evitar duplicar su lógica.
 */
$root = dirname(__DIR__);
$lockFile = $root . DIRECTORY_SEPARATOR . '.pos-installed';
$legacyInstaller = $root . DIRECTORY_SEPARATOR . 'instal' . DIRECTORY_SEPARATOR . 'index.php';

if (is_file($lockFile)) {
    http_response_code(200);
    ?><!doctype html>
    <html lang="es">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>POS System Pro | Instalador</title>
        <style>
            body{font:16px/1.6 Arial,sans-serif;background:#f1f5f9;color:#172033;margin:0;padding:24px}
            main{max-width:640px;margin:8vh auto;background:#fff;padding:30px;border-radius:16px;box-shadow:0 12px 36px #17203318}
            a{color:#2563eb}
        </style>
    </head>
    <body><main>
        <h1>POS System Pro ya está instalado</h1>
        <p>El instalador está bloqueado para proteger la base de datos. No se realizaron cambios.</p>
        <p><a href="../login.php">Ir al inicio de sesión</a></p>
    </main></body>
    </html><?php
    exit;
}

if (is_file($legacyInstaller)) {
    require $legacyInstaller;
    exit;
}

http_response_code(503);
?><!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Instalador no disponible | POS System Pro</title>
</head>
<body>
    <main>
        <h1>Instalador no disponible</h1>
        <p>No se encontró el instalador del proyecto en <code>instal/index.php</code>. Vuelve a desplegar todos los archivos del repositorio.</p>
    </main>
</body>
</html>
