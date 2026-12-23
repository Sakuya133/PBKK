<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= $kategori ? 'Ubah' : 'Tambah' ?> Kategori Acara<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head"><h1><?= $kategori ? 'Ubah' : 'Tambah' ?> Kategori Acara</h1></div>
    <?= view('partials/panel_nav') ?>
    <div class="panel-card" style="max-width:560px">
        <form method="post" action="<?= $kategori ? site_url('admin/event-categories/update/' . $kategori['id']) : site_url('admin/event-categories/create') ?>">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label" for="category_name">Nama kategori</label>
                <input class="form-control" id="category_name" name="category_name" value="<?= esc(old('category_name', $kategori['category_name'] ?? ''), 'attr') ?>" required maxlength="80"></div>
            <div class="mb-3"><label class="form-label" for="description">Deskripsi</label>
                <input class="form-control" id="description" name="description" value="<?= esc(old('description', $kategori['description'] ?? ''), 'attr') ?>" maxlength="255"></div>
            <button class="btn btn-marun" type="submit">Simpan</button>
            <a class="btn btn-outline-secondary" href="<?= site_url('admin/event-categories') ?>">Kembali</a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
