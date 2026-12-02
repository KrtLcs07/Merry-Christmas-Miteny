import { Html5QrcodeScanner } from 'html5-qrcode';

document.querySelectorAll('[data-qr-scanner]').forEach((container) => {
    const form = document.querySelector(container.dataset.form);
    const tokenField = form?.querySelector('[name="token"]');

    if (!form || !tokenField) return;

    const scanner = new Html5QrcodeScanner(container.id, {
        fps: 10,
        qrbox: { width: 240, height: 240 },
        rememberLastUsedCamera: true,
    }, false);

    scanner.render((token) => {
        tokenField.value = token;
        scanner.clear();
        form.requestSubmit();
    }, () => {});
});
