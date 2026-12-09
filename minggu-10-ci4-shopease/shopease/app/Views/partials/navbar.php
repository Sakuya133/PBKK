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

                <div class="nav-actions d-flex align-items-center gap-2 ms-lg-auto mt-3 mt-lg-0">
                    <a class="nav-icon d-none d-lg-inline-flex" href="<?= url_to('akun.cart') ?>" aria-label="Keranjang belanja"><i class="bi bi-bag" aria-hidden="true"></i></a>
                    <a class="btn btn-outline-brand" href="<?= url_to('akun.login') ?>">Masuk</a>
                    <a class="btn btn-coral" href="<?= url_to('akun.register') ?>">Daftar</a>
                </div>
            </div>
        </div>
    </nav>
</header>
