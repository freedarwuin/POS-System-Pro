(() => {
    const key = 'pos-theme';
    const select = document.getElementById('pos-theme-select');
    const media = window.matchMedia('(prefers-color-scheme: dark)');

    function resolveTheme(mode) {
        if (mode === 'system') {
            return media.matches ? 'dark' : 'light';
        }
        return mode === 'dark' ? 'dark' : 'light';
    }

    function applyTheme(mode, persist = true) {
        const normalized = ['light', 'dark', 'system'].includes(mode) ? mode : 'system';
        document.documentElement.dataset.posTheme = resolveTheme(normalized);
        document.documentElement.dataset.posThemeMode = normalized;
        if (persist) localStorage.setItem(key, normalized);
        if (select) select.value = normalized;

        document.dispatchEvent(new CustomEvent('pos-theme-change', {
            detail: {
                mode: normalized,
                theme: resolveTheme(normalized)
            }
        }));
    }

    applyTheme(localStorage.getItem(key) || 'system', false);

    select?.addEventListener('change', event => {
        applyTheme(event.target.value);
    });

    media.addEventListener?.('change', () => {
        if ((localStorage.getItem(key) || 'system') === 'system') {
            applyTheme('system', false);
        }
    });
})();
