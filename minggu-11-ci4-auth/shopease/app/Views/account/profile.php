<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Profil<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
/** @var array $user @var array<string,string> $errors */
$cls = static fn (string $n): string => isset($errors[$n]) ? 'is-invalid' : '';
?>
<?= view('account/_tabs', ['aktif' => 'profil']) ?>
<section class="container section pt-0">
    <form class="form-card narrow" action="<?= url_to('akun.profile.update') ?>" method="post" novalidate>
        <?= csrf_field() ?>
        <h2 class="h5 mb-4">Edit profil</h2>
        <div class="mb-3">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" id="email" type="email" value="<?= esc($user['email'], 'attr') ?>" disabled aria-describedby="h-email">
            <div class="form-text" id="h-email">Email tidak dapat diubah.</div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="name">Nama lengkap</label>
            <input class="form-control <?= $cls('name') ?>" id="name" name="name" type="text" maxlength="100" value="<?= esc(old('name', $user['name']), 'attr') ?>" required aria-describedby="e-name">
            <div class="invalid-feedback" id="e-name"><?= esc($errors['name'] ?? '') ?></div>
        </div>
        <div class="mb-3">
            <label class="form-label" for="phone">Telepon</label>
            <input class="form-control <?= $cls('phone') ?>" id="phone" name="phone" type="tel" maxlength="20" value="<?= esc(old('phone', $user['phone'] ?? ''), 'attr') ?>" placeholder="081234567890" aria-describedby="e-phone">
            <div class="invalid-feedback" id="e-phone"><?= esc($errors['phone'] ?? '') ?></div>
        </div>
        <div class="mb-4">
            <label class="form-label" for="address">Alamat</label>
            <textarea class="form-control <?= $cls('address') ?>" id="address" name="address" rows="3" maxlength="500" aria-describedby="e-address"><?= esc(old('address', $user['address'] ?? '')) ?></textarea>
            <div class="invalid-feedback" id="e-address"><?= esc($errors['address'] ?? '') ?></div>
        </div>
        <button class="btn btn-brand" type="submit">Simpan perubahan</button>
    </form>
</section>
<?= $this->endSection() ?>
