<?php
/**
 * Gerbang masuk sub-aplikasi Kelola Keuangan (SPA SIPAGU).
 *
 * Kelola Keuangan hanya untuk Administrator dan PUMK. Pengguna dengan peran
 * lain diarahkan kembali ke Beranda aplikasi utama; pengunjung yang belum
 * masuk diarahkan ke halaman login utama (/agrotrace/).
 */
require_once __DIR__ . '/src/db.php';
require_once __DIR__ . '/src/auth.php';

function sipagu_gate_html()
{
    header('Content-Type: text/html; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    readfile(__DIR__ . '/app.html');
    exit;
}

try {
    // Mode demo SQLite mandiri (tanpa aplikasi utama): langsung tampilkan aplikasi.
    if (sipagu_driver() === 'sqlite') {
        sipagu_gate_html();
    }

    sipagu_session_start();
    $pdo = sipagu_pdo();
    $user = sipagu_current_user($pdo);

    if (!$user) {
        $qs = isset($_SERVER['QUERY_STRING']) && $_SERVER['QUERY_STRING'] !== '' ? '?' . $_SERVER['QUERY_STRING'] : '';
        header('Location: ../?next=' . rawurlencode('/agrotrace/sipagu/' . $qs), true, 302);
        exit;
    }

    if (!sipagu_user_can_keuangan($user)) {
        header('Location: ../?akses=keuangan', true, 302);
        exit;
    }
} catch (Throwable $e) {
    error_log('[SIPAGU gate] ' . $e->getMessage());
    header('Location: ../', true, 302);
    exit;
}

sipagu_gate_html();
