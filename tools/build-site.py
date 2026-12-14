"""Costruisce il sito pronto da pubblicare nella cartella _site (o in quella indicata).

    python tools/build-site.py            -> _site/
    python tools/build-site.py DIR
    python tools/build-site.py _site --senza-php     (senza la cartella api/, che richiede PHP: serve solo per provare il sito statico)

Fa gli stessi passaggi della pubblicazione su VHosting (.github/workflows/deploy-ftp.yml usa questo script):
  1. copia i file del repository (solo quelli versionati), esclusi documenti interni e strumenti;
  2. crea le versioni leggere delle foto (-900) e controlla che quelle citate in index.html esistano;
  3. genera la versione inglese (en/index.html) da i18n/traduzioni.csv;
  4. aggiunge ?v=<codice> a stili, script e immagini della home, così i browser non usano copie vecchie.
Serve Python 3 con Pillow (pip install pillow) e git. Il risultato si può caricare così com'è su qualunque hosting."""
import os
import re
import shutil
import subprocess
import sys

ROOT = os.path.abspath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..'))
ARGS = [a for a in sys.argv[1:] if not a.startswith('--')]
OUT = os.path.abspath(ARGS[0]) if ARGS else os.path.join(ROOT, '_site')
EXCLUDE = {'.github', 'design', 'tools', 'i18n', 'supabase', 'consegna', '_site',
           'README.md', 'PROMEMORIA.md', 'GUIDA.md', '.gitignore'}


if '--senza-php' in sys.argv:
    EXCLUDE.add('api')


def run(*cmd):
    subprocess.run(cmd, cwd=ROOT, check=True)


if os.path.isdir(OUT):
    shutil.rmtree(OUT)
os.makedirs(OUT)

files = subprocess.run(['git', 'ls-files', '-z'], cwd=ROOT, check=True, capture_output=True).stdout.decode('utf-8').split('\0')
n = 0
for f in files:
    if not f or f.split('/')[0] in EXCLUDE or f in EXCLUDE:
        continue
    dst = os.path.join(OUT, f)
    os.makedirs(os.path.dirname(dst), exist_ok=True)
    shutil.copyfile(os.path.join(ROOT, f), dst)
    n += 1
print('file copiati:', n)

run(sys.executable, 'tools/make-variants.py', os.path.join(OUT, 'assets', 'img'))
with open(os.path.join(OUT, 'index.html'), encoding='utf-8') as fh:
    home = fh.read()
missing = [m for m in sorted(set(re.findall(r'assets/img/[A-Za-z0-9_-]+-900\.jpg', home))) if not os.path.isfile(os.path.join(OUT, m))]
if missing:
    sys.exit('Manca: ' + ', '.join(missing))

open(os.path.join(OUT, '.nojekyll'), 'w').close()      # serviva a GitHub Pages, sugli altri hosting è innocuo
run(sys.executable, 'tools/i18n.py', 'build', '--out', OUT)

V = (os.environ.get('GITHUB_SHA') or subprocess.run(['git', 'rev-parse', 'HEAD'], cwd=ROOT, capture_output=True).stdout.decode()).strip()[:7] or 'dev'
for page in ('index.html', os.path.join('en', 'index.html')):
    p = os.path.join(OUT, page)
    if not os.path.isfile(p):
        continue
    with open(p, encoding='utf-8', newline='') as fh:
        t = fh.read()
    t = re.sub(r'(css/style\.css|js/main\.js|js/motion\.js)"', r'\1?v=%s"' % V, t)
    # solo i percorsi relativi (non gli indirizzi completi di og:image e dati strutturati)
    t = re.sub(r'(?<![/\w])(assets/img/[A-Za-z0-9_-]+\.(?:jpg|svg))', r'\1?v=%s' % V, t)
    with open(p, 'w', encoding='utf-8', newline='') as fh:
        fh.write(t)
print('sito pronto in', OUT, '(versione %s)' % V)
