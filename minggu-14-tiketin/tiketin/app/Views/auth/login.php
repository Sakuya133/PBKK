<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Masuk<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="auth-wrap">
        <div class="panel-card">
            <h1 class="h3 mb-1">Masuk</h1>
            <p class="text-muted">Masuk untuk memesan tiket atau mengelola acara.</p>
            <form action="<?= site_url('auth/login') ?>" method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="next" value="<?= esc($next ?? '', 'attr') ?>">
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" value="<?= esc(old('email'), 'attr') ?>" required autocomplete="email">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password" required autocomplete="current-password">
                </div>
                <button class="btn btn-marun w-100" type="submit">Masuk</button>
            </form>
            <p class="text-center mt-3 mb-0 small">Belum punya akun? <a href="<?= site_url('register') ?>">Daftar sebagai pelanggan</a></p>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
