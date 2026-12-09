<h1 class="h4 mb-3">Keranjang belanja</h1>
<?php if (!$rows): ?>
    <div class="alert alert-light border text-center py-5">Keranjang masih kosong. <a href="<?= site_url('katalog') ?>">Mulai belanja</a></div>
<?php else: $total = 0; $ada_masalah = FALSE; ?>
<div class="row g-4"><div class="col-lg-8">
    <div class="card"><div class="table-responsive"><table class="table align-middle mb-0" id="tabel-keranjang">
        <thead><tr><th>Produk</th><th class="text-end">Harga</th><th style="width:150px">Jumlah</th><th class="text-end">Subtotal</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($rows as $r): $p = $r->produk; $total += $r->subtotal; $kurang = $r->qty > $p->stok || !$p->aktif; $ada_masalah = $ada_masalah || $kurang; ?>
            <tr>
                <td><div class="d-flex align-items-center gap-2">
                    <img src="<?= produk_img($p->gambar) ?>" alt="" width="52" height="52" class="rounded border">
                    <div><a href="<?= site_url('produk/' . $p->slug) ?>" class="text-decoration-none fw-semibold"><?= html_escape($p->nama) ?></a>
                    <?php if ($kurang): ?><div class="small text-danger">Stok tersisa <?= (int) $p->stok ?>, kurangi jumlah.</div><?php endif; ?></div></div></td>
                <td class="text-end text-nowrap"><?= rupiah($p->harga) ?></td>
                <td><?= form_open('keranjang/ubah', array('class' => 'd-flex gap-1'), array('produk_id' => $p->id)) ?>
                    <input type="number" name="qty" value="<?= (int) $r->qty ?>" min="0" max="99" class="form-control form-control-sm" aria-label="Jumlah <?= html_escape($p->nama) ?>">
                    <button class="btn btn-sm btn-outline-brand" type="submit">Ubah</button><?= form_close() ?></td>
                <td class="text-end text-nowrap fw-semibold"><?= rupiah($r->subtotal) ?></td>
                <td><?= form_open('keranjang/hapus/' . $p->id) ?><button type="submit" class="btn btn-sm btn-link text-danger" aria-label="Hapus"><i class="fas fa-trash"></i></button><?= form_close() ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div></div>
</div>
<div class="col-lg-4"><div class="card sum-card"><div class="card-body">
    <h2 class="h6">Ringkasan</h2>
    <div class="d-flex justify-content-between"><span>Subtotal</span><strong id="subtotal"><?= rupiah($total) ?></strong></div>
    <div class="small text-muted mb-3">Ongkos kirim dihitung saat checkout.</div>
    <a href="<?= site_url('checkout') ?>" class="btn btn-brand w-100" id="btn-checkout">Lanjut ke checkout</a>
    <?php if ($ada_masalah): ?><div class="small text-danger mt-2">Ada produk yang stoknya kurang. Pesanan akan ditolak saat checkout.</div><?php endif; ?>
</div></div></div></div>
<?php endif; ?>
