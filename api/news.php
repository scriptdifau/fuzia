<?php
// Elenco pubblico delle notizie visibili (lo legge la sezione «Press» del sito). Nessun cookie, nessuna sessione.
declare(strict_types=1);
require __DIR__ . '/lib.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') { fail(405, 'Metodo non consentito.'); }
$rows = db()->query('SELECT testata, titolo, descrizione, immagine, link FROM news WHERE visibile = 1 ORDER BY posizione ASC, id DESC')->fetchAll();
header('Cache-Control: public, max-age=60');
out(['items' => $rows]);
