<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * User_Mod — akses data pegawai/pengguna AgroTrace.
 *
 * Manajemen akun login (tambah/edit/hapus/reset sandi) sudah dipindahkan ke
 * SIPAGU (satu pintu: menu Manajemen User di portal SIPAGU). Tabel `dbtrace.user`
 * kini berfungsi sebagai direktori pegawai (PJ, PUMK, Bendahara, Administrator)
 * yang dipakai relasi surat & sinkronisasi akun SSO.
 */
class User_Mod extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->database();
    }

    /** Semua pegawai aktif (untuk pilihan PJ/PUMK & filter). */
    public function get_all_items()
    {
        return $this->db
            ->where('is_active', 1)
            ->order_by('nama', 'ASC')
            ->get('user')
            ->result();
    }

    /** Daftar peran AgroTrace. */
    public function get_role()
    {
        return $this->db->order_by('idRole', 'ASC')->get('role')->result();
    }

    /** Pegawai aktif dengan peran PUMK (idRole = 3). */
    public function get_pumk()
    {
        return $this->db
            ->where('idRole', 3)
            ->where('is_active', 1)
            ->order_by('nama', 'ASC')
            ->get('user')
            ->result_array();
    }

    /** Pegawai aktif dengan peran PJ (idRole = 2). */
    public function get_pj()
    {
        return $this->db
            ->where('idRole', 2)
            ->where('is_active', 1)
            ->order_by('nama', 'ASC')
            ->get('user')
            ->result_array();
    }

    /** Pegawai aktif dengan peran tertentu. */
    public function get_users_by_role($role_id)
    {
        return $this->db
            ->where('idRole', (int) $role_id)
            ->where('is_active', 1)
            ->order_by('nama', 'ASC')
            ->get('user')
            ->result();
    }

    /** Satu pengguna aktif beserta nama perannya. */
    public function get_user($id)
    {
        return $this->db
            ->select('user.*, role.namaRole')
            ->from('user')
            ->join('role', 'user.idRole = role.idRole', 'left')
            ->where('user.id', (int) $id)
            ->where('user.is_active', 1)
            ->get()
            ->row();
    }

    public function get_item($id)
    {
        return $this->get_user($id);
    }

    public function get_by_id($id)
    {
        return $this->get_user($id);
    }
}
