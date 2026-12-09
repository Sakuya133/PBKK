<?php
$edit = $m !== NULL;
$val = function ($f) use ($m) { return set_value($f, $m ? $m->$f : ''); };
$aksi = $edit ? 'admin/mahasiswa/' . $m->id . '/edit' : 'admin/mahasiswa/tambah';
?>
<h1 class="h3 mb-3 text-gray-800"><?= $edit ? 'Edit' : 'Tambah' ?> Mahasiswa</h1>
<div class="card shadow mb-4"><div class="card-body">
<?= form_open_multipart($aksi, array('novalidate' => 'novalidate', 'id' => 'form-mahasiswa')) ?>
    <div class="form-row">
        <div class="form-group col-md-4">
            <label for="nrp">NRP</label>
            <input type="text" class="form-control <?= form_error('nrp') ? 'is-invalid' : '' ?>" id="nrp" name="nrp" value="<?= html_escape($val('nrp')) ?>" maxlength="10">
            <div class="invalid-feedback"><?= strip_tags(form_error('nrp')) ?></div>
        </div>
        <div class="form-group col-md-8">
            <label for="nama">Nama lengkap</label>
            <input type="text" class="form-control <?= form_error('nama') ? 'is-invalid' : '' ?>" id="nama" name="nama" value="<?= html_escape($val('nama')) ?>">
            <div class="invalid-feedback"><?= strip_tags(form_error('nama')) ?></div>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-6">
            <label for="prodi">Program studi</label>
            <select class="form-control <?= form_error('prodi') ? 'is-invalid' : '' ?>" id="prodi" name="prodi">
                <option value="">- pilih -</option>
                <?php foreach ($prodi as $p): ?>
                    <option value="<?= html_escape($p) ?>" <?= $val('prodi') === $p ? 'selected' : '' ?>><?= html_escape($p) ?></option>
                <?php endforeach; ?>
            </select>
            <div class="invalid-feedback"><?= strip_tags(form_error('prodi')) ?></div>
        </div>
        <div class="form-group col-md-6">
            <label for="angkatan">Angkatan</label>
            <input type="number" class="form-control <?= form_error('angkatan') ? 'is-invalid' : '' ?>" id="angkatan" name="angkatan" value="<?= html_escape($val('angkatan')) ?>">
            <div class="invalid-feedback"><?= strip_tags(form_error('angkatan')) ?></div>
        </div>
    </div>
    <div class="form-row">
        <div class="form-group col-md-6">
            <label for="email">Email</label>
            <input type="email" class="form-control <?= form_error('email') ? 'is-invalid' : '' ?>" id="email" name="email" value="<?= html_escape($val('email')) ?>">
            <div class="invalid-feedback"><?= strip_tags(form_error('email')) ?></div>
        </div>
        <div class="form-group col-md-6">
            <label for="no_hp">No. HP (opsional)</label>
            <input type="text" class="form-control <?= form_error('no_hp') ? 'is-invalid' : '' ?>" id="no_hp" name="no_hp" value="<?= html_escape($val('no_hp')) ?>">
            <div class="invalid-feedback"><?= strip_tags(form_error('no_hp')) ?></div>
        </div>
    </div>
    <div class="form-group">
        <label for="alamat">Alamat (opsional)</label>
        <textarea class="form-control <?= form_error('alamat') ? 'is-invalid' : '' ?>" id="alamat" name="alamat" rows="2"><?= html_escape($val('alamat')) ?></textarea>
        <div class="invalid-feedback"><?= strip_tags(form_error('alamat')) ?></div>
    </div>
    <div class="form-group">
        <label for="foto">Foto (JPG atau PNG, maksimum 2 MB)</label>
        <div class="d-flex align-items-center">
            <div class="mr-3" id="preview-wrap">
                <?php if ($edit && $m->foto): ?>
                    <img id="preview" src="<?= base_url('uploads/foto/' . $m->foto) ?>" alt="Foto saat ini" class="rounded" style="width:96px;height:96px;object-fit:cover">
                <?php else: ?>
                    <img id="preview" src="" alt="Pratinjau" class="rounded d-none" style="width:96px;height:96px;object-fit:cover">
                <?php endif; ?>
            </div>
            <input type="file" class="form-control-file" id="foto" name="foto" accept=".jpg,.jpeg,.png">
        </div>
        <?php if ($edit && $m->foto): ?><small class="text-muted">Pilih berkas baru untuk mengganti foto. File lama akan dihapus.</small><?php endif; ?>
    </div>
    <button type="submit" class="btn btn-primary" id="btn-simpan">Simpan</button>
    <a href="<?= site_url('admin/mahasiswa') ?>" class="btn btn-outline-secondary">Batal</a>
<?= form_close() ?>
</div></div>
