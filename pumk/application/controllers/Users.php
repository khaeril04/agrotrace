<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Users extends MY_Controller {
  public function __construct(){parent::__construct();$this->load->model(['User_model','Pegawai_model']);}
  public function index(){
    $this->must_role(['admin']);
    $data['title']='Kelola Pengguna';
    $data['users']=$this->User_model->get_all();
    $this->render('users/index',$data);
  }
  public function tambah(){
    $this->must_role(['admin']);
    $data['title']='Tambah Pengguna';
    $data['pegawai']=$this->Pegawai_model->get_all();
    $this->render('users/form',$data);
  }
  public function edit($id){
    $this->must_role(['admin']);
    $data['title']='Edit Pengguna';
    $data['row']=$this->User_model->get($id);
    $data['pegawai']=$this->Pegawai_model->get_all();
    if(!$data['row']) show_404();
    $this->render('users/form',$data);
  }
  public function simpan(){
    $this->must_role(['admin']);
    $this->form_validation->set_rules('username','Username','required');
    $this->form_validation->set_rules('nama','Nama','required');
    $this->form_validation->set_rules('level','Level','required');
    $id=$this->input->post('id');
    if(!$id) $this->form_validation->set_rules('password','Password','required|min_length[5]');
    if($this->form_validation->run()==FALSE){
      $data['title']='Form Pengguna';
      $data['pegawai']=$this->Pegawai_model->get_all();
      $this->render('users/form',$data); return;
    }
    $d=[
      'username'=>$this->input->post('username',TRUE),
      'nama'=>$this->input->post('nama',TRUE),
      'level'=>$this->input->post('level',TRUE),
      'pegawai_id'=>$this->input->post('pegawai_id',TRUE)?:NULL,
      'is_active'=>$this->input->post('is_active',TRUE)?1:1,
    ];
    $pw=$this->input->post('password');
    if($pw) $d['password']=password_hash($pw,PASSWORD_DEFAULT);
    if($id) $this->User_model->update($id,$d); else $this->User_model->insert($d);
    $this->session->set_flashdata('success','Pengguna tersimpan.');
    redirect('users');
  }
  public function hapus($id){
    $this->must_role(['admin']);
    $this->User_model->delete($id);
    $this->session->set_flashdata('success','Pengguna dihapus.');
    redirect('users');
  }
}
