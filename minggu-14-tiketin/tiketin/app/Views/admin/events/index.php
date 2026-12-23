<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Acara<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1>Data Acara</h1>
        <a class="btn btn-marun" href="<?= site_url('admin/events/new') ?>"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah Acara</a>
    </div>
    <?= view('partials/panel_nav') ?>

    <form class="row g-2 mb-3" method="get" action="<?= site_url('admin/events') ?>">
        <div class="col-md-6"><input class="form-control" name="q" value="<?= esc($q, 'attr') ?>" placeholder="Cari nama acara atau lokasi" aria-label="Cari"></div>
        <div class="col-md-3">
            <select class="form-select" name="status" aria-label="Status">
                <option value="">Semua status</option>
                <?php foreach (['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'] as $k => $v): ?>
                    <option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= $v ?></option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-md-3 d-grid"><button class="btn btn-outline-marun" type="submit">Cari</button></div>
    </form>

    <div class="table-wrap table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>Acara</th><th>Kategori</th><th>Tanggal</th><?php if (peran() === 'admin'): ?><th>Organizer</th><?php endif ?><th>Terjual / Kuota</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
            <?php if (! $events): ?><tr><td colspan="7" class="text-center text-muted py-4">Belum ada acara.</td></tr><?php endif ?>
            <?php foreach ($events as $e): ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <img src="<?= esc(poster_url($e['poster']), 'attr') ?>" alt="" width="64" height="36" style="object-fit:cover;border-radius:.3rem">
                            <a class="fw-semibold text-decoration-none" href="<?= site_url('admin/events/' . $e['id']) ?>"><?= esc($e['event_name']) ?></a>
                        </div>
                    </td>
                    <td><?= esc($e['category_name']) ?></td>
                    <td class="text-nowrap"><?= esc(tgl_id($e['event_date'], false)) ?></td>
                    <?php if (peran() === 'admin'): ?><td><?= esc($e['organizer_name']) ?></td><?php endif ?>
                    <td><?= (int) $e['total_terjual'] ?> / <?= (int) $e['total_kuota'] ?></td>
                    <td><?= badge_status($e['status']) ?></td>
                    <td class="text-end text-nowrap">
                        <a class="btn btn-sm btn-marun" href="<?= site_url('admin/events/' . $e['id']) ?>">Kelola</a>
                        <a class="btn btn-sm btn-outline-marun" href="<?= site_url('admin/events/edit/' . $e['id']) ?>">Ubah</a>
                    </td>
                </tr>
            <?php endforeach ?>
            </tbody>
        </table>
    </div>
    <div class="mt-3"><?= $pager->links('default', 'bootstrap_full') ?></div>
</div>
<?= $this->endSection() ?>
