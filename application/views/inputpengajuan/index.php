<?php
if (!is_logged_in()) {
    return;
}
$kegiatan_list = isset($kegiatan_list) && is_array($kegiatan_list) ? $kegiatan_list : [];
$max_file_mb = isset($max_file_mb) ? (int) $max_file_mb : 8;
?>
<div class="agro-page-head">
    <div>
        <div class="agro-page-head__eyebrow">Kelola Pengajuan <span>·</span> Input Langsung</div>
        <h1>Input Pengajuan</h1>
    </div>
    <div class="agro-page-head__actions">
        <a class="btn btn-secondary" href="<?php echo site_url('pengajuan'); ?>"><?php echo agro_icon('arrowLeft', 15); ?> Proses Pengajuan</a>
    </div>
</div>

<section class="card agro-form-card">
    <div class="card-body">
        <form id="inputPengajuanForm" method="post" action="<?php echo site_url('inputpengajuan/simpan'); ?>" enctype="multipart/form-data" novalidate autocomplete="off">
            <div class="agro-upload-box">
                <label for="ipFile" class="agro-upload-box__label"><?php echo agro_icon('upload', 16); ?> Upload Surat Pengajuan <span>opsional</span></label>
                <div class="agro-upload-box__row">
                    <input type="file" id="ipFile" name="file_pengajuan" accept=".pdf,application/pdf" class="form-control">
                    <button type="button" class="btn btn-secondary" id="btnParseFile">Baca Data dari PDF</button>
                </div>
                <small class="text-muted">Format PDF, maks. <?php echo $max_file_mb; ?> MB. Data yang diambil dari surat: nomor, tanggal, kegiatan, keperluan, satuan/volume, dan nilai pengajuan ini.</small>
                <div id="ipParseStatus" class="agro-parse-status" hidden></div>
            </div>

            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="ipNomor">Nomor Surat <span class="text-danger">*</span></label>
                    <input class="form-control" id="ipNomor" name="noSurat" maxlength="50" placeholder="cth. 018/SP/BRMP/2026" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="ipTanggal">Tanggal Pengajuan</label>
                    <input class="form-control" id="ipTanggal" name="tanggal" type="date" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="ipJenis">Jenis</label>
                    <select class="form-select" id="ipJenis" name="jenis">
                        <option value="Keduanya">Keduanya</option>
                        <option value="Dinas">Perjalanan Dinas</option>
                        <option value="NDinas">Belanja Barang</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="ipKegiatan">Kegiatan <span class="text-danger">*</span></label>
                    <select class="form-select" id="ipKegiatan" name="kegiatan_id" required>
                        <option value="">— Pilih kegiatan —</option>
                        <?php foreach ($kegiatan_list as $keg): ?>
                            <option value="<?php echo html_escape($keg->id); ?>" data-nama="<?php echo html_escape($keg->nama); ?>" data-kode="<?php echo html_escape($keg->kode); ?>"><?php echo html_escape($keg->kode . ' · ' . $keg->nama); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <small class="text-muted" id="ipKegiatanHint">PJ/PUMK surat mengikuti penanggung jawab kegiatan yang dipilih.</small>
                </div>
                <div class="col-12">
                    <label class="form-label" for="ipRinci">Keperluan / Untuk Keperluan <span class="text-danger">*</span></label>
                    <textarea class="form-control" id="ipRinci" name="rinci" rows="3" placeholder="cth. PD Verval Desember 2026 ..." required></textarea>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="ipNominal">Pengajuan Ini (Rp)</label>
                    <input class="form-control" id="ipNominal" name="nominal" inputmode="numeric" placeholder="0" autocomplete="off">
                </div>
                <div class="col-md-8 d-flex align-items-end">
                    <div class="form-text mb-2">Nilai total "Pengajuan ini" dari surat. Boleh dikosongkan bila tidak diketahui.</div>
                </div>
            </div>

            <div id="ipRincianWrap" class="agro-rincian-table" hidden>
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mt-3 mb-2">
                    <h5 class="mb-0">Rincian dari Surat Pengajuan</h5>
                    <span class="badge badge-info" id="ipRincianCount">0 item</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0" id="ipRincianTable">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Uraian</th>
                                <th class="text-end">Volume</th>
                                <th>Satuan</th>
                                <th class="text-end">Harga</th>
                                <th class="text-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot>
                            <tr>
                                <th colspan="5" class="text-end">Total Rincian</th>
                                <th class="text-end" id="ipRincianTotal">Rp 0</th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <input type="hidden" id="ipRincianJson" name="rincian_json" value="">

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a class="btn btn-secondary" href="<?php echo site_url('pengajuan'); ?>">Batal</a>
                <button type="submit" class="btn btn-primary" id="ipSubmit"><?php echo agro_icon('check', 16); ?> Simpan Pengajuan</button>
            </div>
        </form>
    </div>
</section>

<script>
(function () {
    var PARSE_URL = <?php echo json_encode(site_url('inputpengajuan/parse')); ?>;
    var form = document.getElementById('inputPengajuanForm');
    var fileInput = document.getElementById('ipFile');
    var btnParse = document.getElementById('btnParseFile');
    var statusBox = document.getElementById('ipParseStatus');
    var nomorEl = document.getElementById('ipNomor');
    var tanggalEl = document.getElementById('ipTanggal');
    var jenisEl = document.getElementById('ipJenis');
    var kegEl = document.getElementById('ipKegiatan');
    var rinciEl = document.getElementById('ipRinci');
    var nominalEl = document.getElementById('ipNominal');
    var rincianWrap = document.getElementById('ipRincianWrap');
    var rincianTbody = document.querySelector('#ipRincianTable tbody');
    var rincianCount = document.getElementById('ipRincianCount');
    var rincianTotal = document.getElementById('ipRincianTotal');
    var rincianJson = document.getElementById('ipRincianJson');
    var hintEl = document.getElementById('ipKegiatanHint');
    var parsedItems = [];

    function esc(v) {
        return String(v == null ? '' : v).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function rp(n) { return 'Rp ' + Number(n || 0).toLocaleString('id-ID'); }
    function num(n) { var x = Number(String(n == null ? '' : n).replace(/[^0-9.-]/g, '')); return isFinite(x) ? x : 0; }
    function fmtNominal(v) {
        var d = String(v == null ? '' : v).replace(/[^0-9]/g, '');
        if (!d) return '';
        return Number(d).toLocaleString('id-ID');
    }
    function setStatus(text, type) {
        statusBox.hidden = false;
        statusBox.className = 'agro-parse-status' + (type ? ' is-' + type : '');
        statusBox.textContent = text;
    }
    // Samakan nilai <select> native sekaligus tampilan Select2 (bila aktif).
    function setSelectValue(el, value) {
        if (!el) return;
        el.value = value;
        if (window.jQuery && window.jQuery.fn.select2 && window.jQuery(el).hasClass('select2-hidden-accessible')) {
            window.jQuery(el).val(value).trigger('change');
        }
    }
    function tokens(text) {
        var stop = { yang: 1, dan: 1, di: 1, ke: 1, dari: 1, untuk: 1, dalam: 1, rangka: 1, pada: 1, atau: 1, dengan: 1, kegiatan: 1, sub: 1, program: 1, strategis: 1, utama: 1, kementerian: 1, pertanian: 1 };
        return String(text || '').toLowerCase().replace(/[^a-z0-9]+/g, ' ').split(' ').filter(function (w) { return w.length > 2 && !stop[w]; });
    }
    function pickKegiatan(text) {
        var target = tokens(text);
        if (!target.length) return null;
        var set = {};
        target.forEach(function (w) { set[w] = true; });
        var best = null, bestScore = 0;
        Array.prototype.forEach.call(kegEl.options, function (opt) {
            if (!opt.value) return;
            var nama = opt.getAttribute('data-nama') || opt.textContent;
            var a = tokens(nama);
            if (!a.length) return;
            var hits = 0;
            a.forEach(function (w) { if (set[w]) hits += 1; });
            var score = hits / a.length;
            if (score > bestScore) { bestScore = score; best = opt; }
        });
        return bestScore >= 0.5 ? best : null;
    }
    function renderRincian(items) {
        parsedItems = Array.isArray(items) ? items : [];
        rincianTbody.innerHTML = '';
        var total = 0;
        parsedItems.forEach(function (it, i) {
            var jumlah = num(it.jumlah);
            total += jumlah;
            var tr = document.createElement('tr');
            tr.innerHTML = '<td>' + (i + 1) + '</td>' +
                '<td>' + esc(it.uraian) + '</td>' +
                '<td class="text-end">' + esc(num(it.volume).toLocaleString('id-ID')) + '</td>' +
                '<td>' + esc(it.satuan || '') + '</td>' +
                '<td class="text-end">' + rp(it.harga) + '</td>' +
                '<td class="text-end">' + rp(jumlah) + '</td>';
            rincianTbody.appendChild(tr);
        });
        rincianCount.textContent = parsedItems.length + ' item';
        rincianTotal.textContent = rp(total);
        rincianWrap.hidden = parsedItems.length === 0;
        rincianJson.value = parsedItems.length ? JSON.stringify(parsedItems) : '';
    }
    function applyExtracted(ex) {
        ex = ex || {};
        if (ex.nomor) nomorEl.value = String(ex.nomor).slice(0, 50);
        if (ex.tanggal && /^\d{4}-\d{2}-\d{2}$/.test(ex.tanggal)) tanggalEl.value = ex.tanggal;
        if (ex.keperluan) rinciEl.value = String(ex.keperluan);
        if (ex.nominal) nominalEl.value = fmtNominal(ex.nominal);
        var jenisLabel = { Dinas: 'Perjalanan Dinas', NDinas: 'Belanja Barang', Keduanya: 'Keduanya' };
        if (ex.jenis && jenisLabel[ex.jenis]) setSelectValue(jenisEl, ex.jenis);
        var parts = [];
        if (ex.nomor) parts.push('No. ' + ex.nomor);
        if (ex.tanggal_text || ex.tanggal) parts.push(ex.tanggal_text || ex.tanggal);
        if (ex.nominal) parts.push(rp(ex.nominal));
        if (ex.jenis && jenisLabel[ex.jenis]) parts.push('Jenis: ' + jenisLabel[ex.jenis]);
        if (Array.isArray(ex.items) && ex.items.length) {
            var units = Array.isArray(ex.satuan) ? ex.satuan : [];
            parts.push(ex.items.length + ' rincian' + (units.length ? ' (' + units.join(', ') + ')' : ''));
        }
        if (ex.kegiatan) {
            var match = pickKegiatan(ex.kegiatan);
            if (match) {
                setSelectValue(kegEl, match.value);
                hintEl.textContent = 'Kegiatan dipilih otomatis dari surat: ' + ex.kegiatan;
                parts.push('kegiatan cocok');
            } else {
                hintEl.textContent = 'Kegiatan pada surat: ' + ex.kegiatan + ' — pilih kegiatan yang sesuai.';
                parts.push('kegiatan belum cocok, pilih manual');
            }
        }
        renderRincian(ex.items || []);
        if (parts.length) setStatus('Terbaca: ' + parts.join(' · ') + '.', 'ok');
        else setStatus('Teks PDF terbaca, tetapi field tidak dikenali. Isi formulir secara manual.', 'warn');
    }

    btnParse.addEventListener('click', function () {
        var file = fileInput.files && fileInput.files[0];
        if (!file) {
            setStatus('Pilih berkas PDF surat pengajuan terlebih dahulu.', 'warn');
            return;
        }
        if (!/\.pdf$/i.test(file.name)) {
            setStatus('Berkas harus berformat PDF.', 'error');
            return;
        }
        var fd = new FormData();
        fd.append('file', file);
        btnParse.disabled = true;
        btnParse.textContent = 'Membaca...';
        setStatus('Membaca berkas PDF...', '');
        fetch(PARSE_URL, {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: fd
        })
            .then(function (r) { return r.json().catch(function () { return null; }); })
            .then(function (res) {
                btnParse.disabled = false;
                btnParse.textContent = 'Baca Data dari PDF';
                if (!res || res.status !== 'success') {
                    setStatus((res && res.message) ? res.message : 'Gagal membaca berkas PDF.', 'error');
                    return;
                }
                applyExtracted(res.extracted || {});
            })
            .catch(function () {
                btnParse.disabled = false;
                btnParse.textContent = 'Baca Data dari PDF';
                setStatus('Tidak dapat terhubung ke server.', 'error');
            });
    });

    fileInput.addEventListener('change', function () {
        renderRincian([]);
        if (fileInput.files && fileInput.files[0]) {
            setStatus('Berkas dipilih: ' + fileInput.files[0].name + '. Klik "Baca Data dari PDF" untuk mengisi formulir otomatis.', '');
        } else {
            statusBox.hidden = true;
        }
    });

    nominalEl.addEventListener('input', function () {
        nominalEl.value = fmtNominal(nominalEl.value);
    });

    form.addEventListener('submit', function (e) {
        if (!form.checkValidity()) {
            e.preventDefault();
            form.reportValidity();
            return;
        }
        nominalEl.value = String(nominalEl.value || '').replace(/[^0-9]/g, '');
        var btn = document.getElementById('ipSubmit');
        btn.disabled = true;
        btn.textContent = 'Menyimpan...';
    });
})();
</script>
