<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Edit produk<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php /** @var array $product @var list<array> $categories @var list<array> $images @var int $maxFiles */
$idp = (int) $product['id_product']; ?>
<?= view('admin/_head', ['aktif' => 'produk', 'judul' => 'Edit produk']) ?>
<section class="container section pt-0">
    <form class="form-card" action="<?= site_url('admin/products/update/' . $idp) ?>" method="post" enctype="multipart/form-data" id="form-produk">
        <?= csrf_field() ?>
        <?= view('admin/products/_form', ['product' => $product, 'categories' => $categories]) ?>
        <?= view('admin/products/_upload', ['maxFiles' => $maxFiles]) ?>
        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-brand" type="submit">Update Produk</button>
            <a class="btn btn-outline-brand" href="<?= site_url('admin/products') ?>">Kembali</a>
        </div>
    </form>

    <div class="form-card mt-4" id="galeri">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h2 class="h5 mb-0">Galeri gambar</h2>
            <span class="text-muted small"><?= count($images) ?> gambar</span>
        </div>
        <?php if (! $images): ?>
            <p class="text-muted mb-0" id="galeri-kosong">Produk ini belum memiliki gambar. Unggah lewat form di atas.</p>
        <?php else: ?>
            <div class="gallery-grid">
                <?php foreach ($images as $n => $g): ?>
                    <figure class="gallery-item <?= (int) $g['is_primary'] === 1 ? 'is-primary' : '' ?>" id="gambar-<?= (int) $g['id_image'] ?>">
                        <img src="<?= esc(product_image($g['image']), 'attr') ?>" alt="Gambar <?= $n + 1 ?> untuk <?= esc($product['name'], 'attr') ?>" loading="lazy">
                        <figcaption>
                            <?php if ((int) $g['is_primary'] === 1): ?><span class="badge badge-ok">Gambar utama</span><?php else: ?><span class="text-muted small">Gambar <?= $n + 1 ?></span><?php endif ?>
                        </figcaption>
                        <div class="gallery-actions">
                            <?php if ((int) $g['is_primary'] !== 1): ?>
                                <form action="<?= site_url("admin/products/{$idp}/images/{$g['id_image']}/primary") ?>" method="post"><?= csrf_field() ?><button class="btn btn-sm btn-outline-brand" type="submit">Jadikan utama</button></form>
                            <?php endif ?>
                            <form action="<?= site_url("admin/products/{$idp}/images/{$g['id_image']}/move/up") ?>" method="post"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" type="submit" <?= $n === 0 ? 'disabled' : '' ?> aria-label="Naikkan urutan"><i class="bi bi-arrow-left" aria-hidden="true"></i></button></form>
                            <form action="<?= site_url("admin/products/{$idp}/images/{$g['id_image']}/move/down") ?>" method="post"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" type="submit" <?= $n === count($images) - 1 ? 'disabled' : '' ?> aria-label="Turunkan urutan"><i class="bi bi-arrow-right" aria-hidden="true"></i></button></form>
                            <form action="<?= site_url("admin/products/{$idp}/images/{$g['id_image']}/delete") ?>" method="post" onsubmit="return confirm('Hapus gambar ini?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>
                        </div>
                    </figure>
                <?php endforeach ?>
            </div>
        <?php endif ?>
    </div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><?= view('admin/products/_preview_js') ?><?= $this->endSection() ?>
