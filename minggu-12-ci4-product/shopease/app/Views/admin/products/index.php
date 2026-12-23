<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Produk<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
/**
 * @var list<array> $products @var array $filters @var list<array> $categories
 * @var int $total @var int $offset @var bool $isAdmin
 */
$ada = $filters['q'] !== '' || $filters['category'] || $filters['status'] !== '' || $filters['stok'] !== '';
$qs  = http_build_query(array_filter($filters));
?>
<?= view('admin/_head', ['aktif' => 'produk', 'judul' => 'Manajemen produk']) ?>
<section class="container section pt-0">
    <form class="filter-bar mb-3" action="<?= site_url('admin/products') ?>" method="get" role="search" id="form-cari">
        <div class="row g-3 align-items-end">
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="f-q">Cari nama produk</label>
                <input class="form-control" id="f-q" type="search" name="q" maxlength="60" value="<?= esc($filters['q'], 'attr') ?>">
            </div>
            <div class="col-sm-6 col-lg-3">
                <label class="form-label" for="f-cat">Kategori</label>
                <select class="form-select" id="f-cat" name="category">
                    <option value="">Semua kategori</option>
                    <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id_category'] ?>" <?= (int) $filters['category'] === (int) $c['id_category'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option><?php endforeach ?>
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="f-status">Status</label>
                <select class="form-select" id="f-status" name="status">
                    <option value="">Semua</option>
                    <option value="tersedia" <?= $filters['status'] === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
                    <option value="tidak_tersedia" <?= $filters['status'] === 'tidak_tersedia' ? 'selected' : '' ?>>Tidak Tersedia</option>
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label class="form-label" for="f-stok">Stok</label>
                <select class="form-select" id="f-stok" name="stok">
                    <option value="">Semua</option>
                    <option value="rendah" <?= $filters['stok'] === 'rendah' ? 'selected' : '' ?>>Rendah (1-5)</option>
                    <option value="habis" <?= $filters['stok'] === 'habis' ? 'selected' : '' ?>>Habis (0)</option>
                </select>
            </div>
            <div class="col-12 col-lg-2 d-flex gap-2">
                <button class="btn btn-brand flex-fill" type="submit"><i class="bi bi-search me-1" aria-hidden="true"></i>Cari</button>
                <?php if ($ada): ?><a class="btn btn-outline-brand" href="<?= site_url('admin/products') ?>">Atur ulang</a><?php endif ?>
            </div>
        </div>
    </form>

    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <p class="result-count mb-0 mt-0" id="jumlah-produk"><?= (int) $total ?> produk</p>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-brand" href="<?= site_url('admin/products/export') . ($qs !== '' ? '?' . $qs : '') ?>" id="btn-ekspor"><i class="bi bi-filetype-csv me-1" aria-hidden="true"></i>Ekspor CSV</a>
            <a class="btn btn-brand" href="<?= site_url('admin/products/create') ?>"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Produk</a>
        </div>
    </div>

    <div class="form-card p-3">
        <div class="table-responsive">
            <table class="table align-middle user-table mb-0" id="tabel-produk">
                <thead><tr><th>No.</th><th>Nama Produk</th><th>Kategori</th><th class="text-end">Harga</th><th class="text-end">Stok</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($products as $i => $p): ?>
                    <tr id="produk-<?= (int) $p['id_product'] ?>">
                        <td><?= $offset + $i + 1 ?></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <img class="thumb-sm" src="<?= esc(product_image($p['primary_image']), 'attr') ?>" alt="" width="44" height="44" loading="lazy">
                                <span><?= esc($p['name']) ?></span>
                            </div>
                        </td>
                        <td><?= esc($p['category_name']) ?></td>
                        <td class="text-end text-nowrap"><?= esc(rupiah($p['price'])) ?></td>
                        <td class="text-end"><?= stock_badge((int) $p['stock']) ?></td>
                        <td><?= status_badge($p['status']) ?></td>
                        <td class="text-nowrap">
                            <a class="btn btn-sm btn-outline-brand" href="<?= site_url('admin/products/edit/' . (int) $p['id_product']) ?>">Edit</a>
                            <a class="btn btn-sm btn-outline-brand" href="<?= site_url('admin/inventory/' . (int) $p['id_product']) ?>">Stok</a>
                            <?php if ($isAdmin): ?>
                                <form class="d-inline" action="<?= site_url('admin/products/delete/' . (int) $p['id_product']) ?>" method="post" onsubmit="return confirm('Hapus produk ini?')">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                                </form>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if (! $products): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada data produk.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($pager->getPageCount() > 1): ?><div class="mt-4 d-flex justify-content-center"><?= $pager->links('default', 'shopease') ?></div><?php endif ?>
</section>
<?= $this->endSection() ?>
