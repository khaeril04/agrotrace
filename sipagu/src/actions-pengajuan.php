<?php
/**
 * SIPAGU — aksi pengajuan (buat, edit, ubah status, hapus).
 */

function sipagu_valid_date($value)
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $value, $m)) {
        return false;
    }
    return checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
}

function sipagu_lock_kegiatan(PDO $pdo, $kegiatanId)
{
    if (sipagu_driver() === 'mysql') {
        $stmt = $pdo->prepare('SELECT id FROM kegiatan WHERE id = ? FOR UPDATE');
        $stmt->execute([$kegiatanId]);
    }
}

function sipagu_insert_pengajuan_item(PDO $pdo, $pengajuanId, array $item, $urutan)
{
    $stmt = $pdo->prepare('INSERT INTO pengajuan_item (pengajuan_id, rab_item_id, kode, uraian, satuan, harga_satuan, volume, subtotal, urutan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([
        $pengajuanId,
        $item['rabItemId'],
        $item['kode'],
        $item['uraian'],
        $item['satuan'],
        $item['hargaSatuan'],
        $item['volume'],
        $item['subtotal'],
        $urutan,
    ]);
}

function sipagu_upload_dir_pengajuan()
{
    $dir = __DIR__ . '/../uploads/pengajuan';
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    return $dir;
}

function sipagu_safe_upload_name($name)
{
    $name = basename((string) $name);
    return preg_match('/^[A-Za-z0-9._-]{1,180}$/', $name) ? $name : '';
}

/**
 * Unggah surat pengajuan (opsional): simpan berkas PDF dan ekstrak data
 * nomor, tanggal, kegiatan, keperluan, nominal, serta rincian item/satuan.
 */
function sipagu_handle_pengajuan_parse(PDO $pdo, array $b)
{
    sipagu_require_edit_keuangan($pdo);
    if (!class_exists('SuratPengajuanPdf')) {
        require_once __DIR__ . '/surat-pdf.php';
    }
    $filename = trim((string) ($b['filename'] ?? ''));
    $data = (string) ($b['dataBase64'] ?? '');
    $errors = [];
    if ($filename === '' || !preg_match('/\.pdf$/i', $filename)) {
        $errors[] = 'Berkas surat pengajuan harus berformat PDF.';
    }
    if (strpos($data, ',') !== false && stripos(substr($data, 0, 80), 'base64') !== false) {
        $data = substr($data, strpos($data, ',') + 1);
    }
    $raw = base64_decode(preg_replace('/\s+/', '', $data), true);
    if ($raw === false || $raw === '') {
        $errors[] = 'Berkas PDF tidak valid atau kosong.';
    } elseif (strlen($raw) > 8 * 1024 * 1024) {
        $errors[] = 'Ukuran berkas PDF maksimal 8 MB.';
    } elseif (strncmp($raw, '%PDF-', 5) !== 0) {
        $errors[] = 'Berkas bukan PDF yang valid.';
    }
    if ($errors) {
        throw new SipaguValidationException($errors);
    }

    $dir = sipagu_upload_dir_pengajuan();
    $stored = 'pengajuan-' . date('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.pdf';
    if (@file_put_contents($dir . '/' . $stored, $raw) === false) {
        throw new SipaguValidationException(['Berkas surat pengajuan gagal disimpan di server.']);
    }

    $extracted = null;
    $warning = '';
    $tmp = tempnam(sys_get_temp_dir(), 'sipagu_pdf_');
    if ($tmp !== false) {
        file_put_contents($tmp, $raw);
        try {
            $extracted = SuratPengajuanPdf::extract($tmp);
        } catch (Throwable $e) {
            $warning = $e->getMessage();
        } finally {
            @unlink($tmp);
        }
    }

    return [
        'file'      => $stored,
        'url'       => '../uploads/pengajuan/' . rawurlencode($stored),
        'warning'   => $warning,
        'extracted' => $extracted ?: [
            'nomor' => '', 'tanggal' => '', 'tanggal_text' => '', 'tahun' => 0,
            'kegiatan' => '', 'keperluan' => '', 'nominal' => 0, 'items' => [], 'satuan' => [],
        ],
    ];
}

function sipagu_insert_riwayat(PDO $pdo, $pengajuanId, $status, $note, $waktu)
{
    $stmt = $pdo->prepare('INSERT INTO pengajuan_riwayat (pengajuan_id, status, catatan, waktu) VALUES (?, ?, ?, ?)');
    $stmt->execute([$pengajuanId, $status, $note, $waktu]);
}

function sipagu_handle_pengajuan_save(PDO $pdo, array $b)
{
    $actor = sipagu_require_edit_keuangan($pdo);
    $id       = sipagu_text($b['id'] ?? '', 40);
    $existing = null;
    if ($id !== '') {
        $existing = sipagu_find_pengajuan($pdo, $id);
        if (!$existing) throw new SipaguValidationException(['Pengajuan tidak ditemukan.']);
        if ($existing['status'] === 'ditolak') {
            throw new SipaguValidationException(['Pengajuan yang ditolak tidak dapat diedit. Aktifkan kembali terlebih dahulu bila diperlukan.']);
        }
    }

    $kegId = $existing ? $existing['kegiatan_id'] : sipagu_text($b['kegiatanId'] ?? '', 40);
    sipagu_require_kegiatan_akses($pdo, $actor, $kegId);
    $keg = sipagu_find_kegiatan($pdo, $kegId);
    if (!$keg) throw new SipaguValidationException(['Kegiatan belum dipilih atau tidak ditemukan.']);

    $nomor   = sipagu_text($b['nomorSurat'] ?? '', 100);
    $tanggal = sipagu_text($b['tanggal'] ?? '', 10);
    $perihal = sipagu_text($b['perihal'] ?? '', 200);

    if ($existing) {
        $status = $existing['status'];
    } else {
        $statusInput = (string) ($b['status'] ?? 'diajukan');
        $status = in_array($statusInput, ['diajukan', 'dicairkan'], true) ? $statusInput : '';
    }

    $errors = [];
    if ($nomor === '') $errors[] = 'Nomor surat pengajuan wajib diisi.';
    if ($tanggal === '') $errors[] = 'Tanggal surat pengajuan wajib diisi.';
    elseif (!sipagu_valid_date($tanggal)) $errors[] = 'Format tanggal surat tidak valid.';
    if ($perihal === '') $errors[] = 'Perihal pengajuan wajib diisi.';
    if (!$existing && $status === '') $errors[] = 'Status awal pengajuan tidak valid.';
    $itemsInput = isset($b['items']) && is_array($b['items']) ? $b['items'] : [];
    if (!count($itemsInput)) $errors[] = 'Tambahkan minimal satu item pengajuan.';

    // Berkas surat pengajuan (opsional). Pada edit, berkas lama dipertahankan
    // bila tidak ada berkas baru yang dikirim.
    $fileToStore = $existing ? (string) ($existing['file_pengajuan'] ?? '') : '';
    if (array_key_exists('filePengajuan', $b)) {
        $fileInput = trim((string) $b['filePengajuan']);
        if ($fileInput !== '') {
            $cleanFile = sipagu_safe_upload_name($fileInput);
            if ($cleanFile === '' || !is_file(sipagu_upload_dir_pengajuan() . '/' . $cleanFile)) {
                $errors[] = 'Berkas surat pengajuan tidak ditemukan. Unggah ulang berkas PDF.';
            } else {
                $fileToStore = $cleanFile;
            }
        }
    }

    // Jenis pengajuan hasil pembacaan PDF (opsional): Dinas / NDinas / Keduanya.
    $jenisToStore = $existing ? (string) ($existing['jenis'] ?? '') : '';
    if (array_key_exists('jenis', $b)) {
        $jenisInput = trim((string) $b['jenis']);
        $jenisToStore = in_array($jenisInput, ['Dinas', 'NDinas', 'Keduanya'], true) ? $jenisInput : '';
    }
    if ($errors) throw new SipaguValidationException($errors);

    $savedId = $existing ? $id : sipagu_new_id('pg');
    $note = $existing ? 'Data pengajuan diperbarui' : ($status === 'dicairkan' ? 'Pengajuan dibuat dan langsung dicairkan' : 'Pengajuan dibuat');

    $pdo->beginTransaction();
    try {
        sipagu_lock_kegiatan($pdo, $kegId);

        $errors = [];
        $rabMap = sipagu_rab_rows($pdo, $kegId);
        $normalized = [];
        $required = [];
        $total = 0;

        foreach ($itemsInput as $i => $it) {
            $rowNo = $i + 1;
            if (!is_array($it)) {
                $errors[] = 'Item pengajuan ke-' . $rowNo . ' tidak valid.';
                continue;
            }
            $rabId = sipagu_text($it['rabItemId'] ?? '', 40);
            if ($rabId === '' || !isset($rabMap[$rabId])) {
                $errors[] = 'Item pengajuan ke-' . $rowNo . ' belum memilih mata anggaran RAB yang valid.';
                continue;
            }
            $volRaw = $it['volume'] ?? null;
            $volume = (float) $volRaw;
            $rab = $rabMap[$rabId];
            if (!is_numeric($volRaw) || !is_finite($volume) || $volume <= 0) {
                $errors[] = 'Volume item ke-' . $rowNo . ' (' . $rab['uraian'] . ') harus lebih dari 0.';
                continue;
            }
            $harga = (int) $rab['harga_satuan'];
            $subtotal = (int) round($volume * $harga);
            $required[$rabId] = ($required[$rabId] ?? 0) + $volume;
            $normalized[] = [
                'rabItemId'   => $rabId,
                'kode'        => $rab['kode'],
                'uraian'      => $rab['uraian'],
                'satuan'      => $rab['satuan'],
                'hargaSatuan' => $harga,
                'volume'      => $volume,
                'subtotal'    => $subtotal,
            ];
            $total += $subtotal;
        }

        $usage = sipagu_rab_usage($pdo, $kegId, $existing ? $id : null);
        foreach ($required as $rabId => $vol) {
            $rab = $rabMap[$rabId];
            $usedVol = isset($usage[$rabId]) ? (float) $usage[$rabId]['volume'] : 0.0;
            $remaining = (float) $rab['volume'] - $usedVol;
            if ($vol > $remaining + 1e-9) {
                $errors[] = 'Volume "' . $rab['uraian'] . '" melebihi sisa RAB: diminta ' . sipagu_qty($vol) . ' ' . $rab['satuan'] . ', tersisa ' . sipagu_qty(max(0, $remaining)) . ' ' . $rab['satuan'] . '.';
            }
        }

        if ($total > 0) {
            $activeExcl = sipagu_total_active($pdo, $kegId, $existing ? $id : null);
            $remainingBudget = (int) $keg['pagu'] - $activeExcl;
            if ($total > $remainingBudget) {
                $errors[] = 'Nilai pengajuan (' . sipagu_rupiah($total) . ') melebihi sisa anggaran kegiatan (' . sipagu_rupiah($remainingBudget) . ').';
            }
        }

        if ($existing && $existing['status'] === 'dicairkan') {
            $envSpent = sipagu_fisik_pengajuan($pdo, $id);
            if ($total < $envSpent) {
                $errors[] = 'Nilai pengajuan (' . sipagu_rupiah($total) . ') tidak boleh lebih kecil dari realisasi fisik yang sudah diambil dari amplop ini (' . sipagu_rupiah($envSpent) . ').';
            }
            $totalDicairkanLain = sipagu_total_dicairkan($pdo, $kegId, $id);
            $totalFisikKeg = sipagu_total_fisik($pdo, $kegId);
            if ($totalDicairkanLain + $total < $totalFisikKeg) {
                $errors[] = 'Total dana dicairkan kegiatan setelah perubahan (' . sipagu_rupiah($totalDicairkanLain + $total) . ') akan lebih kecil dari realisasi fisik yang sudah tercatat (' . sipagu_rupiah($totalFisikKeg) . '). Hapus realisasi fisik terlebih dahulu.';
            }
        }

        if ($errors) {
            throw new SipaguValidationException($errors);
        }

        $now = sipagu_now_db();
        if ($existing) {
            $stmt = $pdo->prepare('UPDATE pengajuan SET nomor_surat = ?, tanggal = ?, perihal = ?, file_pengajuan = ?, jenis = ?, updated_at = ? WHERE id = ?');
            $stmt->execute([$nomor, $tanggal, $perihal, $fileToStore, $jenisToStore, $now, $id]);
            $stmt = $pdo->prepare('DELETE FROM pengajuan_item WHERE pengajuan_id = ?');
            $stmt->execute([$id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO pengajuan (id, kegiatan_id, nomor_surat, tanggal, perihal, file_pengajuan, jenis, status, catatan, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$savedId, $kegId, $nomor, $tanggal, $perihal, $fileToStore, $jenisToStore, $status, '', $now, $now]);
        }

        foreach ($normalized as $idx => $item) {
            sipagu_insert_pengajuan_item($pdo, $savedId, $item, $idx + 1);
        }
        sipagu_insert_riwayat($pdo, $savedId, $status, $note, $now);

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    return array_merge(sipagu_fetch_all($pdo), ['pengajuan_id' => $savedId]);
}

function sipagu_handle_pengajuan_status(PDO $pdo, array $b)
{
    $actor = sipagu_require_edit_keuangan($pdo);
    $id = sipagu_text($b['id'] ?? '', 40);
    $next = (string) ($b['status'] ?? '');
    if (!in_array($next, ['diajukan', 'dicairkan', 'ditolak'], true)) {
        throw new SipaguValidationException(['Status pengajuan tidak valid.']);
    }
    $existing = sipagu_find_pengajuan($pdo, $id);
    if (!$existing) throw new SipaguValidationException(['Pengajuan tidak ditemukan.']);
    sipagu_require_kegiatan_akses($pdo, $actor, $existing['kegiatan_id']);

    $current = $existing['status'];
    if ($current === $next) {
        return sipagu_fetch_all($pdo);
    }
    $allowed = [
        'diajukan'  => ['dicairkan', 'ditolak'],
        'dicairkan' => ['diajukan', 'ditolak'],
        'ditolak'   => ['diajukan'],
    ];
    if (!in_array($next, $allowed[$current] ?? [], true)) {
        throw new SipaguValidationException(['Perubahan status dari "' . $current . '" ke "' . $next . '" tidak diizinkan.']);
    }

    $kegId = $existing['kegiatan_id'];
    $keg = sipagu_find_kegiatan($pdo, $kegId);
    if (!$keg) throw new SipaguValidationException(['Kegiatan terkait pengajuan tidak ditemukan.']);

    if ($next === 'diajukan' && $current === 'ditolak') {
        $note = 'Pengajuan diaktifkan kembali';
    } elseif ($next === 'dicairkan') {
        $note = 'Dana dicairkan';
    } elseif ($next === 'ditolak') {
        $note = 'Pengajuan ditolak';
    } else {
        $note = 'Pencairan dibatalkan, status kembali diajukan';
    }

    $pdo->beginTransaction();
    try {
        sipagu_lock_kegiatan($pdo, $kegId);

        if ($current === 'dicairkan' && $next !== 'dicairkan') {
            $errors = [];
            $envSpent = sipagu_fisik_pengajuan($pdo, $id);
            if ($envSpent > 0) {
                $errors[] = 'Pengajuan ini sudah memiliki realisasi fisik sebesar ' . sipagu_rupiah($envSpent) . ' yang diambil dari amplopnya. Hapus atau pindahkan realisasi fisik tersebut terlebih dahulu.';
            } else {
                $totalDicairkanLain = sipagu_total_dicairkan($pdo, $kegId, $id);
                $totalFisikKeg = sipagu_total_fisik($pdo, $kegId);
                if ($totalFisikKeg > $totalDicairkanLain) {
                    $errors[] = 'Jika status pengajuan ini diubah, total dana dicairkan kegiatan (' . sipagu_rupiah($totalDicairkanLain) . ') akan lebih kecil dari realisasi fisik yang sudah tercatat (' . sipagu_rupiah($totalFisikKeg) . '). Hapus realisasi fisik langsung terlebih dahulu.';
                }
            }
            if ($errors) throw new SipaguValidationException($errors);
        }

        if ($next === 'diajukan' && $current === 'ditolak') {
            $errors = [];
            $items = sipagu_pengajuan_items($pdo, $id);
            if (!count($items)) $errors[] = 'Pengajuan tidak memiliki item untuk diaktifkan.';
            $rabMap = sipagu_rab_rows($pdo, $kegId);
            $usage = sipagu_rab_usage($pdo, $kegId, $id);
            $required = [];
            $total = 0;
            foreach ($items as $it) {
                $rabId = $it['rab_item_id'];
                if ($rabId === null || $rabId === '' || !isset($rabMap[$rabId])) {
                    $errors[] = 'Mata anggaran "' . $it['uraian'] . '" sudah tidak tersedia di RAB, sehingga pengajuan tidak dapat diaktifkan.';
                    continue;
                }
                $required[$rabId] = ($required[$rabId] ?? 0) + (float) $it['volume'];
                $total += (int) $it['subtotal'];
            }
            foreach ($required as $rabId => $vol) {
                $rab = $rabMap[$rabId];
                $usedVol = isset($usage[$rabId]) ? (float) $usage[$rabId]['volume'] : 0.0;
                $remaining = (float) $rab['volume'] - $usedVol;
                if ($vol > $remaining + 1e-9) {
                    $errors[] = 'Volume "' . $rab['uraian'] . '" tidak mencukupi: butuh ' . sipagu_qty($vol) . ' ' . $rab['satuan'] . ', sisa RAB ' . sipagu_qty(max(0, $remaining)) . ' ' . $rab['satuan'] . '.';
                }
            }
            if ($total > 0) {
                $activeExcl = sipagu_total_active($pdo, $kegId, $id);
                $remainingBudget = (int) $keg['pagu'] - $activeExcl;
                if ($total > $remainingBudget) {
                    $errors[] = 'Sisa anggaran kegiatan tidak mencukupi: butuh ' . sipagu_rupiah($total) . ', sisa ' . sipagu_rupiah($remainingBudget) . '.';
                }
            }
            if ($errors) throw new SipaguValidationException($errors);
        }

        $now = sipagu_now_db();
        $stmt = $pdo->prepare('UPDATE pengajuan SET status = ?, updated_at = ? WHERE id = ?');
        $stmt->execute([$next, $now, $id]);
        sipagu_insert_riwayat($pdo, $id, $next, $note, $now);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    return sipagu_fetch_all($pdo);
}

function sipagu_handle_pengajuan_delete(PDO $pdo, array $b)
{
    $actor = sipagu_require_edit_keuangan($pdo);
    $id = sipagu_text($b['id'] ?? '', 40);
    $existing = sipagu_find_pengajuan($pdo, $id);
    if (!$existing) throw new SipaguValidationException(['Pengajuan tidak ditemukan.']);
    sipagu_require_kegiatan_akses($pdo, $actor, $existing['kegiatan_id']);
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM realisasi_fisik WHERE pengajuan_id = ?');
    $stmt->execute([$id]);
    if ((int) $stmt->fetchColumn() > 0) {
        throw new SipaguValidationException(['Pengajuan tidak dapat dihapus karena sudah memiliki realisasi fisik yang diambil dari amplopnya. Hapus realisasi fisik terlebih dahulu.']);
    }
    if ($existing['status'] === 'dicairkan') {
        $totalDicairkanLain = sipagu_total_dicairkan($pdo, $existing['kegiatan_id'], $id);
        $totalFisikKeg = sipagu_total_fisik($pdo, $existing['kegiatan_id']);
        if ($totalFisikKeg > $totalDicairkanLain) {
            throw new SipaguValidationException(['Pengajuan tidak dapat dihapus karena total dana dicairkan kegiatan setelah penghapusan (' . sipagu_rupiah($totalDicairkanLain) . ') akan lebih kecil dari realisasi fisik yang sudah tercatat (' . sipagu_rupiah($totalFisikKeg) . '). Hapus realisasi fisik langsung terlebih dahulu.']);
        }
    }
    $stmt = $pdo->prepare('DELETE FROM pengajuan WHERE id = ?');
    $stmt->execute([$id]);
    $file = isset($existing['file_pengajuan']) ? sipagu_safe_upload_name($existing['file_pengajuan']) : '';
    if ($file !== '') {
        $path = sipagu_upload_dir_pengajuan() . '/' . $file;
        if (is_file($path)) {
            @unlink($path);
        }
    }
    return sipagu_fetch_all($pdo);
}
