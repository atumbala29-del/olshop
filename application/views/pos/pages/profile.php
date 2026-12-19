<header class="page-heading"><div><h1>Profil</h1><p>Akun yang sedang digunakan.</p></div></header>
<section class="work-sheet account-sheet">
    <div class="sheet-heading"><h2>Identitas akun</h2></div>
    <dl class="sales-summary"><div><dt>Nama pengguna</dt><dd><?= $esc($actor['username']) ?></dd></div><div><dt>Peran</dt><dd><?= $admin?'Administrator':'Kasir' ?></dd></div></dl>
    <form class="stack account-form" action="<?= $url('pos/profile') ?>" method="post">
        <?= $token ?>
        <label>Nama tampilan<input class="form-control" name="name" value="<?= $esc($actor['name']) ?>" maxlength="100" autocomplete="name" required></label>
        <p class="muted">Nama ini muncul di transaksi dan cetak ulang struk Anda.</p>
        <button type="submit" class="btn btn-primary">Simpan profil</button>
    </form>
</section>
