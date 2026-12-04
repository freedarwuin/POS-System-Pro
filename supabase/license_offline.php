<?php
/**
 * Caché sellada de licencias para uso temporal sin acceso a Supabase.
 *
 * La caché usa HMAC-SHA256. Si se omite POS_LICENSE_OFFLINE_SECRET, el secreto
 * aleatorio se guarda en MySQL y solo puede leerlo el proceso PHP. Esta clave no
 * sustituye una firma asimétrica emitida por el proveedor, pero impide editar
 * fecha, estado o tipo de licencia sin que el valor de integridad sea inválido.
 */

function posOfflineEnsureTables(mysqli $conexion)
{
    mysqli_query($conexion, "CREATE TABLE IF NOT EXISTS licencia_offline_secret (
        id tinyint unsigned NOT NOT NULL,
        secret_hex char(64) NOT NULL,
        actualizado_en datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    mysqli_query($conexion, "CREATE TABLE IF NOT EXISTS licencia_offline_cache (
        id tinyint unsigned NOT NOT NULL,
        installation_id varchar(36) NOT NULL,
        license_type varchar(20) NOT NULL,
        status varchar(20) NOT NULL,
        expires_at datetime NULL,
        checked_at datetime NOT NULL,
        offline_until datetime NOT NULL,
        payload text NOT NULL,
        signature char(64) NOT NULL,
        actualizado_en datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function posOfflineSecret(mysqli $conexion)
{
    posOfflineEnsureTables($conexion);

    $configured = getenv('POS_LICENSE_OFFLINE_SECRET');
    if (is_string($configured) && strlen(trim($configured)) >= 32) {
        return trim($configured);
    }

    $result = mysqli_query($conexion, 'SELECT secret_hex FROM licencia_offline_secret WHERE id = 1 LIMIT 1');
    $row = $result ? mysqli_fetch_assoc($result) : null;
    if ($row && preg_match('/^[0-9a-f]{64}$/i', (string) $row['secret_hex'])) {
        return strtolower((string) $row['secret_hex']);
    }

    $secret = bin2hex(random_bytes(32));
    $stmt = mysqli_prepare($conexion, 'INSERT INTO licencia_offline_secret (id, secret_hex) VALUES (1, ?) ON DUPLICATE KEY UPDATE secret_hex = VALUES(secret_hex)');
    if (!$stmt) {
        throw new RuntimeException('No se pudo preparar la caché offline de licencias.');
    }
    mysqli_stmt_bind_param($stmt, 's', $secret);
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
    if (!$ok) {
        throw new RuntimeException('No se pudo crear la clave de integridad offline.');
    }

    return $secret;
}

function posOfflineNormaliseDate($value)
{
    if (!is_string($value) && !is_numeric($value)) {
        return null;
    }
    $value = trim((string) $value);
    if ($value === '' || $value === '1970-01-01') {
        return null;
    }
    $timestamp = strtotime($value);
    return $timestamp === false ? null : gmdate('Y-m-d H:i:s', $timestamp);
}

function posOfflineSave(mysqli $conexion, array $installation, array $license)
{
    if (!isset($license['status']) || strtolower((string) $license['status']) !== 'active') {
        posOfflineClear($conexion);
        return false;
    }

    $type = isset($license['license_type']) ? strtolower(trim((string) $license['license_type'])) : 'demo';
    if (!in_array($type, array('demo', 'annual', 'vip'), true)) {
        posOfflineClear($conexion);
        return false;
    }

    $expires = posOfflineNormaliseDate(isset($license['expires_at']) ? $license['expires_at'] : null);
    $now = gmdate('Y-m-d H:i:s');

    if ($type === 'vip' && $expires === null) {
        $graceDays = (int) getenv('POS_LICENSE_OFFLINE_VIP_GRACE_DAYS');
        if ($graceDays < 1) {
            $graceDays = 7;
        }
        $offlineUntil = gmdate('Y-m-d H:i:s', time() + ($graceDays * 86400));
    } elseif ($expires !== null) {
        $offlineUntil = $expires;
    } else {
        posOfflineClear($conexion);
        return false;
    }

    $payload = array(
        'v' => 1,
        'installation_id' => strtolower((string) $installation['installation_id']),
        'license_type' => $type,
        'status' => 'active',
        'expires_at' => $expires,
        'checked_at' => $now,
        'offline_until' => $offlineUntil
    );

    $payloadJson = json_encode($payload, JSON_UNESCAPED_SLASHES);
    if ($payloadJson === false) {
        throw new RuntimeException('No se pudo preparar la caché offline de licencias.');
    }

    $secret = posOfflineSecret($conexion);
    $signature = hash_hmac('sha256', $payloadJson, $secret);

    posOfflineEnsureTables($conexion);
    $stmt = mysqli_prepare($conexion, "INSERT INTO licencia_offline_cache
        (id, installation_id, license_type, status, expires_at, checked_at, offline_until, payload, signature)
        VALUES (1, ?, ?, 'active', ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
        installation_id = VALUES(installation_id), license_type = VALUES(license_type),
        status = VALUES(status), expires_at = VALUES(expires_at), checked_at = VALUES(checked_at),
        offline_until = VALUES(offline_until), payload = VALUES(payload), signature = VALUES(signature),
        actualizado_en = CURRENT_TIMESTAMP");
    if (!$stmt) {
        throw new RuntimeException('No se pudo guardar la caché offline de licencias.');
    }

    mysqli_stmt_bind_param(
        $stmt,
        'sssssss',
        $payload['installation_id'],
        $payload['license_type'],
        $expires,
        $now,
        $offlineUntil,
        $payloadJson,
        $signature
    );
    $ok = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if (!$ok) {
        throw new RuntimeException('No se pudo persistir la caché offline de licencias.');
    }

    return true;
}

function posOfflineRead(mysqli $conexion, array $installation)
{
    posOfflineEnsureTables($conexion);

    $result = mysqli_query($conexion, 'SELECT installation_id, payload, signature FROM licencia_offline_cache WHERE id = 1 LIMIT 1');
    $row = $result ? mysqli_fetch_assoc($result) : null;
    if (!$row) {
        return null;
    }

    $payloadJson = (string) $row['payload'];
    $signature = (string) $row['signature'];
    $payload = json_decode($payloadJson, true);
    if (!is_array($payload) || !is_string($payloadJson) || !preg_match('/^[0-9a-f]{64}$/i', $signature)) {
        return null;
    }

    $secret = posOfflineSecret($conexion);
    if (!hash_equals(strtolower($signature), hash_hmac('sha256', $payloadJson, $secret))) {
        return null;
    }

    if (!isset($payload['v'], $payload['installation_id'], $payload['license_type'], $payload['status'],
               $payload['checked_at'], $payload['offline_until']) || (int) $payload['v'] !== 1) {
        return null;
    }

    if (strtolower((string) $payload['installation_id']) !== strtolower((string) $installation['installation_id'])) {
        return null;
    }
    if ((string) $payload['status'] !== 'active') {
        return null;
    }

    $checkedAt = strtotime((string) $payload['checked_at']);
    $offlineUntil = strtotime((string) $payload['offline_until']);
    $now = time();

    if ($checkedAt === false || $offlineUntil === false) {
        return null;
    }
    // Rechaza cachés con reloj adelantado o retrocedido de forma anormal.
    if ($checkedAt > $now + 300 || $now + 86400 < $checkedAt) {
        return null;
    }
    if ($now > $offlineUntil) {
        posOfflineClear($conexion);
        return null;
    }

    if (isset($payload['expires_at']) && $payload['expires_at'] !== null) {
        $expires = strtotime((string) $payload['expires_at']);
        if ($expires === false || $now > $expires) {
            posOfflineClear($conexion);
            return null;
        }
    }

    $payload['source'] = 'offline-cache';
    $remaining = max(0, (int) ceil(($offlineUntil - $now) / 86400));
    $payload['remaining_days'] = $remaining;

    return $payload;
}

function posOfflineClear(mysqli $conexion)
{
    posOfflineEnsureTables($conexion);
    mysqli_query($conexion, 'DELETE FROM licencia_offline_cache WHERE id = 1');
}

function posOfflineAddVipSupport(mysqli $conexion)
{
    // Intento opcional para instalaciones nuevas o existentes; no modifica licencias.
    mysqli_query($conexion, "ALTER TABLE licencia_offline_cache MODIFY license_type varchar(20) NOT NULL");
}
?>
