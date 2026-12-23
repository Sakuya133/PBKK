#!/usr/bin/env bash
# Menjalankan seluruh bukti: keluaran terminal, alur browser (Playwright), lalu render gambar terminal.
# Prasyarat: docker compose up -d, server berjalan (docker compose exec -d php php spark serve --host 0.0.0.0 --port 8083),
# dan npm install di folder e2e. Semua gambar tersimpan di docs/images/.
set -euo pipefail
cd "$(dirname "$0")/.."
bash e2e/kumpulkan-terminal.sh
(cd e2e && npx playwright test specs/alur.spec.js)
(cd e2e && npx playwright test specs/terminal.spec.js)
echo "gambar: $(ls docs/images | wc -l) berkas di docs/images"
