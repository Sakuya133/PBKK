<?php

/**
 * Mencetak rencana poster sebagai JSON untuk tools/make_posters.py.
 * Jalankan: docker compose exec -T php php tools/dump_posters.php | python3 tiketin/tools/make_posters.py
 */
require __DIR__ . '/../app/Helpers/tiketin_helper.php';
require __DIR__ . '/../app/Database/Seeds/TiketinData.php';

echo json_encode(\App\Database\Seeds\TiketinData::posterPlan(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
