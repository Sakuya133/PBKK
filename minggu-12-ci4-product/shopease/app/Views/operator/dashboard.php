<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Dashboard operator<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php /** @var array $user @var array $produk @var int $kategori */ ?>
<?= view('admin/_head', ['aktif' => 'dashboard', 'judul' => 'Dashboard operator']) ?>
<section class="container section pt-0">
    <div class="row g-3 mb-4" id="ringkasan-produk">
        <div class="col-6 col-lg-3"><a class="stat-card text-decoration-none" href="<?= site_url('admin/products') ?>"><span class="stat-num"><?= (int) $produk['total'] ?></span><span class="stat-label">Produk</span></a></div>
        <div class="col-6 col-lg-3"><a class="stat-card text-decoration-none" href="<?= site_url('admin/categories') ?>"><span class="stat-num"><?= (int) $kategori ?></span><span class="stat-label">Kategori</span></a></div>
        <div class="col-6 col-lg-3"><a class="stat-card text-decoration-none" href="<?= site_url('admin/products?stok=rendah') ?>"><span class="stat-num"><?= (int) $produk['rendah'] ?></span><span class="stat-label">Stok rendah</span></a></div>
        <div class="col-6 col-lg-3"><a class="stat-card text-decoration-none" href="<?= site_url('admin/products?stok=habis') ?>"><span class="stat-num"><?= (int) $produk['habis'] ?></span><span class="stat-label">Stok habis</span></a></div>
    </div>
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
