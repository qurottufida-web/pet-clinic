#!/bin/bash
mysql -uroot -e "DELETE FROM mochi_pet.janji"   # mulai dari tabel kosong
B=${BASE:-http://127.0.0.1:8002}; J=/tmp/jp; rm -f $J /tmp/ja
H=(-H "Content-Type: application/json")
pass=0; fail=0
cek(){ if [ "$2" = "$3" ]; then echo "PASS  $1 (=$2)"; pass=$((pass+1)); else echo "FAIL  $1 (harap $3, dapat $2)"; fail=$((fail+1)); fi; }
curl -s -c $J -b $J $B/index.php -o /tmp/i.html
T=$(grep -o 'name="csrf" value="[^"]*"' /tmp/i.html | head -1 | sed 's/.*value="//;s/"//')
nextweekday(){ D=$(date -d "+$1 days" +%F); while [ "$(date -d $D +%u)" -ge 6 ]; do D=$(date -d "$D +1 day" +%F); done; echo $D; }
D=$(nextweekday 3)
SUN=$(date -d "next sunday" +%F); SAT=$(date -d "next saturday" +%F); PAST=$(date -d "-2 days" +%F)
body(){ echo "{\"nama\":\"$1\",\"telepon\":\"$2\",\"hewan\":\"Mochi\",\"jenis\":\"Kucing\",\"usia\":\"$3\",\"layanan\":1,\"tanggal\":\"$4\",\"jam\":\"$5\",\"setuju\":true}"; }
post(){ curl -s -c $J -b $J "${H[@]}" -H "X-CSRF-Token: $T" -X POST -d "$1" -w "\n%{http_code}" $B/api/janji_buat.php; }
code(){ tail -n1; }

echo "--- C3 / buat janji"
cek "GET ke endpoint POST -> 405" "$(curl -s -o /dev/null -w %{http_code} $B/api/janji_buat.php)" 405
cek "tanpa CSRF -> 403" "$(curl -s -c $J -b $J -o /dev/null -w %{http_code} -X POST "${H[@]}" -d "$(body Siti 08123456789 2 $D 10:00)" $B/api/janji_buat.php)" 403
cek "JSON rusak -> 400" "$(curl -s -c $J -b $J -o /dev/null -w %{http_code} -X POST "${H[@]}" -H "X-CSRF-Token: $T" -d '{rusak' $B/api/janji_buat.php)" 400
R=$(post "$(body 'Siti Aminah' '0812-3456-7890' 2 $D 10:00)"); echo "$R" | head -n1 | cut -c1-230
cek "valid (WA berformat dash) -> 201" "$(echo "$R" | code)" 201
cek "telepon tersimpan ternormalisasi" "$(mysql -uroot -N -e "select telepon from mochi_pet.janji order by id desc limit 1")" 081234567890

echo "--- C2 / validasi server"
cek "nama kosong -> 422" "$(post "$(body '' 08123456789 2 $D 10:00)" | code)" 422
cek "WA salah -> 422" "$(post "$(body 'Budi' 12345 2 $D 10:00)" | code)" 422
cek "usia 1.5 -> 422" "$(post "$(body 'Budi' 08123456789 1.5 $D 10:00)" | code)" 422
cek "tanggal lampau -> 422" "$(post "$(body 'Budi' 08123456789 2 $PAST 10:00)" | code)" 422
cek "hari Minggu -> 422" "$(post "$(body 'Budi' 08123456789 2 $SUN 10:00)" | code)" 422
cek "Sabtu jam 15:00 -> 422" "$(post "$(body 'Budi' 08123456789 2 $SAT 15:00)" | code)" 422
cek "Sabtu jam 10:00 -> 201" "$(post "$(body 'Budi' 08123456789 2 $SAT 10:00)" | code)" 201
R=$(post "$(body 'Budi' 08123456789 2 $PAST 10:00)"); echo "$R" | head -n1 | cut -c1-200

echo "--- bisnis rule"
cek "duplikat -> 409" "$(post "$(body 'Siti Aminah' 081234567890 2 $D 10:00)" | code)" 409
post "$(body 'Ani' 08111111111 2 $D 11:00)" >/dev/null; post "$(body 'Ina' 08222222222 2 $D 11:00)" >/dev/null
cek "jam penuh (maks 2) -> 409" "$(post "$(body 'Uli' 08333333333 2 $D 11:00)" | code)" 409

echo "--- admin: tanpa login"
cek "daftar tanpa login -> 401" "$(curl -s -o /dev/null -w %{http_code} $B/api/janji_daftar.php)" 401
cek "status tanpa login -> 401" "$(curl -s -o /dev/null -w %{http_code} -X POST "${H[@]}" -d '{}' $B/api/janji_status.php)" 401

echo "--- admin: login"
curl -s -c /tmp/ja -b /tmp/ja $B/admin/login.php -o /tmp/l.html
TA=$(grep -o 'name="csrf" value="[^"]*"' /tmp/l.html | head -1 | sed 's/.*value="//;s/"//')
cek "login admin -> 302" "$(curl -s -c /tmp/ja -b /tmp/ja -o /dev/null -w %{http_code} --data-urlencode "csrf=$TA" -d "username=admin&password=admin123" $B/admin/login.php)" 302
R=$(curl -s -b /tmp/ja -c /tmp/ja $B/admin/index.php | grep -o 'name="csrf-token" content="[^"]*"' | head -1); echo "meta csrf di dashboard: ${R:+ada}"
curl -s -b /tmp/ja -c /tmp/ja $B/admin/index.php -o /tmp/adm.html
TM=$(grep -o 'name="csrf-token" content="[^"]*"' /tmp/adm.html | sed 's/.*content="//;s/"//')
ga(){ curl -s -b /tmp/ja -c /tmp/ja "$@"; }
R=$(ga -w "\n%{http_code}" "$B/api/janji_daftar.php"); echo "$R" | head -n1 | cut -c1-260
cek "daftar admin -> 200" "$(echo "$R" | code)" 200
cek "filter status=baru jumlah" "$(ga "$B/api/janji_daftar.php?status=baru" | python3 -c 'import sys,json;print(json.load(sys.stdin)["data"]["jumlah"])')" 4
cek "cari 'Siti' -> 1" "$(ga "$B/api/janji_daftar.php?q=Siti" | python3 -c 'import sys,json;print(json.load(sys.stdin)["data"]["jumlah"])')" 1
cek "cari '%' (wildcard) -> 0" "$(ga "$B/api/janji_daftar.php?q=%25" | python3 -c 'import sys,json;print(json.load(sys.stdin)["data"]["jumlah"])')" 0
cek "cari tak ada -> 0 (empty)" "$(ga "$B/api/janji_daftar.php?q=zzzzzz" | python3 -c 'import sys,json;print(json.load(sys.stdin)["data"]["jumlah"])')" 0
ID=$(mysql -uroot -N -e "select id from mochi_pet.janji order by id limit 1")
cek "status tanpa CSRF -> 403" "$(ga -o /dev/null -w %{http_code} -X POST "${H[@]}" -d "{\"id\":$ID,\"status\":\"dikonfirmasi\"}" $B/api/janji_status.php)" 403
cek "status tidak dikenal -> 422" "$(ga -o /dev/null -w %{http_code} -X POST "${H[@]}" -H "X-CSRF-Token: $TM" -d "{\"id\":$ID,\"status\":\"ngawur\"}" $B/api/janji_status.php)" 422
cek "id tidak ada -> 404" "$(ga -o /dev/null -w %{http_code} -X POST "${H[@]}" -H "X-CSRF-Token: $TM" -d '{"id":999999,"status":"selesai"}' $B/api/janji_status.php)" 404
R=$(ga -w "\n%{http_code}" -X POST "${H[@]}" -H "X-CSRF-Token: $TM" -d "{\"id\":$ID,\"status\":\"dikonfirmasi\"}" $B/api/janji_status.php); echo "$R" | head -n1
cek "ubah status -> 200" "$(echo "$R" | code)" 200
cek "DB benar-benar berubah" "$(mysql -uroot -N -e "select status from mochi_pet.janji where id=$ID")" dikonfirmasi
cek "hapus -> 200" "$(ga -o /dev/null -w %{http_code} -X POST "${H[@]}" -H "X-CSRF-Token: $TM" -d "{\"id\":$ID}" $B/api/janji_hapus.php)" 200
cek "hapus lagi -> 404" "$(ga -o /dev/null -w %{http_code} -X POST "${H[@]}" -H "X-CSRF-Token: $TM" -d "{\"id\":$ID}" $B/api/janji_hapus.php)" 404
echo "--- CRUD layanan & harga"
J_(){ python3 -c "import sys,json;d=json.load(sys.stdin);print(eval(sys.argv[1]))" "$1"; }
P_(){ ga -w "\n%{http_code}" -X POST "${H[@]}" -H "X-CSRF-Token: $TM" -d "$2" $B/api/$1; }
cek "layanan_daftar tanpa login -> 401" "$(curl -s -o /dev/null -w %{http_code} $B/api/layanan_daftar.php)" 401
R=$(ga -w "\n%{http_code}" $B/api/layanan_daftar.php); cek "layanan_daftar -> 200" "$(echo "$R" | code)" 200
cek "layanan_daftar memuat 4 layanan + harga" "$(echo "$R" | head -n1 | J_ "len(d['data']['layanan'])*100+len(d['data']['layanan'][0]['harga'])")" 403
cek "layanan_simpan tanpa CSRF -> 403" "$(ga -o /dev/null -w %{http_code} -X POST "${H[@]}" -d '{"nama":"Spa"}' $B/api/layanan_simpan.php)" 403
cek "layanan_simpan data salah -> 422" "$(P_ layanan_simpan.php '{"nama":"Sp","deskripsi":"x","ikon":"i-ngawur","warna":"hijau"}' | code)" 422
R=$(P_ layanan_simpan.php '{"nama":"Spa Hewan","deskripsi":"Pijat dan aromaterapi untuk hewan.","ikon":"i-heart","warna":"rose","perlu_ambil":false}'); cek "TAMBAH layanan -> 201" "$(echo "$R" | code)" 201
LID=$(echo "$R" | head -n1 | J_ "d['data']['id']")
cek "layanan baru benar-benar ada di MySQL" "$(mysql -uroot -N -e "select nama from mochi_pet.layanan where id=$LID")" "Spa Hewan"
cek "nama layanan kembar -> 409" "$(P_ layanan_simpan.php '{"nama":"spa hewan","deskripsi":"Duplikat nama layanan.","ikon":"i-heart","warna":"rose"}' | code)" 409
cek "UBAH layanan -> 200" "$(P_ layanan_simpan.php "{\"id\":$LID,\"nama\":\"Spa Premium\",\"deskripsi\":\"Pijat dan aromaterapi premium.\",\"ikon\":\"i-paw\",\"warna\":\"lilac\",\"perlu_ambil\":true}" | code)" 200
cek "ubah layanan tersimpan di DB (nama+penitipan)" "$(mysql -uroot -N -e "select concat(nama,'|',perlu_ambil) from mochi_pet.layanan where id=$LID")" "Spa Premium|1"
cek "ubah layanan id tidak ada -> 404" "$(P_ layanan_simpan.php '{"id":99999,"nama":"Hantu","deskripsi":"Tidak ada layanan ini.","ikon":"i-paw","warna":"rose"}' | code)" 404
cek "harga_simpan angka salah -> 422" "$(P_ harga_simpan.php "{\"layanan_id\":$LID,\"nama_item\":\"Paket\",\"harga\":\"12.5\"}" | code)" 422
R=$(P_ harga_simpan.php "{\"layanan_id\":$LID,\"nama_item\":\"Spa dasar\",\"harga\":\"90000\"}"); cek "TAMBAH harga -> 201" "$(echo "$R" | code)" 201
HID=$(echo "$R" | head -n1 | J_ "d['data']['id']")
cek "UBAH harga -> 200" "$(P_ harga_simpan.php "{\"id\":$HID,\"nama_item\":\"Spa dasar\",\"harga\":\"95000\"}" | code)" 200
cek "harga tersimpan di DB" "$(mysql -uroot -N -e "select harga from mochi_pet.harga_layanan where id=$HID")" 95000
cek "harga untuk layanan tak ada -> 404" "$(P_ harga_simpan.php '{"layanan_id":99999,"nama_item":"Paket","harga":"1000"}' | code)" 404
cek "HAPUS harga -> 200" "$(P_ harga_hapus.php "{\"id\":$HID}" | code)" 200
cek "hapus harga lagi -> 404" "$(P_ harga_hapus.php "{\"id\":$HID}" | code)" 404
cek "hapus layanan yang dipakai janji -> 409" "$(P_ layanan_hapus.php '{"id":1}' | code)" 409
cek "HAPUS layanan baru -> 200" "$(P_ layanan_hapus.php "{\"id\":$LID}" | code)" 200
cek "layanan terhapus dari DB" "$(mysql -uroot -N -e "select count(*) from mochi_pet.layanan where id=$LID")" 0
echo "--- EDIT janji"
JID=$(mysql -uroot -N -e "select id from mochi_pet.janji order by id limit 1")
cek "janji_ubah tanpa login -> 401" "$(curl -s -o /dev/null -w %{http_code} -X POST "${H[@]}" -d '{}' $B/api/janji_ubah.php)" 401
EDT="\"telepon\":\"081377778888\",\"hewan\":\"Mochi\",\"jenis\":\"Kucing\",\"usia\":\"3\",\"layanan\":1,\"jam\":\"11:00\",\"keluhan\":\"Catatan baru\""
TGL=$(mysql -uroot -N -e "select tanggal from mochi_pet.janji where id=$JID")
cek "EDIT janji (nama + status) -> 200" "$(P_ janji_ubah.php "{\"id\":$JID,\"nama\":\"Nama Diedit\",$EDT,\"tanggal\":\"$TGL\",\"status\":\"selesai\"}" | code)" 200
cek "edit tersimpan di MySQL (nama|status|catatan)" "$(mysql -uroot -N -e "select concat(nama_pemilik,'|',status,'|',catatan) from mochi_pet.janji where id=$JID")" "Nama Diedit|selesai|Catatan baru"
cek "edit: status ngawur -> 422" "$(P_ janji_ubah.php "{\"id\":$JID,\"nama\":\"Nama Diedit\",$EDT,\"tanggal\":\"$TGL\",\"status\":\"ngawur\"}" | code)" 422
cek "edit: WA salah -> 422" "$(P_ janji_ubah.php "{\"id\":$JID,\"nama\":\"Nama Diedit\",\"telepon\":\"123\",\"hewan\":\"M\",\"jenis\":\"Kucing\",\"usia\":\"3\",\"layanan\":1,\"jam\":\"11:00\",\"tanggal\":\"$TGL\",\"status\":\"baru\"}" | code)" 422
cek "edit: id tidak ada -> 404" "$(P_ janji_ubah.php "{\"id\":999999,\"nama\":\"Hantu Edit\",$EDT,\"tanggal\":\"$TGL\",\"status\":\"baru\"}" | code)" 404
cek "edit: pindah ke jam penuh -> 409" "$(P_ janji_ubah.php "{\"id\":$JID,\"nama\":\"Nama Diedit\",$EDT,\"jam\":\"11:00\",\"tanggal\":\"$(mysql -uroot -N -e "select tanggal from mochi_pet.janji where jam='11:00' group by tanggal having count(*)>=2 limit 1")\",\"status\":\"baru\"}" | code)" 409
echo "--- dashboard"
cek "dashboard tanpa login -> 401" "$(curl -s -o /dev/null -w %{http_code} $B/api/dashboard.php)" 401
cek "dashboard POST -> 405" "$(ga -o /dev/null -w %{http_code} -X POST $B/api/dashboard.php)" 405
R=$(ga -w "\n%{http_code}" $B/api/dashboard.php); cek "dashboard admin -> 200" "$(echo "$R" | code)" 200
cek "dashboard memuat struktur kartu/agenda/terlaris" "$(echo "$R" | head -n1 | python3 -c 'import sys,json;d=json.load(sys.stdin)["data"];print(all(k in d for k in ("kartu","agenda","perlu_tindakan","terlaris")))')" True
echo; echo "HASIL: $pass lolos, $fail gagal"
