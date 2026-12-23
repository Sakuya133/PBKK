<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title>Tiket <?= esc($t['ticket_code']) ?></title>
<style>
    @page { margin: 22px; }
    body { font-family: 'DejaVu Sans', sans-serif; color: #2b1a1d; font-size: 11px; }
    table { border-collapse: collapse; width: 100%; }
    .kartu { border: 2px solid #7a1f2b; }
    .utama { background: #fbf3e4; padding: 18px 20px; vertical-align: top; }
    .stub { width: 190px; background: #561520; color: #fff; text-align: center; padding: 16px 10px; border-left: 3px dashed #c9a227; vertical-align: middle; }
    .brand { color: #a8841a; font-weight: bold; letter-spacing: 2px; font-size: 10px; }
    h1 { font-size: 19px; color: #561520; margin: 6px 0 10px 0; }
    td.k { color: #6b5a5c; width: 90px; padding: 3px 0; }
    td.v { padding: 3px 0; font-weight: bold; }
    .qr { background: #fff; padding: 6px; width: 140px; height: 140px; }
    .kode { font-size: 9px; letter-spacing: 1px; color: #f3dfc0; margin-top: 8px; }
    .catatan { font-size: 9px; color: #6b5a5c; margin-top: 12px; }
</style>
</head>
<body>
<table class="kartu"><tr>
    <td class="utama">
        <div class="brand">TIKETIN &nbsp;|&nbsp; ADMIT ONE</div>
        <h1><?= esc($t['event_name']) ?></h1>
        <table>
            <tr><td class="k">Kategori</td><td class="v"><?= esc($t['ticket_name']) ?></td></tr>
            <tr><td class="k">Nama peserta</td><td class="v"><?= esc($t['attendee_name']) ?></td></tr>
            <tr><td class="k">Tanggal</td><td class="v"><?= esc(tgl_id($t['event_date'])) ?></td></tr>
            <tr><td class="k">Jam</td><td class="v"><?= esc(substr($t['start_time'], 0, 5)) ?> - <?= esc(substr($t['end_time'], 0, 5)) ?> WIB</td></tr>
            <tr><td class="k">Lokasi</td><td class="v"><?= esc($t['venue']) ?>, <?= esc($t['address']) ?></td></tr>
            <tr><td class="k">Booking</td><td class="v"><?= esc($t['booking_code']) ?></td></tr>
        </table>
        <div class="catatan">Satu QR hanya berlaku untuk satu kali masuk. Jangan bagikan tiket ini kepada orang lain.</div>
    </td>
    <td class="stub">
        <img class="qr" src="<?= $qr ?>" alt="QR">
        <div class="kode"><?= esc($t['ticket_code']) ?></div>
    </td>
</tr></table>
</body>
</html>
