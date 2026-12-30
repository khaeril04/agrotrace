<?php
/**
 * SIPAGU — pembaca berkas Excel (.xlsx) murni PHP.
 *
 * Tidak membutuhkan ekstensi zip: arsip xlsx dibaca langsung dari
 * central directory ZIP lalu didekompresi dengan zlib (gzinflate).
 * Hanya bagian yang diperlukan untuk membaca sel, shared string,
 * dan merged cell yang diproses.
 */

class SipaguXlsxException extends Exception
{
}

function sipagu_xlsx_u($format, $bytes)
{
    $result = unpack($format, $bytes);
    if ($result === false) {
        throw new SipaguXlsxException('Struktur berkas Excel tidak dapat dibaca.');
    }
    return $result;
}

/**
 * Membaca daftar entri ZIP yang diinginkan dari byte xlsx.
 *
 * @return array<string,string> nama entri => isi mentah (sudah didekompresi)
 */
function sipagu_xlsx_unzip($data, array $wantedPrefixes)
{
    if (!function_exists('gzinflate') || !class_exists('DOMDocument')) {
        throw new SipaguXlsxException('Server belum mendukung pembacaan berkas Excel (ekstensi zlib/DOM belum aktif).');
    }
    $length = strlen($data);
    if ($length < 22 || substr($data, 0, 2) !== 'PK') {
        throw new SipaguXlsxException('Berkas bukan format Excel (.xlsx) yang valid.');
    }

    $searchStart = max(0, $length - 65557);
    $eocdPos = strrpos(substr($data, $searchStart), "PK\x05\x06");
    if ($eocdPos === false) {
        throw new SipaguXlsxException('Arsip Excel tidak memiliki direktaris pusat yang valid.');
    }
    $eocdPos += $searchStart;
    $eocd = sipagu_xlsx_u('vdisk/vcd_disk/ventries_disk/ventries_total/Vcd_size/Vcd_offset/vcomment_len', substr($data, $eocdPos + 4, 18));

    if ($eocd['disk'] !== 0 || $eocd['cd_disk'] !== 0) {
        throw new SipaguXlsxException('Arsip Excel multi-bagian tidak didukung.');
    }
    if ($eocd['entries_total'] === 0xFFFF || $eocd['cd_offset'] === 0xFFFFFFFF || $eocd['cd_size'] === 0xFFFFFFFF) {
        throw new SipaguXlsxException('Berkas Excel berformat ZIP64 tidak didukung. Simpan ulang sebagai .xlsx biasa.');
    }
    $entryCount = (int) $eocd['entries_total'];
    if ($entryCount <= 0 || $entryCount > 4000) {
        throw new SipaguXlsxException('Jumlah bagian di dalam berkas Excel tidak wajar.');
    }

    $offset = (int) $eocd['cd_offset'];
    $files = [];
    $totalExtracted = 0;
    $totalLimit = 40 * 1024 * 1024; // 40 MB setelah dekompresi
    $entryLimit = 12 * 1024 * 1024; // 12 MB per bagian

    for ($i = 0; $i < $entryCount; $i++) {
        if ($offset + 46 > $length || substr($data, $offset, 4) !== "PK\x01\x02") {
            throw new SipaguXlsxException('Direktori arsip Excel rusak atau tidak lengkap.');
        }
        $h = sipagu_xlsx_u(
            'vver_made/vver_need/vflags/vmethod/vmtime/vmdate/Vcrc/Vcomp_size/Vuncomp_size/vname_len/vextra_len/vcomment_len/vdisk_start/vinternal_attr/Vexternal_attr/Vlocal_offset',
            substr($data, $offset + 4, 42)
        );
        $nameLen = (int) $h['name_len'];
        $extraLen = (int) $h['extra_len'];
        $commentLen = (int) $h['comment_len'];
        $name = substr($data, $offset + 46, $nameLen);
        $offset += 46 + $nameLen + $extraLen + $commentLen;

        $name = str_replace('\\', '/', $name);
        if ($name === '' || substr($name, -1) === '/') {
            continue;
        }
        $wanted = false;
        foreach ($wantedPrefixes as $prefix) {
            if ($name === $prefix || (substr($prefix, -1) === '*' && strncmp($name, substr($prefix, 0, -1), strlen($prefix) - 1) === 0)) {
                $wanted = true;
                break;
            }
        }
        if (!$wanted) {
            continue;
        }
        if (((int) $h['flags'] & 1) !== 0) {
            throw new SipaguXlsxException('Berkas Excel terproteksi kata sandi tidak dapat dibaca.');
        }
        $method = (int) $h['method'];
        if ($method !== 0 && $method !== 8) {
            throw new SipaguXlsxException('Metode kompresi berkas Excel tidak didukung.');
        }
        $compSize = (int) $h['comp_size'];
        $uncompSize = (int) $h['uncomp_size'];
        if ($uncompSize > $entryLimit) {
            throw new SipaguXlsxException('Isi berkas Excel terlalu besar untuk diproses.');
        }
        $localOffset = (int) $h['local_offset'];
        if ($localOffset + 30 > $length || substr($data, $localOffset, 4) !== "PK\x03\x04") {
            throw new SipaguXlsxException('Bagian berkas Excel tidak dapat ditemukan.');
        }
        $lh = sipagu_xlsx_u('vver/vflags/vmethod/vmtime/vmdate/Vcrc/Vcomp_size/Vuncomp_size/vname_len/vextra_len', substr($data, $localOffset + 4, 26));
        $dataStart = $localOffset + 30 + (int) $lh['name_len'] + (int) $lh['extra_len'];
        if ($dataStart + $compSize > $length) {
            throw new SipaguXlsxException('Isi berkas Excel terpotong atau rusak.');
        }
        $compressed = substr($data, $dataStart, $compSize);
        if ($method === 0) {
            $raw = $compressed;
        } else {
            $raw = @gzinflate($compressed, $entryLimit + 1);
            if ($raw === false) {
                throw new SipaguXlsxException('Gagal membuka kompresi berkas Excel. Pastikan berkas tidak rusak.');
            }
        }
        if (strlen($raw) > $entryLimit) {
            throw new SipaguXlsxException('Isi berkas Excel terlalu besar untuk diproses.');
        }
        $totalExtracted += strlen($raw);
        if ($totalExtracted > $totalLimit) {
            throw new SipaguXlsxException('Total isi berkas Excel terlalu besar untuk diproses.');
        }
        $files[$name] = $raw;
    }

    return $files;
}

function sipagu_xlsx_dom($xml)
{
    if (!is_string($xml) || trim($xml) === '') {
        throw new SipaguXlsxException('Bagian XML di dalam berkas Excel kosong.');
    }
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $ok = $dom->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    if (!$ok || !$dom->documentElement) {
        throw new SipaguXlsxException('XML di dalam berkas Excel tidak valid.');
    }
    return $dom;
}

function sipagu_xlsx_child_elements(DOMNode $node, $localName = null)
{
    $out = [];
    foreach ($node->childNodes as $child) {
        if ($child->nodeType !== XML_ELEMENT_NODE) {
            continue;
        }
        if ($localName === null || $child->localName === $localName) {
            $out[] = $child;
        }
    }
    return $out;
}

function sipagu_xlsx_first_child(DOMNode $node, $localName)
{
    foreach ($node->childNodes as $child) {
        if ($child->nodeType === XML_ELEMENT_NODE && $child->localName === $localName) {
            return $child;
        }
    }
    return null;
}

/**
 * Menggabungkan teks pada <si> (shared string) atau <is> (inline string),
 * termasuk rich text <r><t>.
 */
function sipagu_xlsx_rich_text(DOMElement $node)
{
    $text = '';
    foreach ($node->childNodes as $child) {
        if ($child->nodeType !== XML_ELEMENT_NODE) {
            continue;
        }
        if ($child->localName === 't') {
            $text .= $child->textContent;
        } elseif ($child->localName === 'r') {
            foreach ($child->childNodes as $runChild) {
                if ($runChild->nodeType === XML_ELEMENT_NODE && $runChild->localName === 't') {
                    $text .= $runChild->textContent;
                }
            }
        }
    }
    return $text;
}

function sipagu_xlsx_cell_ref_to_col($ref)
{
    if (!preg_match('/^([A-Za-z]{1,3})/', $ref, $m)) {
        return 0;
    }
    $letters = strtoupper($m[1]);
    $col = 0;
    for ($i = 0; $i < strlen($letters); $i++) {
        $col = $col * 26 + (ord($letters[$i]) - 64);
    }
    return $col;
}

function sipagu_xlsx_parse_range($ref)
{
    if (!preg_match('/^([A-Za-z]{1,3})(\d+)(?::([A-Za-z]{1,3})(\d+))?$/', trim((string) $ref), $m)) {
        return null;
    }
    $c1 = sipagu_xlsx_cell_ref_to_col($m[1]);
    $r1 = (int) $m[2];
    $c2 = !empty($m[3]) ? sipagu_xlsx_cell_ref_to_col($m[3]) : $c1;
    $r2 = !empty($m[4]) ? (int) $m[4] : $r1;
    return [min($c1, $c2), min($r1, $r2), max($c1, $c2), max($r1, $r2)];
}

function sipagu_xlsx_number_to_string($raw)
{
    $raw = trim((string) $raw);
    if ($raw === '') {
        return '';
    }
    if (!is_numeric($raw)) {
        return $raw;
    }
    $value = (float) $raw;
    if (!is_finite($value)) {
        return '';
    }
    if (floor($value) == $value && abs($value) < 1e15) {
        return (string) (int) $value;
    }
    $formatted = rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');
    return $formatted === '' || $formatted === '-' ? '0' : $formatted;
}

/**
 * Membaca seluruh sheet pada workbook xlsx.
 *
 * @return array{sheets:array<int,array{name:string,rows:array<int,array<int,string>>,merges:array<int,array{0:int,1:int,2:int,3:int}>,maxRow:int,maxCol:int}>}
 */
function sipagu_xlsx_read($bytes)
{
    $files = sipagu_xlsx_unzip($bytes, [
        'xl/workbook.xml',
        'xl/_rels/workbook.xml.rels',
        'xl/sharedStrings.xml',
        'xl/worksheets/*',
    ]);

    if (!isset($files['xl/workbook.xml'])) {
        throw new SipaguXlsxException('Berkas Excel tidak memiliki workbook utama.');
    }

    // Shared strings.
    $shared = [];
    if (isset($files['xl/sharedStrings.xml'])) {
        $sstDom = sipagu_xlsx_dom($files['xl/sharedStrings.xml']);
        foreach (sipagu_xlsx_child_elements($sstDom->documentElement, 'si') as $si) {
            $shared[] = sipagu_xlsx_rich_text($si);
        }
    }

    // Relasi workbook -> worksheet.
    $rels = [];
    if (isset($files['xl/_rels/workbook.xml.rels'])) {
        $relsDom = sipagu_xlsx_dom($files['xl/_rels/workbook.xml.rels']);
        foreach (sipagu_xlsx_child_elements($relsDom->documentElement, 'Relationship') as $rel) {
            $id = $rel->getAttribute('Id');
            $target = $rel->getAttribute('Target');
            if ($id === '' || $target === '') {
                continue;
            }
            $target = str_replace('\\', '/', $target);
            if ($target[0] === '/') {
                $path = ltrim($target, '/');
            } else {
                $path = 'xl/' . $target;
            }
            // Normalisasi segmen "../" dan "./".
            $parts = [];
            foreach (explode('/', $path) as $seg) {
                if ($seg === '' || $seg === '.') {
                    continue;
                }
                if ($seg === '..') {
                    array_pop($parts);
                } else {
                    $parts[] = $seg;
                }
            }
            $rels[$id] = implode('/', $parts);
        }
    }

    $wbDom = sipagu_xlsx_dom($files['xl/workbook.xml']);
    $sheetsNode = sipagu_xlsx_first_child($wbDom->documentElement, 'sheets');
    if (!$sheetsNode) {
        throw new SipaguXlsxException('Workbook Excel tidak memiliki daftar sheet.');
    }

    $sheetDefs = [];
    foreach (sipagu_xlsx_child_elements($sheetsNode, 'sheet') as $sheetEl) {
        $name = $sheetEl->getAttribute('name');
        $rid = '';
        foreach ($sheetEl->attributes as $attr) {
            if ($attr->localName === 'id' && $attr->namespaceURI) {
                $rid = $attr->value;
                break;
            }
        }
        $path = isset($rels[$rid]) ? $rels[$rid] : '';
        if ($path !== '' && isset($files[$path])) {
            $sheetDefs[] = ['name' => $name !== '' ? $name : 'Sheet', 'path' => $path];
        }
    }
    if (!$sheetDefs) {
        // Fallback: beberapa penulis xlsx tidak menulis relasi dengan benar.
        foreach ($files as $path => $raw) {
            if (strncmp($path, 'xl/worksheets/', 15) === 0 && substr($path, -4) === '.xml') {
                $sheetDefs[] = ['name' => 'Sheet' . (count($sheetDefs) + 1), 'path' => $path];
            }
        }
        usort($sheetDefs, function ($a, $b) { return strnatcmp($a['path'], $b['path']); });
    }
    if (!$sheetDefs) {
        throw new SipaguXlsxException('Tidak ada worksheet yang dapat dibaca di dalam berkas Excel.');
    }

    $sheets = [];
    foreach ($sheetDefs as $def) {
        $xml = $files[$def['path']];
        $dom = sipagu_xlsx_dom($xml);
        $root = $dom->documentElement;
        $sheetData = sipagu_xlsx_first_child($root, 'sheetData');
        $rows = [];
        $maxRow = 0;
        $maxCol = 0;
        if ($sheetData) {
            $rowCounter = 0;
            foreach (sipagu_xlsx_child_elements($sheetData, 'row') as $rowEl) {
                $rAttr = $rowEl->getAttribute('r');
                $rowIndex = $rAttr !== '' ? (int) $rAttr : $rowCounter + 1;
                if ($rowIndex <= 0) {
                    $rowIndex = $rowCounter + 1;
                }
                $rowCounter = $rowIndex;
                $colCounter = 0;
                foreach (sipagu_xlsx_child_elements($rowEl, 'c') as $cellEl) {
                    $ref = $cellEl->getAttribute('r');
                    $colIndex = $ref !== '' ? sipagu_xlsx_cell_ref_to_col($ref) : $colCounter + 1;
                    if ($colIndex <= 0) {
                        $colIndex = $colCounter + 1;
                    }
                    $colCounter = $colIndex;
                    $type = $cellEl->getAttribute('t');
                    $value = '';
                    if ($type === 'inlineStr') {
                        $is = sipagu_xlsx_first_child($cellEl, 'is');
                        if ($is) {
                            $value = sipagu_xlsx_rich_text($is);
                        }
                    } else {
                        $v = sipagu_xlsx_first_child($cellEl, 'v');
                        if ($v) {
                            $raw = $v->textContent;
                            if ($type === 's') {
                                $idx = (int) trim($raw);
                                $value = isset($shared[$idx]) ? $shared[$idx] : '';
                            } elseif ($type === 'b') {
                                $value = trim($raw) === '1' ? 'TRUE' : 'FALSE';
                            } elseif ($type === 'str') {
                                $value = $raw;
                            } elseif ($type === 'e') {
                                $value = '';
                            } else {
                                $value = sipagu_xlsx_number_to_string($raw);
                            }
                        }
                    }
                    $value = str_replace(["\r\n", "\r"], "\n", (string) $value);
                    if ($value !== '' && trim($value) !== '') {
                        if (!isset($rows[$rowIndex])) {
                            $rows[$rowIndex] = [];
                        }
                        $rows[$rowIndex][$colIndex] = $value;
                        if ($rowIndex > $maxRow) {
                            $maxRow = $rowIndex;
                        }
                        if ($colIndex > $maxCol) {
                            $maxCol = $colIndex;
                        }
                    }
                }
            }
        }

        $merges = [];
        $mergeCells = sipagu_xlsx_first_child($root, 'mergeCells');
        if ($mergeCells) {
            foreach (sipagu_xlsx_child_elements($mergeCells, 'mergeCell') as $mergeEl) {
                $range = sipagu_xlsx_parse_range($mergeEl->getAttribute('ref'));
                if ($range !== null) {
                    $merges[] = $range;
                }
            }
        }

        ksort($rows);
        $sheets[] = [
            'name' => $def['name'],
            'rows' => $rows,
            'merges' => $merges,
            'maxRow' => $maxRow,
            'maxCol' => $maxCol,
        ];
    }

    return ['sheets' => $sheets];
}
