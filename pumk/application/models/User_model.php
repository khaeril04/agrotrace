<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class User_model extends CI_Model {
  public function get_by_username($username) {
    return $this->db->get_where('users', ['username' => $username])->row_array();
  }
  public function get_all() {
    $this->db->select('users.*, pegawai.nama as nama_pegawai');
    $this->db->join('pegawai', 'pegawai.id = users.pegawai_id', 'left');
    return $this->db->get('users')->result_array();
  }
  public function get($id) { return $this->db->get_where('users', ['id'=>$id])->row_array(); }
  public function insert($d) { return $this->db->insert('users', $d); }
  public function update($id, $d) { return $this->db->update('users', $d, ['id'=>$id]); }
  public function delete($id) { return $this->db->delete('users', ['id'=>$id]); }
}
