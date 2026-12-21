<?php
$range = '?day='.array_key_first($daily).'&amp;end='.array_key_last($daily);
$todayStats = $daily[array_key_last($daily)];
$metrics = [
    ['wallet','Penjualan bersih',$money($stats['net']),'Hari ini: '.$money($todayStats['net'])],
    ['transactions','Transaksi',number_format($stats['orders'],0,',','.'),'Hari ini: '.$todayStats['orders'].' transaksi'],
    ['cart','Rata-rata transaksi',$stats['orders']?$money(round($stats['revenue']/$stats['orders'])):'—','Sebelum retur'],
    ['return','Nilai retur',$money($stats['refunded']),$stats['refunds'].' retur penuh'],
];
?>
<header class="page-heading">
    <div><h1><?= $admin?'Ringkasan toko':'Penjualan saya' ?></h1><p><?= date('d/m/Y',strtotime(array_key_first($daily))) ?> – <?= $today ?> · <?= $admin?'Semua kasir':'Akun Anda' ?></p></div>
    <div class="actions">
        <div class="segments"><?php foreach ([7,30] as $n): ?><a href="<?= $url('pos/dashboard') ?>?span=<?= $n ?>"<?= $span===$n?' aria-current="true"':'' ?>><?= $n ?> hari</a><?php endforeach; ?></div>
        <a class="primary" href="<?= $url($shift?'pos':'pos/shifts') ?>"><?= $icon($shift?'cashier':'shifts') ?> <?= $shift?'Ke kasir':'Buka shift' ?></a>
    </div>
</header>
<dl class="daily-strip">
    <?php foreach ($metrics as [$symbol,$label,$value,$hint]): ?>
        <div class="metric"><dt><?= $icon($symbol).$label ?></dt><dd><?= $value ?></dd><dd class="hint"><?= $hint ?></dd></div>
    <?php endforeach; ?>
</dl>
<div class="dashboard-grid overview">
    <section class="work-sheet">
        <div class="sheet-heading"><h2>Penjualan bersih harian</h2><a href="<?= $url('pos/reports').$range ?>">Lihat laporan <?= $icon('arrow') ?></a></div>
        <?php if (!$methods): ?>
            <div class="empty"><?= $icon('reports') ?><strong>Belum ada aktivitas penjualan</strong><p>Grafik muncul setelah transaksi atau retur pertama.</p><a href="<?= $url() ?>">Buka kasir</a></div>
        <?php else:
            $nets = array_column($daily,'net');
            $max = max(0,max($nets)); $min = min(0,min($nets));
            $step = 10 ** max(0, floor(log10(max(1,$max-$min)))-1);
            $top = ceil($max/$step)*$step; $bottom = floor($min/$step)*$step;
            if ($top===$bottom) $top = 1;
            $axis = static function ($v) use ($money) {
                foreach ([1000000000000=>' T',1000000000=>' M',1000000=>' jt',1000=>' rb'] as $unit=>$suffix) {
                    if (abs($v)>=$unit) return 'Rp'.str_replace('.',',',round($v/$unit,2)).$suffix;
                }
                return $money($v);
            };
            $zero = 100*$top/($top-$bottom);
        ?>
            <div class="trend" aria-label="Penjualan bersih dalam rupiah">
                <div class="axis"><span><?= $axis($top) ?></span><span><?= $axis($bottom) ?></span></div>
                <div class="plot">
                    <svg class="baseline" aria-hidden="true" viewBox="0 0 100 100" preserveAspectRatio="none"><path d="M0 <?= $zero ?>h100" vector-effect="non-scaling-stroke"/></svg>
                    <?php $index=0; foreach ($daily as $date=>$day):
                        $net = $day['net']; $height = 100*abs($net)/($top-$bottom);
                        $label = date('d/m',strtotime($date)); $radius = min(2,$height);
                    ?>
                    <a class="bar<?= $net<0?' negative':'' ?>" href="<?= $url('pos/reports') ?>?day=<?= $date ?>" aria-label="<?= $label.' · '.$money($net) ?>">
                        <svg aria-hidden="true" viewBox="0 0 24 100" preserveAspectRatio="none">
                            <path transform="translate(0 <?= $zero ?>) scale(1 <?= $net<0?1:-1 ?>)" d="M0 0 V<?= $height-$radius ?> Q0 <?= $height ?> 4 <?= $height ?> H20 Q24 <?= $height ?> 24 <?= $height-$radius ?> V0 Z"/>
                        </svg>
                        <span class="tip"><?= $label ?> · <?= $money($net) ?></span>
                        <?php if ($span===7 || $index%6===0): ?><small><?= $label ?></small><?php endif; ?>
                    </a>
                    <?php $index++; endforeach; ?>
                </div>
            </div>
            <details class="chart-data"><summary>Data harian</summary><div class="table-wrap"><table><thead><tr><th>Tanggal</th><th class="text-end">Transaksi</th><th class="text-end">Bersih</th></tr></thead><tbody>
                <?php foreach ($daily as $date=>$day): ?><tr><td><?= $date ?></td><td class="text-end"><?= $day['orders'] ?></td><td class="text-end"><?= $money($day['net']) ?></td></tr><?php endforeach; ?>
            </tbody></table></div></details>
        <?php endif; ?>
    </section>
    <section class="work-sheet">
        <div class="sheet-heading"><h2>Produk terlaris</h2><small>Unit sebelum retur</small></div>
        <?php foreach ($bestSellers as $i=>$item): ?>
            <div class="ledger-row"><span class="rank"><?= $i+1 ?></span><span><?= $esc($item['name']) ?><small><?= $esc($item['sku']) ?></small></span><b><?= $esc($item['units']) ?> unit</b></div>
        <?php endforeach; ?>
        <?php if (!$bestSellers): ?><div class="empty"><?= $icon('products') ?><strong>Belum ada produk terjual</strong><p>Produk diurutkan berdasarkan jumlah unit terjual.</p></div><?php endif; ?>
    </section>
</div>
<div class="<?= $admin?'dashboard-grid overview':'' ?>">
    <section class="work-sheet">
        <div class="sheet-heading"><h2>Transaksi terbaru</h2><a href="<?= $url('pos/transactions') ?>">Riwayat <?= $icon('arrow') ?></a></div>
        <?php foreach ($recent as $row): ?>
            <a class="ledger-row" href="<?= $url('pos/receipt/'.$row['id']) ?>"><span>INV-<?= $esc(str_pad($row['id'],6,'0',STR_PAD_LEFT)) ?><small><?= $esc(date('d/m H:i',strtotime($row['created_at'])).' · '.$row['cashier']) ?></small></span><span><?= $money($row['total']) ?><small><?= $row['return_id']?'Diretur':$esc($methodName[$row['method']]) ?></small></span></a>
        <?php endforeach; ?>
        <?php if (!$recent): ?><p class="sheet-message">Tidak ada transaksi pada periode ini.</p><?php endif; ?>
    </section>
    <?php if ($admin): ?>
    <section class="work-sheet">
        <div class="sheet-heading"><h2>Stok menipis</h2><a href="<?= $url('pos/inventory') ?>?status=low">Inventori <?= $icon('arrow') ?></a></div>
        <?php foreach ($stock as $item): ?>
            <a class="ledger-row" href="<?= $url('pos/inventory') ?>?product=<?= $esc($item['id']) ?>#adjustment"><span><?= $esc($item['name']) ?><small><?= $esc($item['sku']) ?></small></span><span class="pill <?= $item['stock']?'warn':'error' ?>"><?= $item['stock']?$esc($item['stock']).' unit':'Habis' ?></span></a>
        <?php endforeach; ?>
        <?php if (!$stock): ?><p class="sheet-message">Tidak ada produk aktif dengan stok <?= $esc($prefs['low_stock']) ?> unit atau kurang.</p><?php endif; ?>
    </section>
    <?php endif; ?>
</div>
