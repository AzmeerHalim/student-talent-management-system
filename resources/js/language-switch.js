import { syncThemeControls } from './theme';

const switchSelector = 'form[data-language-switch]';
const stateSelector = '[data-language-state]';
const chartScriptSelector = 'script[data-page-charts]';
let switching = false;

function formFields() {
    const fields = new Map();

    document.querySelectorAll('input:not([type="hidden"]), textarea, select').forEach((field) => {
        const name = field.name || field.id || field.getAttribute('x-model');
        if (!name || field.readOnly || field.disabled) return;

        const choice = ['checkbox', 'radio'].includes(field.type) ? field.value : '';
        const key = JSON.stringify([field.form?.action, name, choice]);
        if (!fields.has(key)) fields.set(key, []);
        fields.get(key).push(field);
    });

    return fields;
}

function restoreField(source, target) {
    if (target.type === 'file') {
        target.files = source.files;
    } else if (['checkbox', 'radio'].includes(target.type)) {
        target.checked = source.checked;
    } else if (target.multiple && target instanceof HTMLSelectElement) {
        const selected = new Set([...source.selectedOptions].map((option) => option.value));
        for (const option of target.options) option.selected = selected.has(option.value);
    } else {
        if (target instanceof HTMLSelectElement && ![...target.options].some((option) => option.value === source.value)) return;
        target.value = source.value;
    }

    if (!target.hasAttribute('onchange')) {
        target.dispatchEvent(new Event('input', { bubbles: true }));
        target.dispatchEvent(new Event('change', { bubbles: true }));
    }
}

async function renderPage(page, locale, restoreFocus) {
    const alpine = window.Alpine;
    const previousFields = formFields();
    const position = { left: window.scrollX, top: window.scrollY, behavior: 'instant' };
    const state = new Map([...document.querySelectorAll(stateSelector)].map((element) => [
        element.id,
        Object.fromEntries(element.dataset.languageState.split(' ').map((key) => [key, alpine.$data(element)[key]])),
    ]));

    document.querySelectorAll('canvas').forEach((canvas) => window.Chart?.getChart(canvas)?.destroy());

    alpine.mutateDom(() => {
        alpine.destroyTree(document.body);
        document.body.replaceWith(document.adoptNode(page.body));
        document.documentElement.lang = locale;
        document.title = page.title;
        const token = document.querySelector('meta[name="csrf-token"]');
        const nextToken = page.querySelector('meta[name="csrf-token"]');
        if (token && nextToken) token.content = nextToken.content;
        alpine.initTree(document.body);

        document.querySelectorAll(stateSelector).forEach((element) => {
            if (state.has(element.id)) Object.assign(alpine.$data(element), state.get(element.id));
        });
    });

    syncThemeControls();

    // Alpine renders dynamic form rows before their field values are restored.
    await alpine.nextTick();

    formFields().forEach((fields, key) => {
        const previous = previousFields.get(key) ?? [];
        fields.forEach((field, index) => {
            if (previous[index]) restoreField(previous[index], field);
        });
    });

    window.lucide?.createIcons();
    document.querySelectorAll(chartScriptSelector).forEach((source) => {
        const script = document.createElement('script');
        script.dataset.pageCharts = '';
        script.textContent = source.textContent;
        source.replaceWith(script);
    });

    if (restoreFocus) document.querySelector(`${switchSelector} [lang="${locale}"]`)?.focus({ preventScroll: true });
    window.scrollTo(position);
}

document.addEventListener('submit', async (event) => {
    const form = event.target;
    const button = event.submitter;
    if (!(form instanceof HTMLFormElement) || !form.matches(switchSelector) || !button || event.defaultPrevented) return;

    event.preventDefault();
    if (switching || button.getAttribute('aria-pressed') === 'true') return;

    const feedback = form.querySelector('[data-language-error]');
    feedback.hidden = true;
    switching = true;
    form.setAttribute('aria-busy', 'true');

    try {
        const current = new URL(location.href);
        current.hash = '';
        const response = await fetch(button.formAction, {
            method: 'POST',
            body: new FormData(form),
            mode: 'same-origin',
            cache: 'no-store',
        });
        if (!response.ok) throw new Error('Language request failed.');

        if (response.url !== current.href) {
            // The session can expire while the current page is open.
            location.assign(response.url);
            return;
        }

        const page = new DOMParser().parseFromString(await response.text(), 'text/html');
        const locale = page.documentElement.lang;
        if (locale !== button.lang || !page.querySelector(switchSelector)) throw new Error('Unexpected language response.');

        const render = () => renderPage(page, locale, document.activeElement === button);
        if (document.startViewTransition && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
            await document.startViewTransition(render).updateCallbackDone;
        } else {
            await render();
        }
    } catch {
        feedback.hidden = false;
    } finally {
        switching = false;
        form.removeAttribute('aria-busy');
    }
});
