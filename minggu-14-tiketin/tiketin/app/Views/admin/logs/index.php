<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Log Aktivitas<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head"><h1>Log Aktivitas</h1></div>
    <?= view('partials/panel_nav') ?>
    <form class="row g-2 mb-3" method="get" action="<?= site_url('admin/activity-logs') ?>">
        <div class="col-md-8"><input class="form-control" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Cari aktivitas, keterangan, atau email" aria-label="Cari"></div>
        <div class="col-md-2 d-grid"><button class="btn btn-outline-marun" type="submit">Cari</button></div>
    </form>
    <div class="table-wrap table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Keterangan</th><th>IP</th></tr></thead>
            <tbody>
            <?php if (! $logs): ?><tr><td colspan="5" class="text-center text-muted py-4">Belum ada log.</td></tr><?php endif ?>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td class="text-nowrap"><?= esc(tgl_jam($l['created_at'])) ?></td>
                    <td><?= $l['user_email'] ? esc($l['user_email']) : '<span class="text-muted">-</span>' ?></td>
                    <td><code><?= esc($l['activity']) ?></code></td>
                    <td><?= esc($l['description']) ?></td>
                    <td class="small text-muted"><?= esc($l['ip_address']) ?></td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div class="mt-3"><?= $pager->links('default', 'bootstrap_full') ?></div>
</div>
<?= $this->endSection() ?>
