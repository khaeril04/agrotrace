<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Login AgroTrace sudah dipindahkan ke SIPAGU (single sign-on).
 * Controller ini hanya:
 *  - index()  : arahkan pengunjung ke halaman login SIPAGU (jika belum login)
 *               atau ke dashboard AgroTrace (jika sesi SIPAGU valid).
 *  - logout() : hapus sesi CodeIgniter lalu akhiri juga sesi SIPAGU (logout terpusat).
 *
 * Metode debug lama (debug_user / emergency_reset) dihapus karena membocorkan
 * hash password dan tidak lagi relevan setelah autentikasi terpusat di SIPAGU.
 */
class Login extends CI_Controller
{
    public function index()
    {
        // Login utama berada di Beranda aplikasi utama (/agrotrace/).
        redirect('beranda');
    }

    public function logout()
    {
        $this->session->unset_userdata([
            'id', 'username', 'nama', 'idRole', 'namaRole', 'agro_roles',
            'sipagu_roles', 'all_sipagu_roles', 'view_role', 'can_switch_view', 'view_modes', 'sipagu_csrf',
            'sipagu_user_id', 'dashboard_tahun', 'tahun_aktif', 'logged_in',
        ]);
        $this->session->sess_destroy();

        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Location: ' . sipagu_url('logout.php'), TRUE, 302);
        exit;
    }
}
