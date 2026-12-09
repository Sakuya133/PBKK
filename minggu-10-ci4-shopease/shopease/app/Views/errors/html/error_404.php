<?php
helper('url');
$pesan = 'Halaman yang Anda cari tidak ada atau sudah dipindahkan.';
$aset  = static fn (string $p): string => base_url('assets/' . $p);
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>404 | ShopEase</title>
    <link rel="icon" type="image/svg+xml" href="<?= $aset('img/logo.svg') ?>">
    <link rel="stylesheet" href="<?= $aset('css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= $aset('css/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= $aset('css/shopease.css') ?>">
</head>
<body class="page-404">
<header class="site-header"><nav class="navbar"><div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2" href="<?= site_url('/') ?>"><img src="<?= $aset('img/logo.svg') ?>" width="36" height="36" alt=""><span>Shop<span class="brand-accent">Ease</span></span></a>
    <a class="btn btn-outline-brand" href="<?= site_url('katalog') ?>">Katalog</a>
</div></nav></header>
<main class="container">
    <div class="notfound">
        <div class="notfound-code" aria-hidden="true">404</div>
        <h1 class="h2">Halaman tidak ditemukan</h1>
        <p class="lead"><?= esc($pesan) ?></p>
        <div class="d-flex gap-2 justify-content-center flex-wrap">
            <a class="btn btn-brand btn-lg" href="<?= site_url('/') ?>"><i class="bi bi-house me-2" aria-hidden="true"></i>Kembali ke beranda</a>
            <a class="btn btn-outline-brand btn-lg" href="<?= site_url('katalog') ?>">Lihat katalog</a>
        </div>
    </div>
</main>
</body>
</html>
