/**
 * Car page: gallery, lightbox, share, brochure, payment estimator.
 * The Services page loads this file too, for the estimator.
 */
(() => {
    'use strict';

    const { $, $$, t, isRtl, toast, openDialog, closeDialog, setError } = window.Regency;

    /* ================================================================
       Gallery and lightbox
       ================================================================ */
    const gallery = $('[data-gallery]');
    const main = gallery && $('[data-gallery-main]', gallery);

    if (main) {
        const thumbs = $$('[data-gallery-thumb]', gallery);
        const lightbox = $('[data-lightbox]');
        let index = 0;

        /** The full-size photograph behind a thumbnail, or null for a name plate. */
        const photo = (i) => $('img', thumbs[i]);

        const show = (next) => {
            index = (next + thumbs.length) % thumbs.length;
            const source = photo(index) ?? $('.plate', thumbs[index]);
            const copy = source.cloneNode(true);
            if (copy instanceof HTMLImageElement) {
                copy.sizes = '(min-width: 1400px) 1320px, 100vw';
                copy.loading = 'eager';
            }
            main.replaceChildren(copy);
            $('[data-gallery-caption]', gallery).textContent = thumbs[index].dataset.caption;
            thumbs.forEach((thumb, i) => {
                if (i === index) thumb.setAttribute('aria-current', 'true');
                else thumb.removeAttribute('aria-current');
            });
        };

        const showInLightbox = (next) => {
            show(next);
            const image = $('[data-lightbox-image]', lightbox);
            const source = photo(index);
            image.src = source ? source.src : 'data:,';
            image.alt = source ? source.alt : '';
            image.hidden = !source;
            $('[data-lightbox-count]', lightbox).textContent = `${index + 1} / ${thumbs.length}`;
            $('[data-lightbox-caption]', lightbox).textContent = thumbs[index].dataset.caption;
        };

        thumbs.forEach((thumb, i) => thumb.addEventListener('click', () => show(i)));

        main.addEventListener('click', () => {
            showInLightbox(index);
            openDialog(lightbox);
        });
        $('[data-lightbox-close]', lightbox).addEventListener('click', () => closeDialog(lightbox));
        $$('[data-lightbox-step]', lightbox).forEach((button) => button.addEventListener('click', () => {
            showInLightbox(index + Number(button.dataset.lightboxStep));
        }));
        lightbox.addEventListener('click', (event) => {
            if (event.target === lightbox) closeDialog(lightbox);
        });
        document.addEventListener('keydown', (event) => {
            if (!lightbox.classList.contains('is-open')) return;
            if (event.key === 'ArrowRight') showInLightbox(index + (isRtl ? -1 : 1));
            if (event.key === 'ArrowLeft') showInLightbox(index + (isRtl ? 1 : -1));
        });

        /* Swipe inside the lightbox */
        let startX = null;
        lightbox.addEventListener('touchstart', (event) => { startX = event.touches[0].clientX; }, { passive: true });
        lightbox.addEventListener('touchend', (event) => {
            const distance = event.changedTouches[0].clientX - startX;
            if (Math.abs(distance) > 50) showInLightbox(index - Math.sign(distance) * (isRtl ? -1 : 1));
        });
    }

    /* ================================================================
       Share and brochure
       ================================================================ */
    const copyLink = async () => {
        try {
            await navigator.clipboard.writeText(location.href);
        } catch {                                   // no clipboard permission, or plain http
            const input = document.createElement('input');
            input.value = location.href;
            document.body.append(input);
            input.select();
            const copied = document.execCommand('copy');
            input.remove();
            if (!copied) {
                toast(t('Please copy the link from the address bar'));
                return;
            }
        }
        toast(t('Link copied'));
    };

    $('[data-share]')?.addEventListener('click', async ({ currentTarget }) => {
        const isTouch = window.matchMedia('(pointer: coarse)').matches;
        if (!navigator.share || !isTouch) {
            copyLink();
            return;
        }
        try {
            await navigator.share({ title: currentTarget.dataset.share, url: location.href });
        } catch (error) {
            if (error.name !== 'AbortError') copyLink();
        }
    });

    $('[data-print]')?.addEventListener('click', () => window.print());

    /* ================================================================
       Payment estimator
       ================================================================ */
    const estimator = $('[data-estimator]');
    if (estimator) {
        const priceInput = $('[data-estimator-price]', estimator);
        const down = $('[data-estimator-down]', estimator);
        const term = $('[data-estimator-term]', estimator);
        const monthlyRate = Number(estimator.dataset.rate) / 100 / 12;
        const money = (amount) => `$${Math.round(amount).toLocaleString('en-US')}`;
        const write = (name, text) => { $(`[data-estimator-${name}]`, estimator).textContent = text; };
        let result = null;

        const update = () => {
            const price = Number(priceInput ? priceInput.value : estimator.dataset.price);
            const months = Number(term.value);
            [down, term].forEach((slider) => {
                const filled = ((slider.value - slider.min) / (slider.max - slider.min)) * 100;
                slider.style.setProperty('--filled', `${filled}%`);
            });
            write('down-text', `${down.value}%`);
            write('term-text', t('%s months', months));
            term.setAttribute('aria-valuetext', t('%s months', months));
            down.setAttribute('aria-valuetext', t('%s percent', down.value));

            const valid = !priceInput || (price >= Number(priceInput.min) && price <= Number(priceInput.max));
            if (priceInput) setError(priceInput, valid ? '' : t('Please enter a price between $10,000 and $20,000,000.'));
            if (!valid) {
                result = null;
                write('monthly', '–');
                write('deposit', '–');
                write('loan', '–');
                return;
            }

            const deposit = price * (Number(down.value) / 100);
            const loan = price - deposit;
            const monthly = (loan * monthlyRate) / (1 - (1 + monthlyRate) ** -months);
            write('monthly', money(monthly));
            write('deposit', money(deposit));
            write('loan', money(loan));
            result = { price, deposit, monthly, months };
        };

        estimator.addEventListener('input', update);
        update();

        /** Text for the Enquiry Modal when "Apply for Finance" is pressed. */
        window.Regency.estimatorMessage = () => (result
            ? [
                t('I would like to apply for finance.'),
                t('Price: %s', money(result.price)),
                t('Down payment: %s', `${money(result.deposit)} (${down.value}%)`),
                t('Term: %s months', result.months),
                t('Estimated payment: %s a month', money(result.monthly)),
            ].join('\n')
            : t('I would like to apply for finance.'));
    }
})();
