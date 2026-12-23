<?php

/**
 * Mencetak rencana gambar contoh sebagai JSON untuk tools/make_images.py.
 * Jalankan: docker compose exec -T php php tools/dump_image_plan.php
 */
require __DIR__ . '/../app/Database/Seeds/ShopData.php';

echo json_encode(\App\Database\Seeds\ShopData::imagePlan(), JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), "\n";
