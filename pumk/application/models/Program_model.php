<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Program_model extends CI_Model {
  public function get_all() { return $this->db->order_by('tahun_anggaran','DESC')->order_by('kode')->get('program_kegiatan')->result_array(); }
  public function get($id) { return $this->db->get_where('program_kegiatan', ['id'=>$id])->row_array(); }
  public function insert($d) { return $this->db->insert('program_kegiatan', $d); }
  public function update($id, $d) { return $this->db->update('program_kegiatan', $d, ['id'=>$id]); }
  public function delete($id) { return $this->db->delete('program_kegiatan', ['id'=>$id]); }
}
