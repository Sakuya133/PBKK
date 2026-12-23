<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Booking<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head"><h1>Data Booking</h1></div>
    <?= view('partials/panel_nav') ?>
    <form class="row g-2 mb-3" method="get" action="<?= site_url('admin/bookings') ?>">
        <div class="col-md-4"><input class="form-control" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Kode booking, nama, atau email" aria-label="Cari"></div>
        <div class="col-md-3">
            <select class="form-select" name="event" aria-label="Acara"><option value="0">Semua acara</option>
                <?php foreach ($daftarEvent as $e): ?><option value="<?= $e['id'] ?>" <?= $event === (int) $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?></option><?php endforeach ?>
            </select></div>
        <div class="col-md-3">
            <select class="form-select" name="status" aria-label="Status"><option value="">Semua status</option>
                <?php foreach (['pending', 'paid', 'expired', 'cancelled', 'refunded'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach ?>
            </select></div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-marun" type="submit">Cari</button></div>
    </form>
    <div class="table-wrap table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Kode</th><th>Pembeli</th><th>Acara</th><th>Total</th><th>Status</th><th>Dipesan</th><th></th></tr></thead>
            <tbody>
            <?php if (! $booking): ?><tr><td colspan="7" class="text-center text-muted py-4">Tidak ada booking.</td></tr><?php endif ?>
            <?php foreach ($booking as $b): ?>
                <tr>
                    <td><code><?= esc($b['booking_code']) ?></code></td>
                    <td><?= esc($b['buyer_name']) ?><br><span class="small text-muted"><?= esc($b['buyer_email']) ?></span></td>
                    <td><?= esc($b['event_name']) ?></td>
                    <td class="text-nowrap"><?= esc(rupiah($b['total_amount'])) ?></td>
                    <td><?= badge_status($b['status']) ?></td>
                    <td class="small text-nowrap"><?= esc(tgl_jam($b['booking_date'])) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-marun" href="<?= site_url('admin/bookings/' . $b['booking_code']) ?>">Detail</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div class="mt-3"><?= $pager->links('default', 'bootstrap_full') ?></div>
</div>
<?= $this->endSection() ?>
