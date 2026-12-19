<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$esc = static function ($v) { return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); };
$money = static function ($v) { $n = (int) $v; return ($n < 0 ? '−' : '').'Rp'.number_format(abs($n), 0, ',', '.'); };
$methodName = ['cash' => 'Tunai', 'qris' => 'QRIS', 'card' => 'Kartu', 'transfer' => 'Transfer'];
$url = static function ($route = 'pos') use ($esc) { return $esc(site_url($route)); };
$token = '<input type="hidden" name="csrf" value="'.$esc($csrf).'">';
$pages = ['cashier' => 'Kasir', 'products' => 'Produk & stok', 'shifts' => 'Shift kasir', 'reports' => 'Laporan', 'receipt' => 'Struk penjualan', 'login' => 'Masuk'];
$posNav = [
    'Penjualan' => [
        ['cashier', 'pos', '', 'Kasir', 'cash-register'],
        ['receipt', 'pos/reports', '#transactions', 'Transaksi', 'receipt'],
        ['shifts', 'pos/shifts', '', 'Shift kasir', 'clock'],
    ],
    'Inventori' => [
        ['products', 'pos/products', '#product-list', 'Daftar produk', 'box'],
        ['products', 'pos/products', '#stock-adjustment', 'Penyesuaian stok', 'sliders'],
        ['products', 'pos/products', '#stock-movements', 'Mutasi stok', 'right-left'],
    ],
    'Analitik' => [
        ['reports', 'pos/reports', '', 'Laporan harian', 'chart-column'],
    ],
];
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="theme-color" content="#13233b">
    <title><?= $esc($pages[$page].' · '.$store) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-yEPZ7jP9S0QKiUQ0m3jjsO4ProIW7wvR9gXkI7JOGa2XVsw53Yke2bsdkBbjmmiX" crossorigin="anonymous">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css" rel="stylesheet" integrity="sha512-Evv84Mr4kqVGRNSgIGL/F/aIDqQb7xQ2vcrdIwxfjThSH8CSR7PBEakCr51Ck+w+/U6swU2Im1vVX0SVk9ABhg==" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="<?= $esc(base_url('assets/pos.css')) ?>">
    <link rel="stylesheet" href="<?= $esc(base_url('assets/pos-retail.css')) ?>">
    <script src="<?= $esc(base_url('assets/pos.js')) ?>" defer></script>
</head>
<body class="retail <?= $actor ? 'app-shell' : 'login-page' ?>">
<?php if (!$actor): ?>
    <main class="login-wrap retail-login">
        <section class="login-card">
            <a class="brand" href="<?= $url() ?>"><span class="brand-icon" aria-hidden="true">O</span><?= $esc($store) ?></a>
            <h1>Masuk ke POS</h1>
            <?php if (isset($error)): ?><div class="notice error" role="alert"><?= $esc($error) ?></div><?php endif; ?>
            <form class="stack" method="post" action="<?= $url('pos/login') ?>">
                <?= $token ?>
                <label>Nama pengguna<input class="form-control" name="username" autocomplete="username" maxlength="60" required autofocus></label>
                <label>Kata sandi<input class="form-control" type="password" name="password" autocomplete="current-password" required></label>
                <button class="btn primary" type="submit">Masuk</button>
            </form>
        </section>
    </main>
<?php else: ?>
    <a class="skip" href="#main">Lewati ke konten</a>
    <aside class="sidebar no-print">
        <a class="brand" href="<?= $url() ?>"><span class="brand-icon" aria-hidden="true">O</span><span><?= $esc($store) ?><small>Point of sale</small></span></a>
        <nav class="retail-nav" aria-label="Navigasi POS">
            <?php foreach ($posNav as $group => $items): ?>
                <?php if ($group === 'Inventori' && $actor['role'] !== 'admin') continue; ?>
                <div class="retail-nav-group">
                    <p class="nav-label"><?= $esc($group) ?></p>
                    <ul class="nav flex-column">
                        <?php foreach ($items as [$nav, $route, $fragment, $label, $icon]): ?>
                            <?php $current = $nav === $page && $fragment === ''; ?>
                            <li><a class="nav-link" href="<?= $url($route).$fragment ?>"<?= $current ? ' aria-current="page"' : '' ?>><i class="fa-solid fa-<?= $icon ?>" aria-hidden="true"></i><?= $esc($label) ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </nav>
        <footer class="profile">
            <strong><?= $esc($actor['name']) ?></strong>
            <small><?= $actor['role'] === 'admin' ? 'Administrator' : 'Kasir' ?></small>
            <form method="post" action="<?= $url('pos/logout') ?>"><?= $token ?><button class="quiet" type="submit"><i class="fa-solid fa-arrow-right-from-bracket" aria-hidden="true"></i> Keluar</button></form>
        </footer>
    </aside>
    <main class="workspace" id="main" tabindex="-1">
        <header class="topbar no-print">
            <span><?= $esc($pages[$page]) ?></span>
            <a class="shift-status <?= $shift ? 'shift-open' : 'shift-closed' ?>" href="<?= $url('pos/shifts') ?>"><span class="dot" aria-hidden="true"></span><?= $shift ? 'Shift #'.$esc($shift['id']).' aktif' : 'Shift belum dibuka' ?></a>
        </header>
        <div class="content">
            <?php if ($notice): ?><div class="notice <?= $esc($notice[0]) ?> no-print" role="<?= $notice[0] === 'error' ? 'alert' : 'status' ?>"><?= $esc($notice[1]) ?></div><?php endif; ?>
            <?php require __DIR__.'/pages/'.$page.'.php'; ?>
        </div>
    </main>
<?php endif; ?>
</body>
</html>
