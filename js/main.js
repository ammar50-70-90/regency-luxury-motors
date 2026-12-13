/**
 * Shared behaviour for every public page.
 *
 *  1. Helpers              6. Booking and Enquiry modals
 *  2. Toasts               7. Forms
 *  3. Stored lists         8. Scroll effects
 *  4. Dialogs              9. Home page
 *  5. Header and menu     10. Private Selection page
 *
 * Other scripts use the small public interface window.Regency.
 */
(() => {
    'use strict';

    /* ================================================================
       1. Helpers
       ================================================================ */
    const $ = (selector, root = document) => root.querySelector(selector);
    const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

    const base = document.body.dataset.base;
    const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    const isRtl = document.documentElement.dir === 'rtl';

    /** Translations printed by the footer when the page is in Arabic: English => Arabic. */
    const texts = JSON.parse($('#texts')?.textContent ?? '{}');

    /** Translate a text and fill its %s places. */
    const t = (text, ...values) => {
        let i = 0;
        return (texts[text] ?? text).replace(/%s/g, (place) => (i < values.length ? values[i++] : place));
    };

    /** Counted nouns. Arabic uses one, two, 3 to 10, and 11 or more. */
    const countLabel = (count, one, many) => {
        if (!texts[many]) return `${count} ${count === 1 ? one : many}`;
        const [single, double, few, more] = texts[many].split('|');
        if (count === 1) return single;
        if (count === 2) return double;
        return `${count} ${count >= 3 && count <= 10 ? few : more}`;
    };

    /** localStorage that never throws (private browsing, full or damaged storage). */
    const storage = {
        get(key, fallback) {
            try {
                const value = JSON.parse(localStorage.getItem(`regency:${key}`));
                return value ?? fallback;
            } catch {
                return fallback;
            }
        },
        set(key, value) {
            try {
                localStorage.setItem(`regency:${key}`, JSON.stringify(value));
            } catch { /* storage unavailable: the choice lasts for this page only */ }
        },
    };

    /** The collection from /api/cars.php, requested once per page. */
    let carsRequest = null;
    const getCars = () => {
        carsRequest ??= fetch(`${base}api/cars.php`)
            .then((response) => {
                if (!response.ok) throw new Error(`cars.php answered ${response.status}`);
                return response.json();
            })
            .then((data) => data.cars)
            .catch((error) => {
                carsRequest = null;
                throw error;
            });
        return carsRequest;
    };

    /** Graphite name plate, used whenever a photograph is missing. */
    const createPlate = (name, className = '') => {
        const plate = document.createElement('span');
        plate.className = `plate ${className}`.trim();
        const text = document.createElement('span');
        text.textContent = name;
        plate.append(text);
        return plate;
    };

    const createCarImage = (car) => {
        if (!car.image) return createPlate(car.name);
        const image = new Image(800, 500);
        image.src = car.image;
        image.alt = car.name;
        image.dataset.plate = car.name;
        return image;
    };

    document.addEventListener('error', ({ target }) => {
        if (target instanceof HTMLImageElement && target.dataset.plate) {
            target.replaceWith(createPlate(target.dataset.plate, target.className));
        }
    }, true);

    /* ================================================================
       2. Toasts
       ================================================================ */
    const toast = (message) => {
        const element = document.createElement('p');
        element.className = 'toast';
        element.textContent = message;
        $('[data-toasts]').append(element);
        requestAnimationFrame(() => requestAnimationFrame(() => element.classList.add('is-visible')));
        setTimeout(() => {
            element.classList.remove('is-visible');
            setTimeout(() => element.remove(), 400);
        }, 3000);
    };

    /* ================================================================
       3. Stored lists: favorites and compare
       ================================================================ */
    const createList = (key, limit = Infinity) => {
        const read = () => {
            const stored = storage.get(key, []);
            return Array.isArray(stored) ? stored.filter((id) => typeof id === 'string') : [];
        };
        let ids = read();
        const listeners = [];
        const notify = () => listeners.forEach((listener) => listener(ids));
        const save = (next) => {
            ids = [...new Set(next)].slice(0, limit);
            storage.set(key, ids);
            notify();
        };
        window.addEventListener('storage', (event) => {
            if (event.key === `regency:${key}`) {
                ids = read();
                notify();
            }
        });
        return {
            get ids() { return ids; },
            has: (id) => ids.includes(id),
            isFull: () => ids.length >= limit,
            add: (id) => save([...ids, id]),
            remove: (id) => save(ids.filter((other) => other !== id)),
            replace: save,
            clear: () => save([]),
            onChange(listener) {
                listeners.push(listener);
                listener(ids);
            },
        };
    };

    const favorites = createList('favorites');
    const compare = createList('compare', 3);

    /* ---------- Favorites ---------- */
    favorites.onChange((ids) => {
        const counter = $('[data-favorites-count]');
        counter.textContent = ids.length;
        counter.classList.toggle('is-empty', ids.length === 0);
        $$('[data-favorite]').forEach((button) => {
            const saved = ids.includes(button.dataset.favorite);
            button.setAttribute('aria-pressed', saved);
            const label = $('[data-favorite-label]', button);
            if (label) label.textContent = saved ? t('Saved') : t('Save');
        });
    });

    /* ---------- Compare ---------- */
    const toggleCompare = (id) => {
        if (compare.has(id)) {
            compare.remove(id);
            return;
        }
        if (compare.isFull()) {
            toast(t('You can compare up to three cars'));
            return;
        }
        compare.add(id);
    };

    const syncCompareControls = () => {
        $$('[data-compare]').forEach((input) => { input.checked = compare.has(input.dataset.compare); });
        $$('[data-compare-toggle]').forEach((button) => {
            const added = compare.has(button.dataset.compareToggle);
            button.setAttribute('aria-pressed', added);
            $('[data-compare-label]', button).textContent = added ? t('Added to compare') : t('Compare');
        });
    };

    const compareBar = $('[data-compare-bar]');
    const compareBarAllowed = !$('[data-compare-page]');

    const renderCompareBar = async (ids) => {
        const visible = compareBarAllowed && ids.length > 0;
        if (!visible) {
            compareBar.classList.remove('is-visible');
            document.body.classList.remove('has-compare-bar');
            compareBar.hidden = true;
            return;
        }
        const link = $('[data-compare-link]');
        link.textContent = `${t('Compare')} (${ids.length})`;
        link.href = `${base}compare.php?ids=${ids.map(encodeURIComponent).join(',')}`;

        let cars = [];
        try {
            cars = await getCars();
        } catch { /* the bar still works without thumbnails */ }
        if (ids !== compare.ids) return;            // the list changed while loading

        $('[data-compare-cars]').replaceChildren(...ids
            .map((id) => cars.find((car) => car.id === id))
            .filter(Boolean)
            .map((car) => {
                const item = document.createElement('div');
                item.className = 'compare-bar__car';
                const name = document.createElement('span');
                name.textContent = car.name;
                item.append(createCarImage(car), name);
                return item;
            }));

        compareBar.hidden = false;
        document.body.classList.add('has-compare-bar');
        requestAnimationFrame(() => requestAnimationFrame(() => compareBar.classList.add('is-visible')));
    };

    compare.onChange((ids) => {
        syncCompareControls();
        renderCompareBar(ids);
    });

    $('[data-compare-clear]').addEventListener('click', () => compare.clear());

    document.addEventListener('change', ({ target }) => {
        if (target.matches('[data-compare]')) {
            toggleCompare(target.dataset.compare);
            syncCompareControls();
        }
    });

    document.addEventListener('click', ({ target }) => {
        const heart = target.closest('[data-favorite]');
        if (heart) {
            const id = heart.dataset.favorite;
            if (favorites.has(id)) {
                favorites.remove(id);
                toast(t('Removed from your Private Selection'));
            } else {
                favorites.add(id);
                toast(t('Added to your Private Selection'));
            }
        }
        const compareButton = target.closest('[data-compare-toggle]');
        if (compareButton) toggleCompare(compareButton.dataset.compareToggle);
    });

    /* ================================================================
       4. Dialogs: focus trap, Esc, scroll lock.
          Shared by the modals, the mobile menu and the lightbox.
       ================================================================ */
    const focusable = 'a[href], button:not([disabled]), input:not([type="hidden"]):not([tabindex="-1"]), select, textarea, [tabindex="0"]';
    const openDialogs = [];

    const trapFocus = (event) => {
        const dialog = openDialogs.at(-1);
        if (!dialog) return;
        if (event.key === 'Escape') {
            event.preventDefault();
            closeDialog(dialog.element);
            return;
        }
        if (event.key !== 'Tab') return;
        const items = $$(focusable, dialog.element).filter((item) => item.offsetParent !== null || item.getClientRects().length);
        if (!items.length) return;
        const [first, last] = [items[0], items.at(-1)];
        const outside = !dialog.element.contains(document.activeElement);
        if (event.shiftKey && (document.activeElement === first || outside)) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || outside)) {
            event.preventDefault();
            first.focus();
        }
    };
    document.addEventListener('keydown', trapFocus);

    const openDialog = (element, { onClose, focus } = {}) => {
        if (openDialogs.some((dialog) => dialog.element === element)) return;
        openDialogs.push({ element, onClose, returnTo: document.activeElement });
        const scrollbar = window.innerWidth - document.documentElement.clientWidth;
        if (openDialogs.length === 1) document.documentElement.style.setProperty('--scrollbar', `${scrollbar}px`);
        document.documentElement.classList.add('is-locked');
        clearTimeout(element.closeTimer);
        element.hidden = false;
        element.getBoundingClientRect();            // apply the start state before the transition
        element.classList.add('is-open');
        (focus ?? $(focusable, element))?.focus({ preventScroll: true });
    };

    const closeDialog = (element) => {
        const index = openDialogs.findIndex((dialog) => dialog.element === element);
        if (index === -1) return;
        const [dialog] = openDialogs.splice(index, 1);
        element.classList.remove('is-open');
        element.closeTimer = setTimeout(() => { element.hidden = true; }, reducedMotion ? 0 : 350);
        if (!openDialogs.length) document.documentElement.classList.remove('is-locked');
        dialog.onClose?.();
        dialog.returnTo?.focus?.({ preventScroll: true });
    };

    /* ================================================================
       5. Header and mobile menu
       ================================================================ */
    const header = $('[data-header]');
    const onScroll = () => header.classList.toggle('is-compact', window.scrollY > 40);
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    const menu = $('[data-menu]');
    const menuButton = $('[data-menu-open]');
    menuButton.addEventListener('click', () => {
        menuButton.setAttribute('aria-expanded', 'true');
        openDialog(menu, { onClose: () => menuButton.setAttribute('aria-expanded', 'false') });
    });
    $('[data-menu-close]').addEventListener('click', () => closeDialog(menu));
    $$('a', menu).forEach((link) => link.addEventListener('click', () => closeDialog(menu)));

    $('[data-back-to-top]').addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: reducedMotion ? 'auto' : 'smooth' });
    });

    /* ---------- Cookie notice ---------- */
    const cookie = $('[data-cookie]');
    cookie.hidden = storage.get('cookies', false) === true;
    $('[data-cookie-accept]').addEventListener('click', () => {
        storage.set('cookies', true);
        cookie.hidden = true;
    });

    /* ================================================================
       6. Booking and Enquiry modals
       ================================================================ */
    /**
     * Open a modal and pre-fill its form.
     * options: { car, type, subject, message }
     */
    const openModal = (name, options = {}) => {
        if (!menu.hidden) closeDialog(menu);
        const modal = $(`[data-modal="${name}"]`);
        const form = $('form', modal);

        $('[data-modal-form]', modal).hidden = false;
        $('[data-modal-success]', modal).hidden = true;
        clearErrors(form);

        const choose = (field, value) => {
            const select = form.elements[field];
            if (select && [...select.options].some((option) => option.value === value)) select.value = value;
        };
        if (form.elements.car) choose('car', options.car ?? '');
        if (form.elements.subject) choose('subject', options.subject ?? 'general');
        if (form.elements.type) form.elements.type.value = options.type ?? 'viewing';
        if (form.elements.message) form.elements.message.value = options.message ?? '';

        openDialog(modal, { focus: $('[data-close]', modal) });
        $('.modal__panel', modal).scrollTop = 0;
    };

    document.addEventListener('click', ({ target }) => {
        const opener = target.closest('[data-open]');
        if (opener) {
            const { open, car, type, subject, message } = opener.dataset;
            const prepared = 'fromEstimator' in opener.dataset ? window.Regency.estimatorMessage?.() : message;
            openModal(open, { car, type, subject, message: prepared });
            return;
        }
        const modal = target.closest('[data-modal]');
        if (modal && target.closest('[data-close]')) closeDialog(modal);
    });

    /* Close on a click that both starts and ends on the backdrop. */
    $$('[data-modal]').forEach((modal) => {
        let startedOnBackdrop = false;
        modal.addEventListener('pointerdown', (event) => { startedOnBackdrop = event.target === modal; });
        modal.addEventListener('click', (event) => {
            if (event.target === modal && startedOnBackdrop) closeDialog(modal);
        });
    });

    const showSuccess = (modal, data) => {
        const success = $('[data-modal-success]', modal);
        $('[data-success-title]', success).textContent = data.title ?? '';
        $('[data-success-text]', success).textContent = data.text ?? '';
        const reference = $('[data-success-reference]', success);
        if (reference) reference.textContent = data.reference ?? '';
        $('[data-modal-form]', modal).hidden = true;
        success.hidden = false;
        success.focus();
    };

    /* ================================================================
       7. Forms: inline validation and sending
       ================================================================ */
    const setError = (input, message) => {
        const field = input.closest('.field');
        if (!field) return;
        field.classList.toggle('has-error', message !== '');
        $('.field__error', field).textContent = message;
        if (message) input.setAttribute('aria-invalid', 'true');
        else input.removeAttribute('aria-invalid');
    };

    const setStatus = (form, message, isError = true) => {
        const status = $('[data-form-status]', form);
        status.textContent = message;
        status.classList.toggle('is-error', isError);
    };

    const clearErrors = (form) => {
        $$('[aria-invalid]', form).forEach((input) => setError(input, ''));
        setStatus(form, '');
    };

    const messages = {
        name: t('Please enter your name.'),
        email: t('Please enter a valid email address.'),
        phone: t('Please enter a valid phone number.'),
        car: t('Please choose a car.'),
        date: t('Please choose a date.'),
        time: t('Please choose an hour.'),
        message: t('Please write a short message.'),
        brand: t('Please enter the brand.'),
        model: t('Please enter the model.'),
        year: t('Please enter a valid year.'),
        mileage: t('Please enter the mileage in kilometres.'),
        condition: t('Please choose the condition.'),
        password: t('Please enter your password.'),
        new_password: t('Please choose a password of at least 8 characters.'),
        country: t('Please enter the country.'),
        city: t('Please enter the city.'),
        address: t('Please enter the full address.'),
        agree: t('Please tick this box to place the order.'),
    };

    /** The same rules PHP applies. Returns an error message or an empty string. */
    const checkField = (input) => {
        const value = input.value.trim();
        const message = messages[input.name] ?? t('Please complete this field.');
        if (input.type === 'checkbox') return input.required && !input.checked ? message : '';
        if (input.required && value === '') return message;
        if (value === '') return input.validity.badInput ? message : '';

        if (input.name === 'name' && value.length < 2) return message;
        if (['message', 'address'].includes(input.name) && value.length < 5) return message;
        if (input.minLength > 0 && input.value.length < input.minLength) return message;
        if (input.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) return message;
        if (input.type === 'tel') {
            const digits = value.replace(/\D/g, '').length;
            if (!/^\+?[\d\s().-]+$/.test(value) || digits < 6 || digits > 15) return message;
        }
        if (input.type === 'number' && !input.checkValidity()) return message;
        if (input.type === 'date') {
            if (value < input.min) return t('Please choose a date in the future.');
            if (value > input.max) return t('We take appointments up to six months ahead.');
            const [year, month, day] = value.split('-').map(Number);
            if (new Date(year, month - 1, day).getDay() === 0) {
                return t('We are closed on Sundays. Please call us to arrange a Sunday visit.');
            }
        }
        return '';
    };

    const fieldsOf = (form) => $$('.field input, .field select, .field textarea', form)
        .filter((input) => !input.matches(':disabled'));

    const validate = (form) => {
        let first = null;
        fieldsOf(form).forEach((input) => {
            const message = checkField(input);
            setError(input, message);
            if (message && !first) first = input;
        });
        first?.focus();
        return !first;
    };

    const send = async (form) => {
        const button = $('[type="submit"]', form);
        button.disabled = true;
        setStatus(form, '');
        try {
            const response = await fetch(form.action, { method: 'POST', body: new FormData(form) });
            const data = await response.json();
            if (data.ok) {
                form.reset();
                const modal = form.closest('[data-modal]');
                if (modal) showSuccess(modal, data);
                else setStatus(form, data.message, false);
                return;
            }
            let first = null;
            Object.entries(data.errors ?? {}).forEach(([name, message]) => {
                const input = form.elements[name];
                if (input instanceof Element) {
                    setError(input, message);
                    first ??= input;
                }
            });
            setStatus(form, first ? '' : data.message);
            first?.focus();
        } catch {
            setStatus(form, t('We could not reach the server. Please check your connection and try again.'));
        } finally {
            button.disabled = false;
        }
    };

    $$('[data-validate], [data-ajax-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const valid = validate(form);
            if (!valid || 'ajaxForm' in form.dataset) event.preventDefault();
            if (valid && 'ajaxForm' in form.dataset) send(form);
        });
        /* Once a field shows an error, correct it as the visitor types. */
        form.addEventListener('input', ({ target }) => {
            if (target.matches('[aria-invalid]')) setError(target, checkField(target));
        });
    });

    /* ================================================================
       8. Scroll effects: reveal and count-up
       ================================================================ */
    const reveal = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.add('is-visible');
            reveal.unobserve(entry.target);
        });
    }, { threshold: 0.08, rootMargin: '0px 0px -6% 0px' });
    $$('[data-reveal]').forEach((element) => reveal.observe(element));

    const countUp = (element) => {
        const target = Number(element.dataset.count);
        const duration = 1800;
        const start = performance.now();
        const step = (now) => {
            const progress = Math.min(1, (now - start) / duration);
            const eased = 1 - (1 - progress) ** 4;
            element.textContent = Math.round(target * eased).toLocaleString('en-US');
            if (progress < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    };
    if (!reducedMotion) {
        const counter = new IntersectionObserver((entries) => {
            entries.filter((entry) => entry.isIntersecting).forEach((entry) => {
                countUp(entry.target);
                counter.unobserve(entry.target);
            });
        }, { threshold: 0.6 });
        $$('[data-count]').forEach((element) => counter.observe(element));
    }

    /* ================================================================
       9. Home page: featured slider and testimonials
       ================================================================ */
    const slider = $('[data-slider]');
    if (slider) {
        const track = $('[data-slider-track]', slider);
        const slides = [...track.children];
        const bar = $('[data-slider-bar]', slider);
        const current = $('[data-slider-current]', slider);
        const buttons = $$('[data-slide]');
        let index = 0;
        let target = null;          // car the arrows are moving to, so quick clicks add up

        /* In Arabic the track runs the other way and scrollLeft counts down from 0. */
        const direction = isRtl ? -1 : 1;
        const startOf = (slide) => (isRtl ? slide.offsetLeft + slide.offsetWidth : slide.offsetLeft);
        const offsetOf = (slide) => (startOf(slide) - startOf(slides[0])) * direction;
        const position = () => track.scrollLeft * direction;

        const update = () => {
            const last = track.scrollWidth - track.clientWidth;
            if (target !== null && Math.abs(Math.min(offsetOf(slides[target]), last) - position()) < 4) target = null;
            const end = position() >= last - 4;
            const distances = slides.map((slide) => Math.abs(offsetOf(slide) - position()));
            index = target ?? (end ? slides.length - 1 : distances.indexOf(Math.min(...distances)));
            bar.style.width = `${((index + 1) / slides.length) * 100}%`;
            current.textContent = String(index + 1).padStart(2, '0');
            buttons.forEach((button) => {
                button.disabled = Number(button.dataset.slide) < 0 ? index === 0 : index === slides.length - 1;
            });
        };

        const goTo = (next) => {
            target = Math.max(0, Math.min(slides.length - 1, next));
            track.scrollTo({ left: offsetOf(slides[target]) * direction, behavior: reducedMotion ? 'auto' : 'smooth' });
            update();
        };

        buttons.forEach((button) => button.addEventListener('click', () => goTo(index + Number(button.dataset.slide))));
        track.addEventListener('keydown', (event) => {
            if (event.target !== track) return;
            if (event.key === 'ArrowRight') { event.preventDefault(); goTo(index + direction); }
            if (event.key === 'ArrowLeft') { event.preventDefault(); goTo(index - direction); }
        });
        track.addEventListener('scroll', () => requestAnimationFrame(update), { passive: true });
        window.addEventListener('resize', update);
        ['pointerdown', 'wheel', 'touchstart'].forEach((name) => track.addEventListener(name, () => { target = null; }, { passive: true }));

        /* Drag with the mouse; touch screens swipe natively. */
        let drag = null;
        track.addEventListener('pointerdown', (event) => {
            if (event.pointerType !== 'mouse' || event.button !== 0) return;
            drag = { x: event.clientX, left: track.scrollLeft, from: index, moved: false };
        });
        window.addEventListener('pointermove', (event) => {
            if (!drag) return;
            const distance = event.clientX - drag.x;
            if (!drag.moved && Math.abs(distance) < 6) return;
            drag.moved = true;
            track.classList.add('is-dragging');
            track.scrollLeft = drag.left - distance;
        });
        window.addEventListener('pointerup', (event) => {
            if (!drag) return;
            const { moved, from, x } = drag;
            drag = null;
            if (!moved) return;
            const distance = event.clientX - x;
            track.classList.remove('is-dragging');
            goTo(Math.abs(distance) > 60 ? from - Math.sign(distance) * direction : from);
            /* The click that ends a drag must not open the car. */
            const swallow = (click) => click.preventDefault();
            track.addEventListener('click', swallow, { capture: true });
            setTimeout(() => track.removeEventListener('click', swallow, { capture: true }), 0);
        });
        track.addEventListener('dragstart', (event) => event.preventDefault());
        update();
    }

    const quotes = $('[data-quotes]');
    if (quotes) {
        const items = $$('[data-quote]', quotes);
        const dots = $$('[data-quote-dot]', quotes);
        let active = 0;
        let timer = null;

        const show = (next) => {
            active = next;
            items.forEach((item, i) => {
                item.classList.toggle('is-active', i === active);
                if (i === active) item.removeAttribute('aria-hidden');
                else item.setAttribute('aria-hidden', 'true');
            });
            dots.forEach((dot, i) => {
                if (i === active) dot.setAttribute('aria-current', 'true');
                else dot.removeAttribute('aria-current');
            });
        };
        const stop = () => clearInterval(timer);
        const play = () => {
            stop();
            if (!reducedMotion) timer = setInterval(() => show((active + 1) % items.length), 7000);
        };
        dots.forEach((dot, i) => dot.addEventListener('click', () => { show(i); play(); }));
        quotes.addEventListener('pointerenter', stop);
        quotes.addEventListener('pointerleave', play);
        quotes.addEventListener('focusin', stop);
        quotes.addEventListener('focusout', play);
        play();
    }

    /* ================================================================
       10. Private Selection page (favorites.php)
       ================================================================ */
    const selection = $('[data-selection]');
    if (selection) {
        const list = $('[data-selection-list]', selection);
        const count = $('[data-selection-count]');
        let shown = [];

        const createItem = (car) => {
            const item = $('#selection-item').content.cloneNode(true);
            $$('[data-link]', item).forEach((link) => { link.href = car.url; });
            $('.selected__media', item).append(createCarImage(car));
            $('[data-lot]', item).textContent = t('Lot %s', car.lot);
            $('[data-name]', item).textContent = car.name;
            $('[data-facts]', item).textContent = [car.year, car.mileage, car.power].join(' · ');
            $('[data-price]', item).textContent = car.status === 'reserved' ? `${car.price} (${car.statusLabel})` : car.price;
            const remove = $('[data-remove]', item);
            remove.setAttribute('aria-label', t('Remove %s', car.name));
            remove.addEventListener('click', () => {
                favorites.remove(car.id);
                toast(t('Removed from your Private Selection'));
            });
            return item;
        };

        favorites.onChange(async (ids) => {
            let cars = [];
            if (ids.length) {
                try {
                    cars = await getCars();
                } catch {
                    count.textContent = t('Your selection could not be loaded. Please refresh the page.');
                    return;
                }
            }
            if (ids !== favorites.ids) return;
            shown = ids.map((id) => cars.find((car) => car.id === id)).filter(Boolean);
            if (shown.length !== ids.length) {      // forget cars that no longer exist
                favorites.replace(shown.map((car) => car.id));
                return;
            }
            list.replaceChildren(...shown.map(createItem));
            count.textContent = shown.length ? countLabel(shown.length, 'automobile', 'automobiles') : '';
            $('[data-selection-filled]', selection).hidden = shown.length === 0;
            $('[data-selection-empty]', selection).hidden = shown.length > 0;
        });

        $('[data-selection-clear]', selection).addEventListener('click', () => favorites.clear());
        $('[data-selection-send]', selection).addEventListener('click', () => {
            const lines = shown.map((car) => t('Lot %s: %s (%s), %s', car.lot, car.name, car.year, car.price));
            openModal('enquiry', { message: `${t('I would like to discuss these cars:')}\n${lines.join('\n')}\n\n` });
        });
    }

    /* ================================================================
       Public interface for the page scripts
       ================================================================ */
    window.Regency = { $, $$, t, countLabel, isRtl, storage, toast, compare, openDialog, closeDialog, openModal, setError };
})();
