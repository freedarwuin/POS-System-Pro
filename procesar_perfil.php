<?php
session_start();

if (!isset($_SESSION['usuario'])) {
    header('Location: login.php');
    exit();
}

// Este endpoint procesa únicamente el formulario de perfil.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: cajero_dashboard.php');
    exit();
}

require_once __DIR__ . '/conexion.php';

$usuario_actual = (string) $_SESSION['usuario'];
$nuevo_usuario = trim((string) ($_POST['cambiar_usuario'] ?? ''));
$nueva_clave = (string) ($_POST['cambiar_clave'] ?? '');

if ($nuevo_usuario === '') {
    header('Location: cajero_dashboard.php?msj=' . rawurlencode('El nombre de usuario es obligatorio'));
    exit();
}

// Recuperar el ID desde la sesión cuando esté disponible; compatibilidad con sesiones antiguas.
$id_usuario = filter_var($_SESSION['id'] ?? $_SESSION['user_id'] ?? null, FILTER_VALIDATE_INT);
if (!$id_usuario || $id_usuario < 1) {
    $stmt_usuario = mysqli_prepare($conexion, 'SELECT id FROM usuarios WHERE username = ? LIMIT 1');
    if (!$stmt_usuario) {
        error_log('[procesar_perfil] No se pudo preparar la búsqueda de usuario: ' . mysqli_error($conexion));
        header('Location: cajero_dashboard.php?msj=' . rawurlencode('No se pudo actualizar el perfil'));
        exit();
    }
    mysqli_stmt_bind_param($stmt_usuario, 's', $usuario_actual);
    mysqli_stmt_execute($stmt_usuario);
    $resultado = mysqli_stmt_get_result($stmt_usuario);
    $fila_usuario = mysqli_fetch_assoc($resultado);
    mysqli_stmt_close($stmt_usuario);
    $id_usuario = (int) ($fila_usuario['id'] ?? 0);
}

if ($id_usuario < 1) {
    header('Location: login.php');
    exit();
}

// No permitir que el cambio de nombre choque con otra cuenta.
$stmt_existente = mysqli_prepare($conexion, 'SELECT id FROM usuarios WHERE username = ? AND id <> ? LIMIT 1');
if (!$stmt_existente) {
    error_log('[procesar_perfil] No se pudo comprobar el nombre de usuario: ' . mysqli_error($conexion));
    header('Location: cajero_dashboard.php?msj=' . rawurlencode('No se pudo actualizar el perfil'));
    exit();
}
mysqli_stmt_bind_param($stmt_existente, 'si', $nuevo_usuario, $id_usuario);
mysqli_stmt_execute($stmt_existente);
$usuario_duplicado = mysqli_stmt_num_rows(mysqli_stmt_get_result($stmt_existente)) > 0;
mysqli_stmt_close($stmt_existente);

if ($usuario_duplicado) {
    header('Location: cajero_dashboard.php?msj=' . rawurlencode('Ese nombre de usuario ya está en uso'));
    exit();
}

if ($nueva_clave !== '') {
    $clave_hash = password_hash($nueva_clave, PASSWORD_DEFAULT);
    if ($clave_hash === false) {
        header('Location: cajero_dashboard.php?msj=' . rawurlencode('No se pudo actualizar la contraseña'));
        exit();
    }

    $stmt_actualizar = mysqli_prepare($conexion, 'UPDATE usuarios SET username = ?, password = ? WHERE id = ?');
    if ($stmt_actualizar) {
        mysqli_stmt_bind_param($stmt_actualizar, 'ssi', $nuevo_usuario, $clave_hash, $id_usuario);
    }
} else {
    $stmt_actualizar = mysqli_prepare($conexion, 'UPDATE usuarios SET username = ? WHERE id = ?');
    if ($stmt_actualizar) {
        mysqli_stmt_bind_param($stmt_actualizar, 'si', $nuevo_usuario, $id_usuario);
    }
}

if (!$stmt_actualizar) {
    error_log('[procesar_perfil] No se pudo preparar la actualización: ' . mysqli_error($conexion));
    header('Location: cajero_dashboard.php?msj=' . rawurlencode('No se pudo actualizar el perfil'));
    exit();
}

$actualizado = mysqli_stmt_execute($stmt_actualizar);
$error_actualizacion = mysqli_stmt_error($stmt_actualizar);
mysqli_stmt_close($stmt_actualizar);

if (!$actualizado) {
    error_log('[procesar_perfil] Error al actualizar el perfil: ' . $error_actualizacion);
    header('Location: cajero_dashboard.php?msj=' . rawurlencode('No se pudo actualizar el perfil'));
    exit();
}

$_SESSION['usuario'] = $nuevo_usuario;
header('Location: cajero_dashboard.php?msj=' . rawurlencode('Perfil actualizado con éxito'));
exit();
