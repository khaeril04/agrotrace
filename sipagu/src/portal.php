<?php
/**
 * SIPAGU — integrasi portal dengan modul Kelola Pengajuan (AgroTrace).
 *
 * Semua tabel berada di SATU database (`dbtrace`): user, user_roles, kegiatan,
 * rab_item, pengajuan, surat, logsurat, dll. Tidak ada koneksi database kedua.
 *
 *  - sipagu_agrotrace_access(): pemetaan peran SIPAGU ke peran AgroTrace.
 *  - sipagu_portal_summary(): ringkasan surat + status pelacakan pengajuan +
 *    pilihan PJ/PUMK (semua pengguna aktif; user bisa menjadi PJ/PUMK).
 *  - sipagu_agrotrace_terima(): menerima pengajuan di keuangan → membuat surat
 *    AgroTrace berstatus "Diterima Dikeuangan" yang tertaut.
 */

function sipagu_agrotrace_access(array $user)
{
    $roles = isset($user['roles']) && is_array($user['roles']) ? $user['roles'] : [(string) ($user['role'] ?? 'bendahara')];
    $has = array_flip($roles);

    $agroRoles = [];
    if (isset($has['administrator']) || isset($has['kabalai'])) {
        $agroRoles[] = '1';
    }
    if (isset($has['bendahara'])) {
        $agroRoles[] = '4';
    }
    if (isset($has['penanggung_jawab'])) {
        $agroRoles[] = '2';
    }
    if (isset($has['pumk'])) {
        $agroRoles[] = '3';
    }
    if (isset($has['ppk'])) {
        $agroRoles[] = '7';
    }
    $agroRoles = array_values(array_unique($agroRoles));
    sort($agroRoles);
    if (!$agroRoles) {
        $agroRoles = ['4'];
    }
    $primary = '3';
    foreach (['1', '4', '2', '7', '3'] as $cand) {
        if (in_array($cand, $agroRoles, true)) {
            $primary = $cand;
            break;
        }
    }
    $names = ['1' => 'Administrator', '2' => 'PJ', '3' => 'PUMK', '4' => 'Bendahara', '5' => 'KBB', '6' => 'Kabag', '7' => 'PPK'];
    $canProcess = isset($has['administrator']) || isset($has['bendahara']);
    $canManage = isset($has['administrator']);
    $canKeuangan = isset($has['administrator']) || isset($has['pumk']) || isset($has['bendahara']) || isset($has['kabalai']) || isset($has['ppk']);
    $canEditKeuangan = isset($has['administrator']) || isset($has['pumk']) || isset($has['bendahara']) || isset($has['kabalai']);
    $canLaporan = $canProcess || isset($has['pumk']) || isset($has['penanggung_jawab']);
    $scopePumk = isset($has['pumk']) && !isset($has['administrator']) && !isset($has['bendahara']) && !isset($has['kabalai']) && !isset($has['ppk']);

    return [
        'idRole'            => $primary,
        'namaRole'          => isset($names[$primary]) ? $names[$primary] : 'Pengguna',
        'roles'             => $agroRoles,
        'canProcess'        => $canProcess,
        'canManage'         => $canManage,
        'canKeuangan'       => $canKeuangan,
        'canEditKeuangan'   => $canEditKeuangan,
        'canLaporan'        => $canLaporan,
        'scopePumk'         => $scopePumk,
        'canManageKegiatan' => $canManage,
    ];
}

function sipagu_agrotrace_empty_summary($message = '')
{
    return [
        'available'     => false,
        'message'       => $message !== '' ? $message : 'Data AgroTrace belum dapat diakses.',
        'tahun'         => sipagu_tahun_anggaran(),
        'total'         => 0,
        'tahun_total'   => 0,
        'proses'        => 0,
        'selesai'       => 0,
        'status_counts' => [],
        'terbaru'       => [],
        'tracking'      => [],
    ];
}

/** Pilihan PJ & PUMK: pengguna aktif yang memiliki peran sesuai (PJ / PUMK). */
function sipagu_agrotrace_options(PDO $pdo)
{
    $rows = $pdo->query(
        'SELECT u.id, u.nama, u.idRole, GROUP_CONCAT(ur.role ORDER BY ur.role) AS roles
         FROM `user` u LEFT JOIN user_roles ur ON ur.user_id = u.id
         WHERE u.is_active = 1
         GROUP BY u.id, u.nama, u.idRole
         ORDER BY u.nama ASC'
    )->fetchAll();
    $roleFallback = [1 => ['administrator', 'bendahara'], 2 => ['penanggung_jawab'], 3 => ['pumk'], 4 => ['bendahara'], 7 => ['ppk']];
    $pj = [];
    $pumk = [];
    foreach ($rows as $row) {
        $raw = trim((string) ($row['roles'] ?? ''));
        $roles = $raw !== '' ? array_map('trim', explode(',', $raw)) : ($roleFallback[(int) ($row['idRole'] ?? 0)] ?? []);
        $item = ['id' => (int) $row['id'], 'nama' => (string) $row['nama']];
        if (in_array('penanggung_jawab', $roles, true)) {
            $pj[] = $item;
        }
        if (in_array('pumk', $roles, true)) {
            $pumk[] = $item;
        }
    }
    return ['pj' => $pj, 'pumk' => $pumk];
}

/**
 * Ringkasan modul Kelola Pengajuan untuk portal (satu database).
 */
function sipagu_portal_summary(PDO $pdo, array $user)
{
    $out = [
        'access'        => sipagu_agrotrace_access($user),
        'tahunAnggaran' => sipagu_tahun_anggaran(),
        'options'       => ['pj' => [], 'pumk' => []],
        'agrotrace'     => sipagu_agrotrace_empty_summary('Modul Kelola Pengajuan belum dapat diakses.'),
    ];

    try {
        $year = sipagu_tahun_anggaran();

        $totalAll = (int) $pdo->query('SELECT COUNT(*) FROM surat')->fetchColumn();

        $stmt = $pdo->prepare("SELECT COUNT(*) total,
            COALESCE(SUM(status = 'Selesai'), 0) selesai,
            COALESCE(SUM(status <> 'Selesai'), 0) proses
            FROM surat WHERE YEAR(tglpengajuan) = ?");
        $stmt->execute([$year]);
        $tot = $stmt->fetch() ?: ['total' => 0, 'selesai' => 0, 'proses' => 0];

        $stmt = $pdo->prepare('SELECT status, COUNT(*) jumlah FROM surat WHERE YEAR(tglpengajuan) = ? GROUP BY status');
        $stmt->execute([$year]);
        $counts = [];
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['status']] = (int) $row['jumlah'];
        }

        $recent = $pdo->query(
            'SELECT s.id, s.noSurat, s.kegiatan, s.rinci, s.jenis, s.status, s.tglpengajuan, u.nama AS pj_nama
             FROM surat s LEFT JOIN `user` u ON u.id = s.pjid
             ORDER BY s.id DESC LIMIT 5'
        )->fetchAll();

        $tracking = [];
        $rows = $pdo->query('SELECT id, sipagu_pengajuan_id, status, lpj, tglcair, tglmasuk FROM surat WHERE sipagu_pengajuan_id IS NOT NULL')->fetchAll();
        foreach ($rows as $row) {
            $tracking[(string) $row['sipagu_pengajuan_id']] = [
                'suratId'  => (int) $row['id'],
                'status'   => (string) $row['status'],
                'lpj'      => (string) $row['lpj'],
                'tglcair'  => (string) ($row['tglcair'] ?? ''),
                'tglmasuk' => (string) ($row['tglmasuk'] ?? ''),
            ];
        }

        $out['options'] = sipagu_agrotrace_options($pdo);
        $out['agrotrace'] = [
            'available'     => true,
            'message'       => '',
            'tahun'         => $year,
            'total'         => $totalAll,
            'tahun_total'   => (int) $tot['total'],
            'proses'        => (int) $tot['proses'],
            'selesai'       => (int) $tot['selesai'],
            'status_counts' => $counts,
            'terbaru'       => array_map(function ($r) {
                return [
                    'id'           => (int) $r['id'],
                    'noSurat'      => (string) $r['noSurat'],
                    'kegiatan'     => (string) $r['kegiatan'],
                    'rinci'        => (string) $r['rinci'],
                    'jenis'        => (string) $r['jenis'],
                    'status'       => (string) $r['status'],
                    'tglpengajuan' => (string) $r['tglpengajuan'],
                    'pj_nama'      => (string) ($r['pj_nama'] ?? ''),
                ];
            }, $recent),
            'tracking'      => $tracking,
        ];
    } catch (Throwable $e) {
        error_log('[SIPAGU portal] summary: ' . $e->getMessage());
        $out['agrotrace'] = sipagu_agrotrace_empty_summary('Data AgroTrace belum dapat diakses.');
    }

    return $out;
}

/**
 * Terima pengajuan SIPAGU di keuangan: buat surat AgroTrace tertaut
 * berstatus "Diterima Dikeuangan" pada database yang sama.
 */
function sipagu_agrotrace_terima(PDO $pdo, array $user, array $b)
{
    $access = sipagu_agrotrace_access($user);
    if (!$access['canProcess']) {
        throw new SipaguForbiddenException('Hanya Bendahara atau Administrator yang dapat menerima pengajuan di keuangan.');
    }

    $pengajuanId = trim((string) ($b['pengajuanId'] ?? ''));
    $pjid = (int) ($b['pjid'] ?? 0);
    $pumkid = (int) ($b['pumkid'] ?? 0);

    $errors = [];
    if ($pengajuanId === '') {
        $errors[] = 'Pengajuan tidak dipilih.';
    }
    if ($pjid <= 0) {
        $errors[] = 'Pilih Penanggung Jawab (PJ).';
    }
    if ($pumkid <= 0) {
        $errors[] = 'Pilih PUMK.';
    }
    if ($errors) {
        throw new SipaguValidationException($errors);
    }

    $stmt = $pdo->prepare(
        'SELECT p.id, p.nomor_surat, p.tanggal, p.perihal, p.status, p.jenis, k.nama AS kegiatan_nama
         FROM pengajuan p JOIN kegiatan k ON k.id = p.kegiatan_id
         WHERE p.id = ? LIMIT 1'
    );
    $stmt->execute([$pengajuanId]);
    $peng = $stmt->fetch();
    if (!$peng) {
        throw new SipaguValidationException(['Pengajuan tidak ditemukan.']);
    }
    if ($peng['status'] === 'ditolak') {
        throw new SipaguValidationException(['Pengajuan berstatus Ditolak tidak dapat diterima di keuangan.']);
    }

    // Jenis pengajuan: utamakan pilihan pengguna; bila kosong, pakai hasil
    // pembacaan PDF yang tersimpan di pengajuan (jenis), lalu fallback Keduanya.
    $jenis = trim((string) ($b['jenis'] ?? ''));
    if (!in_array($jenis, ['Dinas', 'NDinas', 'Keduanya'], true)) {
        $storedJenis = trim((string) ($peng['jenis'] ?? ''));
        $jenis = in_array($storedJenis, ['Dinas', 'NDinas', 'Keduanya'], true) ? $storedJenis : 'Keduanya';
    }

    $stmt = $pdo->prepare('SELECT kode, uraian, satuan, volume, subtotal FROM pengajuan_item WHERE pengajuan_id = ? ORDER BY urutan ASC, id ASC');
    $stmt->execute([$pengajuanId]);
    $items = $stmt->fetchAll();

    $rinci = (string) $peng['perihal'];
    if ($items) {
        $parts = [];
        foreach ($items as $it) {
            $vol = rtrim(rtrim(number_format((float) $it['volume'], 2, ',', '.'), '0'), ',');
            $parts[] = trim((string) $it['uraian']) . ' ' . $vol . ' ' . trim((string) $it['satuan']);
        }
        $rinci .= ' — ' . implode('; ', $parts);
    }

    $stmt = $pdo->prepare('SELECT id FROM surat WHERE sipagu_pengajuan_id = ? LIMIT 1');
    $stmt->execute([$pengajuanId]);
    if ($stmt->fetch()) {
        throw new SipaguValidationException(['Pengajuan ini sudah diterima di keuangan.']);
    }

    $stmt = $pdo->prepare('SELECT id, is_active FROM `user` WHERE id IN (?, ?)');
    $stmt->execute([$pjid, $pumkid]);
    $users = [];
    foreach ($stmt->fetchAll() as $u) {
        $users[(int) $u['id']] = $u;
    }
    if (!isset($users[$pjid]) || (int) $users[$pjid]['is_active'] !== 1) {
        throw new SipaguValidationException(['Penanggung Jawab (PJ) tidak valid atau tidak aktif.']);
    }
    if (!isset($users[$pumkid]) || (int) $users[$pumkid]['is_active'] !== 1) {
        throw new SipaguValidationException(['PUMK tidak valid atau tidak aktif.']);
    }

    $now = date('Y-m-d H:i:s');
    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare(
            'INSERT INTO surat (sipagu_pengajuan_id, noSurat, pjid, pumkid, jenis, rinci, kegiatan, status, lpj, keterangan,
                                tglpengajuan, tglmasuk, tglcair, file_spj, tglspj)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $ins->execute([
            $pengajuanId,
            mb_substr((string) $peng['nomor_surat'], 0, 50),
            $pjid,
            $pumkid,
            $jenis,
            $rinci,
            (string) $peng['kegiatan_nama'],
            'Diterima Dikeuangan',
            'Belum Terlapor',
            'Diterima dari SIPAGU (pengajuan ' . $pengajuanId . ')',
            (string) $peng['tanggal'],
            $now,
            'Belum Cair',
            '',
            '-',
        ]);
        $suratId = (int) $pdo->lastInsertId();
        $log = $pdo->prepare(
            'INSERT INTO logsurat (idSurat, noSurat, pjid, pumkid, jenis, rinci, kegiatan, status, tglpengajuan, tglmasuk, tglcair, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $log->execute([
            $suratId,
            mb_substr((string) $peng['nomor_surat'], 0, 50),
            $pjid,
            $pumkid,
            $jenis,
            $rinci,
            (string) $peng['kegiatan_nama'],
            'Diterima Dikeuangan',
            (string) $peng['tanggal'],
            $now,
            'Belum Cair',
            $now,
        ]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return sipagu_portal_summary($pdo, $user);
}
