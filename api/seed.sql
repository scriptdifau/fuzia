-- Fuzia Jammali – notizie di partenza (le tre attuali, prese dal vecchio database).
-- Si importa dopo schema.sql, solo se la tabella news è vuota.
INSERT INTO news (posizione, visibile, testata, titolo, descrizione, immagine, link, created_at) VALUES
  (0, 1, 'Vanity Fair', 'L’arte sartoriale della stilista Fuzia Jammali: abiti che raccontano storie di libertà', NULL, 'assets/img/news/vanity-fair-intervista.jpg', 'https://www.vanityfair.it/article/arte-sartoriale-stilista-fuzia-jammali-abiti-che-raccontano-storie-di-liberta', NOW()),
  (1, 1, 'la Repubblica', 'La stilista Fuzia Jammali: “Torino deve spingere sulla moda e incoraggiare i bravi designer”', NULL, 'assets/img/news/la-repubblica-torino.jpg', 'https://torino.repubblica.it/cronaca/2024/04/08/news/stilista_fuzia_jammali_torino_intervista-422440937/', NOW()),
  (2, 1, 'Vanity Fair', 'Fuzia Jammali: «Quando vendo un capo, per me, è come vendere una storia»', NULL, 'assets/img/news/vanity-fair-collezioni.jpg', 'https://www.vanityfair.it/article/fuzia-jammali-designer-collezioni', NOW());
