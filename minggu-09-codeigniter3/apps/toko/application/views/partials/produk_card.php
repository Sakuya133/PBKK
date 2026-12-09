<div class="col-6 col-md-4 col-lg-3">
    <div class="card prod-card h-100">
        <a href="<?= site_url('produk/' . $p->slug) ?>" class="prod-img"><img src="<?= produk_img($p->gambar) ?>" alt="<?= html_escape($p->nama) ?>" loading="lazy"></a>
        <div class="card-body d-flex flex-column">
            <div class="small text-muted mb-1"><?= html_escape($p->kategori) ?></div>
            <a href="<?= site_url('produk/' . $p->slug) ?>" class="prod-name text-decoration-none"><?= html_escape($p->nama) ?></a>
            <div class="mt-auto pt-2">
                <div class="price"><?= rupiah($p->harga) ?></div>
                <?php if ($p->stok < 1): ?><span class="badge bg-secondary">Stok habis</span>
                <?php elseif ($p->stok <= 5): ?><span class="badge bg-warning text-dark">Sisa <?= (int) $p->stok ?></span>
                <?php else: ?><span class="small text-muted">Stok <?= (int) $p->stok ?></span><?php endif; ?>
            </div>
        </div>
    </div>
</div>
