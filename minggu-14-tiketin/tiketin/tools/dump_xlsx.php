<?php

/**
 * Membaca berkas .xlsx lalu mencetak isinya sebagai JSON (judul sheet dan baris sel).
 * Dipakai skrip e2e untuk membuat gambar bukti ekspor Excel.
 * Contoh: php tools/dump_xlsx.php /app/e2e/tmp/laporan.xlsx
 */
require __DIR__ . '/../vendor/autoload.php';

$buku  = \PhpOffice\PhpSpreadsheet\IOFactory::load($argv[1]);
$sheet = $buku->getActiveSheet();
echo json_encode(['sheet' => $sheet->getTitle(), 'baris' => $sheet->toArray(null, true, false, false)], JSON_UNESCAPED_UNICODE), "\n";
