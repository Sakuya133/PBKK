<h1 class="h4 mb-3">Dashboard</h1>
<div class="row g-3 mb-4">
    <?php foreach (array(array('Total pesanan', $r['total'], 'receipt'), array('Menunggu pembayaran', $r['menunggu'], 'hourglass-half'),
        array('Sedang diproses', $r['diproses'], 'cogs'), array('Omzet (Diproses, Dikirim, Selesai)', rupiah($r['omzet']), 'wallet')) as $s): ?>
    <div class="col-6 col-xl-3"><div class="card stat-card h-100"><div class="card-body d-flex justify-content-between align-items-center">
        <div><div class="small text-muted"><?= html_escape($s[0]) ?></div><div class="fs-4 fw-bold"><?= html_escape($s[1]) ?></div></div>
        <i class="fas fa-<?= $s[2] ?> fa-lg text-brand"></i></div></div></div>
    <?php endforeach; ?>
</div>
<div class="row g-3">
    <div class="col-lg-7"><div class="card"><div class="card-body"><h2 class="h6">Pesanan terbaru</h2>
        <table class="table table-sm mb-0"><thead><tr><th>Kode</th><th>Pelanggan</th><th>Total</th><th>Status</th></tr></thead><tbody>
        <?php foreach ($terbaru as $p): ?><tr><td><a href="<?= site_url('admin/pesanan/' . $p->id) ?>"><?= html_escape($p->kode) ?></a></td><td><?= html_escape($p->pelanggan) ?></td><td><?= rupiah($p->total) ?></td><td><?= badge_status($p->status) ?></td></tr><?php endforeach; ?>
        </tbody></table></div></div></div>
    <div class="col-lg-5"><div class="card"><div class="card-body"><h2 class="h6">Stok menipis (5 atau kurang)</h2>
        <?php if (!$menipis): ?><p class="text-muted mb-0">Semua stok aman.</p><?php endif; ?>
        <ul class="list-group list-group-flush"><?php foreach ($menipis as $m): ?>
            <li class="list-group-item d-flex justify-content-between px-0"><span><?= html_escape($m->nama) ?></span><span class="badge bg-<?= $m->stok < 1 ? 'danger' : 'warning text-dark' ?>"><?= (int) $m->stok ?></span></li>
        <?php endforeach; ?></ul></div></div></div>
</div>
