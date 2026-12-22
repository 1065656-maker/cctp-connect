/*
 * Bannière d'accueil : des particules forment les lettres « CCTP », puis se
 * recomposent en un globe dont les nœuds lumineux sont les domaines de formation
 * (liens [data-noeud], de simples raccourcis vers les cartes de la page).
 *
 * L'ouverture n'est jouée que si la bannière porte la classe « ouverture » (posée
 * par la vue à la première visite) ; un clic, une touche ou le défilement la passe.
 * Léger : l'animation s'arrête quand la bannière n'est pas visible ou que l'onglet
 * est en arrière-plan, et reste fixe si l'utilisateur a demandé de réduire les animations.
 */
const TEXTE = 'CCTP';
const FORMATION_LETTRES = 1300;
const FIN_LETTRES = 2300;
const DUREE_GLOBE = 1500;
const INCLINAISON = 0.32;
const LUMIERE = { x: -0.55, y: -0.6, z: 0.58 }; // éclairage venant du haut à gauche
const ORBITES = [
    { penche: 0.42, tourne: 0.35, duree: 9000, phase: 0 },
    { penche: -0.75, tourne: -0.5, duree: 13000, phase: 0.45 },
];

const borner = (v, min, max) => Math.min(max, Math.max(min, v));
const adoucir = (t) => (t < 0.5 ? 4 * t ** 3 : 1 - (-2 * t + 2) ** 3 / 2);

/* Points répartis régulièrement sur une sphère de rayon 1 (spirale de Fibonacci) */
function repartirSurSphere(nombre) {
    const angleOr = Math.PI * (3 - Math.sqrt(5));
    return Array.from({ length: nombre }, (_, i) => {
        const y = 1 - (2 * (i + 0.5)) / nombre;
        const r = Math.sqrt(1 - y * y);
        return { x: Math.cos(i * angleOr) * r, y, z: Math.sin(i * angleOr) * r };
    });
}

/* Chaque nœud est relié à ses deux plus proches voisins par un arc au-dessus du globe */
function relier(noeuds) {
    const arcs = new Map();
    noeuds.forEach((a, i) => {
        noeuds
            .map((b, j) => ({ j, angle: Math.acos(borner(a.x * b.x + a.y * b.y + a.z * b.z, -1, 1)) }))
            .filter(({ j }) => j !== i)
            .sort((p, q) => p.angle - q.angle)
            .slice(0, 2)
            .forEach(({ j, angle }) => {
                const cle = i < j ? `${i}-${j}` : `${j}-${i}`;
                if (arcs.has(cle) || angle < 0.01 || angle > 3) return;
                const b = noeuds[j];
                const points = Array.from({ length: 15 }, (_, k) => {
                    const t = k / 14;
                    const pa = Math.sin((1 - t) * angle) / Math.sin(angle);
                    const pb = Math.sin(t * angle) / Math.sin(angle);
                    const altitude = 1 + 0.1 * Math.sin(Math.PI * t);
                    return {
                        x: (a.x * pa + b.x * pb) * altitude,
                        y: (a.y * pa + b.y * pb) * altitude,
                        z: (a.z * pa + b.z * pb) * altitude,
                    };
                });
                arcs.set(cle, { points, decalage: Math.random() });
            });
    });
    return [...arcs.values()];
}

/* Positions des pixels occupés par le texte, centrées sur (0, 0) */
function echantillonnerTexte(largeurVoulue, nombre) {
    const zone = document.createElement('canvas');
    zone.width = 600;
    zone.height = 220;
    const c = zone.getContext('2d', { willReadFrequently: true });
    c.font = '800 200px "Manrope Variable", sans-serif';
    c.textAlign = 'center';
    c.textBaseline = 'middle';
    c.fillText(TEXTE, 300, 116, 590);
    const { data } = c.getImageData(0, 0, 600, 220);
    const pleins = [];
    for (let y = 0; y < 220; y += 3) {
        for (let x = 0; x < 600; x += 3) {
            if (data[(y * 600 + x) * 4 + 3] > 128) pleins.push([x - 300, y - 110]);
        }
    }
    const echelle = largeurVoulue / 600;
    return Array.from({ length: nombre }, (_, i) => {
        const [x, y] = pleins[Math.floor((i / nombre) * pleins.length)] ?? [0, 0];
        return { x: x * echelle, y: y * echelle };
    }).sort(() => Math.random() - 0.5);
}

/* Titre découpé en mots masqués, qui montent l'un après l'autre à la fin de l'ouverture */
function decouperTitre(titre) {
    const mots = titre.textContent.trim().split(/ +/);
    titre.setAttribute('aria-label', titre.textContent.trim());
    titre.replaceChildren(...mots.flatMap((mot, i) => {
        const masque = document.createElement('span');
        const contenu = document.createElement('span');
        masque.className = 'mot';
        masque.setAttribute('aria-hidden', 'true');
        contenu.style.setProperty('--rang', i);
        contenu.textContent = mot;
        masque.append(contenu);
        return i ? [' ', masque] : [masque];
    }));
}

export async function demarrerFondReseau(toile) {
    const ctx = toile.getContext('2d');
    const banniere = toile.closest('[data-banniere]');
    const zoneGlobe = banniere?.querySelector('[data-globe]');
    if (!ctx || !zoneGlobe) {
        banniere?.classList.remove('ouverture');
        return;
    }

    const accent = getComputedStyle(toile).color; // couleur de text-or-300
    const reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const etiquettes = [...zoneGlobe.querySelectorAll('[data-noeud]')];
    const noeuds = repartirSurSphere(etiquettes.length);
    const arcs = relier(noeuds);
    const nombre = window.innerWidth < 1024 ? 650 : 1300;
    const sphere = repartirSurSphere(nombre);
    const souris = { x: -9999, y: -9999, dx: 0, dy: 0 };

    let largeur = 0, hauteur = 0, globe = { x: 0, y: 0, r: 1 };
    let particules = [], etoiles = [];
    let visible = true, enCours = false, survol = false;
    let rotation = 0, vitesse = 1, inclinaison = INCLINAISON, lacet = 0;
    let temps = 0, precedent = 0;
    let ouverture = banniere.classList.contains('ouverture');
    let glisse = null, elan = 0;
    if (ouverture) decouperTitre(banniere.querySelector('h1'));

    // Les lettres sont tracées avec la police du site : on l'attend, mais jamais longtemps
    if (ouverture) {
        await Promise.race([
            document.fonts.load('800 200px "Manrope Variable"', TEXTE).catch(() => {}),
            new Promise((ok) => { setTimeout(ok, 500); }),
        ]);
        ouverture = banniere.classList.contains('ouverture');
    }

    function mesurer() {
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        const cadre = toile.getBoundingClientRect();
        const zone = zoneGlobe.getBoundingClientRect();
        largeur = cadre.width;
        hauteur = cadre.height;
        toile.width = Math.round(largeur * ratio);
        toile.height = Math.round(hauteur * ratio);
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        globe = {
            x: zone.left - cadre.left + zone.width / 2,
            y: zone.top - cadre.top + zone.height / 2,
            r: Math.min(zone.width, zone.height) * 0.42,
        };
    }

    function creerParticules() {
        const hauteurVisible = Math.min(hauteur, window.innerHeight - 64);
        const lettres = ouverture ? echantillonnerTexte(Math.min(largeur * 0.86, 940), nombre) : null;
        particules = sphere.map((s, i) => {
            const angle = Math.random() * Math.PI * 2;
            const distance = Math.max(largeur, hauteurVisible) * (0.35 + Math.random() * 0.5);
            return {
                ...s,
                departX: (ouverture ? largeur / 2 : globe.x) + Math.cos(angle) * distance,
                departY: (ouverture ? hauteurVisible / 2 : globe.y) + Math.sin(angle) * distance,
                lettreX: lettres ? largeur / 2 + lettres[i].x : 0,
                lettreY: lettres ? hauteurVisible / 2 + lettres[i].y : 0,
                retard: Math.random() * 0.4,
                accent: i % 9 === 0,
            };
        });
        etoiles = Array.from({ length: Math.round(borner((largeur * hauteur) / 12000, 30, 110)) }, () => ({
            x: Math.random(), y: Math.random(), r: Math.random() * 1.1 + 0.4, phase: Math.random() * 6.28,
        }));
    }

    function projeter(p, sinR, cosR, sinI, cosI) {
        const x = p.x * cosR + p.z * sinR;
        const z1 = p.z * cosR - p.x * sinR;
        const y = p.y * cosI - z1 * sinI;
        const z = p.y * sinI + z1 * cosI;
        const f = 1 / (1 - z * 0.22);
        return { x: globe.x + x * globe.r * f, y: globe.y + y * globe.r * f, z };
    }

    /* Avancement (0 à 1) d'une étape, décalé pour chaque particule */
    const avancer = (debut, duree, retard) => adoucir(borner(((temps - debut) / duree - retard) / 0.6, 0, 1));

    function dessiner() {
        ctx.clearRect(0, 0, largeur, hauteur);
        const debutGlobe = ouverture ? FIN_LETTRES : 0;
        const assemblage = borner((temps - debutGlobe - DUREE_GLOBE * 0.7) / 900, 0, 1);
        const angle = rotation + lacet;
        const sinR = Math.sin(angle), cosR = Math.cos(angle), sinI = Math.sin(inclinaison), cosI = Math.cos(inclinaison);

        ctx.fillStyle = '#bcd2f4';
        for (const e of etoiles) {
            ctx.globalAlpha = 0.22 + 0.18 * Math.sin(temps / 900 + e.phase);
            ctx.fillRect(e.x * largeur, e.y * hauteur, e.r, e.r);
        }

        if (assemblage > 0) {
            dessinerHalo(assemblage);
            dessinerOrbites(assemblage, false);
        }

        for (const p of particules) {
            const cible = projeter(p, sinR, cosR, sinI, cosI);
            let x = p.departX, y = p.departY;
            if (ouverture) {
                const versLettres = avancer(0, FORMATION_LETTRES, p.retard);
                x += (p.lettreX - x) * versLettres;
                y += (p.lettreY - y) * versLettres;
            }
            const versGlobe = avancer(debutGlobe, DUREE_GLOBE, p.retard);
            x += (cible.x - x) * versGlobe;
            y += (cible.y - y) * versGlobe;

            // Le pointeur écarte les particules proches
            const ex = x - souris.x, ey = y - souris.y;
            const d = Math.hypot(ex, ey);
            if (d < 90 && d > 0) {
                const force = ((90 - d) / 90) * 22;
                x += (ex / d) * force;
                y += (ey / d) * force;
            }

            const profondeur = (cible.z + 1) / 2;
            const eclairage = borner(((cible.x - globe.x) * LUMIERE.x + (cible.y - globe.y) * LUMIERE.y) / globe.r + cible.z * LUMIERE.z, 0, 1);
            const surGlobe = Math.min(1, (0.12 + 0.5 * profondeur ** 1.6) * (0.65 + 1.3 * eclairage));
            ctx.globalAlpha = (0.9 + (surGlobe - 0.9) * versGlobe) * Math.min(1, temps / 500);
            ctx.fillStyle = p.accent ? accent : '#dce8fa';
            const taille = 2.1 + (1 + 1.3 * profondeur + 0.5 * eclairage - 2.1) * versGlobe;
            ctx.fillRect(x - taille / 2, y - taille / 2, taille, taille);
        }

        if (assemblage > 0) {
            dessinerReseau(assemblage, sinR, cosR, sinI, cosI);
            dessinerOrbites(assemblage, true);
        }
        ctx.globalAlpha = 1;
    }

    /* Atmosphère : lueur bleue autour du globe, plus vive du côté éclairé */
    function dessinerHalo(assemblage) {
        const { x, y, r } = globe;
        const halo = ctx.createRadialGradient(x, y, r * 0.8, x, y, r * 1.35);
        halo.addColorStop(0, 'rgba(90, 139, 219, 0)');
        halo.addColorStop(0.36, 'rgba(90, 139, 219, .3)');
        halo.addColorStop(1, 'rgba(90, 139, 219, 0)');
        ctx.globalAlpha = assemblage;
        ctx.fillStyle = halo;
        ctx.fillRect(x - r * 1.4, y - r * 1.4, r * 2.8, r * 2.8);
        const volume = ctx.createRadialGradient(x + r * LUMIERE.x * 0.6, y + r * LUMIERE.y * 0.6, 0, x, y, r);
        volume.addColorStop(0, 'rgba(90, 139, 219, .34)');
        volume.addColorStop(1, 'rgba(8, 22, 48, .5)');
        ctx.fillStyle = volume;
        ctx.beginPath(); ctx.arc(x, y, r, 0, 6.29); ctx.fill();
    }

    /* Orbites : la moitié arrière est tracée avant le globe, la moitié avant par-dessus */
    function dessinerOrbites(assemblage, devant) {
        for (const o of ORBITES) {
            const sinP = Math.sin(o.penche + inclinaison), cosP = Math.cos(o.penche + inclinaison);
            const sinT = Math.sin(o.tourne), cosT = Math.cos(o.tourne);
            const point = (t) => {
                const a = t * Math.PI * 2;
                const x = Math.cos(a) * 1.18, y = -Math.sin(a) * 1.18 * sinP, z = Math.sin(a) * 1.18 * cosP;
                const f = globe.r / (1 - z * 0.12);
                return { x: globe.x + (x * cosT - y * sinT) * f, y: globe.y + (x * sinT + y * cosT) * f, z };
            };
            ctx.lineWidth = 1;
            ctx.strokeStyle = '#8db2ea';
            ctx.globalAlpha = assemblage * (devant ? 0.38 : 0.14);
            ctx.beginPath();
            for (let k = 0; k <= 40; k++) {
                const p = point((devant ? 0 : 0.5) + k / 80);
                if (k) ctx.lineTo(p.x, p.y); else ctx.moveTo(p.x, p.y);
            }
            ctx.stroke();

            // Satellite et sa traînée
            const position = temps / o.duree + o.phase;
            ctx.fillStyle = '#ffffff';
            for (let k = 14; k >= 0; k--) {
                const p = point(position - k * 0.005);
                if (p.z >= 0 !== devant) continue;
                ctx.globalAlpha = assemblage * (devant ? 1 : 0.35) * (1 - k / 15) ** 2;
                ctx.beginPath(); ctx.arc(p.x, p.y, k ? 1.4 : 2.6, 0, 6.29); ctx.fill();
            }
        }
    }

    function dessinerReseau(assemblage, sinR, cosR, sinI, cosI) {
        ctx.lineWidth = 1;
        for (const arc of arcs) {
            const pts = arc.points.map((p) => projeter(p, sinR, cosR, sinI, cosI));
            const profondeur = (pts[7].z + 1) / 2;
            ctx.globalAlpha = assemblage * (0.05 + 0.5 * profondeur ** 2);
            ctx.strokeStyle = '#8db2ea';
            ctx.beginPath();
            pts.forEach((p, k) => (k ? ctx.lineTo(p.x, p.y) : ctx.moveTo(p.x, p.y)));
            ctx.stroke();

            // Impulsion qui parcourt la liaison
            const position = ((temps / 3200 + arc.decalage) % 1) * 14;
            const k = Math.floor(position);
            const a = pts[k], b = pts[Math.min(14, k + 1)];
            ctx.globalAlpha = assemblage * profondeur;
            ctx.fillStyle = accent;
            ctx.beginPath();
            ctx.arc(a.x + (b.x - a.x) * (position - k), a.y + (b.y - a.y) * (position - k), 1.7, 0, 6.29);
            ctx.fill();
        }

        noeuds.forEach((n, i) => {
            const p = projeter(n, sinR, cosR, sinI, cosI);
            const profondeur = (p.z + 1) / 2;
            ctx.fillStyle = accent;
            ctx.globalAlpha = assemblage * 0.18 * profondeur;
            ctx.beginPath(); ctx.arc(p.x, p.y, 9, 0, 6.29); ctx.fill();
            ctx.globalAlpha = assemblage * (0.2 + 0.8 * profondeur);
            ctx.beginPath(); ctx.arc(p.x, p.y, 2 + 1.6 * profondeur, 0, 6.29); ctx.fill();

            // Seuls les domaines tournés vers le visiteur portent leur nom
            const opacite = assemblage * borner((p.z - 0.3) / 0.3, 0, 1);
            const etiquette = etiquettes[i];
            const demi = etiquette.offsetWidth / 2;
            const x = borner(p.x, demi + 6, largeur - demi - 6);
            etiquette.style.opacity = opacite.toFixed(2);
            etiquette.style.pointerEvents = opacite > 0.5 ? 'auto' : 'none';
            etiquette.style.transform = `translate(${(x - globe.x - demi).toFixed(1)}px, ${(p.y - globe.y + 9).toFixed(1)}px)`;
        });
    }

    function terminerOuverture() {
        if (ouverture && temps < FIN_LETTRES) temps = FIN_LETTRES;
        banniere.classList.remove('ouverture');
    }

    function boucle(instant) {
        if (!visible || document.hidden) { enCours = false; return; }
        const ecart = Math.min(50, instant - precedent);
        precedent = instant;
        temps += ecart;
        vitesse += ((survol ? 0 : 1) - vitesse) * 0.08;
        if (!glisse) {
            rotation += ecart * (0.00016 * vitesse + elan);
            elan *= 0.95;
        }
        lacet += (souris.dx * 0.35 - lacet) * 0.05;
        inclinaison += (INCLINAISON + souris.dy * 0.25 - inclinaison) * 0.05;
        if (ouverture && temps >= FIN_LETTRES + 350) banniere.classList.remove('ouverture');
        dessiner();
        requestAnimationFrame(boucle);
    }

    function relancer() {
        if (reduit) { dessiner(); return; }
        if (enCours || !visible || document.hidden) return;
        enCours = true;
        precedent = performance.now();
        requestAnimationFrame(boucle);
    }

    if (reduit) temps = 1e5; // image fixe : globe déjà assemblé
    mesurer();
    creerParticules();
    relancer();

    new IntersectionObserver(([entree]) => { visible = entree.isIntersecting; relancer(); }).observe(toile);
    document.addEventListener('visibilitychange', relancer);
    new ResizeObserver(() => { mesurer(); if (reduit) dessiner(); }).observe(banniere);

    if (reduit) return;
    ['pointerdown', 'keydown', 'wheel', 'touchmove'].forEach((type) => {
        window.addEventListener(type, terminerOuverture, { once: true, passive: true });
    });
    banniere.addEventListener('pointermove', (e) => {
        if (e.pointerType === 'touch') return;
        const cadre = toile.getBoundingClientRect();
        souris.x = e.clientX - cadre.left;
        souris.y = e.clientY - cadre.top;
        souris.dx = souris.x / largeur - 0.5;
        souris.dy = souris.y / hauteur - 0.5;
        survol = e.target.closest('[data-noeud]') !== null;
    });

    // Le globe se fait tourner à la main (souris ou doigt), puis continue sur son élan
    zoneGlobe.addEventListener('dragstart', (e) => e.preventDefault());
    zoneGlobe.addEventListener('pointerdown', (e) => { glisse = { x: e.clientX, instant: e.timeStamp, actif: false }; elan = 0; });
    zoneGlobe.addEventListener('pointermove', (e) => {
        if (!glisse) return;
        const dx = e.clientX - glisse.x;
        if (!glisse.actif) {
            if (Math.abs(dx) < 5) return; // simple clic sur un domaine
            glisse.actif = true;
            zoneGlobe.setPointerCapture(e.pointerId);
        }
        rotation += dx / globe.r;
        elan = borner(dx / globe.r / Math.max(8, e.timeStamp - glisse.instant), -0.006, 0.006);
        glisse.x = e.clientX;
        glisse.instant = e.timeStamp;
    });
    ['pointerup', 'pointercancel'].forEach((type) => window.addEventListener(type, () => { glisse = null; }));

    banniere.addEventListener('pointerleave', () => {
        Object.assign(souris, { x: -9999, y: -9999, dx: 0, dy: 0 });
        survol = false;
    });
}

/* Les sections situées sous l'écran apparaissent au défilement */
export function demarrerApparitions(sections) {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    const observateur = new IntersectionObserver((entrees) => {
        entrees.filter((e) => e.isIntersecting).forEach(({ target }) => {
            target.classList.replace('a-reveler', 'revele');
            observateur.unobserve(target);
        });
    }, { rootMargin: '0px 0px -12% 0px' });
    sections.forEach((section) => {
        if (section.getBoundingClientRect().top < window.innerHeight) return;
        section.classList.add('a-reveler');
        observateur.observe(section);
    });
}

/* Lueur qui suit le pointeur sur les cartes des domaines */
export function demarrerLueurs(grille) {
    grille.addEventListener('pointermove', (e) => {
        const carte = e.target.closest('a');
        if (!carte) return;
        const cadre = carte.getBoundingClientRect();
        carte.style.setProperty('--lueur-x', `${e.clientX - cadre.left}px`);
        carte.style.setProperty('--lueur-y', `${e.clientY - cadre.top}px`);
    });
}

/* Léger effet de profondeur sur la photo facultative de la bannière */
export function demarrerParallaxe(image) {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    let enAttente = false;
    window.addEventListener('scroll', () => {
        if (enAttente) return;
        enAttente = true;
        requestAnimationFrame(() => {
            image.style.transform = `translate3d(0, ${Math.min(window.scrollY, 800) * 0.25}px, 0)`;
            enAttente = false;
        });
    }, { passive: true });
}
