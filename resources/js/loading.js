// Voile de chargement : s'affiche dès qu'une action quitte la page, pour que le clic se voie tout de suite.
// Désactivable sur un lien ou un formulaire avec data-no-loading.

// Adresses qui renvoient un fichier : la page reste en place, le voile ne doit pas apparaître.
const FICHIER = /export|template|\/pdf$|-pdf$|\.docx$|\.csv$|\.pdf$|\.xlsx$|download|^\/storage\//i;

let voile = null;
let attente = null;
let secours = null;

function creer() {
    const el = document.createElement('div');
    el.className = 'prima-loading';
    el.setAttribute('role', 'status');
    // « popover » : passe aussi au-dessus d'une modale ouverte.
    el.setAttribute('popover', 'manual');
    // Cercle de points blancs, sans cadre ; le texte reste lu par les lecteurs d'écran.
    const points = Array.from({ length: 12 }, (_, i) => `<i style="--i:${i}"></i>`).join('');
    el.innerHTML = `<span class="prima-loading__roue" aria-hidden="true">${points}</span><span class="prima-loading__texte sr-only"></span>`;
    document.body.appendChild(el);
    return el;
}

export function afficher(texte = 'Chargement…', delai = 0) {
    clearTimeout(attente);
    attente = setTimeout(() => {
        voile ??= creer();
        voile.querySelector('.prima-loading__texte').textContent = texte;
        voile.classList.add('est-visible');
        voile.showPopover?.();
        document.body.setAttribute('aria-busy', 'true');
        clearTimeout(secours);
        secours = setTimeout(masquer, 30000);
    }, delai);
}

export function masquer() {
    clearTimeout(attente);
    clearTimeout(secours);
    voile?.classList.remove('est-visible');
    if (voile?.matches(':popover-open')) voile.hidePopover();
    document.body.removeAttribute('aria-busy');
}

// Écoute sur window : passe après les contrôles qui peuvent annuler l'envoi.
window.addEventListener('submit', (e) => {
    const form = e.target;
    if (e.defaultPrevented || form.hasAttribute('data-no-loading') || form.target === '_blank') return;
    // getAttribute : un champ nommé « method » ou « action » masquerait la propriété du formulaire.
    const methode = (e.submitter?.getAttribute('formmethod') || form.getAttribute('method') || 'get').toLowerCase();
    if (methode === 'dialog') return;
    const adresse = new URL(e.submitter?.getAttribute('formaction') || form.getAttribute('action') || location.href, location.href);
    if (methode === 'get' && FICHIER.test(adresse.pathname)) return;
    const chemin = adresse.pathname.replace(/\/$/, '');
    const texte = chemin.endsWith('/login') ? 'Connexion en cours…'
        : chemin.endsWith('/logout') ? 'Déconnexion…'
        : methode === 'post' ? 'Traitement en cours…' : 'Chargement…';
    afficher(texte);
});

window.addEventListener('click', (e) => {
    if (e.defaultPrevented || e.button !== 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
    const lien = e.target.closest?.('a[href]');
    if (!lien || lien.target === '_blank' || lien.hasAttribute('download') || lien.hasAttribute('data-no-loading')) return;
    const adresse = new URL(lien.href, location.href);
    if (adresse.origin !== location.origin || FICHIER.test(adresse.pathname)) return;
    if (lien.getAttribute('href').startsWith('#') || (adresse.hash && adresse.pathname === location.pathname && adresse.search === location.search)) return;
    // Court délai : une page rapide ne doit pas faire clignoter l'écran.
    afficher('Chargement…', 150);
});

// Retour arrière, ou chargement interrompu par Échap.
window.addEventListener('pageshow', masquer);
window.addEventListener('keydown', (e) => { if (e.key === 'Escape') masquer(); });
