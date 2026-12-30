<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller {
  protected $user;

  public function __construct() {
    parent::__construct();
    $this->user = $this->session->userdata('user');
  }

  protected function must_login() {
    if (!$this->session->userdata('logged_in')) {
      redirect('auth');
    }
    $this->user = $this->session->userdata('user');
  }

  protected function must_role($roles = []) {
    $this->must_login();
    if (!in_array($this->user['level'], (array)$roles)) {
      show_error('Akses ditolak. Level Anda: '.$this->user['level'], 403, 'Akses Ditolak');
    }
  }

  protected function render($view, $data = []) {
    $data['user'] = $this->user;
    $data['title'] = isset($data['title']) ? $data['title'] : 'BRMP Gorontalo';
    $this->load->view('templates/header', $data);
    $this->load->view('templates/sidebar', $data);
    $this->load->view($view, $data);
    $this->load->view('templates/footer', $data);
  }

  protected function badge_status($st) {
    $map = ['diajukan'=>'warning','disetujui'=>'success','ditolak'=>'danger','revisi'=>'info'];
    $c = isset($map[$st]) ? $map[$st] : 'secondary';
    return '<span class="badge bg-'.$c.'">'.ucfirst($st).'</span>';
  }
}
