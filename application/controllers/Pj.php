<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Data Kegiatan kini satu tabel dengan SIPAGU (Kelola Keuangan).
 * Tautan lama /agrotrace/pj diarahkan ke menu Kegiatan & RAB di SIPAGU.
 */
class Pj extends MY_Controller
{
    public function index()
    {
        header('Cache-Control: no-store, no-cache, must-revalidate');
        header('Location: ' . sipagu_url('#/kegiatan'), TRUE, 302);
        exit;
    }
}
