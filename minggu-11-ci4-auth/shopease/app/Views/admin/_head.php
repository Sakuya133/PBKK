<?php /** @var string $aktif @var string $judul */ ?>
<section class="page-head">
    <div class="container">
        <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= url_to('home') ?>">Beranda</a></li><li class="breadcrumb-item active" aria-current="page">Admin</li></ol></nav>
        <h1><?= esc($judul) ?></h1>
        <ul class="nav nav-pills account-tabs mt-3">
            <li class="nav-item"><a class="nav-link <?= $aktif === 'dashboard' ? 'active' : '' ?>" href="<?= url_to('admin.home') ?>">Dashboard</a></li>
            <li class="nav-item"><a class="nav-link <?= $aktif === 'users' ? 'active' : '' ?>" href="<?= url_to('admin.users') ?>">Pengguna</a></li>
            <li class="nav-item"><a class="nav-link <?= $aktif === 'logs' ? 'active' : '' ?>" href="<?= url_to('admin.logs') ?>">Log autentikasi</a></li>
        </ul>
    </div>
</section>
