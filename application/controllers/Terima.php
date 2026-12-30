<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Terima Pengajuan kini menyatu di halaman Pengajuan Anggaran SIPAGU
 * (Kelola Keuangan). Tautan lama diarahkan ke sana.
 */
class Terima extends MY_Controller
{
    public function index()
    {
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Location: ' . sipagu_url('#/pengajuan'), TRUE, 302);
        exit;
    }
}
