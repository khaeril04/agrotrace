<?php
if (!is_logged_in()) {
    return;
}
$status_badge = [
    'Selesai' => 'badge-success',
    'Diterima Dikeuangan' => 'badge-primary',
    'Diproses Dikeuangan' => 'badge-info',
    'Terbit SPBY' => 'badge-warning',
    'Validasi PPK' => 'badge-info',
    'Cetak Kwitansi' => 'badge-info',
    'Proses Pencairan' => 'badge-warning',
    'Dana Sudah Ada' => 'badge-warning',
];
$badge = isset($status_badge[$current_status]) ? $status_badge[$current_status] : 'badge-secondary';

$desc = [
    'Diterima Dikeuangan' => 'Surat diterima di keuangan.',
    'Diproses Dikeuangan' => 'Surat sedang diproses di keuangan.',
    'Terbit SPBY' => 'SPBY diterbitkan.',
    'Validasi PPK' => 'Validasi Pejabat Pembuat Komitmen.',
    'Cetak Kwitansi' => 'Kwitansi pembayaran dibuat.',
    'Proses Pencairan' => 'Dana dalam proses pencairan di bank/menunggu GU.',
    'Dana Sudah Ada' => 'Dana siap untuk diambil di bendahara.',
    'Selesai' => ($current_status === 'Selesai') ? 'Dana sudah dicairkan oleh PUMK.' : 'Menunggu proses pencairan selesai.',
];

// Waktu log per status
$log_by_status = [];
foreach ($logs as $lg) {
    if (!isset($log_by_status[$lg->status])) {
        $log_by_status[$lg->status] = $lg;
    }
}
$acc_trace = isset($access) && is_array($access) ? $access : agro_access();
$can_process = isset($can_process) ? (bool) $can_process : !empty($acc_trace['can_process']);
$can_keuangan = isset($can_keuangan) ? (bool) $can_keuangan : !empty($acc_trace['can_keuangan']);
$file_ctrl = $surat->jenis === 'NDinas' ? 'ndinas' : 'dinas';
?>
<div class="agro-page-head">
    <div>
        <div class="agro-page-head__eyebrow">Kelola Pengajuan <span>·</span> Tracking Pencairan</div>
        <h1>Tracking Surat <?php echo html_escape($surat->noSurat); ?></h1>
    </div>
    <div class="agro-page-head__actions no-print">
        <a class="btn btn-secondary" href="<?php echo ($can_process ? site_url('pengajuan') : html_escape(portal_url(''))); ?>"><?php echo agro_icon('arrowLeft', 15); ?> Kembali</a>
        <button type="button" class="btn btn-secondary" onclick="window.print()"><?php echo agro_icon('printer', 15); ?> Cetak</button>
        <?php if ($can_process && $current_status !== 'Selesai'): ?>
            <button type="button" class="btn btn-primary" id="btnLanjutStatus" data-id="<?php echo (int) $surat->id; ?>"><?php echo agro_icon('checkCircle', 15); ?> Lanjut ke Status Berikutnya</button>
        <?php endif; ?>
    </div>
</div>

<div class="agro-two-col">
    <section class="card">
        <div class="card-body">
            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                <h4 class="header-title mb-0">Informasi Surat</h4>
                <span class="badge <?php echo $badge; ?>" id="traceStatusBadge" data-status="<?php echo html_escape($surat->status); ?>"><?php echo html_escape($surat->status); ?></span>
            </div>
            <dl class="trace-info">
                <div><dt>Nomor Surat</dt><dd><?php echo html_escape($surat->noSurat); ?></dd></div>
                <div><dt>Jenis</dt><dd><?php echo html_escape($surat->jenis === 'NDinas' ? 'Belanja Barang' : ($surat->jenis === 'Dinas' ? 'Perjalanan Dinas' : 'Keduanya')); ?></dd></div>
                <div><dt>Kegiatan</dt><dd><?php echo html_escape($surat->kegiatan); ?></dd></div>
                <div><dt>Rincian</dt><dd><?php echo nl2br(html_escape($surat->rinci)); ?></dd></div>
                <?php if (!empty($surat->nominal) && (int) $surat->nominal > 0): ?>
                <div><dt>Pengajuan Ini</dt><dd><strong><?php echo rupiah($surat->nominal); ?></strong></dd></div>
                <?php endif; ?>
                <?php if (!empty($surat->file_pengajuan)): ?>
                <div><dt>Surat Pengajuan</dt><dd><a class="btn btn-secondary btn-sm" href="<?php echo base_url('uploads/pengajuan/' . rawurlencode(basename($surat->file_pengajuan))); ?>" target="_blank" rel="noopener"><?php echo agro_icon('fileText', 14); ?> Lihat Surat Pengajuan</a></dd></div>
                <?php endif; ?>
                <div><dt>Penanggung Jawab</dt><dd><?php echo html_escape($pj_nama ?: '-'); ?></dd></div>
                <div><dt>PUMK</dt><dd><?php echo html_escape($pumk_nama ?: '-'); ?></dd></div>
                <div><dt>Tanggal Pengajuan</dt><dd><?php echo tanggal_id($surat->tglpengajuan, false); ?></dd></div>
                <div><dt>Tanggal Masuk</dt><dd><?php echo tanggal_id($surat->tglmasuk, true, true); ?></dd></div>
                <div><dt>Tanggal Cair</dt><dd><?php echo ($surat->tglcair && $surat->tglcair !== 'Belum Cair') ? tanggal_id($surat->tglcair, true, true) : '<span class="text-muted">Belum Cair</span>'; ?></dd></div>
                <div><dt>LPJ</dt><dd><span class="badge <?php echo $surat->lpj === 'Sudah Terlapor' ? 'badge-success' : 'badge-secondary'; ?>"><?php echo html_escape($surat->lpj); ?></span></dd></div>
                <?php if (!empty($surat->file_spj)): ?>
                <div><dt>Dokumen SPJ</dt><dd><a class="btn btn-secondary btn-sm" href="<?php echo site_url($file_ctrl . '/download_file/' . (int) $surat->id); ?>"><?php echo agro_icon('download', 14); ?> Unduh SPJ</a></dd></div>
                <?php endif; ?>
                <?php if (!empty($surat->keterangan) && $surat->keterangan !== '-'): ?><div><dt>Keterangan</dt><dd><?php echo html_escape($surat->keterangan); ?></dd></div><?php endif; ?>
            </dl>
            <?php if (!empty($surat->sipagu_pengajuan_id)): ?>
                <div class="trace-sipagu-note">
                    <?php echo agro_icon('info', 15); ?>
                    <span>Tertaut pengajuan SIPAGU <strong><?php echo html_escape($surat->sipagu_pengajuan_id); ?></strong> · otomatis <em>Dicairkan</em> saat Selesai.</span>
                    <?php if (!empty($can_keuangan)): ?>
                    <a class="btn btn-secondary btn-sm" href="<?php echo html_escape(sipagu_url('#/pengajuan/' . rawurlencode($surat->sipagu_pengajuan_id))); ?>">Buka di SIPAGU</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <section class="card">
        <div class="card-body">
            <h4 class="header-title">Alur Pencairan Dana</h4>
            <ol class="trace-steps">
                <?php foreach ($status_flow as $i => $step):
                    $done = ($i < $current_index) || $current_status === 'Selesai';
                    $active = ($i === $current_index && $current_status !== 'Selesai');
                    $cls = $done ? 'is-done' : ($active ? 'is-active' : 'is-waiting');
                    $state_label = $done ? 'Selesai' : ($active ? 'Sedang Diproses' : 'Menunggu');
                    $lg = isset($log_by_status[$step]) ? $log_by_status[$step] : null;
                    ?>
                    <li class="trace-step <?php echo $cls; ?>">
                        <span class="trace-step__dot"><?php echo $done ? agro_icon('check', 14) : agro_icon('clock', 14); ?></span>
                        <div class="trace-step__body">
                            <div class="trace-step__head">
                                <strong><?php echo html_escape($step); ?></strong>
                                <span class="trace-step__state"><?php echo $state_label; ?></span>
                            </div>
                            <p><?php echo html_escape($desc[$step]); ?></p>
                            <?php if ($lg): ?>
                                <small><?php echo tanggal_id($lg->created_at ?: $lg->tglmasuk, true, true); ?></small>
                            <?php elseif ($done): ?>
                                <small class="text-muted">Tercatat sebelum sistem log aktif</small>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        </div>
    </section>
</div>

<?php
$rincian_items = [];
if (!empty($surat->rincian_json)) {
    $decoded_rincian = json_decode($surat->rincian_json, true);
    if (is_array($decoded_rincian)) {
        $rincian_items = $decoded_rincian;
    }
}
if ($rincian_items):
    $total_rincian = 0;
?>
<section class="card">
    <div class="card-body">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
            <h4 class="header-title mb-0">Rincian Pengajuan</h4>
            <span class="badge badge-info"><?php echo count($rincian_items); ?> item</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-bordered mb-0" style="font-size:12px">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Uraian</th>
                        <th class="text-end">Volume</th>
                        <th>Satuan</th>
                        <th class="text-end">Harga Satuan</th>
                        <th class="text-end">Jumlah</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rincian_items as $i => $it): $jml = (int) ($it['jumlah'] ?? 0); $total_rincian += $jml; ?>
                    <tr>
                        <td><?php echo $i + 1; ?></td>
                        <td><?php echo html_escape((string) ($it['uraian'] ?? '')); ?></td>
                        <td class="text-end"><?php echo html_escape(rtrim(rtrim(number_format((float) ($it['volume'] ?? 0), 2, ',', '.'), '0'), ',')); ?></td>
                        <td><?php echo html_escape((string) ($it['satuan'] ?? '')); ?></td>
                        <td class="text-end"><?php echo rupiah((int) ($it['harga'] ?? 0)); ?></td>
                        <td class="text-end"><?php echo rupiah($jml); ?></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="5" class="text-end">Total Rincian</th>
                        <th class="text-end"><?php echo rupiah($total_rincian); ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
(function () {
    var btn = document.getElementById('btnLanjutStatus');
    if (!btn) return;
    btn.addEventListener('click', function () {
        var id = btn.getAttribute('data-id');
        if (!window.Agro) return;
        Agro.confirm({
            title: 'Lanjutkan ke status berikutnya?',
            text: 'Status surat akan dimajukan satu tahap.',
            confirmText: 'Ya, Lanjutkan',
            tone: 'primary',
            icon: 'question'
        }).then(function (ok) {
            if (!ok) return;
            Agro.ajax('<?php echo site_url('pengajuan/update_status_ajax'); ?>/' + id, { method: 'POST' }).then(function (res) {
                if (res && res.success) {
                    Agro.toast(res.message || 'Status surat diperbarui.', 'success');
                    window.setTimeout(function () { window.location.reload(); }, 600);
                } else {
                    Agro.alert({ icon: 'error', title: 'Gagal memperbarui status', message: (res && res.message) || 'Status surat tidak dapat diubah.' });
                }
            });
        });
    });
})();
</script>
