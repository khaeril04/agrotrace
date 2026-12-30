<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Laporan_Mod extends CI_Model
{

    // Get semua data dengan join user berdasarkan ID
    public function get_data_laporan($start_date = null, $end_date = null)
    {
        $this->db->select('
            surat.*,
            user_pj.id as pj_id,
            user_pj.username as username_pj,
            user_pj.nama as nama_pj,
            user_pj.idRole as role_pj,
            user_pumk.id as pumk_id,
            user_pumk.username as username_pumk,
            user_pumk.nama as nama_pumk,
            user_pumk.idRole as role_pumk
        ');
        $this->db->from('surat');
        $this->db->join('user as user_pj', 'surat.pjid = user_pj.id', 'left');
        $this->db->join('user as user_pumk', 'surat.pumkid = user_pumk.id', 'left');

        if ($start_date && $end_date) {
            $this->db->where('surat.tglpengajuan >=', $start_date);
            $this->db->where('surat.tglpengajuan <=', $end_date);
        }

        $this->db->order_by('surat.tglpengajuan', 'ASC');
        $this->db->order_by('surat.noSurat', 'ASC');

        return $this->db->get()->result_array();
    }
    // Get nama hari Indonesia
    public function get_nama_hari($hari)
    {
        $hari_array = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu'
        ];

        return isset($hari_array[$hari]) ? $hari_array[$hari] : $hari;
    }
    // Pastikan di model Laporan_Mod.php methodnya seperti ini:

    // Method untuk laporan harian dengan filter
    public function get_laporan_harian($tanggal, $jenis = null, $status = null, $pj = null, $pumk = null, $offset = 0, $limit = 10)
    {
        $this->db->select('s.*, user_pj.nama as nama_pj, user_pumk.nama as nama_pumk');
        $this->db->from('surat s');
        $this->apply_scope();
        $this->db->join('user as user_pj', 's.pjid = user_pj.id', 'left');
        $this->db->join('user as user_pumk', 's.pumkid = user_pumk.id', 'left');
        $this->db->where('DATE(s.tglmasuk)', $tanggal); // PERBAIKAN: gunakan tglmasuk

        if ($jenis && $jenis != '') {
            $this->db->where('s.jenis', $jenis);
        }

        if ($status && $status != '') {
            $this->db->where('s.status', $status);
        }

        if ($pj && $pj != '') {
            $this->db->where('s.pjid', $pj);
        }

        if ($pumk && $pumk != '') {
            $this->db->where('s.pumkid', $pumk);
        }

        $this->db->order_by('s.tglmasuk', 'DESC');

        if ($limit > 0) {
            $this->db->limit($limit, $offset);
        }

        return $this->db->get()->result_array();
    }

    // Method untuk count laporan harian
    public function count_laporan_harian($tanggal, $jenis = null, $status = null, $pj = null, $pumk = null)
    {
        $this->db->from('surat s');
        $this->apply_scope();
        $this->db->where('DATE(s.tglmasuk)', $tanggal);

        if ($jenis && $jenis != '') {
            $this->db->where('s.jenis', $jenis);
        }

        if ($status && $status != '') {
            $this->db->where('s.status', $status);
        }

        if ($pj && $pj != '') {
            $this->db->where('s.pjid', $pj);
        }

        if ($pumk && $pumk != '') {
            $this->db->where('s.pumkid', $pumk);
        }

        return $this->db->count_all_results();
    }

    // Method untuk laporan bulanan dengan filter
    public function get_laporan_bulanan($bulan, $tahun, $jenis = null, $status = null, $pj = null, $pumk = null, $offset = 0, $limit = 10)
    {
        $this->db->select('s.*, user_pj.nama as nama_pj, user_pumk.nama as nama_pumk');
        $this->db->from('surat s');
        $this->apply_scope();
        $this->db->join('user as user_pj', 's.pjid = user_pj.id', 'left');
        $this->db->join('user as user_pumk', 's.pumkid = user_pumk.id', 'left');
        $this->db->where('MONTH(s.tglmasuk)', $bulan); // PERBAIKAN: gunakan tglmasuk
        $this->db->where('YEAR(s.tglmasuk)', $tahun); // PERBAIKAN: gunakan tglmasuk

        if ($jenis && $jenis != '') {
            $this->db->where('s.jenis', $jenis);
        }

        if ($status && $status != '') {
            $this->db->where('s.status', $status);
        }

        if ($pj && $pj != '') {
            $this->db->where('s.pjid', $pj);
        }

        if ($pumk && $pumk != '') {
            $this->db->where('s.pumkid', $pumk);
        }

        $this->db->order_by('s.tglmasuk', 'DESC');

        if ($limit > 0) {
            $this->db->limit($limit, $offset);
        }

        return $this->db->get()->result_array();
    }

    // Method untuk count laporan bulanan
    public function count_laporan_bulanan($bulan, $tahun, $jenis = null, $status = null, $pj = null, $pumk = null)
    {
        $this->db->from('surat s');
        $this->apply_scope();
        $this->db->where('MONTH(s.tglmasuk)', $bulan);
        $this->db->where('YEAR(s.tglmasuk)', $tahun);

        if ($jenis && $jenis != '') {
            $this->db->where('s.jenis', $jenis);
        }

        if ($status && $status != '') {
            $this->db->where('s.status', $status);
        }

        if ($pj && $pj != '') {
            $this->db->where('s.pjid', $pj);
        }

        if ($pumk && $pumk != '') {
            $this->db->where('s.pumkid', $pumk);
        }

        return $this->db->count_all_results();
    }

    // Method untuk laporan tahunan dengan filter
    public function get_laporan_tahunan($tahun, $jenis = null, $status = null, $pj = null, $pumk = null, $offset = 0, $limit = 10)
    {
        $this->db->select('s.*, user_pj.nama as nama_pj, user_pumk.nama as nama_pumk');
        $this->db->from('surat s');
        $this->apply_scope();
        $this->db->join('user as user_pj', 's.pjid = user_pj.id', 'left');
        $this->db->join('user as user_pumk', 's.pumkid = user_pumk.id', 'left');
        $this->db->where('YEAR(s.tglmasuk)', $tahun); // PERBAIKAN: gunakan tglmasuk

        if ($jenis && $jenis != '') {
            $this->db->where('s.jenis', $jenis);
        }

        if ($status && $status != '') {
            $this->db->where('s.status', $status);
        }

        if ($pj && $pj != '') {
            $this->db->where('s.pjid', $pj);
        }

        if ($pumk && $pumk != '') {
            $this->db->where('s.pumkid', $pumk);
        }

        $this->db->order_by('s.tglmasuk', 'DESC');

        if ($limit > 0) {
            $this->db->limit($limit, $offset);
        }

        return $this->db->get()->result_array();
    }

    // Method untuk count laporan tahunan
    public function count_laporan_tahunan($tahun, $jenis = null, $status = null, $pj = null, $pumk = null)
    {
        $this->db->from('surat s');
        $this->apply_scope();
        $this->db->where('YEAR(s.tglmasuk)', $tahun);

        if ($jenis && $jenis != '') {
            $this->db->where('s.jenis', $jenis);
        }

        if ($status && $status != '') {
            $this->db->where('s.status', $status);
        }

        if ($pj && $pj != '') {
            $this->db->where('s.pjid', $pj);
        }

        if ($pumk && $pumk != '') {
            $this->db->where('s.pumkid', $pumk);
        }

        return $this->db->count_all_results();
    }

    // Method untuk ambil SEMUA data tanpa pagination (untuk cetak)
    public function get_laporan_harian_all($tanggal, $jenis = null, $status = null, $pj = null, $pumk = null)
    {
        return $this->get_laporan_harian($tanggal, $jenis, $status, $pj, $pumk, 0, 0);
    }

    public function get_laporan_bulanan_all($bulan, $tahun, $jenis = null, $status = null, $pj = null, $pumk = null)
    {
        return $this->get_laporan_bulanan($bulan, $tahun, $jenis, $status, $pj, $pumk, 0, 0);
    }

    public function get_laporan_tahunan_all($tahun, $jenis = null, $status = null, $pj = null, $pumk = null)
    {
        return $this->get_laporan_tahunan($tahun, $jenis, $status, $pj, $pumk, 0, 0);
    }
    // Get statistik untuk dashboard
    public function get_statistik($tahun = null)
    {
        if (!$tahun) {
            $tahun = date('Y');
        }

        $this->db->select("
            COUNT(*) as total_surat,
            SUM(CASE WHEN jenis = 'Dinas' THEN 1 ELSE 0 END) as total_dinas,
            SUM(CASE WHEN jenis = 'NDinas' THEN 1 ELSE 0 END) as total_ndinas,
            SUM(CASE WHEN jenis = 'Keduanya' THEN 1 ELSE 0 END) as total_keduanya,
            SUM(CASE WHEN lpj = 'Sudah Terlapor' THEN 1 ELSE 0 END) as lpjsudah,
            SUM(CASE WHEN lpj = 'Belum Terlapor' THEN 1 ELSE 0 END) as lpjbelum,
            SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) as selesai,
            SUM(CASE WHEN status = 'Diterima Dikeuangan' THEN 1 ELSE 0 END) as diterima,
            SUM(CASE WHEN status = 'Diproses Dikeuangan' THEN 1 ELSE 0 END) as diproses,
            SUM(CASE WHEN status = 'Terbit SPBY' THEN 1 ELSE 0 END) as spby,
            SUM(CASE WHEN status = 'Validasi PPK' THEN 1 ELSE 0 END) as ppk,
            SUM(CASE WHEN status = 'Cetak Kwitansi' THEN 1 ELSE 0 END) as kwitansi,
            SUM(CASE WHEN status = 'Proses Pencairan' THEN 1 ELSE 0 END) as pencairan,
            SUM(CASE WHEN status = 'Dana Sudah Ada' THEN 1 ELSE 0 END) as dana_sudah_ada
        ");
        $this->db->from('surat');
        $this->db->like('tglpengajuan', $tahun, 'after');

        return $this->db->get()->row_array();
    }

    // Get semua user untuk dropdown filter
    public function get_users_by_role($role)
    {
        $role = (string) $role;
        $fallback = ['penanggung_jawab' => 2, 'pumk' => 3, 'bendahara' => 4, 'ppk' => 7];
        $this->db->select('u.id, u.nama, u.username, u.idRole');
        $this->db->from('user u');
        $this->db->join('user_roles ur', 'ur.user_id = u.id', 'left');
        $this->db->where('u.is_active', 1);
        if (isset($fallback[$role])) {
            $this->db->where('(ur.role = ' . $this->db->escape($role) . ' OR (ur.role IS NULL AND u.idRole = ' . (int) $fallback[$role] . '))', null, false);
        } else {
            $this->db->where('ur.role', $role);
        }
        $this->db->group_by('u.id, u.nama, u.username, u.idRole');
        $this->db->order_by('u.nama', 'ASC');
        return $this->db->get()->result_array();
    }

    // Get user by ID
    public function get_user_by_id($id)
    {
        $this->db->select('id, nama, username, idRole');
        $this->db->from('user');
        $this->db->where('id', $id);
        return $this->db->get()->row_array();
    }

    // Get nama bulan Indonesia
    public function get_nama_bulan($bulan)
    {
        $bulan_array = [
            '01' => 'Januari',
            '02' => 'Februari',
            '03' => 'Maret',
            '04' => 'April',
            '05' => 'Mei',
            '06' => 'Juni',
            '07' => 'Juli',
            '08' => 'Agustus',
            '09' => 'September',
            '10' => 'Oktober',
            '11' => 'November',
            '12' => 'Desember'
        ];

        return isset($bulan_array[$bulan]) ? $bulan_array[$bulan] : $bulan;
    }

    // Get nama triwulan
    public function get_nama_triwulan($triwulan)
    {
        $triwulan_array = [
            1 => 'Triwulan I (Januari - Maret)',
            2 => 'Triwulan II (April - Juni)',
            3 => 'Triwulan III (Juli - September)',
            4 => 'Triwulan IV (Oktober - Desember)'
        ];

        return isset($triwulan_array[$triwulan]) ? $triwulan_array[$triwulan] : "Triwulan $triwulan";
    }

    // Konversi jenis surat ke text lengkap
    public function get_jenis_text($jenis)
    {
        $jenis_map = [
            'Dinas' => 'Perjalanan Dinas',
            'NDinas' => 'Belanja Barang',
            'Keduanya' => 'Perjalanan Dinas & Belanja Barang'
        ];

        return isset($jenis_map[$jenis]) ? $jenis_map[$jenis] : $jenis;
    }

    // Konversi status
    public function get_status_text($status)
    {
        $status_map = [
            'Diterima Dikeuangan' => 'Diterima',
            'Diproses Dikeuangan' => 'Diproses',
            'Terbit SPBY' => 'SPBY',
            'Validasi PPK' => 'PPK',
            'Cetak Kwitansi' => 'Kwitansi',
            'Proses Pencairan' => 'Pencairan',
            'Dana Sudah Ada' => 'Dana Ada',
            'Selesai' => 'Selesai'
        ];

        return isset($status_map[$status]) ? $status_map[$status] : $status;
    }

    // Get data surat by user ID (PJ atau PUMK)
    public function get_surat_by_user($user_id, $role = 'pj')
    {
        $this->db->select('
            surat.*,
            user_pj.nama as nama_pj,
            user_pumk.nama as nama_pumk
        ');
        $this->db->from('surat');
        $this->db->join('user as user_pj', 'surat.pjid = user_pj.id', 'left');
        $this->db->join('user as user_pumk', 'surat.pumkid = user_pumk.id', 'left');

        if ($role == 'pj') {
            $this->db->where('surat.pjid', $user_id);
        } elseif ($role == 'pumk') {
            $this->db->where('surat.pumkid', $user_id);
        }

        $this->db->order_by('surat.tglpengajuan', 'DESC');

        return $this->db->get()->result_array();
    }

    /** Batasi query laporan sesuai cakupan pengguna (PUMK/PJ = kegiatan yang dipegang). */
    private function apply_scope()
    {
        if (function_exists('agro_scope_sql')) {
            $scope = agro_scope_sql('s');
            if ($scope !== '1=1') {
                $this->db->where($scope, null, false);
            }
        }
    }
}
