<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Kategori<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php /** @var list<array> $categories @var bool $isAdmin */ ?>
<?= view('admin/_head', ['aktif' => 'kategori', 'judul' => 'Manajemen kategori']) ?>
<section class="container section pt-0">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <p class="result-count mb-0 mt-0"><?= count($categories) ?> kategori</p>
        <?php if ($isAdmin): ?><a class="btn btn-brand" href="<?= site_url('admin/categories/create') ?>"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Kategori</a><?php endif ?>
    </div>
    <?php if (! $isAdmin): ?><p class="text-muted small">Operator hanya dapat melihat kategori. Perubahan kategori dilakukan oleh admin.</p><?php endif ?>
    <div class="form-card p-3">
        <div class="table-responsive">
            <table class="table align-middle user-table mb-0" id="tabel-kategori">
                <thead><tr><th>No.</th><th>Nama Kategori</th><th>Slug</th><th>Deskripsi</th><th class="text-end">Produk</th><?php if ($isAdmin): ?><th>Aksi</th><?php endif ?></tr></thead>
                <tbody>
                <?php foreach ($categories as $i => $c): ?>
                    <tr id="kategori-<?= (int) $c['id_category'] ?>">
                        <td><?= $i + 1 ?></td>
                        <td><?= esc($c['name']) ?></td>
                        <td><code><?= esc($c['slug']) ?></code></td>
                        <td><?= esc($c['description'] ?? '') ?></td>
                        <td class="text-end"><?= (int) $c['product_total'] ?></td>
                        <?php if ($isAdmin): ?>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-brand" href="<?= site_url('admin/categories/edit/' . (int) $c['id_category']) ?>">Edit</a>
                                <form class="d-inline" action="<?= site_url('admin/categories/delete/' . (int) $c['id_category']) ?>" method="post" onsubmit="return confirm('Hapus kategori ini?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>
                            </td>
                        <?php endif ?>
                    </tr>
                <?php endforeach ?>
                <?php if (! $categories): ?><tr><td colspan="6" class="text-center text-muted py-4">Belum ada kategori.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
