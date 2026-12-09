<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Dashboard admin<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php /** @var array<string,int> $perRole @var int $total @var list<array> $registrasi @var list<array> $logs */
$maks = max(1, ...array_column($registrasi, 'jumlah'));
?>
<?= view('admin/_head', ['aktif' => 'dashboard', 'judul' => 'Dashboard admin']) ?>
<section class="container section pt-0">
    <div class="row g-3 mb-4">
        <?php foreach (['customer' => 'Customer', 'operator' => 'Operator', 'admin' => 'Admin'] as $r => $label): ?>
            <div class="col-6 col-lg-3"><div class="stat-card"><span class="stat-num"><?= (int) $perRole[$r] ?></span><span class="stat-label"><?= $label ?></span></div></div>
        <?php endforeach ?>
        <div class="col-6 col-lg-3"><div class="stat-card stat-total"><span class="stat-num"><?= (int) $total ?></span><span class="stat-label">Total pengguna</span></div></div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="form-card h-100">
                <h2 class="h5 mb-3">Registrasi 7 hari terakhir</h2>
                <ul class="list-unstyled bar-list mb-0">
                    <?php foreach ($registrasi as $r): ?>
                        <li>
                            <span class="bar-label"><?= esc(preg_replace('/ \\d{4}$/', '', tgl_id($r['tanggal']))) ?></span>
                            <span class="bar-track"><span class="bar-fill" style="width: <?= (int) round($r['jumlah'] / $maks * 100) ?>%"></span></span>
                            <span class="bar-val"><?= (int) $r['jumlah'] ?></span>
                        </li>
                    <?php endforeach ?>
                </ul>
            </div>
        </div>
        <div class="col-lg-7">
            <div class="form-card h-100">
                <div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0">10 log terbaru</h2><a href="<?= url_to('admin.logs') ?>" class="link-more">Semua log</a></div>
                <?= view('admin/_log_table', ['logs' => $logs, 'compact' => true]) ?>
            </div>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
