<?php
defined('BASEPATH') or exit('No direct script access allowed');

require_once APPPATH . 'controllers/Dinas.php';

/**
 * Belanja Barang — seluruh logika CRUD/upload diwarisi dari Dinas.
 * Hanya konfigurasi jenis + view yang berbeda (hapus ~400 baris duplikat).
 */
class Ndinas extends Dinas
{
    protected $jenis = 'NDinas';
    protected $jenis_label = 'Belanja Barang';
    protected $view = 'ndinas/index';
    protected $upload_dir = './uploads/spj_ndinas/';
}
