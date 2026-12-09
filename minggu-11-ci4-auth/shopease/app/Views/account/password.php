<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Ubah password<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
/** @var array<string,string> $errors */
$cls = static fn (string $n): string => isset($errors[$n]) ? 'is-invalid' : '';
?>
<?= view('account/_tabs', ['aktif' => 'password']) ?>
<section class="container section pt-0">
    <form class="form-card narrow" action="<?= url_to('akun.password.update') ?>" method="post" novalidate>
        <?= csrf_field() ?>
        <h2 class="h5 mb-4">Ubah password</h2>
        <div class="mb-3">
            <label class="form-label" for="current_password">Password lama</label>
            <input class="form-control <?= $cls('current_password') ?>" id="current_password" name="current_password" type="password" autocomplete="current-password" required aria-describedby="e-current_password">
            <div class="invalid-feedback" id="e-current_password"><?= esc($errors['current_password'] ?? '') ?></div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="new_password">Password baru</label>
            <input class="form-control <?= $cls('new_password') ?>" id="new_password" name="new_password" type="password" autocomplete="new-password" required aria-describedby="e-new_password h-new">
            <div class="form-text" id="h-new">Minimal 8 karakter, mengandung huruf dan angka, dan bukan password umum.</div>
            <div class="invalid-feedback" id="e-new_password"><?= esc($errors['new_password'] ?? '') ?></div>
        </div>
        <div class="mb-4">
            <label class="form-label" for="new_password_confirm">Konfirmasi password baru</label>
            <input class="form-control <?= $cls('new_password_confirm') ?>" id="new_password_confirm" name="new_password_confirm" type="password" autocomplete="new-password" required aria-describedby="e-new_password_confirm">
            <div class="invalid-feedback" id="e-new_password_confirm"><?= esc($errors['new_password_confirm'] ?? '') ?></div>
        </div>
        <button class="btn btn-brand" type="submit">Ubah password</button>
    </form>
</section>
<?= $this->endSection() ?>
