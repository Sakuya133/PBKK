<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Beranda<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
/**
 * @var list<array> $banners
 * @var list<array> $categories
 * @var list<array> $featured
 * @var list<array> $latest
 * @var list<array> $bestSellers
 */
?>

<!-- Banner promosi -->
<section class="hero container pt-4" aria-label="Promosi">
    <div id="heroCarousel" class="carousel slide hero-carousel" data-bs-ride="carousel" data-bs-interval="7000">
        <div class="carousel-indicators">
            <?php foreach ($banners as $i => $b): ?>
                <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?= $i ?>" class="<?= $i === 0 ? 'active' : '' ?>" <?= $i === 0 ? 'aria-current="true"' : '' ?> aria-label="Slide <?= $i + 1 ?>"></button>
            <?php endforeach ?>
        </div>
        <div class="carousel-inner">
            <?php foreach ($banners as $i => $b): ?>
                <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
                    <div class="hero-slide" style="background-image:url('<?= esc(base_url('uploads/products/' . $b['image']), 'attr') ?>')">
                        <div class="hero-copy">
                            <span class="hero-label"><?= esc($b['label']) ?></span>
                            <h1 class="hero-title"><?= esc($b['title']) ?></h1>
                            <p class="hero-text"><?= esc($b['text']) ?></p>
                            <a class="btn btn-coral btn-lg" href="<?= url_to($b['route']) ?>"><?= esc($b['cta']) ?> <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
                        </div>
                    </div>
                </div>
            <?php endforeach ?>
        </div>
        <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Sebelumnya</span></button>
        <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next"><span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Berikutnya</span></button>
    </div>
</section>

<!-- Strip keunggulan -->
<section class="container perks" aria-label="Keunggulan ShopEase">
    <div class="row g-3">
        <?php foreach ([
            ['bi-truck', 'Gratis ongkir', 'Untuk pembelian di atas Rp 300.000'],
            ['bi-shield-check', 'Pembayaran aman', 'Beragam metode dengan perlindungan data'],
            ['bi-arrow-repeat', 'Garansi 7 hari', 'Tukar atau kembalikan jika tidak sesuai'],
            ['bi-headset', 'Bantuan ramah', 'Tim kami siap membantu setiap hari kerja'],
        ] as [$ikon, $judul, $teks]): ?>
            <div class="col-6 col-lg-3">
                <div class="perk">
                    <i class="bi <?= $ikon ?>" aria-hidden="true"></i>
                    <div><strong><?= $judul ?></strong><span><?= $teks ?></span></div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
</section>

<!-- Kategori -->
<section class="container section" aria-labelledby="h-kategori">
    <div class="section-head">
        <h2 id="h-kategori">Belanja per kategori</h2>
        <a class="link-more" href="<?= url_to('catalog') ?>">Semua produk <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="row g-3">
        <?php foreach ($categories as $k): ?>
            <div class="col-6 col-md-4 col-lg">
                <a class="cat-card" href="<?= url_to('category', $k['slug']) ?>">
                    <span class="cat-icon"><i class="bi <?= esc($k['icon'], 'attr') ?>" aria-hidden="true"></i></span>
                    <span class="cat-name"><?= esc($k['name']) ?></span>
                    <span class="cat-count"><?= (int) $k['product_count'] ?> produk</span>
                </a>
            </div>
        <?php endforeach ?>
    </div>
</section>

<?php
$blok = [
    ['h-unggulan', 'Produk unggulan', $featured, ''],
    ['h-terbaru', 'Produk terbaru', $latest, 'section-tint'],
    ['h-terlaris', 'Produk terlaris', $bestSellers, ''],
];
foreach ($blok as [$id, $judul, $daftar, $kelas]): ?>
<section class="section <?= $kelas ?>" aria-labelledby="<?= $id ?>">
    <div class="container">
        <div class="section-head">
            <h2 id="<?= $id ?>"><?= $judul ?></h2>
            <a class="link-more" href="<?= url_to('catalog') ?>">Lihat semua <i class="bi bi-arrow-right" aria-hidden="true"></i></a>
        </div>
        <div class="row g-3 g-lg-4">
            <?php foreach ($daftar as $p): ?>
                <div class="col-6 col-lg-3"><?= view('partials/product_card', ['p' => $p]) ?></div>
            <?php endforeach ?>
        </div>
    </div>
</section>
<?php endforeach ?>

<!-- Ajakan bertindak (hanya untuk tamu) -->
<?php if (! is_logged_in()): ?>
<section class="container section">
    <div class="cta">
        <div>
            <h2>Siap berbelanja di ShopEase?</h2>
            <p class="mb-0">Buat akun untuk menyimpan keranjang dan memantau pesanan.</p>
        </div>
        <a class="btn btn-coral btn-lg" href="<?= url_to('register') ?>">Daftar sekarang</a>
    </div>
</section>
<?php endif ?>
<?= $this->endSection() ?>
