const pickerSelector = '[data-proof-photos] input[type="file"]';
const processing = new WeakSet();
const prepared = new WeakSet();
const longestEdge = 1600;

function setMessage(element, message) {
    element.textContent = message;
    element.hidden = !message;
}

async function preparePhoto(file, maxBytes) {
    if (!/\.(jpe?g|png)$/i.test(file.name)) throw new Error('Unsupported photo');

    const url = URL.createObjectURL(file);
    try {
        const source = new Image();
        source.src = url;
        await source.decode();

        const edge = Math.max(source.naturalWidth, source.naturalHeight);
        if (edge <= longestEdge && file.size <= maxBytes) return file;

        const canvas = document.createElement('canvas');
        const ctx = canvas.getContext('2d', { alpha: false });

        for (const maxEdge of [longestEdge, 1200, 900]) {
            const scale = Math.min(1, maxEdge / edge);
            canvas.width = Math.max(1, Math.round(source.naturalWidth * scale));
            canvas.height = Math.max(1, Math.round(source.naturalHeight * scale));
            ctx.fillStyle = '#fff';
            ctx.fillRect(0, 0, canvas.width, canvas.height);
            ctx.drawImage(source, 0, 0, canvas.width, canvas.height);

            for (const quality of [0.86, 0.74, 0.62]) {
                const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));
                if (blob?.type === 'image/jpeg' && blob.size <= maxBytes) {
                    return new File([blob], file.name.replace(/\.[^.]+$/, '.jpg'), { type: blob.type });
                }
            }
        }

        throw new Error('Photo exceeds upload limit');
    } finally {
        URL.revokeObjectURL(url);
    }
}

document.addEventListener('change', event => {
    const picker = event.target;
    if (!(picker instanceof HTMLInputElement) || !picker.matches(pickerSelector)) return;

    const fields = picker.closest('[data-proof-photos]');
    const names = [...picker.files].map(file => {
        const item = document.createElement('li');
        item.textContent = file.name;
        return item;
    });
    fields.querySelector('[data-photo-names]').replaceChildren(...names);
    setMessage(fields.querySelector('[data-photo-error]'), names.length > Number(picker.dataset.photoLimit) ? picker.dataset.tooMany : '');
});

document.addEventListener('submit', async event => {
    const form = event.target;
    const picker = form.querySelector(pickerSelector);
    if (!picker?.files.length || prepared.has(form)) return;

    const fields = picker.closest('[data-proof-photos]');
    const error = fields.querySelector('[data-photo-error]');
    if (picker.files.length > Number(picker.dataset.photoLimit)) {
        event.preventDefault();
        setMessage(error, picker.dataset.tooMany);
        picker.focus();
        return;
    }

    if (processing.has(form)) {
        event.preventDefault();
        return;
    }

    if (typeof Image.prototype.decode !== 'function' || typeof form.requestSubmit !== 'function') return;
    let ready;
    try {
        ready = new DataTransfer();
    } catch {
        return;
    }
    event.preventDefault();

    const selected = picker.files;
    const status = fields.querySelector('[data-photo-status]');
    processing.add(form);
    setMessage(error, '');
    setMessage(status, picker.dataset.processing);

    try {
        for (const photo of selected) {
            try {
                ready.items.add(await preparePhoto(photo, Number(picker.dataset.photoBytes)));
            } catch {
                if (picker.files === selected) {
                    setMessage(error, picker.dataset.unreadable.replace(':file', () => photo.name));
                    picker.focus();
                }
                return;
            }
        }

        if (form.isConnected && picker.files === selected) {
            picker.files = ready.files;
            prepared.add(form);
            form.requestSubmit(event.submitter ?? undefined);
        }
    } finally {
        prepared.delete(form);
        processing.delete(form);
        setMessage(status, '');
    }
});
