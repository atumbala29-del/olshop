<header class="page-heading"><div><h1>Laporan harian</h1><p><?= $actor['role']==='admin'?'Ringkasan transaksi toko.':'Ringkasan transaksi akun Anda.' ?></p></div><form class="date-filter" method="get" action="<?= $url('pos/reports') ?>"><label>Tanggal<input class="form-control" type="date" name="day" value="<?= $esc($day) ?>" required></label><button class="btn btn-primary" type="submit">Tampilkan</button></form></header>
<section class="work-sheet" aria-labelledby="summary-title">
    <div class="sheet-heading"><h2 id="summary-title">Ringkasan penjualan</h2><a href="<?= $url('pos/transactions') ?>?day=<?= $esc($day) ?>">Lihat transaksi</a></div>
    <dl class="sales-summary">
        <div><dt>Penjualan setelah diskon</dt><dd><?= $money($stats['revenue']) ?></dd></div>
        <div><dt>Retur</dt><dd><?= $money($stats['refunded']) ?></dd></div>
        <div><dt>Penjualan bersih</dt><dd><?= $money($stats['net']) ?></dd></div>
        <div><dt>Jumlah transaksi</dt><dd><?= $esc($stats['orders']) ?></dd></div>
        <div><dt>Jumlah retur</dt><dd><?= $esc($stats['refunds']) ?></dd></div>
    </dl>
</section>
