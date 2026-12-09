<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>403 Akses Ditolak</title>
    <link rel="stylesheet" href="<?= base_url('assets/bs5/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/fa/css/fontawesome.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/public.css') ?>">
</head>
<body class="term">
<main class="container d-flex align-items-center justify-content-center py-5">
    <div class="text-center" style="max-width:520px">
        <p class="term-line"><span class="prompt">$</span> cat /admin/users</p>
        <div class="display-1 fw-bold text-accent">403</div>
        <h1 class="h4 mb-3">Akses ditolak</h1>
        <p class="text-muted-term">Role Anda<?= !empty($user) ? ' (<strong>' . html_escape($user['role']) . '</strong>)' : '' ?> tidak diizinkan membuka halaman ini.</p>
        <a href="<?= site_url('admin') ?>" class="btn btn-term">Kembali ke dashboard</a>
    </div>
</main>
</body>
</html>
