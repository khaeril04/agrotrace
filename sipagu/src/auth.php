<?php
/**
 * SIPAGU — autentikasi pengguna (sesi PHP + bcrypt + CSRF).
 */

const SIPAGU_BCRYPT_COST = 12;
const SIPAGU_DUMMY_BCRYPT = '$2y$12$QeEvFxnTWV5F2OxMQwxbler0UwYU0u5HK6HEFrrpb0JWnaq7YwpcO';
const SIPAGU_ROLES = ['bendahara', 'pumk', 'penanggung_jawab', 'kabalai', 'ppk', 'administrator'];

function sipagu_tahun_config()
{
    $config = sipagu_config();
    $cfg = isset($config['tahun_anggaran']) && is_array($config['tahun_anggaran']) ? $config['tahun_anggaran'] : [];
    $default = (int) ($cfg['default'] ?? 2026);
    return [
        'default' => $default,
        'min'     => (int) ($cfg['min'] ?? ($default - 2)),
        'max'     => (int) ($cfg['max'] ?? ($default + 2)),
    ];
}

/** Daftar periode anggaran yang dapat dipilih saat login (terbaru → terlama). */
function sipagu_tahun_options()
{
    $c = sipagu_tahun_config();
    if ($c['max'] < $c['min']) {
        return [$c['default']];
    }
    return array_map('intval', range($c['max'], $c['min']));
}

function sipagu_tahun_default()
{
    return (int) sipagu_tahun_config()['default'];
}

/** Periode anggaran aktif pada sesi (default jika belum dipilih). */
function sipagu_tahun_anggaran()
{
    return isset($_SESSION['tahun_anggaran']) ? (int) $_SESSION['tahun_anggaran'] : sipagu_tahun_default();
}

/** Peran SIPAGU bawaan untuk pengguna lama AgroTrace (berdasarkan idRole). */
function sipagu_roles_from_idrole($idRole)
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

function sipagu_normalize_role($role)
{
    $role = strtolower(trim((string) $role));
    if ($role === 'admin') {
        $role = 'administrator';
    }
    return in_array($role, SIPAGU_ROLES, true) ? $role : 'bendahara';
}

function sipagu_roles_sorted(array $roles)
{
    $clean = [];
    foreach ($roles as $role) {
        $clean[sipagu_normalize_role($role)] = true;
    }
    $ordered = [];
    foreach (SIPAGU_ROLES as $role) {
        if (isset($clean[$role])) {
            $ordered[] = $role;
        }
    }
    return $ordered ?: ['bendahara'];
}

function sipagu_user_roles_for(PDO $pdo, $userId, array $fallback = [])
{
    $stmt = $pdo->prepare('SELECT role FROM user_roles WHERE user_id = ?');
    $stmt->execute([(int) $userId]);
    $roles = $stmt->fetchAll(PDO::FETCH_COLUMN);
    if (!$roles) {
        $roles = $fallback;
    }
    return sipagu_roles_sorted($roles);
}

function sipagu_user_is_admin(array $user)
{
    $roles = isset($user['roles']) && is_array($user['roles']) ? $user['roles'] : [($user['role'] ?? '')];
    return in_array('administrator', $roles, true);
}

function sipagu_user_roles(array $user)
{
    $roles = isset($user['roles']) && is_array($user['roles']) ? $user['roles'] : [($user['role'] ?? '')];
    return array_values(array_unique(array_map('strval', $roles)));
}

function sipagu_user_has_role(array $user, $role)
{
    return in_array((string) $role, sipagu_user_roles($user), true);
}

/** Menu Kelola Keuangan: Administrator, Bendahara, PUMK, Kepala Balai, dan PPK (PPK hanya baca). */
function sipagu_user_can_keuangan(array $user)
{
    $roles = sipagu_user_roles($user);
    foreach (['administrator', 'bendahara', 'pumk', 'kabalai', 'ppk'] as $r) {
        if (in_array($r, $roles, true)) {
            return true;
        }
    }
    return false;
}

/** Boleh mengubah data di Kelola Keuangan (PPK hanya melihat / tidak bisa edit). */
function sipagu_user_can_edit_keuangan(array $user)
{
    $roles = sipagu_user_roles($user);
    foreach (['administrator', 'bendahara', 'pumk', 'kabalai'] as $r) {
        if (in_array($r, $roles, true)) {
            return true;
        }
    }
    return false;
}

/** PUMK murni: data Kelola Keuangan dibatasi pada kegiatan yang dipegang (kegiatan.pumkid). */
function sipagu_user_scope_pumk(array $user)
{
    $roles = sipagu_user_roles($user);
    if (!in_array('pumk', $roles, true)) {
        return false;
    }
    foreach (['administrator', 'bendahara', 'kabalai', 'ppk'] as $r) {
        if (in_array($r, $roles, true)) {
            return false;
        }
    }
    return true;
}

/** PPK (tanpa peran edit lain) = hanya baca data keuangan. */
function sipagu_user_is_readonly_keuangan(array $user)
{
    return sipagu_user_can_keuangan($user) && !sipagu_user_can_edit_keuangan($user);
}

/** Tambah/edit/hapus kegiatan hanya untuk Administrator. */
function sipagu_user_can_manage_kegiatan(array $user)
{
    return sipagu_user_is_admin($user);
}

/** Proses pengajuan (surat masuk keuangan) hanya untuk Bendahara dan Administrator. */
function sipagu_user_can_process(array $user)
{
    $roles = sipagu_user_roles($user);
    return in_array('administrator', $roles, true) || in_array('bendahara', $roles, true);
}

function sipagu_require_keuangan(PDO $pdo)
{
    $user = sipagu_current_user($pdo, true);
    if (!$user) {
        throw new SipaguForbiddenException('Sesi Anda telah berakhir. Silakan masuk kembali.');
    }
    if (!sipagu_user_can_keuangan($user)) {
        throw new SipaguForbiddenException('Menu Kelola Keuangan hanya dapat diakses oleh Administrator, Bendahara, PUMK, Kepala Balai, dan PPK.');
    }
    return $user;
}

function sipagu_require_edit_keuangan(PDO $pdo)
{
    $user = sipagu_require_keuangan($pdo);
    if (!sipagu_user_can_edit_keuangan($user)) {
        throw new SipaguForbiddenException('Peran PPK hanya dapat melihat data keuangan dan tidak dapat mengubah data.');
    }
    return $user;
}

/** Pastikan pengguna (PUMK murni) hanya mengakses kegiatan yang dipegangnya. */
function sipagu_require_kegiatan_akses(PDO $pdo, array $user, $kegiatanId)
{
    if (!sipagu_user_scope_pumk($user)) {
        return true;
    }
    $stmt = $pdo->prepare('SELECT pumkid FROM kegiatan WHERE id = ? LIMIT 1');
    $stmt->execute([(string) $kegiatanId]);
    $row = $stmt->fetch();
    if (!$row || (int) $row['pumkid'] !== (int) ($user['id'] ?? 0)) {
        throw new SipaguForbiddenException('Anda hanya dapat mengakses data kegiatan yang Anda pegang sebagai PUMK.');
    }
    return true;
}

function sipagu_require_manage_kegiatan(PDO $pdo)
{
    $user = sipagu_require_edit_keuangan($pdo);
    if (!sipagu_user_can_manage_kegiatan($user)) {
        throw new SipaguForbiddenException('Hanya Administrator yang dapat menambah atau mengubah kegiatan.');
    }
    return $user;
}

function sipagu_require_admin(PDO $pdo)
{
    $user = sipagu_current_user($pdo, true);
    if (!$user) {
        throw new SipaguForbiddenException('Sesi Anda telah berakhir. Silakan masuk kembali.');
    }
    if (!sipagu_user_is_admin($user)) {
        throw new SipaguForbiddenException('Halaman Manajemen User hanya dapat diakses oleh pengguna dengan peran Administrator.');
    }
    return $user;
}

function sipagu_session_start()
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
        || (isset($_SERVER['SERVER_PORT']) && (int) $_SERVER['SERVER_PORT'] === 443);
    session_name('sipagu_session');
    if (PHP_VERSION_ID >= 70300) {
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    } else {
        session_set_cookie_params(0, '/; samesite=Lax', '', $secure, true);
    }
    session_start();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}

/** Label tampilan per peran SIPAGU. */
function sipagu_role_label($role)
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
 * Status mode peran (role switch) untuk akun dengan peran Administrator + peran lain.
 *
 * Aturan:
 *  - Hanya akun yang memiliki peran `administrator` DAN minimal satu peran lain
 *    yang dapat beralih mode.
 *  - Mode awal (default) adalah peran non-administrator (prioritas PUMK), sehingga
 *    menu awal mengikuti peran tersebut (mis. menu PUMK).
 *  - Akun yang hanya memiliki peran `administrator` otomatis memakai mode
 *    Administrator tanpa tombol switch.
 *  - Akun tanpa `administrator` tidak berubah (semua perannya tetap aktif).
 *
 * @return array{can_switch:bool,modes:array,default:?string,active:?string,effective:array}
 */
function sipagu_view_role_state(array $allRoles, $storedRole = null)
{
    $all = sipagu_roles_sorted($allRoles);
    $hasAdmin = in_array('administrator', $all, true);
    $nonAdmin = array_values(array_filter($all, function ($r) { return $r !== 'administrator'; }));
    if (!$hasAdmin || !$nonAdmin) {
        return [
            'can_switch' => false,
            'modes'      => [],
            'default'    => null,
            'active'     => null,
            'effective'  => $all,
        ];
    }

    $preferred = ['pumk', 'bendahara', 'penanggung_jawab', 'kabalai', 'ppk'];
    $default = $nonAdmin[0];
    foreach ($preferred as $cand) {
        if (in_array($cand, $nonAdmin, true)) {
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
        $modes[] = ['role' => $r, 'label' => sipagu_role_label($r)];
    }
    $valid = array_map(function ($m) { return $m['role']; }, $modes);
    $stored = strtolower(trim((string) $storedRole));
    $active = in_array($stored, $valid, true) ? $stored : $default;

    return [
        'can_switch' => true,
        'modes'      => $modes,
        'default'    => $default,
        'active'     => $active,
        'effective'  => [$active],
    ];
}

function sipagu_public_user(array $row, array $roles = null, $viewRole = null)
{
    $all = sipagu_roles_sorted($roles ?: sipagu_roles_from_idrole($row['idRole'] ?? 2));
    $stored = $viewRole !== null ? $viewRole : (isset($_SESSION['view_role']) ? $_SESSION['view_role'] : null);
    $state = sipagu_view_role_state($all, $stored);
    $effective = $state['effective'];
    return [
        'id'             => (int) $row['id'],
        'nama'           => (string) $row['nama'],
        'username'       => (string) $row['username'],
        'role'           => $effective[0],
        'roles'          => $effective,
        'allRoles'       => $all,
        'viewRole'       => $state['active'],
        'defaultViewRole'=> $state['default'],
        'viewModes'      => $state['modes'],
        'canSwitchRole'  => $state['can_switch'],
    ];
}

/**
 * Pengguna yang sedang masuk (atau null). Data diambil ulang dari database
 * agar akun yang dinonaktifkan langsung kehilangan sesi.
 */
function sipagu_current_user(PDO $pdo, $refresh = false)
{
    static $resolved = false;
    static $user = null;
    if ($resolved && !$refresh) {
        return $user;
    }
    $resolved = true;
    $user = null;
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT id, nama, username, idRole, is_active FROM user WHERE id = ? LIMIT 1');
    $stmt->execute([(int) $_SESSION['user_id']]);
    $row = $stmt->fetch();
    if (!$row || (int) $row['is_active'] !== 1) {
        unset($_SESSION['user_id']);
        return null;
    }
    $allRoles = sipagu_user_roles_for($pdo, (int) $row['id'], sipagu_roles_from_idrole($row['idRole'] ?? 2));
    $user = sipagu_public_user($row, $allRoles);
    if (!empty($user['canSwitchRole'])) {
        if (!isset($_SESSION['view_role']) || $_SESSION['view_role'] !== $user['viewRole']) {
            $_SESSION['view_role'] = $user['viewRole'];
        }
    } else {
        unset($_SESSION['view_role']);
    }
    return $user;
}

function sipagu_csrf_valid()
{
    $token = isset($_SERVER['HTTP_X_CSRF_TOKEN']) ? (string) $_SERVER['HTTP_X_CSRF_TOKEN'] : '';
    $sessionToken = isset($_SESSION['csrf_token']) ? (string) $_SESSION['csrf_token'] : '';
    return $sessionToken !== '' && $token !== '' && hash_equals($sessionToken, $token);
}

function sipagu_auth_status(PDO $pdo)
{
    $user = sipagu_current_user($pdo);
    return [
        'authenticated' => $user !== null,
        'user'          => $user,
        'csrfToken'     => isset($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : null,
        'tahunOptions'  => sipagu_tahun_options(),
        'tahunDefault'  => sipagu_tahun_default(),
        'tahunAnggaran' => sipagu_tahun_anggaran(),
    ];
}

function sipagu_auth_login(PDO $pdo, array $b)
{
    $username = trim((string) ($b['username'] ?? ''));
    $password = (string) ($b['password'] ?? '');
    $tahun = (int) ($b['tahun'] ?? 0);
    if (!in_array($tahun, sipagu_tahun_options(), true)) {
        $tahun = sipagu_tahun_default();
    }

    $lockedUntil = (int) ($_SESSION['login_locked_until'] ?? 0);
    if ($lockedUntil > time()) {
        $wait = max(1, $lockedUntil - time());
        throw new SipaguValidationException(['Terlalu banyak percobaan masuk yang gagal. Coba lagi dalam ' . $wait . ' detik.']);
    }

    if ($username === '' || $password === '') {
        throw new SipaguValidationException(['Username dan kata sandi wajib diisi.']);
    }

    $stmt = $pdo->prepare('SELECT * FROM user WHERE LOWER(username) = LOWER(?) LIMIT 1');
    $stmt->execute([$username]);
    $row = $stmt->fetch() ?: null;

    // Selalu jalankan bcrypt verify agar waktu respons tidak membocorkan keberadaan username.
    $hash = $row ? (string) $row['password'] : SIPAGU_DUMMY_BCRYPT;
    $verified = password_verify($password, $hash);

    if (!$row || !$verified || (int) $row['is_active'] !== 1) {
        $fails = (int) ($_SESSION['login_fail_count'] ?? 0) + 1;
        if ($fails >= 5) {
            $_SESSION['login_locked_until'] = time() + 30;
            $_SESSION['login_fail_count'] = 0;
        } else {
            $_SESSION['login_fail_count'] = $fails;
        }
        throw new SipaguValidationException(['Username atau kata sandi salah.']);
    }

    if (password_needs_rehash($hash, PASSWORD_BCRYPT, ['cost' => SIPAGU_BCRYPT_COST])) {
        $newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => SIPAGU_BCRYPT_COST]);
        $upd = $pdo->prepare('UPDATE user SET password = ?, updated_at = ? WHERE id = ?');
        $upd->execute([$newHash, sipagu_now_db(), (int) $row['id']]);
    }
    $pdo->prepare('UPDATE user SET last_login = ? WHERE id = ?')->execute([sipagu_now_db(), (int) $row['id']]);

    unset($_SESSION['login_fail_count'], $_SESSION['login_locked_until']);
    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $row['id'];
    $_SESSION['tahun_anggaran'] = $tahun;
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    $allRoles = sipagu_user_roles_for($pdo, (int) $row['id'], sipagu_roles_from_idrole($row['idRole'] ?? 2));
    $viewState = sipagu_view_role_state($allRoles, null);
    if (!empty($viewState['can_switch'])) {
        // Selalu mulai dari mode non-administrator (mis. PUMK) setiap kali login.
        $_SESSION['view_role'] = $viewState['default'];
    } else {
        unset($_SESSION['view_role']);
    }

    return [
        'authenticated' => true,
        'user'          => sipagu_public_user($row, $allRoles, $viewState['active']),
        'csrfToken'     => $_SESSION['csrf_token'],
        'tahunAnggaran' => $tahun,
        'tahunOptions'  => sipagu_tahun_options(),
    ];
}

/**
 * Beralih mode tampilan peran (mis. PUMK ↔ Administrator) untuk akun
 * yang memiliki peran administrator + peran lain.
 */
function sipagu_auth_switch_role(PDO $pdo, array $b)
{
    $user = sipagu_current_user($pdo, true);
    if (!$user) {
        throw new SipaguValidationException(['Sesi Anda telah berakhir. Silakan masuk kembali.']);
    }
    $allRoles = sipagu_user_roles_for($pdo, (int) $user['id']);
    $state = sipagu_view_role_state($allRoles, null);
    if (empty($state['can_switch'])) {
        throw new SipaguForbiddenException('Akun ini tidak memiliki peran ganda untuk beralih mode.');
    }
    $role = strtolower(trim((string) ($b['role'] ?? '')));
    $valid = array_map(function ($m) { return $m['role']; }, $state['modes']);
    if (!in_array($role, $valid, true)) {
        throw new SipaguValidationException(['Mode peran tujuan tidak tersedia untuk akun ini.']);
    }
    $_SESSION['view_role'] = $role;
    $fresh = sipagu_current_user($pdo, true);
    return [
        'user'      => $fresh,
        'csrfToken' => isset($_SESSION['csrf_token']) ? $_SESSION['csrf_token'] : null,
    ];
}

function sipagu_auth_logout()
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], !empty($params['secure']), true);
    }
    session_destroy();
    return ['authenticated' => false];
}

function sipagu_auth_change_password(PDO $pdo, array $b)
{
    $user = sipagu_current_user($pdo);
    if (!$user) {
        throw new SipaguValidationException(['Sesi Anda telah berakhir. Silakan masuk kembali.']);
    }
    $current = (string) ($b['currentPassword'] ?? '');
    $new = (string) ($b['newPassword'] ?? '');
    $confirm = (string) ($b['confirmPassword'] ?? '');

    $errors = [];
    if ($current === '') $errors[] = 'Kata sandi saat ini wajib diisi.';
    if (strlen($new) < 8) $errors[] = 'Kata sandi baru minimal 8 karakter.';
    if ($new !== $confirm) $errors[] = 'Konfirmasi kata sandi baru tidak cocok.';
    if ($new !== '' && $new === $current) $errors[] = 'Kata sandi baru harus berbeda dari kata sandi saat ini.';
    if ($errors) throw new SipaguValidationException($errors);

    $stmt = $pdo->prepare('SELECT password FROM user WHERE id = ? LIMIT 1');
    $stmt->execute([$user['id']]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($current, (string) $row['password'])) {
        throw new SipaguValidationException(['Kata sandi saat ini salah.']);
    }

    $hash = password_hash($new, PASSWORD_BCRYPT, ['cost' => SIPAGU_BCRYPT_COST]);
    $upd = $pdo->prepare('UPDATE user SET password = ?, updated_at = ? WHERE id = ?');
    $upd->execute([$hash, sipagu_now_db(), $user['id']]);

    session_regenerate_id(true);
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

    return ['csrfToken' => $_SESSION['csrf_token'], 'message' => 'Kata sandi berhasil diubah.'];
}
