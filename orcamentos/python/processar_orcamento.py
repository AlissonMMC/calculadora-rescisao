from __future__ import annotations
import json, math, os, shutil, subprocess, sys
from copy import copy
from pathlib import Path
import openpyxl
from openpyxl import load_workbook
from openpyxl.drawing.image import Image as XLImage
from openpyxl.utils import get_column_letter
from openpyxl.styles import Alignment, Border
from budget_structure import locate_structure

SHEETS=["Orçamento","Orçamento 2","Orçamento 3"]

def result(ok:bool,**kwargs): print(json.dumps({"ok":ok,**kwargs},ensure_ascii=False))
def num(v):
    if v is None or v=="": return None
    try:return float(v)
    except(TypeError,ValueError):return None

def plus10(v):
    n=num(v)
    if n is None:return v
    if n==0:return 0
    return n+10 if n%10==0 else math.ceil(n/10)*10

def plus20(v):
    n=num(v)
    if n is None:return v
    if n==0:return 0
    return n+20 if n%10==0 else math.ceil(n/10)*10+10

def configure(ws,cfg,provider,structure):
    nome=str(provider.get('nome',''));cpf=str(provider.get('cpf',''))
    ws['A2']=f'Prestador de Serviços: {nome}'
    ws['A3']=f'CPF: {cpf}'
    if structure['layout']=='novo':
        ws['A4']=f"Locatário: {cfg['locatario']}"
        ws['A5']=f"Endereço: {cfg['endereco']}"
        ws['A6']=f"Contato: {cfg['contato']}"
        ws['A7']='Data:'
        ws['B7']=cfg['data']
        ws['A8']=f"Metragem: {cfg['metragem']:g} m²"
    else:
        ws['A4']='IMOBILIARIA JAU - ORÇAMENTO'
        ws['A5']=f"Locatário: {cfg['locatario']}"
        ws['A6']=f"Endereço: {cfg['endereco']}"
        ws['A7']=f"Contato: {cfg['contato']}"
        ws['A8']=f"Data: {cfg['data']}"
        ws['A9']=f"Metragem: {cfg['metragem']:g} m²"
    title_range=next((r for r in ws.merged_cells.ranges
                      if r.min_col==4 and r.max_col==9 and r.min_row<=2 and r.max_row>=8),None)
    if title_range:
        ws.cell(title_range.min_row,title_range.min_col).value='Orçamento'
    else:
        first,last=(1,8) if structure['layout']=='novo' else (2,9)
        ws.merge_cells(start_row=first,start_column=4,end_row=last,end_column=9)
        ws.cell(first,4).value='Orçamento'
    hr=structure['header_row'];mc=6;lc=7;tc=9
    # O Excel pode agrupar F:H em uma única definição de largura.
    # Separe as dimensões antes de ocultar H e ajustar F/G.
    for key,dim in list(ws.column_dimensions.items()):
        if dim.min is None or dim.max is None or dim.min==dim.max:continue
        if dim.min<=9 and dim.max>=4:
            del ws.column_dimensions[key]
            for col in range(dim.min,dim.max+1):
                letter=get_column_letter(col);single=copy(dim)
                single.index=letter;single.min=single.max=col
                ws.column_dimensions[letter]=single
    for col,label in ((mc,'MATERIAIS'),(lc,'MÃO DE OBRA'),(tc,'TOTAL')):
        cell=ws.cell(hr,col);cell.value=label
        cell.alignment=copy(Alignment(horizontal='center',vertical='center',wrap_text=False))
        ws.column_dimensions[get_column_letter(col)].hidden=False
    ws.column_dimensions['F'].width=max(16.5,float(ws.column_dimensions['F'].width or 8.43))
    ws.column_dimensions['G'].width=30.0
    fnt=copy(ws.cell(hr,lc).font);fnt.sz=10;ws.cell(hr,lc).font=fnt
    ws.column_dimensions['I'].width=max(14,float(ws.column_dimensions['I'].width or 8.43))
    return hr,mc,lc,tc

def clean_bottom(ws,total_row):
    blank=Border()
    for rng in list(ws.merged_cells.ranges):
        if rng.min_row>total_row: ws.unmerge_cells(str(rng))
    for r in range(total_row+1,ws.max_row+1):
        ws.row_dimensions[r].hidden=True
        for c in range(1,ws.max_column+1):
            cell=ws.cell(r,c);cell.value=None;cell.border=copy(blank)
    for r in range(1,10):ws.row_dimensions[r].hidden=False
    # Explicitly remove visible border from the first row below the total.
    if total_row+1<=ws.max_row:
        for c in range(1,ws.max_column+1):ws.cell(total_row+1,c).border=copy(blank)

def create_signature_space(ws,total_row,settings):
    gap=max(1,min(6,int(settings.get('gap',1))));height=max(80,min(320,int(settings.get('height',150))))
    # Reutilize linhas auxiliares já limpas, sem deslocar fórmulas ou dimensões.
    spacer_start=total_row+1
    signature_row=total_row+1+gap
    for r in range(spacer_start,signature_row):
        ws.row_dimensions[r].height=20;ws.row_dimensions[r].hidden=False
    ws.row_dimensions[signature_row].height=max(95,int(height*0.75));ws.row_dimensions[signature_row].hidden=False
    blank=Border()
    for r in range(spacer_start,signature_row+1):
        for c in range(1,ws.max_column+1):
            cell=ws.cell(r,c);cell.border=copy(blank)
    return signature_row

def signature_anchor(settings):
    return {'left':'A','center':'C','right':'F'}.get(str(settings.get('align','left')),'A')

def insert_image(ws,path,anchor_row,settings):
    if not path:return
    p=Path(path)
    if not p.is_file():return
    try:
        img=XLImage(str(p)); target_h=max(80,min(320,int(settings.get('height',150))))
        orig_h=img.height or target_h;orig_w=img.width or target_h
        ratio=target_h/orig_h;img.height=target_h;img.width=max(1,int(orig_w*ratio));ws.add_image(img,f'{signature_anchor(settings)}{anchor_row}')
    except Exception:pass

def hide_aux(ws,structure,total_row):
    # Preserve current template behavior: hide auxiliary columns only.
    for col in (4,5,8):
        if col<=ws.max_column:ws.column_dimensions[get_column_letter(col)].hidden=True
    clean_bottom(ws,total_row)

def apply_total(ws,total_row,mc,lc,tc,header_row):
    last=total_row-1
    ws.cell(total_row,mc).value=f'=SUM({get_column_letter(mc)}{header_row+1}:{get_column_letter(mc)}{last})'
    ws.cell(total_row,lc).value=f'=SUM({get_column_letter(lc)}{header_row+1}:{get_column_letter(lc)}{last})'
    ws.cell(total_row,tc).value=f'=SUM({get_column_letter(mc)}{total_row}:{get_column_letter(lc)}{total_row})'

def find_soffice():
    for p in [r'C:\Program Files\LibreOffice\program\soffice.com',r'C:\Program Files\LibreOffice\program\soffice.exe',r'C:\Program Files (x86)\LibreOffice\program\soffice.com',r'C:\Program Files (x86)\LibreOffice\program\soffice.exe']:
        if os.path.isfile(p):return p
    found=shutil.which('soffice.com') or shutil.which('soffice') or shutil.which('libreoffice')
    if found:return found
    raise RuntimeError('LibreOffice não foi encontrado no servidor.')

def recalc_input(source,job):
    soffice=find_soffice();outdir=job/'_recalc';outdir.mkdir(exist_ok=True);profile=job/'_lo_recalc_profile'
    cmd=[soffice,'--headless',f'-env:UserInstallation={profile.as_uri()}','--convert-to','xlsx','--outdir',str(outdir),str(source)]
    proc=subprocess.run(cmd,capture_output=True,text=True,timeout=180)
    cand=outdir/source.name;shutil.rmtree(profile,ignore_errors=True)
    return cand if proc.returncode==0 and cand.is_file() else source

def make_workbook(cfg):
    source=Path(cfg['source']);job=Path(cfg['job_dir']);requested=cfg['sheet'];settings=cfg.get('signature_settings',{})
    providers=cfg.get('providers',[])
    macro_input=source.suffix.lower()=='.xlsm'
    wb=load_workbook(source,data_only=False,keep_vba=False,keep_links=not macro_input)
    if requested not in wb.sheetnames:raise ValueError(f"A planilha '{requested}' não foi encontrada no arquivo.")
    src=wb[requested];structure=locate_structure(src)
    if not structure['total_row']:raise ValueError('Não foi possível localizar a linha TOTAL.')
    if not structure['material_cols']:raise ValueError('Não foi possível localizar as colunas MATERIAIS e MÃO DE OBRA.')
    recalc_source=source
    if macro_input:
        # Never send the original macro-enabled file to LibreOffice.
        recalc_source=job/'source_without_macros.xlsx'
        wb.save(recalc_source)
    cache_path=recalc_input(recalc_source,job)
    if macro_input and cache_path==recalc_source:
        # If recalculation fails, read the original cached values without running VBA.
        cache_path=source
    cache_wb=load_workbook(cache_path,data_only=True,keep_vba=False,keep_links=not macro_input);cache=cache_wb[requested] if requested in cache_wb.sheetnames else None
    copies=[wb.copy_worksheet(src),wb.copy_worksheet(src),wb.copy_worksheet(src)]
    for i,ws in enumerate(copies,1):ws.title=f'__ORC_TMP_{i}__'
    for original in list(wb.worksheets):
        if original not in copies:wb.remove(original)
    for i,ws in enumerate(copies,1):
        s=locate_structure(ws);hr,mc,lc,tc=configure(ws,cfg,providers[i-1],s);ws.title=SHEETS[i-1]
        total=s['total_row']
        for r in range(hr+1,total):
            if not any(ws.cell(r,col).value not in (None,'') for col in (mc,lc)):continue
            if i in (2,3):
                for col in (mc,lc):
                    original=ws.cell(r,col).value
                    base=cache.cell(r,col).value if cache is not None else original
                    if original not in (None,'') and num(base) is None:
                        raise ValueError(f'Não foi possível calcular o valor da célula {get_column_letter(col)}{r}. Confira as fórmulas da planilha.')
                    ws.cell(r,col).value=plus10(base) if i==2 else plus20(base)
            ws.cell(r,tc).value=f'=SUM({get_column_letter(mc)}{r}:{get_column_letter(lc)}{r})'
        apply_total(ws,total,mc,lc,tc,hr)
        hide_aux(ws,s,total)
        sigrow=create_signature_space(ws,total,settings);insert_image(ws,cfg.get('images',{}).get(str(i)),sigrow,settings)
        # Remove accidental bottom border in surrounding signature area.
        for r in range(total+1,sigrow+1):
            for c in range(1,ws.max_column+1):
                ws.cell(r,c).border=copy(Border())
        ws.print_area=f'A1:I{sigrow}'
        ws.page_setup.fitToWidth=1;ws.page_setup.fitToHeight=0;ws.sheet_properties.pageSetUpPr.fitToPage=True;ws.print_options.horizontalCentered=False
    wb._sheets=copies
    out=job/'Planilha de Acionamento.xlsx';wb.calculation.fullCalcOnLoad=True;wb.calculation.forceFullCalc=True;wb.save(out);cache_wb.close();wb.close();return out

def export_pdf(xlsx,job,sheet,index):
    soffice=find_soffice();temp=job/f'_pdf_{index}.xlsx';profile=job/f'_lo_profile_{index}';wb=load_workbook(xlsx,data_only=False)
    try:
        for ws in list(wb.worksheets):
            if ws.title!=sheet:wb.remove(ws)
        ws=wb[sheet];ws.page_setup.fitToWidth=1;ws.page_setup.fitToHeight=0;ws.sheet_properties.pageSetUpPr.fitToPage=True;wb.calculation.fullCalcOnLoad=True;wb.calculation.forceFullCalc=True;wb.save(temp)
    finally:wb.close()
    cmd=[soffice,'--headless',f'-env:UserInstallation={profile.as_uri()}','--convert-to','pdf','--outdir',str(job),str(temp)];proc=subprocess.run(cmd,capture_output=True,text=True,timeout=180);generated=job/f'{temp.stem}.pdf';target=job/f'{sheet}.pdf'
    if proc.returncode!=0 or not generated.is_file():raise RuntimeError((proc.stderr or proc.stdout or f'LibreOffice não criou {sheet}.pdf').strip())
    if target.exists(): target.unlink()
    generated.replace(target)
    temp.unlink(missing_ok=True)
    shutil.rmtree(profile,ignore_errors=True)

def main():
    try:
        cfg=json.loads(Path(sys.argv[1]).read_text(encoding='utf-8'));xlsx=make_workbook(cfg);job=Path(cfg['job_dir'])
        for i,s in enumerate(SHEETS,1):export_pdf(xlsx,job,s,i)
        result(True,message='3 abas e 3 PDFs gerados com sucesso.')
    except Exception as exc:result(False,error=str(exc),tipo=type(exc).__name__)
if __name__=='__main__':
    if len(sys.argv)<2:result(False,error='Arquivo de configuração não informado.');sys.exit(1)
    main()
