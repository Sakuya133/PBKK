<div class="row justify-content-center"><div class="col-md-5 col-lg-4">
    <div class="card"><div class="card-body p-4">
        <h1 class="h4 mb-3">Masuk</h1>
        <?= form_open('login', array('novalidate' => 'novalidate')) ?>
            <div class="mb-3"><label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control <?= form_error('email') ? 'is-invalid' : '' ?>" value="<?= set_value('email') ?>" autocomplete="username">
                <div class="invalid-feedback"><?= strip_tags(form_error('email')) ?></div></div>
            <div class="mb-3"><label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control <?= form_error('password') ? 'is-invalid' : '' ?>" autocomplete="current-password">
                <div class="invalid-feedback"><?= strip_tags(form_error('password')) ?></div></div>
            <button class="btn btn-brand w-100" type="submit" id="btn-login">Masuk</button>
        <?= form_close() ?>
        <p class="small text-center mt-3 mb-0">Belum punya akun? <a href="<?= site_url('register') ?>">Daftar</a></p>
    </div></div>
</div></div>
