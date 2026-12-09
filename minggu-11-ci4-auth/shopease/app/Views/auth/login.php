<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Masuk<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
/** @var array<string,string> $errors @var string|null $redirect_to */
$cls = static fn (string $n): string => isset($errors[$n]) ? 'is-invalid' : '';
?>
<section class="container auth-wrap">
    <div class="auth-card form-card">
        <h1 class="h3 mb-1">Masuk ke ShopEase</h1>
        <p class="text-muted mb-4">Belum punya akun? <a href="<?= url_to('register') ?>">Daftar</a></p>

        <form action="<?= url_to('login.post') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <?php if ($redirect_to): ?><input type="hidden" name="redirect_to" value="<?= esc($redirect_to, 'attr') ?>"><?php endif ?>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control <?= $cls('email') ?>" id="email" name="email" type="email" value="<?= esc(old('email')) ?>" maxlength="100" autocomplete="username" required aria-describedby="e-email">
                <div class="invalid-feedback" id="e-email"><?= esc($errors['email'] ?? '') ?></div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Password</label>
                <input class="form-control <?= $cls('password') ?>" id="password" name="password" type="password" autocomplete="current-password" required aria-describedby="e-password">
                <div class="invalid-feedback" id="e-password"><?= esc($errors['password'] ?? '') ?></div>
            </div>
            <button class="btn btn-brand btn-lg w-100" type="submit">Masuk</button>
        </form>
    </div>
</section>
<?= $this->endSection() ?>
