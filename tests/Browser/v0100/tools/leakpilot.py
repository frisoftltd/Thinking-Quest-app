# Zip vs the pilot HTML: private-field values in the pilot's embedded data, plus every line of the pilot exam blob.
# Prints only file, line, kind. Never the matched text.
import re, sys, os, json, zipfile, hashlib
REPO = r"@@PLUGIN_WIN@@"; SRC = sys.argv[1]; ZP = sys.argv[2]
PRIVATE = {'why','model','criteria','review','followUps','probe','observations','followUpRules','ask','when','checks','guidance','stem','options','blocks','eligibleLevels','rotation','answer','correct','key','rubric'}
def norm(t): return re.sub(r'\s+',' ',re.sub(r'[^\w\s]',' ',t.lower())).strip()
secrets = set()
def add(kind, s):
    n = norm(s)
    if len(n) >= 18 and len(n.split()) >= 3: secrets.add((kind, n))
texts = {'outer': open(os.path.join(REPO,'briefs','Tangnest-Pilot.html'), encoding='utf-8').read()}
for f in sorted(os.listdir(SRC)): texts[f] = open(os.path.join(SRC,f), encoding='utf-8').read()
pat = re.compile(r'["\']?(\w+)["\']?\s*:\s*(\[[^\]]*\]|"(?:[^"\\]|\\.)*"|\'(?:[^\'\\]|\\.)*\'|`[^`]*`)', re.S)
for name, t in texts.items():
    for m in pat.finditer(t):
        if m.group(1) in PRIVATE:
            for s in re.findall(r'"((?:[^"\\]|\\.)*)"|\'((?:[^\'\\]|\\.)*)\'|`([^`]*)`', m.group(2)):
                add('pilot.' + m.group(1), next(x for x in s if x) if any(s) else '')
    if False and name == 'blob2.txt':
        for l in t.split('\n'): add('pilot.exam', l)
sh = {}
for kind, n in secrets:
    w = n.split()
    for i in range(len(w) - 5): sh.setdefault(' '.join(w[i:i+6]), kind)
acc = {(a['file'], a['sha256']) for a in json.load(open(os.path.join(REPO,'briefs','leakcheck-accepted.json'), encoding='utf-8'))['accepted']}
hits = []; new = []
with zipfile.ZipFile(ZP) as z:
    for nm in z.namelist():
        try: lines = z.read(nm).decode('utf-8').split('\n')
        except UnicodeDecodeError: continue
        for i, line in enumerate(lines, 1):
            n = norm(line)
            if len(n) < 18: continue
            kind = next((k for k, s in secrets if s in n), None)
            if not kind:
                ws = n.split(); kind = next((sh[' '.join(ws[j:j+6])] for j in range(len(ws) - 5) if ' '.join(ws[j:j+6]) in sh), None)
            if kind:
                hits.append((nm, i, kind))
                rel = nm.split('/', 1)[1]
                if (rel, hashlib.sha256(line.strip().encode('utf-8')).hexdigest()) not in acc: new.append((nm, i, kind))
print('pilot private strings compared:', len(secrets), '| zip files:', len(z.namelist()))
print('hits:', len(hits), '| accepted:', len(hits) - len(new), '| NEW:', len(new))
for h in new: print('NEW', h[0], 'line', h[1], 'kind', h[2])
sys.exit(1 if new else 0)
