<?php
/**
 * SIPAGU — logout terpusat (dipakai oleh tombol Keluar di AgroTrace).
 *
 * Menghapus sesi PHP SIPAGU lalu mengarahkan pengguna ke halaman masuk.
 * Sesi CodeIgniter AgroTrace otomatis tidak berlaku lagi karena validasi SSO
 * selalu memeriksa sesi SIPAGU ini pada setiap permintaan.
 */
require_once __DIR__ . '/src/db.php';
require_once __DIR__ . '/src/auth.php';

sipagu_session_start();
sipagu_auth_logout();

header('Cache-Control: no-store, no-cache, must-revalidate');
header('Location: ' . '..' . '/', true, 302);
exit;
