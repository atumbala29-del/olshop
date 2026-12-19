<header class="page-heading"><div><h1>Dashboard</h1><p><?= $admin?'Penjualan toko hari ini':'Penjualan Anda hari ini' ?></p></div><a class="btn btn-primary" href="<?= $url($shift?'pos':'pos/shifts') ?>"><?= $shift?'Ke kasir':'Buka shift' ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a></header>
<dl class="daily-strip">
    <div><dt>Penjualan bersih</dt><dd><?= $money($stats['net']) ?></dd></div>
    <div><dt>Transaksi</dt><dd><?= $esc($stats['orders']) ?></dd></div>
    <div><dt>Penjualan setelah diskon</dt><dd><?= $money($stats['revenue']) ?></dd></div>
    <div><dt>Retur (<?= $esc($stats['refunds']) ?>)</dt><dd><?= $money($stats['refunded']) ?></dd></div>
</dl>
<div class="dashboard-grid">
    <section class="work-sheet">
        <div class="sheet-heading"><h2>Penjualan bersih 7 hari</h2><a href="<?= $url('pos/reports') ?>">Laporan</a></div>
        <?php $peak=max(1,max(array_map('abs',$days))); ?>
        <div class="trend-list">
            <?php foreach ($days as $date=>$net): ?>
                <a href="<?= $url('pos/reports') ?>?day=<?= $esc($date) ?>" class="trend-row<?= $net<0?' negative':'' ?>">
                    <time datetime="<?= $esc($date) ?>"><?= $esc(date('d/m',strtotime($date))) ?></time>
                    <progress aria-hidden="true" max="<?= $esc($peak) ?>" value="<?= $esc(abs($net)) ?>"></progress>
                    <strong><?= $money($net) ?></strong>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <section class="work-sheet">
        <div class="sheet-heading"><h2>Transaksi hari ini</h2><a href="<?= $url('pos/transactions') ?>">Lihat semua</a></div>
        <?php foreach ($recent as $row): ?>
            <a class="ledger-row" href="<?= $url('pos/receipt/'.$row['id']) ?>"><span>INV-<?= $esc(str_pad($row['id'],6,'0',STR_PAD_LEFT)) ?><small><?= $esc(substr($row['created_at'],11,5).' · '.$row['cashier']) ?></small></span><span><?= $money($row['total']) ?><small><?= $row['return_id']?'Diretur':$esc($methodName[$row['method']]) ?></small></span></a>
        <?php endforeach; ?>
        <?php if (!$recent): ?><p class="sheet-message muted">Belum ada transaksi hari ini.</p><?php endif; ?>
    </section>
</div>
<?php if ($admin): ?>
<section class="work-sheet">
    <div class="sheet-heading"><h2>Stok menipis</h2><a href="<?= $url('pos/inventory') ?>">Inventori</a></div>
    <p class="sheet-message muted">Maksimal 6 produk aktif dengan sisa stok <?= $esc($prefs['low_stock']) ?> unit atau lebih sedikit.</p>
    <?php foreach ($stock as $item): ?><div class="ledger-row"><span><?= $esc($item['name']) ?><small><?= $esc($item['sku']) ?></small></span><strong><?= $item['stock']?$esc($item['stock']).' unit':'Habis' ?></strong></div><?php endforeach; ?>
    <?php if (!$stock): ?><p class="sheet-message">Tidak ada produk aktif di bawah atau tepat pada batas stok.</p><?php endif; ?>
</section>
<?php endif; ?>
