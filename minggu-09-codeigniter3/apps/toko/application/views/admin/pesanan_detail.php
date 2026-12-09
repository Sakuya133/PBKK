<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h4 mb-0">Pesanan <?= html_escape($p->kode) ?></h1>
    <a href="<?= site_url('admin/pesanan') ?>" class="btn btn-sm btn-outline-secondary">Kembali</a></div>
<?php $this->load->view('partials/pesanan_isi', array('p' => $p, 'items' => $items, 'admin' => TRUE)); ?>
    <?php if ($p->metode_bayar === 'transfer'): ?>
    <div class="card mb-3"><div class="card-body"><h2 class="h6">Bukti transfer</h2>
        <?php if ($p->bukti_bayar): ?><a href="<?= site_url('admin/pesanan/' . $p->id . '/bukti') ?>" target="_blank" rel="noopener"><img src="<?= site_url('admin/pesanan/' . $p->id . '/bukti') ?>" alt="Bukti transfer" class="img-thumbnail" style="max-height:180px"></a>
        <?php else: ?><p class="text-muted small mb-0">Belum diunggah pelanggan.</p><?php endif; ?></div></div>
    <?php endif; ?>
    <div class="card"><div class="card-body"><h2 class="h6">Ubah status</h2>
        <p class="small text-muted">Status saat ini: <?= badge_status($p->status) ?></p>
        <?php if (!$berikut): ?><p class="mb-0 text-muted small">Pesanan sudah final dan tidak dapat diubah.</p><?php endif; ?>
        <?php foreach ($berikut as $s): ?>
            <?= form_open('admin/pesanan/' . $p->id . '/status', array('class' => 'mb-2', 'id' => 'form-status-' . url_title($s, '-', TRUE)), array('status' => $s)) ?>
                <?php if ($s === 'Dikirim'): ?>
                    <div class="input-group"><input type="text" name="resi" class="form-control" placeholder="Nomor resi" aria-label="Nomor resi" maxlength="50">
                    <button class="btn btn-brand" type="submit">Kirim pesanan</button></div>
                <?php else: ?>
                    <button class="btn btn-<?= $s === 'Dibatalkan' ? 'outline-danger' : 'brand' ?> w-100" type="submit">Ubah ke <?= html_escape($s) ?><?= $s === 'Dibatalkan' ? ' (stok dikembalikan)' : '' ?></button>
                <?php endif; ?>
            <?= form_close() ?>
        <?php endforeach; ?>
    </div></div>
</div></div>
