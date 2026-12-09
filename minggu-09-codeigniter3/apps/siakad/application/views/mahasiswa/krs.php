<div class="d-sm-flex align-items-center justify-content-between mb-3">
    <h1 class="h3 mb-0 text-gray-800">Kartu Rencana Studi</h1>
    <span class="text-muted"><?= html_escape($periode->nama) ?></span>
</div>
<div class="row mb-3">
    <div class="col-md-4 mb-2"><div class="card shadow-sm h-100"><div class="card-body py-3">
        <div class="small text-muted">Status KRS</div>
        <div class="h5 mb-0"><?php $this->load->view('partials/badge_status', array('status' => $krs->status)); ?></div>
        <?php if ($krs->status === 'ditolak' && $krs->catatan): ?><div class="small text-danger mt-1">Catatan wali: <?= html_escape($krs->catatan) ?></div><?php endif; ?>
    </div></div></div>
    <div class="col-md-4 mb-2"><div class="card shadow-sm h-100"><div class="card-body py-3">
        <div class="small text-muted">Total SKS / batas</div>
        <div class="h5 mb-0" id="total-sks"><?= (int) $sks ?> / <?= (int) $batas ?></div>
        <div class="small text-muted"><?= $terakhir ? 'IP semester lalu ' . number_format($terakhir['ip'], 2) : 'Belum ada IP semester lalu' ?></div>
    </div></div></div>
    <div class="col-md-4 mb-2"><div class="card shadow-sm h-100"><div class="card-body py-3">
        <div class="small text-muted">Dosen wali</div>
        <div class="h6 mb-0"><?= html_escape($m->wali ?: '-') ?></div>
    </div></div></div>
</div>

<div class="card shadow mb-4">
    <div class="card-header d-flex justify-content-between align-items-center py-3">
        <h6 class="m-0 font-weight-bold text-primary">KRS saya</h6>
        <?php if ($bisa_ubah && $detail): ?>
            <?= form_open('krs/ajukan', array('class' => 'm-0')) ?>
                <button type="submit" class="btn btn-sm btn-primary" id="btn-ajukan">Ajukan ke dosen wali</button>
            <?= form_close() ?>
        <?php endif; ?>
    </div>
    <div class="table-responsive"><table class="table table-sm mb-0" id="tabel-krs">
        <thead class="thead-light"><tr><th>Kode</th><th>Mata kuliah</th><th>Kelas</th><th>Jadwal</th><th>Ruang</th><th>SKS</th><?php if ($bisa_ubah): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php if (!$detail): ?><tr><td colspan="7" class="text-center text-muted py-3">KRS masih kosong. Pilih kelas di bawah.</td></tr><?php endif; ?>
        <?php foreach ($detail as $d): ?>
            <tr>
                <td><?= html_escape($d->kode) ?></td><td><?= html_escape($d->matkul) ?></td><td><?= html_escape($d->kelas) ?></td>
                <td><?= html_escape($d->hari) ?> <?= substr($d->jam_mulai, 0, 5) ?>-<?= substr($d->jam_selesai, 0, 5) ?></td>
                <td><?= html_escape($d->ruang) ?></td><td><?= (int) $d->sks ?></td>
                <?php if ($bisa_ubah): ?><td class="text-right">
                    <?= form_open('krs/' . $d->id . '/hapus', array('class' => 'd-inline')) ?>
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Keluarkan"><i class="fas fa-times"></i></button>
                    <?= form_close() ?></td><?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>

<div class="card shadow mb-4">
    <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Kelas tersedia</h6></div>
    <div class="table-responsive"><table class="table table-sm table-hover mb-0" id="tabel-kelas">
        <thead class="thead-light"><tr><th>Kode</th><th>Mata kuliah</th><th>Kelas</th><th>Dosen</th><th>Jadwal</th><th>SKS</th><th>Terisi</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($kelas as $k): $penuh = $k->terisi >= $k->kuota; ?>
            <tr data-kelas="<?= html_escape($k->kode . '-' . $k->nama) ?>">
                <td><?= html_escape($k->kode) ?></td><td><?= html_escape($k->matkul) ?></td><td><?= html_escape($k->nama) ?></td>
                <td><?= html_escape($k->dosen) ?></td>
                <td class="text-nowrap"><?= html_escape($k->hari) ?> <?= substr($k->jam_mulai, 0, 5) ?>-<?= substr($k->jam_selesai, 0, 5) ?></td>
                <td><?= (int) $k->sks ?></td>
                <td><span class="<?= $penuh ? 'text-danger font-weight-bold' : '' ?>"><?= (int) $k->terisi ?>/<?= (int) $k->kuota ?></span></td>
                <td class="text-right">
                    <?php if (isset($ada_matkul[$k->kode])): ?><span class="badge badge-light">Sudah diambil</span>
                    <?php elseif ($bisa_ubah): ?>
                        <?= form_open('krs/tambah', array('class' => 'd-inline'), array('kelas_id' => $k->id)) ?>
                            <button type="submit" class="btn btn-sm btn-primary btn-ambil">Ambil</button>
                        <?= form_close() ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</div>
