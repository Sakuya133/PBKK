<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Tambah produk<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php /** @var list<array> $categories @var int $maxFiles */ ?>
<?= view('admin/_head', ['aktif' => 'produk', 'judul' => 'Tambah produk']) ?>
<section class="container section pt-0">
    <form class="form-card" action="<?= site_url('admin/products/store') ?>" method="post" enctype="multipart/form-data" id="form-produk">
        <?= csrf_field() ?>
        <?= view('admin/products/_form', ['product' => null, 'categories' => $categories]) ?>
        <?= view('admin/products/_upload', ['maxFiles' => $maxFiles]) ?>
        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-brand" type="submit">Simpan Produk</button>
            <a class="btn btn-outline-brand" href="<?= site_url('admin/products') ?>">Kembali</a>
        </div>
    </form>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?><?= view('admin/products/_preview_js') ?><?= $this->endSection() ?>
