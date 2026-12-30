<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Penyusun narasi laporan SKP Fungsional.
 *
 * Bila kunci API AI (OpenAI-compatible) diatur di config/skp.php / env
 * SKP_AI_API_KEY, teks diolah oleh AI. Bila belum tersedia atau gagal,
 * digunakan penyusun otomatis lokal agar laporan tetap dapat dihasilkan.
 */
class Skp_ai
{
    private $CI;
    private $apiKey = '';
    private $baseUrl = 'https://api.openai.com/v1';
    private $model = 'gpt-4o-mini';
    private $timeout = 60;

    public function __construct()
    {
        $this->CI =& get_instance();
        $this->CI->config->load('skp');
        $this->apiKey = (string) $this->CI->config->item('skp_ai_api_key');
        $this->baseUrl = rtrim((string) $this->CI->config->item('skp_ai_base_url'), '/');
        $this->model = (string) $this->CI->config->item('skp_ai_model');
        $this->timeout = (int) ($this->CI->config->item('skp_ai_timeout') ?: 60);
    }

    public static function bulan_nama($bulan)
    {
        $map = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
            7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];
        return isset($map[(int) $bulan]) ? $map[(int) $bulan] : '';
    }

    private function tanggal_id($ymd)
    {
        $ymd = trim((string) $ymd);
        if ($ymd === '') {
            return '';
        }
        $ts = strtotime($ymd);
        if (!$ts) {
            return $ymd;
        }
        return date('d', $ts) . ' ' . self::bulan_nama((int) date('n', $ts)) . ' ' . date('Y', $ts);
    }

    /** Olah data menjadi paragraf laporan. */
    public function compose(array $input)
    {
        $error = '';
        if ($this->apiKey !== '') {
            $remote = $this->compose_remote($input);
            if (!empty($remote['ok'])) {
                return [
                    'mode' => 'ai',
                    'layanan_it' => $remote['layanan_it'],
                    'pengelolaan_anggaran' => $remote['pengelolaan_anggaran'],
                    'error' => '',
                ];
            }
            $error = isset($remote['error']) ? (string) $remote['error'] : 'Pemanggilan AI gagal.';
        }
        $local = $this->compose_local($input);
        $local['mode'] = 'lokal';
        $local['error'] = $error;
        return $local;
    }

    private function compose_remote(array $input)
    {
        $system = 'Anda adalah penyusun laporan kinerja (bulanan, triwulan, atau tahunan) Aparatur Sipil Negara (Pranata Komputer) di Balai Besar Penerapan Modernisasi Pertanian Gorontalo. '
            . 'Tulis dalam bahasa Indonesia formal, runtut, dan baku untuk laporan resmi. '
            . 'Gunakan HANYA data yang diberikan, jangan mengarang angka, nama, atau kegiatan baru. '
            . 'Hasilkan TEPAT dua bagian: "layanan_it" dan "pengelolaan_anggaran", masing-masing berupa array berisi 2-4 paragraf utuh (bukan bullet, tanpa markdown). '
            . 'Setiap kegiatan harian memiliki kolom judul dan isi; gunakan judul sebagai pokok kegiatan dan isi sebagai rinciannya. Bagian Layanan IT harus merangkum kegiatan harian Layanan IT dan rekap aktivitas aplikasi SIPAGU & AgroTrace (bila disertakan). '
            . 'Bagian pengelolaan_anggaran harus merangkum kegiatan Nilai Kelola Anggaran. '
            . 'Bila ada teks laporan sumber yang diunggah, olah menjadi paragraf yang menyatu dengan gaya laporan. '
            . 'Sesuaikan penyebutan periode dengan jenis laporan (Bulanan/Triwulan/Tahunan) dan periode_label. Balas HANYA dengan JSON valid: {"layanan_it":["..."],"pengelolaan_anggaran":["..."]} tanpa penjelasan tambahan.';

        $payloadInput = $input;
        if (!empty($payloadInput['upload_files']) && is_array($payloadInput['upload_files'])) {
            foreach ($payloadInput['upload_files'] as $k => $uf) {
                if (is_array($uf)) {
                    $payloadInput['upload_files'][$k]['text'] = $this->limit_text((string) ($uf['text'] ?? ''), 6000);
                }
            }
        }
        if (isset($payloadInput['upload_text'])) {
            $payloadInput['upload_text'] = $this->limit_text((string) $payloadInput['upload_text'], 8000);
        }
        $payload = [
            'model' => $this->model,
            'temperature' => 0.4,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => "Data laporan:\n" . json_encode($payloadInput, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)],
            ],
        ];

        $ch = curl_init($this->baseUrl . '/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeout,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        ]);
        $response = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);
        if ($response === false) {
            return ['ok' => false, 'error' => 'Koneksi AI gagal: ' . $curlErr];
        }
        if ($http < 200 || $http >= 300) {
            return ['ok' => false, 'error' => 'Layanan AI menolak permintaan (HTTP ' . $http . ').'];
        }
        $json = json_decode($response, true);
        $content = isset($json['choices'][0]['message']['content']) ? (string) $json['choices'][0]['message']['content'] : '';
        $content = trim($content);
        $content = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $content);
        $parsed = json_decode($content, true);
        if (!is_array($parsed)) {
            if (preg_match('/\{.*\}/s', $content, $m)) {
                $parsed = json_decode($m[0], true);
            }
        }
        $it = isset($parsed['layanan_it']) && is_array($parsed['layanan_it']) ? $parsed['layanan_it'] : [];
        $ang = isset($parsed['pengelolaan_anggaran']) && is_array($parsed['pengelolaan_anggaran']) ? $parsed['pengelolaan_anggaran'] : [];
        $it = array_values(array_filter(array_map([$this, 'clean_paragraph'], $it)));
        $ang = array_values(array_filter(array_map([$this, 'clean_paragraph'], $ang)));
        if (!$it || !$ang) {
            return ['ok' => false, 'error' => 'Format balasan AI tidak sesuai.'];
        }
        return ['ok' => true, 'layanan_it' => array_slice($it, 0, 5), 'pengelolaan_anggaran' => array_slice($ang, 0, 5)];
    }

    private function clean_paragraph($text)
    {
        $text = trim((string) $text);
        $text = preg_replace('/^\s*[-*•]\s+/u', '', $text);
        $text = preg_replace('/\*\*(.*?)\*\*/', '$1', $text);
        return trim($text);
    }

    /** Penyusun lokal (fallback tanpa API AI). */
    private function compose_local(array $input)
    {
        $bulan = (int) ($input['bulan'] ?? date('n'));
        $tahun = (int) ($input['tahun'] ?? date('Y'));
        $bulanNama = self::bulan_nama($bulan);
        $jenis = (string) ($input['jenis'] ?? 'bulanan');
        if ($jenis === 'tahunan') {
            $periodeFrasa = 'Tahun ' . $tahun;
        } elseif ($jenis === 'triwulan') {
            $periodeFrasa = !empty($input['periode_label']) ? (string) $input['periode_label'] : ('Triwulan ' . (int) ($input['triwulan'] ?? 1) . ' Tahun ' . $tahun);
        } else {
            $periodeFrasa = 'bulan ' . $bulanNama . ' ' . $tahun;
        }
        $itEntries = isset($input['layanan_it']) && is_array($input['layanan_it']) ? $input['layanan_it'] : [];
        $angEntries = isset($input['anggaran']) && is_array($input['anggaran']) ? $input['anggaran'] : [];
        $uploadText = trim((string) ($input['upload_text'] ?? ''));
        $uploadName = trim((string) ($input['upload_name'] ?? ''));
        $uploadTarget = (string) ($input['upload_target'] ?? 'otomatis');

        $uploadFiles = isset($input['upload_files']) && is_array($input['upload_files']) ? $input['upload_files'] : [];
        if (!$uploadFiles && $uploadText !== '') {
            $uploadFiles = [['name' => $uploadName, 'text' => $uploadText]];
        }
        $uploadParts = ['layanan_it' => [], 'pengelolaan_anggaran' => []];
        foreach ($uploadFiles as $uf) {
            if (!is_array($uf)) {
                continue;
            }
            $utext = trim((string) ($uf['text'] ?? ''));
            if ($utext === '') {
                continue;
            }
            $part = $this->extract_upload_paragraphs($utext, $uploadTarget);
            $uploadParts['layanan_it'] = array_merge($uploadParts['layanan_it'], $part['layanan_it']);
            $uploadParts['pengelolaan_anggaran'] = array_merge($uploadParts['pengelolaan_anggaran'], $part['pengelolaan_anggaran']);
        }
        $uploadParts['layanan_it'] = array_slice(array_values(array_unique($uploadParts['layanan_it'])), 0, 5);
        $uploadParts['pengelolaan_anggaran'] = array_slice(array_values(array_unique($uploadParts['pengelolaan_anggaran'])), 0, 5);

        $layanan = [];
        $layanan[] = 'Pada ' . $periodeFrasa . ', kegiatan Layanan IT dilaksanakan untuk mendukung kelancaran operasional, pemeliharaan sistem, dan layanan teknologi informasi di lingkungan Balai Besar Penerapan Modernisasi Pertanian Gorontalo.';
        $layanan = array_merge($layanan, $this->entries_paragraphs($itEntries, 'kegiatan Layanan IT'));
        if (!empty($input['include_recap']) && !empty($input['recap']['lines']) && is_array($input['recap']['lines'])) {
            $recapLines = array_filter(array_map('trim', $input['recap']['lines']));
            if ($recapLines) {
                $layanan[] = 'Selain kegiatan tersebut, dukungan Layanan IT juga tercermin dari rekap aktivitas aplikasi SIPAGU dan AgroTrace pada periode yang sama. ' . implode(' ', $recapLines);
            }
        }
        foreach ($uploadParts['layanan_it'] as $p) {
            $layanan[] = $p;
        }
        if (count($layanan) === 1) {
            $layanan[] = 'Pelaksanaan kegiatan Layanan IT berfokus pada pemeliharaan rutin layanan aplikasi, dukungan teknis bagi pengguna, serta pemantauan ketersediaan sistem agar operasional layanan berjalan lancar.';
        } else {
            $layanan[] = 'Seluruh kegiatan tersebut dilaksanakan secara berkelanjutan untuk menjaga ketersediaan layanan, keandalan aplikasi, serta kemudahan akses informasi bagi pegawai dan pengguna layanan.';
        }

        $anggaran = [];
        $anggaran[] = 'Pada ' . $periodeFrasa . ', pelaksanaan pengelolaan anggaran dan nilai kelola anggaran dilaksanakan dengan berpedoman pada ketentuan pengelolaan keuangan negara serta prinsip tertib administrasi, akuntabilitas, dan transparansi.';
        $anggaran = array_merge($anggaran, $this->entries_paragraphs($angEntries, 'kegiatan pengelolaan anggaran'));
        foreach ($uploadParts['pengelolaan_anggaran'] as $p) {
            $anggaran[] = $p;
        }
        if (count($anggaran) === 1) {
            $anggaran[] = 'Kegiatan pengelolaan anggaran pada periode ini meliputi pemantauan realisasi, verifikasi kelengkapan dokumen, dan koordinasi dengan pihak terkait sesuai ketentuan yang berlaku.';
        } else {
            $anggaran[] = 'Seluruh rangkaian kegiatan pengelolaan anggaran tersebut dilaksanakan secara tertib dan terdokumentasi untuk mendukung akuntabilitas serta ketepatan pelaporan keuangan.';
        }

        return [
            'layanan_it' => array_values(array_filter($layanan)),
            'pengelolaan_anggaran' => array_values(array_filter($anggaran)),
            'error' => '',
        ];
    }

    private function entries_paragraphs(array $entries, $label)
    {
        $paragraphs = [];
        foreach ($entries as $e) {
            $judul = trim((string) ($e['judul'] ?? ''));
            $isi = trim((string) ($e['isi'] ?? ($e['uraian'] ?? '')));
            $tgl = trim((string) ($e['tanggal'] ?? ''));
            if ($judul === '' && $isi === '') {
                continue;
            }
            $prefix = $tgl !== '' ? 'Pada tanggal ' . $this->tanggal_id($tgl) . ', ' : '';
            if ($judul !== '') {
                $j = rtrim($judul, ". \t\n\r");
                $body = $prefix . $j . '.';
                if ($isi !== '') {
                    $body .= ' ' . $isi;
                }
            } else {
                $body = $prefix . lcfirst($isi);
            }
            $body = trim($body);
            if ($body !== '' && !preg_match('/[.!?]$/u', $body)) {
                $body .= '.';
            }
            if ($body !== '') {
                $paragraphs[] = $body;
            }
        }
        return $paragraphs;
    }

    private function extract_upload_paragraphs($text, $target)
    {
        $out = ['layanan_it' => [], 'pengelolaan_anggaran' => []];
        $text = trim((string) $text);
        if ($text === '') {
            return $out;
        }
        $clean = preg_replace('/[ \t]+/', ' ', str_replace(["\r\n", "\r"], "\n", $text));
        $clean = preg_replace('/\n{2,}/', "\n", $clean);
        $sentences = preg_split('/(?<=[.!?])\s+/u', str_replace("\n", ' ', $clean), -1, PREG_SPLIT_NO_EMPTY);
        $itKw = '/\b(IT|TI|layanan IT|aplikasi|sistem|jaringan|komputer|server|database|data|website|sipagu|agrotrace|pengguna|perangkat|hardware|software|internet|email|backup|pemeliharaan|instalasi|sosialisasi|pendampingan|digital|informasi|teknologi|komputer|pranata)\b/iu';
        $angKw = '/\b(anggaran|keuangan|realisasi|pengajuan|pembayaran|pajak|spby|kwitansi|pencairan|dana|rab|pagu|dipa|pumk|pj|lpj|bendahara|kppn|djp|verifikasi|pencatatan|keuangan|kas|akuntansi|belanja|kontrak|pengadaan)\b/iu';
        $itS = [];
        $angS = [];
        foreach ($sentences as $s) {
            $s = trim((string) $s);
            if (mb_strlen($s) < 25) {
                continue;
            }
            $isIt = (bool) preg_match($itKw, $s);
            $isAng = (bool) preg_match($angKw, $s);
            if ($target === 'layanan_it') {
                if ($isIt || !$isAng) {
                    $itS[] = $s;
                }
            } elseif ($target === 'pengelolaan_anggaran') {
                if ($isAng || !$isIt) {
                    $angS[] = $s;
                }
            } else {
                if ($isIt && !$isAng) {
                    $itS[] = $s;
                } elseif ($isAng && !$isIt) {
                    $angS[] = $s;
                } elseif ($isIt && $isAng) {
                    $angS[] = $s;
                }
            }
        }
        if ($target === 'otomatis' && !$itS && !$angS) {
            // Tidak ada kata kunci yang cocok: masukkan ke Layanan IT sebagai bahan laporan umum.
            $itS = array_slice($sentences, 0, 4);
        } elseif ($target === 'layanan_it' && !$itS) {
            $itS = array_slice($sentences, 0, 3);
        } elseif ($target === 'pengelolaan_anggaran' && !$angS) {
            $angS = array_slice($sentences, 0, 3);
        }

        if ($itS) {
            $joined = $this->limit_text(implode(' ', $itS), 1100);
            $out['layanan_it'][] = 'Berdasarkan laporan sumber, kegiatan Layanan IT antara lain meliputi: ' . $joined;
        }
        if ($angS) {
            $joined = $this->limit_text(implode(' ', $angS), 1100);
            $out['pengelolaan_anggaran'][] = 'Berdasarkan laporan sumber, kegiatan pengelolaan anggaran antara lain meliputi: ' . $joined;
        }
        return $out;
    }

    private function limit_text($text, $max)
    {
        $text = trim($text);
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max);
        $pos = mb_strrpos($cut, '.');
        if ($pos !== false && $pos > $max * 0.5) {
            return mb_substr($cut, 0, $pos + 1);
        }
        return rtrim($cut) . '…';
    }

    /** Ambil paragraf laporan sumber (multi-file) per bagian. */
    public function extract_uploads(array $uploadFiles, $target = 'otomatis')
    {
        $out = ['layanan_it' => [], 'pengelolaan_anggaran' => []];
        foreach ($uploadFiles as $uf) {
            if (!is_array($uf)) {
                continue;
            }
            $text = trim((string) ($uf['text'] ?? ''));
            if ($text === '') {
                continue;
            }
            $part = $this->extract_upload_paragraphs($text, $target);
            $out['layanan_it'] = array_merge($out['layanan_it'], $part['layanan_it']);
            $out['pengelolaan_anggaran'] = array_merge($out['pengelolaan_anggaran'], $part['pengelolaan_anggaran']);
        }
        $out['layanan_it'] = array_slice(array_values(array_unique($out['layanan_it'])), 0, 6);
        $out['pengelolaan_anggaran'] = array_slice(array_values(array_unique($out['pengelolaan_anggaran'])), 0, 6);
        return $out;
    }

    /** Panggilan AI generik yang mengharapkan balasan JSON. */
    private function call_ai_json($system, $userData, $timeout = 60)
    {
        if ($this->apiKey === '') {
            return ['ok' => false, 'error' => 'Kunci API AI belum diatur.'];
        }
        $payload = [
            'model' => $this->model,
            'temperature' => 0.2,
            'messages' => [
                ['role' => 'system', 'content' => $system],
                ['role' => 'user', 'content' => json_encode($userData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)],
            ],
        ];
        $ch = curl_init($this->baseUrl . '/chat/completions');
        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => (int) $timeout,
            CURLOPT_CONNECTTIMEOUT => 15,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $this->apiKey,
            ],
            CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
        ]);
        $response = curl_exec($ch);
        $http = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);
        if ($response === false) {
            return ['ok' => false, 'error' => 'Koneksi AI gagal: ' . $curlErr];
        }
        if ($http < 200 || $http >= 300) {
            return ['ok' => false, 'error' => 'Layanan AI menolak permintaan (HTTP ' . $http . ').'];
        }
        $json = json_decode($response, true);
        $content = isset($json['choices'][0]['message']['content']) ? (string) $json['choices'][0]['message']['content'] : '';
        $content = trim($content);
        $content = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $content);
        $parsed = json_decode($content, true);
        if (!is_array($parsed) && preg_match('/\{.*\}/s', $content, $m)) {
            $parsed = json_decode($m[0], true);
        }
        if (!is_array($parsed)) {
            return ['ok' => false, 'error' => 'Format balasan AI bukan JSON yang valid.'];
        }
        return ['ok' => true, 'data' => $parsed];
    }

    /** Analisis format laporan dari berkas upload + catatan pengguna (AI, fallback lokal). */
    public function analyze_format(array $extracted, $notes = '', $namaFile = '')
    {
        $blocks = isset($extracted['blocks']) && is_array($extracted['blocks']) ? $extracted['blocks'] : [];
        $text = isset($extracted['text']) ? (string) $extracted['text'] : '';
        $notes = trim((string) $notes);
        $error = '';
        if ($this->apiKey !== '') {
            $system = 'Anda menganalisis format laporan resmi instansi pemerintah Indonesia dari berkas contoh yang diunggah pengguna. '
                . 'Tugas Anda: pahami pola/struktur laporannya (urutan bagian, judul, level, jenis konten: teks/daftar/tabel/gambar, bagian mana yang berisi Layanan IT, Pengelolaan Anggaran/Realisasi Anggaran, Rekap aplikasi, Dokumentasi foto, dan bagian statis lain), lalu kembalikan profil format terstruktur. '
                . 'Gunakan juga catatan pengguna sebagai instruksi tambahan (mis. bagian yang dihilangkan/ditambah/diubah urutannya). '
                . 'Balas HANYA JSON valid dengan skema: {"nama":"judul singkat format","deskripsi":"ringkasan pola","preamble":[{"type":"paragraph|heading|table","text":"...","level":1,"rows":[["..."]]}],"sections":[{"judul":"...","level":1,"peran":"kata_pengantar|daftar_isi|pendahuluan|latar_belakang|tujuan|ruang_lingkup|sasaran|waktu_tempat|pelaksanaan|layanan_it|anggaran|ringkasan_anggaran|uraian_anggaran|penutup|lampiran|lainnya","catatan":"...","instruksi":"...","blocks":[{"type":"paragraph|list|table|heading","text":"contoh teks bagian ini","level":1,"rows":[["..."]]}]}],"catatan":"ringkasan interpretasi catatan pengguna"}. '
                . 'Pertahankan urutan bagian sesuai berkas, isi "blocks" dengan contoh teks/tabel dari berkas (boleh ringkas), dan tandai bagian Layanan IT serta Pengelolaan Anggaran dengan peran "layanan_it" dan "anggaran".';
            $user = [
                'nama_berkas' => $namaFile,
                'catatan_pengguna' => $notes,
                'blocks' => array_slice($blocks, 0, 400),
                'teks' => $this->limit_text($text, 14000),
            ];
            $ai = $this->call_ai_json($system, $user, 90);
            if (!empty($ai['ok']) && is_array($ai['data']) && !empty($ai['data']['sections'])) {
                $profile = $this->normalize_format_profile($ai['data'], $namaFile, $notes, 'ai');
                return ['ok' => true, 'profile' => $profile, 'mode' => 'ai', 'error' => ''];
            }
            $error = isset($ai['error']) ? (string) $ai['error'] : 'Analisis AI gagal.';
        }
        $profile = $this->local_format_profile($blocks, $text, $notes, $namaFile);
        return ['ok' => true, 'profile' => $profile, 'mode' => 'lokal', 'error' => $error];
    }

    private function normalize_format_profile(array $p, $namaFile, $notes, $mode)
    {
        $sections = [];
        foreach ((array) ($p['sections'] ?? []) as $sec) {
            if (!is_array($sec)) {
                continue;
            }
            $blocks = [];
            foreach ((array) ($sec['blocks'] ?? []) as $b) {
                if (!is_array($b)) {
                    continue;
                }
                if (!empty($b['type']) && ($b['type'] === 'table')) {
                    if (!empty($b['rows']) && is_array($b['rows'])) {
                        $blocks[] = ['type' => 'table', 'rows' => array_slice($b['rows'], 0, 40)];
                    }
                } elseif (isset($b['text']) && trim((string) $b['text']) !== '') {
                    $blocks[] = [
                        'type' => in_array(($b['type'] ?? 'paragraph'), ['heading', 'list', 'paragraph'], true) ? $b['type'] : 'paragraph',
                        'text' => trim((string) $b['text']),
                        'level' => max(1, min(4, (int) ($b['level'] ?? 1))),
                    ];
                }
            }
            $sections[] = [
                'judul' => trim((string) ($sec['judul'] ?? '')),
                'level' => max(1, min(4, (int) ($sec['level'] ?? 1))),
                'peran' => trim((string) ($sec['peran'] ?? 'lainnya')),
                'catatan' => trim((string) ($sec['catatan'] ?? '')),
                'instruksi' => trim((string) ($sec['instruksi'] ?? '')),
                'blocks' => $blocks,
            ];
        }
        $preamble = [];
        foreach ((array) ($p['preamble'] ?? []) as $b) {
            if (!is_array($b)) {
                continue;
            }
            if (($b['type'] ?? '') === 'table' && !empty($b['rows']) && is_array($b['rows'])) {
                $preamble[] = ['type' => 'table', 'rows' => array_slice($b['rows'], 0, 20)];
            } elseif (isset($b['text']) && trim((string) $b['text']) !== '') {
                $preamble[] = [
                    'type' => in_array(($b['type'] ?? 'paragraph'), ['heading', 'list', 'paragraph'], true) ? $b['type'] : 'paragraph',
                    'text' => trim((string) $b['text']),
                    'level' => max(1, min(4, (int) ($b['level'] ?? 1))),
                ];
            }
        }
        $nama = trim((string) ($p['nama'] ?? ''));
        if ($nama === '') {
            $nama = $this->format_default_name($namaFile, $sections);
        }
        return [
            'nama' => $this->limit_text($nama, 120),
            'deskripsi' => trim((string) ($p['deskripsi'] ?? '')),
            'preamble' => $preamble,
            'sections' => $sections,
            'catatan' => trim((string) ($p['catatan'] ?? $notes)),
            'mode' => $mode,
        ];
    }

    private function format_default_name($namaFile, array $sections)
    {
        $base = pathinfo((string) $namaFile, PATHINFO_FILENAME);
        $base = trim(preg_replace('/[_\-]+/', ' ', (string) $base));
        if ($base !== '') {
            return 'Format ' . $base;
        }
        if (!empty($sections[0]['judul'])) {
            return $this->limit_text($sections[0]['judul'], 100);
        }
        return 'Format Laporan Kustom';
    }

    private function detect_section_role($title, $level, $h1, $h2, $in_anggaran)
    {
        $t = strtolower(trim((string) $title));
        $t = preg_replace('/[^a-z0-9\s\.]+/i', ' ', $t);
        $t = trim($t);
        if ($t === '') {
            return 'lainnya';
        }
        if (strpos($t, 'kata pengantar') !== false) {
            return 'kata_pengantar';
        }
        if (strpos($t, 'daftar isi') !== false) {
            return 'daftar_isi';
        }
        if (strpos($t, 'ringkasan realisasi') !== false || strpos($t, 'ringkasan anggaran') !== false) {
            return 'ringkasan_anggaran';
        }
        if (strpos($t, 'uraian pelaksanaan') !== false) {
            return 'uraian_anggaran';
        }
        $execContext = (strpos($h1, 'pelaksanaan kegiatan') !== false) || (strpos($t, 'pelaksanaan kegiatan') !== false);
        $isItTitle = (strpos($t, 'layanan it') !== false || strpos($t, 'layanan teknologi informasi') !== false);
        $isAngTitle = (strpos($t, 'pengelolaan anggaran') !== false || strpos($t, 'realisasi anggaran') !== false);
        $numbered3 = (bool) preg_match('/^3\s*\.\s*1\b/', $t) || (bool) preg_match('/^3\.1\b/', $t);
        $numbered32 = (bool) preg_match('/^3\s*\.\s*2\b/', $t) || (bool) preg_match('/^3\.2\b/', $t);
        if ($isItTitle) {
            if ($numbered3 || $execContext) {
                return 'layanan_it';
            }
            return 'ruang_lingkup_it';
        }
        if ($isAngTitle) {
            if ($numbered32 || $execContext || $in_anggaran) {
                return strpos($t, 'realisasi anggaran') !== false && !$numbered32 ? 'anggaran_sub' : 'anggaran';
            }
            return 'ruang_anggaran';
        }
        if ($in_anggaran) {
            return 'anggaran_sub';
        }
        if (strpos($t, 'pendahuluan') !== false) {
            return 'pendahuluan';
        }
        if (strpos($t, 'latar belakang') !== false) {
            return 'latar_belakang';
        }
        if (strpos($t, 'tujuan') !== false) {
            return 'tujuan';
        }
        if (strpos($t, 'ruang lingkup') !== false) {
            return 'ruang_lingkup';
        }
        if (strpos($t, 'sasaran') !== false) {
            return 'sasaran';
        }
        if (strpos($t, 'waktu dan tempat') !== false) {
            return 'waktu_tempat';
        }
        if (strpos($t, 'pelaksanaan kegiatan') !== false) {
            return 'pelaksanaan';
        }
        if (strpos($t, 'penutup') !== false) {
            return 'penutup';
        }
        if (strpos($t, 'lampiran') !== false) {
            return 'lampiran';
        }
        return 'lainnya';
    }

    private function local_format_profile(array $blocks, $text, $notes, $namaFile)
    {
        $sections = [];
        $preamble = [];
        $current = null;
        $h1 = '';
        $level1 = '';
        $inAnggaran = false;
        $levelAt = [];
        $pushBlock = function ($block) use (&$current, &$preamble, &$sections) {
            if ($current === null) {
                $preamble[] = $block;
            } else {
                $sections[count($sections) - 1]['blocks'][] = $block;
            }
        };
        foreach ($blocks as $b) {
            if (!is_array($b)) {
                continue;
            }
            $type = (string) ($b['type'] ?? 'paragraph');
            if ($type === 'heading') {
                $title = trim((string) ($b['text'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $level = max(1, min(4, (int) ($b['level'] ?? 1)));
                // Heading palsu di preamble/daftar isi (baris nomor halaman dsb)
                if ($current === null && count($preamble) < 12 && (bool) preg_match('/^\d+(\.\d+)*\.?\s+.+\s+\d+$/', $title)) {
                    $preamble[] = ['type' => 'paragraph', 'text' => $title];
                    continue;
                }
                if ($current !== null && $sections[count($sections) - 1]['peran'] === 'daftar_isi' && preg_match('/\t?\s*\d+$/', $title)) {
                    $pushBlock(['type' => 'paragraph', 'text' => $title]);
                    continue;
                }
                if ($level <= 1) {
                    $h1 = strtolower($title);
                    $inAnggaran = false;
                }
                $levelAt[$level] = $title;
                for ($k = $level + 1; $k <= 4; $k++) {
                    unset($levelAt[$k]);
                }
                $peran = $this->detect_section_role($title, $level, $h1, $levelAt[$level - 1] ?? '', $inAnggaran);
                if ($peran === 'anggaran') {
                    $inAnggaran = true;
                } elseif ($level <= 1) {
                    $inAnggaran = false;
                }
                $sections[] = [
                    'judul' => $title,
                    'level' => $level,
                    'peran' => $peran,
                    'catatan' => '',
                    'instruksi' => '',
                    'blocks' => [],
                ];
                $current = $title;
                continue;
            }
            if ($type === 'table' && !empty($b['rows']) && is_array($b['rows'])) {
                $pushBlock(['type' => 'table', 'rows' => array_slice($b['rows'], 0, 40)]);
                continue;
            }
            $txt = trim((string) ($b['text'] ?? ''));
            if ($txt === '') {
                continue;
            }
            $pushBlock([
                'type' => in_array($type, ['list', 'paragraph', 'heading'], true) ? $type : 'paragraph',
                'text' => $txt,
                'level' => max(1, min(4, (int) ($b['level'] ?? 1))),
            ]);
        }
        // Terapkan catatan pengguna sederhana: "tanpa/hapus/hilangkan <bagian>"
        $notesLower = strtolower($notes);
        $removeKeywords = [
            'kata pengantar' => ['kata_pengantar'],
            'daftar isi' => ['daftar_isi'],
            'penutup' => ['penutup'],
            'lampiran' => ['lampiran'],
            'pendahuluan' => ['pendahuluan', 'latar_belakang', 'tujuan'],
        ];
        $removedRoles = [];
        foreach ($removeKeywords as $kw => $roles) {
            if (preg_match('/(?:tanpa|hilangkan|hapus|jangan sertakan|tidak perlu|tidak usah)[^.]{0,60}' . preg_quote($kw, '/') . '/i', $notesLower)) {
                foreach ($roles as $r) {
                    $removedRoles[$r] = true;
                }
            }
        }
        if ($removedRoles) {
            $sections = array_values(array_filter($sections, function ($sec) use ($removedRoles) {
                return empty($removedRoles[$sec['peran'] ?? '']);
            }));
        }
        // Pastikan minimal ada bagian Layanan IT & Anggaran; jika tidak terdeteksi, tambahkan.
        $roles = array_column($sections, 'peran');
        if (!in_array('layanan_it', $roles, true)) {
            $sections[] = ['judul' => '3.1 Layanan IT', 'level' => 2, 'peran' => 'layanan_it', 'catatan' => '', 'instruksi' => '', 'blocks' => []];
        }
        if (!in_array('anggaran', $roles, true)) {
            $sections[] = ['judul' => '3.2 Pelaksanaan Pengelolaan Anggaran', 'level' => 2, 'peran' => 'anggaran', 'catatan' => '', 'instruksi' => '', 'blocks' => []];
        }
        $nama = $this->format_default_name($namaFile, $sections);
        $titles = array_values(array_filter(array_map(function ($s) { return $s['judul']; }, $sections)));
        $summary = 'Format kustom: ' . count($sections) . ' bagian (' . implode(', ', array_slice($titles, 0, 6)) . (count($titles) > 6 ? ', …' : '') . ').';
        if ($notes !== '') {
            $summary .= ' Catatan pengguna digunakan sebagai panduan pola.';
        }
        return [
            'nama' => $this->limit_text($nama, 120),
            'deskripsi' => $summary,
            'preamble' => array_slice($preamble, 0, 80),
            'sections' => $sections,
            'catatan' => $notes,
            'mode' => 'lokal',
        ];
    }

    /** Parse data realisasi anggaran dari entri form menjadi item terstruktur (tabel + uraian). */
    public function parse_realisasi(array $entries, $periodeLabel = '')
    {
        $entries = array_values(array_filter($entries, function ($e) {
            return is_array($e) && (trim((string) ($e['judul'] ?? '')) !== '' || trim((string) ($e['isi'] ?? '')) !== '');
        }));
        if (!$entries) {
            return ['items' => [], 'mode' => 'lokal', 'error' => ''];
        }
        $error = '';
        if ($this->apiKey !== '') {
            $system = 'Anda membantu menyusun bagian realisasi anggaran laporan SKP. Dari entri judul/isi yang diberikan, ekstrak daftar kegiatan realisasi anggaran menjadi JSON valid: {"items":[{"nama":"nama kegiatan","realisasi_sebelumnya":"92,38% atau -","realisasi_terbaru":"99,86% atau -","status":"Selesai|Berjalan|-","uraian":"uraian rinci kegiatan/realisasi"}]}. '
                . 'Jangan mengarang angka; gunakan hanya data yang ada. Jika sebuah paragraf memuat beberapa kegiatan (mis. dipisah "kemudian untuk kegiatan"), pecah menjadi beberapa item. Balas hanya JSON.';
            $ai = $this->call_ai_json($system, ['periode' => $periodeLabel, 'entri' => $entries], 60);
            if (!empty($ai['ok']) && !empty($ai['data']['items']) && is_array($ai['data']['items'])) {
                $items = [];
                foreach ($ai['data']['items'] as $it) {
                    if (!is_array($it)) {
                        continue;
                    }
                    $row = $this->normalize_realisasi_item($it);
                    if ($row['nama'] !== '' || $row['uraian'] !== '') {
                        $items[] = $row;
                    }
                }
                if ($items) {
                    return ['items' => $items, 'mode' => 'ai', 'error' => ''];
                }
            }
            $error = isset($ai['error']) ? (string) $ai['error'] : 'Parse realisasi AI gagal.';
        }
        $items = $this->local_parse_realisasi($entries);
        return ['items' => $items, 'mode' => 'lokal', 'error' => $error];
    }

    private function normalize_realisasi_item(array $it)
    {
        $pct = function ($v) {
            $v = trim((string) $v);
            if ($v === '' || $v === '-' || $v === '—') {
                return '—';
            }
            if (preg_match('/(\d+(?:[.,]\d+)?)/', $v, $m)) {
                return $m[1] . '%';
            }
            return $v;
        };
        $status = trim((string) ($it['status'] ?? ''));
        $latest = $pct($it['realisasi_terbaru'] ?? '');
        if ($status === '' || $status === '-') {
            $status = $latest !== '—' && (float) str_replace(',', '.', rtrim($latest, '%')) >= 100 ? 'Selesai' : ($latest !== '—' ? 'Berjalan' : '—');
        }
        return [
            'nama' => trim((string) ($it['nama'] ?? '')),
            'realisasi_sebelumnya' => $pct($it['realisasi_sebelumnya'] ?? ''),
            'realisasi_terbaru' => $latest,
            'status' => $status,
            'uraian' => trim((string) ($it['uraian'] ?? '')),
        ];
    }

    private function local_parse_realisasi(array $entries)
    {
        $items = [];
        $genericRe = '/(realisasi\s+anggaran(\s+kegiatan)?|ringkasan\s+realisasi|uraian\s+pelaksanaan)/i';
        $splitRe = '/\s*(?:[.;]\s*)?(?:kemudian|selanjutnya|selain\s+itu|sedangkan|adapun|sementara\s+itu)\s+(?:untuk\s+)?kegiatan\s+/i';
        $genericEntries = [];
        foreach ($entries as $e) {
            $judul = trim((string) ($e['judul'] ?? ''));
            $isi = trim((string) ($e['isi'] ?? ''));
            if ($judul === '' && $isi === '') {
                continue;
            }
            $isGeneric = ($judul === '' || preg_match($genericRe, $judul));
            if ($isGeneric) {
                $genericEntries[] = $isi;
                continue;
            }
            $chunks = preg_split($splitRe, $isi, -1, PREG_SPLIT_NO_EMPTY);
            if (is_array($chunks) && count($chunks) > 1) {
                foreach ($chunks as $ch) {
                    $it = $this->parse_realisasi_segment($ch, '');
                    if ($it) {
                        $items[] = $it;
                    }
                }
            } else {
                $it = $this->parse_realisasi_segment($isi, $judul);
                if ($it) {
                    $items[] = $it;
                }
            }
        }
        foreach ($genericEntries as $isi) {
            if ($isi === '') {
                continue;
            }
            $text = preg_replace('/\r\n?/', "\n", $isi);
            $chunks = preg_split($splitRe, $text, -1, PREG_SPLIT_NO_EMPTY);
            $segments = [];
            foreach ($chunks as $ch) {
                $lines = array_values(array_filter(array_map('trim', preg_split('/\n+/', $ch)), function ($x) {
                    return $x !== '' && !preg_match('/^[-*•]\s*$/', $x);
                }));
                if (count($lines) > 1) {
                    foreach ($lines as $ln) {
                        $ln = preg_replace('/^[-*•]\s+/', '', $ln);
                        if (preg_match('/\d+(?:[.,]\d+)?\s*%/', $ln) || count($lines) === 1) {
                            $segments[] = $ln;
                        } elseif ($segments) {
                            // lanjutan kalimat paragraf sebelumnya
                            $segments[count($segments) - 1] .= ' ' . $ln;
                        } else {
                            $segments[] = $ln;
                        }
                    }
                } else {
                    $segments[] = trim((string) $ch);
                }
            }
            foreach ($segments as $seg) {
                $it = $this->parse_realisasi_segment($seg, '');
                if ($it) {
                    $items[] = $it;
                }
            }
        }
        // fallback: bila tidak ada item terdeteksi, masukkan entri apa adanya sebagai satu uraian
        if (!$items) {
            foreach ($entries as $e) {
                $nama = trim((string) ($e['judul'] ?? ''));
                $uraian = trim((string) ($e['isi'] ?? ''));
                if ($nama === '' && $uraian === '') {
                    continue;
                }
                $items[] = [
                    'nama' => $nama !== '' ? $nama : 'Realisasi Anggaran',
                    'realisasi_sebelumnya' => '—',
                    'realisasi_terbaru' => '—',
                    'status' => '—',
                    'uraian' => $uraian,
                ];
            }
        }
        // dedupe nama sama
        $seen = [];
        $out = [];
        foreach ($items as $it) {
            $key = strtolower(preg_replace('/\s+/', ' ', $it['nama']));
            if ($key !== '' && isset($seen[$key])) {
                if ($seen[$key]['uraian'] === '' && $it['uraian'] !== '') {
                    $out[$seen[$key]['idx']]['uraian'] = $it['uraian'];
                }
                continue;
            }
            $seen[$key] = ['idx' => count($out)];
            $out[] = $it;
        }
        return array_values($out);
    }

    private function parse_realisasi_segment($segment, $forcedName = '')
    {
        $seg = trim(preg_replace('/\s+/', ' ', (string) $segment));
        $seg = preg_replace('/^[-*•]\s+/u', '', $seg);
        if ($seg === '') {
            return null;
        }
        $pctNumber = function ($s) {
            return preg_match('/(\d+(?:[.,]\d+)?)\s*%/', $s, $m) ? $m[1] : null;
        };
        $prev = null;
        $latest = null;
        $pctMatch = null;
        if (preg_match('/\bdari\s+(\d+(?:[.,]\d+)?)\s*%\s*(?:menjadi|ke|hingga)\s*(\d+(?:[.,]\d+)?)\s*%/i', $seg, $m, PREG_OFFSET_CAPTURE)) {
            $prev = $m[1][0];
            $latest = $m[2][0];
            $pctMatch = [0 => $m[2][0] . '%', 1 => $m[2][1]];
        } elseif (preg_match('/(?:semula|sebelumnya)[^0-9]{0,30}(\d+(?:[.,]\d+)?)\s*%[^0-9]{0,60}(?:menjadi|meningkat\s+menjadi|naik\s+menjadi)[^0-9]{0,15}(\d+(?:[.,]\d+)?)\s*%/i', $seg, $m)) {
            $prev = $m[1];
            $latest = $m[2];
            $pctMatch = null;
        }
        if ($latest === null) {
            if (preg_match('/(?:menjadi|capaian|mencapai|sebesar)\s*(?:capaian\s*)?(\d+(?:[.,]\d+)?)\s*%/i', $seg, $m, PREG_OFFSET_CAPTURE)) {
                $latest = $m[1][0];
                $pctMatch = [0 => $m[0][0], 1 => $m[0][1]];
            } elseif (preg_match('/(\d+(?:[.,]\d+)?)\s*%/', $seg, $m, PREG_OFFSET_CAPTURE)) {
                $latest = $m[1][0];
                $pctMatch = [0 => $m[0][0], 1 => $m[0][1]];
            }
        }
        // cari posisi persentase pertama untuk memisahkan nama
        $firstPctPos = null;
        $firstPctEnd = null;
        if (preg_match('/(\d+(?:[.,]\d+)?)\s*%/', $seg, $m, PREG_OFFSET_CAPTURE)) {
            $firstPctPos = $m[0][1];
            $firstPctEnd = $m[0][1] + strlen($m[0][0]);
        }
        $name = trim((string) $forcedName);
        if ($name === '') {
            $cutPos = $firstPctPos;
            if (preg_match('/\b(?:sudah\s+mencapai|telah\s+mencapai|mencapai|dengan\s+capaian|capaian|sebesar|adalah)\b/i', $seg, $km, PREG_OFFSET_CAPTURE)) {
                if ($cutPos === null || $km[0][1] < $cutPos) {
                    $cutPos = $km[0][1];
                }
            }
            $name = $cutPos !== null ? substr($seg, 0, $cutPos) : $seg;
            $name = preg_replace('/^\s*(?:dan\s+|kemudian\s+|selanjutnya\s+)?(?:untuk\s+)?(?:kegiatan\s+)?/i', '', $name);
            $name = trim($name, " \t\n\r\0\x0B,.;:-–—");
            if ($name === '' && $firstPctPos !== null) {
                $name = 'Kegiatan';
            }
        }
        if ($name === '' && $latest === null) {
            // tidak ada data yang bisa dipahami sebagai kegiatan
            if (trim($seg) === '') {
                return null;
            }
            $name = function_exists('mb_substr') ? mb_substr(trim($seg), 0, 80, 'UTF-8') : substr(trim($seg), 0, 80);
            $uraian = trim($seg);
        } else {
            $uraian = '';
            if ($firstPctEnd !== null) {
                $after = substr($seg, $firstPctEnd);
            } else {
                $after = $seg;
            }
            $after = preg_replace('/^\s*[,.;:–—-]+\s*/u', '', $after);
            $after = preg_replace('/^\s*(?:dengan|capaian|dan)\s+/i', '', $after);
            $after = trim($after);
            if ($after !== '') {
                $uraian = function_exists('mb_strtoupper') ? mb_strtoupper(mb_substr($after, 0, 1, 'UTF-8'), 'UTF-8') . mb_substr($after, 1, null, 'UTF-8') : ucfirst($after);
                $uraian = preg_replace_callback('/\b(januari|februari|maret|april|mei|juni|juli|agustus|september|oktober|november|desember)\b/i', function ($m) { return ucfirst(strtolower($m[1])); }, $uraian);
            }
        }
        if ($prev === null && preg_match('/\bdari\s+(\d+(?:[.,]\d+)?)\s*%/i', $seg, $pm)) {
            $prev = $pm[1];
        }
        if ($latest === null && $prev !== null) {
            $latest = $prev;
        }
        $status = '—';
        if ($latest !== null) {
            $val = (float) str_replace(',', '.', $latest);
            $status = $val >= 100 ? 'Selesai' : 'Berjalan';
        }
        return [
            'nama' => function_exists('mb_substr') ? mb_substr($name, 0, 180, 'UTF-8') : substr($name, 0, 180),
            'realisasi_sebelumnya' => $prev !== null ? $prev . '%' : '—',
            'realisasi_terbaru' => $latest !== null ? $latest . '%' : '—',
            'status' => $status,
            'uraian' => $uraian,
        ];
    }
}
