"""Detecção compartilhada da estrutura dos orçamentos antigos e novos."""
import re
import unicodedata


def norm(value):
    text = unicodedata.normalize("NFKD", str(value or "").strip().upper())
    text = "".join(c for c in text if not unicodedata.combining(c))
    return " ".join(re.sub(r"[^A-Z0-9]+", " ", text).split())


def locate_structure(ws):
    # Nos dois modelos suportados, F/G/I são os valores destinados ao cliente.
    mats = {"MATERIAIS", "MATERIAL", "MP", "MP PERC", "M P"}
    labs = {"MAO DE OBRA", "MO", "MO PERC", "M O"}
    totals = {"TOTAL", "TOTAL PERC", "TOTAL GERAL"}
    headers = []
    for r in range(1, min(ws.max_row, 25) + 1):
        d, e, f, g, h, i = (norm(ws.cell(r, c).value) for c in range(4, 10))
        if i not in totals:
            continue
        if f in mats and g in labs:
            headers.append((2, r))
        elif d in mats and e in labs:
            # Modelo legado com cabeçalhos auxiliares e valores finais em F/G.
            stop = min(ws.max_row, r + 20)
            if all(any(ws.cell(n, c).value not in (None, "") for n in range(r + 1, stop + 1)) for c in (6, 7)):
                headers.append((1, r))
    empty = dict(header_row=None, material_col=None, labor_col=None, total_col=9,
                 total_row=None, material_cols=False, material_header=None,
                 labor_header=None, recognized_material=None, recognized_labor=None,
                 layout=None)
    if not headers:
        return empty
    _, hr = max(headers, key=lambda x: (x[0], x[1] == 11, -x[1]))
    start = hr + 1
    # Priorize TOTAL GERAL, inclusive quando existe um TOTAL auxiliar depois.
    total_row = next((r for r in range(start, ws.max_row + 1)
                      if norm(ws.cell(r, 1).value) == "TOTAL GERAL"), None)
    if total_row is None:
        total_row = next((r for r in range(start, ws.max_row + 1)
                          if norm(ws.cell(r, 1).value) == "TOTAL"), None)
    if total_row is None:
        total_row = next((r for r in range(start, ws.max_row + 1)
                          if any(norm(ws.cell(r, c).value) in {"TOTAL", "TOTAL GERAL"} for c in (2, 3))), None)
    # O novo cabeçalho usa A4:A8; não escrever na área mesclada A9:I9.
    new_layout = (norm(ws["A4"].value).startswith("LOCATARIO")
                  or (norm(ws["D"+str(hr)].value) == "MP"
                      and norm(ws["E"+str(hr)].value) == "MO"
                      and "%" in str(ws.cell(hr, 9).value or "")))
    mh, lh = (str(ws.cell(hr, c).value or "").strip() for c in (6, 7))
    return dict(header_row=hr, material_col=6, labor_col=7, total_col=9,
                total_row=total_row, material_cols=True,
                material_header=mh, labor_header=lh,
                recognized_material=mh, recognized_labor=lh,
                layout="novo" if new_layout else "legado")
