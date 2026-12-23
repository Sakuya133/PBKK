<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Katalog Acara<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container section">
    <div class="page-head"><h1>Katalog Acara</h1></div>
    <form class="row g-2 mb-4" method="get" action="<?= site_url('events') ?>">
        <div class="col-lg-4"><input class="form-control" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Cari nama acara atau lokasi" aria-label="Cari"></div>
        <div class="col-lg-3">
            <select class="form-select" name="kategori" aria-label="Kategori">
                <option value="0">Semua kategori</option>
                <?php foreach ($kategori as $k): ?><option value="<?= $k['id'] ?>" <?= $kategoriId === (int) $k['id'] ? 'selected' : '' ?>><?= esc($k['category_name']) ?></option><?php endforeach ?>
            </select>
        </div>
        <div class="col-lg-2"><input class="form-control" type="date" name="dari" value="<?= esc($dari, 'attr') ?>" aria-label="Mulai tanggal"></div>
        <div class="col-lg-2">
            <select class="form-select" name="urut" aria-label="Urutkan">
                <option value="">Tanggal terdekat</option>
                <option value="murah" <?= $urut === 'murah' ? 'selected' : '' ?>>Harga termurah</option>
            </select>
        </div>
        <div class="col-lg-1 d-grid"><button class="btn btn-marun" type="submit">Cari</button></div>
    </form>

    <?php if (! $acara): ?>
        <div class="empty-state"><i class="bi bi-search" aria-hidden="true"></i><p>Tidak ada acara yang cocok dengan pencarianmu.</p><a class="btn btn-outline-marun" href="<?= site_url('events') ?>">Reset pencarian</a></div>
    <?php endif ?>
    <div class="row g-4">
        <?php foreach ($acara as $e): ?><div class="col-md-6 col-lg-4"><?= view('partials/event_card', ['e' => $e]) ?></div><?php endforeach ?>
    </div>
    <div class="mt-4"><?= $pager->links('default', 'bootstrap_full') ?></div>
</div>
<?= $this->endSection() ?>
