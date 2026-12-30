<?php
/**
 * SIPAGU — impor RAB dari berkas Excel (.xlsx).
 *
 * Mendukung dua bentuk umum:
 * 1. Tabel RAB sederhana: satu baris header berisi Kode, Uraian, Volume,
 *    Satuan, Harga Satuan (Jumlah opsional).
 * 2. Format RAB resmi bertingkat seperti "Rincian Anggaran Belanja":
 *    judul & alokasi dana di atas, header dua tingkat, kelompok kode akun
 *    (mis. 521211), sub-judul, lalu baris item dengan kolom Satuan/Jumlah/
 *    Harga Satuan/Jumlah Biaya.
 *
 * Data yang diambil hanya kolom yang dipakai SIPAGU: kode, uraian, volume,
 * satuan, dan harga satuan. Kolom lain (jenis komponen, rincian perhitungan,
 * tahap pengajuan, dan sebagainya) diabaikan.
 */

require_once __DIR__ . '/xlsx.php';

/* --------------------------------------------------------------------------
   Utilitas teks & angka
   -------------------------------------------------------------------------- */

function sipagu_rab_strlen($text)
{
    return function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
}

function sipagu_rab_substr($text, $start, $length)
{
    return function_exists('mb_substr') ? mb_substr($text, $start, $length, 'UTF-8') : substr($text, $start, $length);
}

function sipagu_rab_text($value)
{
    $text = (string) ($value ?? '');
    $text = str_replace(["\xC2\xA0", "\xE2\x80\x8B", "\r\n", "\r"], [' ', '', ' ', ' '], $text);
    $text = preg_replace('/\s+/u', ' ', $text);
    return trim((string) $text);
}

function sipagu_rab_label($value)
{
    $label = sipagu_rab_text($value);
    $label = strtolower($label);
    $label = preg_replace('/\s*:\s*$/', '', $label);
    $label = preg_replace('/\s+/', ' ', $label);
    return trim((string) $label);
}

/**
 * Mengubah nilai sel menjadi angka. Mendukung angka murni maupun teks
 * berformat Indonesia (Rp 2.760.000, 1,5, 20,000, dsb).
 *
 * @return float|null
 */
function sipagu_rab_number($value)
{
    if (is_int($value) || is_float($value)) {
        return is_finite((float) $value) ? (float) $value : null;
    }
    $s = sipagu_rab_text($value);
    if ($s === '') {
        return null;
    }
    $s = preg_replace('/^(?:rp\.?|idr)\s*/i', '', $s);
    $s = preg_replace('/\s*(?:,-|\.-)$/', '', trim((string) $s));
    $neg = false;
    if ($s !== '' && ($s[0] === '-' || $s[0] === '(')) {
        $neg = $s[0] === '-';
        $s = trim($s, "-() \t");
    }
    $s = preg_replace('/[^0-9,.\-]/', '', $s);
    if ($s === '' || $s === '-' || $s === '.' || $s === ',') {
        return null;
    }
    $hasComma = strpos($s, ',') !== false;
    $hasDot = strpos($s, '.') !== false;

    if ($hasComma && $hasDot) {
        $lastComma = strrpos($s, ',');
        $lastDot = strrpos($s, '.');
        if ($lastComma > $lastDot) {
            // Format Indonesia: 1.234.567,89
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        } else {
            // Format Inggris: 1,234,567.89
            $s = str_replace(',', '', $s);
        }
    } elseif ($hasComma) {
        if (preg_match('/^[0-9]{1,3}(,[0-9]{3})+$/', $s)) {
            $s = str_replace(',', '', $s);
        } else {
            $s = str_replace(',', '.', $s);
        }
    } elseif ($hasDot) {
        if (substr_count($s, '.') > 1) {
            $s = str_replace('.', '', $s);
        } elseif (preg_match('/^[1-9][0-9]{0,2}\.[0-9]{3}$/', $s)) {
            // Teks "20.000" / "1.900.000" -> pemisah ribuan.
            $s = str_replace('.', '', $s);
        }
    }
    if (!is_numeric($s)) {
        return null;
    }
    $number = (float) $s;
    return is_finite($number) ? ($neg ? -$number : $number) : null;
}

/* --------------------------------------------------------------------------
   Pembacaan sheet menjadi baris tabel
   -------------------------------------------------------------------------- */

function sipagu_rab_fill_merges(array $sheet)
{
    $rows = $sheet['rows'];
    $merges = $sheet['merges'];
    foreach ($merges as $merge) {
        list($c1, $r1, $c2, $r2) = $merge;
        $area = ($r2 - $r1 + 1) * ($c2 - $c1 + 1);
        if ($area <= 0 || $area > 600) {
            continue;
        }
        $source = isset($rows[$r1][$c1]) ? $rows[$r1][$c1] : '';
        if ($source === '') {
            continue;
        }
        for ($r = $r1; $r <= $r2; $r++) {
            for ($c = $c1; $c <= $c2; $c++) {
                if (!isset($rows[$r][$c]) || trim((string) $rows[$r][$c]) === '') {
                    $rows[$r][$c] = $source;
                }
            }
        }
    }
    return $rows;
}

/**
 * Mengambil pasangan label => nilai dari area judul (di atas header tabel).
 */
function sipagu_rab_extract_meta(array $rows, $lastRow, $maxCol)
{
    $pairs = [];
    for ($r = 1; $r <= $lastRow; $r++) {
        if (!isset($rows[$r])) {
            continue;
        }
        $cells = [];
        for ($c = 1; $c <= $maxCol + 3; $c++) {
            $text = sipagu_rab_text($rows[$r][$c] ?? '');
            if ($text !== '') {
                $cells[$c] = $text;
            }
        }
        if (!$cells) {
            continue;
        }
        $cols = array_keys($cells);
        $count = count($cols);
        for ($i = 0; $i < $count; $i++) {
            $c = $cols[$i];
            $text = $cells[$c];
            if ($text === ':') {
                continue;
            }
            $label = '';
            $value = '';
            if (preg_match('/^(.+?)\s*:\s*(.+)$/u', $text, $m)) {
                $label = sipagu_rab_label($m[1]);
                $value = sipagu_rab_text($m[2]);
            } else {
                $label = sipagu_rab_label($text);
                // Cari nilai di sebelah kanan, melewati sel pemisah ":".
                for ($j = $i + 1; $j < $count; $j++) {
                    $next = $cells[$cols[$j]];
                    if ($next === ':') {
                        continue;
                    }
                    $value = $next;
                    break;
                }
            }
            if ($label !== '' && $value !== '' && !isset($pairs[$label])) {
                $pairs[$label] = $value;
            }
        }
    }
    return $pairs;
}

function sipagu_rab_pick_meta(array $pairs, array $labels)
{
    foreach ($labels as $label) {
        if (isset($pairs[$label]) && trim((string) $pairs[$label]) !== '') {
            return sipagu_rab_text($pairs[$label]);
        }
    }
    return '';
}

function sipagu_rab_clean_item_name($value)
{
    $name = sipagu_rab_text($value);
    $previous = null;
    while ($previous !== $name) {
        $previous = $name;
        $name = preg_replace('/^\s*(?:[\*•·▪◦>»\-–—]+)\s*/u', '', $name);
        $name = preg_replace('/^\s*\d+[.)]\s+/u', '', (string) $name);
        $name = trim((string) $name);
    }
    return $name;
}

function sipagu_rab_unique_code($code, array &$seen)
{
    $code = sipagu_rab_text($code);
    if ($code === '') {
        $code = '1';
    }
    if (sipagu_rab_strlen($code) > 20) {
        $code = sipagu_rab_substr($code, 0, 20);
    }
    $base = $code;
    $n = 2;
    while (isset($seen[strtolower($code)])) {
        $suffix = '-' . $n;
        $n++;
        $code = sipagu_rab_substr($base, 0, 20 - strlen($suffix)) . $suffix;
    }
    $seen[strtolower($code)] = true;
    return $code;
}

/**
 * Menganalisis satu sheet. Mengembalikan null bila sheet tidak memiliki
 * tabel RAB yang dikenali.
 */
function sipagu_rab_extract_sheet(array $sheet)
{
    $rows = sipagu_rab_fill_merges($sheet);
    $maxRow = (int) $sheet['maxRow'];
    $maxCol = (int) $sheet['maxCol'];
    if ($maxRow <= 0 || $maxCol <= 0) {
        return null;
    }
    $scanLimit = min($maxRow, 120);

    $kodeLabels = ['kode', 'kode item', 'kode rab', 'kode akun', 'kode rekening', 'kode mata anggaran', 'kode barang', 'kode komponen', 'no', 'nomor', 'no.'];
    $uraianLabels = ['uraian', 'uraian mata anggaran', 'uraian item', 'nama item', 'nama mata anggaran', 'nama kebutuhan', 'mata anggaran', 'item', 'deskripsi', 'keterangan', 'rincian', 'rincian kebutuhan', 'nama pengeluaran', 'jenis pengeluaran', 'komponen', 'nama barang'];
    $satuanLabels = ['satuan', 'unit', 'satuan ukur', 'uom', 'satuan barang'];
    $hargaLabels = ['harga satuan', 'harga', 'harga unit', 'unit price', 'harga per satuan', 'harga satuan barang', 'harga barang'];
    $subtotalLabels = ['jumlah biaya', 'subtotal', 'sub total', 'sub-total', 'total biaya', 'jumlah harga', 'total', 'total harga', 'biaya', 'jumlah rupiah'];
    $volExplicitLabels = ['vol', 'volume', 'qty', 'kuantitas', 'jumlah volume', 'banyak', 'banyaknya'];
    $volQtyLabels = ['jumlah', 'jumlah barang', 'jumlah item', 'banyak barang'];

    $normalizeHeader = function ($value) {
        $label = sipagu_rab_label($value);
        $label = preg_replace('/\s*\((?:rp|rupiah)\)\s*$/i', '', $label);
        return trim((string) $label);
    };

    $classify = function ($value) use ($normalizeHeader, $kodeLabels, $uraianLabels, $satuanLabels, $hargaLabels, $subtotalLabels, $volExplicitLabels, $volQtyLabels) {
        $label = $normalizeHeader($value);
        if ($label === '' || $label === 'rp' || $label === 'rp.' || $label === 'rupiah') {
            return null;
        }
        if (in_array($label, $kodeLabels, true)) return 'kode';
        if (in_array($label, $uraianLabels, true)) return 'uraian';
        if (in_array($label, $satuanLabels, true)) return 'satuan';
        if (in_array($label, $hargaLabels, true)) return 'harga';
        if (in_array($label, $subtotalLabels, true)) return 'subtotal';
        if (in_array($label, $volExplicitLabels, true)) return 'vol';
        if (in_array($label, $volQtyLabels, true)) return 'volqty';
        return null;
    };

    // 1. Temukan baris header: harus memuat "uraian" dan minimal satu header kuat lain.
    $headerStart = 0;
    for ($r = 1; $r <= $scanLimit; $r++) {
        if (!isset($rows[$r])) {
            continue;
        }
        $strong = 0;
        $hasUraian = false;
        for ($c = 1; $c <= $maxCol; $c++) {
            if (!isset($rows[$r][$c])) {
                continue;
            }
            $kind = $classify($rows[$r][$c]);
            if ($kind === null) {
                continue;
            }
            $strong++;
            if ($kind === 'uraian') {
                $hasUraian = true;
            }
        }
        if ($hasUraian && $strong >= 2) {
            $headerStart = $r;
            break;
        }
    }
    if ($headerStart === 0) {
        return null;
    }

    // 2. Pindai baris header (termasuk header bertingkat) untuk memetakan kolom.
    $cols = ['kode' => 0, 'uraian' => 0, 'satuan' => 0, 'harga' => 0, 'subtotal' => 0];
    $volExplicit = [];
    $volQty = [];
    $headerEnd = $headerStart;
    $foundHeaderCell = false;
    for ($r = $headerStart; $r <= min($headerStart + 7, $maxRow); $r++) {
        if (!isset($rows[$r])) {
            continue;
        }
        // Berhenti bila baris ini sudah berupa item RAB yang valid: header
        // berakhir sebelum baris data pertama (mencegah baris "Total" di
        // bawah tabel terbaca sebagai perpanjangan header).
        if ($r > $headerStart && $cols['uraian'] > 0 && $cols['satuan'] > 0 && $cols['harga'] > 0 && ($volExplicit || $volQty)) {
            $probeU = sipagu_rab_text($rows[$r][$cols['uraian']] ?? '');
            $probeS = sipagu_rab_text($rows[$r][$cols['satuan']] ?? '');
            $probeH = isset($rows[$r][$cols['harga']]) ? sipagu_rab_number($rows[$r][$cols['harga']]) : null;
            $probeV = false;
            foreach (array_keys($volExplicit + $volQty) as $vc) {
                $pv = isset($rows[$r][$vc]) ? sipagu_rab_number($rows[$r][$vc]) : null;
                if ($pv !== null && $pv > 0) {
                    $probeV = true;
                    break;
                }
            }
            if ($probeV && $probeH !== null && $probeH > 0 && $probeU !== '' && preg_match('/\p{L}/u', $probeU) && $probeS !== '' && preg_match('/\p{L}/u', $probeS)) {
                break;
            }
        }
        for ($c = 1; $c <= $maxCol; $c++) {
            if (!isset($rows[$r][$c])) {
                continue;
            }
            $kind = $classify($rows[$r][$c]);
            if ($kind === null) {
                continue;
            }
            $foundHeaderCell = true;
            if ($headerEnd < $r) {
                $headerEnd = $r;
            }
            if ($kind === 'vol') {
                $volExplicit[$c] = true;
            } elseif ($kind === 'volqty') {
                $volQty[$c] = true;
            } elseif ($cols[$kind] === 0) {
                $cols[$kind] = $c;
            }
        }
    }
    if (!$foundHeaderCell || $cols['uraian'] === 0) {
        return null;
    }

    $dataStart = $headerEnd + 1;

    // Pilih kolom volume: kolom "Volume/Vol" eksplisit yang benar-benar terisi,
    // jika tidak ada gunakan kolom "Jumlah" di sebelah kiri kolom harga.
    $scoreVolumeCol = function ($col) use ($rows, $dataStart, $maxRow, $cols) {
        if ($col <= 0) {
            return 0;
        }
        $score = 0;
        for ($r = $dataStart; $r <= $maxRow; $r++) {
            if (!isset($rows[$r])) {
                continue;
            }
            $uraian = isset($rows[$r][$cols['uraian']]) ? sipagu_rab_text($rows[$r][$cols['uraian']]) : '';
            $satuan = ($cols['satuan'] > 0 && isset($rows[$r][$cols['satuan']])) ? sipagu_rab_text($rows[$r][$cols['satuan']]) : '';
            if ($uraian === '' || $satuan === '' || !preg_match('/\p{L}/u', $uraian) || !preg_match('/\p{L}/u', $satuan)) {
                continue;
            }
            $vol = isset($rows[$r][$col]) ? sipagu_rab_number($rows[$r][$col]) : null;
            $harga = ($cols['harga'] > 0 && isset($rows[$r][$cols['harga']])) ? sipagu_rab_number($rows[$r][$cols['harga']]) : null;
            if ($vol !== null && $vol > 0 && $harga !== null && $harga > 0) {
                $score++;
            }
        }
        return $score;
    };

    $volCol = 0;
    $bestExplicit = 0;
    $fallbackExplicit = 0;
    foreach (array_keys($volExplicit) as $c) {
        if ($fallbackExplicit === 0) {
            $fallbackExplicit = $c;
        }
        $score = $scoreVolumeCol($c);
        if ($score > $bestExplicit) {
            $bestExplicit = $score;
            $volCol = $c;
        }
    }
    if ($bestExplicit === 0) {
        $bestQty = 0;
        $bestQtyCol = 0;
        foreach (array_keys($volQty) as $c) {
            $score = $scoreVolumeCol($c);
            if ($score > $bestQty) {
                $bestQty = $score;
                $bestQtyCol = $c;
            }
        }
        if ($bestQty > 0) {
            $volCol = $bestQtyCol;
        } elseif ($fallbackExplicit > 0) {
            $volCol = $fallbackExplicit;
        } elseif (!empty($volQty)) {
            $keys = array_keys($volQty);
            $volCol = $keys[0];
        }
    }

    $missing = [];
    if ($cols['uraian'] === 0) $missing[] = 'Uraian';
    if ($volCol === 0) $missing[] = 'Volume';
    if ($cols['satuan'] === 0) $missing[] = 'Satuan';
    if ($cols['harga'] === 0) $missing[] = 'Harga Satuan';
    if ($missing) {
        return [
            'error' => 'Kolom ' . implode(', ', $missing) . ' tidak ditemukan pada baris header. Pastikan tabel RAB memiliki kolom Uraian, Volume, Satuan, dan Harga Satuan.',
        ];
    }

    // Baris item pertama (dipakai untuk membatasi pencarian kode kegiatan).
    $firstItemRow = $dataStart;
    for ($r = $dataStart; $r <= $maxRow; $r++) {
        if (!isset($rows[$r])) {
            continue;
        }
        $u = isset($rows[$r][$cols['uraian']]) ? sipagu_rab_text($rows[$r][$cols['uraian']]) : '';
        $s = isset($rows[$r][$cols['satuan']]) ? sipagu_rab_text($rows[$r][$cols['satuan']]) : '';
        $v = isset($rows[$r][$volCol]) ? sipagu_rab_number($rows[$r][$volCol]) : null;
        $h = isset($rows[$r][$cols['harga']]) ? sipagu_rab_number($rows[$r][$cols['harga']]) : null;
        if ($u !== '' && preg_match('/\p{L}/u', $u) && $s !== '' && preg_match('/\p{L}/u', $s) && $v !== null && $v > 0 && $h !== null && $h > 0) {
            $firstItemRow = $r;
            break;
        }
    }

    // 3. Metadata kegiatan di atas tabel (pakai baris asli, tanpa isian merge,
    // agar label yang digabung tidak terbaca sebagai nilai).
    $pairs = sipagu_rab_extract_meta($sheet['rows'], max(0, $headerStart - 1), $maxCol);

    $nama = sipagu_rab_pick_meta($pairs, [
        'nama kegiatan', 'nama rab', 'judul rab', 'judul', 'kegiatan', 'program',
        'rincian output (ro)', 'rincian output', 'keluaran (output)', 'output', 'ro'
    ]);
    $kode = sipagu_rab_pick_meta($pairs, ['kode kegiatan', 'kode rab', 'kode']);
    $pj = sipagu_rab_pick_meta($pairs, ['penanggung jawab', 'penanggungjawab', 'pj', 'ppk']);
    $sumber = sipagu_rab_pick_meta($pairs, ['sumber dana', 'sumber pembiayaan']);
    $paguText = sipagu_rab_pick_meta($pairs, [
        'alokasi dana', 'pagu anggaran', 'pagu', 'total anggaran', 'jumlah anggaran',
        'total biaya', 'grand total', 'total rab', 'jumlah total'
    ]);
    $pagu = $paguText !== '' ? sipagu_rab_number($paguText) : null;
    if ($pagu !== null && $pagu <= 0) {
        $pagu = null;
    }

    // Bila kode kegiatan tidak tertulis sebagai label, ambil kode hierarki
    // paling spesifik (mis. 6915.CAG.101) dari area sebelum/sekitar tabel.
    if ($kode === '') {
        $bestScore = -1;
        $codeScanEnd = max(0, $firstItemRow - 1);
        for ($r = 1; $r <= $codeScanEnd; $r++) {
            if (!isset($rows[$r])) {
                continue;
            }
            for ($c = 1; $c <= $maxCol; $c++) {
                $candidate = sipagu_rab_text($rows[$r][$c] ?? '');
                if ($candidate === '' || strlen($candidate) > 30) {
                    continue;
                }
                if (!preg_match('/^[A-Za-z0-9]+(?:\.[A-Za-z0-9]+)+$/', $candidate)) {
                    continue;
                }
                $dots = substr_count($candidate, '.');
                if ($dots < 1 || $dots > 5) {
                    continue;
                }
                $hasLetter = preg_match('/[A-Za-z]/', $candidate) ? 1 : 0;
                if ($dots < 2 && !$hasLetter) {
                    continue;
                }
                $score = $dots * 10 + $hasLetter * 5;
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $kode = $candidate;
                }
            }
        }
    }

    // 4. Baris item.
    $items = [];
    $seenCodes = [];
    $groupKode = '';
    $groupSeq = [];
    $total = 0;
    $skipped = 0;
    $truncated = 0;

    for ($r = $dataStart; $r <= $maxRow; $r++) {
        if (!isset($rows[$r])) {
            continue;
        }
        $row = $rows[$r];
        $uraianRaw = isset($row[$cols['uraian']]) ? sipagu_rab_text($row[$cols['uraian']]) : '';
        $kodeCell = ($cols['kode'] > 0 && isset($row[$cols['kode']])) ? sipagu_rab_text($row[$cols['kode']]) : '';
        $satuanRaw = isset($row[$cols['satuan']]) ? sipagu_rab_text($row[$cols['satuan']]) : '';
        $satuanIsUnit = $satuanRaw !== '' && preg_match('/\p{L}/u', $satuanRaw);
        $vol = isset($row[$volCol]) ? sipagu_rab_number($row[$volCol]) : null;
        $harga = isset($row[$cols['harga']]) ? sipagu_rab_number($row[$cols['harga']]) : null;

        $isItem = $uraianRaw !== ''
            && preg_match('/\p{L}/u', $uraianRaw)
            && $satuanIsUnit
            && $vol !== null && $vol > 0
            && $harga !== null && $harga > 0;

        if (!$isItem) {
            // Baris kelompok/akun (mis. 521211 - Belanja Bahan).
            if ($kodeCell !== '' && $uraianRaw !== '' && preg_match('/^[0-9][0-9A-Za-z.\-]*$/', $kodeCell) && !$satuanIsUnit) {
                $groupKode = $kodeCell;
                if (!isset($groupSeq[$groupKode])) {
                    $groupSeq[$groupKode] = 0;
                }
            } elseif ($uraianRaw !== '' && preg_match('/\p{L}/u', $uraianRaw)) {
                $hasPartial = ($harga !== null && $harga > 0) || ($vol !== null && $vol > 0 && $satuanIsUnit);
                if ($hasPartial) {
                    $skipped++;
                }
            }
            continue;
        }

        $name = sipagu_rab_clean_item_name($uraianRaw);
        if ($name === '') {
            continue;
        }
        if (sipagu_rab_strlen($name) > 140) {
            $name = rtrim(sipagu_rab_substr($name, 0, 139)) . '…';
            $truncated++;
        }
        $satuan = $satuanRaw;
        if (sipagu_rab_strlen($satuan) > 20) {
            $satuan = rtrim(sipagu_rab_substr($satuan, 0, 20));
        }

        if ($kodeCell !== '' && $kodeCell !== $groupKode) {
            $code = $kodeCell;
        } elseif ($groupKode !== '') {
            $groupSeq[$groupKode] = isset($groupSeq[$groupKode]) ? $groupSeq[$groupKode] + 1 : 1;
            $seq = $groupSeq[$groupKode];
            $prefix = sipagu_rab_substr($groupKode, 0, 16);
            $code = $prefix . '.' . str_pad((string) $seq, 2, '0', STR_PAD_LEFT);
        } else {
            $code = (string) (count($items) + 1);
        }
        $code = sipagu_rab_unique_code($code, $seenCodes);

        $volume = round((float) $vol, 4);
        $hargaSatuan = (int) round((float) $harga);
        $total += (int) round($volume * $hargaSatuan);

        $items[] = [
            'kode'        => $code,
            'uraian'      => $name,
            'volume'      => $volume,
            'satuan'      => $satuan,
            'hargaSatuan' => $hargaSatuan,
        ];
    }

    if (!$items) {
        return [
            'error' => 'Tabel RAB dikenali, tetapi tidak ada baris item yang valid. Pastikan setiap item memiliki Uraian, Volume lebih dari 0, Satuan, dan Harga Satuan lebih dari 0.',
        ];
    }

    // 5. Rapikan & lengkapi metadata.
    $warnings = [];
    if ($nama !== '') {
        if (sipagu_rab_strlen($nama) > 120) {
            $nama = rtrim(sipagu_rab_substr($nama, 0, 119));
        }
    }
    if ($kode !== '' && sipagu_rab_strlen($kode) > 24) {
        $kode = sipagu_rab_substr($kode, 0, 24);
    }
    if ($pj !== '' && sipagu_rab_strlen($pj) > 90) {
        $pj = sipagu_rab_substr($pj, 0, 90);
    }
    if ($sumber !== '' && sipagu_rab_strlen($sumber) > 60) {
        $sumber = sipagu_rab_substr($sumber, 0, 60);
    }

    if ($pagu === null) {
        $pagu = $total;
        $warnings[] = 'Pagu/alokasi dana tidak ditemukan di berkas, sehingga pagu diisi dari total item RAB (' . sipagu_rupiah($total) . ').';
    } elseif (abs($pagu - $total) > 0.5) {
        $warnings[] = 'Alokasi dana pada berkas (' . sipagu_rupiah($pagu) . ') berbeda dengan total item RAB (' . sipagu_rupiah($total) . '), selisih ' . sipagu_rupiah(abs($pagu - $total)) . '. Periksa kembali sebelum menyimpan.';
    }
    if ($skipped > 0) {
        $warnings[] = $skipped . ' baris memiliki data volume/satuan/harga yang tidak lengkap sehingga dilewati.';
    }
    if ($truncated > 0) {
        $warnings[] = $truncated . ' uraian dipotong agar sesuai batas panjang kolom SIPAGU.';
    }

    return [
        'name'       => $nama,
        'kode'       => $kode,
        'pagu'       => (int) round($pagu),
        'pj'         => $pj,
        'sumber'     => $sumber,
        'total'      => $total,
        'items'      => $items,
        'warnings'   => $warnings,
    ];
}

/**
 * Menganalisis berkas .xlsx dan mengembalikan data siap isi untuk SIPAGU.
 *
 * @throws SipaguXlsxException|SipaguValidationException
 */
function sipagu_rab_parse_bytes($bytes, $filename = 'file.xlsx')
{
    $workbook = sipagu_xlsx_read($bytes);
    $sheets = $workbook['sheets'];
    if (!$sheets) {
        throw new SipaguXlsxException('Berkas Excel tidak memiliki worksheet.');
    }

    $best = null;
    $bestSheetName = '';
    $firstError = '';
    foreach ($sheets as $sheet) {
        $result = sipagu_rab_extract_sheet($sheet);
        if ($result === null) {
            continue;
        }
        if (isset($result['error'])) {
            if ($firstError === '') {
                $firstError = $result['error'] . ' (sheet "' . $sheet['name'] . '")';
            }
            continue;
        }
        // Pilih sheet dengan item terbanyak (biasanya sheet RAB utama).
        if ($best === null || count($result['items']) > count($best['items'])) {
            $best = $result;
            $bestSheetName = $sheet['name'];
        }
    }

    if ($best === null) {
        $message = $firstError !== ''
            ? $firstError
            : 'Tabel RAB tidak ditemukan di berkas. Pastikan ada baris header berisi kolom Uraian, Volume, Satuan, dan Harga Satuan.';
        throw new SipaguValidationException([$message]);
    }

    return [
        'filename' => $filename,
        'sheet'    => $bestSheetName,
        'kegiatan' => [
            'nama'           => $best['name'],
            'kode'           => $best['kode'],
            'pagu'           => $best['pagu'],
            'penanggungJawab' => $best['pj'],
            'sumberDana'     => $best['sumber'],
        ],
        'items'    => $best['items'],
        'total'    => $best['total'],
        'warnings' => $best['warnings'],
    ];
}

/* --------------------------------------------------------------------------
   Handler API
   -------------------------------------------------------------------------- */

function sipagu_handle_rab_parse(PDO $pdo, array $b)
{
    sipagu_require_edit_keuangan($pdo);
    $filename = sipagu_text($b['filename'] ?? 'file.xlsx', 160);
    if ($filename === '') {
        $filename = 'file.xlsx';
    }
    if (!preg_match('/\.(xlsx|xlsm)$/i', $filename)) {
        throw new SipaguValidationException(['Format berkas harus .xlsx (Excel). Simpan ulang berkas .xls menjadi .xlsx terlebih dahulu.']);
    }
    $content = $b['content'] ?? '';
    if (!is_string($content) || trim($content) === '') {
        throw new SipaguValidationException(['Berkas RAB kosong atau tidak terkirim.']);
    }
    $comma = strpos($content, ',');
    if (strncmp($content, 'data:', 5) === 0 && $comma !== false) {
        $content = substr($content, $comma + 1);
    }
    $content = preg_replace('/\s+/', '', $content);
    if (strlen($content) > 9 * 1024 * 1024) {
        throw new SipaguValidationException(['Ukuran berkas melebihi batas 5 MB.']);
    }
    $bytes = base64_decode($content, true);
    if ($bytes === false || $bytes === '') {
        throw new SipaguValidationException(['Isi berkas tidak dapat dibaca. Pastikan berkas berformat .xlsx yang valid.']);
    }
    if (strlen($bytes) > 5 * 1024 * 1024) {
        throw new SipaguValidationException(['Ukuran berkas melebihi batas 5 MB.']);
    }
    if (substr($bytes, 0, 2) !== 'PK') {
        throw new SipaguValidationException(['Berkas bukan format Excel (.xlsx) yang valid.']);
    }
    try {
        return sipagu_rab_parse_bytes($bytes, $filename);
    } catch (SipaguXlsxException $e) {
        throw new SipaguValidationException([$e->getMessage()]);
    }
}

function sipagu_handle_rab_import(PDO $pdo, array $b)
{
    $kegId = sipagu_text($b['kegiatanId'] ?? '', 40);
    $actor = sipagu_require_edit_keuangan($pdo);
    sipagu_require_kegiatan_akses($pdo, $actor, $kegId);
    $keg = sipagu_find_kegiatan($pdo, $kegId);
    if (!$keg) {
        throw new SipaguValidationException(['Kegiatan tidak ditemukan.']);
    }
    $items = $b['items'] ?? null;
    if (!is_array($items) || !count($items)) {
        throw new SipaguValidationException(['Tidak ada item RAB yang akan diimpor.']);
    }
    if (count($items) > 500) {
        throw new SipaguValidationException(['Jumlah item RAB dalam satu kali impor melebihi batas 500 baris.']);
    }

    $stmt = $pdo->prepare('SELECT kode FROM rab_item WHERE kegiatan_id = ?');
    $stmt->execute([$kegId]);
    $seen = [];
    foreach ($stmt->fetchAll(PDO::FETCH_COLUMN) as $existingCode) {
        $seen[strtolower((string) $existingCode)] = true;
    }

    $errors = [];
    $rows = [];
    $importTotal = 0;
    foreach ($items as $i => $it) {
        $rowNo = $i + 1;
        if (!is_array($it)) {
            $errors[] = 'Item RAB ke-' . $rowNo . ' tidak valid.';
            continue;
        }
        $kode   = sipagu_text($it['kode'] ?? '', 20);
        $uraian = sipagu_text($it['uraian'] ?? '', 180);
        $satuan = sipagu_text($it['satuan'] ?? '', 30);
        $volume = (float) ($it['volume'] ?? 0);
        $harga  = (int) round((float) ($it['hargaSatuan'] ?? 0));
        $rowErrors = [];
        if ($uraian === '') $rowErrors[] = 'Uraian item RAB ke-' . $rowNo . ' wajib diisi.';
        if (!is_numeric($it['volume'] ?? null) || !is_finite($volume) || $volume <= 0) $rowErrors[] = 'Volume item RAB ke-' . $rowNo . ' harus lebih dari 0.';
        if ($satuan === '') $rowErrors[] = 'Satuan item RAB ke-' . $rowNo . ' wajib diisi.';
        if ($harga <= 0) $rowErrors[] = 'Harga satuan item RAB ke-' . $rowNo . ' harus lebih dari 0.';
        if ($rowErrors) {
            foreach ($rowErrors as $e) {
                $errors[] = $e;
            }
            continue;
        }
        if ($kode === '') {
            $kode = (string) $rowNo;
        }
        $kode = sipagu_rab_unique_code($kode, $seen);
        $subtotal = (int) round($volume * $harga);
        $importTotal += $subtotal;
        $rows[] = [
            'kode'        => $kode,
            'uraian'      => $uraian,
            'volume'      => $volume,
            'satuan'      => $satuan,
            'hargaSatuan' => $harga,
        ];
    }
    if ($errors) {
        throw new SipaguValidationException($errors);
    }

    $currentTotal = sipagu_total_rab($pdo, $kegId);
    $pagu = (int) $keg['pagu'];
    if ($pagu > 0 && $currentTotal + $importTotal > $pagu) {
        $room = max(0, $pagu - $currentTotal);
        throw new SipaguValidationException([
            'Total RAB setelah impor (' . sipagu_rupiah($currentTotal + $importTotal) . ') melebihi pagu kegiatan (' . sipagu_rupiah($pagu) . ').',
            'Ruang RAB tersedia saat ini ' . sipagu_rupiah($room) . ', sedangkan total item yang diimpor ' . sipagu_rupiah($importTotal) . '. Perbesar pagu kegiatan atau kurangi item terlebih dahulu.'
        ]);
    }

    $stmt = $pdo->prepare('SELECT COALESCE(MAX(urutan), 0) FROM rab_item WHERE kegiatan_id = ?');
    $stmt->execute([$kegId]);
    $nextUrutan = (int) $stmt->fetchColumn() + 1;

    $now = sipagu_now_db();
    $pdo->beginTransaction();
    try {
        $ins = $pdo->prepare('INSERT INTO rab_item (id, kegiatan_id, kode, uraian, volume, satuan, harga_satuan, urutan) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
        foreach ($rows as $idx => $item) {
            $ins->execute([
                sipagu_new_id('rab'),
                $kegId,
                $item['kode'],
                $item['uraian'],
                $item['volume'],
                $item['satuan'],
                $item['hargaSatuan'],
                $nextUrutan + $idx,
            ]);
        }
        $upd = $pdo->prepare('UPDATE kegiatan SET updated_at = ? WHERE id = ?');
        $upd->execute([$now, $kegId]);
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

    return array_merge(sipagu_fetch_all($pdo), [
        'imported'    => count($rows),
        'kegiatan_id' => $kegId,
    ]);
}
