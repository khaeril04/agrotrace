<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Dashboard_Mod extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    // Statistik Perjalanan Dinas (termasuk yang 'Kedua')
    public function get_perjalanan_dinas($tahun = null)
    {
        if ($tahun === null) {
            $tahun = date('Y');
        }

        $this->db->where("(jenis = 'Dinas' OR jenis = 'Keduanya')");
        $this->db->where('YEAR(tglpengajuan)', $tahun);
        $this->db->where(agro_scope_sql('surat'), null, false);
        return $this->db->count_all_results('surat');
    }

    // Statistik Non Perjalanan Dinas (termasuk yang 'Kedua')
    public function get_non_perjalanan_dinas($tahun = null)
    {
        if ($tahun === null) {
            $tahun = date('Y');
        }

        $this->db->where("(jenis = 'NDinas' OR jenis = 'Keduanya')");
        $this->db->where('YEAR(tglpengajuan)', $tahun);
        $this->db->where(agro_scope_sql('surat'), null, false);
        return $this->db->count_all_results('surat');
    }

    // Pengajuan Berjalan (On Proses)
    public function get_pengajuan_berjalan($tahun = null)
    {
        if ($tahun === null) {
            $tahun = date('Y');
        }

        $this->db->where_in('status', ['Diterima Dikeuangan', 'Diproses Dikeuangan', 'Terbit SPBY', 'Validasi PPK', 'Cetak Kwitansi', 'Proses Pencairan', 'Dana Sudah Ada']);
        $this->db->where('YEAR(tglpengajuan)', $tahun);
        $this->db->where(agro_scope_sql('surat'), null, false);
        return $this->db->count_all_results('surat');
    }

    // Pengajuan Selesai
    public function get_pengajuan_selesai($tahun = null)
    {
        if ($tahun === null) {
            $tahun = date('Y');
        }

        $this->db->where('status', 'Selesai');
        $this->db->where('YEAR(tglpengajuan)', $tahun);
        $this->db->where(agro_scope_sql('surat'), null, false);
        return $this->db->count_all_results('surat');
    }

    // LPJ Terlapor
    public function get_lpj_terlapor($tahun = null)
    {
        if ($tahun === null) {
            $tahun = date('Y');
        }

        $this->db->where('lpj', 'Sudah Terlapor');
        $this->db->where('YEAR(tglpengajuan)', $tahun);
        $this->db->where(agro_scope_sql('surat'), null, false);
        return $this->db->count_all_results('surat');
    }

    // Data untuk grafik bulanan
    public function get_statistik_bulanan($tahun = null)
    {
        if ($tahun === null) {
            $tahun = date('Y');
        }

        // Initialize arrays for all months
        $months = array_fill(1, 12, 0);
        $result = [
            'perjalanan_dinas' => $months,
            'non_perjalanan_dinas' => $months,
            'pengajuan_berjalan' => $months
        ];

        // Get data for Perjalanan Dinas
        $this->db->select('MONTH(tglpengajuan) as bulan, COUNT(*) as total');
        $this->db->from('surat');
        $this->db->where('YEAR(tglpengajuan)', $tahun);
        $this->db->where(agro_scope_sql('surat'), null, false);
        $this->db->where("(jenis = 'Dinas' OR jenis = 'Keduanya')");
        $this->db->group_by('MONTH(tglpengajuan)');
        $query = $this->db->get();

        foreach ($query->result() as $row) {
            $result['perjalanan_dinas'][(int)$row->bulan] = (int)$row->total;
        }

        // Get data for Non Perjalanan Dinas
        $this->db->select('MONTH(tglpengajuan) as bulan, COUNT(*) as total');
        $this->db->from('surat');
        $this->db->where('YEAR(tglpengajuan)', $tahun);
        $this->db->where(agro_scope_sql('surat'), null, false);
        $this->db->where("(jenis = 'NDinas' OR jenis = 'Keduanya')");
        $this->db->group_by('MONTH(tglpengajuan)');
        $query = $this->db->get();

        foreach ($query->result() as $row) {
            $result['non_perjalanan_dinas'][(int)$row->bulan] = (int)$row->total;
        }

        // Get data for Pengajuan Berjalan
        $this->db->select('MONTH(tglpengajuan) as bulan, COUNT(*) as total');
        $this->db->from('surat');
        $this->db->where('YEAR(tglpengajuan)', $tahun);
        $this->db->where(agro_scope_sql('surat'), null, false);
        $this->db->where_in('status', ['Diterima Dikeuangan', 'Diproses Dikeuangan', 'Terbit SPBY', 'Validasi PPK', 'Cetak Kwitansi', 'Proses Pencairan', 'Dana Sudah Ada']);
        $this->db->group_by('MONTH(tglpengajuan)');
        $query = $this->db->get();

        foreach ($query->result() as $row) {
            $result['pengajuan_berjalan'][(int)$row->bulan] = (int)$row->total;
        }

        // Reindex arrays to start from 0 for JavaScript
        $final_result = [
            'perjalanan_dinas' => array_values($result['perjalanan_dinas']),
            'non_perjalanan_dinas' => array_values($result['non_perjalanan_dinas']),
            'pengajuan_berjalan' => array_values($result['pengajuan_berjalan'])
        ];

        return $final_result;
    }

    // Jumlah nama kegiatan unik pada surat tahun berjalan (kegiatan master ada di SIPAGU)
    public function get_total_kegiatan($tahun = null)
    {
        if ($tahun === null) {
            $tahun = date('Y');
        }
        $row = $this->db
            ->select('COUNT(DISTINCT kegiatan) AS total', false)
            ->where('YEAR(tglpengajuan)', $tahun)
            ->where(agro_scope_sql('surat'), null, false)
            ->get('surat')->row();
        return $row ? (int) $row->total : 0;
    }

    // Breakdown persentase kegiatan
    public function get_breakdown_kegiatan($tahun = null)
    {
        if ($tahun === null) {
            $tahun = date('Y');
        }

        $this->db->select('jenis, COUNT(*) as total');
        $this->db->from('surat');
        $this->db->where('YEAR(tglpengajuan)', $tahun);
        $this->db->where(agro_scope_sql('surat'), null, false);
        $this->db->group_by('jenis');
        $query = $this->db->get();
        return $query->result();
    }

    public function get_jenis_detail($tahun = null)
    {
        if ($tahun === null) {
            $tahun = date('Y');
        }

        $this->db->select('jenis, COUNT(*) as total');
        $this->db->from('surat');
        $this->db->where('YEAR(tglpengajuan)', $tahun);
        $this->db->where(agro_scope_sql('surat'), null, false);
        $this->db->group_by('jenis');
        $query = $this->db->get();
        return $query->result();
    }

    // Pengajuan Terbaru
    public function get_pengajuan_terbaru($limit = 5, $tahun = null)
    {
        if ($tahun === null) {
            $tahun = date('Y');
        }

        $this->db->select('s.*');
        $this->db->from('surat s');
        $this->db->where('YEAR(s.tglpengajuan)', $tahun);
        $this->db->where(agro_scope_sql('s'), null, false);
        $this->db->order_by('s.id', 'DESC');
        $this->db->limit($limit);

        $query = $this->db->get();
        return $query->result();
    }

    // Rekap jumlah surat per status (untuk grafik komposisi status di dashboard)
    public function get_status_breakdown($tahun = null)
    {
        if ($tahun === null) {
            $tahun = date('Y');
        }
        $this->db->select('status, COUNT(*) as total');
        $this->db->from('surat');
        $this->db->where('YEAR(tglpengajuan)', $tahun);
        $this->db->where(agro_scope_sql('surat'), null, false);
        $this->db->group_by('status');
        $rows = $this->db->get()->result();

        $order = [
            'Diterima Dikeuangan', 'Diproses Dikeuangan', 'Terbit SPBY', 'Validasi PPK',
            'Cetak Kwitansi', 'Proses Pencairan', 'Dana Sudah Ada', 'Selesai',
        ];
        $map = [];
        foreach ($order as $s) {
            $map[$s] = 0;
        }
        foreach ($rows as $r) {
            $map[$r->status] = (int) $r->total;
        }
        $out = [];
        foreach ($map as $status => $total) {
            $out[] = (object) ['status' => $status, 'total' => $total];
        }
        return $out;
    }

    // Data untuk card breakdown
    public function get_card_breakdown($jenis, $tahun = null)
    {
        if ($tahun === null) {
            $tahun = date('Y');
        }

        if ($jenis == 'perjalanan_dinas') {
            $this->db->where("(jenis = 'Dinas' OR jenis = 'Keduanya')");
        } else if ($jenis == 'non_perjalanan_dinas') {
            $this->db->where("(jenis = 'NDinas' OR jenis = 'Keduanya')");
        }

        $this->db->select('status, COUNT(*) as total');
        $this->db->from('surat');
        $this->db->where('YEAR(tglpengajuan)', $tahun);
        $this->db->where(agro_scope_sql('surat'), null, false);
        $this->db->group_by('status');
        $query = $this->db->get();
        return $query->result();
    }

    // Get semua data untuk dashboard
    public function get_dashboard_data($tahun = null)
    {
        if ($tahun === null) {
            $tahun = date('Y');
        }

        $data = array();
        $data['tahun'] = $tahun;

        // Data statistik utama dengan filter tahun
        $data['perjalanan_dinas'] = $this->get_perjalanan_dinas($tahun);
        $data['non_perjalanan_dinas'] = $this->get_non_perjalanan_dinas($tahun);
        $data['pengajuan_berjalan'] = $this->get_pengajuan_berjalan($tahun);
        $data['pengajuan_selesai'] = $this->get_pengajuan_selesai($tahun);
        $data['lpj_terlapor'] = $this->get_lpj_terlapor($tahun);

        // Total kegiatan dengan filter tahun created_at
        $data['total_kegiatan'] = $this->get_total_kegiatan($tahun);

        // Data untuk grafik dengan filter tahun
        $data['statistik_bulanan'] = $this->get_statistik_bulanan($tahun);

        // Pengajuan terbaru dengan filter tahun
        $data['pengajuan_terbaru'] = $this->get_pengajuan_terbaru(5, $tahun);

        // Data breakdown untuk card dengan filter tahun
        $data['breakdown_perjalanan'] = $this->get_card_breakdown('perjalanan_dinas', $tahun);
        $data['breakdown_non_perjalanan'] = $this->get_card_breakdown('non_perjalanan_dinas', $tahun);

        // Data detail jenis dengan filter tahun
        $jenis_detail = $this->get_jenis_detail($tahun);
        $data['total_dinas'] = 0;
        $data['total_ndinas'] = 0;
        $data['total_kedua'] = 0;

        foreach ($jenis_detail as $item) {
            if ($item->jenis == 'Dinas') $data['total_dinas'] = $item->total;
            if ($item->jenis == 'NDinas') $data['total_ndinas'] = $item->total;
            if ($item->jenis == 'Keduanya') $data['total_kedua'] = $item->total;
        }

        return $data;
    }

    // Daftar tahun dari data surat (tglpengajuan) + tahun berjalan.
    public function get_available_years_from_db()
    {
        $this->db->select('DISTINCT YEAR(tglpengajuan) as tahun', false);
        $this->db->from('surat');
        $this->db->where('YEAR(tglpengajuan) IS NOT NULL');
        $this->db->where(agro_scope_sql('surat'), null, false);
        $this->db->order_by('tahun', 'DESC');
        $years = [];
        foreach ($this->db->get()->result() as $row) {
            $years[] = (int) $row->tahun;
        }
        $current = (int) date('Y');
        if (!in_array($current, $years, true)) {
            $years[] = $current;
        }
        $years = array_values(array_unique($years));
        rsort($years);
        return $years;
    }
}
