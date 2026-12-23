<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Akses Ditolak<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container section">
    <div class="empty-state">
        <i class="bi bi-shield-lock" aria-hidden="true"></i>
        <h1 class="mt-2">403 &middot; Akses ditolak</h1>
        <p>Peran kamu (<?= esc(ucfirst(peran())) ?>) tidak boleh membuka halaman ini.</p>
        <a class="btn btn-marun" href="<?= esc(halaman_awal(peran()), 'attr') ?>">Kembali ke halaman utama</a>
    </div>
</div>
<?= $this->endSection() ?>
