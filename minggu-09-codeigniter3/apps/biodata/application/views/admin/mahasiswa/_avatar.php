<?php if (!empty($m->foto)): ?>
    <img src="<?= base_url('uploads/foto/' . $m->foto) ?>" alt="Foto <?= html_escape($m->nama) ?>" class="rounded-circle" style="width:<?= (int) $ukuran ?>px;height:<?= (int) $ukuran ?>px;object-fit:cover">
<?php else: ?>
    <span class="avatar-ini rounded-circle d-inline-flex align-items-center justify-content-center" style="width:<?= (int) $ukuran ?>px;height:<?= (int) $ukuran ?>px;font-size:<?= (int) ($ukuran / 2.6) ?>px"><?= html_escape(strtoupper(substr($m->nama, 0, 1))) ?></span>
<?php endif; ?>
