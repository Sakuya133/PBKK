<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>E-Tiket<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head"><h1>Data E-Tiket</h1></div>
    <?= view('partials/panel_nav') ?>
    <form class="row g-2 mb-3" method="get" action="<?= site_url('admin/etickets') ?>">
        <div class="col-md-5"><input class="form-control" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Kode tiket, nama peserta, atau kode booking" aria-label="Cari"></div>
        <div class="col-md-3">
            <select class="form-select" name="status" aria-label="Status"><option value="">Semua status</option>
                <?php foreach (['valid' => 'Valid', 'used' => 'Used', 'cancelled' => 'Cancelled'] as $k => $v): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option><?php endforeach ?>
            </select></div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-marun" type="submit">Cari</button></div>
    </form>
    <div class="table-wrap table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Kode tiket</th><th>Peserta</th><th>Acara</th><th>Kategori</th><th>Booking</th><th>Status</th><th>Terbit</th></tr></thead>
            <tbody>
            <?php if (! $tiket): ?><tr><td colspan="7" class="text-center text-muted py-4">Tidak ada e-tiket.</td></tr><?php endif ?>
            <?php foreach ($tiket as $t): ?>
                <tr><td><code><?= esc($t['ticket_code']) ?></code></td><td><?= esc($t['attendee_name']) ?></td><td><?= esc($t['event_name']) ?></td><td><?= esc($t['ticket_name']) ?></td>
                    <td><a href="<?= site_url('admin/bookings/' . $t['booking_code']) ?>"><?= esc($t['booking_code']) ?></a></td><td><?= badge_status($t['status']) ?></td><td class="small text-nowrap"><?= esc(tgl_jam($t['issued_at'])) ?></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
