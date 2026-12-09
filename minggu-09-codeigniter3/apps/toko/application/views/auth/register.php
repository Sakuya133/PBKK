<div class="row justify-content-center"><div class="col-md-6 col-lg-5">
    <div class="card"><div class="card-body p-4">
        <h1 class="h4 mb-3">Buat akun pelanggan</h1>
        <?= form_open('register', array('novalidate' => 'novalidate')) ?>
            <?php foreach (array(array('nama', 'Nama lengkap', 'text'), array('email', 'Email', 'email'), array('telp', 'No. telepon (opsional)', 'text')) as $f): ?>
            <div class="mb-3"><label class="form-label" for="<?= $f[0] ?>"><?= $f[1] ?></label>
                <input type="<?= $f[2] ?>" id="<?= $f[0] ?>" name="<?= $f[0] ?>" class="form-control <?= form_error($f[0]) ? 'is-invalid' : '' ?>" value="<?= set_value($f[0]) ?>">
                <div class="invalid-feedback"><?= strip_tags(form_error($f[0])) ?></div></div>
            <?php endforeach; ?>
            <div class="row"><div class="col-md-6 mb-3"><label class="form-label" for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control <?= form_error('password') ? 'is-invalid' : '' ?>" autocomplete="new-password">
                <div class="invalid-feedback"><?= strip_tags(form_error('password')) ?></div></div>
            <div class="col-md-6 mb-3"><label class="form-label" for="password2">Ulangi password</label>
                <input type="password" id="password2" name="password2" class="form-control <?= form_error('password2') ? 'is-invalid' : '' ?>" autocomplete="new-password">
                <div class="invalid-feedback"><?= strip_tags(form_error('password2')) ?></div></div></div>
            <button class="btn btn-brand w-100" type="submit" id="btn-daftar">Daftar</button>
        <?= form_close() ?>
    </div></div>
</div></div>
