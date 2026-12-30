<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller {
  public function __construct() {
    parent::__construct();
    $this->load->model('User_model');
  }
  public function index() {
    if ($this->session->userdata('logged_in')) redirect('dashboard');
    $this->load->view('auth/login');
  }
  public function login() {
    $u = $this->input->post('username', TRUE);
    $p = $this->input->post('password', TRUE);
    $user = $this->User_model->get_by_username($u);
    if (!$user) {
      $this->session->set_flashdata('error', 'Username tidak ditemukan.');
      redirect('auth');
    }
    if (!$user['is_active']) {
      $this->session->set_flashdata('error', 'Akun nonaktif. Hubungi admin.');
      redirect('auth');
    }
    if (!password_verify($p, $user['password'])) {
      $this->session->set_flashdata('error', 'Password salah.');
      redirect('auth');
    }
    unset($user['password']);
    $this->session->set_userdata(['logged_in'=>TRUE, 'user'=>$user]);
    redirect('dashboard');
  }
  public function logout() {
    $this->session->sess_destroy();
    redirect('auth');
  }
}
