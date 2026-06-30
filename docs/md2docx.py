# -*- coding: utf-8 -*-
"""把 06-user-guide.md 转成带格式的 .docx"""
import re
from docx import Document
from docx.shared import Pt, RGBColor, Inches
from docx.enum.text import WD_ALIGN_PARAGRAPH
from docx.oxml.ns import qn
from docx.oxml import OxmlElement

MD = r"d:\zhousl_work\learn_code\cms\docs\06-user-guide.md"
OUT = r"d:\zhousl_work\learn_code\cms\docs\武汉博科智丰-网站后台操作文档.docx"

CN_FONT = "微软雅黑"
CN_FONT_BODY = "微软雅黑"

doc = Document()

# 默认正文样式：中文字体
style = doc.styles['Normal']
style.font.name = 'Calibri'
style.font.size = Pt(10.5)
style.element.rPr.rFonts.set(qn('w:eastAsia'), CN_FONT_BODY)

def set_cn(run, font=CN_FONT_BODY):
    run.font.name = 'Calibri'
    rPr = run._element.get_or_add_rPr()
    rFonts = rPr.find(qn('w:rFonts'))
    if rFonts is None:
        rFonts = OxmlElement('w:rFonts')
        rPr.append(rFonts)
    rFonts.set(qn('w:eastAsia'), font)

def add_runs_with_bold(paragraph, text):
    """解析 **加粗** 和 `代码`"""
    # 先按代码块拆
    parts = re.split(r'(`[^`]+`)', text)
    for part in parts:
        if part.startswith('`') and part.endswith('`'):
            r = paragraph.add_run(part[1:-1])
            r.font.name = 'Consolas'
            rPr = r._element.get_or_add_rPr()
            rFonts = OxmlElement('w:rFonts')
            rFonts.set(qn('w:eastAsia'), 'Consolas')
            rPr.append(rFonts)
            r.font.color.rgb = RGBColor(0xC7, 0x25, 0x4E)
            continue
        # 加粗
        segs = re.split(r'(\*\*[^*]+\*\*)', part)
        for seg in segs:
            if seg.startswith('**') and seg.endswith('**'):
                r = paragraph.add_run(seg[2:-2])
                r.bold = True
                set_cn(r)
            elif seg:
                r = paragraph.add_run(seg)
                set_cn(r)

def shade_cell(cell, color_hex):
    tcPr = cell._tc.get_or_add_tcPr()
    shd = OxmlElement('w:shd')
    shd.set(qn('w:val'), 'clear')
    shd.set(qn('w:color'), 'auto')
    shd.set(qn('w:fill'), color_hex)
    tcPr.append(shd)

def add_heading(text, level):
    p = doc.add_paragraph()
    p.space_before = Pt(10)
    if level == 1:
        p.paragraph_format.space_before = Pt(18)
        p.paragraph_format.space_after = Pt(8)
        r = p.add_run(text)
        r.bold = True
        r.font.size = Pt(20)
        r.font.color.rgb = RGBColor(0x1A, 0x3A, 0x6E)
        set_cn(r, CN_FONT)
    elif level == 2:
        p.paragraph_format.space_before = Pt(14)
        p.paragraph_format.space_after = Pt(6)
        r = p.add_run(text)
        r.bold = True
        r.font.size = Pt(15)
        r.font.color.rgb = RGBColor(0x1A, 0x3A, 0x6E)
        set_cn(r, CN_FONT)
    elif level == 3:
        p.paragraph_format.space_before = Pt(10)
        p.paragraph_format.space_after = Pt(4)
        r = p.add_run(text)
        r.bold = True
        r.font.size = Pt(12)
        r.font.color.rgb = RGBColor(0x2E, 0x5A, 0x9C)
        set_cn(r, CN_FONT)
    return p

def add_table(rows):
    """rows: list of list of str; 第一行表头"""
    tbl = doc.add_table(rows=len(rows), cols=len(rows[0]))
    tbl.style = 'Table Grid'
    tbl.autofit = True
    for i, row in enumerate(rows):
        for j, cell_text in enumerate(row):
            cell = tbl.cell(i, j)
            cell.text = ''
            p = cell.paragraphs[0]
            p.paragraph_format.space_after = Pt(2)
            p.paragraph_format.space_before = Pt(2)
            add_runs_with_bold(p, cell_text)
            for r in p.runs:
                r.font.size = Pt(10)
            if i == 0:
                for r in p.runs:
                    r.bold = True
                    r.font.color.rgb = RGBColor(0xFF, 0xFF, 0xFF)
                shade_cell(cell, '1A3A6E')
            elif i % 2 == 0:
                shade_cell(cell, 'EDF1F7')
    doc.add_paragraph()

# 读取并逐行解析
with open(MD, encoding='utf-8') as f:
    lines = f.read().split('\n')

i = 0
in_table = False
table_rows = []

def flush_table():
    global table_rows, in_table
    if table_rows:
        add_table(table_rows)
    table_rows = []
    in_table = False

while i < len(lines):
    line = lines[i]
    # 表格行
    if line.strip().startswith('|') and line.strip().endswith('|'):
        # 分隔行 |---|---|
        if re.match(r'^\|[\s:\-\|]+\|$', line.strip()):
            i += 1
            continue
        cells = [c.strip() for c in line.strip().strip('|').split('|')]
        table_rows.append(cells)
        in_table = True
        i += 1
        continue
    else:
        if in_table:
            flush_table()

    stripped = line.strip()

    # 标题
    m = re.match(r'^(#{1,6})\s+(.*)', stripped)
    if m:
        level = len(m.group(1))
        add_heading(m.group(2), level)
        i += 1
        continue

    # 水平线
    if re.match(r'^---+$', stripped) or re.match(r'^\*\*\*+$', stripped):
        p = doc.add_paragraph()
        pPr = p._p.get_or_add_pPr()
        pBdr = OxmlElement('w:pBdr')
        bottom = OxmlElement('w:bottom')
        bottom.set(qn('w:val'), 'single')
        bottom.set(qn('w:sz'), '6')
        bottom.set(qn('w:space'), '1')
        bottom.set(qn('w:color'), 'CCCCCC')
        pBdr.append(bottom)
        pPr.append(pBdr)
        i += 1
        continue

    # 引用块 >
    if stripped.startswith('>'):
        text = stripped.lstrip('>').strip()
        p = doc.add_paragraph()
        p.paragraph_format.left_indent = Inches(0.3)
        p.paragraph_format.space_after = Pt(4)
        # 段落底纹
        pPr = p._p.get_or_add_pPr()
        shd = OxmlElement('w:shd')
        shd.set(qn('w:val'), 'clear')
        shd.set(qn('w:color'), 'auto')
        shd.set(qn('w:fill'), 'F2F5FA')
        pPr.append(shd)
        add_runs_with_bold(p, text)
        for r in p.runs:
            r.font.color.rgb = RGBColor(0x44, 0x55, 0x66)
        i += 1
        continue

    # 有序列表
    m = re.match(r'^(\d+)\.\s+(.*)', stripped)
    if m:
        p = doc.add_paragraph()
        p.paragraph_format.left_indent = Inches(0.35)
        p.paragraph_format.first_line_indent = Inches(-0.25)
        p.paragraph_format.space_after = Pt(3)
        r = p.add_run(f"{m.group(1)}. ")
        r.bold = True
        set_cn(r)
        add_runs_with_bold(p, m.group(2))
        i += 1
        continue

    # 无序列表 - 或 *
    m = re.match(r'^[-*]\s+(.*)', stripped)
    if m:
        p = doc.add_paragraph()
        p.paragraph_format.left_indent = Inches(0.35)
        p.paragraph_format.first_line_indent = Inches(-0.2)
        p.paragraph_format.space_after = Pt(3)
        r = p.add_run("• ")
        r.font.color.rgb = RGBColor(0x1A, 0x3A, 0x6E)
        set_cn(r)
        add_runs_with_bold(p, m.group(1))
        i += 1
        continue

    # 空行
    if not stripped:
        i += 1
        continue

    # 普通段落
    p = doc.add_paragraph()
    p.paragraph_format.space_after = Pt(6)
    p.paragraph_format.line_spacing = 1.3
    add_runs_with_bold(p, stripped)
    i += 1

flush_table()

# 页脚页码
section = doc.sections[0]
section.top_margin = Inches(0.9)
section.bottom_margin = Inches(0.9)
section.left_margin = Inches(1)
section.right_margin = Inches(1)

doc.save(OUT)
print("OK ->", OUT)
