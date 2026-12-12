# Promemoria di progetto – sito Fuzia Jammali

Aggiornato all'8 dicembre 2026. Serve per riprendere il lavoro in una nuova sessione. Dettagli tecnici nel `README.md`; guida per chi segue il sito in `GUIDA.md`.

## Stato attuale
- Sito online su **https://www.fuziajammali.com** (inglese: `/en/`). Fino al passaggio è su GitHub Pages (`.github/workflows/pages.yml`); **i clienti hanno scelto VHosting** (piano Cloud Low Cost: Apache, Plesk, SSL gratuito, SFTP/SSH, MariaDB, server in Italia) per ospitare tutto, **compreso il database delle notizie, che sostituisce Supabase** (servizio PHP in `api/`, vedi README).
- Il dominio è su Wix (registrazione e DNS). La posta `info@fuziajammali.com` è su Microsoft: **non toccare i record MX, SPF e di verifica**.
- Funziona: italiano e inglese (selettore IT | EN), sezione Press con pannello `/admin/` (PHP + database), modulo contatti via email, Cloudflare Web Analytics (token in `js/config.js`), privacy e cookie policy IT/EN (già scritte per VHosting), SEO (titolo e descrizione, Open Graph, favicon, hreflang, dati strutturati, robots, sitemap), sovrapposizioni delle foto su telefono.
- Il servizio PHP è provato in locale (`python tools/api-test/prova.py`: 29 controlli su accesso, blocco, creazione/modifica/riordino/eliminazione, caricamento foto e sicurezza) e dall'interfaccia di `/admin/`. **Non è stato provato su VHosting** (`.htaccess`, versione di PHP, MariaDB e SFTP vanno verificati al primo caricamento).

## Passaggio a VHosting (checklist)
1. I clienti acquistano il piano (Cloud Low Cost 01 basta: ~26 € + IVA all'anno) senza trasferire il dominio e senza usare la posta di VHosting.
2. Plesk: creare database e utente MariaDB; phpMyAdmin → importare `api/schema.sql` e `api/seed.sql`. Creare `api/config.php` sul server da `api/config.sample.php` (credenziali solo lì).
3. Segreti di GitHub (Settings → Secrets and variables → Actions): `FTP_HOST` (es. `sftp://…`), `FTP_USER`, `FTP_PASSWORD`, `FTP_DIR`. Unire questa PR in `main`, avviare «Pubblica su hosting tradizionale (FTP)» da Actions.
4. Creare gli utenti di `/admin/` (`php api/create-admin.php email [file-password]`: da SSH oppure, senza SSH, da Plesk → Attività pianificate con la password in un file fuori da `httpdocs`, vedi README) e provare: `…/api/news.php`, `/admin/`, home e `/en/` sull'indirizzo provvisorio di VHosting.
5. Cambiare i DNS nel pannello Wix: `www` e dominio senza www verso VHosting, **senza toccare MX, SPF e verifiche**; attivare il certificato SSL in Plesk (per `www` e senza www).
6. Controllare a mano home, `/en/`, privacy, cookie, `/admin/`, reindirizzamenti HTTP→HTTPS e non-www→www.
7. Dopo qualche giorno senza problemi: disattivare GitHub Pages (Settings → Pages), eliminare il progetto Supabase `kmjaocqnzkqdfcgymbcl`, aggiornare la guida (`GUIDA.md` e il Word in `consegna/`).

## Come si lavora
1. Si parte da `main` aggiornato su un ramo di lavoro.
2. Si apre una PR in bozza; chi gestisce il sito clicca "Ready for review", poi "Merge pull request" e "Confirm merge".
3. Su GitHub Pages il sito si aggiorna da solo in circa un minuto; su VHosting si avvia a mano il workflow `deploy-ftp.yml` (la pagina può restare in cache ~10 minuti: Ctrl+Maiusc+R).

Modifiche semplici: su GitHub si apre il file con la matita (Edit) per i testi, oppure si carica in `assets/img` una foto con lo stesso nome e le stesse proporzioni ("Add file" > "Upload files"). Se si cambia un testo, rigenerare il file traduzioni: `python tools/i18n.py export`.

## Accessi e proprietà (gestiti da Fausto, i clienti non devono fare nulla)
- GitHub: repository `scriptdifau/fuzia` (pubblico); contiene il sito e i workflow di pubblicazione.
- VHosting: hosting del sito, database delle notizie (MariaDB) e foto caricate (`uploads/`); account da intestare ai clienti.
- Supabase: **dismesso dopo il passaggio** (progetto `kmjaocqnzkqdfcgymbcl`, da eliminare).
- Cloudflare: account con Web Analytics per `www.fuziajammali.com`.
- Dominio: Wix (clienti). Posta: Microsoft (clienti).
- Le credenziali non stanno nel repository.

## Da fare / aperto
1. **Partita IVA e dati societari** nel footer: da chiedere ai clienti (unica richiesta aperta). Nel footer c'è la riga `Jammali Faouzia` (classe `.legal` in `index.html`).
2. Privacy e cookie policy sono bozze: da far validare dal consulente dei clienti quando possibile. Vanno aggiornate se cambiano hosting, database, posta o si aggiungono strumenti di terzi.
3. Opzionali, non richiesti: versione inglese del video dell'hero (ha il testo italiano dentro), notizie in inglese (colonne `_en` nel database e in `/admin/`), eventuale modulo con invio vero (servizio esterno, da dichiarare nelle policy), ricompressione del video dell'hero (37 MB, consigliati 10–15).
4. Il repository è pubblico e la sua cronologia contiene l'indirizzo di casa del titolare (commit delle prime PR privacy): deciso di lasciarla così.

## Note per i controlli
- Nel browser di prova (Chromium) il video MP4 non parte perché manca il codec H.264, e i frame si renderizzano solo quando si fa uno screenshot (lazy loading, animazioni e scroll si verificano misurando gli elementi). Per la prova locale serve `python -m http.server` (senza supporto Range: non si possono provare i salti nel video).
- Le misure dei layout su telefono sono in unità `--um` (390 px = 1 unità per punto); a riposo il layout deve coincidere con quello progettato, durante lo scorrimento le foto si spostano al massimo di 28 px.

## Foto: dal file ritoccato al file del sito
Nomi nel file zip: "Fuzia Jammali - 28 Settembre 2026-NNN (Personalizzato).jpg". Nel repository sono presenti solo i file del sito, non gli originali.

| File del sito | NNN | | File del sito | NNN |
|---|---|---|---|---|
| dialogo-1 | 051 | | rigore-3 (bianco e nero) | 046-2 |
| dialogo-2 | 660 | | rigore-4 | 293 |
| dialogo-3 | 262 | | forza-1 | 444 |
| struttura-2 | 229 | | slider-1 | 631 |
| struttura-3 | 216 | | slider-2 | 093 |
| copertura-1 | 119 | | slider-3 | 517 |
| copertura-2 | 456 | | slider-4 | 654 |
| copertura-3 | 333 | | slider-5 | 180 |
| rigore-1 | 378 | | slider-6 | 371 |
| rigore-2 | 074 | | certi | 620 |
| atelier-1 | 193 | | atelier-2 (bianco e nero) | 353 |
| atelier-3 | 665 | | footer | ritaglio dello scatto della figura incappucciata |

`struttura-1` e lo sfondo del dialogo (`dialogo-bg`) non risultano dallo zip originale (origine non documentata). Foto di condivisione (`og.jpg`): ritaglio di `certi`.
