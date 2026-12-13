/**
 * Light and dark mode, for the public pages and the admin panel.
 *
 * Loaded in the <head> without "defer", so the colours are right before the
 * first paint. The visitor's own choice wins; until there is one, the site
 * follows the device.
 */
(() => {
    'use strict';

    const KEY = 'regency:theme';
    const root = document.documentElement;
    const deviceDark = window.matchMedia('(prefers-color-scheme: dark)');

    /** 'light', 'dark', or null while the visitor has not chosen. */
    const savedTheme = () => {
        try {
            const theme = localStorage.getItem(KEY);
            return theme === 'light' || theme === 'dark' ? theme : null;
        } catch {
            return null; // storage unavailable
        }
    };

    /** Buttons say what a click will do; the browser bar takes the page colour. */
    const describe = () => {
        const next = root.dataset.theme === 'dark' ? 'light' : 'dark';
        document.querySelectorAll('[data-theme-toggle]').forEach((button) => {
            const text = next === 'dark' ? button.dataset.toDark : button.dataset.toLight;
            button.setAttribute('aria-label', text);
            button.title = text;
        });
        const bar = document.querySelector('meta[name="theme-color"]');
        if (bar) bar.content = getComputedStyle(root).getPropertyValue('--paper').trim();
    };

    const apply = (theme) => {
        root.dataset.theme = theme;
        if (document.readyState !== 'loading') describe();
    };

    const follow = () => apply(savedTheme() ?? (deviceDark.matches ? 'dark' : 'light'));

    follow();
    document.addEventListener('DOMContentLoaded', describe);
    deviceDark.addEventListener('change', follow);

    /* Keeps other open tabs in step */
    window.addEventListener('storage', (event) => { if (event.key === KEY) follow(); });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('[data-theme-toggle]')) return;
        const theme = root.dataset.theme === 'dark' ? 'light' : 'dark';
        try {
            localStorage.setItem(KEY, theme);
        } catch { /* storage unavailable: the choice lasts for this page only */ }
        apply(theme);
    });
})();
