<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= html_escape($title) ?> | Admin Kios Komponen</title>
    <link rel="stylesheet" href="<?= base_url('assets/bs5/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/fa/css/fontawesome.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/toko.css') ?>">
</head>
<body class="adm">
<?php $s2 = $this->uri->segment(2); ?>
<div class="adm-wrap">
    <aside class="adm-side offcanvas-md offcanvas-start" tabindex="-1" id="sidebar">
        <div class="p-3">
            <a href="<?= site_url('admin') ?>" class="brand text-decoration-none text-white"><span class="brand-mark"><i class="fas fa-microchip"></i></span>Kios <span>Admin</span></a>
        </div>
        <nav class="nav flex-column px-2">
            <a class="nav-link <?= $s2 === '' ? 'active' : '' ?>" href="<?= site_url('admin') ?>"><i class="fas fa-fw fa-chart-pie me-2"></i>Dashboard</a>
            <a class="nav-link <?= $s2 === 'produk' ? 'active' : '' ?>" href="<?= site_url('admin/produk') ?>"><i class="fas fa-fw fa-box me-2"></i>Produk</a>
            <a class="nav-link <?= $s2 === 'kategori' ? 'active' : '' ?>" href="<?= site_url('admin/kategori') ?>"><i class="fas fa-fw fa-tags me-2"></i>Kategori</a>
            <a class="nav-link <?= $s2 === 'pesanan' ? 'active' : '' ?>" href="<?= site_url('admin/pesanan') ?>"><i class="fas fa-fw fa-receipt me-2"></i>Pesanan</a>
            <a class="nav-link <?= $s2 === 'laporan' ? 'active' : '' ?>" href="<?= site_url('admin/laporan') ?>"><i class="fas fa-fw fa-file-invoice-dollar me-2"></i>Laporan</a>
            <hr class="border-secondary">
            <a class="nav-link" href="<?= site_url() ?>"><i class="fas fa-fw fa-store me-2"></i>Lihat toko</a>
        </nav>
    </aside>
    <div class="adm-main">
        <div class="adm-top d-flex align-items-center justify-content-between px-3 py-2">
            <button class="btn btn-light d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-label="Menu"><i class="fas fa-bars"></i></button>
            <span class="ms-auto small text-muted me-3"><?= html_escape($user['nama']) ?> <span class="badge bg-warning text-dark">admin</span></span>
            <?= form_open('logout', array('class' => 'd-inline')) ?><button type="submit" class="btn btn-sm btn-outline-secondary" id="btn-logout">Keluar</button><?= form_close() ?>
        </div>
        <div class="p-3 p-md-4">
            <?php $this->load->view('partials/flash'); ?>
            <?= $content ?>
        </div>
    </div>
</div>
<script src="<?= base_url('assets/bs5/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
