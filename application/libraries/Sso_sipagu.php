<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * SSO AgroTrace ← SIPAGU (single sign-on & single sign-out).
 *
 * Dijalankan pada hook `pre_system` (sebelum session CodeIgniter dimulai):
 *  1. Membaca cookie `sipagu_session` (sesi PHP milik SIPAGU).
 *  2. Memvalidasi user_id ke tabel `user` + `user_roles` (database dbtrace, is_active = 1).
 *  3. Memetakan peran SIPAGU ke peran AgroTrace, lalu menyimpan hasilnya di
 *     $GLOBALS['agro_sso'] untuk dipakai MY_Controller saat menyinkronkan sesi CI.
 *
 * Tidak ada sesi CI yang ditulis di sini. Bila cookie tidak ada / user nonaktif,
 * $GLOBALS['agro_sso']['valid'] = FALSE dan MY_Controller mengarahkan pengguna
 * kembali ke halaman login SIPAGU.
 */
class Sso_sipagu
{
    /** Nama peran AgroTrace berdasarkan idRole. */
    const ROLE_NAMES = [
        1 => 'Administrator',
        2 => 'PJ',
        3 => 'PUMK',
        4 => 'Bendahara',
        5 => 'KBB',
        6 => 'Kabag',
        7 => 'PPK',
    ];

    /** Peran SIPAGU yang dikenal (sama dengan SIPAGU_ROLES di sipagu/src/auth.php). */
    const SIPAGU_ROLES = ['bendahara', 'pumk', 'penanggung_jawab', 'kabalai', 'ppk', 'administrator'];

    /**
     * Baca konfigurasi integrasi tanpa bergantung pada Config CI
     * (dipanggil sebelum controller / autoload berjalan).
     */
    public static function config()
    {
        $config = [];
        include APPPATH . 'config/integration.php';
        return $config;
    }

    /** Hook pre_system: baca & validasi sesi SIPAGU. */
    public static function boot()
    {
        $GLOBALS['agro_sso'] = ['checked' => TRUE, 'valid' => FALSE, 'reason' => 'no_session'];

        $cfg = self::config();
        $sessionName = isset($cfg['sipagu_session_name']) ? $cfg['sipagu_session_name'] : 'sipagu_session';
        $sid = isset($_COOKIE[$sessionName]) ? $_COOKIE[$sessionName] : '';
        if (! is_string($sid) || ! preg_match('/^[A-Za-z0-9,\-]{16,256}$/', $sid)) {
            return;
        }

        $sipaguSession = self::read_sipagu_session($sessionName, $sid);
        $sipaguUserId = (int) $sipaguSession['user_id'];
        if (! $sipaguUserId) {
            $GLOBALS['agro_sso']['reason'] = 'not_logged_in';
            return;
        }

        try {
            $db = $cfg['sipagu_db'];
            $dsn = 'mysql:host=' . $db['hostname'] . ';port=' . $db['port']
                . ';dbname=' . $db['database'] . ';charset=' . $db['charset'];
            $pdo = new PDO($dsn, $db['username'], $db['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_TIMEOUT            => 3,
            ]);

            $stmt = $pdo->prepare('SELECT id, nama, username, idRole, is_active FROM `user` WHERE id = ? LIMIT 1');
            $stmt->execute([$sipaguUserId]);
            $user = $stmt->fetch();
            if (! $user || (int) $user['is_active'] !== 1) {
                $GLOBALS['agro_sso']['reason'] = 'user_inactive';
                return;
            }

            $stmt = $pdo->prepare('SELECT role FROM user_roles WHERE user_id = ?');
            $stmt->execute([$sipaguUserId]);
            $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
            if (! $roles) {
                $roles = self::sipagu_roles_from_idrole(isset($user['idRole']) ? $user['idRole'] : 2);
            }
            $roles = self::normalize_sipagu_roles($roles);
            $viewState = self::view_role_state($roles, isset($sipaguSession['view_role']) ? $sipaguSession['view_role'] : '');
            $effectiveRoles = $viewState['effective'];
            $mapped = self::map_roles($effectiveRoles);

            $primary = (int) $mapped['primary'];
            $ids = array_map('strval', $mapped['ids']);

            $GLOBALS['agro_sso'] = [
                'checked'         => TRUE,
                'valid'           => TRUE,
                'sipagu_user_id'  => (int) $user['id'],
                'nama'            => (string) $user['nama'],
                'username'        => (string) $user['username'],
                'sipagu_roles'    => $effectiveRoles,
                'all_sipagu_roles'=> $roles,
                'view_role'       => $viewState['active'],
                'can_switch_view' => !empty($viewState['can_switch']),
                'view_modes'      => $viewState['modes'],
                'sipagu_csrf'     => isset($sipaguSession['csrf_token']) ? (string) $sipaguSession['csrf_token'] : '',
                'agro_roles'      => $ids,
                'idRole'          => (string) $primary,
                'namaRole'        => isset(self::ROLE_NAMES[$primary]) ? self::ROLE_NAMES[$primary] : 'Pengguna',
                'tahun_anggaran'  => (int) $sipaguSession['tahun_anggaran'],
            ];
        } catch (Throwable $e) {
            $GLOBALS['agro_sso']['reason'] = 'sipagu_db_error';
            error_log('[AgroTrace SSO] ' . $e->getMessage());
        }
    }

    /**
     * Baca session PHP milik SIPAGU lalu tutup kembali tanpa mengubah isinya.
     * Sesi CI belum dimulai pada tahap ini sehingga aman berganti nama sesi.
     */
    private static function read_sipagu_session($name, $sid)
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        $prevName = session_name();
        session_name($name);
        session_id($sid);
        $started = @session_start(['read_and_close' => TRUE]);
        $uid = ($started && isset($_SESSION['user_id'])) ? (int) $_SESSION['user_id'] : 0;
        $tahun = ($started && isset($_SESSION['tahun_anggaran'])) ? (int) $_SESSION['tahun_anggaran'] : 0;
        $viewRole = ($started && isset($_SESSION['view_role'])) ? (string) $_SESSION['view_role'] : '';
        $csrfToken = ($started && isset($_SESSION['csrf_token'])) ? (string) $_SESSION['csrf_token'] : '';

        // Bersihkan jejak sesi SIPAGU agar CodeIgniter memulai sesi `ci_session` dari cookie-nya sendiri.
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            @session_write_close();
        }
        session_id('');
        session_name($prevName ? $prevName : 'PHPSESSID');

        return [
            'user_id'        => $uid,
            'tahun_anggaran' => $tahun,
            'view_role'      => $viewRole,
            'csrf_token'     => $csrfToken,
        ];
    }

    /** Label peran SIPAGU untuk mode tampilan. */
    public static function role_label($role)
    {
        $labels = [
            'bendahara'        => 'Bendahara',
            'pumk'             => 'PUMK',
            'penanggung_jawab' => 'Penanggung Jawab',
            'kabalai'          => 'Kepala Balai',
            'ppk'              => 'PPK',
            'administrator'    => 'Administrator',
        ];
        $key = strtolower(trim((string) $role));
        if ($key === 'admin') {
            $key = 'administrator';
        }
        return isset($labels[$key]) ? $labels[$key] : ucfirst($key);
    }

    /**
     * Mode peran (sama dengan SIPAGU sipagu_view_role_state):
     *  - akun dengan `administrator` + peran lain: default non-admin (prioritas PUMK),
     *    dapat beralih ke Administrator; mode aktif membatasi peran efektif.
     *  - akun hanya `administrator`: otomatis Administrator tanpa switch.
     *  - akun tanpa `administrator`: semua peran aktif seperti biasa.
     */
    public static function view_role_state(array $allRoles, $storedRole = null)
    {
        $all = self::normalize_sipagu_roles($allRoles);
        $hasAdmin = in_array('administrator', $all, TRUE);
        $nonAdmin = array_values(array_filter($all, function ($r) { return $r !== 'administrator'; }));
        if (! $hasAdmin || ! $nonAdmin) {
            return [
                'can_switch' => FALSE,
                'modes'      => [],
                'default'    => NULL,
                'active'     => NULL,
                'effective'  => $all,
            ];
        }
        $preferred = ['pumk', 'bendahara', 'penanggung_jawab', 'kabalai', 'ppk'];
        $default = $nonAdmin[0];
        foreach ($preferred as $cand) {
            if (in_array($cand, $nonAdmin, TRUE)) {
                $default = $cand;
                break;
            }
        }
        $ordered = [$default];
        foreach ($nonAdmin as $r) {
            if ($r !== $default) {
                $ordered[] = $r;
            }
        }
        $ordered[] = 'administrator';
        $modes = [];
        foreach ($ordered as $r) {
            $modes[] = ['role' => $r, 'label' => self::role_label($r)];
        }
        $valid = array_map(function ($m) { return $m['role']; }, $modes);
        $stored = strtolower(trim((string) $storedRole));
        $active = in_array($stored, $valid, TRUE) ? $stored : $default;
        return [
            'can_switch' => TRUE,
            'modes'      => $modes,
            'default'    => $default,
            'active'     => $active,
            'effective'  => [$active],
        ];
    }

    /** Peran SIPAGU bawaan untuk pengguna lama (berdasarkan idRole AgroTrace). */
    public static function sipagu_roles_from_idrole($idRole)
    {
        $map = [
            1 => ['administrator', 'bendahara'],
            2 => ['penanggung_jawab'],
            3 => ['pumk'],
            4 => ['bendahara'],
            7 => ['ppk'],
        ];
        $idRole = (int) $idRole;
        return isset($map[$idRole]) ? $map[$idRole] : ['penanggung_jawab'];
    }

    /** Normalisasi daftar peran SIPAGU (sama seperti sipagu_roles_sorted). */
    public static function normalize_sipagu_roles(array $roles)
    {
        $clean = [];
        foreach ($roles as $r) {
            $r = strtolower(trim((string) $r));
            if ($r === 'admin') {
                $r = 'administrator';
            }
            if (in_array($r, self::SIPAGU_ROLES, TRUE)) {
                $clean[$r] = TRUE;
            }
        }
        $ordered = [];
        foreach (self::SIPAGU_ROLES as $r) {
            if (isset($clean[$r])) {
                $ordered[] = $r;
            }
        }
        return $ordered ?: ['bendahara'];
    }

    /**
     * Pemetaan peran SIPAGU → idRole AgroTrace:
     *   administrator, kabalai → Administrator (1)
     *   bendahara              → Bendahara (4)
     *   penanggung_jawab       → PJ (2)
     *   pumk                   → PUMK (3)
     * Peran utama (idRole sesi) memakai prioritas: Administrator > Bendahara > PJ > PUMK.
     * Hak akses menu & data dihitung dari daftar peran (agro_access), bukan hanya idRole.
     */
    public static function map_roles(array $sipaguRoles)
    {
        $map = ['administrator' => 1, 'kabalai' => 1, 'bendahara' => 4, 'penanggung_jawab' => 2, 'ppk' => 7, 'pumk' => 3];
        $ids = [];
        foreach ($sipaguRoles as $r) {
            if (isset($map[$r])) {
                $ids[$map[$r]] = TRUE;
            }
        }
        $ids = array_keys($ids);
        sort($ids);
        if (! $ids) {
            $ids = [2];
        }
        $primary = 3;
        foreach ([1, 4, 2, 7, 3] as $cand) {
            if (in_array($cand, $ids, TRUE)) {
                $primary = $cand;
                break;
            }
        }
        return ['ids' => $ids, 'primary' => $primary];
    }
}
