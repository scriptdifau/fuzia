<?php
// Crea (o aggiorna la password di) un utente di /admin/. Si esegue da terminale sul server:
//     php api/create-admin.php nome@esempio.it
// La password viene chiesta a video (almeno 12 caratteri) e non resta in nessun file.
declare(strict_types=1);
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/lib.php';

$email = strtolower(trim((string)($argv[1] ?? '')));
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) { fwrite(STDERR, "Uso: php api/create-admin.php email@esempio.it\n"); exit(1); }
fwrite(STDOUT, "Password (almeno 12 caratteri): ");
if (DIRECTORY_SEPARATOR !== '\\') { @system('stty -echo'); }
$p1 = trim((string)fgets(STDIN));
if (DIRECTORY_SEPARATOR !== '\\') { @system('stty echo'); }
fwrite(STDOUT, "\n");
if (strlen($p1) < 12) { fwrite(STDERR, "Password troppo corta.\n"); exit(1); }
$hash = password_hash($p1, PASSWORD_DEFAULT);
$pdo = db();
$s = $pdo->prepare('SELECT id FROM admins WHERE email = ?');
$s->execute([$email]);
if ($s->fetch()) {
    $pdo->prepare('UPDATE admins SET password_hash = ? WHERE email = ?')->execute([$hash, $email]);
    fwrite(STDOUT, "Password aggiornata per $email\n");
} else {
    $pdo->prepare('INSERT INTO admins (email, password_hash, created_at) VALUES (?, ?, ?)')->execute([$email, $hash, date('Y-m-d H:i:s')]);
    fwrite(STDOUT, "Utente creato: $email\n");
}
