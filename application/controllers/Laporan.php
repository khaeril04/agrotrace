<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Laporan Pengajuan (harian, bulanan, tahunan) + cetak PDF.
 * Fitur lama yang rusak (triwulan, per_user, preview, AJAX parsial) dihapus
 * karena view-nya tidak ada; fokus pada tiga laporan yang berfungsi.
 */
class Laporan extends MY_Controller
{
    private $acc = [];

    public function __construct()
    {
        parent::__construct();
        $this->load->helper('app');
        agro_require_laporan();
        $this->acc = agro_access();
        $this->load->model('Laporan_Mod');
        require_once APPPATH . 'third_party/dompdf/autoload.inc.php';
    }

    public function index()
    {
        redirect('laporan/bulanan');
    }

    public function harian()
    {
        $tanggal = $this->input->get('tanggal') ?: date('Y-m-d');
        if (!strtotime($tanggal)) {
            $tanggal = date('Y-m-d');
        }
        $filter_jenis = $this->input->get('jenis');
        $filter_status = $this->input->get('status');
        $filter_pj = $this->input->get('pj');
        $filter_pumk = $this->input->get('pumk');
        if (!empty($this->acc['is_scoped'])) {
            // PUMK/PJ: filter PJ/PUMK tidak dipakai; data dibatasi agro_scope_sql di model.
            $filter_pj = null;
            $filter_pumk = null;
        }

        if ($this->input->get('cetak')) {
            $this->cetak_laporan_harian($tanggal, $filter_jenis, $filter_status, $filter_pj, $filter_pumk);
            return;
        }

        $page = max(1, (int) ($this->input->get('page') ?: 1));
        $per_page = max(5, (int) ($this->input->get('per_page') ?: 10));
        $offset = ($page - 1) * $per_page;
        $total_rows = $this->Laporan_Mod->count_laporan_harian($tanggal, $filter_jenis, $filter_status, $filter_pj, $filter_pumk);

        $data = [
            'judul' => 'Laporan Harian | ',
            'jenis_laporan' => 'harian',
            'tanggal' => $tanggal,
            'filter_jenis' => $filter_jenis,
            'filter_status' => $filter_status,
            'filter_pj' => $filter_pj,
            'filter_pumk' => $filter_pumk,
            'surat_data' => $this->Laporan_Mod->get_laporan_harian($tanggal, $filter_jenis, $filter_status, $filter_pj, $filter_pumk, $offset, $per_page),
            'nama_bulan' => $this->Laporan_Mod->get_nama_bulan(date('m', strtotime($tanggal))),
            'nama_hari' => $this->Laporan_Mod->get_nama_hari(date('N', strtotime($tanggal))),
            'users_pj' => !empty($this->acc['is_scoped']) ? [] : $this->Laporan_Mod->get_users_by_role('penanggung_jawab'),
            'users_pumk' => !empty($this->acc['is_scoped']) ? [] : $this->Laporan_Mod->get_users_by_role('pumk'),
            'is_scoped' => !empty($this->acc['is_scoped']),
            'held_count' => count(isset($this->acc['held_kegiatan']) ? $this->acc['held_kegiatan'] : []),
            'total_rows' => $total_rows,
            'per_page' => $per_page,
            'current_page' => $page,
            'total_pages' => (int) ceil($total_rows / $per_page),
            'start' => $total_rows ? $offset + 1 : 0,
            'end' => min($offset + $per_page, $total_rows),
            'tahun' => date('Y', strtotime($tanggal)),
        ];
        $this->render('laporan/template_laporan_bulanan', $data);
    }

    public function bulanan()
    {
        $bulan = $this->input->get('bulan') ?: date('m');
        $tahun = $this->input->get('tahun') ?: date('Y');
        $bulan = str_pad((string) max(1, min(12, (int) $bulan)), 2, '0', STR_PAD_LEFT);
        $filter_jenis = $this->input->get('jenis');
        $filter_status = $this->input->get('status');
        $filter_pj = $this->input->get('pj');
        $filter_pumk = $this->input->get('pumk');
        if (!empty($this->acc['is_scoped'])) {
            // PUMK/PJ: filter PJ/PUMK tidak dipakai; data dibatasi agro_scope_sql di model.
            $filter_pj = null;
            $filter_pumk = null;
        }

        if ($this->input->get('cetak')) {
            $this->cetak_laporan_bulanan($bulan, $tahun, $filter_jenis, $filter_status, $filter_pj, $filter_pumk);
            return;
        }

        $page = max(1, (int) ($this->input->get('page') ?: 1));
        $per_page = max(5, (int) ($this->input->get('per_page') ?: 10));
        $offset = ($page - 1) * $per_page;
        $total_rows = $this->Laporan_Mod->count_laporan_bulanan($bulan, $tahun, $filter_jenis, $filter_status, $filter_pj, $filter_pumk);

        $data = [
            'judul' => 'Laporan Bulanan | ',
            'jenis_laporan' => 'bulanan',
            'bulan' => $bulan,
            'tahun' => $tahun,
            'filter_jenis' => $filter_jenis,
            'filter_status' => $filter_status,
            'filter_pj' => $filter_pj,
            'filter_pumk' => $filter_pumk,
            'surat_data' => $this->Laporan_Mod->get_laporan_bulanan($bulan, $tahun, $filter_jenis, $filter_status, $filter_pj, $filter_pumk, $offset, $per_page),
            'nama_bulan' => $this->Laporan_Mod->get_nama_bulan($bulan),
            'users_pj' => !empty($this->acc['is_scoped']) ? [] : $this->Laporan_Mod->get_users_by_role('penanggung_jawab'),
            'users_pumk' => !empty($this->acc['is_scoped']) ? [] : $this->Laporan_Mod->get_users_by_role('pumk'),
            'is_scoped' => !empty($this->acc['is_scoped']),
            'held_count' => count(isset($this->acc['held_kegiatan']) ? $this->acc['held_kegiatan'] : []),
            'total_rows' => $total_rows,
            'per_page' => $per_page,
            'current_page' => $page,
            'total_pages' => (int) ceil($total_rows / $per_page),
            'start' => $total_rows ? $offset + 1 : 0,
            'end' => min($offset + $per_page, $total_rows),
        ];
        $this->render('laporan/template_laporan_bulanan', $data);
    }

    public function tahunan()
    {
        $tahun = $this->input->get('tahun') ?: date('Y');
        $filter_jenis = $this->input->get('jenis');
        $filter_status = $this->input->get('status');
        $filter_pj = $this->input->get('pj');
        $filter_pumk = $this->input->get('pumk');
        if (!empty($this->acc['is_scoped'])) {
            // PUMK/PJ: filter PJ/PUMK tidak dipakai; data dibatasi agro_scope_sql di model.
            $filter_pj = null;
            $filter_pumk = null;
        }

        if ($this->input->get('cetak')) {
            $this->cetak_laporan_tahunan($tahun, $filter_jenis, $filter_status, $filter_pj, $filter_pumk);
            return;
        }

        $page = max(1, (int) ($this->input->get('page') ?: 1));
        $per_page = max(5, (int) ($this->input->get('per_page') ?: 10));
        $offset = ($page - 1) * $per_page;
        $total_rows = $this->Laporan_Mod->count_laporan_tahunan($tahun, $filter_jenis, $filter_status, $filter_pj, $filter_pumk);

        $data = [
            'judul' => 'Laporan Tahunan | ',
            'jenis_laporan' => 'tahunan',
            'tahun' => $tahun,
            'bulan' => null,
            'filter_jenis' => $filter_jenis,
            'filter_status' => $filter_status,
            'filter_pj' => $filter_pj,
            'filter_pumk' => $filter_pumk,
            'surat_data' => $this->Laporan_Mod->get_laporan_tahunan($tahun, $filter_jenis, $filter_status, $filter_pj, $filter_pumk, $offset, $per_page),
            'nama_bulan' => '',
            'users_pj' => !empty($this->acc['is_scoped']) ? [] : $this->Laporan_Mod->get_users_by_role('penanggung_jawab'),
            'users_pumk' => !empty($this->acc['is_scoped']) ? [] : $this->Laporan_Mod->get_users_by_role('pumk'),
            'is_scoped' => !empty($this->acc['is_scoped']),
            'held_count' => count(isset($this->acc['held_kegiatan']) ? $this->acc['held_kegiatan'] : []),
            'total_rows' => $total_rows,
            'per_page' => $per_page,
            'current_page' => $page,
            'total_pages' => (int) ceil($total_rows / $per_page),
            'start' => $total_rows ? $offset + 1 : 0,
            'end' => min($offset + $per_page, $total_rows),
        ];
        $this->render('laporan/template_laporan_bulanan', $data);
    }

    /** Penandatangan laporan: akun Bendahara Pengeluaran (khususnya user `bendahara` — Non Botutihe, SP). */
    private function penandatangan()
    {
        static $signer = null;
        if ($signer !== null) {
            return $signer;
        }
        $signer = ['nama' => 'Non Botutihe, SP', 'ttd_scan' => ''];
        try {
            $row = $this->db->query(
                "SELECT u.nama, u.ttd_scan
                 FROM `user` u
                 INNER JOIN user_roles ur ON ur.user_id = u.id
                 WHERE ur.role = 'bendahara' AND u.is_active = 1
                 ORDER BY (u.username = 'bendahara') DESC, (u.nama LIKE 'Non Botutihe%') DESC, u.id ASC
                 LIMIT 1"
            )->row_array();
            if ($row) {
                $nama = trim((string) ($row['nama'] ?? ''));
                $signer = [
                    'nama' => $nama !== '' ? $nama : 'Non Botutihe, SP',
                    'ttd_scan' => (string) ($row['ttd_scan'] ?? ''),
                ];
            }
        } catch (Throwable $e) {
            log_message('error', '[Laporan] penandatangan: ' . $e->getMessage());
        }
        return $signer;
    }

    /** Label cakupan data untuk PDF (hanya PUMK/PJ). */
    private function scope_filter_label()
    {
        if (empty($this->acc['is_scoped'])) {
            return '';
        }
        $n = count(isset($this->acc['held_kegiatan']) ? $this->acc['held_kegiatan'] : []);
        return 'Cakupan: kegiatan yang dipegang (' . $n . ')';
    }

    private function stream_pdf($html, $filename, $orientation = 'landscape')
    {
        $options = new Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Arial');
        $dompdf = new Dompdf\Dompdf($options);
        $dompdf->setPaper('A4', $orientation);
        $dompdf->loadHtml($html);
        $dompdf->render();
        $dompdf->stream($filename, ['Attachment' => false]);
    }

    private function cetak_laporan_harian($tanggal, $jenis = null, $status = null, $pj = null, $pumk = null)
    {
        $signer = $this->penandatangan();
        $data = [
            'surat_data' => $this->Laporan_Mod->get_laporan_harian_all($tanggal, $jenis, $status, $pj, $pumk),
            'title' => 'LAPORAN HARIAN',
            'jenis_laporan' => 'harian',
            'tanggal' => $tanggal,
            'tahun' => date('Y', strtotime($tanggal)),
            'periode' => tanggal_id($tanggal, false),
            'tanggal_cetak' => tanggal_id(date('Y-m-d H:i:s'), true),
            'filter_jenis' => $jenis,
            'filter_status' => $status,
            'filter_scope_nama' => $this->scope_filter_label(),
            'ttd_scan' => $signer['ttd_scan'],
            'dicetak_oleh' => $signer['nama'],
        ];
        if ($pj) {
            $u = $this->Laporan_Mod->get_user_by_id($pj);
            $data['filter_pj_nama'] = $u['nama'] ?? 'Tidak Diketahui';
        }
        if ($pumk) {
            $u = $this->Laporan_Mod->get_user_by_id($pumk);
            $data['filter_pumk_nama'] = $u['nama'] ?? 'Tidak Diketahui';
        }
        $data['jumlah_data'] = count($data['surat_data']);
        $html = $this->load->view('laporan/template_cetak_bulanan', $data, TRUE);
        $this->stream_pdf($html, 'Laporan_Harian_' . date('Y-m-d', strtotime($tanggal)) . '.pdf');
    }

    private function cetak_laporan_bulanan($bulan, $tahun, $jenis = null, $status = null, $pj = null, $pumk = null)
    {
        $signer = $this->penandatangan();
        $data = [
            'surat_data' => $this->Laporan_Mod->get_laporan_bulanan_all($bulan, $tahun, $jenis, $status, $pj, $pumk),
            'title' => 'LAPORAN BULANAN',
            'jenis_laporan' => 'bulanan',
            'nama_bulan' => $this->Laporan_Mod->get_nama_bulan($bulan),
            'tahun' => $tahun,
            'tanggal_cetak' => tanggal_id(date('Y-m-d H:i:s'), true),
            'filter_jenis' => $jenis,
            'filter_status' => $status,
            'filter_scope_nama' => $this->scope_filter_label(),
            'ttd_scan' => $signer['ttd_scan'],
            'dicetak_oleh' => $signer['nama'],
        ];
        $data['periode'] = $data['nama_bulan'] . ' ' . $tahun;
        $data['jumlah_data'] = count($data['surat_data']);
        if ($pj) {
            $u = $this->Laporan_Mod->get_user_by_id($pj);
            $data['filter_pj_nama'] = $u['nama'] ?? 'Tidak Diketahui';
        }
        if ($pumk) {
            $u = $this->Laporan_Mod->get_user_by_id($pumk);
            $data['filter_pumk_nama'] = $u['nama'] ?? 'Tidak Diketahui';
        }
        $html = $this->load->view('laporan/template_cetak_bulanan', $data, TRUE);
        $this->stream_pdf($html, 'Laporan_Bulanan_' . $data['nama_bulan'] . '_' . $tahun . '.pdf');
    }

    private function cetak_laporan_tahunan($tahun, $jenis = null, $status = null, $pj = null, $pumk = null)
    {
        $signer = $this->penandatangan();
        $data = [
            'surat_data' => $this->Laporan_Mod->get_laporan_tahunan_all($tahun, $jenis, $status, $pj, $pumk),
            'title' => 'LAPORAN TAHUNAN',
            'jenis_laporan' => 'tahunan',
            'tahun' => $tahun,
            'periode' => 'Tahun ' . $tahun,
            'tanggal_cetak' => tanggal_id(date('Y-m-d H:i:s'), true),
            'filter_jenis' => $jenis,
            'filter_status' => $status,
            'filter_scope_nama' => $this->scope_filter_label(),
            'bulan' => null,
            'nama_bulan' => '',
            'ttd_scan' => $signer['ttd_scan'],
            'dicetak_oleh' => $signer['nama'],
        ];
        $data['jumlah_data'] = count($data['surat_data']);
        if ($pj) {
            $u = $this->Laporan_Mod->get_user_by_id($pj);
            $data['filter_pj_nama'] = $u['nama'] ?? 'Tidak Diketahui';
        }
        if ($pumk) {
            $u = $this->Laporan_Mod->get_user_by_id($pumk);
            $data['filter_pumk_nama'] = $u['nama'] ?? 'Tidak Diketahui';
        }
        $html = $this->load->view('laporan/template_cetak_bulanan', $data, TRUE);
        $this->stream_pdf($html, 'Laporan_Tahunan_' . $tahun . '.pdf');
    }
}
