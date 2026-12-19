<header class="page-heading"><div><h1>Transaksi</h1><p>Cari struk, buka detail, dan cetak ulang.</p></div></header>
<section class="work-sheet" aria-labelledby="history-title">
    <div class="sheet-heading"><h2 id="history-title">Riwayat penjualan</h2></div>
    <form class="history-filters" method="get" action="<?= $url('pos/transactions') ?>">
        <label>Tanggal<input class="form-control" type="date" name="day" value="<?= $esc($day) ?>" required></label>
        <label>Nomor struk (opsional)<input class="form-control" name="invoice" maxlength="20" value="<?= $esc($invoice) ?>" placeholder="INV-000123" aria-describedby="invoice-help"></label>
        <button class="btn btn-primary" type="submit">Tampilkan</button>
        <?php if ($invoice!==''): ?><a class="btn btn-outline-secondary" href="<?= $url('pos/transactions') ?>?day=<?= $esc($day) ?>">Hapus pencarian</a><?php endif; ?>
    </form>
    <p class="muted table-note" id="invoice-help">Nomor struk mencari lintas tanggal. Tanpa nomor struk, daftar menampilkan maksimal 200 transaksi pada tanggal terpilih.</p>
    <div class="table-responsive table-wrap" tabindex="0" role="region" aria-labelledby="history-title">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th scope="col">Struk</th><th scope="col">Waktu</th><th scope="col">Kasir</th><th scope="col">Pembayaran</th><th scope="col" class="text-end">Total</th><th scope="col">Status</th></tr></thead>
            <tbody>
            <?php foreach ($sales as $sale): ?>
                <tr><td><a href="<?= $url('pos/receipt/'.$sale['id']) ?>">INV-<?= $esc(str_pad($sale['id'],6,'0',STR_PAD_LEFT)) ?></a></td><td><?= $esc($sale['created_at']) ?></td><td><?= $esc($sale['cashier']) ?></td><td><?= $esc($methodName[$sale['method']]) ?></td><td class="text-end"><?= $money($sale['total']) ?></td><td><span class="pill <?= $sale['return_id']?'warn':'good' ?>"><?= $sale['return_id']?'Diretur':'Selesai' ?></span></td></tr>
            <?php endforeach; ?>
            <?php if (!$sales): ?><tr><td colspan="6"><?= $invoice!=='' ? 'Struk tidak ditemukan.' : 'Belum ada transaksi pada tanggal ini.' ?></td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</section>
