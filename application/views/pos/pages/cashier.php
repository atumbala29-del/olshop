<script src="<?= $esc(base_url('assets/pos-payment-dialog.js')) ?>" defer></script>
<header class="page-heading">
    <div><h1>Kasir</h1><p>Pindai barcode atau pilih produk untuk membuat pesanan.</p></div>
    <div class="actions">
        <button class="secondary" id="show-held" type="button" hidden><?= $icon('pause') ?> Tertunda <span id="held-count">0</span></button>
        <a class="secondary" href="<?= $url('pos/transactions') ?>"><?= $icon('transactions') ?> Riwayat</a>
    </div>
</header>
<div class="terminal-grid" id="register" data-user="<?= $esc($actor['id']) ?>">
    <section class="terminal-catalog" aria-labelledby="catalog-title">
        <div class="terminal-catalog-bar">
            <h2 id="catalog-title">Katalog produk</h2>
            <span class="register-count"><span id="shown-count"><?= count($products) ?></span> produk</span>
        </div>
        <div class="terminal-filters">
            <div class="field-icon"><?= $icon('barcode') ?><input id="search" type="search" aria-label="Cari produk atau pindai barcode" autocomplete="off" placeholder="Nama, SKU, atau barcode" aria-keyshortcuts="F2"><kbd>F2</kbd></div>
            <select id="category" aria-label="Kategori"><option value="">Semua kategori</option><?php foreach (array_unique(array_column($products,'category')) as $cat): ?><option><?= $esc($cat) ?></option><?php endforeach; ?></select>
        </div>
        <noscript><p class="notice error">Aktifkan JavaScript untuk menggunakan keranjang.</p></noscript>
        <div class="catalog-list" id="product-grid">
            <?php foreach ($products as $p): ?>
                <button type="button" class="product catalog-item" data-id="<?= $esc($p['id']) ?>" data-name="<?= $esc($p['name']) ?>" data-category="<?= $esc($p['category']) ?>" data-sku="<?= $esc($p['sku']) ?>" data-barcode="<?= $esc($p['barcode']) ?>" data-price="<?= $esc($p['price']) ?>" data-stock="<?= $esc($p['stock']) ?>"<?= $p['stock']>0?'':' disabled' ?>>
                    <span class="catalog-name"><strong><?= $esc($p['name']) ?></strong><small><?= $esc($p['sku'].' · '.$p['category']) ?></small></span>
                    <span class="catalog-value"><strong><?= $money($p['price']) ?></strong><small<?= $p['stock']<=$prefs['low_stock']?' class="stock-alert"':'' ?>><?= $p['stock']>0 ? $esc($p['stock']).' tersedia' : 'Stok habis' ?></small></span>
                    <span class="catalog-add" aria-hidden="true"><?= $p['stock']>0 ? $icon('plus') : '−' ?></span>
                </button>
            <?php endforeach; ?>
        </div>
        <div id="catalog-empty" class="empty"<?= $products?' hidden':'' ?>>
            <?= $icon('products') ?>
            <?php if ($products): ?>
                <strong>Produk tidak ditemukan</strong><p>Coba kata kunci lain atau ganti kategori.</p>
            <?php else: ?>
                <strong>Belum ada produk aktif</strong>
                <?php if ($admin): ?><p>Tambah produk, lalu catat stok awalnya di Inventori.</p><a href="<?= $url('pos/products') ?>#product-form">Tambah produk</a>
                <?php else: ?><p>Minta admin mengaktifkan produk agar muncul di kasir.</p><?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
    <section class="terminal-ticket" aria-labelledby="cart-title">
        <header class="ticket-title"><h2 id="cart-title"><?= $icon('cart') ?> Pesanan</h2><span class="register-count" id="item-count">0 item</span></header>
        <div class="ticket-body">
            <div id="cart-items"></div>
            <div id="cart-empty" class="empty"><?= $icon('cart') ?><strong>Pesanan masih kosong</strong><p>Produk yang dipilih akan muncul di sini.</p></div>
            <p id="cart-status" role="status"></p>
            <div class="ticket-discount">
                <div class="ticket-subtotal"><span>Subtotal</span><strong id="subtotal">Rp0</strong></div>
                <label for="discount">Diskon (Rp)</label>
                <input form="checkout" id="discount" name="discount" type="number" min="0" max="1000000000000" required value="0">
            </div>
        </div>
        <div class="ticket-footer">
            <div class="ticket-total"><span>Total bayar</span><strong id="total">Rp0</strong></div>
            <button class="primary ticket-pay" id="open-payment" type="button" aria-haspopup="dialog" aria-keyshortcuts="F8" hidden disabled>Lanjut bayar <kbd>F8</kbd></button>
            <?php if (!$shift): ?><div class="ticket-shift" id="ticket-shift"><p>Pembayaran memerlukan shift aktif.</p><a href="<?= $url('pos/shifts') ?>">Buka shift</a></div><?php endif; ?>
            <div class="cart-actions"><button id="hold-cart" type="button" hidden><?= $icon('pause') ?> Tunda pesanan</button><button id="reset-cart" type="button" hidden>Kosongkan</button></div>
        </div>
        <dialog id="payment-dialog" class="payment-dialog" aria-labelledby="payment-title">
            <div class="dialog-heading"><h2 id="payment-title">Terima pembayaran</h2><button id="close-payment" type="button" aria-label="Tutup pembayaran"><?= $icon('close') ?></button></div>
            <div class="ticket-total"><span>Total bayar</span><strong id="dialog-total">Rp0</strong></div>
            <form id="checkout" class="stack" method="post" action="<?= $url('pos/checkout') ?>">
                <?= $token ?>
                <input type="hidden" name="key" value="<?= $esc($key) ?>"><input type="hidden" name="cart"><input type="hidden" name="tendered">
                <label>Metode pembayaran<select id="method" name="method"><?php foreach ($methodName as $v=>$label): ?><option value="<?= $esc($v) ?>"><?= $esc($label) ?></option><?php endforeach; ?></select></label>
                <label id="cash-label">Uang diterima (Rp)<input id="cash" type="number" min="0" max="1000000000000" placeholder="0"></label>
                <div class="actions" id="cash-options"></div>
                <p id="payment-caption" aria-live="polite"></p>
                <button class="primary ticket-pay" id="pay" type="submit" data-shift="<?= $shift?'1':'0' ?>" disabled>Simpan pembayaran <?= $icon('arrow') ?></button>
            </form>
        </dialog>
    </section>
    <dialog id="holds" aria-labelledby="holds-title">
        <div class="dialog-heading"><h2 id="holds-title">Pesanan tertunda</h2><button type="button" aria-label="Tutup" data-close><?= $icon('close') ?></button></div>
        <p class="muted">Hanya tersimpan untuk akun ini di tab ini. Stok tidak dipesan. Selesaikan atau tunda pesanan aktif sebelum melanjutkan yang lain.</p>
        <div id="held-list"></div>
    </dialog>
</div>
