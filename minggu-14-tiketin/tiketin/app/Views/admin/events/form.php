<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= $event ? 'Ubah' : 'Tambah' ?> Acara<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head"><h1><?= $event ? 'Ubah' : 'Tambah' ?> Acara</h1></div>
    <?= view('partials/panel_nav') ?>
    <div class="panel-card" style="max-width:820px">
        <form method="post" enctype="multipart/form-data" action="<?= $event ? site_url('admin/events/update/' . $event['id']) : site_url('admin/events/create') ?>">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label" for="event_name">Nama acara</label>
                <input class="form-control" id="event_name" name="event_name" value="<?= esc(old('event_name', $event['event_name'] ?? ''), 'attr') ?>" required maxlength="150"></div>
            <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label" for="category_id">Kategori acara</label>
                    <select class="form-select" id="category_id" name="category_id" required>
                        <option value="">Pilih kategori</option>
                        <?php foreach ($kategori as $k): ?><option value="<?= $k['id'] ?>" <?= (string) old('category_id', $event['category_id'] ?? '') === (string) $k['id'] ? 'selected' : '' ?>><?= esc($k['category_name']) ?></option><?php endforeach ?>
                    </select></div>
                <?php if (peran() === 'admin'): ?>
                <div class="col-md-6 mb-3"><label class="form-label" for="organizer_id">Organizer</label>
                    <select class="form-select" id="organizer_id" name="organizer_id" required>
                        <?php foreach ($organizers as $o): ?><option value="<?= $o['id'] ?>" <?= (string) old('organizer_id', $event['organizer_id'] ?? '') === (string) $o['id'] ? 'selected' : '' ?>><?= esc($o['name']) ?></option><?php endforeach ?>
                    </select></div>
                <?php endif ?>
            </div>
            <div class="mb-3"><label class="form-label" for="description">Deskripsi</label>
                <textarea class="form-control" id="description" name="description" rows="5" maxlength="5000"><?= esc(old('description', $event['description'] ?? '')) ?></textarea></div>
            <div class="row">
                <div class="col-md-4 mb-3"><label class="form-label" for="event_date">Tanggal acara</label>
                    <input class="form-control" type="date" id="event_date" name="event_date" value="<?= esc(old('event_date', $event['event_date'] ?? ''), 'attr') ?>" required></div>
                <div class="col-md-4 mb-3"><label class="form-label" for="start_time">Jam mulai</label>
                    <input class="form-control" type="time" id="start_time" name="start_time" value="<?= esc(old('start_time', isset($event['start_time']) ? substr($event['start_time'], 0, 5) : ''), 'attr') ?>" required></div>
                <div class="col-md-4 mb-3"><label class="form-label" for="end_time">Jam selesai</label>
                    <input class="form-control" type="time" id="end_time" name="end_time" value="<?= esc(old('end_time', isset($event['end_time']) ? substr($event['end_time'], 0, 5) : ''), 'attr') ?>" required></div>
            </div>
            <div class="row">
                <div class="col-md-5 mb-3"><label class="form-label" for="venue">Lokasi</label>
                    <input class="form-control" id="venue" name="venue" value="<?= esc(old('venue', $event['venue'] ?? ''), 'attr') ?>" required maxlength="150"></div>
                <div class="col-md-7 mb-3"><label class="form-label" for="address">Alamat</label>
                    <input class="form-control" id="address" name="address" value="<?= esc(old('address', $event['address'] ?? ''), 'attr') ?>" required maxlength="255"></div>
            </div>
            <div class="row">
                <div class="col-md-4 mb-3"><label class="form-label" for="status">Status publikasi</label>
                    <select class="form-select" id="status" name="status">
                        <?php foreach (['draft' => 'Draft (belum tampil)', 'published' => 'Published (tampil di katalog)', 'archived' => 'Archived'] as $k => $v): ?>
                            <option value="<?= $k ?>" <?= old('status', $event['status'] ?? 'draft') === $k ? 'selected' : '' ?>><?= $v ?></option>
                        <?php endforeach ?>
                    </select></div>
                <div class="col-md-8 mb-3"><label class="form-label" for="poster">Poster (JPG, PNG, WEBP, maks 2 MB)</label>
                    <input class="form-control" type="file" id="poster" name="poster" accept="image/jpeg,image/png,image/webp">
                    <?php if (! empty($event['poster'])): ?><div class="form-text">Poster saat ini akan diganti bila kamu memilih berkas baru.</div><?php endif ?></div>
            </div>
            <?php if (! empty($event['poster'])): ?><img src="<?= esc(poster_url($event['poster']), 'attr') ?>" alt="Poster saat ini" class="mb-3" style="max-width:260px;border-radius:.6rem"><br><?php endif ?>
            <button class="btn btn-marun" type="submit">Simpan</button>
            <a class="btn btn-outline-secondary" href="<?= site_url('admin/events') ?>">Kembali</a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
