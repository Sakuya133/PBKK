<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h4 mb-0">Kategori</h1>
    <a href="<?= site_url('admin/kategori/tambah') ?>" class="btn btn-sm btn-brand"><i class="fas fa-plus me-1"></i>Tambah</a></div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>Nama</th><th>Slug</th><th class="text-end">Jumlah produk</th><th></th></tr></thead>
    <tbody><?php foreach ($rows as $k): ?>
        <tr><td><?= html_escape($k->nama) ?></td><td><code><?= html_escape($k->slug) ?></code></td><td class="text-end"><?= (int) $k->jumlah ?></td>
        <td class="text-end text-nowrap"><a class="btn btn-sm btn-outline-brand" href="<?= site_url('admin/kategori/' . $k->id . '/edit') ?>">Edit</a>
        <?= form_open('admin/kategori/' . $k->id . '/hapus', array('class' => 'd-inline', 'onsubmit' => "return confirm('Hapus kategori ini?')")) ?><button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button><?= form_close() ?></td></tr>
    <?php endforeach; ?></tbody>
</table></div></div>
