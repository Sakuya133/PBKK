<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login | Biodata</title>
    <link rel="stylesheet" href="<?= base_url('assets/bs5/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/fa/css/fontawesome.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/public.css') ?>">
</head>
<body class="term">
<main class="container d-flex align-items-center justify-content-center py-5">
    <div style="width:100%;max-width:420px">
        <p class="term-line"><span class="prompt">$</span> ssh admin@biodata</p>
        <div class="card term-card"><div class="card-body p-4">
            <h1 class="h4 mb-4"><i class="fas fa-lock me-2 text-accent"></i>Masuk ke panel admin</h1>
            <?php $this->load->view('partials/flash'); ?>
            <?= form_open('login', array('novalidate' => 'novalidate')) ?>
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input type="text" id="username" name="username" class="form-control term-input <?= form_error('username') ? 'is-invalid' : '' ?>" value="<?= set_value('username') ?>" autocomplete="username" autofocus>
                    <div class="invalid-feedback"><?= strip_tags(form_error('username')) ?></div>
                </div>
                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <input type="password" id="password" name="password" class="form-control term-input <?= form_error('password') ? 'is-invalid' : '' ?>" autocomplete="current-password">
                    <div class="invalid-feedback"><?= strip_tags(form_error('password')) ?></div>
                </div>
                <button type="submit" class="btn btn-term w-100" id="btn-login">Login</button>
            <?= form_close() ?>
        </div></div>
        <p class="text-center mt-3"><a href="<?= site_url() ?>" class="text-muted-term">&larr; kembali ke beranda</a></p>
    </div>
</main>
</body>
</html>
