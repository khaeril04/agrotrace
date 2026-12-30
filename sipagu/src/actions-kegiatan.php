<?php
/**
 * SIPAGU — aksi kegiatan & RAB.
 */

function sipagu_text($value, $max = null)
{
    $text = trim((string) ($value ?? ''));
    if ($max !== null && function_exists('mb_substr')) {
        $text = mb_substr($text, 0, $max, 'UTF-8');
    }
    return $text;
}

function sipagu_normalize_kegiatan_fields(PDO $pdo, array $b, $editingId, array &$errors)
{
    $nama   = sipagu_text($b['nama'] ?? '', 150);
    $kode   = sipagu_text($b['kode'] ?? '', 30);
    $pj     = sipagu_text($b['penanggungJawab'] ?? '', 120);
    $sumber = sipagu_text($b['sumberDana'] ?? '', 100);
    $pagu   = (int) round((float) ($b['pagu'] ?? 0));
    $pjid   = (int) ($b['pjid'] ?? 0);
    $pumkid = (int) ($b['pumkid'] ?? 0);

    // Penanggung jawab dapat dipilih dari tabel user (semua pengguna aktif).
    if ($pjid > 0) {
        $stmtU = $pdo->prepare('SELECT id, nama FROM `user` WHERE id = ? AND is_active = 1 LIMIT 1');
        $stmtU->execute([$pjid]);
        $u = $stmtU->fetch();
        if (!$u) {
            $errors[] = 'Penanggung jawab tidak ditemukan atau tidak aktif.';
            $pjid = 0;
        } else {
            $pj = (string) $u['nama'];
        }
    }
    if ($pumkid > 0) {
        $stmtP = $pdo->prepare('SELECT id FROM `user` WHERE id = ? AND is_active = 1 LIMIT 1');
        $stmtP->execute([$pumkid]);
        if (!$stmtP->fetch()) {
            $pumkid = 0;
        }
    }

    // Periode anggaran: kegiatan baru mengikuti periode login; edit mempertahankan tahun aslinya.
    $tahun = sipagu_tahun_anggaran();
    if ($editingId) {
        $stmtT = $pdo->prepare('SELECT tahun FROM kegiatan WHERE id = ?');
        $stmtT->execute([$editingId]);
        $t = $stmtT->fetchColumn();
        if ($t !== false && $t !== null) {
            $tahun = (int) $t;
        }
    }

    if ($nama === '') $errors[] = 'Nama kegiatan wajib diisi.';
    if ($kode === '') {
        $errors[] = 'Kode kegiatan wajib diisi.';
    } else {
        if ($editingId) {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM kegiatan WHERE LOWER(kode) = LOWER(?) AND tahun = ? AND id <> ?');
            $stmt->execute([$kode, $tahun, $editingId]);
        } else {
            $stmt = $pdo->prepare('SELECT COUNT(*) FROM kegiatan WHERE LOWER(kode) = LOWER(?) AND tahun = ?');
            $stmt->execute([$kode, $tahun]);
        }
        if ((int) $stmt->fetchColumn() > 0) {
            $errors[] = 'Kode kegiatan "' . $kode . '" sudah digunakan pada periode tahun ' . $tahun . '.';
        }
    }
    if ($pj === '') $errors[] = 'Penanggung jawab wajib diisi.';
    if ($pagu <= 0) $errors[] = 'Pagu anggaran harus lebih dari 0.';

    return [
        'nama'            => $nama,
        'kode'            => $kode,
        'pjid'            => $pjid,
        'pumkid'          => $pumkid,
        'penanggungJawab' => $pj,
        'sumberDana'      => $sumber,
        'pagu'            => $pagu,
        'tahun'           => $tahun,
    ];
}

function sipagu_handle_kegiatan_create(PDO $pdo, array $b)
{
    sipagu_require_manage_kegiatan($pdo);
    $errors = [];
    $fields = sipagu_normalize_kegiatan_fields($pdo, $b, null, $errors);

    $rabInput = isset($b['rab']) && is_array($b['rab']) ? $b['rab'] : [];
    // RAB opsional saat membuat kegiatan; item dapat ditambahkan kemudian melalui rab.save.

    $rab = [];
    $seen = [];
    $totalRab = 0;
    foreach ($rabInput as $i => $it) {
        $rowNo  = $i + 1;
        $kode   = sipagu_text($it['kode'] ?? '', 20);
        $uraian = sipagu_text($it['uraian'] ?? '', 180);
        $volume = (float) ($it['volume'] ?? 0);
        $satuan = sipagu_text($it['satuan'] ?? '', 30);
        $harga  = (int) round((float) ($it['hargaSatuan'] ?? 0));

        if ($kode === '') $kode = (string) $rowNo;
        if ($uraian === '') $errors[] = 'Uraian item RAB ke-' . $rowNo . ' wajib diisi.';
        if (!is_numeric($it['volume'] ?? null) || !is_finite($volume) || $volume <= 0) $errors[] = 'Volume item RAB ke-' . $rowNo . ' harus lebih dari 0.';
        if ($satuan === '') $errors[] = 'Satuan item RAB ke-' . $rowNo . ' wajib diisi.';
        if ($harga <= 0) $errors[] = 'Harga satuan item RAB ke-' . $rowNo . ' harus lebih dari 0.';
        $key = strtolower($kode);
        if (isset($seen[$key])) $errors[] = 'Kode item RAB "' . $kode . '" digunakan lebih dari sekali.';
        $seen[$key] = true;

        $subtotal = (int) round($volume * $harga);
        $totalRab += $subtotal;
        $rab[] = [
            'kode'        => $kode,
            'uraian'      => $uraian,
            'volume'      => $volume,
            'satuan'      => $satuan,
            'hargaSatuan' => $harga,
        ];
    }

    if ($fields['pagu'] > 0 && $totalRab > $fields['pagu']) {
        $errors[] = 'Total RAB (' . sipagu_rupiah($totalRab) . ') melebihi pagu anggaran (' . sipagu_rupiah($fields['pagu']) . ').';
    }
    if ($errors) throw new SipaguValidationException($errors);

    $id = sipagu_new_id('keg');
    $now = sipagu_now_db();
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("INSERT INTO kegiatan (id, tahun, kode, nama, pjid, pumkid, penanggung_jawab, sumber_dana, pagu, asal, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'sipagu', ?, ?)");
        $stmt->execute([$id, $fields['tahun'], $fields['kode'], $fields['nama'], $fields['pjid'], $fields['pumkid'], $fields['penanggungJawab'], $fields['sumberDana'], $fields['pagu'], $now, $now]);

        $ins = $pdo->prepare('INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($rab as $idx => $item) {
            $ins->execute([sipagu_new_id('rab'), $id, $item['kode'], $item['uraian'], $item['volume'], $item['satuan'], $item['hargaSatuan'], $idx + 1]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    return array_merge(sipagu_fetch_all($pdo), ['kegiatan_id' => $id]);
}

function sipagu_handle_kegiatan_update(PDO $pdo, array $b)
{
    sipagu_require_manage_kegiatan($pdo);
    $id = sipagu_text($b['id'] ?? '', 40);
    $keg = sipagu_find_kegiatan($pdo, $id);
    if (!$keg) throw new SipaguValidationException(['Kegiatan tidak ditemukan.']);

    $errors = [];
    $fields = sipagu_normalize_kegiatan_fields($pdo, $b, $id, $errors);
    $totalRab = sipagu_total_rab($pdo, $id);
    if ($fields['pagu'] > 0 && $fields['pagu'] < $totalRab) {
        $errors[] = 'Pagu anggaran tidak boleh lebih kecil dari total RAB saat ini (' . sipagu_rupiah($totalRab) . ').';
    }
    if ($errors) throw new SipaguValidationException($errors);

    $now = sipagu_now_db();
    $stmt = $pdo->prepare('UPDATE kegiatan SET kode = ?, nama = ?, pjid = ?, pumkid = ?, penanggung_jawab = ?, sumber_dana = ?, pagu = ?, updated_at = ? WHERE id = ?');
    $stmt->execute([$fields['kode'], $fields['nama'], $fields['pjid'], $fields['pumkid'], $fields['penanggungJawab'], $fields['sumberDana'], $fields['pagu'], $now, $id]);
    return array_merge(sipagu_fetch_all($pdo), ['kegiatan_id' => $id]);
}

function sipagu_handle_kegiatan_delete(PDO $pdo, array $b)
{
    sipagu_require_manage_kegiatan($pdo);
    $id = sipagu_text($b['id'] ?? '', 40);
    $keg = sipagu_find_kegiatan($pdo, $id);
    if (!$keg) throw new SipaguValidationException(['Kegiatan tidak ditemukan.']);

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM pengajuan WHERE kegiatan_id = ?');
    $stmt->execute([$id]);
    $count = (int) $stmt->fetchColumn();
    if ($count > 0) {
        throw new SipaguValidationException([
            'Kegiatan "' . $keg['nama'] . '" sudah memiliki ' . $count . ' pengajuan. Riwayat pengajuan harus tetap tersimpan agar rekap anggaran tidak hilang.'
        ], 'Kegiatan tidak dapat dihapus karena sudah memiliki riwayat pengajuan.');
    }

    $stmt = $pdo->prepare('DELETE FROM kegiatan WHERE id = ?');
    $stmt->execute([$id]);
    return sipagu_fetch_all($pdo);
}

function sipagu_handle_rab_save(PDO $pdo, array $b)
{
    $errors = [];
    $kegId = sipagu_text($b['kegiatanId'] ?? '', 40);
    $itemId = sipagu_text($b['id'] ?? '', 40);
    $actor = sipagu_require_edit_keuangan($pdo);
    sipagu_require_kegiatan_akses($pdo, $actor, $kegId);
    $keg = sipagu_find_kegiatan($pdo, $kegId);
    if (!$keg) throw new SipaguValidationException(['Kegiatan tidak ditemukan.']);

    $existing = null;
    if ($itemId !== '') {
        $existing = $pdo->prepare('SELECT * FROM rab_item WHERE id = ? AND kegiatan_id = ?');
        $existing->execute([$itemId, $kegId]);
        $existing = $existing->fetch() ?: null;
        if (!$existing) throw new SipaguValidationException(['Item RAB tidak ditemukan pada kegiatan ini.']);
    }

    $uraian = sipagu_text($b['uraian'] ?? '', 180);
    $kode   = sipagu_text($b['kode'] ?? '', 20);
    $volume = (float) ($b['volume'] ?? 0);
    $satuan = sipagu_text($b['satuan'] ?? '', 30);
    $harga  = (int) round((float) ($b['hargaSatuan'] ?? 0));

    $usedVol = 0.0;
    if ($existing) {
        $stmt = $pdo->prepare("SELECT COALESCE(SUM(pi.volume), 0) FROM pengajuan_item pi INNER JOIN pengajuan p ON p.id = pi.pengajuan_id WHERE pi.rab_item_id = ? AND p.status <> 'ditolak'");
        $stmt->execute([$itemId]);
        $usedVol = (float) $stmt->fetchColumn();
    }
    $locked = $existing && $usedVol > 1e-9;
    if ($locked) {
        $volume = (float) $existing['volume'];
        $satuan = (string) $existing['satuan'];
        $harga  = (int) $existing['harga_satuan'];
    }

    if ($kode === '') {
        $kode = $existing ? (string) $existing['kode'] : sipagu_next_rab_kode($pdo, $keg);
    }
    if ($uraian === '') $errors[] = 'Uraian mata anggaran wajib diisi.';
    if (!is_numeric($b['volume'] ?? null) || !is_finite($volume) || $volume <= 0) $errors[] = 'Volume harus lebih dari 0.';
    if ($satuan === '') $errors[] = 'Satuan wajib diisi.';
    if ($harga <= 0) $errors[] = 'Harga satuan harus lebih dari 0.';
    if ($existing && $volume < $usedVol - 1e-9) {
        $errors[] = 'Volume tidak boleh lebih kecil dari volume yang sudah terpakai (' . sipagu_qty($usedVol) . ' ' . $existing['satuan'] . ').';
    }

    if ($itemId !== '') {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM rab_item WHERE kegiatan_id = ? AND LOWER(kode) = LOWER(?) AND id <> ?');
        $stmt->execute([$kegId, $kode, $itemId]);
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM rab_item WHERE kegiatan_id = ? AND LOWER(kode) = LOWER(?)');
        $stmt->execute([$kegId, $kode]);
    }
    if ((int) $stmt->fetchColumn() > 0) {
        $errors[] = 'Kode item RAB "' . $kode . '" sudah digunakan pada kegiatan ini.';
    }

    $totalRab = 0;
    foreach (sipagu_rab_rows($pdo, $kegId) as $row) {
        if ($itemId !== '' && $row['id'] === $itemId) continue;
        $totalRab += (int) round(((float) $row['volume']) * ((int) $row['harga_satuan']));
    }
    $newAmount = (int) round($volume * $harga);
    $totalRab += $newAmount;
    if ($totalRab > (int) $keg['pagu']) {
        $maxNew = (int) $keg['pagu'] - ($totalRab - $newAmount);
        $errors[] = 'Jumlah item (' . sipagu_rupiah($newAmount) . ') melebihi ruang RAB yang tersedia (' . sipagu_rupiah($maxNew) . '). Kurangi volume/harga atau perbesar pagu kegiatan.';
    }
    if ($errors) throw new SipaguValidationException($errors);

    $now = sipagu_now_db();
    $pdo->beginTransaction();
    try {
        if ($existing) {
            $stmt = $pdo->prepare('UPDATE rab_item SET kode = ?, uraian = ?, volume = ?, satuan = ?, harga_satuan = ? WHERE id = ? AND kegiatan_id = ?');
            $stmt->execute([$kode, $uraian, $volume, $satuan, $harga, $itemId, $kegId]);
            $savedId = $itemId;
        } else {
            $stmt = $pdo->prepare('SELECT COALESCE(MAX(urutan), 0) FROM rab_item WHERE kegiatan_id = ?');
            $stmt->execute([$kegId]);
            $urutan = (int) $stmt->fetchColumn() + 1;
            $savedId = sipagu_new_id('rab');
            $stmt = $pdo->prepare('INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$savedId, $kegId, $kode, $uraian, $volume, $satuan, $harga, $urutan]);
        }
        $stmt = $pdo->prepare('UPDATE kegiatan SET updated_at = ? WHERE id = ?');
        $stmt->execute([$now, $kegId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    return array_merge(sipagu_fetch_all($pdo), ['rab_id' => $savedId]);
}

function sipagu_handle_rab_delete(PDO $pdo, array $b)
{
    $kegId = sipagu_text($b['kegiatanId'] ?? '', 40);
    $itemId = sipagu_text($b['id'] ?? '', 40);
    $actor = sipagu_require_edit_keuangan($pdo);
    sipagu_require_kegiatan_akses($pdo, $actor, $kegId);
    $stmt = $pdo->prepare('SELECT * FROM rab_item WHERE id = ? AND kegiatan_id = ?');
    $stmt->execute([$itemId, $kegId]);
    $item = $stmt->fetch() ?: null;
    if (!$item) throw new SipaguValidationException(['Item RAB tidak ditemukan.']);

    $stmt = $pdo->prepare("SELECT COALESCE(SUM(pi.volume), 0) AS volume, COALESCE(SUM(pi.subtotal), 0) AS nilai FROM pengajuan_item pi INNER JOIN pengajuan p ON p.id = pi.pengajuan_id WHERE pi.rab_item_id = ? AND p.status <> 'ditolak'");
    $stmt->execute([$itemId]);
    $used = $stmt->fetch();
    if ((float) $used['volume'] > 1e-9) {
        throw new SipaguValidationException([
            'Item "' . $item['uraian'] . '" sudah terpakai pada pengajuan aktif sebesar ' . sipagu_qty($used['volume']) . ' ' . $item['satuan'] . ' (' . sipagu_rupiah($used['nilai']) . ').',
            'Kurangi atau hapus pengajuan aktif yang memakai item ini terlebih dahulu.'
        ], 'Item RAB tidak dapat dihapus karena sudah terpakai pada pengajuan aktif.');
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('DELETE FROM rab_item WHERE id = ? AND kegiatan_id = ?');
        $stmt->execute([$itemId, $kegId]);
        $stmt = $pdo->prepare('UPDATE kegiatan SET updated_at = ? WHERE id = ?');
        $stmt->execute([sipagu_now_db(), $kegId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    return sipagu_fetch_all($pdo);
}
