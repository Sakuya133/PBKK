<?php /** @var int $maxFiles */ ?>
<div class="mt-3">
    <label class="form-label" for="p-images">Gambar Produk</label>
    <input class="form-control" id="p-images" name="images[]" type="file" accept="image/jpeg,image/png,image/webp" multiple data-max="<?= (int) $maxFiles ?>">
    <div class="form-text">Format JPG, PNG, WEBP. Maksimal 2 MB per gambar. Maksimal <?= (int) $maxFiles ?> gambar per pengiriman. Gambar pertama menjadi gambar utama.</div>
    <?= field_error('images') ?>
    <div id="preview" class="preview-grid mt-2" aria-live="polite"></div>
</div>
