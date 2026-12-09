<?php $adm = $user['role'] === 'admin'; ?>
<div class="d-sm-flex align-items-center justify-content-between mb-3">
    <h1 class="h3 mb-0 text-gray-800">Data Mahasiswa</h1>
    <a href="<?= site_url('admin/mahasiswa/tambah') ?>" class="btn btn-primary btn-sm shadow-sm" id="btn-tambah"><i class="fas fa-plus fa-sm mr-1"></i>Tambah</a>
</div>
<div class="card shadow mb-4">
    <div class="card-header py-3">
        <form method="get" action="<?= site_url('admin/mahasiswa') ?>" class="form-inline">
            <div class="input-group input-group-sm w-100" style="max-width:420px">
                <input type="search" name="q" value="<?= html_escape($q) ?>" class="form-control" placeholder="Cari nama, NRP, atau prodi" aria-label="Cari">
                <div class="input-group-append">
                    <button class="btn btn-primary" type="submit"><i class="fas fa-search fa-sm"></i></button>
                    <?php if ($q !== ''): ?><a href="<?= site_url('admin/mahasiswa') ?>" class="btn btn-outline-secondary">Reset</a><?php endif; ?>
                </div>
            </div>
        </form>
    </div>
    <div class="table-responsive">
        <table class="table table-hover mb-0" id="tabel-mahasiswa">
            <thead class="thead-light"><tr>
                <th style="width:3rem">#</th><th></th><th>NRP</th><th>Nama</th><th>Prodi</th><th>Angkatan</th><th class="text-right">Aksi</th>
            </tr></thead>
            <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Tidak ada data<?= $q !== '' ? ' untuk "' . html_escape($q) . '"' : '' ?>.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $i => $m): ?>
                <tr>
                    <td><?= $mulai + $i + 1 ?></td>
                    <td style="width:3rem"><?php $this->load->view('admin/mahasiswa/_avatar', array('m' => $m, 'ukuran' => 32)); ?></td>
                    <td><?= html_escape($m->nrp) ?></td>
                    <td><a href="<?= site_url('admin/mahasiswa/' . $m->id) ?>"><?= html_escape($m->nama) ?></a></td>
                    <td><?= html_escape($m->prodi) ?></td>
                    <td><?= (int) $m->angkatan ?></td>
                    <td class="text-right text-nowrap">
                        <a href="<?= site_url('admin/mahasiswa/' . $m->id) ?>" class="btn btn-sm btn-outline-secondary" title="Detail"><i class="fas fa-eye"></i></a>
                        <a href="<?= site_url('admin/mahasiswa/' . $m->id . '/edit') ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-pen"></i></a>
                        <?php if ($adm): ?>
                        <button type="button" class="btn btn-sm btn-outline-danger btn-hapus" title="Hapus"
                            data-action="<?= site_url('admin/mahasiswa/' . $m->id . '/hapus') ?>" data-nama="<?= html_escape($m->nama) ?>"><i class="fas fa-trash"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer d-flex flex-column flex-md-row justify-content-between align-items-center">
        <span class="small text-muted mb-2 mb-md-0">Menampilkan <?= $rows ? $mulai + 1 : 0 ?>&ndash;<?= $mulai + count($rows) ?> dari <?= (int) $total ?> data</span>
        <nav aria-label="Halaman"><?= $pagination ?></nav>
    </div>
</div>
<?php if ($adm) $this->load->view('admin/mahasiswa/_modal_hapus'); ?>
