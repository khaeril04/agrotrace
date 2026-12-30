<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Base controller AgroTrace.
 *
 * Autentikasi sepenuhnya mengikuti sesi SIPAGU (SSO):
 *  - Hook pre_system (Sso_sipagu) membaca cookie `sipagu_session` dan memvalidasi
 *    akun ke tabel `user` + `user_roles` (database tunggal `dbtrace`).
 *  - check_session() menyinkronkan identitas + peran ke session CodeIgniter.
 *    Akun SIPAGU dan AgroTrace memakai baris `user` yang sama.
 *  - Tanpa sesi SIPAGU yang valid, pengguna diarahkan ke halaman login SIPAGU.
 */
class MY_Controller extends CI_Controller
{
    public $namarole;

    public function __construct()
    {
        parent::__construct();
        date_default_timezone_set('Asia/Makassar');

        $current_controller = strtolower($this->router->fetch_class());

        if ($current_controller === 'login') {
            return;
        }

        // Beranda aplikasi utama (/agrotrace/) menampilkan halaman login bila sesi SIPAGU belum ada.
        $sso = isset($GLOBALS['agro_sso']) ? $GLOBALS['agro_sso'] : NULL;
        if ($current_controller === 'beranda' && (! $sso || empty($sso['valid']))) {
            return;
        }

        $this->check_session();

        if (! $this->session->userdata('dashboard_tahun')) {
            $this->session->set_userdata('dashboard_tahun', date('Y'));
        }

        $idrole = $this->session->userdata('idRole');
        $role = $this->db->select('namaRole')->get_where('role', ['idRole' => $idrole])->row();
        $this->namarole = $role ? $role->namaRole : (string) $this->session->userdata('namaRole');
        $this->load->vars(['namarole' => $this->namarole]);
    }

    /**
     * Wajibkan sesi SIPAGU yang valid; sinkronkan ke session CI.
     */
    protected function check_session()
    {
        $sso = isset($GLOBALS['agro_sso']) ? $GLOBALS['agro_sso'] : NULL;
        if (! $sso || empty($sso['valid'])) {
            if ($this->session->userdata('logged_in')) {
                $this->session->sess_destroy();
            }
            $this->redirect_to_sipagu_login();
        }
        $this->hydrate_sso_session($sso);
    }

    /** Alamat halaman login utama (&next= halaman tujuan). */
    protected function sipagu_login_url()
    {
        $uri = isset($_SERVER['REQUEST_URI']) ? (string) $_SERVER['REQUEST_URI'] : '/agrotrace/';
        return portal_url('') . '?next=' . rawurlencode($uri);
    }

    protected function redirect_to_sipagu_login()
    {
        $login = $this->sipagu_login_url();
        $wants_json = (isset($_SERVER['HTTP_X_REQUESTED_WITH'])
                && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
            || (isset($_SERVER['HTTP_ACCEPT']) && strpos((string) $_SERVER['HTTP_ACCEPT'], 'application/json') !== FALSE);

        if ($wants_json) {
            $this->output
                ->set_status_header(401)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status'   => 'error',
                    'message'  => 'Sesi Anda telah berakhir. Silakan masuk kembali melalui SIPAGU.',
                    'redirect' => $login,
                ]));
            exit;
        }

        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Location: ' . $login, TRUE, 302);
        exit;
    }

    /**
     * Sinkronkan identitas dari tabel `user` bersama ke session CI.
     */
    protected function hydrate_sso_session(array $sso)
    {
        $userId = (int) $sso['sipagu_user_id'];
        $local = $this->db->where('id', $userId)->get('user')->row();
        if (! $local || (int) $local->is_active !== 1) {
            $this->session->sess_destroy();
            $this->redirect_to_sipagu_login();
        }

        $newLogin = ! $this->session->userdata('logged_in')
            || (int) $this->session->userdata('sipagu_user_id') !== $userId
            || (string) $this->session->userdata('tahun_anggaran') !== (string) ($sso['tahun_anggaran'] ?? '');
        if ($newLogin) {
            $this->session->sess_regenerate(TRUE);
            $this->db->where('id', $local->id)->update('user', ['last_login' => date('Y-m-d H:i:s')]);
        }

        $tahun = isset($sso['tahun_anggaran']) ? (int) $sso['tahun_anggaran'] : 0;
        if ($tahun < 2000 || $tahun > 2100) {
            $tahun = (int) ($this->session->userdata('tahun_anggaran') ?: date('Y'));
        }

        $this->session->set_userdata([
            'logged_in'       => TRUE,
            'id'              => (int) $local->id,
            'username'        => (string) $local->username,
            'nama'            => (string) $local->nama,
            'idRole'          => (string) $sso['idRole'],
            'namaRole'        => (string) $sso['namaRole'],
            'agro_roles'       => $sso['agro_roles'],
            'sipagu_roles'     => $sso['sipagu_roles'],
            'all_sipagu_roles' => isset($sso['all_sipagu_roles']) ? $sso['all_sipagu_roles'] : $sso['sipagu_roles'],
            'view_role'        => isset($sso['view_role']) ? (string) $sso['view_role'] : '',
            'can_switch_view'  => ! empty($sso['can_switch_view']),
            'view_modes'       => isset($sso['view_modes']) && is_array($sso['view_modes']) ? $sso['view_modes'] : [],
            'sipagu_csrf'      => isset($sso['sipagu_csrf']) ? (string) $sso['sipagu_csrf'] : '',
            'sipagu_user_id'   => $userId,
            'tahun_anggaran'  => $tahun,
            'dashboard_tahun' => (string) $tahun,
            'tahun_aktif'     => (string) $tahun,
        ]);
    }

    /**
     * SATU tema untuk semua menu.
     * $view = konten (mis. 'dinas/index'), $data wajib ada 'judul'.
     * Full-page (login, trace publik) tidak lewat sini.
     */
    protected function render($view, array $data = [])
    {
        $data['judul'] = isset($data['judul']) ? $data['judul'] : 'AgroTrace';
        $data['menu_items'] = menu_items();
        $data['active_menu'] = strtolower($this->router->fetch_class());
        $this->load->view('layout/header', $data);
        $this->load->view('layout/navbar', $data);
        $this->load->view($view, $data);
        $this->load->view('layout/footer', $data);
    }

    /** Response JSON standar, pengganti header()+echo berulang. */
    protected function json($status, $message = '', array $extra = [])
    {
        $this->output
            ->set_content_type('application/json')
            ->set_output(json_encode(array_merge(['status' => $status, 'message' => $message], $extra)));
        $this->output->_display();
        exit;
    }

    protected function valid_id($id)
    {
        return is_numeric($id) && $id > 0;
    }
}
