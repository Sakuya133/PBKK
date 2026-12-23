<?php
/**
 * Layout utama. Halaman mengisi section: title, content, dan (opsional) scripts.
 * Cara pakai di halaman:  <?= $this->extend('layouts/main') ?>
 */
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $this->renderSection('title') ?> | ShopEase</title>
    <meta name="description" content="ShopEase, toko online dengan pilihan elektronik, fashion, rumah dan dapur, olahraga, serta aksesoris.">
    <link rel="icon" type="image/svg+xml" href="<?= asset_url('img/logo.svg') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= asset_url('css/shopease.css') ?>">
</head>
<body>
<a class="skip-link" href="#konten">Lompat ke konten</a>

<?= $this->include('partials/navbar') ?>

<main id="konten">
    <?php if (session()->getFlashdata('success')): ?>
        <div class="container pt-3"><div class="alert alert-success d-flex align-items-center mb-0" role="status">
            <i class="bi bi-check-circle-fill me-2" aria-hidden="true"></i><?= esc(session()->getFlashdata('success')) ?>
        </div></div>
    <?php endif ?>
    <?php if (session()->getFlashdata('error')): ?>
        <div class="container pt-3"><div class="alert alert-danger d-flex align-items-center mb-0" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i><?= esc(session()->getFlashdata('error')) ?>
        </div></div>
    <?php endif ?>

    <?= $this->renderSection('content') ?>
</main>

<?= $this->include('partials/footer') ?>

<script src="<?= asset_url('js/bootstrap.bundle.min.js') ?>"></script>
<script>
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(function (el) { new bootstrap.Tooltip(el); });
</script>
<?= $this->renderSection('scripts') ?>
</body>
</html>
