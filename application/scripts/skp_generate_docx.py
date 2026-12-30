# -*- coding: utf-8 -*-
"""Generate laporan SKP Fungsional langsung dari template DOCX asli (format dipertahankan).

Pemakaian: python skp_generate_docx.py <template.docx> <config.json> <output.docx>

Yang diubah hanya:
- tanggal laporan, bulan, tahun, dan istilah periode (Bulanan/Triwulan/Tahunan) pada bagian non-Bab 3;
- isi Bab 3.1 Layanan IT (kegiatan sub A/B/C, Markdown dirapikan, rekap, dokumentasi foto 2 kolom);
- isi Bab 3.2 Pengelolaan Anggaran dengan MEMPERTAHANKAN contoh struktur template
  (judul Realisasi Anggaran Kegiatan, RINGKASAN REALISASI ANGGARAN + tabel, URAIAN PELAKSANAAN PER KEGIATAN).
"""
import sys
import os
import re
import copy
import json
import math
import datetime

from docx import Document
from docx.oxml.ns import qn
from docx.oxml import OxmlElement
from docx.text.paragraph import Paragraph
from docx.shared import Cm, Pt
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.enum.table import WD_TABLE_ALIGNMENT


MONTHS = r'(Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)'


def fix_mojibake(text):
    text = '' if text is None else str(text)
    repl = {
        'â€“': '–', 'â€”': '—', 'â€˜': '‘', 'â€™': '’',
        'â€œ': '“', 'â€\ufffd': '”', 'â€¦': '…', 'â€¢': '•',
        'â†’': '→', '\ufffd': '–',
    }
    for a, b in repl.items():
        text = text.replace(a, b)
    return text


def find_paragraph(doc, predicate):
    for p in doc.paragraphs:
        if predicate(p):
            return p
    return None


def remove_between(body, start_el, end_el):
    el = start_el.getnext()
    while el is not None and el is not end_el:
        nxt = el.getnext()
        if el.tag == qn('w:sectPr'):
            break
        body.remove(el)
        el = nxt


def first_rpr(el):
    for r in el.findall(qn('w:r')):
        rpr = r.find(qn('w:rPr'))
        if rpr is not None:
            return copy.deepcopy(rpr)
    return None


def set_run_flag(rpr, tag, on=True):
    existing = rpr.find(qn(tag))
    if existing is not None:
        rpr.remove(existing)
    if on:
        e = OxmlElement(tag)
        rpr.append(e)


def add_run_element(p_el, text, base_rpr, bold=False, italic=False, size_pt=None):
    r = OxmlElement('w:r')
    rpr = copy.deepcopy(base_rpr) if base_rpr is not None else OxmlElement('w:rPr')
    for tag in ('w:b', 'w:bCs', 'w:i', 'w:iCs'):
        ex = rpr.find(qn(tag))
        if ex is not None:
            rpr.remove(ex)
    if bold:
        set_run_flag(rpr, 'w:b')
        set_run_flag(rpr, 'w:bCs')
    if italic:
        set_run_flag(rpr, 'w:i')
        set_run_flag(rpr, 'w:iCs')
    if size_pt:
        for tag in ('w:sz', 'w:szCs'):
            ex = rpr.find(qn(tag))
            if ex is not None:
                rpr.remove(ex)
            e = OxmlElement(tag)
            e.set(qn('w:val'), str(int(round(size_pt * 2))))
            rpr.append(e)
    r.append(rpr)
    lines = str(text).split('\n')
    for i, line in enumerate(lines):
        if i > 0:
            r.append(OxmlElement('w:br'))
        t = OxmlElement('w:t')
        t.set(qn('xml:space'), 'preserve')
        t.text = line
        r.append(t)
    p_el.append(r)


def parse_inline(text):
    text = fix_mojibake(text)
    text = re.sub(r'\[([^\]]+)\]\((?:https?://)?[^)]+\)', r'\1', text)
    parts = re.split(r'(\*\*[^*]+\*\*|__[^_]+__|`[^`]+`|\*[^*\n]+\*)', text)
    segs = []
    for part in parts:
        if not part:
            continue
        b = False
        i = False
        t = part
        if part.startswith('**') and part.endswith('**') and len(part) > 4:
            t = part[2:-2]
            b = True
        elif part.startswith('__') and part.endswith('__') and len(part) > 4:
            t = part[2:-2]
            b = True
        elif part.startswith('`') and part.endswith('`') and len(part) > 2:
            t = part[1:-1]
        elif part.startswith('*') and part.endswith('*') and len(part) > 2:
            t = part[1:-1]
            i = True
        else:
            t = part.replace('**', '').replace('__', '')
        if t:
            segs.append({'text': t, 'bold': b, 'italic': i})
    return segs


def normalize_segments(content):
    if isinstance(content, str):
        return parse_inline(content)
    out = []
    for seg in content or []:
        if isinstance(seg, dict):
            out.append({'text': fix_mojibake(seg.get('text', '')), 'bold': bool(seg.get('bold')), 'italic': bool(seg.get('italic'))})
        elif seg:
            out.extend(parse_inline(str(seg)))
    return out


def parse_blocks(text):
    text = fix_mojibake(text).replace('\r\n', '\n').replace('\r', '\n')
    blocks = []
    para = []

    def flush():
        if para:
            p = ' '.join(x.strip() for x in para).strip()
            para.clear()
            if p:
                blocks.append(('paragraph', 0, parse_inline(p)))

    for raw in text.split('\n'):
        line = raw.rstrip()
        s = line.strip()
        if not s:
            flush()
            continue
        if s.startswith('```'):
            flush()
            continue
        m = re.match(r'^#{1,6}\s+(.+)$', s)
        if m:
            flush()
            blocks.append(('heading', 0, parse_inline(m.group(1))))
            continue
        m = re.match(r'^([ \t]*)([-*•])\s+(.+)$', line)
        if m:
            flush()
            indent = len(m.group(1).replace('\t', '    '))
            blocks.append(('bullet', min(2, indent // 2), parse_inline(m.group(3))))
            continue
        m = re.match(r'^([ \t]*)(\d+)[.)]\s+(.+)$', line)
        if m:
            flush()
            indent = len(m.group(1).replace('\t', '    '))
            blocks.append(('numbered', min(2, indent // 2), parse_inline(m.group(3))))
            continue
        if re.match(r'^[-_=]{3,}$', s):
            flush()
            continue
        if re.match(r'^\*\*[^*]+\*\*$', s) and len(s) <= 160:
            flush()
            blocks.append(('heading', 0, parse_inline(s)))
            continue
        para.append(s)
    flush()
    return blocks


def build_para(tpl_el, content, force_bold=False, italic_all=False, align=None, size_pt=None):
    el = copy.deepcopy(tpl_el)
    for child in list(el):
        if child.tag != qn('w:pPr'):
            el.remove(child)
    ppr = el.find(qn('w:pPr'))
    if align:
        if ppr is None:
            ppr = OxmlElement('w:pPr')
            el.insert(0, ppr)
        jc = ppr.find(qn('w:jc'))
        if jc is None:
            jc = OxmlElement('w:jc')
            ppr.append(jc)
        jc.set(qn('w:val'), align)
    rpr = first_rpr(tpl_el)
    for seg in normalize_segments(content):
        add_run_element(el, seg['text'], rpr, bold=seg['bold'] or force_bold, italic=seg['italic'] or italic_all, size_pt=size_pt)
    return el


def make_manual_list_para(body_tpl, segs, ordered=False, level=0, number=1):
    """Paragraf daftar manual (bullet/angka) agar penomoran tidak melanjutkan list template."""
    el = copy.deepcopy(body_tpl)
    for child in list(el):
        if child.tag != qn('w:pPr'):
            el.remove(child)
    ppr = el.find(qn('w:pPr'))
    if ppr is None:
        ppr = OxmlElement('w:pPr')
        el.insert(0, ppr)
    for tag in ('w:numPr', 'w:ind'):
        for node in ppr.findall(qn(tag)):
            ppr.remove(node)
    ind = OxmlElement('w:ind')
    left = 420 + min(level, 2) * 420
    ind.set(qn('w:left'), str(left))
    ind.set(qn('w:hanging'), '300')
    ppr.append(ind)
    rpr = first_rpr(body_tpl)
    prefix = (str(number) + '.') if ordered else ('•' if level == 0 else '–')
    r = OxmlElement('w:r')
    rpr_copy = copy.deepcopy(rpr) if rpr is not None else OxmlElement('w:rPr')
    r.append(rpr_copy)
    t = OxmlElement('w:t')
    t.set(qn('xml:space'), 'preserve')
    t.text = prefix
    r.append(t)
    r.append(OxmlElement('w:tab'))
    el.append(r)
    for seg in segs:
        add_run_element(el, seg['text'], rpr, bold=seg.get('bold'), italic=seg.get('italic'))
    return el


def insert_blocks(cur, blocks, body_tpl, bullet_tpl=None, num_tpl=None):
    num_counters = {}
    last_kind = None
    for kind, level, segs in blocks:
        if kind == 'bullet':
            el = make_manual_list_para(body_tpl, segs, ordered=False, level=level)
            num_counters.pop(level, None)
        elif kind == 'numbered':
            num_counters[level] = num_counters.get(level, 0) + 1 if last_kind == 'numbered' else 1
            el = make_manual_list_para(body_tpl, segs, ordered=True, level=level, number=num_counters[level])
        elif kind == 'heading':
            el = build_para(body_tpl, segs, force_bold=True)
            num_counters = {}
        else:
            el = build_para(body_tpl, segs)
            num_counters = {}
        last_kind = kind
        cur.addnext(el)
        cur = el
    return cur


def keep_next(el, doc):
    try:
        Paragraph(el, doc).paragraph_format.keep_with_next = True
    except Exception:
        pass


def cant_split_rows(tbl):
    try:
        for tr in tbl._tbl.findall(qn('w:tr')):
            trPr = tr.find(qn('w:trPr'))
            if trPr is None:
                trPr = OxmlElement('w:trPr')
                tr.insert(0, trPr)
            if trPr.find(qn('w:cantSplit')) is None:
                trPr.append(OxmlElement('w:cantSplit'))
    except Exception:
        pass


def insert_text_para(cur, tpl_el, text, bold=False, italic=False, align=None, size_pt=None):
    el = build_para(tpl_el, text, force_bold=bold, italic_all=italic, align=align, size_pt=size_pt)
    cur.addnext(el)
    return el


def no_borders_table(table):
    tblPr = table._tbl.tblPr
    borders = OxmlElement('w:tblBorders')
    for edge in ('top', 'left', 'bottom', 'right', 'insideH', 'insideV'):
        el = OxmlElement('w:' + edge)
        el.set(qn('w:val'), 'nil')
        borders.append(el)
    tblPr.append(borders)


def insert_photo_table(doc, anchor_el, photos, captions_title='Dokumentasi Kegiatan'):
    valid = []
    for ph in photos or []:
        path = str((ph or {}).get('file') or '').strip()
        if path and os.path.isfile(path):
            valid.append({'file': path, 'judul': str((ph or {}).get('judul') or '').strip()})
    if not valid:
        return anchor_el
    rows = int(math.ceil(len(valid) / 2.0))
    table = doc.add_table(rows=rows, cols=2)
    table.alignment = WD_TABLE_ALIGNMENT.CENTER
    try:
        table.autofit = False
    except Exception:
        pass
    no_borders_table(table)
    cant_split_rows(table)
    from docx.image.image import Image as DocxImage
    for idx, ph in enumerate(valid):
        r = idx // 2
        c = idx % 2
        cell = table.cell(r, c)
        try:
            cell.width = Cm(7.9)
        except Exception:
            pass
        p = cell.paragraphs[0]
        p.alignment = WD_ALIGN_PARAGRAPH.CENTER
        try:
            im = DocxImage.from_file(ph['file'])
            ratio = float(im.px_width) / float(im.px_height) if im.px_height else 1.4
            max_w = 7.0
            max_h = 5.6
            w = min(max_w, max_h * ratio)
            run = p.add_run()
            run.add_picture(ph['file'], width=Cm(w))
        except Exception:
            try:
                run = p.add_run()
                run.add_picture(ph['file'], width=Cm(4.0))
            except Exception:
                p.add_run('[Foto tidak dapat dimuat]')
        cap = cell.add_paragraph()
        cap.alignment = WD_ALIGN_PARAGRAPH.CENTER
        cap_run = cap.add_run('Gambar: ' + (ph['judul'] or captions_title))
        cap_run.italic = True
        cap_run.font.size = Pt(9)
        cap_run.font.name = 'Tahoma'
    # pindahkan tabel ke posisi anchor
    tbl_el = table._tbl
    anchor_el.addnext(tbl_el)
    return tbl_el


def replace_regex_paragraph(p, pattern, repl):
    changed = False
    for r in p.runs:
        new = pattern.sub(repl, r.text)
        if new != r.text:
            r.text = new
            changed = True
    if not changed:
        full = ''.join(r.text for r in p.runs)
        new = pattern.sub(repl, full)
        if new != full and p.runs:
            p.runs[0].text = new
            for r in p.runs[1:]:
                r.text = ''


def replace_literal_paragraph(p, old, new):
    if not old or old == new:
        return
    if old not in p.text:
        return
    replace_regex_paragraph(p, re.compile(re.escape(old)), lambda m: new)


def adapt_existing(doc, cfg):
    bulan = cfg.get('bulan_nama') or 'Desember'
    tahun = str(cfg.get('tahun') or '2026')
    jenis = cfg.get('jenis') or 'bulanan'
    jenis_title = cfg.get('jenis_title') or ('BULANAN' if jenis == 'bulanan' else ('TRIWULANAN' if jenis == 'triwulan' else 'TAHUNAN'))
    jenis_adj = cfg.get('jenis_adj') or ('bulanan' if jenis == 'bulanan' else ('triwulanan' if jenis == 'triwulan' else 'tahunan'))
    roman = cfg.get('triwulan_romawi') or ''
    tanggal = cfg.get('tanggal_laporan') or ('01 ' + bulan + ' ' + tahun)
    month_pat = re.compile(r'\b' + MONTHS + r'\b')

    def each_paragraph(container):
        for p in container.paragraphs:
            yield p
        for tbl in container.tables:
            for row in tbl.rows:
                for cell in row.cells:
                    for p in each_paragraph(cell):
                        yield p

    for p in list(each_paragraph(doc)):
        txt = p.text.strip()
        if not txt:
            continue
        if txt.startswith('Gorontalo,') and len(txt) < 90:
            if p.runs:
                p.runs[0].text = 'Gorontalo, ' + tanggal
                for r in p.runs[1:]:
                    r.text = ''
            else:
                p.add_run('Gorontalo, ' + tanggal)
            continue
        # ganti karakter rusak
        for r in p.runs:
            if '\ufffd' in r.text:
                r.text = r.text.replace('\ufffd', '–')
        if '2026' in p.text:
            replace_regex_paragraph(p, re.compile(r'2026'), tahun)
        if month_pat.search(p.text):
            replace_regex_paragraph(p, month_pat, lambda m: bulan)

    # Penyesuaian istilah periode (setelah bulan & tahun diganti)
    for p in list(each_paragraph(doc)):
        if not p.text.strip():
            continue
        replace_literal_paragraph(p, 'LAPORAN KINERJA BULANAN', 'LAPORAN KINERJA ' + jenis_title)
        replace_literal_paragraph(p, 'Laporan bulanan', 'Laporan ' + jenis_adj)
        replace_literal_paragraph(p, 'laporan bulanan', 'laporan ' + jenis_adj)
        replace_literal_paragraph(p, 'kegiatan bulanan', 'kegiatan ' + jenis_adj)
        if jenis == 'triwulan':
            replace_literal_paragraph(p, 'laporan bulan ' + bulan + ' Tahun ' + tahun, 'laporan Triwulan ' + roman + ' Tahun ' + tahun)
            replace_literal_paragraph(p, 'penyusunan laporan bulan ' + bulan + ' ini', 'penyusunan laporan Triwulan ' + roman + ' ini')
            replace_literal_paragraph(p, 'selama bulan ' + bulan + ' ' + tahun, 'selama Triwulan ' + roman + ' Tahun ' + tahun)
            replace_literal_paragraph(p, 'selama bulan ' + bulan, 'selama Triwulan ' + roman + ' Tahun ' + tahun)
            replace_literal_paragraph(p, 'bulan ' + bulan + ' Tahun ' + tahun, 'Triwulan ' + roman + ' Tahun ' + tahun)
            replace_literal_paragraph(p, 'bulan ' + bulan, 'Triwulan ' + roman + ' Tahun ' + tahun)
        elif jenis == 'tahunan':
            replace_literal_paragraph(p, 'laporan bulan ' + bulan + ' Tahun ' + tahun, 'laporan Tahun ' + tahun)
            replace_literal_paragraph(p, 'penyusunan laporan bulan ' + bulan + ' ini', 'penyusunan laporan tahunan ini')
            replace_literal_paragraph(p, 'selama bulan ' + bulan + ' ' + tahun, 'selama Tahun ' + tahun)
            replace_literal_paragraph(p, 'selama bulan ' + bulan, 'selama Tahun ' + tahun)
            replace_literal_paragraph(p, 'bulan ' + bulan + ' Tahun ' + tahun, 'Tahun ' + tahun)
            replace_literal_paragraph(p, 'bulan ' + bulan, 'Tahun ' + tahun)
        replace_literal_paragraph(p, 'Laporan Bulan ' + bulan + ' Tahun ' + tahun, 'Laporan ' + (cfg.get('periode_label') or ''))


def set_cell_text_xml(tr_el, texts):
    tcs = tr_el.findall(qn('w:tc'))
    for tc, txt in zip(tcs, texts):
        ps = tc.findall(qn('w:p'))
        if not ps:
            continue
        p = ps[0]
        for extra in ps[1:]:
            tc.remove(extra)
        rpr = first_rpr(p)
        for child in list(p):
            if child.tag != qn('w:pPr'):
                p.remove(child)
        add_run_element(p, str(txt), rpr)


def set_cell_text(cell, text):
    p = cell.paragraphs[0]
    for extra in cell.paragraphs[1:]:
        extra._p.getparent().remove(extra._p)
    rpr = first_rpr(p._p)
    for child in list(p._p):
        if child.tag != qn('w:pPr'):
            p._p.remove(child)
    add_run_element(p._p, str(text), rpr)


def hitung_kata(n):
    m = {1: 'satu', 2: 'dua', 3: 'tiga', 4: 'empat', 5: 'lima', 6: 'enam', 7: 'tujuh', 8: 'delapan', 9: 'sembilan', 10: 'sepuluh', 11: 'sebelas', 12: 'dua belas'}
    return m.get(int(n), str(n))


def main():
    try:
        sys.stdout.reconfigure(encoding='utf-8', errors='replace')
    except Exception:
        pass
    if len(sys.argv) < 4:
        print(json.dumps({'ok': False, 'error': 'Argumen tidak lengkap.'}))
        return 1
    template_path, config_path, output_path = sys.argv[1], sys.argv[2], sys.argv[3]
    try:
        with open(config_path, 'r', encoding='utf-8') as f:
            cfg = json.load(f)
        doc = Document(template_path)
        body = doc.element.body

        p_it = find_paragraph(doc, lambda p: p.text.strip() == '3.1 Layanan IT')
        p_ang = find_paragraph(doc, lambda p: p.text.strip().startswith('3.2 Pelaksanaan Pengelolaan Anggaran'))
        p_end = find_paragraph(doc, lambda p: p.text.strip() == 'PENUTUP')
        if p_it is None or p_ang is None or p_end is None:
            raise ValueError('Judul standar Bab 3 tidak ditemukan pada template DOCX.')

        p_bab3_intro = None
        p_ringkasan = find_paragraph(doc, lambda p: p.text.strip() == 'RINGKASAN REALISASI ANGGARAN')
        p_uraian = find_paragraph(doc, lambda p: p.text.strip() == 'URAIAN PELAKSANAAN PER KEGIATAN')
        p_ang_intro_heads = []
        for p in doc.paragraphs:
            t = p.text.strip().lower()
            if 'realisasi anggaran kegiatan' == t:
                p_ang_intro_heads.append(p)
        p104 = None
        p105 = None
        for p in doc.paragraphs:
            tx = p.text.strip()
            if tx.startswith('Sehubungan dengan penugasan sebagai Pemegang Uang Muka'):
                p104 = p
            elif tx.startswith('Laporan ini merupakan pemutakhiran'):
                p105 = p

        # template elemen sebelum dimodifikasi
        handled = []
        def grab(pred):
            for p in doc.paragraphs:
                if id(p._p) in handled:
                    continue
                if pred(p):
                    handled.append(id(p._p))
                    return copy.deepcopy(p._p)
            return None
        body_tpl = grab(lambda p: p.text.strip().startswith('Layanan Teknologi Informasi (IT) diberikan'))
        if body_tpl is None:
            sub_fallback = find_paragraph(doc, lambda p: p.text.strip() == 'Sosialisasi Aplikasi e-Banper')
            body_tpl = copy.deepcopy(sub_fallback._p) if sub_fallback is not None else copy.deepcopy(p_it._p)
            for child in list(body_tpl):
                if child.tag != qn('w:pPr'):
                    body_tpl.remove(child)
        sub_tpl = grab(lambda p: p.text.strip() == 'Sosialisasi Aplikasi e-Banper')
        if sub_tpl is None:
            sub_tpl = copy.deepcopy(p_it._p)
        bullet_tpl = grab(lambda p: p.style is not None and p.style.name == 'List Paragraph' and p.text.strip() == 'Sistem Informasi dan Multimedia')
        if bullet_tpl is None:
            bullet_tpl = copy.deepcopy(body_tpl)
            ppr = bullet_tpl.find(qn('w:pPr'))
            if ppr is not None:
                ind = OxmlElement('w:ind')
                ind.set(qn('w:left'), '720')
                ind.set(qn('w:hanging'), '360')
                ppr.append(ind)
        num_tpl = grab(lambda p: p.style is not None and p.style.name == 'List Paragraph' and 'Sebagai bahan evaluasi' in p.text)
        if num_tpl is None:
            num_tpl = copy.deepcopy(bullet_tpl)

        # ---------- 1. Adaptasi teks template (non-Bab 3) ----------
        adapt_existing(doc, cfg)

        # ---------- 2. Bab 3.1 Layanan IT ----------
        remove_between(body, p_it._p, p_ang._p)
        cur = p_it._p
        period_phrase = cfg.get('periode_label') or ''
        if cfg.get('jenis') == 'bulanan':
            period_phrase = 'bulan ' + (cfg.get('bulan_nama') or '') + ' ' + str(cfg.get('tahun') or '')
        intro = 'Pada ' + period_phrase + ', kegiatan Layanan IT dilaksanakan untuk mendukung kelancaran operasional, pemeliharaan sistem, dan layanan teknologi informasi di lingkungan Balai Besar Penerapan Modernisasi Pertanian Gorontalo.'
        cur = insert_text_para(cur, body_tpl, intro)

        def letter(idx):
            out = ''
            n = int(idx)
            while True:
                out = chr(65 + (n % 26)) + out
                n = n // 26 - 1
                if n < 0:
                    break
            return out

        entries = cfg.get('layanan_it') or []
        letter_idx = 0
        all_photos = []
        for entry in entries:
            if not isinstance(entry, dict):
                continue
            judul = fix_mojibake(str(entry.get('judul') or '').strip())
            isi = str(entry.get('isi') or '')
            fotos = entry.get('fotos') if isinstance(entry.get('fotos'), list) else []
            if not judul and not isi.strip() and not fotos:
                continue
            if not judul:
                judul = 'Kegiatan Layanan IT'
            cur = insert_text_para(cur, sub_tpl, letter(letter_idx) + '. ' + judul, bold=True)
            keep_next(cur, doc)
            letter_idx += 1
            blocks = parse_blocks(isi)
            if blocks:
                cur = insert_blocks(cur, blocks, body_tpl, bullet_tpl, num_tpl)
            for ph in fotos:
                if isinstance(ph, dict):
                    all_photos.append({'file': ph.get('file'), 'judul': judul})

        extra_it = cfg.get('extra_it') if isinstance(cfg.get('extra_it'), list) else []
        if extra_it:
            cur = insert_text_para(cur, sub_tpl, letter(letter_idx) + '. Laporan Sumber', bold=True)
            keep_next(cur, doc)
            letter_idx += 1
            for ptxt in extra_it:
                cur = insert_blocks(cur, parse_blocks(str(ptxt)), body_tpl, bullet_tpl, num_tpl)

        recap = cfg.get('recap') if isinstance(cfg.get('recap'), dict) else {}
        recap_lines = recap.get('lines') if isinstance(recap.get('lines'), list) else []
        if recap.get('include') and recap_lines:
            cur = insert_text_para(cur, sub_tpl, 'Rekap Aktivitas Aplikasi SIPAGU dan AgroTrace', bold=True)
            keep_next(cur, doc)
            note = 'Rekap otomatis data aplikasi SIPAGU dan AgroTrace untuk periode ' + (cfg.get('periode_label_cap') or period_phrase) + ':'
            cur = insert_text_para(cur, body_tpl, note)
            keep_next(cur, doc)
            for line in recap_lines:
                line = fix_mojibake(str(line).strip())
                if not line:
                    continue
                el = make_manual_list_para(body_tpl, parse_inline(line), ordered=False, level=0)
                cur.addnext(el)
                cur = el

        if all_photos:
            cur = insert_text_para(cur, sub_tpl, 'Dokumentasi Kegiatan Layanan IT', bold=True)
            keep_next(cur, doc)
            cur = insert_photo_table(doc, cur, all_photos, 'Dokumentasi Kegiatan Layanan IT')

        # ---------- 3. Bab 3.2 Pelaksanaan Pengelolaan Anggaran (pertahankan contoh template) ----------
        ang = cfg.get('anggaran') if isinstance(cfg.get('anggaran'), dict) else {}
        items = ang.get('items') if isinstance(ang.get('items'), list) else []
        extra_ang = ang.get('extra') if isinstance(ang.get('extra'), list) else []
        count = len(items)
        kata = ('beberapa kegiatan' if count == 0 else ('kegiatan' if count == 1 else hitung_kata(count) + ' kegiatan'))
        for p in (p104, p105):
            if p is not None:
                if count > 0:
                    replace_literal_paragraph(p, 'ketiga kegiatan', kata)
                # pastikan karakter rusak diganti
                for r in p.runs:
                    if '\ufffd' in r.text:
                        r.text = r.text.replace('\ufffd', '–')

        # tabel ringkasan: pertahankan header & format baris contoh
        tbl = None
        for t in doc.tables:
            if len(t.columns) == 5 and 'Realisasi Sebelumnya' in ' '.join(c.text for c in t.rows[0].cells):
                tbl = t
                break
        if p_ringkasan is not None:
            keep_next(p_ringkasan._p, doc)
        if p_uraian is not None:
            keep_next(p_uraian._p, doc)
        for hp in p_ang_intro_heads:
            keep_next(hp._p, doc)
        if tbl is not None and items:
            trs = tbl._tbl.findall(qn('w:tr'))
            model_tr = copy.deepcopy(trs[1]) if len(trs) > 1 else copy.deepcopy(trs[0])
            for tr in trs[1:]:
                tbl._tbl.remove(tr)
            for i, it in enumerate(items):
                tr_new = copy.deepcopy(model_tr)
                set_cell_text_xml(tr_new, [
                    str(i + 1),
                    fix_mojibake(str(it.get('nama') or '')),
                    fix_mojibake(str(it.get('realisasi_sebelumnya') or '—')),
                    fix_mojibake(str(it.get('realisasi_terbaru') or '—')),
                    fix_mojibake(str(it.get('status') or '—')),
                ])
                tbl._tbl.append(tr_new)
            cant_split_rows(tbl)

        # uraian pelaksanaan per kegiatan
        ang_photos = []
        for e in (ang.get('entries') if isinstance(ang.get('entries'), list) else []):
            if isinstance(e, dict) and isinstance(e.get('fotos'), list):
                for ph in e['fotos']:
                    if isinstance(ph, dict):
                        ang_photos.append({'file': ph.get('file'), 'judul': ph.get('judul') or ''})

        if p_uraian is not None:
            if items or extra_ang or ang_photos:
                remove_between(body, p_uraian._p, p_end._p)
                cur = p_uraian._p
                letter_idx = 0
                for it in items:
                    nama = fix_mojibake(str(it.get('nama') or 'Kegiatan').strip()) or 'Kegiatan'
                    latest = fix_mojibake(str(it.get('realisasi_terbaru') or '—'))
                    status = fix_mojibake(str(it.get('status') or '—'))
                    uraian = str(it.get('uraian') or '')
                    cur = insert_text_para(cur, sub_tpl, letter(letter_idx) + '. ' + nama, bold=True)
                    keep_next(cur, doc)
                    letter_idx += 1
                    lead_segs = [{'text': 'Realisasi anggaran kegiatan ini mencapai ', 'bold': False, 'italic': False}]
                    if latest and latest != '—':
                        lead_segs.append({'text': latest, 'bold': True, 'italic': False})
                        if status and status != '—':
                            lead_segs.append({'text': ' dengan status ', 'bold': False, 'italic': False})
                            lead_segs.append({'text': status, 'bold': True, 'italic': False})
                        lead_segs.append({'text': '.', 'bold': False, 'italic': False})
                    else:
                        lead_segs = [{'text': 'Uraian realisasi anggaran kegiatan:', 'bold': False, 'italic': False}]
                    el = build_para(body_tpl, lead_segs)
                    cur.addnext(el)
                    cur = el
                    if uraian.strip():
                        cur = insert_blocks(cur, parse_blocks(uraian), body_tpl, bullet_tpl, num_tpl)
                if extra_ang:
                    cur = insert_text_para(cur, sub_tpl, letter(letter_idx) + '. Laporan Sumber', bold=True)
                    keep_next(cur, doc)
                    letter_idx += 1
                    for ptxt in extra_ang:
                        cur = insert_blocks(cur, parse_blocks(str(ptxt)), body_tpl, bullet_tpl, num_tpl)
                if ang_photos:
                    cur = insert_text_para(cur, sub_tpl, 'Dokumentasi Kegiatan Pengelolaan Anggaran', bold=True)
                    keep_next(cur, doc)
                    insert_photo_table(doc, cur, ang_photos, 'Dokumentasi Kegiatan Pengelolaan Anggaran')

        # ---------- 4. Simpan ----------
        out_dir = os.path.dirname(output_path)
        if out_dir and not os.path.isdir(out_dir):
            os.makedirs(out_dir, exist_ok=True)
        doc.core_properties.modified = datetime.datetime.now()
        doc.save(output_path)

        check = Document(output_path)
        texts = [p.text.strip() for p in check.paragraphs if p.text.strip()]
        all_text = '\n'.join(texts)
        has_it = any(t == '3.1 Layanan IT' for t in texts)
        has_ang = any(t.startswith('3.2 Pelaksanaan Pengelolaan Anggaran') for t in texts) or any('3.2 Pelaksanaan Pengelolaan Anggaran' in t for t in texts)
        print(json.dumps({
            'ok': True,
            'output': output_path,
            'layanan_it_items': len(entries),
            'anggaran_items': len(items),
            'photos': len(check.inline_shapes),
            'tables': len(check.tables),
            'has_headings': bool(has_it and any('Pelaksanaan Pengelolaan Anggaran' in t for t in texts)),
            'has_ringkasan': any('RINGKASAN REALISASI ANGGARAN' in t for t in texts),
            'has_uraian': any('URAIAN PELAKSANAAN PER KEGIATAN' in t for t in texts),
            'has_recap': 'Rekap Aktivitas Aplikasi SIPAGU dan AgroTrace' in all_text,
            'jenis': cfg.get('jenis'),
            'periode_label': cfg.get('periode_label'),
        }, ensure_ascii=False))
        return 0
    except Exception as e:
        print(json.dumps({'ok': False, 'error': str(e)}, ensure_ascii=False))
        return 1


if __name__ == '__main__':
    sys.exit(main())
