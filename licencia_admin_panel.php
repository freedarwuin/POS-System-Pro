<?php
/**
 * Panel administrativo para activar una licencia anual y compartir el UUID
 * persistente de esta instalación con el proveedor de licencias.
 */
if (($_SESSION['rol'] ?? '') !== 'Admin' || !isset($conexion) || !($conexion instanceof mysqli)) {
    return;
}

require_once __DIR__ . '/supabase/license_client.php';
require_once __DIR__ . '/supabase/license_display.php';

$licensePanelUuid = '';
$licensePanelError = '';
try {
    $licensePanelInstallation = posLicenseInstallationId($conexion);
    $licensePanelUuid = (string) $licensePanelInstallation['installation_id'];
} catch (Throwable $e) {
    error_log('[licencia_admin_panel] ' . $e->getMessage());
    $licensePanelError = 'No se pudo obtener el UUID. Revisa la conexión con la base de datos.';
}

$licensePanelDisplay = null;
if (isset($licenciaActual) && is_array($licenciaActual)) {
    $licensePanelDisplay = posLicenseDisplay($licenciaActual);
}
?>
<template id="license-admin-panel-template">
    <section class="glass-card license-admin-card" aria-labelledby="license-admin-title">
        <div class="card-title" id="license-admin-title"><i class="fa-solid fa-key" aria-hidden="true"></i> Licencia del cliente</div>
        <p class="license-admin-description">Comparte el UUID con el proveedor para emitir una licencia. Después, pega aquí la clave anual otorgada para convertir la activación demo en una licencia anual.</p>

        <div class="license-admin-field-label">UUID DE ESTA INSTALACIÓN</div>
        <div class="license-admin-uuid-row">
            <code id="license-admin-uuid"><?php echo htmlspecialchars($licensePanelUuid !== '' ? $licensePanelUuid : $licensePanelError, ENT_QUOTES, 'UTF-8'); ?></code>
            <?php if ($licensePanelUuid !== ''): ?>
                <button class="license-admin-copy" type="button" id="license-admin-copy" aria-label="Copiar UUID" title="Copiar UUID"><i class="fa-regular fa-copy" aria-hidden="true"></i> Copiar</button>
            <?php endif; ?>
        </div>

        <?php if ($licensePanelDisplay !== null): ?>
            <div class="license-admin-status" role="status"><strong>Estado:</strong> <?php echo htmlspecialchars($licensePanelDisplay['label'], ENT_QUOTES, 'UTF-8'); ?><?php if ($licensePanelDisplay['detail'] !== ''): ?> · <strong>Vence:</strong> <?php echo htmlspecialchars($licensePanelDisplay['detail'], ENT_QUOTES, 'UTF-8'); ?><?php endif; ?></div>
        <?php endif; ?>

        <form id="license-admin-form" class="license-admin-form">
            <div class="form-group">
                <label for="license-admin-key">Licencia otorgada al cliente</label>
                <input id="license-admin-key" name="key_cliente" type="text" autocomplete="off" placeholder="Pega aquí la clave de activación anual" required>
            </div>
            <button type="submit" class="btn-red-hud" id="license-admin-submit" <?php echo $licensePanelUuid === '' ? 'disabled' : ''; ?>>Activar licencia anual</button>
            <p id="license-admin-feedback" class="license-admin-feedback" role="status" aria-live="polite"></p>
        </form>
    </section>
</template>

<style>
    .license-admin-card { grid-column: 1 / -1; }
    .license-admin-description { margin: -10px 0 20px; color: #64748b; font-size: .86rem; line-height: 1.6; }
    .license-admin-field-label { margin-bottom: 7px; color: #64748b; font-size: .7rem; font-weight: 800; letter-spacing: .04em; }
    .license-admin-uuid-row { display: flex; align-items: stretch; gap: 8px; margin-bottom: 14px; }
    .license-admin-uuid-row code { flex: 1; min-width: 0; padding: 12px 14px; border: 1px solid #dbe3ef; border-radius: 12px; background: #f8fafc; color: #4338ca; overflow-wrap: anywhere; font-size: .88rem; }
    .license-admin-copy { border: 0; border-radius: 12px; padding: 0 14px; background: #334155; color: #fff; font-weight: 700; cursor: pointer; }
    .license-admin-status { margin: 0 0 16px; padding: 11px 13px; border-radius: 10px; background: #f1f5f9; color: #334155; font-size: .82rem; }
    .license-admin-form { max-width: 620px; }
    .license-admin-feedback { min-height: 1.2em; margin: 10px 0 0; font-size: .82rem; }
    .license-admin-feedback.is-error { color: #b91c1c; }
    .license-admin-feedback.is-success { color: #047857; }
    #license-admin-submit:disabled { opacity: .65; cursor: not-allowed; }
    @media (max-width: 700px) { .license-admin-uuid-row { flex-direction: column; } .license-admin-copy { min-height: 42px; } }
</style>
<script>
(() => {
    const mountPanel = () => {
        const template = document.getElementById('license-admin-panel-template');
        const grid = document.querySelector('.config-grid');
        if (!template || !grid || document.getElementById('license-admin-form')) return;
        grid.insertBefore(template.content.cloneNode(true), grid.firstChild);

        const copyButton = document.getElementById('license-admin-copy');
        copyButton?.addEventListener('click', async () => {
            const uuid = document.getElementById('license-admin-uuid')?.textContent?.trim();
            if (!uuid) return;
            const feedback = document.getElementById('license-admin-feedback');
            try {
                await navigator.clipboard.writeText(uuid);
                feedback.textContent = 'UUID copiado. Compártelo con el proveedor para generar la licencia.';
                feedback.className = 'license-admin-feedback is-success';
            } catch (error) {
                feedback.textContent = 'No se pudo copiar automáticamente. Selecciona y copia el UUID manualmente.';
                feedback.className = 'license-admin-feedback is-error';
            }
        });

        const form = document.getElementById('license-admin-form');
        form?.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = document.getElementById('license-admin-submit');
            const feedback = document.getElementById('license-admin-feedback');
            const key = document.getElementById('license-admin-key').value.trim();
            if (!key) return;

            button.disabled = true;
            button.textContent = 'Validando licencia…';
            feedback.textContent = '';
            feedback.className = 'license-admin-feedback';
            try {
                const response = await fetch('validar_licencia.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: new URLSearchParams({ activar_licencia: '1', key_cliente: key }).toString()
                });
                const result = await response.json();
                if (!response.ok || result.status !== 'success') {
                    throw new Error(result.message || 'No se pudo activar la licencia.');
                }
                feedback.textContent = result.message || 'Licencia anual activada correctamente.';
                feedback.className = 'license-admin-feedback is-success';
                document.getElementById('license-admin-key').value = '';
                window.setTimeout(() => window.location.reload(), 1200);
            } catch (error) {
                feedback.textContent = error.message || 'No se pudo contactar con el servicio de licencias.';
                feedback.className = 'license-admin-feedback is-error';
                button.disabled = false;
                button.textContent = 'Activar licencia anual';
            }
        });
    };
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', mountPanel, { once: true });
    } else {
        mountPanel();
    }
})();
</script>
