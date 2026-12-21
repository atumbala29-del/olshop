'use strict';
(() => {
    const button = $('toggle-nav');
    const nav = $('pos-nav');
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

    for (const close of document.querySelectorAll('[data-close]')) {
        close.addEventListener('click', () => close.closest('dialog').close());
    }
    const menu = $('menu-dialog');
    const jump = $('jump');
    const list = $('jump-list');
    for (const link of nav.querySelectorAll('a')) {
        const item = document.createElement('a');
        item.className = 'nav-link';
        item.href = link.href;
        item.textContent = link.classList.contains('account-link') ? 'Profil' : link.textContent;
        list.append(item);
    }
    function matchMenu() {
        for (const link of list.children) link.hidden = !link.textContent.toLowerCase().includes(jump.value.trim().toLowerCase());
        list.nextElementSibling.hidden = !!list.querySelector('a:not([hidden])');
    }
    $('find-menu').hidden = false;
    $('find-menu').addEventListener('click', () => {
        jump.value = '';
        matchMenu();
        menu.showModal();
        jump.focus();
    });
    jump.addEventListener('input', matchMenu);
    jump.addEventListener('keydown', event => {
        if (event.key === 'Enter') list.querySelector('a:not([hidden])')?.click();
    });
    document.addEventListener('keydown', event => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k' && !document.querySelector('dialog[open]')) {
            event.preventDefault();
            $('find-menu').click();
        }
    });

    const params = new URLSearchParams(location.search);
    if ($('stock-filters')) {
        const rows = document.querySelectorAll('tr[data-search]');
        const filters = $('stock-filters');
        filters.hidden = !rows.length;
        if (params.get('status') === 'low') $('availability').value = 'low';
        function filter() {
            const query = $('lookup').value.toLowerCase().trim();
            const state = $('availability').value;
            const group = $('group').value;
            let count = 0;
            for (const row of rows) {
                const data = row.dataset;
                row.hidden = !data.search.toLowerCase().includes(query) || (group && group !== data.category) || (state && !data.state.split(' ').includes(state));
                if (!row.hidden) count++;
            }
            $('filter-count').textContent = count+' dari '+rows.length+' produk';
            $('no-match').hidden = count > 0 || !rows.length;
        }
        filters.addEventListener('input', filter);
        $('clear-filters').addEventListener('click', () => {
            for (const field of filters.querySelectorAll('input,select')) field.value = '';
            filter();
        });
        filter();
    }
    const adjustment = document.querySelector('#adjustment form');
    if (adjustment) {
        const {product, delta} = adjustment.elements;
        const help = $('quantity-help');
        const hint = help.textContent;
        function preview() {
            const stock = Number(product.selectedOptions[0]?.dataset.stock);
            const next = stock + delta.valueAsNumber;
            const invalid = next < 0 || next > 1e9 || delta.valueAsNumber === 0;
            delta.setCustomValidity(invalid ? 'Jumlah tidak boleh nol atau membuat stok di luar batas.' : '');
            help.textContent = Number.isInteger(next) ? `Stok: ${stock} → ${next} unit` : hint;
        }
        if (params.has('product')) product.value = params.get('product');
        for (const link of document.querySelectorAll('[data-adjust]')) link.addEventListener('click', () => {
            product.value = link.dataset.adjust;
            delta.value = '';
            preview();
        });
        adjustment.addEventListener('input', preview);
        preview();
    }
    if ($('difference')) {
        const output = $('difference');
        const input = output.form.elements.cash;
        input.addEventListener('input', () => {
            const diff = input.valueAsNumber - Number(output.dataset.expected);
            output.hidden = !input.validity.valid;
            output.textContent = diff === 0 ? 'Kas sesuai' : (diff < 0 ? 'Kurang ' : 'Lebih ') + rupiah(Math.abs(diff));
            output.className = diff === 0 ? 'notice success' : 'notice error';
        });
    }
    if ($('preview-name')) {
        const form = document.querySelector('.account-form');
        form.addEventListener('input', () => {
            $('preview-name').textContent = form.elements.store_name.value;
            $('preview-footer').textContent = form.elements.receipt_footer.value;
        });
    }
    const end = document.querySelector('[name=end]');
    if (end) {
        const start = end.form.elements.day;
        end.form.addEventListener('input', () => {
            const days = (end.valueAsNumber - start.valueAsNumber) / 86400000;
            end.setCustomValidity(days < 0 || days >= 366 ? 'Pilih periode 1 hingga 366 hari.' : '');
        });
    }
})();
