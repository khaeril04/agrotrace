<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Model SKP Fungsional: rekap otomatis SIPAGU/AgroTrace + riwayat laporan.
 */
class Skp_Mod extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    public static function triwulan_romawi($q)
    {
        $map = [1 => 'I', 2 => 'II', 3 => 'III', 4 => 'IV'];
        $q = max(1, min(4, (int) $q));
        return $map[$q];
    }

    public static function jenis_label($jenis)
    {
        $map = ['bulanan' => 'Bulanan', 'triwulan' => 'Triwulan', 'tahunan' => 'Tahunan'];
        return isset($map[$jenis]) ? $map[$jenis] : 'Bulanan';
    }

    /** Label periode: "Bulan Desember 2026" / "Triwulan IV Tahun 2026" / "Tahun 2026". */
    public static function periode_label($jenis, $bulan = 0, $tahun = 2026, $triwulan = 0)
    {
        $tahun = (int) $tahun;
        if ($jenis === 'triwulan') {
            return 'Triwulan ' . self::triwulan_romawi((int) $triwulan) . ' Tahun ' . $tahun;
        }
        if ($jenis === 'tahunan') {
            return 'Tahun ' . $tahun;
        }
        $map = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
        $b = max(1, min(12, (int) $bulan));
        return 'Bulan ' . $map[$b] . ' Tahun ' . $tahun;
    }

    public static function bulan_nama($bulan)
    {
        $map = [1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'];
        $b = (int) $bulan;
        return isset($map[$b]) ? $map[$b] : '';
    }

    /** Status ketersediaan laporan bulanan untuk periode triwulan/tahunan. */
    public function monthly_sources_status($jenis, $bulan, $tahun, $triwulan)
    {
        if (!in_array($jenis, ['triwulan', 'tahunan'], true)) {
            return ['months' => [], 'total' => 0, 'available' => 0, 'missing' => []];
        }
        $months = self::months_for_period($jenis, $bulan, $tahun, $triwulan);
        $found = $this->get_monthly_reports_for_period($tahun, $months);
        $byMonth = [];
        foreach ($found as $fr) {
            $byMonth[(int) $fr['periode_bulan']] = $fr;
        }
        $out = [];
        $missing = [];
        foreach ($months as $m) {
            $ok = isset($byMonth[$m]);
            if (!$ok) {
                $missing[] = self::bulan_nama($m);
            }
            $out[] = [
                'bulan' => (int) $m,
                'label' => self::bulan_nama($m) . ' ' . (int) $tahun,
                'available' => $ok ? 1 : 0,
                'report_id' => $ok ? (int) $byMonth[$m]['id'] : 0,
            ];
        }
        return [
            'months' => $out,
            'total' => count($months),
            'available' => count($months) - count($missing),
            'missing' => $missing,
        ];
    }

    /** Daftar bulan (1–12) yang dicakup suatu jenis/periode laporan. */
    public static function months_for_period($jenis, $bulan = 1, $tahun = 2026, $triwulan = 1)
    {
        if ($jenis === 'triwulan') {
            $q = max(1, min(4, (int) $triwulan));
            $start = ($q - 1) * 3 + 1;
            return [$start, $start + 1, $start + 2];
        }
        if ($jenis === 'tahunan') {
            return range(1, 12);
        }
        return [max(1, min(12, (int) $bulan))];
    }

    /** Laporan bulanan final dalam sistem (1 laporan terbaru per bulan) untuk periode turunan. */
    public function get_monthly_reports_for_period($tahun, array $months)
    {
        $months = array_values(array_filter(array_map('intval', $months), function ($m) {
            return $m >= 1 && $m <= 12;
        }));
        if (!$months) {
            return [];
        }
        $rows = $this->db
            ->select('id, periode_bulan, periode_tahun, tanggal_laporan, layanan_it_json, anggaran_json, hasil_layanan_it, hasil_anggaran, report_data_json, file_name, html_file, format_nama, upload_files_json, created_at')
            ->where('jenis', 'bulanan')
            ->where('periode_tahun', (int) $tahun)
            ->where_in('periode_bulan', $months)
            ->order_by('periode_bulan', 'ASC')
            ->order_by('id', 'DESC')
            ->get('skp_laporan')
            ->result_array();
        $byMonth = [];
        foreach ($rows as $r) {
            $m = (int) $r['periode_bulan'];
            if (!isset($byMonth[$m])) {
                $byMonth[$m] = $r;
            }
        }
        ksort($byMonth);
        return array_values($byMonth);
    }

    /** Rekap kegiatan SIPAGU & AgroTrace untuk periode bulanan/triwulan/tahunan. */
    public function recap_data($jenis = 'bulanan', $bulan = 1, $tahun = 2026, $triwulan = 0)
    {
        $jenis = in_array($jenis, ['bulanan', 'triwulan', 'tahunan'], true) ? $jenis : 'bulanan';
        $bulan = max(1, min(12, (int) $bulan));
        $tahun = (int) $tahun;
        $triwulan = max(1, min(4, (int) $triwulan ?: 1));
        if ($jenis === 'triwulan') {
            $startMonth = ($triwulan - 1) * 3 + 1;
            $endMonth = $startMonth + 2;
        } elseif ($jenis === 'tahunan') {
            $startMonth = 1;
            $endMonth = 12;
        } else {
            $startMonth = $bulan;
            $endMonth = $bulan;
        }
        $startDate = sprintf('%04d-%02d-01', $tahun, $startMonth);
        $endDate = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $tahun, $endMonth)));
        $startDt = $startDate . ' 00:00:00';
        $endDt = $endDate . ' 23:59:59';

        $raw = [
            'sipagu' => [
                'kegiatan' => 0, 'kegiatan_nama' => [],
                'pengajuan' => 0, 'pengajuan_total' => 0, 'pengajuan_status' => [], 'pengajuan_contoh' => [],
                'riwayat' => [],
                'realisasi_fisik' => 0, 'realisasi_total' => 0, 'realisasi_contoh' => [],
            ],
            'agrotrace' => [
                'surat_log' => 0, 'log_total' => 0, 'log_status' => [],
                'surat_masuk' => 0, 'selesai' => 0, 'surat_contoh' => [],
            ],
        ];

        // ---------- SIPAGU ----------
        try {
            $row = $this->db->query(
                'SELECT COUNT(*) AS n FROM kegiatan WHERE (created_at BETWEEN ? AND ?) OR (updated_at BETWEEN ? AND ?)',
                [$startDt, $endDt, $startDt, $endDt]
            )->row();
            $raw['sipagu']['kegiatan'] = $row ? (int) $row->n : 0;
            $rows = $this->db->query(
                'SELECT nama FROM kegiatan WHERE (created_at BETWEEN ? AND ?) OR (updated_at BETWEEN ? AND ?) ORDER BY updated_at DESC LIMIT 5',
                [$startDt, $endDt, $startDt, $endDt]
            )->result_array();
            foreach ($rows as $r) {
                $raw['sipagu']['kegiatan_nama'][] = (string) $r['nama'];
            }
        } catch (Throwable $e) {
            log_message('error', '[Skp_Mod] recap kegiatan: ' . $e->getMessage());
        }

        try {
            $rows = $this->db->query(
                "SELECT p.id, p.nomor_surat, p.tanggal, p.perihal, p.status,
                        COALESCE((SELECT SUM(pi.subtotal) FROM pengajuan_item pi WHERE pi.pengajuan_id = p.id), 0) AS total
                 FROM pengajuan p
                 WHERE p.tanggal BETWEEN ? AND ?
                    OR DATE(p.created_at) BETWEEN ? AND ?
                    OR DATE(p.updated_at) BETWEEN ? AND ?
                 ORDER BY p.updated_at DESC",
                [$startDate, $endDate, $startDate, $endDate, $startDate, $endDate]
            )->result_array();
            $statusCounts = [];
            $total = 0;
            $contoh = [];
            foreach ($rows as $r) {
                $st = (string) $r['status'];
                $statusCounts[$st] = isset($statusCounts[$st]) ? $statusCounts[$st] + 1 : 1;
                $total += (int) $r['total'];
                if (count($contoh) < 5) {
                    $contoh[] = trim((string) $r['nomor_surat']) . ' — ' . trim((string) $r['perihal']) . ' (' . $st . ', Rp ' . number_format((int) $r['total'], 0, ',', '.') . ')';
                }
            }
            $raw['sipagu']['pengajuan'] = count($rows);
            $raw['sipagu']['pengajuan_total'] = $total;
            $raw['sipagu']['pengajuan_status'] = $statusCounts;
            $raw['sipagu']['pengajuan_contoh'] = $contoh;
        } catch (Throwable $e) {
            log_message('error', '[Skp_Mod] recap pengajuan: ' . $e->getMessage());
        }

        try {
            $rows = $this->db->query(
                'SELECT status, COUNT(*) AS n FROM pengajuan_riwayat WHERE waktu BETWEEN ? AND ? GROUP BY status',
                [$startDt, $endDt]
            )->result_array();
            $map = [];
            foreach ($rows as $r) {
                $map[(string) $r['status']] = (int) $r['n'];
            }
            $raw['sipagu']['riwayat'] = $map;
        } catch (Throwable $e) {
            log_message('error', '[Skp_Mod] recap riwayat: ' . $e->getMessage());
        }

        try {
            $rows = $this->db->query(
                'SELECT uraian, jumlah FROM realisasi_fisik WHERE tanggal BETWEEN ? AND ? ORDER BY tanggal DESC, created_at DESC',
                [$startDate, $endDate]
            )->result_array();
            $sum = 0;
            $contoh = [];
            foreach ($rows as $r) {
                $sum += (int) $r['jumlah'];
                if (count($contoh) < 4) {
                    $contoh[] = trim((string) $r['uraian']) . ' (Rp ' . number_format((int) $r['jumlah'], 0, ',', '.') . ')';
                }
            }
            $raw['sipagu']['realisasi_fisik'] = count($rows);
            $raw['sipagu']['realisasi_total'] = $sum;
            $raw['sipagu']['realisasi_contoh'] = $contoh;
        } catch (Throwable $e) {
            log_message('error', '[Skp_Mod] recap realisasi: ' . $e->getMessage());
        }

        // ---------- AgroTrace ----------
        try {
            $row = $this->db->query(
                'SELECT COUNT(DISTINCT idSurat) AS ns, COUNT(*) AS nl FROM logsurat WHERE created_at BETWEEN ? AND ?',
                [$startDt, $endDt]
            )->row();
            $raw['agrotrace']['surat_log'] = $row ? (int) $row->ns : 0;
            $raw['agrotrace']['log_total'] = $row ? (int) $row->nl : 0;
            $rows = $this->db->query(
                'SELECT status, COUNT(*) AS n FROM logsurat WHERE created_at BETWEEN ? AND ? GROUP BY status',
                [$startDt, $endDt]
            )->result_array();
            $map = [];
            foreach ($rows as $r) {
                $map[(string) $r['status']] = (int) $r['n'];
                if ((string) $r['status'] === 'Selesai') {
                    $raw['agrotrace']['selesai'] = (int) $r['n'];
                }
            }
            $raw['agrotrace']['log_status'] = $map;
        } catch (Throwable $e) {
            log_message('error', '[Skp_Mod] recap logsurat: ' . $e->getMessage());
        }

        try {
            $row = $this->db->query(
                'SELECT COUNT(*) AS n FROM surat WHERE tglmasuk BETWEEN ? AND ?',
                [$startDt, $endDt]
            )->row();
            $raw['agrotrace']['surat_masuk'] = $row ? (int) $row->n : 0;
            $rows = $this->db->query(
                'SELECT noSurat, kegiatan, status FROM surat
                 WHERE tglpengajuan BETWEEN ? AND ? OR DATE(tglmasuk) BETWEEN ? AND ?
                 ORDER BY id DESC LIMIT 5',
                [$startDate, $endDate, $startDate, $endDate]
            )->result_array();
            foreach ($rows as $r) {
                $raw['agrotrace']['surat_contoh'][] = trim((string) $r['noSurat']) . ' — ' . trim((string) $r['kegiatan']) . ' (' . trim((string) $r['status']) . ')';
            }
        } catch (Throwable $e) {
            log_message('error', '[Skp_Mod] recap surat: ' . $e->getMessage());
        }

        // ---------- Ringkasan teks ----------
        $s = $raw['sipagu'];
        $a = $raw['agrotrace'];
        $lines = [];

        $line = 'SIPAGU — Kegiatan: ' . $s['kegiatan'] . ' kegiatan diperbarui/ditambahkan';
        if ($s['kegiatan_nama']) {
            $line .= ' (' . implode('; ', array_slice($s['kegiatan_nama'], 0, 3)) . ')';
        }
        $lines[] = $line . '.';

        $pStatus = [];
        foreach (['diajukan', 'dicairkan', 'ditolak'] as $st) {
            if (!empty($s['pengajuan_status'][$st])) {
                $pStatus[] = $st . ' ' . (int) $s['pengajuan_status'][$st];
            }
        }
        $line = 'SIPAGU — Pengajuan: ' . $s['pengajuan'] . ' pengajuan tercatat/diperbarui dengan total nilai Rp ' . number_format((int) $s['pengajuan_total'], 0, ',', '.');
        if ($pStatus) {
            $line .= ' (' . implode(', ', $pStatus) . ')';
        }
        if (!empty($s['riwayat'])) {
            $rw = [];
            foreach ($s['riwayat'] as $st => $n) {
                $rw[] = $st . ' ' . $n;
            }
            $line .= '; perubahan status: ' . implode(', ', $rw);
        }
        if ($s['pengajuan_contoh']) {
            $line .= '. Contoh: ' . implode('; ', array_slice($s['pengajuan_contoh'], 0, 3));
        }
        $lines[] = $line . '.';

        $line = 'SIPAGU — Realisasi fisik: ' . $s['realisasi_fisik'] . ' transaksi dengan total Rp ' . number_format((int) $s['realisasi_total'], 0, ',', '.');
        if ($s['realisasi_contoh']) {
            $line .= ' (' . implode('; ', array_slice($s['realisasi_contoh'], 0, 3)) . ')';
        }
        $lines[] = $line . '.';

        $aStatus = [];
        foreach ($a['log_status'] as $st => $n) {
            $aStatus[] = $st . ' ' . $n;
        }
        $line = 'AgroTrace — Surat: ' . $a['surat_log'] . ' surat diproses melalui ' . $a['log_total'] . ' pembaruan tahap';
        if ($aStatus) {
            $line .= ' (' . implode(', ', $aStatus) . ')';
        }
        $line .= '; ' . $a['surat_masuk'] . ' surat masuk keuangan, ' . $a['selesai'] . ' selesai.';
        if ($a['surat_contoh']) {
            $line .= ' Contoh: ' . implode('; ', array_slice($a['surat_contoh'], 0, 3)) . '.';
        }
        $lines[] = $line;

        $sourceStatus = $this->monthly_sources_status($jenis, $bulan, $tahun, $triwulan);

        return [
            'jenis' => $jenis,
            'bulan' => $jenis === 'bulanan' ? $bulan : 0,
            'triwulan' => $jenis === 'triwulan' ? $triwulan : 0,
            'tahun' => $tahun,
            'periode_label' => self::periode_label($jenis, $bulan, $tahun, $triwulan),
            'start_date' => $startDate,
            'end_date' => $endDate,
            'lines' => $lines,
            'raw' => $raw,
            'sources' => $sourceStatus['months'],
            'source_summary' => [
                'total' => $sourceStatus['total'],
                'available' => $sourceStatus['available'],
                'missing' => $sourceStatus['missing'],
            ],
        ];
    }

    public function get_reports($limit = 25)
    {
        $limit = max(1, (int) $limit);
        return $this->db
            ->select('id, jenis, periode_bulan, periode_triwulan, periode_tahun, tanggal_laporan, upload_nama, upload_target, include_recap, ai_mode, file_name, html_file, format_nama, created_at')
            ->order_by('id', 'DESC')
            ->limit($limit)
            ->get('skp_laporan')
            ->result_array();
    }

    public function get_report($id)
    {
        return $this->db->where('id', (int) $id)->get('skp_laporan')->row_array();
    }

    public function create_report(array $data)
    {
        $this->db->insert('skp_laporan', $data);
        return (int) $this->db->insert_id();
    }

    // ---------------- Draft sementara (autosave) ----------------

    public function get_draft($userId, $jenis, $bulan, $tahun, $triwulan = 0)
    {
        $jenis = in_array($jenis, ['bulanan', 'triwulan', 'tahunan'], true) ? $jenis : 'bulanan';
        $pBulan = $jenis === 'bulanan' ? (int) $bulan : 0;
        $pTri = $jenis === 'triwulan' ? (int) $triwulan : 0;
        $row = $this->db
            ->where('user_id', (int) $userId)
            ->where('jenis', $jenis)
            ->where('periode_bulan', $pBulan)
            ->where('periode_triwulan', $pTri)
            ->where('periode_tahun', (int) $tahun)
            ->get('skp_draft')
            ->row_array();
        return $row ?: null;
    }

    public function save_draft($userId, $jenis, $bulan, $tahun, $triwulan, array $data)
    {
        $userId = (int) $userId;
        $jenis = in_array($jenis, ['bulanan', 'triwulan', 'tahunan'], true) ? $jenis : 'bulanan';
        $pBulan = $jenis === 'bulanan' ? (int) $bulan : 0;
        $pTri = $jenis === 'triwulan' ? (int) $triwulan : 0;
        $tahun = (int) $tahun;
        $existing = $this->get_draft($userId, $jenis, $pBulan, $tahun, $pTri);
        $now = date('Y-m-d H:i:s');
        $payload = [
            'user_id' => $userId,
            'jenis' => $jenis,
            'periode_bulan' => $pBulan,
            'periode_triwulan' => $pTri,
            'periode_tahun' => $tahun,
            'tanggal_laporan' => $data['tanggal_laporan'],
            'include_recap' => !empty($data['include_recap']) ? 1 : 0,
            'upload_target' => $data['upload_target'],
            'layanan_it_json' => $data['layanan_it_json'],
            'anggaran_json' => $data['anggaran_json'],
            'upload_nama' => $data['upload_nama'],
            'upload_file' => $data['upload_file'],
            'upload_text' => $data['upload_text'],
            'upload_files_json' => isset($data['upload_files_json']) ? $data['upload_files_json'] : null,
            'updated_at' => $now,
        ];
        if ($existing) {
            $this->db->where('id', (int) $existing['id'])->update('skp_draft', $payload);
            return (int) $existing['id'];
        }
        $payload['created_at'] = $now;
        $this->db->insert('skp_draft', $payload);
        return (int) $this->db->insert_id();
    }

    public function delete_draft($userId, $jenis, $bulan, $tahun, $triwulan = 0)
    {
        $jenis = in_array($jenis, ['bulanan', 'triwulan', 'tahunan'], true) ? $jenis : 'bulanan';
        $pBulan = $jenis === 'bulanan' ? (int) $bulan : 0;
        $pTri = $jenis === 'triwulan' ? (int) $triwulan : 0;
        $this->db
            ->where('user_id', (int) $userId)
            ->where('jenis', $jenis)
            ->where('periode_bulan', $pBulan)
            ->where('periode_triwulan', $pTri)
            ->where('periode_tahun', (int) $tahun)
            ->delete('skp_draft');
    }

    // ---------------- Format laporan kustom (Upload Format Laporan) ----------------

    public function get_formats($limit = 20)
    {
        return $this->db
            ->select('id, nama, original_name, notes, summary, is_active, created_by, created_at')
            ->order_by('id', 'DESC')
            ->limit(max(1, (int) $limit))
            ->get('skp_format')
            ->result_array();
    }

    public function get_format($id)
    {
        return $this->db->where('id', (int) $id)->get('skp_format')->row_array();
    }

    public function get_active_format()
    {
        $row = $this->db
            ->where('is_active', 1)
            ->order_by('id', 'DESC')
            ->limit(1)
            ->get('skp_format')
            ->row_array();
        return $row ?: null;
    }

    public function save_format(array $data)
    {
        $this->db->insert('skp_format', $data);
        return (int) $this->db->insert_id();
    }

    /** Aktifkan satu format kustom; id 0 = kembali ke format standar. */
    public function activate_format($id = 0)
    {
        $this->db->set('is_active', 0)->update('skp_format');
        $id = (int) $id;
        if ($id > 0) {
            $this->db->where('id', $id)->set('is_active', 1)->update('skp_format');
        }
    }

    public function delete_format($id)
    {
        $this->db->where('id', (int) $id)->delete('skp_format');
    }
}
