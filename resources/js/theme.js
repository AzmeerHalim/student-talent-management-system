const root = document.documentElement;
const selector = '[data-theme-toggle]';
const storageKey = 'talentsys_theme';
let switchingTheme = false;

export function syncThemeControls() {
    const dark = root.dataset.theme === 'dark';
    document.querySelectorAll(selector).forEach((button) => {
        button.setAttribute('aria-pressed', String(dark));
        button.title = dark ? button.dataset.lightTitle : button.dataset.darkTitle;
        button.hidden = false;
    });
}

function applyTheme(theme) {
    root.dataset.theme = theme;
    try {
        localStorage.setItem(storageKey, theme);
    } catch {}

    const meta = document.querySelector('meta[name="theme-color"]');
    if (meta) meta.content = theme === 'dark' ? meta.dataset.darkColor : meta.dataset.lightColor;

    syncThemeControls();
    for (const chart of Object.values(window.Chart?.instances ?? {})) chart.update('none');
}

document.addEventListener('click', async (event) => {
    if (!event.target.closest?.(selector) || switchingTheme) return;

    const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)').matches;

    switchingTheme = true;
    try {
        if (!reducedMotion && document.startViewTransition) {
            await document.startViewTransition(() => applyTheme(theme)).updateCallbackDone;
        } else if (!reducedMotion) {
            root.classList.add('theme-changing');
            // Let the browser apply the transition before changing the colours.
            getComputedStyle(root).transitionDuration;
            applyTheme(theme);
            await new Promise((resolve) => setTimeout(resolve, 180));
        } else {
            applyTheme(theme);
        }
    } finally {
        root.classList.remove('theme-changing');
        switchingTheme = false;
    }
});
