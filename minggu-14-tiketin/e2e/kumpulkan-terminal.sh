#!/usr/bin/env bash
# Mengumpulkan keluaran perintah terminal sebagai teks (dirender menjadi PNG oleh specs/terminal.spec.js).
# Dijalankan dari folder minggu-14-tiketin. Perlu Docker (container tiketin-php) dan server di port 8083.
set -u
cd "$(dirname "$0")/.."
OUT=e2e/terminal
mkdir -p "$OUT"
D="docker compose exec -T php"

# 1. migrasi dari database kosong lalu seed
{
  $D php spark migrate:refresh -f 2>&1 | grep -v "^$"
  echo
  $D php spark db:seed DatabaseSeeder 2>&1 | grep -v "^$"
} > "$OUT/migrate-seed.txt"

# 2. uji rebutan tiket terakhir (8 pembeli serentak) terhadap server yang berjalan
python3 tiketin/tools/uji_paralel.py http://localhost:8083 pentas-teater-anak-negeri Balkon 8 > "$OUT/paralel.txt" 2>&1

# 3. daftar route
$D php spark routes 2>&1 | grep -v "^$" > "$OUT/routes.txt"

# 4. PHPUnit
$D sh -c 'cd /app/tiketin && vendor/bin/phpunit --colors=never --testdox' 2>&1 | grep -v "^$" > "$OUT/phpunit.txt"

# 5. struktur tabel dan constraint stok
$D php tools/sql.php "SHOW CREATE TABLE ticket_categories" | cut -f2- | sed 's/\\n/\n/g' > "$OUT/constraint.txt"
echo "selesai: $(ls $OUT | wc -l) berkas di $OUT"
