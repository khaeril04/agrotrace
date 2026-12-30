/* ==========================================================================
   SIPAGU — api.js
   Jembatan frontend ke backend PHP + database SQL (api/index.php).
   ========================================================================== */
(function () {
  'use strict';

  const S = window.SIPAGU;
  if (!S) return;

  const ENDPOINT = 'api/index.php';

  async function api(action, payload) {
    const options = {
      method: 'GET',
      headers: { 'Accept': 'application/json' },
      cache: 'no-store'
    };
    if (payload !== undefined) {
      options.method = 'POST';
      options.headers['Content-Type'] = 'application/json';
      if (S.csrfToken) options.headers['X-CSRF-Token'] = S.csrfToken;
      options.body = JSON.stringify(payload);
    }

    let response;
    try {
      response = await fetch(ENDPOINT + '?action=' + encodeURIComponent(action), options);
    } catch (networkError) {
      throw new Error('Tidak dapat terhubung ke server. Pastikan SIPAGU dijalankan melalui web server PHP (mis. http://localhost/agrotrace/sipagu), bukan dibuka langsung sebagai berkas.');
    }

    let text = '';
    try { text = await response.text(); } catch (readError) { text = ''; }
    let json = null;
    try { json = JSON.parse(text); } catch (parseError) { json = null; }

    if (!json) {
      throw new Error('Respon server tidak valid. Periksa apakah PHP berjalan dan ekstensi database (pdo_mysql / pdo_sqlite) aktif.');
    }
    if (response.status === 401 && action !== 'auth.status' && action !== 'auth.login') {
      if (typeof S.onUnauthorized === 'function') {
        try { S.onUnauthorized(json.message || 'Sesi Anda telah berakhir. Silakan masuk kembali.'); } catch (ignored) { /* abaikan */ }
      }
    }
    if (!response.ok || !json.ok) {
      const error = new Error(json.message || 'Permintaan gagal diproses oleh server.');
      error.errors = Array.isArray(json.errors) ? json.errors : [];
      error.status = response.status;
      throw error;
    }
    return json.data;
  }

  function applyData(data) {
    const d = data || {};
    S.db = {
      kegiatan: Array.isArray(d.kegiatan) ? d.kegiatan : [],
      pengajuan: Array.isArray(d.pengajuan) ? d.pengajuan : [],
      realisasiFisik: Array.isArray(d.realisasiFisik) ? d.realisasiFisik : [],
      users: Array.isArray(d.users) ? d.users : []
    };
    if (d.tahunAnggaran) {
      S.tahunAnggaran = Number(d.tahunAnggaran);
      S.TAHUN_ANGGARAN = Number(d.tahunAnggaran);
    }
  }

  S.api = api;
  S.applyData = applyData;
})();
