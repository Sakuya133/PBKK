<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Pembayaran<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head"><h1>Data Pembayaran</h1></div>
    <?= view('partials/panel_nav') ?>
    <form class="row g-2 mb-3" method="get" action="<?= site_url('admin/payments') ?>">
        <div class="col-md-4">
            <select class="form-select" name="status" aria-label="Status"><option value="">Semua status</option>
                <?php foreach (['pending', 'paid', 'failed', 'expired', 'refunded'] as $s): ?><option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach ?>
            </select></div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-marun" type="submit">Filter</button></div>
    </form>
    <div class="table-wrap table-responsive mb-4">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Referensi</th><th>Booking</th><th>Acara</th><th>Metode</th><th>Jumlah</th><th>Status</th><th>Dibayar</th><th></th></tr></thead>
            <tbody>
            <?php if (! $pembayaran): ?><tr><td colspan="8" class="text-center text-muted py-4">Tidak ada pembayaran.</td></tr><?php endif ?>
            <?php foreach ($pembayaran as $p): ?>
                <tr>
                    <td><code><?= esc($p['payment_reference']) ?></code></td>
                    <td><a href="<?= site_url('admin/bookings/' . $p['booking_code']) ?>"><?= esc($p['booking_code']) ?></a></td>
                    <td><?= esc($p['event_name']) ?></td>
                    <td><?= esc(\App\Models\PaymentModel::METODE[$p['payment_method']] ?? $p['payment_method']) ?></td>
                    <td class="text-nowrap"><?= esc(rupiah($p['amount'])) ?></td>
                    <td><?= badge_status($p['payment_status']) ?></td>
                    <td class="small text-nowrap"><?= $p['paid_at'] ? esc(tgl_jam($p['paid_at'])) : '-' ?></td>
                    <td class="text-end">
                        <?php if (peran() === 'admin' && $p['payment_status'] === 'pending' && $p['payment_method'] === 'manual'): ?>
                            <form method="post" action="<?= site_url('admin/payments/verify/' . $p['id']) ?>" onsubmit="return confirm('Verifikasi pembayaran ini sebagai lunas?')"><?= csrf_field() ?><button class="btn btn-sm btn-marun" type="submit">Verifikasi</button></form>
                        <?php endif ?>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>

    <?php if (peran() === 'admin'): ?>
    <h2 class="h5">Log callback gateway (15 terbaru)</h2>
    <div class="table-wrap table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Diterima</th><th>Event ID</th><th>Referensi</th><th>Tanda tangan</th><th>Hasil</th></tr></thead>
            <tbody>
            <?php if (! $log): ?><tr><td colspan="5" class="text-center text-muted py-3">Belum ada callback.</td></tr><?php endif ?>
            <?php foreach ($log as $l): ?>
                <tr>
                    <td class="small text-nowrap"><?= esc(tgl_jam($l['received_at'])) ?></td>
                    <td class="small"><code><?= esc($l['gateway_event_id'] ?: '-') ?></code></td>
                    <td class="small"><?= esc($l['payment_reference'] ?? '-') ?></td>
                    <td><?= $l['signature_valid'] ? '<span class="badge text-bg-success">Valid</span>' : '<span class="badge text-bg-danger">Tidak valid</span>' ?></td>
                    <td class="small"><?= esc($l['result']) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>
