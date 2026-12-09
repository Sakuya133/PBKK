<div class="d-sm-flex align-items-center justify-content-between mb-3">
    <h1 class="h3 mb-0 text-gray-800"><?= html_escape($judul) ?></h1>
    <a href="<?= site_url('admin/' . $slug . '/tambah') ?>" class="btn btn-primary btn-sm shadow-sm" id="btn-tambah"><i class="fas fa-plus fa-sm mr-1"></i>Tambah</a>
</div>
<div class="card shadow mb-4"><div class="table-responsive">
    <table class="table table-hover mb-0 tabel-master">
        <thead class="thead-light"><tr><th style="width:3rem">#</th>
            <?php foreach ($kolom as $label => $k): ?><th><?= html_escape($label) ?></th><?php endforeach; ?>
            <th class="text-right">Aksi</th></tr></thead>
        <tbody>
        <?php if (!$rows): ?><tr><td colspan="<?= count($kolom) + 2 ?>" class="text-center text-muted py-4">Belum ada data.</td></tr><?php endif; ?>
        <?php foreach ($rows as $i => $r): ?>
            <tr>
                <td><?= $i + 1 ?></td>
                <?php foreach ($kolom as $label => $k): ?><td><?= html_escape($r->$k === NULL ? '-' : $r->$k) ?></td><?php endforeach; ?>
                <td class="text-right text-nowrap">
                    <a href="<?= site_url('admin/' . $slug . '/' . $r->id . '/edit') ?>" class="btn btn-sm btn-outline-primary" title="Edit"><i class="fas fa-pen"></i></a>
                    <button type="button" class="btn btn-sm btn-outline-danger btn-hapus" title="Hapus"
                        data-action="<?= site_url('admin/' . $slug . '/' . $r->id . '/hapus') ?>" data-nama="<?= html_escape($r->{current($kolom)}) ?>"><i class="fas fa-trash"></i></button>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div></div>
<?php $this->load->view('partials/modal_hapus'); ?>
