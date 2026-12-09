<p class="term-line"><span class="prompt">$</span> ./kontak</p>
<h1 class="mb-4">Kontak</h1>
<div class="row g-3">
    <div class="col-md-6">
        <div class="card term-card h-100"><div class="card-body">
            <h2 class="h6 text-accent"><i class="fab fa-github me-2"></i>GitHub</h2>
            <p class="mb-1"><a href="<?= html_escape($profil['github']) ?>"><?= html_escape($profil['github']) ?></a></p>
            <p class="mb-0 text-muted-term">Repositori pengumpulan tugas PBKK: <a href="<?= html_escape($profil['repo']) ?>">Sakuya133/PBKK</a></p>
        </div></div>
    </div>
    <div class="col-md-6">
        <div class="card term-card h-100"><div class="card-body">
            <h2 class="h6 text-accent"><i class="fas fa-map-marker-alt me-2"></i>Kampus</h2>
            <p class="mb-1"><?= html_escape($profil['kampus']) ?></p>
            <p class="mb-0 text-muted-term">Departemen <?= html_escape($profil['prodi']) ?>, Surabaya.</p>
        </div></div>
    </div>
</div>
