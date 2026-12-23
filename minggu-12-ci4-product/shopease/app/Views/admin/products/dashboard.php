<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Dashboard produk<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php /** @var array $summary @var int $totalKategori @var list<array> $perKategori @var list<array> $rendah @var list<array> $habis @var int $tongSampah */
$maks = max(1, ...array_column($perKategori, 'jumlah') ?: [1]);
?>
<?= view('admin/_head', ['aktif' => 'ringkasan', 'judul' => 'Dashboard produk']) ?>
<section class="container section pt-0">
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="stat-card stat-total" id="stat-total"><span class="stat-num"><?= (int) $summary['total'] ?></span><span class="stat-label">Jumlah produk</span></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card" id="stat-kategori"><span class="stat-num"><?= (int) $totalKategori ?></span><span class="stat-label">Jumlah kategori</span></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card" id="stat-tersedia"><span class="stat-num"><?= (int) $summary['tersedia'] ?></span><span class="stat-label">Produk tersedia</span></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card" id="stat-tidak"><span class="stat-num"><?= (int) $summary['tidak_tersedia'] ?></span><span class="stat-label">Produk tidak tersedia</span></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card" id="stat-rendah"><span class="stat-num text-warning-emphasis"><?= (int) $summary['rendah'] ?></span><span class="stat-label">Stok rendah (1-5)</span></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card" id="stat-habis"><span class="stat-num text-danger"><?= (int) $summary['habis'] ?></span><span class="stat-label">Stok habis</span></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card" id="stat-nilai"><span class="stat-num stat-num-sm"><?= esc(rupiah($summary['nilai_stok'])) ?></span><span class="stat-label">Nilai stok</span></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card" id="stat-sampah"><span class="stat-num"><?= (int) $tongSampah ?></span><span class="stat-label">Di tong sampah</span></div></div>
    </div>
    <div class="row g-4">
        <div class="col-lg-5">
            <div class="form-card h-100">
                <h2 class="h5 mb-3">Produk per kategori</h2>
                <ul class="list-unstyled bar-list bar-list-wide mb-0">
                    <?php foreach ($perKategori as $k): ?>
                        <li>
                            <span class="bar-label"><?= esc($k['name']) ?></span>
                            <span class="bar-track"><span class="bar-fill" style="width: <?= (int) round($k['jumlah'] / $maks * 100) ?>%"></span></span>
                            <span class="bar-val"><?= (int) $k['jumlah'] ?></span>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="form-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0">Perlu perhatian</h2><a href="<?= site_url('admin/inventory') ?>" class="link-more">Semua inventori</a></div>
                <?php foreach (['Stok habis' => $habis, 'Stok rendah' => $rendah] as $judul => $daftar): ?>
                    <h3 class="h6 mt-3"><?= $judul ?></h3>
                    <?php if (! $daftar): ?><p class="text-muted small mb-0">Tidak ada produk.</p><?php else: ?>
                        <ul class="list-unstyled mb-0 small">
                            <?php foreach ($daftar as $p): ?>
                                <li class="d-flex justify-content-between border-bottom py-1"><a href="<?= site_url('admin/inventory/' . (int) $p['id_product']) ?>"><?= esc($p['name']) ?></a><?= stock_badge((int) $p['stock']) ?></li>
                            <?php endforeach ?>
                        </ul>
                    <?php endif ?>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
