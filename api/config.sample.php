<?php
// Copia questo file come api/config.php SUL SERVER e inserisci i dati del database (creato dal pannello dell'hosting).
// api/config.php non va mai nel repository né nel sito pubblicato: è escluso da .gitignore e dal caricamento automatico.
return [
    'dsn'  => 'mysql:host=localhost;dbname=NOME_DATABASE;charset=utf8mb4',
    'user' => 'NOME_UTENTE_DATABASE',
    'pass' => 'PASSWORD_DATABASE',
];
