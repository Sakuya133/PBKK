<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Tambah kategori<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php /** @var array|null $category */ ?>
<?= view('admin/_head', ['aktif' => 'kategori', 'judul' => 'Tambah kategori']) ?>
<section class="container section pt-0">
    <form class="form-card narrow" action="<?= site_url('admin/categories/store') ?>" method="post" id="form-kategori">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="c-name">Nama Kategori</label>
            <input class="form-control" id="c-name" name="name" type="text" maxlength="100" required value="<?= esc(old('name', ''), 'attr') ?>">
            <?= field_error('name') ?>
        </div>
        <div class="mb-3">
            <label class="form-label" for="c-desc">Deskripsi</label>
            <textarea class="form-control" id="c-desc" name="description" rows="3" maxlength="1000"><?= esc(old('description', '')) ?></textarea>
            <?= field_error('description') ?>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-brand" type="submit">Simpan Kategori</button>
            <a class="btn btn-outline-brand" href="<?= site_url('admin/categories') ?>">Kembali</a>
        </div>
    </form>
</section>
<?= $this->endSection() ?>
