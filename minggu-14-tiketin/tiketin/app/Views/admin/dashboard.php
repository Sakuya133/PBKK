<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Dashboard<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head"><h1>Dashboard <?= peran() === 'organizer' ? 'Organizer' : 'Admin' ?></h1></div>
    <?= view('partials/panel_nav') ?>
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg"><div class="stat-card"><div class="angka"><?= (int) $jumlahAcara ?></div><div class="label">Acara</div></div></div>
        <div class="col-6 col-lg"><div class="stat-card"><div class="angka"><?= (int) $terjual ?></div><div class="label">Tiket terjual</div></div></div>
        <div class="col-6 col-lg"><div class="stat-card marun"><div class="angka" style="font-size:1.35rem"><?= esc(rupiah($pendapatan)) ?></div><div class="label">Pendapatan (lunas)</div></div></div>
        <div class="col-6 col-lg"><div class="stat-card"><div class="angka"><?= (int) $pending ?></div><div class="label">Booking pending</div></div></div>
        <div class="col-6 col-lg"><div class="stat-card"><div class="angka"><?= (int) $masuk ?></div><div class="label">Sudah check-in</div></div></div>
        <?php if ($jumlahCustomer !== null): ?><div class="col-6 col-lg"><div class="stat-card"><div class="angka"><?= (int) $jumlahCustomer ?></div><div class="label">Customer</div></div></div><?php endif ?>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-lg-8"><div class="panel-card"><h2 class="h6">Tiket terjual, 14 hari terakhir</h2><div class="grafik-box"><canvas id="g-hari" aria-label="Grafik tiket terjual per hari" role="img"></canvas></div></div></div>
        <div class="col-lg-4"><div class="panel-card"><h2 class="h6">Status booking</h2><div class="grafik-box"><canvas id="g-status" aria-label="Grafik status booking" role="img"></canvas></div></div></div>
        <div class="col-12"><div class="panel-card"><h2 class="h6">Pendapatan per acara</h2><div class="grafik-box"><canvas id="g-acara" aria-label="Grafik pendapatan per acara" role="img"></canvas></div></div></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="panel-card"><h2 class="h6">Booking terbaru</h2>
                <?php if (! $terbaru): ?><p class="text-muted mb-0">Belum ada booking.</p><?php endif ?>
                <?php foreach ($terbaru as $b): ?>
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">
                        <div><a href="<?= site_url('admin/bookings/' . $b['booking_code']) ?>"><code><?= esc($b['booking_code']) ?></code></a> <?= esc($b['buyer_name']) ?><br><span class="small text-muted"><?= esc($b['event_name']) ?></span></div>
                        <div class="text-end"><?= esc(rupiah($b['total_amount'])) ?><br><?= badge_status($b['status']) ?></div>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="panel-card"><h2 class="h6">Tiket hampir habis</h2>
                <?php if (! $menipis): ?><p class="text-muted mb-0">Tidak ada.</p><?php endif ?>
                <?php foreach ($menipis as $m): ?>
                    <div class="d-flex justify-content-between border-bottom py-2"><span><?= esc($m['event_name']) ?><br><span class="small text-muted"><?= esc($m['ticket_name']) ?></span></span><span class="badge text-bg-warning align-self-center">Sisa <?= max((int) $m['sisa'], 0) ?></span></div>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script src="<?= base_url('assets/js/chart.umd.js') ?>"></script>
<script>
(function () {
    var g = <?= json_encode($grafik, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    var marun = '#7a1f2b', emas = '#c9a227', palet = ['#7a1f2b', '#c9a227', '#a8551f', '#561520', '#d9a79b', '#6b5a5c'];
    Chart.defaults.font.family = 'Poppins, sans-serif';
    Chart.defaults.color = '#6b5a5c';
    Chart.defaults.animation = false;
    var rp = function (v) { return 'Rp' + Number(v).toLocaleString('id-ID'); };
    var warnaStatus = { paid: '#1e7a46', pending: '#c9a227', expired: '#8a7b7d', cancelled: '#561520', refunded: '#a8551f' };

    new Chart(document.getElementById('g-hari'), { type: 'line',
        data: { labels: g.hari.label, datasets: [{ label: 'Tiket terjual', data: g.hari.data, borderColor: marun, backgroundColor: 'rgba(122,31,43,.12)', fill: true, tension: .3, pointRadius: 3 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } }, scales: { y: { beginAtZero: true, ticks: { precision: 0 } } } } });

    new Chart(document.getElementById('g-status'), { type: 'doughnut',
        data: { labels: g.status.label, datasets: [{ data: g.status.data, backgroundColor: g.status.label.map(function (s) { return warnaStatus[s] || '#6b5a5c'; }) }] },
        options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } } });

    new Chart(document.getElementById('g-acara'), { type: 'bar',
        data: { labels: g.acara.label, datasets: [{ label: 'Pendapatan', data: g.acara.data, backgroundColor: palet }] },
        options: { maintainAspectRatio: false, indexAxis: 'y', plugins: { legend: { display: false }, tooltip: { callbacks: { label: function (c) { return rp(c.parsed.x); } } } },
                   scales: { x: { beginAtZero: true, ticks: { callback: function (v) { return rp(v); } } },
                            y: { ticks: { callback: function (v) { var s = this.getLabelForValue(v); return s.length > 26 ? s.slice(0, 25) + '...' : s; } } } } } });
})();
</script>
<?= $this->endSection() ?>
