<?php
// menu panel pengelola. Admin melihat semua menu, organizer hanya menu acaranya.
$menu = [
    ['admin/dashboard', 'Dashboard', ['admin', 'organizer']],
    ['admin/events', 'Acara', ['admin', 'organizer']],
    ['admin/bookings', 'Booking', ['admin', 'organizer']],
    ['admin/payments', 'Pembayaran', ['admin', 'organizer']],
    ['admin/etickets', 'E-Tiket', ['admin', 'organizer']],
    ['admin/checkins', 'Kehadiran', ['admin', 'organizer']],
    ['admin/reports', 'Laporan', ['admin', 'organizer']],
    ['admin/users', 'Pengguna', ['admin']],
    ['admin/event-categories', 'Kategori Acara', ['admin']],
    ['admin/activity-logs', 'Log Aktivitas', ['admin']],
    ['admin/settings', 'Pengaturan', ['admin']],
];
?>
<nav class="panel-nav" aria-label="Menu pengelola">
    <?php foreach ($menu as [$alamat, $nama, $peran]): ?>
        <?php if (in_array(peran(), $peran, true)): ?>
            <a class="<?= menu_aktif($alamat) ?>" href="<?= site_url($alamat) ?>"><?= esc($nama) ?></a>
        <?php endif ?>
    <?php endforeach ?>
</nav>
