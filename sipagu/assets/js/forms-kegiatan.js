/* ==========================================================================
   SIPAGU — forms-kegiatan.js
   Form tambah/edit kegiatan, kelola item RAB, dan hapus kegiatan.
   ========================================================================== */
(function () {
  'use strict';

  const S = window.SIPAGU;
  if (!S) return;

  const icon = S.icon;
  const esc = S.esc;
  const fmtRp = S.fmtRp;
  const fmtQty = S.fmtQty;
  const parseRupiahInput = S.parseRupiahInput;
  const formatRupiahInput = S.formatRupiahInput;
  const ui = S.ui;

  function nextRabKode(keg) {
    const rab = keg.rab || [];
    let prefix = null;
    let max = 0;
    rab.forEach(function (it) {
      const m = String(it.kode || '').match(/^(\d+)\.(\d+)$/);
      if (!m) return;
      if (prefix === null) prefix = m[1];
      if (m[1] === prefix) max = Math.max(max, parseInt(m[2], 10));
    });
    if (prefix === null) {
      prefix = '1';
      rab.forEach(function (it) {
        const digits = String(it.kode || '').replace(/\D+/g, '');
        if (digits !== '' && String(it.kode || '').length <= 6) {
          max = Math.max(max, parseInt(digits, 10) || 0);
        }
      });
    }
    return prefix + '.' + (max + 1);
  }

  function rabRowHTML(item) {
    const it = item || {};
    const volume = it.volume !== undefined && it.volume !== null && it.volume !== '' ? String(it.volume) : '';
    const kode = it.kode ? String(it.kode) : '';
    const uraian = it.uraian ? String(it.uraian) : '';
    const satuan = it.satuan ? String(it.satuan) : '';
    const harga = it.hargaSatuan ? formatRupiahInput(it.hargaSatuan) : '';
    return '' +
      '<div class="rab-row">' +
        '<div class="field"><input class="input rab-kode" maxlength="12" placeholder="Otomatis" aria-label="Kode item RAB (opsional)" autocomplete="off" value="' + esc(kode) + '"></div>' +
        '<div class="field"><input class="input rab-uraian" maxlength="140" placeholder="Nama kebutuhan / mata anggaran" aria-label="Uraian mata anggaran" autocomplete="off" value="' + esc(uraian) + '"></div>' +
        '<div class="field"><input class="input rab-volume" type="number" step="any" min="0" inputmode="decimal" placeholder="0" aria-label="Volume RAB" value="' + esc(volume) + '"></div>' +
        '<div class="field"><input class="input rab-satuan" maxlength="20" placeholder="unit" aria-label="Satuan" autocomplete="off" value="' + esc(satuan) + '"></div>' +
        '<div class="field"><input class="input rupiah-input rab-harga" inputmode="numeric" placeholder="0" aria-label="Harga satuan" autocomplete="off" value="' + esc(harga) + '"></div>' +
        '<div class="field"><div class="readonly-box rab-jumlah">Rp 0</div></div>' +
        '<button type="button" class="icon-btn icon-btn--sm rab-remove" aria-label="Hapus baris RAB">' + icon('x', 15) + '</button>' +
      '</div>';
  }

  /* ------------------------------------------------------------------------
     Upload & analisis berkas RAB (.xlsx)
     ------------------------------------------------------------------------ */

  const RAB_MAX_FILE = 5 * 1024 * 1024;

  function readFileBase64(file) {
    return new Promise(function (resolve, reject) {
      const reader = new FileReader();
      reader.onload = function () {
        const result = String(reader.result || '');
        const comma = result.indexOf(',');
        resolve(comma >= 0 ? result.slice(comma + 1) : result);
      };
      reader.onerror = function () {
        reject(new Error('Berkas tidak dapat dibaca dari komputer.'));
      };
      reader.readAsDataURL(file);
    });
  }

  async function parseRabFile(file) {
    if (!file) throw new Error('Pilih berkas RAB terlebih dahulu.');
    if (!/\.(xlsx|xlsm)$/i.test(file.name)) {
      throw new Error('Format berkas harus .xlsx (Excel). Simpan ulang berkas .xls atau format lain menjadi .xlsx terlebih dahulu.');
    }
    if (file.size <= 0) throw new Error('Berkas kosong.');
    if (file.size > RAB_MAX_FILE) throw new Error('Ukuran berkas melebihi batas 5 MB.');
    const content = await readFileBase64(file);
    return S.api('rab.parse', { filename: file.name, content: content });
  }

  function fileSizeLabel(bytes) {
    const n = Number(bytes) || 0;
    if (n >= 1024 * 1024) return (n / (1024 * 1024)).toFixed(1).replace('.', ',') + ' MB';
    if (n >= 1024) return Math.max(1, Math.round(n / 1024)) + ' KB';
    return n + ' B';
  }

  function rabUploadHTML(idPrefix) {
    const prefix = idPrefix || 'rabUpload';
    return '' +
      '<div class="rab-upload" id="' + prefix + '" data-rab-upload>' +
        '<input type="file" class="rab-upload__input" id="' + prefix + 'Input" accept=".xlsx,.xlsm,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" hidden tabindex="-1">' +
        '<div class="rab-upload__icon">' + icon('fileSpreadsheet', 24) + '</div>' +
        '<div class="rab-upload__body">' +
          '<strong>Upload File RAB <span class="rab-upload__ext">.xlsx</span></strong>' +
          '<span>Tarik &amp; lepas berkas Excel ke sini atau pilih dari komputer. Kolom <b>Kode, Uraian, Volume, Satuan, Harga Satuan</b> terbaca otomatis; nama, kode, dan pagu kegiatan ikut terisi bila tersedia di berkas.</span>' +
        '</div>' +
        '<div class="rab-upload__actions">' +
          '<button type="button" class="btn btn--primary btn--sm rab-upload__pick">' + icon('upload', 15) + ' Pilih File RAB</button>' +
          '<a class="btn btn--ghost btn--sm" href="assets/templates/template-rab.xlsx" download>' + icon('download', 15) + ' Unduh Template</a>' +
        '</div>' +
        '<div class="rab-upload__status" role="status" aria-live="polite" hidden></div>' +
      '</div>';
  }

  function uploadWarningsHTML(warnings) {
    if (!warnings || !warnings.length) return '';
    return '<div class="upload-result__warnings">' +
      warnings.map(function (w) {
        return '<p>' + icon('alertTriangle', 14) + '<span>' + esc(w) + '</span></p>';
      }).join('') +
    '</div>';
  }

  function uploadSuccessHeadHTML(parsed, fileMeta) {
    const keg = parsed.kegiatan || {};
    const items = parsed.items || [];
    const chips = [
      '<span class="soft-chip soft-chip--green">' + icon('layers', 13) + ' ' + items.length + ' item RAB</span>',
      '<span class="soft-chip soft-chip--yellow">Total ' + fmtRp(parsed.total || 0) + '</span>'
    ];
    if (keg.pagu > 0) chips.push('<span class="soft-chip">Pagu berkas ' + fmtRp(keg.pagu) + '</span>');
    return '' +
      '<div class="upload-result__head">' +
        '<span class="upload-result__badge">' + icon('checkCircle', 14) + ' Berhasil dibaca</span>' +
        '<strong>' + esc(fileMeta.name) + '</strong>' +
        '<small>Sheet: ' + esc(parsed.sheet || '—') + ' · ' + fileSizeLabel(fileMeta.size) + '</small>' +
      '</div>' +
      '<div class="upload-result__chips">' + chips.join('') + '</div>';
  }

  function bindRabUpload(zone, opts) {
    if (!zone) return null;
    const options = opts || {};
    const input = zone.querySelector('.rab-upload__input');
    const pick = zone.querySelector('.rab-upload__pick');
    const status = zone.querySelector('.rab-upload__status');
    if (!input || !pick || !status) return null;
    let busy = false;

    function setStatus(html, kind) {
      status.hidden = !html;
      status.className = 'rab-upload__status' + (kind ? ' rab-upload__status--' + kind : '');
      status.innerHTML = html || '';
    }

    function showError(message) {
      zone.classList.add('has-error');
      setStatus('' +
        '<div class="upload-result upload-result--error">' +
          '<div class="upload-result__head"><span class="upload-result__badge upload-result__badge--error">' + icon('alertTriangle', 14) + ' Gagal membaca file</span></div>' +
          '<p class="upload-result__error-text">' + esc(message) + '</p>' +
          '<p class="upload-result__hint">Pastikan berkas berformat <b>.xlsx</b> dan memiliki baris header kolom <b>Uraian, Volume, Satuan, Harga Satuan</b>. Anda juga dapat mengunduh template di samping.</p>' +
        '</div>', 'error');
    }

    async function handleFile(file) {
      if (!file || busy) return;
      busy = true;
      zone.classList.remove('has-error');
      zone.classList.add('is-busy');
      setStatus('<div class="upload-loading"><span class="btn-spinner" aria-hidden="true"></span><span>Membaca berkas RAB…</span></div>', 'loading');
      ui.setBusy(pick, true, 'Membaca...');
      try {
        const parsed = await parseRabFile(file);
        const html = typeof options.onParsed === 'function'
          ? options.onParsed(parsed, { name: file.name, size: file.size })
          : uploadSuccessHeadHTML(parsed, { name: file.name, size: file.size }) + uploadWarningsHTML(parsed.warnings);
        setStatus(html || '', 'success');
      } catch (err) {
        const message = err && err.message ? err.message : 'Berkas RAB tidak dapat dibaca.';
        showError(message);
        if (typeof options.onError === 'function') options.onError(err);
      } finally {
        busy = false;
        zone.classList.remove('is-busy');
        ui.setBusy(pick, false);
        input.value = '';
      }
    }

    pick.addEventListener('click', function (e) {
      e.preventDefault();
      if (busy) return;
      input.value = '';
      input.click();
    });

    input.addEventListener('change', function () {
      if (input.files && input.files[0]) handleFile(input.files[0]);
    });

    ['dragenter', 'dragover'].forEach(function (evt) {
      zone.addEventListener(evt, function (e) {
        if (!e.dataTransfer || Array.prototype.indexOf.call(e.dataTransfer.types || [], 'Files') < 0) return;
        e.preventDefault();
        if (!busy) zone.classList.add('is-dragover');
      });
    });
    zone.addEventListener('dragleave', function (e) {
      if (e.target === zone || !zone.contains(e.relatedTarget)) zone.classList.remove('is-dragover');
    });
    zone.addEventListener('drop', function (e) {
      if (!e.dataTransfer) return;
      const files = e.dataTransfer.files;
      if (!files || !files.length) return;
      e.preventDefault();
      zone.classList.remove('is-dragover');
      handleFile(files[0]);
    });

    return {
      reset: function () {
        zone.classList.remove('has-error', 'is-dragover', 'is-busy');
        setStatus('', '');
        input.value = '';
      }
    };
  }

  function normPersonName(value) {
    return String(value || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').trim();
  }

  function sumberDanaOptionsHTML(selected, defaultWhenEmpty) {
    const def = 'APBN — DIPA ' + S.TAHUN_ANGGARAN;
    const selectedVal = (selected === null || selected === undefined)
      ? (defaultWhenEmpty ? def : '')
      : (String(selected).trim() === '' && defaultWhenEmpty ? def : String(selected).trim());
    const values = [def, 'DIPA Lainnya'];
    if (selectedVal && values.indexOf(selectedVal) === -1) values.push(selectedVal);
    let html = '<option value="">— Pilih Sumber Dana —</option>';
    values.forEach(function (v) {
      html += '<option value="' + esc(v) + '"' + (v === selectedVal ? ' selected' : '') + '>' + esc(v) + '</option>';
    });
    return html;
  }

  function userHasRole(u, role) {
    if (!u || !role) return true;
    const roles = Array.isArray(u.roles) ? u.roles : [];
    return roles.indexOf(role) !== -1;
  }

  function usersForRole(role) {
    const users = S.db.users || [];
    if (!role) return users;
    return users.filter(function (u) { return userHasRole(u, role); });
  }

  function matchUserIdByName(name, role) {
    const target = normPersonName(name);
    if (!target) return '';
    const users = usersForRole(role);
    for (let i = 0; i < users.length; i++) {
      const n = normPersonName(users[i].nama);
      if (n && (n === target || n.indexOf(target) !== -1 || target.indexOf(n) !== -1)) return String(users[i].id);
    }
    return '';
  }

  function userOptionsHTML(selectedId, fallbackName, placeholder, role) {
    const allUsers = S.db.users || [];
    const users = usersForRole(role);
    let found = false;
    let html = '<option value="">' + esc(placeholder || '— Pilih pengguna —') + '</option>';
    users.forEach(function (u) {
      const sel = String(u.id) === String(selectedId || '');
      if (sel) found = true;
      html += '<option value="' + u.id + '"' + (sel ? ' selected' : '') + '>' + esc(u.nama) + '</option>';
    });
    // Pertahankan penetapan lama yang penggunanya tidak lagi memiliki peran tsb.
    if (!found && selectedId && String(selectedId) !== '0') {
      const current = allUsers.find(function (u) { return String(u.id) === String(selectedId); });
      if (current) {
        found = true;
        html += '<option value="' + current.id + '" selected>' + esc(current.nama) + ' (peran saat ini)</option>';
      }
    }
    if (!found && fallbackName) {
      html += '<option value="0" selected>' + esc(fallbackName) + ' (teks lama)</option>';
    }
    return html;
  }

  /* ------------------------------------------------------------------------
     Tambah kegiatan
     ------------------------------------------------------------------------ */

  function openKegiatanForm() {
    const content = '' +
      '<form id="kegiatanForm" novalidate autocomplete="off">' +
        '<div id="kegErrors" class="form-errors" hidden style="margin-bottom:16px"></div>' +
        '<div class="field-grid">' +
          '<div class="field field--span2"><label for="kegNama">Nama Kegiatan <span class="req">*</span></label><input class="input" id="kegNama" maxlength="120" placeholder="cth. Pengembangan Kawasan Hortikultura"></div>' +
          '<div class="field"><label for="kegKode">Kode Kegiatan <span class="req">*</span></label><input class="input" id="kegKode" maxlength="24" placeholder="cth. 1.04.01"></div>' +
          '<div class="field"><label for="kegSumber">Sumber Dana</label><select class="input" id="kegSumber">' + sumberDanaOptionsHTML('', true) + '</select></div>' +
          '<div class="field"><label for="kegPj">Penanggung Jawab <span class="req">*</span></label><select class="input" id="kegPj">' + userOptionsHTML('', '', '— Pilih PJ —', 'penanggung_jawab') + '</select></div>' +
          '<div class="field"><label for="kegPumk">PUMK <span class="optional-tag">Opsional</span></label><select class="input" id="kegPumk">' + userOptionsHTML('', '', '— Tanpa PUMK —', 'pumk') + '</select></div>' +
          '<div class="field field--span2"><label for="kegPagu">Pagu Anggaran <span class="req">*</span></label><div class="input-affix"><span class="prefix">Rp</span><input class="input" id="kegPagu" inputmode="numeric" placeholder="0"></div><span class="field-hint">Pagu tidak boleh lebih kecil dari total RAB.</span></div>' +
        '</div>' +
        '<div class="form-section" style="margin-top:20px;padding-top:20px;border-top:1px dashed var(--line-strong)">' +
          '<div class="form-section__head form-section__head--row">' +
            '<div class="row"><span class="step-no">2</span><div><h3>Rincian RAB Awal <span class="optional-tag">Opsional</span></h3><p>Tidak wajib upload RAB sekarang — boleh dilewati dan diunggah menyusul dari halaman detail kegiatan.</p></div></div>' +
            '<button type="button" class="btn btn--yellow btn--sm" id="btnAddRabRow">' + icon('plus', 14) + ' Tambah Baris</button>' +
          '</div>' +
          rabUploadHTML('kegRabUpload') +
          '<div class="rab-builder">' +
            '<div class="rab-builder__scroll">' +
              '<div class="rab-builder__head"><span>Kode</span><span>Uraian Mata Anggaran</span><span>Volume</span><span>Satuan</span><span>Harga Satuan</span><span>Jumlah</span><span></span></div>' +
              '<div class="rab-rows" id="rabRows"></div>' +
            '</div>' +
            '<div class="rab-builder__foot">' +
              '<div class="rab-totals" id="rabTotals"></div>' +
              '<div class="rab-builder__actions"><button type="button" class="btn btn--ghost btn--sm" id="btnSyncPagu" title="Gunakan total RAB sebagai pagu anggaran">' + icon('check', 14) + ' Samakan pagu dengan total RAB</button></div>' +
            '</div>' +
          '</div>' +
        '</div>' +
        '<div class="keg-summary-box" id="kegSummaryBox"></div>' +
      '</form>';

    ui.openModal({
      title: 'Tambah Kegiatan',
      subtitle: 'Isi identitas, pagu, dan RAB kegiatan.',
      size: 'lg',
      content: content,
      footer: '<button type="button" class="btn btn--ghost" data-action="close-modal">Batal</button>' +
        '<button type="submit" form="kegiatanForm" class="btn btn--primary" id="btnSaveKegiatan">' + icon('check', 16) + ' Simpan Kegiatan</button>'
    });
    bindKegiatanCreate();
  }

  function bindKegiatanCreate() {
    const form = document.getElementById('kegiatanForm');
    const rowsEl = document.getElementById('rabRows');
    const namaInput = document.getElementById('kegNama');
    const kodeInput = document.getElementById('kegKode');
    const sumberInput = document.getElementById('kegSumber');
    const pjInput = document.getElementById('kegPj');
    const paguInput = document.getElementById('kegPagu');
    const totalsEl = document.getElementById('rabTotals');
    const summaryBox = document.getElementById('kegSummaryBox');
    const syncBtn = document.getElementById('btnSyncPagu');
    if (!form || !rowsEl) return;
    const defaultSumber = 'APBN — DIPA ' + S.TAHUN_ANGGARAN;

    function addRow(item) {
      rowsEl.insertAdjacentHTML('beforeend', rabRowHTML(item));
      return rowsEl.lastElementChild;
    }

    function recalc() {
      let total = 0;
      rowsEl.querySelectorAll('.rab-row').forEach(function (row) {
        const vol = parseFloat(String(row.querySelector('.rab-volume').value).replace(',', '.'));
        const harga = parseRupiahInput(row.querySelector('.rab-harga').value);
        const jml = Number.isFinite(vol) && vol > 0 ? Math.round(vol * harga) : 0;
        row.querySelector('.rab-jumlah').textContent = fmtRp(jml);
        total += jml;
      });
      const pagu = parseRupiahInput(paguInput.value);
      const selisih = pagu - total;
      let totalsHTML = '<span>Total RAB <strong>' + fmtRp(total) + '</strong></span>';
      if (pagu > 0) {
        if (selisih < -0.5) totalsHTML += '<span class="over">Melebihi pagu sebesar <strong>' + fmtRp(Math.abs(selisih)) + '</strong></span>';
        else totalsHTML += '<span>Sisa pagu belum dirinci <strong>' + fmtRp(selisih) + '</strong></span>';
      } else {
        totalsHTML += '<span>Masukkan pagu untuk memeriksa batas RAB.</span>';
      }
      totalsEl.innerHTML = totalsHTML;
      if (syncBtn) syncBtn.disabled = total <= 0 || (pagu > 0 && pagu === total);
      if (summaryBox) {
        summaryBox.innerHTML =
          '<span>Total RAB: <strong>' + fmtRp(total) + '</strong></span>' +
          '<span>Pagu: <strong>' + (pagu > 0 ? fmtRp(pagu) : '—') + '</strong></span>' +
          (pagu > 0 ? '<span>Sisa pagu belum dirinci: <strong class="' + (selisih < -0.5 ? 'neg' : '') + '">' + fmtRp(selisih) + '</strong></span>' : '');
      }
    }

    function hasFilledRabRows() {
      return Array.prototype.slice.call(rowsEl.querySelectorAll('.rab-row')).some(function (row) {
        return Array.prototype.slice.call(row.querySelectorAll('input')).some(function (inp) {
          return String(inp.value || '').trim() !== '';
        });
      });
    }

    function fillAutoField(input, value, replaceValues) {
      if (!input) return false;
      const text = value === undefined || value === null ? '' : String(value).trim();
      if (!text) return false;
      const current = String(input.value || '').trim();
      const wasAuto = input.dataset.autofilled === '1';
      const replaceable = Array.isArray(replaceValues) && replaceValues.indexOf(current) >= 0;
      if (current !== '' && !wasAuto && !replaceable) return false;
      if (input.tagName === 'SELECT') {
        const exists = Array.prototype.some.call(input.options, function (o) { return o.value === text; });
        if (!exists) {
          const opt = document.createElement('option');
          opt.value = text;
          opt.textContent = text;
          input.appendChild(opt);
        }
      }
      input.value = text;
      input.dataset.autofilled = '1';
      input.classList.add('is-autofilled');
      return true;
    }

    // Tanda "terisi otomatis" dilepas begitu pengguna mengubah kolom secara manual.
    [namaInput, kodeInput, sumberInput, pjInput, paguInput].forEach(function (input) {
      if (!input) return;
      ['input', 'change'].forEach(function (evt) {
        input.addEventListener(evt, function () {
          delete input.dataset.autofilled;
          input.classList.remove('is-autofilled');
        });
      });
    });

    addRow();
    recalc();

    rowsEl.addEventListener('input', function (e) {
      if (e.target.classList.contains('rupiah-input')) {
        e.target.value = formatRupiahInput(e.target.value);
      }
      recalc();
    });

    rowsEl.addEventListener('click', function (e) {
      const btn = e.target.closest('.rab-remove');
      if (!btn) return;
      const row = btn.closest('.rab-row');
      if (row) row.remove();
      if (!rowsEl.querySelector('.rab-row')) addRow();
      recalc();
    });

    document.getElementById('btnAddRabRow').addEventListener('click', function () {
      const row = addRow();
      const input = row.querySelector('.rab-uraian');
      if (input) input.focus();
      recalc();
    });

    paguInput.addEventListener('input', function () {
      paguInput.value = formatRupiahInput(paguInput.value);
      recalc();
    });

    syncBtn.addEventListener('click', function () {
      let total = 0;
      rowsEl.querySelectorAll('.rab-row').forEach(function (row) {
        const vol = parseFloat(String(row.querySelector('.rab-volume').value).replace(',', '.'));
        const harga = parseRupiahInput(row.querySelector('.rab-harga').value);
        if (Number.isFinite(vol) && vol > 0) total += Math.round(vol * harga);
      });
      if (total > 0) {
        paguInput.value = formatRupiahInput(total);
        delete paguInput.dataset.autofilled;
        paguInput.classList.remove('is-autofilled');
        recalc();
      }
    });

    // Upload file RAB: isi otomatis identitas, pagu, dan baris RAB.
    bindRabUpload(document.getElementById('kegRabUpload'), {
      onParsed: function (parsed, fileMeta) {
        const keg = parsed.kegiatan || {};
        const items = parsed.items || [];
        const hadFilledRows = hasFilledRabRows();
        const notes = [];
        const filled = [];

        if (fillAutoField(namaInput, keg.nama)) filled.push('Nama Kegiatan');
        if (fillAutoField(kodeInput, keg.kode)) filled.push('Kode Kegiatan');
        if (fillAutoField(sumberInput, keg.sumberDana, [defaultSumber])) filled.push('Sumber Dana');
        if (pjInput && !pjInput.value) {
          var matchedPj = matchUserIdByName(keg.penanggungJawab, 'penanggung_jawab');
          if (matchedPj) { pjInput.value = matchedPj; filled.push('Penanggung Jawab'); }
        }
        if (keg.pagu > 0 && fillAutoField(paguInput, formatRupiahInput(keg.pagu))) filled.push('Pagu Anggaran');

        rowsEl.innerHTML = items.map(function (it) { return rabRowHTML(it); }).join('');
        if (!rowsEl.querySelector('.rab-row')) addRow();
        filled.push(items.length + ' item RAB');
        recalc();

        const errBox = document.getElementById('kegErrors');
        if (errBox) { errBox.hidden = true; errBox.innerHTML = ''; }

        if (hadFilledRows) notes.push('Baris RAB sebelumnya diganti dengan ' + items.length + ' item dari berkas.');
        if (!namaInput.value.trim()) notes.push('Nama kegiatan tidak ditemukan di berkas — lengkapi manual.');
        if (!kodeInput.value.trim()) notes.push('Kode kegiatan tidak ditemukan di berkas — lengkapi manual.');
        if (!pjInput.value) notes.push('Penanggung jawab belum dipilih — pilih dari daftar pengguna.');

        return '' +
          '<div class="upload-result">' +
            uploadSuccessHeadHTML(parsed, fileMeta) +
            '<p class="upload-result__autofill">' + icon('checkCircle', 14) + '<span><strong>Terisi otomatis:</strong> ' + esc(filled.join(', ')) + '.</span></p>' +
            (notes.length ? '<ul class="upload-result__notes">' + notes.map(function (n) { return '<li>' + esc(n) + '</li>'; }).join('') + '</ul>' : '') +
            uploadWarningsHTML(parsed.warnings) +
          '</div>';
      }
    });

    form.addEventListener('submit', function (e) {
      e.preventDefault();
      saveKegiatanCreate();
    });
  }

  async function saveKegiatanCreate() {
    const errors = [];
    const nama = document.getElementById('kegNama').value.trim();
    const kode = document.getElementById('kegKode').value.trim();
    const sumber = document.getElementById('kegSumber').value.trim();
    const pjEl = document.getElementById('kegPj');
    const pjid = parseInt(pjEl.value, 10) || 0;
    const pj = pjid > 0 && pjEl.selectedOptions[0] ? pjEl.selectedOptions[0].textContent : '';
    const pumkEl = document.getElementById('kegPumk');
    const pumkid = pumkEl ? (parseInt(pumkEl.value, 10) || 0) : 0;
    const pagu = parseRupiahInput(document.getElementById('kegPagu').value);

    if (!nama) errors.push('Nama kegiatan wajib diisi.');
    if (!kode) errors.push('Kode kegiatan wajib diisi.');
    else if ((S.db.kegiatan || []).some(function (k) { return String(k.kode).toLowerCase() === kode.toLowerCase(); })) {
      errors.push('Kode kegiatan "' + kode + '" sudah digunakan oleh kegiatan lain.');
    }
    if (!pjid) errors.push('Pilih penanggung jawab.');
    if (!(pagu > 0)) errors.push('Pagu anggaran harus lebih dari 0.');

    const rowEls = Array.prototype.slice.call(document.querySelectorAll('#rabRows .rab-row'));
    const items = [];
    const seenCodes = {};
    rowEls.forEach(function (row, index) {
      const rowNo = index + 1;
      const rowKode = row.querySelector('.rab-kode').value.trim();
      const uraian = row.querySelector('.rab-uraian').value.trim();
      const volRaw = row.querySelector('.rab-volume').value;
      const satuan = row.querySelector('.rab-satuan').value.trim();
      const hargaRaw = row.querySelector('.rab-harga').value;
      const harga = parseRupiahInput(hargaRaw);
      const volume = parseFloat(String(volRaw).replace(',', '.'));

      // Baris yang dibiarkan kosong diabaikan: RAB boleh dilengkapi nanti.
      if (!rowKode && !uraian && !volRaw && !satuan && !hargaRaw) {
        return;
      }
      if (!uraian) errors.push('Uraian item RAB ke-' + rowNo + ' wajib diisi.');
      if (!Number.isFinite(volume) || volume <= 0) errors.push('Volume item RAB ke-' + rowNo + ' harus lebih dari 0.');
      if (!satuan) errors.push('Satuan item RAB ke-' + rowNo + ' wajib diisi.');
      if (!(harga > 0)) errors.push('Harga satuan item RAB ke-' + rowNo + ' harus lebih dari 0.');
      const finalKode = rowKode || String(rowNo);
      const key = finalKode.toLowerCase();
      if (seenCodes[key]) errors.push('Kode item RAB "' + finalKode + '" digunakan lebih dari sekali.');
      seenCodes[key] = true;
      items.push({
        id: S.uid('rab'),
        kode: finalKode,
        uraian: uraian,
        volume: Number.isFinite(volume) && volume > 0 ? volume : 0,
        satuan: satuan,
        hargaSatuan: harga
      });
    });

    const totalRab = items.reduce(function (sum, it) { return sum + Math.round(it.volume * it.hargaSatuan); }, 0);
    if (pagu > 0 && totalRab > pagu + 0.5) {
      errors.push('Total RAB (' + fmtRp(totalRab) + ') melebihi pagu anggaran (' + fmtRp(pagu) + ').');
    }

    if (errors.length) {
      ui.showFormErrors('kegErrors', errors);
      return;
    }

    const btn = document.getElementById('btnSaveKegiatan');
    ui.setBusy(btn, true, 'Menyimpan...');
    try {
      const data = await S.api('kegiatan.create', {
        kode: kode,
        nama: nama,
        pjid: pjid,
        pumkid: pumkid,
        penanggungJawab: pj,
        sumberDana: sumber,
        pagu: pagu,
        rab: items.map(function (it) {
          return { kode: it.kode, uraian: it.uraian, volume: it.volume, satuan: it.satuan, hargaSatuan: it.hargaSatuan };
        })
      });
      S.applyData(data);
      ui.closeModal();
      ui.showToast('Kegiatan "' + nama + '" berhasil ditambahkan. RAB dapat dilengkapi kapan saja dari halaman kegiatan.', 'success');
      S.navigate('#/kegiatan/' + data.kegiatan_id);
    } catch (err) {
      ui.setBusy(btn, false);
      ui.showFormErrors('kegErrors', (err.errors && err.errors.length) ? err.errors : [err.message]);
    }
  }

  /* ------------------------------------------------------------------------
     Edit info kegiatan & hapus
     ------------------------------------------------------------------------ */

  function openKegiatanEditForm(id) {
    const keg = S.findKegiatan(id);
    if (!keg) {
      ui.showToast('Kegiatan tidak ditemukan.', 'error');
      return;
    }
    const totalRab = (keg.rab || []).reduce(function (sum, it) { return sum + S.itemJumlah(it); }, 0);
    const subCount = (S.db.pengajuan || []).filter(function (p) { return p.kegiatanId === keg.id; }).length;

    const content = '' +
      '<form id="kegiatanEditForm" novalidate autocomplete="off">' +
        '<div id="kegEditErrors" class="form-errors" hidden style="margin-bottom:16px"></div>' +
        '<div class="field-grid">' +
          '<div class="field field--span2"><label for="kegEditNama">Nama Kegiatan <span class="req">*</span></label><input class="input" id="kegEditNama" maxlength="120" value="' + esc(keg.nama) + '"></div>' +
          '<div class="field"><label for="kegEditKode">Kode Kegiatan <span class="req">*</span></label><input class="input" id="kegEditKode" maxlength="24" value="' + esc(keg.kode) + '"></div>' +
          '<div class="field"><label for="kegEditSumber">Sumber Dana</label><select class="input" id="kegEditSumber">' + sumberDanaOptionsHTML(keg.sumberDana || '', false) + '</select></div>' +
          '<div class="field"><label for="kegEditPj">Penanggung Jawab <span class="req">*</span></label><select class="input" id="kegEditPj">' + userOptionsHTML(keg.pjid || '', keg.penanggungJawab || '', '— Pilih PJ —', 'penanggung_jawab') + '</select></div>' +
          '<div class="field"><label for="kegEditPumk">PUMK <span class="optional-tag">Opsional</span></label><select class="input" id="kegEditPumk">' + userOptionsHTML(keg.pumkid || '', '', '— Tanpa PUMK —', 'pumk') + '</select></div>' +
          '<div class="field field--span2"><label for="kegEditPagu">Pagu Anggaran <span class="req">*</span></label><div class="input-affix"><span class="prefix">Rp</span><input class="input" id="kegEditPagu" inputmode="numeric" value="' + formatRupiahInput(keg.pagu) + '"></div><span class="field-hint">Minimal sebesar total RAB saat ini (' + fmtRp(totalRab) + ').</span></div>' +
        '</div>' +
        '<div class="callout callout--blue" style="margin-top:16px">' + icon('info', 17) + '<div><strong>Rincian RAB tidak diubah dari sini.</strong> Tambah, edit, atau hapus item RAB langsung dari tabel RAB di halaman detail kegiatan. Total RAB saat ini <strong>' + fmtRp(totalRab) + '</strong>.</div></div>' +
      '</form>';

    const deleteBtn = subCount === 0
      ? '<button type="button" class="btn btn--ghost-danger foot-spacer" id="btnDeleteKegiatanFromEdit">' + icon('trash', 15) + ' Hapus Kegiatan</button>'
      : '';

    ui.openModal({
      title: 'Edit Info Kegiatan',
      subtitle: 'Ubah identitas dan pagu kegiatan.',
      size: 'md',
      content: content,
      footer: deleteBtn +
        '<button type="button" class="btn btn--ghost" data-action="close-modal">Batal</button>' +
        '<button type="submit" form="kegiatanEditForm" class="btn btn--primary" id="btnSaveKegiatanEdit">' + icon('check', 16) + ' Simpan Perubahan</button>'
    });

    const paguInput = document.getElementById('kegEditPagu');
    paguInput.addEventListener('input', function () {
      paguInput.value = formatRupiahInput(paguInput.value);
    });

    const delBtn = document.getElementById('btnDeleteKegiatanFromEdit');
    if (delBtn) {
      delBtn.addEventListener('click', function () {
        ui.closeModal();
        requestDeleteKegiatan(keg.id);
      });
    }

    document.getElementById('kegiatanEditForm').addEventListener('submit', async function (e) {
      e.preventDefault();
      const errors = [];
      const nama = document.getElementById('kegEditNama').value.trim();
      const kode = document.getElementById('kegEditKode').value.trim();
      const sumber = document.getElementById('kegEditSumber').value.trim();
      const pjEl = document.getElementById('kegEditPj');
      const pjid = parseInt(pjEl.value, 10) || 0;
      const pjOpt = pjEl.selectedOptions[0];
      const pj = pjOpt ? pjOpt.textContent.replace(/ \(teks lama\)$/, '') : '';
      const pumkEl = document.getElementById('kegEditPumk');
      const pumkid = pumkEl ? (parseInt(pumkEl.value, 10) || 0) : 0;
      const pagu = parseRupiahInput(paguInput.value);

      if (!nama) errors.push('Nama kegiatan wajib diisi.');
      if (!kode) errors.push('Kode kegiatan wajib diisi.');
      else if ((S.db.kegiatan || []).some(function (k) { return k.id !== keg.id && String(k.kode).toLowerCase() === kode.toLowerCase(); })) {
        errors.push('Kode kegiatan "' + kode + '" sudah digunakan oleh kegiatan lain.');
      }
      if (!pjid && !pj) errors.push('Pilih penanggung jawab.');
      if (!(pagu > 0)) errors.push('Pagu anggaran harus lebih dari 0.');
      if (pagu > 0 && pagu < totalRab - 0.5) {
        errors.push('Pagu anggaran tidak boleh lebih kecil dari total RAB saat ini (' + fmtRp(totalRab) + ').');
      }
      if (errors.length) {
        ui.showFormErrors('kegEditErrors', errors);
        return;
      }

      const btn = document.getElementById('btnSaveKegiatanEdit');
      ui.setBusy(btn, true, 'Menyimpan...');
      try {
        const data = await S.api('kegiatan.update', {
          id: keg.id,
          kode: kode,
          nama: nama,
          pjid: pjid,
          pumkid: pumkid,
          penanggungJawab: pj,
          sumberDana: sumber,
          pagu: pagu
        });
        S.applyData(data);
        ui.closeModal();
        S.refresh();
        ui.showToast('Informasi kegiatan berhasil diperbarui.', 'success');
      } catch (err) {
        ui.setBusy(btn, false);
        ui.showFormErrors('kegEditErrors', (err.errors && err.errors.length) ? err.errors : [err.message]);
      }
    });
  }

  function requestDeleteKegiatan(id) {
    const keg = S.findKegiatan(id);
    if (!keg) return;
    const subCount = (S.db.pengajuan || []).filter(function (p) { return p.kegiatanId === keg.id; }).length;
    if (subCount > 0) {
      ui.openAlertModal({
        title: 'Kegiatan tidak dapat dihapus',
        message: 'Kegiatan <strong>' + esc(keg.nama) + '</strong> sudah memiliki <strong>' + subCount + ' pengajuan</strong>. Riwayat pengajuan harus tetap tersimpan agar rekap anggaran tidak hilang.',
        tone: 'ochre',
        icon: 'lock',
        buttonText: 'Mengerti'
      });
      return;
    }
    ui.confirmAction({
      title: 'Hapus kegiatan ini?',
      message: 'Kegiatan <strong>' + esc(keg.nama) + '</strong> beserta <strong>' + (keg.rab || []).length + ' item RAB</strong> dan pagu <strong>' + fmtRp(keg.pagu) + '</strong> akan dihapus permanen.',
      detail: 'Tindakan ini tidak dapat dibatalkan.',
      confirmText: 'Ya, Hapus Kegiatan',
      tone: 'danger',
      onConfirm: async function () {
        try {
          const data = await S.api('kegiatan.delete', { id: id });
          S.applyData(data);
          ui.showToast('Kegiatan "' + keg.nama + '" berhasil dihapus.', 'success');
          if (String(location.hash).indexOf('#/kegiatan/') === 0) S.navigate('#/kegiatan');
          else S.refresh();
        } catch (err) {
          ui.openAlertModal({
            title: 'Gagal menghapus kegiatan',
            message: 'Kegiatan tidak dapat dihapus oleh server.',
            items: (err.errors && err.errors.length) ? err.errors : [err.message],
            tone: 'danger',
            icon: 'alertTriangle'
          });
        }
      }
    });
  }

  /* ------------------------------------------------------------------------
     Tambah / edit item RAB
     ------------------------------------------------------------------------ */

  function openRabForm(kegId, itemId) {
    const keg = S.findKegiatan(kegId);
    if (!keg) {
      ui.showToast('Kegiatan tidak ditemukan.', 'error');
      return;
    }
    const editing = itemId ? (keg.rab || []).find(function (r) { return r.id === itemId; }) : null;
    if (itemId && !editing) {
      ui.showToast('Item RAB tidak ditemukan.', 'error');
      return;
    }

    const usage = S.getRabUsage(keg.id);
    const used = editing ? (usage.get(editing.id) || { volume: 0, nilai: 0 }) : { volume: 0, nilai: 0 };
    const locked = !!editing && used.volume > 1e-9;
    const totalRab = (keg.rab || []).reduce(function (sum, it) { return sum + S.itemJumlah(it); }, 0);
    const oldJumlah = editing ? S.itemJumlah(editing) : 0;
    const maxNewJumlah = keg.pagu - (totalRab - oldJumlah);

    const lockNote = locked
      ? '<div class="lock-note">' + icon('lock', 16) + '<div><strong>Volume, satuan, dan harga satuan dikunci.</strong> Item ini sudah terpakai pada pengajuan aktif sebesar ' + fmtQty(used.volume) + ' ' + esc(editing.satuan) + ' (' + fmtRp(used.nilai) + '). Anda masih dapat memperbaiki kode dan uraian.</div></div>'
      : '';

    const content = '' +
      '<form id="rabForm" novalidate autocomplete="off">' +
        '<div id="rabErrors" class="form-errors" hidden style="margin-bottom:16px"></div>' +
        lockNote +
        '<div class="field-grid">' +
          '<div class="field"><label for="rabKode">Kode Item</label><input class="input" id="rabKode" maxlength="12" placeholder="' + esc(editing ? 'cth. 1.8' : nextRabKode(keg)) + '" value="' + esc(editing ? editing.kode : '') + '"><span class="field-hint">Otomatis bila dikosongkan.</span></div>' +
          '<div class="field"><label for="rabUraian">Uraian Mata Anggaran <span class="req">*</span></label><input class="input" id="rabUraian" maxlength="140" placeholder="cth. Bibit hortikultura unggul" value="' + esc(editing ? editing.uraian : '') + '"></div>' +
          '<div class="field"><label for="rabVolume">Volume <span class="req">*</span></label><input class="input" id="rabVolume" type="number" step="any" min="0" inputmode="decimal" placeholder="0" value="' + (editing ? esc(editing.volume) : '') + '" ' + (locked ? 'disabled' : '') + '></div>' +
          '<div class="field"><label for="rabSatuan">Satuan <span class="req">*</span></label><input class="input" id="rabSatuan" maxlength="20" placeholder="cth. bibit, unit, orang" value="' + esc(editing ? editing.satuan : '') + '" ' + (locked ? 'disabled' : '') + '></div>' +
          '<div class="field"><label for="rabHarga">Harga Satuan <span class="req">*</span></label><div class="input-affix"><span class="prefix">Rp</span><input class="input" id="rabHarga" inputmode="numeric" placeholder="0" value="' + (editing ? formatRupiahInput(editing.hargaSatuan) : '') + '" ' + (locked ? 'disabled' : '') + '></div></div>' +
          '<div class="field"><label>Jumlah Item</label><div class="readonly-box readonly-box--strong" id="rabJumlahPreview">Rp 0</div><span class="field-hint" id="rabPreviewNote"></span></div>' +
        '</div>' +
      '</form>';

    ui.openModal({
      title: editing ? 'Edit Item RAB' : 'Tambah Item RAB',
      subtitle: editing ? 'Perbarui rincian mata anggaran pada RAB kegiatan.' : 'Tambahkan mata anggaran baru ke dalam RAB kegiatan.',
      size: 'md',
      content: content,
      footer: '<button type="button" class="btn btn--ghost" data-action="close-modal">Batal</button>' +
        '<button type="submit" form="rabForm" class="btn btn--primary" id="btnSaveRab">' + icon('check', 16) + (editing ? ' Simpan Perubahan' : ' Simpan Item RAB') + '</button>'
    });

    bindRabForm(keg.id, editing ? editing.id : null);
  }

  function bindRabForm(kegId, itemId) {
    const form = document.getElementById('rabForm');
    const volInput = document.getElementById('rabVolume');
    const hargaInput = document.getElementById('rabHarga');
    const preview = document.getElementById('rabJumlahPreview');
    const note = document.getElementById('rabPreviewNote');
    if (!form) return;

    function roomInfo() {
      const keg = S.findKegiatan(kegId);
      const editing = itemId ? (keg.rab || []).find(function (r) { return r.id === itemId; }) : null;
      const totalRab = (keg.rab || []).reduce(function (sum, it) { return sum + S.itemJumlah(it); }, 0);
      const oldJumlah = editing ? S.itemJumlah(editing) : 0;
      return { keg: keg, editing: editing, maxNew: keg.pagu - (totalRab - oldJumlah) };
    }

    function refresh() {
      const info = roomInfo();
      const vol = parseFloat(String(volInput.value).replace(',', '.'));
      const harga = parseRupiahInput(hargaInput.value);
      const jumlah = Number.isFinite(vol) && vol > 0 ? Math.round(vol * harga) : 0;
      if (preview) preview.textContent = fmtRp(jumlah);
      if (note) {
        const over = jumlah > info.maxNew + 0.5;
        note.classList.toggle('field-error', over);
        if (over) note.textContent = 'Melebihi ruang RAB sebesar ' + fmtRp(jumlah - info.maxNew) + '.';
        else note.textContent = 'Ruang RAB tersedia: ' + fmtRp(Math.max(0, info.maxNew)) + (info.maxNew > 0 ? ' · sisa setelah item ini ' + fmtRp(info.maxNew - jumlah) : '');
      }
    }

    hargaInput.addEventListener('input', function () {
      hargaInput.value = formatRupiahInput(hargaInput.value);
      refresh();
    });
    volInput.addEventListener('input', refresh);
    refresh();

    form.addEventListener('submit', async function (e) {
      e.preventDefault();
      const info = roomInfo();
      const errors = [];
      const keg = info.keg;
      const editing = info.editing;
      const kodeRaw = document.getElementById('rabKode').value.trim();
      const uraian = document.getElementById('rabUraian').value.trim();
      let volume = parseFloat(String(volInput.value).replace(',', '.'));
      const satuan = document.getElementById('rabSatuan').value.trim();
      let harga = parseRupiahInput(hargaInput.value);

      const usage = S.getRabUsage(keg.id);
      const used = editing ? (usage.get(editing.id) || { volume: 0, nilai: 0 }) : { volume: 0, nilai: 0 };
      const locked = !!editing && used.volume > 1e-9;
      if (locked) {
        volume = S.num(editing.volume);
        harga = S.num(editing.hargaSatuan);
      }

      if (!uraian) errors.push('Uraian mata anggaran wajib diisi.');
      if (!Number.isFinite(volume) || volume <= 0) errors.push('Volume harus lebih dari 0.');
      if (!satuan) errors.push('Satuan wajib diisi.');
      if (!(harga > 0)) errors.push('Harga satuan harus lebih dari 0.');

      const finalKode = kodeRaw || (editing ? editing.kode : nextRabKode(keg));
      if ((keg.rab || []).some(function (r) { return (!editing || r.id !== editing.id) && String(r.kode).toLowerCase() === finalKode.toLowerCase(); })) {
        errors.push('Kode item RAB "' + finalKode + '" sudah digunakan pada kegiatan ini.');
      }

      const jumlah = Number.isFinite(volume) && volume > 0 && harga > 0 ? Math.round(volume * harga) : 0;
      if (jumlah > info.maxNew + 0.5) {
        errors.push('Jumlah item (' + fmtRp(jumlah) + ') melebihi ruang RAB yang tersedia (' + fmtRp(info.maxNew) + '). Kurangi volume/harga atau perbesar pagu kegiatan.');
      }
      if (locked && volume < used.volume - 1e-9) {
        errors.push('Volume tidak boleh lebih kecil dari volume yang sudah terpakai (' + fmtQty(used.volume) + ' ' + editing.satuan + ').');
      }

      if (errors.length) {
        ui.showFormErrors('rabErrors', errors);
        return;
      }

      const btn = document.getElementById('btnSaveRab');
      ui.setBusy(btn, true, 'Menyimpan...');
      try {
        const data = await S.api('rab.save', {
          kegiatanId: keg.id,
          id: editing ? editing.id : null,
          kode: finalKode,
          uraian: uraian,
          volume: volume,
          satuan: locked ? editing.satuan : satuan,
          hargaSatuan: harga
        });
        S.applyData(data);
        ui.closeModal();
        S.refresh();
        ui.showToast(editing ? 'Item RAB berhasil diperbarui.' : 'Item RAB baru berhasil ditambahkan.', 'success');
      } catch (err) {
        ui.setBusy(btn, false);
        ui.showFormErrors('rabErrors', (err.errors && err.errors.length) ? err.errors : [err.message]);
      }
    });
  }

  function requestDeleteRab(kegId, itemId) {
    const keg = S.findKegiatan(kegId);
    const item = keg ? (keg.rab || []).find(function (r) { return r.id === itemId; }) : null;
    if (!keg || !item) {
      ui.showToast('Item RAB tidak ditemukan.', 'error');
      return;
    }
    const usage = S.getRabUsage(keg.id);
    const used = usage.get(item.id) || { volume: 0, nilai: 0 };
    if (used.volume > 1e-9) {
      ui.openAlertModal({
        title: 'Item RAB tidak dapat dihapus',
        message: 'Item <strong>' + esc(item.uraian) + '</strong> sudah terpakai pada pengajuan aktif sebesar <strong>' + fmtQty(used.volume) + ' ' + esc(item.satuan) + '</strong> (' + fmtRp(used.nilai) + ').',
        tone: 'ochre',
        icon: 'lock',
        items: ['Kurangi atau hapus pengajuan aktif yang memakai item ini terlebih dahulu.', 'Atau pertahankan item agar nilai pengajuan lama tetap valid.'],
        buttonText: 'Mengerti'
      });
      return;
    }
    const sisaSetelah = keg.pagu - ((keg.rab || []).reduce(function (sum, it) { return sum + S.itemJumlah(it); }, 0) - S.itemJumlah(item));
    ui.confirmAction({
      title: 'Hapus item RAB?',
      message: 'Item <strong>' + esc(item.uraian) + '</strong> (' + fmtRp(S.itemJumlah(item)) + ') akan dihapus dari RAB kegiatan <strong>' + esc(keg.nama) + '</strong>.',
      detail: 'Pagu kegiatan tidak berubah. Sisa pagu yang belum dirinci menjadi <strong>' + fmtRp(sisaSetelah) + '</strong>.',
      confirmText: 'Ya, Hapus Item',
      tone: 'danger',
      onConfirm: async function () {
        try {
          const data = await S.api('rab.delete', { kegiatanId: keg.id, id: itemId });
          S.applyData(data);
          S.refresh();
          ui.showToast('Item RAB "' + item.uraian + '" berhasil dihapus.', 'success');
        } catch (err) {
          ui.openAlertModal({
            title: 'Gagal menghapus item RAB',
            message: 'Item RAB tidak dapat dihapus oleh server.',
            items: (err.errors && err.errors.length) ? err.errors : [err.message],
            tone: 'danger',
            icon: 'alertTriangle'
          });
        }
      }
    });
  }

  /* ------------------------------------------------------------------------
     Impor RAB ke kegiatan yang sudah ada (upload file RAB)
     ------------------------------------------------------------------------ */

  function rabImportPreviewHTML(parsed, room, fits) {
    const items = parsed.items || [];
    const total = S.num(parsed.total);
    const after = room - total;
    const rows = items.map(function (it) {
      const jumlah = Math.round(S.num(it.volume) * S.num(it.hargaSatuan));
      return '' +
        '<tr>' +
          '<td><span class="code-chip">' + esc(it.kode) + '</span></td>' +
          '<td><strong class="import-item-name">' + esc(it.uraian) + '</strong></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtQty(it.volume) + ' ' + esc(it.satuan) + '</span></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(it.hargaSatuan) + '</span></td>' +
          '<td class="ta-right"><span class="cell-main">' + fmtRp(jumlah) + '</span></td>' +
        '</tr>';
    }).join('');

    return '' +
      '<div class="import-summary">' +
        '<div class="import-summary__top">' +
          '<div>' +
            '<span class="import-summary__eyebrow">Pratinjau impor</span>' +
            '<strong>' + items.length + ' item RAB siap ditambahkan</strong>' +
            '<small>Sheet: ' + esc(parsed.sheet || '—') + ' · file ' + esc(parsed.filename || '') + '</small>' +
          '</div>' +
          '<span class="soft-chip ' + (fits ? 'soft-chip--green' : '') + '">' + (fits ? 'Ruang RAB cukup' : 'Melebihi ruang RAB') + '</span>' +
        '</div>' +
        '<div class="import-summary__stats">' +
          '<div><span>Total item diimpor</span><strong>' + fmtRp(total) + '</strong></div>' +
          '<div><span>Ruang RAB tersedia</span><strong>' + fmtRp(room) + '</strong></div>' +
          '<div class="' + (fits ? '' : 'is-over') + '"><span>Sisa ruang setelah impor</span><strong>' + (fits ? fmtRp(after) : '−' + fmtRp(Math.abs(after))) + '</strong></div>' +
        '</div>' +
        (!fits
          ? '<div class="callout callout--danger" style="margin-top:12px">' + icon('alertTriangle', 17) + '<div><strong>Total item melebihi ruang RAB sebesar ' + fmtRp(Math.abs(after)) + '.</strong> Perbesar pagu kegiatan atau kurangi item terlebih dahulu. Impor belum dapat dijalankan.</div></div>'
          : '') +
        uploadWarningsHTML(parsed.warnings) +
        '<div class="import-preview__scroll">' +
          '<table class="table table--import">' +
            '<thead><tr><th>Kode</th><th>Uraian Mata Anggaran</th><th class="ta-right">Volume</th><th class="ta-right">Harga Satuan</th><th class="ta-right">Jumlah</th></tr></thead>' +
            '<tbody>' + rows + '</tbody>' +
            '<tfoot><tr><td colspan="4">Total ' + items.length + ' item</td><td class="ta-right">' + fmtRp(total) + '</td></tr></tfoot>' +
          '</table>' +
        '</div>' +
        '<p class="import-preview__note">' + icon('info', 14) + '<span>Hanya item RAB yang ditambahkan ke kegiatan ini; identitas dan pagu kegiatan tidak diubah' + (parsed.kegiatan && parsed.kegiatan.nama ? ' (nama di berkas: <strong>' + esc(parsed.kegiatan.nama) + '</strong>)' : '') + '.</span></p>' +
      '</div>';
  }

  function openRabImportModal(kegId) {
    const keg = S.findKegiatan(kegId);
    if (!keg) {
      ui.showToast('Kegiatan tidak ditemukan.', 'error');
      return;
    }
    const stats = S.getKegiatanStats(keg);
    const room = Math.max(0, S.num(keg.pagu) - S.num(stats.totalRab));

    const content = '' +
      '<div id="rabImportErrors" class="form-errors" hidden style="margin-bottom:14px"></div>' +
      '<div class="rab-import-target">' +
        '<div class="rab-import-target__keg">' +
          '<span>Kegiatan tujuan</span>' +
          '<strong>' + esc(keg.nama) + '</strong>' +
          '<small>Kode ' + esc(keg.kode) + ' · ' + stats.rabCount + ' item RAB saat ini</small>' +
        '</div>' +
        '<div class="rab-import-target__room">' +
          '<span>Ruang RAB tersedia</span>' +
          '<strong>' + fmtRp(room) + '</strong>' +
          '<small>Pagu ' + fmtRp(keg.pagu) + ' − Total RAB ' + fmtRp(stats.totalRab) + '</small>' +
        '</div>' +
      '</div>' +
      rabUploadHTML('rabImportUpload') +
      '<div id="rabImportPreview" class="rab-import-preview" hidden></div>';

    ui.openModal({
      title: 'Upload File RAB',
      subtitle: 'Impor item RAB dari Excel.',
      size: 'lg',
      content: content,
      footer: '<button type="button" class="btn btn--ghost" data-action="close-modal">Batal</button>' +
        '<button type="button" class="btn btn--primary" id="btnImportRab" disabled>' + icon('upload', 16) + ' Tambahkan ke RAB</button>'
    });

    const preview = document.getElementById('rabImportPreview');
    const importBtn = document.getElementById('btnImportRab');
    const errorsBox = document.getElementById('rabImportErrors');
    const idleLabel = importBtn ? importBtn.innerHTML : '';
    let parsedResult = null;

    function disableImport(label) {
      if (!importBtn) return;
      importBtn.disabled = true;
      importBtn.innerHTML = label || idleLabel;
    }

    if (importBtn) {
      importBtn.addEventListener('click', async function () {
        if (!parsedResult || !(parsedResult.items || []).length || importBtn.disabled) return;
        if (errorsBox) { errorsBox.hidden = true; errorsBox.innerHTML = ''; }
        ui.setBusy(importBtn, true, 'Menambahkan...');
        try {
          const data = await S.api('rab.import', {
            kegiatanId: keg.id,
            items: parsedResult.items
          });
          const added = data.imported || parsedResult.items.length;
          const fileName = parsedResult.filename || 'file RAB';
          const total = parsedResult.total || 0;
          S.applyData(data);
          ui.closeModal();
          S.refresh();
          ui.showToast(added + ' item RAB (' + fmtRp(total) + ') dari "' + fileName + '" berhasil ditambahkan.', 'success');
        } catch (err) {
          ui.setBusy(importBtn, false);
          ui.showFormErrors('rabImportErrors', (err.errors && err.errors.length) ? err.errors : [err.message]);
          const first = errorsBox && errorsBox.scrollIntoView ? errorsBox : null;
          if (first) {
            try { first.scrollIntoView({ block: 'nearest' }); } catch (ignored) { /* abaikan */ }
          }
        }
      });
    }

    bindRabUpload(document.getElementById('rabImportUpload'), {
      onParsed: function (parsed, fileMeta) {
        parsedResult = parsed;
        const fits = S.num(parsed.total) <= room + 0.5;
        const count = (parsed.items || []).length;
        if (preview) {
          preview.hidden = false;
          preview.innerHTML = rabImportPreviewHTML(parsed, room, fits);
        }
        if (importBtn) {
          importBtn.disabled = !fits || count === 0;
          importBtn.innerHTML = icon('upload', 16) + (fits ? ' Tambahkan ' + count + ' Item ke RAB' : ' Total Melebihi Ruang RAB');
        }
        return '' +
          '<div class="upload-result upload-result--compact">' +
            uploadSuccessHeadHTML(parsed, fileMeta) +
            '<p class="upload-result__note">Pratinjau item dan pemeriksaan ruang RAB tampil di bawah. Tombol <strong>Tambahkan ' + count + ' Item ke RAB</strong> aktif bila total tidak melebihi ruang yang tersedia.</p>' +
          '</div>';
      },
      onError: function () {
        parsedResult = null;
        if (preview) { preview.hidden = true; preview.innerHTML = ''; }
        disableImport(idleLabel);
      }
    });
  }

  S.formKegiatan = {
    openKegiatanForm: openKegiatanForm,
    openKegiatanEditForm: openKegiatanEditForm,
    requestDeleteKegiatan: requestDeleteKegiatan,
    openRabForm: openRabForm,
    openRabImportModal: openRabImportModal,
    requestDeleteRab: requestDeleteRab,
    nextRabKode: nextRabKode
  };
})();
