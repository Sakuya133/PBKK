<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= $user ? 'Ubah' : 'Tambah' ?> Pengguna<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head"><h1><?= $user ? 'Ubah' : 'Tambah' ?> Pengguna</h1></div>
    <?= view('partials/panel_nav') ?>
    <div class="panel-card" style="max-width:640px">
        <form method="post" action="<?= $user ? site_url('admin/users/update/' . $user['id']) : site_url('admin/users/create') ?>">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label" for="name">Nama</label><input class="form-control" id="name" name="name" value="<?= esc(old('name', $user['name'] ?? ''), 'attr') ?>" required></div>
            <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" type="email" id="email" name="email" value="<?= esc(old('email', $user['email'] ?? ''), 'attr') ?>" required></div>
            <div class="mb-3"><label class="form-label" for="phone">Telepon</label><input class="form-control" id="phone" name="phone" value="<?= esc(old('phone', $user['phone'] ?? ''), 'attr') ?>"></div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="role_id">Peran</label>
                    <select class="form-select" id="role_id" name="role_id" required>
                        <?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= (string) old('role_id', $user['role_id'] ?? '4') === (string) $r['id'] ? 'selected' : '' ?>><?= esc(ucfirst($r['role_name'])) ?></option><?php endforeach ?>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="status">Status</label>
                    <select class="form-select" id="status" name="status">
                        <option value="active" <?= old('status', $user['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Aktif</option>
                        <option value="inactive" <?= old('status', $user['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Password <?= $user ? '(kosongkan bila tidak diubah)' : '' ?></label>
                <input class="form-control" type="password" id="password" name="password" minlength="8" autocomplete="new-password" <?= $user ? '' : 'required' ?>>
            </div>
            <button class="btn btn-marun" type="submit">Simpan</button>
            <a class="btn btn-outline-secondary" href="<?= site_url('admin/users') ?>">Kembali</a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
