<div class="d-sm-flex align-items-center justify-content-between mb-3">
    <h1 class="h3 mb-0 text-gray-800">KRS <?= html_escape($krs->mahasiswa) ?> <small class="text-muted"><?= html_escape($krs->nrp) ?></small></h1>
    <a href="<?= site_url('perwalian') ?>" class="btn btn-sm btn-outline-secondary">Kembali</a>
</div>
<p>Periode <?= html_escape($krs->periode) ?> &middot; Status <?php $this->load->view('partials/badge_status', array('status' => $krs->status)); ?> &middot; Total <strong><?= (int) $sks ?> SKS</strong></p>
<div class="card shadow mb-4"><div class="table-responsive"><table class="table table-sm mb-0">
    <thead class="thead-light"><tr><th>Kode</th><th>Mata kuliah</th><th>Kelas</th><th>Dosen</th><th>Jadwal</th><th>SKS</th></tr></thead>
    <tbody><?php foreach ($detail as $d): ?>
        <tr><td><?= html_escape($d->kode) ?></td><td><?= html_escape($d->matkul) ?></td><td><?= html_escape($d->kelas) ?></td><td><?= html_escape($d->dosen) ?></td>
            <td><?= html_escape($d->hari) ?> <?= substr($d->jam_mulai, 0, 5) ?>-<?= substr($d->jam_selesai, 0, 5) ?></td><td><?= (int) $d->sks ?></td></tr>
    <?php endforeach; ?></tbody>
</table></div></div>
<?php if ($krs->status === 'diajukan'): ?>
<div class="row"><div class="col-md-6">
    <div class="card shadow mb-4"><div class="card-body">
        <?= form_open('perwalian/' . $krs->id . '/setujui', array('class' => 'mb-3')) ?>
            <button type="submit" class="btn btn-success btn-block" id="btn-setujui"><i class="fas fa-check mr-1"></i>Setujui KRS</button>
        <?= form_close() ?>
        <?= form_open('perwalian/' . $krs->id . '/tolak') ?>
            <div class="form-group"><label for="catatan">Catatan penolakan</label><textarea class="form-control" id="catatan" name="catatan" rows="2"></textarea></div>
            <button type="submit" class="btn btn-outline-danger btn-block" id="btn-tolak">Tolak KRS</button>
        <?= form_close() ?>
    </div></div>
</div></div>
<?php endif; ?>
