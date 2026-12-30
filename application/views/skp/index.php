<?php
if (!is_logged_in()) {
    return;
}
$bulan_opts = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
$triwulan_opts = [1 => 'Triwulan I (Januari–Maret)', 'Triwulan II (April–Juni)', 'Triwulan III (Juli–September)', 'Triwulan IV (Oktober–Desember)'];
$CI =& get_instance();
$ai_ready = trim((string) $CI->config->item('skp_ai_api_key')) !== '';
$recap_lines = isset($recap['lines']) && is_array($recap['lines']) ? $recap['lines'] : [];
$row_fotos = function ($row) {
    $fotos = [];
    if (!empty($row['fotos']) && is_array($row['fotos'])) {
        foreach ($row['fotos'] as $f) {
            if (is_string($f) && trim($f) !== '') {
                $fotos[] = basename(trim($f));
            }
        }
    }
    if (!empty($row['foto'])) {
        $raw = $row['foto'];
        if (is_string($raw)) {
            $dec = json_decode($raw, true);
            if (is_array($dec)) {
                foreach ($dec as $f) {
                    if (is_string($f) && trim($f) !== '') {
                        $fotos[] = basename(trim($f));
                    }
                }
            } elseif (trim($raw) !== '') {
                $fotos[] = basename(trim($raw));
            }
        }
    }
    return array_values(array_unique($fotos));
};
$it_rows = isset($old['layanan_it']) && is_array($old['layanan_it']) && $old['layanan_it'] ? $old['layanan_it'] : [['judul' => '', 'isi' => '', 'fotos' => []]];
$ang_rows = isset($old['anggaran']) && is_array($old['anggaran']) && $old['anggaran'] ? $old['anggaran'] : [['judul' => '', 'isi' => '', 'fotos' => []]];
$jenis = isset($old['jenis']) && in_array($old['jenis'], ['bulanan', 'triwulan', 'tahunan'], true) ? $old['jenis'] : 'bulanan';
$triwulan = max(1, min(4, (int) ($old['triwulan'] ?? (int) ceil(date('n') / 3))));
$recap_periode = isset($recap['periode_label']) ? $recap['periode_label'] : Skp_Mod::periode_label($jenis, (int) $bulan, (int) $tahun, $triwulan);
$is_bulanan = $jenis === 'bulanan';
$upload_files = isset($old['upload_files']) && is_array($old['upload_files']) ? array_values($old['upload_files']) : [];
if (!$upload_files && !empty($old['upload_file'])) {
    $upload_files[] = ['file' => (string) $old['upload_file'], 'name' => (string) ($old['upload_nama'] !== '' ? $old['upload_nama'] : $old['upload_file'])];
}
$source_months = isset($recap['sources']) && is_array($recap['sources']) ? $recap['sources'] : [];
$source_summary = isset($recap['source_summary']) && is_array($recap['source_summary']) ? $recap['source_summary'] : null;
$upload_icon = agro_icon('upload', 13);
$formats = isset($formats) && is_array($formats) ? $formats : [];
$active_format = isset($active_format) ? $active_format : null;
$format_msg = isset($format_msg) ? $format_msg : '';
$format_err = isset($format_err) ? $format_err : '';
?>
<div class="agro-page-head">
    <div>
        <div class="agro-page-head__eyebrow">Administrasi <span>·</span> Laporan Kinerja</div>
        <h1>SKP Fungsional</h1>
        <p class="agro-page-head__sub">Generate laporan <strong>Bulanan</strong>, <strong>Triwulan</strong>, dan <strong>Tahunan</strong> <?php echo agro_icon('fileText', 13); ?> <strong>Layanan IT</strong> dan <strong>Pelaksanaan Pengelolaan Anggaran</strong> dengan format rapi. <strong>Format standar mempertahankan template resmi SKP BRMP</strong> (dokumen diisi pada DOCX asli lalu dikonversi ke PDF, cover/daftar isi/gaya tetap). Triwulan &amp; Tahunan disusun otomatis dari laporan bulanan tersimpan (bulan 1–3 / 4–6 / 7–9 / 10–12; tahunan bulan 1–12), dengan opsi unggah banyak laporan sumber dan <strong>Upload Format Laporan</strong> untuk format berbeda.</p>
    </div>
    <div class="agro-page-head__actions">
        <span class="badge <?php echo $ai_ready ? 'badge-success' : 'badge-warning'; ?>" title="Mode pengolahan teks laporan"><?php echo $ai_ready ? 'AI API aktif' : 'Penyusun lokal'; ?></span>
    </div>
</div>

<div class="card skp-card skp-format-card">
    <div class="card-body">
        <div class="skp-section-head">
            <div>
                <h2 class="skp-card-title">Upload Format Laporan <span class="skp-fixed-tag">Deteksi pola + AI</span></h2>
                <p class="skp-hint">Punya format laporan berbeda dari standar SKP BRMP? Unggah berkas contoh format (DOCX/PDF/TXT/HTML/MD), lalu jelaskan polanya di kolom catatan. Sistem mendeteksi struktur bagian dari berkas dan mengolahnya menggunakan AI (bila <code>SKP_AI_API_KEY</code> aktif) atau penyusun pola lokal, lalu memakainya saat Generate.</p>
            </div>
            <div class="skp-format-active<?php echo $active_format ? ' is-custom' : ''; ?>">
                <span>Format aktif</span>
                <strong><?php echo html_escape($active_format ? $active_format['nama'] : 'Standar SKP BRMP'); ?></strong>
            </div>
        </div>
        <?php if ($format_msg !== ''): ?>
        <div class="callout callout--green skp-format-msg" role="status"><?php echo agro_icon('checkCircle', 15); ?><div><?php echo html_escape($format_msg); ?></div></div>
        <?php endif; ?>
        <?php if ($format_err !== ''): ?>
        <div class="callout callout--ochre skp-format-msg" role="alert"><?php echo agro_icon('alertTriangle', 15); ?><div><?php echo html_escape($format_err); ?></div></div>
        <?php endif; ?>
        <form method="post" action="<?php echo site_url('skp/upload_format'); ?>" enctype="multipart/form-data" class="skp-format-form">
            <div class="skp-format-grid">
                <div class="skp-field">
                    <label for="skpFormatFile">Berkas contoh format laporan (DOCX / PDF / TXT / HTML / MD, maks. 10 MB)</label>
                    <input type="file" class="form-control" id="skpFormatFile" name="format_file" accept=".docx,.pdf,.txt,.html,.htm,.md" required>
                </div>
                <div class="skp-field">
                    <label for="skpFormatNama">Nama format <span class="text-muted">(opsional)</span></label>
                    <input type="text" class="form-control" id="skpFormatNama" name="format_nama" maxlength="120" placeholder="Mis. Format Laporan Bulanan BRMP">
                </div>
            </div>
            <div class="skp-field">
                <label for="skpFormatNotes">Penjelasan / catatan format baru</label>
                <textarea class="form-control" id="skpFormatNotes" name="format_notes" rows="2" maxlength="2000" placeholder="Jelaskan pola format yang diinginkan: urutan bagian, bagian yang dihilangkan/ditambah, cara penomoran, tabel realisasi, dsb."></textarea>
            </div>
            <div class="skp-format-actions">
                <button type="submit" class="btn btn-primary btn-sm"><?php echo agro_icon('upload', 14); ?> Upload &amp; Analisis Format</button>
                <small class="skp-hint">AI memahami pola dari berkas + catatan Anda; tanpa API memakai analisis struktur lokal.</small>
            </div>
        </form>
        <?php if ($formats): ?>
        <div class="skp-format-list">
            <?php foreach ($formats as $fmt): ?>
            <div class="skp-format-item<?php echo !empty($fmt['is_active']) ? ' is-active' : ''; ?>">
                <div class="skp-format-item__info">
                    <div><strong><?php echo html_escape($fmt['nama']); ?></strong> <?php if (!empty($fmt['is_active'])): ?><span class="badge badge-success">Aktif</span><?php endif; ?></div>
                    <small><?php echo html_escape($fmt['original_name']); ?> · <?php echo html_escape(tanggal_id($fmt['created_at'], true)); ?> · <?php echo html_escape($fmt['summary']); ?></small>
                    <?php if (!empty($fmt['notes'])): ?><small><em>Catatan: <?php echo html_escape($fmt['notes']); ?></em></small><?php endif; ?>
                </div>
                <div class="skp-format-item__actions">
                    <?php if (empty($fmt['is_active'])): ?>
                    <form method="post" action="<?php echo site_url('skp/activate_format/' . (int) $fmt['id']); ?>"><button class="btn btn-secondary btn-sm" type="submit">Gunakan</button></form>
                    <?php endif; ?>
                    <form method="post" action="<?php echo site_url('skp/delete_format/' . (int) $fmt['id']); ?>" onsubmit="return confirm('Hapus format laporan ini?');"><button class="btn btn-sm skp-btn-draft" type="submit">Hapus</button></form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <?php if ($active_format): ?>
        <form method="post" action="<?php echo site_url('skp/activate_format/0'); ?>" class="skp-format-reset"><button type="submit" class="btn btn-secondary btn-sm">Kembali ke Format Standar SKP BRMP</button></form>
        <?php endif; ?>
    </div>
</div>

<div class="skp-tabs" role="tablist" aria-label="Jenis laporan SKP Fungsional">
    <button type="button" role="tab" class="skp-tab<?php echo $jenis === 'bulanan' ? ' is-active' : ''; ?>" data-skp-jenis="bulanan" aria-selected="<?php echo $jenis === 'bulanan' ? 'true' : 'false'; ?>"><?php echo agro_icon('calendar', 14); ?> Bulanan</button>
    <button type="button" role="tab" class="skp-tab<?php echo $jenis === 'triwulan' ? ' is-active' : ''; ?>" data-skp-jenis="triwulan" aria-selected="<?php echo $jenis === 'triwulan' ? 'true' : 'false'; ?>"><?php echo agro_icon('pieChart', 14); ?> Triwulan</button>
    <button type="button" role="tab" class="skp-tab<?php echo $jenis === 'tahunan' ? ' is-active' : ''; ?>" data-skp-jenis="tahunan" aria-selected="<?php echo $jenis === 'tahunan' ? 'true' : 'false'; ?>"><?php echo agro_icon('trendingUp', 14); ?> Tahunan</button>
</div>

<?php if (!empty($errors)): ?>
<div class="callout callout--ochre skp-errors" role="alert">
    <?php echo agro_icon('alertTriangle', 16); ?>
    <div>
        <strong>Periksa kembali isian berikut:</strong>
        <ul class="skp-error-list">
            <?php foreach ($errors as $err): ?><li><?php echo html_escape($err); ?></li><?php endforeach; ?>
        </ul>
    </div>
</div>
<?php endif; ?>

<form id="skpForm" method="post" action="<?php echo site_url('skp/generate'); ?>" enctype="multipart/form-data" autocomplete="off">
    <input type="hidden" id="skpJenis" name="jenis" value="<?php echo html_escape($jenis); ?>">
    <input type="hidden" id="skpDraftUploadFiles" name="draft_upload_files" value="<?php echo html_escape(json_encode($upload_files)); ?>">
    <input type="hidden" id="skpDraftUploadFile" name="draft_upload_file" value="<?php echo html_escape(isset($old['upload_file']) ? $old['upload_file'] : ''); ?>">
    <input type="hidden" id="skpDraftUploadNama" name="draft_upload_nama" value="<?php echo html_escape(isset($old['upload_nama']) ? $old['upload_nama'] : ''); ?>">

    <div class="card skp-card">
        <div class="card-body">
            <div class="skp-identitas-head">
                <h2 class="skp-card-title">Identitas Laporan</h2>
                <div class="skp-draft-tools">
                    <span class="skp-draft-status<?php echo $draft ? ' skp-draft-status--saved' : ''; ?>" id="skpDraftStatus"><?php echo $draft ? 'Draft tersimpan otomatis • ' . html_escape(date('H:i:s', strtotime($draft['updated_at']))) : 'Draft tersimpan otomatis'; ?></span>
                    <button type="button" class="btn btn-sm skp-btn-draft" id="btnSkpDeleteDraft" title="Hapus draft sementara periode ini">Hapus Draft</button>
                </div>
            </div>
            <div class="skp-meta-grid">
                <div class="skp-field skp-period-field" data-period="bulanan"<?php echo $jenis !== 'bulanan' ? ' hidden' : ''; ?>>
                    <label for="skpBulan">Bulan Laporan</label>
                    <select class="form-control" id="skpBulan" name="bulan">
                        <?php foreach ($bulan_opts as $num => $label): ?>
                        <option value="<?php echo (int) $num; ?>" <?php echo (int) $bulan === (int) $num ? 'selected' : ''; ?>><?php echo html_escape($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="skp-field skp-period-field" data-period="triwulan"<?php echo $jenis !== 'triwulan' ? ' hidden' : ''; ?>>
                    <label for="skpTriwulan">Triwulan Laporan</label>
                    <select class="form-control" id="skpTriwulan" name="triwulan">
                        <?php foreach ($triwulan_opts as $num => $label): ?>
                        <option value="<?php echo (int) $num; ?>" <?php echo (int) $triwulan === (int) $num ? 'selected' : ''; ?>><?php echo html_escape($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="skp-field">
                    <label for="skpTahun">Tahun Laporan</label>
                    <select class="form-control" id="skpTahun" name="tahun">
                        <?php foreach ($tahun_options as $th): ?>
                        <option value="<?php echo (int) $th; ?>" <?php echo (int) $tahun === (int) $th ? 'selected' : ''; ?>><?php echo (int) $th; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="skp-field" data-jenis-only="bulanan"<?php echo !$is_bulanan ? ' hidden' : ''; ?>>
                    <label for="skpTanggal">Tanggal Laporan <span class="text-muted">(baris tanda tangan)</span></label>
                    <input type="date" class="form-control" id="skpTanggal" name="tanggal_laporan" value="<?php echo html_escape($old['tanggal_laporan']); ?>" required>
                </div>
                <div class="skp-field skp-field--check" data-jenis-only="bulanan"<?php echo !$is_bulanan ? ' hidden' : ''; ?>>
                    <label class="skp-check">
                        <input type="checkbox" id="skpIncludeRecap" name="include_recap" value="1" <?php echo !empty($old['include_recap']) ? 'checked' : ''; ?>>
                        <span>Sertakan rekap otomatis SIPAGU &amp; AgroTrace untuk periode ini di bagian <strong>Layanan IT</strong></span>
                    </label>
                </div>
            </div>

            <div class="skp-recap" id="skpRecapBox" data-jenis-only="bulanan"<?php echo !$is_bulanan ? ' hidden' : ''; ?>>
                <div class="skp-recap__head">
                    <strong><?php echo agro_icon('trendingUp', 14); ?> Rekap otomatis SIPAGU &amp; AgroTrace — <span id="skpRecapPeriode"><?php echo html_escape($recap_periode); ?></span></strong>
                    <small>Dihitung otomatis dari data aplikasi untuk periode ini.</small>
                </div>
                <ul class="skp-recap__list" id="skpRecapList">
                    <?php if ($recap_lines): foreach ($recap_lines as $line): ?>
                        <li><?php echo html_escape($line); ?></li>
                    <?php endforeach; else: ?>
                        <li>Tidak ada data rekap untuk periode ini.</li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="skp-source-box" id="skpSourceBox" data-jenis-only="triwulan tahunan"<?php echo $is_bulanan ? ' hidden' : ''; ?>>
                <div class="skp-source-box__head">
                    <strong><?php echo agro_icon('layers', 14); ?> Sumber data laporan bulanan — <span id="skpSourcePeriode"><?php echo html_escape($recap_periode); ?></span></strong>
                    <small id="skpSourceSummary"><?php echo $source_summary ? (int) $source_summary['available'] . ' dari ' . (int) $source_summary['total'] . ' laporan bulanan tersedia' . (!empty($source_summary['missing']) ? ' · belum ada: ' . html_escape(implode(', ', $source_summary['missing'])) : '') : ''; ?></small>
                </div>
                <div class="skp-source-list" id="skpSourceList">
                    <?php if ($source_months): foreach ($source_months as $src): ?>
                    <span class="skp-source-chip <?php echo !empty($src['available']) ? 'is-ok' : 'is-missing'; ?>"><?php echo !empty($src['available']) ? '✓' : '!'; ?> <?php echo html_escape($src['label']); ?> — <?php echo !empty($src['available']) ? 'tersedia' : 'belum ada'; ?></span>
                    <?php endforeach; else: ?>
                    <span class="skp-source-chip">Pilih periode untuk melihat status laporan bulanan.</span>
                    <?php endif; ?>
                </div>
                <p class="skp-source-note"><?php echo agro_icon('info', 13); ?> Data <strong>Triwulan</strong> diambil otomatis dari laporan bulanan bulan 1–3, 4–6, 7–9, atau 10–12; data <strong>Tahunan</strong> dari keseluruhan bulan 1–12. Rekap aplikasi SIPAGU &amp; AgroTrace untuk periode ini selalu disertakan otomatis. Bila laporan bulanan belum ada di sistem, unggah laporan sumbernya (bisa banyak file sekaligus) pada bagian <strong>Laporan Sumber</strong> di bawah.</p>
            </div>
        </div>
    </div>

    <div class="card skp-card" data-jenis-only="bulanan"<?php echo !$is_bulanan ? ' hidden' : ''; ?>>
        <div class="card-body">
            <div class="skp-section-head">
                <div>
                    <h2 class="skp-card-title">3.1 Layanan IT <span class="skp-fixed-tag">Standar tetap template</span></h2>
                    <p class="skp-hint">Tiap kegiatan: <strong>Judul + Foto</strong> (bisa beberapa foto, ditata berdampingan 2 kolom di laporan), lalu <strong>Isi</strong>. Banyak kegiatan otomatis menjadi sub <strong>A., B., C., …</strong> di laporan.</p>
                </div>
                <button type="button" class="btn btn-secondary btn-sm skp-add-row" data-target="skpItRows" data-kind="layanan_it"><?php echo agro_icon('plus', 14); ?> Tambah Kegiatan</button>
            </div>
            <div class="skp-rows" id="skpItRows" data-kind="layanan_it">
                <?php foreach ($it_rows as $ri => $row):
                    $r_judul = isset($row['judul']) ? $row['judul'] : '';
                    $r_isi = isset($row['isi']) ? $row['isi'] : (isset($row['uraian']) ? $row['uraian'] : '');
                    $r_fotos = $row_fotos($row);
                    ?>
                <div class="skp-row">
                    <div class="skp-row__top">
                        <input type="text" class="form-control skp-judul" name="layanan_it[<?php echo (int) $ri; ?>][judul]" maxlength="160" placeholder="Judul kegiatan Layanan IT..." value="<?php echo html_escape($r_judul); ?>" aria-label="Judul kegiatan Layanan IT">
                        <div class="skp-photo-field">
                            <label class="skp-photo-pick" title="Unggah 1 atau beberapa foto (opsional, JPG/PNG maks. 5 MB per foto)">
                                <?php echo $upload_icon; ?><span>Foto</span>
                                <input type="file" class="skp-foto" name="foto_layanan_it[<?php echo (int) $ri; ?>][]" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple aria-label="Foto kegiatan Layanan IT (opsional)">
                            </label>
                            <input type="hidden" class="skp-draft-foto" name="draft_foto_layanan_it[<?php echo (int) $ri; ?>]" value="<?php echo html_escape(json_encode($r_fotos)); ?>">
                            <div class="skp-photo-preview"<?php echo $r_fotos ? '' : ' hidden'; ?>>
                                <?php foreach ($r_fotos as $f): ?><span class="skp-photo-thumb" data-file="<?php echo html_escape($f); ?>"><img src="<?php echo site_url('skp/draft_foto/' . rawurlencode($f)); ?>" alt="Foto tersimpan" title="Foto tersimpan"><button type="button" class="skp-photo-remove" title="Hapus foto" aria-label="Hapus foto">&times;</button></span><?php endforeach; ?>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm skp-remove-row" title="Hapus kegiatan" aria-label="Hapus kegiatan">&times;</button>
                    </div>
                    <textarea class="form-control skp-isi" name="layanan_it[<?php echo (int) $ri; ?>][isi]" rows="3" placeholder="Isi kegiatan Layanan IT... (boleh paragraf / poin-poin)" aria-label="Isi kegiatan Layanan IT"><?php echo html_escape($r_isi); ?></textarea>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card skp-card" data-jenis-only="bulanan"<?php echo !$is_bulanan ? ' hidden' : ''; ?>>
        <div class="card-body">
            <div class="skp-section-head">
                <div>
                    <h2 class="skp-card-title">3.2 Pelaksanaan Pengelolaan Anggaran <span class="skp-fixed-tag">Nilai Kelola Anggaran · standar tetap template</span></h2>
                    <p class="skp-hint">Tiap kegiatan: <strong>Judul + Foto</strong>, lalu <strong>Isi</strong>. Data realisasi anggaran diolah ke <strong>Ringkasan Realisasi Anggaran (tabel)</strong> dan <strong>Uraian Pelaksanaan per Kegiatan (A., B., C., …)</strong> mengikuti contoh format template.</p>
                </div>
                <button type="button" class="btn btn-secondary btn-sm skp-add-row" data-target="skpAngRows" data-kind="anggaran"><?php echo agro_icon('plus', 14); ?> Tambah Kegiatan</button>
            </div>
            <div class="skp-rows" id="skpAngRows" data-kind="anggaran">
                <?php foreach ($ang_rows as $ri => $row):
                    $r_judul = isset($row['judul']) ? $row['judul'] : '';
                    $r_isi = isset($row['isi']) ? $row['isi'] : (isset($row['uraian']) ? $row['uraian'] : '');
                    $r_fotos = $row_fotos($row);
                    ?>
                <div class="skp-row">
                    <div class="skp-row__top">
                        <input type="text" class="form-control skp-judul" name="anggaran[<?php echo (int) $ri; ?>][judul]" maxlength="160" placeholder="Judul kegiatan pengelolaan anggaran..." value="<?php echo html_escape($r_judul); ?>" aria-label="Judul kegiatan pengelolaan anggaran">
                        <div class="skp-photo-field">
                            <label class="skp-photo-pick" title="Unggah 1 atau beberapa foto (opsional, JPG/PNG maks. 5 MB per foto)">
                                <?php echo $upload_icon; ?><span>Foto</span>
                                <input type="file" class="skp-foto" name="foto_anggaran[<?php echo (int) $ri; ?>][]" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple aria-label="Foto kegiatan pengelolaan anggaran (opsional)">
                            </label>
                            <input type="hidden" class="skp-draft-foto" name="draft_foto_anggaran[<?php echo (int) $ri; ?>]" value="<?php echo html_escape(json_encode($r_fotos)); ?>">
                            <div class="skp-photo-preview"<?php echo $r_fotos ? '' : ' hidden'; ?>>
                                <?php foreach ($r_fotos as $f): ?><span class="skp-photo-thumb" data-file="<?php echo html_escape($f); ?>"><img src="<?php echo site_url('skp/draft_foto/' . rawurlencode($f)); ?>" alt="Foto tersimpan" title="Foto tersimpan"><button type="button" class="skp-photo-remove" title="Hapus foto" aria-label="Hapus foto">&times;</button></span><?php endforeach; ?>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm skp-remove-row" title="Hapus kegiatan" aria-label="Hapus kegiatan">&times;</button>
                    </div>
                    <textarea class="form-control skp-isi" name="anggaran[<?php echo (int) $ri; ?>][isi]" rows="3" placeholder="Isi kegiatan pengelolaan anggaran / realisasi anggaran..." aria-label="Isi kegiatan pengelolaan anggaran"><?php echo html_escape($r_isi); ?></textarea>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="card skp-card">
        <div class="card-body">
            <div class="skp-section-head">
                <div>
                    <h2 class="skp-card-title">Laporan Sumber <span class="skp-fixed-tag">Bisa banyak file</span></h2>
                    <p class="skp-hint" data-jenis-only="bulanan"<?php echo !$is_bulanan ? ' hidden' : ''; ?>>Unggah laporan pendukung (PDF/DOCX/TXT) untuk diambil isinya lalu dimasukkan ke laporan bulanan ini. Sekali pilih bisa banyak file.</p>
                    <p class="skp-hint" data-jenis-only="triwulan tahunan"<?php echo $is_bulanan ? ' hidden' : ''; ?>>Data laporan diambil otomatis dari laporan bulanan yang tersimpan. Bila ada laporan bulanan yang belum ada di sistem, unggah laporan sumbernya di sini (PDF/DOCX/TXT) — sekali pilih bisa banyak file.</p>
                </div>
            </div>
            <div class="skp-upload-grid">
                <div class="skp-field">
                    <label for="skpFile">Berkas Laporan (PDF / DOCX / TXT, maks. 10 MB per file, bisa pilih banyak)</label>
                    <input type="file" class="form-control" id="skpFile" name="laporan_files[]" accept=".pdf,.docx,.txt" multiple>
                </div>
                <div class="skp-field" data-jenis-only="bulanan"<?php echo !$is_bulanan ? ' hidden' : ''; ?>>
                    <label for="skpUploadTarget">Masukkan isi laporan ke bagian</label>
                    <select class="form-control" id="skpUploadTarget" name="upload_target">
                        <option value="otomatis" <?php echo ($old['upload_target'] ?? '') === 'otomatis' ? 'selected' : ''; ?>>Otomatis (deteksi isi)</option>
                        <option value="layanan_it" <?php echo ($old['upload_target'] ?? '') === 'layanan_it' ? 'selected' : ''; ?>>3.1 Layanan IT</option>
                        <option value="pengelolaan_anggaran" <?php echo ($old['upload_target'] ?? '') === 'pengelolaan_anggaran' ? 'selected' : ''; ?>>3.2 Pelaksanaan Pengelolaan Anggaran</option>
                    </select>
                </div>
            </div>
            <div class="skp-upload-existing" id="skpUploadExisting" hidden>
                <div class="skp-upload-existing__head">
                    <span><?php echo agro_icon('fileText', 14); ?> Laporan sumber tersimpan (<strong id="skpUploadCount">0</strong>)</span>
                    <button type="button" class="skp-upload-remove" id="btnSkpRemoveUpload">Hapus semua</button>
                </div>
                <div class="skp-upload-chip-list" id="skpUploadList"></div>
            </div>
            <p class="skp-draft-note"><?php echo agro_icon('info', 13); ?> Semua isian form (termasuk foto &amp; laporan sumber) disimpan otomatis sebagai <strong>draft sementara</strong> per jenis laporan &amp; periode dan dihapus setelah Generate berhasil. <strong>Format standar</strong>: laporan diisi pada template resmi SKP BRMP (DOCX asli) lalu dikonversi ke PDF via Microsoft Word sehingga format template terjaga. <strong>Format kustom</strong>: HTML rapi → PDF.</p>
            <div class="skp-submit-row">
                <button type="submit" class="btn btn-primary" id="btnSkpGenerate"><?php echo agro_icon('checkCircle', 16); ?> Generate Laporan SKP (PDF)</button>
                <small class="skp-hint">Format aktif: <strong><?php echo html_escape($active_format ? $active_format['nama'] : 'Standar SKP BRMP'); ?></strong></small>
            </div>
        </div>
    </div>
</form>

<div class="card skp-card">
    <div class="card-body">
        <h2 class="skp-card-title">Riwayat Laporan SKP</h2>
        <?php if (!empty($reports)): ?>
        <div class="skp-table-wrap">
            <table class="skp-table">
                <thead>
                    <tr><th>Jenis</th><th>Periode</th><th>Tanggal Laporan</th><th>Mode Olah</th><th>Format</th><th>Laporan Sumber</th><th>Dibuat</th><th class="ta-right">Aksi</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($reports as $r):
                        $r_jenis = isset($r['jenis']) && $r['jenis'] !== '' ? $r['jenis'] : 'bulanan';
                        $r_label = Skp_Mod::periode_label($r_jenis, (int) $r['periode_bulan'], (int) $r['periode_tahun'], (int) ($r['periode_triwulan'] ?? 0));
                        $r_file = (string) ($r['file_name'] ?? '');
                        $r_ext = strtolower(pathinfo($r_file, PATHINFO_EXTENSION));
                        ?>
                    <tr>
                        <td><span class="badge badge-dasar"><?php echo html_escape(Skp_Mod::jenis_label($r_jenis)); ?></span></td>
                        <td><strong><?php echo html_escape($r_label); ?></strong></td>
                        <td><?php echo html_escape(tanggal_id($r['tanggal_laporan'], false)); ?></td>
                        <td><span class="badge <?php echo $r['ai_mode'] === 'ai' ? 'badge-success' : 'badge-dasar'; ?>"><?php echo $r['ai_mode'] === 'ai' ? 'AI API' : 'Penyusun lokal'; ?></span></td>
                        <td><?php echo html_escape(isset($r['format_nama']) && $r['format_nama'] !== '' ? $r['format_nama'] : 'Standar SKP BRMP'); ?></td>
                        <td><?php echo html_escape($r['upload_nama'] !== '' ? $r['upload_nama'] : '—'); ?></td>
                        <td><?php echo html_escape(tanggal_id($r['created_at'], true)); ?></td>
                        <td class="ta-right skp-actions">
                            <a class="btn btn-secondary btn-sm" href="<?php echo site_url('skp/hasil/' . (int) $r['id']); ?>">Lihat</a>
                            <a class="btn btn-primary btn-sm" href="<?php echo site_url('skp/download/' . (int) $r['id']); ?>"><?php echo agro_icon('download', 13); ?> Unduh <?php echo $r_ext === 'pdf' ? 'PDF' : strtoupper($r_ext !== '' ? $r_ext : 'DOCX'); ?></a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
        <p class="skp-hint">Belum ada laporan SKP yang dibuat.</p>
        <?php endif; ?>
    </div>
</div>

<script>
(function () {
    var urls = {
        recap: <?php echo json_encode(site_url('skp/recap_json')); ?>,
        draft: <?php echo json_encode(site_url('skp/draft_json')); ?>,
        save: <?php echo json_encode(site_url('skp/save_draft')); ?>,
        uploadFoto: <?php echo json_encode(site_url('skp/upload_draft_foto')); ?>,
        uploadSource: <?php echo json_encode(site_url('skp/upload_draft_source')); ?>,
        deleteDraft: <?php echo json_encode(site_url('skp/delete_draft')); ?>,
        draftFoto: <?php echo json_encode(site_url('skp/draft_foto/')); ?>
    };
    var bulanNama = <?php echo json_encode($bulan_opts); ?>;
    var uploadIcon = <?php echo json_encode($upload_icon); ?>;
    var romawi = { 1: 'I', 2: 'II', 3: 'III', 4: 'IV' };
    var currentPeriod = {
        jenis: <?php echo json_encode($jenis); ?>,
        bulan: <?php echo (int) $bulan; ?>,
        triwulan: <?php echo (int) $triwulan; ?>,
        tahun: <?php echo (int) $tahun; ?>
    };
    var uploadFiles = <?php echo json_encode(array_values($upload_files), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP); ?>;
    var rowSeq = {
        layanan_it: document.querySelectorAll('#skpItRows .skp-row').length,
        anggaran: document.querySelectorAll('#skpAngRows .skp-row').length
    };
    var autoTimer = null;
    var saveQueue = Promise.resolve(true);
    var dirty = false;
    var applying = false;
    var pendingUploads = 0;
    var loadedDraftExists = <?php echo $draft ? 'true' : 'false'; ?>;
    var submitting = false;

    function esc(v) {
        v = v == null ? '' : String(v);
        return v.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#39;');
    }
    function pad2(n) { return (n < 10 ? '0' : '') + n; }
    function todayLocal() { var d = new Date(); return d.getFullYear() + '-' + pad2(d.getMonth() + 1) + '-' + pad2(d.getDate()); }
    function toastErr(msg) { if (window.Agro && window.Agro.toast) window.Agro.toast(msg, 'error'); }
    function localPeriodLabel(p) {
        if (p.jenis === 'triwulan') return 'Triwulan ' + (romawi[parseInt(p.triwulan, 10)] || '') + ' Tahun ' + p.tahun;
        if (p.jenis === 'tahunan') return 'Tahun ' + p.tahun;
        return 'Bulan ' + (bulanNama[parseInt(p.bulan, 10)] || p.bulan) + ' Tahun ' + p.tahun;
    }
    function samePeriod(a, b) {
        return String(a.jenis) === String(b.jenis) && String(a.bulan) === String(b.bulan) && String(a.triwulan) === String(b.triwulan) && String(a.tahun) === String(b.tahun);
    }
    function stateFromControls(jenis) {
        var b = document.getElementById('skpBulan');
        var tri = document.getElementById('skpTriwulan');
        var t = document.getElementById('skpTahun');
        return {
            jenis: jenis,
            bulan: b ? parseInt(b.value, 10) || 0 : 0,
            triwulan: tri ? parseInt(tri.value, 10) || 0 : 0,
            tahun: t ? parseInt(t.value, 10) || 0 : 0
        };
    }
    function restorePeriodControls(p) {
        var b = document.getElementById('skpBulan');
        var tri = document.getElementById('skpTriwulan');
        var t = document.getElementById('skpTahun');
        if (b && p.bulan) b.value = String(p.bulan);
        if (tri && p.triwulan) tri.value = String(p.triwulan);
        if (t && p.tahun) t.value = String(p.tahun);
    }
    function syncJenisUI(jenis) {
        var hidden = document.getElementById('skpJenis');
        if (hidden) hidden.value = jenis;
        Array.prototype.forEach.call(document.querySelectorAll('.skp-tab'), function (btn) {
            var active = btn.getAttribute('data-skp-jenis') === jenis;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-selected', active ? 'true' : 'false');
        });
        Array.prototype.forEach.call(document.querySelectorAll('.skp-period-field'), function (el) {
            el.hidden = el.getAttribute('data-period') !== jenis;
        });
        Array.prototype.forEach.call(document.querySelectorAll('[data-jenis-only]'), function (el) {
            var list = (el.getAttribute('data-jenis-only') || '').split(/\s+/);
            el.hidden = list.indexOf(jenis) === -1;
        });
        var tglReq = document.getElementById('skpTanggal');
        if (tglReq) tglReq.required = (jenis === 'bulanan');
    }

    function statusEl() { return document.getElementById('skpDraftStatus'); }
    function setStatus(text, kind) {
        var el = statusEl();
        if (!el) return;
        el.textContent = text;
        el.className = 'skp-draft-status' + (kind ? ' skp-draft-status--' + kind : '');
    }

    function photoThumbHtml(file) {
        return '<span class="skp-photo-thumb" data-file="' + esc(file) + '">' +
            '<img src="' + urls.draftFoto + encodeURIComponent(file) + '" alt="Foto tersimpan" title="Foto tersimpan">' +
            '<button type="button" class="skp-photo-remove" title="Hapus foto" aria-label="Hapus foto">&times;</button>' +
            '</span>';
    }
    function photoPreviewInner(fotos) {
        return (fotos || []).map(photoThumbHtml).join('');
    }
    function getRowPhotos(row) {
        if (!row) return [];
        var hidden = row.querySelector('.skp-draft-foto');
        if (!hidden) return [];
        var v = hidden.value || '';
        if (!v) return [];
        try {
            var arr = JSON.parse(v);
            if (Array.isArray(arr)) {
                return arr.filter(function (x) { return typeof x === 'string' && x !== ''; });
            }
        } catch (e) {}
        return [v];
    }
    function setPhotoPreviews(row, files) {
        files = Array.isArray(files) ? files : [];
        var hidden = row ? row.querySelector('.skp-draft-foto') : null;
        if (hidden) hidden.value = JSON.stringify(files);
        var prev = row ? row.querySelector('.skp-photo-preview') : null;
        if (!prev) return;
        prev.innerHTML = photoPreviewInner(files);
        prev.hidden = files.length === 0;
    }

    function rowHTML(kind, idx, data) {
        data = data || {};
        var isIt = kind === 'layanan_it';
        var label = isIt ? 'Layanan IT' : 'pengelolaan anggaran';
        var fotoKey = 'foto_' + kind;
        var draftKey = 'draft_' + fotoKey;
        var judul = data.judul || '', isi = data.isi || '';
        var fotos = Array.isArray(data.fotos) ? data.fotos.slice() : (data.foto ? [data.foto] : []);
        return '<div class="skp-row">' +
            '<div class="skp-row__top">' +
                '<input type="text" class="form-control skp-judul" name="' + kind + '[' + idx + '][judul]" maxlength="160" placeholder="Judul kegiatan ' + label + '..." value="' + esc(judul) + '" aria-label="Judul kegiatan ' + label + '">' +
                '<div class="skp-photo-field">' +
                    '<label class="skp-photo-pick" title="Unggah 1 atau beberapa foto (opsional, JPG/PNG maks. 5 MB per foto)">' + uploadIcon + '<span>Foto</span>' +
                        '<input type="file" class="skp-foto" name="' + fotoKey + '[' + idx + '][]" accept=".jpg,.jpeg,.png,image/jpeg,image/png" multiple aria-label="Foto kegiatan ' + label + ' (opsional)">' +
                    '</label>' +
                    '<input type="hidden" class="skp-draft-foto" name="' + draftKey + '[' + idx + ']" value="' + esc(JSON.stringify(fotos)) + '">' +
                    '<div class="skp-photo-preview"' + (fotos.length ? '' : ' hidden') + '>' + photoPreviewInner(fotos) + '</div>' +
                '</div>' +
                '<button type="button" class="btn btn-sm skp-remove-row" title="Hapus kegiatan" aria-label="Hapus kegiatan">&times;</button>' +
            '</div>' +
            '<textarea class="form-control skp-isi" name="' + kind + '[' + idx + '][isi]" rows="3" placeholder="Isi kegiatan ' + label + '..." aria-label="Isi kegiatan ' + label + '">' + esc(isi) + '</textarea>' +
            '</div>';
    }

    function renderRows(containerId, kind, rows) {
        var container = document.getElementById(containerId);
        if (!container) return;
        rows = Array.isArray(rows) ? rows : [];
        if (!rows.length) rows = [{}];
        rowSeq[kind] = 0;
        container.innerHTML = rows.map(function (r) {
            return rowHTML(kind, rowSeq[kind]++, r);
        }).join('');
    }

    function normalizeUploadList(list) {
        var out = [];
        var seen = {};
        if (!Array.isArray(list)) return out;
        list.forEach(function (it) {
            if (!it || !it.file) return;
            var file = String(it.file);
            if (seen[file]) return;
            seen[file] = true;
            out.push({ file: file, name: String(it.name || it.upload_name || file) });
        });
        return out;
    }

    function renderUploadFiles() {
        var box = document.getElementById('skpUploadExisting');
        var listEl = document.getElementById('skpUploadList');
        var countEl = document.getElementById('skpUploadCount');
        var jsonEl = document.getElementById('skpDraftUploadFiles');
        var legacyFile = document.getElementById('skpDraftUploadFile');
        var legacyNama = document.getElementById('skpDraftUploadNama');
        if (jsonEl) jsonEl.value = JSON.stringify(uploadFiles);
        if (legacyFile) legacyFile.value = uploadFiles.length ? uploadFiles[0].file : '';
        if (legacyNama) legacyNama.value = uploadFiles.length ? uploadFiles[0].name : '';
        if (!box || !listEl) return;
        box.hidden = uploadFiles.length === 0;
        if (countEl) countEl.textContent = String(uploadFiles.length);
        listEl.innerHTML = uploadFiles.map(function (f) {
            return '<span class="skp-upload-chip" title="' + esc(f.name) + '">' +
                '<span class="skp-upload-chip__name">' + esc(f.name) + '</span>' +
                '<button type="button" class="skp-upload-chip__remove" data-file="' + esc(f.file) + '" title="Hapus berkas" aria-label="Hapus berkas ' + esc(f.name) + '">&times;</button>' +
                '</span>';
        }).join('');
    }

    function collectRows(kind) {
        var container = document.getElementById(kind === 'layanan_it' ? 'skpItRows' : 'skpAngRows');
        var out = [];
        if (!container) return out;
        Array.prototype.forEach.call(container.querySelectorAll('.skp-row'), function (row) {
            var judulEl = row.querySelector('.skp-judul');
            var isiEl = row.querySelector('.skp-isi');
            var j = judulEl ? judulEl.value : '';
            var isi = isiEl ? isiEl.value : '';
            var fotos = getRowPhotos(row);
            if (String(j).trim() !== '' || String(isi).trim() !== '' || fotos.length) {
                out.push({ judul: j, isi: isi, fotos: fotos });
            }
        });
        return out;
    }

    function collectDraftPayload(period) {
        var p = period || currentPeriod;
        var bulanan = p.jenis === 'bulanan';
        var inc = document.getElementById('skpIncludeRecap');
        var tgt = document.getElementById('skpUploadTarget');
        var tgl = document.getElementById('skpTanggal');
        return {
            jenis: p.jenis || 'bulanan',
            bulan: parseInt(p.bulan, 10) || 0,
            triwulan: parseInt(p.triwulan, 10) || 0,
            tahun: parseInt(p.tahun, 10) || 0,
            tanggal_laporan: bulanan && tgl ? tgl.value : todayLocal(),
            include_recap: (bulanan && inc && inc.checked) ? 1 : 0,
            upload_target: (bulanan && tgt) ? tgt.value : 'otomatis',
            upload_file: uploadFiles.length ? uploadFiles[0].file : '',
            upload_nama: uploadFiles.length ? uploadFiles[0].name : '',
            upload_files: uploadFiles.slice(),
            layanan_it: bulanan ? collectRows('layanan_it') : [],
            anggaran: bulanan ? collectRows('anggaran') : []
        };
    }

    async function doSaveDraft(periodOverride) {
        var payload = collectDraftPayload(periodOverride || currentPeriod);
        if (!payload.tahun) return false;
        setStatus('Menyimpan draft...', 'saving');
        try {
            var res = await fetch(urls.save, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify(payload)
            });
            var data = await res.json().catch(function () { return null; });
            if (!res.ok || !data || !data.success) {
                setStatus('Gagal menyimpan draft', 'error');
                return false;
            }
            var isCurrent = !periodOverride || samePeriod(periodOverride, currentPeriod);
            if (isCurrent) {
                dirty = false;
                loadedDraftExists = true;
                setStatus('Draft tersimpan • ' + (data.saved_at || ''), 'saved');
            }
            return true;
        } catch (e) {
            setStatus('Gagal menyimpan draft (koneksi)', 'error');
            return false;
        }
    }

    function saveDraftNow(periodOverride) {
        if (autoTimer) { clearTimeout(autoTimer); autoTimer = null; }
        saveQueue = saveQueue.then(function () { return doSaveDraft(periodOverride || currentPeriod); }, function () { return doSaveDraft(periodOverride || currentPeriod); });
        return saveQueue;
    }

    function scheduleSave(delay) {
        if (applying) return;
        dirty = true;
        if (autoTimer) clearTimeout(autoTimer);
        setStatus('Perubahan belum tersimpan...', 'pending');
        autoTimer = setTimeout(function () { autoTimer = null; saveDraftNow(currentPeriod); }, typeof delay === 'number' ? delay : 900);
    }

    function renderSources(data) {
        var list = document.getElementById('skpSourceList');
        var summary = document.getElementById('skpSourceSummary');
        if (!list) return;
        var sources = data && Array.isArray(data.sources) ? data.sources : [];
        var sum = data && data.source_summary ? data.source_summary : null;
        if (summary) {
            summary.textContent = sum
                ? (sum.available + ' dari ' + sum.total + ' laporan bulanan tersedia' + (sum.missing && sum.missing.length ? ' · belum ada: ' + sum.missing.join(', ') : ''))
                : '';
        }
        list.innerHTML = sources.length ? sources.map(function (s) {
            return '<span class="skp-source-chip ' + (s.available ? 'is-ok' : 'is-missing') + '">' +
                (s.available ? '✓' : '!') + ' ' + esc(s.label) + ' — ' + (s.available ? 'tersedia' : 'belum ada') + '</span>';
        }).join('') : '<span class="skp-source-chip">Pilih periode untuk melihat status laporan bulanan.</span>';
    }

    function refreshRecap() {
        var p = currentPeriod;
        var bulanan = p.jenis === 'bulanan';
        var list = document.getElementById('skpRecapList');
        var label = document.getElementById('skpRecapPeriode');
        var srcLabel = document.getElementById('skpSourcePeriode');
        if (bulanan) {
            if (label) label.textContent = localPeriodLabel(p);
            if (list) list.innerHTML = '<li>Memuat rekap...</li>';
        } else {
            if (srcLabel) srcLabel.textContent = localPeriodLabel(p);
            var srcList = document.getElementById('skpSourceList');
            if (srcList) srcList.innerHTML = '<span class="skp-source-chip">Memuat status laporan bulanan...</span>';
        }
        var qs = 'jenis=' + encodeURIComponent(p.jenis) + '&bulan=' + encodeURIComponent(p.bulan) + '&triwulan=' + encodeURIComponent(p.triwulan) + '&tahun=' + encodeURIComponent(p.tahun);
        fetch(urls.recap + '?' + qs, {
            credentials: 'same-origin', headers: { 'Accept': 'application/json' }
        }).then(function (r) { return r.json(); }).then(function (res) {
            var data = res && res.data ? res.data : null;
            if (bulanan) {
                if (label && data && data.periode_label) label.textContent = data.periode_label;
                var lines = data && Array.isArray(data.lines) ? data.lines : [];
                if (!list) return;
                if (!lines.length) { list.innerHTML = '<li>Tidak ada data rekap untuk periode ini.</li>'; return; }
                list.innerHTML = '';
                lines.forEach(function (line) { var li = document.createElement('li'); li.textContent = line; list.appendChild(li); });
            } else {
                if (srcLabel && data && data.periode_label) srcLabel.textContent = data.periode_label;
                renderSources(data);
            }
        }).catch(function () {
            if (bulanan) {
                if (list) list.innerHTML = '<li>Gagal memuat rekap. Generate tetap dapat dilakukan.</li>';
            } else {
                var srcList = document.getElementById('skpSourceList');
                if (srcList) srcList.innerHTML = '<span class="skp-source-chip">Gagal memuat status laporan bulanan.</span>';
            }
        });
    }

    function resetFormForNewPeriod() {
        var tgl = document.getElementById('skpTanggal');
        if (tgl) tgl.value = todayLocal();
        var inc = document.getElementById('skpIncludeRecap');
        if (inc) inc.checked = true;
        var tgt = document.getElementById('skpUploadTarget');
        if (tgt) tgt.value = 'otomatis';
        uploadFiles = [];
        renderUploadFiles();
        var fileEl = document.getElementById('skpFile');
        if (fileEl) fileEl.value = '';
        renderRows('skpItRows', 'layanan_it', [{}]);
        renderRows('skpAngRows', 'anggaran', [{}]);
    }

    function applyDraft(d) {
        var jenis = d.jenis || 'bulanan';
        syncJenisUI(jenis);
        if (jenis === 'bulanan' && d.bulan) {
            var b = document.getElementById('skpBulan');
            if (b) b.value = String(d.bulan);
        }
        if (jenis === 'triwulan' && d.triwulan) {
            var tri = document.getElementById('skpTriwulan');
            if (tri) tri.value = String(d.triwulan);
        }
        if (d.tahun) {
            var t = document.getElementById('skpTahun');
            if (t) t.value = String(d.tahun);
        }
        var tgl = document.getElementById('skpTanggal');
        if (tgl) tgl.value = d.tanggal_laporan || todayLocal();
        var inc = document.getElementById('skpIncludeRecap');
        if (inc) inc.checked = !!d.include_recap;
        var tgt = document.getElementById('skpUploadTarget');
        if (tgt) tgt.value = d.upload_target || 'otomatis';
        uploadFiles = normalizeUploadList(d.upload_files);
        if (!uploadFiles.length && d.upload_file) {
            uploadFiles = normalizeUploadList([{ file: d.upload_file, name: d.upload_nama || d.upload_file }]);
        }
        renderUploadFiles();
        var fileEl = document.getElementById('skpFile');
        if (fileEl) fileEl.value = '';
        renderRows('skpItRows', 'layanan_it', d.layanan_it || [{}]);
        renderRows('skpAngRows', 'anggaran', d.anggaran || [{}]);
    }

    function loadDraftForPeriod(p) {
        setStatus('Memuat draft...', 'pending');
        var qs = 'jenis=' + encodeURIComponent(p.jenis) + '&bulan=' + encodeURIComponent(p.bulan) + '&triwulan=' + encodeURIComponent(p.triwulan) + '&tahun=' + encodeURIComponent(p.tahun);
        return fetch(urls.draft + '?' + qs, {
            credentials: 'same-origin', headers: { 'Accept': 'application/json' }
        }).then(function (r) { return r.json(); }).then(function (res) {
            applying = true;
            if (res && res.success && res.draft) {
                applyDraft(res.draft);
                loadedDraftExists = true;
                dirty = false;
                var time = (res.draft.updated_at || '').split(' ').pop() || '';
                setStatus('Draft tersimpan • ' + time, 'saved');
            } else {
                resetFormForNewPeriod();
                loadedDraftExists = false;
                dirty = false;
                setStatus('Draft tersimpan otomatis', '');
            }
            applying = false;
            return true;
        }).catch(function () {
            applying = false;
            setStatus('Gagal memuat draft', 'error');
            return false;
        });
    }

    function waitUploads() {
        return new Promise(function (resolve) {
            (function check() {
                if (pendingUploads <= 0) resolve(); else setTimeout(check, 150);
            })();
        });
    }

    async function onPeriodChange() {
        if (applying) return;
        await waitUploads();
        if (applying) return;
        var jenis = document.getElementById('skpJenis').value;
        var newState = stateFromControls(jenis);
        if (samePeriod(newState, currentPeriod)) return;
        clearTimeout(autoTimer);
        autoTimer = null;
        if (dirty) {
            var ok = await saveDraftNow(currentPeriod);
            if (!ok) {
                restorePeriodControls(currentPeriod);
                return;
            }
        }
        currentPeriod = newState;
        await loadDraftForPeriod(currentPeriod);
        refreshRecap();
    }

    async function onTabSwitch(newJenis) {
        if (applying || newJenis === currentPeriod.jenis) return;
        await waitUploads();
        if (applying || newJenis === currentPeriod.jenis) return;
        clearTimeout(autoTimer);
        autoTimer = null;
        if (dirty) {
            var ok = await saveDraftNow(currentPeriod);
            if (!ok) return;
        }
        applying = true;
        syncJenisUI(newJenis);
        applying = false;
        currentPeriod = stateFromControls(newJenis);
        await loadDraftForPeriod(currentPeriod);
        refreshRecap();
    }

    function appendPeriod(fd) {
        fd.append('jenis', currentPeriod.jenis);
        fd.append('bulan', currentPeriod.bulan);
        fd.append('triwulan', currentPeriod.triwulan);
        fd.append('tahun', currentPeriod.tahun);
    }

    var form = document.getElementById('skpForm');
    if (form) {
        function onFieldChange(e) {
            if (applying) return;
            var el = e.target;
            if (!el || el.type === 'file' || el.id === 'skpBulan' || el.id === 'skpTriwulan' || el.id === 'skpTahun' || el.classList.contains('skp-tab')) return;
            scheduleSave(900);
        }
        form.addEventListener('input', onFieldChange);
        form.addEventListener('change', onFieldChange);

        form.addEventListener('submit', function (e) {
            if (submitting) return;
            e.preventDefault();
            var btn = document.getElementById('btnSkpGenerate');
            var oldBtnHTML = btn ? btn.innerHTML : '';
            setStatus('Menyimpan draft sebelum generate...', 'saving');
            waitUploads().then(function () { return saveDraftNow(currentPeriod); }).then(function (ok) {
                if (ok === false) {
                    setStatus('Gagal menyimpan draft sebelum generate', 'error');
                    toastErr('Gagal menyimpan draft sebelum generate.');
                    return;
                }
                submitting = true;
                if (btn) { btn.disabled = true; btn.innerHTML = 'Memproses laporan...'; }
                HTMLFormElement.prototype.submit.call(form);
            });
        });
    }

    document.addEventListener('click', function (e) {
        var tab = e.target.closest('.skp-tab');
        if (tab) {
            e.preventDefault();
            onTabSwitch(tab.getAttribute('data-skp-jenis'));
            return;
        }
        var add = e.target.closest('.skp-add-row');
        if (add) {
            var target = document.getElementById(add.getAttribute('data-target'));
            if (!target) return;
            var kind = add.getAttribute('data-kind');
            target.insertAdjacentHTML('beforeend', rowHTML(kind, rowSeq[kind]++, {}));
            var rows = target.querySelectorAll('.skp-row');
            var last = rows[rows.length - 1];
            if (last) { var u = last.querySelector('.skp-judul'); if (u) u.focus(); }
            scheduleSave(300);
            return;
        }
        var rem = e.target.closest('.skp-remove-row');
        if (rem) {
            var row = rem.closest('.skp-row');
            var container = row ? row.parentNode : null;
            if (!row || !container) return;
            if (container.querySelectorAll('.skp-row').length <= 1) {
                row.querySelectorAll('input[type=text], textarea').forEach(function (el) { el.value = ''; });
                row.querySelectorAll('input[type=file]').forEach(function (el) { try { el.value = ''; } catch (err) {} });
                setPhotoPreviews(row, []);
            } else {
                row.remove();
            }
            scheduleSave(250);
            return;
        }
        var remPhoto = e.target.closest('.skp-photo-remove');
        if (remPhoto) {
            var prow = remPhoto.closest('.skp-row');
            if (!prow) return;
            var thumb = remPhoto.closest('.skp-photo-thumb');
            var file = thumb ? thumb.getAttribute('data-file') : '';
            var cur = getRowPhotos(prow).filter(function (f) { return f !== file; });
            setPhotoPreviews(prow, cur);
            scheduleSave(250);
            return;
        }
        var chipRemove = e.target.closest('.skp-upload-chip__remove');
        if (chipRemove) {
            var token = chipRemove.getAttribute('data-file');
            uploadFiles = uploadFiles.filter(function (f) { return f.file !== token; });
            renderUploadFiles();
            scheduleSave(200);
            return;
        }
        if (e.target.closest('#btnSkpRemoveUpload')) {
            uploadFiles = [];
            renderUploadFiles();
            var fileEl = document.getElementById('skpFile');
            if (fileEl) fileEl.value = '';
            scheduleSave(200);
            return;
        }
        if (e.target.closest('#btnSkpDeleteDraft')) {
            var lbl = localPeriodLabel(currentPeriod);
            if (!window.confirm('Hapus draft sementara ' + lbl + '?')) return;
            clearTimeout(autoTimer);
            autoTimer = null;
            fetch(urls.deleteDraft, {
                method: 'POST', credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                body: JSON.stringify({ jenis: currentPeriod.jenis, bulan: parseInt(currentPeriod.bulan, 10) || 0, triwulan: parseInt(currentPeriod.triwulan, 10) || 0, tahun: parseInt(currentPeriod.tahun, 10) || 0 })
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (res && res.success) {
                    applying = true;
                    resetFormForNewPeriod();
                    applying = false;
                    loadedDraftExists = false;
                    dirty = false;
                    setStatus('Draft dihapus • perubahan baru tersimpan otomatis', '');
                } else {
                    setStatus('Gagal menghapus draft', 'error');
                }
            }).catch(function () { setStatus('Gagal menghapus draft', 'error'); });
        }
    });

    if (form) {
        form.addEventListener('change', function (e) {
            var el = e.target;
            if (!el) return;
            if (el.classList && el.classList.contains('skp-foto')) {
                var files = Array.prototype.slice.call(el.files || []);
                if (!files.length) return;
                if (files.length > 8) {
                    toastErr('Maksimal 8 foto per kegiatan; sisanya diabaikan.');
                    files = files.slice(0, 8);
                }
                var row = el.closest('.skp-row');
                pendingUploads++;
                setStatus('Mengunggah ' + files.length + ' foto...', 'saving');
                Promise.all(files.map(function (file) {
                    var fd = new FormData();
                    fd.append('foto', file);
                    appendPeriod(fd);
                    return fetch(urls.uploadFoto, { method: 'POST', credentials: 'same-origin', body: fd, headers: { 'Accept': 'application/json' } })
                        .then(function (r) { return r.json().catch(function () { return null; }).then(function (j) { return { ok: r.ok, json: j }; }); })
                        .then(function (res) {
                            if (!res.ok || !res.json || !res.json.success) {
                                toastErr((res.json && res.json.message) ? res.json.message : 'Gagal mengunggah foto.');
                                return null;
                            }
                            return res.json.file || null;
                        }).catch(function () {
                            toastErr('Koneksi upload foto bermasalah.');
                            return null;
                        });
                })).then(function (tokens) {
                    pendingUploads--;
                    try { el.value = ''; } catch (err) {}
                    var added = tokens.filter(Boolean);
                    if (row && added.length) {
                        var cur = getRowPhotos(row);
                        added.forEach(function (t) { if (cur.indexOf(t) === -1) cur.push(t); });
                        setPhotoPreviews(row, cur);
                        dirty = true;
                        saveDraftNow(currentPeriod);
                    } else {
                        setStatus('Gagal mengunggah foto', 'error');
                    }
                });
                return;
            }
            if (el.id === 'skpFile') {
                var files = Array.prototype.slice.call(el.files || []);
                if (!files.length) return;
                if (files.length > 20) {
                    toastErr('Maksimal 20 berkas per unggahan; sisanya diabaikan.');
                    files = files.slice(0, 20);
                }
                var fd2 = new FormData();
                files.forEach(function (f) { fd2.append('laporan_files[]', f); });
                appendPeriod(fd2);
                pendingUploads++;
                setStatus('Membaca ' + files.length + ' laporan sumber...', 'saving');
                fetch(urls.uploadSource, { method: 'POST', credentials: 'same-origin', body: fd2, headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json().catch(function () { return null; }).then(function (j) { return { ok: r.ok, json: j }; }); })
                    .then(function (res) {
                        pendingUploads--;
                        try { el.value = ''; } catch (err) {}
                        var json = res.json || {};
                        if (!res.ok || !json.success) {
                            var msg = json.message || 'Gagal mengunggah laporan sumber.';
                            toastErr(msg);
                            setStatus('Gagal mengunggah laporan sumber', 'error');
                            return;
                        }
                        var added = normalizeUploadList(json.files || []);
                        if (added.length) {
                            var existing = {};
                            uploadFiles.forEach(function (f) { existing[f.file] = true; });
                            added.forEach(function (f) {
                                if (!existing[f.file]) { uploadFiles.push(f); existing[f.file] = true; }
                            });
                            renderUploadFiles();
                            dirty = true;
                            saveDraftNow(currentPeriod);
                        }
                        if (Array.isArray(json.errors) && json.errors.length) {
                            json.errors.forEach(function (m) { toastErr(m); });
                        }
                        if (!added.length) {
                            setStatus('Tidak ada laporan sumber yang ditambahkan', 'error');
                        }
                    }).catch(function () {
                        pendingUploads--;
                        try { el.value = ''; } catch (err) {}
                        toastErr('Koneksi upload laporan bermasalah.');
                        setStatus('Gagal mengunggah laporan sumber', 'error');
                    });
                return;
            }
        });
    }

    var bEl = document.getElementById('skpBulan');
    var triEl = document.getElementById('skpTriwulan');
    var tEl = document.getElementById('skpTahun');
    if (bEl) bEl.addEventListener('change', onPeriodChange);
    if (triEl) triEl.addEventListener('change', onPeriodChange);
    if (tEl) tEl.addEventListener('change', onPeriodChange);

    // Inisialisasi tampilan sesuai state server.
    renderUploadFiles();
    syncJenisUI(currentPeriod.jenis);
})();
</script>
