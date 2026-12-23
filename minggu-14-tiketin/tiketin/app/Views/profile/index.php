<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Profil<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container">
    <div class="page-head"><h1>Profil Saya</h1></div>
    <div class="row g-4">
        <div class="col-lg-6">
            <div class="panel-card">
                <h2>Data akun</h2>
                <form action="<?= site_url('profile') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3"><label class="form-label" for="email">Email</label><input class="form-control" id="email" value="<?= esc($user['email'], 'attr') ?>" disabled></div>
                    <div class="mb-3"><label class="form-label" for="name">Nama</label><input class="form-control" id="name" name="name" value="<?= esc(old('name', $user['name']), 'attr') ?>" required></div>
                    <div class="mb-3"><label class="form-label" for="phone">Telepon</label><input class="form-control" id="phone" name="phone" value="<?= esc(old('phone', $user['phone'] ?? ''), 'attr') ?>"></div>
                    <button class="btn btn-marun" type="submit">Simpan</button>
                </form>
            </div>
            <div class="panel-card mt-4">
                <h2>Ubah password</h2>
                <form action="<?= site_url('profile/password') ?>" method="post">
                    <?= csrf_field() ?>
                    <div class="mb-3"><label class="form-label" for="password_lama">Password lama</label><input class="form-control" type="password" id="password_lama" name="password_lama" required autocomplete="current-password"></div>
                    <div class="mb-3"><label class="form-label" for="password">Password baru</label><input class="form-control" type="password" id="password" name="password" required minlength="8" autocomplete="new-password"></div>
                    <div class="mb-3"><label class="form-label" for="password_confirm">Ulangi password baru</label><input class="form-control" type="password" id="password_confirm" name="password_confirm" required autocomplete="new-password"></div>
                    <button class="btn btn-outline-marun" type="submit">Ubah Password</button>
                </form>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="panel-card">
                <h2>Riwayat aktivitas</h2>
                <?php if (! $riwayat): ?>
                    <p class="text-muted mb-0">Belum ada aktivitas.</p>
                <?php else: ?>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($riwayat as $r): ?>
                            <li class="py-2 border-bottom"><strong><?= esc($r['activity']) ?></strong><br><span class="small text-muted"><?= esc($r['description']) ?> &middot; <?= esc(tgl_jam($r['created_at'])) ?></span></li>
                        <?php endforeach ?>
                    </ul>
                <?php endif ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
