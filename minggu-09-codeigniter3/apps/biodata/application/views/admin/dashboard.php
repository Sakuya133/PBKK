<div class="d-sm-flex align-items-center justify-content-between mb-4">
    <h1 class="h3 mb-0 text-gray-800">Dashboard</h1>
    <a href="<?= site_url('admin/mahasiswa/tambah') ?>" class="btn btn-sm btn-primary shadow-sm"><i class="fas fa-plus fa-sm mr-1"></i>Tambah Mahasiswa</a>
</div>
<div class="row">
    <div class="col-xl-4 col-md-6 mb-4"><div class="card border-left-primary shadow h-100 py-2"><div class="card-body">
        <div class="row no-gutters align-items-center"><div class="col mr-2">
            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Total Mahasiswa</div>
            <div class="h4 mb-0 font-weight-bold text-gray-800" id="stat-total"><?= (int) $total ?></div></div>
            <div class="col-auto"><i class="fas fa-user-graduate fa-2x text-gray-300"></i></div></div>
    </div></div></div>
    <div class="col-xl-4 col-md-6 mb-4"><div class="card border-left-primary shadow h-100 py-2"><div class="card-body">
        <div class="row no-gutters align-items-center"><div class="col mr-2">
            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Angkatan Tercatat</div>
            <div class="h4 mb-0 font-weight-bold text-gray-800"><?= count($angkatan) ?></div></div>
            <div class="col-auto"><i class="fas fa-calendar-alt fa-2x text-gray-300"></i></div></div>
    </div></div></div>
    <div class="col-xl-4 col-md-6 mb-4"><div class="card border-left-primary shadow h-100 py-2"><div class="card-body">
        <div class="row no-gutters align-items-center"><div class="col mr-2">
            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">User Sistem</div>
            <div class="h4 mb-0 font-weight-bold text-gray-800"><?= (int) $jumlah_user ?></div></div>
            <div class="col-auto"><i class="fas fa-users fa-2x text-gray-300"></i></div></div>
    </div></div></div>
</div>
<div class="row">
    <div class="col-lg-7 mb-4"><div class="card shadow">
        <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Mahasiswa terbaru</h6></div>
        <div class="table-responsive"><table class="table table-sm mb-0">
            <thead><tr><th>NRP</th><th>Nama</th><th>Prodi</th></tr></thead>
            <tbody><?php foreach ($terbaru as $m): ?>
                <tr><td><?= html_escape($m->nrp) ?></td><td><?= html_escape($m->nama) ?></td><td><?= html_escape($m->prodi) ?></td></tr>
            <?php endforeach; ?></tbody>
        </table></div>
    </div></div>
    <div class="col-lg-5 mb-4"><div class="card shadow">
        <div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Jumlah per angkatan</h6></div>
        <div class="card-body">
            <?php foreach ($angkatan as $a): $pct = $total ? round($a->jumlah / $total * 100) : 0; ?>
                <h4 class="small font-weight-bold">Angkatan <?= (int) $a->angkatan ?> <span class="float-right"><?= (int) $a->jumlah ?></span></h4>
                <div class="progress mb-3"><div class="progress-bar" style="width: <?= $pct ?>%"></div></div>
            <?php endforeach; ?>
        </div>
    </div></div>
</div>
