<h1 class="h3 mb-1 text-gray-800">Dashboard Mahasiswa</h1>
<p class="text-muted mb-4"><?= html_escape($m->nama) ?> &middot; <?= html_escape($m->nrp) ?> &middot; <?= html_escape($m->prodi) ?>
    <?php if ($krs): ?>&middot; KRS <?php $this->load->view('partials/badge_status', array('status' => $krs->status)); ?><?php endif; ?></p>
<?php $this->load->view('dashboard/_kartu', array('stat' => $stat)); ?>
<a href="<?= site_url('krs') ?>" class="btn btn-primary mr-2">Isi KRS</a>
<a href="<?= site_url('khs') ?>" class="btn btn-outline-primary mr-2">KHS</a>
<a href="<?= site_url('transkrip') ?>" class="btn btn-outline-primary">Transkrip</a>
