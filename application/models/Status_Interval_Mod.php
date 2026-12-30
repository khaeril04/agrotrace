<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Aturan lompat status (update status langsung) & pembuatan waktu log.
 *
 * Ketentuan:
 *  - Diterima Dikeuangan = waktu pertama data diinput.
 *  - Diproses Dikeuangan = bendahara mulai mengerjakan; lompat status boleh dimulai dari tahap ini.
 *  - Diproses -> Terbit SPBY     : interval acak 5–15 menit.
 *  - Terbit SPBY -> Validasi PPK : interval acak 2–8 menit.
 *  - Validasi PPK -> Cetak Kwitansi : interval acak 3–12 menit.
 *  - Proses Pencairan, Dana Sudah Ada & Selesai : tanpa interval (tergantung pencairan bank).
 *
 * Administrator dapat mengisi sendiri tanggal & jam tiap tahap yang dilewati
 * (tanpa timestamp otomatis) melalui parameter manual timestamps.
 */
class Status_Interval_Mod extends CI_Model
{
    public const FLOW = [
        'Diterima Dikeuangan',
        'Diproses Dikeuangan',
        'Terbit SPBY',
        'Validasi PPK',
        'Cetak Kwitansi',
        'Proses Pencairan',
        'Dana Sudah Ada',
        'Selesai',
    ];

    public const SHORT = [
        'Diterima Dikeuangan' => 'Diterima',
        'Diproses Dikeuangan' => 'Diproses',
        'Terbit SPBY' => 'SPBY',
        'Validasi PPK' => 'Validasi',
        'Cetak Kwitansi' => 'Kwitansi',
        'Proses Pencairan' => 'Pencairan',
        'Dana Sudah Ada' => 'Dana Ada',
        'Selesai' => 'Selesai',
    ];

    /** Rentang interval (detik) dari tahap sebelumnya ke tahap kunci ini. */
    public const RANGES = [
        'Diterima Dikeuangan' => [0, 0],
        'Diproses Dikeuangan' => [0, 0],
        'Terbit SPBY' => [300, 900],        // 5–15 menit dari Diproses Dikeuangan
        'Validasi PPK' => [120, 480],       // 2–8 menit dari Terbit SPBY
        'Cetak Kwitansi' => [180, 720],     // 3–12 menit dari Validasi PPK
        'Proses Pencairan' => [0, 0],       // tanpa interval (bank)
        'Dana Sudah Ada' => [0, 0],         // tanpa interval (dana siap diambil)
        'Selesai' => [0, 0],                // tanpa interval (bank)
    ];

    /** Indeks tahap Diproses Dikeuangan: lompat status boleh dimulai dari sini. */
    public const JUMP_START_INDEX = 1;

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    public static function short_label($status)
    {
        return isset(self::SHORT[$status]) ? self::SHORT[$status] : (string) $status;
    }

    /** Waktu status terakhir dicatat: log terakhir surat (fallback tglmasuk / tglpengajuan). */
    public function last_status_time($surat)
    {
        $ts = 0;
        try {
            $log = $this->db
                ->select('created_at')
                ->where('idSurat', (int) $surat->id)
                ->order_by('idLog', 'DESC')
                ->limit(1)
                ->get('logsurat')->row();
            if ($log && !empty($log->created_at)) {
                $ts = strtotime((string) $log->created_at);
            }
        } catch (Throwable $e) {
            log_message('error', '[Status_Interval_Mod] last_status_time: ' . $e->getMessage());
        }
        if (!$ts) {
            $base = !empty($surat->tglmasuk) ? $surat->tglmasuk : (!empty($surat->tglpengajuan) ? $surat->tglpengajuan : '');
            $ts = $base ? strtotime((string) $base) : time();
        }
        return $ts ?: time();
    }

    /**
     * Informasi kelayakan status tujuan untuk modal Update Status.
     * - Tahap berikutnya (1 langkah) selalu boleh (alur biasa).
     * - Lompatan (>= 2 langkah) hanya boleh mulai dari Diproses Dikeuangan dan
     *   jika elapsed >= total interval MINIMUM tahap yang dilewati s.d. tujuan.
     * - Administrator: lompatan tidak dibatasi interval karena tanggal & jam
     *   tiap tahap dapat diisi manual (can_edit_timestamps).
     */
    public function direct_status_info($surat, $now = null, $isAdmin = false)
    {
        $flow = self::FLOW;
        $current = (string) $surat->status;
        $idx = array_search($current, $flow, true);
        if ($idx === false) {
            $idx = 0;
        }
        $lastTs = $this->last_status_time($surat);
        $nowTs = $now !== null ? (int) $now : time();
        $elapsed = max(0, $nowTs - $lastTs);
        $jumpAllowed = ($idx >= self::JUMP_START_INDEX);

        $targets = [];
        $minCumulative = 0;
        $count = count($flow);
        for ($i = $idx + 1; $i < $count; $i++) {
            $status = $flow[$i];
            $range = isset(self::RANGES[$status]) ? self::RANGES[$status] : [0, 0];
            $min = (int) $range[0];
            $max = (int) $range[1];
            $minCumulative += ($max > 0 ? $min : 0);
            $isNext = ($i === $idx + 1);
            $required = $isNext ? 0 : $minCumulative;
            $eligible = $isNext || ($jumpAllowed && ($isAdmin || $elapsed >= $required));
            $targets[] = [
                'status' => $status,
                'label' => self::short_label($status),
                'is_next' => $isNext,
                'direct' => !$isNext,
                'min_detik' => $min,
                'max_detik' => $max,
                'required_detik' => $required,
                'eligible' => $eligible,
                'remaining_detik' => $isNext ? 0 : max(0, $required - $elapsed),
                'jump_allowed' => $jumpAllowed,
            ];
        }

        return [
            'surat_id' => (int) $surat->id,
            'current_status' => $current,
            'current_index' => $idx,
            'last_update_at' => date('Y-m-d H:i:s', $lastTs),
            'elapsed_detik' => $elapsed,
            'server_time' => date('Y-m-d H:i:s', $nowTs),
            'jump_start_index' => self::JUMP_START_INDEX,
            'jump_allowed' => $jumpAllowed,
            'can_edit_timestamps' => (bool) $isAdmin,
            'targets' => $targets,
        ];
    }

    /**
     * Parse string tanggal/jam (format input datetime-local atau MySQL).
     * @return int|null timestamp
     */
    private function parse_manual_time($raw)
    {
        $raw = trim((string) $raw);
        if ($raw === '') {
            return null;
        }
        $raw = str_replace('T', ' ', $raw);
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $raw)) {
            $raw .= ':00';
        }
        $formats = ['Y-m-d H:i:s', 'Y-m-d H:i'];
        foreach ($formats as $fmt) {
            $dt = DateTime::createFromFormat($fmt, $raw);
            if ($dt && $dt->format($fmt) === $raw) {
                return $dt->getTimestamp();
            }
        }
        return null;
    }

    /**
     * Rencanakan lompatan status + waktu log tiap tahap yang dilewati.
     *
     * - Administrator ($isAdmin=true): wajib $manualTimestamps[status] = 'Y-m-d\TH:i[:s]'
     *   (tanpa timestamp otomatis). Waktu harus valid, tidak lebih awal dari log
     *   terakhir, dan berurutan antar tahap.
     * - Non-admin: interval acak per tahap; tahap tanpa interval memakai waktu sekarang.
     *
     * @return array{ok:bool,message?:string,logs?:array<int,array{status:string,created_at:string}>,remaining_detik?:int,required_detik?:int,elapsed_detik?:int}
     */
    public function plan_jump($surat, $target_status, $now = null, $manualTimestamps = null, $isAdmin = false)
    {
        $flow = self::FLOW;
        $current = (string) $surat->status;
        $target_status = (string) $target_status;
        $ci = array_search($current, $flow, true);
        $ti = array_search($target_status, $flow, true);

        if ($ci === false) {
            return ['ok' => false, 'message' => 'Status surat saat ini tidak dikenal.'];
        }
        if ($ti === false) {
            return ['ok' => false, 'message' => 'Status tujuan tidak dikenal.'];
        }
        if ($current === 'Selesai') {
            return ['ok' => false, 'message' => 'Surat sudah selesai dan tidak dapat diubah lagi.'];
        }
        if ($ti <= $ci) {
            return ['ok' => false, 'message' => 'Status tujuan harus lebih maju dari status saat ini.'];
        }
        if ($ci < self::JUMP_START_INDEX) {
            return ['ok' => false, 'message' => 'Lompat status dapat dilakukan mulai dari tahap Diproses Keuangan.'];
        }

        $stages = [];
        for ($i = $ci + 1; $i <= $ti; $i++) {
            $stages[] = $flow[$i];
        }
        $lastTs = $this->last_status_time($surat);
        $nowTs = $now !== null ? (int) $now : time();
        $elapsed = max(0, $nowTs - $lastTs);

        // ---- Jalur Administrator: waktu manual tanpa timestamp otomatis ----
        if ($isAdmin) {
            if (!is_array($manualTimestamps)) {
                return ['ok' => false, 'message' => 'Waktu tiap tahap wajib diisi Administrator.'];
            }
            $logs = [];
            $prevTs = $lastTs;
            $prevStage = $current;
            foreach ($stages as $st) {
                if (!array_key_exists($st, $manualTimestamps)) {
                    return ['ok' => false, 'message' => 'Waktu untuk tahap ' . self::short_label($st) . ' wajib diisi.'];
                }
                $ts = $this->parse_manual_time($manualTimestamps[$st]);
                if ($ts === null) {
                    return ['ok' => false, 'message' => 'Format tanggal/jam tahap ' . self::short_label($st) . ' tidak valid.'];
                }
                if ($ts < $prevTs) {
                    return ['ok' => false, 'message' => 'Waktu tahap ' . self::short_label($st) . ' tidak boleh lebih awal dari tahap ' . self::short_label($prevStage) . ' (' . date('d/m/Y H:i:s', $prevTs) . ').'];
                }
                $logs[] = [
                    'status' => $st,
                    'created_at' => date('Y-m-d H:i:s', $ts),
                ];
                $prevTs = $ts;
                $prevStage = $st;
            }
            return [
                'ok' => true,
                'direct' => true,
                'manual' => true,
                'required_detik' => 0,
                'elapsed_detik' => (int) $elapsed,
                'logs' => $logs,
            ];
        }

        // ---- Jalur non-admin: syarat interval + waktu sintetis acak ----
        $info = $this->direct_status_info($surat, $nowTs, false);
        $target = null;
        foreach ($info['targets'] as $t) {
            if ($t['status'] === $target_status) {
                $target = $t;
                break;
            }
        }
        if (!$target) {
            return ['ok' => false, 'message' => 'Tahap tujuan tidak tersedia.'];
        }
        if (empty($target['eligible'])) {
            return [
                'ok' => false,
                'message' => 'Interval waktu untuk tahap ' . self::short_label($target_status)
                    . ' belum terpenuhi. Sisa waktu ' . self::format_duration($target['remaining_detik']) . ' lagi.',
                'remaining_detik' => (int) $target['remaining_detik'],
                'required_detik' => (int) $target['required_detik'],
                'elapsed_detik' => (int) $info['elapsed_detik'],
            ];
        }

        // Sisa total minimum untuk tahap-tahap berinterval yang belum diproses.
        $minRemaining = 0;
        foreach ($stages as $st) {
            $r = isset(self::RANGES[$st]) ? self::RANGES[$st] : [0, 0];
            if ($r[1] > 0) {
                $minRemaining += (int) $r[0];
            }
        }

        $budget = $elapsed;
        $cursor = $lastTs;
        $logs = [];
        foreach ($stages as $st) {
            $range = isset(self::RANGES[$st]) ? self::RANGES[$st] : [0, 0];
            $min = (int) $range[0];
            $max = (int) $range[1];
            if ($max > 0) {
                $minRemaining -= $min;
                $maxAllowed = min($max, $budget - $minRemaining);
                if ($maxAllowed < $min) {
                    $maxAllowed = $min;
                }
                $loMin = (int) ceil($min / 60);
                $hiMin = (int) floor($maxAllowed / 60);
                if ($hiMin >= $loMin) {
                    $dur = random_int($loMin, $hiMin) * 60;
                } else {
                    $dur = $min;
                }
                if ($dur > $maxAllowed) {
                    $dur = $min;
                }
                $budget -= $dur;
                $cursor += $dur;
                $ts = min($cursor, $nowTs);
            } else {
                // Tanpa interval (Proses Pencairan / Dana Sudah Ada / Selesai): waktu saat lompat dilakukan.
                $ts = $nowTs;
            }
            $logs[] = [
                'status' => $st,
                'created_at' => date('Y-m-d H:i:s', $ts),
            ];
        }

        return [
            'ok' => true,
            'direct' => true,
            'manual' => false,
            'required_detik' => (int) $target['required_detik'],
            'elapsed_detik' => (int) $info['elapsed_detik'],
            'logs' => $logs,
        ];
    }

    /** Format durasi detik ke teks Indonesia singkat (mis. "2 jam 30 menit"). */
    public static function format_duration($seconds)
    {
        $sec = max(0, (int) $seconds);
        if ($sec < 60) {
            return $sec . ' detik';
        }
        $parts = [];
        $days = intdiv($sec, 86400);
        $sec %= 86400;
        $hours = intdiv($sec, 3600);
        $sec %= 3600;
        $minutes = intdiv($sec, 60);
        if ($days > 0) {
            $parts[] = $days . ' hari';
        }
        if ($hours > 0) {
            $parts[] = $hours . ' jam';
        }
        if ($minutes > 0) {
            $parts[] = $minutes . ' menit';
        }
        return $parts ? implode(' ', $parts) : '0 menit';
    }
}
