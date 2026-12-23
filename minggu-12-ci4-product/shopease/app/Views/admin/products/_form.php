<?php
/**
 * Isi form produk (dipakai create dan edit).
 * @var array|null $product  data produk (edit) atau null (tambah)
 * @var list<array> $categories
 * @var list<array> $images   gambar tersimpan (edit)
 * @var int $maxFiles
 */
$product ??= null;
$images  ??= [];
$val = static fn (string $f, $default = '') => old($f, $product[$f] ?? $default);
?>
<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label" for="p-name">Nama Produk</label>
        <input class="form-control" id="p-name" name="name" type="text" maxlength="150" required value="<?= esc($val('name'), 'attr') ?>">
        <?= field_error('name') ?>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="p-cat">Kategori</label>
        <select class="form-select" id="p-cat" name="id_category" required>
            <option value="">Pilih Kategori</option>
            <?php foreach ($categories as $c): ?>
                <option value="<?= (int) $c['id_category'] ?>" <?= (string) $val('id_category') === (string) $c['id_category'] ? 'selected' : '' ?>><?= esc($c['name']) ?></option>
            <?php endforeach ?>
        </select>
        <?= field_error('id_category') ?>
    </div>
    <div class="col-12">
        <label class="form-label" for="p-desc">Deskripsi</label>
        <textarea class="form-control" id="p-desc" name="description" rows="4" maxlength="5000"><?= esc($val('description')) ?></textarea>
        <?= field_error('description') ?>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="p-price">Harga (Rp)</label>
        <input class="form-control" id="p-price" name="price" type="number" min="0" step="0.01" required value="<?= esc($val('price', ''), 'attr') ?>">
        <?= field_error('price') ?>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="p-stock">Stok</label>
        <input class="form-control" id="p-stock" name="stock" type="number" min="0" step="1" required value="<?= esc($val('stock', '0'), 'attr') ?>">
        <?= field_error('stock') ?>
        <?php if ($product): ?><div class="form-text">Perubahan stok dicatat sebagai mutasi "adjustment" (alasan: Edit produk).</div><?php endif ?>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="p-status">Status Produk</label>
        <select class="form-select" id="p-status" name="status" required>
            <option value="tersedia" <?= $val('status', 'tersedia') === 'tersedia' ? 'selected' : '' ?>>Tersedia</option>
            <option value="tidak_tersedia" <?= $val('status', 'tersedia') === 'tidak_tersedia' ? 'selected' : '' ?>>Tidak Tersedia</option>
        </select>
        <?= field_error('status') ?>
    </div>
</div>
