<?php
/**
 * Genera un respaldo SQL completo en el servidor, sin enviarlo al navegador.
 * En Windows, por defecto lo guarda en C:\\POS-Backups\\POS-System-Pro;
 * en otros sistemas conserva una ruta por encima de la aplicación. La variable
 * POS_BACKUP_DIR permite configurar una ubicación distinta.
 */
function posCrearRespaldoAutomatico(mysqli $conexion): string
{
    $directorio = getenv('POS_BACKUP_DIR');
    if (!is_string($directorio) || trim($directorio) === '') {
        if (PHP_OS_FAMILY === 'Windows') {
            $directorio = 'C:' . DIRECTORY_SEPARATOR . 'POS-Backups' . DIRECTORY_SEPARATOR . 'POS-System-Pro';
        } else {
            // En Linux suele quedar por encima del document root.
            $directorio = dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'pos-system-pro-backups';
        }
    }

    if (!is_dir($directorio) && !@mkdir($directorio, 0700, true) && !is_dir($directorio)) {
        throw new RuntimeException('No se pudo crear el directorio de respaldos.');
    }
    if (!is_writable($directorio)) {
        throw new RuntimeException('El directorio de respaldos no permite escritura.');
    }
    @chmod($directorio, 0700);

    mysqli_set_charset($conexion, 'utf8mb4');

    $sufijo = bin2hex(random_bytes(5));
    $nombre = 'respaldo_pos_' . date('Y-m-d_H-i-s') . '_' . $sufijo . '.sql';
    $destino = rtrim($directorio, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $nombre;
    $temporal = $destino . '.tmp';
    $salida = @fopen($temporal, 'xb');
    if ($salida === false) {
        throw new RuntimeException('No se pudo crear el archivo temporal de respaldo.');
    }
    @chmod($temporal, 0600);

    $escribir = static function (string $contenido) use ($salida): void {
        $longitud = strlen($contenido);
        $offset = 0;
        while ($offset < $longitud) {
            $escritos = fwrite($salida, substr($contenido, $offset));
            if ($escritos === false || $escritos === 0) {
                throw new RuntimeException('Error al escribir el archivo de respaldo.');
            }
            $offset += $escritos;
        }
    };

    try {
        $escribir("-- Respaldo de base de datos - POS System Pro\n");
        $escribir('-- Generado: ' . date('Y-m-d H:i:s') . "\n\n");
        $escribir("SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        $resultadoTablas = mysqli_query($conexion, 'SHOW FULL TABLES');
        if (!$resultadoTablas) {
            throw new RuntimeException('No se pudieron listar las tablas: ' . mysqli_error($conexion));
        }

        $tablas = [];
        while ($fila = mysqli_fetch_row($resultadoTablas)) {
            // No tratar vistas como tablas con INSERT/ DROP TABLE.
            if (isset($fila[0], $fila[1]) && $fila[1] === 'BASE TABLE') {
                $tablas[] = $fila[0];
            }
        }
        mysqli_free_result($resultadoTablas);

        foreach ($tablas as $tabla) {
            $tablaSql = '`' . str_replace('`', '``', $tabla) . '`';
            $resultadoCreate = mysqli_query($conexion, 'SHOW CREATE TABLE ' . $tablaSql);
            if (!$resultadoCreate) {
                throw new RuntimeException('No se pudo obtener la estructura de ' . $tabla . ': ' . mysqli_error($conexion));
            }
            $filaCreate = mysqli_fetch_row($resultadoCreate);
            mysqli_free_result($resultadoCreate);
            if (!isset($filaCreate[1])) {
                throw new RuntimeException('No se obtuvo la estructura de la tabla ' . $tabla . '.');
            }

            $escribir('-- Estructura de ' . $tabla . "\n");
            $escribir('DROP TABLE IF EXISTS ' . $tablaSql . ";\n");
            $escribir($filaCreate[1] . ";\n\n");

            $resultadoVacio = mysqli_query($conexion, 'SELECT * FROM ' . $tablaSql . ' LIMIT 0');
            if (!$resultadoVacio) {
                throw new RuntimeException('No se pudieron leer las columnas de ' . $tabla . ': ' . mysqli_error($conexion));
            }
            $campos = mysqli_fetch_fields($resultadoVacio);
            mysqli_free_result($resultadoVacio);
            if (!$campos) {
                continue;
            }

            $nombresCampos = [];
            foreach ($campos as $campo) {
                $nombresCampos[] = '`' . str_replace('`', '``', $campo->name) . '`';
            }

            $resultadoDatos = mysqli_query($conexion, 'SELECT * FROM ' . $tablaSql, MYSQLI_USE_RESULT);
            if (!$resultadoDatos) {
                throw new RuntimeException('No se pudieron leer los datos de ' . $tabla . ': ' . mysqli_error($conexion));
            }

            $columnasSql = implode(', ', $nombresCampos);
            while ($fila = mysqli_fetch_row($resultadoDatos)) {
                $valoresSql = [];
                foreach ($fila as $valor) {
                    $valoresSql[] = $valor === null
                        ? 'NULL'
                        : "'" . mysqli_real_escape_string($conexion, $valor) . "'";
                }
                $escribir('INSERT INTO ' . $tablaSql . ' (' . $columnasSql . ') VALUES ('
                    . implode(', ', $valoresSql) . ");\n");
            }
            mysqli_free_result($resultadoDatos);
            $escribir("\n");
        }

        $escribir("SET FOREIGN_KEY_CHECKS=1;\n");
        if (!fflush($salida)) {
            throw new RuntimeException('No se pudo completar la escritura del respaldo.');
        }
        if (!fclose($salida)) {
            $salida = null;
            throw new RuntimeException('No se pudo cerrar el archivo de respaldo.');
        }
        $salida = null;

        if (!@rename($temporal, $destino)) {
            throw new RuntimeException('No se pudo finalizar el archivo de respaldo.');
        }
        @chmod($destino, 0600);
    } catch (Throwable $e) {
        if (is_resource($salida)) {
            fclose($salida);
        }
        if (is_file($temporal)) {
            @unlink($temporal);
        }
        throw $e;
    }

    // Conserva actualizado el indicador existente; el respaldo ya se completó.
    if (!mysqli_query($conexion, 'UPDATE plan_respaldos SET ultimo_respaldo = NOW() WHERE id = 1')) {
        error_log('[respaldo_automatico] No se pudo registrar la fecha del respaldo: ' . mysqli_error($conexion));
    }

    return $destino;
}
