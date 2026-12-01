import { Html5Qrcode } from 'html5-qrcode';

document.addEventListener('DOMContentLoaded', () => {
    const startBtn = document.getElementById('qr-start-btn');
    const stopBtn = document.getElementById('qr-stop-btn');
    const readerEl = document.getElementById('qr-reader');
    const statusEl = document.getElementById('qr-camera-status');
    const searchInput = document.getElementById('code');
    const searchForm = document.getElementById('qr-search-form');

    if (!startBtn || !stopBtn || !readerEl) {
        return;
    }

    let scanner = null;
    let isScanning = false;

    const showStatus = (message, isError = false) => {
        if (!statusEl) {
            return;
        }
        statusEl.textContent = message;
        statusEl.className = isError
            ? 'mt-3 text-xs font-medium text-amber-800 bg-amber-50 border border-amber-200 rounded-xl px-3.5 py-2.5'
            : 'mt-3 text-xs font-medium text-emerald-800 bg-emerald-50 border border-emerald-200 rounded-xl px-3.5 py-2.5';
        statusEl.classList.remove('hidden');
    };

    const stopScanner = async () => {
        if (scanner && isScanning) {
            try {
                await scanner.stop();
                await scanner.clear();
            } catch {
                // Ignore cleanup errors when camera is already stopped
            }
        }
        isScanning = false;
        readerEl.classList.add('hidden');
        stopBtn.classList.add('hidden');
        startBtn.classList.remove('hidden');
    };

    const handleDecodedText = async (decodedText) => {
        await stopScanner();

        const trimmed = (decodedText || '').trim();
        if (!trimmed) {
            return;
        }

        // Navigate directly if QR contains a same-origin /lands/{id} deep link
        try {
            const parsedUrl = new URL(trimmed);
            if (parsedUrl.origin === window.location.origin && /^\/lands\/\d+\/?$/.test(parsedUrl.pathname)) {
                window.location.href = parsedUrl.toString();
                return;
            }
        } catch {
            // Not an absolute URL; fall through to manual search submission
        }

        if (searchInput && searchForm) {
            searchInput.value = trimmed;
            searchForm.submit();
        }
    };

    startBtn.addEventListener('click', async () => {
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showStatus('Kamera tidak tersedia pada peramban ini. Silakan gunakan pencarian manual di bawah.', true);
            return;
        }

        readerEl.classList.remove('hidden');
        startBtn.classList.add('hidden');
        stopBtn.classList.remove('hidden');
        showStatus('Meminta izin akses kamera...');

        try {
            scanner = new Html5Qrcode('qr-reader');
            isScanning = true;

            await scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: { width: 220, height: 220 } },
                handleDecodedText,
                () => {}
            );

            showStatus('Kamera aktif. Arahkan QR Code lahan ke dalam kotak pemindai.');
        } catch {
            await stopScanner();
            showStatus('Gagal mengaktifkan kamera (izin ditolak atau kamera tidak ditemukan). Gunakan pencarian manual di bawah.', true);
        }
    });

    stopBtn.addEventListener('click', async () => {
        await stopScanner();
        showStatus('Kamera pemindai dimatikan.');
    });
});
