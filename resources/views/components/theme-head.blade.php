<meta name="theme-color" content="#4f46e5" data-light-color="#4f46e5" data-dark-color="#20293a">
<script>
    (() => {
        const root = document.documentElement;
        try {
            if (localStorage.getItem('talentsys_theme') === 'dark') {
                root.dataset.theme = 'dark';
                const meta = document.querySelector('meta[name="theme-color"]');
                meta.content = meta.dataset.darkColor;
            }
        } catch {}

        // Chart.js resolves these scriptable colours again when the theme changes.
        window.talentSysChartColor = (light, token) => () => root.dataset.theme === 'dark'
            ? getComputedStyle(root).getPropertyValue(`--theme-chart-${token}`).trim() || light
            : light;
    })();
</script>
