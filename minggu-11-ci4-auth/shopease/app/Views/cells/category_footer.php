<?php /** @var list<array{name:string,slug:string}> $categories */ ?>
<ul class="list-unstyled footer-links">
    <?php foreach ($categories as $k): ?>
        <li><a href="<?= url_to('category', $k['slug']) ?>"><?= esc($k['name']) ?></a></li>
    <?php endforeach ?>
</ul>
