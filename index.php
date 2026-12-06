<?php
// Si aún no se configuró la conexión, enviar al asistente web de instalación.
if (!is_file(__DIR__ . '/conexion.php')) {
    if (is_dir(__DIR__ . '/instal')) {
        header('Location: instal/', true, 302);
        exit();
    }

    http_response_code(503);
    header('Content-Type: text/html; charset=UTF-8');
    echo '<!doctype html><html lang="es"><meta charset="utf-8"><title>Instalación pendiente</title>';
    echo '<p>La aplicación todavía no está configurada y no se encontró la carpeta del instalador. Restaura la carpeta <code>instal</code> o configura <code>conexion.php</code>.</p>';
    echo '</html>';
    exit();
}

session_start();

// Si ya existe una sesión, va directo a inventario
if (isset($_SESSION['usuario'])) {
    header("Location: inventario.php");
    exit();
} else {
    // Si no, al login
    header("Location: login.php");
    exit();
}
?>
