"""Prova del servizio PHP (api/) in locale, con SQLite e il server integrato di PHP. Uso: python tools/api-test/prova.py
Serve PHP 8.x con le estensioni pdo_sqlite, gd e mbstring (qui attivate da riga di comando) e Pillow."""
import http.cookiejar, io, json, os, shutil, sqlite3, subprocess, sys, tempfile, time, urllib.error, urllib.request, uuid

ROOT = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..'))
PHP = shutil.which('php') or sys.exit('php non trovato')
EXT = os.path.join(os.path.dirname(PHP), 'ext')
FLAGS = ['-d', 'extension_dir=' + EXT] + [x for e in ('pdo_sqlite', 'sqlite3', 'gd', 'mbstring', 'fileinfo', 'openssl') for x in ('-d', 'extension=' + e)]
tmp = tempfile.mkdtemp()
site = os.path.join(tmp, 'site')
subprocess.run([sys.executable, os.path.join(ROOT, 'tools', 'build-site.py'), site], cwd=ROOT, check=True, capture_output=True)
dbf = os.path.join(tmp, 'test.db')
con = sqlite3.connect(dbf)
con.executescript(open(os.path.join(ROOT, 'tools', 'api-test', 'schema-sqlite.sql'), encoding='utf-8').read())
con.executescript(open(os.path.join(ROOT, 'api', 'seed.sql'), encoding='utf-8').read().replace('NOW()', "'2026-01-01 00:00:00'").replace('\\\\', '\\'))
con.commit(); con.close()
cfgf = os.path.join(tmp, 'config.php')
open(cfgf, 'w').write("<?php return ['dsn' => 'sqlite:" + dbf.replace('\\', '/') + "'];")
env = dict(os.environ, FUZIA_CONFIG=cfgf)
PASSWORD = 'prova-password-123'
r = subprocess.run([PHP] + FLAGS + [os.path.join(site, 'api', 'create-admin.php'), 'Prova@Esempio.it'], input=PASSWORD + '\n', text=True, capture_output=True, env=env)
assert 'Utente creato' in r.stdout, r.stdout + r.stderr
# password da file (per hosting senza SSH): creato con 'File@Esempio.it', file cancellato dopo l'uso; troppo corta rifiutata
pwf = os.path.join(tmp, 'pw.txt')
open(pwf, 'w').write('password-da-file-123\n')
r = subprocess.run([PHP] + FLAGS + [os.path.join(site, 'api', 'create-admin.php'), 'File@Esempio.it', pwf], text=True, capture_output=True, env=env)
assert 'Utente creato' in r.stdout and not os.path.exists(pwf), r.stdout + r.stderr
open(pwf, 'w').write('corta\n')
r = subprocess.run([PHP] + FLAGS + [os.path.join(site, 'api', 'create-admin.php'), 'Corta@Esempio.it', pwf], text=True, capture_output=True, env=env)
assert r.returncode == 1 and 'troppo corta' in r.stderr and not os.path.exists(pwf), r.stdout + r.stderr
srv =subprocess.Popen([PHP] + FLAGS + ['-S', '127.0.0.1:8770', '-t', site], env=env, stdout=subprocess.DEVNULL, stderr=subprocess.DEVNULL)
time.sleep(1.5)
B = 'http://127.0.0.1:8770/'
ok = fail = 0
def check(name, cond, extra=''):
    global ok, fail
    if cond: ok += 1; print('  ok  ', name)
    else: fail += 1; print('  FALLITO', name, extra)
cj = http.cookiejar.CookieJar()
op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(cj))
def call(path, data=None, csrf=None, raw=None, ctype=None, opener=op):
    h = {}
    if csrf: h['X-CSRF-Token'] = csrf
    body = raw
    if data is not None: body = json.dumps(data).encode(); h['Content-Type'] = 'application/json'
    if ctype: h['Content-Type'] = ctype
    rq = urllib.request.Request(B + path, data=body, headers=h, method='POST' if body is not None else 'GET')
    try:
        with opener.open(rq) as x: return x.status, json.loads(x.read().decode() or 'null'), x.headers
    except urllib.error.HTTPError as e:
        t = e.read().decode()
        try: return e.code, json.loads(t), e.headers
        except Exception: return e.code, t, e.headers
try:
    print('Pubblico')
    s, d, h = call('api/news.php')
    check('elenco pubblico: 3 notizie', s == 200 and len(d['items']) == 3, (s, d))
    check('nessun cookie sul servizio pubblico', not list(cj))
    check('campi attesi', set(d['items'][0]) == {'testata', 'titolo', 'descrizione', 'immagine', 'link'})
    s, d, h = call('api/news.php', data={})
    check('POST sul pubblico rifiutato (405)', s == 405)
    print('Area riservata')
    s, d, h = call('api/admin.php?a=list')
    check('senza accesso: 401', s == 401)
    s, d, h = call('api/admin.php?a=me'); csrf = d['csrf']
    check('me: senza utente, con codice csrf', d['user'] is None and len(csrf) == 64)
    cookie = [c for c in cj if c.name == 'FUZIASESS'][0]
    check('cookie di sessione httponly e SameSite=Strict', cookie.has_nonstandard_attr('HttpOnly') and 'strict' in str(cookie._rest).lower(), cookie._rest)
    s, d, h = call('api/admin.php?a=login', {'email': 'prova@esempio.it', 'password': 'sbagliata'}, csrf)
    check('password errata: 401', s == 401)
    s, d, h = call('api/admin.php?a=login', {'email': 'prova@esempio.it', 'password': PASSWORD})
    check('login senza csrf: 403', s == 403)
    s, d, h = call('api/admin.php?a=login', {'email': 'Prova@Esempio.it', 'password': PASSWORD}, csrf)
    check('login corretto (email case-insensitive)', s == 200 and d['user'] == 'prova@esempio.it', (s, d))
    csrf = d['csrf']
    s, d, h = call('api/admin.php?a=list')
    check('list: 3 notizie con id', s == 200 and len(d['items']) == 3 and all('id' in i for i in d['items']))
    items = d['items']
    s, d, h = call('api/admin.php?a=save', {'titolo': 'x'})
    check('POST senza csrf: 403', s == 403)
    s, d, h = call('api/admin.php?a=save', {'titolo': ''}, csrf)
    check('titolo vuoto: 422', s == 422)
    s, d, h = call('api/admin.php?a=save', {'titolo': 'T', 'link': 'javascript:alert(1)'}, csrf)
    check('link non http: 422', s == 422)
    s, d, h = call('api/admin.php?a=save', {'titolo': 'T', 'immagine': '../../etc/passwd'}, csrf)
    check('immagine con percorso strano: 422', s == 422)
    # upload
    from PIL import Image
    im = io.BytesIO(); Image.new('RGB', (900, 900), (200, 30, 30)).save(im, 'JPEG'); jpg = im.getvalue()
    bd = uuid.uuid4().hex
    def multipart(name, fn, ct, data):
        return ('--%s\r\nContent-Disposition: form-data; name="file"; filename="%s"\r\nContent-Type: %s\r\n\r\n' % (bd, fn, ct)).encode() + data + ('\r\n--%s--\r\n' % bd).encode()
    s, d, h = call('api/admin.php?a=upload', csrf=csrf, raw=multipart('file', 'a.jpg', 'image/jpeg', jpg), ctype='multipart/form-data; boundary=' + bd)
    check('upload di un JPG', s == 200 and d['immagine'].startswith('uploads/news/') and d['immagine'].endswith('.jpg'), (s, d))
    up = d['immagine']
    check('file salvato e raggiungibile', os.path.isfile(os.path.join(site, up)) and urllib.request.urlopen(B + up).status == 200)
    s, d, h = call('api/admin.php?a=upload', csrf=csrf, raw=multipart('file', 'a.php.jpg', 'image/jpeg', b'<?php echo 1; ?>'), ctype='multipart/form-data; boundary=' + bd)
    check('upload di un file non immagine: 422', s == 422, (s, d))
    s, d, h = call('api/admin.php?a=save', {'testata': 'Prova', 'titolo': 'Nuova notizia\nsu due righe', 'descrizione': 'Testo', 'link': 'https://esempio.it/a', 'immagine': up, 'visibile': True}, csrf)
    check('nuova notizia', s == 200 and d['id'] > 0, (s, d)); nid = d['id']
    s, d, h = call('api/admin.php?a=list')
    check('la nuova è in cima', d['items'][0]['id'] == nid)
    s, d, h = call('api/news.php')
    check('compare sul sito pubblico, per prima', d['items'][0]['titolo'].startswith('Nuova notizia') and len(d['items']) == 4)
    ids = [i['id'] for i in call('api/admin.php?a=list')[1]['items']]
    s, d, h = call('api/admin.php?a=reorder', {'ids': ids[::-1]}, csrf)
    check('riordino', s == 200 and call('api/admin.php?a=list')[1]['items'][0]['id'] == ids[-1])
    row = [i for i in call('api/admin.php?a=list')[1]['items'] if i['id'] == nid][0]
    row['visibile'] = False
    s, d, h = call('api/admin.php?a=save', row, csrf)
    check('nascondi', s == 200 and len(call('api/news.php')[1]['items']) == 3)
    row['immagine'] = None
    s, d, h = call('api/admin.php?a=save', row, csrf)
    check('cambio foto elimina il file caricato', s == 200 and not os.path.exists(os.path.join(site, up)))
    s, d, h = call('api/admin.php?a=delete', {'id': nid}, csrf)
    check('elimina', s == 200 and len(call('api/admin.php?a=list')[1]['items']) == 3)
    s, d, h = call('api/admin.php?a=delete', {'id': 99999}, csrf)
    check('elimina inesistente: 404', s == 404)
    print('Cambio password')
    NEW = 'nuova-password-456'
    op3 = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    s, d, h = call('api/admin.php?a=password', {'current': PASSWORD, 'new': NEW}, opener=op3)
    check('senza accesso: 401', s == 401, (s, d))
    s, d, h = call('api/admin.php?a=password', {'current': PASSWORD, 'new': NEW})
    check('senza csrf: 403', s == 403, (s, d))
    s, d, h = call('api/admin.php?a=password', {'current': 'sbagliata', 'new': NEW}, csrf)
    check('password attuale errata: 422', s == 422 and 'attuale' in d['error'], (s, d))
    s, d, h = call('api/admin.php?a=password', {'current': PASSWORD, 'new': 'corta'}, csrf)
    check('nuova troppo corta: 422', s == 422 and '12' in d['error'], (s, d))
    s, d, h = call('api/admin.php?a=password', {'current': PASSWORD, 'new': 'x' * 73}, csrf)
    check('nuova oltre 72 caratteri: 422', s == 422 and '72' in d['error'], (s, d))
    s, d, h = call('api/admin.php?a=password', {'current': PASSWORD, 'new': PASSWORD}, csrf)
    check('nuova uguale all\'attuale: 422', s == 422, (s, d))
    s, d, h = call('api/admin.php?a=password', {'current': PASSWORD, 'new': NEW}, csrf)
    check('cambio riuscito', s == 200 and d.get('ok') is True, (s, d))
    check('resta collegato dopo il cambio', call('api/admin.php?a=list')[0] == 200)
    op4 = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    c4 = call('api/admin.php?a=me', opener=op4)[1]['csrf']
    s, d, h = call('api/admin.php?a=login', {'email': 'prova@esempio.it', 'password': PASSWORD}, c4, opener=op4)
    check('la vecchia password non entra più', s == 401, (s, d))
    s, d, h = call('api/admin.php?a=login', {'email': 'prova@esempio.it', 'password': NEW}, c4, opener=op4)
    check('la nuova password entra', s == 200, (s, d))
    s, d, h = call('api/admin.php?a=logout', {}, csrf)
    check('logout', s == 200 and call('api/admin.php?a=list')[0] == 401)
    print('Protezione accessi')
    op2 = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
    c2 = call('api/admin.php?a=me', opener=op2)[1]['csrf']
    codes = [call('api/admin.php?a=login', {'email': 'prova@esempio.it', 'password': 'no%d' % i}, c2, opener=op2)[0] for i in range(10)]
    check('dopo 8 errori: 429', codes[:8] == [401] * 8 and codes[8] == 429, codes)
    s, d, h = call('api/admin.php?a=login', {'email': 'prova@esempio.it', 'password': PASSWORD}, c2, opener=op2)
    check('anche la password giusta è bloccata nella finestra', s == 429)
finally:
    srv.terminate()
    shutil.rmtree(tmp, ignore_errors=True)
print('\nRisultato: %d ok, %d falliti' % (ok, fail))
sys.exit(1 if fail else 0)
