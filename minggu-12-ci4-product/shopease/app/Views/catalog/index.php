<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= $activeCat ? esc($activeCat['name']) : 'Katalog' ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
/**
 * @var list<array> $products
 * @var \CodeIgniter\Pager\Pager $pager
 */
$urutan = ['terbaru' => 'Terbaru', 'harga_asc' => 'Harga terendah', 'harga_desc' => 'Harga tertinggi'];
?>
<section class="page-head">
    <div class="container">
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url_to('home') ?>">Beranda</a></li>
            <li class="breadcrumb-item <?= $activeCat ? '' : 'active' ?>"><?= $activeCat ? '<a href="' . url_to('catalog') . '">Katalog</a>' : 'Katalog' ?></li>
            <?php if ($activeCat): ?><li class="breadcrumb-item active" aria-current="page"><?= esc($activeCat['name']) ?></li><?php endif ?>
        </ol></nav>
        <h1><?= $activeCat ? esc($activeCat['name']) : ($q !== '' ? 'Hasil pencarian' : 'Katalog produk') ?></h1>
        <p class="lead mb-0">
            <?php if ($activeCat && $activeCat['description']): ?><?= esc($activeCat['description']) ?>
            <?php elseif ($q !== ''): ?>Kata kunci: <strong>&ldquo;<?= esc($q) ?>&rdquo;</strong>
            <?php else: ?>Pilih produk berdasarkan kategori, harga, atau kata kunci.<?php endif ?>
        </p>
    </div>
</section>

<section class="container section pt-0">
    <form class="filter-bar" action="<?= esc($actionUrl, 'attr') ?>" method="get" role="search" aria-label="Filter katalog">
        <div class="row g-2 align-items-end">
            <div class="col-12 <?= $activeCat ? 'col-lg-5' : 'col-lg-3' ?>">
                <label class="form-label" for="f-q">Kata kunci</label>
                <input class="form-control" id="f-q" type="search" name="q" value="<?= esc($q) ?>" maxlength="60" placeholder="Nama atau deskripsi produk">
            </div>
            <?php if (! $activeCat): ?>
            <div class="col-6 col-lg-3">
                <label class="form-label" for="f-kategori">Kategori</label>
                <select class="form-select" id="f-kategori" name="kategori">
                    <option value="">Semua kategori</option>
                    <?php foreach ($categories as $k): ?>
                        <option value="<?= esc($k['slug'], 'attr') ?>" <?= $slugKategori === $k['slug'] ? 'selected' : '' ?>><?= esc($k['name']) ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <?php endif ?>
            <div class="col-6 col-lg-3">
                <label class="form-label" for="f-sort">Urutkan</label>
                <select class="form-select" id="f-sort" name="sort">
                    <?php foreach ($urutan as $nilai => $label): ?>
                        <option value="<?= $nilai ?>" <?= $sort === $nilai ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach ?>
                </select>
            </div>
            <div class="col-12 col-lg-auto d-flex gap-2">
                <button class="btn btn-brand" type="submit"><i class="bi bi-funnel me-1" aria-hidden="true"></i>Terapkan</button>
                <a class="btn btn-outline-brand" href="<?= esc($actionUrl, 'attr') ?>">Atur ulang</a>
            </div>
        </div>
    </form>

    <?php if (! $activeCat): ?>
    <div class="chips" aria-label="Kategori">
        <a class="chip <?= $slugKategori === '' ? 'active' : '' ?>" href="<?= url_to('catalog') ?>">Semua</a>
        <?php foreach ($categories as $k): ?>
            <a class="chip <?= $slugKategori === $k['slug'] ? 'active' : '' ?>" href="<?= url_to('category', $k['slug']) ?>"><?= esc($k['name']) ?></a>
        <?php endforeach ?>
    </div>
    <?php endif ?>

    <p class="result-count" role="status"><?= (int) $total ?> produk ditemukan</p>

    <?php if ($products): ?>
        <div class="row g-3 g-lg-4">
            <?php foreach ($products as $p): ?>
                <div class="col-6 col-lg-3"><?= view('partials/product_card', ['p' => $p]) ?></div>
            <?php endforeach ?>
        </div>
        <?php if ($pager->getPageCount() > 1): ?>
            <div class="mt-5 d-flex justify-content-center"><?= $pager->links('default', 'shopease') ?></div>
        <?php endif ?>
    <?php else: ?>
        <div class="empty-state">
            <i class="bi bi-search" aria-hidden="true"></i>
            <h2 class="h4">Produk tidak ditemukan</h2>
            <p>Coba kata kunci lain atau hapus filter yang sedang dipakai.</p>
            <a class="btn btn-brand" href="<?= url_to('catalog') ?>">Lihat semua produk</a>
        </div>
    <?php endif ?>
</section>
<?= $this->endSection() ?>
