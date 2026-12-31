# Compares the repository files and the built zip with the private chapter JSON in briefs/.
# Prints only file, line and the kind of field that matched; never the matched text.
import json, os, re, subprocess, sys, zipfile, fnmatch
REPO = r"@@PLUGIN_WIN@@"
OUT = sys.argv[1]
data = json.load(open(os.path.join(REPO, 'briefs', 'Tangnest-Chapter-1-Content.json'), encoding='utf-8'))
PRIVATE = {'why', 'model', 'criteria', 'review', 'followUps', 'probe', 'observations', 'followUpRules', 'ask', 'when', 'checks', 'guidance', 'stem', 'options', 'blocks', 'eligibleLevels', 'rotation'}
def norm(t): return re.sub(r'\s+', ' ', re.sub(r'[^\w\s]', ' ', t.lower())).strip()
found = []  # (kind, normalised)
def walk(v, kind, inexam):
    if isinstance(v, dict):
        for k, x in v.items(): walk(x, k if (k in PRIVATE or kind is None) else kind, inexam or k == 'exam')
    elif isinstance(v, list):
        for x in v: walk(x, kind, inexam)
    elif isinstance(v, str):
        if kind in PRIVATE or inexam:
            n = norm(v)
            if len(n) >= 18 and len(n.split()) >= 3: found.append(((('exam.' if inexam else '') + str(kind)), n))
walk(data, None, False)
secrets = sorted(set(found), key=lambda x: -len(x[1]))
def shingles(n, k=6):
    w = n.split(); return {' '.join(w[i:i+k]) for i in range(len(w) - k + 1)}
sh = {}
for kind, n in secrets:
    for s in shingles(n): sh.setdefault(s, kind)
EX_DIRS = ('.git/', '.github/', 'node_modules/', 'tests/', 'reference/', 'briefs/')
files = subprocess.run(['git', '-C', REPO, 'ls-files', '-co', '--exclude-standard'], capture_output=True, text=True).stdout.split('\n')
files = [f for f in files if f and not f.startswith('briefs/')]
def scan(name, text, hits):
    lines = text.split('\n')
    for i, line in enumerate(lines, 1):
        n = norm(line)
        if len(n) < 18: continue
        for kind, s in secrets:
            if s in n: hits.append((name, i, kind, 'exact')); break
        else:
            ws = n.split()
            for j in range(len(ws) - 5):
                k = sh.get(' '.join(ws[j:j+6]))
                if k: hits.append((name, i, k, '6-word run')); break
hits = []
for f in files:
    p = os.path.join(REPO, f)
    try: t = open(p, encoding='utf-8').read()
    except Exception: continue
    scan('repo:' + f, t, hits)
# The zip the workflow builds (same excludes).
zp = os.path.join(OUT, 'tangnest-thinking-quest.zip')
with zipfile.ZipFile(zp, 'w', zipfile.ZIP_DEFLATED) as z:
    for f in files:
        if f.startswith(EX_DIRS) or any(fnmatch.fnmatch(os.path.basename(f), p) for p in ['*.md', '*.html', '.gitignore', '.gitkeep', 'composer.json', 'composer.lock']): continue
        z.write(os.path.join(REPO, f), 'tangnest-thinking-quest/' + f)
with zipfile.ZipFile(zp) as z:
    names = z.namelist()
    for n in names:
        try: scan('zip:' + n, z.read(n).decode('utf-8'), hits)
        except UnicodeDecodeError: pass
print('private strings compared:', len(secrets), '| repo files:', len(files), '| zip files:', len(names))
print('zip has .html:', any(n.lower().endswith(('.html', '.htm')) for n in names), '| zip has .json:', [n for n in names if n.endswith('.json')], '| zip has tests/:', any('/tests/' in n for n in names))
for h in hits: print('MATCH', h[0], 'line', h[1], 'field kind', h[2], '(' + h[3] + ')')
print('matches:', len(hits))
if '--meta' in sys.argv:
    seen = set()
    for h in hits:
        if not h[0].startswith('repo:') or (h[0], h[1]) in seen: continue
        seen.add((h[0], h[1]))
        f = h[0][5:]
        line = open(os.path.join(REPO, f), encoding='utf-8').read().split('\n')[h[1] - 1]
        n = norm(line)
        words = [len(s2.split()) for kind, s2 in secrets if s2 in n or any(x in n for x in shingles(s2))]
        old = subprocess.run(['git', '-C', REPO, 'show', 'e026047:' + f], capture_output=True, text=True, encoding='utf-8')
        same_line_in_060 = old.returncode == 0 and line.strip() in old.stdout
        key = re.match(r"\s*'?([A-Za-z_]+)'?\s*=>", line)
        print(f, 'line', h[1], '| field kind', h[2], '| words in matched private string:', min(words) if words else '?', '| line already in 0.6.0:', same_line_in_060, '| PHP key on the line:', key.group(1) if key else '-')
# Accepted overlaps (owner decision 2026-12-26): local list in briefs/, matched by file and line hash.
import hashlib
acc = json.load(open(os.path.join(REPO, 'briefs', 'leakcheck-accepted.json'), encoding='utf-8'))['accepted']
acc_set = {(a['file'], a['sha256']) for a in acc}
new = []
for name, ln, kind, how in hits:
    rel = name[5:] if name.startswith('repo:') else name[4:].split('/', 1)[1]
    src = name.startswith('repo:') and open(os.path.join(REPO, rel), encoding='utf-8').read() or zipfile.ZipFile(zp).read(name[4:]).decode('utf-8')
    h = hashlib.sha256(src.split('\n')[ln - 1].strip().encode('utf-8')).hexdigest()
    if (rel, h) not in acc_set: new.append((name, ln, kind, how))
print('accepted overlaps:', len(hits) - len(new), '| NEW overlaps:', len(new))
for h in new: print('NEW', h[0], 'line', h[1], 'field kind', h[2], '(' + h[3] + ')')
sys.exit(1 if new else 0)
