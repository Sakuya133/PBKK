<div class="row g-4">
<div class="col-lg-7">
    <div class="card mb-3"><div class="card-body">
        <h2 class="h6">Item pesanan</h2>
        <table class="table table-sm mb-0" id="tabel-item">
            <thead><tr><th>Produk</th><th class="text-end">Harga</th><th class="text-center">Qty</th><th class="text-end">Subtotal</th></tr></thead>
            <tbody><?php foreach ($items as $it): ?>
                <tr><td><?= html_escape($it->nama_produk) ?></td><td class="text-end"><?= rupiah($it->harga) ?></td><td class="text-center"><?= (int) $it->qty ?></td><td class="text-end"><?= rupiah($it->subtotal) ?></td></tr>
            <?php endforeach; ?></tbody>
            <tfoot>
                <tr><td colspan="3" class="text-end">Subtotal</td><td class="text-end"><?= rupiah($p->subtotal) ?></td></tr>
                <tr><td colspan="3" class="text-end">Ongkos kirim (<?= html_escape($p->kurir) ?>)</td><td class="text-end"><?= rupiah($p->ongkir) ?></td></tr>
                <tr class="fw-bold"><td colspan="3" class="text-end">Total</td><td class="text-end"><?= rupiah($p->total) ?></td></tr>
            </tfoot>
        </table>
        <div class="small text-muted mt-2">Harga di atas adalah harga saat pesanan dibuat.</div>
    </div></div>
</div>
<div class="col-lg-5">
    <div class="card mb-3"><div class="card-body">
        <h2 class="h6">Informasi</h2>
        <dl class="row mb-0 small">
            <dt class="col-5">Status</dt><dd class="col-7"><?= badge_status($p->status) ?></dd>
            <dt class="col-5">Tanggal</dt><dd class="col-7"><?= html_escape($p->created_at) ?></dd>
            <?php if (!empty($admin)): ?><dt class="col-5">Pelanggan</dt><dd class="col-7"><?= html_escape($p->pelanggan) ?></dd><?php endif; ?>
            <dt class="col-5">Penerima</dt><dd class="col-7"><?= html_escape($p->nama_penerima) ?></dd>
            <dt class="col-5">Telepon</dt><dd class="col-7"><?= html_escape($p->telp) ?></dd>
            <dt class="col-5">Alamat</dt><dd class="col-7"><?= html_escape($p->alamat) ?></dd>
            <dt class="col-5">Pembayaran</dt><dd class="col-7"><?= $p->metode_bayar === 'cod' ? 'COD' : 'Transfer bank' ?></dd>
            <dt class="col-5">No. resi</dt><dd class="col-7" id="resi"><?= html_escape($p->resi ?: '-') ?></dd>
        </dl>
    </div></div>
