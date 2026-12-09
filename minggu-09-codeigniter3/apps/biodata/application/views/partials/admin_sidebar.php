<?php $seg2 = $this->uri->segment(2); ?>
<ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
    <a class="sidebar-brand d-flex align-items-center justify-content-center" href="<?= site_url('admin') ?>">
        <div class="sidebar-brand-icon"><i class="fas fa-terminal"></i></div>
        <div class="sidebar-brand-text mx-3">Biodata</div>
    </a>
    <hr class="sidebar-divider my-0">
    <li class="nav-item <?= $seg2 === '' ? 'active' : '' ?>">
        <a class="nav-link" href="<?= site_url('admin') ?>"><i class="fas fa-fw fa-tachometer-alt"></i><span>Dashboard</span></a>
    </li>
    <hr class="sidebar-divider">
    <div class="sidebar-heading">Data</div>
    <li class="nav-item <?= $seg2 === 'mahasiswa' ? 'active' : '' ?>">
        <a class="nav-link" href="<?= site_url('admin/mahasiswa') ?>"><i class="fas fa-fw fa-user-graduate"></i><span>Data Mahasiswa</span></a>
    </li>
    <?php if ($user['role'] === 'admin'): ?>
    <li class="nav-item <?= $seg2 === 'users' ? 'active' : '' ?>">
        <a class="nav-link" href="<?= site_url('admin/users') ?>"><i class="fas fa-fw fa-users-cog"></i><span>Kelola User</span></a>
    </li>
    <?php endif; ?>
    <hr class="sidebar-divider">
    <li class="nav-item">
        <a class="nav-link" href="<?= site_url() ?>"><i class="fas fa-fw fa-globe"></i><span>Lihat Situs</span></a>
    </li>
    <div class="text-center d-none d-md-inline mt-3"><button class="rounded-circle border-0" id="sidebarToggle"></button></div>
</ul>
