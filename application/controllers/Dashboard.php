<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Dashboard extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Dashboard_Mod');
    }

    public function index()
    {
        // Ringkasan Pengajuan sudah dipadukan ke Beranda utama.
        redirect('beranda');
    }

    public function get_chart_data()
    {
        check_login();
        $tahun = $this->session->userdata('dashboard_tahun') ?: date('Y');
        $data = $this->Dashboard_Mod->get_statistik_bulanan($tahun);
        $this->json('success', '', ['data' => $data]);
    }

    public function set_tahun()
    {
        check_login();
        $tahun = (int) $this->input->post('tahun');
        if ($tahun >= 2000 && $tahun <= 2100) {
            $this->session->set_userdata(['dashboard_tahun' => (string) $tahun, 'tahun_aktif' => (string) $tahun]);
            $this->json('success', 'Tahun dashboard diperbarui', ['tahun' => $tahun]);
        }
        $this->json('validation_error', 'Tahun tidak valid');
    }

    private function get_available_years_list()
    {
        $current_year = (int) date('Y');
        $years = $this->Dashboard_Mod->get_available_years_from_db();
        foreach ([$current_year, $current_year - 1, $current_year - 2, $current_year - 3, $current_year + 1] as $y) {
            if (!in_array($y, $years, true)) {
                $years[] = $y;
            }
        }
        $years = array_values(array_unique(array_map('intval', $years)));
        rsort($years);
        return $years;
    }
}
