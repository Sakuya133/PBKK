<?php $seg = $this->uri->segment(1); ?>
<nav class="navbar navbar-expand-md term-nav sticky-top">
    <div class="container">
        <a class="navbar-brand" href="<?= site_url() ?>"><span class="prompt">~/</span><?= html_escape(strtolower($profil['panggilan'])) ?><span class="cursor">_</span></a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#nav" aria-label="Menu">
            <i class="fas fa-bars"></i>
        </button>
        <div class="collapse navbar-collapse" id="nav">
            <ul class="navbar-nav ms-auto align-items-md-center gap-md-1">
                <li class="nav-item"><a class="nav-link <?= $seg === '' ? 'active' : '' ?>" href="<?= site_url() ?>">beranda</a></li>
                <li class="nav-item"><a class="nav-link <?= $seg === 'tentang' ? 'active' : '' ?>" href="<?= site_url('tentang') ?>">tentang</a></li>
                <li class="nav-item"><a class="nav-link <?= $seg === 'minat' ? 'active' : '' ?>" href="<?= site_url('minat/keamanan-siber') ?>">minat</a></li>
                <li class="nav-item"><a class="nav-link <?= $seg === 'kontak' ? 'active' : '' ?>" href="<?= site_url('kontak') ?>">kontak</a></li>
                <li class="nav-item ms-md-2"><a class="btn btn-sm btn-term" href="<?= site_url('login') ?>"><i class="fas fa-terminal me-1"></i>login</a></li>
            </ul>
        </div>
    </div>
</nav>
