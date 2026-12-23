<?php /** @var list<array{name:string,slug:string}> $categories */ ?>
<li class="nav-item dropdown">
    <a class="nav-link dropdown-toggle <?= menu_active('kategori') ?>" href="#" id="menuKategori" role="button" data-bs-toggle="dropdown" aria-expanded="false">Kategori</a>
    <ul class="dropdown-menu" aria-labelledby="menuKategori">
        <?php foreach ($categories as $k): ?>
            <li><a class="dropdown-item" href="<?= url_to('category', $k['slug']) ?>"><?= esc($k['name']) ?></a></li>
        <?php endforeach ?>
    </ul>
</li>
