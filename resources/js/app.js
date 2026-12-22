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

// Accueil : globe animé, apparitions au défilement (et photo en parallaxe si elle existe), chargés seulement sur cette page
const toileReseau = document.querySelector('[data-fond-reseau]');
if (toileReseau) {
    import('./fond-reseau.js').then(({ demarrerFondReseau, demarrerApparitions, demarrerLueurs, demarrerParallaxe }) => {
        demarrerFondReseau(toileReseau);
        demarrerApparitions(document.querySelectorAll('#contenu > section'));
        document.querySelectorAll('[data-cascade]').forEach(demarrerLueurs);
        const photo = document.querySelector('[data-parallaxe]');
        if (photo) demarrerParallaxe(photo);
    });
}

/*
 * Confirmation avant une action sensible : <form data-confirmer="Supprimer ce document ?">
 * Le message est affiché dans la boîte de dialogue du navigateur.
 */
document.addEventListener('submit', (evenement) => {
    const formulaire = evenement.target;
    if (!(formulaire instanceof HTMLFormElement)) return;

    if (evenement.defaultPrevented) return;
    const message = formulaire.dataset.confirmer;
    if (message && formulaire.dataset.dejaConfirme !== '1' && !window.confirm(message)) {
        evenement.preventDefault();
        return;
    }

    // Anti double envoi : le bouton passe en « envoi… » (sauf formulaires GET de recherche/filtre)
    if (evenement.defaultPrevented || formulaire.method.toLowerCase() === 'get' || formulaire.hasAttribute('data-sans-attente')) return;
    const bouton = evenement.submitter || formulaire.querySelector('button[type=submit], button:not([type])');
    if (!bouton) return;
    setTimeout(() => {
        bouton.disabled = true;
        bouton.setAttribute('aria-busy', 'true');
        bouton.classList.add('opacity-70', 'cursor-wait');
    }, 0);
    const reactiver = () => {
        bouton.disabled = false;
        bouton.removeAttribute('aria-busy');
        bouton.classList.remove('opacity-70', 'cursor-wait');
    };
    // Retour par le bouton Précédent, ou réponse sans changement de page (téléchargement) : on réactive
    window.addEventListener('pageshow', reactiver, { once: true });
    setTimeout(reactiver, 8000);
});

/* Compteur de caractères : <textarea data-compteur="2000"> suivi de <p data-compteur-pour="id"> */
document.querySelectorAll('[data-compteur-pour]').forEach((sortie) => {
    const champ = document.getElementById(sortie.dataset.compteurPour);
    if (!champ) return;
    const maximum = Number(champ.getAttribute('maxlength')) || null;
    const majour = () => {
        const n = champ.value.trim().length;
        sortie.textContent = maximum ? `${n} / ${maximum} caractères` : `${n} caractère${n > 1 ? 's' : ''}`;
    };
    champ.addEventListener('input', majour);
    majour();
});
