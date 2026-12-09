<h1 class="h4 mb-3">Laporan penjualan per bulan</h1>
<p class="text-muted small">Dihitung dari pesanan berstatus Diproses, Dikirim, dan Selesai. Harga memakai snapshot saat checkout.</p>
<div class="row g-3"><div class="col-lg-8"><div class="card"><div class="table-responsive"><table class="table align-middle mb-0" id="tabel-laporan">
    <thead><tr><th>Bulan</th><th class="text-end">Pesanan</th><th class="text-end">Produk</th><th class="text-end">Ongkir</th><th class="text-end">Total</th><th style="width:25%"></th></tr></thead>
    <tbody>
    <?php if (!$rows): ?><tr><td colspan="6" class="text-center text-muted py-3">Belum ada penjualan.</td></tr><?php endif; ?>
    <?php foreach ($rows as $r): $pct = $maks ? round($r->total / $maks * 100) : 0; ?>
        <tr><td><?= html_escape(bulan_indonesia($r->bulan)) ?></td><td class="text-end"><?= (int) $r->jumlah_pesanan ?></td>
        <td class="text-end"><?= rupiah($r->produk) ?></td><td class="text-end"><?= rupiah($r->ongkir) ?></td><td class="text-end fw-bold"><?= rupiah($r->total) ?></td>
        <td><div class="bar"><span style="width:<?= $pct ?>%"></span></div></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div></div>
<div class="col-lg-4"><div class="card"><div class="card-body"><h2 class="h6">Produk terlaris</h2>
    <ol class="mb-0 ps-3"><?php foreach ($terlaris as $t): ?><li class="mb-1"><?= html_escape($t->nama_produk) ?> <span class="text-muted small">(<?= (int) $t->terjual ?> terjual)</span></li><?php endforeach; ?></ol></div></div></div></div>
