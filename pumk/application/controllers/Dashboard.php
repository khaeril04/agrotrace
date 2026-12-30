<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Dashboard extends MY_Controller {
  public function index() {
    $this->must_login();
    $this->load->model(['Jadwal_model','Pegawai_model','Program_model']);
    $data['title'] = 'Dashboard';
    $data['total_pegawai'] = $this->Pegawai_model->count_all();
    $data['total_jadwal'] = $this->Jadwal_model->count_all();
    $data['diajukan'] = $this->Jadwal_model->count_by_status('diajukan');
    $data['disetujui'] = $this->Jadwal_model->count_by_status('disetujui');
    $data['ditolak'] = $this->Jadwal_model->count_by_status('ditolak');
    $data['total_anggaran'] = $this->Jadwal_model->total_anggaran(['status'=>'disetujui']);
    // jadwal saya (untuk pegawai): cocokkan pegawai_id
    $data['jadwal_saya'] = [];
    if ($this->user['level'] == 'pegawai' && !empty($this->user['pegawai_id'])) {
      $data['jadwal_saya'] = $this->Jadwal_model->get_all(['pegawai_id'=>$this->user['pegawai_id']]);
    }
    $data['terbaru'] = array_slice($this->Jadwal_model->get_all(), 0, 5);
    $this->render('dashboard/index', $data);
  }
}
