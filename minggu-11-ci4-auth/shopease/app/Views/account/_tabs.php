<?php /** @var string $aktif */ $u = current_user(); ?>
<section class="page-head">
    <div class="container">
        <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= url_to('home') ?>">Beranda</a></li><li class="breadcrumb-item active" aria-current="page">Akun</li></ol></nav>
        <h1>Akun saya</h1>
        <ul class="nav nav-pills account-tabs mt-3">
            <?php if ($u['role'] === 'customer'): ?>
                <li class="nav-item"><a class="nav-link <?= $aktif === 'ringkasan' ? 'active' : '' ?>" href="<?= url_to('akun.home') ?>">Ringkasan</a></li>
            <?php endif ?>
            <li class="nav-item"><a class="nav-link <?= $aktif === 'profil' ? 'active' : '' ?>" href="<?= url_to('akun.profile') ?>">Profil</a></li>
            <li class="nav-item"><a class="nav-link <?= $aktif === 'password' ? 'active' : '' ?>" href="<?= url_to('akun.password') ?>">Ubah password</a></li>
        </ul>
    </div>
</section>
