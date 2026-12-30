<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * SKP Fungsional — generator laporan bulanan khusus Administrator.
 *
 * Mengisi Bab 3 template SKP (3.1 Layanan IT & 3.2 Pelaksanaan Pengelolaan
 * Anggaran), memperbarui tanggal/bulan/tahun, serta mengolah input harian
 * (Judul, Isi, Foto opsional), laporan unggahan, dan rekap otomatis
 * SIPAGU/AgroTrace menjadi paragraf. Form disimpan otomatis sebagai draft
 * sementara per periode (bulan/tahun) dan per pengguna.
 */
class Skp extends MY_Controller
{
    private $acc;
    private $savedPhotos = [];

    public function __construct()
    {
        parent::__construct();
        $this->load->helper('app');
        $this->acc = agro_require_admin();
        $this->load->model('Skp_Mod');
        $this->load->library('Skp_ai');
        $this->load->library('Skp_render');
        $this->config->load('skp');
    }

    public function index()
    {
        $userId = (int) $this->session->userdata('id');
        $bulan = (int) date('n');
        $tahun = (int) date('Y');
        $draft = $this->Skp_Mod->get_draft($userId, 'bulanan', $bulan, $tahun, 0);
        $old = $draft ? $this->draft_form_data($draft) : $this->default_form();
        $this->render_form([], $old, $draft);
    }

    private function default_form()
    {
        return [
            'jenis' => 'bulanan',
            'bulan' => (int) date('n'),
            'triwulan' => (int) ceil(date('n') / 3),
            'tahun' => (int) date('Y'),
            'tanggal_laporan' => date('Y-m-d'),
            'include_recap' => 1,
            'layanan_it' => [['judul' => '', 'isi' => '', 'foto' => '']],
            'anggaran' => [['judul' => '', 'isi' => '', 'foto' => '']],
            'upload_target' => 'otomatis',
            'upload_nama' => '',
            'upload_file' => '',
            'upload_files' => [],
        ];
    }

    private function render_form($errors = [], $old = null, $draft = null)
    {
        if (!is_array($old)) {
            $old = $this->default_form();
        }
        $jenis = in_array(($old['jenis'] ?? 'bulanan'), ['bulanan', 'triwulan', 'tahunan'], true) ? $old['jenis'] : 'bulanan';
        $bulan = max(1, min(12, (int) ($old['bulan'] ?? date('n'))));
        $triwulan = max(1, min(4, (int) ($old['triwulan'] ?? ceil(date('n') / 3))));
        $tahun = (int) ($old['tahun'] ?? date('Y'));
        if ($draft === null) {
            $draft = $this->Skp_Mod->get_draft((int) $this->session->userdata('id'), $jenis, $jenis === 'bulanan' ? $bulan : 0, $tahun, $jenis === 'triwulan' ? $triwulan : 0);
        }
        $recap = $this->Skp_Mod->recap_data($jenis, $bulan, $tahun, $triwulan);
        $reports = $this->Skp_Mod->get_reports(20);
        $this->render('skp/index', [
            'judul' => 'SKP Fungsional | ',
            'bulan' => $bulan,
            'tahun' => $tahun,
            'old' => $old,
            'draft' => $draft,
            'recap' => $recap,
            'reports' => $reports,
            'errors' => $errors,
            'tahun_options' => range(min(2023, $tahun), max(2032, $tahun)),
            'formats' => $this->Skp_Mod->get_formats(10),
            'active_format' => $this->Skp_Mod->get_active_format(),
            'format_msg' => $this->session->flashdata('skp_format_msg'),
            'format_err' => $this->session->flashdata('skp_format_err'),
        ]);
    }

    private function draft_form_data($row)
    {
        $jenis = in_array(($row['jenis'] ?? 'bulanan'), ['bulanan', 'triwulan', 'tahunan'], true) ? $row['jenis'] : 'bulanan';
        $it = json_decode((string) ($row['layanan_it_json'] ?? ''), true);
        $ang = json_decode((string) ($row['anggaran_json'] ?? ''), true);
        $extractFotos = function ($r) {
            $fotos = [];
            if (!is_array($r)) {
                return $fotos;
            }
            if (!empty($r['fotos']) && is_array($r['fotos'])) {
                foreach ($r['fotos'] as $f) {
                    if (is_string($f) && trim($f) !== '') {
                        $fotos[] = basename(trim($f));
                    }
                }
            }
            if (!empty($r['foto'])) {
                $raw = $r['foto'];
                if (is_string($raw)) {
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        foreach ($decoded as $f) {
                            if (is_string($f) && trim($f) !== '') {
                                $fotos[] = basename(trim($f));
                            }
                        }
                    } elseif (trim($raw) !== '') {
                        $fotos[] = basename(trim($raw));
                    }
                }
            }
            return array_values(array_unique($fotos));
        };
        $clean = function ($rows) use ($extractFotos) {
            $out = [];
            if (is_array($rows)) {
                foreach ($rows as $r) {
                    if (!is_array($r)) {
                        continue;
                    }
                    $out[] = [
                        'judul' => (string) ($r['judul'] ?? ''),
                        'isi' => (string) ($r['isi'] ?? ($r['uraian'] ?? '')),
                        'fotos' => $extractFotos($r),
                    ];
                }
            }
            if (!$out) {
                $out[] = ['judul' => '', 'isi' => '', 'fotos' => []];
            }
            return $out;
        };
        $pBulan = (int) ($row['periode_bulan'] ?? 0);
        $pTri = (int) ($row['periode_triwulan'] ?? 0);
        return [
            'jenis' => $jenis,
            'bulan' => $pBulan > 0 ? $pBulan : (int) date('n'),
            'triwulan' => $pTri > 0 ? $pTri : (int) ceil(date('n') / 3),
            'tahun' => (int) $row['periode_tahun'],
            'tanggal_laporan' => (string) $row['tanggal_laporan'],
            'include_recap' => (int) $row['include_recap'],
            'layanan_it' => $clean($it),
            'anggaran' => $clean($ang),
            'upload_target' => (string) $row['upload_target'],
            'upload_nama' => (string) $row['upload_nama'],
            'upload_file' => (string) $row['upload_file'],
            'upload_files' => $this->upload_files_from_row($row),
        ];
    }

    /** Daftar file foto pada satu entri (fotos array atau foto tunggal lama). */
    private function entry_photos($entry)
    {
        $out = [];
        if (!is_array($entry)) {
            return $out;
        }
        if (!empty($entry['fotos']) && is_array($entry['fotos'])) {
            foreach ($entry['fotos'] as $f) {
                if (is_string($f) && trim($f) !== '') {
                    $out[] = basename(trim($f));
                }
            }
        }
        if (!empty($entry['foto'])) {
            $raw = $entry['foto'];
            if (is_string($raw)) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    foreach ($decoded as $f) {
                        if (is_string($f) && trim($f) !== '') {
                            $out[] = basename(trim($f));
                        }
                    }
                } elseif (trim($raw) !== '') {
                    $out[] = basename(trim($raw));
                }
            }
        }
        return array_values(array_unique($out));
    }

    /** Parse nilai token foto (JSON array / string tunggal / array PHP) menjadi daftar token. */
    private function parse_foto_tokens($raw)
    {
        $src = [];
        if (is_array($raw)) {
            $src = $raw;
        } else {
            $str = trim((string) $raw);
            if ($str === '') {
                return [];
            }
            $decoded = json_decode($str, true);
            if (is_array($decoded)) {
                $src = $decoded;
            } else {
                $src = [$str];
            }
        }
        $out = [];
        foreach ($src as $t) {
            if (is_string($t) && trim($t) !== '') {
                $b = basename(trim($t));
                if ($b !== '' && !in_array($b, $out, true)) {
                    $out[] = $b;
                }
            }
        }
        return $out;
    }

    /** Normalisasi daftar file upload untuk satu baris form (mendukung input multiple[]). */
    private function row_uploaded_files($fotoKey, $rowIdx)
    {
        $out = [];
        if ($fotoKey === '' || empty($_FILES[$fotoKey]) || !isset($_FILES[$fotoKey]['name'][$rowIdx])) {
            return $out;
        }
        $names = $_FILES[$fotoKey]['name'][$rowIdx];
        if (!is_array($names)) {
            $names = [$names];
            $tmps = [$_FILES[$fotoKey]['tmp_name'][$rowIdx] ?? ''];
            $errs = [$_FILES[$fotoKey]['error'][$rowIdx] ?? UPLOAD_ERR_NO_FILE];
            $sizes = [$_FILES[$fotoKey]['size'][$rowIdx] ?? 0];
        } else {
            $tmps = $_FILES[$fotoKey]['tmp_name'][$rowIdx] ?? [];
            $errs = $_FILES[$fotoKey]['error'][$rowIdx] ?? [];
            $sizes = $_FILES[$fotoKey]['size'][$rowIdx] ?? [];
        }
        foreach ($names as $i => $nm) {
            $nm = (string) $nm;
            if ($nm === '') {
                continue;
            }
            $out[] = [
                'name' => $nm,
                'tmp_name' => (string) ($tmps[$i] ?? ''),
                'error' => (int) ($errs[$i] ?? UPLOAD_ERR_NO_FILE),
                'size' => (int) ($sizes[$i] ?? 0),
            ];
        }
        return $out;
    }

    /** Daftar token laporan sumber ({file, name}) milik baris draft/laporan. */
    private function upload_files_from_row($row)
    {
        $out = [];
        if (!$row) {
            return $out;
        }
        $decoded = json_decode((string) ($row['upload_files_json'] ?? ''), true);
        if (is_array($decoded)) {
            foreach ($decoded as $uf) {
                if (is_array($uf) && !empty($uf['file'])) {
                    $file = basename((string) $uf['file']);
                    $out[] = [
                        'file' => $file,
                        'name' => (string) (isset($uf['name']) && $uf['name'] !== '' ? $uf['name'] : $file),
                    ];
                }
            }
        }
        if (!$out && !empty($row['upload_file'])) {
            $file = basename((string) $row['upload_file']);
            $out[] = [
                'file' => $file,
                'name' => (string) (!empty($row['upload_nama']) ? $row['upload_nama'] : $file),
            ];
        }
        return $out;
    }

    private function periodCode($jenis, $bulan, $tahun, $triwulan)
    {
        if ($jenis === 'triwulan') {
            return sprintf('%04dT%d', (int) $tahun, max(1, min(4, (int) $triwulan)));
        }
        if ($jenis === 'tahunan') {
            return sprintf('%04dTH', (int) $tahun);
        }
        return sprintf('%04d%02d', (int) $tahun, max(1, min(12, (int) $bulan)));
    }

    private function parse_period($src, array &$errors = [], $strict = false)
    {
        $src = is_array($src) ? $src : [];
        $jenis = isset($src['jenis']) ? (string) $src['jenis'] : 'bulanan';
        if (!in_array($jenis, ['bulanan', 'triwulan', 'tahunan'], true)) {
            if ($strict) {
                $errors[] = 'Jenis laporan tidak dikenal.';
            }
            $jenis = 'bulanan';
        }
        $tahun = (int) ($src['tahun'] ?? date('Y'));
        if ($tahun < 2000 || $tahun > 2100) {
            if ($strict) {
                $errors[] = 'Tahun laporan tidak valid.';
            }
            $tahun = (int) date('Y');
        }
        $bulan = (int) ($src['bulan'] ?? date('n'));
        if ($bulan < 1 || $bulan > 12) {
            if ($strict && $jenis === 'bulanan') {
                $errors[] = 'Bulan laporan tidak valid.';
            }
            $bulan = (int) date('n');
        }
        $triwulan = (int) ($src['triwulan'] ?? (int) ceil(date('n') / 3));
        if ($triwulan < 1 || $triwulan > 4) {
            if ($strict && $jenis === 'triwulan') {
                $errors[] = 'Triwulan laporan tidak valid.';
            }
            $triwulan = (int) ceil(date('n') / 3);
        }
        $pBulan = $jenis === 'bulanan' ? $bulan : 0;
        $pTri = $jenis === 'triwulan' ? $triwulan : 0;
        return [
            'jenis' => $jenis,
            'bulan' => $bulan,
            'triwulan' => $triwulan,
            'tahun' => $tahun,
            'p_bulan' => $pBulan,
            'p_triwulan' => $pTri,
            'code' => $this->periodCode($jenis, $bulan, $tahun, $triwulan),
            'label' => Skp_Mod::periode_label($jenis, $bulan, $tahun, $triwulan),
        ];
    }

    public function recap_json()
    {
        $errors = [];
        $p = $this->parse_period($this->input->get(), $errors, true);
        if ($errors) {
            return $this->json('error', implode(' ', $errors), ['success' => false]);
        }
        $recap = $this->Skp_Mod->recap_data($p['jenis'], $p['bulan'], $p['tahun'], $p['triwulan']);
        return $this->json('success', '', ['success' => true, 'data' => $recap]);
    }

    // ==================== DRAFT SEMENTARA (AUTOSAVE) ====================

    private function draft_dir()
    {
        $dir = FCPATH . 'uploads/skp/draft';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        return $dir;
    }

    private function valid_draft_photo_token($name, $code)
    {
        $prefix = preg_quote($code, '/');
        return (bool) preg_match('/^draft-' . $prefix . '-[a-z0-9]{8}\.(jpg|png)$/', (string) $name);
    }

    private function valid_draft_source_token($name, $code)
    {
        $prefix = preg_quote($code, '/');
        return (bool) preg_match('/^src-' . $prefix . '-[a-z0-9]{8}\.(pdf|docx|txt)$/', (string) $name);
    }

    private function normalize_draft_rows($rows, $code)
    {
        $out = [];
        if (!is_array($rows)) {
            return $out;
        }
        $dir = $this->draft_dir();
        foreach ($rows as $r) {
            if (!is_array($r)) {
                continue;
            }
            $judul = $this->clean_text((string) ($r['judul'] ?? ''), 160);
            $isi = $this->clean_text((string) ($r['isi'] ?? ($r['uraian'] ?? '')), 12000);
            $candidate = [];
            if (!empty($r['fotos']) && is_array($r['fotos'])) {
                $candidate = array_merge($candidate, $r['fotos']);
            }
            if (!empty($r['foto'])) {
                $candidate = array_merge($candidate, $this->parse_foto_tokens($r['foto']));
            }
            $fotos = [];
            foreach ($candidate as $f) {
                $f = basename(trim((string) $f));
                if ($f === '' || in_array($f, $fotos, true)) {
                    continue;
                }
                if (!$this->valid_draft_photo_token($f, $code) || !is_file($dir . '/' . $f)) {
                    continue;
                }
                $fotos[] = $f;
                if (count($fotos) >= 8) {
                    break;
                }
            }
            if ($judul === '' && $isi === '' && !$fotos) {
                continue;
            }
            $out[] = ['judul' => $judul, 'isi' => $isi, 'fotos' => $fotos];
            if (count($out) >= 100) {
                break;
            }
        }
        return $out;
    }

    private function draft_tokens_from_entries($entries)
    {
        $out = [];
        if (is_array($entries)) {
            foreach ($entries as $e) {
                foreach ($this->entry_photos($e) as $f) {
                    $out[] = $f;
                }
            }
        }
        return array_values(array_unique($out));
    }

    private function draft_tokens_from_row($row)
    {
        if (!$row) {
            return [];
        }
        $it = json_decode((string) ($row['layanan_it_json'] ?? ''), true);
        $ang = json_decode((string) ($row['anggaran_json'] ?? ''), true);
        $out = array_merge($this->draft_tokens_from_entries($it), $this->draft_tokens_from_entries($ang));
        foreach ($this->upload_files_from_row($row) as $uf) {
            if (!empty($uf['file'])) {
                $out[] = basename((string) $uf['file']);
            }
        }
        if (!empty($row['upload_file'])) {
            $out[] = basename((string) $row['upload_file']);
        }
        return array_values(array_unique($out));
    }

    private function cleanup_draft_files(array $names)
    {
        $dir = $this->draft_dir();
        foreach ($names as $name) {
            $name = basename((string) $name);
            if ($name === '' || $name === '.' || $name === '..') {
                continue;
            }
            $file = $dir . '/' . $name;
            if (is_file($file)) {
                @unlink($file);
            }
        }
    }

    private function cleanup_draft_period($code)
    {
        $dir = $this->draft_dir();
        foreach ((array) glob($dir . '/draft-' . $code . '-*') as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
        foreach ((array) glob($dir . '/src-' . $code . '-*') as $f) {
            if (is_file($f)) {
                @unlink($f);
            }
        }
    }

    public function draft_json()
    {
        $p = $this->parse_period($this->input->get());
        $userId = (int) $this->session->userdata('id');
        $draft = $this->Skp_Mod->get_draft($userId, $p['jenis'], $p['p_bulan'], $p['tahun'], $p['p_triwulan']);
        if (!$draft) {
            return $this->json('success', '', ['success' => true, 'draft' => null]);
        }
        $data = $this->draft_form_data($draft);
        $data['updated_at'] = $draft['updated_at'];
        return $this->json('success', '', ['success' => true, 'draft' => $data]);
    }

    public function save_draft()
    {
        $raw = $this->input->raw_input_stream;
        $in = json_decode((string) $raw, true);
        if (!is_array($in)) {
            $in = $this->input->post();
        }
        if (!is_array($in)) {
            return $this->json('error', 'Data draft tidak valid.', ['success' => false]);
        }
        $errors = [];
        $p = $this->parse_period($in, $errors, true);
        if ($errors) {
            return $this->json('error', implode(' ', $errors), ['success' => false]);
        }
        $tanggal = trim((string) ($in['tanggal_laporan'] ?? ''));
        $ts = $tanggal !== '' ? strtotime($tanggal) : false;
        $tanggal = $ts ? date('Y-m-d', $ts) : date('Y-m-d');
        $includeRecap = !empty($in['include_recap']) ? 1 : 0;
        $uploadTarget = (string) ($in['upload_target'] ?? 'otomatis');
        if (!in_array($uploadTarget, ['otomatis', 'layanan_it', 'pengelolaan_anggaran'], true)) {
            $uploadTarget = 'otomatis';
        }
        $userId = (int) $this->session->userdata('id');
        $existing = $this->Skp_Mod->get_draft($userId, $p['jenis'], $p['p_bulan'], $p['tahun'], $p['p_triwulan']);
        $dir = $this->draft_dir();

        $layananIt = $this->normalize_draft_rows($in['layanan_it'] ?? [], $p['code']);
        $anggaran = $this->normalize_draft_rows($in['anggaran'] ?? [], $p['code']);
        if ($p['jenis'] !== 'bulanan') {
            $layananIt = [];
            $anggaran = [];
        }

        // Daftar laporan sumber (multi-file) — fallback ke format lama satu file.
        $incoming = isset($in['upload_files']) && is_array($in['upload_files']) ? $in['upload_files'] : [];
        if (!$incoming && !empty($in['upload_file'])) {
            $incoming = [['file' => $in['upload_file'], 'name' => ($in['upload_nama'] ?? '')]];
        }
        $oldTextByFile = [];
        if ($existing) {
            $oldDecoded = json_decode((string) ($existing['upload_files_json'] ?? ''), true);
            if (is_array($oldDecoded)) {
                foreach ($oldDecoded as $ou) {
                    if (is_array($ou) && !empty($ou['file'])) {
                        $oldTextByFile[basename((string) $ou['file'])] = (string) ($ou['text'] ?? '');
                    }
                }
            }
            if (!empty($existing['upload_file']) && !isset($oldTextByFile[basename((string) $existing['upload_file'])])) {
                $oldTextByFile[basename((string) $existing['upload_file'])] = (string) ($existing['upload_text'] ?? '');
            }
        }
        $uploadFiles = [];
        $seenUploads = [];
        foreach ($incoming as $item) {
            if (!is_array($item)) {
                continue;
            }
            $file = basename(trim((string) ($item['file'] ?? '')));
            $name = $this->clean_text((string) ($item['name'] ?? $file), 200);
            if ($file === '' || isset($seenUploads[$file])) {
                continue;
            }
            if (!$this->valid_draft_source_token($file, $p['code']) || !is_file($dir . '/' . $file)) {
                continue;
            }
            $text = isset($oldTextByFile[$file]) && $oldTextByFile[$file] !== '' ? $oldTextByFile[$file] : '';
            if ($text === '') {
                $ext = $this->extract_document($dir . '/' . $file);
                if (empty($ext['ok'])) {
                    continue;
                }
                $text = (string) $ext['text'];
            }
            if ($name === '') {
                $name = $file;
            }
            $seenUploads[$file] = true;
            $uploadFiles[] = ['file' => $file, 'name' => $name, 'text' => $text];
            if (count($uploadFiles) >= 25) {
                break;
            }
        }
        $uploadFile = $uploadFiles ? $uploadFiles[0]['file'] : '';
        $uploadNama = $uploadFiles ? $this->clean_text(implode(', ', array_map(function ($u) { return $u['name']; }, $uploadFiles)), 250) : '';
        $uploadText = $uploadFiles ? $uploadFiles[0]['text'] : '';

        $oldTokens = $this->draft_tokens_from_row($existing);
        $newTokens = array_merge(
            $this->draft_tokens_from_entries($layananIt),
            $this->draft_tokens_from_entries($anggaran),
            array_map(function ($u) { return $u['file']; }, $uploadFiles)
        );
        $removed = array_diff(array_unique($oldTokens), array_unique($newTokens));
        $this->cleanup_draft_files($removed);

        $this->Skp_Mod->save_draft($userId, $p['jenis'], $p['p_bulan'], $p['tahun'], $p['p_triwulan'], [
            'tanggal_laporan' => $tanggal,
            'include_recap' => $includeRecap,
            'upload_target' => $uploadTarget,
            'layanan_it_json' => json_encode($layananIt, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'anggaran_json' => json_encode($anggaran, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'upload_nama' => $uploadNama,
            'upload_file' => $uploadFile,
            'upload_text' => $uploadText,
            'upload_files_json' => json_encode($uploadFiles, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
        ]);
        $uploadListOut = array_map(function ($u) {
            return ['file' => $u['file'], 'name' => $u['name']];
        }, $uploadFiles);
        return $this->json('success', 'Draft tersimpan.', [
            'success' => true,
            'saved_at' => date('H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'upload_nama' => $uploadNama,
            'upload_file' => $uploadFile,
            'upload_files' => $uploadListOut,
        ]);
    }



    public function delete_draft()
    {
        $raw = $this->input->raw_input_stream;
        $in = json_decode((string) $raw, true);
        if (!is_array($in)) {
            $in = $this->input->post();
        }
        $errors = [];
        $p = $this->parse_period($in, $errors, false);
        $userId = (int) $this->session->userdata('id');
        $existing = $this->Skp_Mod->get_draft($userId, $p['jenis'], $p['p_bulan'], $p['tahun'], $p['p_triwulan']);
        $tokens = $this->draft_tokens_from_row($existing);
        $this->Skp_Mod->delete_draft($userId, $p['jenis'], $p['p_bulan'], $p['tahun'], $p['p_triwulan']);
        $this->cleanup_draft_files($tokens);
        return $this->json('success', 'Draft dihapus.', ['success' => true]);
    }

    public function upload_draft_foto()
    {
        $errors = [];
        $p = $this->parse_period($this->input->post(), $errors, true);
        if ($errors) {
            return $this->json('error', implode(' ', $errors), ['success' => false]);
        }
        if (empty($_FILES['foto']) || !isset($_FILES['foto']['tmp_name']) || (int) $_FILES['foto']['error'] === UPLOAD_ERR_NO_FILE) {
            return $this->json('error', 'Pilih foto terlebih dahulu.', ['success' => false]);
        }
        $f = $_FILES['foto'];
        if ((int) $f['error'] !== UPLOAD_ERR_OK) {
            return $this->json('error', 'Upload foto gagal (kode ' . (int) $f['error'] . ').', ['success' => false]);
        }
        $orig = (string) $f['name'];
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
            return $this->json('error', 'Foto harus berformat JPG atau PNG.', ['success' => false]);
        }
        if ((int) $f['size'] > 5 * 1024 * 1024) {
            return $this->json('error', 'Ukuran foto maksimal 5 MB.', ['success' => false]);
        }
        $info = @getimagesize($f['tmp_name']);
        if (!$info || !in_array((int) $info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            return $this->json('error', 'Berkas foto bukan gambar JPG/PNG yang valid.', ['success' => false]);
        }
        $dir = $this->draft_dir();
        $name = 'draft-' . $p['code'] . '-' . bin2hex(random_bytes(4)) . '.' . ($ext === 'png' ? 'png' : 'jpg');
        if (!@move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
            return $this->json('error', 'Gagal menyimpan foto sementara.', ['success' => false]);
        }
        return $this->json('success', '', [
            'success' => true,
            'file' => $name,
            'url' => site_url('skp/draft_foto/' . rawurlencode($name)),
        ]);
    }

    public function upload_draft_source()
    {
        $errors = [];
        $p = $this->parse_period($this->input->post(), $errors, true);
        if ($errors) {
            return $this->json('error', implode(' ', $errors), ['success' => false]);
        }
        $list = [];
        foreach (['laporan_files', 'laporan_file'] as $field) {
            if (empty($_FILES[$field]) || !isset($_FILES[$field]['name'])) {
                continue;
            }
            $names = $_FILES[$field]['name'];
            if (!is_array($names)) {
                $names = [$names];
            }
            foreach ($names as $i => $nm) {
                $list[] = [
                    'name' => (string) $nm,
                    'tmp_name' => is_array($_FILES[$field]['tmp_name']) ? (string) ($_FILES[$field]['tmp_name'][$i] ?? '') : (string) $_FILES[$field]['tmp_name'],
                    'error' => is_array($_FILES[$field]['error']) ? (int) ($_FILES[$field]['error'][$i] ?? UPLOAD_ERR_NO_FILE) : (int) $_FILES[$field]['error'],
                    'size' => is_array($_FILES[$field]['size']) ? (int) ($_FILES[$field]['size'][$i] ?? 0) : (int) $_FILES[$field]['size'],
                ];
            }
            break;
        }
        $list = array_values(array_filter($list, function ($f) {
            return $f['name'] !== '' && (int) $f['error'] !== UPLOAD_ERR_NO_FILE;
        }));
        if (!$list) {
            return $this->json('error', 'Pilih berkas laporan terlebih dahulu.', ['success' => false]);
        }
        if (count($list) > 20) {
            $list = array_slice($list, 0, 20);
            $errors[] = 'Maksimal 20 berkas per unggahan; sisanya diabaikan.';
        }
        $dir = $this->draft_dir();
        $out = [];
        foreach ($list as $f) {
            $orig = $this->clean_text((string) $f['name'], 200);
            $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
            if ((int) $f['error'] !== UPLOAD_ERR_OK) {
                $errors[] = $orig . ': upload gagal (kode ' . (int) $f['error'] . ').';
                continue;
            }
            if (!in_array($ext, ['pdf', 'docx', 'txt'], true)) {
                $errors[] = $orig . ': format harus PDF, DOCX, atau TXT.';
                continue;
            }
            if ((int) $f['size'] > 10 * 1024 * 1024) {
                $errors[] = $orig . ': ukuran maksimal 10 MB.';
                continue;
            }
            $name = 'src-' . $p['code'] . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
            if (!@move_uploaded_file((string) $f['tmp_name'], $dir . '/' . $name)) {
                $errors[] = $orig . ': gagal menyimpan laporan sementara.';
                continue;
            }
            $extracted = $this->extract_document($dir . '/' . $name);
            if (empty($extracted['ok'])) {
                @unlink($dir . '/' . $name);
                $errors[] = $orig . ': gagal dibaca (' . (isset($extracted['error']) ? $extracted['error'] : 'tidak diketahui') . ').';
                continue;
            }
            $out[] = [
                'file' => $name,
                'upload_name' => $orig,
                'chars' => strlen((string) $extracted['text']),
            ];
        }
        if (!$out) {
            return $this->json('error', $errors ? implode(' ', $errors) : 'Gagal mengunggah laporan.', [
                'success' => false,
                'errors' => $errors,
            ]);
        }
        return $this->json('success', '', [
            'success' => true,
            'files' => $out,
            'errors' => $errors,
            'file' => $out[0]['file'],
            'upload_name' => $out[0]['upload_name'],
            'chars' => $out[0]['chars'],
        ]);
    }

    public function draft_foto($name = '')
    {
        $name = (string) $name;
        if (!preg_match('/^draft-[A-Za-z0-9]{4,8}-[a-z0-9]{8}\.(jpg|png)$/', $name)) {
            show_404();
        }
        $file = $this->draft_dir() . '/' . $name;
        if (!is_file($file)) {
            show_404();
        }
        $info = @getimagesize($file);
        $mime = ($info && !empty($info['mime'])) ? $info['mime'] : 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: private, max-age=300');
        readfile($file);
        exit;
    }

    // ==================== GENERATE LAPORAN ====================

    public function generate()
    {
        if ($this->input->method() !== 'post') {
            redirect('skp');
        }
        $userId = (int) $this->session->userdata('id');
        $errors = [];
        $p = $this->parse_period($this->input->post(), $errors, true);
        $jenis = $p['jenis'];
        $bulan = $p['bulan'];
        $triwulan = $p['triwulan'];
        $tahun = $p['tahun'];
        $pBulan = $p['p_bulan'];
        $pTri = $p['p_triwulan'];
        $code = $p['code'];
        $periodeLabel = $p['label'];
        $isBulanan = ($jenis === 'bulanan');

        $tanggalRaw = trim((string) $this->input->post('tanggal_laporan'));
        if ($tanggalRaw === '' && !$isBulanan) {
            $tanggalRaw = date('Y-m-d');
        }
        $tglTs = $tanggalRaw !== '' ? strtotime($tanggalRaw) : false;
        if (!$tglTs) {
            $errors[] = 'Tanggal laporan wajib diisi dengan format tanggal yang valid.';
            $tanggalRaw = date('Y-m-d');
        }
        $tanggalDb = date('Y-m-d', $tglTs ?: time());

        $includeRecap = $isBulanan ? ($this->input->post('include_recap') ? 1 : 0) : 1;
        $uploadTarget = (string) $this->input->post('upload_target');
        if (!in_array($uploadTarget, ['otomatis', 'layanan_it', 'pengelolaan_anggaran'], true)) {
            $uploadTarget = 'otomatis';
        }
        if (!$isBulanan) {
            $uploadTarget = 'otomatis';
        }

        $draftRow = $this->Skp_Mod->get_draft($userId, $jenis, $pBulan, $tahun, $pTri);
        $draftDir = $this->draft_dir();

        // ---- Laporan sumber (multi-file): token draft + unggahan form baru ----
        $uploadFiles = [];
        $seenUpload = [];
        $draftText = [];
        if ($draftRow) {
            $decoded = json_decode((string) ($draftRow['upload_files_json'] ?? ''), true);
            if (is_array($decoded)) {
                foreach ($decoded as $du) {
                    if (is_array($du) && !empty($du['file'])) {
                        $draftText[basename((string) $du['file'])] = (string) ($du['text'] ?? '');
                    }
                }
            }
            $legacyDraftToken = basename((string) ($draftRow['upload_file'] ?? ''));
            if ($legacyDraftToken !== '' && !isset($draftText[$legacyDraftToken])) {
                $draftText[$legacyDraftToken] = (string) ($draftRow['upload_text'] ?? '');
            }
        }
        $postedUploads = json_decode((string) $this->input->post('draft_upload_files'), true);
        if (!is_array($postedUploads)) {
            $postedUploads = [];
        }
        if (!$postedUploads) {
            $legacyFile = basename(trim((string) $this->input->post('draft_upload_file')));
            if ($legacyFile !== '') {
                $postedUploads[] = ['file' => $legacyFile, 'name' => (string) $this->input->post('draft_upload_nama')];
            }
        }
        foreach ($postedUploads as $item) {
            if (!is_array($item)) {
                continue;
            }
            $token = basename(trim((string) ($item['file'] ?? '')));
            if ($token === '' || isset($seenUpload[$token])) {
                continue;
            }
            if (!$this->valid_draft_source_token($token, $code)) {
                continue;
            }
            $path = $draftDir . '/' . $token;
            if (!is_file($path)) {
                continue;
            }
            $text = isset($draftText[$token]) ? trim($draftText[$token]) : '';
            if ($text === '') {
                $ext = $this->extract_document($path);
                if (empty($ext['ok'])) {
                    $errors[] = 'Gagal membaca laporan draft: ' . (isset($ext['error']) ? $ext['error'] : 'tidak diketahui');
                    continue;
                }
                $text = trim((string) $ext['text']);
            }
            if ($text === '') {
                continue;
            }
            $name = $this->clean_text((string) ($item['name'] ?? ''), 200);
            if ($name === '') {
                $name = $token;
            }
            $seenUpload[$token] = true;
            $uploadFiles[] = ['file' => $token, 'name' => $name, 'text' => $text];
            if (count($uploadFiles) >= 25) {
                break;
            }
        }

        // Unggahan baru langsung dari form (tanpa JS / fallback): laporan_file / laporan_files[].
        $freshList = [];
        foreach (['laporan_files', 'laporan_file'] as $field) {
            if (empty($_FILES[$field]) || !isset($_FILES[$field]['name'])) {
                continue;
            }
            $names = $_FILES[$field]['name'];
            if (!is_array($names)) {
                $names = [$names];
            }
            foreach ($names as $i => $nm) {
                $err = is_array($_FILES[$field]['error']) ? (int) ($_FILES[$field]['error'][$i] ?? UPLOAD_ERR_NO_FILE) : (int) $_FILES[$field]['error'];
                $nmStr = (string) $nm;
                if ($nmStr === '' || $err === UPLOAD_ERR_NO_FILE) {
                    continue;
                }
                $freshList[] = [
                    'name' => $nmStr,
                    'tmp_name' => is_array($_FILES[$field]['tmp_name']) ? (string) ($_FILES[$field]['tmp_name'][$i] ?? '') : (string) $_FILES[$field]['tmp_name'],
                    'error' => $err,
                    'size' => is_array($_FILES[$field]['size']) ? (int) ($_FILES[$field]['size'][$i] ?? 0) : (int) $_FILES[$field]['size'],
                ];
            }
        }
        if ($freshList) {
            $tmpDir = FCPATH . 'uploads/skp';
            if (!is_dir($tmpDir)) {
                @mkdir($tmpDir, 0775, true);
            }
            foreach ($freshList as $f) {
                if (count($uploadFiles) >= 25) {
                    break;
                }
                $orig = $this->clean_text((string) $f['name'], 200);
                $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
                if ((int) $f['error'] !== UPLOAD_ERR_OK) {
                    $errors[] = 'Upload laporan ' . $orig . ' gagal (kode ' . (int) $f['error'] . ').';
                    continue;
                }
                if (!in_array($ext, ['pdf', 'docx', 'txt'], true)) {
                    $errors[] = 'Format laporan ' . $orig . ' harus PDF, DOCX, atau TXT.';
                    continue;
                }
                if ((int) $f['size'] > 10 * 1024 * 1024) {
                    $errors[] = 'Ukuran laporan ' . $orig . ' maksimal 10 MB.';
                    continue;
                }
                if (!is_uploaded_file((string) $f['tmp_name'])) {
                    $errors[] = 'Berkas laporan ' . $orig . ' tidak valid.';
                    continue;
                }
                $tmpUpload = $tmpDir . '/tmp_' . bin2hex(random_bytes(8)) . '.' . $ext;
                if (!@move_uploaded_file((string) $f['tmp_name'], $tmpUpload)) {
                    $errors[] = 'Gagal menyimpan berkas laporan sementara.';
                    continue;
                }
                $extracted = $this->extract_document($tmpUpload);
                @unlink($tmpUpload);
                if (empty($extracted['ok'])) {
                    $errors[] = 'Gagal membaca laporan ' . $orig . ': ' . (isset($extracted['error']) ? $extracted['error'] : 'tidak diketahui');
                    continue;
                }
                $text = trim((string) $extracted['text']);
                if ($text === '') {
                    continue;
                }
                $uploadFiles[] = ['file' => '', 'name' => $orig, 'text' => $text];
            }
        }
        $uploadName = $this->clean_text(implode(', ', array_map(function ($u) {
            return $u['name'];
        }, $uploadFiles)), 250);

        // ---- Kumpulkan data kegiatan ----
        $layananEntries = [];
        $anggaranEntries = [];
        $extraIt = [];
        $extraAng = [];
        if ($isBulanan) {
            $layananEntries = $this->collect_entries('layanan_it', 'Layanan IT', $errors, 'foto_layanan_it', 'draft_foto_layanan_it', $code);
            $anggaranEntries = $this->collect_entries('anggaran', 'Nilai Kelola Anggaran', $errors, 'foto_anggaran', 'draft_foto_anggaran', $code);
            if (!$layananEntries && !$anggaranEntries && !$uploadFiles && !$includeRecap) {
                $errors[] = 'Isi minimal satu kegiatan harian (judul & isi), unggah laporan, atau centang rekap otomatis SIPAGU/AgroTrace.';
            }
            if ($uploadFiles) {
                $upParts = $this->skp_ai->extract_uploads($uploadFiles, $uploadTarget);
                $extraIt = $upParts['layanan_it'];
                $extraAng = $upParts['pengelolaan_anggaran'];
            }
        } else {
            $months = Skp_Mod::months_for_period($jenis, 1, $tahun, $triwulan);
            $monthReports = $this->Skp_Mod->get_monthly_reports_for_period($tahun, $months);
            $normalizeEntries = function ($rows, $fallbackJudul = '') {
                $out = [];
                if (!is_array($rows)) {
                    return $out;
                }
                foreach ($rows as $r) {
                    if (!is_array($r)) {
                        continue;
                    }
                    $judul = trim((string) ($r['judul'] ?? ''));
                    $isi = (string) ($r['isi'] ?? ($r['uraian'] ?? ''));
                    $fotos = [];
                    if (!empty($r['fotos']) && is_array($r['fotos'])) {
                        foreach ($r['fotos'] as $f) {
                            if (is_string($f) && trim($f) !== '') {
                                $fotos[] = basename(trim($f));
                            }
                        }
                    }
                    if (!empty($r['foto'])) {
                        $raw = $r['foto'];
                        if (is_string($raw)) {
                            $dec = json_decode($raw, true);
                            if (is_array($dec)) {
                                foreach ($dec as $f) {
                                    if (is_string($f) && trim($f) !== '') {
                                        $fotos[] = basename(trim($f));
                                    }
                                }
                            } elseif (trim($raw) !== '') {
                                $fotos[] = basename(trim($raw));
                            }
                        }
                    }
                    $fotos = array_values(array_unique($fotos));
                    if ($judul === '' && trim($isi) === '' && !$fotos) {
                        continue;
                    }
                    if ($judul === '') {
                        $judul = $fallbackJudul;
                    }
                    $out[] = ['judul' => $judul, 'isi' => $isi, 'fotos' => $fotos];
                }
                return $out;
            };
            foreach ($monthReports as $mr) {
                $m = (int) $mr['periode_bulan'];
                $ml = Skp_Mod::bulan_nama($m) . ' ' . $tahun;
                $rd = json_decode((string) ($mr['report_data_json'] ?? ''), true);
                $itEntries = null;
                $angEntries = null;
                if (is_array($rd)) {
                    if (isset($rd['layanan_it']['entries']) && is_array($rd['layanan_it']['entries'])) {
                        $itEntries = $normalizeEntries($rd['layanan_it']['entries']);
                    }
                    if (isset($rd['anggaran']['entries']) && is_array($rd['anggaran']['entries'])) {
                        $angEntries = $normalizeEntries($rd['anggaran']['entries']);
                    }
                    if (!empty($rd['layanan_it']['extra']) && is_array($rd['layanan_it']['extra'])) {
                        foreach ($rd['layanan_it']['extra'] as $ex) {
                            $extraIt[] = $ex;
                        }
                    }
                    if (!empty($rd['anggaran']['extra']) && is_array($rd['anggaran']['extra'])) {
                        foreach ($rd['anggaran']['extra'] as $ex) {
                            $extraAng[] = $ex;
                        }
                    }
                }
                if ($itEntries === null) {
                    $raw = json_decode((string) ($mr['layanan_it_json'] ?? ''), true);
                    $itEntries = $normalizeEntries(is_array($raw) ? $raw : []);
                    if (!$itEntries) {
                        $paras = json_decode((string) ($mr['hasil_layanan_it'] ?? ''), true);
                        if (is_array($paras) && $paras) {
                            $itEntries[] = ['judul' => 'Laporan Bulanan ' . $ml, 'isi' => implode("\n\n", array_map(function ($x) { return trim((string) $x); }, $paras)), 'fotos' => []];
                        }
                    }
                }
                if ($angEntries === null) {
                    $raw = json_decode((string) ($mr['anggaran_json'] ?? ''), true);
                    $angEntries = $normalizeEntries(is_array($raw) ? $raw : []);
                    if (!$angEntries) {
                        $paras = json_decode((string) ($mr['hasil_anggaran'] ?? ''), true);
                        if (is_array($paras) && $paras) {
                            $angEntries[] = ['judul' => 'Laporan Bulanan ' . $ml, 'isi' => implode("\n\n", array_map(function ($x) { return trim((string) $x); }, $paras)), 'fotos' => []];
                        }
                    }
                }
                foreach ($itEntries as $e) {
                    $layananEntries[] = $e;
                }
                foreach ($angEntries as $e) {
                    $anggaranEntries[] = $e;
                }
            }
            if ($uploadFiles) {
                $upParts = $this->skp_ai->extract_uploads($uploadFiles, 'otomatis');
                $extraIt = array_merge($extraIt, $upParts['layanan_it']);
                $extraAng = array_merge($extraAng, $upParts['pengelolaan_anggaran']);
            }
            if (!$monthReports && !$uploadFiles) {
                if ($jenis === 'triwulan') {
                    $errors[] = 'Belum ada laporan bulanan untuk Triwulan ' . Skp_Mod::triwulan_romawi($triwulan) . ' Tahun ' . $tahun . ' di sistem dan belum ada laporan sumber yang diunggah. Buat laporan bulanan terkait atau unggah laporan sumber (PDF/DOCX/TXT) terlebih dahulu.';
                } else {
                    $errors[] = 'Belum ada laporan bulanan Tahun ' . $tahun . ' di sistem dan belum ada laporan sumber yang diunggah. Buat laporan bulanan terkait atau unggah laporan sumber (PDF/DOCX/TXT) terlebih dahulu.';
                }
            }
        }

        $realisasi = $this->skp_ai->parse_realisasi($anggaranEntries, $periodeLabel);

        $old = [
            'jenis' => $jenis,
            'bulan' => $bulan,
            'triwulan' => $triwulan,
            'tahun' => $tahun,
            'tanggal_laporan' => $tanggalDb,
            'include_recap' => $includeRecap,
            'layanan_it' => $layananEntries ?: [['judul' => '', 'isi' => '', 'fotos' => []]],
            'anggaran' => $anggaranEntries ?: [['judul' => '', 'isi' => '', 'fotos' => []]],
            'upload_target' => $uploadTarget,
            'upload_nama' => $uploadName,
            'upload_file' => !empty($uploadFiles[0]['file']) ? $uploadFiles[0]['file'] : '',
            'upload_files' => array_values(array_map(function ($u) {
                return ['file' => $u['file'], 'name' => $u['name']];
            }, array_filter($uploadFiles, function ($u) {
                return !empty($u['file']);
            }))),
        ];

        if ($errors) {
            $this->cleanup_saved_photos();
            if ($draftRow) {
                $old = $this->draft_form_data($draftRow);
            }
            return $this->render_form($errors, $old, $draftRow);
        }

        $recap = $this->Skp_Mod->recap_data($jenis, $bulan, $tahun, $triwulan);
        $tanggalIndo = date('d', strtotime($tanggalDb)) . ' ' . Skp_ai::bulan_nama((int) date('n', strtotime($tanggalDb))) . ' ' . date('Y', strtotime($tanggalDb));

        $activeFormat = $this->Skp_Mod->get_active_format();
        $customProfile = null;
        $formatId = 0;
        $formatNama = 'Standar SKP BRMP';
        if ($activeFormat) {
            $prof = json_decode((string) ($activeFormat['profile_json'] ?? ''), true);
            if (is_array($prof) && !empty($prof['sections'])) {
                $customProfile = $prof;
                $formatId = (int) $activeFormat['id'];
                $formatNama = (string) ($activeFormat['nama'] !== '' ? $activeFormat['nama'] : ($prof['nama'] ?? 'Format Kustom'));
            }
        }

        $report = [
            'jenis' => $jenis,
            'jenis_title' => strtoupper(Skp_Mod::jenis_label($jenis)),
            'jenis_label' => Skp_Mod::jenis_label($jenis),
            'periode_label' => $periodeLabel,
            'bulan' => $bulan,
            'bulan_nama' => Skp_ai::bulan_nama($bulan),
            'triwulan' => $jenis === 'triwulan' ? $triwulan : 0,
            'triwulan_romawi' => $jenis === 'triwulan' ? Skp_Mod::triwulan_romawi($triwulan) : '',
            'tahun' => $tahun,
            'tanggal_laporan' => $tanggalDb,
            'tanggal_indo' => $tanggalIndo,
            'layanan_it' => ['entries' => $layananEntries, 'extra' => array_values($extraIt)],
            'anggaran' => ['entries' => $anggaranEntries, 'extra' => array_values($extraAng), 'items' => $realisasi['items']],
            'recap' => ['lines' => $recap['lines'], 'raw' => $recap['raw']],
            'include_recap' => (bool) $includeRecap,
            'format_id' => $formatId,
            'format_nama' => $formatNama,
            'mode' => (($realisasi['mode'] ?? '') === 'ai' || ($customProfile && ($customProfile['mode'] ?? '') === 'ai')) ? 'ai' : 'lokal',
            'realisasi_mode' => $realisasi['mode'] ?? 'lokal',
        ];

        $dir = FCPATH . 'uploads/skp';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $uniq = date('YmdHis') . '-' . bin2hex(random_bytes(3));
        $baseName = 'SKP-Fungsional-' . $jenis . '-' . $code . '-' . $uniq;
        $pdfName = $baseName . '.pdf';
        $pdfPath = $dir . '/' . $pdfName;
        $htmlName = '';
        $docxName = '';
        $htmlPath = '';
        $docxPath = '';
        $html = '';

        if ($customProfile) {
            // Format kustom hasil Upload Format Laporan: render HTML lalu PDF.
            $html = $this->skp_render->render($report, $customProfile);
            $htmlName = $baseName . '.html';
            $htmlPath = $dir . '/' . $htmlName;
            if (@file_put_contents($htmlPath, $html) === false) {
                $errors[] = 'Gagal menyimpan berkas HTML laporan.';
            } else {
                $pdfRes = $this->html_to_pdf($htmlPath, $pdfPath);
                if (empty($pdfRes['ok'])) {
                    $errors[] = 'Gagal membuat PDF laporan: ' . ($pdfRes['error'] ?? 'kesalahan tidak diketahui');
                }
            }
        } else {
            // Format standar: generate DOCX langsung dari template asli (format dipertahankan), lalu PDF via Word.
            $docxName = $baseName . '.docx';
            $docxPath = $dir . '/' . $docxName;
            $mapPhotos = function ($entries) {
                $outEntries = [];
                foreach ($entries as $e) {
                    if (!is_array($e)) {
                        continue;
                    }
                    $photos = [];
                    foreach ($this->entry_photos($e) as $f) {
                        $abs = FCPATH . 'uploads/skp/foto/' . basename($f);
                        if (is_file($abs)) {
                            $photos[] = ['file' => $abs, 'judul' => (string) ($e['judul'] ?? '')];
                        }
                    }
                    $outEntries[] = [
                        'judul' => (string) ($e['judul'] ?? ''),
                        'isi' => (string) ($e['isi'] ?? ''),
                        'fotos' => $photos,
                    ];
                }
                return $outEntries;
            };
            $docxCfg = [
                'jenis' => $jenis,
                'jenis_title' => $report['jenis_title'],
                'jenis_adj' => $jenis === 'bulanan' ? 'bulanan' : ($jenis === 'triwulan' ? 'triwulanan' : 'tahunan'),
                'bulan_nama' => $report['bulan_nama'],
                'tahun' => (string) $tahun,
                'triwulan_romawi' => $report['triwulan_romawi'],
                'periode_label' => $periodeLabel,
                'periode_label_cap' => Skp_Mod::periode_label($jenis, $bulan, $tahun, $triwulan),
                'tanggal_laporan' => $tanggalIndo,
                'layanan_it' => $mapPhotos($layananEntries),
                'extra_it' => array_values($extraIt),
                'recap' => [
                    'include' => (bool) $includeRecap,
                    'lines' => $recap['lines'],
                ],
                'anggaran' => [
                    'items' => $realisasi['items'],
                    'extra' => array_values($extraAng),
                    'entries' => $mapPhotos($anggaranEntries),
                ],
            ];
            $cfgPath = $dir . '/tmp_docxcfg_' . $uniq . '.json';
            file_put_contents($cfgPath, json_encode($docxCfg, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE));
            $template = (string) $this->config->item('skp_template');
            $gen = $this->run_python_script('skp_generate_docx.py', [$template, $cfgPath, $docxPath]);
            @unlink($cfgPath);
            $genJson = json_decode(trim((string) $gen['stdout']), true);
            if ($gen['code'] !== 0 || !is_array($genJson) || empty($genJson['ok']) || !is_file($docxPath)) {
                $msg = is_array($genJson) && !empty($genJson['error']) ? $genJson['error'] : trim($gen['stderr'] ?: $gen['stdout']);
                $errors[] = 'Gagal membuat dokumen DOCX dari template: ' . ($msg !== '' ? $msg : 'kesalahan tidak diketahui');
            } else {
                $pdfRes = $this->docx_to_pdf($docxPath, $pdfPath);
                if (empty($pdfRes['ok'])) {
                    $errors[] = 'Gagal mengonversi DOCX ke PDF (Word): ' . ($pdfRes['error'] ?? 'kesalahan tidak diketahui');
                }
            }
        }
        if ($errors) {
            if ($htmlPath !== '') {
                @unlink($htmlPath);
            }
            if ($docxPath !== '') {
                @unlink($docxPath);
            }
            @unlink($pdfPath);
            $this->cleanup_saved_photos();
            if ($draftRow) {
                $old = $this->draft_form_data($draftRow);
            }
            return $this->render_form($errors, $old, $draftRow);
        }

        // Kolom lama diisi ringkasan paragraf agar kompatibel dengan tampilan/ekspor lama.
        $legacyIt = [];
        foreach ($layananEntries as $e) {
            $j = trim((string) ($e['judul'] ?? ''));
            $i = trim((string) ($e['isi'] ?? ''));
            $legacyIt[] = trim(($j !== '' ? $j . '. ' : '') . $i);
        }
        foreach ($extraIt as $x) {
            $legacyIt[] = trim((string) $x);
        }
        if ($includeRecap) {
            foreach ($recap['lines'] as $line) {
                $legacyIt[] = trim((string) $line);
            }
        }
        $legacyIt = array_values(array_filter($legacyIt));
        $legacyAng = [];
        foreach ($realisasi['items'] as $it) {
            $t = 'Realisasi anggaran kegiatan ' . $it['nama'] . ' mencapai ' . $it['realisasi_terbaru'];
            if (!empty($it['status']) && $it['status'] !== '—') {
                $t .= ' (' . $it['status'] . ')';
            }
            $t .= '.';
            if (!empty($it['uraian'])) {
                $t .= ' ' . $it['uraian'];
            }
            $legacyAng[] = $t;
        }
        foreach ($extraAng as $x) {
            $legacyAng[] = trim((string) $x);
        }
        $legacyAng = array_values(array_filter($legacyAng));

        $reportUploadList = array_map(function ($u) {
            return ['file' => (string) $u['file'], 'name' => (string) $u['name']];
        }, $uploadFiles);
        $reportId = $this->Skp_Mod->create_report([
            'jenis' => $jenis,
            'periode_bulan' => $pBulan,
            'periode_triwulan' => $pTri,
            'periode_tahun' => $tahun,
            'tanggal_laporan' => $tanggalDb,
            'layanan_it_json' => json_encode($layananEntries, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'anggaran_json' => json_encode($anggaranEntries, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'recap_json' => json_encode(['lines' => $recap['lines'], 'raw' => $recap['raw']], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'upload_nama' => $uploadName,
            'upload_files_json' => json_encode($reportUploadList, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'upload_target' => $uploadTarget,
            'include_recap' => $includeRecap,
            'ai_mode' => $report['mode'],
            'ai_error' => (string) ($realisasi['error'] ?? ''),
            'hasil_layanan_it' => json_encode($legacyIt, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'hasil_anggaran' => json_encode($legacyAng, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'file_name' => $pdfName,
            'docx_file' => $docxName,
            'html_file' => $htmlName,
            'report_data_json' => json_encode($report, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'format_id' => $formatId,
            'format_nama' => $formatNama,
            'created_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $draftTokens = $this->draft_tokens_from_row($draftRow);
        $this->Skp_Mod->delete_draft($userId, $jenis, $pBulan, $tahun, $pTri);
        $this->cleanup_draft_files($draftTokens);
        redirect('skp/hasil/' . $reportId);
    }

    private function docx_to_pdf($docxPath, $pdfPath)
    {
        $script = APPPATH . 'scripts/skp_docx_to_pdf.ps1';
        if (!is_file($script)) {
            return ['ok' => false, 'error' => 'Skrip konversi Word tidak ditemukan.'];
        }
        $cmd = 'powershell -NoProfile -ExecutionPolicy Bypass -File ' . escapeshellarg($script)
            . ' -DocxPath ' . escapeshellarg($docxPath)
            . ' -PdfPath ' . escapeshellarg($pdfPath);
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = @proc_open($cmd, $descriptors, $pipes);
        if (!is_resource($proc)) {
            return ['ok' => false, 'error' => 'Tidak dapat menjalankan Microsoft Word untuk konversi PDF.'];
        }
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($proc);
        if (!is_file($pdfPath) || filesize($pdfPath) < 100) {
            $msg = trim($stderr ?: $stdout);
            return ['ok' => false, 'error' => ($msg !== '' ? $msg : 'Word/PowerShell keluar dengan kode ' . $exit)];
        }
        return ['ok' => true, 'error' => ''];
    }

    private function html_to_pdf($htmlPath, $pdfPath)
    {
        $chrome = (string) $this->config->item('skp_chrome');
        if ($chrome === '' || !is_file($chrome)) {
            foreach ([
                'C:/Program Files/Google/Chrome/Application/chrome.exe',
                'C:/Program Files (x86)/Google/Chrome/Application/chrome.exe',
                'C:/Program Files (x86)/Microsoft/Edge/Application/msedge.exe',
                'C:/Program Files/Microsoft/Edge/Application/msedge.exe',
            ] as $cand) {
                if (is_file($cand)) {
                    $chrome = $cand;
                    break;
                }
            }
        }
        if ($chrome === '' || !is_file($chrome)) {
            return ['ok' => false, 'error' => 'Browser Chrome/Edge untuk konversi PDF tidak ditemukan.'];
        }
        $profileDir = rtrim(sys_get_temp_dir(), '/\\') . '/skp_chrome_' . bin2hex(random_bytes(5));
        @mkdir($profileDir, 0775, true);
        $fileUrl = 'file:///' . str_replace('\\', '/', $htmlPath);
        $cmd = escapeshellarg($chrome)
            . ' --headless=new --disable-gpu --no-sandbox --no-first-run --disable-extensions --no-pdf-header-footer'
            . ' --run-all-compositor-stages-before-draw --virtual-time-budget=8000'
            . ' --user-data-dir=' . escapeshellarg($profileDir)
            . ' --print-to-pdf=' . escapeshellarg($pdfPath)
            . ' ' . escapeshellarg($fileUrl);
        $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
        $proc = @proc_open($cmd, $descriptors, $pipes);
        if (!is_resource($proc)) {
            $this->remove_dir($profileDir);
            return ['ok' => false, 'error' => 'Tidak dapat menjalankan browser untuk konversi PDF.'];
        }
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $exit = proc_close($proc);
        $this->remove_dir($profileDir);
        if (!is_file($pdfPath) || filesize($pdfPath) < 100) {
            $msg = trim($stderr ?: $stdout);
            return ['ok' => false, 'error' => ($msg !== '' ? $msg : 'Chrome keluar dengan kode ' . $exit)];
        }
        return ['ok' => true, 'error' => ''];
    }

    private function remove_dir($dir)
    {
        if (!$dir || !is_dir($dir)) {
            return;
        }
        $items = @scandir($dir);
        if (is_array($items)) {
            foreach ($items as $it) {
                if ($it === '.' || $it === '..') {
                    continue;
                }
                $p = $dir . DIRECTORY_SEPARATOR . $it;
                if (is_dir($p)) {
                    $this->remove_dir($p);
                } else {
                    @unlink($p);
                }
            }
        }
        @rmdir($dir);
    }

    private function fallback_entries_paragraphs($json)
    {
        $rows = json_decode((string) $json, true);
        if (!is_array($rows)) {
            return [];
        }
        $out = [];
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $judul = trim((string) ($row['judul'] ?? ''));
            $isi = trim((string) ($row['isi'] ?? ($row['uraian'] ?? '')));
            if ($judul === '' && $isi === '') {
                continue;
            }
            $text = trim(rtrim($judul, ". \t\n\r") . ($judul !== '' && $isi !== '' ? '. ' : '') . $isi);
            if ($text === '') {
                continue;
            }
            if (!preg_match('/[.!?]$/u', $text)) {
                $text .= '.';
            }
            $out[] = $text;
        }
        return $out;
    }

    private function collect_entries($key, $label, array &$errors, $fotoKey = '', $draftFotoKey = '', $code = '')
    {
        $raw = $this->input->post($key);
        $out = [];
        if (!is_array($raw)) {
            return $out;
        }
        $draftFotoArr = $this->input->post($draftFotoKey);
        $draftFotoArr = is_array($draftFotoArr) ? $draftFotoArr : [];
        $draftDir = $this->draft_dir();
        $pdir = FCPATH . 'uploads/skp/foto';
        if (!is_dir($pdir)) {
            @mkdir($pdir, 0775, true);
        }
        $idx = 0;
        foreach ($raw as $rowIdx => $row) {
            if (!is_array($row)) {
                continue;
            }
            $idx++;
            $judul = $this->clean_text((string) ($row['judul'] ?? ''), 160);
            $isi = $this->clean_text((string) ($row['isi'] ?? ($row['uraian'] ?? '')), 12000);
            $draftTokens = $this->parse_foto_tokens($draftFotoArr[$rowIdx] ?? '');
            $validDraft = [];
            foreach ($draftTokens as $tok) {
                if ($this->valid_draft_photo_token($tok, $code) && is_file($draftDir . '/' . $tok)) {
                    $validDraft[] = $tok;
                }
            }
            $uploads = $this->row_uploaded_files($fotoKey, $rowIdx);
            if ($judul === '' && $isi === '' && !$validDraft && !$uploads) {
                continue;
            }
            $rowOk = true;
            if ($judul === '') {
                $errors[] = 'Judul kegiatan ' . $label . ' baris ' . $idx . ' wajib diisi.';
                $rowOk = false;
            }
            if ($isi === '') {
                $errors[] = 'Isi kegiatan ' . $label . ' baris ' . $idx . ' wajib diisi.';
                $rowOk = false;
            }
            if (!$rowOk) {
                continue;
            }
            $fotos = [];
            // Salin foto dari draft ke folder foto final
            foreach ($validDraft as $tok) {
                if (count($fotos) >= 8) {
                    break;
                }
                $ext = strtolower(pathinfo($tok, PATHINFO_EXTENSION));
                $newName = 'foto-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . ($ext === 'png' ? 'png' : 'jpg');
                if (@copy($draftDir . '/' . $tok, $pdir . '/' . $newName)) {
                    $fotos[] = $newName;
                    $this->savedPhotos[] = $pdir . '/' . $newName;
                } else {
                    $errors[] = 'Gagal menyalin foto draft kegiatan ' . $label . ' baris ' . $idx . '.';
                }
            }
            // Proses unggahan file baru (fallback tanpa JS / multi file)
            foreach ($uploads as $f) {
                if (count($fotos) >= 8) {
                    break;
                }
                $orig = (string) $f['name'];
                $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
                $errCode = (int) $f['error'];
                if ($errCode !== UPLOAD_ERR_OK) {
                    $errors[] = 'Upload foto kegiatan ' . $label . ' baris ' . $idx . ' gagal (kode ' . $errCode . ').';
                } elseif (!in_array($ext, ['jpg', 'jpeg', 'png'], true)) {
                    $errors[] = 'Foto kegiatan ' . $label . ' baris ' . $idx . ' harus berformat JPG atau PNG.';
                } elseif ((int) $f['size'] > 5 * 1024 * 1024) {
                    $errors[] = 'Ukuran foto kegiatan ' . $label . ' baris ' . $idx . ' maksimal 5 MB.';
                } elseif (!is_uploaded_file((string) $f['tmp_name'])) {
                    $errors[] = 'Berkas foto kegiatan ' . $label . ' baris ' . $idx . ' tidak valid.';
                } else {
                    $info = @getimagesize($f['tmp_name']);
                    if (!$info || !in_array((int) $info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
                        $errors[] = 'Foto kegiatan ' . $label . ' baris ' . $idx . ' bukan gambar JPG/PNG yang valid.';
                    } else {
                        $newName = 'foto-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . ($ext === 'png' ? 'png' : 'jpg');
                        if (!@move_uploaded_file((string) $f['tmp_name'], $pdir . '/' . $newName)) {
                            $errors[] = 'Gagal menyimpan foto kegiatan ' . $label . ' baris ' . $idx . '.';
                        } else {
                            $fotos[] = $newName;
                            $this->savedPhotos[] = $pdir . '/' . $newName;
                        }
                    }
                }
            }
            $out[] = ['judul' => $judul, 'isi' => $isi, 'fotos' => array_values(array_unique($fotos))];
            if (count($out) >= 100) {
                break;
            }
        }
        return $out;
    }

    private function cleanup_saved_photos()
    {
        foreach ($this->savedPhotos as $file) {
            if (is_string($file) && is_file($file)) {
                @unlink($file);
            }
        }
        $this->savedPhotos = [];
    }

    private function photo_config(array $entries)
    {
        $out = [];
        foreach ($entries as $e) {
            foreach ($this->entry_photos($e) as $f) {
                $file = FCPATH . 'uploads/skp/foto/' . basename($f);
                if (is_file($file)) {
                    $out[] = [
                        'judul' => (string) ($e['judul'] ?? ''),
                        'file' => $file,
                    ];
                }
            }
        }
        return $out;
    }

    private function clean_text($value, $max = 255)
    {
        $text = trim(strip_tags((string) $value));
        $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]+/', ' ', $text);
        $text = preg_replace('/[ \t]+/', ' ', $text);
        if (function_exists('mb_substr')) {
            $text = mb_substr($text, 0, $max, 'UTF-8');
        }
        return trim($text);
    }

    private function run_python_script($script, array $args)
    {
        $python = (string) $this->config->item('skp_python');
        if ($python === '' || !is_file($python)) {
            $python = 'python';
        }
        $scriptPath = APPPATH . 'scripts/' . $script;
        $cmd = escapeshellarg($python) . ' ' . escapeshellarg($scriptPath);
        foreach ($args as $arg) {
            $cmd .= ' ' . escapeshellarg((string) $arg);
        }
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];
        $proc = @proc_open($cmd, $descriptors, $pipes);
        if (!is_resource($proc)) {
            return ['code' => 1, 'stdout' => '', 'stderr' => 'Tidak dapat menjalankan Python untuk dokumen.'];
        }
        fclose($pipes[0]);
        $stdout = stream_get_contents($pipes[1]);
        $stderr = stream_get_contents($pipes[2]);
        fclose($pipes[1]);
        fclose($pipes[2]);
        $code = proc_close($proc);
        return ['code' => (int) $code, 'stdout' => (string) $stdout, 'stderr' => (string) $stderr];
    }

    private function extract_document($path)
    {
        $res = $this->run_python_script('skp_extract.py', [$path]);
        $json = json_decode(trim((string) $res['stdout']), true);
        if (is_array($json)) {
            return $json;
        }
        return ['ok' => false, 'error' => trim($res['stderr'] ?: $res['stdout']) ?: 'Gagal membaca dokumen.'];
    }

    public function hasil($id = 0)
    {
        $row = $this->Skp_Mod->get_report((int) $id);
        if (!$row) {
            show_404();
        }
        $row['hasil_layanan_it_arr'] = json_decode((string) $row['hasil_layanan_it'], true) ?: [];
        $row['hasil_anggaran_arr'] = json_decode((string) $row['hasil_anggaran'], true) ?: [];
        $row['layanan_it_arr'] = json_decode((string) $row['layanan_it_json'], true) ?: [];
        $row['anggaran_arr'] = json_decode((string) $row['anggaran_json'], true) ?: [];
        $row['bulan_nama'] = Skp_ai::bulan_nama((int) $row['periode_bulan']);
        $row['upload_files_arr'] = $this->upload_files_from_row($row);
        $row['jenis'] = isset($row['jenis']) && $row['jenis'] !== '' ? $row['jenis'] : 'bulanan';
        $row['jenis_label'] = Skp_Mod::jenis_label($row['jenis']);
        $row['periode_label'] = Skp_Mod::periode_label($row['jenis'], (int) $row['periode_bulan'], (int) $row['periode_tahun'], (int) ($row['periode_triwulan'] ?? 0));
        $row['has_html'] = !empty($row['html_file']) && is_file(FCPATH . 'uploads/skp/' . basename((string) $row['html_file']));
        $row['has_pdf'] = !empty($row['file_name']) && is_file(FCPATH . 'uploads/skp/' . basename((string) $row['file_name'])) && strtolower(pathinfo((string) $row['file_name'], PATHINFO_EXTENSION)) === 'pdf';
        $row['has_docx'] = !empty($row['docx_file']) && is_file(FCPATH . 'uploads/skp/' . basename((string) $row['docx_file']));
        $row['has_preview'] = $row['has_html'] || $row['has_pdf'];
        $row['preview_mode'] = $row['has_html'] ? 'html' : ($row['has_pdf'] ? 'pdf' : '');
        $this->render('skp/hasil', [
            'judul' => 'Hasil SKP Fungsional | ',
            'row' => $row,
        ]);
    }

    /** Tampilkan HTML laporan (pratinjau) hanya untuk Administrator. */
    public function preview($id = 0)
    {
        $row = $this->Skp_Mod->get_report((int) $id);
        if (!$row) {
            show_404();
        }
        if (!empty($row['html_file'])) {
            $file = FCPATH . 'uploads/skp/' . basename((string) $row['html_file']);
            if (is_file($file)) {
                header('Content-Type: text/html; charset=utf-8');
                header('Content-Length: ' . filesize($file));
                header('Cache-Control: private, max-age=120');
                readfile($file);
                exit;
            }
        }
        $pdf = !empty($row['file_name']) ? FCPATH . 'uploads/skp/' . basename((string) $row['file_name']) : '';
        if ($pdf !== '' && is_file($pdf) && strtolower(pathinfo($pdf, PATHINFO_EXTENSION)) === 'pdf') {
            header('Content-Type: application/pdf');
            header('Content-Disposition: inline; filename="' . basename($pdf) . '"');
            header('Content-Length: ' . filesize($pdf));
            header('Cache-Control: private, max-age=120');
            readfile($pdf);
            exit;
        }
        show_404();
    }

    /** Tampilkan foto dokumentasi kegiatan milik laporan (hanya Administrator). */
    public function foto($id = 0, $bagian = '', $entry = -1, $photo = 0)
    {
        $row = $this->Skp_Mod->get_report((int) $id);
        if (!$row) {
            show_404();
        }
        $field = $bagian === 'layanan_it' ? 'layanan_it_json' : ($bagian === 'anggaran' ? 'anggaran_json' : '');
        if ($field === '') {
            show_404();
        }
        $entries = json_decode((string) $row[$field], true);
        if (!is_array($entries)) {
            $entries = [];
        }
        $idx = (int) $entry;
        if (!isset($entries[$idx])) {
            show_404();
        }
        $fotos = $this->entry_photos($entries[$idx]);
        $pidx = (int) $photo;
        if (!isset($fotos[$pidx])) {
            show_404();
        }
        $file = FCPATH . 'uploads/skp/foto/' . basename($fotos[$pidx]);
        if (!is_file($file)) {
            show_404();
        }
        $info = @getimagesize($file);
        $mime = ($info && !empty($info['mime'])) ? $info['mime'] : 'application/octet-stream';
        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: private, max-age=600');
        readfile($file);
        exit;
    }

    public function download($id = 0)
    {
        $row = $this->Skp_Mod->get_report((int) $id);
        if (!$row) {
            show_404();
        }
        $fileName = basename((string) $row['file_name']);
        $file = FCPATH . 'uploads/skp/' . $fileName;
        if (!is_file($file)) {
            show_404();
        }
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $jenisLbl = isset($row['jenis']) && $row['jenis'] !== '' ? $row['jenis'] : 'bulanan';
        $label = Skp_Mod::periode_label($jenisLbl, (int) $row['periode_bulan'], (int) $row['periode_tahun'], (int) ($row['periode_triwulan'] ?? 0));
        if ($ext === 'pdf') {
            $mime = 'application/pdf';
            $downloadName = 'SKP Fungsional - ' . $label . '.pdf';
        } else {
            $mime = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
            $downloadName = 'SKP Fungsional - ' . $label . '.docx';
        }
        header('Content-Type: ' . $mime);
        header('Content-Disposition: attachment; filename="' . addslashes($downloadName) . '"');
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        readfile($file);
        exit;
    }

    public function download_docx($id = 0)
    {
        $row = $this->Skp_Mod->get_report((int) $id);
        if (!$row) {
            show_404();
        }
        $fileName = basename((string) ($row['docx_file'] ?? ''));
        if ($fileName === '') {
            show_404();
        }
        $file = FCPATH . 'uploads/skp/' . $fileName;
        if (!is_file($file)) {
            show_404();
        }
        $jenisLbl = isset($row['jenis']) && $row['jenis'] !== '' ? $row['jenis'] : 'bulanan';
        $label = Skp_Mod::periode_label($jenisLbl, (int) $row['periode_bulan'], (int) $row['periode_tahun'], (int) ($row['periode_triwulan'] ?? 0));
        $downloadName = 'SKP Fungsional - ' . $label . '.docx';
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        header('Content-Disposition: attachment; filename="' . addslashes($downloadName) . '"');
        header('Content-Length: ' . filesize($file));
        header('Cache-Control: no-store, no-cache, must-revalidate');
        readfile($file);
        exit;
    }

    // ==================== UPLOAD FORMAT LAPORAN ====================

    private function format_dir()
    {
        $dir = FCPATH . 'uploads/skp/format';
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $ht = $dir . '/.htaccess';
        if (!is_file($ht)) {
            @file_put_contents($ht, "Require all denied\n");
        }
        $idx = $dir . '/index.html';
        if (!is_file($idx)) {
            @file_put_contents($idx, "<!doctype html><title>403</title>\n");
        }
        return $dir;
    }

    public function upload_format()
    {
        if ($this->input->method() !== 'post') {
            redirect('skp');
        }
        if (empty($_FILES['format_file']) || !isset($_FILES['format_file']['error']) || (int) $_FILES['format_file']['error'] === UPLOAD_ERR_NO_FILE) {
            $this->session->set_flashdata('skp_format_err', 'Pilih berkas contoh format laporan terlebih dahulu.');
            redirect('skp');
        }
        $f = $_FILES['format_file'];
        if ((int) $f['error'] !== UPLOAD_ERR_OK) {
            $this->session->set_flashdata('skp_format_err', 'Upload format gagal (kode ' . (int) $f['error'] . ').');
            redirect('skp');
        }
        $orig = $this->clean_text((string) $f['name'], 200);
        $ext = strtolower(pathinfo($orig, PATHINFO_EXTENSION));
        if (!in_array($ext, ['docx', 'pdf', 'txt', 'html', 'htm', 'md'], true)) {
            $this->session->set_flashdata('skp_format_err', 'Format berkas harus DOCX, PDF, TXT, HTML, atau MD.');
            redirect('skp');
        }
        if ((int) $f['size'] > 10 * 1024 * 1024) {
            $this->session->set_flashdata('skp_format_err', 'Ukuran berkas format maksimal 10 MB.');
            redirect('skp');
        }
        $dir = $this->format_dir();
        $token = 'format-' . date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.' . $ext;
        if (!@move_uploaded_file((string) $f['tmp_name'], $dir . '/' . $token)) {
            $this->session->set_flashdata('skp_format_err', 'Gagal menyimpan berkas format.');
            redirect('skp');
        }
        $res = $this->run_python_script('skp_format_extract.py', [$dir . '/' . $token]);
        $json = json_decode(trim((string) $res['stdout']), true);
        if ($res['code'] !== 0 || !is_array($json) || empty($json['ok'])) {
            @unlink($dir . '/' . $token);
            $msg = is_array($json) && !empty($json['error']) ? $json['error'] : trim($res['stderr'] ?: $res['stdout']);
            $this->session->set_flashdata('skp_format_err', 'Gagal membaca berkas format: ' . ($msg !== '' ? $msg : 'tidak diketahui'));
            redirect('skp');
        }
        $notes = $this->clean_text((string) $this->input->post('format_notes'), 2000);
        $namaInput = $this->clean_text((string) $this->input->post('format_nama'), 120);
        $analysis = $this->skp_ai->analyze_format($json, $notes, $orig);
        if (empty($analysis['ok']) || empty($analysis['profile']['sections'])) {
            @unlink($dir . '/' . $token);
            $this->session->set_flashdata('skp_format_err', 'Gagal memahami pola format laporan: ' . ($analysis['error'] ?? 'tidak diketahui'));
            redirect('skp');
        }
        $profile = $analysis['profile'];
        if ($namaInput !== '') {
            $profile['nama'] = $namaInput;
        }
        $nama = trim((string) ($profile['nama'] ?? 'Format Laporan Kustom'));
        $summary = trim((string) ($profile['deskripsi'] ?? ''));
        if ($summary === '') {
            $summary = 'Format kustom: ' . count($profile['sections']) . ' bagian.';
        }
        $mode = ($analysis['mode'] ?? 'lokal') === 'ai' ? 'AI' : 'lokal';
        $id = $this->Skp_Mod->save_format([
            'nama' => $nama,
            'original_name' => $orig,
            'file_name' => $token,
            'notes' => $notes,
            'extracted_text' => (string) ($json['text'] ?? ''),
            'profile_json' => json_encode($profile, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE),
            'summary' => $this->clean_text($summary, 480),
            'is_active' => 0,
            'created_by' => (int) $this->session->userdata('id'),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $this->Skp_Mod->activate_format($id);
        $msg = 'Format laporan "' . $nama . '" berhasil diunggah dan dianalisis (' . $mode . '). ';
        if (!empty($analysis['error'])) {
            $msg .= 'Catatan: ' . $analysis['error'] . ' ';
        }
        $msg .= 'Format ini akan dipakai saat Generate laporan.';
        $this->session->set_flashdata('skp_format_msg', $msg);
        redirect('skp');
    }

    public function activate_format($id = 0)
    {
        if ($this->input->method() !== 'post') {
            redirect('skp');
        }
        $id = (int) $id;
        if ($id > 0 && !$this->Skp_Mod->get_format($id)) {
            $this->session->set_flashdata('skp_format_err', 'Format tidak ditemukan.');
            redirect('skp');
        }
        $this->Skp_Mod->activate_format($id);
        $this->session->set_flashdata('skp_format_msg', $id > 0 ? 'Format laporan kustom diaktifkan.' : 'Kembali menggunakan format standar SKP BRMP.');
        redirect('skp');
    }

    public function delete_format($id = 0)
    {
        if ($this->input->method() !== 'post') {
            redirect('skp');
        }
        $row = $this->Skp_Mod->get_format((int) $id);
        if ($row) {
            if (!empty($row['file_name'])) {
                @unlink($this->format_dir() . '/' . basename((string) $row['file_name']));
            }
            $this->Skp_Mod->delete_format((int) $id);
            if (!empty($row['is_active'])) {
                $next = $this->Skp_Mod->get_formats(1);
                $this->Skp_Mod->activate_format(0);
            }
            $this->session->set_flashdata('skp_format_msg', 'Format laporan dihapus.');
        }
        redirect('skp');
    }
}
