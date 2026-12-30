<?php
/**
 * SIPAGU — API JSON.
 *
 * Endpoint: api/index.php?action=nama_aksi
 * Aksi publik : auth.status (GET), auth.login (POST)
 * Aksi login  : bootstrap (GET), auth.logout, auth.changePassword,
 *               kegiatan.create/update/delete, rab.save/delete,
 *               pengajuan.create/update/delete/status,
 *               realisasi.save/delete (POST)
 *
 * Semua aksi selain auth.status & auth.login membutuhkan sesi login.
 * Aksi data Kelola Keuangan hanya untuk peran Administrator & PUMK
 * (auth.logout & auth.changePassword tetap tersedia untuk semua peran).
 * Aksi POST membutuhkan header X-CSRF-Token dari sesi yang sama.
 */

ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/data.php';
require_once __DIR__ . '/../src/auth.php';
require_once __DIR__ . '/../src/actions-kegiatan.php';
require_once __DIR__ . '/../src/rab-import.php';
require_once __DIR__ . '/../src/actions-pengajuan.php';
require_once __DIR__ . '/../src/surat-pdf.php';
require_once __DIR__ . '/../src/actions-realisasi.php';
require_once __DIR__ . '/../src/actions-users.php';
require_once __DIR__ . '/../src/portal.php';

function sipagu_json($ok, $data = null, $message = '', array $errors = [], $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    $payload = ['ok' => (bool) $ok];
    if ($ok) {
        $payload['data'] = $data;
    } else {
        $payload['message'] = $message !== '' ? $message : 'Terjadi kesalahan.';
        $payload['errors'] = array_values($errors);
    }
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

try {
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(204);
        exit;
    }

    $action = isset($_GET['action']) && is_string($_GET['action']) ? trim($_GET['action']) : '';
    if ($action === '') {
        sipagu_json(false, null, 'Aksi API tidak ditentukan.', [], 400);
    }

    $method = $_SERVER['REQUEST_METHOD'];
    $getActions = ['bootstrap', 'auth.status', 'users.list', 'portal.summary'];
    if (!in_array($action, $getActions, true) && $method !== 'POST') {
        sipagu_json(false, null, 'Aksi ini harus dipanggil dengan metode POST.', [], 405);
    }

    $body = [];
    if ($method === 'POST') {
        $raw = file_get_contents('php://input');
        if ($raw !== false && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                sipagu_json(false, null, 'Format data yang dikirim tidak valid.', [], 400);
            }
            $body = $decoded;
        }
    }

    $pdo = sipagu_pdo();
    sipagu_session_start();

    // Aksi publik untuk autentikasi.
    if ($action === 'auth.status') {
        sipagu_json(true, sipagu_auth_status($pdo));
    }
    if ($action === 'auth.login') {
        sipagu_json(true, sipagu_auth_login($pdo, $body));
    }

    // Semua aksi lain wajib memiliki sesi login yang aktif.
    $currentUser = sipagu_current_user($pdo);
    if (!$currentUser) {
        sipagu_json(false, null, 'Sesi Anda belum masuk atau telah berakhir. Silakan masuk kembali.', [], 401);
    }

    // Perlindungan CSRF untuk seluruh permintaan POST setelah login.
    if ($method === 'POST' && !sipagu_csrf_valid()) {
        sipagu_json(false, null, 'Sesi keamanan tidak valid. Muat ulang halaman lalu coba lagi.', [], 403);
    }

    // Kelola Keuangan: Administrator, Bendahara, PUMK, Kepala Balai, dan PPK.
    // Pengguna lain tetap dapat mengubah kata sandi & keluar dari akunnya.
    $bolehNonKeuangan = ['auth.logout', 'auth.changePassword', 'auth.switchRole'];
    if (!sipagu_user_can_keuangan($currentUser) && !in_array($action, $bolehNonKeuangan, true)) {
        sipagu_json(false, null, 'Menu Kelola Keuangan hanya dapat diakses oleh Administrator, Bendahara, PUMK, Kepala Balai, dan PPK.', [], 403);
    }

    // Peran baca-saja (PPK tanpa peran edit): hanya boleh membaca data.
    $aksiBacaReadonly = ['bootstrap', 'portal.summary', 'auth.logout', 'auth.changePassword', 'auth.switchRole'];
    if (sipagu_user_can_keuangan($currentUser) && !sipagu_user_can_edit_keuangan($currentUser) && !in_array($action, $aksiBacaReadonly, true)) {
        sipagu_json(false, null, 'Peran PPK hanya dapat melihat data keuangan dan tidak dapat mengubah data.', [], 403);
    }

    switch ($action) {
        case 'auth.logout':
            sipagu_json(true, sipagu_auth_logout());
            break;
        case 'auth.changePassword':
            sipagu_json(true, sipagu_auth_change_password($pdo, $body));
            break;
        case 'auth.switchRole':
            sipagu_json(true, sipagu_auth_switch_role($pdo, $body));
            break;
        case 'bootstrap':
            sipagu_json(true, sipagu_fetch_all($pdo));
            break;
        case 'portal.summary':
            sipagu_json(true, sipagu_portal_summary($pdo, $currentUser));
            break;
        case 'pengajuan.terima':
            sipagu_json(true, sipagu_agrotrace_terima($pdo, $currentUser, $body));
            break;
        case 'kegiatan.create':
            sipagu_json(true, sipagu_handle_kegiatan_create($pdo, $body));
            break;
        case 'kegiatan.update':
            sipagu_json(true, sipagu_handle_kegiatan_update($pdo, $body));
            break;
        case 'kegiatan.delete':
            sipagu_json(true, sipagu_handle_kegiatan_delete($pdo, $body));
            break;
        case 'rab.save':
            sipagu_json(true, sipagu_handle_rab_save($pdo, $body));
            break;
        case 'rab.delete':
            sipagu_json(true, sipagu_handle_rab_delete($pdo, $body));
            break;
        case 'rab.parse':
            sipagu_json(true, sipagu_handle_rab_parse($pdo, $body));
            break;
        case 'rab.import':
            sipagu_json(true, sipagu_handle_rab_import($pdo, $body));
            break;
        case 'pengajuan.create':
        case 'pengajuan.update':
            sipagu_json(true, sipagu_handle_pengajuan_save($pdo, $body));
            break;
        case 'pengajuan.parse':
            sipagu_json(true, sipagu_handle_pengajuan_parse($pdo, $body));
            break;
        case 'pengajuan.status':
            sipagu_json(true, sipagu_handle_pengajuan_status($pdo, $body));
            break;
        case 'pengajuan.delete':
            sipagu_json(true, sipagu_handle_pengajuan_delete($pdo, $body));
            break;
        case 'realisasi.save':
            sipagu_json(true, sipagu_handle_realisasi_save($pdo, $body));
            break;
        case 'realisasi.delete':
            sipagu_json(true, sipagu_handle_realisasi_delete($pdo, $body));
            break;
        case 'users.list':
            sipagu_json(true, sipagu_handle_users_list($pdo));
            break;
        case 'users.create':
            sipagu_json(true, sipagu_handle_users_create($pdo, $body));
            break;
        case 'users.update':
            sipagu_json(true, sipagu_handle_users_update($pdo, $body));
            break;
        case 'users.delete':
            sipagu_json(true, sipagu_handle_users_delete($pdo, $body));
            break;
        default:
            sipagu_json(false, null, 'Aksi API tidak dikenal: ' . $action, [], 404);
    }
} catch (SipaguForbiddenException $e) {
    sipagu_json(false, null, $e->getMessage(), $e->errors, 403);
} catch (SipaguValidationException $e) {
    sipagu_json(false, null, $e->getMessage(), $e->errors, 422);
} catch (PDOException $e) {
    error_log('[SIPAGU] PDOException: ' . $e->getMessage());
    $driver = sipagu_driver();
    if ($driver === 'sqlite') {
        $message = 'Koneksi database SQLite gagal. Pastikan folder database dapat ditulis dan berkas database/sipagu.sqlite.sql tersedia.';
    } else {
        $message = 'Koneksi database MySQL gagal. Pastikan MySQL berjalan, database "dbtrace" sudah diimpor dari dbtrace.sql, dan data di config.php sudah benar.';
    }
    sipagu_json(false, null, $message, [], 500);
} catch (Throwable $e) {
    error_log('[SIPAGU] ' . get_class($e) . ': ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    sipagu_json(false, null, 'Terjadi kesalahan pada server: ' . $e->getMessage(), [], 500);
}
