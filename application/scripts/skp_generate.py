# -*- coding: utf-8 -*-
"""Generate laporan bulanan SKP Fungsional dari template DOCX.

Pemakaian: python skp_generate.py <template.docx> <config.json> <output.docx>

Yang diubah hanya:
- tanggal laporan, nama bulan, dan tahun pada bagian di luar Bab 3;
- isi Bab 3.1 Layanan IT dan Bab 3.2 Pelaksanaan Pengelolaan Anggaran.
Judul standar 3.1 Layanan IT dan 3.2 Pelaksanaan Pengelolaan Anggaran serta
seluruh bagian lain template dipertahankan.
"""
import sys
import os
import re
import copy
import json
import datetime

from docx import Document
from docx.oxml.ns import qn
from docx.oxml import OxmlElement
from docx.text.paragraph import Paragraph
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.shared import Cm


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


def make_run_element(text, rpr_template):
    r = OxmlElement('w:r')
    if rpr_template is not None:
        r.append(copy.deepcopy(rpr_template))
    lines = str(text).split('\n')
    for idx, line in enumerate(lines):
        if idx > 0:
            r.append(OxmlElement('w:br'))
        t = OxmlElement('w:t')
        t.set(qn('xml:space'), 'preserve')
        t.text = line
        r.append(t)
    return r


def first_run_rpr(p_el):
    for r in p_el.findall(qn('w:r')):
        rpr = r.find(qn('w:rPr'))
        if rpr is not None:
            return rpr
    return None


def make_body_paragraph(template_el, text):
    new_p = copy.deepcopy(template_el)
    for child in list(new_p):
        if child.tag != qn('w:pPr'):
            new_p.remove(child)
    rpr = first_run_rpr(template_el)
    new_p.append(make_run_element(text, rpr))
    return new_p


def insert_paragraphs(anchor_el, template_el, paragraphs):
    cur = anchor_el
    for text in paragraphs:
        text = str(text or '').strip()
        if not text:
            continue
        new_p = make_body_paragraph(template_el, text)
        cur.addnext(new_p)
        cur = new_p
    return cur


def add_text_paragraph(doc, anchor_el, template_el, text, bold=False, italic=False, center=False):
    new_p = make_body_paragraph(template_el, text)
    anchor_el.addnext(new_p)
    para = Paragraph(new_p, doc)
    if center:
        para.alignment = WD_ALIGN_PARAGRAPH.CENTER
    if bold or italic:
        for r in para.runs:
            if bold:
                r.bold = True
            if italic:
                r.italic = True
    return new_p


def insert_photos(doc, anchor_el, template_el, photos, heading):
    cur = anchor_el
    valid = []
    for ph in photos or []:
        path = str((ph or {}).get('file') or '').strip()
        if path and os.path.isfile(path):
            valid.append({'file': path, 'judul': str((ph or {}).get('judul') or '').strip()})
    if not valid:
        return cur
    cur = add_text_paragraph(doc, cur, template_el, heading, bold=True)
    added = 0
    for ph in valid:
        try:
            new_p = copy.deepcopy(template_el)
            for child in list(new_p):
                if child.tag != qn('w:pPr'):
                    new_p.remove(child)
            cur.addnext(new_p)
            para = Paragraph(new_p, doc)
            para.alignment = WD_ALIGN_PARAGRAPH.CENTER
            run = para.add_run()
            run.add_picture(ph['file'], width=Cm(11.5))
            cur = new_p
            caption = ('Gambar: ' + ph['judul']) if ph['judul'] else 'Dokumentasi Kegiatan'
            cur = add_text_paragraph(doc, cur, template_el, caption, italic=True, center=True)
            added += 1
        except Exception:
            # Lewati foto yang gagal disematkan tanpa menggagalkan seluruh dokumen.
            continue
    return cur


def set_paragraph_text(p, text):
    if p.runs:
        p.runs[0].text = text
        for r in p.runs[1:]:
            r.text = ''
    else:
        p.add_run(text)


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
        bulan_nama = str(cfg.get('bulan_nama') or '').strip()
        tahun = str(cfg.get('tahun') or '').strip()
        jenis = str(cfg.get('jenis') or 'bulanan').strip().lower()
        if jenis not in ('bulanan', 'triwulan', 'tahunan'):
            jenis = 'bulanan'
        jenis_title = str(cfg.get('jenis_title') or ('BULANAN' if jenis == 'bulanan' else ('TRIWULANAN' if jenis == 'triwulan' else 'TAHUNAN'))).strip()
        jenis_adj = str(cfg.get('jenis_adj') or ('bulanan' if jenis == 'bulanan' else ('triwulanan' if jenis == 'triwulan' else 'tahunan'))).strip()
        periode_label = str(cfg.get('periode_label') or '').strip()
        if not periode_label:
            if jenis == 'triwulan':
                periode_label = 'Triwulan ' + str(cfg.get('triwulan_romawi') or '') + ' Tahun ' + tahun
            elif jenis == 'tahunan':
                periode_label = 'Tahun ' + tahun
            else:
                periode_label = 'Bulan ' + bulan_nama + ' Tahun ' + tahun
        triwulan_romawi = str(cfg.get('triwulan_romawi') or '').strip()
        tanggal_laporan = str(cfg.get('tanggal_laporan') or '').strip()
        paragraphs_it = [str(x).strip() for x in (cfg.get('layanan_it') or []) if str(x).strip()]
        paragraphs_anggaran = [str(x).strip() for x in (cfg.get('pengelolaan_anggaran') or []) if str(x).strip()]
        photos_it = cfg.get('foto_layanan_it') or []
        photos_anggaran = cfg.get('foto_anggaran') or []
        if not bulan_nama or not tahun:
            raise ValueError('Bulan/tahun laporan tidak lengkap.')
        if not paragraphs_it:
            paragraphs_it = ['Tidak ada catatan kegiatan Layanan IT pada periode ini.']
        if not paragraphs_anggaran:
            paragraphs_anggaran = ['Tidak ada catatan kegiatan pengelolaan anggaran pada periode ini.']

        doc = Document(template_path)
        body = doc.element.body

        p_it = find_paragraph(doc, lambda p: p.text.strip() == '3.1 Layanan IT')
        p_ang = find_paragraph(doc, lambda p: p.text.strip() == '3.2 Pelaksanaan Pengelolaan Anggaran')
        p_end = find_paragraph(doc, lambda p: p.text.strip() == 'PENUTUP')
        if p_it is None or p_ang is None or p_end is None:
            raise ValueError('Judul standar Bab 3 (3.1 Layanan IT / 3.2 Pelaksanaan Pengelolaan Anggaran) tidak ditemukan di template.')

        # Template paragraf isi: ambil dari paragraf body Normal di bawah 3.1 (sebelum dihapus).
        body_template = None
        el = p_it._p.getnext()
        while el is not None and el is not p_ang._p:
            if el.tag == qn('w:p'):
                txt = ''.join(t.text or '' for t in el.iter(qn('w:t'))).strip()
                if len(txt) > 120:
                    body_template = copy.deepcopy(el)
                    break
            el = el.getnext()
        if body_template is None:
            body_template = copy.deepcopy(p_it._p)
            for child in list(body_template):
                if child.tag != qn('w:pPr'):
                    body_template.remove(child)

        # Hapus isi lama di bawah kedua heading standar (termasuk tabel lama).
        remove_between(body, p_it._p, p_ang._p)
        remove_between(body, p_ang._p, p_end._p)

        # Perbarui tanggal laporan, bulan, dan tahun pada bagian lain dokumen.
        month_pat = re.compile(r'\b(Januari|Februari|Maret|April|Mei|Juni|Juli|Agustus|September|Oktober|November|Desember)\b')
        for p in doc.paragraphs:
            txt = p.text.strip()
            if txt.startswith('Gorontalo,') and len(txt) < 80:
                set_paragraph_text(p, 'Gorontalo, ' + (tanggal_laporan or ('01 ' + bulan_nama + ' ' + tahun)))
                continue
            if '2026' in p.text:
                replace_regex_paragraph(p, re.compile(r'2026'), tahun)
            if month_pat.search(p.text):
                replace_regex_paragraph(p, month_pat, lambda m: bulan_nama)

        # Penyesuaian istilah periode untuk Bulanan / Triwulan / Tahunan.
        for p in doc.paragraphs:
            if not p.text.strip():
                continue
            replace_literal_paragraph(p, 'LAPORAN KINERJA BULANAN', 'LAPORAN KINERJA ' + jenis_title)
            replace_literal_paragraph(p, 'Laporan bulanan', 'Laporan ' + jenis_adj)
            replace_literal_paragraph(p, 'laporan bulanan', 'laporan ' + jenis_adj)
            replace_literal_paragraph(p, 'kegiatan bulanan', 'kegiatan ' + jenis_adj)
            if jenis == 'triwulan':
                replace_literal_paragraph(p, 'laporan bulan ' + bulan_nama + ' Tahun ' + tahun, 'laporan Triwulan ' + triwulan_romawi + ' Tahun ' + tahun)
                replace_literal_paragraph(p, 'penyusunan laporan bulan ' + bulan_nama + ' ini', 'penyusunan laporan Triwulan ' + triwulan_romawi + ' ini')
                replace_literal_paragraph(p, 'selama bulan ' + bulan_nama + ' ' + tahun, 'selama Triwulan ' + triwulan_romawi + ' Tahun ' + tahun)
                replace_literal_paragraph(p, 'selama bulan ' + bulan_nama, 'selama Triwulan ' + triwulan_romawi + ' Tahun ' + tahun)
            elif jenis == 'tahunan':
                replace_literal_paragraph(p, 'laporan bulan ' + bulan_nama + ' Tahun ' + tahun, 'laporan Tahun ' + tahun)
                replace_literal_paragraph(p, 'penyusunan laporan bulan ' + bulan_nama + ' ini', 'penyusunan laporan tahunan ini')
                replace_literal_paragraph(p, 'selama bulan ' + bulan_nama + ' ' + tahun, 'selama Tahun ' + tahun)
                replace_literal_paragraph(p, 'selama bulan ' + bulan_nama, 'selama Tahun ' + tahun)
            replace_literal_paragraph(p, 'Laporan Bulan ' + bulan_nama + ' Tahun ' + tahun, 'Laporan ' + periode_label)

        # Sisipkan paragraf hasil olahan AI di bawah masing-masing heading standar.
        last_it = insert_paragraphs(p_it._p, body_template, paragraphs_it)
        insert_photos(doc, last_it, body_template, photos_it, 'Dokumentasi Kegiatan Layanan IT')
        last_ang = insert_paragraphs(p_ang._p, body_template, paragraphs_anggaran)
        insert_photos(doc, last_ang, body_template, photos_anggaran, 'Dokumentasi Kegiatan Pelaksanaan Pengelolaan Anggaran')

        out_dir = os.path.dirname(output_path)
        if out_dir and not os.path.isdir(out_dir):
            os.makedirs(out_dir, exist_ok=True)
        doc.core_properties.modified = datetime.datetime.now()
        doc.save(output_path)

        # Sanity check hasil simpan.
        check = Document(output_path)
        texts = [p.text.strip() for p in check.paragraphs if p.text.strip()]
        has_it = any(t == '3.1 Layanan IT' for t in texts)
        has_ang = any(t == '3.2 Pelaksanaan Pengelolaan Anggaran' for t in texts)
        old_marker_gone = not any('Sosialisasi Aplikasi e-Banper' in t for t in texts)
        print(json.dumps({
            'ok': True,
            'output': output_path,
            'layanan_it_paragraphs': len(paragraphs_it),
            'anggaran_paragraphs': len(paragraphs_anggaran),
            'photos': len(check.inline_shapes),
            'has_headings': bool(has_it and has_ang),
            'old_sample_removed': old_marker_gone,
            'jenis': jenis,
            'periode_label': periode_label,
        }, ensure_ascii=False))
        return 0
    except Exception as e:
        print(json.dumps({'ok': False, 'error': str(e)}, ensure_ascii=False))
        return 1


if __name__ == '__main__':
    sys.exit(main())
