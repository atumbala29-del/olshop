<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$esc = static function ($value) { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$money = static function ($value) { $n = (int)$value; return ($n < 0 ? '−' : '').'Rp'.number_format(abs($n), 0, ',', '.'); };
$methodName = ['cash'=>'Tunai','qris'=>'QRIS','card'=>'Kartu','transfer'=>'Transfer'];
$url = static function ($route='pos') use ($esc) { return $esc(site_url($route)); };
$token = '<input type="hidden" name="csrf" value="'.$esc($csrf).'">';
$admin = $actor && $actor['role'] === 'admin';
$pages = ['dashboard'=>'Dashboard','cashier'=>'Kasir','transactions'=>'Transaksi','shifts'=>'Shift & kas','products'=>'Produk','inventory'=>'Inventori','reports'=>'Laporan','settings'=>'Pengaturan','profile'=>'Profil','receipt'=>'Struk penjualan','login'=>'Masuk'];
$groups = [
    'Operasional' => ['dashboard'=>'chart-pie','cashier'=>'cash-register','transactions'=>'receipt','shifts'=>'clock'],
    'Manajemen' => ['products'=>'barcode','inventory'=>'boxes-stacked','reports'=>'chart-column'],
    'Akun & toko' => ['settings'=>'gear','profile'=>'user'],
];
$current = $page === 'receipt' ? 'transactions' : $page;
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#15253b">
    <title><?= $esc($pages[$page].' · '.$store) ?></title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg==" crossorigin="anonymous">
    <link rel="stylesheet" href="<?= $esc(base_url('assets/pos.css')) ?>">
    <link rel="stylesheet" href="<?= $esc(base_url('assets/pos-workbench.css')) ?>">
    <link rel="stylesheet" href="<?= $esc(base_url('assets/pos-components.css')) ?>">
    <?php if ($page === 'cashier'): ?><link rel="stylesheet" href="<?= $esc(base_url('assets/pos-register.css')) ?>"><?php endif; ?>
    <?php if ($page === 'login'): ?><link rel="stylesheet" href="<?= $esc(base_url('assets/pos-login.css')) ?>"><?php endif; ?>
    <link rel="stylesheet" href="<?= $esc(base_url('assets/pos-layout.css')) ?>">
    <script src="<?= $esc(base_url('assets/pos.js')) ?>" defer></script>
    <?php if ($actor): ?><script src="<?= $esc(base_url('assets/pos-nav.js')) ?>" defer></script><?php endif; ?>
    <?php if ($page === 'login'): ?><script src="<?= $esc(base_url('assets/pos-login.js')) ?>" defer></script><?php endif; ?>
</head>
<body class="workbench <?= $actor ? 'app-shell unified' : 'login-page' ?><?= $page === 'cashier' ? ' terminal-page' : '' ?>">
<?php if (!$actor): ?>
    <main class="signin">
        <div class="brand">
            <span class="brand-icon" aria-hidden="true"><?= $esc(mb_strtoupper(mb_substr($store,0,1,'UTF-8'),'UTF-8')) ?></span>
            <span><?= $esc($store) ?></span>
        </div>
        <h1>Masuk ke POS</h1>
        <p>Silakan masuk dengan akun kasir atau admin</p>
        <?php if (isset($error)): ?><p class="alert alert-danger" role="alert"><?= $esc($error) ?></p><?php endif; ?>
        <form class="stack" method="post" action="<?= $url('pos/login') ?>" novalidate>
            <?= $token ?>
            <label>
                Nama pengguna
                <input class="form-control" name="username" type="text" autocomplete="username" maxlength="60" placeholder="Masukkan username" required autofocus>
            </label>
            <label>
                Kata sandi
                <input class="form-control" type="password" name="password" autocomplete="current-password" maxlength="8" placeholder="Masukkan password" required>
            </label>
            <button class="btn btn-primary" type="submit">Masuk</button>
        </form>
        <div class="login-footer">
            <p>Butuh akun baru? Hubungi administrator untuk membuat akun kasir.</p>
        </div>
    </main>
<?php else: ?>
    <a class="skip" href="#main">Lewati ke konten</a>
    <aside class="sidebar no-print">
        <a class="brand" href="<?= $url('pos/dashboard') ?>"><span class="brand-icon" aria-hidden="true"><?= $esc(mb_strtoupper(mb_substr($store,0,1,'UTF-8'),'UTF-8')) ?></span><span><?= $esc($store) ?></span></a>
        <button id="toggle-nav" aria-expanded="true" aria-controls="pos-nav" type="button" hidden><i class="fa-solid fa-bars" aria-hidden="true"></i> Menu</button>
        <nav aria-label="Menu POS" id="pos-nav" class="work-menu">
            <?php foreach ($groups as $group => $links): ?>
                <div class="work-menu-group">
                    <p><?= $esc($group) ?></p>
                    <ul class="nav flex-column">
                        <?php foreach ($links as $id => $icon): ?>
                            <?php if (!$admin && in_array($id,['products','inventory','settings'],true)) continue; ?>
                            <li><a class="nav-link" href="<?= $url($id==='cashier'?'pos':'pos/'.$id) ?>"<?= $current === $id ? ' aria-current="'.($page==='receipt'?'location':'page').'"' : '' ?>><i class="fa-solid fa-<?= $icon ?>" aria-hidden="true"></i><?= $esc($pages[$id]) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </nav>
        <footer class="profile"><form method="post" action="<?= $url('pos/logout') ?>"><?= $token ?><button class="quiet" type="submit"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Keluar</button></form></footer>
    </aside>
    <main class="workspace" id="main" tabindex="-1">
        <header class="topbar no-print">
            <time datetime="<?= $esc(date('Y-m-d')) ?>"><i class="fa-regular fa-calendar" aria-hidden="true"></i> <?= $esc(date('d/m/Y')) ?></time>
            <a class="shift-link <?= $shift ? 'shift-open' : 'shift-closed' ?>" href="<?= $url('pos/shifts') ?>"><span class="dot" aria-hidden="true"></span><?= $shift ? 'Shift #'.$esc($shift['id']).' aktif' : 'Shift belum dibuka' ?></a>
            <a class="account-link" href="<?= $url('pos/profile') ?>"><span><?= $esc($actor['name']) ?></span><small><?= $admin?'Administrator':'Kasir' ?></small></a>
        </header>
        <div class="content">
            <?php if ($notice): ?><div class="notice <?= $esc($notice[0]) ?> no-print" role="<?= $notice[0]==='error' ? 'alert' : 'status' ?>"><?= $esc($notice[1]) ?></div><?php endif; ?>
            <?php require __DIR__.'/pages/'.$page.'.php'; ?>
        </div>
    </main>
<?php endif; ?>
</body>
</html>
