<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Beranda aplikasi utama (/agrotrace/) — login utama + ringkasan terpadu
 * Kelola Keuangan (SIPAGU di /agrotrace/sipagu/) dan Kelola Pengajuan
 * (AgroTrace di /agrotrace/pengajuan/...). Tampilan mengikuti peran pengguna.
 */
class Beranda extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        require_once APPPATH . 'libraries/Sipagu_bridge.php';
    }

    public function index()
    {
        $sso = isset($GLOBALS['agro_sso']) ? $GLOBALS['agro_sso'] : null;
        if (!$sso || empty($sso['valid'])) {
            // Belum ada sesi SIPAGU → tampilkan halaman login utama (dengan Periode Anggaran).
            header('Cache-Control: no-store, no-cache, must-revalidate');
            $this->load->view('beranda/login', ['judul' => 'Masuk']);
            return;
        }

        if ($this->input->get('ubah-sandi') === '1') {
            redirect('beranda/ubah_sandi');
        }

        $acc = agro_access();

        $tahun = (int) (isset($sso['tahun_anggaran']) ? $sso['tahun_anggaran'] : 0);
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) ($this->session->userdata('dashboard_tahun') ?: date('Y'));
        }

        /* ---- Ringkasan Kelola Keuangan (hanya Administrator & PUMK) ---- */
        $sipagu = [
            'available' => false, 'message' => '', 'kegiatan' => 0, 'pagu' => 0,
            'realisasi' => 0, 'dicairkan' => 0, 'sisa' => 0, 'pengajuan' => 0,
            'bulanan' => array_fill(1, 12, 0),
        ];
        if ($acc['can_keuangan']) {
            try {
                $pdo = Sipagu_bridge::pdo();
                $scopePumk = !empty($acc['scope_pumk']);
                $uid = (int) $acc['user_id'];
                $kegScopeSql = $scopePumk ? ' AND pumkid = ?' : '';
                $pgScopeSql = $scopePumk ? ' AND k.pumkid = ?' : '';
                $kegParams = $scopePumk ? [$tahun, $uid] : [$tahun];
                $pgParams = $scopePumk ? [$tahun, $uid] : [$tahun];

                $stmt = $pdo->prepare('SELECT COUNT(*) AS jumlah, COALESCE(SUM(pagu), 0) AS pagu FROM kegiatan WHERE tahun = ?' . $kegScopeSql);
                $stmt->execute($kegParams);
                $row = $stmt->fetch() ?: ['jumlah' => 0, 'pagu' => 0];
                $sipagu['kegiatan'] = (int) $row['jumlah'];
                $sipagu['pagu'] = (int) $row['pagu'];

                $stmt = $pdo->prepare("SELECT COUNT(DISTINCT p.id) AS jumlah, COALESCE(SUM(pi.subtotal), 0) AS total
                    FROM pengajuan p
                    JOIN kegiatan k ON k.id = p.kegiatan_id
                    LEFT JOIN pengajuan_item pi ON pi.pengajuan_id = p.id
                    WHERE k.tahun = ? AND p.status IN ('diajukan', 'dicairkan')" . $pgScopeSql);
                $stmt->execute($pgParams);
                $row = $stmt->fetch() ?: ['jumlah' => 0, 'total' => 0];
                $sipagu['pengajuan'] = (int) $row['jumlah'];
                $sipagu['realisasi'] = (int) $row['total'];

                $stmt = $pdo->prepare("SELECT COALESCE(SUM(pi.subtotal), 0)
                    FROM pengajuan p
                    JOIN kegiatan k ON k.id = p.kegiatan_id
                    JOIN pengajuan_item pi ON pi.pengajuan_id = p.id
                    WHERE k.tahun = ? AND p.status = 'dicairkan'" . $pgScopeSql);
                $stmt->execute($pgParams);
                $sipagu['dicairkan'] = (int) $stmt->fetchColumn();
                $sipagu['sisa'] = max(0, $sipagu['pagu'] - $sipagu['realisasi']);

                $stmt = $pdo->prepare("SELECT MONTH(p.tanggal) AS bln, COALESCE(SUM(pi.subtotal), 0) AS total
                    FROM pengajuan p
                    JOIN kegiatan k ON k.id = p.kegiatan_id
                    JOIN pengajuan_item pi ON pi.pengajuan_id = p.id
                    WHERE k.tahun = ? AND p.status IN ('diajukan', 'dicairkan')" . $pgScopeSql . '
                    GROUP BY MONTH(p.tanggal)');
                $stmt->execute($pgParams);
                foreach ($stmt->fetchAll() as $r) {
                    $b = (int) $r['bln'];
                    if ($b >= 1 && $b <= 12) {
                        $sipagu['bulanan'][$b] = (int) $r['total'];
                    }
                }
                $sipagu['available'] = true;
            } catch (Throwable $e) {
                error_log('[Beranda] SIPAGU: ' . $e->getMessage());
                $sipagu['message'] = 'Database SIPAGU belum dapat diakses.';
            }
        }

        /* ---- Ringkasan Kelola Pengajuan (sesuai cakupan peran) ---- */
        $status_order = ['Diterima Dikeuangan', 'Diproses Dikeuangan', 'Terbit SPBY', 'Validasi PPK', 'Cetak Kwitansi', 'Proses Pencairan', 'Dana Sudah Ada', 'Selesai'];
        $agro = ['total' => 0, 'proses' => 0, 'selesai' => 0, 'status' => []];
        $counts = [];
        try {
            $scope = agro_scope_sql('surat');
            $query = $this->db->query(
                "SELECT status, COUNT(*) AS jumlah FROM surat WHERE YEAR(tglpengajuan) = ? AND $scope GROUP BY status",
                [$tahun]
            );
            foreach ($query->result() as $r) {
                $counts[$r->status] = (int) $r->jumlah;
            }
        } catch (Throwable $e) {
            log_message('error', '[Beranda] AgroTrace: ' . $e->getMessage());
        }
        $status_rows = [];
        foreach ($status_order as $st) {
            $c = isset($counts[$st]) ? $counts[$st] : 0;
            $status_rows[$st] = $c;
            $agro['total'] += $c;
            if ($st === 'Selesai') {
                $agro['selesai'] = $c;
            } else {
                $agro['proses'] += $c;
            }
        }
        $agro['status'] = $status_rows;

        // Ringkasan LPJ (sesuai cakupan peran) untuk panel informasi penting.
        $agro['lpj_sudah'] = 0;
        $agro['lpj_belum'] = 0;
        try {
            $scope = agro_scope_sql('surat');
            $lpjRow = $this->db->query(
                "SELECT
                    COALESCE(SUM(CASE WHEN lpj = 'Sudah Terlapor' THEN 1 ELSE 0 END), 0) AS sudah,
                    COALESCE(SUM(CASE WHEN lpj IS NULL OR lpj <> 'Sudah Terlapor' THEN 1 ELSE 0 END), 0) AS belum
                 FROM surat WHERE YEAR(tglpengajuan) = ? AND $scope",
                [$tahun]
            )->row();
            if ($lpjRow) {
                $agro['lpj_sudah'] = (int) $lpjRow->sudah;
                $agro['lpj_belum'] = (int) $lpjRow->belum;
            }
        } catch (Throwable $e) {
            log_message('error', '[Beranda] LPJ: ' . $e->getMessage());
        }

        $this->render('beranda/index', [
            'judul'          => 'Beranda | ',
            'tahun'          => $tahun,
            'sipagu'         => $sipagu,
            'agro'           => $agro,
            'status_order'   => $status_order,
            'nama'           => (string) $sso['nama'],
            'access'         => $acc,
            'akses_ditolak'  => $this->input->get('akses') === 'keuangan',
        ]);
    }

    /** Halaman ubah kata sandi (tersedia untuk semua peran). */
    public function ubah_sandi()
    {
        $sso = isset($GLOBALS['agro_sso']) ? $GLOBALS['agro_sso'] : null;
        if (!$sso || empty($sso['valid'])) {
            header('Cache-Control: no-store, no-cache, must-revalidate');
            $this->load->view('beranda/login', ['judul' => 'Masuk']);
            return;
        }
        $this->render('beranda/change_password', [
            'judul' => 'Ubah Kata Sandi | ',
        ]);
    }
}
