<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title><?= html_escape($title) ?> | SIAKAD</title>
    <link rel="stylesheet" href="<?= base_url('assets/sbadmin/css/fontawesome.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/sbadmin/css/sb-admin-2.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/admin-theme.css') ?>">
</head>
<body id="page-top">
<div id="wrapper">
    <?php $this->load->view('partials/admin_sidebar', array('user' => $user)); ?>
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <?php $this->load->view('partials/admin_topbar', array('user' => $user)); ?>
            <div class="container-fluid">
                <?php $this->load->view('partials/flash', array('bs4' => TRUE)); ?>
                <?= $content ?>
            </div>
        </div>
        <footer class="sticky-footer bg-white">
            <div class="container my-auto"><div class="copyright text-center my-auto">
                <span>SIAKAD &middot; Tugas PBKK Minggu 9 &middot; CodeIgniter <?= CI_VERSION ?> &middot; template SB Admin 2 (MIT)</span>
            </div></div>
        </footer>
    </div>
</div>

<!-- Modal logout (POST + CSRF) -->
<div class="modal fade" id="logoutModal" tabindex="-1" role="dialog" aria-hidden="true">
    <div class="modal-dialog" role="document"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">Keluar dari sistem?</h5>
            <button class="close" type="button" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button></div>
        <div class="modal-body">Sesi Anda akan diakhiri.</div>
        <div class="modal-footer">
            <button class="btn btn-secondary" type="button" data-dismiss="modal">Batal</button>
            <?= form_open('logout', array('class' => 'd-inline')) ?>
                <button type="submit" class="btn btn-primary" id="btn-logout">Keluar</button>
            <?= form_close() ?>
        </div>
    </div></div>
</div>

<script src="<?= base_url('assets/sbadmin/vendor/jquery/jquery.min.js') ?>"></script>
<script src="<?= base_url('assets/sbadmin/vendor/bootstrap/js/bootstrap.bundle.min.js') ?>"></script>
<script src="<?= base_url('assets/sbadmin/vendor/jquery-easing/jquery.easing.min.js') ?>"></script>
<script src="<?= base_url('assets/sbadmin/js/sb-admin-2.min.js') ?>"></script>
<script src="<?= base_url('assets/js/admin.js') ?>"></script>
</body>
</html>
