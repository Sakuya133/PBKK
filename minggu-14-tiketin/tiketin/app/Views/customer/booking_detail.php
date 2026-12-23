<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Booking <?= esc($booking['booking_code']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php
use App\Models\PaymentModel;
$sisaDetik = max(strtotime($booking['expired_at']) - time(), 0);
?>
<div class="container section">
    <div class="page-head d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1>Booking <code><?= esc($booking['booking_code']) ?></code> <?= badge_status($booking['status']) ?></h1>
        <a class="btn btn-outline-marun" href="<?= site_url('customer/bookings') ?>">Semua pesanan</a>
    </div>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="panel-card mb-4">
                <h2 class="h5"><?= esc($booking['event_name']) ?></h2>
                <p class="text-muted mb-3"><?= esc(tgl_id($booking['event_date'])) ?>, <?= esc(substr($booking['start_time'], 0, 5)) ?> WIB, <?= esc($booking['venue']) ?></p>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Tiket</th><th>Jumlah</th><th class="text-end">Harga</th><th class="text-end">Subtotal</th></tr></thead>
                    <?php foreach ($items as $i): ?>
                        <tr><td><?= esc($i['ticket_name']) ?></td><td><?= (int) $i['quantity'] ?></td><td class="text-end"><?= esc(rupiah($i['unit_price'])) ?></td><td class="text-end"><?= esc(rupiah($i['subtotal'])) ?></td></tr>
                    <?php endforeach ?>
                    <tr><td colspan="3" class="text-end">Biaya admin</td><td class="text-end"><?= esc(rupiah($booking['admin_fee'])) ?></td></tr>
                    <tr><td colspan="3" class="text-end">Diskon</td><td class="text-end"><?= esc(rupiah($booking['discount'])) ?></td></tr>
                    <tr class="fw-bold"><td colspan="3" class="text-end">Total</td><td class="text-end"><?= esc(rupiah($booking['total_amount'])) ?></td></tr>
                </table>
            </div>

            <?php if ($tiket): ?>
            <div class="panel-card">
                <h2 class="h5">E-ticket</h2>
                <?php foreach ($tiket as $t): ?>
                    <div class="d-flex justify-content-between align-items-center border-bottom py-2 flex-wrap gap-2">
                        <div><strong><?= esc($t['ticket_name']) ?></strong> untuk <?= esc($t['attendee_name']) ?><br><code><?= esc($t['ticket_code']) ?></code> <?= badge_status($t['status']) ?></div>
                        <a class="btn btn-sm btn-marun" href="<?= site_url('customer/tickets/' . $t['ticket_code']) ?>">Lihat tiket</a>
                    </div>
                <?php endforeach ?>
            </div>
            <?php endif ?>
        </div>

        <div class="col-lg-5">
            <?php if ($booking['status'] === 'pending'): ?>
            <div class="panel-card mb-4 text-center">
                <div class="small text-muted">Sisa waktu pembayaran</div>
                <div class="countdown" id="hitung-mundur" data-sisa="<?= $sisaDetik ?>" aria-live="off"><?= gmdate('i:s', $sisaDetik) ?></div>
                <div class="small text-muted">Batas bayar: <?= esc(tgl_jam($booking['expired_at'])) ?> WIB</div>
            </div>
            <div class="panel-card mb-4">
                <h2 class="h5">Pilih metode pembayaran</h2>
                <form method="post" action="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/pay') ?>">
                    <?= csrf_field() ?>
                    <div class="d-grid gap-2 mb-3">
                        <?php foreach (PaymentModel::METODE as $kode => $nama): ?>
                            <label class="metode"><input type="radio" name="payment_method" value="<?= $kode ?>" required <?= ($pembayaran['payment_method'] ?? '') === $kode ? 'checked' : '' ?>> <?= esc($nama) ?></label>
                        <?php endforeach ?>
                    </div>
                    <button class="btn btn-marun w-100" type="submit">Bayar <?= esc(rupiah($booking['total_amount'])) ?></button>
                </form>
                <?php if ($pembayaran && $pembayaran['payment_status'] === 'pending' && $pembayaran['payment_method'] === 'manual'): ?>
                    <div class="alert alert-info small mt-3 mb-0">Konfirmasi manual dicatat dengan referensi <code><?= esc($pembayaran['payment_reference']) ?></code>. Menunggu verifikasi admin.</div>
                <?php elseif ($pembayaran && $pembayaran['payment_status'] === 'pending'): ?>
                    <a class="btn btn-link w-100 mt-2" href="<?= site_url('gateway/' . $pembayaran['payment_reference']) ?>">Lanjutkan ke halaman pembayaran</a>
                <?php endif ?>
            </div>
            <form method="post" action="<?= site_url('customer/bookings/' . $booking['booking_code'] . '/cancel') ?>" onsubmit="return confirm('Batalkan booking ini?')">
                <?= csrf_field() ?><button class="btn btn-outline-danger w-100" type="submit">Batalkan booking</button>
            </form>
            <?php elseif ($booking['status'] === 'expired'): ?>
                <div class="alert alert-secondary">Batas waktu pembayaran habis. Booking kedaluwarsa dan stok sudah dikembalikan. Silakan pesan ulang.</div>
                <a class="btn btn-marun w-100" href="<?= site_url('events/' . $booking['slug']) ?>">Pesan lagi</a>
            <?php elseif ($booking['status'] === 'cancelled'): ?>
                <div class="alert alert-secondary">Booking ini dibatalkan.</div>
            <?php elseif ($booking['status'] === 'refunded'): ?>
                <div class="alert alert-info">Booking ini sudah direfund oleh admin.</div>
            <?php else: ?>
                <div class="alert alert-success"><i class="bi bi-check-circle me-1" aria-hidden="true"></i>Pembayaran lunas<?= $pembayaran && $pembayaran['paid_at'] ? ' pada ' . esc(tgl_jam($pembayaran['paid_at'])) : '' ?>. E-ticket sudah terbit.</div>
            <?php endif ?>
            <?php if ($pembayaran): ?>
                <div class="panel-card mt-4 small">
                    <h2 class="h6">Pembayaran</h2>
                    <dl class="mb-0">
                        <dt>Referensi</dt><dd><code><?= esc($pembayaran['payment_reference']) ?></code></dd>
                        <dt>Metode</dt><dd><?= esc(PaymentModel::METODE[$pembayaran['payment_method']] ?? $pembayaran['payment_method']) ?></dd>
                        <dt>Status</dt><dd><?= badge_status($pembayaran['payment_status']) ?></dd>
                    </dl>
                </div>
            <?php endif ?>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
// hitung mundur batas bayar; saat habis muat ulang halaman agar status Expired tampil
(function () {
    var el = document.getElementById('hitung-mundur');
    if (!el) { return; }
    var sisa = parseInt(el.dataset.sisa, 10);
    function tampil() {
        var m = Math.floor(sisa / 60), d = sisa % 60;
        el.textContent = String(m).padStart(2, '0') + ':' + String(d).padStart(2, '0');
        if (sisa <= 0) { el.classList.add('habis'); setTimeout(function () { location.reload(); }, 1500); return; }
        sisa--; setTimeout(tampil, 1000);
    }
    tampil();
})();
</script>
<?= $this->endSection() ?>
