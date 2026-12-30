<?php
/**
 * Template cetak PDF laporan pengajuan (Harian / Bulanan / Tahunan).
 * Format resmi A4 landscape dengan kop Balai Besar Penerapan Modernisasi
 * Pertanian Gorontalo, ringkasan, tabel rinci, dan blok tanda tangan.
 */
$jenis_map = ['Dinas' => 'Perjalanan Dinas', 'NDinas' => 'Belanja Barang', 'Keduanya' => 'Keduanya'];
$jenis_laporan = isset($jenis_laporan) ? $jenis_laporan : 'bulanan';
$judul_jenis = $jenis_laporan === 'harian' ? 'HARIAN' : ($jenis_laporan === 'tahunan' ? 'TAHUNAN' : 'BULANAN');
$periode = isset($periode) && $periode !== '' ? $periode : (trim((isset($nama_bulan) ? $nama_bulan : '') . ' ' . (isset($tahun) ? $tahun : '')));
$rows = isset($surat_data) && is_array($surat_data) ? $surat_data : array();
$total = count($rows);
$selesai = 0;
$lpj_sudah = 0;
$per_jenis = ['Dinas' => 0, 'NDinas' => 0, 'Keduanya' => 0];
foreach ($rows as $r) {
    if (($r['status'] ?? '') === 'Selesai') {
        $selesai++;
    }
    if (($r['lpj'] ?? '') === 'Sudah Terlapor') {
        $lpj_sudah++;
    }
    $j = (string) ($r['jenis'] ?? '');
    if (isset($per_jenis[$j])) {
        $per_jenis[$j]++;
    } elseif ($j === 'Dinas') {
        $per_jenis['Dinas']++;
    }
}
$dalam_proses = $total - $selesai;

$status_badge = [
    'Selesai' => ['Selesai', 'b-green'],
    'Diterima Dikeuangan' => ['Diterima', 'b-blue'],
    'Diproses Dikeuangan' => ['Diproses', 'b-blue'],
    'Terbit SPBY' => ['Terbit SPBY', 'b-yellow'],
    'Validasi PPK' => ['Validasi PPK', 'b-blue'],
    'Cetak Kwitansi' => ['Cetak Kwitansi', 'b-blue'],
    'Proses Pencairan' => ['Proses Pencairan', 'b-yellow'],
    'Dana Sudah Ada' => ['Dana Sudah Ada', 'b-yellow'],
];

$filters = [];
if (!empty($filter_jenis)) {
    $filters[] = 'Jenis: ' . (isset($jenis_map[$filter_jenis]) ? $jenis_map[$filter_jenis] : $filter_jenis);
}
if (!empty($filter_status)) {
    $filters[] = 'Status: ' . $filter_status;
}
if (!empty($filter_pj_nama)) {
    $filters[] = 'PJ: ' . $filter_pj_nama;
}
if (!empty($filter_pumk_nama)) {
    $filters[] = 'PUMK: ' . $filter_pumk_nama;
}
if (!empty($filter_scope_nama)) {
    $filters[] = $filter_scope_nama;
}
$dicetak_oleh = isset($dicetak_oleh) && trim((string) $dicetak_oleh) !== '' ? (string) $dicetak_oleh : '................................';
$ttd_scan = isset($ttd_scan) ? (string) $ttd_scan : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title><?php echo htmlspecialchars(isset($title) ? $title : 'Laporan Pengajuan'); ?></title>
    <style>
        @page { margin: 0.8cm 0.8cm 0.75cm 0.8cm; size: A4 landscape; }
        body { font-family: Helvetica, Arial, sans-serif; font-size: 8.3pt; color: #1f2937; margin: 0; padding: 0; }
        .report-title { text-align: center; margin: 8px 0 0; color: #12324f; font-size: 12.6pt; font-weight: bold; letter-spacing: 0.5px; }
        .report-sub { text-align: center; font-size: 8.8pt; color: #475569; margin-bottom: 1px; }
        .report-period { text-align: center; font-size: 9.6pt; font-weight: bold; color: #12324f; margin-bottom: 12px; }
        .filter-bar { margin: 0 0 10px; padding: 4px 8px; border-left: 3px solid #94a3b8; background: #f3f4f6; font-size: 7.9pt; color: #334155; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 0; }
        table.data th { background: #e5e7eb; color: #1f2937; font-size: 6.8pt; font-weight: bold; padding: 3px 2px; border: 0.6px solid #cbd5e1; text-align: center; text-transform: uppercase; letter-spacing: 0.2px; line-height: 1.2; }
        table.data td { font-size: 7.5pt; padding: 2px 2px; border: 0.6px solid #d1d5db; vertical-align: middle; color: #1f2937; line-height: 1.28; }
        table.data tr:nth-child(even) td { background: #f9fafb; }
        table.data td.c { text-align: center; }
        table.data td.n { font-weight: bold; color: #12324f; text-align: center; }
        table.data td.nm { white-space: nowrap; font-size: 7.5pt; }
        table.data tr.empty td { text-align: center; color: #64748b; font-style: italic; padding: 14px 0; }
        .badge { padding: 1px 3px; border-radius: 3px; font-size: 7pt; font-weight: bold; white-space: nowrap; }
        .b-green { background: #dff0e3; color: #1e5c35; }
        .b-blue { background: #e1ebf6; color: #1f4e79; }
        .b-yellow { background: #fbf0cc; color: #745a17; }
        .b-red { background: #f8e2dd; color: #8f2d1d; }
        .b-gray { background: #eef0f2; color: #4b5563; }
        .summary-line { margin-top: 5px; font-size: 7.9pt; color: #334155; }
        .summary-line strong { color: #12324f; }
        .sign-wrap { width: 100%; margin-top: 10px; page-break-inside: avoid; }
        .sign-block { float: right; width: 225pt; text-align: center; font-size: 8.6pt; color: #1f2937; line-height: 1.35; }
        .sign-block .place { text-align: center; }
        .sign-block .role { font-weight: bold; margin-top: 0; }
        .sign-block .sig-area { height: 46px; margin: 2px 0; overflow: hidden; }
        .sign-block .sig-area img { max-height: 44px; max-width: 190pt; width: auto; height: auto; }
        .sign-block .name { font-weight: bold; }
        .sign-clear { clear: both; height: 0; line-height: 0; font-size: 0; }
        .foot { margin-top: 8px; padding-top: 3px; border-top: 0.6px solid #cbd5e1; text-align: center; font-size: 7.2pt; color: #64748b; }
    </style>
</head>
<body>
<?php $this->load->view('laporan/_kop'); ?>

<div class="report-title">LAPORAN <?php echo $judul_jenis; ?> SURAT PENGAJUAN</div>
<div class="report-sub">Balai Besar Penerapan Modernisasi Pertanian Gorontalo</div>
<div class="report-period">Periode: <?php echo htmlspecialchars($periode); ?></div>

<?php if ($filters): ?>
<div class="filter-bar"><strong>Filter:</strong> <?php echo htmlspecialchars(implode(' · ', $filters)); ?></div>
<?php endif; ?>

<table class="data">
    <thead>
        <tr>
            <th style="width: 16pt;">No</th>
            <th style="width: 44pt;">No. Surat</th>
            <th style="width: 42pt;">Tgl Pengajuan</th>
            <th style="width: 236pt;">Kegiatan</th>
            <th style="width: 226pt;">Rincian</th>
            <th style="width: 100pt;">PUMK</th>
            <th style="width: 70pt;">Status</th>
            <th style="width: 32pt;">LPJ</th>
        </tr>
    </thead>
    <tbody>
    <?php if ($total === 0): ?>
        <tr class="empty"><td colspan="8">Tidak ada surat pengajuan pada periode dan filter ini.</td></tr>
    <?php else: ?>
        <?php $no = 1; foreach ($rows as $r):
            $status = (string) ($r['status'] ?? '-');
            $sb = isset($status_badge[$status]) ? $status_badge[$status] : [$status, 'b-gray'];
            $jenis_raw = (string) ($r['jenis'] ?? '');
            $jenis_txt = isset($jenis_map[$jenis_raw]) ? $jenis_map[$jenis_raw] : $jenis_raw;
            $tgl_peng = !empty($r['tglpengajuan']) ? date('d/m/Y', strtotime($r['tglpengajuan'])) : '-';
            $cair = (!empty($r['tglcair']) && $r['tglcair'] !== 'Belum Cair' && strpos((string) $r['tglcair'], '0000-00-00') !== 0)
                ? date('d/m/Y', strtotime($r['tglcair'])) : '-';
            $lpj_ok = ($r['lpj'] ?? '') === 'Sudah Terlapor';
            $rinci = (string) ($r['rinci'] ?? '');
            if (function_exists('mb_strimwidth')) {
                $rinci = mb_strimwidth($rinci, 0, 110, '…');
            }
            ?>
            <tr>
                <td class="c"><?php echo $no++; ?></td>
                <td class="n"><?php echo htmlspecialchars((string) ($r['noSurat'] ?? '-')); ?></td>
                <td class="c"><?php echo $tgl_peng; ?></td>
                <td><?php echo htmlspecialchars((string) ($r['kegiatan'] ?? '-')); ?></td>
                <td><?php echo htmlspecialchars($rinci !== '' ? $rinci : '-'); ?></td>
                <td class="nm"><?php echo htmlspecialchars(!empty($r['nama_pumk']) ? $r['nama_pumk'] : '-'); ?></td>
                <td class="c"><span class="badge <?php echo $sb[1]; ?>"><?php echo htmlspecialchars($sb[0]); ?></span></td>
                <td class="c"><span class="badge <?php echo $lpj_ok ? 'b-green' : 'b-yellow'; ?>"><?php echo $lpj_ok ? 'Sudah' : 'Belum'; ?></span></td>
            </tr>
        <?php endforeach; ?>
    <?php endif; ?>
    </tbody>
</table>

<?php if ($total > 0): ?>
<div class="summary-line">
    <strong>Ringkasan jenis:</strong>
    Perjalanan Dinas <?php echo $per_jenis['Dinas']; ?> ·
    Belanja Barang <?php echo $per_jenis['NDinas']; ?> ·
    Keduanya <?php echo $per_jenis['Keduanya']; ?>.
    &nbsp; <strong>Ringkasan status:</strong>
    Selesai <?php echo $selesai; ?> · Dalam proses <?php echo $dalam_proses; ?>.
</div>
<?php endif; ?>

<div class="sign-wrap">
    <div class="sign-block">
        <div class="place">Gorontalo, <?php echo tanggal_id(date('Y-m-d'), false); ?></div>
        <div class="role">Bendahara Pengeluaran</div>
        <div class="sig-area">
            <?php if ($ttd_scan !== ''): ?><img src="<?php echo htmlspecialchars($ttd_scan); ?>" alt="Tanda tangan Bendahara Pengeluaran"><?php endif; ?>
        </div>
        <div class="name"><?php echo htmlspecialchars($dicetak_oleh); ?></div>
    </div>
    <div class="sign-clear"></div>
</div>

<div class="foot">Dicetak dari AgroTrace — Balai Besar Penerapan Modernisasi Pertanian Gorontalo</div>
</body>
</html>
