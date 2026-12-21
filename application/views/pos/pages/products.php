<header class="page-heading"><div><h1>Produk</h1><p>Kelola nama, SKU, kategori, harga, dan status produk.</p></div><a class="btn btn-primary" href="<?= $url('pos/products') ?>#product-form"><?= $icon('plus') ?> Produk baru</a></header>
<section class="work-sheet" aria-labelledby="products-title">
    <div class="sheet-heading"><h2 id="products-title">Daftar produk</h2><span class="count-label" id="filter-count" aria-live="polite"><?= count($products) ?> produk</span></div>
    <?php require dirname(__DIR__).'/stock-filters.php'; ?>
    <div class="table-responsive table-wrap" tabindex="0" role="region" aria-labelledby="products-title">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Produk</th><th scope="col">SKU / barcode</th><th scope="col">Kategori</th><th scope="col" class="text-end">Harga</th><th scope="col">Status</th><th scope="col">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($products as $p): ?>
                <tr <?= $stockAttributes($p) ?>><td><?= $esc($p['name']) ?></td><td><?= $esc($p['sku']) ?><?php if ($p['barcode']): ?><small><?= $esc($p['barcode']) ?></small><?php endif; ?></td><td><?= $esc($p['category']) ?></td><td class="text-end"><?= $money($p['price']) ?></td><td><span class="pill <?= $p['active']?'good':'' ?>"><?= $p['active']?'Aktif':'Nonaktif' ?></span></td><td><a href="<?= $url('pos/products/'.$p['id']) ?>#product-form" aria-label="Edit <?= $esc($p['name']) ?>">Edit</a></td></tr>
            <?php endforeach; ?>
            <?php if (!$products): ?><tr><td colspan="6">Belum ada produk.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
<section class="work-sheet" id="product-form" tabindex="-1">
    <div class="sheet-heading"><h2><?= $selected?'Edit produk':'Tambah produk' ?></h2></div>
    <form class="row g-3 entry-form" method="post" action="<?= $url('pos/save_product') ?>">
        <?= $token ?><input type="hidden" name="id" value="<?= $esc($selected['id']??0) ?>">
        <div class="col-md-6"><label>Nama produk<input class="form-control" name="name" maxlength="150" required value="<?= $esc($selected['name']??'') ?>"></label></div>
        <div class="col-md-6"><label>Kategori<input class="form-control" name="category" maxlength="80" required value="<?= $esc($selected['category']??'') ?>"></label></div>
        <div class="col-md-6"><label>SKU<input class="form-control" name="sku" maxlength="64" required value="<?= $esc($selected['sku']??'') ?>"></label></div>
        <div class="col-md-6"><label>Barcode (opsional)<input class="form-control" name="barcode" maxlength="64" value="<?= $esc($selected['barcode']??'') ?>"></label></div>
        <div class="col-md-6"><label>Harga (Rp)<input class="form-control" name="price" type="number" min="1" max="1000000000" required value="<?= $esc($selected['price']??'') ?>"></label></div>
        <div class="col-md-6"><label>Status<select class="form-select" name="active"><option value="1">Aktif</option><option value="0"<?= isset($selected['active']) && !$selected['active']?' selected':'' ?>>Nonaktif</option></select></label></div>
        <div class="col-12"><button class="btn btn-primary" type="submit">Simpan produk</button> <?php if ($selected): ?><a class="btn btn-outline-secondary" href="<?= $url('pos/products') ?>">Batal</a><?php endif; ?></div>
    </form>
</section>
