/* ==========================================================================
   SIPAGU — app.js
   Router, aksi status pengajuan, ekspor CSV, cetak, dan inisialisasi.
   ========================================================================== */
(function () {
  'use strict';

  const S = window.SIPAGU;
  if (!S) return;

  const icon = S.icon;
  const esc = S.esc;
  const fmtRp = S.fmtRp;
  const fmtQty = S.fmtQty;
  const fmtDate = S.fmtDate;
  const ui = S.ui;
  const views = S.views;

  const mainEl = document.getElementById('mainContent');
  const sidebarEl = document.getElementById('sidebar');
  const topbarEl = document.getElementById('topbar');
  const modalRoot = document.getElementById('modalRoot');

  /* ------------------------------------------------------------------------
     Shell
     ------------------------------------------------------------------------ */

  function setActiveNav(navKey) {
    sidebarEl.querySelectorAll('[data-nav]').forEach(function (link) {
      const active = link.getAttribute('data-nav') === navKey;
      link.classList.toggle('is-active', active);
      if (active) link.setAttribute('aria-current', 'page');
      else link.removeAttribute('aria-current');
    });
  }

  function updateSidebarCounts() {
    const kegCount = sidebarEl.querySelector('[data-count-kegiatan]');
    const pjCount = sidebarEl.querySelector('[data-count-pengajuan]');
    if (kegCount) kegCount.textContent = (S.db.kegiatan || []).length ? String(S.db.kegiatan.length) : '';
    if (pjCount) pjCount.textContent = (S.db.pengajuan || []).length ? String(S.db.pengajuan.length) : '';
  }

  function updateTopbar(section) {
    topbarEl.innerHTML = views.topbarHTML(section);
  }

  function closeMobileNav() {
    document.body.classList.remove('nav-open');
    const btn = document.querySelector('[data-action="toggle-mobile-nav"]');
    if (btn) {
      btn.setAttribute('aria-expanded', 'false');
      btn.setAttribute('aria-label', 'Buka navigasi');
    }
  }

  function toggleMobileNav() {
    const open = document.body.classList.toggle('nav-open');
    const btn = document.querySelector('[data-action="toggle-mobile-nav"]');
    if (btn) {
      btn.setAttribute('aria-expanded', open ? 'true' : 'false');
      btn.setAttribute('aria-label', open ? 'Tutup navigasi' : 'Buka navigasi');
    }
    if (open) {
      const first = sidebarEl.querySelector('.nav-link');
      if (first) window.setTimeout(function () { first.focus({ preventScroll: true }); }, 90);
    }
  }

  /* ------------------------------------------------------------------------
     Accordion / panel yang dapat dibuka-tutup
     ------------------------------------------------------------------------ */

  S.accordionState = S.accordionState || {};

  function setAccordionItem(item, open) {
    item.classList.toggle('is-open', open);
    const trigger = item.querySelector('.accordion-trigger');
    const panel = item.querySelector('.accordion-panel');
    if (trigger) trigger.setAttribute('aria-expanded', open ? 'true' : 'false');
    if (panel) panel.hidden = !open;
  }

  function restoreAccordions() {
    document.querySelectorAll('[data-accordion-group]').forEach(function (group) {
      const key = group.getAttribute('data-accordion-group');
      const items = Array.prototype.slice.call(group.querySelectorAll(':scope > .accordion-item'));
      if (!items.length) return;
      let activeId = Object.prototype.hasOwnProperty.call(S.accordionState, key) ? S.accordionState[key] : null;
      if (activeId === null || activeId === undefined) {
        const def = items.find(function (it) { return it.hasAttribute('data-default-open'); });
        activeId = def ? def.getAttribute('data-accordion-id') : '';
      }
      if (activeId && !items.some(function (it) { return it.getAttribute('data-accordion-id') === activeId; })) {
        const def = items.find(function (it) { return it.hasAttribute('data-default-open'); });
        activeId = def ? def.getAttribute('data-accordion-id') : '';
      }
      items.forEach(function (item) {
        setAccordionItem(item, item.getAttribute('data-accordion-id') === activeId);
      });
      S.accordionState[key] = activeId || '';
    });
  }

  function toggleAccordion(trigger) {
    const item = trigger.closest('.accordion-item');
    const group = trigger.closest('[data-accordion-group]');
    if (!item || !group) return;
    const key = group.getAttribute('data-accordion-group');
    const id = item.getAttribute('data-accordion-id');
    const wasOpen = item.classList.contains('is-open');
    const items = Array.prototype.slice.call(group.querySelectorAll(':scope > .accordion-item'));
    items.forEach(function (it) { setAccordionItem(it, false); });
    if (!wasOpen) {
      setAccordionItem(item, true);
      S.accordionState[key] = id;
    } else {
      S.accordionState[key] = '';
    }
  }

  /* ------------------------------------------------------------------------
     Router
     ------------------------------------------------------------------------ */

  function parseRoute() {
    const raw = String(location.hash || '').replace(/^#\/?/, '');
    const parts = raw.split('/').filter(Boolean);
    const name = parts[0] || 'kegiatan';
    // Ringkasan Keuangan & Ringkasan Pengajuan sudah dipadukan di Beranda utama.
    if (name === 'keuangan' || name === 'dashboard') return { name: 'beranda-utama' };
    if (name === 'kegiatan') {
      if (parts[1]) return { name: 'kegiatan-detail', id: decodeURIComponent(parts[1]) };
      return { name: 'kegiatan' };
    }
    if (name === 'pengajuan') {
      if (parts[1]) return { name: 'pengajuan-detail', id: decodeURIComponent(parts[1]) };
      return { name: 'pengajuan' };
    }
    if (name === 'rekap') return { name: 'rekap' };
    if (name === 'users') return { name: 'users' };
    return { name: 'notfound' };
  }

  function renderRoute(options) {
    const opts = options || {};
    if (!opts.keepMobileNav) closeMobileNav();
    const accNow = views.agroAccess(S.currentUser || {});
    document.body.classList.toggle('is-readonly-keuangan', !!(accNow.canKeuangan && !accNow.canEditKeuangan));
    const route = parseRoute();
    if (route.name === 'beranda-utama') {
      window.location.replace(S.AGRO_URL);
      return;
    }
    let html = '';
    let navKey = 'kegiatan';
    let section = 'Kelola Keuangan';
    let title = 'Kegiatan & RAB';
    let after = null;

    if (route.name === 'kegiatan') {
      html = views.renderKegiatanList();
      navKey = 'kegiatan'; section = 'Kegiatan & RAB'; title = 'Kegiatan & RAB';
      after = views.bindKegiatanList;
    } else if (route.name === 'kegiatan-detail') {
      html = views.renderKegiatanDetail(route.id);
      navKey = 'kegiatan'; section = 'Kegiatan & RAB'; title = 'Detail Kegiatan';
      after = views.bindKegiatanDetail;
    } else if (route.name === 'pengajuan') {
      html = views.renderPengajuanList();
      navKey = 'pengajuan'; section = 'Pengajuan Anggaran'; title = 'Pengajuan Anggaran';
      after = views.bindPengajuanList;
    } else if (route.name === 'pengajuan-detail') {
      html = views.renderPengajuanDetail(route.id);
      navKey = 'pengajuan'; section = 'Detail Pengajuan'; title = 'Detail Pengajuan';
    } else if (route.name === 'rekap') {
      html = views.renderRekap();
      navKey = 'rekap'; section = 'Rekap & Laporan'; title = 'Rekap & Laporan';
      after = views.bindRekap;
    } else if (route.name === 'users') {
      if (!views.canManageUsers(S.currentUser) || !S.usersUI) {
        html = views.renderNotFound('Akses ditolak', 'Halaman ini khusus Administrator.', '#/kegiatan', 'Kembali');
        navKey = ''; section = 'Akses Ditolak'; title = 'Akses Ditolak';
      } else {
        html = S.usersUI.renderUsers();
        navKey = 'users'; section = 'Manajemen User'; title = 'Manajemen User';
        after = S.usersUI.bindUsersList;
      }
    } else {
      html = views.renderNotFound('Halaman tidak ditemukan', 'Alamat ini tidak tersedia.', '#/kegiatan', 'Kembali');
      navKey = ''; section = 'Tidak Ditemukan'; title = 'Halaman Tidak Ditemukan';
    }

    mainEl.innerHTML = html;
    updateTopbar(section);
    setActiveNav(navKey);
    updateSidebarCounts();
    document.title = title + ' · SIPAGU';
    if (!opts.keepScroll) window.scrollTo(0, 0);
    if (typeof after === 'function') after();
    restoreAccordions();
    if (opts.keepFocus) {
      const el = document.getElementById(opts.keepFocus);
      if (el) { try { el.focus({ preventScroll: true }); } catch (err) { /* abaikan */ } }
    }
  }

  function navigate(hash) {
    if (location.hash === hash) renderRoute();
    else location.hash = hash;
  }

  function refresh() {
    renderRoute({ keepScroll: true });
  }

  /* ------------------------------------------------------------------------
     Status & hapus pengajuan
     ------------------------------------------------------------------------ */

  async function applyStatusChange(id, nextStatus, note, toastMessage) {
    try {
      const data = await S.api('pengajuan.status', { id: id, status: nextStatus });
      S.applyData(data);
      refresh();
      ui.showToast(toastMessage, 'success');
    } catch (err) {
      ui.openAlertModal({
        title: 'Status pengajuan gagal diubah',
        message: 'Server menolak perubahan status pengajuan ini.',
        items: (err.errors && err.errors.length) ? err.errors : [err.message],
        tone: 'danger',
        icon: 'alertTriangle'
      });
    }
  }

  function requestStatusChange(id, nextStatus) {
    const p = S.findPengajuan(id);
    if (!p || p.status === nextStatus) return;
    const keg = S.findKegiatan(p.kegiatanId);
    if (!keg) {
      ui.showToast('Kegiatan terkait pengajuan ini tidak ditemukan.', 'error');
      return;
    }
    const amount = S.calcTotal(p);
    const fisikKeg = S.getKegiatanFisikStats(keg);
    const envInfo = S.getEnvelopeInfo(p);

    if (p.status === 'dicairkan' && nextStatus !== 'dicairkan') {
      if (envInfo && envInfo.terpakai > 0) {
        ui.openAlertModal({
          title: 'Pengajuan belum dapat dibatalkan',
          message: 'Amplop pengajuan <strong>' + esc(p.nomorSurat) + '</strong> sudah terpakai untuk realisasi fisik sebesar <strong>' + fmtRp(envInfo.terpakai) + '</strong>.',
          items: [
            'Hapus realisasi fisik dari amplop ini, atau pindahkan ke sumber lain melalui tombol edit realisasi fisik.',
            'Setelah itu, batalkan pencairan atau tolak pengajuan kembali.'
          ],
          tone: 'ochre',
          icon: 'lock',
          buttonText: 'Mengerti'
        });
        return;
      }
      const danaSetelah = fisikKeg.danaDicairkan - amount;
      if (fisikKeg.totalFisik > danaSetelah) {
        ui.openAlertModal({
          title: 'Pengajuan belum dapat dibatalkan',
          message: 'Jika pengajuan ini dikeluarkan dari dana dicairkan, total dana dicairkan kegiatan menjadi <strong>' + fmtRp(danaSetelah) + '</strong>, lebih kecil dari realisasi fisik yang sudah tercatat (<strong>' + fmtRp(fisikKeg.totalFisik) + '</strong>).',
          items: ['Hapus realisasi fisik langsung terlebih dahulu, lalu coba lagi.'],
          tone: 'ochre',
          icon: 'lock',
          buttonText: 'Mengerti'
        });
        return;
      }
    }

    if (nextStatus === 'dicairkan') {
      ui.confirmAction({
        title: 'Tandai pengajuan sebagai dicairkan?',
        message: 'Pengajuan <strong>' + esc(p.nomorSurat) + '</strong> senilai <strong>' + fmtRp(amount) + '</strong> akan dicatat sebagai dana yang sudah dicairkan.',
        detail: 'Kegiatan: ' + esc(keg.nama) + '<br>Realisasi pengajuan dan sisa anggaran tidak berubah. Dana dicairkan akan masuk ke total dana yang telah dicairkan.',
        confirmText: 'Ya, Tandai Dicairkan',
        onConfirm: function () {
          applyStatusChange(p.id, 'dicairkan', 'Dana dicairkan', 'Pengajuan ditandai sudah dicairkan.');
        }
      });
      return;
    }

    if (nextStatus === 'ditolak') {
      ui.confirmAction({
        title: 'Tolak pengajuan ini?',
        message: 'Pengajuan <strong>' + esc(p.nomorSurat) + '</strong> akan ditolak dan dikeluarkan dari perhitungan realisasi pengajuan.',
        detail: 'Sisa anggaran kegiatan <strong>' + esc(keg.nama) + '</strong> akan bertambah <strong>' + fmtRp(amount) + '</strong>. Riwayat pengajuan tetap tersimpan dan dapat diaktifkan kembali bila diperlukan.',
        confirmText: 'Ya, Tolak Pengajuan',
        tone: 'danger',
        onConfirm: function () {
          applyStatusChange(p.id, 'ditolak', 'Pengajuan ditolak', 'Pengajuan ditolak dan dikeluarkan dari perhitungan saldo.');
        }
      });
      return;
    }

    if (nextStatus === 'diajukan') {
      if (p.status === 'ditolak') {
        const payload = {
          kegiatanId: p.kegiatanId,
          nomorSurat: p.nomorSurat,
          tanggal: p.tanggal,
          perihal: p.perihal,
          items: (p.items || []).map(function (it) { return { rabItemId: it.rabItemId, volume: it.volume }; })
        };
        const result = S.validatePengajuanPayload(payload, p.id);
        if (result.errors.length) {
          ui.openAlertModal({
            title: 'Pengajuan belum dapat diaktifkan',
            message: 'Sisa anggaran atau volume RAB saat ini tidak mencukupi untuk mengaktifkan kembali pengajuan <strong>' + esc(p.nomorSurat) + '</strong> senilai <strong>' + fmtRp(amount) + '</strong>.',
            items: result.errors,
            tone: 'danger',
            icon: 'alertTriangle',
            buttonText: 'Mengerti'
          });
          return;
        }
        applyStatusChange(p.id, 'diajukan', 'Pengajuan diaktifkan kembali', 'Pengajuan berhasil diaktifkan kembali.');
        return;
      }
      if (p.status === 'dicairkan') {
        ui.confirmAction({
          title: 'Batalkan pencairan pengajuan?',
          message: 'Status pengajuan <strong>' + esc(p.nomorSurat) + '</strong> akan dikembalikan menjadi <strong>Diajukan</strong>.',
          detail: 'Nilai pengajuan tetap dihitung dalam realisasi pengajuan dan sisa anggaran, tetapi tidak lagi masuk ke total dana dicairkan. Gunakan hanya untuk koreksi status.',
          confirmText: 'Ya, Batalkan Pencairan',
          onConfirm: function () {
            applyStatusChange(p.id, 'diajukan', 'Pencairan dibatalkan, status kembali diajukan', 'Pencairan dibatalkan; status pengajuan kembali Diajukan.');
          }
        });
      }
    }
  }

  function requestDeletePengajuan(id) {
    const p = S.findPengajuan(id);
    if (!p) return;
    const keg = S.findKegiatan(p.kegiatanId);
    const amount = S.calcTotal(p);
    const envInfo = S.getEnvelopeInfo(p);
    if (envInfo && envInfo.terpakai > 0) {
      ui.openAlertModal({
        title: 'Pengajuan tidak dapat dihapus',
        message: 'Pengajuan <strong>' + esc(p.nomorSurat) + '</strong> sudah memiliki realisasi fisik sebesar <strong>' + fmtRp(envInfo.terpakai) + '</strong> yang diambil dari amplopnya.',
        items: ['Hapus realisasi fisik dari amplop ini terlebih dahulu.', 'Atau pindahkan ke sumber lain melalui tombol edit realisasi fisik.'],
        tone: 'ochre',
        icon: 'lock',
        buttonText: 'Mengerti'
      });
      return;
    }
    if (p.status === 'dicairkan' && keg) {
      const fisikKeg = S.getKegiatanFisikStats(keg);
      const danaSetelah = fisikKeg.danaDicairkan - amount;
      if (fisikKeg.totalFisik > danaSetelah) {
        ui.openAlertModal({
          title: 'Pengajuan tidak dapat dihapus',
          message: 'Jika pengajuan ini dihapus, total dana dicairkan kegiatan menjadi <strong>' + fmtRp(danaSetelah) + '</strong>, lebih kecil dari realisasi fisik yang sudah tercatat (<strong>' + fmtRp(fisikKeg.totalFisik) + '</strong>).',
          items: ['Hapus realisasi fisik langsung terlebih dahulu, lalu coba lagi.'],
          tone: 'ochre',
          icon: 'lock',
          buttonText: 'Mengerti'
        });
        return;
      }
    }
    const active = p.status !== 'ditolak';
    const detail = active
      ? 'Karena pengajuan ini masih aktif, penghapusan akan menambah sisa anggaran kegiatan <strong>' + esc(keg ? keg.nama : '—') + '</strong> sebesar <strong>' + fmtRp(amount) + '</strong> dan menghitung ulang posisi pengajuan setelahnya.'
      : 'Pengajuan ini berstatus ditolak sehingga tidak memengaruhi sisa anggaran. Riwayatnya akan hilang dari rekap.';
    ui.confirmAction({
      title: 'Hapus pengajuan ini?',
      message: 'Pengajuan <strong>' + esc(p.nomorSurat) + '</strong> senilai <strong>' + fmtRp(amount) + '</strong> akan dihapus permanen.',
      detail: detail,
      confirmText: 'Ya, Hapus Pengajuan',
      tone: 'danger',
      onConfirm: async function () {
        try {
          const data = await S.api('pengajuan.delete', { id: id });
          S.applyData(data);
          const onDetail = String(location.hash) === '#/pengajuan/' + id;
          ui.showToast('Pengajuan berhasil dihapus.', 'success');
          if (onDetail) navigate('#/pengajuan');
          else refresh();
        } catch (err) {
          ui.openAlertModal({
            title: 'Gagal menghapus pengajuan',
            message: 'Pengajuan tidak dapat dihapus oleh server.',
            items: (err.errors && err.errors.length) ? err.errors : [err.message],
            tone: 'danger',
            icon: 'alertTriangle'
          });
        }
      }
    });
  }

  /* ------------------------------------------------------------------------
     Ekspor CSV & cetak
     ------------------------------------------------------------------------ */

  function csvCell(value) {
    let s = String(value == null ? '' : value);
    if (/^[=+\-@]/.test(s)) s = "'" + s;
    return '"' + s.replace(/"/g, '""') + '"';
  }

  function pctCsv(value) {
    return Number(value || 0).toFixed(2).replace('.', ',');
  }

  function exportRekapCSV() {
    const kegs = views.selectedKegiatan();
    const headers = [
      'No', 'Tanggal', 'Nomor Surat', 'Perihal', 'Kode Kegiatan', 'Nama Kegiatan', 'Status', 'Dampak ke Saldo',
      'Nilai Pengajuan', 'Pengajuan Sebelumnya', '% Pengajuan Sebelumnya', 'Realisasi s.d. Pengajuan', '% Realisasi',
      'Sisa Anggaran Setelah Pengajuan', 'Rincian Item'
    ];
    const lines = ['sep=;', headers.map(csvCell).join(';')];
    let no = 0;

    kegs.forEach(function (keg) {
      const entries = S.buildLedger(keg.id, { includeRejected: true });
      entries.forEach(function (e) {
        no += 1;
        const p = e.p;
        const rincian = (p.items || []).map(function (it) {
          return fmtQty(it.volume) + ' ' + it.satuan + ' ' + it.uraian + ' @ ' + fmtRp(it.hargaSatuan) + ' = ' + fmtRp(it.subtotal);
        }).join('; ');
        const row = [
          String(no),
          csvCell(S.fmtDateYYYYMMDD(p.tanggal)),
          csvCell(p.nomorSurat),
          csvCell(p.perihal),
          csvCell(keg.kode),
          csvCell(keg.nama),
          csvCell(S.statusLabel(p.status)),
          csvCell(e.rejected ? 'Tidak dihitung' : 'Mengurangi sisa'),
          String(Math.round(e.amount)),
          String(Math.round(e.previous)),
          csvCell(pctCsv(e.prevPct)),
          String(Math.round(e.cumulative)),
          csvCell(pctCsv(e.pct)),
          String(Math.round(e.sisa)),
          csvCell(rincian)
        ];
        lines.push(row.join(';'));
      });
    });

    if (!no) {
      ui.showToast('Belum ada data pengajuan untuk diekspor.', 'info');
      return;
    }

    const state = S.state;
    const selected = (state.rekapKegiatan && state.rekapKegiatan !== 'all') ? S.findKegiatan(state.rekapKegiatan) : null;
    const slug = selected ? String(selected.kode || 'kegiatan').replace(/[^a-z0-9]+/gi, '-') : 'semua-kegiatan';
    const fileName = 'rekap-pengajuan-sipagu-' + S.TAHUN_ANGGARAN + '-' + slug + '.csv';
    const blob = new Blob(['\uFEFF' + lines.join('\r\n')], { type: 'text/csv;charset=utf-8;' });
    const url = URL.createObjectURL(blob);
    const a = document.createElement('a');
    a.href = url;
    a.download = fileName;
    document.body.appendChild(a);
    a.click();
    a.remove();
    window.setTimeout(function () { URL.revokeObjectURL(url); }, 1600);
    ui.showToast('File CSV rekap pengajuan berhasil dibuat.', 'success');
  }

  function preparePrint() {
    const el = document.getElementById('printDate');
    if (el) {
      el.textContent = new Date().toLocaleString('id-ID', { day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
    }
    const yEl = document.getElementById('printYear');
    if (yEl) yEl.textContent = String(S.TAHUN_ANGGARAN);
    if (S.pager) S.pager.showAll();
  }

  function printRekap() {
    preparePrint();
    window.print();
  }

  /* ------------------------------------------------------------------------
     Terima pengajuan di keuangan (AgroTrace) — dipakai di daftar & detail
     ------------------------------------------------------------------------ */

  async function submitTerimaPengajuan(pengajuanId, pjid, pumkid, jenis) {
    const data = await S.api('pengajuan.terima', {
      pengajuanId: pengajuanId,
      pjid: parseInt(pjid, 10) || 0,
      pumkid: parseInt(pumkid, 10) || 0,
      jenis: jenis || 'Keduanya'
    });
    S.portal = data;
    return data;
  }

  function focusPelacakan(pengajuanId) {
    S.accordionState['pengajuan-side:' + pengajuanId] = 'pelacakan';
    const target = '#/pengajuan/' + pengajuanId;
    if (location.hash === target) refresh();
    else navigate(target);
    ui.showToast('Pengajuan diterima di keuangan.', 'success');
  }

  function openTrackingModal(id) {
    const p = S.findPengajuan(id);
    const agro = (S.portal && S.portal.agrotrace) || {};
    const track = (agro.available && agro.tracking) ? agro.tracking[id] : null;
    if (!p || !track) {
      ui.showToast('Status tracking belum tersedia untuk pengajuan ini.', 'info');
      return;
    }
    const flow = ['Diterima Dikeuangan', 'Diproses Dikeuangan', 'Terbit SPBY', 'Validasi PPK', 'Cetak Kwitansi', 'Proses Pencairan', 'Dana Sudah Ada', 'Selesai'];
    const idx = flow.indexOf(track.status);
    const steps = flow.map(function (step, i) {
      let state = 'waiting';
      if (track.status === 'Selesai' || (idx !== -1 && i < idx)) state = 'done';
      else if (idx !== -1 && i === idx) state = 'active';
      const mark = state === 'done' ? icon('check', 12) : (state === 'active' ? '<span class="tstep__dot-inner"></span>' : '');
      return '<li class="tstep is-' + state + '"><span class="tstep__dot">' + mark + '</span><span>' + esc(step) + '</span></li>';
    }).join('');
    const agroBase = String(S.AGRO_URL || '/agrotrace/').replace(/\/?$/, '/');
    const content = '' +
      '<div class="tpop">' +
        '<div class="tpop__head"><span class="tpop__label">Status saat ini</span>' + views.agroStatusChip(track.status) + '</div>' +
        '<ol class="tpop__steps">' + steps + '</ol>' +
        '<div class="tpop__meta">' +
          '<div><span>LPJ</span><strong>' + esc(track.lpj || 'Belum Terlapor') + '</strong></div>' +
          '<div><span>Tanggal cair</span><strong>' + esc(track.tglcair || 'Belum Cair') + '</strong></div>' +
        '</div>' +
      '</div>';
    ui.openModal({
      title: 'Status Pengajuan',
      subtitle: esc(p.nomorSurat),
      size: 'sm',
      content: content,
      footer: '<button type="button" class="btn btn--ghost" data-action="close-modal">Tutup</button>' +
        '<a class="btn btn--primary" href="' + agroBase + 'trace/index/' + track.suratId + '">More ' + icon('arrowRight', 14) + '</a>'
    });
  }

  function openTerimaModal(id) {
    const p = S.findPengajuan(id);
    const keg = p ? S.findKegiatan(p.kegiatanId) : null;
    if (!p || !keg) return;
    const agro = (S.portal && S.portal.agrotrace) || null;
    if (!agro || !agro.available) {
      ui.openAlertModal({
        title: 'Modul Kelola Pengajuan belum tersambung',
        message: esc(agro && agro.message ? agro.message : 'Database AgroTrace belum dapat diakses.'),
        tone: 'ochre',
        icon: 'info'
      });
      return;
    }
    ui.openModal({
      title: 'Terima di Keuangan',
      subtitle: esc(p.nomorSurat) + ' · ' + esc(p.perihal),
      size: 'sm',
      content: '' +
        '<form id="terimaModalForm" novalidate>' +
          '<div id="terimaFormErrors" class="form-errors" hidden style="margin-bottom:12px"></div>' +
          '<div class="tracking-form">' + views.terimaFormHTML(keg, 'mdl', p.jenis) + '</div>' +
        '</form>',
      footer: '<button type="button" class="btn btn--ghost" data-action="close-modal">Batal</button>' +
        '<button type="submit" form="terimaModalForm" class="btn btn--primary" id="btnTerimaSubmit">' + icon('inbox', 15) + ' Terima ke Keuangan</button>'
    });
    const form = document.getElementById('terimaModalForm');
    if (!form) return;
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      const pjid = document.getElementById('mdlPjid').value;
      const pumkid = document.getElementById('mdlPumkid').value;
      const jenis = document.getElementById('mdlJenis').value;
      const errors = [];
      if (!pjid) errors.push('Pilih Penanggung Jawab (PJ).');
      if (!pumkid) errors.push('Pilih PUMK.');
      if (errors.length) { ui.showFormErrors('terimaFormErrors', errors); return; }
      const btn = document.getElementById('btnTerimaSubmit');
      ui.setBusy(btn, true, 'Menerima...');
      try {
        await submitTerimaPengajuan(id, pjid, pumkid, jenis);
        ui.closeModal();
        focusPelacakan(id);
      } catch (err) {
        ui.setBusy(btn, false);
        ui.showFormErrors('terimaFormErrors', (err.errors && err.errors.length) ? err.errors : [err.message || 'Gagal menerima pengajuan.']);
      }
    });
  }

  /* ------------------------------------------------------------------------
     Aksi terdelegasi
     ------------------------------------------------------------------------ */

  async function requestSwitchRole(role) {
    if (!role || !S.currentUser || !S.currentUser.canSwitchRole) return;
    if (role === S.currentUser.viewRole) return;
    const buttons = sidebarEl.querySelectorAll('[data-action="switch-role"]');
    buttons.forEach(function (b) { b.disabled = true; });
    try {
      const data = await S.api('auth.switchRole', { role: role });
      if (data && data.csrfToken) S.csrfToken = data.csrfToken;
      window.location.reload();
    } catch (err) {
      buttons.forEach(function (b) { b.disabled = b.classList.contains('is-active'); });
      ui.showToast((err && err.message) ? err.message : 'Gagal beralih mode peran.', 'error');
    }
  }

  function dispatchAction(action, el) {
    switch (action) {
      case 'toggle-mobile-nav':
        toggleMobileNav();
        break;
      case 'close-mobile-nav':
        closeMobileNav();
        break;
      case 'close-modal':
        ui.closeModal();
        break;
      case 'toggle-accordion':
        toggleAccordion(el);
        break;
      case 'switch-role':
        closeMobileNav();
        requestSwitchRole(el.getAttribute('data-role'));
        break;
      case 'open-help':
        closeMobileNav();
        ui.openHelpModal();
        break;
      case 'open-change-password':
        closeMobileNav();
        openChangePasswordModal();
        break;
      case 'logout':
        closeMobileNav();
        requestLogout();
        break;
      case 'set-kegiatan-view':
        if (views.setKegiatanView) views.setKegiatanView(el.getAttribute('data-view'));
        break;
      case 'new-kegiatan':
        S.formKegiatan.openKegiatanForm();
        break;
      case 'edit-kegiatan':
        S.formKegiatan.openKegiatanEditForm(el.getAttribute('data-id'));
        break;
      case 'delete-kegiatan':
        S.formKegiatan.requestDeleteKegiatan(el.getAttribute('data-id'));
        break;
      case 'add-rab':
        S.formKegiatan.openRabForm(el.getAttribute('data-kegiatan'), null);
        break;
      case 'import-rab':
        S.formKegiatan.openRabImportModal(el.getAttribute('data-kegiatan'));
        break;
      case 'edit-rab':
        S.formKegiatan.openRabForm(el.getAttribute('data-kegiatan'), el.getAttribute('data-id'));
        break;
      case 'delete-rab':
        S.formKegiatan.requestDeleteRab(el.getAttribute('data-kegiatan'), el.getAttribute('data-id'));
        break;
      case 'new-pengajuan':
        S.formPengajuan.open({ kegiatanId: el.getAttribute('data-kegiatan') || null });
        break;
      case 'terima-pengajuan':
        closeMobileNav();
        openTerimaModal(el.getAttribute('data-id'));
        break;
      case 'track-pengajuan':
        openTrackingModal(el.getAttribute('data-id'));
        break;
      case 'edit-pengajuan':
        S.formPengajuan.open({ editId: el.getAttribute('data-id') });
        break;
      case 'set-status':
        requestStatusChange(el.getAttribute('data-id'), el.getAttribute('data-status'));
        break;
      case 'delete-pengajuan':
        requestDeletePengajuan(el.getAttribute('data-id'));
        break;
      case 'new-realiasi':
        S.formRealisasi.open({
          kegiatanId: el.getAttribute('data-kegiatan') || null,
          pengajuanId: el.getAttribute('data-pengajuan') || null
        });
        break;
      case 'edit-realiasi':
        S.formRealisasi.open({ editId: el.getAttribute('data-id') });
        break;
      case 'delete-realiasi':
        S.formRealisasi.requestDelete(el.getAttribute('data-id'));
        break;
      case 'new-user':
        if (S.usersUI) S.usersUI.openUserForm(null);
        break;
      case 'edit-user':
        if (S.usersUI) S.usersUI.openUserForm(parseInt(el.getAttribute('data-id'), 10));
        break;
      case 'delete-user':
        if (S.usersUI) S.usersUI.requestDeleteUser(parseInt(el.getAttribute('data-id'), 10));
        break;
      case 'export-csv':
        exportRekapCSV();
        break;
      case 'print-page':
        printRekap();
        break;
      default:
        break;
    }
  }

  /* ------------------------------------------------------------------------
     Inisialisasi
     ------------------------------------------------------------------------ */

  function init() {
    sidebarEl.innerHTML = views.sidebarHTML(S.currentUser);
    renderRoute();

    document.addEventListener('click', function (e) {
      const actionEl = e.target.closest('[data-action]');
      if (actionEl) {
        if (actionEl.disabled) return;
        const action = actionEl.getAttribute('data-action');
        if (action !== 'toggle-mobile-nav') e.preventDefault();
        dispatchAction(action, actionEl);
        return;
      }

      const navLink = e.target.closest('#sidebar .nav-link');
      if (navLink) {
        closeMobileNav();
        return;
      }

      const row = e.target.closest('tr[data-href]');
      if (row) {
        if (e.target.closest('a, button, input, select, textarea, [data-action]')) return;
        if (window.getSelection && String(window.getSelection()).length) return;
        navigate(row.getAttribute('data-href'));
      }
    });

    mainEl.addEventListener('submit', async function (e) {
      const form = e.target.closest('#terimaFormInline');
      if (!form) return;
      e.preventDefault();
      const id = form.getAttribute('data-id');
      const pjid = document.getElementById('dtlPjid').value;
      const pumkid = document.getElementById('dtlPumkid').value;
      const jenis = document.getElementById('dtlJenis').value;
      const errors = [];
      if (!pjid) errors.push('Pilih Penanggung Jawab (PJ).');
      if (!pumkid) errors.push('Pilih PUMK.');
      if (errors.length) { ui.showFormErrors('terimaInlineErrors', errors); return; }
      const btn = form.querySelector('button[type="submit"]');
      ui.setBusy(btn, true, 'Menerima...');
      try {
        await submitTerimaPengajuan(id, pjid, pumkid, jenis);
        focusPelacakan(id);
      } catch (err) {
        ui.setBusy(btn, false);
        ui.showFormErrors('terimaInlineErrors', (err.errors && err.errors.length) ? err.errors : [err.message || 'Gagal menerima pengajuan.']);
      }
    });

    modalRoot.addEventListener('mousedown', function (e) {
      if (e.target && e.target.hasAttribute && e.target.hasAttribute('data-modal-backdrop')) ui.closeModal();
    });

    document.addEventListener('keydown', function (e) {
      if (e.key === 'Escape') {
        if (ui.isModalOpen()) {
          ui.closeModal();
          return;
        }
        if (document.body.classList.contains('nav-open')) {
          closeMobileNav();
          const btn = document.querySelector('[data-action="toggle-mobile-nav"]');
          if (btn) btn.focus();
        }
        return;
      }
      if (ui.isModalOpen()) ui.trapFocus(e);
    });

    window.addEventListener('hashchange', function () {
      if (ui.isModalOpen()) ui.closeModal();
      renderRoute();
    });

    window.addEventListener('beforeprint', preparePrint);
    window.addEventListener('afterprint', function () {
      if (S.pager) S.pager.reapplyAll();
    });

    // Kembali dari AgroTrace lewat tombol Back browser: muat ulang data agar status terbaru terbaca.
    window.addEventListener('pageshow', function (e) {
      if (e.persisted) window.location.reload();
    });

    const skip = document.getElementById('skipLink');
    if (skip) {
      skip.addEventListener('click', function () {
        mainEl.focus();
        mainEl.scrollIntoView({ block: 'start' });
      });
    }
  }

  /* ------------------------------------------------------------------------
     Boot: muat data dari API PHP + database SQL
     ------------------------------------------------------------------------ */

  let appInitialized = false;
  const bootScreen = document.getElementById('bootScreen');

  function showBootLoading() {
    if (!bootScreen) return;
    bootScreen.className = 'boot-screen';
    bootScreen.hidden = false;
    bootScreen.innerHTML =
      '<div class="boot-card">' +
        '<span class="boot-logo">' + S.logoSVG() + '</span>' +
        '<span class="boot-eyebrow">SIPAGU</span>' +
        '<h1>Menyiapkan Rekap Anggaran</h1>' +
        '<p>Memuat data kegiatan, RAB, dan pengajuan dari database...</p>' +
        '<span class="boot-spinner" aria-hidden="true"></span>' +
      '</div>';
  }

  function showBootError(message, detail) {
    if (!bootScreen) return;
    bootScreen.className = 'boot-screen is-error';
    bootScreen.hidden = false;
    bootScreen.innerHTML =
      '<div class="boot-card boot-card--error">' +
        '<span class="boot-logo">' + S.logoSVG() + '</span>' +
        '<span class="boot-eyebrow">SIPAGU</span>' +
        '<h1>Aplikasi belum dapat dimuat</h1>' +
        '<p class="boot-error-msg">' + esc(message) + '</p>' +
        '<div class="boot-help">' +
          '<strong>Yang perlu diperiksa:</strong>' +
          '<ul>' +
            '<li>Jalankan lewat web server PHP: <code>http://localhost/agrotrace/sipagu/</code>.</li>' +
            '<li>Pastikan Apache/Nginx dan MySQL berjalan dan database <code>sipagu</code> sudah diimpor.</li>' +
            '<li>Periksa host, nama database, username, dan password di <code>config.php</code>.</li>' +
          '</ul>' +
        '</div>' +
        (detail ? '<p class="boot-error-detail">' + esc(detail) + '</p>' : '') +
        '<button type="button" class="btn btn--primary" id="btnBootRetry">' + icon('rotateCcw', 16) + ' Coba Lagi</button>' +
      '</div>';
    const retry = document.getElementById('btnBootRetry');
    if (retry) retry.addEventListener('click', function () { boot(); });
  }

  function showLoginScreen(notice) {
    if (!bootScreen) return;
    bootScreen.className = 'auth-screen';
    bootScreen.hidden = false;
    bootScreen.innerHTML = '' +
      '<div class="auth-card">' +
        '<aside class="auth-aside">' +
          '<div class="auth-brand">' +
            '<span class="brand__mark">' + S.logoSVG() + '</span>' +
            '<div><strong>SIPAGU</strong><small>Rekap Anggaran Pertanian</small></div>' +
          '</div>' +
          '<h2>Satu akun untuk keuangan dan pengajuan.</h2>' +
          '<p>Kelola Keuangan (SIPAGU) dan Kelola Pengajuan (AgroTrace).</p>' +
          '<div class="auth-aside-foot">Tahun Anggaran ' + S.TAHUN_ANGGARAN + '</div>' +
        '</aside>' +
        '<section class="auth-form-side">' +
          '<span class="auth-eyebrow">Akses Pengguna</span>' +
          '<h1>Masuk ke Portal</h1>' +
          '<p class="auth-sub">Masuk dengan akun pengguna Anda.</p>' +
          (notice ? '<div class="auth-notice">' + icon('info', 16) + '<span>' + esc(notice) + '</span></div>' : '') +
          '<div id="loginError" class="auth-error" hidden>' + icon('alertTriangle', 16) + '<span></span></div>' +
          '<form id="loginForm" novalidate>' +
            '<div class="auth-field">' +
              '<label for="loginUsername">Username</label>' +
              '<input class="input" id="loginUsername" name="username" maxlength="50" autocomplete="username" placeholder="Masukkan username" autocapitalize="none" spellcheck="false">' +
            '</div>' +
            '<div class="auth-field">' +
              '<label for="loginPassword">Kata sandi</label>' +
              '<div class="auth-password-wrap">' +
                '<input class="input" id="loginPassword" name="password" type="password" maxlength="200" autocomplete="current-password" placeholder="Masukkan kata sandi">' +
                '<button type="button" class="auth-pass-toggle" id="loginPassToggle" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi">' + icon('eye', 18) + '</button>' +
              '</div>' +
            '</div>' +
            '<button type="submit" class="btn btn--primary auth-submit" id="btnLogin">' + icon('logIn', 17) + ' Masuk</button>' +
          '</form>' +
          '<div class="auth-secure-note">' + icon('lock', 15) + '<span>Kata sandi dilindungi enkripsi bcrypt.</span></div>' +
        '</section>' +
      '</div>';

    const form = document.getElementById('loginForm');
    const userInput = document.getElementById('loginUsername');
    const passInput = document.getElementById('loginPassword');
    const errorBox = document.getElementById('loginError');
    const errorText = errorBox ? errorBox.querySelector('span') : null;
    const btn = document.getElementById('btnLogin');
    const toggle = document.getElementById('loginPassToggle');

    function showError(message) {
      if (!errorBox || !errorText) return;
      errorText.textContent = message;
      errorBox.hidden = false;
    }

    if (toggle) {
      toggle.addEventListener('click', function () {
        const show = passInput.type === 'password';
        passInput.type = show ? 'text' : 'password';
        toggle.innerHTML = icon(show ? 'eyeOff' : 'eye', 18);
        toggle.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        toggle.setAttribute('title', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
        passInput.focus();
      });
    }

    if (form) {
      form.addEventListener('submit', async function (e) {
        e.preventDefault();
        if (errorBox) errorBox.hidden = true;
        const username = userInput.value.trim();
        const password = passInput.value;
        if (!username || !password) {
          showError('Username dan kata sandi wajib diisi.');
          if (!username) userInput.focus();
          else passInput.focus();
          return;
        }
        ui.setBusy(btn, true, 'Memeriksa...');
        try {
          const data = await S.api('auth.login', { username: username, password: password });
          S.csrfToken = data.csrfToken || '';
          S.currentUser = data.user;
          await loadAppData();
        } catch (err) {
          ui.setBusy(btn, false);
          const message = (err.errors && err.errors.length) ? err.errors[0] : (err.message || 'Gagal masuk. Silakan coba lagi.');
          showError(message);
          passInput.value = '';
          passInput.focus();
        }
      });
    }

    window.setTimeout(function () {
      if (userInput && userInput.offsetParent !== null) userInput.focus({ preventScroll: true });
    }, 80);
  }

  /* Tujuan kembali setelah login (?next=/agrotrace/...) — hanya path relatif aman. */
  function safeNextUrl() {
    try {
      const next = new URLSearchParams(window.location.search).get('next');
      if (!next) return null;
      if (next.charAt(0) !== '/' || next.charAt(1) === '/' || next.indexOf('\\') !== -1) return null;
      return window.location.origin + next;
    } catch (e) {
      return null;
    }
  }

  function redirectToMainLogin() {
    const next = location.pathname + location.search + (location.hash || '#/kegiatan');
    window.location.href = S.AGRO_URL + '?next=' + encodeURIComponent(next);
  }

  let passwordFromQueryOpened = false;
  function openPasswordFromQuery() {
    try {
      const params = new URLSearchParams(window.location.search);
      if (params.get('ubah-sandi') === '1' && !passwordFromQueryOpened) {
        passwordFromQueryOpened = true;
        params.delete('ubah-sandi');
        const qs = params.toString();
        window.history.replaceState(null, '', window.location.pathname + (qs ? '?' + qs : '') + window.location.hash);
        window.setTimeout(function () { openChangePasswordModal(); }, 180);
      }
    } catch (e) { /* abaikan */ }
  }

  async function loadAppData() {
    showBootLoading();
    try {
      const data = await S.api('bootstrap');
      S.applyData(data);
      try {
        S.portal = await S.api('portal.summary');
      } catch (portalErr) {
        S.portal = null;
      }
      const nextUrl = safeNextUrl();
      if (nextUrl) {
        window.location.href = nextUrl;
        return;
      }
      if (bootScreen) {
        bootScreen.hidden = true;
        bootScreen.className = 'boot-screen';
        bootScreen.innerHTML = '';
      }
      if (!appInitialized) {
        init();
        appInitialized = true;
      } else {
        sidebarEl.innerHTML = views.sidebarHTML(S.currentUser);
        updateSidebarCounts();
        refresh();
      }
      openPasswordFromQuery();
    } catch (err) {
      if (err.status === 401) {
        S.currentUser = null;
        S.csrfToken = '';
        redirectToMainLogin();
      } else {
        const detail = (err.errors && err.errors.length) ? err.errors.join(' ') : '';
        showBootError(err.message || 'Terjadi kesalahan saat memuat data.', detail);
      }
    }
  }

  async function boot() {
    showBootLoading();
    if (location.protocol === 'file:') {
      showBootError('SIPAGU harus dijalankan melalui web server PHP, bukan dibuka langsung sebagai berkas.');
      return;
    }
    try {
      const status = await S.api('auth.status');
      S.csrfToken = status.csrfToken || '';
      if (!status.authenticated) {
        S.currentUser = null;
        redirectToMainLogin();
        return;
      }
      if (status.tahunAnggaran) {
        S.tahunAnggaran = Number(status.tahunAnggaran);
        S.TAHUN_ANGGARAN = Number(status.tahunAnggaran);
      }
      S.currentUser = status.user;
      await loadAppData();
    } catch (err) {
      const detail = (err.errors && err.errors.length) ? err.errors.join(' ') : '';
      showBootError(err.message || 'Terjadi kesalahan saat memuat data.', detail);
    }
  }

  async function requestLogout() {
    try { await S.api('auth.logout', {}); } catch (err) { /* sesi mungkin sudah berakhir */ }
    S.currentUser = null;
    S.csrfToken = '';
    S.db = { kegiatan: [], pengajuan: [], realisasiFisik: [] };
    S.portal = null;
    S.accordionState = {};
    if (ui.isModalOpen()) ui.closeModal();
    closeMobileNav();
    window.location.href = S.AGRO_URL;
  }

  function openChangePasswordModal() {
    ui.openModal({
      title: 'Ubah Kata Sandi',
      subtitle: 'Minimal 8 karakter.',
      size: 'sm',
      content: '' +
        '<form id="changePasswordForm" novalidate autocomplete="off">' +
          '<div id="cpErrors" class="form-errors" hidden style="margin-bottom:14px"></div>' +
          '<div class="field"><label for="cpCurrent">Kata sandi saat ini <span class="req">*</span></label><input class="input" id="cpCurrent" type="password" maxlength="200" autocomplete="current-password"></div>' +
          '<div class="field" style="margin-top:12px"><label for="cpNew">Kata sandi baru <span class="req">*</span></label><input class="input" id="cpNew" type="password" maxlength="200" autocomplete="new-password"><span class="field-hint">Minimal 8 karakter dan berbeda dari kata sandi saat ini.</span></div>' +
          '<div class="field" style="margin-top:12px"><label for="cpConfirm">Ulangi kata sandi baru <span class="req">*</span></label><input class="input" id="cpConfirm" type="password" maxlength="200" autocomplete="new-password"></div>' +
        '</form>',
      footer: '<button type="button" class="btn btn--ghost" data-action="close-modal">Batal</button>' +
        '<button type="submit" form="changePasswordForm" class="btn btn--primary" id="btnSavePassword">' + icon('key', 15) + ' Simpan Kata Sandi</button>'
    });

    const form = document.getElementById('changePasswordForm');
    if (!form) return;
    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      const current = document.getElementById('cpCurrent').value;
      const next = document.getElementById('cpNew').value;
      const confirm = document.getElementById('cpConfirm').value;
      const errors = [];
      if (!current) errors.push('Kata sandi saat ini wajib diisi.');
      if (next.length < 8) errors.push('Kata sandi baru minimal 8 karakter.');
      if (next !== confirm) errors.push('Konfirmasi kata sandi baru tidak cocok.');
      if (next !== '' && next === current) errors.push('Kata sandi baru harus berbeda dari kata sandi saat ini.');
      if (errors.length) {
        ui.showFormErrors('cpErrors', errors);
        return;
      }
      const btn = document.getElementById('btnSavePassword');
      ui.setBusy(btn, true, 'Menyimpan...');
      try {
        const data = await S.api('auth.changePassword', { currentPassword: current, newPassword: next, confirmPassword: confirm });
        if (data && data.csrfToken) S.csrfToken = data.csrfToken;
        ui.closeModal();
        ui.showToast('Kata sandi berhasil diubah.', 'success');
      } catch (err) {
        if (err.status === 401) return;
        ui.setBusy(btn, false);
        ui.showFormErrors('cpErrors', (err.errors && err.errors.length) ? err.errors : [err.message]);
      }
    });
  }

  S.onUnauthorized = function (message) {
    S.currentUser = null;
    S.csrfToken = '';
    S.db = { kegiatan: [], pengajuan: [], realisasiFisik: [] };
    S.portal = null;
    S.accordionState = {};
    closeMobileNav();
    window.setTimeout(function () {
      if (ui.isModalOpen()) ui.closeModal();
      redirectToMainLogin();
    }, 40);
  };

  /* ------------------------------------------------------------------------
     Mulai aplikasi
     ------------------------------------------------------------------------ */

  function start() {
    boot();
  }

  S.navigate = navigate;
  S.refresh = refresh;
  S.renderRoute = renderRoute;
  S.app = {
    renderRoute: renderRoute,
    navigate: navigate,
    refresh: refresh,
    exportRekapCSV: exportRekapCSV,
    preparePrint: preparePrint,
    boot: boot
  };

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', start);
  else start();
})();
