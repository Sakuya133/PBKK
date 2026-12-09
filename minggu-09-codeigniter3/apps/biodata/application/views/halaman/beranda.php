<section class="hero mb-5">
    <p class="term-line"><span class="prompt">$</span> whoami</p>
    <h1 class="display-5 fw-bold mb-2"><?= html_escape($profil['nama']) ?></h1>
    <p class="lead text-muted-term mb-3"><?= html_escape($profil['tagline']) ?></p>
    <div class="d-flex flex-wrap gap-2 mb-4">
        <span class="chip"><i class="fas fa-id-card me-1"></i>NRP <?= html_escape($profil['nrp']) ?></span>
        <span class="chip"><i class="fas fa-university me-1"></i>ITS</span>
        <span class="chip"><i class="fas fa-laptop-code me-1"></i><?= html_escape($profil['prodi']) ?></span>
    </div>
    <a href="<?= site_url('tentang') ?>" class="btn btn-term me-2">cat tentang.txt</a>
    <a href="<?= site_url('kontak') ?>" class="btn btn-outline-term">./kontak</a>
</section>

<section class="mb-5">
    <p class="term-line"><span class="prompt">$</span> ls minat/</p>
    <div class="row g-3">
        <?php foreach ($profil['minat'] as $slug => $m): ?>
            <div class="col-md-4">
                <a href="<?= site_url('minat/' . $slug) ?>" class="card term-card h-100 text-decoration-none">
                    <div class="card-body">
                        <h2 class="h5 text-accent"><?= html_escape($m['judul']) ?></h2>
                        <p class="mb-0 text-muted-term"><?= html_escape($m['ringkasan']) ?></p>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
</section>

<section>
    <p class="term-line"><span class="prompt">$</span> cat cve.log</p>
    <div class="card term-card border-accent">
        <div class="card-body d-flex flex-column flex-md-row align-items-md-center gap-3">
            <div class="cve-badge"><i class="fas fa-bug"></i></div>
            <div>
                <h2 class="h5 mb-1 text-accent"><?= html_escape($profil['cve']['id']) ?></h2>
                <p class="mb-0 text-muted-term"><?= html_escape($profil['cve']['ringkasan']) ?></p>
            </div>
        </div>
    </div>
</section>
