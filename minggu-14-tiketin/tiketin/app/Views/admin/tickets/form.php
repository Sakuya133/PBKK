<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= $tiket ? 'Ubah' : 'Tambah' ?> Kategori Tiket<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $waktu = static fn ($v) => $v ? str_replace(' ', 'T', substr($v, 0, 16)) : ''; ?>
<div class="container">
    <div class="page-head"><h1><?= $tiket ? 'Ubah' : 'Tambah' ?> Kategori Tiket</h1><p class="text-muted mb-0">Acara: <?= esc($event['event_name']) ?></p></div>
    <?= view('partials/panel_nav') ?>
    <div class="panel-card" style="max-width:720px">
        <form method="post" action="<?= $tiket ? site_url('admin/events/' . $event['id'] . '/tickets/update/' . $tiket['id']) : site_url('admin/events/' . $event['id'] . '/tickets/create') ?>">
            <?= csrf_field() ?>
            <div class="mb-3"><label class="form-label" for="ticket_name">Nama kategori (contoh: Early Bird, Regular, VIP)</label>
                <input class="form-control" id="ticket_name" name="ticket_name" value="<?= esc(old('ticket_name', $tiket['ticket_name'] ?? ''), 'attr') ?>" required maxlength="80"></div>
            <div class="row">
                <div class="col-md-4 mb-3"><label class="form-label" for="price">Harga (Rp)</label>
                    <input class="form-control" type="number" min="0" step="1" id="price" name="price" value="<?= esc(old('price', isset($tiket) ? (int) $tiket['price'] : ''), 'attr') ?>" required></div>
                <div class="col-md-4 mb-3"><label class="form-label" for="quota">Kuota</label>
                    <input class="form-control" type="number" min="1" id="quota" name="quota" value="<?= esc(old('quota', $tiket['quota'] ?? ''), 'attr') ?>" required></div>
                <div class="col-md-4 mb-3"><label class="form-label" for="max_per_order">Maks per pesanan</label>
                    <input class="form-control" type="number" min="1" max="20" id="max_per_order" name="max_per_order" value="<?= esc(old('max_per_order', $tiket['max_per_order'] ?? 5), 'attr') ?>" required></div>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label" for="sale_start">Mulai penjualan</label>
                    <input class="form-control" type="datetime-local" id="sale_start" name="sale_start" value="<?= esc(old('sale_start') ? str_replace(' ', 'T', old('sale_start')) : $waktu($tiket['sale_start'] ?? ''), 'attr') ?>" required></div>
                <div class="col-md-6 mb-3"><label class="form-label" for="sale_end">Akhir penjualan</label>
                    <input class="form-control" type="datetime-local" id="sale_end" name="sale_end" value="<?= esc(old('sale_end') ? str_replace(' ', 'T', old('sale_end')) : $waktu($tiket['sale_end'] ?? ''), 'attr') ?>" required></div>
            </div>
            <div class="mb-3"><label class="form-label" for="status">Status</label>
                <select class="form-select" id="status" name="status">
                    <option value="active" <?= old('status', $tiket['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Aktif</option>
                    <option value="inactive" <?= old('status', $tiket['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Nonaktif</option>
                </select></div>
            <button class="btn btn-marun" type="submit">Simpan</button>
            <a class="btn btn-outline-secondary" href="<?= site_url('admin/events/' . $event['id']) ?>">Kembali</a>
        </form>
    </div>
</div>
<?= $this->endSection() ?>
