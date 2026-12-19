<header class="page-heading register-heading">
    <div><h1>Kasir</h1><p>Cari produk atau pindai barcode untuk memulai.</p></div>
    <time class="date-label" datetime="<?= $esc(date('Y-m-d')) ?>"><i class="fa-solid fa-calendar-days" aria-hidden="true"></i> <?= $esc(date('d/m/Y')) ?></time>
</header>
<?php if (!$shift): ?>
    <div class="alert shift-banner" role="status">
        <div><i class="fa-solid fa-clock" aria-hidden="true"></i> <span>Buka shift untuk menerima pembayaran. Katalog tetap bisa digunakan.</span></div>
        <a class="btn secondary" href="<?= $url('pos/shifts') ?>">Buka shift <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
    </div>
<?php endif; ?>
<div class="checkout-layout" id="register" data-user="<?= $esc($actor['id']) ?>">
    <section class="panel catalog" aria-labelledby="catalog-title">
        <div class="section-heading">
            <h2 id="catalog-title">Katalog produk</h2>
            <p class="catalog-count"><span id="shown-count"><?= count($products) ?></span> produk</p>
        </div>
        <div class="filters">
            <div class="filter-field">
                <label for="search"><span>Cari produk</span><kbd aria-hidden="true">F2</kbd></label>
                <div class="input-group scan-input">
                    <span class="input-group-text" aria-hidden="true"><i class="fa-solid fa-barcode"></i></span>
                    <input class="form-control" id="search" type="search" autocomplete="off" placeholder="Nama, SKU, atau barcode" aria-keyshortcuts="F2">
                </div>
            </div>
            <label>Kategori<select class="form-select" id="category"><option value="">Semua kategori</option><?php foreach (array_unique(array_column($products, 'category')) as $cat): ?><option><?= $esc($cat) ?></option><?php endforeach; ?></select></label>
        </div>
        <noscript><div class="notice error">Aktifkan JavaScript untuk memakai keranjang.</div></noscript>
        <div class="product-grid" id="product-grid">
            <?php foreach ($products as $p): ?>
                <button type="button" class="product" data-id="<?= $esc($p['id']) ?>" data-name="<?= $esc($p['name']) ?>" data-category="<?= $esc($p['category']) ?>" data-sku="<?= $esc($p['sku']) ?>" data-barcode="<?= $esc($p['barcode']) ?>" data-price="<?= $esc($p['price']) ?>" data-stock="<?= $esc($p['stock']) ?>"<?= $p['stock'] > 0 ? '' : ' disabled' ?>>
                    <span class="product-body">
                        <small><?= $esc($p['category'].' / '.$p['sku']) ?></small>
                        <strong><?= $esc($p['name']) ?></strong>
                        <span class="product-foot"><b><?= $money($p['price']) ?></b><span><?= $p['stock'] > 0 ? $esc($p['stock']).' stok' : 'Habis' ?></span></span>
                    </span>
                </button>
            <?php endforeach; ?>
        </div>
        <div class="empty catalog-empty" id="catalog-empty"<?= $products ? ' hidden' : '' ?> role="status">
            <i class="fa-solid fa-box-open" aria-hidden="true"></i>
            <?php if ($products): ?>
                <p>Tidak ada produk yang cocok dengan pencarian.</p>
            <?php else: ?>
                <p>Belum ada produk aktif.</p>
                <?php if ($actor['role'] === 'admin'): ?>
                    <a class="btn secondary" href="<?= $url('pos/products') ?>#product-form">Tambah produk</a>
                <?php else: ?>
                    <p>Hubungi admin untuk mengaktifkan produk.</p>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
    <section class="panel cart" aria-labelledby="cart-title">
        <div class="section-heading cart-heading">
            <h2 id="cart-title"><i class="fa-solid fa-basket-shopping" aria-hidden="true"></i> Keranjang</h2>
            <span class="pill" id="item-count">0 item</span>
        </div>
        <div id="cart-items"></div>
        <p id="cart-empty" class="empty">Pilih produk atau pindai barcode.</p>
        <p class="form-status" id="cart-status" role="status"></p>
        <form id="checkout" method="post" action="<?= $url('pos/checkout') ?>">
            <?= $token ?>
            <input type="hidden" name="key" value="<?= $esc($key) ?>">
            <input type="hidden" name="cart">
            <input type="hidden" name="tendered">
            <div class="totals">
                <div><span>Subtotal</span><strong id="subtotal">Rp0</strong></div>
                <label>Diskon (Rp)<input class="form-control" id="discount" name="discount" type="number" min="0" max="1000000000000" required value="0"></label>
                <div class="grand"><span>Total bayar</span><strong id="total">Rp0</strong></div>
            </div>
            <div class="stack payment">
                <label>Metode pembayaran<select class="form-select" id="method" name="method"><?php foreach ($methodName as $v => $label): ?><option value="<?= $esc($v) ?>"><?= $esc($label) ?></option><?php endforeach; ?></select></label>
                <label id="cash-label">Uang diterima (Rp)<input class="form-control" id="cash" type="number" min="0" max="1000000000000" placeholder="0"></label>
                <p class="muted" id="payment-caption" aria-live="polite">Kembalian: Rp0</p>
                <button class="btn primary" id="pay" type="submit" data-shift="<?= $shift ? '1' : '0' ?>" disabled>Simpan pembayaran <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
            </div>
        </form>
    </section>
</div>
