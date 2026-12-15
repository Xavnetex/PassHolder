(() => {
    const root = document.documentElement;
    const color = document.querySelector('meta[name="theme-color"]');
    function apply(value) {
        const light = value === 'light';
        root.dataset.theme = light ? 'light' : 'dark';
        color.content = light ? '#ffffff' : '#0b0b0b';
        const label = light ? 'Switch to dark theme' : 'Switch to light theme';
        document.querySelectorAll('.theme').forEach(button => {
            button.title = label;
            button.setAttribute('aria-label', label);
        });
    }
    function restore() {
        try { apply(localStorage.getItem('theme')); }
        catch { apply(root.dataset.theme); }
    }
    restore();
    document.addEventListener('DOMContentLoaded', () => {
        apply(root.dataset.theme);
        document.querySelectorAll('.theme').forEach(button => {
            button.onclick = () => {
                apply(root.dataset.theme === 'light' ? 'dark' : 'light');
                try { localStorage.setItem('theme', root.dataset.theme); } catch {}
            };
        });
    });
    window.addEventListener('storage', e => {
        if (e.key === 'theme' || e.key === null) restore();
    });
    window.addEventListener('pageshow', e => { if (e.persisted) restore(); });
})();
