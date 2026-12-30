<?php
defined('BASEPATH') or exit('No direct script access allowed');

if (!function_exists('check_login')) {
    function check_login($redirect = true)
    {
        $CI = &get_instance();
        if (!$CI->session->userdata('logged_in')) {
            if ($redirect) {
                $CI->session->set_flashdata('error', 'Anda harus login terlebih dahulu');
                redirect('login');
            }
            return false;
        }
        return true;
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in()
    {
        $CI = &get_instance();
        return $CI->session->userdata('logged_in') ? true : false;
    }
}

if (!function_exists('current_agro_roles')) {
    /**
     * Semua idRole AgroTrace milik pengguna saat ini (hasil pemetaan peran SIPAGU).
     * Contoh: pengguna SIPAGU berperan Bendahara + Administrator → ['1', '4'].
     */
    function current_agro_roles()
    {
        $CI = &get_instance();
        $roles = $CI->session->userdata('agro_roles');
        if (!is_array($roles) || !$roles) {
            $single = $CI->session->userdata('idRole');
            $roles = ($single !== NULL && $single !== '') ? [(string) $single] : [];
        }
        return array_values(array_unique(array_map('strval', $roles)));
    }
}

if (!function_exists('has_role')) {
    /** TRUE bila pengguna memiliki salah satu idRole yang diminta. */
    function has_role($allowed)
    {
        $allowed = array_map('strval', (array) $allowed);
        return (bool) array_intersect($allowed, current_agro_roles());
    }
}
