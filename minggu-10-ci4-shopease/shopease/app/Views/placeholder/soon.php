<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Segera hadir<?= $this->endSection() ?>

<?= $this->section('content') ?>
<section class="container section">
    <div class="empty-state soon">
        <i class="bi bi-hourglass-split" aria-hidden="true"></i>
        <span class="hero-label">Segera hadir</span>
        <h1 class="h2"><?= esc($judul) ?></h1>
        <p><?= esc($isi) ?></p>
        <a class="btn btn-brand" href="<?= url_to('home') ?>">Kembali ke beranda</a>
    </div>
</section>
<?= $this->endSection() ?>
