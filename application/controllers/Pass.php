<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Ganti kata sandi terpusat di SIPAGU (satu akun untuk kedua aplikasi).
 * Tautan lama /agrotrace/pass diarahkan ke modal Ubah Kata Sandi SIPAGU.
 */
class Pass extends MY_Controller
{
    public function index()
    {
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Location: ' . sipagu_url('?ubah-sandi=1'), TRUE, 302);
        exit;
    }
}
