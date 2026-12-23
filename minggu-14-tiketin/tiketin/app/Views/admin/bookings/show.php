<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Booking <?= esc($booking['booking_code']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1>Booking <code><?= esc($booking['booking_code']) ?></code> <?= badge_status($booking['status']) ?></h1>
        <a class="btn btn-outline-marun" href="<?= site_url('admin/bookings') ?>">Kembali</a>
    </div>
    <?= view('partials/panel_nav') ?>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="panel-card mb-4">
                <h2 class="h5"><?= esc($booking['event_name']) ?></h2>
                <dl class="small">
                    <dt>Pembeli</dt><dd><?= esc($booking['buyer_name']) ?>, <?= esc($booking['buyer_email']) ?>, <?= esc($booking['buyer_phone']) ?></dd>
                    <dt>Dipesan</dt><dd><?= esc(tgl_jam($booking['booking_date'])) ?></dd>
                    <dt>Batas bayar</dt><dd><?= esc(tgl_jam($booking['expired_at'])) ?></dd>
                </dl>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Tiket</th><th>Jumlah</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead>
                    <?php foreach ($items as $i): ?><tr><td><?= esc($i['ticket_name']) ?></td><td><?= (int) $i['quantity'] ?></td><td class="text-end"><?= esc(rupiah($i['unit_price'])) ?></td><td class="text-end"><?= esc(rupiah($i['subtotal'])) ?></td></tr><?php endforeach ?>
                    <tr><td colspan="3" class="text-end">Biaya admin</td><td class="text-end"><?= esc(rupiah($booking['admin_fee'])) ?></td></tr>
                    <tr><td colspan="3" class="text-end">Diskon</td><td class="text-end"><?= esc(rupiah($booking['discount'])) ?></td></tr>
                    <tr class="fw-bold"><td colspan="3" class="text-end">Total</td><td class="text-end"><?= esc(rupiah($booking['total_amount'])) ?></td></tr>
                </table>
            </div>
            <?php if ($tiket): ?>
            <div class="panel-card">
                <h2 class="h5">E-ticket</h2>
                <?php foreach ($tiket as $t): ?>
                    <div class="d-flex justify-content-between border-bottom py-2"><span><?= esc($t['attendee_name']) ?> (<?= esc($t['ticket_name']) ?>) <code><?= esc($t['ticket_code']) ?></code></span><?= badge_status($t['status']) ?></div>
                <?php endforeach ?>
            </div>
            <?php endif ?>
        </div>
        <div class="col-lg-5">
            <div class="panel-card mb-4">
                <h2 class="h5">Pembayaran</h2>
                <?php if (! $pembayaran): ?><p class="text-muted mb-0">Belum ada pembayaran.</p><?php endif ?>
                <?php foreach ($pembayaran as $p): ?>
                    <div class="border-bottom py-2 small">
                        <code><?= esc($p['payment_reference']) ?></code> <?= badge_status($p['payment_status']) ?><br>
                        <?= esc(\App\Models\PaymentModel::METODE[$p['payment_method']] ?? $p['payment_method']) ?>, <?= esc(rupiah($p['amount'])) ?>
                        <?php if ($p['paid_at']): ?><br>Dibayar <?= esc(tgl_jam($p['paid_at'])) ?><?php endif ?>
                    </div>
                <?php endforeach ?>
            </div>
            <?php if (peran() === 'admin' && $booking['status'] === 'paid'): ?>
                <form method="post" action="<?= site_url('admin/bookings/' . $booking['booking_code'] . '/refund') ?>" onsubmit="return confirm('Refund booking ini? Tiket akan dibatalkan.')">
                    <?= csrf_field() ?><button class="btn btn-outline-danger w-100" type="submit">Refund manual</button>
                </form>
            <?php endif ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
