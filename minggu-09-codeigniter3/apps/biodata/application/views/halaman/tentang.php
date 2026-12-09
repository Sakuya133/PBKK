<p class="term-line"><span class="prompt">$</span> cat tentang.txt</p>
<h1 class="mb-4">Tentang saya</h1>
<div class="row g-4">
    <div class="col-lg-7">
        <?php foreach ($profil['bio'] as $p): ?>
            <p><?= html_escape($p) ?></p>
        <?php endforeach; ?>
        <h2 class="h5 text-accent mt-4">Pendidikan</h2>
        <?php foreach ($profil['pendidikan'] as $e): ?>
            <div class="timeline-item">
                <div class="text-muted-term small"><?= html_escape($e['tahun']) ?></div>
                <div class="fw-semibold"><?= html_escape($e['judul']) ?></div>
                <div class="text-muted-term"><?= html_escape($e['tempat']) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="col-lg-5">
        <div class="card term-card">
            <div class="card-body">
                <h2 class="h6 text-accent mb-3">Data singkat</h2>
                <dl class="row mb-0">
                    <dt class="col-4">Nama</dt><dd class="col-8"><?= html_escape($profil['nama']) ?></dd>
                    <dt class="col-4">NRP</dt><dd class="col-8"><?= html_escape($profil['nrp']) ?></dd>
                    <dt class="col-4">Kampus</dt><dd class="col-8"><?= html_escape($profil['kampus']) ?></dd>
                    <dt class="col-4">Prodi</dt><dd class="col-8"><?= html_escape($profil['prodi']) ?></dd>
                    <dt class="col-4">CVE</dt><dd class="col-8"><?= html_escape($profil['cve']['id']) ?></dd>
                </dl>
            </div>
        </div>
    </div>
</div>
