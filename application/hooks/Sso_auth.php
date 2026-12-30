<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Hook pre_system: baca sesi SIPAGU sebelum CodeIgniter memulai session sendiri.
 */
function agro_sso_boot()
{
    require_once APPPATH . 'libraries/Sso_sipagu.php';
    Sso_sipagu::boot();
}
