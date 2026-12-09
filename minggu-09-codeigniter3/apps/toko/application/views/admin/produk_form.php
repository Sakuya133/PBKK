<?php $v = function ($f, $d = '') use ($p) { return set_value($f, $p ? $p->$f : $d); }; ?>
<h1 class="h4 mb-3"><?= html_escape($title) ?></h1>
<div class="card"><div class="card-body" style="max-width:760px">
<?= form_open_multipart($p ? 'admin/produk/' . $p->id . '/edit' : 'admin/produk/tambah', array('novalidate' => 'novalidate', 'id' => 'form-produk')) ?>
    <div class="mb-3"><label class="form-label" for="nama">Nama produk</label>
        <input type="text" id="nama" name="nama" class="form-control <?= form_error('nama') ? 'is-invalid' : '' ?>" value="<?= html_escape($v('nama')) ?>">
        <div class="invalid-feedback"><?= strip_tags(form_error('nama')) ?></div></div>
    <div class="row">
        <div class="col-md-4 mb-3"><label class="form-label" for="kategori_id">Kategori</label>
            <select id="kategori_id" name="kategori_id" class="form-select <?= form_error('kategori_id') ? 'is-invalid' : '' ?>"><option value="">- pilih -</option>
                <?php foreach ($kategori as $k): ?><option value="<?= $k->id ?>" <?= (string) $v('kategori_id') === (string) $k->id ? 'selected' : '' ?>><?= html_escape($k->nama) ?></option><?php endforeach; ?>
            </select><div class="invalid-feedback"><?= strip_tags(form_error('kategori_id')) ?></div></div>
        <div class="col-md-4 mb-3"><label class="form-label" for="harga">Harga (Rp)</label>
            <input type="number" id="harga" name="harga" class="form-control <?= form_error('harga') ? 'is-invalid' : '' ?>" value="<?= html_escape($v('harga')) ?>">
            <div class="invalid-feedback"><?= strip_tags(form_error('harga')) ?></div></div>
        <div class="col-md-4 mb-3"><label class="form-label" for="stok">Stok</label>
            <input type="number" id="stok" name="stok" class="form-control <?= form_error('stok') ? 'is-invalid' : '' ?>" value="<?= html_escape($v('stok')) ?>">
            <div class="invalid-feedback"><?= strip_tags(form_error('stok')) ?></div></div>
    </div>
    <div class="mb-3"><label class="form-label" for="deskripsi">Deskripsi</label><textarea id="deskripsi" name="deskripsi" rows="3" class="form-control"><?= html_escape($v('deskripsi')) ?></textarea></div>
    <div class="mb-3"><label class="form-label" for="spesifikasi">Spesifikasi (satu baris satu item, format "Nama: nilai")</label><textarea id="spesifikasi" name="spesifikasi" rows="5" class="form-control"><?= html_escape($v('spesifikasi')) ?></textarea></div>
    <div class="mb-3"><label class="form-label" for="gambar">Gambar (JPG atau PNG, maksimum 2 MB)</label>
        <div class="d-flex gap-3 align-items-center"><?php if ($p): ?><img src="<?= produk_img($p->gambar) ?>" width="72" height="72" class="rounded border" alt="Gambar saat ini"><?php endif; ?>
        <input type="file" id="gambar" name="gambar" class="form-control" accept=".jpg,.jpeg,.png"></div></div>
    <div class="form-check mb-3"><input class="form-check-input" type="checkbox" id="aktif" name="aktif" value="1" <?= set_value('aktif', $p ? $p->aktif : 1) ? 'checked' : '' ?>><label class="form-check-label" for="aktif">Tampilkan di katalog</label></div>
    <button class="btn btn-brand" type="submit" id="btn-simpan">Simpan</button> <a href="<?= site_url('admin/produk') ?>" class="btn btn-outline-secondary">Batal</a>
<?= form_close() ?>
</div></div>
