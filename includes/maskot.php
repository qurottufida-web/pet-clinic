<?php
// Maskot kucing (SVG) yang dipakai ulang di halaman admin: login, halaman kosong, menu samping.
function maskot_svg(string $kelas = 'maskot-admin'): string {
    return '<svg class="' . e($kelas) . '" viewBox="0 0 200 200" aria-hidden="true">'
        . '<ellipse cx="100" cy="182" rx="60" ry="9" fill="#3a2a54" opacity="0.12"/>'
        . '<path d="M42 90 L54 26 L94 58 Z" fill="#f8d9e4" stroke="#3a2a54" stroke-width="4" stroke-linejoin="round"/>'
        . '<path d="M158 90 L146 26 L106 58 Z" fill="#f8d9e4" stroke="#3a2a54" stroke-width="4" stroke-linejoin="round"/>'
        . '<circle cx="100" cy="116" r="64" fill="#ffffff" stroke="#3a2a54" stroke-width="4"/>'
        . '<ellipse cx="62" cy="134" rx="11" ry="7" fill="#f8d9e4"/><ellipse cx="138" cy="134" rx="11" ry="7" fill="#f8d9e4"/>'
        . '<g class="mata"><circle cx="76" cy="112" r="7.5" fill="#3a2a54"/><circle cx="78.5" cy="109" r="2.6" fill="#fff"/></g>'
        . '<g class="mata"><circle cx="124" cy="112" r="7.5" fill="#3a2a54"/><circle cx="126.5" cy="109" r="2.6" fill="#fff"/></g>'
        . '<path d="M93 126 h14 l-7 8 z" fill="#e0789c" stroke="#3a2a54" stroke-width="2.5" stroke-linejoin="round"/>'
        . '<path d="M100 134 q-5 9 -13 5 M100 134 q5 9 13 5" fill="none" stroke="#3a2a54" stroke-width="3" stroke-linecap="round"/>'
        . '<path d="M38 124 l-20 -4 M38 134 l-20 5 M162 124 l20 -4 M162 134 l20 5" stroke="#3a2a54" stroke-width="3" stroke-linecap="round"/>'
        . '</svg>';
}

// Tampilan "belum ada data": maskot + kalimat yang memberi arah
function tampil_kosong(string $judul, string $isi = '', string $aksiHtml = ''): string {
    return '<div class="kosong-box">' . maskot_svg('maskot-kosong')
        . '<h3>' . e($judul) . '</h3>'
        . ($isi !== '' ? '<p>' . e($isi) . '</p>' : '')
        . $aksiHtml . '</div>';
}
