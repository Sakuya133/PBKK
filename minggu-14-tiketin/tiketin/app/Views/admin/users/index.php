<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Pengguna<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1>Data Pengguna</h1>
        <a class="btn btn-marun" href="<?= site_url('admin/users/new') ?>"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Pengguna</a>
    </div>
    <?= view('partials/panel_nav') ?>

    <form class="row g-2 mb-3" method="get" action="<?= site_url('admin/users') ?>">
        <div class="col-md-5"><input class="form-control" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Cari nama atau email" aria-label="Cari"></div>
        <div class="col-md-3">
            <select class="form-select" name="role" aria-label="Peran">
                <option value="0">Semua peran</option>
                <?php foreach ($roles as $r): ?><option value="<?= $r['id'] ?>" <?= $roleId === (int) $r['id'] ? 'selected' : '' ?>><?= esc(ucfirst($r['role_name'])) ?></option><?php endforeach ?>
            </select>
        </div>
        <div class="col-md-2">
            <select class="form-select" name="status" aria-label="Status">
                <option value="">Semua status</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Aktif</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
            </select>
        </div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-marun" type="submit">Cari</button></div>
    </form>

    <div class="table-wrap table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>No</th><th>Nama</th><th>Email</th><th>Peran</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php if (! $users): ?>
                <tr><td colspan="6" class="text-center text-muted py-4">Tidak ada pengguna.</td></tr>
            <?php endif ?>
            <?php foreach ($users as $i => $u): ?>
                <tr>
                    <td><?= $i + 1 ?></td>
                    <td><?= esc($u['name']) ?></td>
                    <td><?= esc($u['email']) ?></td>
                    <td><span class="chip"><?= esc(ucfirst($u['role_name'])) ?></span></td>
                    <td><?= badge_status($u['status']) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-marun" href="<?= site_url('admin/users/edit/' . $u['id']) ?>">Ubah</a>
                        <?php if ((int) $u['id'] !== user_id()): ?>
                            <form class="d-inline" method="post" action="<?= site_url('admin/users/toggle/' . $u['id']) ?>"><?= csrf_field() ?>
                                <button class="btn btn-sm btn-outline-secondary" type="submit"><?= $u['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?></button>
                            </form>
                            <form class="d-inline" method="post" action="<?= site_url('admin/users/delete/' . $u['id']) ?>" onsubmit="return confirm('Hapus pengguna ini?')"><?= csrf_field() ?>
                                <button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button>
                            </form>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div class="mt-3"><?= $pager->links('default', 'bootstrap_full') ?></div>
</div>
<?= $this->endSection() ?>
