/**
 * Collection page: instant filtering, sorting, shareable URL, grid or list view.
 */
(() => {
    'use strict';

    const { $, $$, countLabel, storage } = window.Regency;

    const form = $('[data-filters]');
    const container = $('[data-cards]');
    const cards = $$('[data-card]', container);
    const defaults = { q: '', brand: '', category: '', min: '', max: '', status: '', sort: 'newest' };

    const readForm = () => Object.fromEntries(
        Object.keys(defaults).map((key) => [key, form.elements[key].value.trim()]),
    );

    /* ---------- Filter ---------- */
    const matches = ({ dataset }, filter) => {
        const price = dataset.price === '' ? null : Number(dataset.price);
        return (!filter.brand || dataset.brand === filter.brand)
            && (!filter.category || dataset.category === filter.category)
            && (!filter.status || dataset.status === filter.status)
            && (!filter.min || (price !== null && price >= Number(filter.min)))
            && (!filter.max || (price !== null && price <= Number(filter.max)))
            && dataset.search.includes(filter.q.toLowerCase());
    };

    /* ---------- Sort (cars priced on request always come last by price) ---------- */
    const priceOr = (card, fallback) => (card.dataset.price === '' ? fallback : Number(card.dataset.price));
    const sorters = {
        'newest': (a, b) => b.dataset.year - a.dataset.year,
        'price-asc': (a, b) => priceOr(a, Number.MAX_VALUE) - priceOr(b, Number.MAX_VALUE),
        'price-desc': (a, b) => priceOr(b, -1) - priceOr(a, -1),
        'power': (a, b) => b.dataset.power - a.dataset.power,
    };

    /* ---------- Apply everything ---------- */
    const writeUrl = (filter) => {
        const query = new URLSearchParams(
            Object.entries(filter).filter(([key, value]) => value !== '' && value !== defaults[key]),
        ).toString();
        history.replaceState(null, '', query ? `?${query}` : location.pathname);
    };

    let sortedBy = null;
    const apply = () => {
        const filter = readForm();
        let count = 0;
        cards.forEach((card) => {
            card.hidden = !matches(card, filter);
            if (!card.hidden) count += 1;
        });
        if (filter.sort !== sortedBy) {
            sortedBy = filter.sort;
            cards.sort((a, b) => sorters[filter.sort](a, b) || a.dataset.lot.localeCompare(b.dataset.lot));
            container.append(...cards);
        }
        $('[data-result-count]').textContent = countLabel(count, 'automobile', 'automobiles');
        $('[data-empty]').hidden = count > 0;
        writeUrl(filter);
    };

    form.addEventListener('input', apply);
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        apply();
    });
    $('[data-filters-reset]').addEventListener('click', () => {
        Object.entries(defaults).forEach(([key, value]) => { form.elements[key].value = value; });
        apply();
    });
    sortedBy = form.elements.sort.value;            // PHP has already sorted the cards

    /* ---------- Filters panel on small screens ---------- */
    const toggle = $('[data-filters-toggle]');
    toggle.addEventListener('click', () => {
        const open = form.classList.toggle('is-open');
        toggle.setAttribute('aria-expanded', open);
    });

    /* ---------- Grid or list view, remembered ---------- */
    const setView = (view) => {
        container.classList.toggle('cards--list', view === 'list');
        $$('[data-view]').forEach((button) => button.setAttribute('aria-pressed', button.dataset.view === view));
    };
    $$('[data-view]').forEach((button) => button.addEventListener('click', () => {
        setView(button.dataset.view);
        storage.set('view', button.dataset.view);
    }));
    setView(storage.get('view', 'grid') === 'list' ? 'list' : 'grid');
})();
