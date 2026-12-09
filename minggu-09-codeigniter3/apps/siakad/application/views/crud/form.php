<?php $nilai = function ($f) use ($row) { return set_value($f, $row ? $row->$f : ''); }; ?>
<h1 class="h3 mb-3 text-gray-800"><?= html_escape($title) ?></h1>
<div class="card shadow mb-4"><div class="card-body" style="max-width:720px">
<?= form_open('admin/' . $slug . ($row ? '/' . $row->id . '/edit' : '/tambah'), array('novalidate' => 'novalidate', 'id' => 'form-crud')) ?>
    <?php foreach ($fields as $nama => $f): $v = $nilai($nama); $err = form_error($nama); ?>
        <div class="form-group">
            <label for="f-<?= $nama ?>"><?= html_escape($f['label']) ?></label>
            <?php if ($f['type'] === 'select'): ?>
                <select class="form-control <?= $err ? 'is-invalid' : '' ?>" id="f-<?= $nama ?>" name="<?= $nama ?>">
                    <option value=""><?= empty($f['kosong']) ? '- pilih -' : '- tidak ada -' ?></option>
                    <?php foreach ($f['options'] as $val => $teks): ?>
                        <option value="<?= html_escape($val) ?>" <?= (string) $v === (string) $val ? 'selected' : '' ?>><?= html_escape($teks) ?></option>
                    <?php endforeach; ?>
                </select>
            <?php else: ?>
                <input type="<?= $f['type'] === 'time' ? 'time' : html_escape($f['type']) ?>" class="form-control <?= $err ? 'is-invalid' : '' ?>"
                    id="f-<?= $nama ?>" name="<?= $nama ?>" value="<?= html_escape($f['type'] === 'time' ? substr((string) $v, 0, 5) : $v) ?>">
            <?php endif; ?>
            <div class="invalid-feedback"><?= strip_tags($err) ?></div>
        </div>
    <?php endforeach; ?>
    <button type="submit" class="btn btn-primary" id="btn-simpan">Simpan</button>
    <a href="<?= site_url('admin/' . $slug) ?>" class="btn btn-outline-secondary">Batal</a>
<?= form_close() ?>
</div></div>
