<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Penyusun dokumen HTML laporan SKP Fungsional (kemudian dikonversi ke PDF).
 * Mendukung format standar SKP BRMP dan format kustom hasil "Upload Format Laporan".
 */
class Skp_render
{
    private $default = [];
    private $report = [];
    private $jenis = 'bulanan';
    private $jenisTitle = 'BULANAN';
    private $jenisAdj = 'bulanan';
    private $bulanNama = '';
    private $tahun = '';
    private $roman = '';
    private $periodeLabel = '';
    private $tanggalIndo = '';
    private $isBulanan = true;

    public function __construct()
    {
        $path = FCPATH . 'assets/templates/skp_default_sections.json';
        if (is_file($path)) {
            $json = json_decode((string) file_get_contents($path), true);
            if (is_array($json)) {
                $this->default = $json;
            }
        }
    }

    /** Render laporan menjadi dokumen HTML lengkap. */
    public function render(array $report, $customProfile = null)
    {
        $this->report = $report;
        $this->jenis = (string) ($report['jenis'] ?? 'bulanan');
        $this->isBulanan = $this->jenis === 'bulanan';
        $this->jenisTitle = $this->jenis === 'bulanan' ? 'BULANAN' : ($this->jenis === 'triwulan' ? 'TRIWULANAN' : 'TAHUNAN');
        $this->jenisAdj = $this->jenis === 'bulanan' ? 'bulanan' : ($this->jenis === 'triwulan' ? 'triwulanan' : 'tahunan');
        $this->bulanNama = (string) ($report['bulan_nama'] ?? '');
        $this->tahun = (string) ($report['tahun'] ?? date('Y'));
        $this->roman = (string) ($report['triwulan_romawi'] ?? '');
        $this->periodeLabel = (string) ($report['periode_label'] ?? '');
        $this->tanggalIndo = (string) ($report['tanggal_indo'] ?? '');

        $custom = is_array($customProfile) && !empty($customProfile['sections']);
        $inner = $custom ? $this->render_custom($customProfile) : $this->render_default();
        $title = 'Laporan Kinerja ' . ($this->jenis === 'bulanan' ? 'Bulanan' : ($this->jenis === 'triwulan' ? 'Triwulanan' : 'Tahunan'))
            . ' - ' . $this->periodeLabel;
        return $this->wrap_html($inner, $title);
    }

    // ==================== UTILITAS TEKS ====================

    private function e($s)
    {
        return htmlspecialchars((string) $s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function fix_mojibake($text)
    {
        $text = (string) $text;
        $map = [
            'â€“' => '–', 'â€”' => '—', 'â€˜' => '‘', 'â€™' => '’',
            'â€œ' => '“', 'â€�' => '”', 'â€¦' => '…', 'â€¢' => '•',
            'â†’' => '→', 'Â ' => ' ', 'Â' => '',
            "\xEF\xBF\xBD" => '–',
        ];
        return str_replace(array_keys($map), array_values($map), $text);
    }

    private function period_phrase()
    {
        if ($this->isBulanan) {
            return 'bulan ' . $this->bulanNama . ' ' . $this->tahun;
        }
        if ($this->jenis === 'triwulan') {
            return 'Triwulan ' . $this->roman . ' Tahun ' . $this->tahun;
        }
        return 'Tahun ' . $this->tahun;
    }

    private function period_label_cap()
    {
        if ($this->isBulanan) {
            return 'Bulan ' . $this->bulanNama . ' Tahun ' . $this->tahun;
        }
        if ($this->jenis === 'triwulan') {
            return 'Triwulan ' . $this->roman . ' Tahun ' . $this->tahun;
        }
        return 'Tahun ' . $this->tahun;
    }

    /** Sesuaikan teks sampel/template dengan periode laporan terpilih. */
    private function adapt($text)
    {
        $text = $this->fix_mojibake((string) $text);
        $bulan = $this->bulanNama !== '' ? $this->bulanNama : 'Desember';
        $tahun = $this->tahun;
        $text = preg_replace('/\b(Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)\b/u', $bulan, $text);
        $text = str_replace('2026', $tahun, $text);
        if ($this->jenis === 'triwulan') {
            $r = $this->roman;
            $text = str_replace('LAPORAN KINERJA BULANAN', 'LAPORAN KINERJA TRIWULANAN', $text);
            $text = str_replace('Laporan bulanan', 'Laporan triwulanan', $text);
            $text = str_replace('laporan bulanan', 'laporan triwulanan', $text);
            $text = str_replace('kegiatan bulanan', 'kegiatan triwulanan', $text);
            $text = str_replace('Laporan Bulan ' . $bulan . ' Tahun ' . $tahun, 'Laporan Triwulan ' . $r . ' Tahun ' . $tahun, $text);
            $text = str_replace('laporan bulan ' . $bulan . ' Tahun ' . $tahun, 'laporan Triwulan ' . $r . ' Tahun ' . $tahun, $text);
            $text = str_replace('penyusunan laporan bulan ' . $bulan . ' ini', 'penyusunan laporan Triwulan ' . $r . ' ini', $text);
            $text = str_replace('selama bulan ' . $bulan . ' ' . $tahun, 'selama Triwulan ' . $r . ' Tahun ' . $tahun, $text);
            $text = str_replace('selama bulan ' . $bulan, 'selama Triwulan ' . $r . ' Tahun ' . $tahun, $text);
            $text = str_replace('bulan ' . $bulan . ' Tahun ' . $tahun, 'Triwulan ' . $r . ' Tahun ' . $tahun, $text);
            $text = str_replace('bulan ' . $bulan, 'Triwulan ' . $r . ' Tahun ' . $tahun, $text);
            $text = str_replace('Bulan ' . $bulan . ' Tahun ' . $tahun, 'Triwulan ' . $r . ' Tahun ' . $tahun, $text);
        } elseif ($this->jenis === 'tahunan') {
            $text = str_replace('LAPORAN KINERJA BULANAN', 'LAPORAN KINERJA TAHUNAN', $text);
            $text = str_replace('Laporan bulanan', 'Laporan tahunan', $text);
            $text = str_replace('laporan bulanan', 'laporan tahunan', $text);
            $text = str_replace('kegiatan bulanan', 'kegiatan tahunan', $text);
            $text = str_replace('Laporan Bulan ' . $bulan . ' Tahun ' . $tahun, 'Laporan Tahun ' . $tahun, $text);
            $text = str_replace('laporan bulan ' . $bulan . ' Tahun ' . $tahun, 'laporan Tahun ' . $tahun, $text);
            $text = str_replace('penyusunan laporan bulan ' . $bulan . ' ini', 'penyusunan laporan tahunan ini', $text);
            $text = str_replace('selama bulan ' . $bulan . ' ' . $tahun, 'selama Tahun ' . $tahun, $text);
            $text = str_replace('selama bulan ' . $bulan, 'selama Tahun ' . $tahun, $text);
            $text = str_replace('bulan ' . $bulan . ' Tahun ' . $tahun, 'Tahun ' . $tahun, $text);
            $text = str_replace('bulan ' . $bulan, 'Tahun ' . $tahun, $text);
            $text = str_replace('Bulan ' . $bulan . ' Tahun ' . $tahun, 'Tahun ' . $tahun, $text);
        }
        $placeholders = [
            '{{tahun}}' => $tahun, '{tahun}' => $tahun, '[tahun]' => $tahun,
            '{{bulan}}' => $this->bulanNama, '{bulan}' => $this->bulanNama, '[bulan]' => $this->bulanNama,
            '{{periode}}' => $this->period_label_cap(), '{periode}' => $this->period_label_cap(), '[periode]' => $this->period_label_cap(),
            '{{tanggal_laporan}}' => $this->tanggalIndo, '{tanggal_laporan}' => $this->tanggalIndo,
        ];
        return str_replace(array_keys($placeholders), array_values($placeholders), $text);
    }

    private function inline_md($text)
    {
        $t = $this->e($text);
        $t = preg_replace('/\*\*(.+?)\*\*/u', '<strong>$1</strong>', $t);
        $t = preg_replace('/__(.+?)__/u', '<strong>$1</strong>', $t);
        $t = preg_replace('/(?<![\*\w])\*(?!\s)(.+?)(?<!\s)\*(?!\*)/u', '<em>$1</em>', $t);
        $t = preg_replace('/`([^`]+)`/u', '<code>$1</code>', $t);
        $t = preg_replace('/\[([^\]]+)\]\((https?:[^\)]+)\)/u', '$1', $t);
        return $t;
    }

    /** Ubah teks bebas (termasuk Markdown) menjadi HTML rapi. */
    public function rich_text($raw)
    {
        $text = $this->fix_mojibake((string) $raw);
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        if (trim($text) === '') {
            return '';
        }
        $lines = explode("\n", $text);
        $html = '';
        $para = [];
        $stack = []; // ['type'=>'ul'|'ol','indent'=>int]
        $openLi = false;

        $flush_para = function () use (&$para, &$html) {
            if (!$para) {
                return;
            }
            $p = trim(implode(' ', $para));
            $para = [];
            if ($p !== '') {
                $html .= '<p>' . $this->inline_md($p) . '</p>';
            }
        };
        $close_lists = function ($toIndent = -1) use (&$stack, &$openLi, &$html) {
            while ($stack && end($stack)['indent'] > $toIndent) {
                if ($openLi) {
                    $html .= '</li>';
                    $openLi = false;
                }
                $top = array_pop($stack);
                $html .= '</' . $top['type'] . '>';
            }
        };
        $start_item = function ($type, $indent, $txt) use (&$stack, &$openLi, &$html, $close_lists) {
            if ($stack) {
                $top = end($stack);
                if ($indent > $top['indent']) {
                    $html .= '<' . $type . '>';
                    $stack[] = ['type' => $type, 'indent' => $indent];
                    $openLi = false;
                } else {
                    $close_lists($indent);
                    if ($stack && end($stack)['type'] !== $type) {
                        $close_lists($indent - 1);
                    }
                }
            }
            if (!$stack) {
                $html .= '<' . $type . '>';
                $stack[] = ['type' => $type, 'indent' => $indent];
                $openLi = false;
            } elseif ($indent < end($stack)['indent']) {
                $html .= '<' . $type . '>';
                $stack[] = ['type' => $type, 'indent' => $indent];
                $openLi = false;
            }
            if ($openLi) {
                $html .= '</li>';
            }
            $html .= '<li>' . $this->inline_md($txt);
            $openLi = true;
        };

        foreach ($lines as $line) {
            $rawLine = str_replace("\t", '    ', rtrim($line));
            $trim = trim($rawLine);
            if ($trim === '') {
                $flush_para();
                $close_lists(-1);
                if ($openLi) {
                    $html .= '</li>';
                    $openLi = false;
                }
                continue;
            }
            if (preg_match('/^```/', $trim)) {
                $flush_para();
                continue;
            }
            if (preg_match('/^#{1,6}\s+(.+)$/u', $trim, $m)) {
                $flush_para();
                $close_lists(-1);
                if ($openLi) {
                    $html .= '</li>';
                    $openLi = false;
                }
                $html .= '<h4 class="rich-heading">' . $this->inline_md($m[1]) . '</h4>';
                continue;
            }
            if (preg_match('/^([-*•])\s+(.*)$/u', $trim, $m)) {
                $flush_para();
                $indent = strlen($rawLine) - strlen(ltrim($rawLine, ' '));
                $txt = preg_replace('/\*\*(.+?)\*\*/', '$1', $m[2]);
                $start_item('ul', $indent, $txt);
                continue;
            }
            if (preg_match('/^(\d+)[.)]\s+(.*)$/u', $trim, $m)) {
                $flush_para();
                $indent = strlen($rawLine) - strlen(ltrim($rawLine, ' '));
                $start_item('ol', $indent, $m[2]);
                continue;
            }
            if (preg_match('/^[-_=]{3,}$/', $trim)) {
                $flush_para();
                $close_lists(-1);
                continue;
            }
            if ($stack && $openLi && (strlen($rawLine) - strlen(ltrim($rawLine, ' '))) > 0) {
                // lanjutan item list
                $html .= ' ' . $this->inline_md($trim);
                continue;
            }
            $close_lists(-1);
            if ($openLi) {
                $html .= '</li>';
                $openLi = false;
            }
            $para[] = $trim;
        }
        $flush_para();
        $close_lists(-1);
        if ($openLi) {
            $html .= '</li>';
        }
        // rapikan: pindahkan <strong>...</strong> utuh sebagai paragraf tebal
        $html = preg_replace('/<p><strong>([^<]+)<\/strong><\/p>/u', '<p class="rich-strong">$1</p>', $html);
        return $html;
    }

    private function letter($index)
    {
        $n = (int) $index;
        $out = '';
        do {
            $out = chr(65 + ($n % 26)) . $out;
            $n = intdiv($n, 26) - 1;
        } while ($n >= 0);
        return $out;
    }

    private function angka_kata($n)
    {
        $map = [1 => 'satu', 2 => 'dua', 3 => 'tiga', 4 => 'empat', 5 => 'lima', 6 => 'enam',
            7 => 'tujuh', 8 => 'delapan', 9 => 'sembilan', 10 => 'sepuluh', 11 => 'sebelas', 12 => 'dua belas'];
        $n = (int) $n;
        return isset($map[$n]) ? $map[$n] : (string) $n;
    }

    // ==================== RENDER BLOK UMUM ====================

    private function render_table(array $rows)
    {
        if (!$rows) {
            return '';
        }
        $out = '<table class="doc-table"><thead><tr>';
        $head = array_shift($rows);
        foreach ($head as $cell) {
            $out .= '<th>' . $this->inline_md($this->adapt((string) $cell)) . '</th>';
        }
        $out .= '</tr></thead><tbody>';
        foreach ($rows as $row) {
            $out .= '<tr>';
            foreach ($row as $cell) {
                $out .= '<td>' . $this->inline_md($this->adapt((string) $cell)) . '</td>';
            }
            $out .= '</tr>';
        }
        return $out . '</tbody></table>';
    }

    private function render_blocks(array $blocks, $adapt = true)
    {
        $html = '';
        foreach ($blocks as $b) {
            if (!is_array($b)) {
                continue;
            }
            $type = (string) ($b['type'] ?? 'paragraph');
            if ($type === 'table' && !empty($b['rows']) && is_array($b['rows'])) {
                $html .= $this->render_table($b['rows']);
                continue;
            }
            $text = (string) ($b['text'] ?? '');
            if (trim($text) === '') {
                continue;
            }
            $text = $adapt ? $this->adapt($text) : $this->fix_mojibake($text);
            if ($type === 'heading') {
                $lvl = max(2, min(4, ((int) ($b['level'] ?? 1)) + 1));
                $html .= '<h' . $lvl . ' class="sample-heading">' . $this->inline_md($text) . '</h' . $lvl . '>';
            } elseif ($type === 'list') {
                $html .= '<ul class="sample-list"><li>' . $this->inline_md($text) . '</li></ul>';
            } else {
                $html .= '<p>' . $this->inline_md($text) . '</p>';
            }
        }
        return $html;
    }

    private function render_paragraph_list(array $items)
    {
        $html = '';
        foreach ($items as $item) {
            $t = $this->adapt((string) $item);
            if (trim($t) !== '') {
                $html .= '<p>' . $this->inline_md($t) . '</p>';
            }
        }
        return $html;
    }

    private function render_ul(array $items, $class = 'sample-list')
    {
        $html = '<ul class="' . $class . '">';
        foreach ($items as $item) {
            $t = $this->adapt((string) $item);
            if (trim($t) !== '') {
                $html .= '<li>' . $this->inline_md($t) . '</li>';
            }
        }
        return $html . '</ul>';
    }

    // ==================== FOTO ====================

    private function photo_uri($file)
    {
        $name = basename((string) $file);
        if ($name === '') {
            return '';
        }
        $path = FCPATH . 'uploads/skp/foto/' . $name;
        if (!is_file($path)) {
            return '';
        }
        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $mime = $ext === 'png' ? 'image/png' : (in_array($ext, ['jpg', 'jpeg'], true) ? 'image/jpeg' : 'application/octet-stream');
        return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($path));
    }

    private function render_photos(array $photos, $title)
    {
        if (!$photos) {
            return '';
        }
        $figs = '';
        $n = 0;
        foreach ($photos as $ph) {
            $uri = $this->photo_uri($ph['file'] ?? '');
            if ($uri === '') {
                continue;
            }
            $n++;
            $cap = trim((string) ($ph['judul'] ?? ''));
            if ($cap === '') {
                $cap = $title;
            }
            $figs .= '<figure class="photo-fig"><img src="' . $uri . '" alt="' . $this->e($cap) . '">'
                . '<figcaption>Gambar: ' . $this->e($cap) . '</figcaption></figure>';
        }
        if ($figs === '') {
            return '';
        }
        return '<div class="doc-block"><h3 class="sub-block-title">' . $this->e($title) . '</h3>'
            . '<div class="photo-grid">' . $figs . '</div></div>';
    }

    // ==================== BAGIAN LAYANAN IT ====================

    private function layanan_it_parts(&$heading = null)
    {
        $it = $this->report['layanan_it'] ?? [];
        $entries = isset($it['entries']) && is_array($it['entries']) ? $it['entries'] : [];
        $extra = isset($it['extra']) && is_array($it['extra']) ? $it['extra'] : [];
        $out = '';
        $out .= '<p>Pada ' . $this->e($this->period_phrase()) . ', kegiatan Layanan IT dilaksanakan untuk mendukung kelancaran operasional, pemeliharaan sistem, dan layanan teknologi informasi di lingkungan Balai Besar Penerapan Modernisasi Pertanian Gorontalo.</p>';
        $letterIdx = 0;
        $photos = [];
        $sub = '';
        foreach ($entries as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $judul = trim((string) ($entry['judul'] ?? ''));
            $isi = (string) ($entry['isi'] ?? '');
            $fotos = isset($entry['fotos']) && is_array($entry['fotos']) ? $entry['fotos'] : [];
            if ($judul === '' && trim($isi) === '' && !$fotos) {
                continue;
            }
            if ($judul === '') {
                $judul = 'Kegiatan Layanan IT';
            }
            $sub .= '<div class="subitem">';
            $sub .= '<h4 class="subitem-title"><span class="subitem-letter">' . $this->letter($letterIdx++) . '.</span> ' . $this->e($judul) . '</h4>';
            $rt = $this->rich_text($isi);
            if ($rt !== '') {
                $sub .= '<div class="rich-text">' . $rt . '</div>';
            }
            $sub .= '</div>';
            foreach ($fotos as $f) {
                $photos[] = ['file' => $f, 'judul' => $judul];
            }
        }
        if ($extra) {
            $sub .= '<div class="subitem"><h4 class="subitem-title"><span class="subitem-letter">' . $this->letter($letterIdx++) . '.</span> Laporan Sumber</h4><div class="rich-text">';
            foreach ($extra as $p) {
                $rt = $this->rich_text((string) $p);
                $sub .= $rt;
            }
            $sub .= '</div></div>';
        }
        if ($sub === '') {
            $sub = '<p>Belum ada uraian kegiatan Layanan IT yang diinput pada periode ini.</p>';
        }
        $out .= '<div class="subitems">' . $sub . '</div>';
        if (!empty($this->report['include_recap'])) {
            $recap = $this->report['recap'] ?? [];
            $lines = isset($recap['lines']) && is_array($recap['lines']) ? $recap['lines'] : [];
            $lines = array_values(array_filter(array_map(function ($l) {
                return $this->fix_mojibake(trim((string) $l));
            }, $lines), function ($l) {
                return $l !== '';
            }));
            if ($lines) {
                $out .= '<div class="sub-block recap-block"><h3 class="sub-block-title">Rekap Aktivitas Aplikasi SIPAGU dan AgroTrace</h3>'
                    . '<p class="block-note">Rekap otomatis data aplikasi SIPAGU dan AgroTrace untuk periode ' . $this->e($this->period_label_cap()) . ':</p><ul class="recap-list">';
                foreach ($lines as $line) {
                    $out .= '<li>' . $this->e($line) . '</li>';
                }
                $out .= '</ul></div>';
            }
        }
        if ($photos) {
            $out .= $this->render_photos($photos, 'Dokumentasi Kegiatan Layanan IT');
        }
        return $out;
    }

    private function render_layanan_it($heading = '3.1 Layanan IT', $level = 2)
    {
        return '<h' . $level . ' class="section-title">' . $this->e($heading) . '</h' . $level . '>'
            . $this->layanan_it_parts();
    }

    // ==================== BAGIAN PENGELOLAAN ANGGARAN ====================

    private function realisasi_table($items)
    {
        $out = '<table class="realisasi-table"><thead><tr>'
            . '<th style="width:6%">No</th><th style="width:44%">Kegiatan</th>'
            . '<th style="width:15%">Realisasi Sebelumnya</th><th style="width:15%">Realisasi Terbaru</th>'
            . '<th style="width:12%">Status</th></tr></thead><tbody>';
        if (!$items) {
            $out .= '<tr><td colspan="5" class="ta-center">Belum ada data realisasi anggaran yang diinput.</td></tr>';
        } else {
            foreach ($items as $i => $it) {
                $out .= '<tr>'
                    . '<td class="ta-center">' . ($i + 1) . '</td>'
                    . '<td>' . $this->e($it['nama'] ?? '') . '</td>'
                    . '<td class="ta-center">' . $this->e($it['realisasi_sebelumnya'] ?? '—') . '</td>'
                    . '<td class="ta-center">' . $this->e($it['realisasi_terbaru'] ?? '—') . '</td>'
                    . '<td class="ta-center">' . $this->e($it['status'] ?? '—') . '</td>'
                    . '</tr>';
            }
        }
        return $out . '</tbody></table>';
    }

    private function realisasi_uraian($items, $extra = [], $startLetter = 0)
    {
        $out = '<div class="subitems">';
        $letterIdx = $startLetter;
        $photos = [];
        if (!$items && !$extra) {
            $out .= '<p>Belum ada uraian pelaksanaan anggaran yang diinput pada periode ini.</p>';
        }
        foreach ($items as $it) {
            $nama = trim((string) ($it['nama'] ?? '')) ?: 'Kegiatan';
            $latest = trim((string) ($it['realisasi_terbaru'] ?? '—'));
            $status = trim((string) ($it['status'] ?? '—'));
            $uraian = trim((string) ($it['uraian'] ?? ''));
            $out .= '<div class="subitem"><h4 class="subitem-title"><span class="subitem-letter">' . $this->letter($letterIdx++) . '.</span> ' . $this->e($nama) . '</h4><div class="rich-text">';
            if ($latest !== '' && $latest !== '—') {
                $out .= '<p>Realisasi anggaran kegiatan ini mencapai <strong>' . $this->e($latest) . '</strong>'
                    . ($status !== '' && $status !== '—' ? ' dengan status <strong>' . $this->e($status) . '</strong>' : '') . '.</p>';
            }
            if ($uraian !== '') {
                $rt = $this->rich_text($uraian);
                $out .= $rt;
            }
            $out .= '</div></div>';
        }
        if ($extra) {
            $out .= '<div class="subitem"><h4 class="subitem-title"><span class="subitem-letter">' . $this->letter($letterIdx++) . '.</span> Laporan Sumber</h4><div class="rich-text">';
            foreach ($extra as $p) {
                $out .= $this->rich_text((string) $p);
            }
            $out .= '</div></div>';
        }
        $out .= '</div>';
        return $out;
    }

    private function render_anggaran($heading = '3.2 Pelaksanaan Pengelolaan Anggaran', $level = 2, $titles = [])
    {
        $ang = $this->report['anggaran'] ?? [];
        $items = isset($ang['items']) && is_array($ang['items']) ? $ang['items'] : [];
        $extra = isset($ang['extra']) && is_array($ang['extra']) ? $ang['extra'] : [];
        $intro = $this->default['anggaran_intro'] ?? [];
        $count = count($items);
        $kata = $count > 0 ? ($count === 1 ? 'kegiatan' : $this->angka_kata($count) . ' kegiatan') : 'beberapa kegiatan';
        $out = '<h' . $level . ' class="section-title">' . $this->e($heading) . '</h' . $level . '>';
        $out .= '<h3 class="sub-block-title">' . $this->e($titles[0] ?? ($this->default['anggaran_heading'] ?? 'Realisasi Anggaran Kegiatan')) . '</h3>';
        foreach ($intro as $idx => $p) {
            $t = $this->adapt((string) $p);
            if ($idx === 1) {
                $t = str_replace('ketiga kegiatan', $kata, $t);
                $t = str_replace('beberapa kegiatan', $kata === 'beberapa kegiatan' ? 'beberapa kegiatan' : $kata, $t);
            }
            $out .= '<p>' . $this->inline_md($t) . '</p>';
        }
        $out .= '<h3 class="sub-block-title">' . $this->e($titles[1] ?? ($this->default['ringkasan_title'] ?? 'RINGKASAN REALISASI ANGGARAN')) . '</h3>';
        $out .= $this->realisasi_table($items);
        $out .= '<h3 class="sub-block-title">' . $this->e($titles[2] ?? ($this->default['uraian_title'] ?? 'URAIAN PELAKSANAAN PER KEGIATAN')) . '</h3>';
        $out .= $this->realisasi_uraian($items, $extra, 0);
        return $out;
    }

    private function render_anggaran_detail($heading = '', $level = 2)
    {
        $ang = $this->report['anggaran'] ?? [];
        $items = isset($ang['items']) && is_array($ang['items']) ? $ang['items'] : [];
        $extra = isset($ang['extra']) && is_array($ang['extra']) ? $ang['extra'] : [];
        $out = $heading !== '' ? '<h' . $level . ' class="section-title">' . $this->e($heading) . '</h' . $level . '>' : '';
        return $out . $this->realisasi_uraian($items, $extra, 0);
    }

    private function render_ringkasan_detail($heading = '', $level = 2)
    {
        $ang = $this->report['anggaran'] ?? [];
        $items = isset($ang['items']) && is_array($ang['items']) ? $ang['items'] : [];
        $out = $heading !== '' ? '<h' . $level . ' class="section-title">' . $this->e($heading) . '</h' . $level . '>' : '';
        return $out . $this->realisasi_table($items);
    }

    // ==================== COVER & SECTIONS ====================

    private function cover_html($customBlocks = null)
    {
        if (is_array($customBlocks) && $customBlocks) {
            $lines = '';
            $count = 0;
            foreach ($customBlocks as $b) {
                if (!is_array($b)) {
                    continue;
                }
                if (($b['type'] ?? '') === 'table' && !empty($b['rows'])) {
                    $lines .= $this->render_table($b['rows']);
                    continue;
                }
                $text = trim($this->adapt((string) ($b['text'] ?? '')));
                if ($text === '') {
                    continue;
                }
                $count++;
                if ($count <= 3) {
                    $lines .= '<div class="cover-title-line">' . $this->inline_md($text) . '</div>';
                } else {
                    $lines .= '<div class="cover-line">' . nl2br($this->inline_md($text)) . '</div>';
                }
            }
            if ($count > 0) {
                return '<section class="cover cover--custom"><div class="cover-inner">' . $lines . '</div></section>';
            }
        }
        $title = $this->adapt((string) ($this->default['cover_title'][0] ?? ('LAPORAN KINERJA ' . $this->jenisTitle)));
        $sub1 = $this->adapt((string) ($this->default['cover_title'][1] ?? 'PELAKSANAAN KEGIATAN SASARAN KINERJA PEGAWAI (SKP)'));
        $sub2 = $this->adapt((string) ($this->default['cover_title'][2] ?? 'LAYANAN IT DAN PELAKSANAAN PENGELOLAAN ANGGARAN'));
        $author = (string) ($this->default['cover_author'] ?? "Muh Khardiman Khaeril\nNIP. 19961201 202505 1 003\nFungsional Pranata Komputer Ahli Pertama");
        $inst = (string) ($this->default['cover_institution'] ?? "BALAI BESAR PENERAPAN MODERNISASI PERTANIAN GORONTALO\nBADAN PERAKITAN DAN MODERNISASI PERTANIAN\nKEMENTERIAN PERTANIAN\n2026");
        $inst = $this->adapt($inst);
        return '<section class="cover">'
            . '<div class="cover-top">'
            . '<div class="cover-rule"></div>'
            . '<h1 class="cover-main">' . $this->e($title) . '</h1>'
            . '<h2 class="cover-sub">' . $this->e($sub1) . '</h2>'
            . '<h3 class="cover-sub2">' . $this->e($sub2) . '</h3>'
            . '</div>'
            . '<div class="cover-middle"><div class="cover-oleh">Oleh:</div><div class="cover-author">' . nl2br($this->e($author)) . '</div></div>'
            . '<div class="cover-bottom">' . nl2br($this->e($inst)) . '</div>'
            . '</section>';
    }

    private function toc_html(array $entries)
    {
        $out = '<h1 class="chapter-title page-break">DAFTAR ISI</h1><nav class="toc">';
        foreach ($entries as $en) {
            $lvl = (int) ($en['level'] ?? 1);
            $out .= '<div class="toc-row toc-l' . $lvl . '"><span>' . $this->e($en['label'] ?? '') . '</span></div>';
        }
        return $out . '</nav>';
    }

    private function signature_html()
    {
        $tgl = $this->tanggalIndo !== '' ? $this->tanggalIndo : date('d F Y');
        $sig = $this->default['tanda_tangan'] ?? ['Muh. Khardiman Khaeril, S.Kom', 'NIP. 199601201 202505 1 003'];
        return '<div class="signature"><div>Gorontalo, ' . $this->e($tgl) . '</div>'
            . '<div class="sig-space"></div>'
            . '<div class="sig-name">' . $this->e($sig[0] ?? '') . '</div>'
            . '<div class="sig-nip">' . $this->e($sig[1] ?? '') . '</div></div>';
    }

    // ==================== FORMAT STANDAR ====================

    private function render_default()
    {
        $d = $this->default;
        $out = $this->cover_html();

        // Kata Pengantar
        $out .= '<section class="chapter page-break">';
        $out .= '<h1 class="chapter-title">KATA PENGANTAR</h1>';
        $out .= $this->render_paragraph_list($d['kata_pengantar'] ?? []);
        $out .= $this->signature_html();
        $out .= '</section>';

        // Daftar Isi
        $toc = [
            ['level' => 1, 'label' => 'KATA PENGANTAR'],
            ['level' => 1, 'label' => 'DAFTAR ISI'],
            ['level' => 1, 'label' => '1. PENDAHULUAN'],
            ['level' => 2, 'label' => '1.1 Latar Belakang'],
            ['level' => 2, 'label' => '1.2 Tujuan'],
            ['level' => 1, 'label' => '2. METODE RUANG LINGKUP PELAKSANAAN KEGIATAN'],
            ['level' => 2, 'label' => '2.1 Ruang Lingkup Kegiatan'],
            ['level' => 3, 'label' => '2.1.1 Layanan IT'],
            ['level' => 3, 'label' => '2.1.2 Pelaksanaan Pengelolaan Anggaran'],
            ['level' => 2, 'label' => '2.2 Sasaran'],
            ['level' => 2, 'label' => '2.3 Waktu dan Tempat'],
            ['level' => 1, 'label' => '3. PELAKSANAAN KEGIATAN'],
            ['level' => 2, 'label' => '3.1 Layanan IT'],
            ['level' => 2, 'label' => '3.2 Pelaksanaan Pengelolaan Anggaran'],
            ['level' => 1, 'label' => '4. PENUTUP'],
        ];
        $out .= '<section class="chapter">' . $this->toc_html($toc) . '</section>';

        // Bab 1
        $out .= '<section class="chapter page-break">';
        $out .= '<h1 class="chapter-title">1. PENDAHULUAN</h1>';
        $out .= '<h2 class="section-title">1.1 Latar Belakang</h2>' . $this->render_paragraph_list($d['latar_belakang'] ?? []);
        $out .= '<h2 class="section-title">1.2 Tujuan</h2>';
        $out .= '<p>' . $this->inline_md($this->adapt((string) ($d['tujuan_intro'] ?? ''))) . '</p>';
        $out .= '<ol class="doc-ol">';
        foreach ((array) ($d['tujuan_items'] ?? []) as $item) {
            $out .= '<li>' . $this->inline_md($this->adapt((string) $item)) . '</li>';
        }
        $out .= '</ol></section>';

        // Bab 2
        $out .= '<section class="chapter page-break">';
        $out .= '<h1 class="chapter-title">2. METODE RUANG LINGKUP PELAKSANAAN KEGIATAN</h1>';
        $out .= '<h2 class="section-title">2.1 Ruang Lingkup Kegiatan</h2>';
        $out .= '<h3 class="sub-block-title">2.1.1 Layanan IT</h3>';
        $out .= $this->render_paragraph_list($d['ruang_it_intro'] ?? []);
        $out .= $this->render_ul($d['ruang_it_items'] ?? []);
        $out .= '<h3 class="sub-block-title">2.1.2 Pelaksanaan Pengelolaan Anggaran</h3>';
        $out .= $this->render_paragraph_list(isset($d['ruang_anggaran']) ? [(string) $d['ruang_anggaran']] : []);
        $out .= '<h2 class="section-title">2.2 Sasaran</h2>' . $this->render_paragraph_list($d['sasaran'] ?? []);
        $out .= '<h2 class="section-title">2.3 Waktu dan Tempat</h2>';
        $out .= $this->render_ul($d['waktu'] ?? []);
        $out .= $this->render_paragraph_list($d['tempat'] ?? []);
        $out .= '</section>';

        // Bab 3
        $out .= '<section class="chapter page-break">';
        $out .= '<h1 class="chapter-title">3. PELAKSANAAN KEGIATAN</h1>';
        $out .= '<p>' . $this->inline_md($this->adapt((string) ($d['bab3_intro'] ?? ''))) . '</p>';
        $out .= $this->render_layanan_it('3.1 Layanan IT', 2);
        $out .= $this->render_anggaran('3.2 Pelaksanaan Pengelolaan Anggaran', 2);
        $out .= '</section>';

        // Bab 4
        $out .= '<section class="chapter page-break">';
        $out .= '<h1 class="chapter-title">4. PENUTUP</h1>';
        $out .= $this->render_paragraph_list($d['penutup'] ?? []);
        $out .= '</section>';

        return $out;
    }

    // ==================== FORMAT KUSTOM (HASIL UPLOAD FORMAT LAPORAN) ====================

    private function role_fallback_blocks($role)
    {
        $d = $this->default;
        $map = [
            'kata_pengantar' => array_map(function ($x) { return ['type' => 'paragraph', 'text' => $x]; }, $d['kata_pengantar'] ?? []),
            'latar_belakang' => array_map(function ($x) { return ['type' => 'paragraph', 'text' => $x]; }, $d['latar_belakang'] ?? []),
            'tujuan' => array_merge(
                [['type' => 'paragraph', 'text' => (string) ($d['tujuan_intro'] ?? '')]],
                array_map(function ($x) { return ['type' => 'list', 'text' => $x]; }, $d['tujuan_items'] ?? [])
            ),
            'ruang_lingkup' => [],
            'sasaran' => array_map(function ($x) { return ['type' => 'paragraph', 'text' => $x]; }, $d['sasaran'] ?? []),
            'waktu_tempat' => array_merge(
                array_map(function ($x) { return ['type' => 'paragraph', 'text' => $x]; }, $d['waktu'] ?? []),
                array_map(function ($x) { return ['type' => 'paragraph', 'text' => $x]; }, $d['tempat'] ?? [])
            ),
            'penutup' => array_map(function ($x) { return ['type' => 'paragraph', 'text' => $x]; }, $d['penutup'] ?? []),
        ];
        return isset($map[$role]) ? $map[$role] : [];
    }

    private function render_heading_custom($title, $level)
    {
        $lvl = max(1, min(4, (int) $level));
        $tag = 'h' . min(4, $lvl + 1); // level 1 -> h2? gunakan h2 untuk bab, h3 untuk sub
        $tag = $lvl === 1 ? 'h2' : ($lvl === 2 ? 'h3' : 'h4');
        $class = $lvl === 1 ? 'chapter-title page-break' : ($lvl === 2 ? 'section-title' : 'sub-block-title');
        return '<' . $tag . ' class="' . $class . '">' . $this->e($title) . '</' . $tag . '>';
    }

    private function render_custom(array $profile)
    {
        $out = '';
        $preamble = isset($profile['preamble']) && is_array($profile['preamble']) ? $profile['preamble'] : [];
        $out .= $this->cover_html($preamble);

        $sections = isset($profile['sections']) && is_array($profile['sections']) ? $profile['sections'] : [];
        $roles = array_map(function ($s) { return (string) ($s['peran'] ?? 'lainnya'); }, $sections);
        $hasAnggaran = in_array('anggaran', $roles, true);
        $hasLayanan = in_array('layanan_it', $roles, true);

        // TOC kustom dibangun dari daftar section (kecuali daftar isi)
        $tocEntries = [];
        foreach ($sections as $sec) {
            if (($sec['peran'] ?? '') === 'daftar_isi') {
                continue;
            }
            $lvl = max(1, min(3, (int) ($sec['level'] ?? 1)));
            $tocEntries[] = ['level' => $lvl, 'label' => $this->adapt((string) ($sec['judul'] ?? ''))];
        }

        $started = false;
        $sectionTitles = [];
        foreach ($sections as $sec) {
            if (!is_array($sec)) {
                continue;
            }
            $title = trim((string) ($sec['judul'] ?? ''));
            $level = max(1, min(4, (int) ($sec['level'] ?? 1)));
            $role = (string) ($sec['peran'] ?? 'lainnya');
            $blocks = isset($sec['blocks']) && is_array($sec['blocks']) ? $sec['blocks'] : [];

            if ($role === 'anggaran_sub' || ($hasAnggaran && in_array($role, ['ringkasan_anggaran', 'uraian_anggaran'], true))) {
                // Sudah tercakup pada render_anggaran terstruktur
                continue;
            }
            if ($role === 'daftar_isi') {
                $out .= '<section class="chapter page-break">' . $this->toc_html($tocEntries) . '</section>';
                $started = true;
                continue;
            }
            if ($role === 'layanan_it') {
                $out .= '<section class="chapter-block">' . $this->render_layanan_it($this->adapt($title) ?: 'Layanan IT', $level === 1 ? 2 : $level + 1) . '</section>';
                $started = true;
                continue;
            }
            if ($role === 'anggaran') {
                $titles = [];
                foreach ($sections as $s2) {
                    if (($s2['peran'] ?? '') === 'anggaran_sub' && stripos((string) ($s2['judul'] ?? ''), 'realisasi anggaran') !== false) {
                        $titles[0] = $this->adapt((string) $s2['judul']);
                    }
                    if (($s2['peran'] ?? '') === 'ringkasan_anggaran') {
                        $titles[1] = $this->adapt((string) ($s2['judul'] ?? ''));
                    }
                    if (($s2['peran'] ?? '') === 'uraian_anggaran') {
                        $titles[2] = $this->adapt((string) ($s2['judul'] ?? ''));
                    }
                }
                $out .= '<section class="chapter-block">' . $this->render_anggaran($this->adapt($title) ?: 'Pelaksanaan Pengelolaan Anggaran', $level === 1 ? 2 : $level + 1, $titles) . '</section>';
                $started = true;
                continue;
            }
            if ($role === 'ringkasan_anggaran') {
                $out .= '<section class="chapter-block">' . $this->render_ringkasan_detail($this->adapt($title), $level === 1 ? 2 : $level + 1) . '</section>';
                $started = true;
                continue;
            }
            if ($role === 'uraian_anggaran') {
                $out .= '<section class="chapter-block">' . $this->render_anggaran_detail($this->adapt($title), $level === 1 ? 2 : $level + 1) . '</section>';
                $started = true;
                continue;
            }
            if ((!$hasLayanan && in_array($role, ['ruang_lingkup_it'], true))) {
                // bagian ruang lingkup biasa: pakai blok contoh
            }
            $renderBlocks = $blocks;
            if (!$renderBlocks) {
                $renderBlocks = $this->role_fallback_blocks($role);
            }
            if (!$renderBlocks && $role === 'lainnya' && trim($title) === '') {
                continue;
            }
            $titleAdapted = $this->adapt($title);
            $out .= '<section class="chapter-block">';
            if ($titleAdapted !== '') {
                $out .= $this->render_heading_custom($titleAdapted, $level);
            }
            if ($renderBlocks) {
                $out .= $this->render_blocks($renderBlocks, true);
            }
            $out .= '</section>';
            $started = true;
        }
        if (!$started) {
            return $this->render_default();
        }
        return $out;
    }

    // ==================== WRAP HTML + CSS ====================

    private function css()
    {
        return <<<'CSS'
@page { size: A4; margin: 20mm 18mm 20mm 22mm; }
* { box-sizing: border-box; }
html, body { margin: 0; padding: 0; }
body { background: #eceff1; color: #111; font-family: "Times New Roman", Georgia, serif; font-size: 11.5pt; line-height: 1.5; }
.document { width: 210mm; min-height: 297mm; margin: 18px auto; padding: 20mm 18mm 20mm 22mm; background: #fff; box-shadow: 0 6px 24px rgba(0,0,0,.12); }
p { margin: 0 0 8px; text-align: justify; }
h1, h2, h3, h4 { font-family: "Segoe UI", Arial, sans-serif; color: #102a1c; margin: 0 0 8px; line-height: 1.25; }
h1.chapter-title { font-size: 15pt; font-weight: 800; text-align: center; letter-spacing: .02em; margin: 0 0 16px; padding-bottom: 8px; border-bottom: 2px solid #1f5a3b; text-transform: uppercase; }
h2.section-title { font-size: 12.5pt; font-weight: 800; margin: 16px 0 8px; color: #163d29; }
h3.sub-block-title { font-size: 11.5pt; font-weight: 800; margin: 14px 0 7px; color: #163d29; }
h4.subitem-title { font-size: 11.5pt; font-weight: 800; margin: 0 0 5px; color: #111; font-family: "Times New Roman", Georgia, serif; }
.subitem-letter { display: inline-block; min-width: 22px; }
.page-break { break-before: page; page-break-before: always; }
.chapter-block { margin-bottom: 8px; }

/* Cover */
.cover { min-height: 246mm; display: flex; flex-direction: column; justify-content: space-between; text-align: center; page-break-after: always; break-after: page; padding: 6mm 0 4mm; }
.cover-rule { width: 74mm; height: 4px; background: #1f5a3b; margin: 0 auto 16mm; border-radius: 2px; }
.cover-main { font-size: 20pt; font-weight: 800; letter-spacing: .03em; margin: 0 0 10px; }
.cover-sub { font-size: 13.5pt; font-weight: 700; margin: 0 0 6px; }
.cover-sub2 { font-size: 12pt; font-weight: 600; margin: 0; }
.cover-middle { margin: 8mm 0; }
.cover-oleh { font-size: 11.5pt; margin-bottom: 4px; }
.cover-author { font-size: 12pt; font-weight: 700; line-height: 1.55; }
.cover-bottom { font-size: 11.5pt; font-weight: 700; line-height: 1.5; letter-spacing: .01em; }
.cover--custom .cover-inner { max-width: 160mm; margin: 0 auto; }
.cover-title-line { font-family: "Segoe UI", Arial, sans-serif; font-size: 17pt; font-weight: 800; margin-bottom: 10px; line-height: 1.3; }
.cover-line { font-size: 11.5pt; margin-bottom: 5px; line-height: 1.5; }

/* TOC */
.toc { margin-top: 4px; }
.toc-row { display: flex; justify-content: space-between; padding: 2px 0; font-size: 11pt; }
.toc-row span { border-bottom: 1px dotted #aaa; flex: 1; }
.toc-l2 { padding-left: 16px; font-size: 10.8pt; }
.toc-l3 { padding-left: 32px; font-size: 10.5pt; }

/* Lists & rich text */
ul, ol { margin: 4px 0 9px 20px; padding: 0; }
li { margin: 2px 0; text-align: justify; }
ul ul, ol ul, ul ol, ol ol { margin-top: 1px; margin-bottom: 2px; }
.rich-text p { margin: 0 0 7px; }
.rich-heading { font-family: "Segoe UI", Arial, sans-serif; font-size: 11pt; font-weight: 800; margin: 9px 0 4px; color: #163d29; }
.rich-strong { font-weight: 700; margin: 7px 0 3px; text-align: left; }
code { font-family: Consolas, monospace; font-size: 10pt; background: #f1f3f4; padding: 0 3px; border-radius: 3px; }
.doc-ol, .sample-list { margin: 4px 0 10px 22px; }
.subitems { margin: 2px 0 10px; }
.subitem { margin: 0 0 12px; break-inside: avoid-page; }
.sub-block { margin: 12px 0 10px; }
.block-note { font-size: 10.5pt; color: #444; margin-bottom: 5px; }
.recap-list { font-size: 10.5pt; margin: 4px 0 8px 20px; }
.recap-list li { margin: 3px 0; }

/* Tables */
table { width: 100%; border-collapse: collapse; margin: 6px 0 12px; font-size: 10pt; }
th, td { border: 1px solid #444; padding: 5px 7px; vertical-align: top; text-align: left; overflow-wrap: anywhere; }
th { background: #e8f0eb; font-weight: 700; text-align: center; }
.ta-center { text-align: center; }
tr { break-inside: avoid-page; }

/* Photos: 2 foto berdampingan */
.doc-block { margin-top: 12px; break-inside: avoid-page; }
.photo-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 14px; align-items: start; margin-top: 5px; }
.photo-fig { margin: 0; break-inside: avoid-page; text-align: center; }
.photo-fig img { width: 100%; height: 150px; object-fit: contain; background: #fff; border: 1px solid #d0d5da; border-radius: 4px; padding: 3px; display: block; }
.photo-fig figcaption { font-size: 9pt; font-style: italic; color: #333; margin-top: 4px; line-height: 1.3; }

/* Signature */
.signature { margin-top: 22px; margin-left: auto; width: 68mm; font-size: 11pt; line-height: 1.4; }
.sig-space { height: 20mm; }
.sig-name { font-weight: 700; text-decoration: underline; }

@media screen {
  .page-break { border-top: 1px dashed transparent; }
}
@media print {
  body { background: #fff; }
  .document { width: auto; min-height: 0; margin: 0; padding: 0; box-shadow: none; }
  .cover { min-height: 248mm; }
}
CSS;
    }

    private function wrap_html($inner, $title)
    {
        return '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8">'
            . '<meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . $this->e($title) . '</title>'
            . '<style>' . $this->css() . '</style></head><body>'
            . '<div class="document">' . $inner . '</div></body></html>';
    }
}
