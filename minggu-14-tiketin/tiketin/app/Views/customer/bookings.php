<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Pesanan Saya<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container section">
    <div class="page-head"><h1>Pesanan Saya</h1></div>
    <?php if (! $booking): ?>
        <div class="empty-state"><i class="bi bi-bag" aria-hidden="true"></i><p>Kamu belum punya pesanan.</p><a class="btn btn-marun" href="<?= site_url('events') ?>">Cari acara</a></div>
    <?php else: ?>
    <div class="table-wrap table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Kode</th><th>Acara</th><th>Total</th><th>Status</th><th>Dipesan</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($booking as $b): ?>
                <tr>
                    <td><code><?= esc($b['booking_code']) ?></code></td>
                    <td><?= esc($b['event_name']) ?></td>
                    <td class="text-nowrap"><?= esc(rupiah($b['total_amount'])) ?></td>
                    <td><?= badge_status($b['status']) ?></td>
                    <td class="text-nowrap small"><?= esc(tgl_jam($b['booking_date'])) ?></td>
                    <td class="text-end"><a class="btn btn-sm btn-outline-marun" href="<?= site_url('customer/bookings/' . $b['booking_code']) ?>">Detail</a></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div class="mt-3"><?= $pager->links('default', 'bootstrap_full') ?></div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
