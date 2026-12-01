<?php
/**
 * Panel para convertir el periodo demo en una licencia anual.
 * Se incluye únicamente mientras esta instalación permanezca en demo.
 */
$licensePanelId = htmlspecialchars((string) ($installation['installation_id'] ?? ''), ENT_QUOTES, 'UTF-8');
$licensePanelStatus = htmlspecialchars((string) ($licenciaActual['status'] ?? ''), ENT_QUOTES, 'UTF-8');
$licensePanelExpiry = '';
if (!empty($licenciaActual['expires_at'])) {
    $licensePanelExpiry = date('d/m/Y', strtotime((string) $licenciaActual['expires_at']));
}
?>
<section class="glass-card" aria-labelledby="license-panel-title" style="margin-top:30px;">
    <div class="card-title" id="license-panel-title"><i class="fa-solid fa-key"></i> Licencia del cliente</div>
    <p style="font-size:.82rem;color:#64748b;margin:0 0 18px;">Comparte el UUID con el proveedor para emitir una licencia. Después, pega aquí la clave anual otorgada para convertir la activación demo en una licencia anual.</p>

    <label for="license-installation-id">UUID de esta instalación</label>
    <div style="display:flex;gap:8px;align-items:center;margin-bottom:12px;">
        <input id="license-installation-id" type="text" readonly value="<?= $licensePanelId ?>" style="font-family:monospace;">
        <button type="button" class="plan-save" onclick="posCopyLicenseUuid()" style="white-space:nowrap;">Copiar</button>
    </div>

    <div class="plan-status ok" role="status" style="margin-bottom:14px;">
        <strong>Estado:</strong> <?= $licensePanelStatus === 'active' ? 'Versión demo activa' : $licensePanelStatus ?>
        <?php if ($licensePanelExpiry !== ''): ?> · <strong>Vence:</strong> <?= htmlspecialchars($licensePanelExpiry, ENT_QUOTES, 'UTF-8') ?><?php endif; ?>
    </div>

    <form id="pos-annual-license-form" style="max-width:520px;">
        <label for="pos-annual-license-key">Licencia otorgada al cliente</label>
        <input id="pos-annual-license-key" name="key_cliente" type="text" required autocomplete="off" placeholder="Pega aquí la clave anual">
        <button id="pos-annual-license-submit" type="submit" class="btn-red-hud" style="margin-top:10px;">Activar licencia anual</button>
        <div id="pos-annual-license-message" role="status" aria-live="polite" style="font-size:.8rem;margin-top:8px;"></div>
    </form>
</section>
<script>
async function posCopyLicenseUuid() {
    const field = document.getElementById('license-installation-id');
    try {
        await navigator.clipboard.writeText(field.value);
    } catch (error) {
        field.select();
        document.execCommand('copy');
    }
}

document.getElementById('pos-annual-license-form').addEventListener('submit', async function (event) {
    event.preventDefault();
    const button = document.getElementById('pos-annual-license-submit');
    const message = document.getElementById('pos-annual-license-message');
    button.disabled = true;
    message.textContent = 'Validando licencia…';
    message.style.color = '#64748b';

    try {
        const response = await fetch('validar_licencia.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({
                activar_licencia: '1',
                key_cliente: document.getElementById('pos-annual-license-key').value
            })
        });
        const result = await response.json();
        if (!response.ok || result.status !== 'success') {
            throw new Error(result.message || 'No se pudo activar la licencia.');
        }
        message.textContent = result.message || 'Licencia anual activada.';
        message.style.color = '#047857';
        window.location.reload();
    } catch (error) {
        message.textContent = error.message || 'No se pudo conectar con el servicio de licencias.';
        message.style.color = '#b91c1c';
        button.disabled = false;
    }
});
</script>
