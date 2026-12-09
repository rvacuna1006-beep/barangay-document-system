import qrcode from 'qrcode-generator';

const input = document.getElementById('qr-base-url');
const status = document.getElementById('qr-status');
const print = document.getElementById('qr-print');
const useCurrent = document.getElementById('qr-use-current');
const storageKey = 'barangay_qr_saved_public_url';

const isHttpsPublic = (origin) => origin?.startsWith('https://') &&
    !['localhost','127.0.0.1'].includes(new URL(origin).hostname);

function normalize(value) {
    let url;
    try { url = new URL((value || '').trim()); } catch { throw new Error('Enter a complete HTTPS address.'); }
    if (url.protocol !== 'https:' || url.username || url.password || !['', '/'].includes(url.pathname)
        || url.search || url.hash || (url.port && url.port !== '443')) {
        throw new Error('Use the base HTTPS website address only, without a path, query, or credentials.');
    }
    return url.origin;
}

function render() {
    const cards = document.querySelectorAll('[data-qr-path]');
    try {
        const origin = normalize(input?.value || '');
        cards.forEach(node => {
            const path = node.dataset.qrPath;
            if (!path?.startsWith('/') || path.startsWith('//')) throw new Error('Invalid application path.');
            const target = new URL(path, origin).href;
            const code = qrcode(0, 'Q');
            code.addData(target, 'Byte');
            code.make();
            const img = new Image();
            img.src = code.createDataURL(8, 4);
            img.width = 218;
            img.height = 218;
            img.alt = `Scan to open ${target}`;
            node.replaceChildren(img);
            const link = node.closest('.qr-card')?.querySelector('.qr-target-link');
            if (link) { link.href = target; link.textContent = target; }
        });
        if (print) print.disabled = cards.length === 0;
        if (status) status.textContent = `QR ready for ${origin}. ${input?.dataset.savedUrl && input.dataset.savedUrl !== origin ? 'The address differs from the saved URL; click Save public URL to keep it for all staff. ' : ''}Verify the address shown below the QR before sharing.`;
    } catch (error) {
        if (print) print.disabled = true;
        cards.forEach(node => node.replaceChildren(document.createTextNode('Enter a valid public HTTPS URL above.')));
        if (status) status.textContent = error.message || 'Cannot generate QR codes.';
    }
}

// Reading the page through the live tunnel is the easiest way to detect the current address.
// Otherwise use the DB-saved value, with browser storage as a fallback for unsaved drafts.
if (input) {
    let detected = false;
    try { detected = isHttpsPublic(window.location.origin); } catch { /* ignore */ }
    if (detected) {
        input.value = window.location.origin;
    } else if (!input.value) {
        try { input.value = localStorage.getItem(storageKey) || ''; } catch { /* private browsing */ }
    }
    try { if (input.value) localStorage.setItem(storageKey, input.value); } catch { /* optional */ }
    render();
    if (!input.readOnly) {
        input.addEventListener('input', () => {
            try { localStorage.setItem(storageKey, input.value); } catch { /* optional */ }
            render();
        });
    }
}
useCurrent?.addEventListener('click', () => {
    if (!isHttpsPublic(window.location.origin)) {
        if (status) status.textContent = 'This page is on localhost. Open your admin dashboard through the active HTTPS tunnel to detect its URL automatically.';
        return;
    }
    input.value = window.location.origin;
    render();
});
