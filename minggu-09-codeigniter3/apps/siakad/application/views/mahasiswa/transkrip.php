<div class="print-head d-none"><h2>Transkrip Akademik</h2><div>Sistem Informasi Akademik &middot; Tugas PBKK</div></div>
<div class="d-sm-flex align-items-center justify-content-between mb-3 no-print">
    <h1 class="h3 mb-0 text-gray-800">Transkrip</h1>
    <button class="btn btn-sm btn-outline-primary" id="btn-cetak" onclick="window.print()"><i class="fas fa-print mr-1"></i>Cetak</button>
</div>
<div class="card shadow mb-4"><div class="card-body">
    <dl class="row mb-0">
        <dt class="col-sm-2">Nama</dt><dd class="col-sm-4"><?= html_escape($m->nama) ?></dd>
        <dt class="col-sm-2">NRP</dt><dd class="col-sm-4"><?= html_escape($m->nrp) ?></dd>
        <dt class="col-sm-2">Program studi</dt><dd class="col-sm-4"><?= html_escape($m->prodi) ?></dd>
        <dt class="col-sm-2">Angkatan</dt><dd class="col-sm-4"><?= (int) $m->angkatan ?></dd>
    </dl>
</div></div>
<div class="card shadow mb-4"><div class="table-responsive"><table class="table table-sm mb-0" id="tabel-transkrip">
    <thead class="thead-light"><tr><th>Periode</th><th>Kode</th><th>Mata kuliah</th><th class="text-center">SKS</th><th class="text-center">Nilai</th><th class="text-center">Bobot</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr><td><?= html_escape($r->periode) ?></td><td><?= html_escape($r->kode) ?></td><td><?= html_escape($r->nama) ?></td>
            <td class="text-center"><?= (int) $r->sks ?></td><td class="text-center"><?= html_escape($r->nilai) ?></td>
            <td class="text-center"><?= number_format(Akademik_model::$bobot_huruf[$r->nilai], 1) ?></td></tr>
    <?php endforeach; ?>
    </tbody>
    <tfoot><tr class="font-weight-bold"><td colspan="3">Total SKS dan IPK</td><td class="text-center"><?= (int) $ipk['sks'] ?></td><td colspan="2" class="text-center" id="ipk">IPK <?= $ipk['ip'] === NULL ? '-' : number_format($ipk['ip'], 2) ?></td></tr></tfoot>
</table></div></div>
