<?php
/**
 * Kepala halaman panel admin dan operator.
 * @var string $aktif  tab yang aktif
 * @var string $judul  judul halaman
 */
$role  = (string) session('role');
$admin = $role === 'admin';
$tabs  = [
    'dashboard' => [$admin ? url_to('admin.home') : url_to('operator.home'), 'Dashboard', true],
    'ringkasan' => [site_url('admin/products/dashboard'), 'Dashboard Produk', true],
    'produk'    => [site_url('admin/products'), 'Produk', true],
    'kategori'  => [site_url('admin/categories'), 'Kategori', true],
    'inventori' => [site_url('admin/inventory'), 'Inventori', true],
    'sampah'    => [site_url('admin/products/trash'), 'Tong Sampah', $admin],
    'users'     => [url_to('admin.users'), 'Pengguna', $admin],
    'logs'      => [url_to('admin.logs'), 'Log autentikasi', $admin],
];
?>
<section class="page-head">
    <div class="container">
        <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= url_to('home') ?>">Beranda</a></li><li class="breadcrumb-item active" aria-current="page"><?= $admin ? 'Admin' : 'Operator' ?></li></ol></nav>
        <h1><?= esc($judul) ?></h1>
        <ul class="nav nav-pills account-tabs mt-3 flex-wrap gap-1">
            <?php foreach ($tabs as $kode => [$url, $label, $tampil]): ?>
                <?php if ($tampil): ?>
                    <li class="nav-item"><a class="nav-link <?= $aktif === $kode ? 'active' : '' ?>" href="<?= esc($url, 'attr') ?>"><?= esc($label) ?></a></li>
                <?php endif ?>
            <?php endforeach ?>
        </ul>
    </div>
</section>
<?php $galat = flash_errors(); ?>
<?php if ($galat !== []): ?>
    <div class="container pt-3">
        <div class="alert alert-danger mb-0" role="alert" id="daftar-galat">
            <strong class="d-block mb-1">Data belum dapat disimpan:</strong>
            <ul class="mb-0 ps-3">
                <?php foreach ($galat as $pesan): ?><li><?= esc($pesan) ?></li><?php endforeach ?>
            </ul>
        </div>
    </div>
<?php endif ?>
