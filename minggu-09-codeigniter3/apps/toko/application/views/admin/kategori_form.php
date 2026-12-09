<h1 class="h4 mb-3"><?= html_escape($title) ?></h1>
<div class="card"><div class="card-body" style="max-width:480px">
<?= form_open($k ? 'admin/kategori/' . $k->id . '/edit' : 'admin/kategori/tambah', array('novalidate' => 'novalidate')) ?>
    <div class="mb-3"><label class="form-label" for="nama">Nama kategori</label>
        <input type="text" id="nama" name="nama" class="form-control <?= form_error('nama') ? 'is-invalid' : '' ?>" value="<?= html_escape(set_value('nama', $k ? $k->nama : '')) ?>">
        <div class="invalid-feedback"><?= strip_tags(form_error('nama')) ?></div></div>
    <button class="btn btn-brand" type="submit">Simpan</button> <a href="<?= site_url('admin/kategori') ?>" class="btn btn-outline-secondary">Batal</a>
<?= form_close() ?>
</div></div>
