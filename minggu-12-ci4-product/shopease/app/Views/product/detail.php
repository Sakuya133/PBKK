<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($product['name']) ?><?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php /** @var array $product @var list<array> $images @var list<array> $related */
$stok = (int) $product['stock'];
$utama = $images[0]['image'] ?? null; ?>
<section class="page-head pb-0">
    <div class="container">
        <nav aria-label="Breadcrumb"><ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="<?= url_to('home') ?>">Beranda</a></li>
            <li class="breadcrumb-item"><a href="<?= url_to('category', $product['category_slug']) ?>"><?= esc($product['category_name']) ?></a></li>
            <li class="breadcrumb-item active" aria-current="page"><?= esc($product['name']) ?></li>
        </ol></nav>
    </div>
</section>

<section class="container section pt-3">
    <div class="row g-4 g-lg-5">
        <div class="col-md-6">
            <div class="detail-image"><img id="gambar-utama" src="<?= esc(product_image($utama, false), 'attr') ?>" alt="<?= esc($product['name'], 'attr') ?>" width="800" height="600"></div>
            <?php if (count($images) > 1): ?>
                <div class="product-gallery-thumbs" id="galeri-produk">
                    <?php foreach ($images as $n => $g): ?>
                        <button type="button" class="<?= $n === 0 ? 'active' : '' ?>" data-src="<?= esc(product_image($g['image'], false), 'attr') ?>" aria-label="Lihat gambar <?= $n + 1 ?>"><img src="<?= esc(product_image($g['image']), 'attr') ?>" alt="" width="84" height="84"></button>
                    <?php endforeach ?>
                </div>
            <?php endif ?>
        </div>
        <div class="col-md-6">
            <a class="product-cat" href="<?= url_to('category', $product['category_slug']) ?>"><?= esc($product['category_name']) ?></a>
            <h1 class="detail-title"><?= esc($product['name']) ?></h1>
            <div class="detail-price"><?= rupiah($product['price']) ?></div>
            <ul class="detail-facts list-unstyled">
                <li><i class="bi bi-box-seam" aria-hidden="true"></i> Stok:
                    <?php if ($stok === 0): ?><strong class="stock-note out" id="label-stok">Habis</strong>
                    <?php elseif ($stok <= \App\Models\ProductModel::STOK_RENDAH): ?><strong class="stock-note low" id="label-stok">Stok terbatas</strong> (tersisa <?= $stok ?>)
                    <?php else: ?><strong id="label-stok"><?= $stok ?></strong><?php endif ?></li>
                <li><i class="bi bi-bag-check" aria-hidden="true"></i> <strong><?= (int) $product['sold_count'] ?></strong> terjual</li>
            </ul>
            <p class="detail-desc"><?= esc($product['description']) ?></p>
            <?php if ($stok === 0): ?>
                <button class="btn btn-brand btn-lg" type="button" disabled id="btn-keranjang"><i class="bi bi-cart-x me-2" aria-hidden="true"></i>Stok Habis</button>
                <p class="small text-muted mt-3 mb-0">Produk ini sedang habis. Cek lagi nanti.</p>
            <?php elseif (! is_logged_in()): ?>
                <a class="btn btn-brand btn-lg" href="<?= esc(login_url_for(), 'attr') ?>"><i class="bi bi-cart-plus me-2" aria-hidden="true"></i>Tambah ke Keranjang</a>
                <p class="small text-muted mt-3 mb-0">Masuk dulu untuk mulai berbelanja.</p>
            <?php else: ?>
                <span class="d-inline-block" tabindex="0" data-bs-toggle="tooltip" data-bs-title="Keranjang tersedia di praktikum berikutnya">
                    <button class="btn btn-brand btn-lg" type="button" disabled><i class="bi bi-cart-plus me-2" aria-hidden="true"></i>Tambah ke Keranjang</button>
                </span>
                <p class="small text-muted mt-3 mb-0">Keranjang dan checkout dikerjakan pada praktikum berikutnya.</p>
            <?php endif ?>
        </div>
    </div>
</section>

<?php if ($related): ?>
<section class="section section-tint">
    <div class="container">
        <div class="section-head"><h2>Produk lain di <?= esc($product['category_name']) ?></h2></div>
        <div class="row g-3 g-lg-4">
            <?php foreach ($related as $p): ?>
                <div class="col-6 col-lg-3"><?= view('partials/product_card', ['p' => $p]) ?></div>
            <?php endforeach ?>
        </div>
    </div>
</section>
<?php endif ?>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
    var box = document.getElementById('galeri-produk'), big = document.getElementById('gambar-utama');
    if (!box || !big) { return; }
    box.addEventListener('click', function (e) {
        var b = e.target.closest('button[data-src]');
        if (!b) { return; }
        big.src = b.dataset.src;
        box.querySelectorAll('button').forEach(function (x) { x.classList.toggle('active', x === b); });
    });
})();
</script>
<?= $this->endSection() ?>
