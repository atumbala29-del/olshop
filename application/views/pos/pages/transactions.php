<header class="page-heading">
    <div><h1>Transaksi</h1><p><?= $admin?'Riwayat penjualan semua kasir.':'Riwayat penjualan Anda.' ?> Pilih struk untuk melihat detail atau mencetak ulang.</p></div>
    <a class="secondary" href="<?= $url('pos/reports') ?>?day=<?= $esc($day) ?>"><?= $icon('reports') ?> Laporan harian</a>
</header>
<section class="work-sheet" aria-labelledby="history-title">
    <div class="sheet-heading"><h2 id="history-title">Riwayat penjualan</h2><a href="<?= $url('pos/transactions') ?>">Atur ulang</a></div>
    <form class="history-filters" method="get" action="<?= $url('pos/transactions') ?>">
        <label>Tanggal<input type="date" name="day" value="<?= $esc($day) ?>" required></label>
        <label>Pembayaran<select name="method"><option value="">Semua metode</option>
            <?php foreach ($methodName as $key=>$label): ?><option value="<?= $key ?>"<?= $method===$key?' selected':'' ?>><?= $label ?></option><?php endforeach; ?>
        </select></label>
        <label>Status<select name="status"><option value="">Semua status</option><option value="paid"<?= $status==='paid'?' selected':'' ?>>Selesai</option><option value="returned"<?= $status==='returned'?' selected':'' ?>>Diretur</option></select></label>
        <label>Nomor struk<input name="invoice" pattern="(?:[Ii][Nn][Vv]-)?[0-9]{1,16}" maxlength="20" value="<?= $esc($invoice) ?>" placeholder="INV-000123" aria-describedby="invoice-help"></label>
        <button class="primary" type="submit"><?= $icon('search') ?> Cari</button>
    </form>
    <p class="table-note" id="invoice-help">Pencarian nomor struk mengabaikan tanggal, metode, dan status.</p>
    <?php if ($sales): ?>
    <div class="table-wrap" tabindex="0" role="region" aria-labelledby="history-title">
        <table class="history-table">
            <thead><tr><th>Struk</th><th>Waktu</th><th>Kasir</th><th>Pembayaran</th><th class="text-end">Total</th><th>Status</th></tr></thead>
            <tbody>
            <?php foreach ($sales as $sale): ?>
                <tr>
                    <td><a href="<?= $url('pos/receipt/'.$sale['id']) ?>">INV-<?= $esc(str_pad($sale['id'],6,'0',STR_PAD_LEFT)) ?></a></td>
                    <td><?= date('d/m/Y H:i',strtotime($sale['created_at'])) ?></td>
                    <td><?= $esc($sale['cashier']) ?></td><td><?= $methodName[$sale['method']] ?></td>
                    <td class="text-end"><strong><?= $money($sale['total']) ?></strong></td>
                    <td><span class="pill <?= $sale['return_id']?'warn':'good' ?>"><?= $sale['return_id']?'Diretur':'Selesai' ?></span></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php else: ?><div class="empty"><?= $icon('transactions') ?><strong><?= $invoice!==''?'Struk tidak ditemukan':'Tidak ada transaksi yang cocok' ?></strong><p>Periksa nomor struk atau ubah filter pencarian.</p></div><?php endif; ?>
    <?php if ($more || $number>1): $link=$url('pos/transactions').'?'.$esc(http_build_query(compact('day','method','status'))).'&amp;p='; ?>
        <nav class="pagination" aria-label="Halaman transaksi">
            <?php if ($number>1): ?><a href="<?= $link.($number-1) ?>">Sebelumnya</a><?php endif; ?>
            <span>Halaman <?= $number ?></span>
            <?php if ($more): ?><a href="<?= $link.($number+1) ?>">Berikutnya</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
