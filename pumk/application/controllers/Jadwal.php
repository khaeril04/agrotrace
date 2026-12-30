<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Jadwal extends MY_Controller {
  public function __construct(){
    parent::__construct();
    $this->load->model(['Jadwal_model','Program_model','Pegawai_model']);
  }

  public function index(){
    $this->must_login();
    $filter=[];
    if($this->input->get('status')) $filter['status']=$this->input->get('status',TRUE);
    if($this->input->get('program_id')) $filter['program_id']=$this->input->get('program_id',TRUE);
    // pegawai hanya lihat miliknya + tetap bisa monitoring semua? spec: monitoring & namanya di jadwal mana
    // -> pegawai lihat semua tapi highlight miliknya; tetap batasi edit
    if($this->user['level']=='pegawai' && !empty($this->user['pegawai_id'])){
      if($this->input->get('milik_saya')) $filter['pegawai_id']=$this->user['pegawai_id'];
    }
    $data['title']='Jadwal Perjalanan Dinas';
    $data['jadwal']=$this->Jadwal_model->get_all($filter);
    $data['program']=$this->Program_model->get_all();
    $data['filter']=$filter;
    $this->render('jadwal/index',$data);
  }

  public function tambah(){
    $this->must_role(['admin','pj']);
    $data['title']='Buat Jadwal Perjalanan Dinas';
    $data['program']=$this->Program_model->get_all();
    $data['pegawai']=$this->Pegawai_model->get_all();
    $this->render('jadwal/form',$data);
  }

  public function edit($id){
    $row=$this->Jadwal_model->get($id);
    if(!$row) show_404();
    // admin & pj boleh ubah; kepala_balai boleh ubah (hak mengubah jadwal); pegawai tidak
    $this->must_role(['admin','pj','kepala_balai']);
    // pj tidak boleh ubah yang sudah disetujui? boleh tapi status kembali diajukan
    $data['title']='Ubah Jadwal Perjalanan Dinas';
    $data['row']=$row;
    $data['program']=$this->Program_model->get_all();
    $data['pegawai']=$this->Pegawai_model->get_all();
    $this->render('jadwal/form',$data);
  }

  public function simpan(){
    $this->must_role(['admin','pj','kepala_balai']);
    $this->form_validation->set_rules('program_id','Program/Kegiatan','required');
    $this->form_validation->set_rules('pegawai_id','Pegawai','required');
    $this->form_validation->set_rules('dari_lokasi','Dari','required');
    $this->form_validation->set_rules('tujuan','Tujuan','required');
    $this->form_validation->set_rules('tgl_berangkat','Tanggal','required');
    $this->form_validation->set_rules('lama_hari','Lama','required|numeric');
    if($this->form_validation->run()==FALSE){
      $data['title']='Form Jadwal';
      $data['program']=$this->Program_model->get_all();
      $data['pegawai']=$this->Pegawai_model->get_all();
      $this->render('jadwal/form',$data); return;
    }
    $pg=$this->Pegawai_model->get($this->input->post('pegawai_id',TRUE));
    $transport=(float)$this->input->post('uang_transport');
    $akom=(float)$this->input->post('akomodasi');
    $harian=(float)$this->input->post('uang_harian');
    $lama=(int)$this->input->post('lama_hari');
    $jumlah=$transport+$akom+($harian*$lama);
    $d=[
      'program_id'=>$this->input->post('program_id',TRUE),
      'pegawai_id'=>$pg['id'],
      'nama'=>$pg['nama'],
      'nip'=>$pg['nip'],
      'pangkat_golongan'=>$pg['pangkat_golongan'],
      'dari_lokasi'=>$this->input->post('dari_lokasi',TRUE),
      'tujuan'=>$this->input->post('tujuan',TRUE),
      'tgl_berangkat'=>$this->input->post('tgl_berangkat',TRUE),
      'lama_hari'=>$lama,
      'uang_transport'=>$transport,
      'akomodasi'=>$akom,
      'uang_harian'=>$harian,
      'jumlah'=>$jumlah,
      'ttd_nama'=>$this->input->post('ttd_nama',TRUE),
      'ttd_nip'=>$this->input->post('ttd_nip',TRUE),
      'ttd_jabatan'=>$this->input->post('ttd_jabatan',TRUE)?:'Kepala Balai',
    ];
    $id=$this->input->post('id');
    if($id){
      // jika pj mengedit data revisi/ditolak -> kembalikan ke diajukan
      if($this->user['level']=='pj') $d['status']='diajukan';
      $this->Jadwal_model->update($id,$d);
    } else {
      $d['status']='diajukan';
      $d['created_by']=$this->user['id'];
      $id=$this->Jadwal_model->insert($d);
    }
    $this->session->set_flashdata('success','Jadwal tersimpan.');
    redirect('jadwal/detail/'.$id);
  }

  public function detail($id){
    $this->must_login();
    $data['row']=$this->Jadwal_model->get($id);
    if(!$data['row']) show_404();
    $data['title']='Detail Jadwal #'.$data['row']['id'];
    $this->render('jadwal/detail',$data);
  }

  // Verifikasi oleh kepala balai: setujui / tolak / revisi (+ boleh ubah isi via edit)
  public function verifikasi($id){
    $this->must_role(['admin','kepala_balai']);
    $aksi=$this->input->post('aksi');
    $catatan=$this->input->post('catatan_kepala',TRUE);
    if(!in_array($aksi,['disetujui','ditolak','revisi'])) show_error('Aksi tidak valid');
    $this->Jadwal_model->update($id,['status'=>$aksi,'catatan_kepala'=>$catatan]);
    $this->session->set_flashdata('success','Jadwal '.$aksi.'.');
    redirect('jadwal/detail/'.$id);
  }

  public function hapus($id){
    $this->must_role(['admin']);
    $this->Jadwal_model->delete($id);
    $this->session->set_flashdata('success','Jadwal dihapus.');
    redirect('jadwal');
  }

  public function cetak($id){
    $this->must_login();
    $data['row']=$this->Jadwal_model->get($id);
    if(!$data['row']) show_404();
    $this->load->view('jadwal/cetak',$data);
  }
}
