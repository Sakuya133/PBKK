<nav aria-label="breadcrumb"><ol class="breadcrumb small">
    <li class="breadcrumb-item"><a href="<?= site_url('katalog') ?>">Katalog</a></li>
    <li class="breadcrumb-item"><a href="<?= site_url('kategori/' . $p->kategori_slug) ?>"><?= html_escape($p->kategori) ?></a></li>
    <li class="breadcrumb-item active"><?= html_escape($p->nama) ?></li>
</ol></nav>
<div class="row g-4">
    <div class="col-md-5"><div class="detail-img"><img src="<?= produk_img($p->gambar) ?>" alt="<?= html_escape($p->nama) ?>" class="img-fluid"></div></div>
    <div class="col-md-7">
        <h1 class="h3"><?= html_escape($p->nama) ?></h1>
        <div class="price price-lg my-2" id="harga"><?= rupiah($p->harga) ?></div>
        <p class="mb-2">Stok: <strong id="stok"><?= (int) $p->stok ?></strong>
            <?= $p->stok < 1 ? '<span class="badge bg-secondary ms-1">Habis</span>' : '' ?></p>
        <p class="text-muted"><?= nl2br(html_escape($p->deskripsi)) ?></p>
        <?php if ($p->stok > 0): ?>
        <?= form_open('keranjang/tambah', array('class' => 'd-flex gap-2 mb-4 add-form'), array('produk_id' => $p->id)) ?>
            <label class="visually-hidden" for="qty">Jumlah</label>
            <input type="number" id="qty" name="qty" value="1" min="1" max="99" class="form-control" style="width:90px">
            <button type="submit" class="btn btn-brand px-4" id="btn-keranjang"><i class="fas fa-cart-plus me-2"></i>Tambah ke keranjang</button>
        <?= form_close() ?>
        <?php endif; ?>
        <?php if ($spek): ?>
        <h2 class="h6 mt-3">Spesifikasi</h2>
        <table class="table table-sm spec-table"><tbody>
            <?php foreach ($spek as $k => $v): ?><tr><th scope="row"><?= html_escape($k) ?></th><td><?= html_escape($v) ?></td></tr><?php endforeach; ?>
        </tbody></table>
        <?php endif; ?>
    </div>
</div>
