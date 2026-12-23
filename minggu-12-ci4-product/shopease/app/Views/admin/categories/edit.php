<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Edit kategori<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php /** @var array|null $category */ ?>
<?= view('admin/_head', ['aktif' => 'kategori', 'judul' => 'Edit kategori']) ?>
<section class="container section pt-0">
    <form class="form-card narrow" action="<?= site_url('admin/categories/update/' . (int) $category['id_category']) ?>" method="post" id="form-kategori">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label" for="c-name">Nama Kategori</label>
            <input class="form-control" id="c-name" name="name" type="text" maxlength="100" required value="<?= esc(old('name', $category['name']), 'attr') ?>">
            <?= field_error('name') ?>
        </div>
        <div class="mb-3">
            <label class="form-label" for="c-desc">Deskripsi</label>
            <textarea class="form-control" id="c-desc" name="description" rows="3" maxlength="1000"><?= esc(old('description', $category['description'] ?? '')) ?></textarea>
            <?= field_error('description') ?>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-brand" type="submit">Update Kategori</button>
            <a class="btn btn-outline-brand" href="<?= site_url('admin/categories') ?>">Kembali</a>
        </div>
    </form>
</section>
<?= $this->endSection() ?>
