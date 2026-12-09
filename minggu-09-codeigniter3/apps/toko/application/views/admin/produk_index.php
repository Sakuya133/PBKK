<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <h1 class="h4 mb-0">Produk</h1>
    <div class="d-flex gap-2">
        <form method="get" class="d-flex gap-2"><input type="search" name="q" value="<?= html_escape($q) ?>" class="form-control form-control-sm" placeholder="Cari produk" aria-label="Cari produk"><button class="btn btn-sm btn-outline-brand" type="submit">Cari</button></form>
        <a href="<?= site_url('admin/produk/tambah') ?>" class="btn btn-sm btn-brand" id="btn-tambah"><i class="fas fa-plus me-1"></i>Tambah</a>
    </div>
</div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0" id="tabel-produk">
    <thead><tr><th></th><th>Nama</th><th>Kategori</th><th class="text-end">Harga</th><th class="text-end">Stok</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($rows as $p): ?>
        <tr><td><img src="<?= produk_img($p->gambar) ?>" width="40" height="40" class="rounded border" alt=""></td>
            <td><?= html_escape($p->nama) ?></td><td><?= html_escape($p->kategori) ?></td><td class="text-end"><?= rupiah($p->harga) ?></td>
            <td class="text-end"><?= (int) $p->stok ?></td><td><?= $p->aktif ? '<span class="badge bg-success">Aktif</span>' : '<span class="badge bg-secondary">Nonaktif</span>' ?></td>
            <td class="text-end text-nowrap">
                <a class="btn btn-sm btn-outline-brand" href="<?= site_url('admin/produk/' . $p->id . '/edit') ?>">Edit</a>
                <?= form_open('admin/produk/' . $p->id . '/hapus', array('class' => 'd-inline', 'onsubmit' => "return confirm('Hapus produk ini?')")) ?><button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button><?= form_close() ?></td></tr>
    <?php endforeach; ?></tbody>
</table></div></div>
