<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= esc($event['event_name']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head d-flex justify-content-between align-items-center flex-wrap gap-2">
        <h1><?= esc($event['event_name']) ?> <?= badge_status($event['status']) ?></h1>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-outline-marun" href="<?= site_url('admin/events/edit/' . $event['id']) ?>">Ubah Acara</a>
            <?php if ($event['status'] === 'published'): ?><a class="btn btn-outline-marun" href="<?= site_url('events/' . $event['slug']) ?>">Lihat di katalog</a><?php endif ?>
        </div>
    </div>
    <?= view('partials/panel_nav') ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="panel-card">
                <img src="<?= esc(poster_url($event['poster']), 'attr') ?>" alt="Poster <?= esc($event['event_name'], 'attr') ?>" class="w-100 mb-3" style="border-radius:.6rem;aspect-ratio:16/9;object-fit:cover">
                <dl class="mb-0 small">
                    <dt>Kategori</dt><dd><?= esc($kategori['category_name']) ?></dd>
                    <dt>Organizer</dt><dd><?= esc($penyelenggara['name']) ?></dd>
                    <dt>Jadwal</dt><dd><?= esc(tgl_id($event['event_date'])) ?>, <?= esc(substr($event['start_time'], 0, 5)) ?> sampai <?= esc(substr($event['end_time'], 0, 5)) ?> WIB</dd>
                    <dt>Lokasi</dt><dd><?= esc($event['venue']) ?><br><span class="text-muted"><?= esc($event['address']) ?></span></dd>
                </dl>
                <hr>
                <div class="d-flex gap-2 flex-wrap">
                    <?php if ($event['status'] !== 'archived'): ?>
                        <form method="post" action="<?= site_url('admin/events/archive/' . $event['id']) ?>" onsubmit="return confirm('Arsipkan acara ini?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" type="submit">Arsipkan</button></form>
                    <?php endif ?>
                    <form method="post" action="<?= site_url('admin/events/delete/' . $event['id']) ?>" onsubmit="return confirm('Hapus acara ini?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>
                </div>
            </div>

            <div class="panel-card mt-4">
                <h2>Petugas check-in</h2>
                <?php if (! $petugas): ?><p class="text-muted small">Belum ada petugas yang ditugaskan.</p><?php endif ?>
                <ul class="list-unstyled">
                    <?php foreach ($petugas as $p): ?>
                        <li class="d-flex justify-content-between align-items-center py-1 border-bottom">
                            <span><?= esc($p['name']) ?><br><span class="small text-muted"><?= esc($p['email']) ?></span></span>
                            <form method="post" action="<?= site_url('admin/events/' . $event['id'] . '/officers/' . $p['id'] . '/remove') ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Cabut</button></form>
                        </li>
                    <?php endforeach ?>
                </ul>
                <form class="d-flex gap-2" method="post" action="<?= site_url('admin/events/' . $event['id'] . '/officers') ?>">
                    <?= csrf_field() ?>
                    <select class="form-select" name="officer_id" aria-label="Pilih petugas" required>
                        <option value="">Pilih petugas</option>
                        <?php foreach ($semuaPetugas as $o): ?><option value="<?= $o['id'] ?>"><?= esc($o['name']) ?> (<?= esc($o['email']) ?>)</option><?php endforeach ?>
                    </select>
                    <button class="btn btn-marun" type="submit">Tugaskan</button>
                </form>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="panel-card">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h2 class="mb-0">Kategori tiket</h2>
                    <a class="btn btn-sm btn-marun" href="<?= site_url('admin/events/' . $event['id'] . '/tickets/new') ?>"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Tambah</a>
                </div>
                <?php if (! $tiket): ?><p class="text-muted">Belum ada kategori tiket.</p><?php endif ?>
                <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <?php if ($tiket): ?><thead><tr><th>Kategori</th><th>Harga</th><th>Kuota</th><th>Reserved</th><th>Sold</th><th>Tersedia</th><th>Status</th></tr></thead><?php endif ?>
                    <tbody>
                    <?php foreach ($tiket as $t): ?>
                        <tr>
                            <td style="min-width: 15rem"><strong><?= esc($t['ticket_name']) ?></strong><br><span class="small text-muted"><?= esc(tgl_jam($t['sale_start'])) ?> sampai <?= esc(tgl_jam($t['sale_end'])) ?></span>
                                <div class="d-flex flex-wrap gap-1 mt-2">
                                    <a class="btn btn-sm btn-outline-marun" href="<?= site_url('admin/events/' . $event['id'] . '/tickets/edit/' . $t['id']) ?>">Ubah</a>
                                    <form class="d-inline" method="post" action="<?= site_url('admin/events/' . $event['id'] . '/tickets/toggle/' . $t['id']) ?>"><?= csrf_field() ?><button class="btn btn-sm btn-outline-secondary" type="submit"><?= $t['status'] === 'active' ? 'Nonaktifkan' : 'Aktifkan' ?></button></form>
                                    <form class="d-inline" method="post" action="<?= site_url('admin/events/' . $event['id'] . '/tickets/delete/' . $t['id']) ?>" onsubmit="return confirm('Hapus kategori tiket ini?')"><?= csrf_field() ?><button class="btn btn-sm btn-outline-danger" type="submit">Hapus</button></form>
                                </div></td>
                            <td class="text-nowrap"><?= esc(rupiah($t['price'])) ?></td>
                            <td><?= (int) $t['quota'] ?></td>
                            <td><?= (int) $t['reserved_qty'] ?></td>
                            <td><?= (int) $t['sold_qty'] ?></td>
                            <td><strong><?= stok_tersedia($t) ?></strong></td>
                            <td><?= badge_status($t['status']) ?></td>
                        </tr>
                    <?php endforeach ?>
                    </tbody>
                </table>
                </div>
                <p class="small text-muted mt-2 mb-0">Tersedia = Kuota − Reserved − Sold.</p>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
