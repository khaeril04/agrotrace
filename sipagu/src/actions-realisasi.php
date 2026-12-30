<?php
/**
 * SIPAGU — aksi realisasi fisik (penggunaan anggaran secara fisik).
 *
 * Dua sumber penggunaan:
 *  - pengajuan_id terisi : diambil dari amplop pengajuan (harus berstatus dicairkan)
 *  - pengajuan_id NULL   : langsung mengurangi total realisasi/dana dicairkan kegiatan
 */

function sipagu_handle_realisasi_save(PDO $pdo, array $b)
{
    $actor = sipagu_require_edit_keuangan($pdo);
    $id = sipagu_text($b['id'] ?? '', 40);
    $existing = null;
    if ($id !== '') {
        $stmt = $pdo->prepare('SELECT * FROM realisasi_fisik WHERE id = ?');
        $stmt->execute([$id]);
        $existing = $stmt->fetch() ?: null;
        if (!$existing) {
            throw new SipaguValidationException(['Realisasi fisik tidak ditemukan.']);
        }
    }

    $kegId = $existing ? $existing['kegiatan_id'] : sipagu_text($b['kegiatanId'] ?? '', 40);
    sipagu_require_kegiatan_akses($pdo, $actor, $kegId);
    $keg = sipagu_find_kegiatan($pdo, $kegId);
    if (!$keg) {
        throw new SipaguValidationException(['Kegiatan tidak ditemukan.']);
    }

    $tanggal = sipagu_text($b['tanggal'] ?? '', 10);
    $uraian = sipagu_text($b['uraian'] ?? '', 200);
    $jumlah = (int) round((float) ($b['jumlah'] ?? 0));
    $catatan = sipagu_text($b['catatan'] ?? '', 255);
    $pjRaw = $b['pengajuanId'] ?? null;
    $pengajuanId = ($pjRaw === null || $pjRaw === '') ? null : sipagu_text($pjRaw, 40);

    $errors = [];
    if ($tanggal === '') $errors[] = 'Tanggal realisasi wajib diisi.';
    elseif (!sipagu_valid_date($tanggal)) $errors[] = 'Format tanggal realisasi tidak valid.';
    if ($uraian === '') $errors[] = 'Uraian penggunaan wajib diisi.';
    if ($jumlah <= 0) $errors[] = 'Jumlah realisasi harus lebih dari 0.';
    if ($errors) throw new SipaguValidationException($errors);

    $savedId = $existing ? $id : sipagu_new_id('rf');

    $pdo->beginTransaction();
    try {
        sipagu_lock_kegiatan($pdo, $kegId);

        $errors = [];

        if ($pengajuanId !== null) {
            $stmt = $pdo->prepare('SELECT * FROM pengajuan WHERE id = ?');
            $stmt->execute([$pengajuanId]);
            $pj = $stmt->fetch() ?: null;
            if (!$pj) {
                $errors[] = 'Pengajuan sumber amplop tidak ditemukan.';
            } elseif ($pj['kegiatan_id'] !== $kegId) {
                $errors[] = 'Pengajuan sumber amplop bukan milik kegiatan ini.';
            } elseif ($pj['status'] !== 'dicairkan') {
                $errors[] = 'Dana amplop hanya tersedia dari pengajuan yang sudah dicairkan.';
            } else {
                $envAmount = sipagu_total_pengajuan($pdo, $pengajuanId);
                $envSpent = sipagu_fisik_pengajuan($pdo, $pengajuanId, $existing ? $id : null);
                $sisaAmplop = $envAmount - $envSpent;
                if ($jumlah > $sisaAmplop) {
                    $errors[] = 'Jumlah (' . sipagu_rupiah($jumlah) . ') melebihi sisa amplop pengajuan ' . $pj['nomor_surat'] . ' (' . sipagu_rupiah(max(0, $sisaAmplop)) . ').';
                }
            }
        }

        $totalFisikExcl = sipagu_total_fisik($pdo, $kegId, $existing ? $id : null);
        $totalDicairkan = sipagu_total_dicairkan($pdo, $kegId);
        $saldoKas = $totalDicairkan - $totalFisikExcl;
        if ($jumlah > $saldoKas) {
            $errors[] = 'Jumlah (' . sipagu_rupiah($jumlah) . ') melebihi saldo kas di tangan kegiatan (' . sipagu_rupiah(max(0, $saldoKas)) . ').' . ($pengajuanId === null ? '' : ' Periksa kembali penggunaan langsung yang telah tercatat.');
        }

        if ($errors) {
            throw new SipaguValidationException(array_values(array_unique($errors)));
        }

        $now = sipagu_now_db();
        if ($existing) {
            $stmt = $pdo->prepare('UPDATE realisasi_fisik SET pengajuan_id = ?, tanggal = ?, uraian = ?, jumlah = ?, catatan = ?, updated_at = ? WHERE id = ?');
            $stmt->execute([$pengajuanId, $tanggal, $uraian, $jumlah, $catatan, $now, $id]);
        } else {
            $stmt = $pdo->prepare('INSERT INTO realisasi_fisik (id, kegiatan_id, pengajuan_id, tanggal, uraian, jumlah, catatan, created_at, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$savedId, $kegId, $pengajuanId, $tanggal, $uraian, $jumlah, $catatan, $now, $now]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }

    return array_merge(sipagu_fetch_all($pdo), ['realisasi_id' => $savedId]);
}

function sipagu_handle_realisasi_delete(PDO $pdo, array $b)
{
    $actor = sipagu_require_edit_keuangan($pdo);
    $id = sipagu_text($b['id'] ?? '', 40);
    $stmt = $pdo->prepare('SELECT * FROM realisasi_fisik WHERE id = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch() ?: null;
    if (!$existing) {
        throw new SipaguValidationException(['Realisasi fisik tidak ditemukan.']);
    }
    sipagu_require_kegiatan_akses($pdo, $actor, $existing['kegiatan_id']);
    $stmt = $pdo->prepare('DELETE FROM realisasi_fisik WHERE id = ?');
    $stmt->execute([$id]);
    return sipagu_fetch_all($pdo);
}
