/* ==========================================================================
   SIPAGU — forms-realiasi.js
   Form realisasi fisik (penggunaan anggaran fisik) dari amplop pengajuan
   atau langsung dari total realisasi/dana dicairkan kegiatan.
   ========================================================================== */
(function () {
  'use strict';

  const S = window.SIPAGU;
  if (!S) return;

  const icon = S.icon;
  const esc = S.esc;
  const ui = S.ui;
  const fmtRp = S.fmtRp;
  const fmtPct = S.fmtPct;
  const clamp = S.clamp;
  const parseRupiahInput = S.parseRupiahInput;
  const formatRupiahInput = S.formatRupiahInput;

  function findRealisasi(id) {
    return S.getRealisasiFisikList().find(function (r) { return r.id === id; }) || null;
  }

  function sumJumlah(list) {
    return list.reduce(function (sum, r) { return sum + S.num(r.jumlah); }, 0);
  }

  /**
   * Konteks saldo terkini. Bila existingId diisi (mode edit), transaksi yang
   * sedang diedit dikeluarkan dari perhitungan ketersediaan.
   */
  function buildContext(keg, existingId) {
    const stats = S.getKegiatanStats(keg);
    const danaDicairkan = stats.dicairkanTotal;
    const rows = S.getRealisasiFisikList().filter(function (r) { return r.kegiatanId === keg.id; });
    const fisikLain = sumJumlah(rows.filter(function (r) { return r.id !== existingId; }));
    const saldoKas = danaDicairkan - fisikLain;
    const envs = stats.ledger
      .filter(function (e) { return e.p.status === 'dicairkan'; })
      .map(function (e) {
        const spent = sumJumlah(rows.filter(function (r) { return r.pengajuanId === e.p.id && r.id !== existingId; }));
        return { p: e.p, amount: e.amount, terpakai: spent, sisa: e.amount - spent };
      });
    return { danaDicairkan: danaDicairkan, fisikLain: fisikLain, saldoKas: saldoKas, envs: envs };
  }

  function open(options) {
    const opts = options || {};
    const editing = opts.editId ? findRealisasi(opts.editId) : null;
    if (opts.editId && !editing) {
      ui.showToast('Realisasi fisik tidak ditemukan.', 'error');
      return;
    }

    let keg = null;
    if (editing) {
      keg = S.findKegiatan(editing.kegiatanId);
    } else if (opts.pengajuanId) {
      const pj = S.findPengajuan(opts.pengajuanId);
      if (pj) keg = S.findKegiatan(pj.kegiatanId);
    } else if (opts.kegiatanId) {
      keg = S.findKegiatan(opts.kegiatanId);
    }
    if (!keg) {
      ui.showToast('Kegiatan tidak ditemukan.', 'error');
      return;
    }

    const ctx0 = buildContext(keg, editing ? editing.id : null);
    if (!editing && ctx0.saldoKas <= 0) {
      ui.showToast('Belum ada saldo kas di tangan pada kegiatan ini. Dana fisik tersedia setelah pengajuan dicairkan dan belum habis digunakan.', 'info');
      return;
    }

    const model = {
      id: editing ? editing.id : null,
      kegiatanId: keg.id,
      tanggal: editing ? editing.tanggal : S.todayISO(),
      uraian: editing ? editing.uraian : '',
      jumlah: editing ? S.num(editing.jumlah) : 0,
      catatan: editing ? (editing.catatan || '') : '',
      mode: editing ? (editing.pengajuanId ? 'amplop' : 'langsung') : 'langsung',
      pengajuanId: editing ? (editing.pengajuanId || '') : ''
    };

    if (!editing) {
      const pre = opts.pengajuanId;
      const preEnv = pre ? ctx0.envs.find(function (e) { return e.p.id === pre && e.sisa > 0; }) : null;
      const firstEnv = ctx0.envs.find(function (e) { return e.sisa > 0; });
      if (preEnv) {
        model.mode = 'amplop';
        model.pengajuanId = preEnv.p.id;
      } else if (firstEnv && ctx0.saldoKas > 0) {
        model.mode = 'amplop';
        model.pengajuanId = firstEnv.p.id;
      } else {
        model.mode = 'langsung';
        model.pengajuanId = '';
      }
    }

    const content = '' +
      '<form id="realisasiForm" novalidate autocomplete="off">' +
        '<div class="form-layout">' +
          '<div class="form-main">' +
            '<div id="rfErrors" class="form-errors" hidden></div>' +
            '<section class="form-section">' +
              '<div class="form-section__head"><span class="step-no">1</span><div><h3>Rincian Penggunaan Fisik</h3><p>Catat uang yang benar-benar dikeluarkan dari dana kegiatan yang sudah dicairkan.</p></div></div>' +
              '<div class="field-grid">' +
                '<div class="field"><label for="rfTanggal">Tanggal Penggunaan <span class="req">*</span></label><input class="input" id="rfTanggal" type="date" value="' + esc(model.tanggal) + '"></div>' +
                '<div class="field"><label for="rfJumlah">Jumlah <span class="req">*</span></label><div class="input-affix"><span class="prefix">Rp</span><input class="input" id="rfJumlah" inputmode="numeric" placeholder="0" value="' + (model.jumlah > 0 ? formatRupiahInput(model.jumlah) : '') + '"></div></div>' +
                '<div class="field field--span2"><label for="rfUraian">Uraian / Kebutuhan <span class="req">*</span></label><input class="input" id="rfUraian" maxlength="200" placeholder="cth. Pembelian perlengkapan lapangan / talangan kebutuhan lain" value="' + esc(model.uraian) + '"></div>' +
                '<div class="field field--span2"><label for="rfCatatan">Catatan Tambahan</label><input class="input" id="rfCatatan" maxlength="255" placeholder="Opsional — misalnya nama toko, penerima, atau keperluan" value="' + esc(model.catatan) + '"></div>' +
              '</div>' +
            '</section>' +
            '<section class="form-section">' +
              '<div class="form-section__head"><span class="step-no">2</span><div><h3>Sumber Pengambilan</h3><p>Pilih dari amplop pengajuan tertentu atau langsung dari total realisasi (dana dicairkan) kegiatan.</p></div></div>' +
              '<div class="status-choice" role="radiogroup" aria-label="Sumber pengambilan anggaran">' +
                '<label class="status-option">' +
                  '<input type="radio" name="rfMode" value="amplop"' + (model.mode === 'amplop' ? ' checked' : '') + '>' +
                  '<span class="status-option__box">' + icon('wallet', 17) + '<span><strong>Dari Amplop Pengajuan</strong><small>Ambil dari satu surat pengajuan berstatus Dicairkan. Saldo amplop surat tersebut berkurang.</small></span></span>' +
                '</label>' +
                '<label class="status-option">' +
                  '<input type="radio" name="rfMode" value="langsung"' + (model.mode === 'langsung' ? ' checked' : '') + '>' +
                  '<span class="status-option__box">' + icon('coins', 17) + '<span><strong>Langsung dari Total Realisasi</strong><small>Kurangi total dana dicairkan kegiatan tanpa memilih amplop.</small></span></span>' +
                '</label>' +
              '</div>' +
              '<div id="rfEnvelopeWrap" style="margin-top:14px">' +
                '<div class="field"><label for="rfPengajuan">Pilih Amplop Pengajuan <span class="req">*</span></label><div class="select-wrap"><select class="input" id="rfPengajuan"></select></div><span class="field-hint" id="rfEnvelopeHint"></span></div>' +
              '</div>' +
              '<div id="rfDirectNote" class="callout callout--blue" style="margin-top:14px">' + icon('info', 17) + '<div id="rfDirectText"></div></div>' +
            '</section>' +
          '</div>' +
          '<aside class="form-aside" aria-label="Ringkasan saldo setelah penggunaan">' +
            '<div class="summary-card" id="rfSummaryCard">' +
              '<div class="summary-card__head">' +
                '<span class="summary-card__eyebrow">Ringkasan Otomatis</span>' +
                '<h3>Saldo Setelah Penggunaan</h3>' +
                '<p id="rfSummaryKeg">' + esc(keg.kode + ' · ' + keg.nama) + '</p>' +
              '</div>' +
              '<div class="sum-block"><div class="sum-row"><span>Dana Dicairkan</span></div><strong class="sum-value" id="rfSumDana">—</strong></div>' +
              '<div class="sum-block"><div class="sum-row"><span id="rfSumFisikLabel">Realisasi Fisik Tercatat</span></div><strong class="sum-value" id="rfSumFisik" style="font-size:19px">—</strong></div>' +
              '<div class="sum-block"><div class="sum-row"><span id="rfSumAvailLabel">Tersedia</span></div><strong class="sum-value" id="rfSumAvail" style="font-size:19px">—</strong></div>' +
              '<div class="sum-block sum-block--highlight"><div class="sum-row"><span>Jumlah Penggunaan Ini</span></div><strong class="sum-value" id="rfSumJumlah">Rp 0</strong></div>' +
              '<div class="sum-rule"></div>' +
              '<div class="sum-sisa-row">' +
                '<div class="sum-sisa-label"><span id="rfSumAfterLabel">Sisa Setelah Penggunaan</span><span id="rfSumAfterNote"></span></div>' +
                '<strong class="sum-value sum-value--sisa" id="rfSumAfter">—</strong>' +
                '<p class="sum-note" id="rfSumNote">Saldo dihitung otomatis dari dana yang sudah dicairkan.</p>' +
              '</div>' +
            '</div>' +
          '</aside>' +
        '</div>' +
      '</form>';

    ui.openModal({
      title: editing ? 'Edit Realisasi Fisik' : 'Catat Realisasi Fisik',
      subtitle: 'Kegiatan: <strong>' + esc(keg.kode) + '</strong> · ' + esc(keg.nama),
      size: 'lg',
      content: content,
      footer: '<button type="button" class="btn btn--ghost" data-action="close-modal">Batal</button>' +
        '<button type="submit" form="realisasiForm" class="btn btn--primary" id="btnSaveRealisasi">' + icon('check', 16) + (editing ? ' Simpan Perubahan' : ' Simpan Realisasi') + '</button>'
    });

    bind(model, editing);
  }

  function bind(model, editing) {
    const form = document.getElementById('realisasiForm');
    if (!form) return;
    const keg = S.findKegiatan(model.kegiatanId);
    const $ = function (id) { return document.getElementById(id); };
    const tanggalInput = $('rfTanggal');
    const jumlahInput = $('rfJumlah');
    const uraianInput = $('rfUraian');
    const catatanInput = $('rfCatatan');
    const select = $('rfPengajuan');
    const envWrap = $('rfEnvelopeWrap');
    const directNote = $('rfDirectNote');
    const directText = $('rfDirectText');
    const envHint = $('rfEnvelopeHint');
    const summaryCard = $('rfSummaryCard');
    const radios = Array.prototype.slice.call(form.querySelectorAll('input[name="rfMode"]'));

    function readForm() {
      model.tanggal = tanggalInput.value;
      model.uraian = uraianInput.value;
      model.jumlah = parseRupiahInput(jumlahInput.value);
      model.catatan = catatanInput.value;
      const checked = form.querySelector('input[name="rfMode"]:checked');
      model.mode = checked ? checked.value : 'langsung';
      if (model.mode === 'amplop') model.pengajuanId = select.value;
    }

    function renderEnvelopeOptions(ctx) {
      if (model.mode === 'amplop') {
        let current = ctx.envs.find(function (e) { return e.p.id === model.pengajuanId && e.sisa > 0; });
        if (!current) {
          const first = ctx.envs.find(function (e) { return e.sisa > 0; });
          current = first || null;
          model.pengajuanId = current ? current.p.id : '';
        }
      }
      const opts = ['<option value="">Pilih amplop pengajuan…</option>'];
      ctx.envs.forEach(function (env) {
        const selected = env.p.id === model.pengajuanId ? ' selected' : '';
        const disabled = env.sisa <= 0 && !selected ? ' disabled' : '';
        opts.push('<option value="' + env.p.id + '"' + selected + disabled + '>' +
          esc(env.p.nomorSurat) + ' — sisa ' + fmtRp(Math.max(0, env.sisa)) + '</option>');
      });
      select.innerHTML = opts.join('');
      select.value = model.pengajuanId || '';
    }

    function refresh() {
      const ctx = buildContext(keg, editing ? editing.id : null);
      renderEnvelopeOptions(ctx);

      const isAmplop = model.mode === 'amplop';
      envWrap.hidden = !isAmplop;
      directNote.hidden = isAmplop;

      let available = 0;
      let env = null;
      let note = '';
      if (isAmplop) {
        env = ctx.envs.find(function (e) { return e.p.id === model.pengajuanId; }) || null;
        const envSisa = env ? Math.max(0, env.sisa) : 0;
        const limitedByKas = ctx.saldoKas < envSisa;
        available = env ? Math.min(envSisa, ctx.saldoKas) : 0;
        if (!env) {
          envHint.textContent = 'Tidak ada amplop pengajuan dicairkan yang masih memiliki saldo. Gunakan opsi Langsung atau catat pengajuan/pencairan terlebih dahulu.';
        } else {
          envHint.textContent = 'Sisa amplop: ' + fmtRp(envSisa) + ' · Saldo kas kegiatan: ' + fmtRp(ctx.saldoKas) + '.';
        }
        $('rfSumAvailLabel').textContent = 'Tersedia (Amplop / Kas)';
        $('rfSumAfterLabel').textContent = 'Sisa Amplop Setelah Penggunaan';
        note = !env
          ? 'Pilih amplop pengajuan yang masih memiliki saldo.'
          : (limitedByKas
            ? 'Saldo kas di tangan lebih kecil dari sisa amplop karena sudah ada penggunaan langsung. Maksimal pengambilan mengikuti saldo kas.'
            : 'Sisa amplop = nilai amplop dikurangi seluruh penggunaan fisik dari amplop ini.');
      } else {
        available = ctx.saldoKas;
        $('rfSumAvailLabel').textContent = 'Saldo Kas Tersedia';
        $('rfSumAfterLabel').textContent = 'Saldo Kas Setelah Penggunaan';
        note = 'Penggunaan langsung mengurangi saldo kas di tangan tanpa mengubah saldo masing-masing amplop pengajuan.';
      }

      const jumlah = Math.max(0, S.num(model.jumlah));
      const after = available - jumlah;
      const negative = after < -0.5;

      $('rfSumFisikLabel').textContent = editing ? 'Realisasi Fisik Lainnya' : 'Realisasi Fisik Tercatat';
      $('rfSumDana').textContent = fmtRp(ctx.danaDicairkan);
      $('rfSumFisik').textContent = fmtRp(ctx.fisikLain);
      $('rfSumAvail').textContent = fmtRp(Math.max(0, available));
      $('rfSumJumlah').textContent = fmtRp(jumlah);
      $('rfSumAfter').textContent = fmtRp(after);
      $('rfSumAfter').classList.toggle('sum-value--negative', negative);
      summaryCard.classList.toggle('is-negative', negative);
      $('rfSumAfterNote').textContent = negative ? 'Melebihi saldo' : (available > 0 ? fmtPct((Math.max(0, after) / available) * 100) + ' tersedia' : '—');
      $('rfSumNote').textContent = (editing ? 'Ketersediaan dihitung tanpa memperhitungkan transaksi yang sedang diedit. ' : '') + note;

      if (isAmplop) {
        directText.textContent = '';
      } else if (ctx.danaDicairkan <= 0) {
        directText.innerHTML = '<strong>Belum ada dana dicairkan.</strong> Realisasi fisik langsung dapat dicatat setelah ada pengajuan yang dicairkan.';
      } else {
        directText.innerHTML = 'Penggunaan ini akan mengurangi <strong>saldo kas di tangan</strong> kegiatan tanpa memilih amplop. Saldo kas tersedia: <strong>' + fmtRp(Math.max(0, ctx.saldoKas)) + '</strong>.';
      }
    }

    jumlahInput.addEventListener('input', function () {
      jumlahInput.value = formatRupiahInput(jumlahInput.value);
      readForm();
      refresh();
    });
    select.addEventListener('change', function () {
      readForm();
      refresh();
    });
    radios.forEach(function (radio) {
      radio.addEventListener('change', function () {
        readForm();
        refresh();
      });
    });
    [tanggalInput, uraianInput, catatanInput].forEach(function (el) {
      el.addEventListener('input', readForm);
      el.addEventListener('change', readForm);
    });

    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      readForm();
      const errors = [];
      if (!model.tanggal) errors.push('Tanggal penggunaan wajib diisi.');
      else if (!S.isValidISODate(model.tanggal)) errors.push('Format tanggal penggunaan tidak valid.');
      if (!String(model.uraian || '').trim()) errors.push('Uraian penggunaan wajib diisi.');
      if (!(model.jumlah > 0)) errors.push('Jumlah penggunaan harus lebih dari 0.');

      const ctx = buildContext(keg, editing ? editing.id : null);
      if (model.mode === 'amplop') {
        const env = ctx.envs.find(function (x) { return x.p.id === model.pengajuanId; });
        if (!env) {
          errors.push('Pilih amplop pengajuan yang akan digunakan.');
        } else if (env.sisa <= 0) {
          errors.push('Amplop pengajuan yang dipilih sudah habis terpakai.');
        } else if (model.jumlah > env.sisa) {
          errors.push('Jumlah (' + fmtRp(model.jumlah) + ') melebihi sisa amplop pengajuan (' + fmtRp(env.sisa) + ').');
        }
        if (model.jumlah > ctx.saldoKas) {
          errors.push('Jumlah (' + fmtRp(model.jumlah) + ') melebihi saldo kas di tangan kegiatan (' + fmtRp(Math.max(0, ctx.saldoKas)) + ').');
        }
      } else if (model.jumlah > ctx.saldoKas) {
        errors.push('Jumlah (' + fmtRp(model.jumlah) + ') melebihi saldo kas di tangan kegiatan (' + fmtRp(Math.max(0, ctx.saldoKas)) + ').');
      }

      if (errors.length) {
        ui.showFormErrors('rfErrors', errors);
        return;
      }

      const payload = {
        id: editing ? editing.id : null,
        kegiatanId: keg.id,
        pengajuanId: model.mode === 'amplop' ? model.pengajuanId : null,
        tanggal: model.tanggal,
        uraian: String(model.uraian).trim(),
        jumlah: Math.round(model.jumlah),
        catatan: String(model.catatan || '').trim()
      };

      const btn = $('btnSaveRealisasi');
      ui.setBusy(btn, true, 'Menyimpan...');
      try {
        const data = await S.api('realisasi.save', payload);
        S.applyData(data);
        ui.closeModal();
        S.refresh();
        ui.showToast(editing ? 'Perubahan realisasi fisik berhasil disimpan.' : 'Realisasi fisik berhasil dicatat.', 'success');
      } catch (err) {
        if (err.status === 401) return;
        ui.setBusy(btn, false);
        ui.showFormErrors('rfErrors', (err.errors && err.errors.length) ? err.errors : [err.message]);
      }
    });

    refresh();
  }

  function requestDelete(id) {
    const rec = findRealisasi(id);
    if (!rec) {
      ui.showToast('Realisasi fisik tidak ditemukan.', 'error');
      return;
    }
    const keg = S.findKegiatan(rec.kegiatanId);
    const pj = rec.pengajuanId ? S.findPengajuan(rec.pengajuanId) : null;
    const effect = rec.pengajuanId
      ? 'Saldo amplop pengajuan <strong>' + esc(pj ? pj.nomorSurat : '—') + '</strong> dan saldo kas di tangan kegiatan <strong>' + esc(keg ? keg.nama : '—') + '</strong> akan bertambah <strong>' + fmtRp(rec.jumlah) + '</strong>.'
      : 'Saldo kas di tangan kegiatan <strong>' + esc(keg ? keg.nama : '—') + '</strong> akan bertambah <strong>' + fmtRp(rec.jumlah) + '</strong> karena penggunaan langsung dibatalkan.';
    ui.confirmAction({
      title: 'Hapus realisasi fisik?',
      message: 'Penggunaan <strong>' + esc(rec.uraian) + '</strong> sebesar <strong>' + fmtRp(rec.jumlah) + '</strong> akan dihapus permanen.',
      detail: effect,
      confirmText: 'Ya, Hapus Realisasi',
      tone: 'danger',
      onConfirm: async function () {
        try {
          const data = await S.api('realisasi.delete', { id: id });
          S.applyData(data);
          S.refresh();
          ui.showToast('Realisasi fisik berhasil dihapus.', 'success');
        } catch (err) {
          if (err.status === 401) return;
          ui.openAlertModal({
            title: 'Gagal menghapus realisasi fisik',
            message: 'Realisasi fisik tidak dapat dihapus oleh server.',
            items: (err.errors && err.errors.length) ? err.errors : [err.message],
            tone: 'danger',
            icon: 'alertTriangle'
          });
        }
      }
    });
  }

  S.formRealisasi = {
    open: open,
    requestDelete: requestDelete,
    buildContext: buildContext
  };
})();
