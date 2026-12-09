<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Log autentikasi<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php /** @var list<array> $logs @var string $event @var list<string> $events */ ?>
<?= view('admin/_head', ['aktif' => 'logs', 'judul' => 'Log autentikasi']) ?>
<section class="container section pt-0">
    <form class="filter-bar mb-3" action="<?= url_to('admin.logs') ?>" method="get">
        <div class="row g-3 align-items-end">
            <div class="col-sm-6 col-lg-4">
                <label class="form-label" for="f-event">Event</label>
                <select class="form-select" id="f-event" name="event">
                    <option value="">Semua event</option>
                    <?php foreach ($events as $e): ?><option value="<?= esc($e, 'attr') ?>" <?= $e === $event ? 'selected' : '' ?>><?= esc($e) ?></option><?php endforeach ?>
                </select>
            </div>
            <div class="col-auto"><button class="btn btn-brand" type="submit"><i class="bi bi-funnel me-1" aria-hidden="true"></i>Terapkan</button></div>
            <div class="col-auto"><a class="btn btn-outline-brand" href="<?= url_to('admin.logs') ?>">Atur ulang</a></div>
        </div>
    </form>
    <div class="form-card p-3"><?= view('admin/_log_table', ['logs' => $logs]) ?></div>
    <?php if ($pager->getPageCount() > 1): ?><div class="mt-4 d-flex justify-content-center"><?= $pager->links('default', 'shopease') ?></div><?php endif ?>
</section>
<?= $this->endSection() ?>
