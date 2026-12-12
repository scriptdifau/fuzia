<?php
// Servizio della pagina /admin/ (gestione notizie). Risponde sempre in JSON.
//   GET  ?a=me      → stato dell'accesso (e codice CSRF)
//   POST ?a=login   {email, password}
//   POST ?a=logout
//   POST ?a=password {current, new}   → cambia la password dell'utente collegato
//   GET  ?a=list    → tutte le notizie, anche nascoste
//   POST ?a=save    {id?, testata, titolo, descrizione, link, immagine, visibile}
//   POST ?a=delete  {id}
//   POST ?a=reorder {ids:[…]}
//   POST ?a=upload  (multipart, campo «file»)
declare(strict_types=1);
require __DIR__ . '/lib.php';

header('Cache-Control: no-store');
start_session();
$a = (string)($_GET['a'] ?? '');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$body = [];
if ($method === 'POST' && stripos((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json') === 0) {
    $body = json_decode((string)file_get_contents('php://input'), true);
    if (!is_array($body)) { fail(400, 'Richiesta non valida.'); }
}

if ($a === 'me') {
    $u = current_admin();
    out($u ? ['user' => $u['email'], 'csrf' => csrf_token()] : ['user' => null, 'csrf' => csrf_token()]);
}

if ($a === 'login') {
    if ($method !== 'POST') { fail(405, 'Metodo non consentito.'); }
    require_csrf();
    if (login_blocked()) { fail(429, 'Troppi tentativi: riprova tra 15 minuti.'); }
    $email = strtolower(trim((string)($body['email'] ?? '')));
    $pass = (string)($body['password'] ?? '');
    $s = db()->prepare('SELECT id, email, password_hash FROM admins WHERE email = ?');
    $s->execute([$email]);
    $r = $s->fetch();
    $hash = $r ? (string)$r['password_hash'] : password_hash('x', PASSWORD_DEFAULT);   // tempo di risposta simile se l'utente non esiste
    if (!$r || !password_verify($pass, $hash)) { login_failed(); fail(401, 'Email o password non corrette.'); }
    login_ok();
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$r['id'];
    $_SESSION['email'] = (string)$r['email'];
    unset($_SESSION['csrf']);
    out(['user' => $r['email'], 'csrf' => csrf_token()]);
}

if (!current_admin()) { fail(401, 'Accedi per continuare.'); }

if ($a === 'logout') {
    if ($method !== 'POST') { fail(405, 'Metodo non consentito.'); }
    require_csrf();
    $_SESSION = [];
    session_destroy();
    out(['ok' => true]);
}

if ($a === 'list') {
    $rows = db()->query('SELECT * FROM news ORDER BY posizione ASC, id DESC')->fetchAll();
    out(['items' => array_map('row_out', $rows)]);
}

if ($method !== 'POST') { fail(405, 'Metodo non consentito.'); }
require_csrf();

if ($a === 'password') {
    // cambio della propria password: serve quella attuale; i tentativi sbagliati contano come accessi falliti
    if (login_blocked()) { fail(429, 'Troppi tentativi: riprova tra 15 minuti.'); }
    $cur = (string)($body['current'] ?? '');
    $new = (string)($body['new'] ?? '');
    $s = db()->prepare('SELECT password_hash FROM admins WHERE id = ?');
    $s->execute([current_admin()['id']]);
    $r = $s->fetch();
    if (!$r || !password_verify($cur, (string)$r['password_hash'])) { login_failed(); fail(422, 'La password attuale non è corretta.'); }
    if (mb_strlen($new, 'UTF-8') < 12) { fail(422, 'La nuova password deve avere almeno 12 caratteri.'); }
    if (strlen($new) > 72) { fail(422, 'La nuova password può avere al massimo 72 caratteri.'); }   // oltre i 72 byte bcrypt ignora il resto
    if (hash_equals($cur, $new)) { fail(422, 'La nuova password deve essere diversa da quella attuale.'); }
    db()->prepare('UPDATE admins SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), current_admin()['id']]);
    session_regenerate_id(true);
    out(['ok' => true]);
}

if ($a === 'save') {
    $d = validate_news($body);
    $id = (int)($body['id'] ?? 0);
    $pdo = db();
    if ($id > 0) {
        $old = $pdo->prepare('SELECT immagine FROM news WHERE id = ?');
        $old->execute([$id]);
        $o = $old->fetch();
        if (!$o) { fail(404, 'Notizia non trovata.'); }
        $pdo->prepare('UPDATE news SET testata=?, titolo=?, descrizione=?, link=?, immagine=?, visibile=? WHERE id=?')
            ->execute([$d['testata'], $d['titolo'], $d['descrizione'], $d['link'], $d['immagine'], $d['visibile'], $id]);
        if ($o['immagine'] && $o['immagine'] !== $d['immagine']) { remove_upload($o['immagine']); }
    } else {
        $min = $pdo->query('SELECT MIN(posizione) FROM news')->fetchColumn();
        $pos = $min === null || $min === false ? 0 : (int)$min - 1;                      // la nuova va in cima
        $pdo->prepare('INSERT INTO news (posizione, visibile, testata, titolo, descrizione, immagine, link, created_at) VALUES (?,?,?,?,?,?,?,?)')
            ->execute([$pos, $d['visibile'], $d['testata'], $d['titolo'], $d['descrizione'], $d['immagine'], $d['link'], date('Y-m-d H:i:s')]);
        $id = (int)$pdo->lastInsertId();
    }
    out(['ok' => true, 'id' => $id]);
}

if ($a === 'delete') {
    $id = (int)($body['id'] ?? 0);
    $s = db()->prepare('SELECT immagine FROM news WHERE id = ?');
    $s->execute([$id]);
    $o = $s->fetch();
    if (!$o) { fail(404, 'Notizia non trovata.'); }
    db()->prepare('DELETE FROM news WHERE id = ?')->execute([$id]);
    remove_upload($o['immagine']);
    out(['ok' => true]);
}

if ($a === 'reorder') {
    $ids = $body['ids'] ?? null;
    if (!is_array($ids) || !$ids) { fail(422, 'Ordine non valido.'); }
    $pdo = db();
    $pdo->beginTransaction();
    $u = $pdo->prepare('UPDATE news SET posizione = ? WHERE id = ?');
    foreach (array_values($ids) as $i => $id) { $u->execute([$i, (int)$id]); }
    $pdo->commit();
    out(['ok' => true]);
}

if ($a === 'upload') {
    $f = $_FILES['file'] ?? null;
    if (!$f || ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) { fail(422, 'Caricamento non riuscito.'); }
    if ($f['size'] > MAX_IMG_BYTES) { fail(422, 'La foto supera i 6 MB.'); }
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) { fail(422, 'La foto deve essere JPG, PNG o WebP.'); }
    $dir = uploads_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) { fail(500, 'Impossibile creare la cartella delle foto.'); }
    $name = date('YmdHis') . '-' . bin2hex(random_bytes(4)) . '.jpg';
    $dest = $dir . '/' . $name;
    if (function_exists('imagecreatefromstring')) {
        // si ricodifica sempre in JPEG: elimina metadati e qualunque contenuto che non sia un'immagine vera
        $im = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
        if (!$im) { fail(422, 'Foto non leggibile.'); }
        $w = imagesx($im); $h = imagesy($im); $max = 1600;
        if (max($w, $h) > $max) {
            $k = $max / max($w, $h);
            $r = imagescale($im, (int)round($w * $k), (int)round($h * $k));
            if ($r) { imagedestroy($im); $im = $r; }
        }
        $flat = imagecreatetruecolor(imagesx($im), imagesy($im));
        imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
        imagecopy($flat, $im, 0, 0, 0, 0, imagesx($im), imagesy($im));
        $ok = imagejpeg($flat, $dest, 88);
        imagedestroy($im); imagedestroy($flat);
        if (!$ok) { fail(500, 'Salvataggio della foto non riuscito.'); }
    } elseif ($info[2] === IMAGETYPE_JPEG) {
        if (!move_uploaded_file($f['tmp_name'], $dest)) { fail(500, 'Salvataggio della foto non riuscito.'); }
    } else {
        fail(500, 'Il server non può elaborare questo formato: usa un JPG.');
    }
    out(['immagine' => 'uploads/news/' . $name]);
}

fail(404, 'Azione sconosciuta.');
