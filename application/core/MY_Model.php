<?php
defined('BASEPATH') or exit('No direct script access allowed');

class MY_Model extends CI_Model
{
    protected $table = '';
    protected $pk = 'id';

    public function find($id)
    {
        return $this->db->get_where($this->table, [$this->pk => $id])->row();
    }

    public function all($order_by = null, $dir = 'DESC')
    {
        if ($order_by) {
            $this->db->order_by($order_by, $dir);
        }
        return $this->db->get($this->table)->result();
    }

    public function insert_data(array $data)
    {
        return $this->db->insert($this->table, $data);
    }

    public function update_data($id, array $data)
    {
        return $this->db->where($this->pk, $id)->update($this->table, $data);
    }

    public function delete_data($id)
    {
        return $this->db->where($this->pk, $id)->delete($this->table);
    }
}
