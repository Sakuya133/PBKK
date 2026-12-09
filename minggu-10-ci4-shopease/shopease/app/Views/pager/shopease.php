<?php
/** @var \CodeIgniter\Pager\PagerRenderer $pager */
$pager->setSurroundCount(1);
?>
<nav aria-label="Navigasi halaman">
    <ul class="pagination mb-0">
        <?php if ($pager->hasPreviousPage()): ?>
            <li class="page-item"><a class="page-link" href="<?= $pager->getPreviousPage() ?>" aria-label="Sebelumnya">&laquo;</a></li>
        <?php endif ?>
        <?php foreach ($pager->links() as $link): ?>
            <li class="page-item <?= $link['active'] ? 'active' : '' ?>">
                <a class="page-link" href="<?= $link['uri'] ?>" <?= $link['active'] ? 'aria-current="page"' : '' ?>><?= $link['title'] ?></a>
            </li>
        <?php endforeach ?>
        <?php if ($pager->hasNextPage()): ?>
            <li class="page-item"><a class="page-link" href="<?= $pager->getNextPage() ?>" aria-label="Berikutnya">&raquo;</a></li>
        <?php endif ?>
    </ul>
</nav>
