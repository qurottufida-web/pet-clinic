// ===== js/api.js : pembungkus Fetch API untuk semua komunikasi dengan server (C3 + C4) =====
// Dipakai oleh form.js (halaman publik) dan admin.js (dashboard).
//
// Data: satu pembungkus dipakai bersama supaya SETIAP request punya perlakuan yang sama:
// timeout, pembatalan, pengecekan bentuk JSON, dan penggolongan error. Dengan begitu halaman cukup
// menangani "jenis" error (jaringan, timeout, server, ...) dan tidak perlu mengurai respons sendiri.
(function (global) {
  "use strict";

  // jenis: jaringan | timeout | dibatalkan | respons-tidak-valid | validasi | konflik | sesi | tidak-ditemukan | server | lainnya
  function ApiError(jenis, pesan, opsi) {
    const e = new Error(pesan);
    e.name = "ApiError";
    e.jenis = jenis;
    e.status = (opsi && opsi.status) || 0;
    e.fields = (opsi && opsi.fields) || {};
    return e;
  }

  function jenisDariStatus(status) {
    if (status === 401 || status === 403) return "sesi";
    if (status === 404) return "tidak-ditemukan";
    if (status === 409) return "konflik";
    if (status === 400 || status === 422) return "validasi";
    if (status >= 500) return "server";
    return "lainnya";
  }

  // minta(url, { method, body, csrf, timeout, signal }) -> Promise<data>
  // Sukses : resolve dengan isi "data" dari JSON { ok: true, data }.
  // Gagal  : reject dengan ApiError (jenis + pesan yang mudah dipahami + fields bila ada).
  async function minta(url, opsi) {
    opsi = opsi || {};
    const method = opsi.method || "GET";
    const kontrol = new AbortController();
    let habisWaktu = false;
    const pewaktu = setTimeout(function () { habisWaktu = true; kontrol.abort(); }, opsi.timeout || 15000);
    if (opsi.signal) opsi.signal.addEventListener("abort", function () { kontrol.abort(); });

    const header = { Accept: "application/json" };
    if (opsi.body !== undefined) header["Content-Type"] = "application/json";
    if (opsi.csrf) header["X-CSRF-Token"] = opsi.csrf;

    try {
      let respons;
      try {
        respons = await fetch(url, {
          method: method,
          headers: header,
          body: opsi.body !== undefined ? JSON.stringify(opsi.body) : undefined,
          credentials: "same-origin",
          signal: kontrol.signal,
        });
      } catch (e) {
        if (habisWaktu) throw ApiError("timeout", "Server terlalu lama membalas. Periksa koneksi lalu coba lagi.");
        if (opsi.signal && opsi.signal.aborted) throw ApiError("dibatalkan", "Permintaan dibatalkan.");
        throw ApiError("jaringan", "Tidak dapat terhubung ke server. Periksa koneksi internet kamu lalu coba lagi.");
      }

      // Server boleh saja membalas HTML (mis. halaman error PHP atau proxy). Jangan percaya begitu saja.
      const teks = await respons.text();
      let json = null;
      try { json = JSON.parse(teks); } catch (e) { /* biarkan null */ }
      if (!json || typeof json.ok !== "boolean") {
        throw ApiError("respons-tidak-valid", "Server membalas dengan format yang tidak dikenali. Coba lagi sebentar lagi.", { status: respons.status });
      }
      if (!json.ok) {
        const err = json.error || {};
        throw ApiError(jenisDariStatus(respons.status), err.pesan || "Permintaan ditolak server.", { status: respons.status, fields: err.fields });
      }
      return json.data;
    } finally {
      clearTimeout(pewaktu);
    }
  }

  global.MochiAPI = { minta: minta };
})(window);
