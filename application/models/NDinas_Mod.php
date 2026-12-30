<?php
defined('BASEPATH') or exit('No direct script access allowed');

class NDinas_Mod extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    public function get_all_items_ndinas()
    {
        return $this->by_jenis('NDinas');
    }

    public function get_all_items_dinas()
    {
        return $this->by_jenis('Dinas');
    }

    /** Pengganti dinamis get_all_items_{dinas,ndinas}. */
    public function by_jenis($jenis)
    {
        return $this->db->where('jenis', $jenis)->get('surat')->result();
    }

    public function get_all_items()
    {
        return $this->db->order_by('id', 'DESC')
            ->get('surat')
            ->result();
    }

    public function getAll_wherePUMKnDinas($role, $tahun)
    {
        return $this->for_pumk($role, 'NDinas', $tahun);
    }

    /** Pengganti dinamis getAll_wherePUMKn{Dinas,NDinas}. */
    public function for_pumk($role, $jenis, $tahun)
    {
        $map = ['Dinas' => ['Dinas', 'Keduanya'], 'NDinas' => ['NDinas', 'Keduanya']];
        return $this->db->where('pumkid', $role)
            ->where_in('jenis', isset($map[$jenis]) ? $map[$jenis] : [$jenis])
            ->where('YEAR(tglpengajuan)', $tahun)
            ->get('surat')->result();
    }

    public function getAll_wherePUMKnNDinas($role, $tahun)
    {
        return $this->for_pumk($role, 'NDinas', $tahun);
    }

    public function getAll_DinasforPJ($role, $tahun)
    {
        return $this->for_pj($role, 'Dinas', $tahun);
    }

    /** Pengganti dinamis getAll_{Dinas,NDinas}forPJ. */
    public function for_pj($role, $jenis, $tahun)
    {
        $map = ['Dinas' => ['Dinas', 'Keduanya'], 'NDinas' => ['NDinas', 'Keduanya']];
        return $this->db->where('pjid', $role)
            ->where_in('jenis', isset($map[$jenis]) ? $map[$jenis] : [$jenis])
            ->where('YEAR(tglpengajuan)', $tahun)
            ->get('surat')->result();
    }

    public function getAll_NDinasforPJ($role, $tahun)
    {
        return $this->for_pj($role, 'NDinas', $tahun);
    }

    /**
     * Daftar surat berdasarkan jenis untuk pengguna saat ini:
     * Administrator/Bendahara melihat semua; PUMK/PJ hanya kegiatan yang dipegang.
     */
    public function for_access($jenis, $acc = null)
    {
        if (!is_array($acc)) {
            $acc = function_exists('agro_access') ? agro_access() : ['can_process' => true];
        }
        $map = ['Dinas' => ['Dinas', 'Keduanya'], 'NDinas' => ['NDinas', 'Keduanya']];
        $this->db->where_in('jenis', isset($map[$jenis]) ? $map[$jenis] : [$jenis]);
        if (function_exists('agro_scope_sql')) {
            $this->db->where(agro_scope_sql('surat'), null, false);
        } elseif (empty($acc['can_process'])) {
            $this->db->where('1=0', null, false);
        }
        return $this->db->get('surat')->result();
    }

    public function get_item($id)
    {
        return $this->db->get_where('surat', array('id' => $id))->row();
    }

    public function get_by_id($id)
    {
        // Query database untuk mendapatkan data berdasarkan id
        $this->db->where('id', $id);
        $query = $this->db->get('surat');
        return $query->row();
    }

    public function update_surat($id, $data)
    {
        $this->db->where('id', $id);
        return $this->db->update('surat', $data);
    }

    // Method untuk menghapus file
    public function delete_file($id, $upload_dir = './uploads/spj_dinas/')
    {
        $item = $this->get_by_id($id);
        if ($item && !empty($item->file_spj)) {
            $file_path = rtrim($upload_dir, '/') . '/' . $item->file_spj;
            if (file_exists($file_path)) {
                @unlink($file_path);
            }

            // Update database untuk menghapus referensi file
            $this->db->where('id', $id);
            return $this->db->update('surat', ['file_spj' => null, 'lpj' => 'Belum Terlapor']);
        }
        return false;
    }

    public function delete_item($id)
    {
        return $this->db->where('id', $id)->delete('surat');
    }
}
