<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Stok <?= esc($product['name']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php /** @var array $product @var list<array> $movements @var array $filters @var int $total */
$idp  = (int) $product['id_product'];
$jenis = ['in' => 'Masuk', 'out' => 'Keluar', 'adjustment' => 'Penyesuaian'];
?>
<?= view('admin/_head', ['aktif' => 'inventori', 'judul' => 'Stok: ' . $product['name']]) ?>
<section class="container section pt-0">
    <div class="row g-4">
        <div class="col-lg-4">
            <div class="form-card">
                <p class="mb-1 text-muted">Stok saat ini</p>
                <p class="stat-num display-5 fw-bold mb-1" id="stok-sekarang"><?= (int) $product['stock'] ?></p>
                <p class="mb-3"><?= (int) $product['stock'] <= 5 ? stock_badge((int) $product['stock']) . ' ' : '' ?><?= status_badge($product['status']) ?></p>
                <form action="<?= site_url('admin/inventory/' . $idp . '/mutate') ?>" method="post" id="form-mutasi">
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label" for="m-type">Jenis mutasi</label>
                        <select class="form-select" id="m-type" name="type" required>
                            <option value="in" <?= old('type') === 'in' ? 'selected' : '' ?>>Masuk (tambah stok)</option>
                            <option value="out" <?= old('type') === 'out' ? 'selected' : '' ?>>Keluar (kurangi stok)</option>
                            <option value="adjustment" <?= old('type') === 'adjustment' ? 'selected' : '' ?>>Penyesuaian (set stok baru)</option>
                        </select>
                        <?= field_error('type') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="m-qty" id="m-qty-label">Jumlah</label>
                        <input class="form-control" id="m-qty" name="qty" type="number" min="0" step="1" required value="<?= esc(old('qty'), 'attr') ?>">
                        <div class="form-text" id="m-qty-help">Jumlah yang ditambahkan ke stok.</div>
                        <?= field_error('qty') ?>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="m-reason">Alasan</label>
                        <input class="form-control" id="m-reason" name="reason" type="text" maxlength="255" required value="<?= esc(old('reason'), 'attr') ?>">
                        <?= field_error('reason') ?>
                    </div>
                    <button class="btn btn-brand w-100" type="submit">Simpan Mutasi</button>
                </form>
                <a class="btn btn-link px-0 mt-2" href="<?= site_url('admin/products/edit/' . $idp) ?>">Edit data produk</a>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="form-card">
                <h2 class="h5 mb-3">Riwayat mutasi <span class="text-muted small">(<?= (int) $total ?>)</span></h2>
                <form class="row g-2 align-items-end mb-3" method="get" action="<?= site_url('admin/inventory/' . $idp) ?>">
                    <div class="col-sm-4"><label class="form-label" for="h-type">Jenis</label>
                        <select class="form-select" id="h-type" name="type"><option value="">Semua</option><?php foreach ($jenis as $k => $l): ?><option value="<?= $k ?>" <?= $filters['type'] === $k ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?></select></div>
                    <div class="col-sm-3"><label class="form-label" for="h-from">Dari</label><input class="form-control" id="h-from" type="date" name="from" value="<?= esc($filters['from'], 'attr') ?>"></div>
                    <div class="col-sm-3"><label class="form-label" for="h-to">Sampai</label><input class="form-control" id="h-to" type="date" name="to" value="<?= esc($filters['to'], 'attr') ?>"></div>
                    <div class="col-sm-2"><button class="btn btn-outline-brand w-100" type="submit">Filter</button></div>
                </form>
                <div class="table-responsive">
                    <table class="table align-middle user-table mb-0" id="tabel-mutasi">
                        <thead><tr><th>Waktu</th><th>Jenis</th><th class="text-end">Jumlah</th><th class="text-end">Sebelum</th><th class="text-end">Sesudah</th><th>Alasan</th><th>Oleh</th></tr></thead>
                        <tbody>
                        <?php foreach ($movements as $m): ?>
                            <tr>
                                <td class="text-nowrap"><?= esc(tgl_id($m['created_at'], true)) ?></td>
                                <td><span class="badge badge-mut badge-mut-<?= esc($m['type'], 'attr') ?>"><?= esc($jenis[$m['type']] ?? $m['type']) ?></span></td>
                                <td class="text-end"><?= (int) $m['qty'] ?></td>
                                <td class="text-end"><?= (int) $m['stock_before'] ?></td>
                                <td class="text-end"><?= (int) $m['stock_after'] ?></td>
                                <td><?= esc($m['reason']) ?></td>
                                <td><?= esc($m['user_name'] ?? 'Sistem') ?></td>
                            </tr>
                        <?php endforeach ?>
                        <?php if (! $movements): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada riwayat mutasi.</td></tr><?php endif ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($pager->getPageCount() > 1): ?><div class="mt-3 d-flex justify-content-center"><?= $pager->links('default', 'shopease') ?></div><?php endif ?>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
<?= $this->section('scripts') ?>
<script>
(function () {
    var t = document.getElementById('m-type'), q = document.getElementById('m-qty'), h = document.getElementById('m-qty-help'), l = document.getElementById('m-qty-label');
    if (!t) { return; }
    function ubah() {
        if (t.value === 'adjustment') { l.textContent = 'Stok baru'; h.textContent = 'Stok akan diubah menjadi angka ini. Selisihnya dicatat sebagai penyesuaian.'; q.min = 0; }
        else if (t.value === 'out') { l.textContent = 'Jumlah'; h.textContent = 'Jumlah yang dikurangi. Tidak boleh melebihi stok saat ini.'; q.min = 1; }
        else { l.textContent = 'Jumlah'; h.textContent = 'Jumlah yang ditambahkan ke stok.'; q.min = 1; }
    }
    t.addEventListener('change', ubah); ubah();
})();
</script>
<?= $this->endSection() ?>
