<?php // kartu acara untuk beranda dan katalog ?>
<article class="event-card">
    <img class="poster" src="<?= esc(poster_url($e['poster']), 'attr') ?>" alt="Poster <?= esc($e['event_name'], 'attr') ?>" loading="lazy">
    <div class="body">
        <span class="chip align-self-start"><?= esc($e['category_name']) ?></span>
        <h3><a href="<?= site_url('events/' . $e['slug']) ?>"><?= esc($e['event_name']) ?></a></h3>
        <div class="event-meta"><i class="bi bi-calendar-event" aria-hidden="true"></i> <?= esc(tgl_id($e['event_date'], false)) ?>, <?= esc(substr($e['start_time'], 0, 5)) ?> WIB</div>
        <div class="event-meta"><i class="bi bi-geo-alt" aria-hidden="true"></i> <?= esc($e['venue']) ?></div>
        <div class="mt-auto pt-2 d-flex justify-content-between align-items-center">
            <?php if ((int) $e['sisa_total'] <= 0): ?>
                <span class="badge text-bg-secondary">Tiket habis</span>
            <?php elseif ($e['harga_mulai'] !== null): ?>
                <span class="harga-mulai">Mulai <?= esc(rupiah($e['harga_mulai'])) ?></span>
            <?php else: ?>
                <span class="text-muted small">Tiket belum tersedia</span>
            <?php endif ?>
        </div>
    </div>
</article>
