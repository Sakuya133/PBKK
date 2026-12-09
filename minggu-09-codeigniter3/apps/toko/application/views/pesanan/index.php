<h1 class="h4 mb-3">Pesanan saya</h1>
<?php if (!$rows): ?><div class="alert alert-light border text-center py-4">Belum ada pesanan. <a href="<?= site_url('katalog') ?>">Mulai belanja</a></div>
<?php else: ?>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0" id="tabel-pesanan">
    <thead><tr><th>Kode</th><th>Tanggal</th><th>Total</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($rows as $p): ?>
        <tr><td><?= html_escape($p->kode) ?></td><td><?= html_escape(date('d/m/Y H:i', strtotime($p->created_at))) ?></td>
            <td><?= rupiah($p->total) ?></td><td><?= badge_status($p->status) ?></td>
            <td class="text-end"><a class="btn btn-sm btn-outline-brand" href="<?= site_url('pesanan/' . $p->id) ?>">Detail</a></td></tr>
    <?php endforeach; ?></tbody>
</table></div></div>
<?php endif; ?>
