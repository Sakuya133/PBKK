<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Laporan<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $qs = http_build_query(array_filter(['jenis' => $filter['jenis'], 'event' => $filter['event'] ?: null, 'dari' => $filter['dari'] ?: null, 'sampai' => $filter['sampai'] ?: null])); ?>
<div class="container">
    <div class="page-head"><h1>Laporan</h1></div>
    <?= view('partials/panel_nav') ?>
    <form class="row g-2 mb-3" method="get" action="<?= site_url('admin/reports') ?>">
        <div class="col-lg-3"><label class="form-label small mb-1" for="jenis">Jenis laporan</label>
            <select class="form-select" id="jenis" name="jenis"><?php foreach ($jenis as $k => $v): ?><option value="<?= $k ?>" <?= $filter['jenis'] === $k ? 'selected' : '' ?>><?= esc($v) ?></option><?php endforeach ?></select></div>
        <div class="col-lg-3"><label class="form-label small mb-1" for="event">Acara</label>
            <select class="form-select" id="event" name="event"><option value="0">Semua acara</option><?php foreach ($daftarEvent as $e): ?><option value="<?= $e['id'] ?>" <?= $filter['event'] === (int) $e['id'] ? 'selected' : '' ?>><?= esc($e['event_name']) ?></option><?php endforeach ?></select></div>
        <div class="col-lg-2"><label class="form-label small mb-1" for="dari">Dari tanggal</label><input class="form-control" type="date" id="dari" name="dari" value="<?= esc($filter['dari'], 'attr') ?>"></div>
        <div class="col-lg-2"><label class="form-label small mb-1" for="sampai">Sampai tanggal</label><input class="form-control" type="date" id="sampai" name="sampai" value="<?= esc($filter['sampai'], 'attr') ?>"></div>
        <div class="col-lg-2 d-flex align-items-end"><button class="btn btn-marun w-100" type="submit">Tampilkan</button></div>
    </form>

    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
        <h2 class="h5 mb-0"><?= esc($laporan['judul']) ?> <span class="text-muted small">(<?= count($laporan['baris']) ?> baris)</span></h2>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-marun" href="<?= site_url('admin/reports/pdf?' . $qs) ?>"><i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>Unduh PDF</a>
            <a class="btn btn-outline-marun" href="<?= site_url('admin/reports/xlsx?' . $qs) ?>"><i class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i>Unduh Excel</a>
        </div>
    </div>
    <div class="table-wrap table-responsive">
        <table class="table table-sm table-hover align-middle mb-0">
            <thead><tr><?php foreach ($laporan['kolom'] as $k): ?><th><?= esc($k) ?></th><?php endforeach ?></tr></thead>
            <tbody>
            <?php if (! $laporan['baris']): ?><tr><td colspan="<?= count($laporan['kolom']) ?>" class="text-center text-muted py-4">Tidak ada data untuk filter ini.</td></tr><?php endif ?>
            <?php foreach ($laporan['baris'] as $baris): ?>
                <tr><?php foreach ($baris as $i => $nilai): ?><td class="<?= is_float($nilai) ? 'text-end text-nowrap' : '' ?>"><?= is_float($nilai) ? esc(rupiah($nilai)) : esc((string) $nilai) ?></td><?php endforeach ?></tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
