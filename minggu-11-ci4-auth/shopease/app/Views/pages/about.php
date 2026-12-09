<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Tentang Kami<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php /** @var int $totalProduk @var int $totalKategori @var int $totalTerjual */ ?>
<section class="page-head">
    <div class="container">
        <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= url_to('home') ?>">Beranda</a></li><li class="breadcrumb-item active" aria-current="page">Tentang</li></ol></nav>
        <h1>Tentang ShopEase</h1>
        <p class="lead">Toko online fiktif untuk tugas Pemrograman Berbasis Kerangka Kerja. Cerita di bawah ini hanya contoh.</p>
    </div>
</section>

<section class="container section pt-0">
    <div class="row g-4 g-lg-5 align-items-center">
        <div class="col-lg-6">
            <h2 class="h3 mb-3">Cerita kami</h2>
            <p>ShopEase dimulai dari gagasan sederhana: belanja online seharusnya tidak membingungkan. Kami memilih produk dengan teliti, menuliskan harga dan stok apa adanya, lalu mengemas pesanan dengan rapi.</p>
            <p>Hari ini katalog kami mencakup elektronik, fashion, perlengkapan rumah dan dapur, peralatan olahraga, serta aksesoris. Setiap produk diperiksa sebelum dijual.</p>
        </div>
        <div class="col-lg-6"><img class="img-fluid about-img" src="<?= asset_url('img/about.svg') ?>" alt="Ilustrasi toko ShopEase" width="800" height="640"></div>
    </div>
</section>

<section class="section section-tint">
    <div class="container">
        <div class="row g-4">
            <div class="col-lg-6">
                <div class="info-card h-100">
                    <h2 class="h4"><i class="bi bi-eye me-2" aria-hidden="true"></i>Visi</h2>
                    <p class="mb-0">Menjadi toko online yang paling mudah dipercaya untuk kebutuhan harian keluarga Indonesia.</p>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="info-card h-100">
                    <h2 class="h4"><i class="bi bi-bullseye me-2" aria-hidden="true"></i>Misi</h2>
                    <ul class="mb-0 ps-3">
                        <li>Menyediakan produk yang dikurasi dan sesuai deskripsi.</li>
                        <li>Menampilkan harga dan stok secara jujur.</li>
                        <li>Melayani pertanyaan pelanggan dengan cepat dan sopan.</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="container section">
    <h2 class="text-center mb-4">Nilai layanan</h2>
    <div class="row g-4">
        <?php foreach ([
            ['bi-patch-check', 'Kualitas terjaga', 'Produk diperiksa sebelum dikirim agar sampai dalam kondisi baik.'],
            ['bi-chat-heart', 'Komunikasi jelas', 'Pertanyaan dijawab dengan bahasa yang mudah dipahami.'],
            ['bi-box-seam', 'Pengemasan rapi', 'Kemasan kuat dan ramah lingkungan untuk setiap pesanan.'],
        ] as [$ikon, $judul, $teks]): ?>
            <div class="col-md-4"><div class="value-card"><i class="bi <?= $ikon ?>" aria-hidden="true"></i><h3 class="h5"><?= $judul ?></h3><p class="mb-0"><?= $teks ?></p></div></div>
        <?php endforeach ?>
    </div>
</section>

<section class="container section pt-0">
    <div class="stats">
        <div><strong><?= $totalProduk ?></strong><span>Produk aktif</span></div>
        <div><strong><?= $totalKategori ?></strong><span>Kategori</span></div>
        <div><strong><?= number_format($totalTerjual, 0, ',', '.') ?></strong><span>Produk terjual</span></div>
    </div>
</section>
<?= $this->endSection() ?>
