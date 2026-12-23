<?php

/**
 * Menjalankan satu perintah SQL ke database development (kredensial dari tiketin/.env).
 * Dipakai skrip e2e untuk mengambil token tiket dan mengatur waktu. SELECT dicetak per baris, kolom dipisah tab.
 * Contoh: docker compose exec -T php php tools/sql.php "SELECT COUNT(*) FROM bookings"
 */
$env = [];
foreach (file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES) as $baris) {
    if (preg_match('/^\s*([\w.]+)\s*=\s*(.*)$/', $baris, $m)) {
        $env[$m[1]] = trim($m[2], " '\"");
    }
}
$db  = $argv[2] ?? $env['database.default.database'];
$pdo = new PDO('mysql:host=' . $env['database.default.hostname'] . ';dbname=' . $db, $env['database.default.username'], $env['database.default.password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$stmt = $pdo->query($argv[1]);
if ($stmt->columnCount() > 0) {
    foreach ($stmt->fetchAll(PDO::FETCH_NUM) as $r) {
        echo implode("\t", $r), "\n";
    }
}
