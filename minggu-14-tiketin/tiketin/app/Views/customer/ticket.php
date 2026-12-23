<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Tiket <?= esc($t['ticket_code']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container section" style="max-width:860px">
    <div class="page-head d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1>E-Ticket</h1>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-marun" href="<?= site_url('customer/tickets') ?>">Tiket saya</a>
            <a class="btn btn-marun" href="<?= site_url('customer/tickets/' . $t['ticket_code'] . '/pdf') ?>"><i class="bi bi-download me-1" aria-hidden="true"></i>Unduh PDF</a>
        </div>
    </div>
    <div class="etiket">
        <div class="etiket-utama">
            <div class="brand-tag">TIKETIN &middot; ADMIT ONE</div>
            <h3><?= esc($t['event_name']) ?></h3>
            <dl>
                <dt>Kategori</dt><dd><?= esc($t['ticket_name']) ?></dd>
                <dt>Nama peserta</dt><dd><?= esc($t['attendee_name']) ?></dd>
                <dt>Tanggal</dt><dd><?= esc(tgl_id($t['event_date'])) ?></dd>
                <dt>Jam</dt><dd><?= esc(substr($t['start_time'], 0, 5)) ?> sampai <?= esc(substr($t['end_time'], 0, 5)) ?> WIB</dd>
                <dt>Lokasi</dt><dd><?= esc($t['venue']) ?>, <?= esc($t['address']) ?></dd>
                <dt>Booking</dt><dd><?= esc($t['booking_code']) ?></dd>
                <dt>Status</dt><dd><?= badge_status($t['status']) ?></dd>
            </dl>
        </div>
        <div class="etiket-stub">
            <img src="<?= $qr ?>" alt="QR Code tiket <?= esc($t['ticket_code'], 'attr') ?>">
            <div class="kode"><?= esc($t['ticket_code']) ?></div>
            <div class="small">Tunjukkan QR ini ke petugas</div>
        </div>
    </div>
    <?php if ($t['status'] === 'used'): ?><div class="alert alert-secondary">Tiket ini sudah dipakai untuk masuk.</div><?php endif ?>
    <?php if ($t['status'] === 'cancelled'): ?><div class="alert alert-danger">Tiket ini dibatalkan dan tidak berlaku.</div><?php endif ?>
</div>
<?= $this->endSection() ?>
