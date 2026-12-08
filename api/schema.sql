-- Fuzia Jammali – database delle notizie (MariaDB/MySQL). Si importa una volta sola da phpMyAdmin (Plesk → Database).
CREATE TABLE IF NOT EXISTS news (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  posizione   INT NOT NULL DEFAULT 0,           -- ordine di visualizzazione (la più bassa è la prima)
  visibile    TINYINT(1) NOT NULL DEFAULT 1,
  testata     VARCHAR(80) NULL,
  titolo      VARCHAR(300) NOT NULL,
  descrizione VARCHAR(600) NULL,
  immagine    VARCHAR(300) NULL,                -- percorso relativo: assets/img/news/… o uploads/news/…
  link        VARCHAR(1000) NULL,
  created_at  DATETIME NOT NULL,
  KEY news_ordine (visibile, posizione)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS admins (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  email         VARCHAR(190) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  created_at    DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  ip VARCHAR(64) NOT NULL,
  at INT UNSIGNED NOT NULL,
  KEY login_ip (ip, at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
