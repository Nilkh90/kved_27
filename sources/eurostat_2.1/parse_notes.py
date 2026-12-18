import re,json,sys,io
sys.stdout=io.TextIOWrapper(sys.stdout.buffer,encoding='utf-8')
src,out=sys.argv[1],sys.argv[2]
t=open(src,encoding='utf-8').read().splitlines()
start=[i for i,l in enumerate(t) if re.match(r'^Section A [–—-] AGRICULTURE',l.strip(),re.I)][-1]
end=next(i for i in range(start,len(t)) if t[i].strip().startswith('Annex I'))
t=t[:end]
hdr_fresh=False
notes={};cur=None;mode='desc';pend_sec=None;last=None  # last = ('desc'|'item', ref)
PARA=('This ','These ','The ','IMPLEMENTATION','Units ','In ','Activities ','Further ','Also ','When ','If ','For ','It ','Note','Where ','A ','An ','Some ','Other ','Most ','Each ','Given ','Note:','Except')
def new(code,title):
    global cur,mode,last
    cur=code;notes[cur]={'title':title,'desc':[],'inc':[],'also':[],'exc':[]};mode='desc';last=None
for raw in t[start:]:
    s0=raw.strip()
    s=raw.strip().replace('\u00ad','').replace('\f','')
    if not s or s=='Explanatory notes' or re.fullmatch(r'\d{1,3}',s) or 'Statistical classification of economic activities in the European Union' in s: continue
    m=re.match(r'^Section ([A-V]) [–—-] (.*)$',s)
    if m: new(m.group(1),m.group(2)); pend_sec=m.group(1); continue
    if pend_sec and (re.fullmatch(r"[A-Z ,;'’\-]+",s) or (s[0].islower() and not s.startswith('– '))):
        notes[pend_sec]['title']+=' '+s; continue
    pend_sec=None
    m=re.match(r'^(\d\d\.\d\d|\d\d\.\d|\d\d) ([A-Z].*)$',s)
    if m and m.group(1) not in notes:
        new(m.group(1),m.group(2)); continue
    if cur is None: continue
    N=notes[cur]
    if last is None and not N['desc'] and not N['inc'] and not N['also'] and not N['exc'] and s[0].islower() and not s.startswith(('– ','•')):
        mm=re.search(r'\b(This|These) (class|group|division|section)\b',s)
        if mm:
            N['title']+=' '+s[:mm.start()].strip(); s=s[mm.start():]
        else:
            N['title']+=' '+s; continue
    mh=re.match(r'^This (class|group|division|section) (also )?(includes|excludes):?$',s)
    if mh:
        mode='also' if mh.group(2) else ('inc' if mh.group(3)=='includes' else 'exc'); last=None; continue
    if s.startswith('– ') or s=='–':
        if mode=='desc': mode='inc'
        N[mode].append(s[1:].strip()); last=('item',mode); continue
    if s[0] in '•◦▪':
        if last and last[0]=='item':
            N[last[1]][-1]+='\n'+('  ' if s[0]=='◦' else '')+'• '+s[1:].strip()
        else:
            N['desc'].append(s); last=('desc',None)
        continue
    # plain line
    if last and last[0]=='item':
        prev=N[last[1]][-1]
        if s[0].isupper() and (s.startswith(PARA) and (prev.endswith('.') or True)) :
            mode='desc'; N['desc'].append(s); last=('desc',None); continue
        N[last[1]][-1]=prev+(' ' if not prev.endswith('-') else '')+s if True else prev
        continue
    if last and last[0]=='desc' and N['desc'] and not N['desc'][-1].endswith(('.',':')):
        N['desc'][-1]+=' '+s
    elif last and last[0]=='desc' and N['desc'] and not s[0].isupper():
        N['desc'][-1]+=' '+s
    else:
        N['desc'].append(s)
    last=('desc',None)
for v in notes.values():
    v['title']=re.sub(r'\s+',' ',v['title']).strip()
    for k in ('desc','inc','also','exc'):
        v[k]=[re.sub(r'[ \t]+',' ',x).strip() for x in v[k]]
json.dump(notes,open(out,'w',encoding='utf-8'),ensure_ascii=False,indent=1)
print(len(notes),'sections',sum(1 for k in notes if len(k)==1),'classes',sum(1 for k in notes if len(k)==5))
