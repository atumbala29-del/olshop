<?php
$today = new DateTimeImmutable('today');
$presets = ['Hari ini'=>$today, '7 hari terakhir'=>$today->modify('-6 days'), '30 hari terakhir'=>$today->modify('-29 days'), 'Bulan ini'=>$today->modify('first day of this month')];
$period = '?day='.$esc($day).'&amp;end='.$esc($end);
?>
<header class="page-heading">
    <div><h1>Laporan penjualan</h1><p><?= $admin ? 'Seluruh transaksi toko' : 'Transaksi Anda' ?> · <?= count($daily) ?> hari</p></div>
    <a class="btn btn-outline-secondary" href="<?= $url('pos/report_csv').$period ?>"><?= $icon('download') ?> Unduh CSV harian</a>
</header>
<section class="work-sheet" aria-labelledby="period-title">
    <div class="sheet-heading">
        <h2 id="period-title">Periode laporan</h2>
        <div class="actions">
            <?php foreach ($presets as $label => $start): ?>
                <a href="<?= $url('pos/reports') ?>?day=<?= $start->format('Y-m-d') ?>&amp;end=<?= $today->format('Y-m-d') ?>"><?= $label ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <form class="history-filters" method="get" action="<?= $url('pos/reports') ?>">
        <label>Dari tanggal<input class="form-control" type="date" name="day" min="2000-01-01" max="2099-12-31" value="<?= $esc($day) ?>" required></label>
        <label>Sampai tanggal<input class="form-control" type="date" name="end" min="2000-01-01" max="2099-12-31" value="<?= $esc($end) ?>" required></label>
        <button class="btn btn-primary" type="submit"><?= $icon('calendar') ?> Tampilkan</button>
        <small>Maksimal 366 hari</small>
    </form>
    <?php if (!$methods): ?><p class="sheet-message">Tidak ada penjualan atau retur pada periode ini. Pilih periode lain untuk melihat aktivitas.</p><?php endif; ?>
</section>
<div class="dashboard-grid">
    <section class="work-sheet" aria-labelledby="summary-title">
        <div class="sheet-heading"><h2 id="summary-title">Ringkasan penjualan</h2></div>
        <dl class="sales-summary">
            <div><dt>Penjualan setelah diskon</dt><dd><?= $money($stats['revenue']) ?></dd></div>
            <div><dt>Nilai retur</dt><dd><?= $money($stats['refunded']) ?></dd></div>
            <div><dt>Penjualan bersih</dt><dd><?= $money($stats['net']) ?></dd></div>
            <div><dt>Jumlah transaksi</dt><dd><?= $stats['orders'] ?></dd></div>
            <div><dt>Jumlah retur</dt><dd><?= $stats['refunds'] ?></dd></div>
        </dl>
    </section>
    <section class="work-sheet" aria-labelledby="bestsellers-title">
        <div class="sheet-heading"><h2 id="bestsellers-title">Produk terlaris</h2><small>Unit sebelum retur</small></div>
        <?php if ($bestSellers): ?>
            <?php foreach ($bestSellers as $item): ?>
                <div class="ledger-row"><span><?= $esc($item['name']) ?><small><?= $esc($item['sku']) ?></small></span><strong><?= $esc($item['units']) ?> unit</strong></div>
            <?php endforeach; ?>
        <?php else: ?><p class="sheet-message">Belum ada produk terjual pada periode ini.</p><?php endif; ?>
    </section>
</div>
<section class="work-sheet" aria-labelledby="methods-title">
    <div class="sheet-heading"><h2 id="methods-title">Metode pembayaran</h2></div>
    <div class="table-wrap" tabindex="0" role="region" aria-labelledby="methods-title">
        <table class="table">
            <thead><tr><th>Metode</th><th class="text-end">Transaksi</th><th class="text-end">Penjualan</th><th class="text-end">Retur</th><th class="text-end">Bersih</th></tr></thead>
            <tbody>
            <?php foreach ($methodName as $key => $label): $row = $methods[$key] ?? null; ?>
                <tr><td><?= $esc($label) ?></td><td class="text-end"><?= $row['orders'] ?? 0 ?></td><td class="text-end"><?= $money($row['revenue'] ?? 0) ?></td><td class="text-end"><?= $money($row['refunded'] ?? 0) ?></td><td class="text-end"><strong><?= $money($row['net'] ?? 0) ?></strong></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <p class="table-note">Retur dihitung pada tanggal pengembalian, berdasarkan kasir dan metode pembayaran penjualan awal.</p>
</section>
<section class="work-sheet" aria-labelledby="days-title">
    <div class="sheet-heading"><h2 id="days-title">Rincian harian</h2><small>Pilih tanggal untuk membuka transaksi</small></div>
    <div class="table-wrap" tabindex="0" role="region" aria-labelledby="days-title">
        <table class="table">
            <thead><tr><th>Tanggal</th><th class="text-end">Transaksi</th><th class="text-end">Penjualan</th><th class="text-end">Retur</th><th class="text-end">Bersih</th></tr></thead>
            <tbody>
            <?php foreach (array_reverse($daily, true) as $date => $row): ?>
                <tr><td><a href="<?= $url('pos/transactions') ?>?day=<?= $esc($date) ?>"><?= date('d/m/Y', strtotime($date)) ?></a></td><td class="text-end"><?= $row['orders'] ?></td><td class="text-end"><?= $money($row['revenue']) ?></td><td class="text-end"><?= $money($row['refunded']) ?></td><td class="text-end"><strong><?= $money($row['net']) ?></strong></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
