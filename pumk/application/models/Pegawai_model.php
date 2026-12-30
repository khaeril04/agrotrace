<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pegawai_model extends CI_Model {
  public function get_all() { return $this->db->order_by('nama')->get('pegawai')->result_array(); }
  public function get($id) { return $this->db->get_where('pegawai', ['id'=>$id])->row_array(); }
  public function get_by_nip($nip) { return $this->db->get_where('pegawai', ['nip'=>$nip])->row_array(); }
  public function insert($d) { return $this->db->insert('pegawai', $d); }
  public function update($id, $d) { return $this->db->update('pegawai', $d, ['id'=>$id]); }
  public function delete($id) { return $this->db->delete('pegawai', ['id'=>$id]); }
  public function count_all() { return $this->db->count_all('pegawai'); }
}
