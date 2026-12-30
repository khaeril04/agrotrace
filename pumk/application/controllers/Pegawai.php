<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Pegawai extends MY_Controller {
  public function __construct() { parent::__construct(); $this->load->model('Pegawai_model'); }
  public function index() {
    $this->must_login();
    $data['title']='Data Pegawai ASN';
    $data['pegawai']=$this->Pegawai_model->get_all();
    $this->render('pegawai/index',$data);
  }
  public function tambah() {
    $this->must_role(['admin']);
    $data['title']='Tambah Pegawai';
    $this->render('pegawai/form',$data);
  }
  public function edit($id) {
    $this->must_role(['admin']);
    $data['title']='Edit Pegawai';
    $data['row']=$this->Pegawai_model->get($id);
    if(!$data['row']) show_404();
    $this->render('pegawai/form',$data);
  }
  public function simpan() {
    $this->must_role(['admin']);
    $this->form_validation->set_rules('nama','Nama','required');
    $this->form_validation->set_rules('nip','NIP','required');
    $this->form_validation->set_rules('pangkat_golongan','Pangkat/Golongan','required');
    $this->form_validation->set_rules('jabatan','Jabatan','required');
    if($this->form_validation->run()==FALSE){
      $data['title']='Form Pegawai';
      $this->render('pegawai/form',$data);
      return;
    }
    $d=[
      'nama'=>$this->input->post('nama',TRUE),
      'nip'=>$this->input->post('nip',TRUE),
      'pangkat_golongan'=>$this->input->post('pangkat_golongan',TRUE),
      'jabatan'=>$this->input->post('jabatan',TRUE),
      'unit_kerja'=>$this->input->post('unit_kerja',TRUE),
      'no_hp'=>$this->input->post('no_hp',TRUE),
    ];
    $id=$this->input->post('id');
    if($id) $this->Pegawai_model->update($id,$d); else $this->Pegawai_model->insert($d);
    $this->session->set_flashdata('success','Data pegawai tersimpan.');
    redirect('pegawai');
  }
  public function hapus($id) {
    $this->must_role(['admin']);
    $this->Pegawai_model->delete($id);
    $this->session->set_flashdata('success','Data pegawai dihapus.');
    redirect('pegawai');
  }
  // API JSON untuk autofill form jadwal
  public function json($id) {
    $this->must_login();
    $row=$this->Pegawai_model->get($id);
    $this->output->set_content_type('application/json')->set_output(json_encode($row));
  }
}
