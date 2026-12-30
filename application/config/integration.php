<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Integrasi AgroTrace × SIPAGU.
 *
 * SIPAGU adalah satu-satunya gerbang login (source of truth akun & peran).
 * AgroTrace membaca sesi `sipagu_session` yang dikirim browser (cookie path "/")
 * lalu memetakan akun SIPAGU ke tabel `dbtrace.user` agar relasi
 * surat / logsurat tetap berjalan (kegiatan master ada di SIPAGU).
 */
$config['sipagu_db'] = [
    'hostname' => '127.0.0.1',
    'port'     => 3306,
    'database' => 'dbtrace',
    'username' => 'root',
    'password' => '',
    'charset'  => 'utf8mb4',
];

$config['sipagu_session_name'] = 'sipagu_session';

// Biarkan kosong agar alamat SIPAGU dideteksi otomatis dari folder saudara (/sipagu/).
$config['sipagu_url'] = '';
