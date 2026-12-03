<?php
/**
 * Estado compartido para avisar actualizaciones y mantenimiento.
 * El archivo es oculto y debe mantenerse fuera de los ZIP publicados.
 */

function posUpdateMaintenancePath(): string
{
    return __DIR__ . DIRECTORY_SEPARATOR . '.pos_update_maintenance.json';
}

function posUpdateMaintenanceRead(): array
{
    $path = posUpdateMaintenancePath();
    if (!is_file($path)) {
        return ['active' => false];
    }

    $data = json_decode((string) @file_get_contents($path), true);
    return is_array($data) && ($data['active'] ?? false)
        ? $data
        : ['active' => false];
}

function posUpdateMaintenanceSet(string $targetVersion, string $startedBy): void
{
    $path = posUpdateMaintenancePath();
    $temporary = $path . '.tmp-' . bin2hex(random_bytes(6));
    $data = [
        'active' => true,
        'target_version' => $targetVersion,
        'started_by' => $startedBy,
        'started_at' => gmdate('c'),
        'message' => 'Se está aplicando una actualización del sistema. Finaliza la operación actual y espera antes de continuar.',
    ];

    if (file_put_contents($temporary, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) === false) {
        throw new RuntimeException('No se pudo registrar el estado de mantenimiento.');
    }

    if (!@rename($temporary, $path)) {
        @unlink($temporary);
        throw new RuntimeException('No se pudo publicar el estado de mantenimiento.');
    }
}

function posUpdateMaintenanceClear(): void
{
    $path = posUpdateMaintenancePath();
    $temporary = $path . '.tmp-' . bin2hex(random_bytes(6));
    $data = ['active' => false, 'finished_at' => gmdate('c')];

    if (file_put_contents($temporary, json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX) !== false) {
        @rename($temporary, $path);
    }
}
