<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Akun saya<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php /** @var array $user */ ?>
<?= view('account/_tabs', ['aktif' => 'ringkasan']) ?>
<section class="container section pt-0">
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="form-card">
                <h2 class="h5 mb-3">Ringkasan akun</h2>
                <dl class="row mb-0 summary-list">
                    <dt class="col-sm-4">Nama</dt><dd class="col-sm-8"><?= esc($user['name']) ?></dd>
                    <dt class="col-sm-4">Email</dt><dd class="col-sm-8"><?= esc($user['email']) ?></dd>
                    <dt class="col-sm-4">Role</dt><dd class="col-sm-8"><span class="badge role-badge role-<?= esc($user['role'], 'attr') ?>"><?= esc(role_label($user['role'])) ?></span></dd>
                    <dt class="col-sm-4">Telepon</dt><dd class="col-sm-8"><?= esc($user['phone'] ?: 'Belum diisi') ?></dd>
                    <dt class="col-sm-4">Alamat</dt><dd class="col-sm-8"><?= esc($user['address'] ?: 'Belum diisi') ?></dd>
                    <dt class="col-sm-4">Bergabung</dt><dd class="col-sm-8"><?= esc(tgl_id($user['created_at'])) ?></dd>
                </dl>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="info-card mb-3">
                <h2 class="h5">Kelola akun</h2>
                <a class="btn btn-outline-brand me-2 mb-2" href="<?= url_to('akun.profile') ?>">Edit profil</a>
                <a class="btn btn-outline-brand mb-2" href="<?= url_to('akun.password') ?>">Ubah password</a>
            </div>
            <div class="info-card">
                <h2 class="h5">Pesanan</h2>
                <p class="text-muted mb-0">Riwayat pesanan dan keranjang tersedia di praktikum berikutnya.</p>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
