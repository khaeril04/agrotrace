# -*- coding: utf-8 -*-
"""Ekstrak struktur dokumen format laporan (DOCX/PDF/TXT/HTML/MD) untuk fitur Upload Format Laporan.

Keluaran JSON: {ok, text, blocks:[{type, text|rows, level, style}], meta}
"""
import sys
import os
import re
import json
from html.parser import HTMLParser


def clean(s):
    s = (s or '').replace('\x00', ' ')
    s = re.sub(r'[ \t]+', ' ', s)
    return s.strip()


def heading_like(text, level=None):
    t = clean(text)
    if not t or len(t) > 160:
        return None
    if level:
        return level
    letters = re.sub(r'[^A-Za-z]', '', t)
    if len(t) <= 90 and letters and t.upper() == t and len(letters) >= 3:
        return 1
    if re.match(r'^(BAB|Bagian)\s+[IVX0-9]+', t, re.I):
        return 1
    if re.match(r'^\d+(\.\d+){0,3}\.?\s+\S', t):
        return min(3, t.split()[0].count('.') + 1)
    return None


def extract_docx(path):
    import docx
    from docx.oxml.ns import qn
    from docx.table import Table
    from docx.text.paragraph import Paragraph
    d = docx.Document(path)
    blocks = []
    body = d.element.body
    for child in body.iterchildren():
        tag = child.tag.split('}')[-1]
        if tag == 'p':
            p = Paragraph(child, d)
            text = clean(p.text)
            if not text:
                continue
            level = None
            style = (p.style.name if p.style is not None else '') or ''
            m = re.match(r'Heading\s*(\d+)', style, re.I)
            if m:
                level = int(m.group(1))
            elif style.lower() in ('title',):
                level = 1
            if level is None:
                # periksa bold/ukuran huruf besar
                bold_all = False
                sizes = []
                runs = [r for r in p.runs if clean(r.text)]
                if runs:
                    bold_all = all(bool(r.bold) for r in runs)
                    for r in runs:
                        if r.font.size is not None:
                            sizes.append(r.font.size.pt)
                if bold_all and len(text) <= 140:
                    level = 2 if len(text) > 55 else 2
                else:
                    h = heading_like(text)
                    if h and len(text) <= 100 and (re.match(r'^(BAB|[0-9]+(\.[0-9]+)*\s)', text) or t_upper_short(text)):
                        level = h
            if level is not None:
                blocks.append({'type': 'heading', 'text': text, 'level': int(level), 'style': style})
            else:
                btype = 'list' if style.lower().startswith('list') or re.match(r'^[-•*\u2022]\s+', text) else 'paragraph'
                if btype == 'list':
                    text = re.sub(r'^[-•*\u2022]\s+', '', text)
                blocks.append({'type': btype, 'text': text, 'style': style})
        elif tag == 'tbl':
            tbl = Table(child, d)
            rows = []
            for row in tbl.rows:
                cells = []
                for cell in row.cells:
                    ct = clean(' '.join((cp.text or '') for cp in cell.paragraphs))
                    cells.append(ct)
                if any(cells):
                    rows.append(cells)
            if rows:
                blocks.append({'type': 'table', 'rows': rows})
    return blocks, {'source': 'docx'}


def t_upper_short(text):
    t = clean(text)
    if not t or len(t) > 60:
        return False
    letters = re.sub(r'[^A-Za-z]', '', t)
    return bool(letters) and t.upper() == t


def extract_pdf(path):
    try:
        import pymupdf as fitz
    except Exception:
        import fitz
    doc = fitz.open(path)
    raw = []
    sizes = []
    for page in doc:
        d = page.get_text('dict')
        for blk in d.get('blocks', []):
            if blk.get('type') != 0:
                continue
            lines = []
            max_size = 0
            for line in blk.get('lines', []):
                spans = line.get('spans', [])
                txt = ''.join(sp.get('text', '') for sp in spans)
                if clean(txt):
                    lines.append(txt)
                for sp in spans:
                    sz = float(sp.get('size', 0) or 0)
                    if sz:
                        sizes.append(sz)
                        max_size = max(max_size, sz)
            text = clean(' '.join(lines))
            if text:
                raw.append((text, max_size))
    doc.close()
    med = sorted(sizes)[len(sizes)//2] if sizes else 11.0
    blocks = []
    for text, sz in raw:
        level = None
        if sz and sz >= med * 1.18 and len(text) <= 160:
            level = 1 if sz >= med * 1.45 else 2
        elif heading_like(text) and (t_upper_short(text) or re.match(r'^(BAB|[0-9]+(\.[0-9]+)*\s)', text)):
            level = heading_like(text)
        if level:
            blocks.append({'type': 'heading', 'text': text, 'level': level, 'style': 'pdf'})
        else:
            blocks.append({'type': 'paragraph', 'text': text})
    return blocks, {'source': 'pdf', 'pages': len(raw)}


class HtmlBlocks(HTMLParser):
    def __init__(self):
        super().__init__()
        self.blocks = []
        self.cur_tag = None
        self.buf = []
        self.table = None
        self.row = None
        self.cell = None

    def handle_starttag(self, tag, attrs):
        tag = tag.lower()
        if tag in ('h1', 'h2', 'h3', 'h4', 'h5', 'h6'):
            self.cur_tag = tag
            self.buf = []
        elif tag in ('p', 'li'):
            self.cur_tag = tag
            self.buf = []
        elif tag == 'table':
            self.table = []
        elif tag == 'tr' and self.table is not None:
            self.row = []
        elif tag in ('td', 'th') and self.row is not None:
            self.cell = []

    def handle_endtag(self, tag):
        tag = tag.lower()
        if tag in ('h1', 'h2', 'h3', 'h4', 'h5', 'h6') and self.cur_tag == tag:
            text = clean(' '.join(self.buf))
            if text:
                self.blocks.append({'type': 'heading', 'text': text, 'level': int(tag[1])})
            self.cur_tag = None
        elif tag in ('p', 'li') and self.cur_tag == tag:
            text = clean(' '.join(self.buf))
            if text:
                self.blocks.append({'type': 'list' if tag == 'li' else 'paragraph', 'text': text})
            self.cur_tag = None
        elif tag in ('td', 'th') and self.cell is not None:
            self.row.append(clean(' '.join(self.cell)))
            self.cell = None
        elif tag == 'tr' and self.row is not None:
            if any(self.row):
                self.table.append(self.row)
            self.row = None
        elif tag == 'table' and self.table is not None:
            if self.table:
                self.blocks.append({'type': 'table', 'rows': self.table})
            self.table = None

    def handle_data(self, data):
        if self.cell is not None:
            self.cell.append(data)
        elif self.cur_tag is not None:
            self.buf.append(data)


def extract_html(path):
    txt = extract_txt(path)
    # buang script/style
    txt = re.sub(r'(?is)<(script|style)[^>]*>.*?</\1>', ' ', txt)
    p = HtmlBlocks()
    p.feed(txt)
    blocks = p.blocks
    if not blocks:
        blocks = extract_txt_blocks(re.sub(r'<[^>]+>', '\n', txt))
    return blocks, {'source': 'html'}


def extract_txt(path):
    for enc in ('utf-8-sig', 'utf-8', 'latin-1'):
        try:
            with open(path, 'r', encoding=enc) as f:
                return f.read()
        except UnicodeDecodeError:
            continue
    raise ValueError('Encoding teks tidak dikenali.')


def extract_txt_blocks(raw):
    raw = raw.replace('\r\n', '\n').replace('\r', '\n')
    blocks = []
    para = []
    def flush():
        if para:
            text = clean(' '.join(para))
            if text:
                blocks.append({'type': 'paragraph', 'text': text})
            para.clear()
    for line in raw.split('\n'):
        s = clean(line)
        if not s:
            flush()
            continue
        m = re.match(r'^(#{1,6})\s+(.+)$', s)
        if m:
            flush()
            blocks.append({'type': 'heading', 'text': clean(m.group(2)), 'level': len(m.group(1))})
            continue
        if re.match(r'^[-*•]\s+', s):
            flush()
            blocks.append({'type': 'list', 'text': clean(re.sub(r'^[-*•]\s+', '', s))})
            continue
        h = heading_like(s)
        if h and (t_upper_short(s) or re.match(r'^(BAB|[0-9]+(\.[0-9]+)*\s+)', s)):
            flush()
            blocks.append({'type': 'heading', 'text': s, 'level': h})
            continue
        para.append(s)
    flush()
    return blocks


def extract_plain(path):
    raw = extract_txt(path)
    return extract_txt_blocks(raw), {'source': os.path.splitext(path)[1].lower().lstrip('.')}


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
        if ext == '.docx':
            blocks, meta = extract_docx(path)
        elif ext == '.pdf':
            blocks, meta = extract_pdf(path)
        elif ext in ('.html', '.htm'):
            blocks, meta = extract_html(path)
        elif ext in ('.txt', '.md'):
            blocks, meta = extract_plain(path)
        else:
            raise ValueError('Format berkas harus DOCX, PDF, TXT, HTML, atau MD.')
        # batasi blok
        blocks = [b for b in blocks if (b.get('text') or b.get('rows'))][:600]
        text_parts = []
        for b in blocks:
            if b.get('type') == 'table':
                for r in b.get('rows', []):
                    text_parts.append(' | '.join(r))
            elif b.get('text'):
                text_parts.append(b['text'])
        text = clean('\n'.join(text_parts))
        if not text and not blocks:
            raise ValueError('Teks format kosong atau tidak dapat dibaca.')
        print(json.dumps({
            'ok': True,
            'text': text[:60000],
            'blocks': blocks,
            'meta': dict(meta or {}, chars=len(text), blocks=len(blocks)),
        }, ensure_ascii=False))
        return 0
    except Exception as e:
        print(json.dumps({'ok': False, 'error': str(e)}, ensure_ascii=False))
        return 1


if __name__ == '__main__':
    sys.exit(main())
