"""Build official NACE 2.1-UA titles + KVED->NACE mapping JSON from Derzhstat sources.
argv: off191.txt tv.xlsx out.json"""
import re,sys,json,openpyxl
txt=open(sys.argv[1],encoding='utf-8').read().splitlines()
def clean(s): return re.sub(r'\s+',' ',s.replace('\xa0',' ').replace('’',"'").replace('ʼ',"'")).strip()
# start at the second occurrence of section VI header (first is TOC)
starts=[i for i,l in enumerate(txt) if l.startswith('VI. Класифікація')]
lines=txt[starts[-1]+1:]
entry=re.compile(r'^([A-V]|\d\d|\d\d\.\d|\d\d\.\d\d) (\S.*)$')
titles={}; order=[]; cur=None
for l in lines:
    l=l.strip()
    if not l or l.startswith('=====PAGE') or re.fullmatch(r'\d{1,3}',l) or l in ('Код Назва','Код','Назва'): continue
    m=entry.match(l)
    if m:
        cur=m.group(1); titles[cur]=m.group(2); order.append(cur)
    elif cur:
        sep='' if titles[cur].endswith('-') and not titles[cur].endswith(' -') else ' '
        titles[cur]=(titles[cur][:-1] if sep=='' else titles[cur])+sep+l
titles={k:clean(v) for k,v in titles.items()}
# order 246 changes (groups/divisions/sections; classes come from the table)
titles['58.1']='Видання книжок, газет та інша видавнича діяльність, крім видання програмного забезпечення'
titles['88.1']="Надання соціальних послуг без забезпечення проживання для осіб похилого віку та осіб з інвалідністю"
wb=openpyxl.load_workbook(sys.argv[2],read_only=True)
cls={}
for r in list(wb['NACE 2.1-UA-КВЕД2010'].iter_rows(values_only=True))[2:]:
    c=str(r[0] or '').strip()
    if re.fullmatch(r'\d\d\.\d\d',c): cls[c]=clean(str(r[1]))
for c,t in cls.items(): titles[c]=t
# У таблиці відповідності 3 назви класів записано інакше, ніж у тексті класифікації.
# Нормативною є класифікація (консолідований текст 246_2026.pdf), тож повертаємо її редакцію.
titles['16.21']="Виробництво шпону, фанери, деревних плит і панелей"
titles['22.22']="Виробництво тари із пластмас"
titles['22.23']="Виробництво дверей і вікон із пластмас"
kved_titles={}; maps=[]
for r in list(wb['КВЕД2010-NACE 2.1-UA'].iter_rows(values_only=True))[2:]:
    k,kt,n,nt,t,d=[(str(v) if v is not None else '') for v in r[:6]]
    k,n,t=k.strip(),n.strip(),t.strip()
    if not (re.fullmatch(r'\d\d\.\d\d',k) and re.fullmatch(r'\d\d\.\d\d',n)): continue
    kved_titles[k]=clean(kt)
    maps.append({'kved':k,'nace':n,'type':t,'note':d.strip().replace('\xa0',' ') or None})
lv=lambda c: 'SECTION' if re.fullmatch('[A-V]',c) else 'DIVISION' if re.fullmatch(r'\d\d',c) else 'GROUP' if re.fullmatch(r'\d\d\.\d',c) else 'CLASS'
cnt={}
for c in titles: cnt[lv(c)]=cnt.get(lv(c),0)+1
print('levels',cnt,'classes from table',len(cls),'mappings',len(maps),'kved titles',len(kved_titles))
print('pdf-only classes not in table:',sorted(c for c in order if lv(c)=='CLASS' and c not in cls))
json.dump({'source':{'classification':'Наказ Держстату 28.10.2025 №191 зі змінами (наказ 08.10.2026 №246)','table':'Таблиця відповідності КВЕД-2010 – NACE 2.1-UA, редакція 24.11.2026','url':'https://stat.gov.ua/uk/pages/vprovadzhennya-nace-21-ua'},
 'nace_titles':titles,'kved_titles':kved_titles,'mappings':maps},open(sys.argv[3],'w',encoding='utf-8'),ensure_ascii=False,indent=1)
for c in ['A','J','K','47','47.1','47.11','58.1','85.32','62.10','95.32']: print(c,'|',titles.get(c))
