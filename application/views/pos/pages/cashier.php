<header class="page-heading">
    <div><h1>Kasir</h1><p>Pindai barcode atau pilih produk untuk memulai.</p></div>
    <a class="btn btn-outline-secondary" href="<?= $url('pos/transactions') ?>"><i class="fa-solid fa-receipt" aria-hidden="true"></i> Riwayat transaksi</a>
</header>
<?php if (!$shift): ?>
    <div class="alert alert-warning shift-alert" role="status"><span><i class="fa-solid fa-clock" aria-hidden="true"></i> Pembayaran terkunci sampai shift dibuka.</span><a class="alert-link" href="<?= $url('pos/shifts') ?>">Buka shift</a></div>
<?php endif; ?>
<div class="row g-3 align-items-start register-grid" id="register" data-user="<?= $esc($actor['id']) ?>">
    <div class="col-12 col-xl-7">
        <section class="work-sheet" aria-labelledby="catalog-title">
            <div class="sheet-heading"><h2 id="catalog-title">Katalog</h2><p class="muted"><span id="shown-count"><?= count($products) ?></span> produk</p></div>
            <div class="row g-2 catalog-filters">
                <div class="col-12 col-md-8">
                    <label class="form-label scan-label" for="search">Cari produk atau pindai barcode <kbd>F2</kbd></label>
                    <div class="input-group"><span class="input-group-text" aria-hidden="true"><i class="fa-solid fa-barcode"></i></span><input class="form-control" id="search" type="search" autocomplete="off" placeholder="Nama, SKU, atau barcode" aria-keyshortcuts="F2"></div>
                </div>
                <div class="col-12 col-md-4"><label class="form-label" for="category">Kategori</label><select class="form-select" id="category"><option value="">Semua kategori</option><?php foreach (array_unique(array_column($products,'category')) as $cat): ?><option><?= $esc($cat) ?></option><?php endforeach; ?></select></div>
            </div>
            <noscript><p class="notice error">Aktifkan JavaScript untuk menggunakan keranjang.</p></noscript>
            <div class="catalog-list" id="product-grid">
                <?php foreach ($products as $p): ?>
                    <button type="button" class="product catalog-item" data-id="<?= $esc($p['id']) ?>" data-name="<?= $esc($p['name']) ?>" data-category="<?= $esc($p['category']) ?>" data-sku="<?= $esc($p['sku']) ?>" data-barcode="<?= $esc($p['barcode']) ?>" data-price="<?= $esc($p['price']) ?>" data-stock="<?= $esc($p['stock']) ?>"<?= $p['stock']>0?'':' disabled' ?>>
                        <span class="catalog-name"><strong><?= $esc($p['name']) ?></strong><small><?= $esc($p['sku'].' / '.$p['category']) ?></small></span>
                        <span class="catalog-value"><strong><?= $money($p['price']) ?></strong><small><?= $p['stock']>0 ? $esc($p['stock']).' tersedia' : 'Stok habis' ?></small></span>
                        <span class="catalog-add" aria-hidden="true"><?= $p['stock']>0 ? '+' : '−' ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
            <div id="catalog-empty" class="catalog-empty"<?= $products?' hidden':'' ?>>
                <p><i class="fa-solid fa-box-open" aria-hidden="true"></i> <?= $products ? 'Tidak ada produk yang cocok.' : 'Belum ada produk aktif.' ?></p>
                <?php if (!$products && $actor['role']==='admin'): ?><a class="btn btn-outline-primary" href="<?= $url('pos/products') ?>#product-form">Tambah produk</a><?php endif; ?>
            </div>
        </section>
    </div>
    <div class="col-12 col-xl-5 register-payment">
        <section class="work-sheet payment-sheet" aria-labelledby="cart-title">
            <div class="sheet-heading"><h2 id="cart-title"><i class="fa-solid fa-basket-shopping" aria-hidden="true"></i> Keranjang</h2><span class="count-label" id="item-count">0 item</span></div>
            <div id="cart-items"></div>
            <p class="cart-placeholder" id="cart-empty">Produk yang dipilih akan muncul di sini.</p>
            <p class="form-status" id="cart-status" role="status"></p>
            <form id="checkout" method="post" action="<?= $url('pos/checkout') ?>">
                <?= $token ?>
                <input type="hidden" name="key" value="<?= $esc($key) ?>"><input type="hidden" name="cart"><input type="hidden" name="tendered">
                <div class="totals">
                    <div><span>Subtotal</span><strong id="subtotal">Rp0</strong></div>
                    <label>Diskon (Rp)<input class="form-control" id="discount" name="discount" type="number" min="0" max="1000000000000" required value="0"></label>
                    <div class="grand"><span>Total bayar</span><strong id="total">Rp0</strong></div>
                </div>
                <div class="stack payment">
                    <label>Metode pembayaran<select class="form-select" id="method" name="method"><?php foreach ($methodName as $v=>$label): ?><option value="<?= $esc($v) ?>"><?= $esc($label) ?></option><?php endforeach; ?></select></label>
                    <label id="cash-label">Uang diterima (Rp)<input class="form-control" id="cash" type="number" min="0" max="1000000000000" placeholder="0"></label>
                    <p class="muted" id="payment-caption" aria-live="polite">Kembalian: Rp0</p>
                    <button class="btn btn-primary pay-button" id="pay" type="submit" data-shift="<?= $shift?'1':'0' ?>" disabled>Simpan pembayaran <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                </div>
            </form>
        </section>
    </div>
</div>
