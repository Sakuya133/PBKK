<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?>Check-in<?= $this->endSection() ?>
<?= $this->section('content') ?>
<div class="container section">
    <div class="page-head"><h1>Check-in Tiket</h1></div>
    <?php if (! $acara): ?>
        <div class="empty-state"><i class="bi bi-person-badge" aria-hidden="true"></i><p>Kamu belum ditugaskan di acara mana pun.</p></div>
    <?php else: ?>
    <div class="scan-wrap">
        <form method="get" action="<?= site_url('officer/checkin') ?>" class="mb-3">
            <label class="form-label" for="event">Acara</label>
            <select class="form-select" id="event" name="event" onchange="this.form.submit()">
                <?php foreach ($acara as $a): ?>
                    <option value="<?= $a['id'] ?>" <?= $terpilih && (int) $terpilih['id'] === (int) $a['id'] ? 'selected' : '' ?>><?= esc($a['event_name']) ?> (<?= esc(tgl_id($a['event_date'], false)) ?>)</option>
                <?php endforeach ?>
            </select>
        </form>

        <?php if ($terpilih): ?>
        <div class="row g-2 mb-3 text-center">
            <div class="col-6"><div class="stat-card marun"><div class="angka" id="jml-masuk"><?= (int) $ringkas['masuk'] ?></div><div class="label">Sudah masuk</div></div></div>
            <div class="col-6"><div class="stat-card"><div class="angka" id="jml-total"><?= (int) $ringkas['total'] ?></div><div class="label">Tiket terjual</div></div></div>
        </div>

        <div class="panel-card mb-3">
            <div id="pemindai" aria-label="Pemindai kamera"></div>
            <div class="d-flex gap-2 justify-content-center mt-3">
                <button type="button" class="btn btn-marun" id="btn-kamera"><i class="bi bi-camera me-1" aria-hidden="true"></i>Nyalakan kamera</button>
                <button type="button" class="btn btn-outline-secondary d-none" id="btn-stop">Matikan kamera</button>
            </div>
            <p class="small text-muted text-center mt-2 mb-0" id="info-kamera">Kamera hanya bisa dipakai lewat localhost atau HTTPS.</p>
        </div>

        <form class="panel-card mb-3" id="form-manual" autocomplete="off">
            <label class="form-label" for="kode">Input manual (kode tiket atau token QR)</label>
            <div class="input-group">
                <input class="form-control form-control-lg" id="kode" name="code" placeholder="TKT-XXXXXXXXXX" maxlength="64" autocapitalize="characters">
                <button class="btn btn-marun" type="submit">Periksa</button>
            </div>
        </form>

        <div id="hasil" class="hasil-scan hasil-netral" role="status" aria-live="polite">Belum ada tiket yang diperiksa.</div>

        <div class="panel-card mt-4">
            <h2 class="h6">Riwayat terakhir</h2>
            <ul class="list-unstyled mb-0 small" id="riwayat">
                <?php if (! $terakhir): ?><li class="text-muted">Belum ada.</li><?php endif ?>
                <?php foreach ($terakhir as $r): ?>
                    <li class="d-flex justify-content-between border-bottom py-1"><span><?= esc($r['attendee_name']) ?> <code><?= esc($r['ticket_code']) ?></code></span><span><?= badge_status($r['status']) ?> <?= esc(substr($r['checkin_time'], 11, 5)) ?></span></li>
                <?php endforeach ?>
            </ul>
        </div>
        <?php endif ?>
    </div>
    <?php endif ?>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($terpilih ?? null): ?>
<script src="<?= base_url('assets/js/html5-qrcode.min.js') ?>"></script>
<script>
(function () {
    var eventId = <?= (int) $terpilih['id'] ?>;
    var csrfNama = '<?= csrf_token() ?>';
    var csrfNilai = '<?= csrf_hash() ?>';
    var url = '<?= site_url('officer/checkin/scan') ?>';
    var hasil = document.getElementById('hasil');
    var sibuk = false, terakhirKode = '', terakhirWaktu = 0, pemindai = null;

    // tambah satu baris di daftar riwayat (berhasil atau ditolak)
    function tambahRiwayat(d) {
        var daftar = document.getElementById('riwayat');
        var kosong = daftar.querySelector('.text-muted');
        if (kosong) { kosong.remove(); }
        var li = document.createElement('li');
        li.className = 'd-flex justify-content-between border-bottom py-1';
        var kiri = document.createElement('span');
        kiri.textContent = d.tiket.nama + ' ';
        var kode = document.createElement('code');
        kode.textContent = d.tiket.kode;
        kiri.appendChild(kode);
        var kanan = document.createElement('span');
        var lencana = document.createElement('span');
        lencana.className = 'badge ' + (d.warna === 'hijau' ? 'text-bg-success' : 'text-bg-danger');
        lencana.textContent = d.warna === 'hijau' ? 'Berhasil' : 'Ditolak';
        var jam = new Date();
        kanan.appendChild(lencana);
        kanan.appendChild(document.createTextNode(' ' + ('0' + jam.getHours()).slice(-2) + ':' + ('0' + jam.getMinutes()).slice(-2)));
        li.appendChild(kiri);
        li.appendChild(kanan);
        daftar.insertBefore(li, daftar.firstChild);
    }

    // tampilkan hasil dari server (hijau, kuning, merah)
    function tampil(d) {
        hasil.className = 'hasil-scan hasil-' + d.warna;
        var html = '<h2></h2><div class="pesan"></div>';
        hasil.innerHTML = html;
        hasil.querySelector('h2').textContent = d.judul;
        hasil.querySelector('.pesan').textContent = d.pesan;
        if (d.tiket) {
            var box = document.createElement('div');
            box.className = 'info';
            box.textContent = d.tiket.nama + ' | ' + d.tiket.kategori + ' | ' + d.tiket.kode;
            hasil.appendChild(box);
        }
        if (d.tiket) { tambahRiwayat(d); }
        if (d.ringkas) {
            document.getElementById('jml-masuk').textContent = d.ringkas.masuk;
            document.getElementById('jml-total').textContent = d.ringkas.total;
        }
    }

    function kirim(kode) {
        if (sibuk) { return; }
        sibuk = true;
        var data = new FormData();
        data.append(csrfNama, csrfNilai);
        data.append('event_id', eventId);
        data.append('code', kode);
        fetch(url, { method: 'POST', body: data, headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
            .then(function (r) { return r.json(); })
            .then(function (d) {
                if (d.csrf) { csrfNilai = d.csrf; }
                tampil(d);
                if (navigator.vibrate) { navigator.vibrate(d.warna === 'hijau' ? 80 : [60, 40, 60]); }
            })
            .catch(function () { tampil({ warna: 'merah', judul: 'Gagal terhubung', pesan: 'Periksa koneksi lalu coba lagi.' }); })
            .finally(function () { sibuk = false; });
    }

    // input manual
    document.getElementById('form-manual').addEventListener('submit', function (e) {
        e.preventDefault();
        var el = document.getElementById('kode');
        if (el.value.trim() !== '') { kirim(el.value.trim()); el.select(); }
    });

    // kamera: kode yang sama dalam 4 detik diabaikan agar tidak terkirim berulang
    function saatTerbaca(teks) {
        var sekarang = Date.now();
        if (teks === terakhirKode && sekarang - terakhirWaktu < 4000) { return; }
        terakhirKode = teks; terakhirWaktu = sekarang;
        kirim(teks);
    }
    var info = document.getElementById('info-kamera');
    document.getElementById('btn-kamera').addEventListener('click', function () {
        pemindai = new Html5Qrcode('pemindai');
        pemindai.start({ facingMode: 'environment' }, { fps: 10, qrbox: { width: 220, height: 220 } }, saatTerbaca, function () {})
            .then(function () {
                document.getElementById('btn-kamera').classList.add('d-none');
                document.getElementById('btn-stop').classList.remove('d-none');
                info.textContent = 'Arahkan kamera ke QR Code tiket.';
            })
            .catch(function (err) { info.textContent = 'Kamera tidak bisa dibuka (' + err + '). Gunakan input manual.'; });
    });
    document.getElementById('btn-stop').addEventListener('click', function () {
        if (!pemindai) { return; }
        pemindai.stop().then(function () {
            pemindai.clear();
            document.getElementById('btn-kamera').classList.remove('d-none');
            document.getElementById('btn-stop').classList.add('d-none');
        });
    });
})();
</script>
<?php endif ?>
<?= $this->endSection() ?>
