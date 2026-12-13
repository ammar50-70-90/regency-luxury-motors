/**
 * Admin: asks before anything that cannot be undone.
 * Any form with data-confirm="question" waits for an answer first.
 */
(() => {
    'use strict';

    const dialog = document.querySelector('[data-confirm-dialog]');
    let waiting = null;

    document.addEventListener('submit', (event) => {
        const question = event.target.dataset.confirm;
        if (!question) return;
        event.preventDefault();
        waiting = event.target;
        dialog.querySelector('[data-confirm-text]').textContent = question;
        dialog.querySelector('[data-confirm-yes]').textContent = event.target.dataset.yes;
        dialog.showModal();
        dialog.querySelector('[data-confirm-no]').focus();
    });

    /* form.submit() does not fire the submit event again */
    dialog.querySelector('[data-confirm-yes]').addEventListener('click', () => waiting?.submit());
    dialog.querySelector('[data-confirm-no]').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => { if (event.target === dialog) dialog.close(); });
    dialog.addEventListener('close', () => { waiting = null; });
})();
