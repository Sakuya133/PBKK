<header class="site-header sticky-top">
    <div class="topbar text-center small">
        <div class="container">Gratis ongkir untuk pembelian di atas Rp 300.000 &middot; Pembayaran aman &middot; Garansi 7 hari</div>
    </div>
    <nav class="navbar navbar-expand-lg" aria-label="Navigasi utama">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2" href="<?= url_to('home') ?>">
                <img src="<?= asset_url('img/logo.svg') ?>" width="36" height="36" alt="">
                <span>Shop<span class="brand-accent">Ease</span></span>
            </a>
            <a class="nav-icon d-lg-none ms-auto me-2" href="<?= url_to('akun.cart') ?>" aria-label="Keranjang belanja"><i class="bi bi-bag" aria-hidden="true"></i></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Buka menu">
                <span class="navbar-toggler-icon"></span>
            </button>

            <div class="collapse navbar-collapse" id="mainNav">
                <form class="nav-search my-3 my-lg-0 mx-lg-4" role="search" action="<?= url_to('catalog') ?>" method="get">
                    <label for="cari" class="visually-hidden">Cari produk</label>
                    <div class="input-group">
                        <input id="cari" class="form-control" type="search" name="q" maxlength="60" placeholder="Cari produk" value="<?= esc((string) service('request')->getGet('q')) ?>">
                        <button class="btn btn-brand" type="submit" aria-label="Cari"><i class="bi bi-search" aria-hidden="true"></i></button>
                    </div>
                </form>

                <ul class="navbar-nav mb-2 mb-lg-0">
                    <li class="nav-item"><a class="nav-link <?= menu_active('') ?>" href="<?= url_to('home') ?>">Beranda</a></li>
                    <li class="nav-item"><a class="nav-link <?= menu_active('katalog') ?>" href="<?= url_to('catalog') ?>">Katalog</a></li>
                    <?= view_cell('App\Cells\CategoryMenu::render', ['variant' => 'nav'], 300) ?>
                    <li class="nav-item"><a class="nav-link <?= menu_active('about') ?>" href="<?= url_to('about') ?>">Tentang</a></li>
                    <li class="nav-item"><a class="nav-link <?= menu_active('contact') ?>" href="<?= url_to('contact') ?>">Kontak</a></li>
                </ul>

                <div class="nav-actions d-flex flex-wrap flex-lg-nowrap align-items-center gap-2 ms-lg-auto mt-3 mt-lg-0">
                    <a class="nav-icon d-none d-lg-inline-flex" href="<?= url_to('akun.cart') ?>" aria-label="Keranjang belanja"><i class="bi bi-bag" aria-hidden="true"></i></a>
                    <?php $u = current_user(); ?>
                    <?php if ($u === null): ?>
                        <a class="btn btn-outline-brand" href="<?= url_to('login') ?>">Masuk</a>
                        <a class="btn btn-coral" href="<?= url_to('register') ?>">Daftar</a>
                    <?php else: ?>
                        <div class="dropdown user-menu w-100 w-lg-auto">
                            <button class="btn btn-outline-brand dropdown-toggle d-flex align-items-center gap-2" type="button" data-bs-toggle="dropdown" aria-expanded="false" id="menuUser">
                                <i class="bi bi-person-circle" aria-hidden="true"></i>
                                <span class="user-name"><?= esc(explode(' ', trim($u['name']))[0]) ?></span>
                                <span class="badge role-badge role-<?= esc($u['role'], 'attr') ?>"><?= esc(role_label($u['role'])) ?></span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-lg-end" aria-labelledby="menuUser">
                                <li class="px-3 py-2 dropdown-who"><strong class="d-block text-truncate"><?= esc($u['name']) ?></strong><span class="small text-muted d-block text-truncate"><?= esc($u['email']) ?></span></li>
                                <li><hr class="dropdown-divider"></li>
                                <li><a class="dropdown-item" href="<?= url_to('akun.profile') ?>"><i class="bi bi-person me-2" aria-hidden="true"></i>Profil</a></li>
                                <li><a class="dropdown-item" href="<?= url_to('akun.password') ?>"><i class="bi bi-key me-2" aria-hidden="true"></i>Ubah Password</a></li>
                                <?php if ($u['role'] === 'admin'): ?>
                                    <li><a class="dropdown-item" href="<?= url_to('admin.home') ?>"><i class="bi bi-speedometer2 me-2" aria-hidden="true"></i>Dashboard Admin</a></li>
                                <?php elseif ($u['role'] === 'operator'): ?>
                                    <li><a class="dropdown-item" href="<?= url_to('operator.home') ?>"><i class="bi bi-speedometer2 me-2" aria-hidden="true"></i>Dashboard Operator</a></li>
                                <?php else: ?>
                                    <li><a class="dropdown-item" href="<?= url_to('akun.home') ?>"><i class="bi bi-speedometer2 me-2" aria-hidden="true"></i>Dashboard Akun</a></li>
                                <?php endif ?>
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form action="<?= url_to('logout') ?>" method="post" class="m-0">
                                        <?= csrf_field() ?>
                                        <button class="dropdown-item" type="submit"><i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i>Keluar</button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    <?php endif ?>
                </div>
            </div>
        </div>
    </nav>
</header>
