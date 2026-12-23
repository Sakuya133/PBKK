<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Checkout<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container section">
    <div class="page-head"><h1>Checkout</h1><p class="text-muted mb-0"><?= esc($event['event_name']) ?>, <?= esc(tgl_id($event['event_date'], false)) ?></p></div>
    <form method="post" action="<?= site_url('customer/bookings') ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="event_slug" value="<?= esc($event['slug'], 'attr') ?>">
        <div class="row g-4">
            <div class="col-lg-7">
                <div class="panel-card mb-4">
                    <h2 class="h5">Data pembeli</h2>
                    <div class="mb-3"><label class="form-label" for="buyer_name">Nama lengkap</label>
                        <input class="form-control" id="buyer_name" name="buyer_name" value="<?= esc(old('buyer_name', $user['name']), 'attr') ?>" required></div>
                    <div class="row">
                        <div class="col-md-6 mb-3"><label class="form-label" for="buyer_email">Email</label>
                            <input class="form-control" type="email" id="buyer_email" name="buyer_email" value="<?= esc(old('buyer_email', $user['email']), 'attr') ?>" required></div>
                        <div class="col-md-6 mb-3"><label class="form-label" for="buyer_phone">Nomor telepon</label>
                            <input class="form-control" id="buyer_phone" name="buyer_phone" value="<?= esc(old('buyer_phone', $user['phone'] ?? ''), 'attr') ?>" required></div>
                    </div>
                </div>
                <div class="panel-card">
                    <h2 class="h5">Nama peserta</h2>
                    <p class="small text-muted">Satu nama untuk setiap tiket. Nama ini tercetak di e-tiket.</p>
                    <?php $old = (array) old('attendees'); foreach ($baris as $b): ?>
                        <?php for ($i = 0; $i < $b['jumlah']; $i++): ?>
                            <div class="mb-3">
                                <label class="form-label" for="p-<?= $b['id'] ?>-<?= $i ?>"><?= esc($b['nama']) ?>, tiket <?= $i + 1 ?></label>
                                <input class="form-control" id="p-<?= $b['id'] ?>-<?= $i ?>" name="attendees[<?= $b['id'] ?>][]" maxlength="100" required
                                       value="<?= esc($old[$b['id']][$i] ?? $user['name'], 'attr') ?>">
                            </div>
                        <?php endfor ?>
                        <input type="hidden" name="qty[<?= $b['id'] ?>]" value="<?= (int) $b['jumlah'] ?>">
                    <?php endforeach ?>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="panel-card">
                    <h2 class="h5">Ringkasan pesanan</h2>
                    <table class="table table-sm mb-2">
                        <?php foreach ($baris as $b): ?>
                            <tr><td><?= esc($b['nama']) ?><br><span class="small text-muted"><?= (int) $b['jumlah'] ?> x <?= esc(rupiah($b['harga'])) ?></span></td><td class="text-end"><?= esc(rupiah($b['subtotal'])) ?></td></tr>
                        <?php endforeach ?>
                        <tr><td>Subtotal</td><td class="text-end"><?= esc(rupiah($subtotal)) ?></td></tr>
                        <tr><td>Biaya admin</td><td class="text-end"><?= esc(rupiah($biayaAdmin)) ?></td></tr>
                        <tr><td>Diskon</td><td class="text-end"><?= esc(rupiah($diskon)) ?></td></tr>
                        <tr class="fw-bold"><td>Total</td><td class="text-end"><?= esc(rupiah($total)) ?></td></tr>
                    </table>
                    <div class="alert alert-warning small"><i class="bi bi-clock me-1" aria-hidden="true"></i>Stok ditahan selama <?= $batasMenit ?> menit setelah kamu membuat pesanan. Selesaikan pembayaran sebelum waktu habis.</div>
                    <button class="btn btn-marun w-100" type="submit">Buat pesanan</button>
                    <a class="btn btn-link w-100 mt-1" href="<?= site_url('events/' . $event['slug']) ?>">Ubah pilihan tiket</a>
                </div>
            </div>
        </div>
    </form>
</div>
<?= $this->endSection() ?>
