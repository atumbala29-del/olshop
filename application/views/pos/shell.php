<?php
defined('BASEPATH') OR exit('No direct script access allowed');
require __DIR__.'/icons.php';
$esc = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$money = static function ($value) { $n = (int)$value; return ($n < 0 ? '−' : '').'Rp'.number_format(abs($n), 0, ',', '.'); };
$methodName = ['cash'=>'Tunai','qris'=>'QRIS','card'=>'Kartu','transfer'=>'Transfer'];
$url = static function ($route='pos') use ($esc) { return $esc(site_url($route)); };
$token = '<input type="hidden" name="csrf" value="'.$esc($csrf).'">';
$admin = $actor && $actor['role'] === 'admin';
$pages = ['dashboard'=>'Dashboard','cashier'=>'Kasir','transactions'=>'Transaksi','shifts'=>'Shift & kas','products'=>'Produk','inventory'=>'Inventori','reports'=>'Laporan','settings'=>'Pengaturan','profile'=>'Profil','receipt'=>'Struk penjualan','login'=>'Masuk'];
$groups = ['Operasional'=>['dashboard','cashier','transactions','shifts'], 'Manajemen'=>$admin?['products','inventory','reports','settings']:['reports']];
$current = $page === 'receipt' ? 'transactions' : $page;
$brand = '<span class="logomark" aria-hidden="true"><svg viewBox="0 0 36 36" fill="currentColor"><path d="M5 26V12l5-3v14zm8 4V7l5-3v23zm8-4V10l4-2v16zm7-5V6l3-2v15z"/></svg></span><span class="wordmark">POS</span>';
$today = date('j').' '.['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'][date('n')-1].' '.date('Y');
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#075848">
    <title><?= $esc($pages[$page].' · '.$store) ?></title>
    <?php foreach (array_merge(['pos','pos-workbench'], $actor ? ['pos-layout','pos-components'] : ['pos-login'], $page==='cashier'?['pos-register']:[]) as $style): ?>
        <link rel="stylesheet" href="<?= $esc(base_url('assets/'.$style.'.css')) ?>">
    <?php endforeach; ?>
    <?php if ($actor): ?>
        <script src="<?= $esc(base_url('assets/pos.js')) ?>" defer></script>
        <script src="<?= $esc(base_url('assets/pos-nav.js')) ?>" defer></script>
    <?php else: ?><script src="<?= $esc(base_url('assets/pos-login.js')) ?>" defer></script><?php endif; ?>
</head>
<body class="<?= $actor ? 'app-shell' : 'login-page' ?>">
<?php if (!$actor): ?>
    <main class="signin">
        <div class="login-art" aria-hidden="true">
            <div class="brand"><?= $brand ?></div>
            <img src="<?= $esc(base_url('assets/register.svg')) ?>" alt="">
            <div class="art-caption"><strong>Satu tempat untuk<br>operasional toko.</strong><p>Penjualan, stok, dan laporan kas.</p></div>
        </div>
        <section class="login-form">
            <div class="brand"><?= $brand ?></div>
            <?php if ($store !== 'POS'): ?><p class="eyebrow"><?= $esc($store) ?></p><?php endif; ?>
            <h1>Selamat datang</h1>
            <p>Masuk dengan akun kasir atau administrator.</p>
            <?php if (isset($error)): ?><p class="notice error" role="alert"><?= $esc($error) ?></p><?php endif; ?>
            <form class="stack" method="post" action="<?= $url('pos/login') ?>">
                <?= $token ?>
                <div><label for="username">Nama pengguna</label><div class="field-icon"><?= $icon('profile') ?><input id="username" name="username" autocomplete="username" maxlength="60" placeholder="Nama pengguna" required></div></div>
                <div><label for="password">Kata sandi</label><div class="field-icon"><?= $icon('lock') ?><input id="password" name="password" type="password" autocomplete="current-password" maxlength="8" placeholder="Kata sandi" required><button hidden class="password-toggle" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false"><?= $icon('eye') ?></button></div></div>
                <button class="primary" type="submit">Masuk <?= $icon('arrow') ?></button>
            </form>
            <small>Butuh akses? Hubungi administrator toko.</small>
        </section>
    </main>
<?php else: ?>
    <a class="skip" href="#main">Lewati ke konten</a>
    <aside class="sidebar no-print">
        <a class="brand" href="<?= $url('pos/dashboard') ?>"><?= $brand ?></a>
        <button id="toggle-nav" aria-expanded="true" aria-controls="pos-nav" type="button" hidden><?= $icon('menu') ?> Menu</button>
        <nav aria-label="Menu POS" id="pos-nav">
            <?php foreach ($groups as $group=>$links): ?>
                <div class="work-menu-group"><p><?= $esc($group) ?></p>
                    <?php foreach ($links as $id): ?>
                        <a class="nav-link" href="<?= $url($id==='cashier'?'pos':'pos/'.$id) ?>"<?= $current===$id?' aria-current="'.($page==='receipt'?'location':'page').'"':'' ?>><?= $icon($id).$esc($pages[$id]) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
            <footer class="profile">
                <a class="account-link" href="<?= $url('pos/profile') ?>"<?= $page==='profile'?' aria-current="page"':'' ?>><span class="avatar"><?= $esc(mb_strtoupper(mb_substr($actor['name'],0,1))) ?></span><span><?= $esc($actor['name']) ?><small><?= $admin?'Administrator':'Kasir' ?></small></span></a>
                <form method="post" action="<?= $url('pos/logout') ?>"><?= $token ?><button title="Keluar" aria-label="Keluar" type="submit"><?= $icon('logout') ?></button></form>
            </footer>
        </nav>
    </aside>
    <main class="workspace" id="main" tabindex="-1">
        <header class="topbar no-print">
            <span class="location"><?= $icon('inventory') ?><b><?= $esc($store) ?></b><span>/</span><?= $esc($pages[$page]) ?></span>
            <button id="find-menu" hidden type="button"><?= $icon('search') ?> Cari menu <kbd>Ctrl K</kbd></button>
            <time datetime="<?= date('Y-m-d') ?>"><?= $icon('calendar').' '.$today ?></time>
            <a class="pill <?= $shift?'good':'warn' ?>" href="<?= $url('pos/shifts') ?>"><?= $shift?'Shift #'.$esc($shift['id']).' aktif':'Shift belum dibuka' ?></a>
        </header>
        <dialog id="menu-dialog" aria-label="Cari menu">
            <div class="dialog-heading"><label for="jump">Cari menu</label><button type="button" aria-label="Tutup" data-close><?= $icon('close') ?></button></div>
            <input type="search" id="jump" placeholder="Ketik nama halaman…" autocomplete="off">
            <div id="jump-list"></div><p hidden>Tidak ada menu yang cocok.</p>
        </dialog>
        <div class="content">
            <?php if ($notice): ?><div class="notice <?= $esc($notice[0]) ?> no-print" role="<?= $notice[0]==='error' ? 'alert' : 'status' ?>"><?= $esc($notice[1]) ?></div><?php endif; ?>
            <?php require __DIR__.'/pages/'.$page.'.php'; ?>
        </div>
    </main>
<?php endif; ?>
</body>
</html>
