<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= html_escape($title) ?> | <?= html_escape($profil['panggilan']) ?></title>
    <link rel="stylesheet" href="<?= base_url('assets/bs5/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/fa/css/fontawesome.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/public.css') ?>">
</head>
<body class="term">
<?php $this->load->view('partials/public_header', array('profil' => $profil)); ?>
<main class="container py-5">
    <?php $this->load->view('partials/flash'); ?>
    <?= $content ?>
</main>
<?php $this->load->view('partials/public_footer', array('profil' => $profil)); ?>
<script src="<?= base_url('assets/bs5/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
