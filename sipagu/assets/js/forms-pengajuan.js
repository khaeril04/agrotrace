/* ==========================================================================
   SIPAGU — forms-pengajuan.js
   Kerangka formulir catat/edit pengajuan dan render baris item.
   ========================================================================== */
(function () {
  'use strict';

  const S = window.SIPAGU;
  if (!S) return;

  const icon = S.icon;
  const esc = S.esc;
  const fmtRp = S.fmtRp;
  const fmtQty = S.fmtQty;
  const ui = S.ui;

  function itemRowHTML(index, row, keg, usage) {
    const rab = (keg.rab || []).find(function (it) { return it.id === row.rabItemId; });
    let rem = 0;
    if (rab) {
      const used = usage.get(rab.id) || { volume: 0, nilai: 0 };
      rem = Math.max(0, S.num(rab.volume) - used.volume);
    }
    const selectedId = rab ? rab.id : '';
    const options = (keg.rab || []).map(function (it) {
      const u = usage.get(it.id) || { volume: 0, nilai: 0 };
      const sisa = Math.max(0, S.num(it.volume) - u.volume);
      const selected = it.id === selectedId;
      const disabled = sisa <= 1e-9 && !selected;
      return '<option value="' + it.id + '"' + (selected ? ' selected' : '') + (disabled ? ' disabled' : '') + '>' +
        esc(it.kode) + ' · ' + esc(it.uraian) + ' — sisa ' + fmtQty(sisa) + ' ' + esc(it.satuan) + '</option>';
    }).join('');

    const volumeRaw = row.volume == null ? '' : String(row.volume);
    const vol = parseFloat(volumeRaw.replace(',', '.'));
    const validVol = Number.isFinite(vol) && vol > 0;
    const harga = rab ? S.num(rab.hargaSatuan) : 0;
    const subtotal = rab && validVol ? Math.round(vol * harga) : 0;
    const over = !!rab && validVol && vol > rem + 1e-9;
    const saturated = !!rab && rem <= 1e-9;

    let helper;
    if (!rab) helper = 'Pilih mata anggaran yang akan digunakan.';
    else if (over) helper = 'Melebihi sisa RAB (sisa ' + fmtQty(rem) + ' ' + rab.satuan + ').';
    else if (saturated) helper = 'Sisa RAB untuk item ini sudah habis.';
    else helper = 'Sisa RAB tersedia: ' + fmtQty(rem) + ' ' + rab.satuan + '.';

    return '' +
      '<div class="pj-item' + (over ? ' is-over' : '') + '" data-row="' + index + '">' +
        '<span class="pj-item__no" aria-hidden="true">' + String(index + 1).padStart(2, '0') + '</span>' +
        '<div class="pj-item__fields">' +
          '<div class="field">' +
            '<label for="pjItemRab' + index + '">Mata Anggaran RAB</label>' +
            '<div class="select-wrap"><select class="input item-rab" id="pjItemRab' + index + '">' +
              '<option value="">Pilih item RAB…</option>' + options +
            '</select></div>' +
            '<div class="item-helper' + (over ? ' is-over' : '') + '">' + esc(helper) + '</div>' +
          '</div>' +
          '<div class="pj-item__nums">' +
            '<div class="field"><label for="pjItemVol' + index + '">Volume</label>' +
              '<div class="input-affix"><input class="input item-volume" id="pjItemVol' + index + '" type="number" step="any" min="0" inputmode="decimal" placeholder="0" value="' + esc(volumeRaw) + '"' + (!rab || saturated ? ' disabled' : '') + '><span class="suffix item-satuan">' + esc(rab ? rab.satuan : '—') + '</span></div>' +
            '</div>' +
            '<div class="field"><label>Harga Satuan</label><div class="readonly-box item-harga">' + (rab ? fmtRp(harga) : '—') + '</div></div>' +
            '<div class="field"><label>Subtotal</label><div class="readonly-box readonly-box--strong item-subtotal">' + fmtRp(subtotal) + '</div></div>' +
            '<button type="button" class="icon-btn icon-btn--sm item-remove" data-remove-row="' + index + '" aria-label="Hapus item pengajuan ke-' + (index + 1) + '" title="Hapus item">' + icon('x', 15) + '</button>' +
          '</div>' +
        '</div>' +
      '</div>';
  }

  function summaryCardHTML() {
    return '' +
      '<aside class="form-aside" aria-label="Ringkasan posisi anggaran">' +
        '<div class="summary-card" id="pjSummaryCard">' +
          '<div class="summary-card__head">' +
            '<span class="summary-card__eyebrow">Ringkasan Otomatis</span>' +
            '<h3>Posisi Pengajuan</h3>' +
            '<p id="sumKegName">—</p>' +
          '</div>' +
          '<div class="sum-block">' +
            '<div class="sum-row"><span>Pagu Kegiatan</span></div>' +
            '<strong class="sum-value" id="sumPagu">—</strong>' +
          '</div>' +
          '<div class="sum-block">' +
            '<div class="sum-row"><span>Pengajuan Sebelumnya</span><strong id="sumPrevPct">0%</strong></div>' +
            '<strong class="sum-value" id="sumPrev" style="font-size:20px">Rp 0</strong>' +
          '</div>' +
          '<div class="sum-block sum-block--highlight">' +
            '<div class="sum-row"><span>Nilai Pengajuan Ini</span></div>' +
            '<strong class="sum-value" id="sumNilai">Rp 0</strong>' +
          '</div>' +
          '<div class="sum-rule"></div>' +
          '<div class="sum-row"><span>Realisasi s.d. Pengajuan</span><strong id="sumCumPct">0%</strong></div>' +
          '<strong class="sum-value sum-value--cum" id="sumCum">Rp 0</strong>' +
          '<div class="sum-stack" aria-hidden="true">' +
            '<span class="sum-stack__prev" id="barPrev" style="width:0%"></span>' +
            '<span class="sum-stack__cur" id="barCur" style="width:0%"></span>' +
            '<span class="sum-stack__rem" id="barRemain" style="width:100%"></span>' +
          '</div>' +
          '<div class="sum-legend">' +
            '<span><i style="background:var(--green-700)"></i>Sebelumnya</span>' +
            '<span><i style="background:var(--yellow-600)"></i>Pengajuan ini</span>' +
            '<span><i style="background:#C9D8C2"></i>Sisa</span>' +
          '</div>' +
          '<div class="sum-sisa-row">' +
            '<div class="sum-sisa-label"><span>Sisa Anggaran</span><span id="sumSisaPct">—</span></div>' +
            '<strong class="sum-value sum-value--sisa" id="sumSisa">—</strong>' +
            '<p class="sum-note" id="sumNote">Sisa = pagu dikurangi realisasi sampai pengajuan ini.</p>' +
          '</div>' +
        '</div>' +
      '</aside>';
  }

  function statusChoiceHTML() {
    return '' +
      '<div class="status-choice" role="radiogroup" aria-label="Status awal pengajuan">' +
        '<label class="status-option">' +
          '<input type="radio" name="pjStatus" value="diajukan" checked>' +
          '<span class="status-option__box">' + icon('clock', 17) + '<span><strong>Diajukan</strong><small>Masuk proses verifikasi. Tetap mengurangi sisa anggaran.</small></span></span>' +
        '</label>' +
        '<label class="status-option">' +
          '<input type="radio" name="pjStatus" value="dicairkan">' +
          '<span class="status-option__box">' + icon('checkCircle', 17) + '<span><strong>Langsung Dicairkan</strong><small>Dana sudah cair saat dicatat. Tetap mengurangi sisa anggaran.</small></span></span>' +
        '</label>' +
      '</div>';
  }

  function openPengajuanForm(options) {
    const opts = options || {};
    const editing = opts.editId ? S.findPengajuan(opts.editId) : null;
    if (opts.editId && !editing) {
      ui.showToast('Pengajuan tidak ditemukan.', 'error');
      return;
    }
    if (editing && editing.status === 'ditolak') {
      ui.showToast('Pengajuan yang ditolak tidak dapat diedit. Aktifkan kembali terlebih dahulu bila diperlukan.', 'info');
      return;
    }
    const kegList = S.db.kegiatan || [];
    if (!kegList.length) {
      ui.showToast('Tambahkan kegiatan dan RAB terlebih dahulu sebelum mencatat pengajuan.', 'info');
      if (S.navigate) S.navigate('#/kegiatan');
      return;
    }

    // Pengajuan selalu terikat pada satu kegiatan yang sedang dibuka.
    // Tidak ada pemilihan kegiatan di dalam formulir pengajuan.
    const contextKegId = editing ? editing.kegiatanId : (opts.kegiatanId || '');
    const contextKeg = contextKegId ? S.findKegiatan(contextKegId) : null;
    if (!contextKeg) {
      ui.showToast('Pilih kegiatan terlebih dahulu melalui menu Kegiatan & RAB, lalu klik “Catat Pengajuan” pada detail kegiatan.', 'info');
      if (S.navigate) S.navigate('#/kegiatan');
      return;
    }

    const model = {
      kegiatanId: contextKeg.id,
      nomorSurat: editing ? editing.nomorSurat : '',
      tanggal: editing ? editing.tanggal : S.todayISO(),
      perihal: editing ? editing.perihal : '',
      filePengajuan: editing ? (editing.filePengajuan || '') : '',
      jenis: editing ? (editing.jenis || '') : '',
      status: editing ? editing.status : 'diajukan',
      items: editing
        ? editing.items.map(function (it) { return { rabItemId: it.rabItemId, volume: it.volume }; })
        : [{ rabItemId: '', volume: '' }]
    };
    if (!model.items.length) model.items = [{ rabItemId: '', volume: '' }];

    const kegOptions = '<option value="' + contextKeg.id + '" selected>' + esc(contextKeg.kode) + ' · ' + esc(contextKeg.nama) + '</option>';

    const statusInfo = editing
      ? '<div class="callout callout--blue" style="margin-top:15px">' + icon('info', 17) + '<div><strong>Status saat ini: ' + S.statusLabel(editing.status) + '.</strong> Status tidak diubah dari form edit. Gunakan tombol tindakan di halaman detail untuk mencairkan atau menolak.</div></div>'
      : statusChoiceHTML();

    const existingFile = editing && editing.filePengajuanUrl
      ? '<div class="pj-upload__existing">' + icon('fileText', 14) + '<span>Surat tersimpan:</span><a href="' + esc(editing.filePengajuanUrl) + '" target="_blank" rel="noopener">Lihat surat pengajuan</a></div>'
      : '';

    const content = '' +
      '<form id="pengajuanForm" novalidate autocomplete="off">' +
        '<div class="form-layout">' +
          '<div class="form-main">' +
            '<div id="pjErrors" class="form-errors" hidden></div>' +
            '<section class="form-section">' +
              '<div class="form-section__head"><span class="step-no">1</span><div><h3>Informasi Surat Pengajuan</h3><p>Surat pengajuan menjadi dasar pemakaian pagu sesuai RAB awal.</p></div></div>' +
              '<div class="pj-upload">' +
                '<div class="pj-upload__head">' + icon('upload', 15) + '<strong>Upload Surat Pengajuan</strong><span>Opsional — data nomor, tanggal, perihal, dan rincian item dibaca otomatis dari PDF.</span></div>' +
                '<div class="pj-upload__row">' +
                  '<input class="input" type="file" id="pjFile" accept=".pdf,application/pdf">' +
                  '<span class="field-hint" id="pjFileStatus">Format PDF, maks. 8 MB.</span>' +
                '</div>' +
                existingFile +
                '<div class="pj-upload__result" id="pjFileResult" hidden></div>' +
              '</div>' +
              '<div class="field-grid">' +
                '<div class="field field--span2"><label for="pjKegiatan">Kegiatan</label>' +
                  '<div class="locked-select">' +
                    '<span class="locked-select__icon" aria-hidden="true">' + icon('lock', 15) + '</span>' +
                    '<select class="input" id="pjKegiatan" disabled aria-label="Kegiatan terkunci">' + kegOptions + '</select>' +
                  '</div>' +
                  '<span class="field-hint">' + (editing ? 'Kegiatan tidak dapat diubah saat mengedit pengajuan.' : 'Kegiatan terkunci sesuai halaman kegiatan yang sedang dibuka. Untuk kegiatan lain, buka detail kegiatan tersebut lalu klik “Catat Pengajuan”.') + '</span>' +
                '</div>' +
                '<div class="field"><label for="pjNomor">Nomor Surat Pengajuan <span class="req">*</span></label><input class="input" id="pjNomor" maxlength="80" placeholder="cth. 224/SP-HOR/XII/2026" value="' + esc(model.nomorSurat) + '"></div>' +
                '<div class="field"><label for="pjTanggal">Tanggal Surat <span class="req">*</span></label><input class="input" id="pjTanggal" type="date" value="' + esc(model.tanggal) + '"></div>' +
                '<div class="field field--span2"><label for="pjPerihal">Perihal / Kebutuhan <span class="req">*</span></label><input class="input" id="pjPerihal" maxlength="200" placeholder="cth. Pengadaan bibit hortikultura tahap II" value="' + esc(model.perihal) + '"></div>' +
              '</div>' +
              statusInfo +
            '</section>' +
            '<section class="form-section">' +
              '<div class="form-section__head form-section__head--row">' +
                '<div class="row"><span class="step-no">2</span><div><h3>Rincian Item Pengajuan</h3><p>Pilih mata anggaran dari RAB, lalu isi volume yang diajukan.</p></div></div>' +
                '<button type="button" class="btn btn--yellow btn--sm" id="btnAddPjItem">' + icon('plus', 14) + ' Tambah Item</button>' +
              '</div>' +
              '<div id="pjItems" class="pj-items"></div>' +
            '</section>' +
          '</div>' +
          summaryCardHTML() +
        '</div>' +
      '</form>';

    ui.openModal({
      title: editing ? 'Edit Pengajuan' : 'Catat Pengajuan Baru',
      subtitle: editing
        ? 'Perbarui data surat <strong>' + esc(editing.nomorSurat) + '</strong>. Posisi pengajuan setelahnya akan dihitung ulang otomatis.'
        : 'Lengkapi surat pengajuan dan item RAB yang digunakan. Ringkasan posisi anggaran terhitung otomatis.',
      size: 'xl',
      content: content,
      footer: '<button type="button" class="btn btn--ghost" data-action="close-modal">Batal</button>' +
        '<button type="submit" form="pengajuanForm" class="btn btn--primary" id="btnSavePengajuan">' + icon('check', 16) + (editing ? ' Simpan Perubahan' : ' Simpan Pengajuan') + '</button>'
    });

    S.formPengajuan.bind(model, editing);
  }

  S.formPengajuan = S.formPengajuan || {};
  S.formPengajuan.itemRowHTML = itemRowHTML;
  S.formPengajuan.open = openPengajuanForm;
})();
