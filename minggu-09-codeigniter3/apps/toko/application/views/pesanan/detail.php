<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="h4 mb-0">Pesanan <?= html_escape($p->kode) ?></h1>
    <a href="<?= site_url('pesanan') ?>" class="btn btn-sm btn-outline-secondary">Kembali</a></div>
<?php $this->load->view('partials/pesanan_isi', array('p' => $p, 'items' => $items, 'admin' => FALSE)); ?>
    <?php if ($p->metode_bayar === 'transfer' && $p->status !== 'Dibatalkan'): ?>
    <div class="card mb-3"><div class="card-body">
        <h2 class="h6">Pembayaran transfer</h2>
        <p class="small mb-2"><?= html_escape($rekening) ?></p>
        <?php if ($p->bukti_bayar): ?>
            <p class="small mb-2 text-success"><i class="fas fa-check-circle me-1"></i>Bukti transfer sudah diunggah.</p>
            <a href="<?= site_url('pesanan/' . $p->id . '/lihat-bukti') ?>" target="_blank" rel="noopener"><img src="<?= site_url('pesanan/' . $p->id . '/lihat-bukti') ?>" alt="Bukti transfer" class="img-thumbnail mb-2" style="max-height:160px"></a>
        <?php endif; ?>
        <?php if ($p->status === 'Menunggu Pembayaran'): ?>
        <?= form_open_multipart('pesanan/' . $p->id . '/bukti', array('id' => 'form-bukti')) ?>
            <label class="form-label small" for="bukti">Unggah bukti transfer (JPG atau PNG, maksimum 2 MB)</label>
            <div class="input-group"><input type="file" class="form-control" id="bukti" name="bukti" accept=".jpg,.jpeg,.png">
            <button class="btn btn-brand" type="submit" id="btn-upload-bukti">Unggah</button></div>
        <?= form_close() ?>
        <?php endif; ?>
    </div></div>
    <?php endif; ?>
    <?php if ($p->status === 'Menunggu Pembayaran'): ?>
        <?= form_open('pesanan/' . $p->id . '/batal', array('onsubmit' => "return confirm('Batalkan pesanan ini?')")) ?>
            <button class="btn btn-outline-danger btn-sm" type="submit" id="btn-batal">Batalkan pesanan</button>
        <?= form_close() ?>
    <?php endif; ?>
</div></div>
