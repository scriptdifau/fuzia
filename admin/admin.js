/* Gestione news – pagina /admin/
   Parla con il servizio api/admin.php (accesso con email e password, sessione sul server). */
(function () {
  'use strict';

  var $ = function (id) { return document.getElementById(id); };
  var API = '../api/admin.php';
  var csrf = '';
  var items = [];
  var editing = null;          // riga in modifica (null = nuova)

  function show(view) {
    ['login', 'list-view', 'edit-view', 'pw-view'].forEach(function (id) { $(id).hidden = (id !== view); });
    $('user').hidden = (view === 'login');
  }
  function say(id, text, kind) { var m = $(id); m.textContent = text || ''; m.className = 'msg' + (kind ? ' ' + kind : ''); }
  function human(err) { return (err && err.message) || String(err); }

  /* chiamata al servizio: GET semplice, POST con JSON (o FormData) e codice di protezione */
  async function api(action, data, form) {
    var opt = { method: data || form ? 'POST' : 'GET', credentials: 'same-origin', headers: {} };
    if (opt.method === 'POST') { opt.headers['X-CSRF-Token'] = csrf; }
    if (form) { opt.body = form; }
    else if (data) { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(data); }
    var r;
    try { r = await fetch(API + '?a=' + action, opt); } catch (e) { throw new Error('Connessione non riuscita.'); }
    var j = null;
    try { j = await r.json(); } catch (e) { /* risposta non JSON */ }
    if (r.status === 401 && action !== 'login') { items = []; show('login'); throw new Error((j && j.error) || 'Accedi per continuare.'); }
    if (!r.ok) { throw new Error((j && j.error) || 'Errore del server (' + r.status + ').'); }
    return j;
  }

  /* ---------- accesso ---------- */
  async function start() {
    try {
      var me = await api('me');
      csrf = me.csrf;
      if (!me.user) { show('login'); return; }
      $('user-email').textContent = me.user;
      show('list-view');
      load();
    } catch (e) {
      show('login');
      say('login-msg', human(e), 'err');
    }
  }
  $('login-form').addEventListener('submit', async function (e) {
    e.preventDefault();
    say('login-msg', 'Accesso in corso…');
    try {
      var r = await api('login', { email: $('login-email').value.trim(), password: $('login-pass').value });
      csrf = r.csrf;
      $('login-pass').value = '';
      say('login-msg', '');
      $('user-email').textContent = r.user;
      show('list-view');
      load();
    } catch (err) { say('login-msg', human(err), 'err'); }
  });
  $('logout').addEventListener('click', async function () {
    try { await api('logout', {}); } catch (e) { /* comunque si esce */ }
    items = []; show('login'); start();
  });

  /* ---------- cambio password ---------- */
  $('open-pw').addEventListener('click', function () {
    $('pw-form').reset(); say('pw-msg', '');
    show('pw-view');
    $('pw-cur').focus();
  });
  $('pw-cancel').addEventListener('click', function () { $('pw-form').reset(); show('list-view'); });
  $('pw-form').addEventListener('submit', async function (e) {
    e.preventDefault();
    var cur = $('pw-cur').value, n1 = $('pw-new').value, n2 = $('pw-new2').value;
    if (n1.length < 12) { say('pw-msg', 'La nuova password deve avere almeno 12 caratteri.', 'err'); return; }
    if (n1 !== n2) { say('pw-msg', 'Le due nuove password non coincidono.', 'err'); return; }
    var b = $('pw-save'); b.disabled = true; say('pw-msg', 'Salvataggio…');
    try {
      await api('password', { current: cur, 'new': n1 });
      $('pw-form').reset();
      say('list-msg', 'Password cambiata.', 'ok');
      show('list-view'); load();
    } catch (err) { say('pw-msg', human(err), 'err'); }
    finally { b.disabled = false; }
  });

  /* ---------- elenco ---------- */
  async function load() {
    say('list-msg', 'Caricamento…');
    try {
      items = (await api('list')).items;
    } catch (err) { say('list-msg', human(err), 'err'); return; }
    say('list-msg', items.length ? '' : 'Nessuna news: premi “Nuova news”.');
    render();
  }
  function thumb(it) {
    var u = it.immagine || '';
    return /^https?:\/\//i.test(u) ? u : (u ? '../' + u.replace(/^\//, '') : '');
  }
  function btn(label, cls, fn, disabled) {
    var b = document.createElement('button');
    b.type = 'button'; b.className = 'btn btn--ghost btn--sm ' + (cls || ''); b.textContent = label;
    if (disabled) { b.disabled = true; }
    b.addEventListener('click', fn);
    return b;
  }
  function render() {
    var ol = $('items');
    ol.textContent = '';
    items.forEach(function (it, i) {
      var li = document.createElement('li');
      li.className = 'item' + (it.visibile ? '' : ' item--off');
      var img = document.createElement('img');
      img.className = 'item__img'; img.alt = ''; img.src = thumb(it);
      var box = document.createElement('div');
      var t = document.createElement('p'); t.className = 'item__t'; t.textContent = it.titolo;
      var s = document.createElement('p'); s.className = 'item__s'; s.textContent = it.testata || '';
      box.appendChild(t); box.appendChild(s);
      if (!it.visibile) { var tag = document.createElement('span'); tag.className = 'item__tag'; tag.textContent = 'Nascosta'; box.appendChild(tag); }
      var btns = document.createElement('div'); btns.className = 'item__btns';
      btns.appendChild(btn('↑', '', function () { move(i, -1); }, i === 0));
      btns.appendChild(btn('↓', '', function () { move(i, 1); }, i === items.length - 1));
      btns.appendChild(btn(it.visibile ? 'Nascondi' : 'Mostra', '', function () { toggle(it); }));
      btns.appendChild(btn('Modifica', '', function () { openEditor(it); }));
      btns.appendChild(btn('Elimina', '', function () { remove(it); }));
      li.appendChild(img); li.appendChild(box); li.appendChild(btns);
      ol.appendChild(li);
    });
  }
  async function move(i, dir) {
    var j = i + dir;
    if (j < 0 || j >= items.length) { return; }
    var a = items.slice(); var t = a[i]; a[i] = a[j]; a[j] = t;
    say('list-msg', 'Salvataggio ordine…');
    try { await api('reorder', { ids: a.map(function (it) { return it.id; }) }); } catch (err) { say('list-msg', human(err), 'err'); return; }
    load();
  }
  function payload(it, over) {
    var d = { id: it.id, testata: it.testata, titolo: it.titolo, descrizione: it.descrizione, link: it.link, immagine: it.immagine, visibile: it.visibile };
    for (var k in over) { d[k] = over[k]; }
    return d;
  }
  async function toggle(it) {
    try { await api('save', payload(it, { visibile: !it.visibile })); } catch (err) { say('list-msg', human(err), 'err'); return; }
    load();
  }
  async function remove(it) {
    if (!window.confirm('Eliminare questa news?\n\n' + it.titolo)) { return; }
    try { await api('delete', { id: it.id }); } catch (err) { say('list-msg', human(err), 'err'); return; }
    load();
  }

  /* ---------- modifica ---------- */
  $('new').addEventListener('click', function () { openEditor(null); });
  $('cancel').addEventListener('click', function () { show('list-view'); });
  function openEditor(it) {
    editing = it;
    $('edit-title').textContent = it ? 'Modifica news' : 'Nuova news';
    $('f-testata').value = it ? (it.testata || '') : '';
    $('f-titolo').value = it ? it.titolo : '';
    $('f-descrizione').value = it ? (it.descrizione || '') : '';
    $('f-link').value = it ? (it.link || '') : '';
    $('f-visibile').checked = it ? !!it.visibile : true;
    $('f-file').value = '';
    var p = $('f-preview');
    if (it && it.immagine) { p.src = thumb(it); p.hidden = false; } else { p.removeAttribute('src'); p.hidden = true; }
    say('edit-msg', '');
    show('edit-view');
    $('f-titolo').focus();
  }
  $('f-file').addEventListener('change', function () {
    var f = this.files[0], p = $('f-preview');
    if (!f) { return; }
    p.src = URL.createObjectURL(f); p.hidden = false;
  });

  // ritaglio quadrato al centro, lato massimo 1400 px, JPEG
  function squareJpeg(file) {
    return new Promise(function (resolve, reject) {
      var url = URL.createObjectURL(file), img = new Image();
      img.onload = function () {
        var side = Math.min(img.naturalWidth, img.naturalHeight), out = Math.min(side, 1400);
        var c = document.createElement('canvas'); c.width = c.height = out;
        c.getContext('2d').drawImage(img, (img.naturalWidth - side) / 2, (img.naturalHeight - side) / 2, side, side, 0, 0, out, out);
        URL.revokeObjectURL(url);
        c.toBlob(function (b) { b ? resolve(b) : reject(new Error('Immagine non valida')); }, 'image/jpeg', 0.88);
      };
      img.onerror = function () { URL.revokeObjectURL(url); reject(new Error('Impossibile leggere la foto.')); };
      img.src = url;
    });
  }

  $('edit-form').addEventListener('submit', async function (e) {
    e.preventDefault();
    var link = $('f-link').value.trim();
    if (link && !/^https?:\/\//i.test(link)) { say('edit-msg', 'Il link deve iniziare con http:// o https://', 'err'); return; }
    var titolo = $('f-titolo').value.trim();
    if (!titolo) { say('edit-msg', 'Il titolo è obbligatorio.', 'err'); return; }
    var save = $('save'); save.disabled = true; say('edit-msg', 'Salvataggio…');
    try {
      var row = {
        testata: $('f-testata').value.trim() || null,
        titolo: titolo,
        descrizione: $('f-descrizione').value.trim() || null,
        link: link || null,
        immagine: editing ? editing.immagine : null,
        visibile: $('f-visibile').checked
      };
      if (editing) { row.id = editing.id; }
      var file = $('f-file').files[0];
      if (file) {
        say('edit-msg', 'Caricamento foto…');
        var blob = await squareJpeg(file);
        var fd = new FormData();
        fd.append('file', blob, 'foto.jpg');
        row.immagine = (await api('upload', null, fd)).immagine;
      }
      await api('save', row);
      show('list-view'); load();
    } catch (err) {
      say('edit-msg', human(err), 'err');
    } finally {
      save.disabled = false;
    }
  });

  start();
})();
