# Promemoria di progetto – sito Fuzia Jammali

Aggiornato al 14 dicembre 2026. Serve per riprendere il lavoro in una nuova sessione. Dettagli tecnici nel `README.md`; guida per chi segue il sito in `GUIDA.md`.

## Stato attuale
- Sito online su **https://www.fuziajammali.com** (inglese: `/en/`). **Dal 12 dicembre 2026 è su VHosting** (piano Cloud Low Cost 02, 25,50 € + IVA all'anno; Plesk, PHP 8.4, MariaDB; server `web.saturno.vhosting-it.com`, IP 37.156.244.12), con il database delle notizie che sostituisce Supabase (servizio PHP in `api/`, vedi README). Certificato Let's Encrypt per `www` e dominio senza www (scade il 12 marzo 2027, si rinnova da solo). Il workflow di GitHub Pages (`pages.yml`) è stato rimosso il 14 dicembre 2026; resta da spegnere Pages nelle impostazioni del repo.
- Il dominio è su Wix (registrazione e DNS; i record A di dominio e `www` puntano a VHosting dal 12 dicembre). La posta `info@fuziajammali.com` **resta su Microsoft**: **non toccare i record MX, SPF e di verifica**. Su VHosting (DirectAdmin, `mailserver15.vhosting-it.com`) esistono `info@` e `sales@` e un inoltro di `info@` a Gmail, ma sono solo di riserva: senza i valori DNS (MX, SPF, DKIM) da VHosting la posta non si può spostare.
- Funziona: italiano e inglese (selettore IT | EN), sezione Press con pannello `/admin/` (PHP + database, con cambio password dell'utente), modulo contatti via email, Cloudflare Web Analytics (token in `js/config.js`), privacy e cookie policy IT/EN (già scritte per VHosting), SEO (titolo e descrizione, Open Graph, favicon, hreflang, dati strutturati, robots, sitemap), sovrapposizioni delle foto su telefono.
- Il servizio PHP è provato in locale (`python tools/api-test/prova.py`: 39 controlli su accesso, blocco, cambio password, creazione/modifica/riordino/eliminazione, caricamento foto e sicurezza) **e su VHosting** (accesso, notizie e cambio password verificati dai clienti/da Fausto dopo il passaggio).

## Passaggio a VHosting (fatto il 12 dicembre 2026)
Eseguito: database `fuziajam_web` e tabelle (`schema.sql`, `seed.sql`), `api/config.php` creato sul server, account FTP `deploy` e segreti di GitHub, caricamento con `deploy-ftp.yml`, utente `info@fuziajammali.com` di `/admin/` (creato con `create-admin.php` da Plesk, password scelta da Fausto), DNS su Wix (A di dominio e `www` → 37.156.244.12, tolti i record di GitHub Pages), certificato SSL in Plesk, controlli di home, `/en/`, `/admin/`, HTTP→HTTPS e non-www→www.

Note da Plesk (utili se serve rifarlo):
- Senza SSH, i comandi PHP si lanciano da *Attività pianificate* con un'attività «Esegui un comando» e il percorso `/opt/plesk/php/8.4/bin/php …` (il tipo «script PHP» dà «Permission denied»).
- Il certificato Let's Encrypt sta in *Siti Web e Domini → Certificati SSL/TLS*; va riemesso con la casella `www` spuntata, altrimenti copre solo il dominio senza www.
- Dalla pagina `/admin/` ognuno cambia la propria password; per reimpostare quella di un utente che non riesce più ad entrare si rifà la procedura di `create-admin.php` (vedi README).

Ancora da fare:
1. Spegnere GitHub Pages nelle impostazioni del repo (Settings → Pages → Unpublish, serve l'account `scriptdifau`: libera anche il dominio personalizzato) ed eliminare il progetto Supabase `kmjaocqnzkqdfcgymbcl` (irreversibile).
2. Cambiare la password della casella `info@` su DirectAdmin prima di usarla (era comparsa in uno screenshot); quella di `sales@` è nel gestore di password di Fausto.
3. Wix: il Pacchetto Premium del vecchio sito (pagato fino al 30 settembre 2028, nessun rimborso) si può disdire quando i clienti sono sicuri; **non disdire l'abbonamento «Dominio»** (prossimo addebito 13 luglio 2027, ciclo di 3 anni; il dominio scade il 12 agosto 2027).
4. Trasferimento del dominio a VHosting (solo se i clienti lo vogliono): non è incluso nel piano, il costo si vede solo inserendo dominio e codice EPP nel carrello di VHosting (`clients.vhosting.com/cart.php?a=add&domain=transfer`); prima va chiesto a VHosting. Servono il codice EPP (lo ottiene chi è titolare dell'account Wix) e la copia di tutti i record DNS (A, MX, SPF, CNAME `s1/s2/sel1._domainkey`, `autodiscover`, SendGrid `sg`, Bing, `en`/`it`/`m`) nella nuova zona **prima** del trasferimento.
5. Posta su VHosting (solo se si decide): serve un ticket a VHosting per i valori di MX, SPF e DKIM; fino ad allora resta su Microsoft.

## Come si lavora
1. Si parte da `main` aggiornato su un ramo di lavoro.
2. Si apre una PR in bozza; chi gestisce il sito clicca "Ready for review", poi "Merge pull request" e "Confirm merge".
3. Dopo il merge il sito **non** si aggiorna da solo: si avvia a mano il workflow «Pubblica su hosting tradizionale (FTP)» (Actions → Run workflow su `main`, oppure `gh workflow run deploy-ftp.yml --ref main`). `api/config.php` e `uploads/` non vengono toccati. La pagina può restare in cache qualche minuto: Ctrl+Maiusc+R.

Modifiche semplici: su GitHub si apre il file con la matita (Edit) per i testi, oppure si carica in `assets/img` una foto con lo stesso nome e le stesse proporzioni ("Add file" > "Upload files"). Se si cambia un testo, rigenerare il file traduzioni: `python tools/i18n.py export`.

## Accessi e proprietà (gestiti da Fausto, i clienti non devono fare nulla)
- GitHub: repository `scriptdifau/fuzia` (pubblico); contiene il sito e i workflow di pubblicazione.
- VHosting: hosting del sito, database delle notizie (MariaDB) e foto caricate (`uploads/`); pannelli Plesk (`https://web.saturno.vhosting-it.com:8443`) e area clienti (`clients.vhosting.com`); account da intestare ai clienti.
- Supabase: **dismesso** (progetto `kmjaocqnzkqdfcgymbcl`, da eliminare dopo qualche giorno di prova).
- Cloudflare: account con Web Analytics per `www.fuziajammali.com`.
- Dominio e DNS: Wix (clienti, account con PayPal). Posta: Microsoft (clienti).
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
