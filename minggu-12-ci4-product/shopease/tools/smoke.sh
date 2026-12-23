#!/bin/bash
# Uji asap manual: login lalu minta halaman admin. Pemakaian: tools/smoke.sh email password
B=http://localhost:8082; J=$(mktemp)
tok(){ grep -o 'name="csrf_test_name" value="[^"]*"' | head -1 | sed 's/.*value="//;s/"//'; }
T=$(curl -s -c $J -b $J $B/login | tok)
curl -s -c $J -b $J -o /dev/null -w 'login %{http_code}\n' --data-urlencode "csrf_test_name=$T" --data-urlencode "email=$1" --data-urlencode "password=$2" $B/login
for u in admin admin/products admin/products/create admin/products/edit/1 admin/products/dashboard admin/products/trash admin/categories admin/categories/create admin/categories/edit/1 admin/inventory admin/inventory/1 "admin/products?q=sepatu&status=tersedia" operator; do
  printf '%-45s' "$u"; curl -s -b $J -c $J -o /tmp/smoke.out -w '%{http_code}\n' "$B/$u"
done
rm -f $J
