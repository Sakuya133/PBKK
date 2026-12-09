<?php $edit = $u !== NULL; $val = function ($f) use ($u) { return set_value($f, $u ? $u->$f : ''); }; ?>
<h1 class="h3 mb-3 text-gray-800"><?= $edit ? 'Edit' : 'Tambah' ?> User</h1>
<div class="card shadow mb-4"><div class="card-body" style="max-width:640px">
<?= form_open($edit ? 'admin/users/' . $u->id . '/edit' : 'admin/users/tambah', array('novalidate' => 'novalidate')) ?>
    <div class="form-group"><label for="username">Username</label>
        <input type="text" class="form-control <?= form_error('username') ? 'is-invalid' : '' ?>" id="username" name="username" value="<?= html_escape($val('username')) ?>">
        <div class="invalid-feedback"><?= strip_tags(form_error('username')) ?></div></div>
    <div class="form-group"><label for="nama">Nama</label>
        <input type="text" class="form-control <?= form_error('nama') ? 'is-invalid' : '' ?>" id="nama" name="nama" value="<?= html_escape($val('nama')) ?>">
        <div class="invalid-feedback"><?= strip_tags(form_error('nama')) ?></div></div>
    <div class="form-group"><label for="role">Role</label>
        <select class="form-control" id="role" name="role">
            <?php foreach (array('admin', 'operator') as $r): ?>
                <option value="<?= $r ?>" <?= $val('role') === $r ? 'selected' : '' ?>><?= $r ?></option>
            <?php endforeach; ?>
        </select></div>
    <div class="form-row">
        <div class="form-group col-md-6"><label for="password">Password<?= $edit ? ' (kosongkan jika tidak diubah)' : '' ?></label>
            <input type="password" class="form-control <?= form_error('password') ? 'is-invalid' : '' ?>" id="password" name="password" autocomplete="new-password">
            <div class="invalid-feedback"><?= strip_tags(form_error('password')) ?></div></div>
        <div class="form-group col-md-6"><label for="password2">Ulangi password</label>
            <input type="password" class="form-control <?= form_error('password2') ? 'is-invalid' : '' ?>" id="password2" name="password2" autocomplete="new-password">
            <div class="invalid-feedback"><?= strip_tags(form_error('password2')) ?></div></div>
    </div>
    <button type="submit" class="btn btn-primary">Simpan</button>
    <a href="<?= site_url('admin/users') ?>" class="btn btn-outline-secondary">Batal</a>
<?= form_close() ?>
</div></div>
