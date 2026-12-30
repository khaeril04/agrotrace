<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Manajemen pengguna kini terpusat di SIPAGU (portal → Manajemen User).
 * Controller ini hanya mengarahkan tautan lama /agrotrace/user ke sana.
 */
class User extends MY_Controller
{
    public function index()
    {
        header('Cache-Control: no-store, no-cache, must-revalidate');
        $acc = agro_access();
        if (empty($acc['is_admin'])) {
            $this->session->set_flashdata('error', 'Halaman Manajemen User hanya dapat diakses oleh Administrator.');
            redirect('beranda');
        }
        header('Location: ' . sipagu_url('#/users'), TRUE, 302);
        exit;
    }
}
