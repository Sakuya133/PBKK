<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Kehadiran<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head"><h1>Kehadiran Peserta</h1></div>
    <?= view('partials/panel_nav') ?>
    <div class="table-wrap table-responsive mb-4">
        <table class="table align-middle mb-0">
            <thead><tr><th>Acara</th><th>Tanggal</th><th>Tiket terjual</th><th>Sudah masuk</th><th style="width:25%">Kehadiran</th></tr></thead>
            <tbody>
            <?php foreach ($ringkas as $r): $persen = (int) $r['terjual'] > 0 ? round($r['masuk'] / $r['terjual'] * 100) : 0; ?>
                <tr><td><?= esc($r['event_name']) ?></td><td class="text-nowrap"><?= esc(tgl_id($r['event_date'], false)) ?></td><td><?= (int) $r['terjual'] ?></td><td><?= (int) $r['masuk'] ?></td>
                    <td><div class="progress" role="progressbar" aria-valuenow="<?= $persen ?>" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:<?= $persen ?>%;background:#7a1f2b"><?= $persen ?>%</div></div></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <h2 class="h5">Riwayat check-in terbaru</h2>
    <div class="table-wrap table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Waktu</th><th>Peserta</th><th>Kode tiket</th><th>Acara</th><th>Petugas</th><th>Hasil</th><th>Catatan</th></tr></thead>
            <tbody>
            <?php if (! $riwayat): ?><tr><td colspan="7" class="text-center text-muted py-3">Belum ada check-in.</td></tr><?php endif ?>
            <?php foreach ($riwayat as $c): ?>
                <tr><td class="small text-nowrap"><?= esc(tgl_jam($c['checkin_time'])) ?></td><td><?= esc($c['attendee_name']) ?></td><td><code><?= esc($c['ticket_code']) ?></code></td><td><?= esc($c['event_name']) ?></td><td><?= esc($c['petugas']) ?></td><td><?= badge_status($c['status']) ?></td><td class="small"><?= esc($c['note']) ?></td></tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
