<header class="page-heading"><div><h1>Inventori</h1><p>Lihat saldo stok dan catat penyesuaian barang.</p></div><a class="btn btn-outline-secondary" href="#adjustment">Penyesuaian stok</a></header>
<section class="work-sheet" aria-labelledby="stock-title">
    <div class="sheet-heading"><h2 id="stock-title">Saldo stok</h2><span class="count-label" id="filter-count" aria-live="polite"><?= count($products) ?> produk</span></div>
    <?php require dirname(__DIR__).'/stock-filters.php'; ?>
    <div class="table-responsive table-wrap" tabindex="0" role="region" aria-labelledby="stock-title">
        <table class="table table-hover mb-0"><thead><tr><th scope="col">SKU</th><th scope="col">Produk</th><th scope="col">Status</th><th scope="col" class="text-end">Stok</th><th>Aksi</th></tr></thead><tbody>
        <?php foreach ($products as $p):
            [$tone,$status] = !$p['active'] ? ['','Nonaktif'] : (!$p['stock'] ? ['error','Habis'] : ($p['stock']<=$prefs['low_stock'] ? ['warn','Menipis'] : ['good','Tersedia'])); ?>
            <tr <?= $stockAttributes($p) ?>><td><?= $esc($p['sku']) ?></td><td><?= $esc($p['name']) ?><small><?= $esc($p['category']) ?></small></td><td><span class="pill <?= $tone ?>"><?= $status ?></span></td><td class="text-end"><?= $esc($p['stock']) ?></td><td><a href="#adjustment" data-adjust="<?= $esc($p['id']) ?>">Sesuaikan</a></td></tr>
        <?php endforeach; ?>
        <?php if (!$products): ?><tr><td colspan="5">Belum ada produk. <a href="<?= $url('pos/products') ?>#product-form">Tambah produk</a></td></tr><?php endif; ?>
        </tbody></table>
    </div>
</section>
<section class="work-sheet" id="adjustment" tabindex="-1" aria-labelledby="adjustment-title">
    <div class="sheet-heading"><h2 id="adjustment-title">Penyesuaian stok</h2></div>
    <?php if ($products): ?>
        <form class="row g-3 entry-form" method="post" action="<?= $url('pos/adjust') ?>">
            <?= $token ?>
            <div class="col-md-8"><label>Produk<select class="form-select" name="product" required><option value="">Pilih produk</option><?php foreach ($products as $p): ?><option data-stock="<?= $esc($p['stock']) ?>" value="<?= $esc($p['id']) ?>"><?= $esc($p['sku'].' / '.$p['name'].' ('.$p['stock'].')') ?></option><?php endforeach; ?></select></label></div>
            <div class="col-md-4"><label>Perubahan jumlah<input class="form-control" name="delta" type="number" min="-1000000" max="1000000" required aria-describedby="quantity-help"></label><small id="quantity-help">Positif untuk masuk, negatif untuk keluar.</small></div>
            <div class="col-12"><label>Alasan<input class="form-control" name="reason" maxlength="255" required></label></div>
            <div class="col-12"><button class="btn btn-primary" type="submit">Catat penyesuaian</button></div>
        </form>
    <?php else: ?><p class="sheet-message">Tambahkan produk sebelum mencatat stok.</p><?php endif; ?>
</section>
<section class="work-sheet" aria-labelledby="movements-title">
    <div class="sheet-heading"><h2 id="movements-title">100 mutasi stok terakhir</h2></div>
    <div class="table-responsive table-wrap" tabindex="0" role="region" aria-labelledby="movements-title">
        <table class="table table-hover mb-0"><thead><tr><th scope="col">Waktu</th><th scope="col">Produk</th><th scope="col" class="text-end">Perubahan</th><th scope="col" class="text-end">Stok akhir</th><th scope="col">Alasan</th><th scope="col">Petugas</th></tr></thead><tbody>
        <?php foreach ($moves as $m): ?><tr><td><?= $esc($m['created_at']) ?></td><td><?= $esc($m['name']) ?></td><td class="text-end"><?= $m['delta']>0?'+':'' ?><?= $esc($m['delta']) ?></td><td class="text-end"><?= $esc($m['stock_after']) ?></td><td><?= $esc($m['note']) ?><?php if ($m['sale_id']): ?> <a href="<?= $url('pos/receipt/'.$m['sale_id']) ?>">Struk #<?= $esc($m['sale_id']) ?></a><?php endif; ?></td><td><?= $esc($m['cashier']) ?></td></tr><?php endforeach; ?>
        <?php if (!$moves): ?><tr><td colspan="6">Belum ada mutasi stok.</td></tr><?php endif; ?>
        </tbody></table>
    </div>
</section>
