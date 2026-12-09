<?php $adm = $user['role'] === 'admin'; ?>
<div class="d-sm-flex align-items-center justify-content-between mb-3">
    <h1 class="h3 mb-0 text-gray-800">Detail Mahasiswa</h1>
    <div>
        <a href="<?= site_url('admin/mahasiswa') ?>" class="btn btn-sm btn-outline-secondary">Kembali</a>
        <a href="<?= site_url('admin/mahasiswa/' . $m->id . '/edit') ?>" class="btn btn-sm btn-primary">Edit</a>
        <?php if ($adm): ?>
        <button type="button" class="btn btn-sm btn-danger btn-hapus" data-action="<?= site_url('admin/mahasiswa/' . $m->id . '/hapus') ?>" data-nama="<?= html_escape($m->nama) ?>">Hapus</button>
        <?php endif; ?>
    </div>
</div>
<div class="card shadow"><div class="card-body"><div class="row">
    <div class="col-md-3 text-center mb-3"><?php $this->load->view('admin/mahasiswa/_avatar', array('m' => $m, 'ukuran' => 140)); ?></div>
    <div class="col-md-9"><dl class="row mb-0">
        <dt class="col-sm-3">NRP</dt><dd class="col-sm-9"><?= html_escape($m->nrp) ?></dd>
        <dt class="col-sm-3">Nama</dt><dd class="col-sm-9"><?= html_escape($m->nama) ?></dd>
        <dt class="col-sm-3">Program studi</dt><dd class="col-sm-9"><?= html_escape($m->prodi) ?></dd>
        <dt class="col-sm-3">Angkatan</dt><dd class="col-sm-9"><?= (int) $m->angkatan ?></dd>
        <dt class="col-sm-3">Email</dt><dd class="col-sm-9"><?= html_escape($m->email) ?></dd>
        <dt class="col-sm-3">No. HP</dt><dd class="col-sm-9"><?= html_escape($m->no_hp ?: '-') ?></dd>
        <dt class="col-sm-3">Alamat</dt><dd class="col-sm-9"><?= html_escape($m->alamat ?: '-') ?></dd>
        <dt class="col-sm-3">Dibuat</dt><dd class="col-sm-9"><?= html_escape($m->created_at) ?></dd>
        <dt class="col-sm-3">Diperbarui</dt><dd class="col-sm-9"><?= html_escape($m->updated_at ?: '-') ?></dd>
    </dl></div>
</div></div></div>
<?php if ($adm) $this->load->view('admin/mahasiswa/_modal_hapus'); ?>
