import './bootstrap';
import Alpine from 'alpinejs';
import { afficher } from './loading';

window.Alpine = Alpine;
Alpine.start();

// ---- Filtres : rien ne s'applique avant « Appliquer » (ou Entrée) --------
// Le bouton passe au vert dès qu'un choix diffère de la liste affichée.
const etatFiltres = (form) => new URLSearchParams(new FormData(form)).toString();
const marquerFiltres = (form) => {
    if (form?.dataset.initial !== undefined) form.toggleAttribute('data-modifie', etatFiltres(form) !== form.dataset.initial);
};
['change', 'input', 'filtres:change'].forEach((type) =>
    document.addEventListener(type, (e) => {
        const form = e.target.closest?.('form[data-filters]');
        if (form) setTimeout(() => marquerFiltres(form));
    }));
// Après le premier rendu d'Alpine (champs cachés des listes à choix multiple).
window.addEventListener('load', () => setTimeout(() =>
    document.querySelectorAll('form[data-filters]').forEach((f) => (f.dataset.initial = etatFiltres(f)))));
// Les champs vides ne polluent pas l'adresse.
document.addEventListener('submit', (e) => {
    if (!e.target.matches('form[data-filters]')) return;
    e.target.querySelectorAll('input, select').forEach((c) => { if (c.name && c.value === '') c.disabled = true; });
});
window.addEventListener('pageshow', () => document.querySelectorAll('form[data-filters] :disabled').forEach((c) => (c.disabled = false)));

// ---- Modales communes -------------------------------------------------
document.addEventListener('click', (e) => {
    const ouvrir = e.target.closest('[data-modal-open]');
    if (ouvrir) document.getElementById(ouvrir.dataset.modalOpen)?.showModal();
    if (e.target.closest('[data-modal-close]')) e.target.closest('dialog')?.close();
    // Clic sur le fond : la cible est le <dialog> lui-même.
    if (e.target.matches('dialog.prima-modal')) e.target.close();
});

// ---- Confirmation avant envoi d'un formulaire ou suivi d'un lien ------
function demanderConfirmation(el, continuer) {
    const boite = document.getElementById('confirm-dialog');
    const danger = el.hasAttribute('data-confirm-danger');
    boite.querySelector('#confirm-title').textContent = el.dataset.confirmTitle || 'Confirmer l’action';
    boite.querySelector('[data-confirm-message]').textContent = el.dataset.confirm;
    const icone = boite.querySelector('[data-confirm-icon]');
    icone.classList.toggle('!bg-rose-50', danger);
    icone.classList.toggle('!text-rose-700', danger);
    const ok = boite.querySelector('[data-confirm-ok]');
    ok.textContent = el.dataset.confirmLabel || 'Confirmer';
    ok.classList.toggle('!bg-rose-700', danger);
    ok.onclick = () => { boite.close(); continuer(); };
    boite.showModal();
}

document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!form.matches('form[data-confirm]') || form.dataset.confirmOk) return;
    e.preventDefault();
    e.stopImmediatePropagation();
    const bouton = e.submitter;
    demanderConfirmation(form, () => {
        form.dataset.confirmOk = '1';
        form.requestSubmit(bouton);
        delete form.dataset.confirmOk;
    });
}, true);

document.addEventListener('click', (e) => {
    const lien = e.target.closest('a[data-confirm]');
    if (!lien) return;
    e.preventDefault();
    demanderConfirmation(lien, () => { afficher(); window.location.href = lien.href; });
});
