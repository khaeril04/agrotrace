<?php
/**
 * SIPAGU — manajemen pengguna & peran (multi-role).
 *
 * Satu tabel pengguna untuk seluruh ekosistem: `dbtrace.user` (gabungan akun
 * SIPAGU + pegawai/PJ/PUMK AgroTrace). Peran SIPAGU disimpan di `user_roles`;
 * kolom `user.idRole` tetap dipakai untuk peran AgroTrace (1 Admin, 2 PJ,
 * 3 PUMK, 4 Bendahara) dan diselaraskan saat peran diubah.
 */

function sipagu_role_catalog()
{
    return [
        ['value' => 'bendahara',        'label' => 'Bendahara'],
        ['value' => 'pumk',             'label' => 'PUMK'],
        ['value' => 'penanggung_jawab', 'label' => 'Penanggung Jawab'],
        ['value' => 'kabalai',          'label' => 'Kepala Balai'],
        ['value' => 'ppk',              'label' => 'PPK'],
        ['value' => 'administrator',    'label' => 'Administrator'],
    ];
}

function sipagu_user_clean($value, $max)
{
    $text = trim((string) ($value ?? ''));
    if (function_exists('mb_substr')) {
        $text = mb_substr($text, 0, $max, 'UTF-8');
    } else {
        $text = substr($text, 0, $max);
    }
    return $text;
}

function sipagu_users_bool($value, $default = true)
{
    if ($value === null) {
        return (bool) $default;
    }
    if (is_bool($value)) {
        return $value;
    }
    $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
    return $parsed === null ? (bool) $default : $parsed;
}

/**
 * Selaraskan peran SIPAGU ke kolom `user.idRole` AgroTrace.
 * Prioritas: Administrator/Kepala Balai → 1, Bendahara → 4,
 * Penanggung Jawab → 2, PUMK → 3.
 */
function sipagu_users_idrole(array $roles, $existingIdRole = 0)
{
    if (in_array('administrator', $roles, true) || in_array('kabalai', $roles, true)) {
        return 1;
    }
    if (in_array('bendahara', $roles, true)) {
        return 4;
    }
    if (in_array('penanggung_jawab', $roles, true)) {
        return 2;
    }
    if (in_array('ppk', $roles, true)) {
        return 7;
    }
    if (in_array('pumk', $roles, true)) {
        return 3;
    }
    return 3;
}

function sipagu_users_validate_roles($input, array &$errors)
{
    if (!is_array($input)) {
        $errors[] = 'Format peran pengguna tidak valid.';
        return [];
    }
    $picked = [];
    foreach ($input as $role) {
        if (!is_string($role)) {
            continue;
        }
        $role = strtolower(trim($role));
        if ($role === 'admin') {
            $role = 'administrator';
        }
        if (!in_array($role, SIPAGU_ROLES, true)) {
            $errors[] = 'Peran tidak dikenal: "' . $role . '".';
            continue;
        }
        $picked[$role] = true;
    }
    if (!$picked) {
        $errors[] = 'Pilih minimal satu peran/level untuk pengguna ini.';
        return [];
    }
    return sipagu_roles_sorted(array_keys($picked));
}

function sipagu_users_public_list(PDO $pdo)
{
    $rows = $pdo->query('SELECT id, nama, username, idRole, is_active, ttd_scan, created_at, updated_at FROM `user` ORDER BY id ASC')->fetchAll();
    $roleMap = [];
    $roleRows = $pdo->query('SELECT user_id, role FROM user_roles ORDER BY user_id ASC, role ASC')->fetchAll();
    foreach ($roleRows as $rr) {
        $roleMap[(int) $rr['user_id']][] = (string) $rr['role'];
    }

    $users = [];
    foreach ($rows as $row) {
        $id = (int) $row['id'];
        $roles = sipagu_roles_sorted($roleMap[$id] ?? sipagu_roles_from_idrole($row['idRole'] ?? 2));
        $users[] = [
            'id'        => $id,
            'nama'      => (string) $row['nama'],
            'username'  => (string) $row['username'],
            'role'      => $roles[0],
            'roles'     => $roles,
            'idRole'    => (int) $row['idRole'],
            'isActive'  => ((int) $row['is_active'] === 1),
            'ttdScan'   => (string) ($row['ttd_scan'] ?? ''),
            'createdAt' => sipagu_iso_from_db($row['created_at']),
            'updatedAt' => sipagu_iso_from_db($row['updated_at']),
        ];
    }
    return $users;
}

function sipagu_users_count_active_admins(PDO $pdo, $excludeId = null)
{
    $sql = "SELECT COUNT(DISTINCT u.id)
            FROM `user` u
            INNER JOIN user_roles ur ON ur.user_id = u.id
            WHERE u.is_active = 1 AND ur.role = 'administrator'";
    $params = [];
    if ($excludeId !== null) {
        $sql .= ' AND u.id <> ?';
        $params[] = (int) $excludeId;
    }
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return (int) $stmt->fetchColumn();
}

function sipagu_users_is_active_admin(PDO $pdo, $userId)
{
    $stmt = $pdo->prepare("SELECT COUNT(*)
                           FROM `user` u
                           INNER JOIN user_roles ur ON ur.user_id = u.id
                           WHERE u.id = ? AND u.is_active = 1 AND ur.role = 'administrator'");
    $stmt->execute([(int) $userId]);
    return (int) $stmt->fetchColumn() > 0;
}

function sipagu_users_validate_fields(PDO $pdo, array $b, $existingId, &$password, array &$errors, $requirePassword)
{
    $nama = sipagu_user_clean($b['nama'] ?? '', 100);
    $username = trim((string) ($b['username'] ?? ''));
    $password = isset($b['password']) ? (string) $b['password'] : '';

    if ($nama === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if ($username === '') {
        $errors[] = 'Username wajib diisi.';
    } elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        $errors[] = 'Username harus 3–50 karakter dan hanya boleh berisi huruf, angka, titik, garis bawah, atau tanda hubung.';
    } else {
        if ($existingId !== null) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM `user` WHERE LOWER(username) = LOWER(?) AND id <> ?');
            $stmt->execute([$username, (int) $existingId]);
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM `user` WHERE LOWER(username) = LOWER(?)');
            $stmt->execute([$username]);
        }
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'Username "' . $username . '" sudah digunakan oleh pengguna lain.';
        }
    }

    if ($requirePassword || $password !== '') {
        if ($password === '') {
            $errors[] = 'Kata sandi wajib diisi.';
        } elseif (strlen($password) < 8) {
            $errors[] = 'Kata sandi minimal 8 karakter.';
        } elseif (strlen($password) > 200) {
            $errors[] = 'Kata sandi maksimal 200 karakter.';
        }
    }

    $roles = sipagu_users_validate_roles($b['roles'] ?? [], $errors);
    return [
        'nama'     => $nama,
        'username' => $username,
        'roles'    => $roles,
    ];
}

/**
 * Validasi scan tanda tangan dari input (data URL PNG/JPG, maks. 1,5 MB).
 * Mengembalikan '' untuk menghapus, data URL untuk menyimpan, atau null bila tidak valid.
 */
function sipagu_users_ttd_from_input($value, array &$errors)
{
    if ($value === null) {
        return '';
    }
    if (!is_string($value)) {
        $errors[] = 'Format tanda tangan tidak valid.';
        return null;
    }
    $value = trim($value);
    if ($value === '') {
        return '';
    }
    if (!preg_match('#^data:image/(png|jpe?g);base64,(.+)$#s', $value, $m)) {
        $errors[] = 'Tanda tangan harus berupa gambar PNG atau JPG.';
        return null;
    }
    if (strlen($m[2]) > 2200000) {
        $errors[] = 'Ukuran tanda tangan maksimal 1,5 MB.';
        return null;
    }
    $raw = base64_decode($m[2], true);
    if ($raw === false || $raw === '') {
        $errors[] = 'Berkas tanda tangan tidak valid.';
        return null;
    }
    if (strlen($raw) > 1536 * 1024) {
        $errors[] = 'Ukuran tanda tangan maksimal 1,5 MB.';
        return null;
    }
    $info = @getimagesizefromstring($raw);
    if (!$info || empty($info['mime']) || !in_array($info['mime'], ['image/png', 'image/jpeg'], true)) {
        $errors[] = 'Tanda tangan harus berupa gambar PNG atau JPG yang valid.';
        return null;
    }
    $mime = $info['mime'] === 'image/jpeg' ? 'image/jpeg' : 'image/png';
    return 'data:' . $mime . ';base64,' . base64_encode($raw);
}

function sipagu_users_answer(PDO $pdo, $savedId, $message)
{
    $payload = [
        'users'    => sipagu_users_public_list($pdo),
        'saved_id' => $savedId,
        'message'  => $message,
    ];
    $current = sipagu_current_user($pdo, true);
    if ($current) {
        $payload['currentUser'] = $current;
    }
    return $payload;
}

/* --------------------------------------------------------------------------
   Handler API
   -------------------------------------------------------------------------- */

function sipagu_handle_users_list(PDO $pdo)
{
    sipagu_require_admin($pdo);
    return [
        'users' => sipagu_users_public_list($pdo),
        'roles' => sipagu_role_catalog(),
    ];
}

function sipagu_handle_users_create(PDO $pdo, array $b)
{
    sipagu_require_admin($pdo);
    $errors = [];
    $password = '';
    $fields = sipagu_users_validate_fields($pdo, $b, null, $password, $errors, true);
    $ttdScan = '';
    if (array_key_exists('ttdScan', $b)) {
        $ttdScan = sipagu_users_ttd_from_input($b['ttdScan'], $errors);
    }
    $isActive = sipagu_users_bool($b['isActive'] ?? true, true);
    if ($errors) {
        throw new SipaguValidationException($errors);
    }

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => SIPAGU_BCRYPT_COST]);
    $now = sipagu_now_db();
    $idRole = sipagu_users_idrole($fields['roles'], 0);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO `user` (idRole, is_active, additional_roles, username, password, nama, ttd_scan, created_at, updated_at) VALUES (?, ?, \'0\', ?, ?, ?, ?, ?, ?)');
        $stmt->execute([$idRole, $isActive ? 1 : 0, $fields['username'], $hash, $fields['nama'], $ttdScan !== '' ? $ttdScan : null, $now, $now]);
        $id = (int) $pdo->lastInsertId();

        $ins = $pdo->prepare('INSERT INTO user_roles (user_id, role) VALUES (?, ?)');
        foreach ($fields['roles'] as $role) {
            $ins->execute([$id, $role]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return sipagu_users_answer($pdo, $id, 'Pengguna berhasil ditambahkan.');
}

function sipagu_handle_users_update(PDO $pdo, array $b)
{
    $current = sipagu_require_admin($pdo);
    $id = (int) ($b['id'] ?? 0);
    $stmt = $pdo->prepare('SELECT * FROM `user` WHERE id = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        throw new SipaguValidationException(['Pengguna tidak ditemukan.']);
    }

    $errors = [];
    $password = '';
    $fields = sipagu_users_validate_fields($pdo, $b, $id, $password, $errors, false);
    $ttdProvided = array_key_exists('ttdScan', $b);
    $ttdScan = '';
    if ($ttdProvided) {
        $ttdScan = sipagu_users_ttd_from_input($b['ttdScan'], $errors);
    }
    $isActive = array_key_exists('isActive', $b)
        ? sipagu_users_bool($b['isActive'], (int) $existing['is_active'] === 1)
        : ((int) $existing['is_active'] === 1);

    $isSelf = $id === (int) $current['id'];
    if ($isSelf && !$isActive) {
        $errors[] = 'Anda tidak dapat menonaktifkan akun sendiri.';
    }
    if ($isSelf && !in_array('administrator', $fields['roles'], true)) {
        $errors[] = 'Anda tidak dapat mencabut peran Administrator dari akun sendiri.';
    }

    $wasActiveAdmin = sipagu_users_is_active_admin($pdo, $id);
    $willActiveAdmin = $isActive && in_array('administrator', $fields['roles'], true);
    if ($wasActiveAdmin && !$willActiveAdmin && sipagu_users_count_active_admins($pdo, $id) < 1) {
        $errors[] = 'Sistem membutuhkan minimal satu pengguna aktif dengan peran Administrator.';
    }
    if ($errors) {
        throw new SipaguValidationException($errors);
    }

    $newHash = null;
    if ($password !== '') {
        $newHash = password_hash($password, PASSWORD_BCRYPT, ['cost' => SIPAGU_BCRYPT_COST]);
    }
    $now = sipagu_now_db();
    $idRole = sipagu_users_idrole($fields['roles'], (int) $existing['idRole']);

    $pdo->beginTransaction();
    try {
        $sets = ['idRole = ?', 'is_active = ?', 'nama = ?', 'username = ?'];
        $params = [$idRole, $isActive ? 1 : 0, $fields['nama'], $fields['username']];
        if ($ttdProvided) {
            $sets[] = 'ttd_scan = ?';
            $params[] = $ttdScan !== '' ? $ttdScan : null;
        }
        if ($newHash !== null) {
            $sets[] = 'password = ?';
            $params[] = $newHash;
        }
        $sets[] = 'updated_at = ?';
        $params[] = $now;
        $params[] = $id;
        $upd = $pdo->prepare('UPDATE `user` SET ' . implode(', ', $sets) . ' WHERE id = ?');
        $upd->execute($params);

        $del = $pdo->prepare('DELETE FROM user_roles WHERE user_id = ?');
        $del->execute([$id]);
        $ins = $pdo->prepare('INSERT INTO user_roles (user_id, role) VALUES (?, ?)');
        foreach ($fields['roles'] as $role) {
            $ins->execute([$id, $role]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return sipagu_users_answer($pdo, $id, 'Data pengguna berhasil diperbarui.');
}

function sipagu_handle_users_delete(PDO $pdo, array $b)
{
    $current = sipagu_require_admin($pdo);
    $id = (int) ($b['id'] ?? 0);
    if ($id === (int) $current['id']) {
        throw new SipaguValidationException(['Anda tidak dapat menghapus akun sendiri.']);
    }
    $stmt = $pdo->prepare('SELECT id, nama, username FROM `user` WHERE id = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        throw new SipaguValidationException(['Pengguna tidak ditemukan.']);
    }
    if (sipagu_users_is_active_admin($pdo, $id) && sipagu_users_count_active_admins($pdo, $id) < 1) {
        throw new SipaguValidationException(['Sistem membutuhkan minimal satu pengguna aktif dengan peran Administrator.']);
    }

    // Bila pengguna masih tercatat sebagai PJ/PUMK di surat atau kegiatan, nonaktifkan (jangan hapus relasi).
    $stmt = $pdo->prepare('SELECT (SELECT COUNT(*) FROM surat WHERE pjid = ? OR pumkid = ?) + (SELECT COUNT(*) FROM kegiatan WHERE pjid = ? OR pumkid = ?)');
    $stmt->execute([$id, $id, $id, $id]);
    $referenced = (int) $stmt->fetchColumn();

    $pdo->beginTransaction();
    try {
        if ($referenced > 0) {
            $upd = $pdo->prepare('UPDATE `user` SET is_active = 0, updated_at = ? WHERE id = ?');
            $upd->execute([sipagu_now_db(), $id]);
            $message = 'Pengguna "' . $existing['nama'] . '" dinonaktifkan karena masih tercatat sebagai PJ/PUMK.';
        } else {
            $delRoles = $pdo->prepare('DELETE FROM user_roles WHERE user_id = ?');
            $delRoles->execute([$id]);
            $delUser = $pdo->prepare('DELETE FROM `user` WHERE id = ?');
            $delUser->execute([$id]);
            $message = 'Pengguna "' . $existing['nama'] . '" berhasil dihapus.';
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return [
        'users'      => sipagu_users_public_list($pdo),
        'deleted_id' => $id,
        'message'    => $message,
    ];
}
