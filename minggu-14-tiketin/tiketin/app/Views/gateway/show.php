<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Simulator Payment Gateway<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $p = $pembayaran; ?>
<div class="container section" style="max-width:560px">
    <div class="alert alert-warning small"><strong>Simulator.</strong> Halaman ini meniru payment gateway untuk keperluan demo. Tidak ada uang sungguhan.</div>
    <div class="gateway-box">
        <div class="gateway-head"><i class="bi bi-bank me-2" aria-hidden="true"></i>PayGate Simulator</div>
        <div class="gateway-body">
            <dl class="mb-3">
                <dt>Referensi</dt><dd><code><?= esc($p['payment_reference']) ?></code></dd>
                <dt>Metode</dt><dd><?= esc(\App\Models\PaymentModel::METODE[$p['payment_method']] ?? $p['payment_method']) ?></dd>
                <dt>Jumlah tagihan</dt><dd class="fs-4 fw-bold"><?= esc(rupiah($p['amount'])) ?></dd>
                <dt>Status</dt><dd><?= badge_status($p['payment_status']) ?></dd>
            </dl>
            <?php if ($p['payment_status'] === 'pending' && $p['booking_status'] === 'pending'): ?>
                <form method="post" action="<?= site_url('gateway/' . $p['payment_reference'] . '/pay') ?>" class="mb-2"><?= csrf_field() ?>
                    <button class="btn btn-marun w-100" type="submit">Bayar sekarang</button></form>
                <form method="post" action="<?= site_url('gateway/' . $p['payment_reference'] . '/fail') ?>"><?= csrf_field() ?>
                    <button class="btn btn-outline-danger w-100" type="submit">Gagalkan pembayaran</button></form>
            <?php else: ?>
                <p class="text-muted">Pembayaran ini sudah tidak bisa diproses.</p>
            <?php endif ?>
            <a class="btn btn-link w-100 mt-2" href="<?= site_url('customer/bookings/' . $p['booking_code']) ?>">Kembali ke pesanan</a>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
