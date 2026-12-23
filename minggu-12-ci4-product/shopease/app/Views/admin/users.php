<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Pengguna<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php /** @var list<array> $users @var string $q @var int $total @var int $me */ ?>
<?= view('admin/_head', ['aktif' => 'users', 'judul' => 'Manajemen pengguna']) ?>
<section class="container section pt-0">
    <form class="filter-bar mb-3" action="<?= url_to('admin.users') ?>" method="get" role="search">
        <div class="row g-3 align-items-end">
            <div class="col-sm-8 col-lg-5">
                <label class="form-label" for="f-q">Cari nama atau email</label>
                <input class="form-control" id="f-q" type="search" name="q" maxlength="60" value="<?= esc($q, 'attr') ?>">
            </div>
            <div class="col-auto"><button class="btn btn-brand" type="submit"><i class="bi bi-search me-1" aria-hidden="true"></i>Cari</button></div>
            <?php if ($q !== ''): ?><div class="col-auto"><a class="btn btn-outline-brand" href="<?= url_to('admin.users') ?>">Atur ulang</a></div><?php endif ?>
        </div>
    </form>
    <p class="result-count"><?= (int) $total ?> pengguna</p>

    <div class="form-card p-3">
        <div class="table-responsive">
            <table class="table align-middle user-table mb-0">
                <thead><tr><th>Nama</th><th>Email</th><th>Role</th><th>Terdaftar</th><th>Ubah role</th></tr></thead>
                <tbody>
                <?php foreach ($users as $u): ?>
                    <tr>
                        <td><?= esc($u['name']) ?><?= (int) $u['id_user'] === $me ? ' <span class="small text-muted">(kamu)</span>' : '' ?></td>
                        <td><?= esc($u['email']) ?></td>
                        <td><span class="badge role-badge role-<?= esc($u['role'], 'attr') ?>"><?= esc(role_label($u['role'])) ?></span></td>
                        <td class="text-nowrap"><?= esc(tgl_id($u['created_at'])) ?></td>
                        <td>
                            <?php if ((int) $u['id_user'] === $me): ?>
                                <span class="small text-muted">Tidak bisa mengubah dirimu sendiri</span>
                            <?php else: ?>
                                <form class="role-form d-flex gap-2" action="<?= url_to('admin.users.role', $u['id_user']) ?>" method="post" data-nama="<?= esc($u['name'], 'attr') ?>" data-role="<?= esc($u['role'], 'attr') ?>">
                                    <?= csrf_field() ?>
                                    <label class="visually-hidden" for="role-<?= (int) $u['id_user'] ?>">Role untuk <?= esc($u['name']) ?></label>
                                    <select class="form-select form-select-sm" id="role-<?= (int) $u['id_user'] ?>" name="role">
                                        <?php foreach (['customer', 'operator', 'admin'] as $r): ?><option value="<?= $r ?>" <?= $r === $u['role'] ? 'selected' : '' ?>><?= role_label($r) ?></option><?php endforeach ?>
                                    </select>
                                    <button class="btn btn-sm btn-outline-brand" type="submit">Ubah</button>
                                </form>
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if (! $users): ?><tr><td colspan="5" class="text-center text-muted py-4">Tidak ada pengguna yang cocok.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($pager->getPageCount() > 1): ?><div class="mt-4 d-flex justify-content-center"><?= $pager->links('default', 'shopease') ?></div><?php endif ?>
</section>

<div class="modal fade" id="modalRole" tabindex="-1" aria-labelledby="modalRoleJudul" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title h5" id="modalRoleJudul">Konfirmasi ubah role</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button></div>
        <div class="modal-body" id="modalRoleIsi"></div>
        <div class="modal-footer"><button type="button" class="btn btn-outline-brand" data-bs-dismiss="modal">Batal</button><button type="button" class="btn btn-brand" id="modalRoleYa">Ya, ubah role</button></div>
    </div></div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    var modal = new bootstrap.Modal(document.getElementById('modalRole'));
    var aktif = null;
    document.querySelectorAll('.role-form').forEach(function (f) {
        f.addEventListener('submit', function (e) {
            var baru = f.querySelector('select').value;
            if (baru === f.dataset.role) { e.preventDefault(); return; }
            e.preventDefault();
            aktif = f;
            document.getElementById('modalRoleIsi').textContent = 'Ubah role ' + f.dataset.nama + ' dari ' + f.dataset.role + ' menjadi ' + baru + '?';
            modal.show();
        });
    });
    document.getElementById('modalRoleYa').addEventListener('click', function () { if (aktif) { aktif.submit(); } });
})();
</script>
<?= $this->endSection() ?>
