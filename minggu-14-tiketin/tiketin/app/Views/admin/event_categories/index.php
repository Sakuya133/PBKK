<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Kategori Acara<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1>Kategori Acara</h1>
        <a class="btn btn-marun" href="<?= site_url('admin/event-categories/new') ?>"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Kategori</a>
    </div>
    <?= view('partials/panel_nav') ?>
    <div class="table-wrap table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>No</th><th>Kategori</th><th>Deskripsi</th><th>Jumlah acara</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($kategori as $i => $k): ?>
                <tr>
                    <td><?= $i + 1 ?></td><td><?= esc($k['category_name']) ?></td><td><?= esc($k['description']) ?></td><td><?= (int) $k['jumlah_acara'] ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-outline-marun" href="<?= site_url('admin/event-categories/edit/' . $k['id']) ?>">Ubah</a>
                        <form class="d-inline" method="post" action="<?= site_url('admin/event-categories/delete/' . $k['id']) ?>" onsubmit="return confirm('Hapus kategori ini?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
