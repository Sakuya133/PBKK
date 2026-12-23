<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Riwayat Pembayaran<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container section">
    <div class="page-head"><h1>Riwayat Pembayaran</h1></div>
    <?php if (! $pembayaran): ?>
        <div class="empty-state"><i class="bi bi-credit-card" aria-hidden="true"></i><p>Belum ada pembayaran.</p></div>
    <?php else: ?>
    <div class="table-wrap table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Referensi</th><th>Booking</th><th>Acara</th><th>Metode</th><th>Jumlah</th><th>Status</th><th>Dibayar</th></tr></thead>
            <tbody>
            <?php foreach ($pembayaran as $p): ?>
                <tr>
                    <td><code><?= esc($p['payment_reference']) ?></code></td>
                    <td><a href="<?= site_url('customer/bookings/' . $p['booking_code']) ?>"><?= esc($p['booking_code']) ?></a></td>
                    <td><?= esc($p['event_name']) ?></td>
                    <td><?= esc(\App\Models\PaymentModel::METODE[$p['payment_method']] ?? $p['payment_method']) ?></td>
                    <td class="text-nowrap"><?= esc(rupiah($p['amount'])) ?></td>
                    <td><?= badge_status($p['payment_status']) ?></td>
                    <td class="small text-nowrap"><?= $p['paid_at'] ? esc(tgl_jam($p['paid_at'])) : '-' ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
