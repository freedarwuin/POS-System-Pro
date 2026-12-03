<?php
session_start();

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

require_once __DIR__ . '/actualizacion_estado.php';

$isAdmin = strtolower(trim((string) ($_SESSION['rol'] ?? ''))) === 'admin';
$result = posUpdateMaintenanceRead();
$result['ok'] = true;
$result['can_install'] = $isAdmin;
$result['is_admin'] = $isAdmin;

echo json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
