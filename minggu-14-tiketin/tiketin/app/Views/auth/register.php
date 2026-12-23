<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Daftar<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="auth-wrap">
        <div class="panel-card">
            <h1 class="h3 mb-1">Daftar Akun</h1>
            <p class="text-muted">Akun baru otomatis berperan sebagai pelanggan.</p>
            <form action="<?= site_url('auth/register') ?>" method="post" novalidate>
                <?= csrf_field() ?>
                <div class="mb-3">
                    <label class="form-label" for="name">Nama lengkap</label>
                    <input class="form-control" id="name" name="name" value="<?= esc(old('name'), 'attr') ?>" required autocomplete="name">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="email">Email</label>
                    <input class="form-control" type="email" id="email" name="email" value="<?= esc(old('email'), 'attr') ?>" required autocomplete="email">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="phone">Nomor telepon (opsional)</label>
                    <input class="form-control" id="phone" name="phone" value="<?= esc(old('phone'), 'attr') ?>" autocomplete="tel">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password">Password</label>
                    <input class="form-control" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                    <div class="form-text">Minimal 8 karakter.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="password_confirm">Ulangi password</label>
                    <input class="form-control" type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password">
                </div>
                <button class="btn btn-marun w-100" type="submit">Buat Akun</button>
            </form>
            <p class="text-center mt-3 mb-0 small">Sudah punya akun? <a href="<?= site_url('login') ?>">Masuk</a></p>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
