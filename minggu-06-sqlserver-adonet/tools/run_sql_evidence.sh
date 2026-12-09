#!/usr/bin/env bash
# Menjalankan tiap query bukti dari db/db_student_registration.sql lewat sqlcmd di container,
# lalu menyimpan output aslinya ke docs/sql-output/NN-nama.txt dan merendernya menjadi PNG.
# Penggunaan (dari folder minggu-06-sqlserver-adonet):  bash tools/run_sql_evidence.sh
# Variabel opsional: SQL_CONTAINER (default studentreg-sql; untuk container Minggu 5 isi studentdb-sql)
set -euo pipefail
cd "$(dirname "$0")/.."

CONTAINER="${SQL_CONTAINER:-studentreg-sql}"
SQL_FILE="db/db_student_registration.sql"
OUT_DIR="docs/sql-output"
IMG_DIR="docs/images"
mkdir -p "$OUT_DIR" "$IMG_DIR"

set -a; . ./.env; set +a

# Daftar bukti diambil dari penanda -- [[BUKTI NN-nama]] ... -- [[/BUKTI]]
for nama in $(grep -oP '(?<=\[\[BUKTI )[0-9]{2}[a-z]?-[a-z0-9-]+(?=\]\])' "$SQL_FILE"); do
    # Ambil isi blok query
    query=$(awk -v n="$nama" '
        $0 ~ "\\[\\[BUKTI " n "\\]\\]" {on=1; next}
        /\[\[\/BUKTI\]\]/ {on=0}
        on {print}' "$SQL_FILE")

    out="$OUT_DIR/$nama.txt"
    {
        echo "\$ sqlcmd -S localhost,1433 -U sa -P ******** -d StudentRegistrationDB -C -W -s \"|\""
        echo "$query" | sed 's/^/> /'
        echo
        printf '%s\n' "$query" | docker exec -i "$CONTAINER" /opt/mssql-tools18/bin/sqlcmd \
            -S localhost -U sa -P "$MSSQL_SA_PASSWORD" -d StudentRegistrationDB -C -W -s "|" -i /dev/stdin
    } > "$out"

    python3 tools/render_terminal.py "$out" "$IMG_DIR/sql-$nama.png"
    echo "OK  $nama"
done
