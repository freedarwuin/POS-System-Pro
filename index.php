<?php
// Si la configuración de base de datos no existe, siempre iniciar instalación.
if (!is_file(__DIR__ . '/conexion.php')) {
    header('Location: install/', true, 302);
    exit();
}

session_start();

if (isset($_SESSION['usuario'])) {
    header('Location: inventario.php');
    exit();
}

header('Location: login.php');
exit();
