<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jadwal_model extends CI_Model {
  public function get_all($filter = []) {
    $this->db->select('jadwal_dinas.*, program_kegiatan.nama_kegiatan, program_kegiatan.nama_program, program_kegiatan.kode');
    $this->db->join('program_kegiatan', 'program_kegiatan.id = jadwal_dinas.program_id');
    if (!empty($filter['status'])) $this->db->where('jadwal_dinas.status', $filter['status']);
    if (!empty($filter['program_id'])) $this->db->where('jadwal_dinas.program_id', $filter['program_id']);
    if (!empty($filter['pegawai_id'])) $this->db->where('jadwal_dinas.pegawai_id', $filter['pegawai_id']);
    if (!empty($filter['nip'])) $this->db->where('jadwal_dinas.nip', $filter['nip']);
    if (!empty($filter['bulan'])) $this->db->where('MONTH(jadwal_dinas.tgl_berangkat)', $filter['bulan']);
    $this->db->order_by('jadwal_dinas.tgl_berangkat', 'DESC');
    return $this->db->get('jadwal_dinas')->result_array();
  }
  public function get($id) {
    $this->db->select('jadwal_dinas.*, program_kegiatan.nama_kegiatan, program_kegiatan.nama_program, program_kegiatan.kode');
    $this->db->join('program_kegiatan', 'program_kegiatan.id = jadwal_dinas.program_id');
    return $this->db->get_where('jadwal_dinas', ['jadwal_dinas.id'=>$id])->row_array();
  }
  public function insert($d) { $this->db->insert('jadwal_dinas', $d); return $this->db->insert_id(); }
  public function update($id, $d) { return $this->db->update('jadwal_dinas', $d, ['id'=>$id]); }
  public function delete($id) { return $this->db->delete('jadwal_dinas', ['id'=>$id]); }
  public function count_by_status($st) { return $this->db->where('status',$st)->count_all_results('jadwal_dinas'); }
  public function count_all() { return $this->db->count_all('jadwal_dinas'); }
  public function total_anggaran($filter=[]) {
    $this->db->select_sum('jumlah');
    if (!empty($filter['status'])) $this->db->where('status',$filter['status']);
    $r = $this->db->get('jadwal_dinas')->row_array();
    return $r['jumlah'] ? $r['jumlah'] : 0;
  }
}
