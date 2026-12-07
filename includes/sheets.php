<?php
// Mengirim data ke Google Apps Script (yang menulis ke Google Spreadsheet).
// Alur: PHP --(HTTP POST berisi JSON)--> Apps Script --> Spreadsheet
// Mengembalikan true bila berhasil. Kegagalan TIDAK boleh menggagalkan pendaftaran.
require_once __DIR__ . '/../config.php';

// True bila alamat Apps Script sudah diisi di config.php
function sheets_aktif(): bool {
    return SHEETS_URL !== '';
}

function kirimKeSheets(array $data): bool {
    if (SHEETS_URL === '') return false;          // belum dikonfigurasi
    $data['token'] = SHEETS_TOKEN;                // kunci agar tidak sembarang orang bisa menulis

    $ch = curl_init(SHEETS_URL);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($data),
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,           // Apps Script membalas lewat pengalihan (302)
        CURLOPT_TIMEOUT        => 15,
    ]);
    $balasan = curl_exec($ch);
    $kode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($balasan === false || $kode !== 200) return false;
    $json = json_decode($balasan, true);
    return is_array($json) && ($json['ok'] ?? false) === true;
}
