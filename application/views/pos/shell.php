<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$esc=static function($v){ return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8'); };
$money=static function($v){ $n=(int)$v; return ($n<0?'−':'').'Rp'.number_format(abs($n),0,',','.'); };
$methodName=['cash'=>'Tunai','qris'=>'QRIS','card'=>'Kartu','transfer'=>'Transfer'];
$url=static function($route='pos') use ($esc){ return $esc(site_url($route)); };
$token='<input type="hidden" name="csrf" value="'.$esc($csrf).'">';
$pages=['cashier'=>'Kasir','products'=>'Produk & stok','shifts'=>'Shift kasir','reports'=>'Laporan','receipt'=>'Struk penjualan','login'=>'Masuk'];
$posNav=['cashier'=>['pos','01'],'products'=>['pos/products','02'],'shifts'=>['pos/shifts','03'],'reports'=>['pos/reports','04']];
?>
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#141e1a"><title><?= $esc($pages[$page].' · '.$store) ?></title><link rel="stylesheet" href="<?= $esc(base_url('assets/pos.css')) ?>"><script src="<?= $esc(base_url('assets/pos.js')) ?>" defer></script></head>
<body class="<?= $actor?'app-shell':'login-page' ?>">
<?php if (!$actor): ?>
<main class="login-wrap"><section class="login-hero"><a class="brand" href="<?= $url() ?>"><span class="brand-icon">O</span><span><?= $esc($store) ?><small>POINT OF SALE</small></span></a><div><p class="eyebrow">RETAIL WORKSPACE / 01</p><h1>Kasir siap.<br><em>Toko jalan.</em></h1><p>Satu ruang untuk penjualan, inventori, dan rekonsiliasi kas harian.</p></div><small>OLSHOP STUDIO • LOCAL WORKSPACE</small></section><section class="login-card"><p class="eyebrow">AKSES KARYAWAN</p><h2>Masuk ke POS</h2><p class="muted">Gunakan akun yang dibuat untuk toko ini.</p><?php if (isset($error)): ?><div class="notice error" role="alert"><?= $esc($error) ?></div><?php endif; ?><form class="stack" method="post" action="<?= $url('pos/login') ?>"><?= $token ?><label>Username<input name="username" autocomplete="username" maxlength="60" required autofocus></label><label>Password<input type="password" name="password" autocomplete="current-password" required></label><button class="primary">Masuk <span aria-hidden="true">→</span></button></form></section></main>
<?php else: ?>
<a class="skip" href="#main">Lewati ke konten</a><aside class="sidebar no-print"><a class="brand" href="<?= $url() ?>"><span class="brand-icon">O</span><span><?= $esc($store) ?><small>POINT OF SALE</small></span></a><p class="nav-label">WORKSPACE</p><nav aria-label="Navigasi POS"><?php foreach ($posNav as $nav=>[$route,$num]): if ($nav==='products' && $actor['role']!=='admin') continue; ?><a href="<?= $url($route) ?>"<?= $nav===$page?' aria-current="page"':'' ?>><span class="nav-num"><?= $num ?></span><?= $esc($pages[$nav]) ?></a><?php endforeach; ?></nav><div class="profile"><strong><?= $esc($actor['name']) ?></strong><small><?= $actor['role']==='admin'?'Administrator':'Kasir' ?></small><form method="post" action="<?= $url('pos/logout') ?>"><?= $token ?><button class="quiet">Keluar ↗</button></form></div></aside>
<main class="workspace" id="main"><header class="topbar no-print"><span>Operasional <span class="crumb">/</span> <?= $esc($pages[$page]) ?></span><a class="pill <?= $shift?'good':'warn' ?>" href="<?= $url('pos/shifts') ?>"><span class="dot"></span><?= $shift?'Shift #'.$esc($shift['id']).' aktif':'Shift belum dibuka' ?></a></header><div class="content">
<?php if ($notice): ?><div class="notice <?= $esc($notice[0]) ?> no-print" role="<?= $notice[0]==='error'?'alert':'status' ?>"><?= $esc($notice[1]) ?></div><?php endif; ?>
<?php require __DIR__.'/pages/'.$page.'.php'; ?></div></main>
<?php endif; ?></body></html>
