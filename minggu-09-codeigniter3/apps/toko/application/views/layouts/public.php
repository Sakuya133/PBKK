<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= html_escape($title) ?> | Kios Komponen</title>
    <link rel="stylesheet" href="<?= base_url('assets/bs5/bootstrap.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/fa/css/fontawesome.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/toko.css') ?>">
</head>
<body>
<header class="shop-head sticky-top">
    <div class="container d-flex align-items-center gap-3 py-2 flex-wrap">
        <a href="<?= site_url() ?>" class="brand text-decoration-none"><span class="brand-mark"><i class="fas fa-microchip"></i></span>Kios <span>Komponen</span></a>
        <form class="search flex-grow-1 order-3 order-md-2" method="get" action="<?= site_url('katalog') ?>" role="search">
            <div class="input-group">
                <input type="search" name="q" class="form-control" placeholder="Cari ESP32, sensor, kabel..." aria-label="Cari produk" value="<?= html_escape($this->input->get('q', TRUE)) ?>">
                <button class="btn btn-brand" type="submit" aria-label="Cari"><i class="fas fa-search"></i></button>
            </div>
        </form>
        <nav class="d-flex align-items-center gap-2 order-2 order-md-3 ms-auto">
            <a href="<?= site_url('keranjang') ?>" class="btn btn-light position-relative" id="link-keranjang" aria-label="Keranjang">
                <i class="fas fa-shopping-cart"></i>
                <?php if ($cart_count > 0): ?><span class="badge-cart"><?= (int) $cart_count ?></span><?php endif; ?>
            </a>
            <?php if ($user): ?>
                <div class="dropdown">
                    <button class="btn btn-light dropdown-toggle" data-bs-toggle="dropdown" type="button"><i class="fas fa-user me-1"></i><span class="d-none d-md-inline"><?= html_escape(strtok($user['nama'], ' ')) ?></span></button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <?php if ($user['role'] === 'admin'): ?><li><a class="dropdown-item" href="<?= site_url('admin') ?>">Panel admin</a></li>
                        <?php else: ?><li><a class="dropdown-item" href="<?= site_url('pesanan') ?>">Pesanan saya</a></li><?php endif; ?>
                        <li><hr class="dropdown-divider"></li>
                        <li><?= form_open('logout', array('class' => 'px-2')) ?><button class="dropdown-item" type="submit" id="btn-logout">Keluar</button><?= form_close() ?></li>
                    </ul>
                </div>
            <?php else: ?>
                <a href="<?= site_url('login') ?>" class="btn btn-outline-brand">Masuk</a>
                <a href="<?= site_url('register') ?>" class="btn btn-brand d-none d-md-inline-block">Daftar</a>
            <?php endif; ?>
        </nav>
    </div>
    <div class="cat-bar"><div class="container d-flex gap-2 overflow-auto py-2">
        <a href="<?= site_url('katalog') ?>" class="cat-pill <?= $this->uri->segment(1) === 'katalog' || $this->uri->segment(1) === '' ? 'on' : '' ?>">Semua</a>
        <?php foreach ($kategori_menu as $k): ?>
            <a href="<?= site_url('kategori/' . $k->slug) ?>" class="cat-pill <?= $this->uri->segment(2) === $k->slug && $this->uri->segment(1) === 'kategori' ? 'on' : '' ?>"><?= html_escape($k->nama) ?></a>
        <?php endforeach; ?>
    </div></div>
</header>
<main class="container py-4">
    <?php $this->load->view('partials/flash'); ?>
    <?= $content ?>
</main>
<footer class="shop-foot py-4 mt-4"><div class="container d-flex flex-column flex-md-row justify-content-between gap-2">
    <span><strong>Kios Komponen</strong> &middot; toko komponen elektronik dan maker</span>
    <span class="text-muted">Tugas PBKK Minggu 9 &middot; CodeIgniter <?= CI_VERSION ?> &middot; gambar produk berupa ilustrasi buatan sendiri</span>
</div></footer>
<script src="<?= base_url('assets/bs5/bootstrap.bundle.min.js') ?>"></script>
</body>
</html>
