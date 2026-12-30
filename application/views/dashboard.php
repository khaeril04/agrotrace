<?php
if (!is_logged_in()) {
    return;
}

$bulan_labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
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

$sum_breakdown = function ($rows, $only_selesai = null) {
    $total = 0;
    foreach ($rows as $r) {
        if ($only_selesai === true && $r->status === 'Selesai') $total += (int) $r->total;
        elseif ($only_selesai === false && $r->status !== 'Selesai') $total += (int) $r->total;
        elseif ($only_selesai === null) $total += (int) $r->total;
    }
    return $total;
};
$proses_pd = $sum_breakdown($breakdown_perjalanan, false);
$selesai_pd = $sum_breakdown($breakdown_perjalanan, true);
$proses_nd = $sum_breakdown($breakdown_non_perjalanan, false);
$selesai_nd = $sum_breakdown($breakdown_non_perjalanan, true);
$total_surat = (int) $perjalanan_dinas + (int) $non_perjalanan_dinas - (int) ($total_kedua ?? 0);
$acc = isset($access) && is_array($access) ? $access : agro_access();
$can_process = !empty($acc['can_process']);
$is_scoped = !empty($acc['is_scoped']);
$held_kegiatan = $is_scoped && !empty($acc['held_kegiatan']) ? $acc['held_kegiatan'] : [];
$uid_now = (int) $this->session->userdata('id');
$total_status = 0;
foreach ($status_breakdown as $sb) { $total_status += (int) $sb->total; }
?>
<div class="agro-page-head">
    <div>
        <div class="agro-page-head__eyebrow">Kelola Pengajuan <span>·</span> Tahun <?php echo html_escape($tahun_dipilih); ?></div>
        <h1>Ringkasan Pengajuan</h1>
    </div>
    <div class="agro-page-head__actions">
        <form id="formTahun" class="d-flex align-items-center gap-2" onsubmit="return false;">
            <label for="selectTahun" class="mb-0 text-muted" style="font-size:11.5px;font-weight:600">Tahun</label>
            <select id="selectTahun" class="form-control" data-no-select2 style="min-width:92px;height:38px;padding:6px 10px">
                <?php foreach ($available_years as $y): ?>
                    <option value="<?php echo (int) $y; ?>" <?php echo ((int) $y === (int) $tahun_dipilih) ? 'selected' : ''; ?>><?php echo (int) $y; ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php if ($can_process): ?>
        <a class="btn btn-primary" href="<?php echo site_url('pengajuan'); ?>"><?php echo agro_icon('send', 15); ?> Proses Pengajuan</a>
        <?php endif; ?>
    </div>
</div>

<?php if ($is_scoped): ?>
<?php $this->load->view('layout/held_kegiatan', ['held_kegiatan' => $held_kegiatan, 'uid_now' => $uid_now]); ?>
<?php endif; ?>

<section class="agro-kpi-grid" aria-label="Ringkasan pengajuan tahun <?php echo html_escape($tahun_dipilih); ?>">
    <article class="agro-kpi">
        <div class="agro-kpi__top"><span class="agro-kpi__label">Perjalanan Dinas</span><span class="agro-kpi__icon"><?php echo agro_icon('map', 17); ?></span></div>
        <div class="agro-kpi__value"><?php echo (int) $perjalanan_dinas; ?></div>
        <div class="agro-kpi__sub"><?php echo $proses_pd; ?> dalam proses · <?php echo $selesai_pd; ?> selesai</div>
    </article>
    <article class="agro-kpi agro-kpi--yellow">
        <div class="agro-kpi__top"><span class="agro-kpi__label">Belanja Barang</span><span class="agro-kpi__icon"><?php echo agro_icon('package', 17); ?></span></div>
        <div class="agro-kpi__value"><?php echo (int) $non_perjalanan_dinas; ?></div>
        <div class="agro-kpi__sub"><?php echo $proses_nd; ?> dalam proses · <?php echo $selesai_nd; ?> selesai</div>
    </article>
    <article class="agro-kpi agro-kpi--blue">
        <div class="agro-kpi__top"><span class="agro-kpi__label">Pengajuan Berjalan</span><span class="agro-kpi__icon"><?php echo agro_icon('clock', 17); ?></span></div>
        <div class="agro-kpi__value"><?php echo (int) $pengajuan_berjalan; ?></div>
        <div class="agro-kpi__sub">dari <?php echo max(0, $total_surat); ?> surat</div>
    </article>
    <article class="agro-kpi agro-kpi--clay">
        <div class="agro-kpi__top"><span class="agro-kpi__label">Selesai Dicairkan</span><span class="agro-kpi__icon"><?php echo agro_icon('checkCircle', 17); ?></span></div>
        <div class="agro-kpi__value"><?php echo (int) $pengajuan_selesai; ?></div>
        <div class="agro-kpi__sub"><?php echo (int) $lpj_terlapor; ?> LPJ terlapor</div>
    </article>
</section>

<div class="agro-two-col">
    <section class="card">
        <div class="card-body">
            <h4 class="header-title">Arus Pengajuan Bulanan</h4>
            <div class="agro-chart-wrap"><canvas id="monthlyChart" aria-label="Grafik pengajuan bulanan"></canvas></div>
        </div>
    </section>

    <section class="card">
        <div class="card-body">
            <h4 class="header-title">Komposisi Status</h4>
            <?php if ($total_status === 0): ?>
                <div class="agro-empty">
                    <span class="agro-empty__icon"><?php echo agro_icon('pieChart', 22); ?></span>
                    <strong>Belum ada surat pengajuan</strong>
                    <p>Belum ada data tahun <?php echo html_escape($tahun_dipilih); ?>.</p>
                </div>
            <?php else: ?>
                <div class="agro-status-bars">
                    <?php foreach ($status_breakdown as $sb):
                        $pct = $total_status > 0 ? round($sb->total / $total_status * 100) : 0;
                        $cls = isset($status_badge[$sb->status]) ? $status_badge[$sb->status] : 'badge-secondary';
                        ?>
                        <div class="agro-status-bar">
                            <div class="agro-status-bar__top">
                                <span class="badge <?php echo $cls; ?>"><?php echo html_escape($sb->status); ?></span>
                                <strong><?php echo (int) $sb->total; ?> <small>surat</small></strong>
                            </div>
                            <div class="agro-status-bar__track"><span style="width:<?php echo $pct; ?>%"></span></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </section>
</div>

<section class="card">
    <div class="card-body">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
            <h4 class="header-title mb-0">Pengajuan Terbaru</h4>
            <?php if ($can_process): ?><a class="btn btn-secondary btn-sm" href="<?php echo site_url('pengajuan'); ?>">Lihat semua <?php echo agro_icon('arrowRight', 13); ?></a><?php endif; ?>
        </div>
        <?php if (empty($pengajuan_terbaru)): ?>
            <div class="agro-empty">
                <span class="agro-empty__icon"><?php echo agro_icon('receipt', 22); ?></span>
                <strong>Belum ada pengajuan tahun <?php echo html_escape($tahun_dipilih); ?></strong>
                <p>Terima pengajuan dari menu Pengajuan di SIPAGU.</p>
            </div>
        <?php else: ?>
            <div class="agro-list">
                <?php foreach ($pengajuan_terbaru as $row):
                    $cls = isset($status_badge[$row->status]) ? $status_badge[$row->status] : 'badge-secondary';
                    ?>
                    <a class="agro-list__item" href="<?php echo site_url('trace/index/' . $row->id); ?>">
                        <span class="agro-list__icon"><?php echo agro_icon('receipt', 17); ?></span>
                        <span class="agro-list__main">
                            <strong><?php echo html_escape($row->noSurat . ' · ' . $row->kegiatan); ?></strong>
                            <small><?php echo html_escape(mb_strimwidth((string) $row->rinci, 0, 95, '…')); ?> · <?php echo tanggal_id($row->tglpengajuan, false); ?></small>
                        </span>
                        <span class="agro-list__meta"><span class="badge <?php echo $cls; ?>"><?php echo html_escape($row->status); ?></span></span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<script src="<?php echo base_url('assets/vendor/chart.umd.min.js'); ?>"></script>
<script>
(function () {
    var selectTahun = document.getElementById('selectTahun');
    if (selectTahun) {
        selectTahun.addEventListener('change', function () {
            var tahun = this.value;
            fetch('<?php echo site_url('dashboard/set_tahun'); ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded', 'X-Requested-With': 'XMLHttpRequest' },
                body: 'tahun=' + encodeURIComponent(tahun)
            }).then(function (r) { return r.json(); }).then(function (res) {
                if (res.status === 'success' || res.success) { window.location.reload(); }
                else if (window.Agro) { window.Agro.alert({ icon: 'error', title: 'Gagal mengubah tahun', message: res.message || 'Silakan coba lagi.' }); }
            }).catch(function () {
                if (window.Agro) { window.Agro.alert({ icon: 'error', title: 'Gagal mengubah tahun', message: 'Terjadi kesalahan saat menghubungi server.' }); }
            });
        });
    }

    var canvas = document.getElementById('monthlyChart');
    if (!canvas || typeof Chart === 'undefined') return;
    var labels = <?php echo json_encode($bulan_labels); ?>;
    var data = <?php echo json_encode($statistik_bulanan); ?>;
    new Chart(canvas.getContext('2d'), {
        type: 'bar',
        data: {
            labels: labels,
            datasets: [
                { label: 'Perjalanan Dinas', data: data.perjalanan_dinas || [], backgroundColor: '#7fb89a', borderColor: '#47956a', borderWidth: 1, borderRadius: 5, maxBarThickness: 16 },
                { label: 'Belanja Barang', data: data.non_perjalanan_dinas || [], backgroundColor: '#efd98a', borderColor: '#c69e38', borderWidth: 1, borderRadius: 5, maxBarThickness: 16 },
                { label: 'Pengajuan Berjalan', data: data.pengajuan_berjalan || [], backgroundColor: '#a9c5da', borderColor: '#557d9f', borderWidth: 1, borderRadius: 5, maxBarThickness: 16 }
            ]
        },
        options: {
            animation: false,
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { beginAtZero: true, ticks: { precision: 0, color: '#756554', font: { family: 'Plus Jakarta Sans', size: 11 } }, grid: { color: 'rgba(63,43,26,0.07)' } },
                x: { ticks: { color: '#756554', font: { family: 'Plus Jakarta Sans', size: 11 } }, grid: { display: false } }
            },
            plugins: {
                legend: { position: 'top', labels: { usePointStyle: true, boxWidth: 8, color: '#453325', font: { family: 'Plus Jakarta Sans', size: 11, weight: '600' } } },
                tooltip: { mode: 'index', intersect: false }
            }
        }
    });
})();
</script>
