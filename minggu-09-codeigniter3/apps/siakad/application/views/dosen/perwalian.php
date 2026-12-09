<h1 class="h3 mb-1 text-gray-800">Perwalian KRS</h1>
<p class="text-muted mb-3">Periode <?= $periode ? html_escape($periode->nama) : '-' ?></p>
<div class="card shadow"><div class="table-responsive"><table class="table table-hover mb-0" id="tabel-perwalian">
    <thead class="thead-light"><tr><th>NRP</th><th>Nama</th><th>SKS</th><th>Status KRS</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($rows as $r): ?>
        <tr><td><?= html_escape($r->nrp) ?></td><td><?= html_escape($r->nama) ?></td><td><?= (int) $r->sks ?></td>
            <td><?php $this->load->view('partials/badge_status', array('status' => $r->status)); ?></td>
            <td class="text-right"><?php if ($r->krs_id): ?><a class="btn btn-sm btn-primary" href="<?= site_url('perwalian/' . $r->krs_id) ?>">Tinjau</a><?php endif; ?></td></tr>
    <?php endforeach; ?>
    </tbody>
</table></div></div>
