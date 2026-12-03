<?php
/**
 * Descarga un respaldo SQL completo de las tablas de la base de datos.
 * Solo está disponible para usuarios administradores.
 */
session_start();

if (empty($_SESSION['usuario']) || ($_SESSION['rol'] ?? '') !== 'Admin') {
    header('Location: ventas.php');
    exit();
}

require_once __DIR__ . '/conexion.php';
require_once __DIR__ . '/plan_respaldos_helper.php';

try {
    posAsegurarTablaPlanRespaldos($conexion);
} catch (Throwable $e) {
    error_log('[respaldo_db] ' . $e->getMessage());
    http_response_code(500);
    exit('No se pudo preparar el registro del plan de respaldos. Revisa el registro de errores del servidor.');
}

mysqli_set_charset($conexion, 'utf8mb4');

function respaldoDbIdentificador(string $identificador): string
{
    return '`' . str_replace('`', '``', $identificador) . '`';
}

function respaldoDbError(string $mensaje): void
{
    error_log('[respaldo_db] ' . $mensaje);
    http_response_code(500);
    exit('No se pudo generar el respaldo. Revisa el registro de errores del servidor.');
}

function respaldoDbDirectorio(): string
{
    $directorio = getenv('POS_BACKUP_DIR');

    if (!$directorio) {
        $directorio = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'POS_BACKUP_DIR';
    }

    $directorio = rtrim(trim($directorio), "\/" . DIRECTORY_SEPARATOR);
    if ($directorio === '') {
        throw new RuntimeException('La ruta del directorio de respaldos no es válida.');
    }

    if (!is_dir($directorio)
        && !mkdir($directorio, 0750, true)
        && !is_dir($directorio)) {
        throw new RuntimeException('No se pudo crear el directorio de respaldos.');
    }

    if (!is_writable($directorio)) {
        throw new RuntimeException('El directorio de respaldos no tiene permisos de escritura.');
    }

    return $directorio;
}

$resultadoTablas = mysqli_query($conexion, 'SHOW TABLES');
if (!$resultadoTablas) {
    respaldoDbError(mysqli_error($conexion));
}

$tablas = [];
while ($fila = mysqli_fetch_row($resultadoTablas)) {
    $tablas[] = $fila[0];
}
mysqli_free_result($resultadoTablas);

$estructuras = [];
foreach ($tablas as $tabla) {
    $resultadoCreate = mysqli_query($conexion, 'SHOW CREATE TABLE ' . respaldoDbIdentificador($tabla));
    if (!$resultadoCreate) {
        respaldoDbError(mysqli_error($conexion));
    }
    $filaCreate = mysqli_fetch_row($resultadoCreate);
    mysqli_free_result($resultadoCreate);
    if (!isset($filaCreate[1])) {
        respaldoDbError('No se pudo obtener la estructura de la tabla ' . $tabla);
    }
    $estructuras[$tabla] = $filaCreate[1];
}

$fecha = date('Y-m-d_H-i-s');
$nombreArchivo = 'respaldo_db_' . $fecha . '.sql';

try {
    $directorioRespaldos = respaldoDbDirectorio();
    $rutaRespaldo = $directorioRespaldos . DIRECTORY_SEPARATOR . $nombreArchivo;
    $archivoRespaldo = fopen($rutaRespaldo, 'xb');
    if ($archivoRespaldo === false) {
        throw new RuntimeException('No se pudo crear el archivo de respaldo local.');
    }
} catch (Throwable $e) {
    error_log('[respaldo_db] ' . $e->getMessage());
    http_response_code(500);
    exit('No se pudo preparar el almacenamiento local del respaldo. Revisa la carpeta POS_BACKUP_DIR y sus permisos.');
}

$respaldoGenerado = true;

try {
    fwrite($archivoRespaldo, "-- Respaldo de base de datos - POS System Pro\n");
    fwrite($archivoRespaldo, '-- Generado: ' . date('Y-m-d H:i:s') . "\n\n");
    fwrite($archivoRespaldo, "SET NAMES utf8mb4;\n");
    fwrite($archivoRespaldo, "SET FOREIGN_KEY_CHECKS=0;\n\n");

    foreach ($tablas as $tabla) {
        $tablaSql = respaldoDbIdentificador($tabla);
        fwrite($archivoRespaldo, '-- Estructura de ' . $tabla . "\n");
        fwrite($archivoRespaldo, 'DROP TABLE IF EXISTS ' . $tablaSql . ";\n");
        fwrite($archivoRespaldo, $estructuras[$tabla] . ";\n\n");

        $resultadoVacio = mysqli_query($conexion, 'SELECT * FROM ' . $tablaSql . ' LIMIT 0');
        if (!$resultadoVacio) {
            throw new RuntimeException(mysqli_error($conexion));
        }
        $campos = mysqli_fetch_fields($resultadoVacio);
        mysqli_free_result($resultadoVacio);
        if (!$campos) {
            continue;
        }

        $nombresCampos = [];
        foreach ($campos as $campo) {
            $nombresCampos[] = respaldoDbIdentificador($campo->name);
        }
        $resultadoDatos = mysqli_query($conexion, 'SELECT * FROM ' . $tablaSql, MYSQLI_USE_RESULT);
        if (!$resultadoDatos) {
            throw new RuntimeException(mysqli_error($conexion));
        }

        $columnasSql = implode(', ', $nombresCampos);
        while ($fila = mysqli_fetch_row($resultadoDatos)) {
            $valoresSql = [];
            foreach ($fila as $valor) {
                $valoresSql[] = $valor === null
                    ? 'NULL'
                    : "'" . mysqli_real_escape_string($conexion, $valor) . "'";
            }
            fwrite($archivoRespaldo, 'INSERT INTO ' . $tablaSql . ' (' . $columnasSql . ') VALUES ('
                . implode(', ', $valoresSql) . ");\n");
        }
        mysqli_free_result($resultadoDatos);
        fwrite($archivoRespaldo, "\n");
    }

    fwrite($archivoRespaldo, "SET FOREIGN_KEY_CHECKS=1;\n");
    fflush($archivoRespaldo);
} catch (Throwable $e) {
    $respaldoGenerado = false;
    respaldoDbError($e->getMessage());
} finally {
    fclose($archivoRespaldo);
}

if (!$respaldoGenerado || !is_file($rutaRespaldo)) {
    http_response_code(500);
    exit('No se pudo generar el archivo de respaldo local.');
}

if (!mysqli_query($conexion, 'UPDATE plan_respaldos SET ultimo_respaldo = NOW() WHERE id = 1')) {
    error_log('[respaldo_db] No se pudo registrar la fecha del respaldo: ' . mysqli_error($conexion));
}

header('Content-Type: application/sql; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store, no-cache, must-revalidate');

$salida = fopen($rutaRespaldo, 'rb');
if ($salida === false) {
    http_response_code(500);
    exit('No se pudo leer el respaldo generado.');
}

while (!feof($salida)) {
    echo fread($salida, 1048576);
    if (function_exists('ob_flush')) {
        @ob_flush();
    }
    flush();
}
fclose($salida);
exit();
