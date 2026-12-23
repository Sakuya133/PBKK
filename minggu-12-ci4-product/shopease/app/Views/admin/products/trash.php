<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Tong sampah produk<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php /** @var list<array> $products */ ?>
<?= view('admin/_head', ['aktif' => 'sampah', 'judul' => 'Tong sampah produk']) ?>
<section class="container section pt-0">
    <p class="text-muted">Produk yang dihapus berada di sini dan tidak tampil di daftar maupun katalog. Pulihkan untuk mengembalikannya, atau hapus permanen untuk menghapus baris data dan berkas gambarnya.</p>
    <div class="form-card p-3">
        <div class="table-responsive">
            <table class="table align-middle user-table mb-0" id="tabel-sampah">
                <thead><tr><th>Nama Produk</th><th>Kategori</th><th class="text-end">Stok</th><th>Dihapus</th><th>Aksi</th></tr></thead>
                <tbody>
                <?php foreach ($products as $p): ?>
                    <tr id="sampah-<?= (int) $p['id_product'] ?>">
                        <td><?= esc($p['name']) ?></td>
                        <td><?= esc($p['category_name']) ?></td>
                        <td class="text-end"><?= (int) $p['stock'] ?></td>
                        <td class="text-nowrap"><?= esc(tgl_id($p['deleted_at'], true)) ?></td>
                        <td class="text-nowrap">
                            <form class="d-inline" action="<?= site_url('admin/products/restore/' . (int) $p['id_product']) ?>" method="post"><?= csrf_field() ?><button class="btn btn-sm btn-outline-brand" type="submit">Pulihkan</button></form>
                            <form class="d-inline" action="<?= site_url('admin/products/purge/' . (int) $p['id_product']) ?>" method="post" onsubmit="return confirm('Hapus permanen produk ini beserta berkas gambarnya? Tindakan ini tidak dapat dibatalkan.')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Hapus Permanen</button></form>
                        </td>
                    </tr>
                <?php endforeach ?>
                <?php if (! $products): ?><tr><td colspan="5" class="text-center text-muted py-4">Tong sampah kosong.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
