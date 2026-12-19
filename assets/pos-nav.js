'use strict';
(() => {
    const button = document.getElementById('toggle-nav');
    const nav = document.getElementById('pos-nav');
    const mobile = window.matchMedia('(max-width: 850px)');
    function toggle(show) {
        button.hidden = !mobile.matches;
        nav.hidden = !show;
        button.setAttribute('aria-expanded', String(show));
    }
    button.addEventListener('click', () => toggle(nav.hidden));
    nav.addEventListener('keydown', event => {
        if (event.key === 'Escape' && mobile.matches) {
            toggle(false);
            button.focus();
        }
    });
    mobile.addEventListener('change', () => toggle(!mobile.matches));
    toggle(!mobile.matches);
})();
