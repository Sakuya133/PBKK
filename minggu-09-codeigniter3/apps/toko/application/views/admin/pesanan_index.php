<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><h1 class="h4 mb-0">Pesanan</h1>
    <form method="get" class="d-flex gap-2"><label class="visually-hidden" for="status">Status</label>
        <select name="status" id="status" class="form-select form-select-sm" onchange="this.form.submit()"><option value="">Semua status</option>
            <?php foreach ($daftar_status as $s): ?><option value="<?= html_escape($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= html_escape($s) ?></option><?php endforeach; ?></select></form></div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0" id="tabel-pesanan-admin">
    <thead><tr><th>Kode</th><th>Pelanggan</th><th>Tanggal</th><th>Pembayaran</th><th class="text-end">Total</th><th>Status</th><th></th></tr></thead>
    <tbody><?php foreach ($rows as $p): ?>
        <tr><td><?= html_escape($p->kode) ?></td><td><?= html_escape($p->pelanggan) ?></td><td><?= html_escape(date('d/m/Y', strtotime($p->created_at))) ?></td>
        <td><?= $p->metode_bayar === 'cod' ? 'COD' : 'Transfer' ?></td><td class="text-end"><?= rupiah($p->total) ?></td><td><?= badge_status($p->status) ?></td>
        <td class="text-end"><a class="btn btn-sm btn-outline-brand" href="<?= site_url('admin/pesanan/' . $p->id) ?>">Kelola</a></td></tr>
    <?php endforeach; ?></tbody>
</table></div></div>
