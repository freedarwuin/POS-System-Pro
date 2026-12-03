<?php
/**
 * Aviso compartido de actualización disponible y estado de mantenimiento.
 */
?>
<style>
    .pos-update-overlay[hidden], .pos-update-toast[hidden] { display: none; }
    .pos-update-overlay {
        position: fixed;
        inset: 0;
        z-index: 20000;
        display: grid;
        place-items: center;
        padding: 18px;
        background: rgba(15, 23, 42, .76);
        backdrop-filter: blur(5px);
    }
    .pos-update-modal {
        width: min(100%, 480px);
        max-height: min(85vh, 640px);
        overflow-y: auto;
        padding: 28px;
        border: 1px solid #e2e8f0;
        border-radius: 18px;
        color: #1e293b;
        background: #fff;
        box-shadow: 0 24px 80px rgba(0, 0, 0, .35);
        font-family: Inter, Arial, sans-serif;
    }
    .pos-update-modal h2 { margin: 0 0 10px; font-size: 22px; }
    .pos-update-modal p { margin: 0 0 14px; color: #64748b; line-height: 1.55; }
    .pos-update-version {
        display: inline-block;
        margin: 0 0 14px;
        padding: 7px 11px;
        border-radius: 999px;
        color: #1d4ed8;
        background: #eff6fe;
        font-weight: 700;
    }
    .pos-update-modal--maintenance .pos-update-version {
        color: #854d0e;
        background: #fef3c7;
    }
    .pos-update-notes {
        max-height: 180px;
        margin: 0 0 16px;
        padding: 12px;
        overflow-y: auto;
        border-radius: 10px;
        color: #475569;
        background: #f8fafc;
        white-space: pre-wrap;
        overflow-wrap: anywhere;
        font-size: 13px;
    }
    .pos-update-actions { display: flex; flex-wrap: wrap; justify-content: flex-end; gap: 9px; }
    .pos-update-actions button, .pos-update-actions a {
        display: inline-flex;
        min-height: 42px;
        align-items: center;
        justify-content: center;
        padding: 10px 15px;
        border: 0;
        border-radius: 9px;
        color: #fff;
        background: #2563eb;
        cursor: pointer;
        font: inherit;
        font-weight: 700;
        text-decoration: none;
    }
    .pos-update-actions .pos-update-later { color: #334155; background: #e2e8f0; }
    @media (max-width: 480px) {
        .pos-update-modal { padding: 22px; }
        .pos-update-actions { flex-direction: column-reverse; }
        .pos-update-actions button, .pos-update-actions a { width: 100%; }
    }
</style>
<div class="pos-update-overlay" id="pos-update-overlay" hidden>
    <section class="pos-update-modal" id="pos-update-modal" role="dialog" aria-modal="true" aria-labelledby="pos-update-title">
        <h2 id="pos-update-title">Hay una actualización disponible</h2>
        <p id="pos-update-summary"></p>
        <div class="pos-update-version" id="pos-update-version"></div>
        <div class="pos-update-notes" id="pos-update-notes" hidden></div>
        <p id="pos-update-warning">Guarda tu trabajo antes de instalar. La instalación reemplaza archivos del sistema y está disponible solo para administradores.</p>
        <div class="pos-update-actions">
            <button type="button" class="pos-update-later" id="pos-update-later">Más tarde</button>
            <a href="actualizar_sistema.php" id="pos-update-install" hidden>Revisar e instalar</a>
        </div>
    </section>
</div>
<script>
(() => {
    const overlay = document.getElementById('pos-update-overlay');
    const modal = document.getElementById('pos-update-modal');
    if (!overlay || !modal) return;

    const cacheKey = 'pos-update-check-cache-v1';
    const dismissedKey = 'pos-update-dismissed-version-v2';
    const checkInterval = 5 * 60 * 1000;
    let lastCheck = 0;

    function wasDismissed(version) {
        try { return localStorage.getItem(dismissedKey) === version; }
        catch (error) { return false; }
    }

    function displayState(data) {
        if (!data || !data.ok) {
            overlay.hidden = true;
            return;
        }

        const maintenance = Boolean(data.maintenance_active);
        if (maintenance) {
            modal.classList.add('pos-update-modal--maintenance');
            document.getElementById('pos-update-title').textContent = 'Sistema en mantenimiento';
            document.getElementById('pos-update-summary').textContent =
                'Se está aplicando una actualización. Finaliza tu operación y espera antes de continuar.';
            document.getElementById('pos-update-version').textContent =
                data.target_version ? 'Versión objetivo: ' + data.target_version : 'Actualización en curso';
            const notes = document.getElementById('pos-update-notes');
            notes.textContent = data.release_notes || 'No hay una operación disponible hasta finalizar el mantenimiento.';
            notes.hidden = false;
            document.getElementById('pos-update-warning').textContent =
                'Las acciones de instalación están deshabilitadas mientras el mantenimiento permanece activo.';
            document.getElementById('pos-update-install').hidden = true;
            document.getElementById('pos-update-later').textContent = 'Entendido';
            overlay.dataset.version = '';
            overlay.hidden = false;
            document.getElementById('pos-update-later').focus();
            return;
        }

        modal.classList.remove('pos-update-modal--maintenance');
        if (!data.available || !data.version) {
            overlay.hidden = true;
            return;
        }
        if (wasDismissed(data.version)) {
            overlay.hidden = true;
            return;
        }

        document.getElementById('pos-update-title').textContent = 'Hay una actualización disponible';
        document.getElementById('pos-update-summary').textContent =
            'La versión instalada es ' + data.current_version + '. Hay una nueva versión estable:';
        document.getElementById('pos-update-version').textContent = data.tag || data.version;
        const notes = document.getElementById('pos-update-notes');
        notes.textContent = data.release_notes || '';
        notes.hidden = !data.release_notes;
        document.getElementById('pos-update-warning').textContent =
            'Guarda tu trabajo antes de instalar. La instalación reemplaza archivos del sistema y está disponible solo para administradores.';
        document.getElementById('pos-update-install').hidden = !data.can_install;
        document.getElementById('pos-update-later').textContent = 'Más tarde';
        overlay.dataset.version = data.version;
        overlay.hidden = false;
        document.getElementById('pos-update-later').focus();
    }

    function checkForUpdate(force) {
        const now = Date.now();
        if (!force && now - lastCheck < checkInterval) return;
        lastCheck = now;

        fetch('api_comprobar_actualizacion.php', {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
            cache: 'no-store'
        })
            .then(response => response.ok ? response.json() : null)
            .then(data => {
                if (!data || !data.ok) return;
                try { localStorage.setItem(cacheKey, JSON.stringify({ checkedAt: Date.now(), data })); } catch (error) {}
                displayState(data);
            })
            .catch(() => {
                // El POS sigue funcionando si GitHub o la API no están disponibles.
                overlay.hidden = true;
            });
    }

    document.getElementById('pos-update-later').addEventListener('click', () => {
        const version = overlay.dataset.version || '';
        if (version !== '') {
            try { localStorage.setItem(dismissedKey, version); } catch (error) {}
        }
        overlay.hidden = true;
    });

    overlay.addEventListener('click', event => {
        if (event.target === overlay) document.getElementById('pos-update-later').click();
    });

    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !overlay.hidden) document.getElementById('pos-update-later').click();
    });

    checkForUpdate(true);
    window.setInterval(() => checkForUpdate(true), checkInterval);
})();
</script>
