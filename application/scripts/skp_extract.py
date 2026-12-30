# -*- coding: utf-8 -*-
"""Ekstrak teks dari dokumen sumber laporan (PDF/DOCX/TXT) untuk fitur SKP Fungsional."""
import sys
import os
import re
import json


def clean_text(text):
    text = (text or '').replace('\x00', ' ')
    text = re.sub(r'[ \t]+', ' ', text)
    text = re.sub(r'\n{3,}', '\n\n', text)
    return text.strip()


def extract_pdf(path):
    try:
        import pymupdf as fitz
    except Exception:
        import fitz
    doc = fitz.open(path)
    parts = []
    for page in doc:
        parts.append(page.get_text('text') or '')
    pages = len(doc)
    doc.close()
    return '\n'.join(parts), {'pages': pages}


def extract_docx(path):
    import docx
    d = docx.Document(path)
    parts = []
    for p in d.paragraphs:
        t = (p.text or '').strip()
        if t:
            parts.append(t)
    for tbl in d.tables:
        for row in tbl.rows:
            cells = []
            for cell in row.cells:
                ct = ' '.join((p.text or '').strip() for p in cell.paragraphs).strip()
                if ct:
                    cells.append(ct)
            if cells:
                parts.append(' | '.join(cells))
    return '\n'.join(parts), {'paragraphs': len(parts)}


def extract_txt(path):
    for enc in ('utf-8-sig', 'utf-8', 'latin-1'):
        try:
            with open(path, 'r', encoding=enc) as f:
                return f.read(), {}
        except UnicodeDecodeError:
            continue
    raise ValueError('Encoding teks tidak dikenali.')


def main():
    try:
        sys.stdout.reconfigure(encoding='utf-8', errors='replace')
    except Exception:
        pass
    if len(sys.argv) < 2:
        print(json.dumps({'ok': False, 'error': 'Path berkas tidak diberikan.'}))
        return 1
    path = sys.argv[1]
    if not os.path.isfile(path):
        print(json.dumps({'ok': False, 'error': 'Berkas tidak ditemukan.'}))
        return 1
    ext = os.path.splitext(path)[1].lower()
    try:
        if ext == '.pdf':
            text, meta = extract_pdf(path)
        elif ext == '.docx':
            text, meta = extract_docx(path)
        elif ext == '.txt':
            text, meta = extract_txt(path)
        else:
            raise ValueError('Format berkas tidak didukung. Gunakan PDF, DOCX, atau TXT.')
        text = clean_text(text)
        if not text:
            raise ValueError('Teks laporan kosong atau tidak dapat dibaca.')
        meta = meta or {}
        meta['chars'] = len(text)
        meta['truncated'] = len(text) > 60000
        print(json.dumps({'ok': True, 'text': text[:60000], 'meta': meta}, ensure_ascii=False))
        return 0
    except Exception as e:
        print(json.dumps({'ok': False, 'error': str(e)}, ensure_ascii=False))
        return 1


if __name__ == '__main__':
    sys.exit(main())
