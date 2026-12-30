<?php
/**
 * Pembaca surat pengajuan (PDF) format BRMP Gorontalo / SIJUARA.
 *
 * Mengambil teks PDF (via pdftotext Xpdf/Poppler) lalu mengekstrak:
 *  - nomor & tanggal surat
 *  - kegiatan / sub kegiatan
 *  - keperluan (Untuk Keperluan)
 *  - nominal "Pengajuan ini"
 *  - daftar rincian item (uraian, volume, satuan, harga satuan, jumlah)
 *
 * Bersifat best-effort: bila teks tidak terbaca, pemanggil menampilkan pesan
 * dan pengguna dapat mengisi formulir secara manual.
 */
class SuratPengajuanPdf
{
    /** Lokasi umum executable pdftotext (Windows/Laragon/Xpdf/Poppler). */
    private static function findPdftotext()
    {
        $env = getenv('PDFTOTEXT_BIN');
        if ($env !== false && $env !== '' && is_file($env)) {
            return $env;
        }
        $candidates = [
            'C:/Program Files/Git/ucrt64/bin/pdftotext.exe',
            'C:/Program Files/Git/mingw64/bin/pdftotext.exe',
            'C:/Program Files/Git/usr/bin/pdftotext.exe',
            'C:/msys64/ucrt64/bin/pdftotext.exe',
            'C:/msys64/usr/bin/pdftotext.exe',
            'C:/laragon/bin/pdftotext/pdftotext.exe',
            '/usr/bin/pdftotext',
            '/usr/local/bin/pdftotext',
        ];
        foreach ($candidates as $c) {
            if (is_file($c)) {
                return $c;
            }
        }
        // Cari di PATH.
        $path = getenv('PATH');
        if ($path) {
            foreach (explode(PATH_SEPARATOR, $path) as $dir) {
                $dir = trim($dir, "\"' ");
                if ($dir === '') {
                    continue;
                }
                foreach (['pdftotext.exe', 'pdftotext'] as $name) {
                    $full = rtrim($dir, '/\\') . DIRECTORY_SEPARATOR . $name;
                    if (is_file($full)) {
                        return $full;
                    }
                }
            }
        }
        return null;
    }

    /** Ambil teks mentah dari PDF. */
    public static function text($pdfPath)
    {
        if (!is_file($pdfPath)) {
            throw new RuntimeException('Berkas PDF tidak ditemukan.');
        }
        $bin = self::findPdftotext();
        if ($bin === null) {
            throw new RuntimeException('Pembaca PDF (pdftotext) tidak tersedia di server. Isi data secara manual.');
        }
        $modes = [['-raw', '-enc', 'UTF-8'], ['-layout', '-enc', 'UTF-8']];
        $lastErr = '';
        foreach ($modes as $mode) {
            $cmd = array_merge([$bin], $mode, [$pdfPath, '-']);
            $spec = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
            $proc = @proc_open($cmd, $spec, $pipes);
            if (!is_resource($proc)) {
                // Fallback bila array command tidak didukung.
                $cmdLine = escapeshellarg($bin) . ' ' . implode(' ', array_slice($mode, 0, 4)) . ' ' . escapeshellarg($pdfPath) . ' -';
                $proc = @proc_open($cmdLine, $spec, $pipes);
                if (!is_resource($proc)) {
                    throw new RuntimeException('Gagal menjalankan pembaca PDF.');
                }
            }
            fclose($pipes[0]);
            $out = stream_get_contents($pipes[1]);
            $err = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $code = proc_close($proc);
            if ($code === 0 && is_string($out) && trim($out) !== '') {
                return $out;
            }
            $lastErr = trim((string) $err);
        }
        throw new RuntimeException('Teks PDF tidak dapat dibaca' . ($lastErr !== '' ? ': ' . $lastErr : '.'));
    }

    private static function cleanText($text)
    {
        $text = str_replace(["\r\n", "\r"], "\n", (string) $text);
        // Ganti spasi khusus (NBSP dsb.) menjadi spasi biasa.
        $text = preg_replace('/[\x{00A0}\x{2000}-\x{200B}\x{202F}\x{205F}\x{FEFF}]/u', ' ', $text);
        return $text;
    }

    private static function squash($text)
    {
        return trim(preg_replace('/\s+/u', ' ', (string) $text));
    }

    private static function toInt($value)
    {
        $value = trim((string) $value);
        if ($value === '' || $value === '-' || $value === '—') {
            return 0;
        }
        // Format Indonesia: 9,800,000 atau 9.800.000.
        $digits = preg_replace('/[^0-9]/', '', $value);
        return $digits === '' ? 0 : (int) $digits;
    }

    private static function toFloat($value)
    {
        $value = trim((string) $value);
        if ($value === '') {
            return 0.0;
        }
        // Jika ada koma desimal (mis. 0,5) pakai koma sebagai desimal; selain itu buang pemisah ribuan.
        if (strpos($value, ',') !== false && preg_match('/^\d+,\d{1,2}$/', $value)) {
            return (float) str_replace(',', '.', $value);
        }
        if (strpos($value, '.') !== false && preg_match('/^\d+\.\d{1,2}$/', $value)) {
            return (float) $value;
        }
        return (float) preg_replace('/[^0-9]/', '', $value);
    }

    private static function parseIndonesianDate($text)
    {
        $text = trim((string) $text);
        if ($text === '') {
            return ['', ''];
        }
        $months = [
            'jan' => 1, 'januari' => 1, 'feb' => 2, 'februari' => 2, 'mar' => 3, 'maret' => 3,
            'apr' => 4, 'april' => 4, 'mei' => 5, 'jun' => 6, 'juni' => 6, 'jul' => 7, 'juli' => 7,
            'agu' => 8, 'ags' => 8, 'agt' => 8, 'agustus' => 8, 'aug' => 8, 'sep' => 9, 'sept' => 9,
            'september' => 9, 'okt' => 10, 'oktober' => 10, 'oct' => 10, 'nov' => 11, 'november' => 11,
            'des' => 12, 'desember' => 12, 'dec' => 12,
        ];
        if (preg_match('/\b(\d{1,2})\s+([A-Za-z]{3,9})\s+(\d{4})\b/', $text, $m)) {
            $key = strtolower($m[2]);
            if (isset($months[$key])) {
                return [sprintf('%04d-%02d-%02d', (int) $m[3], $months[$key], (int) $m[1]), trim($m[0])];
            }
        }
        // Format 16-12-2026 / 16/12/2026.
        if (preg_match('/\b(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})\b/', $text, $m)) {
            return [sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]), trim($m[0])];
        }
        return ['', ''];
    }

    /**
     * Ekstrak data dari teks hasil pdftotext.
     * @return array
     */
    public static function parseText($raw)
    {
        $text = self::cleanText($raw);
        $out = [
            'nomor'         => '',
            'tanggal'       => '',
            'tanggal_text'  => '',
            'tahun'         => 0,
            'kegiatan'      => '',
            'keperluan'     => '',
            'nominal'       => 0,
            'items'         => [],
            'satuan'        => [],
            'akun'          => [],
            'jenis'         => '',
        ];

        // ---- Bagian formulir (sebelum RINCIAN PENGAJUAN pertama) ----
        $posR = stripos($text, 'RINCIAN PENGAJUAN');
        $form = $posR !== false ? substr($text, 0, $posR) : $text;

        if (preg_match('/TAHUN\s+ANGGARAN\s+(\d{4})/i', $form, $m)) {
            $out['tahun'] = (int) $m[1];
        }

        $formLines = explode("\n", $form);

        // Nomor & tanggal: cari baris berlabel "Nomor".
        $idxNomor = -1;
        foreach ($formLines as $i => $line) {
            if (preg_match('/^\s*Nomor\b/i', $line)) {
                $idxNomor = $i;
                break;
            }
        }
        if ($idxNomor >= 0) {
            $chunk = $formLines[$idxNomor];
            for ($j = $idxNomor + 1; $j < count($formLines) && $j <= $idxNomor + 3; $j++) {
                if (preg_match('/^\s*Lampiran\b/i', $formLines[$j])) {
                    break;
                }
                $chunk .= ' ' . $formLines[$j];
            }
            $chunk = preg_replace('/^\s*Nomor\s*:?\s*/i', '', $chunk);
            list($iso, $dateText) = self::parseIndonesianDate($chunk);
            if ($dateText !== '') {
                $out['tanggal'] = $iso;
                $out['tanggal_text'] = $dateText;
                $chunk = str_replace($dateText, ' ', $chunk);
            }
            $nomor = self::squash($chunk);
            // Buang sisa tanda titik dua / spasi di ujung.
            $nomor = trim($nomor, " :\t");
            if (preg_match('/^([A-Za-z0-9][A-Za-z0-9.\-_\/]{0,49})/', $nomor, $nm)) {
                $out['nomor'] = $nm[1];
            }
        }

        // Kegiatan / Sub Kegiatan.
        $idxKeg = -1;
        foreach ($formLines as $i => $line) {
            if (preg_match('/Kegiatan\s*\/\s*Sub|Kegiatan\/Sub|Kegiatan\s*$|Kegiatan\s*:/i', $line) && stripos($line, 'Keperluan') === false) {
                if (stripos($line, 'Kegiatan') !== false && stripos($line, 'Lampiran') === false) {
                    $idxKeg = $i;
                    break;
                }
            }
        }
        if ($idxKeg >= 0) {
            $collect = [];
            for ($j = $idxKeg; $j < count($formLines); $j++) {
                $line = $formLines[$j];
                if ($j > $idxKeg && preg_match('/^\s*Untuk\b/i', $line)) {
                    break;
                }
                if (preg_match('/^\s*No\s+Akun\b|^\s*NO\s+URAIAN\b/i', $line)) {
                    break;
                }
                $l = trim($line);
                if ($l === '' || $l === ':' || preg_match('/^Kegiatan(\s*\/\s*Sub)?(\s+Kegiatan)?$/i', $l)) {
                    continue;
                }
                $l = preg_replace('/^\s*Kegiatan\s*\/\s*Sub(\s+Kegiatan)?\s*:?\s*/i', '', $l);
                $l = preg_replace('/^\s*Kegiatan\s*:?\s*/i', '', $l);
                $l = ltrim($l, ": \t");
                if ($l !== '') {
                    $collect[] = $l;
                }
            }
            $out['kegiatan'] = self::squash(implode(' ', $collect));
        }

        // Untuk Keperluan.
        $idxKep = -1;
        foreach ($formLines as $i => $line) {
            if (preg_match('/^\s*(Untuk\b|Keperluan\b)/i', $line) && !preg_match('/^Kegiatan/i', $line)) {
                $idxKep = $i;
                break;
            }
        }
        if ($idxKep >= 0) {
            $collect = [];
            for ($j = $idxKep; $j < count($formLines); $j++) {
                $line = $formLines[$j];
                if (preg_match('/^\s*No\s+Akun\b|^\s*NO\s+URAIAN\b|^\s*Lampiran\b/i', $line)) {
                    break;
                }
                $l = trim($line);
                if ($l === '' || $l === ':') {
                    continue;
                }
                $l = preg_replace('/^\s*(Untuk|Keperluan)(\s+Keperluan)?\s*:?\s*/i', '', $l);
                $l = ltrim($l, ": \t");
                if ($l !== '') {
                    $collect[] = $l;
                }
            }
            $out['keperluan'] = self::squash(implode(' ', $collect));
        }

        // Nominal "Pengajuan ini" dari baris Jumlah di formulir:
        // Jumlah  Pagu  Realisasi_Lalu  Pengajuan_Ini  Realisasi_sd  Sisa
        $formNominal = 0;
        foreach ($formLines as $i => $line) {
            if (preg_match('/^\s*Jumlah\b(.*)$/i', $line, $m)) {
                $nums = preg_match_all('/\d[\d.,]*/', $m[1], $mm) ? $mm[0] : [];
                if (count($nums) >= 3) {
                    $formNominal = self::toInt($nums[2]);
                    break;
                }
                // Layout: angka total mungkin di baris sebelum/sesudah kata "Jumlah".
                for ($k = max(0, $i - 2); $k <= min(count($formLines) - 1, $i + 1); $k++) {
                    if ($k === $i) {
                        continue;
                    }
                    if (preg_match_all('/\d[\d.,]*/', $formLines[$k], $mm2) && count($mm2[0]) >= 3) {
                        $formNominal = self::toInt($mm2[0][2]);
                        break 2;
                    }
                }
            }
        }

        // ---- Halaman RINCIAN PENGAJUAN: daftar item ----
        $pages = preg_split('/\f/', $text);
        if (!$pages) {
            $pages = [$text];
        }
        $items = [];
        $sumPageTotals = 0;
        $sumItems = 0;
        foreach ($pages as $page) {
            if (stripos($page, 'RINCIAN PENGAJUAN') === false) {
                continue;
            }
            $lines = explode("\n", $page);
            $started = false;
            $current = null;
            $finish = function ($item) use (&$items, &$sumItems) {
                if ($item && $item['uraian'] !== '' && $item['jumlah'] > 0) {
                    $items[] = $item;
                    $sumItems += $item['jumlah'];
                }
            };
            foreach ($lines as $line) {
                $trim = trim($line);
                if (! $started) {
                    if (preg_match('/^\s*NO\s+URAIAN\s+VOLUME\b/i', $line)) {
                        $started = true;
                    }
                    continue;
                }
                if ($trim === '') {
                    continue;
                }
                if (preg_match('/^PUMK\b/i', $trim) || stripos($trim, 'Penanggungjawab Kegiatan') !== false) {
                    break;
                }
                if (preg_match('/^Jumlah\b(.*)$/i', $trim, $jm)) {
                    if (preg_match('/\d[\d.,]*/', $jm[1], $nm)) {
                        $sumPageTotals += self::toInt($nm[0]);
                    }
                    continue;
                }
                // Baris nomor item: hanya angka 1..3 digit.
                if (preg_match('/^\d{1,3}$/', $trim)) {
                    if ($current !== null) {
                        $finish($current);
                    }
                    $current = ['uraian' => [], 'volume' => 0.0, 'satuan' => '', 'harga' => 0, 'jumlah' => 0];
                    continue;
                }
                if ($current !== null) {
                    // Baris volume + satuan + harga + jumlah (mis. "1 kali 73,000 73,000").
                    if (preg_match('/^(\d+(?:[.,]\d+)?)\s+([A-Za-z][A-Za-z.\-\/ ]{0,24}?)\s+([\d.,]+)\s+([\d.,]+)\s*$/u', $trim, $qm)
                        && ! empty($current['uraian'])) {
                        $current['volume'] = self::toFloat($qm[1]);
                        $current['satuan'] = self::squash($qm[2]);
                        $current['harga'] = self::toInt($qm[3]);
                        $current['jumlah'] = self::toInt($qm[4]);
                        $current['uraian'] = self::squash(implode(' ', $current['uraian']));
                        $finish($current);
                        $current = ['uraian' => [], 'volume' => 0.0, 'satuan' => '', 'harga' => 0, 'jumlah' => 0];
                        continue;
                    }
                    $current['uraian'][] = $trim;
                }
            }
            if ($current !== null) {
                $finish($current);
            }
        }

        $out['items'] = $items;
        $units = [];
        foreach ($items as $it) {
            $u = trim((string) $it['satuan']);
            if ($u !== '' && ! in_array($u, $units, true)) {
                $units[] = $u;
            }
        }
        $out['satuan'] = $units;

        // ---- Kolom "Akun" vs "Pengajuan ini" pada tabel formulir ----
        // Kode akun 52411x (diawali 52411) + ada pengajuan ini → Perjalanan Dinas.
        // Akun selain 52411x + ada pengajuan ini → Belanja Barang.
        // Keduanya ada → Keduanya; tidak ada pengajuan di 52411x → Belanja Barang.
        $akunList = self::parseFormAccounts($formLines);
        $hasDinas = false;
        $hasOther = false;
        foreach ($akunList as $ak) {
            if ($ak['pengajuan_ini'] > 0) {
                if (strpos($ak['kode'], '52411') === 0) {
                    $hasDinas = true;
                } else {
                    $hasOther = true;
                }
            }
        }
        $out['akun'] = $akunList;
        if (! empty($akunList)) {
            if ($hasDinas && $hasOther) {
                $out['jenis'] = 'Keduanya';
            } elseif ($hasDinas) {
                $out['jenis'] = 'Dinas';
            } else {
                $out['jenis'] = 'NDinas';
            }
        }

        if ($formNominal > 0) {
            $out['nominal'] = $formNominal;
        } elseif ($sumPageTotals > 0) {
            $out['nominal'] = $sumPageTotals;
        } else {
            $out['nominal'] = $sumItems;
        }

        return $out;
    }

    /**
     * Ambil 5 kolom angka terakhir pada satu baris tabel formulir:
     * [Pagu, Realisasi yg lalu, Pengajuan ini, Realisasi s/d, Sisa Dana].
     * Token "-" atau "—" dianggap nol.
     */
    private static function trailingColumnValues($line, $want = 5)
    {
        $parts = preg_split('/\s+/u', trim((string) $line));
        if (! $parts) {
            return [];
        }
        $vals = [];
        for ($i = count($parts) - 1; $i >= 0 && count($vals) < $want; $i--) {
            $p = $parts[$i];
            if (preg_match('/^(?:\d[\d.,]*|-|—)$/u', $p)) {
                $vals[] = $p;
            } else {
                break;
            }
        }
        if (count($vals) < $want) {
            return [];
        }
        return array_reverse($vals);
    }

    /**
     * Baca baris-baris akun pada tabel FORM PENGAJUAN:
     *   <no> <kode akun 6 digit> <nama akun> <pagu> <realisasi lalu> <pengajuan ini> <realisasi s/d> <sisa>
     * Nilai "Pengajuan ini" dapat berada di baris yang sama atau baris berikutnya.
     */
    private static function parseFormAccounts(array $formLines)
    {
        $accounts = [];
        $current = -1;
        $n = count($formLines);
        for ($i = 0; $i < $n; $i++) {
            $line = $formLines[$i];
            $trim = trim($line);
            if ($trim === '') {
                continue;
            }
            if (preg_match('/^\s*Jumlah\b/i', $line)) {
                break;
            }
            if (preg_match('/^\s*(\d{1,3})\s+(\d{6})\b(.*)$/u', $line, $m)) {
                $code = $m[2];
                $rest = isset($m[3]) ? $m[3] : '';
                $vals = self::trailingColumnValues($rest);
                $valuesLine = $i;
                if (! $vals) {
                    $maxLook = min($n - 1, $i + 8);
                    for ($k = $i + 1; $k <= $maxLook; $k++) {
                        $nextLine = $formLines[$k];
                        if (preg_match('/^\s*Jumlah\b/i', $nextLine)) {
                            break;
                        }
                        if (preg_match('/^\s*\d{1,3}\s+\d{6}\b/', $nextLine)) {
                            break;
                        }
                        $v = self::trailingColumnValues($nextLine);
                        if ($v) {
                            $vals = $v;
                            $valuesLine = $k;
                            break;
                        }
                    }
                }
                $pengajuanIni = $vals ? self::toInt($vals[2]) : 0;
                $accounts[] = [
                    'kode'          => $code,
                    'pengajuan_ini' => $pengajuanIni,
                    '_item_sum'     => 0,
                ];
                $current = count($accounts) - 1;
                $i = $valuesLine;
                continue;
            }
            // Baris rincian di bawah akun: pakai kolom "Pengajuan ini" bila
            // baris akun induknya tidak mencantumkan total.
            if ($current >= 0) {
                $vals = self::trailingColumnValues($line);
                if ($vals) {
                    $accounts[$current]['_item_sum'] += self::toInt($vals[2]);
                }
            }
        }
        foreach ($accounts as &$acc) {
            if ($acc['pengajuan_ini'] <= 0 && $acc['_item_sum'] > 0) {
                $acc['pengajuan_ini'] = $acc['_item_sum'];
            }
            unset($acc['_item_sum']);
        }
        unset($acc);
        return $accounts;
    }

    /** Ekstrak langsung dari berkas PDF. */
    public static function extract($pdfPath)
    {
        return self::parseText(self::text($pdfPath));
    }
}
