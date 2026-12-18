/*
 * Arrière-plan animé de la bannière d'accueil : des points qui dérivent lentement
 * et se relient quand ils sont proches, comme un réseau. Le pointeur attire les
 * liens autour de lui. Léger : l'animation s'arrête quand la bannière n'est pas
 * visible ou que l'onglet est en arrière-plan, et reste fixe si l'utilisateur a
 * demandé de réduire les animations.
 */
export function demarrerFondReseau(toile) {
    const ctx = toile.getContext('2d');
    if (!ctx) return;

    const accent = getComputedStyle(toile).color; // couleur de text-or-300 (or ou rouge selon le thème)
    const reduit = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const DISTANCE = 140;
    let largeur = 0, hauteur = 0, points = [], visible = true, enCours = false;
    const souris = { x: -9999, y: -9999 };

    function dimensionner() {
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        const zone = toile.getBoundingClientRect();
        largeur = zone.width;
        hauteur = zone.height;
        toile.width = Math.round(largeur * ratio);
        toile.height = Math.round(hauteur * ratio);
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);

        // Densité proportionnelle à la surface, plafonnée pour les grands écrans
        const nombre = Math.min(110, Math.round((largeur * hauteur) / 11000));
        points = Array.from({ length: nombre }, (_, i) => ({
            x: Math.random() * largeur,
            y: Math.random() * hauteur,
            vx: (Math.random() - 0.5) * 0.3,
            vy: (Math.random() - 0.5) * 0.3,
            r: Math.random() * 1.6 + 0.6,
            accent: i % 7 === 0,
        }));
    }

    function dessiner() {
        ctx.clearRect(0, 0, largeur, hauteur);

        for (const p of points) {
            if (!reduit) {
                p.x += p.vx;
                p.y += p.vy;
                if (p.x < -20) p.x = largeur + 20; else if (p.x > largeur + 20) p.x = -20;
                if (p.y < -20) p.y = hauteur + 20; else if (p.y > hauteur + 20) p.y = -20;
            }
        }

        // Liens entre points proches (et vers le pointeur)
        for (let i = 0; i < points.length; i++) {
            const a = points[i];
            for (let j = i + 1; j < points.length; j++) {
                const b = points[j];
                const d = Math.hypot(a.x - b.x, a.y - b.y);
                if (d < DISTANCE) {
                    ctx.strokeStyle = `rgba(255,255,255,${0.2 * (1 - d / DISTANCE)})`;
                    ctx.lineWidth = 1;
                    ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(b.x, b.y); ctx.stroke();
                }
            }
            const ds = Math.hypot(a.x - souris.x, a.y - souris.y);
            if (ds < DISTANCE * 1.4) {
                ctx.globalAlpha = 0.45 * (1 - ds / (DISTANCE * 1.4));
                ctx.strokeStyle = accent;
                ctx.beginPath(); ctx.moveTo(a.x, a.y); ctx.lineTo(souris.x, souris.y); ctx.stroke();
                ctx.globalAlpha = 1;
            }
        }

        for (const p of points) {
            ctx.fillStyle = p.accent ? accent : 'rgba(255,255,255,.7)';
            ctx.beginPath(); ctx.arc(p.x, p.y, p.accent ? p.r + 0.8 : p.r, 0, Math.PI * 2); ctx.fill();
        }
    }

    function boucle() {
        if (!visible || document.hidden || reduit) { enCours = false; return; }
        dessiner();
        requestAnimationFrame(boucle);
    }
    function relancer() {
        if (reduit) { dessiner(); return; }
        if (!enCours && visible && !document.hidden) { enCours = true; requestAnimationFrame(boucle); }
    }

    const banniere = toile.parentElement;
    banniere.addEventListener('pointermove', (e) => {
        const zone = toile.getBoundingClientRect();
        souris.x = e.clientX - zone.left;
        souris.y = e.clientY - zone.top;
        if (reduit) dessiner();
    });
    banniere.addEventListener('pointerleave', () => { souris.x = souris.y = -9999; if (reduit) dessiner(); });

    new IntersectionObserver(([entree]) => { visible = entree.isIntersecting; relancer(); }).observe(toile);
    document.addEventListener('visibilitychange', relancer);

    let minuterie;
    window.addEventListener('resize', () => { clearTimeout(minuterie); minuterie = setTimeout(() => { dimensionner(); relancer(); }, 150); });

    dimensionner();
    relancer();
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
