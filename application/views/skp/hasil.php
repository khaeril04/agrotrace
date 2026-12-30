<?php
if (!is_logged_in() || empty($row)) {
    return;
}
$itParas = isset($row['hasil_layanan_it_arr']) ? $row['hasil_layanan_it_arr'] : [];
$angParas = isset($row['hasil_anggaran_arr']) ? $row['hasil_anggaran_arr'] : [];
$bulanNama = isset($row['bulan_nama']) ? $row['bulan_nama'] : '';
$jenisLabel = isset($row['jenis_label']) ? $row['jenis_label'] : 'Bulanan';
$periodeLabel = isset($row['periode_label']) ? $row['periode_label'] : ($bulanNama . ' ' . (int) $row['periode_tahun']);
$isBulanan = (isset($row['jenis']) ? $row['jenis'] : 'bulanan') === 'bulanan';
$uploadNames = [];
if (!empty($row['upload_files_arr']) && is_array($row['upload_files_arr'])) {
    foreach ($row['upload_files_arr'] as $uf) {
        if (is_array($uf) && !empty($uf['name'])) {
            $uploadNames[] = (string) $uf['name'];
        }
    }
}
if (!$uploadNames && trim((string) $row['upload_nama']) !== '') {
    $uploadNames[] = (string) $row['upload_nama'];
}
$uploadDisplay = $uploadNames ? implode(', ', $uploadNames) : '—';
$hasPreview = !empty($row['has_preview']);
$hasPdf = !empty($row['has_pdf']);
$hasDocx = !empty($row['has_docx']);
$previewMode = isset($row['preview_mode']) ? (string) $row['preview_mode'] : 'html';
$fileExt = strtolower(pathinfo((string) ($row['file_name'] ?? ''), PATHINFO_EXTENSION));
$downloadLabel = $hasPdf ? 'Unduh PDF' : ('Unduh ' . strtoupper($fileExt !== '' ? $fileExt : 'DOCX'));
$formatNama = trim((string) ($row['format_nama'] ?? ''));
if ($formatNama === '') {
    $formatNama = 'Standar SKP BRMP';
}
?>
<div class="agro-page-head">
    <div>
        <div class="agro-page-head__eyebrow">Administrasi <span>·</span> SKP Fungsional</div>
        <h1>Hasil Laporan SKP</h1>
        <p class="agro-page-head__sub">Laporan <strong><?php echo html_escape($jenisLabel); ?></strong> periode <strong><?php echo html_escape($periodeLabel); ?></strong> — tanggal laporan <strong><?php echo html_escape(tanggal_id($row['tanggal_laporan'], false)); ?></strong>. Format standar mempertahankan template resmi SKP BRMP (DOCX asli → PDF).</p>
    </div>
    <div class="agro-page-head__actions">
        <a class="btn btn-secondary" href="<?php echo site_url('skp'); ?>"><?php echo agro_icon('arrowLeft', 15); ?> Buat Laporan Lain</a>
        <?php if ($hasPreview): ?>
        <a class="btn btn-secondary" href="<?php echo site_url('skp/preview/' . (int) $row['id']); ?>" target="_blank" rel="noopener"><?php echo agro_icon('fileText', 15); ?> <?php echo $previewMode === 'pdf' ? 'Buka PDF' : 'Buka HTML'; ?></a>
        <?php endif; ?>
        <?php if ($hasDocx): ?>
        <a class="btn btn-secondary" href="<?php echo site_url('skp/download_docx/' . (int) $row['id']); ?>"><?php echo agro_icon('download', 15); ?> Unduh DOCX</a>
        <?php endif; ?>
        <a class="btn btn-primary" href="<?php echo site_url('skp/download/' . (int) $row['id']); ?>"><?php echo agro_icon('download', 16); ?> <?php echo html_escape($downloadLabel); ?></a>
    </div>
</div>

<div class="card skp-card">
    <div class="card-body">
        <div class="skp-result-meta">
            <div><span>Jenis Laporan</span><strong><?php echo html_escape($jenisLabel); ?></strong></div>
            <div><span>Periode</span><strong><?php echo html_escape($periodeLabel); ?></strong></div>
            <div><span>Tanggal Laporan</span><strong><?php echo html_escape(tanggal_id($row['tanggal_laporan'], false)); ?></strong></div>
            <div><span>Pengolahan Teks</span><strong><?php echo $row['ai_mode'] === 'ai' ? 'AI API' : 'Penyusun lokal'; ?></strong></div>
            <div><span>Format Laporan</span><strong><?php echo html_escape($formatNama); ?></strong></div>
            <div><span>Laporan Sumber (<?php echo count($uploadNames); ?>)</span><strong><?php echo html_escape($uploadDisplay); ?></strong></div>
            <div><span>Rekap SIPAGU &amp; AgroTrace</span><strong><?php echo !empty($row['include_recap']) ? 'Disertakan' : 'Tidak disertakan'; ?></strong></div>
            <div><span>Dibuat</span><strong><?php echo html_escape(tanggal_id($row['created_at'], true)); ?></strong></div>
        </div>
        <?php if (!empty($row['ai_error'])): ?>
        <p class="skp-hint skp-ai-warn">Catatan AI: <?php echo html_escape($row['ai_error']); ?> — laporan tetap dibuat menggunakan penyusun lokal.</p>
        <?php endif; ?>
    </div>
</div>

<?php if ($hasPreview): ?>
<div class="card skp-card skp-preview-card">
    <div class="card-body">
        <div class="skp-section-head">
            <div>
                <h2 class="skp-card-title">Pratinjau Laporan (<?php echo $previewMode === 'pdf' ? 'PDF' : 'HTML'; ?>)</h2>
                <?php if ($previewMode === 'pdf'): ?>
                <p class="skp-hint">Pratinjau PDF dihasilkan dari dokumen DOCX template resmi (cover, daftar isi, format, dan penomoran halaman tetap seperti template asli). Gunakan tombol <strong><?php echo html_escape($downloadLabel); ?></strong><?php echo $hasDocx ? ' atau <strong>Unduh DOCX</strong>' : ''; ?> untuk mengunduh berkas.</p>
                <?php else: ?>
                <p class="skp-hint">Tampilan HTML format kustom; sumber yang dikonversi menjadi PDF. Klik <strong>Buka HTML</strong> untuk melihat di tab baru, atau <strong><?php echo html_escape($downloadLabel); ?></strong> untuk mengunduh.</p>
                <?php endif; ?>
            </div>
        </div>
        <iframe class="skp-preview-frame" src="<?php echo site_url('skp/preview/' . (int) $row['id']); ?>" title="Pratinjau laporan SKP"></iframe>
    </div>
</div>
<?php else: ?>
<div class="card skp-card">
    <div class="card-body">
        <p class="skp-hint">Laporan ini dibuat sebelum pipeline HTML → PDF; pratinjau lama ditampilkan di bawah. Silakan buat laporan baru untuk mendapatkan tampilan PDF yang rapi.</p>
        <h2 class="skp-card-title">3.1 Layanan IT</h2>
        <div class="skp-result-text">
            <?php if ($itParas): foreach ($itParas as $p): ?>
                <p><?php echo nl2br(html_escape($p)); ?></p>
            <?php endforeach; else: ?>
                <p class="text-muted">Tidak ada isi.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<div class="card skp-card">
    <div class="card-body">
        <h2 class="skp-card-title">3.2 Pelaksanaan Pengelolaan Anggaran <span class="skp-fixed-tag">Nilai Kelola Anggaran</span></h2>
        <div class="skp-result-text">
            <?php if ($angParas): foreach ($angParas as $p): ?>
                <p><?php echo nl2br(html_escape($p)); ?></p>
            <?php endforeach; else: ?>
                <p class="text-muted">Tidak ada isi.</p>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php if (!empty($row['layanan_it_arr']) || !empty($row['anggaran_arr'])): ?>
<div class="card skp-card">
    <div class="card-body">
        <h2 class="skp-card-title"><?php echo $isBulanan ? 'Data Harian yang Diinput' : 'Sumber Data Laporan Bulanan'; ?></h2>
        <div class="skp-result-grid">
            <?php foreach ([['key' => 'layanan_it_arr', 'bagian' => 'layanan_it', 'title' => 'Layanan IT'], ['key' => 'anggaran_arr', 'bagian' => 'anggaran', 'title' => 'Nilai Kelola Anggaran']] as $sec):
                $entries = isset($row[$sec['key']]) && is_array($row[$sec['key']]) ? $row[$sec['key']] : [];
                ?>
            <div>
                <h3 class="skp-subtitle"><?php echo html_escape($sec['title']); ?></h3>
                <?php if ($entries): ?>
                <ul class="skp-data-list">
                    <?php foreach ($entries as $idx => $it):
                        $judul = trim((string) ($it['judul'] ?? ''));
                        $isi = trim((string) ($it['isi'] ?? ($it['uraian'] ?? '')));
                        $tgl = trim((string) ($it['tanggal'] ?? ''));
                        $foto = trim((string) ($it['foto'] ?? ''));
                        $fotoUrl = $foto !== '' ? site_url('skp/foto/' . (int) $row['id'] . '/' . $sec['bagian'] . '/' . (int) $idx) : '';
                        if ($judul === '' && $isi === '' && $fotoUrl === '') { continue; }
                        ?>
                    <li>
                        <div class="skp-data-item">
                            <div class="skp-data-item__text">
                                <?php if ($judul !== ''): ?><strong class="skp-data-title"><?php echo html_escape($judul); ?></strong><?php endif; ?>
                                <?php if ($tgl !== ''): ?><span class="skp-data-date"><?php echo html_escape(tanggal_id($tgl, false)); ?></span><?php endif; ?>
                                <?php if ($isi !== ''): ?><p><?php echo nl2br(html_escape($isi)); ?></p><?php endif; ?>
                            </div>
                            <?php if ($fotoUrl !== ''): ?>
                            <a class="skp-data-photo" href="<?php echo html_escape($fotoUrl); ?>" target="_blank" rel="noopener" title="Lihat foto: <?php echo html_escape($judul !== '' ? $judul : 'Dokumentasi'); ?>">
                                <img src="<?php echo html_escape($fotoUrl); ?>" alt="Foto <?php echo html_escape($judul !== '' ? $judul : 'kegiatan'); ?>" loading="lazy">
                            </a>
                            <?php endif; ?>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <?php else: ?><p class="text-muted">—</p><?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>
<?php endif; ?>
