<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>403 Akses Ditolak | Kios Komponen</title>
<link rel="stylesheet" href="<?= base_url('assets/bs5/bootstrap.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/toko.css') ?>"></head>
<body><div class="container text-center py-5" style="max-width:520px;padding-top:12vh!important">
    <div class="display-1 fw-bold text-brand">403</div>
    <h1 class="h4">Akses ditolak</h1>
    <p class="text-muted">Akun Anda<?= !empty($user) ? ' (' . html_escape($user['role']) . ')' : '' ?> tidak diizinkan membuka halaman ini.</p>
    <a href="<?= site_url() ?>" class="btn btn-brand">Kembali ke toko</a>
</div></body></html>
