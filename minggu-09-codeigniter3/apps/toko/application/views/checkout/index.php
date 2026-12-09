<?php $sub = 0; foreach ($rows as $r) { $sub += $r->subtotal; } $pilih = set_value('kurir', key($kurir)); ?>
<h1 class="h4 mb-3">Checkout</h1>
<?= form_open('checkout/proses', array('novalidate' => 'novalidate', 'id' => 'form-checkout')) ?>
<div class="row g-4"><div class="col-lg-7">
    <div class="card mb-3"><div class="card-body">
        <h2 class="h6 mb-3">Alamat pengiriman</h2>
        <div class="mb-3"><label class="form-label" for="nama_penerima">Nama penerima</label>
            <input type="text" id="nama_penerima" name="nama_penerima" class="form-control <?= form_error('nama_penerima') ? 'is-invalid' : '' ?>" value="<?= set_value('nama_penerima', $profil->nama) ?>">
            <div class="invalid-feedback"><?= strip_tags(form_error('nama_penerima')) ?></div></div>
        <div class="mb-3"><label class="form-label" for="telp">No. telepon</label>
            <input type="text" id="telp" name="telp" class="form-control <?= form_error('telp') ? 'is-invalid' : '' ?>" value="<?= set_value('telp', $profil->telp) ?>">
            <div class="invalid-feedback"><?= strip_tags(form_error('telp')) ?></div></div>
        <div class="mb-0"><label class="form-label" for="alamat">Alamat lengkap</label>
            <textarea id="alamat" name="alamat" rows="3" class="form-control <?= form_error('alamat') ? 'is-invalid' : '' ?>"><?= set_value('alamat', $profil->alamat) ?></textarea>
            <div class="invalid-feedback"><?= strip_tags(form_error('alamat')) ?></div></div>
    </div></div>
    <div class="card"><div class="card-body">
        <h2 class="h6 mb-3">Kurir dan pembayaran</h2>
        <div class="mb-3"><label class="form-label" for="kurir">Kurir</label>
            <select id="kurir" name="kurir" class="form-select">
                <?php foreach ($kurir as $nama => $ongkir): ?>
                    <option value="<?= html_escape($nama) ?>" data-ongkir="<?= (int) $ongkir ?>" <?= $pilih === $nama ? 'selected' : '' ?>><?= html_escape($nama) ?> - <?= rupiah($ongkir) ?></option>
                <?php endforeach; ?>
            </select></div>
        <div><span class="form-label d-block">Metode pembayaran</span>
            <?php foreach ($metode as $k => $t): ?>
                <div class="form-check"><input class="form-check-input" type="radio" name="metode_bayar" id="m-<?= $k ?>" value="<?= $k ?>" <?= set_value('metode_bayar', 'transfer') === $k ? 'checked' : '' ?>>
                <label class="form-check-label" for="m-<?= $k ?>"><?= html_escape($t) ?></label></div>
            <?php endforeach; ?></div>
    </div></div>
</div>
<div class="col-lg-5"><div class="card sum-card"><div class="card-body">
    <h2 class="h6">Ringkasan pesanan</h2>
    <ul class="list-unstyled mb-3">
        <?php foreach ($rows as $r): ?><li class="d-flex justify-content-between small py-1"><span><?= html_escape($r->produk->nama) ?> &times; <?= (int) $r->qty ?></span><span><?= rupiah($r->subtotal) ?></span></li><?php endforeach; ?>
    </ul>
    <div class="d-flex justify-content-between"><span>Subtotal</span><span><?= rupiah($sub) ?></span></div>
    <div class="d-flex justify-content-between"><span>Ongkos kirim</span><span id="ongkir"><?= rupiah($kurir[$pilih] ?? reset($kurir)) ?></span></div>
    <hr><div class="d-flex justify-content-between fs-5 fw-bold"><span>Total</span><span id="total" data-sub="<?= (int) $sub ?>"><?= rupiah($sub + ($kurir[$pilih] ?? reset($kurir))) ?></span></div>
    <button type="submit" class="btn btn-brand w-100 mt-3" id="btn-buat-pesanan">Buat pesanan</button>
    <div class="small text-muted mt-2">Stok diperiksa ulang oleh server saat pesanan dibuat.</div>
</div></div></div></div>
<?= form_close() ?>
<script>
(function () {
    var k = document.getElementById('kurir'), o = document.getElementById('ongkir'), t = document.getElementById('total');
    function fmt(n) { return 'Rp ' + n.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.'); }
    k.addEventListener('change', function () {
        var ong = parseInt(k.options[k.selectedIndex].getAttribute('data-ongkir'), 10);
        o.textContent = fmt(ong); t.textContent = fmt(parseInt(t.getAttribute('data-sub'), 10) + ong);
    });
})();
</script>
