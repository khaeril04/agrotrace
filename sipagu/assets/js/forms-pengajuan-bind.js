/* ==========================================================================
   SIPAGU — forms-pengajuan-bind.js
   Logika interaktif formulir pengajuan: ringkasan otomatis, validasi, simpan.
   ========================================================================== */
(function () {
  'use strict';

  const S = window.SIPAGU;
  if (!S) return;

  const ui = S.ui;
  const fmtRp = S.fmtRp;
  const fmtPct = S.fmtPct;
  const fmtQty = S.fmtQty;
  const clamp = S.clamp;

  function bind(model, editing) {
    const form = document.getElementById('pengajuanForm');
    const itemsEl = document.getElementById('pjItems');
    const btnAdd = document.getElementById('btnAddPjItem');
    const kegSelect = document.getElementById('pjKegiatan');
    const summaryCard = document.getElementById('pjSummaryCard');
    const fileInput = document.getElementById('pjFile');
    const fileStatus = document.getElementById('pjFileStatus');
    const fileResult = document.getElementById('pjFileResult');
    if (!form || !itemsEl) return;

    const rowHTML = S.formPengajuan.itemRowHTML;

    /* ---- Upload surat pengajuan (opsional) ---- */
    function fileToBase64(file) {
      return new Promise(function (resolve, reject) {
        const reader = new FileReader();
        reader.onload = function () {
          const s = String(reader.result || '');
          const i = s.indexOf(',');
          resolve(i !== -1 ? s.slice(i + 1) : s);
        };
        reader.onerror = function () { reject(new Error('Berkas tidak dapat dibaca.')); };
        reader.readAsDataURL(file);
      });
    }

    function matchTokens(text) {
      const stop = { yang: 1, dan: 1, di: 1, ke: 1, dari: 1, untuk: 1, dalam: 1, rangka: 1, pada: 1, atau: 1, dengan: 1, the: 1, and: 1, of: 1, x: 1, kali: 1, org: 1, oh: 1 };
      return String(text || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').split(' ').filter(function (w) { return w.length > 2 && !stop[w]; });
    }

    function matchScore(parsedText, rabName) {
      const A = matchTokens(parsedText);
      const B = matchTokens(rabName);
      if (!A.length || !B.length) return 0;
      const set = {};
      A.forEach(function (w) { set[w] = true; });
      let hits = 0;
      B.forEach(function (w) { if (set[w]) hits += 1; });
      if (hits === 0) return 0;
      if (hits < 2 && B.length > 1) return 0.2;
      return hits / B.length;
    }

    function applyExtracted(res) {
      const ex = (res && res.extracted) || {};
      const keg = getKeg();
      const nomorEl = document.getElementById('pjNomor');
      const tanggalEl = document.getElementById('pjTanggal');
      const perihalEl = document.getElementById('pjPerihal');
      if (ex.nomor && nomorEl) { nomorEl.value = String(ex.nomor).slice(0, 80); model.nomorSurat = nomorEl.value; }
      if (ex.tanggal && tanggalEl && /^\d{4}-\d{2}-\d{2}$/.test(ex.tanggal)) { tanggalEl.value = ex.tanggal; model.tanggal = ex.tanggal; }
      if (ex.keperluan && perihalEl) { perihalEl.value = String(ex.keperluan).slice(0, 200); model.perihal = perihalEl.value; }
      if (ex.jenis && ['Dinas', 'NDinas', 'Keduanya'].indexOf(ex.jenis) !== -1) model.jenis = ex.jenis;

      let matched = 0;
      if (keg && Array.isArray(ex.items) && ex.items.length && Array.isArray(keg.rab) && keg.rab.length) {
        const usage = getUsage();
        const picked = [];
        const usedRab = {};
        ex.items.forEach(function (it) {
          let best = null;
          let bestScore = 0;
          (keg.rab || []).forEach(function (r) {
            if (usedRab[r.id]) return;
            const used = usage.get(r.id) || { volume: 0 };
            if (S.num(r.volume) - used.volume <= 1e-9) return;
            let sc = matchScore(it.uraian, r.uraian);
            if (sc <= 0) return;
            if (it.satuan && r.satuan && String(it.satuan).toLowerCase() === String(r.satuan).toLowerCase()) sc += 0.08;
            if (sc > bestScore) { bestScore = sc; best = r; }
          });
          if (best && bestScore >= 0.5) {
            const used = usage.get(best.id) || { volume: 0 };
            const rem = Math.max(0, S.num(best.volume) - used.volume);
            const vol = Math.min(Number(it.volume) || 0, rem);
            if (vol > 0) {
              usedRab[best.id] = true;
              const prior = picked.find(function (p) { return p.rabItemId === best.id; });
              if (prior) prior.volume = Number(prior.volume) + vol;
              else picked.push({ rabItemId: best.id, volume: vol });
            }
          }
        });
        if (picked.length) {
          matched = picked.length;
          model.items = picked;
          renderRows();
        }
      }
      readForm();
      updateSummary();

      const parts = [];
      if (ex.nomor) parts.push('No. ' + ex.nomor);
      if (ex.tanggal_text || ex.tanggal) parts.push(ex.tanggal_text || ex.tanggal);
      if (ex.nominal) parts.push(fmtRp(ex.nominal));
      if (Array.isArray(ex.items) && ex.items.length) parts.push(ex.items.length + ' item');
      if (ex.jenis) {
        const jenisLabels = { Dinas: 'Perjalanan Dinas', NDinas: 'Belanja Barang', Keduanya: 'Keduanya' };
        parts.push('Jenis: ' + (jenisLabels[ex.jenis] || ex.jenis));
      }
      if (matched) parts.push(matched + ' item RAB terisi');
      let msg = parts.length ? 'Terbaca: ' + parts.join(' · ') : 'Teks tidak terbaca dari PDF; lengkapi formulir secara manual.';
      if (res && res.warning) msg += ' — ' + res.warning;
      if (Array.isArray(ex.items) && ex.items.length && !matched) msg += ' — Rincian tidak cocok dengan item RAB kegiatan ini; isi item manual.';
      if (fileResult) {
        fileResult.hidden = false;
        fileResult.className = 'pj-upload__result' + ((res && res.warning) ? ' is-warn' : (matched ? ' is-ok' : ''));
        fileResult.textContent = msg;
      }
      if (fileStatus) fileStatus.textContent = res && res.file ? 'File tersimpan: ' + res.file : 'File tidak tersimpan.';
    }

    if (fileInput) {
      fileInput.addEventListener('change', async function () {
        const file = this.files && this.files[0];
        if (!file) return;
        if (!/\.pdf$/i.test(file.name)) {
          if (fileStatus) fileStatus.textContent = 'Berkas harus berformat PDF.';
          if (fileResult) { fileResult.hidden = false; fileResult.className = 'pj-upload__result is-error'; fileResult.textContent = 'Hanya berkas PDF yang didukung.'; }
          this.value = '';
          return;
        }
        if (file.size > 8 * 1024 * 1024) {
          if (fileStatus) fileStatus.textContent = 'Ukuran berkas melebihi 8 MB.';
          this.value = '';
          return;
        }
        if (fileStatus) fileStatus.textContent = 'Membaca surat pengajuan...';
        if (fileResult) { fileResult.hidden = true; fileResult.textContent = ''; fileResult.className = 'pj-upload__result'; }
        this.disabled = true;
        try {
          const b64 = await fileToBase64(file);
          const res = await S.api('pengajuan.parse', { filename: file.name, dataBase64: b64 });
          model.filePengajuan = res.file || '';
          applyExtracted(res);
        } catch (err) {
          if (fileStatus) fileStatus.textContent = 'Gagal membaca berkas.';
          if (fileResult) {
            fileResult.hidden = false;
            fileResult.className = 'pj-upload__result is-error';
            fileResult.textContent = (err.errors && err.errors.length) ? err.errors.join(' ') : (err.message || 'Gagal membaca berkas PDF.');
          }
        } finally {
          this.disabled = false;
        }
      });
    }

    function getKeg() {
      return S.findKegiatan(model.kegiatanId);
    }

    function getUsage() {
      const keg = getKeg();
      if (!keg) return new Map();
      return S.getRabUsage(keg.id, editing ? editing.id : null);
    }

    function validVolume(raw) {
      const v = parseFloat(String(raw == null ? '' : raw).replace(',', '.'));
      return Number.isFinite(v) && v > 0 ? v : 0;
    }

    function readForm() {
      if (!editing && kegSelect) model.kegiatanId = kegSelect.value;
      const nomor = document.getElementById('pjNomor');
      const tanggal = document.getElementById('pjTanggal');
      const perihal = document.getElementById('pjPerihal');
      if (nomor) model.nomorSurat = nomor.value;
      if (tanggal) model.tanggal = tanggal.value;
      if (perihal) model.perihal = perihal.value;
      if (!editing) {
        const checked = form.querySelector('input[name="pjStatus"]:checked');
        model.status = checked ? checked.value : 'diajukan';
      }
      model.items = Array.prototype.slice.call(itemsEl.querySelectorAll('.pj-item')).map(function (rowEl) {
        return {
          rabItemId: rowEl.querySelector('.item-rab').value,
          volume: rowEl.querySelector('.item-volume').value
        };
      });
    }

    function renderRows(focusIndex) {
      const keg = getKeg();
      if (!keg) {
        itemsEl.innerHTML = '';
        return;
      }
      if (!keg.rab || !keg.rab.length) {
        itemsEl.innerHTML = '<div class="pj-empty">Kegiatan ini belum memiliki item RAB. Tambahkan item RAB terlebih dahulu melalui halaman kegiatan.</div>';
        if (btnAdd) btnAdd.disabled = true;
        return;
      }
      if (btnAdd) btnAdd.disabled = false;
      const usage = getUsage();
      itemsEl.innerHTML = model.items.map(function (row, i) {
        return rowHTML(i, row, keg, usage);
      }).join('');
      if (typeof focusIndex === 'number') {
        const sel = itemsEl.querySelector('.pj-item[data-row="' + focusIndex + '"] .item-rab');
        if (sel) sel.focus({ preventScroll: true });
      }
    }

    function syncRow(rowEl) {
      const keg = getKeg();
      if (!keg || !rowEl) return;
      const select = rowEl.querySelector('.item-rab');
      const volInput = rowEl.querySelector('.item-volume');
      const helper = rowEl.querySelector('.item-helper');
      const satuanEl = rowEl.querySelector('.item-satuan');
      const hargaEl = rowEl.querySelector('.item-harga');
      const subEl = rowEl.querySelector('.item-subtotal');
      const rab = (keg.rab || []).find(function (it) { return it.id === select.value; });

      if (!rab) {
        volInput.value = '';
        volInput.disabled = true;
        satuanEl.textContent = '—';
        hargaEl.textContent = '—';
        subEl.textContent = fmtRp(0);
        helper.textContent = 'Pilih mata anggaran yang akan digunakan.';
        helper.classList.remove('is-over');
        rowEl.classList.remove('is-over');
        return;
      }

      const usage = getUsage();
      const used = usage.get(rab.id) || { volume: 0, nilai: 0 };
      const rem = Math.max(0, S.num(rab.volume) - used.volume);
      const vol = parseFloat(String(volInput.value).replace(',', '.'));
      const valid = Number.isFinite(vol) && vol > 0;
      const over = valid && vol > rem + 1e-9;

      satuanEl.textContent = rab.satuan;
      hargaEl.textContent = fmtRp(rab.hargaSatuan);
      subEl.textContent = fmtRp(valid ? Math.round(vol * S.num(rab.hargaSatuan)) : 0);
      volInput.disabled = rem <= 1e-9;

      helper.classList.toggle('is-over', over || rem <= 1e-9);
      if (rem <= 1e-9) helper.textContent = 'Sisa RAB untuk item ini sudah habis.';
      else if (over) helper.textContent = 'Melebihi sisa RAB (sisa ' + fmtQty(rem) + ' ' + rab.satuan + ').';
      else helper.textContent = 'Sisa RAB tersedia: ' + fmtQty(rem) + ' ' + rab.satuan + '.';
      rowEl.classList.toggle('is-over', over);
    }

    function updateSummary() {
      const keg = getKeg();
      const $ = function (id) { return document.getElementById(id); };
      const elPagu = $('sumPagu'), elPrev = $('sumPrev'), elPrevPct = $('sumPrevPct'), elNilai = $('sumNilai'),
        elCum = $('sumCum'), elCumPct = $('sumCumPct'), elSisa = $('sumSisa'), elSisaPct = $('sumSisaPct'),
        elNote = $('sumNote'), elName = $('sumKegName');
      if (!keg) {
        if (elName) elName.textContent = 'Pilih kegiatan terlebih dahulu.';
        return;
      }

      const pagu = S.num(keg.pagu);
      let total = 0;
      (model.items || []).forEach(function (it) {
        const rab = (keg.rab || []).find(function (r) { return r.id === it.rabItemId; });
        if (!rab) return;
        const vol = validVolume(it.volume);
        if (vol > 0) total += Math.round(vol * S.num(rab.hargaSatuan));
      });

      const others = [];
      (S.db.pengajuan || []).forEach(function (p) {
        if (p.kegiatanId !== keg.id || p.status === 'ditolak') return;
        if (editing && p.id === editing.id) return;
        others.push({ id: p.id, tanggal: p.tanggal, createdAt: p.createdAt, amount: S.calcTotal(p), _draft: false });
      });
      const draft = {
        id: editing ? editing.id : '__draft__',
        tanggal: model.tanggal || S.todayISO(),
        createdAt: editing ? editing.createdAt : new Date().toISOString(),
        amount: total,
        _draft: true
      };
      const combined = others.concat([draft]).sort(S.compareSubmissions);
      let running = 0;
      let prev = 0;
      let after = 0;
      combined.forEach(function (x) {
        if (x._draft) {
          prev = running;
          running += x.amount;
          after = running;
        } else {
          running += x.amount;
        }
      });

      const prevPct = pagu > 0 ? (prev / pagu) * 100 : 0;
      const porsi = pagu > 0 ? (total / pagu) * 100 : 0;
      const cumPct = pagu > 0 ? (after / pagu) * 100 : 0;
      const sisa = pagu - after;
      const sisaPct = pagu > 0 ? (sisa / pagu) * 100 : 0;
      const negative = sisa < -0.5;

      if (elName) elName.textContent = keg.kode + ' · ' + keg.nama;
      if (elPagu) elPagu.textContent = fmtRp(pagu);
      if (elPrev) elPrev.textContent = fmtRp(prev);
      if (elPrevPct) elPrevPct.textContent = fmtPct(prevPct) + ' pagu';
      if (elNilai) elNilai.textContent = fmtRp(total);
      if (elCum) elCum.textContent = fmtRp(after);
      if (elCumPct) elCumPct.textContent = fmtPct(cumPct) + ' pagu';
      if (elSisa) elSisa.textContent = fmtRp(sisa);
      if (elSisaPct) elSisaPct.textContent = negative ? 'Melebihi anggaran' : (pagu > 0 ? fmtPct(Math.max(0, sisaPct)) + ' tersisa' : '—');
      if (elNote) {
        elNote.textContent = negative
          ? 'Nilai pengajuan melebihi sisa anggaran. Kurangi volume atau periksa kembali item yang dipilih.'
          : 'Sisa = pagu dikurangi realisasi sampai pengajuan ini.';
      }
      if (summaryCard) summaryCard.classList.toggle('is-negative', negative);
      if (elSisa) elSisa.classList.toggle('sum-value--negative', negative);

      const bPrev = clamp(prevPct, 0, 100);
      const bCur = clamp(porsi, 0, 100 - bPrev);
      const bRem = Math.max(0, 100 - bPrev - bCur);
      const barPrev = $('barPrev'), barCur = $('barCur'), barRemain = $('barRemain');
      if (barPrev) barPrev.style.width = bPrev.toFixed(2) + '%';
      if (barCur) barCur.style.width = bCur.toFixed(2) + '%';
      if (barRemain) barRemain.style.width = bRem.toFixed(2) + '%';
    }

    async function save() {
      readForm();
      const payload = {
        kegiatanId: model.kegiatanId,
        nomorSurat: String(model.nomorSurat || '').trim(),
        tanggal: model.tanggal,
        perihal: String(model.perihal || '').trim(),
        filePengajuan: model.filePengajuan || '',
        jenis: model.jenis || '',
        status: editing ? editing.status : (model.status || 'diajukan'),
        items: model.items.map(function (it) { return { rabItemId: it.rabItemId, volume: it.volume }; })
      };
      const result = S.validatePengajuanPayload(payload, editing ? editing.id : null);
      if (result.errors.length) {
        ui.showFormErrors('pjErrors', result.errors);
        return;
      }

      const btn = document.getElementById('btnSavePengajuan');
      ui.setBusy(btn, true, 'Menyimpan...');
      try {
        if (editing) payload.id = editing.id;
        const data = await S.api(editing ? 'pengajuan.update' : 'pengajuan.create', payload);
        S.applyData(data);
        ui.closeModal();
        if (editing) {
          S.refresh();
          ui.showToast('Perubahan pengajuan berhasil disimpan.', 'success');
        } else {
          ui.showToast('Pengajuan berhasil dicatat. Nilai dan sisa anggaran sudah dihitung.', 'success');
          S.navigate('#/pengajuan/' + data.pengajuan_id);
        }
      } catch (err) {
        ui.setBusy(btn, false);
        ui.showFormErrors('pjErrors', (err.errors && err.errors.length) ? err.errors : [err.message]);
      }
    }

    if (kegSelect) {
      kegSelect.addEventListener('change', function () {
        if (editing) return;
        model.kegiatanId = kegSelect.value;
        model.items = [{ rabItemId: '', volume: '' }];
        renderRows();
        updateSummary();
      });
    }

    itemsEl.addEventListener('change', function (e) {
      if (!e.target.classList.contains('item-rab')) return;
      const rowEl = e.target.closest('.pj-item');
      syncRow(rowEl);
      readForm();
      updateSummary();
    });

    itemsEl.addEventListener('input', function (e) {
      if (!e.target.classList.contains('item-volume')) return;
      const rowEl = e.target.closest('.pj-item');
      syncRow(rowEl);
      readForm();
      updateSummary();
    });

    itemsEl.addEventListener('click', function (e) {
      const btn = e.target.closest('[data-remove-row]');
      if (!btn) return;
      readForm();
      const idx = parseInt(btn.getAttribute('data-remove-row'), 10);
      model.items.splice(idx, 1);
      if (!model.items.length) model.items.push({ rabItemId: '', volume: '' });
      renderRows();
      updateSummary();
    });

    if (btnAdd) {
      btnAdd.addEventListener('click', function () {
        const keg = getKeg();
        if (!keg || !(keg.rab || []).length) return;
        readForm();
        model.items.push({ rabItemId: '', volume: '' });
        renderRows(model.items.length - 1);
        updateSummary();
      });
    }

    const tanggalInput = document.getElementById('pjTanggal');
    if (tanggalInput) {
      tanggalInput.addEventListener('change', function () { readForm(); updateSummary(); });
      tanggalInput.addEventListener('input', function () { readForm(); updateSummary(); });
    }
    ['pjNomor', 'pjPerihal'].forEach(function (id) {
      const el = document.getElementById(id);
      if (el) el.addEventListener('input', readForm);
    });
    const statusRadios = form.querySelectorAll('input[name="pjStatus"]');
    statusRadios.forEach(function (radio) { radio.addEventListener('change', readForm); });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      save();
    });

    renderRows();
    updateSummary();
  }

  S.formPengajuan = S.formPengajuan || {};
  S.formPengajuan.bind = bind;
})();
