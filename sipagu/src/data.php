<?php
/**
 * SIPAGU — pembacaan data & perhitungan pemakaian anggaran.
 */

function sipagu_fetch_all(PDO $pdo, $tahun = null, $user = null)
{
    $tahun = $tahun === null ? sipagu_tahun_anggaran() : (int) $tahun;
    if ($user === null && function_exists('sipagu_current_user')) {
        $user = sipagu_current_user($pdo);
    }
    $scopePumk = is_array($user) && function_exists('sipagu_user_scope_pumk') && sipagu_user_scope_pumk($user);

    /* ---- Kegiatan + RAB (hanya periode anggaran terpilih; PUMK hanya kegiatan yang dipegang) ---- */
    if ($scopePumk) {
        $stmt = $pdo->prepare('SELECT * FROM kegiatan WHERE tahun = ? AND pumkid = ? ORDER BY (pagu > 0) DESC, kode ASC, id ASC');
        $stmt->execute([$tahun, (int) $user['id']]);
    } else {
        $stmt = $pdo->prepare('SELECT * FROM kegiatan WHERE tahun = ? ORDER BY (pagu > 0) DESC, kode ASC, id ASC');
        $stmt->execute([$tahun]);
    }
    $kegRows = $stmt->fetchAll();
    $kegIds = [];
    foreach ($kegRows as $row) {
        $kegIds[] = $row['id'];
    }

    $rabByKeg = [];
    if ($kegIds) {
        $ph = implode(',', array_fill(0, count($kegIds), '?'));
        $stmt = $pdo->prepare('SELECT * FROM rab_item WHERE kegiatan_id IN (' . $ph . ') ORDER BY kegiatan_id ASC, urutan ASC, kode ASC, id ASC');
        $stmt->execute($kegIds);
        foreach ($stmt->fetchAll() as $row) {
            $rabByKeg[$row['kegiatan_id']][] = [
                'id'          => $row['id'],
                'kode'        => $row['kode'],
                'uraian'      => $row['uraian'],
                'volume'      => (float) $row['volume'],
                'satuan'      => $row['satuan'],
                'hargaSatuan' => (int) $row['harga_satuan'],
            ];
        }
    }

    $kegiatan = [];
    $kegMap = [];
    foreach ($kegRows as $row) {
        $kegMap[$row['id']] = true;
        $kegiatan[] = [
            'id'             => $row['id'],
            'kode'           => $row['kode'],
            'nama'           => $row['nama'],
            'penanggungJawab'=> $row['penanggung_jawab'],
            'sumberDana'     => $row['sumber_dana'],
            'pagu'           => (int) $row['pagu'],
            'tahun'          => (int) $row['tahun'],
            'pjid'           => (int) ($row['pjid'] ?? 0),
            'pumkid'         => (int) ($row['pumkid'] ?? 0),
            'asal'           => (string) ($row['asal'] ?? 'sipagu'),
            'createdAt'      => sipagu_iso_from_db($row['created_at']),
            'updatedAt'      => sipagu_iso_from_db($row['updated_at']),
            'rab'            => $rabByKeg[$row['id']] ?? [],
        ];
    }

    /* ---- Pengajuan + item + riwayat (hanya untuk kegiatan periode ini) ---- */
    $pengajuan = [];
    $pjIds = [];
    if ($kegMap) {
        $stmt = $pdo->query('SELECT * FROM pengajuan ORDER BY tanggal ASC, created_at ASC, id ASC');
        foreach ($stmt->fetchAll() as $row) {
            if (!isset($kegMap[$row['kegiatan_id']])) {
                continue;
            }
            $pjIds[$row['id']] = true;
            $file = (string) ($row['file_pengajuan'] ?? '');
            $pengajuan[$row['id']] = [
                'id'          => $row['id'],
                'kegiatanId'  => $row['kegiatan_id'],
                'nomorSurat'  => $row['nomor_surat'],
                'tanggal'     => substr((string) $row['tanggal'], 0, 10),
                'perihal'     => $row['perihal'],
                'filePengajuan' => $file,
                'filePengajuanUrl' => $file !== '' ? '../uploads/pengajuan/' . rawurlencode($file) : '',
                'jenis'       => (string) ($row['jenis'] ?? ''),
                'status'      => $row['status'],
                'catatan'     => (string) ($row['catatan'] ?? ''),
                'items'       => [],
                'createdAt'   => sipagu_iso_from_db($row['created_at']),
                'updatedAt'   => sipagu_iso_from_db($row['updated_at']),
                'riwayat'     => [],
            ];
        }
    }

    if ($pjIds) {
        $stmt = $pdo->query('SELECT * FROM pengajuan_item ORDER BY pengajuan_id ASC, urutan ASC, id ASC');
        foreach ($stmt->fetchAll() as $row) {
            if (!isset($pjIds[$row['pengajuan_id']])) {
                continue;
            }
            $pengajuan[$row['pengajuan_id']]['items'][] = [
                'rabItemId'   => $row['rab_item_id'] !== null && $row['rab_item_id'] !== '' ? $row['rab_item_id'] : null,
                'kode'        => $row['kode'],
                'uraian'      => $row['uraian'],
                'satuan'      => $row['satuan'],
                'hargaSatuan' => (int) $row['harga_satuan'],
                'volume'      => (float) $row['volume'],
                'subtotal'    => (int) $row['subtotal'],
            ];
        }
        $stmt = $pdo->query('SELECT * FROM pengajuan_riwayat ORDER BY pengajuan_id ASC, waktu ASC, id ASC');
        foreach ($stmt->fetchAll() as $row) {
            if (!isset($pjIds[$row['pengajuan_id']])) {
                continue;
            }
            $pengajuan[$row['pengajuan_id']]['riwayat'][] = [
                'status' => $row['status'],
                'at'     => sipagu_iso_from_db($row['waktu']),
                'note'   => (string) $row['catatan'],
            ];
        }
    }
    $pengajuan = array_values($pengajuan);

    /* ---- Realisasi fisik (penggunaan anggaran fisik) ---- */
    $realisasiFisik = [];
    $rfRows = $pdo->query('SELECT * FROM realisasi_fisik ORDER BY tanggal ASC, created_at ASC, id ASC')->fetchAll();
    foreach ($rfRows as $row) {
        if (!isset($kegMap[$row['kegiatan_id']])) {
            continue;
        }
        $realisasiFisik[] = [
            'id'          => $row['id'],
            'kegiatanId'  => $row['kegiatan_id'],
            'pengajuanId' => ($row['pengajuan_id'] !== null && $row['pengajuan_id'] !== '') ? $row['pengajuan_id'] : null,
            'tanggal'     => substr((string) $row['tanggal'], 0, 10),
            'uraian'      => $row['uraian'],
            'jumlah'      => (int) $row['jumlah'],
            'catatan'     => (string) ($row['catatan'] ?? ''),
            'createdAt'   => sipagu_iso_from_db($row['created_at']),
            'updatedAt'   => sipagu_iso_from_db($row['updated_at']),
        ];
    }

    /* ---- Pengguna aktif (pilihan PJ / PUMK) beserta peran masing-masing ---- */
    $users = [];
    $userRows = $pdo->query(
        'SELECT u.id, u.nama, u.idRole, GROUP_CONCAT(ur.role ORDER BY ur.role) AS roles
         FROM user u LEFT JOIN user_roles ur ON ur.user_id = u.id
         WHERE u.is_active = 1
         GROUP BY u.id, u.nama, u.idRole
         ORDER BY u.nama ASC'
    )->fetchAll();
    $roleFallback = [1 => ['administrator', 'bendahara'], 2 => ['penanggung_jawab'], 3 => ['pumk'], 4 => ['bendahara'], 7 => ['ppk']];
    foreach ($userRows as $u) {
        $rawRoles = trim((string) ($u['roles'] ?? ''));
        $roles = $rawRoles !== '' ? array_map('trim', explode(',', $rawRoles)) : ($roleFallback[(int) ($u['idRole'] ?? 0)] ?? []);
        if (function_exists('sipagu_roles_sorted')) {
            $roles = sipagu_roles_sorted($roles);
        }
        $users[] = [
            'id'     => (int) $u['id'],
            'nama'   => (string) $u['nama'],
            'idRole' => (int) $u['idRole'],
            'roles'  => array_values($roles),
        ];
    }

    return [
        'kegiatan'       => $kegiatan,
        'pengajuan'      => $pengajuan,
        'realisasiFisik' => $realisasiFisik,
        'users'          => $users,
        'tahunAnggaran'  => $tahun,
    ];
}

function sipagu_find_kegiatan(PDO $pdo, $id)
{
    $stmt = $pdo->prepare('SELECT * FROM kegiatan WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function sipagu_find_pengajuan(PDO $pdo, $id)
{
    $stmt = $pdo->prepare('SELECT * FROM pengajuan WHERE id = ?');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function sipagu_rab_rows(PDO $pdo, $kegiatanId)
{
    $stmt = $pdo->prepare('SELECT * FROM rab_item WHERE kegiatan_id = ? ORDER BY urutan ASC, kode ASC, id ASC');
    $stmt->execute([$kegiatanId]);
    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[$row['id']] = $row;
    }
    return $map;
}

function sipagu_pengajuan_items(PDO $pdo, $pengajuanId)
{
    $stmt = $pdo->prepare('SELECT * FROM pengajuan_item WHERE pengajuan_id = ? ORDER BY urutan ASC, id ASC');
    $stmt->execute([$pengajuanId]);
    return $stmt->fetchAll();
}

/**
 * Total nilai RAB suatu kegiatan (dihitung per item, dibulatkan ke rupiah).
 */
function sipagu_total_rab(PDO $pdo, $kegiatanId)
{
    $total = 0;
    foreach (sipagu_rab_rows($pdo, $kegiatanId) as $row) {
        $total += (int) round(((float) $row['volume']) * ((int) $row['harga_satuan']));
    }
    return $total;
}

/**
 * Pemakaian RAB oleh pengajuan aktif (status bukan ditolak).
 * Mengembalikan map: rab_item_id => ['volume' => float, 'nilai' => int]
 */
function sipagu_rab_usage(PDO $pdo, $kegiatanId, $excludePengajuanId = null)
{
    $sql = "SELECT pi.rab_item_id, SUM(pi.volume) AS volume, SUM(pi.subtotal) AS nilai
            FROM pengajuan_item pi
            INNER JOIN pengajuan p ON p.id = pi.pengajuan_id
            WHERE p.kegiatan_id = ? AND p.status <> 'ditolak' AND pi.rab_item_id IS NOT NULL";
    $params = [$kegiatanId];
    if ($excludePengajuanId !== null && $excludePengajuanId !== '') {
        $sql .= ' AND p.id <> ?';
        $params[] = $excludePengajuanId;
    }
    $sql .= ' GROUP BY pi.rab_item_id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    $map = [];
    foreach ($stmt->fetchAll() as $row) {
        $map[$row['rab_item_id']] = [
            'volume' => (float) $row['volume'],
            'nilai'  => (int) round((float) $row['nilai']),
        ];
    }
    return $map;
}

/**
 * Total nilai seluruh pengajuan aktif pada satu kegiatan.
 */
function sipagu_total_active(PDO $pdo, $kegiatanId, $excludePengajuanId = null)
{
    $sql = "SELECT COALESCE(SUM(pi.subtotal), 0)
            FROM pengajuan_item pi
            INNER JOIN pengajuan p ON p.id = pi.pengajuan_id
            WHERE p.kegiatan_id = ? AND p.status <> 'ditolak'";
    $params = [$kegiatanId];
    if ($excludePengajuanId !== null && $excludePengajuanId !== '') {
        $sql .= ' AND p.id <> ?';
        $params[] = $excludePengajuanId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) round((float) $stmt->fetchColumn());
}

/**
 * Total nilai seluruh pengajuan berstatus dicairkan pada satu kegiatan.
 */
function sipagu_total_dicairkan(PDO $pdo, $kegiatanId, $excludePengajuanId = null)
{
    $sql = "SELECT COALESCE(SUM(pi.subtotal), 0)
            FROM pengajuan_item pi
            INNER JOIN pengajuan p ON p.id = pi.pengajuan_id
            WHERE p.kegiatan_id = ? AND p.status = 'dicairkan'";
    $params = [$kegiatanId];
    if ($excludePengajuanId !== null && $excludePengajuanId !== '') {
        $sql .= ' AND p.id <> ?';
        $params[] = $excludePengajuanId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) round((float) $stmt->fetchColumn());
}

/**
 * Total realisasi fisik (penggunaan anggaran fisik) pada satu kegiatan.
 */
function sipagu_total_fisik(PDO $pdo, $kegiatanId, $excludeRealisasiId = null)
{
    $sql = 'SELECT COALESCE(SUM(jumlah), 0) FROM realisasi_fisik WHERE kegiatan_id = ?';
    $params = [$kegiatanId];
    if ($excludeRealisasiId !== null && $excludeRealisasiId !== '') {
        $sql .= ' AND id <> ?';
        $params[] = $excludeRealisasiId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) round((float) $stmt->fetchColumn());
}

/**
 * Total realisasi fisik yang diambil dari amplop satu pengajuan.
 */
function sipagu_fisik_pengajuan(PDO $pdo, $pengajuanId, $excludeRealisasiId = null)
{
    $sql = 'SELECT COALESCE(SUM(jumlah), 0) FROM realisasi_fisik WHERE pengajuan_id = ?';
    $params = [$pengajuanId];
    if ($excludeRealisasiId !== null && $excludeRealisasiId !== '') {
        $sql .= ' AND id <> ?';
        $params[] = $excludeRealisasiId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) round((float) $stmt->fetchColumn());
}

/**
 * Total nilai item satu pengajuan (nilai surat).
 */
function sipagu_total_pengajuan(PDO $pdo, $pengajuanId)
{
    $stmt = $pdo->prepare('SELECT COALESCE(SUM(subtotal), 0) FROM pengajuan_item WHERE pengajuan_id = ?');
    $stmt->execute([$pengajuanId]);
    return (int) round((float) $stmt->fetchColumn());
}

function sipagu_next_rab_kode(PDO $pdo, array $kegiatan)
{
    $prefix = null;
    $max = 0;
    foreach (sipagu_rab_rows($pdo, $kegiatan['id']) as $row) {
        $kode = (string) $row['kode'];
        if (preg_match('/^(\d+)\.(\d+)$/', $kode, $m)) {
            if ($prefix === null) $prefix = $m[1];
            if ($m[1] === $prefix) $max = max($max, (int) $m[2]);
        }
    }
    if ($prefix === null) {
        $prefix = '1';
        foreach (sipagu_rab_rows($pdo, $kegiatan['id']) as $row) {
            $kode = (string) $row['kode'];
            $digits = preg_replace('/\D+/', '', $kode);
            if ($digits !== '' && strlen($kode) <= 6) {
                $max = max($max, (int) $digits);
            }
        }
    }
    return $prefix . '.' . ($max + 1);
}
