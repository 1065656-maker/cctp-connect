// Générateur de QR code sans dépendance : mode octets (UTF-8), correction d'erreur M, versions 1 à 10
// (jusqu'à 213 octets). Conçu pour les adresses de vérification des attestations.

const ECC_PAR_BLOC = [0, 10, 16, 26, 18, 24, 16, 18, 22, 22, 26];
const NB_BLOCS = [0, 1, 1, 1, 2, 2, 4, 4, 4, 5, 5];
const VERSION_MAX = 10;

function modulesBruts(v) {
    let r = (16 * v + 128) * v + 64;
    if (v >= 2) {
        const n = Math.floor(v / 7) + 2;
        r -= (25 * n - 10) * n - 55;
        if (v >= 7) r -= 36;
    }
    return r;
}
const codewordsBruts = (v) => Math.floor(modulesBruts(v) / 8);
const codewordsDonnees = (v) => codewordsBruts(v) - ECC_PAR_BLOC[v] * NB_BLOCS[v];

// --- Reed-Solomon sur GF(256), polynôme 0x11D ---
function gfMul(x, y) {
    let z = 0;
    for (let i = 7; i >= 0; i--) {
        z = (z << 1) ^ ((z >>> 7) * 0x11d);
        z ^= ((y >>> i) & 1) * x;
    }
    return z;
}
function rsDiviseur(degre) {
    const r = new Array(degre).fill(0);
    r[degre - 1] = 1;
    let racine = 1;
    for (let i = 0; i < degre; i++) {
        for (let j = 0; j < r.length; j++) {
            r[j] = gfMul(r[j], racine);
            if (j + 1 < r.length) r[j] ^= r[j + 1];
        }
        racine = gfMul(racine, 2);
    }
    return r;
}
function rsReste(donnees, diviseur) {
    const r = diviseur.map(() => 0);
    for (const b of donnees) {
        const f = b ^ r.shift();
        r.push(0);
        diviseur.forEach((c, i) => { r[i] ^= gfMul(c, f); });
    }
    return r;
}

function entrelacer(donnees, v) {
    const nbBlocs = NB_BLOCS[v];
    const eccLen = ECC_PAR_BLOC[v];
    const brut = codewordsBruts(v);
    const nbCourts = nbBlocs - (brut % nbBlocs);
    const longCourt = Math.floor(brut / nbBlocs);
    const diviseur = rsDiviseur(eccLen);
    const blocs = [];
    for (let i = 0, k = 0; i < nbBlocs; i++) {
        const dat = donnees.slice(k, k + longCourt - eccLen + (i < nbCourts ? 0 : 1));
        k += dat.length;
        const ecc = rsReste(dat, diviseur);
        if (i < nbCourts) dat.push(0);
        blocs.push(dat.concat(ecc));
    }
    const res = [];
    for (let i = 0; i < blocs[0].length; i++) {
        blocs.forEach((b, j) => {
            if (i !== longCourt - eccLen || j >= nbCourts) res.push(b[i]);
        });
    }
    return res;
}

function octetsUtf8(texte) {
    return Array.from(new TextEncoder().encode(texte));
}

function codewordsDeDonnees(octets, v) {
    const bits = [];
    const ajouter = (val, n) => { for (let i = n - 1; i >= 0; i--) bits.push((val >>> i) & 1); };
    ajouter(0b0100, 4); // mode octets
    ajouter(octets.length, v >= 10 ? 16 : 8);
    octets.forEach((o) => ajouter(o, 8));
    const capacite = codewordsDonnees(v) * 8;
    ajouter(0, Math.min(4, capacite - bits.length));
    while (bits.length % 8 !== 0) bits.push(0);
    const mots = [];
    for (let i = 0; i < bits.length; i += 8) {
        mots.push(bits.slice(i, i + 8).reduce((a, b) => (a << 1) | b, 0));
    }
    for (let pad = 0xec; mots.length < codewordsDonnees(v); pad ^= 0xec ^ 0x11) mots.push(pad);
    return mots;
}

function positionsAlignement(v) {
    if (v === 1) return [];
    const n = Math.floor(v / 7) + 2;
    const pas = Math.ceil((v * 4 + 4) / (n * 2 - 2)) * 2;
    const r = [6];
    for (let i = 0, pos = v * 4 + 10; i < n - 1; i++, pos -= pas) r.splice(1, 0, pos);
    return r;
}

const bit = (x, i) => ((x >>> i) & 1) !== 0;

function construireMatrice(codewords, v, masque) {
    const taille = v * 4 + 17;
    const m = Array.from({ length: taille }, () => new Array(taille).fill(false));
    const fonction = Array.from({ length: taille }, () => new Array(taille).fill(false));
    const poser = (x, y, noir) => { m[y][x] = noir; fonction[y][x] = true; };

    // Motifs de synchronisation
    for (let i = 0; i < taille; i++) {
        poser(6, i, i % 2 === 0);
        poser(i, 6, i % 2 === 0);
    }
    // Repères de position (3 coins) avec séparateurs
    const repere = (cx, cy) => {
        for (let dy = -4; dy <= 4; dy++) {
            for (let dx = -4; dx <= 4; dx++) {
                const dist = Math.max(Math.abs(dx), Math.abs(dy));
                const x = cx + dx;
                const y = cy + dy;
                if (x >= 0 && x < taille && y >= 0 && y < taille) poser(x, y, dist !== 2 && dist !== 4);
            }
        }
    };
    repere(3, 3);
    repere(taille - 4, 3);
    repere(3, taille - 4);
    // Motifs d'alignement
    const al = positionsAlignement(v);
    al.forEach((cy, i) => al.forEach((cx, j) => {
        if ((i === 0 && j === 0) || (i === 0 && j === al.length - 1) || (i === al.length - 1 && j === 0)) return;
        for (let dy = -2; dy <= 2; dy++) {
            for (let dx = -2; dx <= 2; dx++) poser(cx + dx, cy + dy, Math.max(Math.abs(dx), Math.abs(dy)) !== 1);
        }
    }));

    // Informations de format (niveau M = 0b00) et de version
    const formatDonnees = (0 << 3) | masque;
    let rem = formatDonnees;
    for (let i = 0; i < 10; i++) rem = (rem << 1) ^ ((rem >>> 9) * 0x537);
    const bitsFormat = ((formatDonnees << 10) | rem) ^ 0x5412;
    for (let i = 0; i <= 5; i++) poser(8, i, bit(bitsFormat, i));
    poser(8, 7, bit(bitsFormat, 6));
    poser(8, 8, bit(bitsFormat, 7));
    poser(7, 8, bit(bitsFormat, 8));
    for (let i = 9; i < 15; i++) poser(14 - i, 8, bit(bitsFormat, i));
    for (let i = 0; i < 8; i++) poser(taille - 1 - i, 8, bit(bitsFormat, i));
    for (let i = 8; i < 15; i++) poser(8, taille - 15 + i, bit(bitsFormat, i));
    poser(8, taille - 8, true); // module sombre fixe

    if (v >= 7) {
        let r = v;
        for (let i = 0; i < 12; i++) r = (r << 1) ^ ((r >>> 11) * 0x1f25);
        const bitsVersion = (v << 12) | r;
        for (let i = 0; i < 18; i++) {
            const a = taille - 11 + (i % 3);
            const b = Math.floor(i / 3);
            poser(a, b, bit(bitsVersion, i));
            poser(b, a, bit(bitsVersion, i));
        }
    }

    // Placement des données en zigzag
    let k = 0;
    for (let droite = taille - 1; droite >= 1; droite -= 2) {
        if (droite === 6) droite = 5;
        for (let vert = 0; vert < taille; vert++) {
            for (let j = 0; j < 2; j++) {
                const x = droite - j;
                const monte = ((droite + 1) & 2) === 0;
                const y = monte ? taille - 1 - vert : vert;
                if (!fonction[y][x] && k < codewords.length * 8) {
                    m[y][x] = bit(codewords[k >>> 3], 7 - (k & 7));
                    k++;
                }
            }
        }
    }

    // Masque
    const formules = [
        (x, y) => (x + y) % 2 === 0,
        (x, y) => y % 2 === 0,
        (x, y) => x % 3 === 0,
        (x, y) => (x + y) % 3 === 0,
        (x, y) => (Math.floor(x / 3) + Math.floor(y / 2)) % 2 === 0,
        (x, y) => ((x * y) % 2) + ((x * y) % 3) === 0,
        (x, y) => (((x * y) % 2) + ((x * y) % 3)) % 2 === 0,
        (x, y) => (((x + y) % 2) + ((x * y) % 3)) % 2 === 0,
    ];
    for (let y = 0; y < taille; y++) {
        for (let x = 0; x < taille; x++) {
            if (!fonction[y][x] && formules[masque](x, y)) m[y][x] = !m[y][x];
        }
    }
    return m;
}

function penalite(m) {
    const n = m.length;
    let p = 0;
    const lignes = [];
    for (let y = 0; y < n; y++) lignes.push(m[y].map(Number).join(''));
    for (let x = 0; x < n; x++) lignes.push(m.map((l) => Number(l[x])).join(''));
    for (const l of lignes) {
        // Règle 1 : séries de 5 modules identiques ou plus
        const series = l.match(/0{5,}|1{5,}/g) || [];
        series.forEach((s) => { p += 3 + (s.length - 5); });
        // Règle 3 : motifs de type repère de position
        const pad = `0000${l}0000`;
        for (let i = 0; i + 11 <= pad.length; i++) {
            const f = pad.substr(i, 11);
            if (f === '00001011101' || f === '10111010000') p += 40;
        }
    }
    // Règle 2 : blocs 2x2
    for (let y = 0; y < n - 1; y++) {
        for (let x = 0; x < n - 1; x++) {
            if (m[y][x] === m[y][x + 1] && m[y][x] === m[y + 1][x] && m[y][x] === m[y + 1][x + 1]) p += 3;
        }
    }
    // Règle 4 : équilibre noir / blanc
    const noirs = m.reduce((s, l) => s + l.filter(Boolean).length, 0);
    const total = n * n;
    p += Math.max(0, Math.ceil(Math.abs(noirs * 20 - total * 10) / total) - 1) * 10;
    return p;
}

/** Matrice de modules (true = sombre). `masqueForce` (0 à 7) sert uniquement aux tests. */
export function qrMatrice(texte, masqueForce = null) {
    const octets = octetsUtf8(texte);
    let v = 1;
    while (v <= VERSION_MAX) {
        const bitsNecessaires = 4 + (v >= 10 ? 16 : 8) + octets.length * 8;
        if (bitsNecessaires <= codewordsDonnees(v) * 8) break;
        v++;
    }
    if (v > VERSION_MAX) throw new Error('Texte trop long pour ce générateur de QR code.');

    const codewords = entrelacer(codewordsDeDonnees(octets, v), v);
    if (masqueForce !== null) return construireMatrice(codewords, v, masqueForce);

    let meilleure = null;
    let scoreMin = Infinity;
    for (let masque = 0; masque < 8; masque++) {
        const m = construireMatrice(codewords, v, masque);
        const score = penalite(m);
        if (score < scoreMin) {
            scoreMin = score;
            meilleure = m;
        }
    }
    return meilleure;
}

/** QR code en SVG (zone de silence de 4 modules incluse). */
export function qrSvg(texte, { marge = 4, couleur = '#000' } = {}) {
    const m = qrMatrice(texte);
    const total = m.length + marge * 2;
    let d = '';
    m.forEach((ligne, y) => ligne.forEach((sombre, x) => {
        if (sombre) d += `M${x + marge},${y + marge}h1v1h-1z`;
    }));

    return `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ${total} ${total}" width="100%" height="100%" shape-rendering="crispEdges">`
        + `<rect width="${total}" height="${total}" fill="#fff"/><path d="${d}" fill="${couleur}"/></svg>`;
}
