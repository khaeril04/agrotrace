/* ==========================================================================
   SIPAGU — core.js
   Ikon, utilitas, format, dan perhitungan anggaran.
   ========================================================================== */
(function () {
  'use strict';

  const SIPAGU = (window.SIPAGU = window.SIPAGU || {});
  // Aplikasi utama AgroTrace (/agrotrace/); sub-aplikasi SIPAGU di /agrotrace/sipagu/.
  SIPAGU.AGRO_URL = (function () {
    try {
      return new URL('../', window.location.href).href.replace(/\/?$/, '/');
    } catch (e) {
      return '/agrotrace/';
    }
  })();
  const TAHUN_ANGGARAN = 2026;
  const BULAN = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
  const BULAN_PANJANG = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

  /* ------------------------------------------------------------------------
     Ikon (gaya garis, inline SVG agar dapat dipakai tanpa internet)
     ------------------------------------------------------------------------ */

  const ICONS = {
    dashboard: '<rect x="3" y="3" width="7" height="9" rx="1.6"/><rect x="14" y="3" width="7" height="5" rx="1.6"/><rect x="14" y="12" width="7" height="9" rx="1.6"/><rect x="3" y="16" width="7" height="5" rx="1.6"/>',
    grid: '<rect x="3" y="3" width="7" height="7" rx="1.6"/><rect x="14" y="3" width="7" height="7" rx="1.6"/><rect x="3" y="14" width="7" height="7" rx="1.6"/><rect x="14" y="14" width="7" height="7" rx="1.6"/>',
    table: '<rect x="3" y="4" width="18" height="16" rx="2.2"/><path d="M3 10h18M3 15h18M9 4v16"/>',
    clipboard: '<rect x="5" y="4" width="14" height="17" rx="2.2"/><path d="M9 4V3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v1"/><path d="M9 10h6M9 14h6M9 18h3.5"/>',
    fileText: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 13h6M9 17h6M9 9h1.5"/>',
    filePlus: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M12 12v6M9 15h6"/>',
    fileSpreadsheet: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8M11 13v4"/>',
    upload: '<path d="M12 16V4M7 9l5-5 5 5"/><path d="M4 16v3a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-3"/>',
    bookOpen: '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/><path d="M9 7h7M9 11h7"/>',
    plus: '<path d="M12 5v14M5 12h14"/>',
    minus: '<path d="M5 12h14"/>',
    search: '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/>',
    chevronDown: '<path d="m6 9 6 6 6-6"/>',
    chevronRight: '<path d="m9 18 6-6-6-6"/>',
    chevronLeft: '<path d="m15 18-6-6 6-6"/>',
    arrowRight: '<path d="M5 12h14M13 6l6 6-6 6"/>',
    arrowLeft: '<path d="M19 12H5M11 18l-6-6 6-6"/>',
    arrowUpRight: '<path d="M7 17 17 7M8 7h9v9"/>',
    x: '<path d="M18 6 6 18M6 6l12 12"/>',
    menu: '<path d="M4 7h16M4 12h16M4 17h16"/>',
    calendar: '<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M16 3v4M8 3v4M3 10h18"/>',
    helpCircle: '<circle cx="12" cy="12" r="10"/><path d="M9.2 9a2.9 2.9 0 0 1 5.6 1c0 2-2.8 2.4-2.8 4"/><path d="M12 17.5h.01"/>',
    landmark: '<path d="M3 22h18M6 18v-7M10 18v-7M14 18v-7M18 18v-7M12 2 3 7h18z"/>',
    checkCircle: '<path d="M21.8 10A10 10 0 1 1 17 3.3"/><path d="m9 11 3 3L22 4"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/>',
    leaf: '<path d="M11 20A7 7 0 0 1 4 13c0-5 4-9 16-9 0 10-4 15-9 16Z"/><path d="M4 21c3-6 7-9 12-11"/>',
    sprout: '<path d="M12 21V10"/><path d="M12 14c-4.5-.4-7.2-2.8-7.5-7 4.2.2 7.1 2.6 7.5 7Z"/><path d="M12 10c.4-4.3 3.1-6.5 7.5-6.8-.3 4.4-3 6.8-7.5 6.8Z"/><path d="M7 21h10"/>',
    banknote: '<rect x="2.5" y="6" width="19" height="12" rx="2.5"/><circle cx="12" cy="12" r="2.6"/><path d="M6 12h.01M18 12h.01"/>',
    wallet: '<path d="M3 7a2 2 0 0 1 2-2h12"/><path d="M3 7v11a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-3"/><path d="M21 9h-5a4 4 0 0 0 0 8h5V9z"/><path d="M16 13h.01"/>',
    edit: '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L8 18l-4 1 1-4z"/>',
    trash: '<path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/>',
    download: '<path d="M12 3v12M7 10l5 5 5-5M4 21h16"/>',
    printer: '<path d="M6 9V3h12v6"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8" rx="1"/>',
    alertTriangle: '<path d="M10.3 3.9 2.4 17.3a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
    info: '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
    check: '<path d="m5 12 5 5L20 7"/>',
    rotateCcw: '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/>',
    ban: '<circle cx="12" cy="12" r="9"/><path d="m5.7 5.7 12.6 12.6"/>',
    send: '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
    inbox: '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1Z"/>',
    map: '<path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3V6Z"/><path d="M9 3v15M15 6v15"/>',
    pieChart: '<path d="M21.2 15.9A10 10 0 1 1 8 2.8"/><path d="M22 12A10 10 0 0 0 12 2v10Z"/>',
    trendingUp: '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
    users: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
    package: '<path d="m7.5 4.3 9 5.2"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M3.3 7 12 12l8.7-5M12 22V12"/>',
    lock: '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
    filter: '<path d="M3 5h18l-7 8v6l-4 2v-8z"/>',
    layers: '<path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 17l9 5 9-5"/>',
    coins: '<circle cx="8" cy="8" r="5.5"/><path d="M18.1 7.2a5.5 5.5 0 1 1-7 7"/><path d="M8 5.6v4.8M6.4 8h3.2"/>',
    receipt: '<path d="M6 2h12a1 1 0 0 1 1 1v19l-2.5-1.6L14 22l-2-1.6L10 22l-2.5-1.6L5 22V3a1 1 0 0 1 1-1Z"/><path d="M9 7h6M9 11h6M9 15h4"/>',
    dot: '<circle cx="12" cy="12" r="4" fill="currentColor" stroke="none"/>',
    checkCheck: '<path d="M18 6 7 17l-5-5"/><path d="m22 10-7.5 7.5L13 16"/>',
    userCheck: '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/>',
    history: '<path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5M12 7v5l3 2"/>',
    folder: '<path d="M3 7a2 2 0 0 1 2-2h4l2 3h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
    eye: '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/>',
    eyeOff: '<path d="m3 3 18 18"/><path d="M10.6 5.1A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.2 4.2"/><path d="M6.5 6.7A17.3 17.3 0 0 0 2 12s3.6 7 10 7c1.6 0 3-.4 4.3-1"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
    key: '<circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 8.3-8.3M16 7l3 3M13.5 9.5l2 2"/>',
    logOut: '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
    logIn: '<path d="M15 3h4a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-4"/><path d="m10 17 5-5-5-5M15 12H3"/>',
    wheat: '<path d="M12 22V8"/><path d="M12 12c-3.2-.3-5.2-2-5.5-5 3 .2 5.1 1.9 5.5 5ZM12 12c3.2-.3 5.2-2 5.5-5-3 .2-5.1 1.9-5.5 5ZM12 17c-3.2-.3-5.2-2-5.5-5 3 .2 5.1 1.9 5.5 5ZM12 17c3.2-.3 5.2-2 5.5-5-3 .2-5.1 1.9-5.5 5ZM12 7c-2.5-.2-4.2-1.6-4.5-4 2.5.2 4.2 1.6 4.5 4ZM12 7c2.5-.2 4.2-1.6 4.5-4-2.5.2-4.2 1.6-4.5 4Z"/>'
  };

  function icon(name, size, cls) {
    const s = size || 18;
    return '<svg class="icon' + (cls ? ' ' + cls : '') + '" width="' + s + '" height="' + s + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">' + (ICONS[name] || '') + '</svg>';
  }

  function logoSVG() {
    return '<svg viewBox="0 0 48 48" role="img" aria-label="SIPAGU">' +
      '<rect width="48" height="48" rx="14" fill="#E8F0D2"/>' +
      '<circle cx="24" cy="36" r="12.5" fill="#D7E4AD" opacity=".55"/>' +
      '<path d="M24 38V20" stroke="#123B27" stroke-width="2.6" stroke-linecap="round"/>' +
      '<path d="M24 27.5c-7.6-.6-12.1-4.5-12.7-12 7.2.5 12 4.4 12.7 12Z" fill="#1F6B43"/>' +
      '<path d="M24 22c.6-7.2 5.1-11 12.6-11.6-.5 7.4-5.1 11.3-12.6 11.6Z" fill="#C58B2A"/>' +
      '<path d="M17 38.5h14" stroke="#123B27" stroke-width="2.4" stroke-linecap="round"/>' +
      '<path d="M24 27.5c0-4.2 2.1-7.3 6.1-9.2-.4 4.1-2.5 7.3-6.1 9.2Z" fill="#E8F0D2" opacity=".42"/>' +
      '</svg>';
  }

  function sidebarArt() {
    return '<svg viewBox="0 0 280 280" fill="none" aria-hidden="true">' +
      '<circle cx="210" cy="160" r="130" stroke="#3E8159" stroke-width="1.5"/>' +
      '<circle cx="210" cy="160" r="96" stroke="#3E8159" stroke-width="1.2" stroke-dasharray="5 7"/>' +
      '<circle cx="210" cy="160" r="55" stroke="#3E8159" stroke-width="1.5"/>' +
      '<path d="M210 230V110" stroke="#3E8159" stroke-width="3" stroke-linecap="round"/>' +
      '<path d="M210 170c-34-3-55-22-58-58 34 2 55 22 58 58Z" stroke="#6D9C79" stroke-width="2.5"/>' +
      '<path d="M210 148c3-34 23-53 58-56-2 35-22 54-58 56Z" stroke="#6D9C79" stroke-width="2.5"/>' +
      '<path d="M174 250h72" stroke="#3E8159" stroke-width="2.5" stroke-linecap="round"/>' +
      '</svg>';
  }

  function heroOrnament() {
    return '<svg viewBox="0 0 180 180" fill="none" aria-hidden="true">' +
      '<circle cx="120" cy="104" r="84" stroke="#B08D38" stroke-width="1" opacity=".7"/>' +
      '<circle cx="120" cy="104" r="62" stroke="#B08D38" stroke-width="1" stroke-dasharray="4 6" opacity=".7"/>' +
      '<circle cx="120" cy="104" r="36" stroke="#B08D38" stroke-width="1" opacity=".7"/>' +
      '<path d="M120 158V66" stroke="#B08D38" stroke-width="2.2" stroke-linecap="round"/>' +
      '<path d="M120 112c-24-2-38-15-40-40 24 1 38 15 40 40Z" stroke="#B08D38" stroke-width="2"/>' +
      '<path d="M120 96c2-24 16-37 40-39-1 24-15 37-40 39Z" stroke="#B08D38" stroke-width="2"/>' +
      '<path d="M96 168h48" stroke="#B08D38" stroke-width="2" stroke-linecap="round"/>' +
      '</svg>';
  }

  /* ------------------------------------------------------------------------
     Utilitas teks, angka, dan tanggal
     ------------------------------------------------------------------------ */

  const NF = new Intl.NumberFormat('id-ID');
  const NF2 = new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 });
  const ESC_MAP = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' };

  function esc(value) {
    return String(value == null ? '' : value).replace(/[&<>"']/g, function (ch) { return ESC_MAP[ch]; });
  }

  function clamp(value, min, max) {
    return Math.min(max, Math.max(min, value));
  }

  function uid(prefix) {
    return prefix + '-' + Date.now().toString(36) + '-' + Math.random().toString(36).slice(2, 7);
  }

  function num(value) {
    const n = Number(value);
    return Number.isFinite(n) ? n : 0;
  }

  function fmtNum(value) {
    return NF.format(Math.round(num(value)));
  }

  function fmtQty(value) {
    const n = num(value);
    return NF2.format(n);
  }

  function fmtRp(value) {
    const n = Math.round(num(value));
    return (n < 0 ? '-Rp ' : 'Rp ') + NF.format(Math.abs(n));
  }

  function fmtRpCompact(value) {
    const n = num(value);
    const abs = Math.abs(n);
    const sign = n < 0 ? '-' : '';
    if (abs >= 1e12) return sign + 'Rp ' + NF2.format(abs / 1e12) + ' T';
    if (abs >= 1e9) return sign + 'Rp ' + NF2.format(abs / 1e9) + ' M';
    if (abs >= 1e6) return sign + 'Rp ' + NF2.format(abs / 1e6) + ' jt';
    if (abs >= 1e3) return sign + 'Rp ' + NF2.format(abs / 1e3) + ' rb';
    return fmtRp(n);
  }

  function fmtAxis(value) {
    const n = num(value);
    const abs = Math.abs(n);
    if (abs === 0) return '0';
    if (abs >= 1e9) return NF2.format(n / 1e9) + ' M';
    if (abs >= 1e6) return NF2.format(n / 1e6) + ' jt';
    if (abs >= 1e3) return NF2.format(n / 1e3) + ' rb';
    return NF2.format(n);
  }

  function fmtPct(value) {
    const n = num(value);
    return NF2.format(n) + '%';
  }

  function parseRupiahInput(value) {
    const digits = String(value == null ? '' : value).replace(/\D/g, '');
    if (!digits) return 0;
    return parseInt(digits, 10);
  }

  function formatRupiahInput(value) {
    const n = parseRupiahInput(value);
    return n ? NF.format(n) : '';
  }

  function isValidISODate(value) {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(String(value || ''))) return false;
    const parts = String(value).split('-').map(Number);
    const d = new Date(parts[0], parts[1] - 1, parts[2]);
    return d.getFullYear() === parts[0] && d.getMonth() === parts[1] - 1 && d.getDate() === parts[2];
  }

  function dateFromISO(iso) {
    if (!isValidISODate(iso)) return null;
    const parts = String(iso).split('-').map(Number);
    return new Date(parts[0], parts[1] - 1, parts[2]);
  }

  function todayISO() {
    const d = new Date();
    return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
  }

  function fmtDate(iso) {
    const d = dateFromISO(iso);
    if (!d) return '-';
    return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' });
  }

  function fmtDateFull(iso) {
    const d = dateFromISO(iso);
    if (!d) return '-';
    return d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  }

  function fmtDateShort(iso) {
    const d = dateFromISO(iso);
    if (!d) return '-';
    return d.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' }).replace(/\./g, '');
  }

  function fmtDateTime(isoDateTime) {
    if (!isoDateTime) return '-';
    const d = new Date(isoDateTime);
    if (isNaN(d.getTime())) return '-';
    return d.toLocaleString('id-ID', {
      day: 'numeric', month: 'short', year: 'numeric', hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Jakarta'
    }) + ' WIB';
  }

  function todayLong() {
    const d = new Date();
    return d.toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
  }

  function fmtDateYYYYMMDD(iso) {
    const d = dateFromISO(iso);
    if (!d) return '';
    return String(d.getDate()).padStart(2, '0') + '/' + String(d.getMonth() + 1).padStart(2, '0') + '/' + d.getFullYear();
  }

  function monthName(index, long) {
    return (long ? BULAN_PANJANG : BULAN)[index] || '';
  }

  function niceCeiling(value) {
    const v = num(value);
    if (v <= 0) return 1000000;
    const mag = Math.pow(10, Math.floor(Math.log10(v)));
    const norm = v / mag;
    const steps = [1, 1.25, 1.5, 2, 2.5, 3, 4, 5, 6, 8, 10];
    let step = 10;
    for (let i = 0; i < steps.length; i++) {
      if (norm <= steps[i] + 1e-9) { step = steps[i]; break; }
    }
    return step * mag;
  }

  const STATUS_LABEL = { diajukan: 'Diajukan', dicairkan: 'Dicairkan', ditolak: 'Ditolak' };
  const STATUS_NOTE = {
    diajukan: 'Masih dalam proses. Tetap mengurangi sisa anggaran.',
    dicairkan: 'Dana sudah dicairkan. Tetap mengurangi sisa anggaran.',
    ditolak: 'Ditolak. Tidak mengurangi sisa anggaran.'
  };

  function statusLabel(status) {
    return STATUS_LABEL[status] || status || '-';
  }

  function statusBadge(status, extraClass) {
    return '<span class="status-badge status--' + esc(status) + (extraClass ? ' ' + extraClass : '') + '">' + esc(statusLabel(status)) + '</span>';
  }

  /* ------------------------------------------------------------------------
     Penyimpanan data
     Data dimuat dari API PHP + database SQL melalui assets/js/api.js.
     ------------------------------------------------------------------------ */

  SIPAGU.db = { kegiatan: [], pengajuan: [], realisasiFisik: [] };

  /* ------------------------------------------------------------------------
     Perhitungan anggaran
     ------------------------------------------------------------------------ */

  function findKegiatan(id) {
    return (SIPAGU.db.kegiatan || []).find(function (k) { return k.id === id; }) || null;
  }

  function findPengajuan(id) {
    return (SIPAGU.db.pengajuan || []).find(function (p) { return p.id === id; }) || null;
  }

  function itemJumlah(item) {
    return Math.round(num(item.volume) * num(item.hargaSatuan));
  }

  /**
   * Status realisasi satu item RAB berdasarkan volume yang sudah diajukan
   * pada pengajuan aktif (status Diajukan + Dicairkan; pengajuan Ditolak tidak
   * dihitung). Nilai berasal dari item-item pada surat pengajuan.
   * - full    : volume terpakai >= volume item (anggaran item sudah terealisasi)
   * - partial : 0 < volume terpakai < volume item
   * - none    : belum ada pengajuan aktif untuk item ini
   */
  function getRabRealisasi(item, usedVolume) {
    const volume = Math.max(0, num(item && item.volume));
    const realRaw = Math.max(0, num(usedVolume));
    const realisasi = Math.min(volume, realRaw);
    const pct = volume > 0 ? (realisasi / volume) * 100 : 0;
    const full = volume > 0 && realRaw >= volume - 1e-9;
    const partial = realRaw > 1e-9 && !full;
    return {
      volume: volume,
      realisasi: realisasi,
      sisa: Math.max(0, volume - realisasi),
      pct: clamp(pct, 0, 100),
      full: full,
      partial: partial,
      status: full ? 'full' : (partial ? 'partial' : 'none')
    };
  }

  function getKegiatanRealisasiStats(keg, usage) {
    const rab = (keg && keg.rab) || [];
    const map = usage || getRabUsage(keg && keg.id);
    let full = 0, partial = 0, none = 0;
    rab.forEach(function (it) {
      const used = map.get(it.id) || { volume: 0, nilai: 0 };
      const r = getRabRealisasi(it, used.volume);
      if (r.full) full += 1;
      else if (r.partial) partial += 1;
      else none += 1;
    });
    return {
      total: rab.length,
      full: full,
      partial: partial,
      none: none,
      pct: rab.length ? (full / rab.length) * 100 : 0
    };
  }

  function calcTotal(pengajuan) {
    return (pengajuan.items || []).reduce(function (sum, item) {
      const subtotal = item.subtotal != null ? num(item.subtotal) : Math.round(num(item.volume) * num(item.hargaSatuan));
      return sum + Math.round(subtotal);
    }, 0);
  }

  function timeValue(value) {
    const t = Date.parse(String(value || ''));
    return Number.isFinite(t) ? t : 0;
  }

  function compareSubmissions(a, b) {
    const da = String(a.tanggal || '');
    const db = String(b.tanggal || '');
    if (da !== db) return da < db ? -1 : 1;
    const ca = timeValue(a.createdAt);
    const cb = timeValue(b.createdAt);
    if (ca !== cb) return ca < cb ? -1 : 1;
    const ia = String(a.id || '');
    const ib = String(b.id || '');
    if (ia === ib) return 0;
    return ia < ib ? -1 : 1;
  }

  /**
   * Buku besar pengajuan sebuah kegiatan, diurutkan kronologis.
   * Pengajuan ditolak dapat disertakan (includeRejected) tetapi tidak menambah cumulative.
   * Setiap entri memuat: previous, prevPct, cumulative, pct, sisa.
   */
  function buildLedger(kegiatanId, options) {
    const opts = options || {};
    const includeRejected = !!opts.includeRejected;
    const excludeId = opts.excludeId || null;
    const keg = findKegiatan(kegiatanId);
    const pagu = keg ? num(keg.pagu) : 0;
    const list = (SIPAGU.db.pengajuan || [])
      .filter(function (p) {
        return p.kegiatanId === kegiatanId && p.id !== excludeId && (includeRejected || p.status !== 'ditolak');
      })
      .slice()
      .sort(compareSubmissions);

    let cumulative = 0;
    let seq = 0;
    return list.map(function (p) {
      const amount = calcTotal(p);
      const rejected = p.status === 'ditolak';
      const previous = cumulative;
      if (!rejected) {
        cumulative += amount;
        seq += 1;
      }
      return {
        p: p,
        amount: amount,
        rejected: rejected,
        seq: rejected ? null : seq,
        previous: previous,
        prevPct: pagu > 0 ? (previous / pagu) * 100 : 0,
        cumulative: cumulative,
        pct: pagu > 0 ? (cumulative / pagu) * 100 : 0,
        sisa: pagu - cumulative
      };
    });
  }

  function getKegiatanStats(keg) {
    const ledger = buildLedger(keg.id);
    const activeTotal = ledger.length ? ledger[ledger.length - 1].cumulative : 0;
    let dicairkanTotal = 0;
    let countDicairkan = 0;
    let countPending = 0;
    ledger.forEach(function (e) {
      if (e.p.status === 'dicairkan') { dicairkanTotal += e.amount; countDicairkan += 1; }
      else if (e.p.status === 'diajukan') { countPending += 1; }
    });
    const allSubs = (SIPAGU.db.pengajuan || []).filter(function (p) { return p.kegiatanId === keg.id; });
    const totalRab = (keg.rab || []).reduce(function (s, it) { return s + itemJumlah(it); }, 0);
    const pagu = num(keg.pagu);
    const sisa = pagu - activeTotal;
    return {
      ledger: ledger,
      pagu: pagu,
      activeTotal: activeTotal,
      dicairkanTotal: dicairkanTotal,
      pendingTotal: activeTotal - dicairkanTotal,
      sisa: sisa,
      pct: pagu > 0 ? (activeTotal / pagu) * 100 : 0,
      sisaPct: pagu > 0 ? (sisa / pagu) * 100 : 0,
      dicairkanPct: pagu > 0 ? (dicairkanTotal / pagu) * 100 : 0,
      pendingPct: pagu > 0 ? ((activeTotal - dicairkanTotal) / pagu) * 100 : 0,
      countActive: ledger.length,
      countDicairkan: countDicairkan,
      countPending: countPending,
      countRejected: allSubs.filter(function (p) { return p.status === 'ditolak'; }).length,
      countAll: allSubs.length,
      totalRab: totalRab,
      belumDirinci: pagu - totalRab,
      rabCount: (keg.rab || []).length
    };
  }

  function getOverallStats() {
    const result = {
      pagu: 0, activeTotal: 0, dicairkanTotal: 0, pendingTotal: 0, sisa: 0,
      pct: 0, dicairkanPct: 0, pendingPct: 0, sisaPct: 0,
      countKegiatan: (SIPAGU.db.kegiatan || []).length,
      countKegiatanAnggaran: (SIPAGU.db.kegiatan || []).filter(function (k) { return num(k.pagu) > 0; }).length,
      countKegiatanAnggaran: (SIPAGU.db.kegiatan || []).filter(function (k) { return num(k.pagu) > 0; }).length,
      countItems: 0, countActive: 0, countPending: 0, countDicairkan: 0, countRejected: 0, countAll: 0,
      fisikTotal: 0, fisikAmplop: 0, fisikLangsung: 0, saldoKasFisik: 0, saldoAmplopTotal: 0, countRealisasi: 0
    };
    (SIPAGU.db.kegiatan || []).forEach(function (k) {
      const s = getKegiatanStats(k);
      result.pagu += s.pagu;
      result.activeTotal += s.activeTotal;
      result.dicairkanTotal += s.dicairkanTotal;
      result.pendingTotal += s.pendingTotal;
      result.countItems += s.rabCount;
    });
    (SIPAGU.db.realisasiFisik || []).forEach(function (r) {
      const j = num(r.jumlah);
      result.fisikTotal += j;
      result.countRealisasi += 1;
      if (r.pengajuanId) result.fisikAmplop += j;
      else result.fisikLangsung += j;
    });
    result.saldoKasFisik = result.dicairkanTotal - result.fisikTotal;
    result.saldoAmplopTotal = result.dicairkanTotal - result.fisikAmplop;
    (SIPAGU.db.pengajuan || []).forEach(function (p) {
      result.countAll += 1;
      if (p.status === 'diajukan') result.countPending += 1;
      else if (p.status === 'dicairkan') result.countDicairkan += 1;
      else if (p.status === 'ditolak') result.countRejected += 1;
    });
    result.countActive = result.countPending + result.countDicairkan;
    result.sisa = result.pagu - result.activeTotal;
    result.pct = result.pagu > 0 ? (result.activeTotal / result.pagu) * 100 : 0;
    result.dicairkanPct = result.pagu > 0 ? (result.dicairkanTotal / result.pagu) * 100 : 0;
    result.pendingPct = result.pagu > 0 ? (result.pendingTotal / result.pagu) * 100 : 0;
    result.sisaPct = result.pagu > 0 ? (result.sisa / result.pagu) * 100 : 0;
    return result;
  }

  /**
   * Pemakaian tiap mata anggaran RAB oleh pengajuan aktif.
   * Mengembalikan Map(rabItemId -> { volume, nilai }).
   */
  function getRabUsage(kegiatanId, excludePengajuanId) {
    const keg = findKegiatan(kegiatanId);
    const map = new Map();
    if (!keg) return map;
    (keg.rab || []).forEach(function (it) { map.set(it.id, { volume: 0, nilai: 0 }); });
    (SIPAGU.db.pengajuan || []).forEach(function (p) {
      if (p.kegiatanId !== kegiatanId || p.status === 'ditolak' || p.id === excludePengajuanId) return;
      (p.items || []).forEach(function (it) {
        const cur = map.get(it.rabItemId) || { volume: 0, nilai: 0 };
        cur.volume += num(it.volume);
        cur.nilai += Math.round(it.subtotal != null ? num(it.subtotal) : num(it.volume) * num(it.hargaSatuan));
        map.set(it.rabItemId, cur);
      });
    });
    return map;
  }

  /** Total nilai pengajuan aktif per bulan (1–12) untuk tahun anggaran berjalan. */
  function getMonthlyTotals(kegiatanId) {
    const totals = new Array(12).fill(0);
    (SIPAGU.db.pengajuan || []).forEach(function (p) {
      if (p.status === 'ditolak') return;
      if (kegiatanId && p.kegiatanId !== kegiatanId) return;
      const tgl = String(p.tanggal || '');
      if (tgl.slice(0, 4) !== String(TAHUN_ANGGARAN)) return;
      const m = parseInt(tgl.slice(5, 7), 10) - 1;
      if (m >= 0 && m < 12) totals[m] += calcTotal(p);
    });
    return totals;
  }

  /* ------------------------------------------------------------------------
     Realisasi fisik (penggunaan anggaran secara fisik / uang di tangan)
     ------------------------------------------------------------------------ */

  function compareRealisasi(a, b) {
    const da = String(a.tanggal || '');
    const db = String(b.tanggal || '');
    if (da !== db) return da < db ? -1 : 1;
    const ca = timeValue(a.createdAt);
    const cb = timeValue(b.createdAt);
    if (ca !== cb) return ca < cb ? -1 : 1;
    const ia = String(a.id || '');
    const ib = String(b.id || '');
    if (ia === ib) return 0;
    return ia < ib ? -1 : 1;
  }

  function getRealisasiFisikList() {
    return Array.isArray(SIPAGU.db.realisasiFisik) ? SIPAGU.db.realisasiFisik : [];
  }

  function getRealisasiFisikByKegiatan(kegiatanId) {
    return getRealisasiFisikList().filter(function (r) { return r.kegiatanId === kegiatanId; }).sort(compareRealisasi);
  }

  function getRealisasiFisikByPengajuan(pengajuanId) {
    return getRealisasiFisikList().filter(function (r) { return r.pengajuanId === pengajuanId; }).sort(compareRealisasi);
  }

  /**
   * Ringkasan keuangan fisik satu kegiatan:
   *  danaDicairkan   = total pengajuan berstatus dicairkan (uang yang sudah cair)
   *  totalFisik      = seluruh realisasi fisik (amplop + langsung)
   *  fisikAmplop     = realisasi fisik yang diambil dari amplop pengajuan
   *  fisikLangsung   = realisasi fisik langsung (tanpa amplop)
   *  saldoKas        = danaDicairkan - totalFisik (uang yang masih dipegang)
   *  envelopes       = daftar amplop pengajuan dicairkan beserta terpakai & sisa
   */
  function getKegiatanFisikStats(keg) {
    const rows = getRealisasiFisikByKegiatan(keg.id);
    const stats = getKegiatanStats(keg);
    const danaDicairkan = stats.dicairkanTotal;
    let fisikAmplop = 0;
    let fisikLangsung = 0;
    rows.forEach(function (r) {
      if (r.pengajuanId) fisikAmplop += num(r.jumlah);
      else fisikLangsung += num(r.jumlah);
    });
    const totalFisik = fisikAmplop + fisikLangsung;
    const envelopes = stats.ledger
      .filter(function (e) { return e.p.status === 'dicairkan'; })
      .map(function (e) {
        const records = rows.filter(function (r) { return r.pengajuanId === e.p.id; });
        const terpakai = records.reduce(function (sum, r) { return sum + num(r.jumlah); }, 0);
        return {
          p: e.p,
          amount: e.amount,
          terpakai: terpakai,
          sisa: e.amount - terpakai,
          pct: e.amount > 0 ? (terpakai / e.amount) * 100 : 0,
          records: records
        };
      });
    return {
      rows: rows,
      danaDicairkan: danaDicairkan,
      totalFisik: totalFisik,
      fisikAmplop: fisikAmplop,
      fisikLangsung: fisikLangsung,
      saldoKas: danaDicairkan - totalFisik,
      saldoAmplopTotal: danaDicairkan - fisikAmplop,
      envelopes: envelopes,
      countEnvelopes: envelopes.length,
      countTransaksi: rows.length
    };
  }

  /** Informasi amplop untuk satu pengajuan (string id atau objek pengajuan). */
  function getEnvelopeInfo(pengajuanOrId) {
    const p = typeof pengajuanOrId === 'string' ? findPengajuan(pengajuanOrId) : pengajuanOrId;
    if (!p) return null;
    const amount = calcTotal(p);
    const records = getRealisasiFisikByPengajuan(p.id);
    const terpakai = records.reduce(function (sum, r) { return sum + num(r.jumlah); }, 0);
    return {
      p: p,
      amount: amount,
      terpakai: terpakai,
      sisa: amount - terpakai,
      pct: amount > 0 ? (terpakai / amount) * 100 : 0,
      records: records,
      count: records.length
    };
  }

  /**
   * Validasi payload pengajuan sebelum disimpan.
   * payload.items: [{ rabItemId, volume }] — volume boleh string dari input.
   */
  function validatePengajuanPayload(payload, existingId) {
    const errors = [];
    const keg = findKegiatan(payload.kegiatanId);
    const nomor = String(payload.nomorSurat || '').trim();
    const perihal = String(payload.perihal || '').trim();
    const tanggal = String(payload.tanggal || '');

    if (!keg) errors.push('Kegiatan belum dipilih atau tidak ditemukan.');
    if (!nomor) errors.push('Nomor surat pengajuan wajib diisi.');
    if (!tanggal) errors.push('Tanggal surat pengajuan wajib diisi.');
    else if (!isValidISODate(tanggal)) errors.push('Format tanggal surat tidak valid.');
    if (!perihal) errors.push('Perihal pengajuan wajib diisi.');

    const rawItems = Array.isArray(payload.items) ? payload.items : [];
    if (!rawItems.length) errors.push('Tambahkan minimal satu item pengajuan.');

    const normalized = [];
    let total = 0;
    const requiredVolume = new Map();

    rawItems.forEach(function (it, index) {
      const rowNo = index + 1;
      const rab = keg && keg.rab ? keg.rab.find(function (r) { return r.id === it.rabItemId; }) : null;
      if (!rab) {
        errors.push('Item pengajuan ke-' + rowNo + ' belum memilih mata anggaran RAB.');
        return;
      }
      const volume = parseFloat(String(it.volume == null ? '' : it.volume).replace(',', '.'));
      if (!Number.isFinite(volume) || volume <= 0) {
        errors.push('Volume item ke-' + rowNo + ' (' + rab.uraian + ') harus lebih dari 0.');
        return;
      }
      const subtotal = Math.round(volume * num(rab.hargaSatuan));
      normalized.push({ rab: rab, volume: volume, subtotal: subtotal });
      total += subtotal;
      requiredVolume.set(rab.id, (requiredVolume.get(rab.id) || 0) + volume);
    });

    if (keg) {
      const usage = getRabUsage(keg.id, existingId || null);
      requiredVolume.forEach(function (vol, rabId) {
        const rab = keg.rab.find(function (r) { return r.id === rabId; });
        const used = usage.get(rabId) || { volume: 0, nilai: 0 };
        const remaining = num(rab.volume) - used.volume;
        if (vol > remaining + 1e-9) {
          errors.push('Volume "' + rab.uraian + '" melebihi sisa RAB: diminta ' + fmtQty(vol) + ' ' + rab.satuan + ', tersisa ' + fmtQty(Math.max(0, remaining)) + ' ' + rab.satuan + '.');
        }
      });

      if (total > 0) {
        let activeExcluding = 0;
        buildLedger(keg.id, { excludeId: existingId || null }).forEach(function (e) { activeExcluding += e.amount; });
        const remainingBudget = num(keg.pagu) - activeExcluding;
        if (total > remainingBudget + 0.5) {
          errors.push('Nilai pengajuan (' + fmtRp(total) + ') melebihi sisa anggaran kegiatan (' + fmtRp(remainingBudget) + ').');
        }
      }
    }

    return { errors: errors, keg: keg, normalizedItems: normalized, total: total };
  }

  /* ------------------------------------------------------------------------
     Pagination universal (tabel, kartu, daftar)
     ------------------------------------------------------------------------ */

  const PAGER_SIZES = [5, 10, 25, 50];
  const pagerRegistry = {};

  function pagerSlice(total, page, perPage) {
    const size = Math.max(1, parseInt(perPage, 10) || 10);
    const count = Math.max(0, parseInt(total, 10) || 0);
    const pages = Math.max(1, Math.ceil(count / size));
    const current = Math.min(Math.max(1, parseInt(page, 10) || 1), pages);
    const start = count === 0 ? 0 : (current - 1) * size + 1;
    const end = Math.min(count, current * size);
    return { total: count, page: current, pages: pages, perPage: size, start: start, end: end };
  }

  function pagerSequence(current, total) {
    if (total <= 7) {
      const all = [];
      for (let i = 1; i <= total; i++) all.push(i);
      return all;
    }
    const out = [1];
    const left = Math.max(2, current - 1);
    const right = Math.min(total - 1, current + 1);
    if (left > 2) out.push('…');
    for (let i = left; i <= right; i++) out.push(i);
    if (right < total - 1) out.push('…');
    out.push(total);
    return out;
  }

  function pagerHTML(opts) {
    const total = Math.max(0, parseInt(opts.total, 10) || 0);
    if (!total) return '';
    const sizes = (Array.isArray(opts.sizes) && opts.sizes.length ? opts.sizes : PAGER_SIZES).slice();
    const perPage = parseInt(opts.perPage, 10) || sizes[0];
    if (sizes.indexOf(perPage) === -1) sizes.push(perPage);
    sizes.sort(function (a, b) { return a - b; });
    const info = pagerSlice(total, opts.page, perPage);
    const key = esc(opts.key || '');
    const unit = esc(opts.unit || 'data');
    let nav = '';
    if (info.pages > 1) {
      const parts = [];
      const navBtn = function (target, label, disabled, aria, extra) {
        return '<button type="button" class="pager__btn' + (extra ? ' ' + extra : '') + '" data-page-go="' + target + '"' +
          (disabled ? ' disabled' : '') + ' aria-label="' + aria + '">' + label + '</button>';
      };
      parts.push(navBtn(1, '«', info.page === 1, 'Halaman pertama', 'pager__btn--edge'));
      parts.push(navBtn(info.page - 1, '‹', info.page === 1, 'Halaman sebelumnya', 'pager__btn--edge'));
      pagerSequence(info.page, info.pages).forEach(function (p) {
        if (p === '…') {
          parts.push('<span class="pager__dots" aria-hidden="true">…</span>');
        } else {
          const active = p === info.page;
          parts.push('<button type="button" class="pager__btn pager__btn--num' + (active ? ' is-active' : '') + '" data-page-go="' + p + '"' + (active ? ' aria-current="page"' : '') + ' aria-label="Halaman ' + p + '">' + p + '</button>');
        }
      });
      parts.push(navBtn(info.page + 1, '›', info.page === info.pages, 'Halaman berikutnya', 'pager__btn--edge'));
      parts.push(navBtn(info.pages, '»', info.page === info.pages, 'Halaman terakhir', 'pager__btn--edge'));
      nav = '<nav class="pager__nav" aria-label="Navigasi halaman">' + parts.join('') + '</nav>';
    }
    const sizeOpts = sizes.map(function (n) {
      return '<option value="' + n + '"' + (n === info.perPage ? ' selected' : '') + '>' + n + '</option>';
    }).join('');
    return '<div class="pager no-print" data-pager-key="' + key + '" role="navigation" aria-label="Pagination">' +
      '<div class="pager__info">Menampilkan <strong>' + info.start + '–' + info.end + '</strong> dari <strong>' + total + '</strong> ' + unit + '</div>' +
      '<div class="pager__controls">' +
        '<label class="pager__size"><span>Baris</span><select class="pager__select" data-page-size aria-label="Baris per halaman">' + sizeOpts + '</select></label>' +
        nav +
      '</div>' +
    '</div>';
  }

  function pagerBind(root, handlers) {
    if (!root) return;
    const list = (root.matches && root.matches('.pager[data-pager-key]'))
      ? [root]
      : Array.prototype.slice.call(root.querySelectorAll('.pager[data-pager-key]'));
    list.forEach(function (pagerEl) {
      pagerEl.addEventListener('click', function (e) {
        const btn = e.target.closest('[data-page-go]');
        if (!btn || btn.disabled) return;
        const n = parseInt(btn.getAttribute('data-page-go'), 10);
        if (n > 0 && handlers && handlers.onPage) handlers.onPage(n, pagerEl);
      });
      const sel = pagerEl.querySelector('select[data-page-size]');
      if (sel) {
        sel.addEventListener('change', function () {
          const n = parseInt(sel.value, 10);
          if (n > 0 && handlers && handlers.onSize) handlers.onSize(n, pagerEl);
        });
      }
    });
  }

  function pagerRegister(ctrl) {
    if (ctrl && ctrl.key) pagerRegistry[ctrl.key] = ctrl;
  }

  function pagerMount(opts) {
    const rows = Array.prototype.slice.call(opts.rows || []);
    const container = opts.container || null;
    const sizes = (Array.isArray(opts.sizes) && opts.sizes.length) ? opts.sizes.slice() : PAGER_SIZES.slice();
    const state = {
      page: parseInt(opts.page, 10) || 1,
      perPage: parseInt(opts.perPage, 10) || sizes[0]
    };
    if (sizes.indexOf(state.perPage) === -1) sizes.push(state.perPage);
    sizes.sort(function (a, b) { return a - b; });
    let info = pagerSlice(rows.length, state.page, state.perPage);

    function paint() {
      info = pagerSlice(rows.length, state.page, state.perPage);
      state.page = info.page;
      state.perPage = info.perPage;
      const first = info.start - 1;
      const last = info.end;
      rows.forEach(function (row, i) {
        row.classList.toggle('pg-hidden', i < first || i >= last);
      });
      if (container) {
        container.innerHTML = pagerHTML({ key: opts.key, page: info.page, perPage: info.perPage, total: rows.length, unit: opts.unit, sizes: sizes });
        pagerBind(container, {
          onPage: function (n) {
            state.page = n;
            paint();
            if (opts.onChange) opts.onChange(state.page, state.perPage, 'page');
          },
          onSize: function (n) {
            state.perPage = n;
            state.page = 1;
            paint();
            if (opts.onChange) opts.onChange(state.page, state.perPage, 'size');
          }
        });
      }
      return info;
    }

    const ctrl = {
      key: opts.key,
      isConnected: function () {
        if (container) return container.isConnected;
        return !!(rows[0] && rows[0].isConnected);
      },
      showAll: function () {
        rows.forEach(function (row) { row.classList.remove('pg-hidden'); });
      },
      reapply: function () { if (ctrl.isConnected()) paint(); },
      getInfo: function () { return info; }
    };
    pagerRegister(ctrl);
    return paint();
  }

  function pagerScrollTo(el) {
    if (!el) return;
    try {
      el.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } catch (e) {
      try { el.scrollIntoView(); } catch (e2) { /* abaikan */ }
    }
  }

  function pagerShowAll() {
    Object.keys(pagerRegistry).forEach(function (key) {
      const ctrl = pagerRegistry[key];
      if (ctrl && ctrl.isConnected() && typeof ctrl.showAll === 'function') ctrl.showAll();
    });
  }

  function pagerReapplyAll() {
    Object.keys(pagerRegistry).forEach(function (key) {
      const ctrl = pagerRegistry[key];
      if (!ctrl) return;
      if (!ctrl.isConnected()) { delete pagerRegistry[key]; return; }
      if (typeof ctrl.reapply === 'function') ctrl.reapply();
    });
  }

  SIPAGU.pager = {
    SIZES: PAGER_SIZES,
    slice: pagerSlice,
    html: pagerHTML,
    bind: pagerBind,
    mount: pagerMount,
    register: pagerRegister,
    scrollTo: pagerScrollTo,
    showAll: pagerShowAll,
    reapplyAll: pagerReapplyAll
  };

  /* ------------------------------------------------------------------------
     Ekspor & antarmuka publik core
     ------------------------------------------------------------------------ */

  SIPAGU.icon = icon;
  SIPAGU.ICONS = ICONS;
  SIPAGU.logoSVG = logoSVG;
  SIPAGU.sidebarArt = sidebarArt;
  SIPAGU.heroOrnament = heroOrnament;
  SIPAGU.esc = esc;
  SIPAGU.clamp = clamp;
  SIPAGU.uid = uid;
  SIPAGU.num = num;
  SIPAGU.fmtNum = fmtNum;
  SIPAGU.fmtQty = fmtQty;
  SIPAGU.fmtRp = fmtRp;
  SIPAGU.fmtRpCompact = fmtRpCompact;
  SIPAGU.fmtAxis = fmtAxis;
  SIPAGU.fmtPct = fmtPct;
  SIPAGU.parseRupiahInput = parseRupiahInput;
  SIPAGU.formatRupiahInput = formatRupiahInput;
  SIPAGU.isValidISODate = isValidISODate;
  SIPAGU.dateFromISO = dateFromISO;
  SIPAGU.todayISO = todayISO;
  SIPAGU.fmtDate = fmtDate;
  SIPAGU.fmtDateFull = fmtDateFull;
  SIPAGU.fmtDateShort = fmtDateShort;
  SIPAGU.fmtDateTime = fmtDateTime;
  SIPAGU.todayLong = todayLong;
  SIPAGU.fmtDateYYYYMMDD = fmtDateYYYYMMDD;
  SIPAGU.monthName = monthName;
  SIPAGU.BULAN = BULAN;
  SIPAGU.niceCeiling = niceCeiling;
  SIPAGU.statusLabel = statusLabel;
  SIPAGU.statusBadge = statusBadge;
  SIPAGU.STATUS_NOTE = STATUS_NOTE;
  SIPAGU.TAHUN_ANGGARAN = TAHUN_ANGGARAN;
  SIPAGU.findKegiatan = findKegiatan;
  SIPAGU.findPengajuan = findPengajuan;
  SIPAGU.itemJumlah = itemJumlah;
  SIPAGU.getRabRealisasi = getRabRealisasi;
  SIPAGU.getKegiatanRealisasiStats = getKegiatanRealisasiStats;
  SIPAGU.calcTotal = calcTotal;
  SIPAGU.compareSubmissions = compareSubmissions;
  SIPAGU.buildLedger = buildLedger;
  SIPAGU.getKegiatanStats = getKegiatanStats;
  SIPAGU.getOverallStats = getOverallStats;
  SIPAGU.getRabUsage = getRabUsage;
  SIPAGU.getMonthlyTotals = getMonthlyTotals;
  SIPAGU.compareRealisasi = compareRealisasi;
  SIPAGU.getRealisasiFisikList = getRealisasiFisikList;
  SIPAGU.getRealisasiFisikByKegiatan = getRealisasiFisikByKegiatan;
  SIPAGU.getRealisasiFisikByPengajuan = getRealisasiFisikByPengajuan;
  SIPAGU.getKegiatanFisikStats = getKegiatanFisikStats;
  SIPAGU.getEnvelopeInfo = getEnvelopeInfo;
  SIPAGU.validatePengajuanPayload = validatePengajuanPayload;
})();
