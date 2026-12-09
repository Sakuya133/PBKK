<h1 class="h3 mb-1 text-gray-800">Dashboard Dosen</h1>
<p class="text-muted mb-4">Periode aktif: <strong><?= $periode ? html_escape($periode->nama) : 'belum ada' ?></strong></p>
<?php $this->load->view('dashboard/_kartu', array('stat' => $stat)); ?>
<a href="<?= site_url('perwalian') ?>" class="btn btn-primary mr-2">Perwalian KRS</a>
<a href="<?= site_url('kelas-saya') ?>" class="btn btn-outline-primary">Kelas Saya</a>
