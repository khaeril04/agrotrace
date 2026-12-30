<?php
/**
 * Konfigurasi SIPAGU.
 *
 * Driver utama: MySQL / MariaDB (XAMPP, Laragon, WAMP, atau hosting).
 * Alternatif tanpa server database: SQLite (cukup PHP + folder database yang dapat ditulis).
 *
 * Anda juga dapat memaksa driver lewat environment variable SIPAGU_DRIVER=sqlite.
 */
return [
    // 'mysql' atau 'sqlite'
    'driver' => 'mysql',

    'timezone' => 'Asia/Jakarta',

    // Periode anggaran yang dapat dipilih saat login (kolom kegiatan.tahun).
    'tahun_anggaran' => [
        'default' => 2026,
        'min'     => 2024,
        'max'     => 2030,
    ],

    // SATU database untuk seluruh ekosistem (SIPAGU + AgroTrace): dbtrace.
    'mysql' => [
        'host'     => '127.0.0.1',
        'port'     => '3306',
        'database' => 'dbtrace',
        'username' => 'root',
        'password' => '',
        'charset'  => 'utf8mb4',
    ],

    'sqlite' => [
        // File database SQLite. Dibuat otomatis dari database/sipagu.sqlite.sql bila belum ada.
        'path' => __DIR__ . '/database/sipagu.sqlite',
    ],
];
