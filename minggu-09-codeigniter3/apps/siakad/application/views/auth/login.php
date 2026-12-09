<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login | SIAKAD</title>
<link rel="stylesheet" href="<?= base_url('assets/sbadmin/css/fontawesome.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/sbadmin/css/sb-admin-2.min.css') ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/admin-theme.css') ?>"></head>
<body class="bg-gradient-primary">
<div class="container"><div class="row justify-content-center"><div class="col-xl-5 col-lg-6 col-md-9">
    <div class="card o-hidden border-0 shadow-lg my-5"><div class="card-body p-0"><div class="p-5">
        <div class="text-center">
            <div class="login-logo mb-3"><i class="fas fa-graduation-cap"></i></div>
            <h1 class="h4 text-gray-900 mb-1">SIAKAD</h1>
            <p class="text-gray-600 mb-4">Sistem Informasi Akademik</p>
        </div>
        <?php $this->load->view('partials/flash', array('bs4' => TRUE)); ?>
        <?= form_open('login', array('class' => 'user', 'novalidate' => 'novalidate')) ?>
            <div class="form-group">
                <input type="text" class="form-control form-control-user <?= form_error('username') ? 'is-invalid' : '' ?>" id="username" name="username" placeholder="Username (NRP, NIDN, atau admin)" value="<?= set_value('username') ?>" autocomplete="username" autofocus aria-label="Username">
                <div class="invalid-feedback pl-3"><?= strip_tags(form_error('username')) ?></div>
            </div>
            <div class="form-group">
                <input type="password" class="form-control form-control-user <?= form_error('password') ? 'is-invalid' : '' ?>" id="password" name="password" placeholder="Password" autocomplete="current-password" aria-label="Password">
                <div class="invalid-feedback pl-3"><?= strip_tags(form_error('password')) ?></div>
            </div>
            <button type="submit" class="btn btn-primary btn-user btn-block" id="btn-login">Masuk</button>
        <?= form_close() ?>
    </div></div></div>
</div></div></div>
</body></html>
