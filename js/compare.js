/**
 * Compare page: keeps the stored selection in step with ?ids= in the URL.
 */
(() => {
    'use strict';

    const { $, $$, compare } = window.Regency;
    const page = $('[data-compare-page]');
    const ids = page.dataset.ids ? page.dataset.ids.split(',') : [];

    if (new URLSearchParams(location.search).has('ids')) {
        compare.replace(ids);                       // the address is the truth
    } else if (compare.ids.length) {                // opened from the menu: show the stored cars
        location.replace(`${location.pathname}?ids=${compare.ids.map(encodeURIComponent).join(',')}`);
    }

    $$('[data-compare-remove]', page).forEach((link) => {
        link.addEventListener('click', () => compare.remove(link.dataset.compareRemove));
    });

    const list = $('[data-compare-list]', page);
    const button = $('[data-compare-add]', page);
    button?.addEventListener('click', () => {
        list.hidden = !list.hidden;
        button.setAttribute('aria-expanded', !list.hidden);
        if (!list.hidden) {
            list.scrollIntoView({ block: 'nearest' });
            $('a', list).focus({ preventScroll: true });
        }
    });
    page.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !list.hidden) {
            list.hidden = true;
            button.setAttribute('aria-expanded', 'false');
            button.focus();
        }
    });
})();
