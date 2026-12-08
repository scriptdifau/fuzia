<?php
// Funzioni comuni del servizio notizie (non si apre da browser: vedi api/.htaccess).
declare(strict_types=1);

const MAX_IMG_BYTES = 6 * 1024 * 1024;       // foto caricata: massimo 6 MB
const SESSION_IDLE = 8 * 3600;               // sessione di /admin/: scade dopo 8 ore senza attività
const LOGIN_MAX_FAILS = 8;                   // tentativi di accesso falliti consentiti ...
const LOGIN_WINDOW = 900;                    // ... ogni 15 minuti per indirizzo IP

function cfg(): array {
    static $c = null;
    if ($c === null) {
        $f = getenv('FUZIA_CONFIG') ?: __DIR__ . '/config.php';
        if (!is_file($f)) { fail(500, 'Configurazione mancante (api/config.php).'); }
        $c = require $f;
    }
    return $c;
}

function db(): PDO {
    static $p = null;
    if ($p === null) {
        $c = cfg();
        try {
            $p = new PDO($c['dsn'], $c['user'] ?? null, $c['pass'] ?? null, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (Throwable $e) {
            error_log('fuzia db: ' . $e->getMessage());
            fail(500, 'Database non raggiungibile.');
        }
    }
    return $p;
}

function out($data, int $code = 200): never {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
function fail(int $code, string $msg): never { out(['error' => $msg], $code); }

function is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

// ---------- sessione (solo area riservata: il sito pubblico non usa cookie) ----------
function start_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE) { return; }
    ini_set('session.use_strict_mode', '1');
    session_name('FUZIASESS');
    $path = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/api/admin.php')), '/') . '/';
    session_set_cookie_params(['lifetime' => 0, 'path' => $path, 'secure' => is_https(), 'httponly' => true, 'samesite' => 'Strict']);
    session_start();
    if (isset($_SESSION['last']) && time() - (int)$_SESSION['last'] > SESSION_IDLE) {
        $_SESSION = [];
        session_regenerate_id(true);
    }
    $_SESSION['last'] = time();
}
function current_admin(): ?array {
    return isset($_SESSION['uid']) ? ['id' => (int)$_SESSION['uid'], 'email' => (string)$_SESSION['email']] : null;
}
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) { $_SESSION['csrf'] = bin2hex(random_bytes(32)); }
    return $_SESSION['csrf'];
}
function require_csrf(): void {
    $h = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($h) || !hash_equals(csrf_token(), $h)) { fail(403, 'Sessione non valida: ricarica la pagina.'); }
}

// ---------- accessi falliti (anti forza bruta) ----------
function client_ip(): string { return substr((string)($_SERVER['REMOTE_ADDR'] ?? '?'), 0, 64); }
function login_blocked(): bool {
    $s = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND at > ?');
    $s->execute([client_ip(), time() - LOGIN_WINDOW]);
    return (int)$s->fetchColumn() >= LOGIN_MAX_FAILS;
}
function login_failed(): void {
    db()->prepare('DELETE FROM login_attempts WHERE at < ?')->execute([time() - 86400]);
    db()->prepare('INSERT INTO login_attempts (ip, at) VALUES (?, ?)')->execute([client_ip(), time()]);
}
function login_ok(): void { db()->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([client_ip()]); }

// ---------- notizie ----------
const IMG_RE = '#^(assets/img/news|uploads/news)/[A-Za-z0-9._-]+$#';

function clean_text(?string $s, int $max): ?string {
    if ($s === null) { return null; }
    $s = preg_replace('/[^\P{C}\n]/u', '', str_replace("\r\n", "\n", $s)) ?? '';
    $s = trim($s);
    if ($s === '') { return null; }
    return mb_substr($s, 0, $max);
}
function validate_news(array $in): array {
    $titolo = clean_text($in['titolo'] ?? null, 300);
    if ($titolo === null) { fail(422, 'Il titolo è obbligatorio.'); }
    $link = clean_text($in['link'] ?? null, 1000);
    if ($link !== null && !preg_match('#^https?://#i', $link)) { fail(422, 'Il link deve iniziare con http:// o https://'); }
    $img = isset($in['immagine']) && $in['immagine'] !== '' ? (string)$in['immagine'] : null;
    if ($img !== null && !preg_match(IMG_RE, $img)) { fail(422, 'Immagine non valida.'); }
    return [
        'testata' => clean_text($in['testata'] ?? null, 80),
        'titolo' => $titolo,
        'descrizione' => clean_text($in['descrizione'] ?? null, 600),
        'link' => $link,
        'immagine' => $img,
        'visibile' => !empty($in['visibile']) ? 1 : 0,
    ];
}
function uploads_dir(): string { return dirname(__DIR__) . '/uploads/news'; }
function remove_upload(?string $path): void {
    if ($path && str_starts_with($path, 'uploads/news/') && preg_match(IMG_RE, $path)) {
        $f = dirname(__DIR__) . '/' . $path;
        if (is_file($f)) { @unlink($f); }
    }
}
function row_out(array $r): array {
    return [
        'id' => (int)$r['id'], 'posizione' => (int)$r['posizione'], 'visibile' => (bool)$r['visibile'],
        'testata' => $r['testata'], 'titolo' => $r['titolo'], 'descrizione' => $r['descrizione'],
        'immagine' => $r['immagine'], 'link' => $r['link'],
    ];
}
