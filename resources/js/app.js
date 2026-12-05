import { Html5Qrcode } from 'html5-qrcode';

document.querySelectorAll('[data-qr-scanner]').forEach((container) => {
    const form = document.querySelector(container.dataset.form);
    const tokenField = form?.querySelector('[name="token"]');
    const reader = container.querySelector('[data-qr-reader]');
    const startButton = container.querySelector('[data-qr-start]');
    const stopButton = container.querySelector('[data-qr-stop]');
    const status = container.querySelector('[data-qr-status]');

    if (!form || !tokenField || !reader || !startButton || !stopButton || !status) return;

    const scanner = new Html5Qrcode(reader.id, false);
    let hasScanned = false;

    const getCameraErrorMessage = (error) => {
        switch (error?.name) {
            case 'NotAllowedError':
            case 'PermissionDeniedError':
                return 'L’accès à la caméra est refusé. Autorisez la caméra dans les paramètres du navigateur, puis réessayez.';
            case 'NotFoundError':
            case 'DevicesNotFoundError':
                return 'Aucune caméra compatible n’a été détectée sur cet appareil.';
            case 'NotReadableError':
            case 'TrackStartError':
                return 'La caméra est occupée ou inaccessible. Fermez les autres applications qui l’utilisent, puis réessayez.';
            case 'OverconstrainedError':
                return 'La caméra ne prend pas en charge les réglages demandés.';
            case 'SecurityError':
            case 'NotSupportedError':
                return 'Le navigateur bloque la caméra sur cette adresse. Utilisez HTTPS ou localhost.';
            default:
                const detail = typeof error === 'string' ? error : error?.message;
                return `Impossible de démarrer la caméra${detail ? ` : ${detail}` : '.'}`;
        }
    };

    startButton.addEventListener('click', async () => {
        startButton.disabled = true;
        status.textContent = 'Demande d’accès à la caméra…';
        status.classList.remove('text-rose-700');
        status.classList.add('text-slate-600');

        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            status.textContent = 'Le navigateur ne permet pas l’accès caméra sur cette adresse. Utilisez HTTPS ou localhost.';
            status.classList.remove('text-slate-600');
            status.classList.add('text-rose-700');
            startButton.disabled = false;
            return;
        }

        try {
            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 240, height: 240 }, aspectRatio: 1 },
                (token) => {
                    if (hasScanned) return;
                    hasScanned = true;
                    tokenField.value = token;
                    status.textContent = 'QR Code détecté. Vérification en cours…';
                    scanner.stop()
                        .catch((error) => console.error('Arrêt du scanner impossible.', error))
                        .finally(() => form.requestSubmit());
                },
                () => {},
            );

            startButton.hidden = true;
            stopButton.hidden = false;
            status.textContent = 'Caméra active. Placez le QR Code dans le cadre.';
        } catch (error) {
            console.error('Démarrage du scanner QR impossible.', error);
            status.textContent = getCameraErrorMessage(error);
            status.classList.remove('text-slate-600');
            status.classList.add('text-rose-700');
            startButton.disabled = false;
        }
    });

    stopButton.addEventListener('click', async () => {
        stopButton.disabled = true;

        try {
            await scanner.stop();
            stopButton.hidden = true;
            stopButton.disabled = false;
            startButton.hidden = false;
            startButton.disabled = false;
            status.textContent = 'Scan arrêté.';
        } catch (error) {
            console.error('Arrêt du scanner QR impossible.', error);
            status.textContent = getCameraErrorMessage(error);
            status.classList.add('text-rose-700');
            stopButton.disabled = false;
        }
    });
});
