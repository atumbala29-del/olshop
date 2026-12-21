<div class="history-filters" id="stock-filters" hidden>
    <label class="wide">Cari produk<input type="search" id="lookup" placeholder="Nama, SKU, atau barcode" autocomplete="off"></label>
    <label>Kategori<select id="group"><option value="">Semua kategori</option>
        <?php foreach (array_unique(array_column($products,'category')) as $category): ?><option><?= $esc($category) ?></option><?php endforeach; ?>
    </select></label>
    <label>Status<select id="availability">
        <option value="">Semua status</option><option value="active">Aktif</option><option value="low">Menipis atau habis (≤ <?= $esc($prefs['low_stock']) ?>)</option><option value="out">Habis</option><option value="inactive">Nonaktif</option>
    </select></label>
    <button type="button" class="secondary" id="clear-filters">Atur ulang</button>
</div>
<?php
$stockAttributes = static function ($product) use ($prefs,$esc) {
    $state = !$product['active'] ? 'inactive' : (!$product['stock'] ? 'active low out' : ($product['stock']<=$prefs['low_stock'] ? 'active low' : 'active'));
    return 'data-category="'.$esc($product['category']).'" data-state="'.$state.'" data-search="'.$esc(implode(' ',[$product['name'],$product['sku'],$product['barcode']])).'"';
};
?>
<p class="sheet-message" id="no-match" role="status" hidden>Tidak ada produk yang cocok. Ubah pencarian atau atur ulang filter.</p>
