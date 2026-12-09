<div class="row">
<?php foreach ($stat as $s): ?>
    <div class="col-xl-3 col-md-6 mb-4"><div class="card border-left-primary shadow h-100 py-2"><div class="card-body">
        <div class="row no-gutters align-items-center"><div class="col mr-2">
            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1"><?= html_escape($s[0]) ?></div>
            <div class="h4 mb-0 font-weight-bold text-gray-800"><?= html_escape($s[1]) ?></div></div>
            <div class="col-auto"><i class="fas fa-<?= $s[2] ?> fa-2x text-gray-300"></i></div></div>
    </div></div></div>
<?php endforeach; ?>
</div>
