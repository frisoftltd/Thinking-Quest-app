"""
Prepares a work folder for the browser harness from a clean checkout (Windows).

The harness files in tests/Browser carry placeholders instead of machine paths. This script copies
them into a work folder (outside the repository, so generated pages never land in git), fills the
placeholders in, fetches Tutor LMS 4.2.5 (free, GPL) for its CSS, and creates the throwaway MariaDB
data folder.

  python tests/Browser/setup.py [--work DIR] [--plugin DIR] [--prev DIR] [--tutor DIR] [--mariadb DIR]

  --work     work folder (default: %TEMP%\\tq-browser)
  --plugin   plugin checkout to test (default: this repository)
  --prev     checkout of the previous release, for the setting-off comparison and the rollback
             check (e.g. git worktree add ..\\tq-prev v0.10.0). Optional.
  --tutor    folder that contains tutor\\assets\\css (Tutor LMS 4.2.5). Default: download
             https://downloads.wordpress.org/plugin/tutor.4.2.5.zip
  --mariadb  MariaDB bin folder (default: the newest C:\\Program Files\\MariaDB *\\bin)

Then follow README.md.
"""
import argparse, glob, io, os, re, shutil, subprocess, sys, tempfile, urllib.request, zipfile

HERE = os.path.dirname(os.path.abspath(__file__))
SKIP = {'README.md', 'setup.py', 'requirements.txt'}


def forms(path):
    p = os.path.abspath(path).replace('/', '\\').rstrip('\\')
    fwd = p.replace('\\', '/')
    bash = '/' + fwd[0].lower() + fwd[2:] if re.match(r'^[A-Za-z]:', fwd) else fwd
    return p, fwd, bash


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument('--work', default=os.path.join(tempfile.gettempdir(), 'tq-browser'))
    ap.add_argument('--plugin', default=os.path.dirname(os.path.dirname(HERE)))
    ap.add_argument('--prev', default='')
    ap.add_argument('--tutor', default='')
    ap.add_argument('--mariadb', default='')
    a = ap.parse_args()

    mbin = a.mariadb or (sorted(glob.glob(r'C:\Program Files\MariaDB *\bin')) or [''])[-1]
    if not mbin or not os.path.exists(os.path.join(mbin, 'mariadbd.exe')):
        sys.exit('MariaDB not found: install MariaDB (any 10.6+ / 11.x / 12.x) or pass --mariadb')

    ww, wf, wb = forms(a.work)
    pw, pf, pb = forms(a.plugin)
    name = os.path.basename(pf)
    url_re = re.sub(r'([\\^$.|?*+()\[\]{}/-])', r'\\\1', 'file:///' + pf + '/')
    tokens = {
        '@@WORK_WIN@@': ww, '@@WORK_FWD@@': wf, '@@WORK_BASH@@': wb,
        '@@PLUGIN_WIN@@': pw, '@@PLUGIN_FWD@@': pf, '@@PLUGIN_BASH@@': pb,
        '@@PLUGIN_NAME@@': name, '@@PLUGIN_URL_RE@@': url_re,
        '@@MARIADBD_FWD@@': os.path.join(mbin, 'mariadbd.exe').replace('\\', '/'),
    }
    os.makedirs(ww, exist_ok=True)
    n = 0
    for dp, dn, fn in os.walk(HERE):
        rel = os.path.relpath(dp, HERE)
        for f in fn:
            if rel == '.' and f in SKIP:
                continue
            src = os.path.join(dp, f)
            dst = os.path.join(ww, rel, f)
            os.makedirs(os.path.dirname(dst), exist_ok=True)
            t = io.open(src, encoding='utf-8', errors='surrogateescape', newline='').read()
            for k, v in tokens.items():
                t = t.replace(k, v)
            io.open(dst, 'w', encoding='utf-8', errors='surrogateescape', newline='').write(t)
            n += 1
    for d in ('harness', 'v0100/results', 'v0100/off', 'v0100/leak', 'v0110/results', 'v0110/off', 'v0120/results', 'v0120/off', 'v0130/results', 'v0130/off', 'v0130/pics', 'v0140/results', 'v0140/off', 'v0140/pics', 'v0141/results', 'v0141/off', 'v0142/results', 'v0142/off'):
        os.makedirs(os.path.join(ww, d), exist_ok=True)
    print('copied', n, 'files to', ww)

    # Tutor 4.2.5 (free) CSS, used by the generated pages.
    tdst = os.path.join(ww, 'tutor-4.2.5')
    if not os.path.exists(os.path.join(tdst, 'tutor', 'assets', 'css')):
        if a.tutor:
            shutil.copytree(os.path.join(a.tutor, 'tutor') if os.path.isdir(os.path.join(a.tutor, 'tutor')) else a.tutor, os.path.join(tdst, 'tutor'))
        else:
            print('downloading Tutor LMS 4.2.5 from wordpress.org ...')
            data = urllib.request.urlopen('https://downloads.wordpress.org/plugin/tutor.4.2.5.zip', timeout=120).read()
            zipfile.ZipFile(io.BytesIO(data)).extractall(tdst)
    print('tutor css:', os.path.exists(os.path.join(tdst, 'tutor', 'assets', 'css')))

    # Previous release (setting-off comparison, rollback check).
    if a.prev:
        pdst = os.path.join(ww, 'prev')
        if os.path.exists(pdst):
            shutil.rmtree(pdst)
        shutil.copytree(a.prev, pdst, ignore=shutil.ignore_patterns('.git', 'tests', 'briefs', 'node_modules'))
        print('previous release copied to', pdst)

    # Throwaway MariaDB data folder (root, no password, 127.0.0.1:33950 only).
    ddir = os.path.join(ww, 'db050', 'data')
    if not os.path.exists(ddir):
        os.makedirs(os.path.dirname(ddir), exist_ok=True)
        subprocess.run([os.path.join(mbin, 'mariadb-install-db.exe'), '--datadir=' + ddir], check=True)
    print('database folder:', ddir)
    print('\nNext: see README.md (work folder: %s)' % ww)


if __name__ == '__main__':
    main()
