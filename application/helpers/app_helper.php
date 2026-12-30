<?php
defined('BASEPATH') or exit('No direct script access allowed');

/* =====================================================
 * App Helper — fungsi lintas controller & view.
 * ===================================================== */

if (!function_exists('tanggal_id')) {
    /**
     * Format tanggal ke Indonesia: "27 Jan 2024" atau "27 Jan 2024 10:00:00".
     */
    function tanggal_id($dateString, $with_time = true, $with_wita = false)
    {
        if (empty($dateString) || $dateString === '0000-00-00'
            || $dateString === '0000-00-00 00:00:00' || $dateString === 'null') {
            return '';
        }
        $bulan = [1 => 'Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];

        $date = DateTime::createFromFormat('Y-m-d H:i:s', (string) $dateString);
        if (!$date) {
            $date = DateTime::createFromFormat('Y-m-d', (string) $dateString);
        }
        if (!$date) {
            return (string) $dateString;
        }
        $out = $date->format('d') . ' ' . $bulan[(int) $date->format('n')] . ' ' . $date->format('Y');
        if ($with_time && $date->format('H:i:s') !== '00:00:00' && strlen((string) $dateString) > 10) {
            $out .= ' ' . $date->format('H:i:s');
        }
        return $with_wita && $out !== '' ? $out . ' WITA' : $out;
    }
}

// Alias kompatibilitas untuk kode lama.
if (!function_exists('formatDateIndonesian')) {
    function formatDateIndonesian($dateString)
    {
        return tanggal_id($dateString, true, false);
    }
}
if (!function_exists('formatTanggalIndonesia')) {
    function formatTanggalIndonesia($dateString)
    {
        return tanggal_id($dateString, true, false);
    }
}

if (!function_exists('clean_filename')) {
    /** Sanitasi string agar aman dipakai sebagai nama file. */
    function clean_filename($string)
    {
        $string = preg_replace('/[^A-Za-z0-9\-\s]/', '', (string) $string);
        $string = str_replace(' ', '-', $string);
        $string = preg_replace('/-+/', '-', $string);
        return strtolower(trim($string, '-'));
    }
}

if (!function_exists('rupiah')) {
    /** Format angka menjadi "Rp 1.234.567". */
    function rupiah($number, $prefix = 'Rp ')
    {
        return $prefix . number_format((float) $number, 0, ',', '.');
    }
}

if (!function_exists('json_response')) {
    /** Kirim response JSON standar: success|error|validation_error|info. */
    function json_response($status, $message = '', array $extra = [])
    {
        $CI = &get_instance();
        $CI->output->set_content_type('application/json');
        echo json_encode(array_merge(['status' => $status, 'message' => $message], $extra));
    }
}

if (!function_exists('sipagu_url')) {
    /**
     * URL absolut sub-aplikasi SIPAGU (Kelola Keuangan) di /agrotrace/sipagu/.
     */
    function sipagu_url($path = '')
    {
        return base_url('sipagu/') . ltrim($path, '/');
    }
}

if (!function_exists('portal_url')) {
    /** URL aplikasi utama AgroTrace (/agrotrace/) — beranda & login utama. */
    function portal_url($path = '')
    {
        return base_url($path);
    }
}

if (!function_exists('agro_role_labels')) {
    /** Label peran SIPAGU untuk ditampilkan di sidebar/topbar. */
    function agro_role_labels()
    {
        $CI = &get_instance();
        $roles = $CI->session->userdata('sipagu_roles');
        $map = [
            'bendahara' => 'Bendahara',
            'pumk' => 'PUMK',
            'penanggung_jawab' => 'Penanggung Jawab',
            'kabalai' => 'Kepala Balai',
            'ppk' => 'PPK',
            'administrator' => 'Administrator',
        ];
        $out = [];
        if (is_array($roles)) {
            foreach ($roles as $r) {
                if (isset($map[$r])) {
                    $out[] = $map[$r];
                }
            }
        }
        if (!$out) {
            $single = (string) $CI->session->userdata('namaRole');
            if ($single !== '') {
                $out[] = $single;
            }
        }
        return $out;
    }
}

if (!function_exists('agro_icon')) {
    /** Ikon garis (inline SVG) yang sama dengan sistem ikon SIPAGU. */
    function agro_icon($name, $size = 18, $class = '')
    {
        static $icons = [
            'dashboard' => '<rect x="3" y="3" width="7" height="9" rx="1.6"/><rect x="14" y="3" width="7" height="5" rx="1.6"/><rect x="14" y="12" width="7" height="9" rx="1.6"/><rect x="3" y="16" width="7" height="5" rx="1.6"/>',
            'wallet' => '<path d="M3 7a2 2 0 0 1 2-2h12"/><path d="M3 7v11a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-3"/><path d="M21 9h-5a4 4 0 0 0 0 8h5V9z"/><path d="M16 13h.01"/>',
            'layers' => '<path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 17l9 5 9-5"/>',
            'fileText' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M9 13h6M9 17h6M9 9h1.5"/>',
            'upload' => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m17 8-5-5-5 5M12 3v12"/>',
            'bookOpen' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/><path d="M9 7h7M9 11h7"/>',
            'pieChart' => '<path d="M21.2 15.9A10 10 0 1 1 8 2.8"/><path d="M22 12A10 10 0 0 0 12 2v10Z"/>',
            'send' => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
            'inbox' => '<path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.5 5.1 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.5-6.9A2 2 0 0 0 16.8 4H7.2a2 2 0 0 0-1.7 1.1Z"/>',
            'map' => '<path d="M3 6l6-3 6 3 6-3v15l-6 3-6-3-6 3V6Z"/><path d="M9 3v15M15 6v15"/>',
            'package' => '<path d="m7.5 4.3 9 5.2"/><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><path d="M3.3 7 12 12l8.7-5M12 22V12"/>',
            'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2.5"/><path d="M16 3v4M8 3v4M3 10h18"/>',
            'clipboard' => '<rect x="5" y="4" width="14" height="17" rx="2.2"/><path d="M9 4V3a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v1"/><path d="M9 10h6M9 14h6M9 18h3.5"/>',
            'folder' => '<path d="M3 7a2 2 0 0 1 2-2h4l2 3h8a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>',
            'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
            'logOut' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="m16 17 5-5-5-5M21 12H9"/>',
            'key' => '<circle cx="7.5" cy="15.5" r="4.5"/><path d="m10.7 12.3 8.3-8.3M16 7l3 3M13.5 9.5l2 2"/>',
            'chevronDown' => '<path d="m6 9 6 6 6-6"/>',
            'arrowRight' => '<path d="M5 12h14M13 6l6 6-6 6"/>',
            'arrowLeft' => '<path d="M19 12H5M11 18l-6-6 6-6"/>',
            'arrowUpRight' => '<path d="M7 17 17 7M8 7h9v9"/>',
            'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
            'x' => '<path d="M18 6 6 18M6 6l12 12"/>',
            'plus' => '<path d="M12 5v14M5 12h14"/>',
            'check' => '<path d="m5 12 5 5L20 7"/>',
            'checkCircle' => '<path d="M21.8 10A10 10 0 1 1 17 3.3"/><path d="m9 11 3 3L22 4"/>',
            'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/>',
            'alertTriangle' => '<path d="M10.3 3.9 2.4 17.3a2 2 0 0 0 1.7 3h15.8a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4M12 17h.01"/>',
            'helpCircle' => '<circle cx="12" cy="12" r="10"/><path d="M9.2 9a2.9 2.9 0 0 1 5.6 1c0 2-2.8 2.4-2.8 4"/><path d="M12 17.5h.01"/>',
            'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.2 2"/>',
            'leaf' => '<path d="M11 20A7 7 0 0 1 4 13c0-5 4-9 16-9 0 10-4 15-9 16Z"/><path d="M4 21c3-6 7-9 12-11"/>',
            'receipt' => '<path d="M6 2h12a1 1 0 0 1 1 1v19l-2.5-1.6L14 22l-2-1.6L10 22l-2.5-1.6L5 22V3a1 1 0 0 1 1-1Z"/><path d="M9 7h6M9 11h6M9 15h4"/>',
            'trendingUp' => '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
            'landmark' => '<path d="M3 22h18M6 18v-7M10 18v-7M14 18v-7M18 18v-7M12 2 3 7h18z"/>',
            'userCheck' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/>',
            'dot' => '<circle cx="12" cy="12" r="4" fill="currentColor" stroke="none"/>',
        ];
        $path = isset($icons[$name]) ? $icons[$name] : $icons['dot'];
        return '<svg class="agro-icon ' . html_escape($class) . '" width="' . (int) $size . '" height="' . (int) $size
            . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
            . $path . '</svg>';
    }
}

if (!function_exists('agro_logo_svg')) {
    /** Logo mark AgroTrace (daun + lahan), senada dengan logo SIPAGU. */
    function agro_logo_svg()
    {
        return '<svg viewBox="0 0 48 48" width="46" height="46" role="img" aria-label="AgroTrace">'
            . '<rect width="48" height="48" rx="14" fill="#23563b"/>'
            . '<path d="M24 37V21" stroke="#E7EFCF" stroke-width="2.8" stroke-linecap="round"/>'
            . '<path d="M24 27c-7.5-.6-12-4.4-12.5-11.8 7 .4 11.8 4.2 12.5 11.8Z" fill="#C6DB8A"/>'
            . '<path d="M24 22c.6-7.2 5.2-11 12.5-11.5-.4 7.3-5 11.2-12.5 11.5Z" fill="#D7A24A"/>'
            . '<path d="M17 38h14" stroke="#E7EFCF" stroke-width="2.6" stroke-linecap="round"/>'
            . '</svg>';
    }
}

if (!function_exists('agro_view_switch')) {
    /**
     * Data widget switch mode peran di sidebar (hanya akun administrator + peran lain).
     * @return array{active:string,modes:array,csrf:string,url:string}|null
     */
    function agro_view_switch()
    {
        $CI = &get_instance();
        if (! $CI->session->userdata('can_switch_view')) {
            return null;
        }
        $modes = $CI->session->userdata('view_modes');
        if (! is_array($modes) || count($modes) < 2) {
            return null;
        }
        return [
            'active' => (string) $CI->session->userdata('view_role'),
            'modes'  => $modes,
            'csrf'   => (string) $CI->session->userdata('sipagu_csrf'),
            'url'    => sipagu_url('api/index.php?action=auth.switchRole'),
        ];
    }
}

if (!function_exists('agro_access')) {
    /**
     * Hak akses efektif pengguna berdasarkan peran SIPAGU di sesi:
     *  - administrator     : akses penuh (Kelola Keuangan + seluruh Kelola Pengajuan)
     *  - bendahara         : Kelola Pengajuan penuh (Proses Pengajuan & Laporan)
     *  - pumk              : Kelola Keuangan + Kelola Pengajuan sesuai kegiatan yang dipegang (pumkid)
     *  - penanggung_jawab  : Kelola Pengajuan sesuai kegiatan yang dipegang (pjid)
     */
    function agro_access($refresh = false)
    {
        static $acc = null;
        if ($acc !== null && ! $refresh) {
            return $acc;
        }
        $CI = &get_instance();
        $uid = (int) $CI->session->userdata('id');
        $roles = $CI->session->userdata('sipagu_roles');
        if (! is_array($roles) || ! $roles) {
            $idRole = (int) $CI->session->userdata('idRole');
            $map = [1 => ['administrator', 'bendahara'], 2 => ['penanggung_jawab'], 3 => ['pumk'], 4 => ['bendahara'], 7 => ['ppk']];
            $roles = isset($map[$idRole]) ? $map[$idRole] : [];
        }
        $roles = array_values(array_unique(array_map('strval', $roles)));
        $has = function ($r) use ($roles) { return in_array($r, $roles, true); };

        $isAdmin = $has('administrator');
        $isBendahara = $has('bendahara');
        $isPumk = $has('pumk');
        $isPj = $has('penanggung_jawab');
        $isKabalai = $has('kabalai');
        $isPpk = $has('ppk');
        $canProcess = $isAdmin || $isBendahara;
        $canKeuangan = $isAdmin || $isBendahara || $isPumk || $isKabalai || $isPpk;
        $canKeuanganEdit = $isAdmin || $isBendahara || $isPumk || $isKabalai;
        $canViewAll = $canProcess || $isKabalai || $isPpk;
        $scoped = ! $canViewAll && ($isPumk || $isPj);

        $held = [];
        $ids = [];
        $names = [];
        if ($scoped && $uid > 0) {
            $conds = [];
            if ($isPumk) { $conds[] = 'k.pumkid = ' . $uid; }
            if ($isPj) { $conds[] = 'k.pjid = ' . $uid; }
            if ($conds) {
                $rows = $CI->db->query(
                    'SELECT k.id, k.kode, k.nama, k.tahun, k.pjid, k.pumkid, k.pagu, k.asal, k.penanggung_jawab, u.nama AS pj_user_nama
                     FROM kegiatan k LEFT JOIN `user` u ON u.id = k.pjid
                     WHERE (' . implode(' OR ', $conds) . ')
                     ORDER BY (k.pagu > 0) DESC, k.kode ASC, k.id ASC'
                )->result();
                foreach ($rows as $row) {
                    $held[] = $row;
                    $ids[] = (string) $row->id;
                    $names[] = (string) $row->nama;
                }
            }
        }
        $scopeMode = $canViewAll ? 'all' : ($scoped ? 'held' : 'none');

        $acc = [
            'user_id'            => $uid,
            'roles'              => $roles,
            'is_admin'           => $isAdmin,
            'is_bendahara'       => $isBendahara,
            'is_pumk'            => $isPumk,
            'is_pj'              => $isPj,
            'is_kabalai'         => $isKabalai,
            'is_ppk'             => $isPpk,
            'can_process'        => $canProcess,
            'can_keuangan'       => $canKeuangan,
            'can_keuangan_edit'  => $canKeuanganEdit,
            'scope_pumk'         => $isPumk && ! $isAdmin && ! $isBendahara && ! $isKabalai && ! $isPpk,
            'can_view_all'       => $canViewAll,
            'is_scoped'          => $scoped,
            'scope_mode'         => $scopeMode,
            'held_kegiatan'      => $held,
            'held_kegiatan_ids'  => array_values(array_unique($ids)),
            'held_kegiatan_names'=> array_values(array_unique($names)),
        ];
        return $acc;
    }
}

if (!function_exists('agro_scope_sql')) {
    /**
     * Kondisi SQL (untuk tabel surat beralias $alias) sesuai cakupan pengguna:
     *  - Administrator/Bendahara/Kepala Balai/PPK: semua surat (1=1)
     *  - PUMK/PJ: surat yang terkait kegiatan yang dipegang (nama kegiatan,
     *    pengajuan SIPAGU tertaut, atau penugasan langsung pumkid/pjid).
     *  - lainnya: tidak ada data (1=0)
     */
    function agro_scope_sql($alias = 'surat')
    {
        $acc = agro_access();
        if ($acc['scope_mode'] === 'all') {
            return '1=1';
        }
        if ($acc['scope_mode'] !== 'held') {
            return '1=0';
        }
        $CI = &get_instance();
        $db = $CI->db;
        $uid = (int) $acc['user_id'];
        $parts = [];
        if ($acc['is_pj'] && $uid > 0) {
            $parts[] = $alias . '.pjid = ' . $uid;
        }
        if ($acc['is_pumk'] && $uid > 0) {
            $parts[] = $alias . '.pumkid = ' . $uid;
        }
        if (! empty($acc['held_kegiatan_names'])) {
            $quoted = [];
            foreach ($acc['held_kegiatan_names'] as $nama) {
                $quoted[] = $db->escape($nama);
            }
            $parts[] = $alias . '.kegiatan IN (' . implode(', ', $quoted) . ')';
        }
        if (! empty($acc['held_kegiatan_ids'])) {
            $quoted = [];
            foreach ($acc['held_kegiatan_ids'] as $kid) {
                $quoted[] = $db->escape($kid);
            }
            $parts[] = $alias . '.sipagu_pengajuan_id IN (SELECT p.id FROM pengajuan p WHERE p.kegiatan_id IN (' . implode(', ', $quoted) . '))';
        }
        return $parts ? '(' . implode(' OR ', $parts) . ')' : '1=0';
    }
}

if (!function_exists('agro_surat_accessible')) {
    /** Apakah surat (objek atau ID) boleh diakses pengguna saat ini? */
    function agro_surat_accessible($surat)
    {
        $acc = agro_access();
        if ($acc['scope_mode'] === 'all') {
            return true;
        }
        if ($acc['scope_mode'] !== 'held') {
            return false;
        }
        $id = is_object($surat) ? (int) (isset($surat->id) ? $surat->id : 0) : (int) $surat;
        if ($id <= 0) {
            return false;
        }
        $CI = &get_instance();
        $row = $CI->db->query('SELECT s.id FROM surat s WHERE s.id = ? AND ' . agro_scope_sql('s') . ' LIMIT 1', [$id])->row();
        return ! empty($row);
    }
}

if (!function_exists('agro_can_edit_pengajuan')) {
    /** Boleh mengedit data surat / upload SPJ: Admin, Bendahara, PUMK (kegiatan sendiri), Kepala Balai. PPK tidak. */
    function agro_can_edit_pengajuan()
    {
        $acc = agro_access();
        return ! empty($acc['can_process']) || ! empty($acc['is_pumk']) || ! empty($acc['is_kabalai']);
    }
}

if (!function_exists('agro_require_process')) {
    /** Batasi halaman/aksi Proses Pengajuan hanya untuk Bendahara & Administrator. */
    function agro_require_process()
    {
        $acc = agro_access();
        if ($acc['can_process']) {
            return $acc;
        }
        $CI = &get_instance();
        $accept = isset($_SERVER['HTTP_ACCEPT']) ? (string) $_SERVER['HTTP_ACCEPT'] : '';
        $xrw = isset($_SERVER['HTTP_X_REQUESTED_WITH']) ? strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) : '';
        if ($xrw === 'xmlhttprequest' || stripos($accept, 'application/json') !== false) {
            $CI->output->set_status_header(403)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status'  => 'error',
                    'message' => 'Hanya Bendahara dan Administrator yang dapat mengakses Proses Pengajuan.',
                ]));
            exit;
        }
        $CI->session->set_flashdata('error', 'Halaman Proses Pengajuan hanya dapat diakses oleh Bendahara dan Administrator.');
        redirect('beranda');
    }
}

if (!function_exists('agro_can_laporan')) {
    /** Laporan pengajuan: Admin/Bendahara (semua data) + PUMK/PJ (hanya kegiatan yang dipegang). */
    function agro_can_laporan()
    {
        $acc = agro_access();
        return ! empty($acc['can_process']) || ! empty($acc['is_pumk']) || ! empty($acc['is_pj']);
    }
}

if (!function_exists('agro_require_admin')) {
    /** Batasi halaman/aksi hanya untuk Administrator (sesuai mode peran aktif). */
    function agro_require_admin()
    {
        $acc = agro_access();
        if (! empty($acc['is_admin'])) {
            return $acc;
        }
        $CI = &get_instance();
        $accept = isset($_SERVER['HTTP_ACCEPT']) ? (string) $_SERVER['HTTP_ACCEPT'] : '';
        $xrw = isset($_SERVER['HTTP_X_REQUESTED_WITH']) ? strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) : '';
        if ($xrw === 'xmlhttprequest' || stripos($accept, 'application/json') !== false) {
            $CI->output->set_status_header(403)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status'  => 'error',
                    'message' => 'Menu SKP Fungsional hanya dapat diakses oleh Administrator.',
                ]));
            exit;
        }
        $CI->session->set_flashdata('error', 'Menu SKP Fungsional hanya dapat diakses oleh Administrator.');
        redirect('beranda');
    }
}

if (!function_exists('agro_require_laporan')) {
    /** Batasi halaman/aksi Laporan sesuai peran (data tetap dibatasi agro_scope_sql untuk PUMK/PJ). */
    function agro_require_laporan()
    {
        $acc = agro_access();
        if (agro_can_laporan()) {
            return $acc;
        }
        $CI = &get_instance();
        $accept = isset($_SERVER['HTTP_ACCEPT']) ? (string) $_SERVER['HTTP_ACCEPT'] : '';
        $xrw = isset($_SERVER['HTTP_X_REQUESTED_WITH']) ? strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) : '';
        if ($xrw === 'xmlhttprequest' || stripos($accept, 'application/json') !== false) {
            $CI->output->set_status_header(403)
                ->set_content_type('application/json')
                ->set_output(json_encode([
                    'status'  => 'error',
                    'message' => 'Anda tidak memiliki hak akses ke Laporan Pengajuan.',
                ]));
            exit;
        }
        $CI->session->set_flashdata('error', 'Anda tidak memiliki hak akses ke halaman Laporan.');
        redirect('beranda');
    }
}

if (!function_exists('menu_items')) {
    /**
     * Satu-satunya definisi menu AgroTrace (dinamis per peran hasil pemetaan SIPAGU).
     *
     * Struktur: daftar grup; tiap grup punya label (boleh null), module (penanda
     * modul hijau/kuning), dan items. Item berisi label, icon, url, external.
     * Modul Kelola Keuangan & Beranda mengarah ke portal SIPAGU (SSO);
     * modul Kelola Pengajuan tetap di AgroTrace.
     */
    function menu_items()
    {
        $acc = agro_access();
        $isAdmin = (bool) $acc['is_admin'];
        $canProcess = (bool) $acc['can_process'];
        $canKeuangan = (bool) $acc['can_keuangan'];

        $keuangan = $canKeuangan ? [
            ['label' => 'Kegiatan & RAB', 'icon' => 'layers', 'url' => sipagu_url('#/kegiatan'), 'external' => true],
            ['label' => 'Pengajuan Anggaran', 'icon' => 'fileText', 'url' => sipagu_url('#/pengajuan'), 'external' => true],
            ['label' => 'Rekap & Laporan', 'icon' => 'bookOpen', 'url' => sipagu_url('#/rekap'), 'external' => true],
        ] : [];

        // Ringkasan Pengajuan sudah dipadukan ke Beranda utama.
        $pengajuan = [];
        if ($canProcess) {
            $pengajuan[] = ['label' => 'Input Pengajuan', 'icon' => 'plus', 'url' => 'inputpengajuan', 'key' => 'inputpengajuan'];
            $pengajuan[] = ['label' => 'Proses Pengajuan', 'icon' => 'send', 'url' => 'pengajuan', 'key' => 'pengajuan'];
        }
        $pengajuan[] = ['label' => 'Perjalanan Dinas', 'icon' => 'map', 'url' => 'dinas', 'key' => 'dinas'];
        $pengajuan[] = ['label' => 'Belanja Barang', 'icon' => 'package', 'url' => 'ndinas', 'key' => 'ndinas'];
        if (agro_can_laporan()) {
            $pengajuan[] = ['label' => 'Laporan', 'icon' => 'clipboard', 'url' => 'laporan/bulanan', 'key' => 'laporan'];
        }

        $groups = [
            [
                'label' => null,
                'items' => [
                    ['label' => 'Beranda', 'icon' => 'dashboard', 'url' => portal_url(''), 'external' => true, 'key' => 'beranda'],
                ],
            ],
        ];
        if ($canKeuangan) {
            $groups[] = ['label' => 'Kelola Keuangan', 'module' => 'keuangan', 'items' => $keuangan];
        }
        $groups[] = ['label' => 'Kelola Pengajuan', 'module' => 'pengajuan', 'items' => $pengajuan];
        if ($isAdmin) {
            $groups[] = [
                'label' => 'Administrasi',
                'items' => [
                    ['label' => 'SKP Fungsional', 'icon' => 'fileText', 'url' => 'skp', 'key' => 'skp'],
                    ['label' => 'Manajemen User', 'icon' => 'users', 'url' => sipagu_url('#/users'), 'external' => true],
                ],
            ];
        }

        return $groups;
    }
}

if (!function_exists('rentang_hari')) {
    /** Jumlah hari inklusif antara dua tanggal Y-m-d (min. 1 bila valid). */
    function rentang_hari($mulai, $selesai)
    {
        $a = strtotime((string) $mulai);
        $b = strtotime((string) $selesai);
        if (!$a || !$b || $b < $a) {
            return 0;
        }
        return (int) floor(($b - $a) / 86400) + 1;
    }
}

if (!function_exists('require_roles')) {
    /**
     * Batasi akses controller ke idRole tertentu (AgroTrace: 1=Administrator,
     * 2=PJ, 3=PUMK, 4=Bendahara, 5=KBB, 6=Kabag).
     */
    function require_roles($allowed)
    {
        $CI = &get_instance();
        $role = $CI->session->userdata('idRole');
        if (!in_array((string) $role, (array) $allowed, true)) {
            $CI->session->set_flashdata('error', 'Anda tidak memiliki hak akses untuk halaman tersebut.');
            redirect('beranda');
        }
    }
}
