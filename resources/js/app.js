import './bootstrap';
import Alpine from 'alpinejs';
import { afficher } from './loading';

window.Alpine = Alpine;
Alpine.start();

// ---- Filtres : la liste se met à jour dès qu'un choix change ----------
document.addEventListener('change', (e) => {
    const form = e.target.closest('form[data-auto-submit]');
    if (form && e.target.matches('select, input[type="date"], input[type="checkbox"][data-submit]')) form.requestSubmit();
});
// Les champs vides ne polluent pas l'adresse.
document.addEventListener('submit', (e) => {
    if (!e.target.matches('form[data-auto-submit]')) return;
    e.target.querySelectorAll('input, select').forEach((c) => { if (c.name && c.value === '') c.disabled = true; });
});
window.addEventListener('pageshow', () => document.querySelectorAll('form[data-auto-submit] :disabled').forEach((c) => (c.disabled = false)));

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
