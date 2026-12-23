<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Inventori<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php /** @var list<array> $rendah @var list<array> $habis @var int $batas */ ?>
<?= view('admin/_head', ['aktif' => 'inventori', 'judul' => 'Inventori stok']) ?>
<section class="container section pt-0">
    <p class="text-muted">Stok rendah adalah produk dengan stok 1 sampai <?= (int) $batas ?>. Stok habis adalah produk dengan stok 0. Klik nama produk untuk menambah, mengurangi, atau menyesuaikan stok dan melihat riwayatnya.</p>
    <div class="row g-4">
        <?php foreach (['habis' => ['Stok habis', $habis, 'danger'], 'rendah' => ['Stok rendah', $rendah, 'warning']] as $kode => [$judul, $daftar, $warna]): ?>
            <div class="col-lg-6">
                <div class="form-card h-100" id="inv-<?= $kode ?>">
                    <h2 class="h5 mb-3"><?= $judul ?> <span class="badge text-bg-<?= $warna ?>"><?= count($daftar) ?></span></h2>
                    <?php if (! $daftar): ?>
                        <p class="text-muted mb-0">Tidak ada produk.</p>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table align-middle user-table mb-0">
                                <thead><tr><th>Produk</th><th>Kategori</th><th class="text-end">Stok</th><th>Status</th><th></th></tr></thead>
                                <tbody>
                                <?php foreach ($daftar as $p): ?>
                                    <tr>
                                        <td><?= esc($p['name']) ?></td>
                                        <td><?= esc($p['category_name']) ?></td>
                                        <td class="text-end"><?= stock_badge((int) $p['stock']) ?></td>
                                        <td><?= status_badge($p['status']) ?></td>
                                        <td><a class="btn btn-sm btn-outline-brand" href="<?= site_url('admin/inventory/' . (int) $p['id_product']) ?>">Kelola stok</a></td>
                                    </tr>
                                <?php endforeach ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif ?>
                </div>
            </div>
        <?php endforeach ?>
    </div>
</section>
<?= $this->endSection() ?>
