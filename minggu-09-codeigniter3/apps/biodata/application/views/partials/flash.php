<?php $bs4 = !empty($bs4); ?>
<?php foreach (array('ok' => 'success', 'err' => 'danger') as $k => $kelas): ?>
    <?php if ($this->session->flashdata($k)): ?>
        <div class="alert alert-<?= $kelas ?> alert-dismissible fade show" role="alert" id="flash-<?= $k ?>">
            <?= html_escape($this->session->flashdata($k)) ?>
            <?php if ($bs4): ?>
                <button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            <?php else: ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
            <?php endif; ?>
        </div>
    <?php endif; ?>
<?php endforeach; ?>
