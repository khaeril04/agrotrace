<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Program extends MY_Controller {
  public function __construct(){parent::__construct();$this->load->model('Program_model');}
  public function index(){
    $this->must_login();
    $data['title']='Program & Kegiatan';
    $data['program']=$this->Program_model->get_all();
    $this->render('program/index',$data);
  }
  public function tambah(){
    $this->must_role(['admin']);
    $data['title']='Tambah Program/Kegiatan';
    $this->render('program/form',$data);
  }
  public function edit($id){
    $this->must_role(['admin']);
    $data['title']='Edit Program/Kegiatan';
    $data['row']=$this->Program_model->get($id);
    if(!$data['row']) show_404();
    $this->render('program/form',$data);
  }
  public function simpan(){
    $this->must_role(['admin']);
    $this->form_validation->set_rules('kode','Kode','required');
    $this->form_validation->set_rules('nama_program','Nama Program','required');
    $this->form_validation->set_rules('nama_kegiatan','Nama Kegiatan','required');
    $this->form_validation->set_rules('tahun_anggaran','Tahun','required|numeric');
    if($this->form_validation->run()==FALSE){
      $data['title']='Form Program'; $this->render('program/form',$data); return;
    }
    $d=[
      'kode'=>$this->input->post('kode',TRUE),
      'nama_program'=>$this->input->post('nama_program',TRUE),
      'nama_kegiatan'=>$this->input->post('nama_kegiatan',TRUE),
      'tahun_anggaran'=>$this->input->post('tahun_anggaran',TRUE),
      'pagu'=>$this->input->post('pagu',TRUE)?:0,
    ];
    $id=$this->input->post('id');
    if($id) $this->Program_model->update($id,$d); else $this->Program_model->insert($d);
    $this->session->set_flashdata('success','Program tersimpan.');
    redirect('program');
  }
  public function hapus($id){
    $this->must_role(['admin']);
    $this->Program_model->delete($id);
    $this->session->set_flashdata('success','Program dihapus.');
    redirect('program');
  }
}
