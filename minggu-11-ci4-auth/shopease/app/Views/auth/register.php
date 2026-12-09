<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Daftar<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
/** @var array<string,string> $errors */
$cls = static fn (string $n): string => isset($errors[$n]) ? 'is-invalid' : '';
?>
<section class="container auth-wrap">
    <div class="auth-card form-card">
        <h1 class="h3 mb-1">Buat akun ShopEase</h1>
        <p class="text-muted mb-4">Sudah punya akun? <a href="<?= url_to('login') ?>">Masuk</a></p>

        <form action="<?= url_to('register.store') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="name">Nama lengkap</label>
                <input class="form-control <?= $cls('name') ?>" id="name" name="name" type="text" value="<?= esc(old('name')) ?>" maxlength="100" autocomplete="name" required aria-describedby="e-name">
                <div class="invalid-feedback" id="e-name"><?= esc($errors['name'] ?? '') ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control <?= $cls('email') ?>" id="email" name="email" type="email" value="<?= esc(old('email')) ?>" maxlength="100" autocomplete="email" required aria-describedby="e-email">
                <div class="invalid-feedback" id="e-email"><?= esc($errors['email'] ?? '') ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password</label>
                <input class="form-control <?= $cls('password') ?>" id="password" name="password" type="password" autocomplete="new-password" required aria-describedby="e-password h-password">
                <div class="form-text" id="h-password">Minimal 8 karakter.</div>
                <div class="invalid-feedback" id="e-password"><?= esc($errors['password'] ?? '') ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password_confirm">Konfirmasi password</label>
                <input class="form-control <?= $cls('password_confirm') ?>" id="password_confirm" name="password_confirm" type="password" autocomplete="new-password" required aria-describedby="e-password_confirm">
                <div class="invalid-feedback" id="e-password_confirm"><?= esc($errors['password_confirm'] ?? '') ?></div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="phone">Telepon <span class="text-muted fw-normal">(opsional)</span></label>
                <input class="form-control <?= $cls('phone') ?>" id="phone" name="phone" type="tel" value="<?= esc(old('phone')) ?>" maxlength="20" autocomplete="tel" placeholder="081234567890" aria-describedby="e-phone">
                <div class="invalid-feedback" id="e-phone"><?= esc($errors['phone'] ?? '') ?></div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="address">Alamat <span class="text-muted fw-normal">(opsional)</span></label>
                <textarea class="form-control <?= $cls('address') ?>" id="address" name="address" rows="2" maxlength="500" autocomplete="street-address" aria-describedby="e-address"><?= esc(old('address')) ?></textarea>
                <div class="invalid-feedback" id="e-address"><?= esc($errors['address'] ?? '') ?></div>
            </div>
            <button class="btn btn-brand btn-lg w-100" type="submit">Daftar</button>
        </form>
    </div>
</section>
<?= $this->endSection() ?>
