<?php
if (!is_logged_in()) {
    return;
}
$access = isset($access) && is_array($access) ? $access : agro_access();
$can_keuangan = !empty($access['can_keuangan']);
$can_process = !empty($access['can_process']);
$is_admin = !empty($access['is_admin']);
$is_scoped = !empty($access['is_scoped']);
$held_kegiatan = $is_scoped && !empty($access['held_kegiatan']) ? $access['held_kegiatan'] : [];
$uid_now = (int) $this->session->userdata('id');
$nama = isset($nama) ? (string) $nama : (string) $this->session->userdata('nama');

$role_labels = [
    'administrator' => 'Administrator',
    'bendahara' => 'Bendahara',
    'pumk' => 'PUMK',
    'penanggung_jawab' => 'Penanggung Jawab',
    'kabalai' => 'Kepala Balai',
    'ppk' => 'PPK',
];
$role_names = [];
foreach ((array) (isset($access['roles']) ? $access['roles'] : []) as $r) {
    $role_names[] = isset($role_labels[$r]) ? $role_labels[$r] : ucfirst((string) $r);
}
$roles_text = $role_names ? implode(' · ', array_unique($role_names)) : 'Pengguna';

$rpShort = function ($n) {
    $n = (float) $n;
    if ($n >= 1e12) return number_format($n / 1e12, 2, ',', '.') . ' T';
    if ($n >= 1e9) return number_format($n / 1e9, 2, ',', '.') . ' M';
    if ($n >= 1e6) return number_format($n / 1e6, 1, ',', '.') . ' jt';
    if ($n >= 1e3) return number_format($n / 1e3, 0, ',', '.') . ' rb';
    return number_format($n, 0, ',', '.');
};
$fin_ready = $can_keuangan && !empty($sipagu['available']);
$pagu = $fin_ready ? (float) $sipagu['pagu'] : 0;
$realisasi = $fin_ready ? (float) $sipagu['realisasi'] : 0;
$sisa = $fin_ready ? (float) $sipagu['sisa'] : 0;
$pct_real = $pagu > 0 ? min(100, round($realisasi / $pagu * 100, 1)) : 0;
$pct_sisa = $pagu > 0 ? min(100, round($sisa / $pagu * 100, 1)) : 0;
$pct_real_txt = number_format($pct_real, 1, ',', '.');
$pct_sisa_txt = number_format($pct_sisa, 1, ',', '.');

$total_surat = (int) $agro['total'];
$proses_surat = (int) $agro['proses'];
$selesai_surat = (int) $agro['selesai'];
$pct_proses = $total_surat > 0 ? (int) round($proses_surat / $total_surat * 100) : 0;
$pct_selesai = $total_surat > 0 ? (int) round($selesai_surat / $total_surat * 100) : 0;
$has_agro = $total_surat > 0;

$status_short = [
    'Diterima Dikeuangan' => 'Diterima', 'Diproses Dikeuangan' => 'Diproses', 'Terbit SPBY' => 'SPBY',
    'Validasi PPK' => 'Validasi', 'Cetak Kwitansi' => 'Kwitansi', 'Proses Pencairan' => 'Pencairan', 'Dana Sudah Ada' => 'Dana Ada', 'Selesai' => 'Selesai',
];
$donut_colors = ['#9fbdd8', '#6f9cc4', '#e3bf62', '#557d9f', '#c6db8a', '#d9b554', '#c08552', '#3a855b'];
$donut_labels = [];
$donut_full = [];
$donut_values = [];
$donut_legend = [];
foreach ($status_order as $i => $st) {
    $c = isset($agro['status'][$st]) ? (int) $agro['status'][$st] : 0;
    $short = isset($status_short[$st]) ? $status_short[$st] : $st;
    $donut_labels[] = $short;
    $donut_full[] = $st;
    $donut_values[] = $c;
    if ($c > 0) {
        $donut_legend[] = ['label' => $short, 'full' => $st, 'count' => $c, 'color' => $donut_colors[$i]];
    }
}

$bulan_labels = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
$bulan_values = [];
if (!empty($sipagu['bulanan']) && is_array($sipagu['bulanan'])) {
    foreach ($sipagu['bulanan'] as $v) {
        $bulan_values[] = (int) $v;
    }
}
if (count($bulan_values) !== 12) {
    $bulan_values = array_fill(0, 12, 0);
}
$has_bulan = $can_keuangan && $fin_ready && array_sum($bulan_values) > 0;

/* ---- KPI utama ---- */
$kpis = [];
if ($can_keuangan) {
    $kpis[] = [
        'label' => 'Pagu', 'icon' => 'landmark', 'tone' => 'green',
        'value' => $fin_ready ? 'Rp ' . $rpShort($pagu) : '—',
        'title' => $fin_ready ? rupiah($pagu) : 'Data keuangan belum tersedia',
        'meta' => $fin_ready ? (int) $sipagu['kegiatan'] . ' kegiatan' : 'Belum tersedia',
        'pct' => 'TA ' . (int) $tahun,
        'bars' => [['class' => 'is-green', 'width' => 100]],
    ];
    $kpis[] = [
        'label' => 'Realisasi', 'icon' => 'trendingUp', 'tone' => 'blue',
        'value' => $fin_ready ? 'Rp ' . $rpShort($realisasi) : '—',
        'title' => $fin_ready ? rupiah($realisasi) : 'Data keuangan belum tersedia',
        'meta' => 'Dari pagu',
        'pct' => $fin_ready ? $pct_real_txt . '%' : '—',
        'bars' => [['class' => 'is-blue', 'width' => $pct_real]],
    ];
    $kpis[] = [
        'label' => 'Sisa', 'icon' => 'wallet', 'tone' => 'yellow',
        'value' => $fin_ready ? 'Rp ' . $rpShort($sisa) : '—',
        'title' => $fin_ready ? rupiah($sisa) : 'Data keuangan belum tersedia',
        'meta' => 'Tersedia',
        'pct' => $fin_ready ? $pct_sisa_txt . '%' : '—',
        'bars' => [['class' => 'is-yellow', 'width' => $pct_sisa]],
    ];
}
$kpis[] = [
    'label' => 'Surat', 'icon' => 'fileText', 'tone' => 'clay',
    'value' => (string) $total_surat,
    'title' => $total_surat . ' surat tahun ' . (int) $tahun,
    'meta' => 'Total tahun ' . (int) $tahun,
    'pct' => $selesai_surat . ' selesai',
    'bars' => [
        ['class' => 'is-green', 'width' => $pct_selesai],
        ['class' => 'is-yellow', 'width' => $pct_proses],
    ],
];
$kpis[] = [
    'label' => 'Proses', 'icon' => 'clock', 'tone' => 'yellow',
    'value' => (string) $proses_surat,
    'title' => $proses_surat . ' surat dalam proses',
    'meta' => 'Dalam proses',
    'pct' => $pct_proses . '%',
    'bars' => [['class' => 'is-yellow', 'width' => $pct_proses]],
];
$kpis[] = [
    'label' => 'Selesai', 'icon' => 'checkCircle', 'tone' => 'green',
    'value' => (string) $selesai_surat,
    'title' => $selesai_surat . ' surat selesai',
    'meta' => 'Sudah selesai',
    'pct' => $pct_selesai . '%',
    'bars' => [['class' => 'is-green', 'width' => $pct_selesai]],
];

/* ---- Informasi penting ---- */
$info_tiles = [];
if ($can_keuangan) {
    $info_tiles[] = [
        'icon' => 'send', 'tone' => 'blue', 'value' => (string) $proses_surat,
        'label' => 'Surat dalam proses', 'sub' => 'dari ' . $total_surat . ' surat',
    ];
    $info_tiles[] = [
        'icon' => 'alertTriangle', 'tone' => 'yellow', 'value' => (string) (int) $agro['lpj_belum'],
        'label' => 'LPJ belum terlapor', 'sub' => (int) $agro['lpj_sudah'] . ' sudah terlapor',
    ];
    $info_tiles[] = [
        'icon' => 'fileText', 'tone' => 'green', 'value' => $fin_ready ? (string) (int) $sipagu['pengajuan'] : '0',
        'label' => 'Pengajuan keuangan',
        'sub' => $fin_ready && $sipagu['dicairkan'] > 0 ? 'Rp ' . $rpShort($sipagu['dicairkan']) . ' dicairkan' : 'Belum ada pencairan',
    ];
    $info_tiles[] = [
        'icon' => 'layers', 'tone' => 'clay', 'value' => $fin_ready ? (string) (int) $sipagu['kegiatan'] : '0',
        'label' => 'Kegiatan dikelola',
        'sub' => $pagu > 0 ? 'Pagu Rp ' . $rpShort($pagu) : 'Belum ada pagu',
    ];
} else {
    $info_tiles[] = [
        'icon' => 'send', 'tone' => 'blue', 'value' => (string) $proses_surat,
        'label' => 'Surat dalam proses', 'sub' => 'dari ' . $total_surat . ' surat',
    ];
    $info_tiles[] = [
        'icon' => 'alertTriangle', 'tone' => 'yellow', 'value' => (string) (int) $agro['lpj_belum'],
        'label' => 'LPJ belum terlapor', 'sub' => (int) $agro['lpj_sudah'] . ' sudah terlapor',
    ];
    $info_tiles[] = [
        'icon' => 'layers', 'tone' => 'green', 'value' => (string) count($held_kegiatan),
        'label' => 'Kegiatan dipegang', 'sub' => 'sesuai penugasan Anda',
    ];
}

/* ---- Akses cepat ---- */
$quick_items = [];
if ($can_keuangan) {
    $quick_items[] = ['label' => 'Kegiatan & RAB', 'icon' => 'layers', 'tone' => 'green', 'href' => sipagu_url('#/kegiatan')];
    $quick_items[] = ['label' => 'Pengajuan Anggaran', 'icon' => 'fileText', 'tone' => 'blue', 'href' => sipagu_url('#/pengajuan')];
    $quick_items[] = ['label' => 'Rekap & Laporan', 'icon' => 'bookOpen', 'tone' => 'yellow', 'href' => sipagu_url('#/rekap')];
}
if ($can_process) {
    $quick_items[] = ['label' => 'Input Pengajuan', 'icon' => 'plus', 'tone' => 'green', 'href' => site_url('inputpengajuan')];
    $quick_items[] = ['label' => 'Proses Pengajuan', 'icon' => 'send', 'tone' => 'blue', 'href' => site_url('pengajuan')];
}
$quick_items[] = ['label' => 'Perjalanan Dinas', 'icon' => 'map', 'tone' => 'green', 'href' => site_url('dinas')];
$quick_items[] = ['label' => 'Belanja Barang', 'icon' => 'package', 'tone' => 'yellow', 'href' => site_url('ndinas')];
if (agro_can_laporan()) {
    $quick_items[] = ['label' => 'Laporan', 'icon' => 'clipboard', 'tone' => 'clay', 'href' => site_url('laporan/bulanan')];
}
if ($is_admin) {
    $quick_items[] = ['label' => 'SKP Fungsional', 'icon' => 'fileText', 'tone' => 'green', 'href' => site_url('skp')];
    $quick_items[] = ['label' => 'Manajemen User', 'icon' => 'users', 'tone' => 'clay', 'href' => sipagu_url('#/users')];
}
?>

<section class="agro-hero2">
    <div class="agro-hero2__main">
        <span class="agro-hero2__eyebrow"><?php echo agro_icon('calendar', 12); ?> Tahun Anggaran <?php echo (int) $tahun; ?></span>
        <h1>Beranda <span>Terpadu</span></h1>
        <p>Ringkasan keuangan dan pengajuan dalam satu tampilan.</p>
        <div class="agro-hero2__tags">
            <span class="agro-hero2__tag"><?php echo agro_icon('userCheck', 13); ?> <?php echo html_escape($nama !== '' ? $nama : 'Pengguna'); ?></span>
            <span class="agro-hero2__tag"><?php echo html_escape($roles_text); ?></span>
        </div>
    </div>
    <div class="agro-hero2__art">
        <span class="agro-hero2__logo-plate">
            <img src="<?php echo base_url('assets/images/logo/logo-kementan.png'); ?>" alt="Logo Kementerian Pertanian" class="agro-hero2__logo">
        </span>
    </div>
</section>

<?php if (!empty($akses_ditolak)): ?>
<div class="callout callout--ochre" style="margin-bottom:16px"><?php echo agro_icon('info', 16); ?><div>Menu Kelola Keuangan hanya dapat diakses oleh Administrator, Bendahara, PUMK, Kepala Balai, dan PPK.</div></div>
<?php endif; ?>

<div class="agro-kpi2-grid <?php echo $can_keuangan ? 'agro-kpi2-grid--six' : 'agro-kpi2-grid--three'; ?>">
    <?php foreach ($kpis as $k): ?>
    <article class="agro-kpi2 agro-kpi2--<?php echo html_escape($k['tone']); ?>">
        <div class="agro-kpi2__head">
            <span class="agro-kpi2__icon"><?php echo agro_icon($k['icon'], 17); ?></span>
            <span class="agro-kpi2__label"><?php echo html_escape($k['label']); ?></span>
        </div>
        <strong class="agro-kpi2__value" title="<?php echo html_escape($k['title']); ?>"><?php echo html_escape($k['value']); ?></strong>
        <div class="agro-kpi2__foot">
            <span class="agro-kpi2__meta"><?php echo html_escape($k['meta']); ?></span>
            <span class="agro-kpi2__pct"><?php echo html_escape($k['pct']); ?></span>
        </div>
        <div class="agro-kpi2__bar" aria-hidden="true">
            <?php foreach ($k['bars'] as $b): ?><i class="<?php echo html_escape($b['class']); ?>" style="width:<?php echo max(0, min(100, (float) $b['width'])); ?>%"></i><?php endforeach; ?>
        </div>
    </article>
    <?php endforeach; ?>
</div>

<?php ob_start(); ?>
<section class="agro-panel agro-chart-panel">
    <div class="agro-panel-head">
        <div>
            <span class="agro-panel-head__eyebrow">Keuangan</span>
            <h4>Realisasi per Bulan</h4>
        </div>
        <span class="agro-panel-chip"><?php echo $fin_ready ? 'Rp ' . $rpShort($realisasi) : 'TA ' . (int) $tahun; ?></span>
    </div>
    <?php if ($has_bulan): ?>
    <div class="agro-chart-wrap agro-chart-wrap--bar"><canvas id="homeBulanChart" aria-label="Grafik realisasi anggaran per bulan"></canvas></div>
    <?php else: ?>
    <div class="agro-empty agro-empty--compact">
        <span class="agro-empty__icon"><?php echo agro_icon('trendingUp', 20); ?></span>
        <strong>Belum ada realisasi tahun <?php echo (int) $tahun; ?></strong>
    </div>
    <?php endif; ?>
</section>
<?php $panel_bar = ob_get_clean(); ?>

<?php ob_start(); ?>
<section class="agro-panel agro-chart-panel">
    <div class="agro-panel-head">
        <div>
            <span class="agro-panel-head__eyebrow">Pengajuan</span>
            <h4>Status Pengajuan</h4>
        </div>
        <span class="agro-panel-chip"><?php echo $total_surat; ?> surat</span>
    </div>
    <?php if ($has_agro): ?>
    <div class="agro-home-donut">
        <div class="agro-chart-wrap agro-chart-wrap--donut">
            <canvas id="homeAgroChart" aria-label="Grafik status pengajuan"></canvas>
            <div class="agro-donut-center"><strong><?php echo $total_surat; ?></strong><span>surat</span></div>
        </div>
        <ul class="agro-donut-legend">
            <?php foreach ($donut_legend as $lg): ?>
            <li title="<?php echo html_escape($lg['full']); ?>"><i style="background:<?php echo html_escape($lg['color']); ?>"></i><span><?php echo html_escape($lg['label']); ?></span><b><?php echo (int) $lg['count']; ?></b></li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php else: ?>
    <div class="agro-empty agro-empty--compact">
        <span class="agro-empty__icon"><?php echo agro_icon('pieChart', 20); ?></span>
        <strong>Belum ada surat tahun <?php echo (int) $tahun; ?></strong>
    </div>
    <?php endif; ?>
</section>
<?php $panel_donut = ob_get_clean(); ?>

<?php ob_start(); ?>
<section class="agro-panel agro-info-panel">
    <div class="agro-panel-head">
        <div>
            <span class="agro-panel-head__eyebrow">Pantauan</span>
            <h4>Informasi Penting</h4>
        </div>
        <span class="agro-panel-chip">TA <?php echo (int) $tahun; ?></span>
    </div>
    <div class="agro-info-grid">
        <?php foreach ($info_tiles as $t): ?>
        <div class="agro-info-tile agro-info-tile--<?php echo html_escape($t['tone']); ?>">
            <span class="agro-info-tile__icon"><?php echo agro_icon($t['icon'], 17); ?></span>
            <div class="agro-info-tile__text">
                <strong><?php echo html_escape($t['value']); ?></strong>
                <span><?php echo html_escape($t['label']); ?></span>
                <small><?php echo html_escape($t['sub']); ?></small>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</section>
<?php $panel_info = ob_get_clean(); ?>

<?php ob_start(); ?>
<section class="agro-panel agro-quick-panel">
    <div class="agro-panel-head">
        <div>
            <span class="agro-panel-head__eyebrow">Navigasi</span>
            <h4>Akses Cepat</h4>
        </div>
        <span class="agro-panel-chip"><?php echo count($quick_items); ?> menu</span>
    </div>
    <div class="agro-quick-grid">
        <?php foreach ($quick_items as $q): ?>
        <a class="agro-quick-tile agro-quick-tile--<?php echo html_escape($q['tone']); ?>" href="<?php echo html_escape($q['href']); ?>">
            <span class="agro-quick-tile__icon"><?php echo agro_icon($q['icon'], 17); ?></span>
            <span class="agro-quick-tile__label"><?php echo html_escape($q['label']); ?></span>
            <?php echo agro_icon('arrowUpRight', 13, 'agro-quick-tile__arrow'); ?>
        </a>
        <?php endforeach; ?>
    </div>
</section>
<?php $panel_quick = ob_get_clean(); ?>

<?php if ($can_keuangan): ?>
<div class="agro-home-panels">
    <?php echo $panel_bar; ?>
    <?php echo $panel_donut; ?>
</div>
<div class="agro-home-lower">
    <?php echo $panel_info; ?>
    <?php echo $panel_quick; ?>
</div>
<?php else: ?>
<div class="agro-home-panels agro-home-panels--even">
    <?php echo $panel_donut; ?>
    <?php echo $panel_info; ?>
</div>
<div class="agro-quick-wide">
    <?php echo $panel_quick; ?>
</div>
<?php endif; ?>

<?php if ($is_scoped): ?>
<?php $this->load->view('layout/held_kegiatan', ['held_kegiatan' => $held_kegiatan, 'uid_now' => $uid_now]); ?>
<?php endif; ?>

<?php if ($has_agro || $has_bulan): ?>
<script src="<?php echo base_url('assets/vendor/chart.umd.min.js'); ?>"></script>
<script>
(function () {
    if (typeof Chart === 'undefined') return;
    var font = "'Plus Jakarta Sans', 'Segoe UI', sans-serif";
    Chart.defaults.font.family = font;
    Chart.defaults.color = '#756554';

    function shortRp(n) {
        n = Number(n) || 0;
        if (n >= 1e12) return 'Rp ' + (n / 1e12).toFixed(2).replace('.', ',') + ' T';
        if (n >= 1e9) return 'Rp ' + (n / 1e9).toFixed(2).replace('.', ',') + ' M';
        if (n >= 1e6) return 'Rp ' + Math.round(n / 1e6) + ' jt';
        if (n >= 1e3) return 'Rp ' + Math.round(n / 1e3) + ' rb';
        return 'Rp ' + n.toLocaleString('id-ID');
    }

    var donutEl = document.getElementById('homeAgroChart');
    if (donutEl) {
        var donutFull = <?php echo json_encode($donut_full, JSON_UNESCAPED_UNICODE); ?>;
        var donutLabels = <?php echo json_encode($donut_labels, JSON_UNESCAPED_UNICODE); ?>;
        var donutData = <?php echo json_encode($donut_values); ?>;
        var donutColors = <?php echo json_encode($donut_colors); ?>;
        new Chart(donutEl.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: donutLabels,
                datasets: [{
                    data: donutData,
                    backgroundColor: donutColors,
                    borderColor: '#ffffff',
                    borderWidth: 2,
                    hoverOffset: 3
                }]
            },
            options: {
                animation: false,
                responsive: true,
                maintainAspectRatio: false,
                cutout: '68%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            title: function (items) { return donutFull[items[0].dataIndex] || ''; },
                            label: function (ctx) { return ' ' + ctx.parsed + ' surat'; }
                        }
                    }
                }
            }
        });
    }

    var barEl = document.getElementById('homeBulanChart');
    if (barEl) {
        var bulanLabels = <?php echo json_encode($bulan_labels); ?>;
        var bulanData = <?php echo json_encode($bulan_values); ?>;
        new Chart(barEl.getContext('2d'), {
            type: 'bar',
            data: {
                labels: bulanLabels,
                datasets: [{
                    label: 'Realisasi',
                    data: bulanData,
                    backgroundColor: 'rgba(58, 133, 91, 0.82)',
                    hoverBackgroundColor: '#23563b',
                    borderRadius: 7,
                    borderSkipped: false,
                    maxBarThickness: 28
                }]
            },
            options: {
                animation: false,
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (ctx) { return ' Rp ' + Number(ctx.parsed.y || 0).toLocaleString('id-ID'); }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        border: { display: false },
                        ticks: { font: { size: 10, weight: '600' }, color: '#756554' }
                    },
                    y: {
                        beginAtZero: true,
                        grid: { color: 'rgba(232, 223, 211, 0.75)', drawTicks: false },
                        border: { display: false },
                        ticks: { font: { size: 10, weight: '600' }, color: '#978675', padding: 6, callback: function (v) { return shortRp(v); } }
                    }
                }
            }
        });
    }
})();
</script>
<?php endif; ?>
