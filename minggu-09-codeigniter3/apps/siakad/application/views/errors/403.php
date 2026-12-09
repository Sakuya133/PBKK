<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>403 Akses Ditolak | SIAKAD</title>
<link rel="stylesheet" href="<?= base_url('assets/sbadmin/css/fontawesome.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/sbadmin/css/sb-admin-2.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/admin-theme.css') ?>"></head>
<body><div class="container text-center" style="padding-top:12vh;max-width:560px">
    <div class="kode-galat mx-auto" style="font-size:7rem;line-height:1;font-weight:700;color:#0b3a82">403</div>
    <p class="lead text-gray-800 mb-3">Akses ditolak</p>
    <p class="text-gray-500 mb-4">Role Anda<?= !empty($user) ? ' (<strong>' . html_escape($user['role']) . '</strong>)' : '' ?> tidak diizinkan membuka halaman ini.</p>
    <a href="<?= site_url() ?>" class="btn btn-primary">Kembali ke dashboard</a>
</div></body></html>
