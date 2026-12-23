<?php
/**
 * Layout utama. Halaman mengisi section: title, content, dan (opsional) scripts.
 * Pemakaian di halaman: <?= $this->extend('layouts/main') ?>
 */
$role = peran();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->renderSection('title') ?> | TIKETIN</title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/img/logo.svg') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/tiketin.css') ?>">
</head>
<body>
<a class="skip-link" href="#konten">Lompat ke konten</a>

<nav class="navbar navbar-expand-lg navbar-tiketin">
    <div class="container">
        <a class="navbar-brand" href="<?= site_url('/') ?>"><img src="<?= base_url('assets/img/logo.svg') ?>" alt="" width="34" height="34">TIKETIN</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menuUtama" aria-controls="menuUtama" aria-expanded="false" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menuUtama">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                <li class="nav-item"><a class="nav-link <?= menu_aktif('') ?>" href="<?= site_url('/') ?>">Beranda</a></li>
                <li class="nav-item"><a class="nav-link <?= menu_aktif('events') ?>" href="<?= site_url('events') ?>">Acara</a></li>
                <?php if ($role === 'customer'): ?>
                    <li class="nav-item"><a class="nav-link <?= menu_aktif('customer/bookings') ?>" href="<?= site_url('customer/bookings') ?>">Pesanan Saya</a></li>
                    <li class="nav-item"><a class="nav-link <?= menu_aktif('customer/tickets') ?>" href="<?= site_url('customer/tickets') ?>">Tiket Saya</a></li>
                <?php endif ?>
                <?php if ($role === 'admin' || $role === 'organizer'): ?>
                    <li class="nav-item"><a class="nav-link <?= menu_aktif('admin') ?>" href="<?= site_url('admin/dashboard') ?>">Panel Pengelola</a></li>
                <?php endif ?>
                <?php if (in_array($role, ['admin', 'organizer', 'officer'], true)): ?>
                    <li class="nav-item"><a class="nav-link <?= menu_aktif('officer') ?>" href="<?= site_url('officer/checkin') ?>">Check-in</a></li>
                <?php endif ?>
            </ul>
            <ul class="navbar-nav align-items-lg-center">
                <?php if (sudah_login()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-1" aria-hidden="true"></i><?= esc(session('name')) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><span class="dropdown-item-text small text-muted">Peran: <?= esc(ucfirst($role)) ?></span></li>
                            <li><a class="dropdown-item" href="<?= site_url('profile') ?>">Profil</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form action="<?= site_url('logout') ?>" method="post" class="px-3">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-marun w-100" type="submit">Keluar</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item"><a class="nav-link <?= menu_aktif('login') ?>" href="<?= site_url('login') ?>">Masuk</a></li>
                    <li class="nav-item ms-lg-2"><a class="btn btn-emas btn-sm" href="<?= site_url('register') ?>">Daftar</a></li>
                <?php endif ?>
            </ul>
        </div>
    </div>
</nav>

<main id="konten">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="container pt-3"><div class="alert alert-success mb-0" role="status"><i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i><?= esc(session()->getFlashdata('success')) ?></div></div>
    <?php endif ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="container pt-3"><div class="alert alert-danger mb-0" role="alert"><i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i><?= esc(session()->getFlashdata('error')) ?></div></div>
    <?php endif ?>
    <?php if (session()->getFlashdata('errors')): ?>
        <div class="container pt-3"><div class="alert alert-danger mb-0" role="alert">
            <strong>Periksa kembali isian kamu:</strong>
            <ul class="mb-0">
                <?php foreach ((array) session()->getFlashdata('errors') as $pesan): ?><li><?= esc($pesan) ?></li><?php endforeach ?>
            </ul>
        </div></div>
    <?php endif ?>

    <?= $this->renderSection('content') ?>
</main>

<footer class="footer">
    <div class="container d-flex flex-wrap justify-content-between gap-2">
        <span><strong>TIKETIN</strong> &middot; Online Ticket Booking &amp; Management System</span>
        <span>PBKK Minggu 14 &middot; Proyek kelompok</span>
    </div>
</footer>

<script src="<?= base_url('assets/js/bootstrap.bundle.min.js') ?>"></script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
