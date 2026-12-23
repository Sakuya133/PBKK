<?= $this->extend('layouts/main') ?>
<?= $this->section('title') ?><?= esc($event['event_name']) ?><?= $this->endSection() ?>
<?= $this->section('content') ?>
<?php $labelJual = ['belum' => 'Penjualan belum dibuka', 'tutup' => 'Penjualan ditutup', 'habis' => 'Habis', 'nonaktif' => 'Tidak tersedia']; ?>
<div class="container section">
    <div class="row g-4">
        <div class="col-lg-7">
            <img src="<?= esc(poster_url($event['poster']), 'attr') ?>" alt="Poster <?= esc($event['event_name'], 'attr') ?>" class="w-100 mb-3" style="border-radius:.9rem;aspect-ratio:16/9;object-fit:cover">
            <span class="chip"><?= esc($event['category_name']) ?></span>
            <h1 class="mt-2"><?= esc($event['event_name']) ?></h1>
            <div class="event-meta mb-1"><i class="bi bi-calendar-event" aria-hidden="true"></i> <?= esc(tgl_id($event['event_date'])) ?>, <?= esc(substr($event['start_time'], 0, 5)) ?> sampai <?= esc(substr($event['end_time'], 0, 5)) ?> WIB</div>
            <div class="event-meta mb-3"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= esc($event['venue']) ?>, <?= esc($event['address']) ?></div>
            <h2 class="h5">Tentang acara</h2>
            <div><?= nl2br(esc($event['description'])) ?></div>
        </div>

        <div class="col-lg-5">
            <div class="panel-card">
                <h2 class="h5">Pilih tiket</h2>
                <?php if (! $tiket): ?><p class="text-muted mb-0">Tiket belum tersedia.</p><?php endif ?>
                <?php $adaDijual = false; ?>
                <form method="get" action="<?= site_url('customer/checkout/' . $event['slug']) ?>">
                    <?php foreach ($tiket as $t): ?>
                        <?php $st = status_penjualan($t); $sisa = stok_tersedia($t); if ($st === 'dijual') { $adaDijual = true; } ?>
                        <div class="tiket-row <?= $st === 'dijual' ? '' : 'tidak-dijual' ?>">
                            <div>
                                <strong><?= esc($t['ticket_name']) ?></strong>
                                <div class="tiket-harga"><?= esc(rupiah($t['price'])) ?></div>
                                <div class="small text-muted">Dijual <?= esc(tgl_jam($t['sale_start'])) ?> sampai <?= esc(tgl_jam($t['sale_end'])) ?></div>
                                <?php if ($st === 'dijual'): ?>
                                    <div class="small <?= $sisa <= 5 ? 'sisa-sedikit' : 'text-muted' ?>">Sisa <?= $sisa ?> tiket. Maks <?= (int) $t['max_per_order'] ?> per pesanan.</div>
                                <?php endif ?>
                            </div>
                            <?php if ($st === 'dijual'): ?>
                                <input class="form-control qty-input" type="number" name="qty[<?= $t['id'] ?>]" value="0" min="0" max="<?= min((int) $t['max_per_order'], $sisa) ?>" aria-label="Jumlah <?= esc($t['ticket_name'], 'attr') ?>">
                            <?php else: ?>
                                <span class="badge text-bg-secondary"><?= esc($labelJual[$st] ?? '') ?></span>
                            <?php endif ?>
                        </div>
                    <?php endforeach ?>
                    <?php if ($adaDijual): ?>
                        <?php if (sudah_login() && peran() === 'customer'): ?>
                            <button class="btn btn-marun w-100 mt-3" type="submit">Lanjut ke checkout</button>
                        <?php elseif (! sudah_login()): ?>
                            <a class="btn btn-marun w-100 mt-3" href="<?= site_url('login?next=' . rawurlencode('/events/' . $event['slug'])) ?>">Masuk untuk memesan</a>
                        <?php else: ?>
                            <p class="small text-muted mt-3 mb-0">Akun <?= esc(peran()) ?> tidak dapat memesan tiket. Gunakan akun customer.</p>
                        <?php endif ?>
                    <?php endif ?>
                </form>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
