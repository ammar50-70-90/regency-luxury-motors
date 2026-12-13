/**
 * Purchase page: shows the address fields only when they are needed
 * and keeps the sums beside the form up to date.
 */
(() => {
    'use strict';

    const form = document.querySelector('[data-purchase]');
    if (!form) return;

    const find = (selector) => form.querySelector(selector);
    const price = Number(form.dataset.price);
    const deposit = Number(form.dataset.deposit);
    const money = (amount) => `$${amount.toLocaleString('en-US')}`;
    const address = find('[data-address]');
    const country = find('[data-country]');

    const update = () => {
        const { delivery, method, plan } = form.elements;

        address.hidden = address.disabled = delivery.value === 'collect';
        country.hidden = country.querySelector('input').disabled = delivery.value !== 'worldwide';

        /* With finance the bank pays the rest, so the first payment is the deposit */
        const financed = method.value === 'finance';
        find('[data-plan]').hidden = financed;
        const first = plan.value === 'full' && !financed ? price : deposit;
        find('[data-sum-first]').textContent = money(first);
        find('[data-sum-rest]').textContent = money(price - first);
    };

    form.addEventListener('change', update);
    update();
})();
