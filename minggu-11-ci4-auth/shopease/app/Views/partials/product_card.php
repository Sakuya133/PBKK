<?php /** @var array $p produk (hasil ProductModel) */ ?>
<article class="product-card h-100">
    <a class="product-thumb" href="<?= url_to('product', $p['slug']) ?>" tabindex="-1" aria-hidden="true">
        <img src="<?= product_image($p['image']) ?>" alt="" width="400" height="400" loading="lazy">
        <?php if ((int) $p['sold_count'] >= 100): ?><span class="badge-hot">Terlaris</span><?php endif ?>
    </a>
    <div class="product-body">
        <a class="product-cat" href="<?= url_to('category', $p['category_slug']) ?>"><?= esc($p['category_name']) ?></a>
        <h3 class="product-name"><a href="<?= url_to('product', $p['slug']) ?>"><?= esc($p['name']) ?></a></h3>
        <div class="product-price"><?= rupiah($p['price']) ?></div>
        <div class="product-meta"><?= (int) $p['sold_count'] ?> terjual</div>
    </div>
</article>
