<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Pengajuan_Mod extends CI_Model
{
    // Nama tabel sesuai database
    private $table = 'surat';

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    /**
     * MENDAPATKAN DATA BERDASARKAN ID - dengan alias field untuk kompatibilitas
     */
    public function get_by_id($id)
    {
        $this->db->select('
            id,
            noSurat,
            kegiatan,
            rinci,
            tglpengajuan,
            tglmasuk,
            tglcair,
            lpj,
            status,
            keterangan,
            pjid,
            pumkid,
            jenis
        ');
        $this->db->where('id', $id);
        $query = $this->db->get($this->table);

        if ($query->num_rows() > 0) {
            return $query->row();
        }
        return null;
    }

    /**
     * ALIAS untuk get_by_id - untuk kompatibilitas dengan controller
     */
    public function get_item($id)
    {
        return $this->get_by_id($id);
    }

    /**
     * MENDAPATKAN SEMUA DATA - dengan alias field untuk kompatibilitas
     */
    public function get_all()
    {
        $this->db->select('
            id,
            noSurat,
            kegiatan,
            rinci,
            tglpengajuan,
            tglmasuk,
            tglcair,
            lpj,
            status,
            keterangan,
            pjid,
            pumkid,
            jenis
        ');
        $this->db->order_by('id', 'DESC');
        $query = $this->db->get($this->table);
        return $query->result();
    }

    /**
     * ALIAS untuk get_all - untuk kompatibilitas dengan controller
     */
    public function get_all_items()
    {
        return $this->get_all();
    }

    /**
     * UPDATE DATA - sesuai struktur tabel 'surat'
     */
    public function update_item($id, $data)
    {
        $this->db->where('id', $id);
        return $this->db->update('surat', $data);
    }

    /**
     * ALIAS untuk update_item - untuk kompatibilitas dengan controller lain
     */
    public function update($id, $data)
    {
        return $this->update_item($id, $data);
    }

    public function delete_item($id)
    {
        $this->db->where('id', $id);
        $result = $this->db->delete('surat');
        return $result; // Mengembalikan true/false
    }

    /**
     * DELETE DATA
     */
    public function delete($id)
    {
        $this->db->where('id', $id);
        return $this->db->delete($this->table);
    }

    /**
     * INSERT DATA
     */
    public function insert($data)
    {
        // Set tanggal masuk default jika tidak ada
        if (!isset($data['tglmasuk'])) {
            $data['tglmasuk'] = date('Y-m-d H:i:s');
        }

        // Set status default jika tidak ada
        if (!isset($data['status'])) {
            $data['status'] = 'Diterima Dikeuangan';
        }

        // Set LPJ default jika tidak ada
        if (!isset($data['lpj'])) {
            $data['lpj'] = 'Belum Terlapor';
        }

        return $this->db->insert($this->table, $data);
    }

    /**
     * CEK APAKAH DATA ADA
     */
    public function exists($id)
    {
        $this->db->where('id', $id);
        $query = $this->db->get($this->table);
        return $query->num_rows() > 0;
    }

    /**
     * UPDATE STATUS - DIPERBAIKI DENGAN VALIDASI YANG LEBIH BAIK
     */
    public function update_status($id)
    {
        error_log('Pengajuan_Mod::update_status - Starting for ID: ' . $id);

        // Ambil data saat ini
        $current = $this->get_by_id($id);
        if (!$current) {
            error_log('Pengajuan_Mod::update_status - Data not found for ID: ' . $id);
            return false;
        }

        // Alur status yang valid sesuai ENUM di database
        $status_flow = [
            'Diterima Dikeuangan',
            'Diproses Dikeuangan',
            'Terbit SPBY',
            'Validasi PPK',
            'Cetak Kwitansi',
            'Proses Pencairan',
            'Dana Sudah Ada',
            'Selesai'
        ];

        // Cek status saat ini
        $current_status = $current->status;
        error_log('Current status: ' . $current_status);

        $current_index = array_search($current_status, $status_flow);

        // Jika status tidak ditemukan atau sudah status terakhir
        if ($current_index === false) {
            error_log('Status not found in flow: ' . $current_status);
            return false;
        }

        if ($current_index >= count($status_flow) - 1) {
            error_log('Already at final status: ' . $current_status);
            return false;
        }

        // Dapatkan status berikutnya
        $next_status = $status_flow[$current_index + 1];
        error_log('Next status: ' . $next_status);

        // Siapkan data untuk update
        $data = ['status' => $next_status];

        // Jika status menjadi 'Selesai', set tanggal cair
        if ($next_status == 'Proses Pencairan') {
            $data['tglcair'] = date('Y-m-d');
            error_log('Setting tglcair to: ' . $data['tglcair']);
        }

        // Lakukan update
        $result = $this->update_item($id, $data);
        error_log('Update result: ' . ($result ? 'SUCCESS' : 'FAILED'));

        return $result;
    }

    /**
     * MENDAPATKAN NEXT STATUS
     */
    public function get_next_status($current_status)
    {
        $status_flow = [
            'Diterima Dikeuangan',
            'Diproses Dikeuangan',
            'Terbit SPBY',
            'Validasi PPK',
            'Cetak Kwitansi',
            'Proses Pencairan',
            'Dana Sudah Ada',
            'Selesai'
        ];

        $current_index = array_search($current_status, $status_flow);
        if ($current_index === false || $current_index >= count($status_flow) - 1) {
            return null;
        }

        return $status_flow[$current_index + 1];
    }

    /**
     * MENDAPATKAN DATA DENGAN FILTER
     */
    public function get_with_filter($filters = [])
    {
        $this->db->select('
            id,
            noSurat,
            kegiatan,
            rinci,
            tglpengajuan,
            DATE_FORMAT(tglmasuk, "%Y-%m-%d") as tglmasuk,
            tglcair,
            lpj,
            status,
            keterangan
        ');

        // Apply filters
        if (!empty($filters['status'])) {
            $this->db->where('status', $filters['status']);
        }

        if (!empty($filters['lpj'])) {
            $this->db->where('lpj', $filters['lpj']);
        }

        if (!empty($filters['search'])) {
            $this->db->group_start();
            $this->db->like('noSurat', $filters['search']);
            $this->db->or_like('kegiatan', $filters['search']);
            $this->db->or_like('rinci', $filters['search']);
            $this->db->group_end();
        }

        $this->db->order_by('id', 'DESC');
        $query = $this->db->get($this->table);
        return $query->result();
    }

    /**
     * MENDAPATKAN STATISTIK
     */
    public function get_stats()
    {
        $this->db->select('status, COUNT(*) as total');
        $this->db->group_by('status');
        $query = $this->db->get($this->table);
        $result = $query->result_array();

        $stats = [];
        foreach ($result as $row) {
            $stats[$row['status']] = $row['total'];
        }

        return $stats;
    }

    /**
     * VALIDASI DATA SEBELUM UPDATE
     */
    public function validate_update_data($data)
    {
        $errors = [];

        if (empty($data['noSurat'])) {
            $errors[] = 'No Surat tidak boleh kosong';
        }

        if (empty($data['kegiatan'])) {
            $errors[] = 'Kegiatan tidak boleh kosong';
        }

        if (empty($data['rinci'])) {
            $errors[] = 'Rincian tidak boleh kosong';
        }

        if (empty($data['lpj'])) {
            $errors[] = 'Status LPJ tidak boleh kosong';
        }

        return $errors;
    }

    /**
     * METHOD BARU: COUNT BY YEAR (untuk pagination)
     */
    public function count_by_year($tahun)
    {
        $this->db->where("YEAR(tglpengajuan)", $tahun);
        return $this->db->count_all_results($this->table);
    }

    /**
     * METHOD BARU: GET BY YEAR (untuk filter tahun)
     */
    public function get_by_year($tahun)
    {
        $this->db->select('
            id,
            noSurat,
            kegiatan,
            rinci,
            tglpengajuan,
            tglmasuk,
            tglcair,
            lpj,
            status,
            keterangan,
            pjid,
            pumkid,
            jenis,
            sipagu_pengajuan_id,
            nominal,
            file_pengajuan,
            rincian_json
        ');

        $this->db->where("YEAR(tglpengajuan)", $tahun);
        $this->db->order_by('tglpengajuan', 'DESC');

        $query = $this->db->get($this->table);
        return $query->result();
    }

    /**
     * METHOD BARU: GET PAGINATED BY YEAR
     */
    public function get_paginated_by_year($tahun, $limit, $start)
    {
        $this->db->select('
            id,
            noSurat,
            kegiatan,
            rinci,
            tglpengajuan,
            tglmasuk,
            tglcair,
            lpj,
            status,
            keterangan,
            pjid,
            pumkid,
            jenis
        ');

        $this->db->where("YEAR(tglpengajuan)", $tahun);
        $this->db->order_by('tglpengajuan', 'DESC');
        $this->db->limit($limit, $start);

        $query = $this->db->get($this->table);
        return $query->result();
    }
}
