<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Logsurat_Mod extends CI_Model
{

    // Nama tabel untuk log surat
    private $table = 'logsurat';

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    /**
     * INSERT LOG SURAT
     */
    public function insert_log($data)
    {
        error_log('Logsurat_Mod::insert_log - Data: ' . print_r($data, true));

        // Pastikan field yang diperlukan ada
        $log_data = [
            'idsurat' => isset($data['idsurat']) ? $data['idsurat'] : 0,
            'status' => isset($data['status']) ? $data['status'] : '',
            'iduser' => isset($data['iduser']) ? $data['iduser'] : 1,
            'keterangan' => isset($data['keterangan']) ? $data['keterangan'] : 'Status diupdate',
            'created_at' => isset($data['created_at']) ? $data['created_at'] : date('Y-m-d H:i:s')
        ];

        $result = $this->db->insert($this->table, $log_data);

        if ($this->db->error()['code']) {
            error_log('Database error in insert_log: ' . print_r($this->db->error(), true));
        }

        return $result;
    }

    /**
     * MENDAPATKAN LOG BERDASARKAN ID SURAT
     */
    public function get_by_surat_id($idsurat)
    {
        $this->db->where('idsurat', $idsurat);
        $this->db->order_by('created_at', 'DESC');
        $query = $this->db->get($this->table);
        return $query->result();
    }

    /**
     * MENDAPATKAN SEMUA LOG
     */
    public function get_all()
    {
        $this->db->order_by('created_at', 'DESC');
        $query = $this->db->get($this->table);
        return $query->result();
    }

    /**
     * HAPUS LOG BERDASARKAN ID SURAT
     */
    public function delete_by_surat_id($idsurat)
    {
        $this->db->where('idsurat', $idsurat);
        return $this->db->delete($this->table);
    }
}
