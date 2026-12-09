<h1 class="h3 mb-1 text-gray-800">Kelas Saya</h1>
<p class="text-muted mb-3">Periode <?= $periode ? html_escape($periode->nama) : '-' ?></p>
<div class="card shadow"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead class="thead-light"><tr><th>Kode</th><th>Mata kuliah</th><th>Kelas</th><th>Jadwal</th><th>Ruang</th><th>Peserta (disetujui)</th><th></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="7" class="text-center text-muted py-3">Tidak ada kelas.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <tr><td><?= html_escape($r->kode) ?></td><td><?= html_escape($r->matkul) ?></td><td><?= html_escape($r->nama) ?></td>
            <td><?= html_escape($r->hari) ?> <?= substr($r->jam_mulai, 0, 5) ?>-<?= substr($r->jam_selesai, 0, 5) ?></td><td><?= html_escape($r->ruang) ?></td>
            <td><?= (int) $r->peserta ?>/<?= (int) $r->kuota ?></td>
            <td class="text-right"><a class="btn btn-sm btn-primary" href="<?= site_url('kelas-saya/' . $r->id) ?>">Peserta dan nilai</a></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
