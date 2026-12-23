<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Dashboard<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container section">
    <div class="page-head"><h1>Halo, <?= esc(explode(' ', (string) session('name'))[0]) ?></h1></div>
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3"><div class="stat-card marun"><div class="angka"><?= (int) ($hitung['paid'] ?? 0) ?></div><div class="label">Pesanan lunas</div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="angka"><?= (int) ($hitung['pending'] ?? 0) ?></div><div class="label">Menunggu pembayaran</div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="angka"><?= (int) ($hitung['expired'] ?? 0) ?></div><div class="label">Kedaluwarsa</div></div></div>
        <div class="col-6 col-lg-3"><div class="stat-card"><div class="angka"><?= (int) ($hitung['cancelled'] ?? 0) ?></div><div class="label">Dibatalkan</div></div></div>
    </div>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="panel-card">
                <h2 class="h5">Tiket aktif</h2>
                <?php if (! $tiketAktif): ?><p class="text-muted mb-0">Belum ada tiket aktif.</p><?php endif ?>
                <?php foreach ($tiketAktif as $t): ?>
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">
                        <div><strong><?= esc($t['event_name']) ?></strong><br><span class="small text-muted"><?= esc(tgl_id($t['event_date'], false)) ?>, <?= esc($t['venue']) ?></span></div>
                        <a class="btn btn-sm btn-marun" href="<?= site_url('customer/tickets/' . $t['ticket_code']) ?>">Buka</a>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="panel-card">
                <h2 class="h5">Pesanan terbaru</h2>
                <?php if (! $terbaru): ?><p class="text-muted mb-0">Belum ada pesanan.</p><?php endif ?>
                <?php foreach ($terbaru as $b): ?>
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2 gap-2">
                        <div><strong><?= esc($b['event_name']) ?></strong><br><span class="small text-muted"><code><?= esc($b['booking_code']) ?></code> <?= esc(rupiah($b['total_amount'])) ?></span></div>
                        <div class="text-end"><?= badge_status($b['status']) ?><br><a class="small" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>">Detail</a></div>
                    </div>
                <?php endforeach ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
