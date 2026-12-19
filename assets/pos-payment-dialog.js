'use strict';
(() => {
    const find = id => document.getElementById(id);
    const dialog = find('payment-dialog');
    const open = find('open-payment');
    const checkout = find('checkout');
    const discount = find('discount');
    const empty = find('cart-empty');
    const pay = find('pay');
    const shiftPrompt = find('ticket-shift');
    const reset = find('reset-cart');
    // Keep the existing checkout submit listener and form controls intact.
    if (reset) open.closest('.ticket-footer').after(reset);

    function sync() {
        const retry = discount.disabled && !pay.disabled;
        const ready = !empty.hidden ? false : pay.dataset.shift === '1' && !discount.disabled;
        open.hidden = !(retry || ready);
        open.disabled = !(retry || ready);
        open.firstChild.textContent = retry ? 'Tinjau pembayaran sebelumnya ' : 'Lanjut bayar ';
        if (shiftPrompt) shiftPrompt.hidden = retry;
        const total = find('total').textContent;
        const display = find('dialog-total');
        if (display.textContent !== total) display.textContent = total;
    }

    if (typeof dialog.showModal !== 'function') {
        dialog.setAttribute('open', '');
        dialog.classList.add('payment-inline');
        find('close-payment').hidden = true;
        const syncFallback = () => { sync(); open.hidden = true; dialog.hidden = !empty.hidden && pay.disabled; };
        const observer = new MutationObserver(syncFallback);
        for (const control of [empty, pay, discount]) observer.observe(control, {attributes: true, attributeFilter: ['hidden', 'disabled']});
        observer.observe(find('total'), {childList: true});
        syncFallback();
        return;
    }
    open.addEventListener('click', () => {
        if (!discount.disabled && !discount.reportValidity()) return;
        sync();
        dialog.showModal();
        (discount.disabled ? pay : find('method')).focus();
    });
    find('close-payment').addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => { if (!open.hidden && !open.disabled) open.focus(); });
    checkout.addEventListener('submit', event => {
        // The original checkout handler runs first. Keep the dialog open when confirmation is cancelled.
        if (event.defaultPrevented) return;
        find('close-payment').disabled = true;
    });
    dialog.addEventListener('cancel', event => {
        if (find('close-payment').disabled) event.preventDefault();
    });
    const observer = new MutationObserver(sync);
    for (const control of [empty, pay, discount]) observer.observe(control, {attributes: true, attributeFilter: ['hidden', 'disabled']});
    observer.observe(find('total'), {childList: true});
    sync();
})();
