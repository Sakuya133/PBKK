<div class="d-sm-flex align-items-center justify-content-between mb-3">
    <h1 class="h3 mb-0 text-gray-800"><?= html_escape($kelas->kode . ' ' . $kelas->matkul) ?> <small class="text-muted">kelas <?= html_escape($kelas->nama) ?></small></h1>
    <a href="<?= site_url('kelas-saya') ?>" class="btn btn-sm btn-outline-secondary">Kembali</a>
</div>
<div class="card shadow">
<?= form_open('kelas-saya/' . $kelas->id . '/nilai', array('id' => 'form-nilai')) ?>
<div class="table-responsive"><table class="table mb-0" id="tabel-peserta">
    <thead class="thead-light"><tr><th>NRP</th><th>Nama</th><th style="width:140px">Nilai</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="3" class="text-center text-muted py-3">Belum ada peserta dengan KRS disetujui.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <tr><td><?= html_escape($r->nrp) ?></td><td><?= html_escape($r->nama) ?></td>
            <td><select class="form-control form-control-sm" name="nilai[<?= (int) $r->id ?>]" aria-label="Nilai <?= html_escape($r->nama) ?>">
                <option value="">-</option>
                <?php foreach ($huruf as $h): ?><option value="<?= $h ?>" <?= $r->nilai === $h ? 'selected' : '' ?>><?= $h ?></option><?php endforeach; ?>
            </select></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div>
<?php if ($rows): ?><div class="card-footer text-right"><button type="submit" class="btn btn-primary" id="btn-simpan-nilai">Simpan nilai</button></div><?php endif; ?>
<?= form_close() ?>
</div>
