-- Schema equivalente a api/schema.sql, solo per provare il servizio PHP in locale con SQLite (vedi prova.py).
CREATE TABLE news (id INTEGER PRIMARY KEY AUTOINCREMENT, posizione INTEGER NOT NULL DEFAULT 0, visibile INTEGER NOT NULL DEFAULT 1,
  testata TEXT, titolo TEXT NOT NULL, descrizione TEXT, immagine TEXT, link TEXT, created_at TEXT NOT NULL);
CREATE TABLE admins (id INTEGER PRIMARY KEY AUTOINCREMENT, email TEXT NOT NULL UNIQUE, password_hash TEXT NOT NULL, created_at TEXT NOT NULL);
CREATE TABLE login_attempts (ip TEXT NOT NULL, at INTEGER NOT NULL);
