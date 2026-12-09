<div class="d-sm-flex align-items-center justify-content-between mb-3">
    <h1 class="h3 mb-0 text-gray-800">Kelola User</h1>
    <a href="<?= site_url('admin/users/tambah') ?>" class="btn btn-primary btn-sm shadow-sm"><i class="fas fa-plus fa-sm mr-1"></i>Tambah User</a>
</div>
<div class="card shadow"><div class="table-responsive"><table class="table mb-0">
    <thead class="thead-light"><tr><th>Username</th><th>Nama</th><th>Role</th><th>Dibuat</th><th class="text-right">Aksi</th></tr></thead>
    <tbody><?php foreach ($rows as $u): ?>
        <tr>
            <td><?= html_escape($u->username) ?></td><td><?= html_escape($u->nama) ?></td>
            <td><span class="badge badge-<?= $u->role === 'admin' ? 'primary' : 'secondary' ?>"><?= html_escape($u->role) ?></span></td>
            <td><?= html_escape($u->created_at) ?></td>
            <td class="text-right text-nowrap">
                <a href="<?= site_url('admin/users/' . $u->id . '/edit') ?>" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen"></i></a>
                <?php if ((int) $u->id !== (int) $user['id']): ?>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-hapus" data-action="<?= site_url('admin/users/' . $u->id . '/hapus') ?>" data-nama="<?= html_escape($u->username) ?>"><i class="fas fa-trash"></i></button>
                <?php endif; ?>
            </td>
        </tr>
    <?php endforeach; ?></tbody>
</table></div></div>
<?php $this->load->view('admin/mahasiswa/_modal_hapus'); ?>
