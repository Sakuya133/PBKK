<?php
$u1 = $this->uri->segment(1); $u2 = $this->uri->segment(2);
$role = $user['role'];
$item = function ($url, $ikon, $teks, $aktif) {
    return '<li class="nav-item' . ($aktif ? ' active' : '') . '"><a class="nav-link" href="' . site_url($url) . '"><i class="fas fa-fw fa-' . $ikon . '"></i><span>' . $teks . '</span></a></li>';
};
?>
<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= site_url() ?>">
        <div class="sidebar-brand-icon"><i class="fas fa-graduation-cap"></i></div>
        <div class="sidebar-brand-text mx-3">SIAKAD</div>
    </a>
    <hr class="sidebar-divider my-0">
    <?= $item('', 'tachometer-alt', 'Dashboard', $u1 === '') ?>
    <hr class="sidebar-divider">
    <?php if ($role === 'admin'): ?>
        <div class="sidebar-heading">Master Data</div>
        <?= $item('admin/prodi', 'sitemap', 'Program Studi', $u2 === 'prodi') ?>
        <?= $item('admin/mahasiswa', 'user-graduate', 'Mahasiswa', $u2 === 'mahasiswa') ?>
        <?= $item('admin/dosen', 'chalkboard-teacher', 'Dosen', $u2 === 'dosen') ?>
        <?= $item('admin/matkul', 'book', 'Mata Kuliah', $u2 === 'matkul') ?>
        <hr class="sidebar-divider">
        <div class="sidebar-heading">Akademik</div>
        <?= $item('admin/periode', 'calendar-alt', 'Periode', $u2 === 'periode') ?>
        <?= $item('admin/kelas', 'door-open', 'Kelas dan Jadwal', $u2 === 'kelas') ?>
    <?php elseif ($role === 'dosen'): ?>
        <div class="sidebar-heading">Dosen</div>
        <?= $item('kelas-saya', 'door-open', 'Kelas Saya', $u1 === 'kelas-saya') ?>
        <?= $item('perwalian', 'user-check', 'Perwalian KRS', $u1 === 'perwalian') ?>
    <?php else: ?>
        <div class="sidebar-heading">Akademik</div>
        <?= $item('krs', 'clipboard-list', 'KRS', $u1 === 'krs') ?>
        <?= $item('khs', 'file-alt', 'KHS', $u1 === 'khs') ?>
        <?= $item('transkrip', 'scroll', 'Transkrip', $u1 === 'transkrip') ?>
    <?php endif; ?>
    <div class="text-center d-none d-md-inline mt-3"><button class="rounded-circle border-0" id="sidebarToggle"></button></div>
</ul>
