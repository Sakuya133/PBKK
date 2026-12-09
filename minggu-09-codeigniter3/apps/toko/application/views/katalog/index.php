<?php if (!$kat && !$f['q'] && $this->uri->segment(1) !== 'katalog'): ?>
<section class="hero mb-4"><div class="row align-items-center"><div class="col-md-8">
    <span class="badge bg-light text-dark mb-2">Toko komponen elektronik</span>
    <h1 class="fw-bold">Komponen untuk proyek maker Anda</h1>
    <p class="mb-3">Mikrokontroler, sensor, modul, dan peralatan dasar dengan stok yang diperbarui langsung.</p>
    <a href="#produk" class="btn btn-light fw-semibold">Lihat produk</a>
</div><div class="col-md-4 d-none d-md-block text-center"><i class="fas fa-microchip hero-icon"></i></div></div></section>
<?php endif; ?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3" id="produk">
    <div>
        <h2 class="h5 mb-0"><?= $kat ? html_escape($kat->nama) : ($f['q'] ? 'Hasil pencarian "' . html_escape($f['q']) . '"' : 'Semua produk') ?></h2>
        <span class="text-muted small"><?= (int) $total ?> produk</span>
    </div>
    <form method="get" class="d-flex gap-2" id="form-urut">
        <?php if ($f['q'] !== ''): ?><input type="hidden" name="q" value="<?= html_escape($f['q']) ?>"><?php endif; ?>
        <label class="visually-hidden" for="urut">Urutkan</label>
        <select name="urut" id="urut" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Terbaru</option>
            <option value="harga_asc" <?= $f['urut'] === 'harga_asc' ? 'selected' : '' ?>>Harga terendah</option>
            <option value="harga_desc" <?= $f['urut'] === 'harga_desc' ? 'selected' : '' ?>>Harga tertinggi</option>
            <option value="nama" <?= $f['urut'] === 'nama' ? 'selected' : '' ?>>Nama A-Z</option>
        </select>
    </form>
</div>
<?php if (!$rows): ?>
    <div class="alert alert-light border text-center">Produk tidak ditemukan. <a href="<?= site_url('katalog') ?>">Lihat semua produk</a></div>
<?php endif; ?>
<div class="row g-3" id="grid-produk">
    <?php foreach ($rows as $p) { $this->load->view('partials/produk_card', array('p' => $p)); } ?>
</div>
<nav class="mt-4" aria-label="Halaman"><?= $pagination ?></nav>
