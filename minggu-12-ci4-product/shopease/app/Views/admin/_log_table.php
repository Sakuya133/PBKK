<?php /** @var list<array> $logs @var bool|null $compact */ $compact = $compact ?? false; ?>
<div class="table-responsive">
    <table class="table table-sm align-middle log-table">
        <thead><tr><th>Waktu</th><th>Event</th><th>Email</th><?php if (! $compact): ?><th>IP</th><th>Detail</th><?php endif ?></tr></thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
            <tr>
                <td class="text-nowrap"><?= esc(date('d/m H:i:s', strtotime($l['created_at']))) ?></td>
                <td><span class="badge ev ev-<?= esc($l['event'], 'attr') ?>"><?= esc($l['event']) ?></span></td>
                <td><?= esc($l['email_attempted'] ?? '-') ?></td>
            <?php if (! $compact): ?>
                <td class="text-nowrap"><?= esc($l['ip_address'] ?? '-') ?></td>
                <td class="small text-muted"><?= esc($l['detail'] ? implode(', ', array_map(static fn ($k, $v) => $k . '=' . (is_scalar($v) ? $v : json_encode($v)), array_keys(json_decode($l['detail'], true) ?? []), json_decode($l['detail'], true) ?? [])) : '-') ?></td>
            <?php endif ?>
            </tr>
        <?php endforeach ?>
        <?php if (! $logs): ?><tr><td colspan="<?= $compact ? 3 : 5 ?>" class="text-center text-muted py-4">Belum ada catatan.</td></tr><?php endif ?>
        </tbody>
    </table>
</div>
