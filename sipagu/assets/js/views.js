/* ==========================================================================
   SIPAGU — views.js
   Seluruh tampilan halaman (dashboard, kegiatan, pengajuan, rekap).
   ========================================================================== */
(function () {
  'use strict';

  const S = window.SIPAGU;

  function readKegiatanView() {
    try {
      return window.localStorage.getItem('sipagu.kegiatanView') === 'table' ? 'table' : 'cards';
    } catch (e) {
      return 'cards';
    }
  }

  const state = (S.state = {
    pengajuanSearch: '',
    pengajuanKegiatan: 'all',
    pengajuanStatus: 'all',
    pengajuanPage: 1,
    pengajuanPerPage: 10,
    rekapKegiatan: 'all',
    rekapSummaryPage: 1,
    rekapSummaryPerPage: 10,
    rekapFisikPage: 1,
    rekapFisikPerPage: 10,
    rekapItemPagers: {},
    kegiatanView: readKegiatanView(),
    kegiatanTableSearch: '',
    kegiatanTablePage: 1,
    kegiatanTablePerPage: 10,
    kegiatanCardsPage: 1,
    kegiatanCardsPerPage: 12,
    rabKegId: '',
    rabPage: 1,
    rabPerPage: 10
  });

  function setKegiatanView(view) {
    state.kegiatanView = view === 'table' ? 'table' : 'cards';
    try {
      window.localStorage.setItem('sipagu.kegiatanView', state.kegiatanView);
    } catch (e) { /* penyimpanan lokal tidak tersedia */ }
    if (S.renderRoute) S.renderRoute({ keepScroll: true });
  }

  const icon = S.icon;
  const esc = S.esc;
  const clamp = S.clamp;
  const fmtRp = S.fmtRp;
  const fmtRpCompact = S.fmtRpCompact;
  const fmtPct = S.fmtPct;
  const fmtDate = S.fmtDate;
  const fmtDateFull = S.fmtDateFull;
  const fmtQty = S.fmtQty;
  const fmtNum = S.fmtNum;

  /* ------------------------------------------------------------------------
     Kerangka & komponen kecil
     ------------------------------------------------------------------------ */

  const ROLE_LABELS = {
    bendahara: 'Bendahara',
    pumk: 'PUMK',
    penanggung_jawab: 'Penanggung Jawab',
    kabalai: 'Kepala Balai',
    ppk: 'PPK',
    administrator: 'Administrator'
  };

  function normalizeUserRoles(user) {
    const out = [];
    const source = user && Array.isArray(user.roles) && user.roles.length
      ? user.roles
      : (user && user.role ? [user.role] : []);
    source.forEach(function (raw) {
      let key = String(raw || '').toLowerCase();
      if (key === 'admin') key = 'administrator';
      if (ROLE_LABELS[key] && out.indexOf(key) === -1) out.push(key);
    });
    return out;
  }

  function roleLabel(role) {
    const key = String(role || '').toLowerCase() === 'admin' ? 'administrator' : String(role || '').toLowerCase();
    return ROLE_LABELS[key] || (role ? String(role) : 'Pengguna');
  }

  function rolesLabel(user) {
    const roles = normalizeUserRoles(user);
    return (roles.length ? roles.map(roleLabel) : ['Pengguna']).join(' · ');
  }

  function canManageUsers(user) {
    return normalizeUserRoles(user).indexOf('administrator') !== -1;
  }

  function canManageKegiatan(user) {
    const target = user || S.currentUser || {};
    return normalizeUserRoles(target).indexOf('administrator') !== -1;
  }

  const AGRO_BASE = String(S.AGRO_URL || '/agrotrace/').replace(/\/?$/, '/');

  /* Pemetaan peran SIPAGU → AgroTrace (sama dengan server: Sipagu_bridge / Sso_sipagu). */
  function agroAccess(user) {
    const roles = normalizeUserRoles(user);
    const has = function (r) { return roles.indexOf(r) !== -1; };
    const ids = [];
    if (has('administrator') || has('kabalai')) ids.push('1');
    if (has('bendahara')) ids.push('4');
    if (has('penanggung_jawab')) ids.push('2');
    if (has('ppk')) ids.push('7');
    if (has('pumk')) ids.push('3');
    ids.sort();
    if (!ids.length) ids.push('4');
    let primary = '3';
    ['1', '4', '2', '7', '3'].some(function (v) { if (ids.indexOf(v) !== -1) { primary = v; return true; } return false; });
    const canProcess = has('administrator') || has('bendahara');
    const canManage = has('administrator');
    const canKeuangan = canManage || has('bendahara') || has('pumk') || has('kabalai') || has('ppk');
    const canEditKeuangan = canManage || has('bendahara') || has('pumk') || has('kabalai');
    const canLaporan = canProcess || has('pumk') || has('penanggung_jawab');
    const scopePumk = has('pumk') && !has('administrator') && !has('bendahara') && !has('kabalai') && !has('ppk');
    return {
      idRole: primary,
      roles: ids,
      canProcess: canProcess,
      canManage: canManage,
      canKeuangan: canKeuangan,
      canEditKeuangan: canEditKeuangan,
      canLaporan: canLaporan,
      scopePumk: scopePumk,
      canManageKegiatan: canManage
    };
  }

  function agroStatusClass(status) {
    const s = String(status || '');
    if (s === 'Selesai') return 'soft-chip--green';
    if (s === 'Proses Pencairan' || s === 'Dana Sudah Ada' || s === 'Diterima Dikeuangan') return 'soft-chip--yellow';
    return 'soft-chip--blue';
  }

  function agroStatusChip(status) {
    if (!status) return '';
    return '<span class="soft-chip ' + agroStatusClass(status) + '">' + esc(status) + '</span>';
  }

  function normalizePersonName(value) {
    return String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
  }

  /* Form pilihan PJ/PUMK/Jenis untuk menerima pengajuan di keuangan (inline di detail / modal di daftar). */
  function terimaFormHTML(keg, prefix, defaultJenis) {
    const opts = (S.portal && S.portal.options) || {};
    const pjList = Array.isArray(opts.pj) ? opts.pj : [];
    const pumkList = Array.isArray(opts.pumk) ? opts.pumk : [];
    const target = normalizePersonName(keg && keg.penanggungJawab);
    let defaultPj = '';
    if (target) {
      for (let i = 0; i < pjList.length; i++) {
        const n = normalizePersonName(pjList[i].nama);
        if (n && (n === target || n.indexOf(target) !== -1 || target.indexOf(n) !== -1)) { defaultPj = String(pjList[i].id); break; }
      }
    }
    const jenisSel = ['Dinas', 'NDinas', 'Keduanya'].indexOf(defaultJenis) !== -1 ? defaultJenis : 'Keduanya';
    const pjOpts = '<option value="">— Pilih PJ —</option>' + pjList.map(function (o) {
      return '<option value="' + esc(String(o.id)) + '"' + (String(o.id) === defaultPj ? ' selected' : '') + '>' + esc(o.nama) + '</option>';
    }).join('');
    const pumkOpts = '<option value="">— Pilih PUMK —</option>' + pumkList.map(function (o) {
      return '<option value="' + esc(String(o.id)) + '">' + esc(o.nama) + '</option>';
    }).join('');
    const jenisOpt = function (val, label) {
      return '<option value="' + val + '"' + (val === jenisSel ? ' selected' : '') + '>' + label + '</option>';
    };
    return '' +
      '<div class="field"><label for="' + prefix + 'Pjid">Penanggung Jawab (PJ)</label><select class="input" id="' + prefix + 'Pjid" name="pjid">' + pjOpts + '</select></div>' +
      '<div class="field"><label for="' + prefix + 'Pumkid">PUMK</label><select class="input" id="' + prefix + 'Pumkid" name="pumkid">' + pumkOpts + '</select></div>' +
      '<div class="field"><label for="' + prefix + 'Jenis">Jenis Pengajuan</label><select class="input" id="' + prefix + 'Jenis" name="jenis">' +
        jenisOpt('Keduanya', 'Keduanya') + jenisOpt('Dinas', 'Perjalanan Dinas') + jenisOpt('NDinas', 'Belanja Barang') +
      '</select></div>';
  }

  function initialsOf(name) {
    const parts = String(name || 'Pengguna').trim().split(/\s+/).filter(Boolean);
    const a = parts[0] ? parts[0].charAt(0) : 'P';
    const b = parts[1] ? parts[1].charAt(0) : '';
    return (a + b).toUpperCase();
  }

  /* Kode RAB hanya ditampilkan pada item paling atas dari setiap kelompok kode
     (mis. 521211.01, 521211.02, ... => hanya 521211.01 yang tampil). Kode di
     database tidak diubah. */
  function rabCodeFlags(items) {
    const seen = Object.create(null);
    return (items || []).map(function (it) {
      const raw = String((it && it.kode) || '').trim();
      if (!raw) return false;
      const match = raw.match(/^(.*)\.\d+(?:-\d+)?$/);
      const group = (match ? match[1] : raw).toLowerCase();
      if (seen[group]) return false;
      seen[group] = true;
      return true;
    });
  }

  function rabCodeCellHTML(show, code) {
    return show ? '<span class="code-chip">' + esc(code || '—') + '</span>' : '';
  }

  function sidebarHTML(user) {
    const nKeg = (S.db.kegiatan || []).length;
    const nPj = (S.db.pengajuan || []).length;
    const u = user || { nama: 'Pengguna', username: '', role: 'bendahara', roles: ['bendahara'] };
    const roleText = rolesLabel(u) + (u.username ? ' · ' + u.username : '');
    const adminMenu = canManageUsers(u);
    const access = (S.portal && S.portal.access) || agroAccess(u);
    const canLaporan = access.canLaporan !== undefined ? !!access.canLaporan : agroAccess(u).canLaporan;
    const viewModes = Array.isArray(u.viewModes) ? u.viewModes : [];
    const canSwitchRole = !!u.canSwitchRole && viewModes.length > 1 && !!u.viewRole;
    const roleSwitch = canSwitchRole
      ? '<div class="role-switch" aria-label="Mode peran">' +
          '<span class="role-switch__label">Mode Peran</span>' +
          '<div class="role-switch__options" role="group" aria-label="Pilih mode peran">' +
            viewModes.map(function (m) {
              const active = m.role === u.viewRole;
              return '<button type="button" class="role-switch__btn' + (active ? ' is-active' : '') + '" data-action="switch-role" data-role="' + esc(m.role) + '"' + (active ? ' disabled aria-pressed="true"' : ' aria-pressed="false"') + ' title="Tampilkan menu ' + esc(m.label) + '">' + esc(m.label) + '</button>';
            }).join('') +
          '</div>' +
        '</div>'
      : '';
    const agro = function (path) { return AGRO_BASE + path; };
    const ext = '<span class="nav-link__ext" aria-hidden="true">' + icon('arrowUpRight', 12) + '</span>';

    const agroItems = [];
    if (access.canProcess) {
      agroItems.push('<a class="nav-link nav-link--ext" href="' + agro('pengajuan') + '"><span class="nav-link__icon">' + icon('send', 19) + '</span><span>Proses Pengajuan</span>' + ext + '</a>');
    }
    agroItems.push('<a class="nav-link nav-link--ext" href="' + agro('dinas') + '"><span class="nav-link__icon">' + icon('map', 19) + '</span><span>Perjalanan Dinas</span>' + ext + '</a>');
    agroItems.push('<a class="nav-link nav-link--ext" href="' + agro('ndinas') + '"><span class="nav-link__icon">' + icon('package', 19) + '</span><span>Belanja Barang</span>' + ext + '</a>');
    if (canLaporan) {
      agroItems.push('<a class="nav-link nav-link--ext" href="' + agro('laporan/bulanan') + '"><span class="nav-link__icon">' + icon('clipboard', 19) + '</span><span>Laporan</span>' + ext + '</a>');
    }

    return '' +
      '<div class="sidebar__art" aria-hidden="true">' + S.sidebarArt() + '</div>' +
      '<a class="brand" href="' + S.AGRO_URL + '" aria-label="AgroTrace, beranda utama">' +
        '<span class="brand__mark">' + S.logoSVG() + '</span>' +
        '<span class="brand__text"><strong>SIPAGU</strong><small>Keuangan &amp; Pengajuan</small></span>' +
      '</a>' +
      '<nav class="nav" aria-label="Navigasi utama">' +
        '<a class="nav-link" href="' + S.AGRO_URL + '"><span class="nav-link__icon">' + icon('dashboard', 19) + '</span><span>Beranda</span></a>' +
      '</nav>' +
      '<div class="sidebar__label sidebar__label--module"><span class="sidebar__label-dot"></span>Kelola Keuangan</div>' +
      '<nav class="nav" aria-label="Navigasi Kelola Keuangan (SIPAGU)">' +
        '<a class="nav-link" href="#/kegiatan" data-nav="kegiatan"><span class="nav-link__icon">' + icon('clipboard', 19) + '</span><span>Kegiatan &amp; RAB</span><span class="nav-link__badge" data-count-kegiatan>' + (nKeg || '') + '</span></a>' +
        '<a class="nav-link" href="#/pengajuan" data-nav="pengajuan"><span class="nav-link__icon">' + icon('fileText', 19) + '</span><span>Pengajuan</span><span class="nav-link__badge" data-count-pengajuan>' + (nPj || '') + '</span></a>' +
        '<a class="nav-link" href="#/rekap" data-nav="rekap"><span class="nav-link__icon">' + icon('bookOpen', 19) + '</span><span>Rekap &amp; Laporan</span></a>' +
      '</nav>' +
      '<div class="sidebar__label sidebar__label--module sidebar__label--agro"><span class="sidebar__label-dot"></span>Kelola Pengajuan<span class="sidebar__module-tag">AgroTrace</span></div>' +
      '<nav class="nav" aria-label="Navigasi Kelola Pengajuan (AgroTrace)">' + agroItems.join('') + '</nav>' +
      (adminMenu
        ? '<div class="sidebar__label sidebar__label--admin">Administrasi</div>' +
          '<nav class="nav" aria-label="Navigasi administrasi">' +
            '<a class="nav-link" href="#/users" data-nav="users"><span class="nav-link__icon">' + icon('users', 19) + '</span><span>Manajemen User</span></a>' +
            '<a class="nav-link nav-link--ext" href="' + AGRO_BASE + 'skp" title="Buka SKP Fungsional (AgroTrace)"><span class="nav-link__icon">' + icon('fileText', 19) + '</span><span>SKP Fungsional</span>' + ext + '</a>' +
          '</nav>'
        : '') +
      '<div class="sidebar__spacer"></div>' +
      roleSwitch +
      '<div class="sidebar__user">' +
        '<span class="avatar" aria-hidden="true">' + esc(initialsOf(u.nama)) + '</span>' +
        '<div class="sidebar__user-info" title="' + esc(u.nama + ' · ' + roleText) + '"><strong>' + esc(u.nama) + '</strong><small>' + esc(roleText) + '</small></div>' +
        '<div class="sidebar__user-actions">' +
          '<button type="button" class="sidebar-user-btn" data-action="open-change-password" aria-label="Ubah kata sandi" title="Ubah kata sandi">' + icon('key', 13) + '<span>Ubah sandi</span></button>' +
          '<button type="button" class="sidebar-user-btn sidebar-user-btn--logout" data-action="logout" aria-label="Keluar dari aplikasi" title="Keluar dari aplikasi">' + icon('logOut', 13) + '<span>Keluar</span></button>' +
        '</div>' +
      '</div>';
  }

  function topbarHTML(section) {
    return '' +
      '<div class="topbar__left">' +
        '<button type="button" class="icon-btn topbar__menu" data-action="toggle-mobile-nav" aria-label="Buka navigasi" aria-controls="sidebar" aria-expanded="false">' + icon('menu', 21) + '</button>' +
        '<div class="topbar__crumb"><span class="home-dot"></span><span>SIPAGU</span><span class="sep">/</span><strong>' + esc(section) + '</strong></div>' +
        '<a class="topbar__brand-mobile" href="' + S.AGRO_URL + '" aria-label="AgroTrace"><span class="brand__mark">' + S.logoSVG() + '</span><span>SIPAGU</span></a>' +
      '</div>' +
      '<div class="topbar__right">' +
        '<span class="topbar__year">' + icon('calendar', 14) + ' Tahun Anggaran ' + S.TAHUN_ANGGARAN + '</span>' +
        '<span class="topbar__date">' + esc(S.todayLong()) + '</span>' +
        '<button type="button" class="icon-btn topbar__help" data-action="open-help" aria-label="Panduan penggunaan" title="Panduan &amp; rumus">' + icon('helpCircle', 20) + '</button>' +
      '</div>';
  }

  function pageHead(opts) {
    return '' +
      '<div class="page-head">' +
        '<div class="page-head__main">' +
          (opts.eyebrow ? '<div class="eyebrow">' + opts.eyebrow + '</div>' : '') +
          '<h1>' + opts.title + '</h1>' +
        '</div>' +
        (opts.actions ? '<div class="page-head__actions no-print">' + opts.actions + '</div>' : '') +
      '</div>';
  }

  function emptyState(iconName, title, text, actionHTML) {
    return '' +
      '<div class="empty-state">' +
        '<span class="empty-state__icon">' + icon(iconName, 25) + '</span>' +
        '<strong>' + title + '</strong>' +
        '<p>' + text + '</p>' +
        (actionHTML || '') +
      '</div>';
  }

  function pctClass(pct) {
    if (pct >= 100) return ' pct-pill--ochre';
    return '';
  }

  /**
   * Satu panel accordion: judul selalu terlihat, detail tersembunyi sampai diklik.
   * Hanya satu panel yang terbuka dalam satu grup (accordion eksklusif).
   */
  function accordionItemHTML(opts) {
    const domId = 'acc-' + String(opts.group).replace(/[^a-zA-Z0-9_-]/g, '-') + '-' + opts.id;
    return '' +
      '<section class="card accordion-item' + (opts.defaultOpen ? ' is-open' : '') + '" data-accordion-id="' + opts.id + '"' + (opts.defaultOpen ? ' data-default-open="true"' : '') + '>' +
        '<h2 class="accordion-heading">' +
          '<button type="button" class="accordion-trigger" data-action="toggle-accordion" aria-expanded="' + (opts.defaultOpen ? 'true' : 'false') + '" aria-controls="' + domId + '">' +
            '<span class="accordion-trigger__icon accordion-trigger__icon--' + (opts.accent || 'green') + '">' + icon(opts.icon || 'layers', 18) + '</span>' +
            '<span class="accordion-trigger__text"><span class="accordion-trigger__title">' + opts.title + '</span><span class="accordion-trigger__sub">' + (opts.subtitle || '') + '</span></span>' +
            (opts.meta ? '<span class="accordion-trigger__meta">' + opts.meta + '</span>' : '') +
            '<span class="accordion-trigger__chevron" aria-hidden="true">' + icon('chevronDown', 18) + '</span>' +
          '</button>' +
        '</h2>' +
        '<div class="accordion-panel" id="' + domId + '"' + (opts.defaultOpen ? '' : ' hidden') + '>' +
          '<div class="accordion-panel__inner' + (opts.panelClass ? ' ' + opts.panelClass : '') + '">' + opts.panel + '</div>' +
        '</div>' +
      '</section>';
  }

  function accordionGroupHTML(group, itemsHtml, extraClass) {
    return '<div class="accordion' + (extraClass ? ' ' + extraClass : '') + '" data-accordion-group="' + esc(group) + '">' + itemsHtml + '</div>';
  }

  /* ------------------------------------------------------------------------
     Dashboard
     ------------------------------------------------------------------------ */

  function kpiCardsHTML(stats, monthlyTotal) {
    return '' +
      '<section class="kpi-grid" aria-label="Ringkasan anggaran">' +
        '<article class="kpi kpi--hero">' +
          '<span class="kpi__ornament" aria-hidden="true">' + S.heroOrnament() + '</span>' +
          '<div class="kpi__top"><span class="kpi__tag">Total Pagu Anggaran</span><span class="kpi__icon">' + icon('landmark', 18) + '</span></div>' +
          '<div class="kpi__value num-display" title="' + fmtRp(stats.pagu) + '">' + fmtRpCompact(stats.pagu) + '</div>' +
          '<div class="kpi__pagu-full">' + fmtRp(stats.pagu) + '</div>' +
          '<div class="kpi__foot"><span><strong>' + stats.countKegiatanAnggaran + '</strong> kegiatan beranggaran</span><span><strong>' + stats.countItems + '</strong> item RAB</span></div>' +
        '</article>' +
        '<article class="kpi kpi--blue">' +
          '<div class="kpi__top"><span class="kpi__tag">Realisasi Pengajuan</span><span class="kpi__icon">' + icon('pieChart', 18) + '</span></div>' +
          '<div class="kpi__value num-display" title="' + fmtRp(stats.activeTotal) + '">' + fmtRpCompact(stats.activeTotal) + '</div>' +
          '<p class="kpi__desc">' + fmtPct(stats.pct) + ' dari pagu · ' + stats.countActive + ' pengajuan aktif</p>' +
          '<div class="kpi__bar">' +
            '<div class="progress progress--blue" role="presentation"><span style="width:' + clamp(stats.pct, 0, 100) + '%"></span></div>' +
            '<div class="kpi__foot"><span><strong>' + fmtRpCompact(stats.dicairkanTotal) + '</strong> dicairkan</span><span><strong>' + fmtRpCompact(stats.pendingTotal) + '</strong> dalam proses</span></div>' +
          '</div>' +
        '</article>' +
        '<article class="kpi kpi--green">' +
          '<div class="kpi__top"><span class="kpi__tag">Dana Dicairkan</span><span class="kpi__icon">' + icon('banknote', 18) + '</span></div>' +
          '<div class="kpi__value num-display" title="' + fmtRp(stats.dicairkanTotal) + '">' + fmtRpCompact(stats.dicairkanTotal) + '</div>' +
          '<p class="kpi__desc">' + fmtPct(stats.dicairkanPct) + ' dari pagu · ' + stats.countDicairkan + ' pengajuan cair</p>' +
          '<div class="kpi__bar">' +
            '<div class="progress" role="presentation"><span style="width:' + clamp(stats.dicairkanPct, 0, 100) + '%"></span></div>' +
            '<div class="kpi__foot" title="Realisasi fisik: ' + fmtRp(stats.fisikTotal) + ' · Saldo kas di tangan: ' + fmtRp(stats.saldoKasFisik) + '"><span>Fisik <strong>' + fmtRpCompact(stats.fisikTotal) + '</strong></span><span>Saldo kas <strong>' + fmtRpCompact(stats.saldoKasFisik) + '</strong></span></div>' +
          '</div>' +
        '</article>' +
        '<article class="kpi kpi--yellow">' +
          '<div class="kpi__top"><span class="kpi__tag">Sisa Anggaran</span><span class="kpi__icon">' + icon('wallet', 18) + '</span></div>' +
          '<div class="kpi__value num-display" title="' + fmtRp(stats.sisa) + '">' + fmtRpCompact(stats.sisa) + '</div>' +
          '<p class="kpi__desc">Belum diajukan · ' + fmtPct(stats.sisaPct) + ' dari pagu</p>' +
          '<div class="kpi__bar">' +
            '<div class="progress progress--yellow" role="presentation"><span style="width:' + clamp(stats.sisaPct, 0, 100) + '%"></span></div>' +
            '<div class="kpi__foot"><span>Pagu ' + fmtRpCompact(stats.pagu) + '</span><span>Realisasi ' + fmtRpCompact(stats.activeTotal) + '</span></div>' +
          '</div>' +
        '</article>' +
      '</section>';
  }

  function dashboardKegRowsHTML(kegs) {
    if (!kegs.length) {
      return emptyState('clipboard', 'Belum ada kegiatan', 'Tambahkan kegiatan beserta pagu dan RAB awalnya untuk mulai mencatat pengajuan.', canManageKegiatan() ? '<button type="button" class="btn btn--primary btn--sm" data-action="new-kegiatan">' + icon('plus', 14) + ' Tambah Kegiatan</button>' : '');
    }
    return '<div class="keg-list">' + kegs.map(function (x) {
      const k = x.k;
      const s = x.s;
      return '' +
        '<a class="keg-row" href="#/kegiatan/' + k.id + '">' +
          '<div class="keg-row__top">' +
            '<div class="keg-row__title">' +
              '<span class="code-chip">' + esc(k.kode) + '</span>' +
              '<h3>' + esc(k.nama) + '</h3>' +
            '</div>' +
            '<span class="keg-row__pct" title="Realisasi pengajuan">' + fmtPct(s.pct) + '</span>' +
          '</div>' +
          '<div class="keg-row__bar-row"><div class="progress"><span style="width:' + clamp(s.pct, 0, 100) + '%"></span></div></div>' +
          '<div class="keg-row__meta">' +
            '<span>Pagu <strong>' + fmtRpCompact(s.pagu) + '</strong></span>' +
            '<span>Realisasi <strong>' + fmtRpCompact(s.activeTotal) + '</strong></span>' +
            '<span>Sisa <strong>' + fmtRpCompact(s.sisa) + '</strong></span>' +
            '<span class="keg-row__go">Lihat detail ' + icon('arrowRight', 13) + '</span>' +
          '</div>' +
        '</a>';
    }).join('') + '</div>';
  }

  function donutHTML(stats) {
    const pagu = stats.pagu;
    const size = 76;
    const c = 2 * Math.PI * size;
    const segments = [
      { value: stats.dicairkanTotal, color: '#3f8860' },
      { value: stats.pendingTotal, color: '#d5ae4a' },
      { value: stats.sisa, color: '#ddcdb8' }
    ];
    let offset = 0;
    const circles = [];

    if (pagu > 0) {
      segments.forEach(function (seg) {
        const value = Math.max(0, seg.value);
        if (value <= 0) return;
        const len = (value / pagu) * c;
        const gap = Math.min(2.6, len * 0.35);
        const dash = Math.max(len - gap, 0.4);
        circles.push('<circle cx="100" cy="100" r="' + size + '" fill="none" stroke="' + seg.color + '" stroke-width="23" stroke-dasharray="' + dash.toFixed(2) + ' ' + (c - dash).toFixed(2) + '" stroke-dashoffset="' + (-offset).toFixed(2) + '" transform="rotate(-90 100 100)"/>');
        offset += len;
      });
    }

    return '' +
      '<div class="donut-panel">' +
        '<div class="donut-wrap">' +
          '<svg class="donut" viewBox="0 0 200 200" role="img" aria-label="Komposisi pagu: dana dicairkan ' + fmtPct(stats.dicairkanPct) + ', dalam proses ' + fmtPct(stats.pendingPct) + ', sisa ' + fmtPct(stats.sisaPct) + '">' +
            '<circle cx="100" cy="100" r="' + size + '" fill="none" stroke="#EFE5D8" stroke-width="23"/>' +
            circles.join('') +
          '</svg>' +
          '<div class="donut-center"><strong>' + fmtPct(stats.pct) + '</strong><span>Terealisasi</span></div>' +
        '</div>' +
        '<ul class="donut-legend">' +
          '<li class="legend-item"><span class="legend-item__dot" style="background:#3f8860"></span><div class="legend-item__label"><span>Dana dicairkan</span><small>' + stats.countDicairkan + ' pengajuan</small></div><div class="legend-item__val"><strong>' + fmtRpCompact(stats.dicairkanTotal) + '</strong><small>' + fmtPct(stats.dicairkanPct) + ' pagu</small></div></li>' +
          '<li class="legend-item"><span class="legend-item__dot" style="background:#d5ae4a"></span><div class="legend-item__label"><span>Dalam proses</span><small>' + stats.countPending + ' pengajuan</small></div><div class="legend-item__val"><strong>' + fmtRpCompact(stats.pendingTotal) + '</strong><small>' + fmtPct(stats.pendingPct) + ' pagu</small></div></li>' +
          '<li class="legend-item"><span class="legend-item__dot" style="background:#ddcdb8"></span><div class="legend-item__label"><span>Sisa anggaran</span><small>Belum diajukan</small></div><div class="legend-item__val"><strong>' + fmtRpCompact(stats.sisa) + '</strong><small>' + fmtPct(stats.sisaPct) + ' pagu</small></div></li>' +
        '</ul>' +
      '</div>';
  }

  function monthlyChartHTML(totals) {
    let max = 0;
    let peakIdx = -1;
    let totalYear = 0;
    totals.forEach(function (v, i) {
      totalYear += v;
      if (v > max) { max = v; peakIdx = i; }
    });
    const niceMax = S.niceCeiling(max || 1);
    const grid = [4, 3, 2, 1, 0].map(function (i) {
      const val = (niceMax * i) / 4;
      return '<div class="bar-grid-line" style="bottom:' + (i * 25) + '%"><span>' + S.fmtAxis(val) + '</span></div>';
    }).join('');
    const bars = totals.map(function (v, i) {
      const pct = niceMax > 0 ? (v / niceMax) * 100 : 0;
      const height = v > 0 ? Math.max(pct, 2) : 0;
      const isPeak = i === peakIdx && max > 0;
      return '' +
        '<div class="bar-col' + (isPeak ? ' bar-col--peak' : '') + '" tabindex="0" style="--h:' + pct.toFixed(2) + '%" aria-label="' + S.monthName(i, true) + ': ' + fmtRp(v) + '">' +
          '<span class="bar-tip">' + fmtRp(v) + '<small>' + S.monthName(i, true) + ' ' + S.TAHUN_ANGGARAN + '</small></span>' +
          '<div class="bar-track"><div class="bar' + (isPeak ? ' bar--peak' : '') + '" style="height:' + height.toFixed(2) + '%"></div></div>' +
          '<span class="bar-x">' + S.monthName(i, false) + '</span>' +
        '</div>';
    }).join('');

    return '' +
      '<div class="bar-chart" role="group" aria-label="Grafik nilai pengajuan aktif per bulan tahun ' + S.TAHUN_ANGGARAN + '">' +
        '<div class="bar-chart__plot">' +
          grid +
          '<div class="bar-chart__bars">' + bars + '</div>' +
        '</div>' +
      '</div>' +
      '<div class="chart-foot">' +
        (max > 0
          ? icon('trendingUp', 16) + '<span>Puncak pengajuan aktif terjadi pada <strong>' + S.monthName(peakIdx, true) + ' ' + S.TAHUN_ANGGARAN + '</strong> sebesar <strong>' + fmtRp(max) + '</strong>.</span>'
          : icon('info', 16) + '<span>Belum ada pengajuan aktif pada tahun anggaran ini.</span>') +
      '</div>';
  }

  function recentListHTML(recent) {
    if (!recent.length) {
      return emptyState('fileText', 'Belum ada pengajuan', 'Pengajuan yang dicatat akan tampil di sini.', '');
    }
    return '<div class="recent-list">' + recent.map(function (x) {
      const p = x.p;
      const keg = x.keg;
      return '' +
        '<a class="recent-item" href="#/pengajuan/' + p.id + '">' +
          '<span class="recent-item__mark recent-item__mark--' + p.status + '">' + icon(p.status === 'dicairkan' ? 'checkCircle' : p.status === 'ditolak' ? 'ban' : 'clock', 17) + '</span>' +
          '<div class="recent-item__body">' +
            '<span class="recent-item__title" title="' + esc(p.perihal) + '">' + esc(p.perihal) + '</span>' +
            '<div class="recent-item__meta">' +
              '<span>' + esc(keg ? keg.kode : '—') + '</span><span class="dot-sep"></span><span>' + fmtDate(p.tanggal) + '</span>' +
            '</div>' +
          '</div>' +
          '<div class="recent-item__side">' +
            '<span class="recent-item__amount">' + fmtRp(S.calcTotal(p)) + '</span>' +
            S.statusBadge(p.status) +
          '</div>' +
        '</a>';
    }).join('') + '</div>';
  }

  /* ------------------------------------------------------------------------
     Beranda terpadu (portal) — Kelola Keuangan (SIPAGU) & Kelola Pengajuan (AgroTrace)
     ------------------------------------------------------------------------ */

  function portalAgroSummary() {
    const fallback = {
      available: false, message: '', tahun: S.TAHUN_ANGGARAN, total: 0, tahun_total: 0,
      proses: 0, selesai: 0, status_counts: {}, terbaru: [], tracking: {}
    };
    const a = (S.portal && S.portal.agrotrace) || null;
    if (!a) return Object.assign({}, fallback, { message: 'Ringkasan modul Kelola Pengajuan belum dimuat.' });
    return a;
  }

  /* ------------------------------------------------------------------------
     Kelola Keuangan — ringkasan anggaran (laman lama #/dashboard)
     ------------------------------------------------------------------------ */

  function renderKeuangan() {
    const stats = S.getOverallStats();
    const kegs = (S.db.kegiatan || []).map(function (k) { return { k: k, s: S.getKegiatanStats(k) }; })
      .filter(function (x) { return x.s.pagu > 0 || x.s.rabCount > 0 || x.s.countAll > 0; });
    const monthly = S.getMonthlyTotals();
    const recent = (S.db.pengajuan || []).slice().sort(S.compareSubmissions).reverse().slice(0, 4).map(function (p) {
      return { p: p, keg: S.findKegiatan(p.kegiatanId) };
    });

    const dashboardItems = [
      accordionItemHTML({
        group: 'keuangan', id: 'kegiatan', accent: 'green', icon: 'layers', defaultOpen: true,
        title: 'Realisasi per Kegiatan',
        subtitle: 'Serapan pagu tiap kegiatan',
        meta: '<span class="soft-chip soft-chip--green">Realisasi ' + fmtPct(stats.pct) + '</span>',
        panel: '<div class="accordion-panel__toolbar"><a class="link" href="#/kegiatan">Kelola kegiatan ' + icon('arrowRight', 14) + '</a></div>' +
          dashboardKegRowsHTML(kegs) +
          '<div class="chart-foot">' + icon('info', 15) + '<span><strong>' + stats.countDicairkan + '</strong> pengajuan sudah dicairkan dan <strong>' + stats.countPending + '</strong> masih dalam proses. Total realisasi <strong>' + fmtPct(stats.pct) + '</strong> dari pagu.</span></div>'
      }),
      accordionItemHTML({
        group: 'keuangan', id: 'komposisi', accent: 'yellow', icon: 'pieChart',
        title: 'Komposisi Anggaran',
        subtitle: 'Posisi pagu saat ini',
        meta: '<span class="soft-chip soft-chip--blue">Terealisasi ' + fmtPct(stats.pct) + '</span>',
        panel: donutHTML(stats)
      }),
      accordionItemHTML({
        group: 'keuangan', id: 'tren', accent: 'blue', icon: 'trendingUp',
        title: 'Tren Pengajuan Bulanan',
        subtitle: 'Nilai pengajuan aktif per bulan',
        meta: '<span class="soft-chip soft-chip--green">Total ' + fmtRpCompact(stats.activeTotal) + '</span>',
        panel: monthlyChartHTML(monthly)
      }),
      accordionItemHTML({
        group: 'keuangan', id: 'terbaru', accent: 'ochre', icon: 'fileText',
        title: 'Pengajuan Terbaru',
        subtitle: 'Surat yang terakhir dicatat',
        meta: '<span class="soft-chip">' + stats.countAll + ' surat</span>',
        panel: recentListHTML(recent) +
          '<div class="card__foot-link"><small>' + stats.countAll + ' surat tercatat</small><a class="link" href="#/pengajuan">Lihat semua pengajuan ' + icon('arrowRight', 14) + '</a></div>'
      })
    ];

    return '' +
      pageHead({
        eyebrow: 'Kelola Keuangan <span class="dot"></span> Tahun Anggaran ' + S.TAHUN_ANGGARAN,
        title: 'Ringkasan Keuangan',
        subtitle: 'Realisasi, pencairan, dan sisa pagu per kegiatan.',
        actions: '<a class="btn btn--ghost" href="' + S.AGRO_URL + '">' + icon('arrowLeft', 15) + ' Beranda</a>' +
                 (canManageKegiatan() ? '<button type="button" class="btn btn--secondary" data-action="new-kegiatan">' + icon('plus', 16) + ' Tambah Kegiatan</button>' : '') +
                 '<button type="button" class="btn btn--primary" data-action="new-pengajuan">' + icon('filePlus', 16) + ' Catat Pengajuan</button>'
      }) +
      kpiCardsHTML(stats, monthly) +
      accordionGroupHTML('keuangan', dashboardItems.join(''), 'dashboard-accordion');
  }

  /* ------------------------------------------------------------------------
     Kegiatan & RAB
     ------------------------------------------------------------------------ */

  function userNameById(id) {
    if (!id) return '';
    const users = (S.db && S.db.users) || [];
    for (let i = 0; i < users.length; i++) {
      if (String(users[i].id) === String(id)) return users[i].nama;
    }
    return '';
  }

  function kegSearchText(k, s) {
    const rr = S.getKegiatanRealisasiStats(k);
    const pumkName = userNameById(k.pumkid);
    return [
      k.kode, k.nama, k.penanggungJawab || '', pumkName, k.sumberDana || '', k.tahun || '',
      s.pagu, fmtRp(s.pagu), fmtRp(s.totalRab || 0), fmtRp(s.activeTotal || 0),
      fmtRp(s.dicairkanTotal || 0), fmtRp(s.sisa || 0), fmtPct(s.pct || 0), fmtPct(s.sisaPct || 0),
      rr.full + '/' + rr.total, rr.total + ' item'
    ].join(' ').toLowerCase();
  }

  function kegFilterMeta(el) {
    const hay = (el.dataset.search || '').toLowerCase();
    return { hay: hay, compact: hay.replace(/[.,\s]+/g, ' ').trim() };
  }

  function kegTokens() {
    const raw = String(state.kegiatanTableSearch || '').trim();
    const q = raw.toLowerCase();
    return { q: q, raw: raw, tokens: q ? q.split(/\s+/).filter(Boolean) : [] };
  }

  function kegMatches(meta, tokens) {
    if (!tokens.length) return true;
    for (let t = 0; t < tokens.length; t++) {
      const tok = tokens[t];
      const tc = tok.replace(/[.,\s]+/g, ' ').trim();
      if (meta.hay.indexOf(tok) === -1 && (!tc || meta.compact.indexOf(tc) === -1)) return false;
    }
    return true;
  }

  function kegCountText(q, matched, total) {
    return !q ? total + ' kegiatan' : matched + ' dari ' + total + ' kegiatan';
  }

  function kegFootRowHTML(count, totals) {
    const totalPct = totals.pagu > 0 ? (totals.active / totals.pagu) * 100 : 0;
    return '' +
      '<tr>' +
        '<td colspan="2">Total ' + count + ' kegiatan</td>' +
        '<td class="ta-right">' + fmtRp(totals.pagu) + '</td>' +
        '<td class="ta-right">' + fmtRp(totals.rab) + '<span class="cell-sub">' + totals.itemFull + '/' + totals.item + ' item terealisasi</span></td>' +
        '<td><div class="table-progress-cell"><span class="cell-main">' + fmtRp(totals.active) + '</span><div class="progress" role="presentation"><span style="width:' + clamp(totalPct, 0, 100) + '%"></span></div><span class="cell-sub">' + fmtPct(totalPct) + ' dari pagu</span></div></td>' +
        '<td class="ta-right">' + fmtRp(totals.dicairkan) + '</td>' +
        '<td class="ta-right">' + fmtRp(totals.sisa) + '</td>' +
        '<td></td>' +
      '</tr>';
  }

  function kegTableViewHTML(kegs) {
    let totals = { pagu: 0, rab: 0, active: 0, dicairkan: 0, sisa: 0, item: 0, itemFull: 0 };
    const rows = kegs.map(function (x) {
      const k = x.k;
      const s = x.s;
      const rr = S.getKegiatanRealisasiStats(k);
      totals.pagu += s.pagu;
      totals.rab += s.totalRab;
      totals.active += s.activeTotal;
      totals.dicairkan += s.dicairkanTotal;
      totals.sisa += s.sisa;
      totals.item += rr.total;
      totals.itemFull += rr.full;
      const pct = clamp(s.pct, 0, 100);
      const search = kegSearchText(k, s);
      return '' +
        '<tr class="table-row-link" data-row data-href="#/kegiatan/' + k.id + '" data-search="' + esc(search) + '" data-pagu="' + s.pagu + '" data-rab="' + s.totalRab + '" data-active="' + s.activeTotal + '" data-dicairkan="' + s.dicairkanTotal + '" data-sisa="' + s.sisa + '" data-items="' + rr.total + '" data-items-full="' + rr.full + '">' +
          '<td><span class="code-chip">' + esc(k.kode) + '</span></td>' +
          '<td><div class="cell-keg-table">' +
            '<a class="cell-keg-table__name" href="#/kegiatan/' + k.id + '">' + esc(k.nama) + '</a>' +
            '<span class="cell-keg-table__pj">' + icon('users', 12) + ' ' + esc(k.penanggungJawab || 'Penanggung jawab belum diisi') + '</span>' +
            '<span class="cell-keg-table__source" title="Sumber dana"><span class="cell-keg-table__dot"></span>' + esc(k.sumberDana || 'Sumber dana belum diisi') + '</span>' +
          '</div></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(s.pagu) + '</span></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(s.totalRab) + '</span><span class="cell-sub' + (rr.total > 0 && rr.full === rr.total ? ' cell-sub--green' : '') + '">' + rr.full + '/' + rr.total + ' item terealisasi</span></td>' +
          '<td><div class="table-progress-cell">' +
            '<span class="cell-main">' + fmtRp(s.activeTotal) + '</span>' +
            '<div class="progress" role="presentation"><span style="width:' + pct + '%"></span></div>' +
            '<span class="cell-sub">' + fmtPct(s.pct) + ' dari pagu</span>' +
          '</div></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(s.dicairkanTotal) + '</span><span class="cell-sub">' + s.countDicairkan + ' pengajuan cair</span></td>' +
          '<td class="ta-right"><span class="cell-main' + (s.sisa <= 0 ? ' cell-muted' : '') + '">' + fmtRp(s.sisa) + '</span><span class="cell-sub">' + fmtPct(s.sisaPct) + ' tersisa</span></td>' +
          '<td class="col-actions col-actions--wide"><a class="btn btn--yellow btn--xs" href="#/kegiatan/' + k.id + '">Detail ' + icon('arrowRight', 13) + '</a></td>' +
        '</tr>';
    }).join('');
    return '' +
      '<div class="table-wrap keg-table-wrap">' +
        '<table class="table table--kegiatan">' +
          '<thead><tr><th>Kode</th><th>Kegiatan</th><th class="ta-right">Pagu Anggaran</th><th class="ta-right">Total RAB</th><th>Realisasi Pengajuan</th><th class="ta-right">Dana Dicairkan</th><th class="ta-right">Sisa Anggaran</th><th class="col-actions"><span class="sr-only">Aksi</span></th></tr></thead>' +
          '<tbody id="kegiatanTableBody">' + rows + '</tbody>' +
          '<tfoot id="kegiatanTableFoot">' + kegFootRowHTML(kegs.length, totals) + '</tfoot>' +
        '</table>' +
        '<div id="kegiatanTableEmpty" hidden>' + emptyState('search', 'Kegiatan tidak ditemukan', 'Coba kata kunci lain atau reset pencarian.', '<button type="button" class="btn btn--secondary btn--sm" id="btnResetKegiatanSearch">' + icon('rotateCcw', 14) + ' Reset Pencarian</button>') + '</div>' +
      '</div>';
  }

  function renderKegiatanList() {
    const kegs = (S.db.kegiatan || []).map(function (k) { return { k: k, s: S.getKegiatanStats(k) }; });
    const totalPagu = kegs.reduce(function (sum, x) { return sum + x.s.pagu; }, 0);
    const totalRab = kegs.reduce(function (sum, x) { return sum + x.s.totalRab; }, 0);
    const totalActive = kegs.reduce(function (sum, x) { return sum + x.s.activeTotal; }, 0);
    const pct = totalPagu > 0 ? (totalActive / totalPagu) * 100 : 0;
    const viewMode = state.kegiatanView === 'table' ? 'table' : 'cards';
    const accessNow = (S.portal && S.portal.access) || agroAccess(S.currentUser || {});
    const scopedPumk = !!(accessNow && accessNow.scopePumk);

    const summaryBar = kegs.length ? '' +
      '<div class="keg-summary-bar">' +
        '<span class="keg-summary-bar__item keg-summary-bar__item--green"><span class="keg-summary-bar__icon">' + icon('folder', 14) + '</span><span><strong>' + kegs.length + '</strong> kegiatan</span></span>' +
        '<span class="keg-summary-bar__item keg-summary-bar__item--yellow"><span class="keg-summary-bar__icon">' + icon('landmark', 14) + '</span><span>Total pagu <strong>' + fmtRp(totalPagu) + '</strong></span></span>' +
        '<span class="keg-summary-bar__item keg-summary-bar__item--blue"><span class="keg-summary-bar__icon">' + icon('layers', 14) + '</span><span>Total RAB <strong>' + fmtRp(totalRab) + '</strong></span></span>' +
        '<span class="keg-summary-bar__item keg-summary-bar__item--clay"><span class="keg-summary-bar__icon">' + icon('pieChart', 14) + '</span><span>Realisasi pengajuan <strong>' + fmtPct(pct) + '</strong></span></span>' +
      '</div>' : '';

    const emptyKeg = scopedPumk
      ? '<div class="card">' + emptyState('clipboard', 'Belum ada kegiatan yang Anda pegang', 'Akun PUMK hanya menampilkan kegiatan yang ditugaskan kepada Anda. Hubungi Administrator untuk penugasan kegiatan.', '') + '</div>'
      : '<div class="card">' + emptyState('clipboard', 'Belum ada kegiatan', 'Mulai dengan menambahkan kegiatan, pagu anggaran, dan rincian RAB awalnya.', canManageKegiatan() ? '<button type="button" class="btn btn--primary btn--sm" data-action="new-kegiatan">' + icon('plus', 14) + ' Tambah Kegiatan</button>' : '') + '</div>';

    const kegAccents = ['green', 'yellow', 'blue', 'clay'];
    const cards = kegs.length ? '<div class="keg-grid">' + kegs.map(function (x, index) {
      const k = x.k;
      const s = x.s;
      const accent = kegAccents[index % kegAccents.length];
      const search = kegSearchText(k, s);
      return '' +
        '<article class="keg-card keg-card--' + accent + '" data-row data-search="' + esc(search) + '">' +
          '<div class="keg-card__head">' +
            '<span class="keg-card__code">' + icon('layers', 13) + '<span>Kode ' + esc(k.kode) + '</span></span>' +
            '<span class="soft-chip soft-chip--brown keg-card__source" title="' + esc(k.sumberDana || 'Sumber dana belum diisi') + '">' + esc(k.sumberDana || 'Sumber dana belum diisi') + '</span>' +
          '</div>' +
          '<h2 class="keg-card__title"><a href="#/kegiatan/' + k.id + '">' + esc(k.nama) + '</a></h2>' +
          '<p class="keg-card__pj">' + icon('users', 14) + ' <span>' + esc(k.penanggungJawab || 'Penanggung jawab belum diisi') + '</span></p>' +
          '<div class="keg-card__pagu">' +
            '<span>Pagu Anggaran</span>' +
            '<div class="num-display">' + fmtRp(k.pagu) + '</div>' +
          '</div>' +
          '<div class="keg-card__progress">' +
            '<div class="progress"><span style="width:' + clamp(s.pct, 0, 100) + '%"></span></div>' +
            '<div class="progress-labels"><span>Realisasi pengajuan <strong>' + fmtPct(s.pct) + '</strong></span><span>Sisa <strong>' + fmtRpCompact(s.sisa) + '</strong></span></div>' +
          '</div>' +
          '<div class="keg-card__stats">' +
            '<div><span>Realisasi pengajuan</span><strong>' + fmtRp(s.activeTotal) + '</strong></div>' +
            '<div><span>Sudah dicairkan</span><strong>' + fmtRp(s.dicairkanTotal) + '</strong></div>' +
          '</div>' +
          '<div class="keg-card__foot">' +
            '<span>' + s.countAll + ' pengajuan · ' + s.rabCount + ' item RAB</span>' +
            '<a class="link" href="#/kegiatan/' + k.id + '">Lihat detail ' + icon('arrowRight', 14) + '</a>' +
          '</div>' +
        '</article>';
    }).join('') + '</div>' +
      '<div class="card" id="kegiatanCardsEmpty" hidden>' + emptyState('search', 'Kegiatan tidak ditemukan', 'Coba kata kunci lain atau reset pencarian.', '<button type="button" class="btn btn--secondary btn--sm" id="btnResetKegiatanSearch">' + icon('rotateCcw', 14) + ' Reset Pencarian</button>') + '</div>'
      : emptyKeg;

    const viewToggle = kegs.length ? '' +
      '<div class="view-toggle" role="group" aria-label="Mode tampilan daftar kegiatan">' +
        '<button type="button" class="view-toggle__btn' + (viewMode === 'cards' ? ' is-active' : '') + '" data-action="set-kegiatan-view" data-view="cards" aria-pressed="' + (viewMode === 'cards' ? 'true' : 'false') + '">' + icon('grid', 15) + ' Kartu</button>' +
        '<button type="button" class="view-toggle__btn' + (viewMode === 'table' ? ' is-active' : '') + '" data-action="set-kegiatan-view" data-view="table" aria-pressed="' + (viewMode === 'table' ? 'true' : 'false') + '">' + icon('table', 15) + ' Tabel</button>' +
      '</div>' : '';

    const searchBar = kegs.length ? '' +
      '<div class="keg-table-toolbar no-print">' +
        '<div class="search-box keg-search">' + icon('search', 16) + '<input type="search" class="input" id="kegiatanTableSearch" placeholder="Cari kode, kegiatan, PJ, atau sumber dana..." aria-label="Cari kegiatan" value="' + esc(state.kegiatanTableSearch || '') + '" autocomplete="off"></div>' +
        '<div class="keg-toolbar-meta">' +
          (scopedPumk ? '<span class="keg-scope-note">Hanya kegiatan yang Anda pegang</span>' : '') +
          '<span class="keg-table-count" id="kegiatanTableCount">' + kegs.length + ' kegiatan</span>' +
        '</div>' +
      '</div>' : '';

    const body = kegs.length
      ? searchBar + (viewMode === 'table' ? kegTableViewHTML(kegs) : cards) + '<div id="kegiatanPager"></div>'
      : emptyKeg;

    return '' +
      pageHead({
        eyebrow: 'Perencanaan Anggaran',
        title: 'Kegiatan & RAB',
        subtitle: 'Pagu, RAB awal, dan realisasinya.',
        actions: viewToggle + (canManageKegiatan() ? '<button type="button" class="btn btn--primary" data-action="new-kegiatan">' + icon('plus', 16) + ' Tambah Kegiatan</button>' : '')
      }) +
      summaryBar + body;
  }

  function bindKegiatanList() {
    const container = document.getElementById('kegiatanPager');
    if (!container) return;
    const isTable = state.kegiatanView === 'table';

    function wireSearch(apply, pageKey) {
      const search = document.getElementById('kegiatanTableSearch');
      if (search) {
        search.addEventListener('input', function (e) {
          state.kegiatanTableSearch = e.target.value;
          state[pageKey] = 1;
          apply();
        });
      }
      const reset = document.getElementById('btnResetKegiatanSearch');
      if (reset) {
        reset.addEventListener('click', function () {
          state.kegiatanTableSearch = '';
          state[pageKey] = 1;
          const input = document.getElementById('kegiatanTableSearch');
          if (input) { input.value = ''; input.focus(); }
          apply();
        });
      }
    }

    if (isTable) {
      const tbody = document.getElementById('kegiatanTableBody');
      if (!tbody) return;
      const table = tbody.closest('table');
      const wrap = tbody.closest('.keg-table-wrap');
      const rows = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-row]'));
      const allHtml = rows.map(function (tr) { return tr.outerHTML; });
      const allMeta = rows.map(function (tr) {
        const meta = kegFilterMeta(tr);
        return {
          hay: meta.hay, compact: meta.compact,
          pagu: Number(tr.dataset.pagu) || 0,
          rab: Number(tr.dataset.rab) || 0,
          active: Number(tr.dataset.active) || 0,
          dicairkan: Number(tr.dataset.dicairkan) || 0,
          sisa: Number(tr.dataset.sisa) || 0,
          items: Number(tr.dataset.items) || 0,
          itemsFull: Number(tr.dataset.itemsFull) || 0
        };
      });
      let lastMatched = rows.map(function (_, i) { return i; });

      function apply() {
        const tq = kegTokens();
        const matched = [];
        const totals = { pagu: 0, rab: 0, active: 0, dicairkan: 0, sisa: 0, item: 0, itemFull: 0 };
        for (let i = 0; i < allMeta.length; i++) {
          const m = allMeta[i];
          if (!kegMatches(m, tq.tokens)) continue;
          matched.push(i);
          totals.pagu += m.pagu;
          totals.rab += m.rab;
          totals.active += m.active;
          totals.dicairkan += m.dicairkan;
          totals.sisa += m.sisa;
          totals.item += m.items;
          totals.itemFull += m.itemsFull;
        }
        lastMatched = matched;
        const info = S.pager.slice(matched.length, state.kegiatanTablePage, state.kegiatanTablePerPage);
        state.kegiatanTablePage = info.page;
        const slice = matched.slice(info.start - 1, info.end);
        tbody.innerHTML = slice.map(function (i) { return allHtml[i]; }).join('');
        const foot = document.getElementById('kegiatanTableFoot');
        if (foot) foot.innerHTML = kegFootRowHTML(matched.length, totals);
        const noResult = matched.length === 0;
        if (table) {
          table.hidden = noResult;
          table.style.display = noResult ? 'none' : '';
        }
        const empty = document.getElementById('kegiatanTableEmpty');
        if (empty) {
          empty.hidden = !noResult;
          empty.style.display = noResult ? '' : 'none';
          const title = empty.querySelector('strong');
          if (title) title.textContent = noResult && tq.q ? 'Tidak ada kegiatan cocok dengan “' + tq.raw + '”' : 'Kegiatan tidak ditemukan';
        }
        const count = document.getElementById('kegiatanTableCount');
        if (count) count.textContent = kegCountText(tq.q, matched.length, rows.length);
        const pagerEl = document.getElementById('kegiatanPager');
        if (pagerEl) {
          pagerEl.innerHTML = S.pager.html({
            key: 'kegiatan-table', page: info.page, perPage: info.perPage,
            total: matched.length, sizes: S.pager.SIZES, unit: 'kegiatan'
          });
          S.pager.bind(pagerEl, {
            onPage: function (n) { state.kegiatanTablePage = n; apply(); S.pager.scrollTo(wrap); },
            onSize: function (n) { state.kegiatanTablePerPage = n; state.kegiatanTablePage = 1; apply(); }
          });
        }
        S.pager.register({
          key: 'kegiatan-table',
          isConnected: function () { return !!document.getElementById('kegiatanTableBody'); },
          showAll: function () {
            const body = document.getElementById('kegiatanTableBody');
            if (body) body.innerHTML = lastMatched.map(function (i) { return allHtml[i]; }).join('');
          },
          reapply: function () { apply(); }
        });
      }

      apply();
      wireSearch(apply, 'kegiatanTablePage');
      return;
    }

    const grid = document.querySelector('.keg-grid');
    if (!grid) return;
    const cards = Array.prototype.slice.call(grid.querySelectorAll('.keg-card'));
    const allHtml = cards.map(function (c) { return c.outerHTML; });
    const allMeta = cards.map(kegFilterMeta);
    const emptyEl = document.getElementById('kegiatanCardsEmpty');
    let lastMatchedCards = cards.map(function (_, i) { return i; });

    function applyCards() {
      const tq = kegTokens();
      const matched = [];
      for (let i = 0; i < allMeta.length; i++) {
        if (kegMatches(allMeta[i], tq.tokens)) matched.push(i);
      }
      lastMatchedCards = matched;
      const info = S.pager.slice(matched.length, state.kegiatanCardsPage, state.kegiatanCardsPerPage);
      state.kegiatanCardsPage = info.page;
      grid.innerHTML = matched.slice(info.start - 1, info.end).map(function (i) { return allHtml[i]; }).join('');
      const noResult = matched.length === 0;
      grid.hidden = noResult;
      grid.style.display = noResult ? 'none' : '';
      if (emptyEl) {
        emptyEl.hidden = !noResult;
        emptyEl.style.display = noResult ? '' : 'none';
        const title = emptyEl.querySelector('strong');
        if (title) title.textContent = noResult && tq.q ? 'Tidak ada kegiatan cocok dengan “' + tq.raw + '”' : 'Kegiatan tidak ditemukan';
      }
      const count = document.getElementById('kegiatanTableCount');
      if (count) count.textContent = kegCountText(tq.q, matched.length, cards.length);
      const pagerEl = document.getElementById('kegiatanPager');
      if (pagerEl) {
        pagerEl.innerHTML = S.pager.html({
          key: 'kegiatan-cards', page: info.page, perPage: info.perPage,
          total: matched.length, sizes: [12, 24, 48], unit: 'kegiatan'
        });
        S.pager.bind(pagerEl, {
          onPage: function (n) { state.kegiatanCardsPage = n; applyCards(); S.pager.scrollTo(grid); },
          onSize: function (n) { state.kegiatanCardsPerPage = n; state.kegiatanCardsPage = 1; applyCards(); }
        });
      }
      S.pager.register({
        key: 'kegiatan-cards',
        isConnected: function () { return !!document.querySelector('.keg-grid'); },
        showAll: function () {
          if (grid) grid.innerHTML = lastMatchedCards.map(function (i) { return allHtml[i]; }).join('');
        },
        reapply: function () { applyCards(); }
      });
    }

    applyCards();
    wireSearch(applyCards, 'kegiatanCardsPage');
  }

  function rabRealisasiBadgeHTML(info) {
    if (info.full) {
      return '<span class="rab-real-badge rab-real-badge--full" title="Anggaran sudah terealisasi">' + icon('checkCircle', 12) + '<span>Terealisasi</span></span>';
    }
    if (info.partial) {
      return '<span class="rab-real-badge rab-real-badge--partial" title="Terealisasi sebagian">' + icon('clock', 12) + '<span>Terealisasi sebagian</span></span>';
    }
    return '<span class="rab-real-badge rab-real-badge--none">' + icon('clock', 12) + '<span>Belum terealisasi</span></span>';
  }

  function rabRealisasiCellHTML(item, info, options) {
    const ri = info || S.getRabRealisasi(item, 0);
    const opts = options || {};
    return '' +
      '<div class="rab-real-cell' + (ri.full ? ' is-full' : '') + '">' +
        '<div class="rab-real-top"><strong>' + fmtQty(ri.realisasi) + ' / ' + fmtQty(ri.volume) + '</strong><span>' + esc(item.satuan || '') + '</span></div>' +
        '<div class="progress" role="presentation"><span style="width:' + clamp(ri.pct, 0, 100) + '%"></span></div>' +
        '<div class="rab-real-foot">' +
          rabRealisasiBadgeHTML(ri) +
          (opts.showValue ? '<span class="rab-real-value" title="Nilai yang sudah diajukan">' + fmtRp(opts.usedNilai || 0) + '</span>' : '') +
        '</div>' +
      '</div>';
  }

  function rabRowsHTML(keg, usage) {
    let totalUsed = 0;
    let totalRealFull = 0;
    const rabList = keg.rab || [];
    const kodeFlags = rabCodeFlags(rabList);
    const rows = rabList.map(function (it, index) {
      const itemTotal = S.itemJumlah(it);
      const used = usage.get(it.id) || { volume: 0, nilai: 0 };
      const usedVol = used.volume;
      const usedNilai = used.nilai;
      totalUsed += usedNilai;
      const sisaNilai = itemTotal - usedNilai;
      const sisaPct = itemTotal > 0 ? (sisaNilai / itemTotal) * 100 : 0;
      const locked = usedVol > 1e-9;
      const ri = S.getRabRealisasi(it, usedVol);
      if (ri.full) totalRealFull += 1;
      return '' +
        '<tr>' +
          '<td>' + rabCodeCellHTML(kodeFlags[index], it.kode) + '</td>' +
          '<td><div class="rab-uraian"><strong>' + esc(it.uraian) + '</strong><small>' + fmtQty(it.volume) + ' ' + esc(it.satuan) + ' × ' + fmtRp(it.hargaSatuan) + '</small></div></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtQty(it.volume) + ' ' + esc(it.satuan) + '</span><span class="cell-sub">' + fmtRp(it.hargaSatuan) + ' / ' + esc(it.satuan) + '</span></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(itemTotal) + '</span><span class="cell-sub">Pagu item RAB</span></td>' +
          '<td>' + rabRealisasiCellHTML(it, ri, { showValue: true, usedNilai: usedNilai }) + '</td>' +
          '<td class="ta-right"><span class="cell-main' + (sisaNilai <= 0 ? ' cell-muted' : '') + '">' + fmtRp(sisaNilai) + '</span><span class="cell-sub ' + (sisaNilai <= 0 ? 'text-habis' : 'text-safe') + '">' + (sisaNilai <= 0 ? 'Habis terpakai' : fmtPct(sisaPct) + ' tersisa') + '</span></td>' +
          '<td class="col-actions">' +
            '<div class="item-actions">' +
              '<button type="button" class="icon-btn icon-btn--sm" data-action="edit-rab" data-kegiatan="' + keg.id + '" data-id="' + it.id + '" aria-label="Edit item RAB ' + esc(it.uraian) + '" title="Edit item RAB">' + icon('edit', 15) + '</button>' +
              '<button type="button" class="icon-btn icon-btn--sm" data-action="delete-rab" data-kegiatan="' + keg.id + '" data-id="' + it.id + '" aria-label="Hapus item RAB ' + esc(it.uraian) + '" title="' + (locked ? 'Tidak dapat dihapus karena sudah terpakai pengajuan aktif' : 'Hapus item RAB') + '" ' + (locked ? 'disabled' : '') + '>' + icon('trash', 15) + '</button>' +
            '</div>' +
          '</td>' +
        '</tr>';
    }).join('');

    const totalRab = (keg.rab || []).reduce(function (sum, it) { return sum + S.itemJumlah(it); }, 0);
    const totalSisa = totalRab - totalUsed;

    return '' +
      '<div class="table-wrap">' +
        '<table class="table table--rab">' +
          '<thead><tr><th>Kode</th><th>Uraian Mata Anggaran</th><th class="ta-right">Volume &amp; Harga</th><th class="ta-right">Jumlah</th><th>Realisasi Item</th><th class="ta-right">Sisa Item</th><th class="col-actions"><span class="sr-only">Aksi</span></th></tr></thead>' +
          '<tbody>' + rows + '</tbody>' +
          '<tfoot><tr><td colspan="3">Total RAB</td><td class="ta-right">' + fmtRp(totalRab) + '</td><td class="ta-right">' + fmtRp(totalUsed) + '<span class="cell-sub">' + totalRealFull + '/' + rabList.length + ' item terealisasi</span></td><td class="ta-right">' + fmtRp(totalSisa) + '</td><td></td></tr></tfoot>' +
        '</table>' +
      '</div>' +
      '<div id="rabPager"></div>';
  }

  function ledgerTableHTML(entries, keg) {
    if (!entries.length) {
      return emptyState('fileText', 'Belum ada pengajuan', 'Pengajuan untuk kegiatan ini belum dicatat. Mulai catat surat pengajuan pertama.', '');
    }
    const pagu = S.num(keg.pagu);
    const rows = entries.map(function (e) {
      const p = e.p;
      const sisaPct = pagu > 0 ? (e.sisa / pagu) * 100 : 0;
      return '' +
        '<tr class="table-row-link' + (e.rejected ? ' row-rejected' : '') + '" data-href="#/pengajuan/' + p.id + '">' +
          '<td><span class="seq-no">' + (e.rejected ? '—' : e.seq) + '</span></td>' +
          '<td>' +
            '<div class="ledger-surat">' +
              '<div class="surat-no"><a href="#/pengajuan/' + p.id + '">' + esc(p.nomorSurat) + '</a></div>' +
              '<span class="surat-perihal">' + esc(p.perihal) + '</span>' +
              '<span class="surat-date">' + fmtDate(p.tanggal) + '</span>' +
            '</div>' +
          '</td>' +
          '<td class="ta-right"><span class="cell-main' + (e.rejected ? ' cell-muted' : '') + '">' + fmtRp(e.previous) + '</span><span class="cell-sub">' + fmtPct(e.prevPct) + ' dari pagu</span></td>' +
          '<td class="ta-right"><span class="cell-main' + (e.rejected ? ' cell-muted' : '') + '">' + fmtRp(e.amount) + '</span>' + (e.rejected ? '<span class="not-counted">Tidak dihitung</span>' : '') + '</td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(e.cumulative) + '</span><span class="cell-sub ' + (e.rejected ? '' : 'cell-sub--green') + '">' + fmtPct(e.pct) + ' dari pagu' + (e.rejected ? ' · tetap' : '') + '</span></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(e.sisa) + '</span><span class="cell-sub">' + fmtPct(sisaPct) + ' tersisa</span></td>' +
          '<td>' + S.statusBadge(p.status) + '</td>' +
          '<td class="col-actions"><span class="row-chevron">' + icon('chevronRight', 17) + '</span></td>' +
        '</tr>';
    }).join('');

    return '' +
      '<div class="table-wrap">' +
        '<table class="table table--ledger">' +
          '<thead><tr><th>No</th><th>Surat Pengajuan</th><th class="ta-right">Pengajuan Sebelumnya</th><th class="ta-right">Nilai Pengajuan</th><th class="ta-right">Realisasi s.d. Pengajuan</th><th class="ta-right">Sisa Anggaran</th><th>Status</th><th class="col-actions"><span class="sr-only">Detail</span></th></tr></thead>' +
          '<tbody>' + rows + '</tbody>' +
        '</table>' +
      '</div>';
  }

  /* ------------------------------------------------------------------------
     Realisasi fisik (penggunaan anggaran fisik / uang di tangan)
     ------------------------------------------------------------------------ */

  function envelopeSourceBadge(r, pengajuanMap) {
    if (!r.pengajuanId) {
      return '<span class="source-badge source-badge--direct">' + icon('coins', 13) + '<span>Langsung · total realisasi</span></span>';
    }
    const p = pengajuanMap[r.pengajuanId] || S.findPengajuan(r.pengajuanId);
    return '<a class="source-badge source-badge--envelope" href="#/pengajuan/' + r.pengajuanId + '" title="Diambil dari amplop pengajuan">' +
      icon('wallet', 13) + '<span>Amplop · ' + esc(p ? p.nomorSurat : 'Pengajuan') + '</span></a>';
  }

  function fisikRiwayatTableHTML(rows, pengajuanMap, options) {
    const opts = options || {};
    if (!rows.length) {
      return '<div class="fisik-empty">' + icon('receipt', 21) + '<div><strong>' + (opts.emptyTitle || 'Belum ada realisasi fisik') + '</strong><span>' + (opts.emptyText || 'Catat penggunaan uang pertama, baik dari amplop pengajuan maupun langsung dari total realisasi.') + '</span></div></div>';
    }
    const body = rows.map(function (r) {
      return '' +
        '<tr>' +
          '<td><span class="cell-main nowrap">' + fmtDate(r.tanggal) + '</span></td>' +
          '<td><div class="fisik-uraian"><strong>' + esc(r.uraian) + '</strong>' + (r.catatan ? '<small>' + esc(r.catatan) + '</small>' : '') + '</div></td>' +
          (opts.hideSource ? '' : '<td>' + envelopeSourceBadge(r, pengajuanMap) + '</td>') +
          '<td class="ta-right"><span class="fisik-amount">− ' + fmtRp(r.jumlah) + '</span></td>' +
          '<td class="col-actions col-actions--wide">' +
            '<div class="item-actions">' +
              '<button type="button" class="icon-btn icon-btn--sm" data-action="edit-realiasi" data-id="' + r.id + '" aria-label="Edit realisasi fisik ' + esc(r.uraian) + '" title="Edit realisasi fisik">' + icon('edit', 15) + '</button>' +
              '<button type="button" class="icon-btn icon-btn--sm" data-action="delete-realiasi" data-id="' + r.id + '" aria-label="Hapus realisasi fisik ' + esc(r.uraian) + '" title="Hapus realisasi fisik">' + icon('trash', 15) + '</button>' +
            '</div>' +
          '</td>' +
        '</tr>';
    }).join('');
    return '' +
      '<div class="table-wrap">' +
        '<table class="table table--fisik' + (opts.hideSource ? ' table--fisik-compact' : '') + '">' +
          '<thead><tr><th>Tanggal</th><th>Uraian Penggunaan</th>' + (opts.hideSource ? '' : '<th>Sumber Dana</th>') + '<th class="ta-right">Jumlah</th><th class="col-actions col-actions--wide"><span class="sr-only">Aksi</span></th></tr></thead>' +
          '<tbody>' + body + '</tbody>' +
          (opts.hideTotal ? '' : '<tfoot><tr><td colspan="' + (opts.hideSource ? 2 : 3) + '">Total Realisasi Fisik</td><td class="ta-right">' + fmtRp(rows.reduce(function (sum, r) { return sum + S.num(r.jumlah); }, 0)) + '</td><td></td></tr></tfoot>') +
        '</table>' +
      '</div>';
  }

  function fisikPanelHTML(keg) {
    const fs = S.getKegiatanFisikStats(keg);
    const pjMap = {};
    (S.db.pengajuan || []).forEach(function (p) { pjMap[p.id] = p; });
    const canOpenForm = fs.danaDicairkan > 0 && fs.saldoKas > 0;

    const envelopeRows = fs.envelopes.map(function (env) {
      const p = env.p;
      const blockedEnvelope = env.sisa <= 0;
      const blockedKas = fs.saldoKas <= 0;
      const disabled = blockedEnvelope || blockedKas;
      const title = blockedEnvelope ? 'Amplop sudah habis terpakai' : (blockedKas ? 'Saldo kas di tangan kegiatan sudah habis' : 'Catat penggunaan dari amplop ini');
      return '' +
        '<tr>' +
          '<td><div class="ledger-surat"><div class="surat-no"><a href="#/pengajuan/' + p.id + '">' + esc(p.nomorSurat) + '</a></div><span class="surat-perihal">' + esc(p.perihal) + '</span><span class="surat-date">' + fmtDate(p.tanggal) + '</span></div></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(env.amount) + '</span></td>' +
          '<td>' +
            '<div class="usage-cell"><div class="usage-top"><strong>' + fmtRp(env.terpakai) + '</strong><small>' + env.records.length + ' transaksi</small></div><div class="progress"><span style="width:' + clamp(env.pct, 0, 100) + '%"></span></div></div>' +
          '</td>' +
          '<td class="ta-right"><span class="cell-main' + (env.sisa <= 0 ? ' cell-muted' : '') + '">' + fmtRp(env.sisa) + '</span><span class="cell-sub ' + (env.sisa <= 0 ? 'text-habis' : 'text-safe') + '">' + (env.sisa <= 0 ? 'Habis terpakai' : fmtPct(100 - env.pct) + ' tersisa') + '</span></td>' +
          '<td class="col-actions col-actions--wide"><button type="button" class="btn btn--soft-green btn--xs" data-action="new-realiasi" data-kegiatan="' + keg.id + '" data-pengajuan="' + p.id + '" ' + (disabled ? 'disabled ' : '') + 'title="' + title + '">' + icon('plus', 13) + ' Gunakan</button></td>' +
        '</tr>';
    }).join('');

    const envelopesBlock = fs.envelopes.length
      ? '<div class="table-wrap"><table class="table table--envelope">' +
          '<thead><tr><th>Surat Pengajuan (Amplop)</th><th class="ta-right">Nilai Dicairkan</th><th>Terpakai (Fisik)</th><th class="ta-right">Sisa Amplop</th><th class="col-actions col-actions--wide"><span class="sr-only">Aksi</span></th></tr></thead>' +
          '<tbody>' + envelopeRows + '</tbody>' +
        '</table></div>'
      : '<div class="fisik-empty">' + icon('wallet', 21) + '<div><strong>Belum ada dana dicairkan</strong><span>Amplop pengajuan tersedia setelah surat pengajuan berstatus Dicairkan.</span></div></div>';

    const riwayatRows = fs.rows.slice().reverse();

    return '' +
      '<div id="realisasi-fisik">' +
        '<div class="accordion-panel__toolbar" style="justify-content:flex-end">' +
          '<button type="button" class="btn btn--primary btn--sm" data-action="new-realiasi" data-kegiatan="' + keg.id + '" ' + (!canOpenForm ? 'disabled ' : '') + 'title="' + (canOpenForm ? 'Catat penggunaan anggaran fisik' : 'Belum ada saldo kas yang dapat digunakan') + '">' + icon('plus', 14) + ' Catat Realisasi Fisik</button>' +
        '</div>' +
        '<div class="fisik-stats">' +
          '<div class="fisik-stat"><span class="fisik-stat__label">Dana Dicairkan</span><strong class="fisik-stat__value">' + fmtRp(fs.danaDicairkan) + '</strong></div>' +
          '<div class="fisik-stat fisik-stat--blue"><span class="fisik-stat__label">Realisasi Fisik</span><strong class="fisik-stat__value">' + fmtRp(fs.totalFisik) + '</strong></div>' +
          '<div class="fisik-stat fisik-stat--highlight"><span class="fisik-stat__label">Saldo Kas di Tangan</span><strong class="fisik-stat__value">' + fmtRp(fs.saldoKas) + '</strong></div>' +
          '<div class="fisik-stat fisik-stat--ochre"><span class="fisik-stat__label">Penggunaan Langsung</span><strong class="fisik-stat__value">' + fmtRp(fs.fisikLangsung) + '</strong></div>' +
        '</div>' +
        '<div class="fisik-block">' +
          '<div class="fisik-block__head"><h3>Amplop Pengajuan</h3><span>' + fs.countEnvelopes + ' surat dicairkan · pilih “Gunakan” untuk mengambil dari amplop</span></div>' +
          envelopesBlock +
        '</div>' +
        '<div class="fisik-block">' +
          '<div class="fisik-block__head"><h3>Riwayat Realisasi Fisik</h3><span>' + fs.countTransaksi + ' transaksi tercatat</span></div>' +
          fisikRiwayatTableHTML(riwayatRows, pjMap) +
        '</div>' +
        '<p class="fisik-note">' + icon('info', 15) + '<span><strong>Saldo kas di tangan</strong> = total dana dicairkan ' + fmtRp(fs.danaDicairkan) + ' − realisasi fisik ' + fmtRp(fs.totalFisik) + ' = <strong>' + fmtRp(fs.saldoKas) + '</strong>. Penggunaan langsung (opsi 2) mengurangi saldo kas tanpa mengubah saldo masing-masing amplop pengajuan.</span></p>' +
      '</div>';
  }

  function renderKegiatanDetail(id) {
    const keg = S.findKegiatan(id);
    if (!keg) {
      return renderNotFound('Kegiatan tidak ditemukan', 'Kegiatan yang Anda cari mungkin sudah dihapus atau tautannya tidak sesuai.', '#/kegiatan', 'Kembali ke daftar kegiatan');
    }
    const stats = S.getKegiatanStats(keg);
    const usage = S.getRabUsage(keg.id);
    const entries = S.buildLedger(keg.id, { includeRejected: true });
    const sisaPct = 100 - stats.pct;
    const belumDirinci = stats.belumDirinci;

    const detailPumkName = userNameById(keg.pumkid);
    const peopleLine = '<div class="keg-hero__people">' +
      '<span>' + icon('users', 13) + ' PJ: <strong>' + esc(keg.penanggungJawab || '—') + '</strong></span>' +
      (detailPumkName ? '<span>' + icon('users', 13) + ' PUMK: <strong>' + esc(detailPumkName) + '</strong></span>' : '') +
    '</div>';
    const hero = '' +
      '<section class="keg-hero">' +
        '<div class="keg-hero__top">' +
          '<div>' +
            '<div class="keg-hero__label">Pagu Anggaran</div>' +
            '<div class="keg-hero__amount num-display">' + fmtRp(keg.pagu) + '</div>' +
            peopleLine +
          '</div>' +
          '<div class="keg-hero__metrics">' +
            '<div><span>Realisasi Pengajuan</span><strong>' + fmtRp(stats.activeTotal) + '</strong></div>' +
            '<div><span>Dana Dicairkan</span><strong>' + fmtRp(stats.dicairkanTotal) + '</strong></div>' +
            '<div><span>Sisa Anggaran</span><strong>' + fmtRp(stats.sisa) + '</strong></div>' +
          '</div>' +
        '</div>' +
        '<div class="keg-hero__progress">' +
          '<div class="progress progress--light"><span style="width:' + clamp(stats.pct, 0, 100) + '%"></span></div>' +
          '<div class="keg-hero__progress-labels">' +
            '<span>' + icon('pieChart', 14) + ' Realisasi <strong>' + fmtPct(stats.pct) + '</strong> · ' + stats.countActive + ' pengajuan aktif</span>' +
            '<span>Total RAB <strong>' + fmtRp(stats.totalRab) + '</strong>' + (belumDirinci > 0.5 ? ' · belum dirinci <strong>' + fmtRp(belumDirinci) + '</strong>' : '') + '</span>' +
          '</div>' +
        '</div>' +
      '</section>';

    const fs = S.getKegiatanFisikStats(keg);
    const rabReal = S.getKegiatanRealisasiStats(keg);

    const rabPanel = '' +
      '<div class="accordion-panel__toolbar">' +
        '<span class="toolbar-hint">Total RAB ' + fmtRp(stats.totalRab) + ' dari pagu ' + fmtRp(keg.pagu) + (belumDirinci > 0.5 ? ' · belum dirinci ' + fmtRp(belumDirinci) : '') + ' · Realisasi item ' + rabReal.full + '/' + rabReal.total + ' terealisasi dari pengajuan aktif.</span>' +
        '<div class="toolbar-actions">' +
          '<button type="button" class="btn btn--primary btn--sm" data-action="import-rab" data-kegiatan="' + keg.id + '">' + icon('upload', 14) + ' Upload File RAB</button>' +
          '<button type="button" class="btn btn--yellow btn--sm" data-action="add-rab" data-kegiatan="' + keg.id + '">' + icon('plus', 14) + ' Tambah Item RAB</button>' +
        '</div>' +
      '</div>' +
      ((keg.rab || []).length
        ? rabRowsHTML(keg, usage)
        : emptyState('layers', 'RAB belum dirinci', 'Unggah file RAB (.xlsx) agar item terisi otomatis, atau tambahkan item satu per satu. RAB dapat dilengkapi kapan saja.', '<div class="empty-actions"><button type="button" class="btn btn--primary btn--sm" data-action="import-rab" data-kegiatan="' + keg.id + '">' + icon('upload', 14) + ' Upload File RAB</button><button type="button" class="btn btn--yellow btn--sm" data-action="add-rab" data-kegiatan="' + keg.id + '">' + icon('plus', 14) + ' Tambah Item RAB</button></div>'));

    const riwayatPanel = entries.length
      ? '<div class="accordion-panel__toolbar">' +
          '<span class="toolbar-hint">Urutan kronologis sesuai tanggal surat dan waktu pencatatan.</span>' +
          '<button type="button" class="btn btn--primary btn--sm" data-action="new-pengajuan" data-kegiatan="' + keg.id + '">' + icon('filePlus', 14) + ' Pengajuan Baru</button>' +
        '</div>' + ledgerTableHTML(entries, keg)
      : emptyState('fileText', 'Belum ada pengajuan', 'Setiap surat pengajuan yang dicatat akan tersusun di sini lengkap dengan posisi anggarannya.', '<button type="button" class="btn btn--primary btn--sm" data-action="new-pengajuan" data-kegiatan="' + keg.id + '">' + icon('filePlus', 14) + ' Catat Pengajuan Pertama</button>');

    const group = 'kegiatan:' + keg.id;
    const accordionItems = [
      accordionItemHTML({
        group: group, id: 'fisik', accent: 'blue', icon: 'wallet', defaultOpen: true,
        title: 'Realisasi Fisik & Saldo Kas',
        subtitle: 'Penggunaan uang fisik dari dana dicairkan.',
        meta: '<span class="soft-chip soft-chip--green">Saldo kas ' + fmtRpCompact(fs.saldoKas) + '</span>',
        panel: fisikPanelHTML(keg)
      }),
      accordionItemHTML({
        group: group, id: 'rab', accent: 'yellow', icon: 'layers',
        title: 'Rencana Anggaran Biaya (RAB)',
        subtitle: stats.rabCount + ' mata anggaran · ' + rabReal.full + '/' + rabReal.total + ' terealisasi · Total RAB ' + fmtRp(stats.totalRab) + (belumDirinci > 0.5 ? ' · belum dirinci ' + fmtRp(belumDirinci) : ''),
        meta: (rabReal.full > 0 ? '<span class="soft-chip soft-chip--green">' + rabReal.full + '/' + rabReal.total + ' terealisasi</span>' : '') + '<span class="soft-chip soft-chip--yellow">' + stats.rabCount + ' item</span>',
        panel: rabPanel
      }),
      accordionItemHTML({
        group: group, id: 'riwayat', accent: 'green', icon: 'history',
        title: 'Riwayat Pengajuan',
        subtitle: stats.countActive + ' pengajuan aktif' + (stats.countRejected ? ' · ' + stats.countRejected + ' ditolak' : '') + ' · diurutkan secara kronologis',
        meta: '<span class="soft-chip">' + stats.countAll + ' pengajuan</span>',
        panel: riwayatPanel
      })
    ];

    return '' +
      pageHead({
        eyebrow: '<a href="#/kegiatan">Kegiatan &amp; RAB</a> <span class="slash">/</span> Detail Kegiatan',
        title: esc(keg.nama),
        subtitle: 'Kode ' + esc(keg.kode) + ' · Penanggung jawab ' + esc(keg.penanggungJawab || '—') + (detailPumkName ? ' · PUMK ' + esc(detailPumkName) : '') + ' · ' + esc(keg.sumberDana || '—'),
        actions: '<a href="#/kegiatan" class="btn btn--ghost btn--back">' + icon('arrowLeft', 15) + ' Kembali</a>' +
                 (canManageKegiatan() ? '<button type="button" class="btn btn--yellow" data-action="edit-kegiatan" data-id="' + keg.id + '">' + icon('edit', 15) + ' Edit Info</button>' : '') +
                 '<button type="button" class="btn btn--primary" data-action="new-pengajuan" data-kegiatan="' + keg.id + '">' + icon('filePlus', 16) + ' Catat Pengajuan</button>'
      }) +
      '<div class="section-stack">' + hero + accordionGroupHTML(group, accordionItems.join('')) + '</div>';
  }

  function bindKegiatanDetail() {
    const container = document.getElementById('rabPager');
    const table = document.querySelector('.table--rab');
    if (!container || !table) return;
    const parts = String(location.hash || '').replace(/^#\/?/, '').split('/');
    const kegId = decodeURIComponent(parts[1] || '');
    if (state.rabKegId !== kegId) {
      state.rabKegId = kegId;
      state.rabPage = 1;
    }
    const rows = table.querySelectorAll('tbody tr');
    if (!rows.length) {
      container.innerHTML = '';
      return;
    }
    S.pager.mount({
      key: 'rab',
      rows: rows,
      container: container,
      unit: 'item RAB',
      page: state.rabPage,
      perPage: state.rabPerPage,
      onChange: function (page, perPage, type) {
        state.rabPage = page;
        state.rabPerPage = perPage;
        if (type === 'page') S.pager.scrollTo(table.closest('.table-wrap'));
      }
    });
  }

  /* ------------------------------------------------------------------------
     Pengajuan
     ------------------------------------------------------------------------ */

  function renderPengajuanList() {
    const all = (S.db.pengajuan || []).slice().sort(S.compareSubmissions).reverse();
    const counts = { all: all.length, diajukan: 0, dicairkan: 0, ditolak: 0 };
    all.forEach(function (p) { if (counts[p.status] != null) counts[p.status] += 1; });

    const entryMap = {};
    (S.db.kegiatan || []).forEach(function (k) {
      S.buildLedger(k.id, { includeRejected: true }).forEach(function (e) { entryMap[e.p.id] = e; });
    });
    const agro = portalAgroSummary();
    const trackMap = agro.tracking || {};
    const access = (S.portal && S.portal.access) || agroAccess(S.currentUser || {});

    const kegOptions = (S.db.kegiatan || []).map(function (k) {
      const selected = state.pengajuanKegiatan === k.id ? ' selected' : '';
      return '<option value="' + k.id + '"' + selected + '>' + esc(k.kode) + ' · ' + esc(k.nama) + '</option>';
    }).join('');

    const tabs = [
      { key: 'all', label: 'Semua' },
      { key: 'diajukan', label: 'Diajukan' },
      { key: 'dicairkan', label: 'Dicairkan' },
      { key: 'ditolak', label: 'Ditolak' }
    ].map(function (t) {
      return '<button type="button" class="status-tab' + (state.pengajuanStatus === t.key ? ' is-active' : '') + '" data-filter-status="' + t.key + '" aria-pressed="' + (state.pengajuanStatus === t.key ? 'true' : 'false') + '">' + t.label + ' <span class="status-tab__count">' + counts[t.key] + '</span></button>';
    }).join('');

    const rows = all.map(function (p) {
      const keg = S.findKegiatan(p.kegiatanId);
      const e = entryMap[p.id];
      if (!keg || !e) return '';
      const pagu = S.num(keg.pagu);
      const sisaPct = pagu > 0 ? (e.sisa / pagu) * 100 : 0;
      const search = [p.nomorSurat, p.perihal, keg.nama, keg.kode, keg.penanggungJawab, S.statusLabel(p.status)].join(' ').toLowerCase();
      const trk = trackMap[p.id] || null;
      let keuCell;
      if (trk) {
        keuCell = '<button type="button" class="keu-link keu-link--btn" data-action="track-pengajuan" data-id="' + p.id + '" title="Lihat status tracking">' + agroStatusChip(trk.status) + '</button>';
      } else if (agro.available && access.canProcess && p.status !== 'ditolak') {
        keuCell = '<button type="button" class="btn btn--yellow btn--xs" data-action="terima-pengajuan" data-id="' + p.id + '">' + icon('inbox', 13) + ' Terima</button>';
      } else {
        keuCell = '<span class="text-muted">Belum</span>';
      }
      return '' +
        '<tr class="table-row-link' + (e.rejected ? ' row-rejected' : '') + '" data-row data-href="#/pengajuan/' + p.id + '" data-search="' + esc(search) + '" data-kegiatan="' + p.kegiatanId + '" data-status="' + p.status + '">' +
          '<td>' +
            '<div class="cell-surat">' +
              '<span class="seq-no">' + (e.rejected ? '—' : String(e.seq).padStart(2, '0')) + '</span>' +
              '<div class="cell-surat__body">' +
                '<a class="cell-surat__no" href="#/pengajuan/' + p.id + '">' + esc(p.nomorSurat) + '</a>' +
                '<span class="cell-surat__perihal" title="' + esc(p.perihal) + '">' + esc(p.perihal) + '</span>' +
                '<span class="cell-surat__date">' + fmtDate(p.tanggal) + '</span>' +
              '</div>' +
            '</div>' +
          '</td>' +
          '<td><div class="cell-keg"><span class="code-chip">' + esc(keg.kode) + '</span><span class="cell-keg__name" title="' + esc(keg.nama) + '">' + esc(keg.nama) + '</span></div></td>' +
          '<td class="ta-right">' +
            '<span class="cell-main' + (e.rejected ? ' cell-muted' : '') + '">' + fmtRp(e.amount) + '</span>' +
            (e.rejected ? '<span class="not-counted">Tidak dihitung</span>' : '') +
            '<span class="cell-sub">Sebelumnya ' + fmtRp(e.previous) + '</span>' +
            '<span class="cell-sub">' + fmtPct(e.prevPct) + ' dari pagu</span>' +
          '</td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(e.cumulative) + '</span><span class="cell-sub ' + (e.rejected ? '' : 'cell-sub--green') + '">' + fmtPct(e.pct) + ' dari pagu</span></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(e.sisa) + '</span><span class="cell-sub">' + fmtPct(sisaPct) + ' tersisa</span></td>' +
          '<td><div class="status-stack">' + S.statusBadge(p.status) + '<div class="keu-inline">' + keuCell + '</div></div></td>' +
        '</tr>';
    }).join('');

    const table = all.length
      ? '<div class="table-wrap queue-table-wrap">' +
          '<table class="table table--queue">' +
            '<thead><tr><th>Surat Pengajuan</th><th>Kegiatan</th><th class="ta-right">Nilai Pengajuan</th><th class="ta-right">Realisasi s.d. Pengajuan</th><th class="ta-right">Sisa Setelah</th><th>Status</th></tr></thead>' +
            '<tbody id="pengajuanTableBody">' + rows + '</tbody>' +
          '</table>' +
          '<div id="pengajuanEmpty" hidden>' + emptyState('search', 'Pengajuan tidak ditemukan', 'Coba ubah kata kunci, kegiatan, atau status yang dipilih.', '<button type="button" class="btn btn--secondary btn--sm" id="btnResetPengajuanFilter">' + icon('rotateCcw', 14) + ' Reset Filter</button>') + '</div>' +
        '</div>' +
        '<div id="pengajuanPager"></div>'
      : emptyState('fileText', 'Belum ada pengajuan', 'Catat surat pengajuan pertama Anda. Nilai, realisasi, dan sisa anggaran akan dihitung otomatis.', '<button type="button" class="btn btn--primary btn--sm" data-action="new-pengajuan">' + icon('filePlus', 14) + ' Catat Pengajuan</button>');

    const toolbar = all.length ? '' +
      '<div class="queue-toolbar no-print">' +
        '<div class="queue-filters">' +
          '<div class="search-box">' + icon('search', 16) + '<input type="search" class="input" id="pengajuanSearch" placeholder="Cari surat atau perihal..." aria-label="Cari pengajuan" value="' + esc(state.pengajuanSearch) + '" autocomplete="off"></div>' +
          '<div class="select-wrap queue-filter-select"><select class="input" id="pengajuanKegiatan" aria-label="Filter kegiatan"><option value="all">Semua Kegiatan</option>' + kegOptions + '</select></div>' +
          '<div class="status-tabs" role="group" aria-label="Filter status pengajuan">' + tabs + '</div>' +
        '</div>' +
        '<span class="queue-count" id="pengajuanCount">Menampilkan ' + all.length + ' dari ' + all.length + ' pengajuan</span>' +
      '</div>' : '';

    return '' +
      pageHead({
        eyebrow: 'Kelola Keuangan',
        title: 'Pengajuan Anggaran',
        subtitle: 'Catat surat pengajuan, terima di keuangan, dan pantau status pencairannya.',
        actions: '<button type="button" class="btn btn--primary" data-action="new-pengajuan">' + icon('filePlus', 16) + ' Buat Pengajuan</button>'
      }) +
      '<section class="card queue-card">' + toolbar + table + '</section>';
  }

  function applyPengajuanFilters() {
    const tbody = document.getElementById('pengajuanTableBody');
    if (!tbody) return;
    const q = String(state.pengajuanSearch || '').trim().toLowerCase();
    const kegId = state.pengajuanKegiatan || 'all';
    const status = state.pengajuanStatus || 'all';
    const rows = Array.prototype.slice.call(tbody.querySelectorAll('tr[data-row]'));
    const matched = rows.filter(function (tr) {
      return (kegId === 'all' || tr.dataset.kegiatan === kegId) &&
        (status === 'all' || tr.dataset.status === status) &&
        (!q || (tr.dataset.search || '').indexOf(q) !== -1);
    });
    const perPage = state.pengajuanPerPage || 10;
    const info = S.pager.slice(matched.length, state.pengajuanPage, perPage);
    state.pengajuanPage = info.page;
    const first = info.start - 1;
    const last = info.end;
    rows.forEach(function (tr) { tr.hidden = true; tr.classList.remove('pg-hidden'); });
    matched.forEach(function (tr, i) {
      tr.hidden = false;
      tr.classList.toggle('pg-hidden', i < first || i >= last);
    });
    const empty = document.getElementById('pengajuanEmpty');
    if (empty) empty.hidden = matched.length !== 0;
    const count = document.getElementById('pengajuanCount');
    if (count) count.textContent = matched.length === rows.length
      ? rows.length + ' pengajuan'
      : matched.length + ' dari ' + rows.length + ' pengajuan';
    const pagerEl = document.getElementById('pengajuanPager');
    if (pagerEl) {
      pagerEl.innerHTML = S.pager.html({ key: 'pengajuan', page: info.page, perPage: info.perPage, total: matched.length, unit: 'pengajuan' });
      S.pager.bind(pagerEl, {
        onPage: function (n) {
          state.pengajuanPage = n;
          applyPengajuanFilters();
          S.pager.scrollTo(document.querySelector('.queue-table-wrap'));
        },
        onSize: function (n) {
          state.pengajuanPerPage = n;
          state.pengajuanPage = 1;
          applyPengajuanFilters();
        }
      });
    }
    S.pager.register({
      key: 'pengajuan',
      isConnected: function () { return !!document.getElementById('pengajuanTableBody'); },
      showAll: function () {
        const body = document.getElementById('pengajuanTableBody');
        if (body) body.querySelectorAll('tr.pg-hidden').forEach(function (tr) { tr.classList.remove('pg-hidden'); });
      },
      reapply: function () { applyPengajuanFilters(); }
    });
    const tabs = document.querySelectorAll('[data-filter-status]');
    tabs.forEach(function (btn) {
      const active = btn.dataset.filterStatus === status;
      btn.classList.toggle('is-active', active);
      btn.setAttribute('aria-pressed', active ? 'true' : 'false');
    });
  }

  function bindPengajuanList() {
    applyPengajuanFilters();
    const search = document.getElementById('pengajuanSearch');
    if (search) {
      search.addEventListener('input', function (e) {
        state.pengajuanSearch = e.target.value;
        state.pengajuanPage = 1;
        applyPengajuanFilters();
      });
    }
    const kegSelect = document.getElementById('pengajuanKegiatan');
    if (kegSelect) {
      kegSelect.addEventListener('change', function (e) {
        state.pengajuanKegiatan = e.target.value;
        state.pengajuanPage = 1;
        applyPengajuanFilters();
      });
    }
    const tabs = document.querySelectorAll('[data-filter-status]');
    tabs.forEach(function (btn) {
      btn.addEventListener('click', function () {
        state.pengajuanStatus = btn.dataset.filterStatus;
        state.pengajuanPage = 1;
        applyPengajuanFilters();
      });
    });
    const reset = document.getElementById('btnResetPengajuanFilter');
    if (reset) {
      reset.addEventListener('click', function () {
        state.pengajuanSearch = '';
        state.pengajuanKegiatan = 'all';
        state.pengajuanStatus = 'all';
        state.pengajuanPage = 1;
        if (search) search.value = '';
        if (kegSelect) kegSelect.value = 'all';
        applyPengajuanFilters();
      });
    }
  }

  function renderPengajuanDetail(id) {
    const p = S.findPengajuan(id);
    if (!p) {
      return renderNotFound('Pengajuan tidak ditemukan', 'Surat pengajuan yang Anda cari mungkin sudah dihapus atau tautannya tidak sesuai.', '#/pengajuan', 'Kembali ke daftar pengajuan');
    }
    const keg = S.findKegiatan(p.kegiatanId);
    if (!keg) {
      return renderNotFound('Kegiatan tidak ditemukan', 'Pengajuan ini merujuk pada kegiatan yang sudah tidak tersedia.', '#/pengajuan', 'Kembali ke daftar pengajuan');
    }
    const entries = S.buildLedger(keg.id, { includeRejected: true });
    const entry = entries.find(function (e) { return e.p.id === p.id; });
    if (!entry) {
      return renderNotFound('Pengajuan tidak ditemukan', 'Data pengajuan tidak dapat dihitung.', '#/pengajuan', 'Kembali ke daftar pengajuan');
    }
    const pagu = S.num(keg.pagu);
    const porsi = pagu > 0 ? (entry.amount / pagu) * 100 : 0;
    const active = !entry.rejected;
    const sisaPct = pagu > 0 ? (entry.sisa / pagu) * 100 : 0;

    const headerActions = '' +
      '<a href="#/pengajuan" class="btn btn--ghost btn--back">' + icon('arrowLeft', 15) + ' Kembali</a>' +
      (active ? '<button type="button" class="btn btn--yellow" data-action="edit-pengajuan" data-id="' + p.id + '">' + icon('edit', 15) + ' Edit Pengajuan</button>' : '');

    const letterCard = '' +
      '<article class="card letter-card">' +
        '<div class="letter-card__top">' +
          '<div class="letter-card__doc">' +
            '<div class="letter-card__badges">' + S.statusBadge(p.status) + '<span class="soft-chip">' + icon('calendar', 13) + ' ' + fmtDateFull(p.tanggal) + '</span></div>' +
            '<div class="letter-card__number">NOMOR SURAT · ' + esc(p.nomorSurat) + '</div>' +
            '<h2 class="letter-card__perihal">' + esc(p.perihal) + '</h2>' +
            '<a class="letter-card__keg" href="#/kegiatan/' + keg.id + '"><span class="code-chip">' + esc(keg.kode) + '</span><span>' + esc(keg.nama) + '</span>' + icon('arrowUpRight', 14) + '</a>' +
            (p.filePengajuanUrl ? '<a class="btn btn--ghost btn--sm letter-card__file" href="' + esc(p.filePengajuanUrl) + '" target="_blank" rel="noopener">' + icon('fileText', 14) + ' Surat Pengajuan</a>' : '') +
          '</div>' +
          '<div class="letter-card__amount">' +
            '<span>Nilai Pengajuan</span>' +
            '<strong class="num-display">' + fmtRp(entry.amount) + '</strong>' +
            (entry.rejected ? '<small class="text-danger">Tidak dihitung ke saldo</small>' : '<small>' + fmtPct(porsi) + ' dari pagu kegiatan</small>') +
          '</div>' +
        '</div>' +
        (p.catatan ? '<div class="letter-card__note">' + icon('info', 15) + '<span>' + esc(p.catatan) + '</span></div>' : '') +
      '</article>';

    return renderPengajuanDetailFinal(p, keg, entry, porsi, active, sisaPct, headerActions, letterCard);
  }

  /* ------------------------------------------------------------------------
     Fungsi render detail pengajuan (dipisah agar mudah dibaca)
     ------------------------------------------------------------------------ */

  function renderPengajuanDetailFinal(p, keg, entry, porsi, active, sisaPct, headerActions, letterCard) {
    const pagu = S.num(keg.pagu);
    const envInfo = S.getEnvelopeInfo(p) || { amount: entry.amount, terpakai: 0, sisa: entry.amount, pct: 0, records: [], count: 0 };
    const fsKeg = S.getKegiatanFisikStats(keg);
    const pjMap = {};
    (S.db.pengajuan || []).forEach(function (x) { pjMap[x.id] = x; });
    const barPrev = clamp(entry.prevPct, 0, 100);
    const barCur = active ? clamp(porsi, 0, 100 - barPrev) : 0;
    const barRem = Math.max(0, 100 - barPrev - barCur);

    const itemRowsData = (p.items || []).map(function (it) {
      const rab = (keg.rab || []).find(function (r) { return r.id === it.rabItemId; });
      return { it: it, rab: rab, kode: it.kode || (rab ? rab.kode : '') };
    });
    const itemKodeFlags = rabCodeFlags(itemRowsData);
    const itemsRows = itemRowsData.map(function (rowData, index) {
      const it = rowData.it;
      const rab = rowData.rab;
      const kode = rowData.kode;
      const uraian = it.uraian || (rab ? rab.uraian : 'Item RAB');
      const satuan = it.satuan || (rab ? rab.satuan : '');
      const harga = it.hargaSatuan != null ? S.num(it.hargaSatuan) : (rab ? S.num(rab.hargaSatuan) : 0);
      const subtotal = it.subtotal != null ? S.num(it.subtotal) : Math.round(S.num(it.volume) * harga);
      return '' +
        '<tr>' +
          '<td><div class="item-rab-cell' + (itemKodeFlags[index] ? '' : ' item-rab-cell--no-code') + '">' + rabCodeCellHTML(itemKodeFlags[index], kode) + '<div><strong>' + esc(uraian) + '</strong><small>' + (rab ? 'Mata anggaran RAB aktif' : 'Item RAB sudah tidak tersedia') + '</small></div></div></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtQty(it.volume) + ' ' + esc(satuan) + '</span></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(harga) + '</span></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(subtotal) + '</span></td>' +
        '</tr>';
    }).join('');

    const posPanel = '' +
      (entry.rejected
        ? '<div class="callout callout--danger" style="margin-bottom:14px">' + icon('ban', 17) + '<div><strong>Pengajuan ini ditolak.</strong> Nilainya tidak dihitung dalam realisasi maupun sisa anggaran. Angka di bawah menunjukkan posisi anggaran pada saat surat ini dicatat.</div></div>'
        : '') +
      '<div class="position-grid">' +
        '<div class="pos-tile">' +
          '<div class="pos-tile__label">Pengajuan Sebelumnya</div>' +
          '<div class="pos-tile__value">' + fmtRp(entry.previous) + '</div>' +
          '<div class="pos-tile__sub">Realisasi sebelumnya <strong>' + fmtPct(entry.prevPct) + '</strong> dari pagu</div>' +
        '</div>' +
        '<div class="pos-tile' + (entry.rejected ? ' pos-tile--muted' : '') + '">' +
          '<div class="pos-tile__label">Nilai Pengajuan Ini</div>' +
          '<div class="pos-tile__value">' + fmtRp(entry.amount) + '</div>' +
          '<div class="pos-tile__sub">' + (entry.rejected ? '<strong>Tidak dihitung</strong> ke saldo' : 'Porsi <strong>' + fmtPct(porsi) + '</strong> dari pagu') + '</div>' +
        '</div>' +
        '<div class="pos-tile pos-tile--green">' +
          '<div class="pos-tile__label">Realisasi s.d. Pengajuan</div>' +
          '<div class="pos-tile__value">' + fmtRp(entry.cumulative) + '</div>' +
          '<div class="pos-tile__sub"><strong>' + fmtPct(entry.pct) + '</strong> dari pagu' + (entry.rejected ? ' · tidak berubah' : '') + '</div>' +
        '</div>' +
        '<div class="pos-tile">' +
          '<div class="pos-tile__label">Sisa Anggaran</div>' +
          '<div class="pos-tile__value">' + fmtRp(entry.sisa) + '</div>' +
          '<div class="pos-tile__sub"><strong>' + fmtPct(sisaPct) + '</strong> belum diajukan</div>' +
        '</div>' +
      '</div>' +
      '<div class="seg-bar" role="img" aria-label="Komposisi pagu: sebelumnya ' + fmtPct(entry.prevPct) + ', pengajuan ini ' + fmtPct(active ? porsi : 0) + ', sisa ' + fmtPct(sisaPct) + '">' +
        '<span class="seg-bar__prev" style="width:' + barPrev + '%"></span>' +
        (barCur > 0 ? '<span class="seg-bar__cur" style="width:' + barCur + '%"></span>' : '') +
        '<span class="seg-bar__rem" style="width:' + barRem + '%"></span>' +
      '</div>' +
      '<div class="seg-legend">' +
        '<span><i style="background:var(--green-700)"></i>Sebelumnya <strong>' + fmtRpCompact(entry.previous) + '</strong> (' + fmtPct(entry.prevPct) + ')</span>' +
        (active ? '<span><i style="background:var(--yellow-600)"></i>Pengajuan ini <strong>' + fmtRpCompact(entry.amount) + '</strong> (' + fmtPct(porsi) + ')</span>' : '') +
        '<span><i style="background:#d9c8b3"></i>Sisa <strong>' + fmtRpCompact(entry.sisa) + '</strong> (' + fmtPct(sisaPct) + ')</span>' +
      '</div>' +
      '<p class="formula-note">Sisa Anggaran = Pagu Kegiatan <strong>' + fmtRp(keg.pagu) + '</strong> − Realisasi s.d. pengajuan <strong>' + fmtRp(entry.cumulative) + '</strong> = <strong>' + fmtRp(entry.sisa) + '</strong>' + (entry.rejected ? ' (realisasi tidak bertambah karena pengajuan ditolak).' : '.') + '</p>';

    const itemsPanel = '' +
      '<div class="table-wrap"><table class="table table--items table--detail-items">' +
        '<thead><tr><th>Mata Anggaran RAB</th><th class="ta-right">Volume</th><th class="ta-right">Harga Satuan</th><th class="ta-right">Subtotal</th></tr></thead>' +
        '<tbody>' + itemsRows + '</tbody>' +
        '<tfoot><tr><td colspan="3">Total Nilai Pengajuan</td><td class="ta-right">' + fmtRp(entry.amount) + '</td></tr></tfoot>' +
      '</table></div>';

    /* Amplop pengajuan: uang tunai dari surat yang sudah dicairkan */
    let envelopePanel = '';
    let envelopeMeta = '';
    let envAccent = 'blue';
    let envRecordsPanel = '';
    let hasEnvRecords = false;

    if (p.status === 'dicairkan') {
      envAccent = 'yellow';
      const canUse = envInfo.sisa > 0 && fsKeg.saldoKas > 0;
      const envelopeTitle = envInfo.sisa <= 0 ? 'Amplop sudah habis terpakai' : (fsKeg.saldoKas <= 0 ? 'Saldo kas di tangan kegiatan sudah habis' : 'Catat penggunaan dari amplop ini');
      envelopeMeta = '<span class="soft-chip soft-chip--green">Sisa ' + fmtRpCompact(envInfo.sisa) + '</span>';
      envelopePanel = '' +
        '<div class="envelope-metrics">' +
          '<div><span>Nilai Dicairkan</span><strong>' + fmtRp(envInfo.amount) + '</strong></div>' +
          '<div><span>Terpakai Fisik</span><strong>' + fmtRp(envInfo.terpakai) + '</strong></div>' +
        '</div>' +
        '<div class="envelope-balance' + (envInfo.sisa <= 0 ? ' is-empty' : '') + '">' +
          '<div class="envelope-balance__row"><span>Sisa Amplop</span><small>' + fmtPct(envInfo.pct) + ' terpakai</small></div>' +
          '<strong>' + fmtRp(envInfo.sisa) + '</strong>' +
          '<div class="progress"><span style="width:' + clamp(envInfo.pct, 0, 100) + '%"></span></div>' +
          '<small>' + (envInfo.sisa <= 0 ? 'Seluruh dana amplop sudah digunakan.' : fmtPct(100 - envInfo.pct) + ' dari nilai amplop masih tersisa.') + '</small>' +
        '</div>' +
        '<button type="button" class="btn btn--primary btn--block" data-action="new-realiasi" data-kegiatan="' + keg.id + '" data-pengajuan="' + p.id + '" ' + (!canUse ? 'disabled ' : '') + 'title="' + envelopeTitle + '">' + icon('plus', 16) + ' Catat Penggunaan dari Amplop</button>' +
        '<p class="envelope-footnote">Saldo kas di tangan seluruh kegiatan: <strong>' + fmtRp(fsKeg.saldoKas) + '</strong></p>';

      if (envInfo.records.length) {
        hasEnvRecords = true;
        const envRows = envInfo.records.slice().reverse();
        envRecordsPanel = '' +
          '<div class="accordion-panel__toolbar">' +
            '<span class="toolbar-hint">Total ' + fmtRp(envInfo.terpakai) + ' diambil dari amplop surat ini.</span>' +
            '<button type="button" class="btn btn--yellow btn--sm no-print" data-action="new-realiasi" data-kegiatan="' + keg.id + '" data-pengajuan="' + p.id + '" ' + (!canUse ? 'disabled ' : '') + '>' + icon('plus', 14) + ' Tambah Penggunaan</button>' +
          '</div>' +
          fisikRiwayatTableHTML(envRows, pjMap, { hideSource: true });
      }
    } else {
      envelopePanel = '<div class="callout callout--blue">' + icon('info', 16) + '<div>Amplop fisik tersedia setelah status pengajuan <strong>Dicairkan</strong>. Saat ini belum ada dana yang dapat diambil dari surat ini.</div></div>';
    }

    const workflowButtons = [];
    if (p.status === 'diajukan') {
      workflowButtons.push('<button type="button" class="btn btn--primary btn--block" data-action="set-status" data-id="' + p.id + '" data-status="dicairkan">' + icon('checkCircle', 16) + ' Tandai Dicairkan</button>');
      workflowButtons.push('<button type="button" class="btn btn--outline-danger btn--block" data-action="set-status" data-id="' + p.id + '" data-status="ditolak">' + icon('ban', 16) + ' Tolak Pengajuan</button>');
    } else if (p.status === 'dicairkan') {
      workflowButtons.push('<button type="button" class="btn btn--secondary btn--block" data-action="set-status" data-id="' + p.id + '" data-status="diajukan">' + icon('rotateCcw', 16) + ' Batalkan Pencairan</button>');
    } else if (p.status === 'ditolak') {
      workflowButtons.push('<button type="button" class="btn btn--primary btn--block" data-action="set-status" data-id="' + p.id + '" data-status="diajukan">' + icon('rotateCcw', 16) + ' Aktifkan Kembali</button>');
    }

    const actionNote = p.status === 'diajukan'
      ? 'Pengajuan masih dalam proses. Anda dapat menandainya sudah dicairkan atau menolaknya.'
      : p.status === 'dicairkan'
        ? (envInfo.terpakai > 0
          ? 'Amplop surat ini sudah terpakai. Batalkan pencairan hanya dapat dilakukan setelah realisasi fisik dari amplop ini dihapus atau dipindahkan.'
          : 'Dana sudah dicairkan. Batalkan pencairan hanya untuk koreksi status; nilai tetap dihitung dalam realisasi pengajuan.')
        : 'Pengajuan ditolak tidak dihitung dalam saldo. Aktifkan kembali bila anggaran dan sisa RAB masih mencukupi.';

    const actionPanel = '' +
      '<div class="action-list">' + workflowButtons.join('') + '</div>' +
      '<p class="action-note">' + actionNote + '</p>' +
      '<div class="action-divider"></div>' +
      '<div class="action-list"><button type="button" class="btn btn--ghost-danger btn--block" data-action="delete-pengajuan" data-id="' + p.id + '">' + icon('trash', 16) + ' Hapus Pengajuan</button></div>';

    const riwayat = Array.isArray(p.riwayat) && p.riwayat.length
      ? p.riwayat.slice().reverse()
      : [{ status: p.status, at: p.updatedAt || p.createdAt, note: S.STATUS_NOTE[p.status] || '' }];

    const historyPanel = '' +
      '<div class="timeline">' + riwayat.map(function (ev) {
        return '' +
          '<div class="timeline__item">' +
            '<span class="timeline__dot timeline__dot--' + ev.status + '"></span>' +
            '<div class="timeline__body">' +
              '<span class="timeline__title">' + S.statusLabel(ev.status) + '</span>' +
              '<span class="timeline__time">' + S.fmtDateTime(ev.at) + '</span>' +
              (ev.note ? '<span class="timeline__note">' + esc(ev.note) + '</span>' : '') +
            '</div>' +
          '</div>';
      }).join('') + '</div>';

    const mainGroup = 'pengajuan-main:' + p.id;
    const mainItems = [
      accordionItemHTML({
        group: mainGroup, id: 'posisi', accent: 'blue', icon: 'pieChart', defaultOpen: true,
        title: 'Posisi Anggaran pada Pengajuan Ini',
        subtitle: 'Dihitung berurutan sesuai tanggal surat dan waktu pencatatan.',
        meta: '<span class="soft-chip soft-chip--blue">Realisasi ' + fmtPct(entry.pct) + '</span>',
        panel: posPanel
      }),
      accordionItemHTML({
        group: mainGroup, id: 'rincian', accent: 'yellow', icon: 'layers',
        title: 'Rincian Item Pengajuan',
        subtitle: (p.items || []).length + ' item dari RAB awal · nilai dihitung dari volume × harga satuan saat pengajuan dicatat',
        meta: '<span class="soft-chip soft-chip--yellow">' + (p.items || []).length + ' item</span>',
        panel: itemsPanel
      })
    ];
    if (hasEnvRecords) {
      mainItems.push(accordionItemHTML({
        group: mainGroup, id: 'fisik-amplop', accent: 'green', icon: 'wallet',
        title: 'Realisasi Fisik dari Amplop Ini',
        subtitle: envInfo.count + ' transaksi · total ' + fmtRp(envInfo.terpakai) + ' diambil dari amplop surat ini',
        meta: '<span class="soft-chip soft-chip--green">Terpakai ' + fmtRpCompact(envInfo.terpakai) + '</span>',
        panel: envRecordsPanel
      }));
    }

    const sideGroup = 'pengajuan-side:' + p.id;

    // Integrasi Kelola Pengajuan (AgroTrace): status surat / penerimaan di keuangan.
    const agro = portalAgroSummary();
    const access = (S.portal && S.portal.access) || agroAccess(S.currentUser || {});
    const track = (agro.available && agro.tracking) ? agro.tracking[p.id] : null;
    let trackPanel = '';
    let trackMeta = '';
    if (track) {
      trackMeta = agroStatusChip(track.status);
      trackPanel = '' +
        '<div class="tracking-box">' +
          '<div class="tracking-box__row"><span>Status</span>' + agroStatusChip(track.status) + '</div>' +
          '<div class="tracking-box__row"><span>LPJ</span><strong>' + esc(track.lpj || 'Belum Terlapor') + '</strong></div>' +
          (track.tglcair && track.tglcair !== 'Belum Cair' ? '<div class="tracking-box__row"><span>Tanggal cair</span><strong>' + esc(track.tglcair) + '</strong></div>' : '') +
          (p.status === 'diajukan' && track.status !== 'Selesai' ? '<p>Otomatis ditandai Dicairkan saat status Selesai.</p>' : '') +
          '<button type="button" class="btn btn--primary btn--block" data-action="track-pengajuan" data-id="' + p.id + '">' + icon('eye', 16) + ' Tracking</button>' +
        '</div>';
    } else if (!agro.available) {
      trackPanel = '<div class="callout callout--ochre">' + icon('info', 16) + '<div>' + esc(agro.message || 'Modul Kelola Pengajuan belum dapat diakses.') + '</div></div>';
    } else if (access.canProcess && p.status !== 'ditolak') {
      trackMeta = '<span class="soft-chip soft-chip--yellow">Belum diterima</span>';
      trackPanel = '' +
        '<div class="tracking-box tracking-box--empty">' +
          '<p>Belum diterima di keuangan. Pilih PJ dan PUMK untuk menerimanya.</p>' +
          '<form id="terimaFormInline" class="tracking-form" data-id="' + p.id + '">' +
            '<div id="terimaInlineErrors" class="form-errors" hidden style="margin-bottom:10px"></div>' +
            terimaFormHTML(keg, 'dtl', p.jenis) +
            '<button type="submit" class="btn btn--primary btn--block">' + icon('inbox', 16) + ' Terima ke Keuangan</button>' +
          '</form>' +
        '</div>';
    } else {
      trackPanel = '<div class="tracking-box tracking-box--empty"><p>Belum diterima di keuangan.</p></div>';
    }

    const sideItems = [
      accordionItemHTML({
        group: sideGroup, id: 'pelacakan', accent: 'blue', icon: 'send', defaultOpen: false,
        title: 'Pelacakan di Keuangan',
        subtitle: track ? 'Status surat di AgroTrace' : 'Status penerimaan di keuangan',
        meta: trackMeta,
        panel: trackPanel
      }),
      accordionItemHTML({
        group: sideGroup, id: 'envelope', accent: envAccent, icon: 'wallet', defaultOpen: true,
        title: 'Amplop Pengajuan',
        subtitle: p.status === 'dicairkan' ? 'Uang tunai dari surat ini yang Anda pegang.' : 'Ketersediaan amplop fisik surat ini.',
        meta: envelopeMeta,
        panel: envelopePanel
      }),
      accordionItemHTML({
        group: sideGroup, id: 'tindakan', accent: 'green', icon: 'checkCircle',
        title: 'Tindakan',
        subtitle: 'Status: ' + S.statusLabel(p.status) + ' · kelola status surat pengajuan ini',
        panel: actionPanel
      }),
      accordionItemHTML({
        group: sideGroup, id: 'riwayat', accent: 'blue', icon: 'history',
        title: 'Riwayat Proses',
        subtitle: 'Jejak pencatatan dan perubahan status',
        meta: '<span class="soft-chip">' + riwayat.length + ' catatan</span>',
        panel: historyPanel
      })
    ];

    return '' +
      pageHead({
        eyebrow: '<a href="#/pengajuan">Pengajuan</a> <span class="slash">/</span> Detail Surat',
        title: 'Detail Pengajuan',
        subtitle: 'Rincian item, riwayat, dan posisi anggaran.',
        actions: headerActions
      }) +
      '<div class="detail-grid">' +
        '<div class="detail-main">' + letterCard + accordionGroupHTML(mainGroup, mainItems.join('')) + '</div>' +
        '<aside class="detail-side">' + accordionGroupHTML(sideGroup, sideItems.join(''), 'accordion--side') + '</aside>' +
      '</div>';
  }

  /* ------------------------------------------------------------------------
     Rekap & laporan
     ------------------------------------------------------------------------ */

  function selectedKegiatan() {
    if (state.rekapKegiatan && state.rekapKegiatan !== 'all') {
      const k = S.findKegiatan(state.rekapKegiatan);
      if (k) return [k];
      state.rekapKegiatan = 'all';
    }
    return S.db.kegiatan || [];
  }

  function rekapSummaryStats(kegs) {
    if (kegs.length === 1 && state.rekapKegiatan !== 'all') {
      const st = S.getKegiatanStats(kegs[0]);
      return {
        pagu: st.pagu, activeTotal: st.activeTotal, dicairkanTotal: st.dicairkanTotal, pendingTotal: st.pendingTotal, sisa: st.sisa,
        pct: st.pct, dicairkanPct: st.dicairkanPct, pendingPct: st.pendingPct, sisaPct: st.sisaPct,
        countKegiatan: 1, countItems: st.rabCount, countActive: st.countActive, countPending: st.countPending, countDicairkan: st.countDicairkan, countRejected: st.countRejected
      };
    }
    return S.getOverallStats();
  }

  function renderRekap() {
    const kegs = selectedKegiatan();
    const stats = rekapSummaryStats(kegs);
    const isAll = state.rekapKegiatan === 'all';
    const options = '<option value="all"' + (isAll ? ' selected' : '') + '>Semua Kegiatan (' + (S.db.kegiatan || []).length + ')</option>' +
      (S.db.kegiatan || []).map(function (k) {
        return '<option value="' + k.id + '"' + (state.rekapKegiatan === k.id ? ' selected' : '') + '>' + esc(k.kode) + ' · ' + esc(k.nama) + '</option>';
      }).join('');

    const summaryCards = '' +
      '<section class="rekap-summary" aria-label="Ringkasan rekap">' +
        '<article class="rstat rstat--hero">' +
          '<div class="rstat__head"><span>Total Pagu</span><span class="rstat__icon">' + icon('landmark', 15) + '</span></div>' +
          '<div class="rstat__value">' + fmtRp(stats.pagu) + '</div>' +
          '<div class="rstat__sub">' + (isAll ? '<strong>' + stats.countKegiatanAnggaran + ' kegiatan beranggaran</strong> · ' + stats.countItems + ' item RAB' : '<strong>' + esc(kegs[0] ? kegs[0].kode : '—') + '</strong> · ' + stats.countItems + ' item RAB') + '</div>' +
        '</article>' +
        '<article class="rstat rstat--blue">' +
          '<div class="rstat__head"><span>Realisasi Pengajuan</span><span class="rstat__icon">' + icon('pieChart', 15) + '</span></div>' +
          '<div class="rstat__value">' + fmtRp(stats.activeTotal) + '</div>' +
          '<div class="rstat__sub"><strong>' + fmtPct(stats.pct) + '</strong> dari pagu · ' + stats.countActive + ' pengajuan aktif</div>' +
        '</article>' +
        '<article class="rstat rstat--green">' +
          '<div class="rstat__head"><span>Dana Dicairkan</span><span class="rstat__icon">' + icon('banknote', 15) + '</span></div>' +
          '<div class="rstat__value">' + fmtRp(stats.dicairkanTotal) + '</div>' +
          '<div class="rstat__sub"><strong>' + fmtPct(stats.dicairkanPct) + '</strong> dari pagu · ' + stats.countDicairkan + ' pengajuan cair</div>' +
        '</article>' +
        '<article class="rstat rstat--yellow">' +
          '<div class="rstat__head"><span>Sisa Anggaran</span><span class="rstat__icon">' + icon('wallet', 15) + '</span></div>' +
          '<div class="rstat__value">' + fmtRp(stats.sisa) + '</div>' +
          '<div class="rstat__sub"><strong>' + fmtPct(stats.sisaPct) + '</strong> dari pagu belum diajukan</div>' +
        '</article>' +
      '</section>';

    const filterBar = '' +
      '<div class="rekap-filter no-print">' +
        '<div class="rekap-filter__group">' +
          '<label for="rekapKegiatanSelect">' + icon('filter', 14) + ' Tampilkan data</label>' +
          '<div class="select-wrap"><select class="input" id="rekapKegiatanSelect">' + options + '</select></div>' +
        '</div>' +
        '<span class="rekap-filter__note">' + icon('info', 14) + ' Rekap dihitung otomatis dan mengikuti data pengajuan terkini.</span>' +
      '</div>';

    /* Ringkasan per kegiatan */
    let summaryRows = '';
    if (kegs.length) {
      let tPagu = 0, tActive = 0, tCair = 0, tSisa = 0;
      summaryRows = kegs.map(function (k) {
        const st = S.getKegiatanStats(k);
        tPagu += st.pagu; tActive += st.activeTotal; tCair += st.dicairkanTotal; tSisa += st.sisa;
        return '' +
          '<tr class="table-row-link" data-href="#/kegiatan/' + k.id + '">' +
            '<td><span class="code-chip">' + esc(k.kode) + '</span></td>' +
            '<td><div class="rab-uraian"><strong>' + esc(k.nama) + '</strong><small>' + esc(k.penanggungJawab || '—') + '</small></div></td>' +
            '<td class="ta-right"><span class="cell-main">' + fmtRp(st.pagu) + '</span></td>' +
            '<td class="ta-right"><span class="cell-main">' + fmtRp(st.activeTotal) + '</span><span class="cell-sub cell-sub--green">' + fmtPct(st.pct) + ' dari pagu</span></td>' +
            '<td class="ta-right"><span class="cell-main">' + fmtRp(st.dicairkanTotal) + '</span><span class="cell-sub">' + fmtPct(st.dicairkanPct) + ' dari pagu</span></td>' +
            '<td class="ta-right"><span class="cell-main">' + fmtRp(st.sisa) + '</span><span class="cell-sub">' + fmtPct(st.sisaPct) + ' tersisa</span></td>' +
            '<td><div class="usage-cell"><div class="usage-top"><strong>' + fmtPct(st.pct) + '</strong><small>' + st.countActive + ' pengajuan</small></div><div class="progress"><span style="width:' + clamp(st.pct, 0, 100) + '%"></span></div></div></td>' +
          '</tr>';
      }).join('');
      const totalPct = tPagu > 0 ? (tActive / tPagu) * 100 : 0;
      summaryRows += '' +
        '<tr class="rekap-total-row">' +
          '<td colspan="2">Total ' + (isAll ? 'Seluruh Kegiatan' : 'Kegiatan') + '</td>' +
          '<td class="ta-right">' + fmtRp(tPagu) + '</td>' +
          '<td class="ta-right">' + fmtRp(tActive) + '<span class="cell-sub">' + fmtPct(totalPct) + '</span></td>' +
          '<td class="ta-right">' + fmtRp(tCair) + '</td>' +
          '<td class="ta-right">' + fmtRp(tSisa) + '</td>' +
          '<td><div class="usage-cell"><div class="usage-top"><strong>' + fmtPct(totalPct) + '</strong></div><div class="progress"><span style="width:' + clamp(totalPct, 0, 100) + '%"></span></div></div></td>' +
        '</tr>';
    }

    const ringkasanPanel = kegs.length
      ? '<div class="table-wrap" id="rekapSummaryTable"><table class="table table--summary"><thead><tr><th>Kode</th><th>Kegiatan</th><th class="ta-right">Pagu Anggaran</th><th class="ta-right">Realisasi Pengajuan</th><th class="ta-right">Dana Dicairkan</th><th class="ta-right">Sisa Anggaran</th><th>Serapan</th></tr></thead><tbody>' + summaryRows + '</tbody></table></div><div id="rekapSummaryPager"></div>'
      : emptyState('folder', 'Belum ada kegiatan', 'Tambahkan kegiatan dan RAB untuk mulai menyusun rekap.', '');

    /* Rekap realisasi fisik & saldo kas */
    let totalDanaCair = 0;
    let totalFisikAll = 0;
    let totalFisikAmp = 0;
    let totalFisikLangsung = 0;
    const fisikRekapRows = kegs.map(function (k) {
      const fs = S.getKegiatanFisikStats(k);
      totalDanaCair += fs.danaDicairkan;
      totalFisikAll += fs.totalFisik;
      totalFisikAmp += fs.fisikAmplop;
      totalFisikLangsung += fs.fisikLangsung;
      const pct = fs.danaDicairkan > 0 ? (fs.totalFisik / fs.danaDicairkan) * 100 : 0;
      return '' +
        '<tr class="table-row-link" data-href="#/kegiatan/' + k.id + '">' +
          '<td><span class="code-chip">' + esc(k.kode) + '</span></td>' +
          '<td><div class="rab-uraian"><strong>' + esc(k.nama) + '</strong><small>' + fs.countEnvelopes + ' amplop · ' + fs.countTransaksi + ' transaksi fisik</small></div></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(fs.danaDicairkan) + '</span></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(fs.totalFisik) + '</span><span class="cell-sub">Amplop ' + fmtRpCompact(fs.fisikAmplop) + ' · Langsung ' + fmtRpCompact(fs.fisikLangsung) + '</span></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(fs.saldoKas) + '</span><span class="cell-sub">' + (fs.danaDicairkan > 0 ? fmtPct(100 - Math.min(100, pct)) + ' dari dana cair' : 'Belum ada dana cair') + '</span></td>' +
          '<td><div class="usage-cell"><div class="usage-top"><strong>' + fmtPct(pct) + '</strong><small>' + fmtPct(Math.max(0, 100 - pct)) + ' tersisa</small></div><div class="progress"><span style="width:' + clamp(pct, 0, 100) + '%"></span></div></div></td>' +
        '</tr>';
    }).join('');
    const totalSaldoKas = totalDanaCair - totalFisikAll;
    const totalPctFisik = totalDanaCair > 0 ? (totalFisikAll / totalDanaCair) * 100 : 0;
    const fisikRekapPanel = kegs.length
      ? '<div class="table-wrap" id="rekapFisikTable"><table class="table table--fisik-rekap">' +
          '<thead><tr><th>Kode</th><th>Kegiatan</th><th class="ta-right">Dana Dicairkan</th><th class="ta-right">Realisasi Fisik</th><th class="ta-right">Saldo Kas di Tangan</th><th>Serapan Fisik</th></tr></thead>' +
          '<tbody>' + fisikRekapRows + '</tbody>' +
          '<tfoot><tr class="rekap-total-row"><td colspan="2">Total ' + (isAll ? 'Seluruh Kegiatan' : 'Kegiatan') + '</td><td class="ta-right">' + fmtRp(totalDanaCair) + '</td><td class="ta-right">' + fmtRp(totalFisikAll) + '<span class="cell-sub">Amplop ' + fmtRpCompact(totalFisikAmp) + ' · Langsung ' + fmtRpCompact(totalFisikLangsung) + '</span></td><td class="ta-right">' + fmtRp(totalSaldoKas) + '</td><td><div class="usage-cell"><div class="usage-top"><strong>' + fmtPct(totalPctFisik) + '</strong></div><div class="progress"><span style="width:' + clamp(totalPctFisik, 0, 100) + '%"></span></div></div></td></tr></tfoot>' +
        '</table></div><div id="rekapFisikPager"></div>'
      : emptyState('wallet', 'Belum ada data realisasi fisik', 'Data akan tampil setelah ada dana dicairkan dan penggunaan fisik dicatat.', '');

    /* Buku rekap pengajuan */
    const ledgerBlocks = [];
    kegs.forEach(function (k) {
      const st = S.getKegiatanStats(k);
      const entries = S.buildLedger(k.id, { includeRejected: true });
      ledgerBlocks.push('' +
        '<div class="ledger-block">' +
          '<div class="ledger-keg">' +
            '<div class="ledger-keg__title"><span class="code-chip">' + esc(k.kode) + '</span><h3>' + esc(k.nama) + '</h3></div>' +
            '<div class="ledger-keg__meta"><span>Pagu <strong>' + fmtRp(k.pagu) + '</strong></span><span>Realisasi <strong>' + fmtPct(st.pct) + '</strong></span><span>Sisa <strong>' + fmtRp(st.sisa) + '</strong></span></div>' +
          '</div>' +
          ledgerTableHTML(entries, k) +
        '</div>');
    });

    const bukuPanel = ledgerBlocks.length
      ? ledgerBlocks.join('')
      : emptyState('fileText', 'Belum ada pengajuan', 'Buku rekap akan terisi setelah pengajuan dicatat.', '');

    /* Rekap per item RAB */
    const itemBlocks = kegs.map(function (k) {
      const usage = S.getRabUsage(k.id);
      const rabItems = k.rab || [];
      const kodeFlags = rabCodeFlags(rabItems);
      const realStats = S.getKegiatanRealisasiStats(k, usage);
      let totalPagu = 0;
      let totalUsed = 0;
      const rows = rabItems.map(function (it, index) {
        const itemTotal = S.itemJumlah(it);
        const used = usage.get(it.id) || { volume: 0, nilai: 0 };
        const sisa = itemTotal - used.nilai;
        const pct = itemTotal > 0 ? (used.nilai / itemTotal) * 100 : 0;
        totalPagu += itemTotal;
        totalUsed += used.nilai;
        return '' +
          '<tr>' +
            '<td>' + rabCodeCellHTML(kodeFlags[index], it.kode) + '</td>' +
            '<td><div class="rab-uraian"><strong>' + esc(it.uraian) + '</strong><small>' + fmtQty(it.volume) + ' ' + esc(it.satuan) + ' × ' + fmtRp(it.hargaSatuan) + '</small></div></td>' +
            '<td class="ta-right"><span class="cell-main">' + fmtRp(itemTotal) + '</span></td>' +
            '<td>' + rabRealisasiCellHTML(it, S.getRabRealisasi(it, used.volume)) + '</td>' +
            '<td class="ta-right"><span class="cell-main">' + fmtRp(used.nilai) + '</span></td>' +
            '<td class="ta-right"><span class="cell-main' + (sisa <= 0 ? ' cell-muted' : '') + '">' + fmtRp(sisa) + '</span><span class="cell-sub ' + (sisa <= 0 ? 'text-habis' : 'text-safe') + '">' + (sisa <= 0 ? 'Habis terpakai' : fmtPct(100 - pct) + ' tersisa') + '</span></td>' +
            '<td><div class="usage-cell"><div class="usage-top"><strong>' + fmtPct(pct) + '</strong></div><div class="progress"><span style="width:' + clamp(pct, 0, 100) + '%"></span></div></div></td>' +
          '</tr>';
      }).join('');

      const totalPct = totalPagu > 0 ? (totalUsed / totalPagu) * 100 : 0;
      const header = '' +
        '<div class="ledger-keg">' +
          '<div class="ledger-keg__title"><span class="code-chip">' + esc(k.kode) + '</span><h3>' + esc(k.nama) + '</h3></div>' +
          '<div class="ledger-keg__meta"><span>Pagu RAB <strong>' + fmtRp(totalPagu) + '</strong></span><span>Terserap <strong>' + fmtPct(totalPct) + '</strong></span><span>Sisa <strong>' + fmtRp(totalPagu - totalUsed) + '</strong></span><span>Realisasi item <strong>' + realStats.full + '/' + realStats.total + '</strong></span></div>' +
        '</div>';

      if (!(k.rab || []).length) {
        return '<div class="ledger-block">' + header + emptyState('layers', 'RAB belum dirinci', 'Tambahkan item RAB pada kegiatan ini agar pemakaiannya dapat direkap.', '') + '</div>';
      }

      return '' +
        '<div class="ledger-block" data-rekap-item="' + esc(k.id) + '">' + header +
          '<div class="table-wrap"><table class="table table--items">' +
            '<thead><tr><th>Kode</th><th>Uraian Mata Anggaran</th><th class="ta-right">Pagu RAB</th><th>Realisasi Item</th><th class="ta-right">Nilai Terserap</th><th class="ta-right">Sisa</th><th class="ta-right">Serapan</th></tr></thead>' +
            '<tbody>' + rows + '</tbody>' +
            '<tfoot><tr><td colspan="2">Total RAB</td><td class="ta-right">' + fmtRp(totalPagu) + '</td><td class="ta-right">' + realStats.full + '/' + realStats.total + ' item terealisasi</td><td class="ta-right">' + fmtRp(totalUsed) + '</td><td class="ta-right">' + fmtRp(totalPagu - totalUsed) + '</td><td class="ta-right"><div class="usage-cell"><div class="usage-top"><strong>' + fmtPct(totalPct) + '</strong></div><div class="progress"><span style="width:' + clamp(totalPct, 0, 100) + '%"></span></div></div></td></tr></tfoot>' +
          '</table></div>' +
          '<div data-rekap-item-pager></div>' +
        '</div>';
    }).join('');

    const itemPanel = itemBlocks || emptyState('layers', 'Belum ada item RAB', 'Tambahkan rincian RAB pada kegiatan agar pemakaian per mata anggaran dapat direkap.', '');

    const rekapAccordionItems = [
      accordionItemHTML({
        group: 'rekap', id: 'ringkasan', accent: 'blue', icon: 'layers', defaultOpen: true,
        title: 'Ringkasan per Kegiatan',
        subtitle: 'Perbandingan pagu, realisasi, dan sisa.',
        meta: '<span class="soft-chip soft-chip--blue">TA ' + S.TAHUN_ANGGARAN + '</span>',
        panel: ringkasanPanel
      }),
      accordionItemHTML({
        group: 'rekap', id: 'fisik', accent: 'yellow', icon: 'wallet',
        title: 'Rekap Realisasi Fisik & Saldo Kas',
        subtitle: 'Penggunaan uang fisik dari dana dicairkan.',
        meta: '<span class="soft-chip soft-chip--green">Saldo kas ' + fmtRpCompact(totalSaldoKas) + '</span>',
        panel: fisikRekapPanel
      }),
      accordionItemHTML({
        group: 'rekap', id: 'buku', accent: 'green', icon: 'bookOpen',
        title: 'Buku Rekap Pengajuan',
        subtitle: 'Pengajuan berurutan per kegiatan.',
        meta: '<span class="soft-chip soft-chip--green">' + stats.countActive + ' aktif' + (stats.countRejected ? ' · ' + stats.countRejected + ' ditolak' : '') + '</span>',
        panel: bukuPanel
      }),
      accordionItemHTML({
        group: 'rekap', id: 'item', accent: 'yellow', icon: 'clipboard',
        title: 'Rekap Pemakaian per Item RAB',
        subtitle: 'Pemakaian per mata anggaran RAB.',
        meta: '<span class="soft-chip">' + kegs.length + ' kegiatan</span>',
        panel: itemPanel
      })
    ];

    return '' +
      pageHead({
        eyebrow: 'Pelaporan &amp; Pertanggungjawaban',
        title: 'Rekap & Laporan',
        subtitle: 'Buku rekap, ringkasan kegiatan, dan pemakaian RAB.',
        actions: '<button type="button" class="btn btn--yellow" data-action="print-page">' + icon('printer', 16) + ' Cetak</button>' +
                 '<button type="button" class="btn btn--primary" data-action="export-csv">' + icon('download', 16) + ' Ekspor CSV</button>'
      }) +
      filterBar + summaryCards + accordionGroupHTML('rekap', rekapAccordionItems.join('')) +
      '<p class="rekap-print-note">Dicetak dari SIPAGU · Rekap pengajuan dan sisa anggaran · Tahun Anggaran ' + S.TAHUN_ANGGARAN + '</p>';
  }

  function bindRekap() {
    const sel = document.getElementById('rekapKegiatanSelect');
    if (sel) {
      sel.addEventListener('change', function (e) {
        state.rekapKegiatan = e.target.value;
        state.rekapSummaryPage = 1;
        state.rekapFisikPage = 1;
        state.rekapItemPagers = {};
        if (S.renderRoute) S.renderRoute({ keepFocus: 'rekapKegiatanSelect' });
      });
    }

    const summaryRows = document.querySelectorAll('#rekapSummaryTable tbody tr:not(.rekap-total-row)');
    const summaryPager = document.getElementById('rekapSummaryPager');
    if (summaryRows.length && summaryPager) {
      S.pager.mount({
        key: 'rekap-summary', rows: summaryRows, container: summaryPager, unit: 'kegiatan',
        page: state.rekapSummaryPage, perPage: state.rekapSummaryPerPage,
        onChange: function (page, perPage, type) {
          state.rekapSummaryPage = page;
          state.rekapSummaryPerPage = perPage;
          if (type === 'page') S.pager.scrollTo(document.getElementById('rekapSummaryTable'));
        }
      });
    }

    const fisikRows = document.querySelectorAll('#rekapFisikTable tbody tr');
    const fisikPager = document.getElementById('rekapFisikPager');
    if (fisikRows.length && fisikPager) {
      S.pager.mount({
        key: 'rekap-fisik', rows: fisikRows, container: fisikPager, unit: 'kegiatan',
        page: state.rekapFisikPage, perPage: state.rekapFisikPerPage,
        onChange: function (page, perPage, type) {
          state.rekapFisikPage = page;
          state.rekapFisikPerPage = perPage;
          if (type === 'page') S.pager.scrollTo(document.getElementById('rekapFisikTable'));
        }
      });
    }

    document.querySelectorAll('[data-rekap-item]').forEach(function (block) {
      const kegId = block.getAttribute('data-rekap-item');
      const rows = block.querySelectorAll('table.table--items tbody tr');
      const pager = block.querySelector('[data-rekap-item-pager]');
      if (!rows.length || !pager) return;
      const st = state.rekapItemPagers[kegId] || (state.rekapItemPagers[kegId] = { page: 1, perPage: 10 });
      S.pager.mount({
        key: 'rekap-item:' + kegId, rows: rows, container: pager, unit: 'item RAB',
        page: st.page, perPage: st.perPage,
        onChange: function (page, perPage, type) {
          st.page = page;
          st.perPage = perPage;
          if (type === 'page') S.pager.scrollTo(block);
        }
      });
    });
  }

  /* ------------------------------------------------------------------------
     Halaman tidak ditemukan
     ------------------------------------------------------------------------ */

  function renderNotFound(title, message, href, label) {
    return '' +
      pageHead({ eyebrow: 'Halaman tidak ditemukan', title: title, actions: '' }) +
      '<div class="card">' +
        emptyState('search', 'Data tidak tersedia', message, '<a class="btn btn--primary btn--sm" href="' + (href || '#/kegiatan') + '">' + icon('arrowLeft', 14) + ' ' + (label || 'Kembali') + '</a>') +
      '</div>';
  }

  S.views = {
    sidebarHTML: sidebarHTML,
    topbarHTML: topbarHTML,
    renderKeuangan: renderKeuangan,
    agroAccess: agroAccess,
    agroStatusChip: agroStatusChip,
    terimaFormHTML: terimaFormHTML,
    portalAgroSummary: portalAgroSummary,
    renderKegiatanList: renderKegiatanList,
    bindKegiatanList: bindKegiatanList,
    setKegiatanView: setKegiatanView,
    renderKegiatanDetail: renderKegiatanDetail,
    bindKegiatanDetail: bindKegiatanDetail,
    renderPengajuanList: renderPengajuanList,
    bindPengajuanList: bindPengajuanList,
    renderPengajuanDetail: renderPengajuanDetail,
    renderRekap: renderRekap,
    bindRekap: bindRekap,
    renderNotFound: renderNotFound,
    canManageUsers: canManageUsers,
    canManageKegiatan: canManageKegiatan,
    roleLabel: roleLabel,
    rolesLabel: rolesLabel,
    selectedKegiatan: selectedKegiatan,
    ledgerTableHTML: ledgerTableHTML
  };
})();
