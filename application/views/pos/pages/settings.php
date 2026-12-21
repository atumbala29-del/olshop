<header class="page-heading"><div><h1>Pengaturan</h1><p>Berlaku untuk seluruh kasir di toko ini.</p></div></header>
<?php if (!$prefs['ready']): ?><p class="notice error" role="alert">Impor application/sql/002_store_settings.sql ke database POS untuk mengaktifkan penyimpanan.</p><?php endif; ?>
<section class="work-sheet account-sheet">
    <div class="sheet-heading"><h2>Toko dan struk</h2></div>
    <form class="stack account-form" action="<?= $url('pos/settings') ?>" method="post">
        <?= $token ?>
        <label>Nama toko<input class="form-control" name="store_name" value="<?= $esc($store) ?>" maxlength="100" required></label>
        <label>Pesan di bagian bawah struk<input class="form-control" name="receipt_footer" value="<?= $esc($prefs['receipt_footer']) ?>" maxlength="180"></label>
        <p class="muted">Nama dan pesan terbaru juga tampil pada cetak ulang struk lama.</p>
        <label>Batas stok menipis (unit)<input class="form-control" type="number" name="low_stock" min="0" max="1000000" value="<?= $esc($prefs['low_stock']) ?>" required></label>
        <button type="submit" class="btn btn-primary"<?= $prefs['ready']?'':' disabled' ?>>Simpan pengaturan</button>
    </form>
</section>
<aside class="work-sheet account-sheet">
    <div class="sheet-heading"><h2><?= $icon('printer') ?> Pratinjau struk</h2></div>
    <div class="receipt"><div class="receipt-head"><h2 id="preview-name"><?= $esc($store) ?></h2><p>BUKTI PEMBAYARAN</p></div><p id="preview-footer" class="receipt-thanks"><?= $esc($prefs['receipt_footer']) ?></p></div>
</aside>
