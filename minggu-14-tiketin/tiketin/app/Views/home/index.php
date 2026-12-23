<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Beranda<?= $this->endSection() ?>
<?= $this->section('content') ?>
<section class="hero">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <h1 class="display-5">Pesan tiket acara favoritmu, tanpa antre.</h1>
                <p class="lead">Seminar, konser, workshop, dan festival di berbagai kota. Bayar online, terima e-tiket dengan QR Code, tunjukkan saat masuk.</p>
                <form class="hero-search d-flex gap-2 mt-4" method="get" action="<?= site_url('events') ?>">
                    <input class="form-control border-0" name="q" placeholder="Cari acara, lokasi, atau kota" aria-label="Cari acara">
                    <button class="btn btn-marun px-4" type="submit">Cari</button>
                </form>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="d-flex justify-content-between align-items-end mb-3">
            <h2 class="section-title mb-0">Acara mendatang</h2>
            <a href="<?= site_url('events') ?>" class="text-decoration-none">Lihat semua</a>
        </div>
        <?php if (! $acara): ?>
            <div class="empty-state"><i class="bi bi-ticket-perforated" aria-hidden="true"></i><p>Belum ada acara yang dipublikasikan.</p></div>
        <?php endif ?>
        <div class="row g-4">
            <?php foreach ($acara as $e): ?><div class="col-md-6 col-lg-4"><?= view('partials/event_card', ['e' => $e]) ?></div><?php endforeach ?>
        </div>
    </div>
</section>

<section class="section pt-0">
    <div class="container">
        <h2 class="section-title">Jelajahi berdasarkan kategori</h2>
        <div class="d-flex flex-wrap gap-2">
            <?php foreach ($kategori as $k): ?><a class="btn btn-outline-marun" href="<?= site_url('events?kategori=' . $k['id']) ?>"><?= esc($k['category_name']) ?></a><?php endforeach ?>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
