<?php
/**
 * Aviso de actualización disponible para cualquier módulo que cargue el menú compartido.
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
        background: #eff6ff;
        font-weight: 700;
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
    .pos-update-toast {
        position: fixed;
        z-index: 20001;
        right: 20px;
        bottom: 20px;
        width: min(440px, calc(100vw - 40px));
        padding: 16px 18px;
        border: 1px solid #bfdbfe;
        border-radius: 12px;
        color: #1e293b;
        background: #eff6ff;
        box-shadow: 0 12px 32px rgba(15, 23, 42, .2);
        font: 14px/1.5 Inter, Arial, sans-serif;
    }
    .pos-update-toast a { color: #1d4ed8; font-weight: 700; }
    @media (max-width: 480px) {
        .pos-update-modal { padding: 22px; }
        .pos-update-actions { flex-direction: column-reverse; }
        .pos-update-actions button, .pos-update-actions a { width: 100%; }
        .pos-update-toast { right: 12px; bottom: 12px; width: calc(100vw - 24px); }
    }
</style>
<div class="pos-update-overlay" id="pos-update-overlay" hidden>
    <section class="pos-update-modal" role="dialog" aria-modal="true" aria-labelledby="pos-update-title">
        <h2 id="pos-update-title">Hay una actualización disponible</h2>
        <p id="pos-update-summary"></p>
        <div class="pos-update-version" id="pos-update-version"></div>
        <div class="pos-update-notes" id="pos-update-notes" hidden></div>
        <p>Guarda tu trabajo antes de instalar. La instalación reemplaza archivos del sistema y la opción de aplicar cambios está disponible solo para administradores.</p>
        <div class="pos-update-actions">
            <button type="button" class="pos-update-later" id="pos-update-later">Más tarde</button>
            <a href="actualizar_sistema.php" id="pos-update-install" hidden>Revisar e instalar</a>
        </div>
    </section>
</div>
<div class="pos-update-toast" id="pos-update-toast" role="status" aria-live="polite" hidden>
    De acuerdo. No volveremos a mostrar este aviso para esta versión. Puedes actualizar cuando quieras desde
    <a href="actualizaciones.php">Actualizaciones</a>.
</div>
<script>
(() => {
    const overlay = document.getElementById('pos-update-overlay');
    if (!overlay) return;

    const cacheKey = 'pos-update-check-cache-v1';
    const dismissedKey = 'pos-update-dismissed-version-v2';
    const legacyDismissedKey = 'pos-update-dismissed-version-v1';
    const checkInterval = 5 * 60 * 1000;
    let lastCheck = 0;
    let toastTimer = null;

    function wasDismissed(version) {
        try {
            if (localStorage.getItem(dismissedKey) === version) return true;
            // Migra el descarte de sesión anterior para no volver a molestar inmediatamente.
            if (sessionStorage.getItem(legacyDismissedKey) === version) {
                localStorage.setItem(dismissedKey, version);
                return true;
            }
        } catch (error) {
            // Si el almacenamiento persistente está bloqueado, se usa la sesión como alternativa.
            try {
                return sessionStorage.getItem(legacyDismissedKey) === version;
            } catch (sessionError) {
                return false;
            }
        }
        return false;
    }

    function displayUpdate(data) {
        if (!data || !data.available || !data.version || wasDismissed(data.version)) return;

        overlay.dataset.version = data.version;
        document.getElementById('pos-update-summary').textContent =
            'La versión instalada es ' + data.current_version + '. Hay una nueva versión estable:';
        document.getElementById('pos-update-version').textContent = data.tag || data.version;
        const notes = document.getElementById('pos-update-notes');
        notes.textContent = data.release_notes || '';
        notes.hidden = !data.release_notes;
        document.getElementById('pos-update-install').hidden = !data.can_install;
        overlay.hidden = false;
        document.getElementById('pos-update-later').focus();
    }

    function checkForUpdate(force) {
        const now = Date.now();
        if (!force && now - lastCheck < checkInterval) return;
        lastCheck = now;

        try {
            const cached = JSON.parse(localStorage.getItem(cacheKey) || 'null');
            if (cached && now - cached.checkedAt < checkInterval) {
                displayUpdate(cached.data);
                return;
            }
        } catch (error) {
            // Si el almacenamiento del navegador no está disponible, se consulta el servidor.
        }

        fetch('api_comprobar_actualizacion.php', {
            method: 'GET',
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json' },
            cache: 'no-store'
        })
            .then(response => response.ok ? response.json() : null)
            .then(data => {
                if (!data || !data.ok) return;
                try {
                    localStorage.setItem(cacheKey, JSON.stringify({ checkedAt: Date.now(), data }));
                } catch (error) {
                    // El aviso funciona también si el navegador bloquea el almacenamiento.
                }
                displayUpdate(data);
            })
            .catch(() => {
                // No se interrumpe el uso del POS si GitHub o Internet no están disponibles.
            });
    }

    document.getElementById('pos-update-later').addEventListener('click', () => {
        const version = overlay.dataset.version || '';
        if (version !== '') {
            try {
                localStorage.setItem(dismissedKey, version);
            } catch (error) {
                try { sessionStorage.setItem(legacyDismissedKey, version); } catch (sessionError) { /* almacenamiento no disponible */ }
            }
        }
        overlay.hidden = true;
        const toast = document.getElementById('pos-update-toast');
        toast.hidden = false;
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => { toast.hidden = true; }, 10000);
    });
    overlay.addEventListener('click', event => {
        if (event.target === overlay) document.getElementById('pos-update-later').click();
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && !overlay.hidden) {
            document.getElementById('pos-update-later').click();
        }
    });

    checkForUpdate(true);
    window.setInterval(() => checkForUpdate(true), checkInterval);
})();
</script>
