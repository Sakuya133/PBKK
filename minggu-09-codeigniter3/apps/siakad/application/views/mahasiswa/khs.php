<div class="print-head d-none"><h2>Kartu Hasil Studi</h2><div>Sistem Informasi Akademik &middot; Tugas PBKK</div></div>
<div class="d-sm-flex align-items-center justify-content-between mb-3 no-print">
    <h1 class="h3 mb-0 text-gray-800">Kartu Hasil Studi</h1>
    <div class="d-flex">
        <form method="get" action="<?= site_url('khs') ?>" class="form-inline mr-2">
            <select name="periode" class="form-control form-control-sm" onchange="this.form.submit()" aria-label="Periode">
                <?php foreach ($periode as $p): ?>
                    <option value="<?= $p->id ?>" <?= $terpilih && $terpilih->id == $p->id ? 'selected' : '' ?>><?= html_escape($p->nama) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <button class="btn btn-sm btn-outline-primary" onclick="window.print()"><i class="fas fa-print mr-1"></i>Cetak</button>
    </div>
</div>
<div class="card shadow mb-4"><div class="card-body">
    <dl class="row mb-0">
        <dt class="col-sm-2">Nama</dt><dd class="col-sm-4"><?= html_escape($m->nama) ?></dd>
        <dt class="col-sm-2">NRP</dt><dd class="col-sm-4"><?= html_escape($m->nrp) ?></dd>
        <dt class="col-sm-2">Program studi</dt><dd class="col-sm-4"><?= html_escape($m->prodi) ?></dd>
        <dt class="col-sm-2">Periode</dt><dd class="col-sm-4"><?= $terpilih ? html_escape($terpilih->nama) : '-' ?></dd>
    </dl>
</div></div>
<div class="card shadow mb-4"><div class="table-responsive"><table class="table mb-0" id="tabel-khs">
    <thead class="thead-light"><tr><th>Kode</th><th>Mata kuliah</th><th>SKS</th><th>Nilai</th><th>Bobot</th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="5" class="text-center text-muted py-3">Belum ada data.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): ?>
        <tr><td><?= html_escape($r->kode) ?></td><td><?= html_escape($r->nama) ?></td><td><?= (int) $r->sks ?></td>
            <td><?= html_escape($r->nilai ?: '-') ?></td><td><?= $r->nilai ? number_format(Akademik_model::$bobot_huruf[$r->nilai], 1) : '-' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
<div class="row">
    <div class="col-md-4 mb-3"><div class="card border-left-primary shadow-sm"><div class="card-body py-3">
        <div class="small text-muted">IP Semester</div><div class="h4 mb-0" id="ips"><?= $ips['ip'] === NULL ? '-' : number_format($ips['ip'], 2) ?></div>
        <div class="small text-muted"><?= (int) $ips['sks'] ?> SKS dinilai</div></div></div></div>
    <div class="col-md-4 mb-3"><div class="card border-left-primary shadow-sm"><div class="card-body py-3">
        <div class="small text-muted">IPK</div><div class="h4 mb-0" id="ipk"><?= $ipk['ip'] === NULL ? '-' : number_format($ipk['ip'], 2) ?></div>
        <div class="small text-muted"><?= (int) $ipk['sks'] ?> SKS kumulatif</div></div></div></div>
</div>
<p class="small text-muted">Rumus: IP = jumlah (bobot x SKS) dibagi jumlah SKS. A=4, AB=3,5, B=3, BC=2,5, C=2, D=1, E=0.</p>
