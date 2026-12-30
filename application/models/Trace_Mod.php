<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Trace_Mod extends CI_Model
{

    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    public function get_log_surat($idSurat)
    {
        return $this->db->where('idSurat', $idSurat)
            ->order_by('idLog', 'DESC')
            ->get('logsurat')
            ->result();
    }
    public function getDetailById($idSurat)
    {
        $this->db->select('surat.*, user.nama as nama_pj');
        $this->db->from('surat');
        $this->db->join('user', 'user.id = surat.pjid', 'left');
        $this->db->where('surat.id', $idSurat);
        $this->db->where('user.idRole', 2); // memastikan PJ
        return $this->db->get()->row(); // ambil 1 data saja
    }
}
