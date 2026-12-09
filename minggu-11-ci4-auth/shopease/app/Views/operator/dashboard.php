<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Dashboard operator<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php /** @var array $user */ ?>
<section class="page-head">
    <div class="container">
        <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= url_to('home') ?>">Beranda</a></li><li class="breadcrumb-item active" aria-current="page">Operator</li></ol></nav>
        <h1>Dashboard operator</h1>
    </div>
</section>
<section class="container section pt-0">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="form-card">
                <h2 class="h5 mb-3">Antrean pesanan</h2>
                <div class="empty-state"><i class="bi bi-inbox" aria-hidden="true"></i><p class="mb-0">Belum ada pesanan. Antrean pesanan tersedia setelah praktikum checkout.</p></div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="info-card">
                <h2 class="h5">Info akun</h2>
                <dl class="row mb-0 summary-list">
                    <dt class="col-5">Nama</dt><dd class="col-7"><?= esc($user['name']) ?></dd>
                    <dt class="col-5">Email</dt><dd class="col-7"><?= esc($user['email']) ?></dd>
                    <dt class="col-5">Role</dt><dd class="col-7"><span class="badge role-badge role-<?= esc($user['role'], 'attr') ?>"><?= esc(role_label($user['role'])) ?></span></dd>
                </dl>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
