<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Kontak<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
/** @var array<string,string> $errors */
$hp = config('Honeypot');
$field = static function (string $nama) use ($errors): string {
    return isset($errors[$nama]) ? 'is-invalid' : '';
};
?>
<section class="page-head">
    <div class="container">
        <nav aria-label="Breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="<?= url_to('home') ?>">Beranda</a></li><li class="breadcrumb-item active" aria-current="page">Kontak</li></ol></nav>
        <h1>Hubungi kami</h1>
        <p class="lead">Ada pertanyaan tentang produk atau pesanan? Tulis pesan Anda, kami balas dalam satu hari kerja.</p>
    </div>
</section>

<section class="container section pt-0">
    <div class="row g-4 g-lg-5">
        <div class="col-lg-5">
            <div class="info-card mb-3">
                <ul class="list-unstyled contact-list mb-0">
                    <li><i class="bi bi-geo-alt" aria-hidden="true"></i><div><strong>Alamat</strong><span>Jl. Contoh Raya No. 10, Surabaya (alamat fiktif)</span></div></li>
                    <li><i class="bi bi-envelope" aria-hidden="true"></i><div><strong>Email</strong><span>halo@shopease.test</span></div></li>
                    <li><i class="bi bi-telephone" aria-hidden="true"></i><div><strong>Telepon</strong><span>(031) 555-0100</span></div></li>
                    <li><i class="bi bi-clock" aria-hidden="true"></i><div><strong>Jam layanan</strong><span>Senin sampai Jumat, 08.00 sampai 17.00 WIB</span></div></li>
                </ul>
            </div>
            <img class="img-fluid map-img" src="<?= asset_url('img/map-placeholder.svg') ?>" alt="Peta lokasi toko (gambar contoh)" width="800" height="420">
        </div>

        <div class="col-lg-7">
            <form class="form-card" action="<?= url_to('contact.send') ?>" method="post" novalidate>
                <?= csrf_field() ?>
                <h2 class="h4 mb-4">Kirim pesan</h2>

                <?php if ($errors): ?>
                    <div class="alert alert-danger" role="alert">Pesan belum terkirim. Periksa kembali isian yang ditandai.</div>
                <?php endif ?>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="nama">Nama</label>
                        <input class="form-control <?= $field('nama') ?>" id="nama" name="nama" type="text" value="<?= esc(old('nama')) ?>" maxlength="80" required aria-describedby="e-nama">
                        <div class="invalid-feedback" id="e-nama"><?= esc($errors['nama'] ?? '') ?></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="email">Email</label>
                        <input class="form-control <?= $field('email') ?>" id="email" name="email" type="email" value="<?= esc(old('email')) ?>" maxlength="120" required aria-describedby="e-email">
                        <div class="invalid-feedback" id="e-email"><?= esc($errors['email'] ?? '') ?></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="subjek">Subjek</label>
                        <input class="form-control <?= $field('subjek') ?>" id="subjek" name="subjek" type="text" value="<?= esc(old('subjek')) ?>" maxlength="100" required aria-describedby="e-subjek">
                        <div class="invalid-feedback" id="e-subjek"><?= esc($errors['subjek'] ?? '') ?></div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="pesan">Pesan</label>
                        <textarea class="form-control <?= $field('pesan') ?>" id="pesan" name="pesan" rows="5" maxlength="1000" required aria-describedby="e-pesan"><?= esc(old('pesan')) ?></textarea>
                        <div class="invalid-feedback" id="e-pesan"><?= esc($errors['pesan'] ?? '') ?></div>
                    </div>
                </div>

                <!-- Honeypot: tersembunyi bagi manusia. Bot yang mengisinya ditolak oleh filter honeypot. -->
                <div class="hp-field" aria-hidden="true">
                    <label for="<?= esc($hp->name, 'attr') ?>">Jangan diisi</label>
                    <input type="text" id="<?= esc($hp->name, 'attr') ?>" name="<?= esc($hp->name, 'attr') ?>" value="" tabindex="-1" autocomplete="off">
                </div>

                <button class="btn btn-brand btn-lg mt-4" type="submit"><i class="bi bi-send me-2" aria-hidden="true"></i>Kirim pesan</button>
            </form>
        </div>
    </div>
</section>
<?= $this->endSection() ?>
