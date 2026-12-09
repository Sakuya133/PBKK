<p class="term-line"><span class="prompt">$</span> cat minat/<?= html_escape($slug) ?></p>
<h1 class="mb-3"><?= html_escape($minat['judul']) ?></h1>
<p class="small text-muted-term">URL ini memakai route dengan parameter: <code>minat/(:any)</code> &rarr; <code>halaman/minat/<?= html_escape($slug) ?></code></p>
<?php foreach ($minat['isi'] as $p): ?>
    <p><?= html_escape($p) ?></p>
<?php endforeach; ?>
<hr class="term-hr">
<div class="d-flex flex-wrap gap-2">
    <?php foreach ($profil['minat'] as $s => $m): ?>
        <a class="chip text-decoration-none <?= $s === $slug ? 'chip-on' : '' ?>" href="<?= site_url('minat/' . $s) ?>"><?= html_escape($m['judul']) ?></a>
    <?php endforeach; ?>
</div>
