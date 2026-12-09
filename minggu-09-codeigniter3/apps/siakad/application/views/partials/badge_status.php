<?php $kelas = array('draft' => 'secondary', 'diajukan' => 'warning', 'disetujui' => 'success', 'ditolak' => 'danger', 'belum' => 'light'); ?>
<span class="badge badge-<?= isset($kelas[$status]) ? $kelas[$status] : 'secondary' ?> status-krs"><?= html_escape($status) ?></span>
