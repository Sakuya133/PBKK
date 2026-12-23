<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Tiket Saya<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container section">
    <div class="page-head"><h1>Tiket Saya</h1></div>
    <?php if (! $tiket): ?>
        <div class="empty-state"><i class="bi bi-ticket-perforated" aria-hidden="true"></i><p>Belum ada e-ticket. Tiket terbit otomatis setelah pembayaran lunas.</p><a class="btn btn-marun" href="<?= site_url('events') ?>">Cari acara</a></div>
    <?php endif ?>
    <div class="row g-3">
        <?php foreach ($tiket as $t): ?>
            <div class="col-md-6 col-lg-4">
                <div class="panel-card h-100">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <span class="chip"><?= esc($t['ticket_name']) ?></span><?= badge_status($t['status']) ?>
                    </div>
                    <h2 class="h6 mb-1"><?= esc($t['event_name']) ?></h2>
                    <div class="small text-muted mb-1"><i class="bi bi-calendar-event" aria-hidden="true"></i> <?= esc(tgl_id($t['event_date'], false)) ?>, <?= esc(substr($t['start_time'], 0, 5)) ?> WIB</div>
                    <div class="small text-muted mb-2"><i class="bi bi-person" aria-hidden="true"></i> <?= esc($t['attendee_name']) ?></div>
                    <code class="small"><?= esc($t['ticket_code']) ?></code>
                    <div class="d-flex gap-2 mt-3">
                        <a class="btn btn-sm btn-marun flex-fill" href="<?= site_url('customer/tickets/' . $t['ticket_code']) ?>">Lihat QR</a>
                        <a class="btn btn-sm btn-outline-marun flex-fill" href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>">Unduh PDF</a>
                    </div>
                </div>
            </div>
        <?php endforeach ?>
    </div>
</div>
<?= $this->endSection() ?>
