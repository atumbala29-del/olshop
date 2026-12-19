<header class="page-heading terminal-heading">
    <div>
        <time datetime="<?= $esc(date('Y-m-d')) ?>"><?= $esc(date('d/m/Y')) ?></time>
        <h1>Kasir</h1>
    </div>
    <a class="btn terminal-history" href="<?= $url('pos/transactions') ?>"><i class="fa-solid fa-receipt" aria-hidden="true"></i> Riwayat transaksi</a>
</header>
<div class="terminal-grid" id="register" data-user="<?= $esc($actor['id']) ?>">
    <section class="terminal-catalog" aria-labelledby="catalog-title">
        <div class="terminal-search">
            <label for="search"><i class="fa-solid fa-barcode" aria-hidden="true"></i> Cari produk atau pindai barcode</label>
            <div class="input-group terminal-scan">
                <input class="form-control" id="search" type="search" autocomplete="off" placeholder="Nama, SKU, atau barcode" aria-keyshortcuts="F2">
                <span class="input-group-text" aria-hidden="true"><kbd>F2</kbd></span>
            </div>
        </div>
        <div class="terminal-catalog-bar">
            <div><h2 id="catalog-title">Katalog</h2><p><span id="shown-count"><?= count($products) ?></span> produk</p></div>
            <div class="terminal-category"><label for="category">Kategori</label><select class="form-select" id="category"><option value="">Semua kategori</option><?php foreach (array_unique(array_column($products,'category')) as $cat): ?><option><?= $esc($cat) ?></option><?php endforeach; ?></select></div>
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
        <div id="catalog-empty" class="terminal-empty"<?= $products?' hidden':'' ?>>
            <i class="fa-solid fa-box-open" aria-hidden="true"></i>
            <?php if ($products): ?>
                <p><strong>Produk tidak ditemukan</strong></p><p>Coba kata kunci lain atau ganti kategori.</p>
            <?php else: ?>
                <p><strong>Belum ada produk aktif</strong></p>
                <?php if ($actor['role']==='admin'): ?>
                    <p>Tambahkan produk dari menu Produk, lalu isi stoknya di Inventori.</p>
                    <a class="btn btn-outline-primary" href="<?= $url('pos/products') ?>#product-form"><i class="fa-solid fa-plus" aria-hidden="true"></i> Tambah produk</a>
                <?php else: ?><p>Minta admin mengaktifkan produk agar muncul di kasir.</p><?php endif; ?>
            <?php endif; ?>
        </div>
    </section>
    <section class="terminal-ticket" aria-labelledby="cart-title">
        <header class="ticket-title"><h2 id="cart-title">Keranjang</h2><span class="count-label" id="item-count">0 item</span></header>
        <div id="cart-items"></div>
        <p id="cart-empty" class="ticket-empty"><i class="fa-solid fa-basket-shopping" aria-hidden="true"></i> Pilih produk untuk menambahkannya ke keranjang.</p>
        <p class="form-status" id="cart-status" role="status"></p>
        <form id="checkout" method="post" action="<?= $url('pos/checkout') ?>">
            <?= $token ?>
            <input type="hidden" name="key" value="<?= $esc($key) ?>"><input type="hidden" name="cart"><input type="hidden" name="tendered">
            <div class="ticket-subtotal"><span>Subtotal</span><strong id="subtotal">Rp0</strong></div>
            <label class="ticket-discount">Diskon (Rp)<input class="form-control" id="discount" name="discount" type="number" min="0" max="1000000000000" required value="0"></label>
            <div class="ticket-total"><span>Total bayar</span><strong id="total">Rp0</strong></div>
            <div class="ticket-fields">
                <label>Metode pembayaran<select class="form-select" id="method" name="method"><?php foreach ($methodName as $v=>$label): ?><option value="<?= $esc($v) ?>"><?= $esc($label) ?></option><?php endforeach; ?></select></label>
                <label id="cash-label">Uang diterima (Rp)<input class="form-control" id="cash" type="number" min="0" max="1000000000000" placeholder="0"></label>
                <p class="muted" id="payment-caption" aria-live="polite">Kembalian: Rp0</p>
            </div>
            <button class="btn btn-primary ticket-pay" id="pay" type="submit" data-shift="<?= $shift?'1':'0' ?>" disabled>Simpan pembayaran <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
        </form>
        <?php if (!$shift): ?>
            <div class="ticket-shift"><p><i class="fa-solid fa-clock" aria-hidden="true"></i> Buka shift untuk menerima pembayaran.</p><a class="btn btn-outline-primary" href="<?= $url('pos/shifts') ?>">Buka shift</a></div>
        <?php else: ?>
            <a class="ticket-shift-active" href="<?= $url('pos/shifts') ?>"><span class="dot" aria-hidden="true"></span> Shift #<?= $esc($shift['id']) ?> aktif</a>
        <?php endif; ?>
    </section>
</div>
