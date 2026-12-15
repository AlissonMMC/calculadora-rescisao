"""Execute: py -3 -m unittest discover -s orcamentos/python -p test_budget_structure.py"""
import unittest
from openpyxl import Workbook
from budget_structure import locate_structure
from analyze_all import build_meta
from processar_orcamento import configure, hide_aux, create_signature_space

class BudgetTests(unittest.TestCase):
    def template(self, end, new):
        ws=Workbook().active
        ws['A4']='Locatario: teste' if new else 'IMOBILIARIA JAU - ORÇAMENTO'
        if new:
            ws.merge_cells('D1:I8');ws.merge_cells('A9:I9');ws.merge_cells('B7:C7')
        else:
            ws.merge_cells('D2:I9')
        labels=['MP','MO','MP %','MO%','TOTAL','TOTAL%'] if new else ['MP','MO','MATERIAIS','MÃO DE OBRA','TOTAL','TOTAL']
        for c,label in enumerate(labels,4):ws.cell(11,c,label)
        for r in range(12,end):
            ws.cell(r,1,'Serviço');ws.cell(r,4,10);ws.cell(r,5,20)
            ws.cell(r,6,f'=D{r}*1.2');ws.cell(r,7,f'=E{r}*1.2');ws.cell(r,8,f'=SUM(D{r}:E{r})');ws.cell(r,9,f'=SUM(F{r}:G{r})')
        ws.cell(end,1,'TOTAL GERAL' if new else 'TOTAL')
        ws.cell(end+7,1,'TOTAL');ws.cell(end+20,1,'FORMAS DE PAGAMENTO')
        ws.row_dimensions[2].hidden=True
        ws.column_dimensions.group('F','H',hidden=False)
        return ws

    def test_layouts_and_lengths(self):
        for new in (True,False):
            for end in (15,63,125):
                with self.subTest(new=new,end=end):
                    ws=self.template(end,new)
                    s=locate_structure(ws)
                    self.assertEqual((s['header_row'],s['material_col'],s['labor_col'],s['total_col'],s['total_row']),(11,6,7,9,end))
                    self.assertEqual(s['layout'],'novo' if new else 'legado')
                    m=build_meta(ws);self.assertEqual(m['items'],end-12);self.assertAlmostEqual(m['total'],36*(end-12))
                    configure(ws,dict(locatario='Teste',endereco='Rua A',contato='123',data='15/12/2026',metragem=10),dict(nome='Prestador',cpf='123'),s)
                    hide_aux(ws,s,end);sig=create_signature_space(ws,end,dict(gap=1,height=150))
                    self.assertEqual([ws[c].value for c in ('F11','G11','I11')],['MATERIAIS','MÃO DE OBRA','TOTAL'])
                    self.assertTrue(all(ws.column_dimensions[c].hidden for c in 'DEH'))
                    self.assertTrue(all(not ws.column_dimensions[c].hidden for c in 'FGI'))
                    self.assertTrue(all(not ws.row_dimensions[r].hidden for r in range(1,9)))
                    self.assertTrue(ws.row_dimensions[end+7].hidden)
                    self.assertFalse(ws.row_dimensions[sig].hidden)
                    self.assertEqual(ws['A4' if new else 'A5'].value,'Locatário: Teste')

    def test_unsupported(self):
        self.assertFalse(locate_structure(Workbook().active)['material_cols'])

if __name__=='__main__':unittest.main()
