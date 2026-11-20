

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

// QR codes (page d'attestation) : le generateur n'est charge que si un element [data-qr] existe
const zonesQr = document.querySelectorAll('[data-qr]');
if (zonesQr.length > 0) {
    import('./qr.js').then(({ qrSvg }) => {
        zonesQr.forEach((zone) => { zone.innerHTML = qrSvg(zone.dataset.qr); });
    });
}
