<h1 class="h3 mb-1 text-gray-800">Dashboard Admin</h1>
<p class="text-muted mb-4">Periode aktif: <strong><?= $periode ? html_escape($periode->nama) : 'belum ada' ?></strong></p>
<?php $this->load->view('dashboard/_kartu', array('stat' => $stat)); ?>
<div class="card shadow mb-4" style="max-width:640px"><div class="card-header py-3"><h6 class="m-0 font-weight-bold text-primary">Status KRS periode aktif</h6></div>
<div class="card-body">
    <?php if (!$krs_status): ?><p class="text-muted mb-0">Belum ada KRS.</p><?php endif; ?>
    <?php $tot = 0; foreach ($krs_status as $k) { $tot += $k->n; } foreach ($krs_status as $k): $pct = $tot ? round($k->n / $tot * 100) : 0; ?>
        <h4 class="small font-weight-bold"><?= html_escape(ucfirst($k->status)) ?> <span class="float-right"><?= (int) $k->n ?></span></h4>
        <div class="progress mb-3"><div class="progress-bar" style="width:<?= $pct ?>%"></div></div>
    <?php endforeach; ?>
</div></div>
