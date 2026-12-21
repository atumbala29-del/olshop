'use strict';
const form = document.querySelector('.signin form');
const reveal = form.querySelector('.password-toggle');
const submit = form.querySelector('[type=submit]');
const label = submit.firstChild;
const password = form.elements.password;
reveal.hidden = false;
reveal.addEventListener('click', () => {
    const show = password.type === 'password';
    password.type = show ? 'text' : 'password';
    reveal.setAttribute('aria-pressed', String(show));
});
form.addEventListener('submit', () => {
    submit.disabled = true;
    label.textContent = 'Memeriksa akun…';
});
window.addEventListener('pageshow', () => {
    submit.disabled = false;
    label.textContent = 'Masuk ';
    password.type = 'password';
    reveal.setAttribute('aria-pressed', 'false');
});
