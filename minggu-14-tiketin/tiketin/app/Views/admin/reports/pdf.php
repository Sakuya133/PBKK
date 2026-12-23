<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title><?= esc($laporan['judul']) ?></title>
<style>
    @page { margin: 28px 30px; }
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 9px; color: #2b1a1d; }
    h1 { font-size: 16px; color: #561520; margin: 0 0 2px 0; }
    .sub { color: #6b5a5c; margin-bottom: 10px; }
    .garis { border-top: 3px solid #c9a227; margin: 6px 0 10px 0; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #7a1f2b; color: #fff; text-align: left; padding: 5px 6px; font-size: 8.5px; }
    td { padding: 4px 6px; border-bottom: 1px solid #e6d9c2; }
    tr:nth-child(even) td { background: #fbf3e4; }
    td.r { text-align: right; white-space: nowrap; }
    .foot { margin-top: 10px; color: #6b5a5c; font-size: 8px; }
</style>
</head>
<body>
<h1>TIKETIN | <?= esc($laporan['judul']) ?></h1>
<div class="sub">Dicetak <?= esc(tgl_jam(date('Y-m-d H:i:s'))) ?> WIB oleh <?= esc((string) session('name')) ?><?= $filter['dari'] || $filter['sampai'] ? ' | Periode ' . esc($filter['dari'] ?: '...') . ' sampai ' . esc($filter['sampai'] ?: '...') : '' ?></div>
<div class="garis"></div>
<table>
    <thead><tr><?php foreach ($laporan['kolom'] as $k): ?><th><?= esc($k) ?></th><?php endforeach ?></tr></thead>
    <tbody>
    <?php if (! $laporan['baris']): ?><tr><td colspan="<?= count($laporan['kolom']) ?>">Tidak ada data.</td></tr><?php endif ?>
    <?php foreach ($laporan['baris'] as $baris): ?>
        <tr><?php foreach ($baris as $nilai): ?><td class="<?= is_float($nilai) ? 'r' : '' ?>"><?= is_float($nilai) ? esc(rupiah($nilai)) : esc((string) $nilai) ?></td><?php endforeach ?></tr>
    <?php endforeach ?>
    </tbody>
</table>
<div class="foot">Jumlah baris: <?= count($laporan['baris']) ?></div>
</body>
</html>
