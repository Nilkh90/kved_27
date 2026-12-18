"""Validate UA translation chunks against EN source.
usage: validate.py <chunk.json> [...]   |   validate.py --batch NN   |   validate.py --all"""
import json,re,sys,io,glob,os
T=os.path.dirname(os.path.abspath(__file__))
EN=json.load(open(os.path.join(os.path.dirname(T),'en26.json'),encoding='utf-8'))
ALLOWED_LATIN={'spp','DLT','LPG','LNG','CNG','GPS','IT','ICT','EU','UN','PVC','DNA','RNA','CD','DVD','SIM','Wi','Fi','ATM','POS','SMS','VAT','ISIC','CPC','SITC','HS','BEC','NACE','Rev','HVAC','LED','UHT','e','fuels','IMF','OECD','OPEC','EFTA','WCO','ITU','ID','PIN','MRI','CT','ISO','TV','FM','AM','AI','VR','AR','NFT','API','SaaS','PaaS','IaaS','CRM','ERP','QR','RFID','USB','URL','www','VoIP','IP','DSL','ADSL','GSM','LTE','HTTP','PC','CAD','CAM','IPTV','OTT','UV','NGO','R','D','CCS','CO','SUV','ATV','BMX','TIR','ADR','MICE','B2B','B2C','P2P'}
CODE=re.compile(r'(?<![\d.])(\d\d\.\d\d|\d\d\.\d|\d\d)(?![\d]|\.\d)')
def codes(s):
    s=re.sub(r'\d+[.,]\d+\s*%','',s); s=re.sub(r'\d{3,}','',s)
    return set(CODE.findall(s))
def bullets(s): return s.count('\n• '), s.count('\n  • ')
def check(code,ua):
    errs=[]
    if code not in EN: return [f'{code}: unknown code']
    e=EN[code]
    for k in ('desc','inc','also','exc'):
        u=ua.get(k)
        if not isinstance(u,list): errs.append(f'{code}.{k}: missing or not a list'); continue
        if len(u)!=len(e[k]): errs.append(f'{code}.{k}: count {len(u)} != EN {len(e[k])}'); continue
        for i,(a,b) in enumerate(zip(u,e[k])):
            if not isinstance(a,str) or not a.strip(): errs.append(f'{code}.{k}[{i}]: empty'); continue
            if codes(a)!=codes(b): errs.append(f'{code}.{k}[{i}]: codes UA {sorted(codes(a))} != EN {sorted(codes(b))}')
            if bullets(a)!=bullets(b): errs.append(f'{code}.{k}[{i}]: sub-bullets UA {bullets(a)} != EN {bullets(b)}')
            lat=[w for w in re.findall(r'[A-Za-z][A-Za-z\-]{1,}',a) if w not in ALLOWED_LATIN and not re.fullmatch(r'[A-Z]{2,6}s?',w)]
            # allow latin inside parentheses (scientific names / original abbreviations)
            inpar=' '.join(re.findall(r'\(([^)]*)\)',a))
            lat=[w for w in lat if w not in inpar]
            if lat: errs.append(f'{code}.{k}[{i}]: English/Latin words {lat[:6]}')
            if re.search(r'\b(see|This|includes|excludes|n\.e\.c)\b',a): errs.append(f'{code}.{k}[{i}]: untranslated marker')
            if k!='desc' and re.search(r'(клас|група|розділ|секція)\s+(також\s+)?(не\s+)?включає\s*:',a): errs.append(f'{code}.{k}[{i}]: header leaked into item')
            if re.search(r'[ыэъё]',a): errs.append(f'{code}.{k}[{i}]: Russian letters')
            if '’' in a or 'ʼ' in a: errs.append(f'{code}.{k}[{i}]: use straight apostrophe')
    return errs
def load(p):
    try: return json.load(open(p,encoding='utf-8'))
    except Exception as ex: print(f'INVALID JSON {p}: {ex}'); return None
if __name__=='__main__':
    sys.stdout=io.TextIOWrapper(sys.stdout.buffer,encoding='utf-8')
    args=sys.argv[1:]
    files=[]; expect=None
    if args and args[0]=='--batch':
        nn=args[1].zfill(2); files=sorted(glob.glob(os.path.join(T,'out',f'batch{nn}_p*.json')))
        expect=[x['code'] for x in json.load(open(os.path.join(T,'in',f'batch{nn}.json'),encoding='utf-8'))]
    elif args and args[0]=='--all':
        files=sorted(glob.glob(os.path.join(T,'out','batch*_p*.json'))); expect=list(EN)
    else: files=args
    allu={};errs=[]
    for f in files:
        d=load(f)
        if d is None: errs.append(f'invalid json {f}'); continue
        for c,v in d.items():
            if c in allu: errs.append(f'{c}: duplicate (also in another chunk)')
            allu[c]=v; errs+=check(c,v)
    if expect is not None:
        miss=[c for c in expect if c not in allu]
        if miss: errs.append(f'MISSING {len(miss)} codes: {miss[:40]}')
    for e in errs: print('ERROR',e)
    print(f'checked {len(allu)} codes in {len(files)} file(s): {"OK" if not errs else str(len(errs))+" error(s)"}')
