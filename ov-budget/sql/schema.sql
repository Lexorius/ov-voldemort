-- ============================================================
--  OV-Multitool / "Wünsch dir was" – Datenbankschema
--  MySQL 5.7+ / MariaDB 10.3+
-- ============================================================
SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- Konfigurierbare Auswahllisten (Fachgruppen, Funktionen,
-- Dringlichkeiten, Status, Kategorien ...) – alles im Admin pflegbar
-- ------------------------------------------------------------
-- Fremdschluessel-Pruefung waehrend des Einspielens aus: so darf ein
-- Verweis auch auf eine Tabelle zeigen, die weiter unten erst angelegt wird.
SET FOREIGN_KEY_CHECKS=0;

-- Objektkonten: ein Konto fasst mehrere Kategorien fuer die zweite Auswertung
-- zusammen (etwa Getraenke und Lebensmittel auf „Verpflegung")
CREATE TABLE IF NOT EXISTS objektkonten (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nummer        VARCHAR(20)  NOT NULL DEFAULT '',
  name          VARCHAR(150) NOT NULL,
  beschreibung  VARCHAR(255) NOT NULL DEFAULT '',
  color         VARCHAR(20)  NOT NULL DEFAULT '#64748b',
  sort_order    INT          NOT NULL DEFAULT 0,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_objektkonto_sort (sort_order, nummer)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS list_items (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  list_key      VARCHAR(50)  NOT NULL,
  label         VARCHAR(150) NOT NULL,
  slug          VARCHAR(150) NOT NULL DEFAULT '',
  description   VARCHAR(255) NOT NULL DEFAULT '',
  color         VARCHAR(20)  NOT NULL DEFAULT '#64748b',
  weight        INT          NOT NULL DEFAULT 0,
  sort_order    INT          NOT NULL DEFAULT 0,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  is_default    TINYINT(1)   NOT NULL DEFAULT 0,
  is_final      TINYINT(1)   NOT NULL DEFAULT 0,
  -- Ausgaben-/Einnahmekategorie: zu welchem Objektkonto sie gehoert
  objektkonto_id INT UNSIGNED NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_list_slug (list_key, slug),
  KEY idx_list (list_key, sort_order),
  CONSTRAINT fk_list_objektkonto FOREIGN KEY (objektkonto_id) REFERENCES objektkonten(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Freie Konfiguration (Texte, Schwellwerte, Divera-Zugang ...)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS settings (
  skey          VARCHAR(80)  NOT NULL,
  svalue        TEXT         NULL,
  label         VARCHAR(150) NOT NULL DEFAULT '',
  hint          VARCHAR(255) NOT NULL DEFAULT '',
  stype         VARCHAR(20)  NOT NULL DEFAULT 'text',
  sgroup        VARCHAR(50)  NOT NULL DEFAULT 'Allgemein',
  sort_order    INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (skey)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Benutzer
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username      VARCHAR(60)  NOT NULL,
  email         VARCHAR(150) NOT NULL DEFAULT '',
  display_name  VARCHAR(150) NOT NULL DEFAULT '',
  password_hash VARCHAR(255) NOT NULL,
  role          ENUM('admin','leitung','user') NOT NULL DEFAULT 'user',
  fachgruppe_id INT UNSIGNED NULL,
  phone         VARCHAR(60)  NOT NULL DEFAULT '',
  -- Benachrichtigungen über Home Assistant: Name des notify-Dienstes
  ha_notify     VARCHAR(120) NOT NULL DEFAULT '',
  notify_aktiv  TINYINT(1)   NOT NULL DEFAULT 1,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  must_change_pw TINYINT(1)  NOT NULL DEFAULT 0,
  -- Zweiter Faktor: Base32-Geheimnis, letzter verbrauchter Zeitschritt, Backup-Codes als Hashes (JSON)
  totp_secret   VARCHAR(64)  NOT NULL DEFAULT '',
  totp_aktiv    TINYINT(1)   NOT NULL DEFAULT 0,
  totp_seit     DATETIME     NULL,
  totp_letzter  INT UNSIGNED NOT NULL DEFAULT 0,
  totp_backup   TEXT         NULL,
  last_login    DATETIME     NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_username (username),
  KEY idx_fg (fachgruppe_id),
  CONSTRAINT fk_user_fg FOREIGN KEY (fachgruppe_id) REFERENCES list_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Funktionen eines Benutzers (n:m, z.B. "Zugführer", "Verwaltungsbeauftragter")
CREATE TABLE IF NOT EXISTS user_functions (
  user_id       INT UNSIGNED NOT NULL,
  function_id   INT UNSIGNED NOT NULL,
  PRIMARY KEY (user_id, function_id),
  CONSTRAINT fk_uf_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_uf_fn   FOREIGN KEY (function_id) REFERENCES list_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Pseudo-Budget: Haushaltsjahre und Töpfe
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS budgets (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  jahr          SMALLINT     NOT NULL,
  name          VARCHAR(150) NOT NULL,
  kategorie_id  INT UNSIGNED NULL,
  fachgruppe_id INT UNSIGNED NULL,
  betrag_netto  DECIMAL(12,2) NOT NULL DEFAULT 0,
  beschreibung  TEXT NULL,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_jahr (jahr),
  CONSTRAINT fk_budget_kat FOREIGN KEY (kategorie_id)  REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_budget_fg  FOREIGN KEY (fachgruppe_id) REFERENCES list_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- "Wünsch dir was"
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS wishes (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  bezeichnung     VARCHAR(200) NOT NULL,
  beschreibung    TEXT NULL,
  begruendung     TEXT NULL,
  anzahl          DECIMAL(10,2) NOT NULL DEFAULT 1,
  einheit_id      INT UNSIGNED NULL,
  netto_einzel    DECIMAL(12,2) NOT NULL DEFAULT 0,
  netto_gesamt    DECIMAL(12,2) NOT NULL DEFAULT 0,
  mwst_satz       DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
  fachgruppe_id   INT UNSIGNED NULL,
  kategorie_id    INT UNSIGNED NULL,
  dringlichkeit_id INT UNSIGNED NULL,
  status_id       INT UNSIGNED NULL,
  budget_id       INT UNSIGNED NULL,
  -- Wunsch gehört zu einem Fahrzeug (Ersatzteil, Ausstattung); Verweis folgt in Wanderung 020
  vehicle_id      INT UNSIGNED NULL,
  nice_to_have    TINYINT(1)   NOT NULL DEFAULT 0,
  -- Gegenstand steht in der STAN (Staerke- und Ausstattungsnachweisung): Soll-Ausstattung, kein Zusatzwunsch
  ist_stan        TINYINT(1)   NOT NULL DEFAULT 0,
  prioritaet      INT          NOT NULL DEFAULT 0,
  benoetigt_bis   DATE         NULL,
  lieferant       VARCHAR(150) NOT NULL DEFAULT '',
  artikelnummer   VARCHAR(100) NOT NULL DEFAULT '',
  link            VARCHAR(500) NOT NULL DEFAULT '',
  antragsteller   VARCHAR(150) NOT NULL DEFAULT '',
  extra           TEXT NULL,
  source          VARCHAR(30)  NOT NULL DEFAULT 'manuell',
  divera_form_id  VARCHAR(60)  NOT NULL DEFAULT '',
  divera_entry_id VARCHAR(60)  NOT NULL DEFAULT '',
  divera_status   TINYINT      NULL,
  freigegeben_von INT UNSIGNED NULL,
  freigegeben_am  DATETIME     NULL,
  created_by      INT UNSIGNED NULL,
  updated_by      INT UNSIGNED NULL,
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_status (status_id),
  KEY idx_fg (fachgruppe_id),
  KEY idx_divera (divera_form_id, divera_entry_id),
  KEY idx_w_fahrzeug (vehicle_id),
  CONSTRAINT fk_w_fg   FOREIGN KEY (fachgruppe_id)    REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_w_kat  FOREIGN KEY (kategorie_id)     REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_w_dri  FOREIGN KEY (dringlichkeit_id) REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_w_sta  FOREIGN KEY (status_id)        REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_w_ein  FOREIGN KEY (einheit_id)       REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_w_bud  FOREIGN KEY (budget_id)        REFERENCES budgets(id)    ON DELETE SET NULL,
  CONSTRAINT fk_w_cb   FOREIGN KEY (created_by)       REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_w_ub   FOREIGN KEY (updated_by)       REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_w_frei FOREIGN KEY (freigegeben_von)  REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wish_attachments (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  wish_id       INT UNSIGNED NOT NULL,
  stored_name   VARCHAR(120) NOT NULL,
  orig_name     VARCHAR(255) NOT NULL,
  mime          VARCHAR(120) NOT NULL DEFAULT '',
  size_bytes    INT UNSIGNED NOT NULL DEFAULT 0,
  kind          VARCHAR(30)  NOT NULL DEFAULT 'angebot',
  betrag_netto  DECIMAL(12,2) NULL,
  uploaded_by   INT UNSIGNED NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_wish (wish_id),
  CONSTRAINT fk_att_wish FOREIGN KEY (wish_id) REFERENCES wishes(id) ON DELETE CASCADE,
  CONSTRAINT fk_att_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wish_votes (
  wish_id       INT UNSIGNED NOT NULL,
  user_id       INT UNSIGNED NOT NULL,
  points        TINYINT      NOT NULL DEFAULT 1,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (wish_id, user_id),
  CONSTRAINT fk_vote_wish FOREIGN KEY (wish_id) REFERENCES wishes(id) ON DELETE CASCADE,
  CONSTRAINT fk_vote_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS wish_comments (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  wish_id       INT UNSIGNED NOT NULL,
  user_id       INT UNSIGNED NULL,
  body          TEXT NOT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_wish (wish_id),
  CONSTRAINT fk_wc_wish FOREIGN KEY (wish_id) REFERENCES wishes(id) ON DELETE CASCADE,
  CONSTRAINT fk_wc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- ToDo-Listen (OV / Fachgruppe / Funktion / Person)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS todos (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titel         VARCHAR(200) NOT NULL,
  beschreibung  TEXT NULL,
  target_type   ENUM('ov','fachgruppe','funktion','user') NOT NULL DEFAULT 'ov',
  target_id     INT UNSIGNED NULL,
  status_id     INT UNSIGNED NULL,
  prioritaet_id INT UNSIGNED NULL,
  faellig_am    DATE NULL,
  erledigt_am   DATETIME NULL,
  wish_id       INT UNSIGNED NULL,
  -- Herkunft aus einer Besprechung; die Fremdschlüssel setzt Wanderung 011,
  -- weil meetings und talking_points erst weiter unten angelegt werden
  meeting_id    INT UNSIGNED NULL,
  talking_point_id INT UNSIGNED NULL,
  created_by    INT UNSIGNED NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_target (target_type, target_id),
  KEY idx_todo_meeting (meeting_id),
  KEY idx_todo_tp (talking_point_id),
  CONSTRAINT fk_todo_status FOREIGN KEY (status_id)     REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_todo_prio   FOREIGN KEY (prioritaet_id) REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_todo_wish   FOREIGN KEY (wish_id)       REFERENCES wishes(id)     ON DELETE SET NULL,
  CONSTRAINT fk_todo_cb     FOREIGN KEY (created_by)    REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS todo_comments (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  todo_id    INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NULL,
  body       TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_todo (todo_id),
  CONSTRAINT fk_tc_todo FOREIGN KEY (todo_id) REFERENCES todos(id) ON DELETE CASCADE,
  CONSTRAINT fk_tc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Divera 24/7 – Formular-Definitionen und Import-Protokoll
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS divera_forms (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  form_id       VARCHAR(60)  NOT NULL,
  name          VARCHAR(200) NOT NULL,
  -- wunsch = Wünsch dir was, thema = Talking Point für den Themenspeicher
  ziel          VARCHAR(20)  NOT NULL DEFAULT 'wunsch',
  -- Bearbeitungsstand an Divera zurückmelden (Weitergeleitet / In Bearbeitung / Abgeschlossen)
  status_sync   TINYINT(1)   NOT NULL DEFAULT 0,
  field_map     TEXT NULL,
  auto_import   TINYINT(1)   NOT NULL DEFAULT 0,
  default_status_id INT UNSIGNED NULL,
  default_fachgruppe_id INT UNSIGNED NULL,
  last_sync     DATETIME NULL,
  raw_schema    MEDIUMTEXT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_form (form_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS divera_log (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  form_id    VARCHAR(60) NOT NULL DEFAULT '',
  entry_id   VARCHAR(60) NOT NULL DEFAULT '',
  wish_id    INT UNSIGNED NULL,
  tp_id      INT UNSIGNED NULL,
  status     VARCHAR(20) NOT NULL DEFAULT 'ok',
  message    VARCHAR(500) NOT NULL DEFAULT '',
  payload    MEDIUMTEXT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Warteschlange und Protokoll der Benachrichtigungen
CREATE TABLE IF NOT EXISTS notifications (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  ereignis   VARCHAR(40)  NOT NULL DEFAULT '',
  titel      VARCHAR(150) NOT NULL DEFAULT '',
  text       VARCHAR(500) NOT NULL DEFAULT '',
  url        VARCHAR(255) NOT NULL DEFAULT '',
  status     ENUM('offen','gesendet','fehler') NOT NULL DEFAULT 'offen',
  versuche   TINYINT      NOT NULL DEFAULT 0,
  fehler     VARCHAR(300) NOT NULL DEFAULT '',
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  sent_at    DATETIME     NULL,
  PRIMARY KEY (id),
  KEY idx_status (status, id),
  KEY idx_user (user_id),
  CONSTRAINT fk_notify_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Web-Push-Abos der Browser (je Gerät eines)
CREATE TABLE IF NOT EXISTS push_subscriptions (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NOT NULL,
  endpoint   VARCHAR(500) NOT NULL,
  p256dh     VARCHAR(150) NOT NULL,
  auth       VARCHAR(60)  NOT NULL,
  geraet     VARCHAR(150) NOT NULL DEFAULT '',
  last_ok    DATETIME     NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_endpoint (endpoint(255)),
  KEY idx_push_user (user_id),
  CONSTRAINT fk_push_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Bestellungen: mehrere freigegebene Wuensche bei einem Lieferanten; dazu
-- die Verknuepfung einer Buchung mit mehreren Wuenschen und Fahrzeugen
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bestellungen (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  nummer        VARCHAR(30)   NOT NULL,
  lieferant     VARCHAR(150)  NOT NULL DEFAULT '',
  bestellt_am   DATE          NOT NULL,
  bestell_nr    VARCHAR(100)  NOT NULL DEFAULT '',
  status        ENUM('bestellt','geliefert','abgerechnet','storniert') NOT NULL DEFAULT 'bestellt',
  notiz         TEXT          NULL,
  created_by    INT UNSIGNED  NULL,
  updated_by    INT UNSIGNED  NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_bestellung_nummer (nummer),
  KEY idx_bestellung_status (status, bestellt_am),
  CONSTRAINT fk_best_cb FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_best_ub FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS bestellung_wuensche (
  bestellung_id INT UNSIGNED NOT NULL,
  wish_id       INT UNSIGNED NOT NULL,
  PRIMARY KEY (bestellung_id, wish_id),
  KEY idx_bw_wish (wish_id),
  CONSTRAINT fk_bw_best FOREIGN KEY (bestellung_id) REFERENCES bestellungen(id) ON DELETE CASCADE,
  CONSTRAINT fk_bw_wish FOREIGN KEY (wish_id)       REFERENCES wishes(id)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ------------------------------------------------------------
-- Stell- und Lagerplaetze als Baum: Gebaeude/Halle/Hof oben, darunter
-- Stockwerk, Raum, Stellplatz, Hofstellplatz, Schrank, Regal
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS standorte (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  parent_id     INT UNSIGNED  NULL,
  typ           ENUM('gebaeude','halle','hof','stockwerk','raum','stellplatz','hofstellplatz','schrank','regal') NOT NULL DEFAULT 'raum',
  name          VARCHAR(120)  NOT NULL,
  kurz          VARCHAR(30)   NOT NULL DEFAULT '',
  notiz         TEXT          NULL,
  -- Lage: Koordinaten, vom Geraet oder von Hand
  geo_lat         DECIMAL(9,6)  NULL,
  geo_lng         DECIMAL(9,6)  NULL,
  geo_genauigkeit DECIMAL(8,1)  NULL,
  geo_quelle      ENUM('geraet','mensch') NULL,
  geo_at          DATETIME      NULL,
  sort_order    INT           NOT NULL DEFAULT 0,
  -- Hallenplan: ein Bild des Platzes (standort_bilder) als Plan, Fremdschluessel kommt in der Wanderung
  plan_bild_id  INT UNSIGNED  NULL,
  -- Lage dieses Platzes im Plan des Elternplatzes, in Prozent von links / von oben
  plan_x        DECIMAL(5,2)  NULL,
  plan_y        DECIMAL(5,2)  NULL,
  -- QR-Code fuer Getraenkemeldungen ("ist leer") an diesem Platz, ueber den Connector
  getraenke_qr_token        VARCHAR(80)  NOT NULL DEFAULT '',
  getraenke_qr_connector_id INT UNSIGNED NULL,
  is_active     TINYINT(1)    NOT NULL DEFAULT 1,
  created_by    INT UNSIGNED  NULL,
  updated_by    INT UNSIGNED  NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_standort_parent (parent_id, sort_order),
  CONSTRAINT fk_standort_parent FOREIGN KEY (parent_id) REFERENCES standorte(id) ON DELETE SET NULL,
  CONSTRAINT fk_standort_cb FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_standort_ub FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS standort_bilder (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  standort_id  INT UNSIGNED NOT NULL,
  titel        VARCHAR(200) NOT NULL DEFAULT '',
  orig_name    VARCHAR(255) NOT NULL DEFAULT '',
  stored_name  VARCHAR(120) NOT NULL,
  thumb_name   VARCHAR(120) NULL,
  mime         VARCHAR(100) NOT NULL DEFAULT '',
  size_bytes   INT UNSIGNED NOT NULL DEFAULT 0,
  is_cover     TINYINT(1)   NOT NULL DEFAULT 0,
  uploaded_by  INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sb_standort (standort_id, is_cover),
  CONSTRAINT fk_sb_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE CASCADE,
  CONSTRAINT fk_sb_user     FOREIGN KEY (uploaded_by) REFERENCES users(id)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Kalender: eigene Termine (fuer OV, Fachgruppe, Funktion, Person) und der
-- Zwischenspeicher der Kalender aus Home Assistant
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS calendar_entries (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  titel         VARCHAR(200)  NOT NULL,
  beschreibung  TEXT          NULL,
  ort           VARCHAR(150)  NOT NULL DEFAULT '',
  beginn        DATETIME      NOT NULL,
  ende          DATETIME      NULL,
  ganztag       TINYINT(1)    NOT NULL DEFAULT 0,
  ziel          ENUM('ov','fachgruppe','funktion','user') NOT NULL DEFAULT 'user',
  ziel_id       INT UNSIGNED  NULL,
  farbe         VARCHAR(7)    NOT NULL DEFAULT '',
  created_by    INT UNSIGNED  NULL,
  updated_by    INT UNSIGNED  NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cal_beginn (beginn),
  KEY idx_cal_ziel (ziel, ziel_id),
  CONSTRAINT fk_cal_cb FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_cal_ub FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ein Termin kann an mehreren Plaetzen stattfinden (Gute Stube, Kueche, Schulungsraum)
CREATE TABLE IF NOT EXISTS calendar_standorte (
  entry_id INT UNSIGNED NOT NULL,
  standort_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (entry_id, standort_id),
  KEY idx_cs_standort (standort_id),
  CONSTRAINT fk_cs_ziel     FOREIGN KEY (entry_id) REFERENCES calendar_entries(id) ON DELETE CASCADE,
  CONSTRAINT fk_cs_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Weitere Fachgruppen, fuer die ein Termin gilt (neben dem Ziel)
CREATE TABLE IF NOT EXISTS calendar_fachgruppen (
  entry_id      INT UNSIGNED NOT NULL,
  fachgruppe_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (entry_id, fachgruppe_id),
  KEY idx_cf_fachgruppe (fachgruppe_id),
  CONSTRAINT fk_cf_ziel       FOREIGN KEY (entry_id)      REFERENCES calendar_entries(id) ON DELETE CASCADE,
  CONSTRAINT fk_cf_fachgruppe FOREIGN KEY (fachgruppe_id) REFERENCES list_items(id)       ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS calendar_ha (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  entity_id     VARCHAR(120)  NOT NULL,
  kalender_name VARCHAR(100)  NOT NULL DEFAULT '',
  uid           VARCHAR(190)  NOT NULL DEFAULT '',
  titel         VARCHAR(200)  NOT NULL,
  beschreibung  TEXT          NULL,
  ort           VARCHAR(150)  NOT NULL DEFAULT '',
  beginn        DATETIME      NOT NULL,
  ende          DATETIME      NULL,
  ganztag       TINYINT(1)    NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_calha_beginn (beginn),
  KEY idx_calha_entity (entity_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS budget_years (
  jahr          SMALLINT      NOT NULL,
  betrag        DECIMAL(12,2) NOT NULL DEFAULT 0,
  beschreibung  TEXT          NULL,
  is_active     TINYINT(1)    NOT NULL DEFAULT 1,
  -- Stichtag: bis einschliesslich diesem Tag darf auf das Jahresbudget ausgegeben werden
  stichtag      DATE          NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (jahr)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Buchungen: Ausgaben (Haus, Nebenkosten, Tanken ...) und Einnahmen
-- (Einsatzkostenerstattung, technische Hilfeleistung ...)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS expenses (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  art           ENUM('ausgabe','einnahme') NOT NULL DEFAULT 'ausgabe',
  jahr          SMALLINT      NOT NULL,
  datum         DATE          NOT NULL,
  bezeichnung   VARCHAR(200)  NOT NULL,
  beschreibung  TEXT          NULL,
  kategorie_id  INT UNSIGNED  NULL,
  fachgruppe_id INT UNSIGNED  NULL,
  budget_id     INT UNSIGNED  NULL,
  wish_id       INT UNSIGNED  NULL,
  -- Bezug zu einer Veranstaltung; der Fremdschluessel kommt in der Wanderung,
  -- weil events erst weiter unten angelegt wird
  event_id      INT UNSIGNED  NULL,
  -- Bezug zu einem Einsatz; auch dieser Fremdschluessel kommt in der Wanderung
  einsatz_id    INT UNSIGNED  NULL,
  betrag_brutto DECIMAL(12,2) NOT NULL DEFAULT 0,
  mwst_satz     DECIMAL(5,2)  NOT NULL DEFAULT 0.00,
  betrag_netto  DECIMAL(12,2) NOT NULL DEFAULT 0,
  lieferant     VARCHAR(150)  NOT NULL DEFAULT '',
  beleg_nr      VARCHAR(100)  NOT NULL DEFAULT '',
  referenz      VARCHAR(100)  NOT NULL DEFAULT '',
  -- wiederkehrende Rechnung (Telefon, Versicherung): fuer die Hochrechnung; '' = einmalig
  wiederkehrend ENUM('','monatlich','vierteljaehrlich','jaehrlich') NOT NULL DEFAULT '',
  bezahlt_am    DATE          NULL,
  -- Auslage: welcher Helfer vorgestreckt hat (Zugang oder freier Name) und wann der OV erstattet hat
  ausgelegt_von INT UNSIGNED  NULL,
  ausgelegt_name VARCHAR(100) NOT NULL DEFAULT '',
  -- Weg der Auslage: Helferauszahlung an die Regionalstelle weitergegeben, Helfer hat sein Geld
  weitergegeben_am DATE       NULL,
  erstattet_am  DATE          NULL,
  -- bezahlt und offen zaehlen als Ist, geplant nur in der Planung
  -- Rechnung zu einer Bestellung (mehrere Wuensche); der Fremdschluessel kommt in der Wanderung
  bestellung_id INT UNSIGNED  NULL,
  -- Einnahmen gehen den Weg geplant -> abgerechnet -> gestellt -> zugesagt -> bezahlt
  status        ENUM('bezahlt','offen','geplant','abgerechnet','gestellt','zugesagt') NOT NULL DEFAULT 'bezahlt',
  -- Stufen einer Einnahme: Einsatzabrechnung, Rechnung/Gebuehrenbescheid der Regionalstelle, Zusage
  abgerechnet_am     DATE          NULL,
  abgerechnet_betrag DECIMAL(12,2) NULL,
  gestellt_am        DATE          NULL,
  gestellt_betrag    DECIMAL(12,2) NULL,
  gestellt_nr        VARCHAR(100)  NOT NULL DEFAULT '',
  zugesagt_am        DATE          NULL,
  zugesagt_betrag    DECIMAL(12,2) NULL,
  notiz         TEXT          NULL,
  created_by    INT UNSIGNED  NULL,
  updated_by    INT UNSIGNED  NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_jahr (jahr, art, datum),
  KEY idx_exp_status (jahr, status),
  KEY idx_kat (kategorie_id),
  KEY idx_exp_einsatz (einsatz_id),
  CONSTRAINT fk_exp_kat  FOREIGN KEY (kategorie_id)  REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_exp_fg   FOREIGN KEY (fachgruppe_id) REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_exp_bud  FOREIGN KEY (budget_id)     REFERENCES budgets(id)    ON DELETE SET NULL,
  CONSTRAINT fk_exp_wish FOREIGN KEY (wish_id)       REFERENCES wishes(id)     ON DELETE SET NULL,
  CONSTRAINT fk_exp_cb   FOREIGN KEY (created_by)    REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_exp_ub   FOREIGN KEY (updated_by)    REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_exp_auslage FOREIGN KEY (ausgelegt_von) REFERENCES users(id)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS expense_links (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  expense_id    INT UNSIGNED NOT NULL,
  typ           ENUM('wish','vehicle') NOT NULL,
  ziel_id       INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_link (expense_id, typ, ziel_id),
  KEY idx_link_ziel (typ, ziel_id),
  CONSTRAINT fk_link_exp FOREIGN KEY (expense_id) REFERENCES expenses(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Zeilen der Belegliste aus dem Haushaltssystem, wie sie eingelesen wurden. Wiedererkannt wird
-- eine Zeile an Jahr, Nummer, Titel und Betrag (lfd zaehlt durch, was darin gleich ist) - der
-- Status (B = gebucht, K = Kasse) wechselt von Liste zu Liste und gehoert deshalb nicht dazu.
CREATE TABLE IF NOT EXISTS belegliste_zeilen (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  jahr          SMALLINT      NOT NULL,
  nr            INT UNSIGNED  NOT NULL,
  datum         DATE          NOT NULL,
  empfaenger    VARCHAR(200)  NOT NULL DEFAULT '',
  angaben       VARCHAR(200)  NOT NULL DEFAULT '',
  titel         VARCHAR(20)   NOT NULL DEFAULT '',
  fart          VARCHAR(10)   NOT NULL DEFAULT '',
  betrag        DECIMAL(12,2) NOT NULL DEFAULT 0,
  betrag_titel  DECIMAL(12,2) NOT NULL DEFAULT 0,
  betrag_beleg  DECIMAL(12,2) NOT NULL DEFAULT 0,
  status        VARCHAR(5)    NOT NULL DEFAULT '',
  lfd           SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  expense_id    INT UNSIGNED  NULL,
  ignoriert     TINYINT(1)    NOT NULL DEFAULT 0,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_belegzeile (jahr, nr, titel, betrag_titel, lfd),
  KEY idx_belegzeile_expense (expense_id),
  CONSTRAINT fk_belegzeile_expense FOREIGN KEY (expense_id) REFERENCES expenses(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Kontakte (Behoerden, Feuerwehr, Firmen, Foerderer ...)
-- ------------------------------------------------------------
-- THW-Kontakte: Dienststellen als Baum (THW-Leitung, Landesverband, Regionalstelle, Ortsverband)
CREATE TABLE IF NOT EXISTS thw_dienststellen (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  parent_id   INT UNSIGNED NULL,
  typ         ENUM('leitung','landesverband','regionalstelle','ortsverband','sonstige') NOT NULL DEFAULT 'ortsverband',
  name        VARCHAR(150) NOT NULL,
  kurz        VARCHAR(30)  NOT NULL DEFAULT '',
  strasse     VARCHAR(150) NOT NULL DEFAULT '',
  plz         VARCHAR(15)  NOT NULL DEFAULT '',
  ort         VARCHAR(100) NOT NULL DEFAULT '',
  telefon     VARCHAR(60)  NOT NULL DEFAULT '',
  email       VARCHAR(150) NOT NULL DEFAULT '',
  web         VARCHAR(200) NOT NULL DEFAULT '',
  notiz       TEXT         NULL,
  sort_order  INT          NOT NULL DEFAULT 0,
  is_active   TINYINT(1)   NOT NULL DEFAULT 1,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_thw_parent (parent_id, sort_order),
  CONSTRAINT fk_thw_parent FOREIGN KEY (parent_id) REFERENCES thw_dienststellen(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Funktionspostfaecher: E-Mail-Postfaecher mit Zweck und Erreichbarkeit (offizielles Netz, Behoerdennetz)
CREATE TABLE IF NOT EXISTS thw_postfaecher (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  dienststelle_id  INT UNSIGNED NULL,
  name             VARCHAR(150) NOT NULL,
  -- E-Mail, zentrale Rufnummer (international gespeichert) oder beides
  email            VARCHAR(150) NOT NULL DEFAULT '',
  telefon          VARCHAR(40)  NOT NULL DEFAULT '',
  beschreibung     VARCHAR(500) NOT NULL DEFAULT '',
  offiziell        TINYINT(1)   NOT NULL DEFAULT 1,
  behoerdennetz    TINYINT(1)   NOT NULL DEFAULT 0,
  notiz            TEXT         NULL,
  sort_order       INT          NOT NULL DEFAULT 0,
  is_active        TINYINT(1)   NOT NULL DEFAULT 1,
  created_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_thw_pf_dst (dienststelle_id, sort_order),
  CONSTRAINT fk_thw_pf_dst FOREIGN KEY (dienststelle_id) REFERENCES thw_dienststellen(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Beteiligte THW-Dienststellen eines Termins: in oder mit OV y
CREATE TABLE IF NOT EXISTS calendar_dienststellen (
  entry_id         INT UNSIGNED NOT NULL,
  dienststelle_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (entry_id, dienststelle_id),
  KEY idx_cd_dst (dienststelle_id),
  CONSTRAINT fk_cd_entry FOREIGN KEY (entry_id)        REFERENCES calendar_entries(id)  ON DELETE CASCADE,
  CONSTRAINT fk_cd_dst   FOREIGN KEY (dienststelle_id) REFERENCES thw_dienststellen(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contacts (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  anrede        VARCHAR(30)  NOT NULL DEFAULT '',
  titel         VARCHAR(40)  NOT NULL DEFAULT '',
  vorname       VARCHAR(80)  NOT NULL DEFAULT '',
  nachname      VARCHAR(80)  NOT NULL DEFAULT '',
  organisation  VARCHAR(150) NOT NULL DEFAULT '',
  position      VARCHAR(150) NOT NULL DEFAULT '',
  kategorie_id  INT UNSIGNED NULL,
  email         VARCHAR(150) NOT NULL DEFAULT '',
  telefon       VARCHAR(60)  NOT NULL DEFAULT '',
  mobil         VARCHAR(60)  NOT NULL DEFAULT '',
  strasse       VARCHAR(150) NOT NULL DEFAULT '',
  plz           VARCHAR(15)  NOT NULL DEFAULT '',
  ort           VARCHAR(100) NOT NULL DEFAULT '',
  land          VARCHAR(60)  NOT NULL DEFAULT '',
  anschreiben   VARCHAR(150) NOT NULL DEFAULT '',
  notiz         TEXT         NULL,
  extra         TEXT         NULL,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_by    INT UNSIGNED NULL,
  updated_by    INT UNSIGNED NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_name (nachname, vorname),
  KEY idx_org (organisation),
  CONSTRAINT fk_kontakt_kat FOREIGN KEY (kategorie_id) REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_kontakt_cb  FOREIGN KEY (created_by)   REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_kontakt_ub  FOREIGN KEY (updated_by)   REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verteiler, etwa "Einladung Jubilaeum 2027"
-- Kontakte, die zu einem Termin gehoeren (Ansprechpartner, Referent, Gaeste)
CREATE TABLE IF NOT EXISTS calendar_kontakte (
  entry_id    INT UNSIGNED NOT NULL,
  contact_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (entry_id, contact_id),
  KEY idx_ck_contact (contact_id),
  CONSTRAINT fk_ck_entry   FOREIGN KEY (entry_id)   REFERENCES calendar_entries(id) ON DELETE CASCADE,
  CONSTRAINT fk_ck_contact FOREIGN KEY (contact_id) REFERENCES contacts(id)         ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Kontakte aus dem Kontaktmodul, die zu einer THW-Dienststelle gehoeren (Ortsbeauftragte, Sachbearbeiter ...)
CREATE TABLE IF NOT EXISTS thw_dienststelle_kontakte (
  dienststelle_id  INT UNSIGNED NOT NULL,
  contact_id       INT UNSIGNED NOT NULL,
  PRIMARY KEY (dienststelle_id, contact_id),
  KEY idx_tdk_contact (contact_id),
  CONSTRAINT fk_tdk_dst     FOREIGN KEY (dienststelle_id) REFERENCES thw_dienststellen(id) ON DELETE CASCADE,
  CONSTRAINT fk_tdk_contact FOREIGN KEY (contact_id)      REFERENCES contacts(id)          ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_groups (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name          VARCHAR(150) NOT NULL,
  beschreibung  TEXT         NULL,
  anlass_am     DATE         NULL,
  ort           VARCHAR(150) NOT NULL DEFAULT '',
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_by    INT UNSIGNED NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_vt_cb FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS contact_group_members (
  group_id      INT UNSIGNED NOT NULL,
  contact_id    INT UNSIGNED NOT NULL,
  status_id     INT UNSIGNED NULL,
  personen      SMALLINT     NOT NULL DEFAULT 1,
  notiz         VARCHAR(255) NOT NULL DEFAULT '',
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (group_id, contact_id),
  KEY idx_contact (contact_id),
  CONSTRAINT fk_vtm_group   FOREIGN KEY (group_id)   REFERENCES contact_groups(id) ON DELETE CASCADE,
  CONSTRAINT fk_vtm_contact FOREIGN KEY (contact_id) REFERENCES contacts(id)       ON DELETE CASCADE,
  CONSTRAINT fk_vtm_status  FOREIGN KEY (status_id)  REFERENCES list_items(id)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Paare, die die Dublettensuche nicht mehr melden soll ("keine Dublette"); contact_a < contact_b
CREATE TABLE IF NOT EXISTS contact_dubletten_ignoriert (
  contact_a     INT UNSIGNED NOT NULL,
  contact_b     INT UNSIGNED NOT NULL,
  created_by    INT UNSIGNED NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (contact_a, contact_b),
  KEY idx_cdi_b (contact_b),
  CONSTRAINT fk_cdi_a  FOREIGN KEY (contact_a)  REFERENCES contacts(id) ON DELETE CASCADE,
  CONSTRAINT fk_cdi_b  FOREIGN KEY (contact_b)  REFERENCES contacts(id) ON DELETE CASCADE,
  CONSTRAINT fk_cdi_cb FOREIGN KEY (created_by) REFERENCES users(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- KI-Vorschlag fuer die Kategorie eines Kontakts (aus der Auswahlliste kontakt_kategorie), bis jemand ihn uebernimmt oder verwirft
CREATE TABLE IF NOT EXISTS contact_kategorie_vorschlaege (
  contact_id    INT UNSIGNED NOT NULL,
  kategorie_id  INT UNSIGNED NOT NULL,
  modell        VARCHAR(100) NOT NULL DEFAULT '',
  erstellt_am   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (contact_id),
  KEY idx_ckv_kat (kategorie_id),
  CONSTRAINT fk_ckv_contact FOREIGN KEY (contact_id)   REFERENCES contacts(id)   ON DELETE CASCADE,
  CONSTRAINT fk_ckv_kat     FOREIGN KEY (kategorie_id) REFERENCES list_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Besprechungen und Talking Points
-- ------------------------------------------------------------
-- Wiederkehrende Besprechungen: nur die Regel, die Termine stehen in meetings
CREATE TABLE IF NOT EXISTS meeting_series (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titel          VARCHAR(200) NOT NULL,
  typ_id         INT UNSIGNED NULL,
  regel          ENUM('woche','monat_wochentag','monat_tag') NOT NULL DEFAULT 'woche',
  intervall      TINYINT      NOT NULL DEFAULT 1,
  wochentag      TINYINT      NOT NULL DEFAULT 1,
  nte            TINYINT      NOT NULL DEFAULT 1,
  monatstag      TINYINT      NOT NULL DEFAULT 1,
  beginn         TIME         NULL,
  ende           TIME         NULL,
  ort            VARCHAR(150) NOT NULL DEFAULT '',
  leitung        VARCHAR(150) NOT NULL DEFAULT '',
  teilnehmer     TEXT         NULL,
  beschreibung   TEXT         NULL,
  start_datum    DATE         NOT NULL,
  end_datum      DATE         NULL,
  is_active      TINYINT(1)   NOT NULL DEFAULT 1,
  created_by     INT UNSIGNED NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_serie_typ FOREIGN KEY (typ_id)     REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_serie_cb  FOREIGN KEY (created_by) REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS meetings (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  series_id      INT UNSIGNED NULL,
  serien_datum   DATE         NULL,
  titel          VARCHAR(200) NOT NULL,
  typ_id         INT UNSIGNED NULL,
  datum          DATE         NOT NULL,
  beginn         TIME         NULL,
  ende           TIME         NULL,
  -- Ende an einem anderen Tag (Klausur, Lehrgang); NULL = gleicher Tag
  ende_datum     DATE         NULL,
  ort            VARCHAR(150) NOT NULL DEFAULT '',
  -- wo getroffen wird: in der Unterkunft, online (Webex, Teams …) oder außer Haus (ort = Anschrift fürs Navi)
  treffen        ENUM('inhaus','online','ausserhaus') NOT NULL DEFAULT 'inhaus',
  link           VARCHAR(500) NOT NULL DEFAULT '',
  leitung        VARCHAR(150) NOT NULL DEFAULT '',
  protokoll_von  VARCHAR(150) NOT NULL DEFAULT '',
  teilnehmer     TEXT         NULL,
  beschreibung   TEXT         NULL,
  notizen        TEXT         NULL,
  -- Protokoll per E-Mail: wann und an wen zuletzt verschickt
  protokoll_gesendet_am DATETIME      NULL,
  protokoll_gesendet_an VARCHAR(1000) NOT NULL DEFAULT '',
  status         ENUM('geplant','abgeschlossen','abgesagt') NOT NULL DEFAULT 'geplant',
  created_by     INT UNSIGNED NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_datum (datum),
  UNIQUE KEY uq_serie_termin (series_id, serien_datum),
  CONSTRAINT fk_meet_serie FOREIGN KEY (series_id) REFERENCES meeting_series(id) ON DELETE SET NULL,
  CONSTRAINT fk_meet_typ FOREIGN KEY (typ_id)     REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_meet_cb  FOREIGN KEY (created_by) REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Anwesenheit: wer war eingeladen, wer da, wer entschuldigt
CREATE TABLE IF NOT EXISTS meeting_attendees (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  meeting_id    INT UNSIGNED NOT NULL,
  user_id       INT UNSIGNED NULL,
  contact_id    INT UNSIGNED NULL,
  name          VARCHAR(150) NOT NULL DEFAULT '',
  status_id     INT UNSIGNED NULL,
  notiz         VARCHAR(255) NOT NULL DEFAULT '',
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ma_user (meeting_id, user_id),
  UNIQUE KEY uq_ma_contact (meeting_id, contact_id),
  KEY idx_ma_meeting (meeting_id),
  CONSTRAINT fk_ma_meeting FOREIGN KEY (meeting_id) REFERENCES meetings(id)   ON DELETE CASCADE,
  CONSTRAINT fk_ma_user    FOREIGN KEY (user_id)    REFERENCES users(id)      ON DELETE CASCADE,
  CONSTRAINT fk_ma_contact FOREIGN KEY (contact_id) REFERENCES contacts(id)   ON DELETE CASCADE,
  CONSTRAINT fk_ma_status  FOREIGN KEY (status_id)  REFERENCES list_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- meeting_id NULL = Themenspeicher
CREATE TABLE IF NOT EXISTS talking_points (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  meeting_id      INT UNSIGNED NULL,
  vorgaenger_id   INT UNSIGNED NULL,
  titel           VARCHAR(200) NOT NULL,
  beschreibung    TEXT         NULL,
  fachgruppe_id   INT UNSIGNED NULL,
  prioritaet_id   INT UNSIGNED NULL,
  status_id       INT UNSIGNED NULL,
  dauer_min       SMALLINT     NULL,
  verantwortlich  VARCHAR(150) NOT NULL DEFAULT '',
  ergebnis        TEXT         NULL,
  sort_order      INT          NOT NULL DEFAULT 0,
  todo_id         INT UNSIGNED NULL,
  eingebracht_von INT UNSIGNED NULL,
  -- Name, wenn das Thema von außen kam (Divera-Formular) und keinem Benutzer zugeordnet ist
  einbringer_name VARCHAR(150) NOT NULL DEFAULT '',
  divera_form_id  VARCHAR(60)  NOT NULL DEFAULT '',
  divera_entry_id VARCHAR(60)  NOT NULL DEFAULT '',
  divera_status   TINYINT      NULL,
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_meeting (meeting_id, sort_order),
  KEY idx_tp_divera (divera_form_id, divera_entry_id),
  KEY idx_vorgaenger (vorgaenger_id),
  CONSTRAINT fk_tp_meeting FOREIGN KEY (meeting_id)      REFERENCES meetings(id)       ON DELETE SET NULL,
  CONSTRAINT fk_tp_vorg    FOREIGN KEY (vorgaenger_id)   REFERENCES talking_points(id) ON DELETE SET NULL,
  CONSTRAINT fk_tp_fg      FOREIGN KEY (fachgruppe_id)   REFERENCES list_items(id)     ON DELETE SET NULL,
  CONSTRAINT fk_tp_prio    FOREIGN KEY (prioritaet_id)   REFERENCES list_items(id)     ON DELETE SET NULL,
  CONSTRAINT fk_tp_status  FOREIGN KEY (status_id)       REFERENCES list_items(id)     ON DELETE SET NULL,
  CONSTRAINT fk_tp_todo    FOREIGN KEY (todo_id)         REFERENCES todos(id)          ON DELETE SET NULL,
  CONSTRAINT fk_tp_user    FOREIGN KEY (eingebracht_von) REFERENCES users(id)          ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Gesamtbudget je Haushaltsjahr
-- ------------------------------------------------------------
-- ------------------------------------------------------------
-- Bezuege eines Tagesordnungspunkts: Termine, Fahrzeuge, Funkgeraete
-- (die Fremdschluessel kommen in der Wanderung, weil die Zieltabellen
-- weiter unten angelegt werden)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS tp_links (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tp_id         INT UNSIGNED NOT NULL,
  -- budget: ziel_id ist das Haushaltsjahr
  typ           ENUM('termin','event','vehicle','radio','budget') NOT NULL,
  ziel_id       INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tp_link (tp_id, typ, ziel_id),
  KEY idx_tp_link_ziel (typ, ziel_id),
  CONSTRAINT fk_tpl_tp FOREIGN KEY (tp_id) REFERENCES talking_points(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Anmerkungen und Diskussion zu einem Talking Point, solange er offen ist
CREATE TABLE IF NOT EXISTS talking_point_comments (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tp_id      INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NULL,
  body       TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tpc_tp (tp_id, id),
  CONSTRAINT fk_tpc_tp   FOREIGN KEY (tp_id)   REFERENCES talking_points(id) ON DELETE CASCADE,
  CONSTRAINT fk_tpc_user FOREIGN KEY (user_id) REFERENCES users(id)          ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Bestellberechtigungen: je Rolle oder Funktion, wer Wünsche zur
-- Bestellung freigeben (optional bis zu einem Nettobetrag) und wer sie
-- als bestellt markieren darf. Genau eine der Spalten rolle/funktion_id
-- ist gesetzt.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bestell_rechte (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  rolle           VARCHAR(20)  NULL,
  funktion_id     INT UNSIGNED NULL,
  darf_freigeben  TINYINT(1)   NOT NULL DEFAULT 0,
  freigabe_grenze DECIMAL(12,2) NULL,
  darf_bestellen  TINYINT(1)   NOT NULL DEFAULT 0,
  updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_br_rolle (rolle),
  UNIQUE KEY uq_br_funktion (funktion_id),
  CONSTRAINT fk_br_funktion FOREIGN KEY (funktion_id) REFERENCES list_items(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Connectoren: Briefkaesten auf oeffentlich erreichbaren Webservern
-- (Standortmeldung per QR-Code, Einladungen zu Veranstaltungen)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS connectors (
  id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name                 VARCHAR(100) NOT NULL,
  url                  VARCHAR(255) NOT NULL DEFAULT '',
  -- kurze Adresse fuer Einladungslinks, z. B. https://i.example.de
  kurz_url             VARCHAR(255) NOT NULL DEFAULT '',
  fuer_fahrzeuge       TINYINT(1)   NOT NULL DEFAULT 1,
  fuer_veranstaltungen TINYINT(1)   NOT NULL DEFAULT 0,
  fuer_bestand         TINYINT(1)   NOT NULL DEFAULT 0,
  fuer_verbrauch       TINYINT(1)   NOT NULL DEFAULT 0,
  fuer_umfragen        TINYINT(1)   NOT NULL DEFAULT 0,
  fuer_getraenke       TINYINT(1)   NOT NULL DEFAULT 0,
  fuer_newsletter      TINYINT(1)   NOT NULL DEFAULT 0,
  fuer_einweisung      TINYINT(1)   NOT NULL DEFAULT 0,
  fuer_funkmessung     TINYINT(1)   NOT NULL DEFAULT 0,
  is_active            TINYINT(1)   NOT NULL DEFAULT 1,
  -- unser Schluesselpaar fuer diesen Connector und sein oeffentlicher Schluessel
  pem                  TEXT         NULL,
  pubkey               VARCHAR(255) NOT NULL DEFAULT '',
  server_pub           VARCHAR(255) NOT NULL DEFAULT '',
  version              VARCHAR(20)  NOT NULL DEFAULT '',
  gekoppelt_am         DATETIME     NULL,
  angemeldet_am        DATETIME     NULL,
  letzter_abruf        DATETIME     NULL,
  notiz                TEXT         NULL,
  created_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Veranstaltungen: Planung, Budget, Dateien und Einladungen
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS events (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titel              VARCHAR(200) NOT NULL,
  beschreibung       TEXT         NULL,
  ort                VARCHAR(200) NOT NULL DEFAULT '',
  beginn             DATETIME     NOT NULL,
  ende               DATETIME     NULL,
  status             ENUM('geplant','laeuft','abgeschlossen','abgesagt') NOT NULL DEFAULT 'geplant',
  typ_id             INT UNSIGNED NULL,
  jahr               SMALLINT     NOT NULL,
  budget_id          INT UNSIGNED NULL,
  fachgruppe_id      INT UNSIGNED NULL,
  kosten_geplant     DECIMAL(12,2) NOT NULL DEFAULT 0,
  -- Einladungen ueber einen Connector
  connector_id       INT UNSIGNED NULL,
  code_laenge        TINYINT UNSIGNED NOT NULL DEFAULT 6,
  begleiter_max      TINYINT UNSIGNED NOT NULL DEFAULT 0,
  kommentare_erlaubt TINYINT(1)   NOT NULL DEFAULT 1,
  vertretung_erlaubt TINYINT(1)   NOT NULL DEFAULT 1,
  rueckmeldung_bis   DATE         NULL,
  hinweis            TEXT         NULL,
  -- Manche Arten (Ausbildung, Uebung) brauchen keine Gaesteliste,
  -- sondern nur eine Zahl
  gaesteliste        TINYINT(1)   NOT NULL DEFAULT 1,
  teilnehmer_geplant SMALLINT UNSIGNED NULL,
  teilnehmer_ist     SMALLINT UNSIGNED NULL,
  -- Verpflegung: Mahlzeiten je Person, Saetze stehen in den Einstellungen
  verpflegung        TINYINT(1)   NOT NULL DEFAULT 0,
  verpflegung_personen SMALLINT UNSIGNED NULL,
  verpflegung_fruehstueck TINYINT UNSIGNED NOT NULL DEFAULT 0,
  verpflegung_mittag TINYINT UNSIGNED NOT NULL DEFAULT 0,
  verpflegung_abend  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  verpflegung_notiz  VARCHAR(255) NOT NULL DEFAULT '',
  -- Mahlzeiten je Kalendertag als JSON {"2026-10-01":{"abend":true}, ...}
  verpflegung_tage   TEXT         NULL,
  einladung_aktiv    TINYINT(1)   NOT NULL DEFAULT 0,
  angemeldet_am      DATETIME     NULL,
  notiz              TEXT         NULL,
  created_by         INT UNSIGNED NULL,
  updated_by         INT UNSIGNED NULL,
  created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ev_beginn (beginn),
  KEY idx_ev_jahr (jahr, status),
  CONSTRAINT fk_ev_budget FOREIGN KEY (budget_id)     REFERENCES budgets(id)    ON DELETE SET NULL,
  CONSTRAINT fk_ev_typ    FOREIGN KEY (typ_id)        REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_ev_fg     FOREIGN KEY (fachgruppe_id) REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_ev_con    FOREIGN KEY (connector_id)  REFERENCES connectors(id) ON DELETE SET NULL,
  CONSTRAINT fk_ev_cb     FOREIGN KEY (created_by)    REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_ev_ub     FOREIGN KEY (updated_by)    REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dateien an einem Termin (Einladung, Programm, Anfahrt)
CREATE TABLE IF NOT EXISTS calendar_files (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  entry_id     INT UNSIGNED NOT NULL,
  art          VARCHAR(20)  NOT NULL DEFAULT 'dokument',
  titel        VARCHAR(200) NOT NULL DEFAULT '',
  orig_name    VARCHAR(255) NOT NULL DEFAULT '',
  stored_name  VARCHAR(255) NOT NULL,
  thumb_name   VARCHAR(255) NULL,
  mime         VARCHAR(120) NOT NULL DEFAULT '',
  size_bytes   INT UNSIGNED NOT NULL DEFAULT 0,
  uploaded_by  INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_cfile_entry (entry_id),
  CONSTRAINT fk_cfile_entry FOREIGN KEY (entry_id)    REFERENCES calendar_entries(id) ON DELETE CASCADE,
  CONSTRAINT fk_cfile_ub    FOREIGN KEY (uploaded_by) REFERENCES users(id)            ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Plaetze einer Veranstaltung
CREATE TABLE IF NOT EXISTS event_standorte (
  event_id INT UNSIGNED NOT NULL,
  standort_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (event_id, standort_id),
  KEY idx_es_standort (standort_id),
  CONSTRAINT fk_es_ziel     FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE,
  CONSTRAINT fk_es_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Eingeladene und ihre Rueckmeldung. Der Code steht in der Einladung;
-- beim Connector liegt nur seine Pruefsumme.
-- Verpflegung: Tagessatz je Person mit Gueltigkeit, prozentual verteilt
CREATE TABLE IF NOT EXISTS verpflegung_saetze (
  id                 INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  gueltig_von        DATE          NOT NULL,
  gueltig_bis        DATE          NULL,
  tagessatz          DECIMAL(8,2)  NOT NULL DEFAULT 0,
  anteil_fruehstueck TINYINT UNSIGNED NOT NULL DEFAULT 20,
  anteil_mittag      TINYINT UNSIGNED NOT NULL DEFAULT 40,
  anteil_abend       TINYINT UNSIGNED NOT NULL DEFAULT 40,
  notiz              VARCHAR(150)  NOT NULL DEFAULT '',
  created_at         DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tagessatz (gueltig_von)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS event_guests (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_id       INT UNSIGNED NOT NULL,
  contact_id     INT UNSIGNED NULL,
  name           VARCHAR(150) NOT NULL DEFAULT '',
  code           VARCHAR(32)  NOT NULL,
  status         ENUM('offen','zusage','absage','vertretung') NOT NULL DEFAULT 'offen',
  begleiter      TINYINT UNSIGNED NOT NULL DEFAULT 0,
  vertretung     VARCHAR(150) NOT NULL DEFAULT '',
  kommentar      TEXT         NULL,
  quelle         VARCHAR(20)  NOT NULL DEFAULT '',
  geantwortet_am DATETIME     NULL,
  notiz          TEXT         NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_code (code),
  UNIQUE KEY uq_event_kontakt (event_id, contact_id),
  KEY idx_eg_event (event_id, status),
  CONSTRAINT fk_eg_event   FOREIGN KEY (event_id)   REFERENCES events(id)   ON DELETE CASCADE,
  CONSTRAINT fk_eg_kontakt FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dateien zur Veranstaltung: Rechnungen, Angebote, Programm, Bilder
CREATE TABLE IF NOT EXISTS event_files (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_id     INT UNSIGNED NOT NULL,
  art          VARCHAR(20)  NOT NULL DEFAULT 'dokument',
  -- upload (hochgeladen) oder auftrag (Einsatzauftrag Fb Fue 3, im Browser als PDF erzeugt;
  -- daten haelt die Felder des Vordrucks als JSON zum Weiterschreiben)
  herkunft     VARCHAR(20)  NOT NULL DEFAULT 'upload',
  titel        VARCHAR(200) NOT NULL DEFAULT '',
  orig_name    VARCHAR(255) NOT NULL DEFAULT '',
  stored_name  VARCHAR(255) NOT NULL,
  thumb_name   VARCHAR(255) NULL,
  mime         VARCHAR(120) NOT NULL DEFAULT '',
  size_bytes   INT UNSIGNED NOT NULL DEFAULT 0,
  betrag       DECIMAL(12,2) NULL,
  daten        MEDIUMTEXT   NULL,
  uploaded_by  INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ef_event (event_id),
  CONSTRAINT fk_ef_event FOREIGN KEY (event_id)    REFERENCES events(id) ON DELETE CASCADE,
  CONSTRAINT fk_ef_ub    FOREIGN KEY (uploaded_by) REFERENCES users(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Gruppen von Funkgeraeten: ein Koffer, eine Ladeschale, ein Satz
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS radio_groups (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name            VARCHAR(150) NOT NULL,
  beschreibung    TEXT         NULL,
  lagerort        VARCHAR(150) NOT NULL DEFAULT '',
  -- Platz aus den Stell- und Lagerplaetzen (Funkraum, Regal ...)
  standort_id     INT UNSIGNED NULL,
  ziel_typ        ENUM('ov','fahrzeug','fachgruppe','person') NOT NULL DEFAULT 'ov',
  ziel_id         INT UNSIGNED NULL,
  -- QR-Code fuer die Bestandsmeldung am Lagerort
  qr_token        VARCHAR(80)  NOT NULL DEFAULT '',
  qr_connector_id INT UNSIGNED NULL,
  zuletzt_gesehen DATETIME     NULL,
  zuletzt_anzahl  SMALLINT UNSIGNED NULL,
  zuletzt_melder  VARCHAR(60)  NOT NULL DEFAULT '',
  is_active       TINYINT(1)   NOT NULL DEFAULT 1,
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_gruppe_qr (qr_token),
  CONSTRAINT fk_gruppe_con FOREIGN KEY (qr_connector_id) REFERENCES connectors(id) ON DELETE SET NULL,
  CONSTRAINT fk_gruppe_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Funkgeraete: Bestand, Zuordnung und die Karte darin
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS radios (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  bezeichnung    VARCHAR(150) NOT NULL,
  typ_id         INT UNSIGNED NULL,
  status_id      INT UNSIGNED NULL,
  hersteller     VARCHAR(80)  NOT NULL DEFAULT '',
  modell         VARCHAR(80)  NOT NULL DEFAULT '',
  seriennummer   VARCHAR(60)  NOT NULL DEFAULT '',
  inventarnummer VARCHAR(60)  NOT NULL DEFAULT '',
  funkrufname    VARCHAR(80)  NOT NULL DEFAULT '',
  -- Koffer, Ladeschale oder Satz, zu dem das Geraet gehoert
  group_id       INT UNSIGNED NULL,
  -- eigener QR-Code fuer die Bestandsmeldung
  qr_token        VARCHAR(80) NOT NULL DEFAULT '',
  qr_connector_id INT UNSIGNED NULL,
  zuletzt_gesehen DATETIME    NULL,
  zuletzt_melder  VARCHAR(60) NOT NULL DEFAULT '',
  -- wem das Geraet gehoert: ov, fahrzeug, fachgruppe oder person
  ziel_typ       ENUM('ov','fahrzeug','fachgruppe','person') NOT NULL DEFAULT 'ov',
  ziel_id        INT UNSIGNED NULL,
  standort       VARCHAR(150) NOT NULL DEFAULT '',
  -- Platz aus den Stell- und Lagerplaetzen; ohne eigenen gilt der der Gruppe
  standort_id    INT UNSIGNED NULL,
  beschafft_am   DATE         NULL,
  pruefung_bis   DATE         NULL,
  notiz          TEXT         NULL,
  is_active      TINYINT(1)   NOT NULL DEFAULT 1,
  -- fest verbaut (MRT, Feststation): zaehlt bei der Gruppenmeldung nicht mit
  fest_verbaut   TINYINT(1)   NOT NULL DEFAULT 0,
  created_by     INT UNSIGNED NULL,
  updated_by     INT UNSIGNED NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_funk_ziel (ziel_typ, ziel_id),
  CONSTRAINT fk_funk_grp FOREIGN KEY (group_id)  REFERENCES radio_groups(id) ON DELETE SET NULL,
  CONSTRAINT fk_funk_con FOREIGN KEY (qr_connector_id) REFERENCES connectors(id) ON DELETE SET NULL,
  CONSTRAINT fk_funk_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE SET NULL,
  CONSTRAINT fk_funk_typ FOREIGN KEY (typ_id)     REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_funk_sta FOREIGN KEY (status_id)  REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_funk_cb  FOREIGN KEY (created_by) REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_funk_ub  FOREIGN KEY (updated_by) REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- SIM-Karten: Bestand, Zuordnung zu Fahrzeug, Fachgruppe oder Person
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS sims (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  -- Mobilfunkkarte oder TETRA-Sicherheitskarte; danach richten sich die Felder
  karte_art     ENUM('mobilfunk','tetra') NOT NULL DEFAULT 'mobilfunk',
  rufnummer     VARCHAR(40)  NOT NULL DEFAULT '',
  iccid         VARCHAR(30)  NOT NULL DEFAULT '',
  -- nur bei TETRA: Teilnehmerkennung und operativ-taktische Adresse
  issi          VARCHAR(40)  NOT NULL DEFAULT '',
  opta          VARCHAR(60)  NOT NULL DEFAULT '',
  typ_id        INT UNSIGNED NULL,
  status_id     INT UNSIGNED NULL,
  anbieter      VARCHAR(80)  NOT NULL DEFAULT '',
  tarif         VARCHAR(120) NOT NULL DEFAULT '',
  datenvolumen  VARCHAR(40)  NOT NULL DEFAULT '',
  -- Vertrag und PIN gibt es nur, wenn die Karte sie hat
  hat_vertrag   TINYINT(1)   NOT NULL DEFAULT 0,
  kosten_monat  DECIMAL(10,2) NULL,
  vertrag_bis   DATE         NULL,
  hat_pin       TINYINT(1)   NOT NULL DEFAULT 0,
  -- PIN und PUK stehen verdeckt in der Anwendung und nur fuer die Leitung
  pin           VARCHAR(20)  NOT NULL DEFAULT '',
  puk           VARCHAR(30)  NOT NULL DEFAULT '',
  geraet        VARCHAR(150) NOT NULL DEFAULT '',
  -- in welchem Funkgeraet die Karte steckt
  radio_id      INT UNSIGNED NULL,
  -- wem die Karte gehoert: ov, fahrzeug, fachgruppe oder person
  ziel_typ      ENUM('ov','fahrzeug','fachgruppe','person') NOT NULL DEFAULT 'ov',
  ziel_id       INT UNSIGNED NULL,
  ausgegeben_am DATE         NULL,
  notiz         TEXT         NULL,
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_by    INT UNSIGNED NULL,
  updated_by    INT UNSIGNED NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_sim_ziel (ziel_typ, ziel_id),
  KEY idx_sim_nummer (rufnummer),
  CONSTRAINT fk_sim_funk FOREIGN KEY (radio_id) REFERENCES radios(id)     ON DELETE SET NULL,
  CONSTRAINT fk_sim_typ FOREIGN KEY (typ_id)     REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_sim_sta FOREIGN KEY (status_id)  REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_sim_cb  FOREIGN KEY (created_by) REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_sim_ub  FOREIGN KEY (updated_by) REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Verbrauch: Zaehler fuer Strom, Gas und Wasser, ihre Staende, Tarife
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS meters (
  id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  art             ENUM('strom','gas','wasser') NOT NULL DEFAULT 'strom',
  -- bezug = Hauptzaehler, unter = Teil eines Hauptzaehlers, erzeugung/einspeisung = Solar
  rolle           ENUM('bezug','unter','erzeugung','einspeisung') NOT NULL DEFAULT 'bezug',
  parent_id       INT UNSIGNED  NULL,
  name            VARCHAR(150)  NOT NULL,
  zaehlernummer   VARCHAR(80)   NOT NULL DEFAULT '',
  standort        VARCHAR(150)  NOT NULL DEFAULT '',
  -- Zaehlerplatz (wo er haengt) und der Bereich, den er misst (Haus, Stockwerk, Raum)
  standort_id     INT UNSIGNED  NULL,
  bereich_id      INT UNSIGNED  NULL,
  einheit         VARCHAR(10)   NOT NULL DEFAULT 'kWh',
  -- Umrechnung Zaehlereinheit -> Tarifeinheit (Gas: m3 -> kWh)
  umrechnung      DECIMAL(10,4) NOT NULL DEFAULT 1.0000,
  quelle          ENUM('manuell','ha') NOT NULL DEFAULT 'manuell',
  ha_entity       VARCHAR(200)  NOT NULL DEFAULT '',
  ha_faktor       DECIMAL(12,6) NOT NULL DEFAULT 1.000000,
  -- Impulszaehler aus Home Assistant an einem Handzaehler: zaehlt den Verbrauch zwischen den Ablesungen mit
  impuls_entity   VARCHAR(200)  NOT NULL DEFAULT '',
  impuls_faktor   DECIMAL(12,6) NOT NULL DEFAULT 1.000000,
  qr_token        VARCHAR(80)   NOT NULL DEFAULT '',
  qr_connector_id INT UNSIGNED  NULL,
  notiz           TEXT          NULL,
  is_active       TINYINT(1)    NOT NULL DEFAULT 1,
  created_by      INT UNSIGNED  NULL,
  created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_meter_art (art, is_active),
  KEY idx_meter_qr (qr_token),
  CONSTRAINT fk_meter_con FOREIGN KEY (qr_connector_id) REFERENCES connectors(id) ON DELETE SET NULL,
  CONSTRAINT fk_meter_parent FOREIGN KEY (parent_id)   REFERENCES meters(id)     ON DELETE SET NULL,
  CONSTRAINT fk_meter_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE SET NULL,
  CONSTRAINT fk_meter_bereich  FOREIGN KEY (bereich_id)  REFERENCES standorte(id) ON DELETE SET NULL,
  CONSTRAINT fk_meter_cb  FOREIGN KEY (created_by)      REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS meter_readings (
  id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  meter_id    INT UNSIGNED  NOT NULL,
  stand       DECIMAL(14,3) NOT NULL,
  gelesen_am  DATETIME      NOT NULL,
  quelle      ENUM('manuell','ha','qr','impuls') NOT NULL DEFAULT 'manuell',
  melder      VARCHAR(60)   NOT NULL DEFAULT '',
  notiz       VARCHAR(255)  NOT NULL DEFAULT '',
  -- Wert des Impulszaehlers zu diesem Zeitpunkt; bei Ablesungen von Hand der Eichpunkt
  impuls_wert DECIMAL(14,3) NULL,
  created_by  INT UNSIGNED  NULL,
  created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reading_meter (meter_id, gelesen_am),
  KEY idx_reading_zeit (gelesen_am),
  CONSTRAINT fk_reading_meter FOREIGN KEY (meter_id)   REFERENCES meters(id) ON DELETE CASCADE,
  CONSTRAINT fk_reading_cb    FOREIGN KEY (created_by) REFERENCES users(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tariffs (
  id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  art              ENUM('strom','gas','wasser','einspeisung') NOT NULL DEFAULT 'strom',
  name             VARCHAR(150)  NOT NULL,
  anbieter         VARCHAR(150)  NOT NULL DEFAULT '',
  gueltig_von      DATE          NOT NULL,
  gueltig_bis      DATE          NULL,
  arbeitspreis     DECIMAL(10,4) NOT NULL DEFAULT 0,
  grundpreis_monat DECIMAL(10,2) NOT NULL DEFAULT 0,
  einheit          VARCHAR(10)   NOT NULL DEFAULT 'kWh',
  notiz            TEXT          NULL,
  created_at       DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tarif (art, gueltig_von)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Fahrzeuge und Fahrzeugakte
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS vehicles (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  bezeichnung       VARCHAR(150) NOT NULL,
  funkrufname       VARCHAR(80)  NOT NULL DEFAULT '',
  issi              VARCHAR(80)  NOT NULL DEFAULT '',
  kennzeichen       VARCHAR(20)  NOT NULL DEFAULT '',
  kennung           VARCHAR(40)  NOT NULL DEFAULT '',
  typ_id            INT UNSIGNED NULL,
  fachgruppe_id     INT UNSIGNED NULL,
  status_id         INT UNSIGNED NULL,
  hersteller        VARCHAR(80)  NOT NULL DEFAULT '',
  modell            VARCHAR(80)  NOT NULL DEFAULT '',
  baujahr           SMALLINT     NULL,
  fahrgestellnummer VARCHAR(40)  NOT NULL DEFAULT '',
  erstzulassung     DATE         NULL,
  km_stand          INT UNSIGNED NULL,
  betriebsstunden   INT UNSIGNED NULL,
  -- Transportkapazitaet: Sitzplaetze samt Fahrer, maximale Zuladung in kg
  sitzplaetze       SMALLINT UNSIGNED NULL,
  zuladung_kg       INT UNSIGNED NULL,
  -- Treibstoffart: diesel, diesel_hvo, benzin, super, super_blei, e10; leer = nicht angegeben
  kraftstoff        VARCHAR(20)  NOT NULL DEFAULT '',
  -- Traegerfahrzeug: ein Boot steht auf einem Anhaenger, ein Anhaenger wird von einem Zugfahrzeug gezogen
  traeger_id        INT UNSIGNED NULL,
  hu_bis            DATE         NULL,
  sp_bis            DATE         NULL,
  uvv_bis           DATE         NULL,
  standort          VARCHAR(150) NOT NULL DEFAULT '',
  -- fester Stellplatz aus den Stell- und Lagerplaetzen; der Fremdschluessel kommt in der Wanderung
  standort_id       INT UNSIGNED NULL,
  -- taktisches Zeichen aus der Symbolbibliothek der Karten; der Fremdschluessel kommt in der Wanderung
  symbol_id         INT UNSIGNED NULL,
  -- was Divera selbst zuletzt als Position nannte: daran ist eine NEUE Meldung zu erkennen
  divera_lat        DECIMAL(9,6) NULL,
  divera_lng        DECIMAL(9,6) NULL,
  notiz             TEXT         NULL,
  extra             TEXT         NULL,
  -- soll spaeter im Ausstattungskatalog fuer die Fachberater stehen
  katalog           TINYINT(1)   NOT NULL DEFAULT 0,
  -- wer dieses Fahrzeug bedient, braucht eine Einweisung; es steht dann im Formular am QR-Code
  einweisung        TINYINT(1)   NOT NULL DEFAULT 0,
  opta              VARCHAR(60)  NOT NULL DEFAULT '',
  ric               VARCHAR(30)  NOT NULL DEFAULT '',
  divera_vehicle_id INT UNSIGNED NULL,
  fms_status        TINYINT      NULL,
  fms_note          VARCHAR(255) NOT NULL DEFAULT '',
  fms_at            DATETIME     NULL,
  geo_lat           DECIMAL(9,6) NULL,
  geo_lng           DECIMAL(9,6) NULL,
  -- woher der Standort kommt: divera oder mensch
  geo_quelle        VARCHAR(20)  NOT NULL DEFAULT '',
  -- steht seit wann an derselben Stelle (für die Parkposition im Journal)
  geo_park_seit     DATETIME     NULL,
  geo_park_gemeldet TINYINT(1)   NOT NULL DEFAULT 0,
  -- Zugang für den QR-Code im Fahrzeug
  qr_token          VARCHAR(80)  NOT NULL DEFAULT '',
  -- ueber welchen Connector der QR-Code laeuft
  qr_connector_id   INT UNSIGNED NULL,
  geo_at            DATETIME     NULL,
  divera_besatzung  TEXT         NULL,
  divera_daten      MEDIUMTEXT   NULL,
  divera_sync_at    DATETIME     NULL,
  stein_asset_id    VARCHAR(60)  NULL,
  stein_status      VARCHAR(30)  NOT NULL DEFAULT '',
  stein_daten       MEDIUMTEXT   NULL,
  stein_sync_at     DATETIME     NULL,
  is_active         TINYINT(1)   NOT NULL DEFAULT 1,
  ausgemustert_am   DATE         NULL,
  created_by        INT UNSIGNED NULL,
  created_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_stein_asset (stein_asset_id),
  UNIQUE KEY uq_divera_fz (divera_vehicle_id),
  KEY idx_fz_status (status_id),
  KEY idx_qr_token (qr_token),
  KEY idx_fz_symbol (symbol_id),
  CONSTRAINT fk_fz_typ FOREIGN KEY (typ_id)         REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_fz_fg  FOREIGN KEY (fachgruppe_id)  REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_fz_sta FOREIGN KEY (status_id)      REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_fz_cb  FOREIGN KEY (created_by)     REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_fz_con FOREIGN KEY (qr_connector_id) REFERENCES connectors(id) ON DELETE SET NULL,
  CONSTRAINT fk_fz_traeger FOREIGN KEY (traeger_id) REFERENCES vehicles(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Journal der Fahrzeugakte: wird nur angehaengt, nie geaendert oder geloescht.
-- Jede Zeile traegt den Hash der vorigen Zeile, dadurch faellt jede nachtraegliche
-- Aenderung beim Pruefen auf (siehe journal_verify in src/lib/vehicles.php).
CREATE TABLE IF NOT EXISTS vehicle_journal (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  vehicle_id  INT UNSIGNED NOT NULL,
  created_at  DATETIME     NOT NULL,
  user_id     INT UNSIGNED NULL,
  autor       VARCHAR(150) NOT NULL DEFAULT '',
  quelle      ENUM('mensch','stein','divera','system') NOT NULL DEFAULT 'mensch',
  art         VARCHAR(40)  NOT NULL DEFAULT 'notiz',
  titel       VARCHAR(200) NOT NULL DEFAULT '',
  text        TEXT         NULL,
  feld        VARCHAR(60)  NOT NULL DEFAULT '',
  alt_wert    VARCHAR(255) NOT NULL DEFAULT '',
  neu_wert    VARCHAR(255) NOT NULL DEFAULT '',
  ref_typ     VARCHAR(20)  NOT NULL DEFAULT '',
  ref_id      INT UNSIGNED NULL,
  prev_hash   CHAR(64)     NOT NULL DEFAULT '',
  hash        CHAR(64)     NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY idx_vj (vehicle_id, id),
  -- user_id bewusst ohne Fremdschluessel: die Kennung geht in den Hash ein. Setzte die Datenbank
  -- sie beim Loeschen eines Kontos auf NULL, meldete die Pruefung jede Zeile dieser Person als veraendert.
  CONSTRAINT fk_vj_fz   FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Instandsetzungsauftraege und Schadensmeldungen
CREATE TABLE IF NOT EXISTS vehicle_orders (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  vehicle_id    INT UNSIGNED NOT NULL,
  nummer        VARCHAR(20)  NOT NULL DEFAULT '',
  titel         VARCHAR(200) NOT NULL,
  beschreibung  TEXT         NULL,
  art_id        INT UNSIGNED NULL,
  prioritaet_id INT UNSIGNED NULL,
  status_id     INT UNSIGNED NULL,
  werkstatt     VARCHAR(150) NOT NULL DEFAULT '',
  auftragsnummer VARCHAR(60) NOT NULL DEFAULT '',
  -- Nummer aus der THW-Verwaltung; sie vergibt die Nummern, wir übernehmen sie
  thw_nummer    VARCHAR(60) NOT NULL DEFAULT '',
  gemeldet_von  VARCHAR(150) NOT NULL DEFAULT '',
  gemeldet_am   DATE         NULL,
  faellig_am    DATE         NULL,
  erledigt_am   DATE         NULL,
  km_stand      INT UNSIGNED NULL,
  kosten_geschaetzt DECIMAL(12,2) NULL,
  kosten_netto  DECIMAL(12,2) NULL,
  ausfall       TINYINT(1)   NOT NULL DEFAULT 0,
  todo_id       INT UNSIGNED NULL,
  wish_id       INT UNSIGNED NULL,
  created_by    INT UNSIGNED NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_vo_fz (vehicle_id),
  KEY idx_vo_status (status_id),
  CONSTRAINT fk_vo_fz   FOREIGN KEY (vehicle_id)    REFERENCES vehicles(id)   ON DELETE CASCADE,
  CONSTRAINT fk_vo_art  FOREIGN KEY (art_id)        REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_vo_prio FOREIGN KEY (prioritaet_id) REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_vo_sta  FOREIGN KEY (status_id)     REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_vo_todo FOREIGN KEY (todo_id)       REFERENCES todos(id)      ON DELETE SET NULL,
  CONSTRAINT fk_vo_wish FOREIGN KEY (wish_id)       REFERENCES wishes(id)     ON DELETE SET NULL,
  CONSTRAINT fk_vo_cb   FOREIGN KEY (created_by)    REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Bilder und Dokumente zu Fahrzeugen und Aufträgen
-- Werkstatttermine: welche Instandsetzungsauftraege ein Termin betrifft
CREATE TABLE IF NOT EXISTS calendar_auftraege (
  entry_id  INT UNSIGNED NOT NULL,
  order_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (entry_id, order_id),
  KEY idx_ca_order (order_id),
  CONSTRAINT fk_ca_entry FOREIGN KEY (entry_id) REFERENCES calendar_entries(id) ON DELETE CASCADE,
  CONSTRAINT fk_ca_order FOREIGN KEY (order_id) REFERENCES vehicle_orders(id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tankkarten und Ladekarten: Anbieter und Status aus den Auswahllisten,
-- art kraftstoff / laden / beides; die PIN nur fuer die Leitung
CREATE TABLE IF NOT EXISTS tankkarten (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nummer        VARCHAR(60)  NOT NULL,
  anbieter_id   INT UNSIGNED NULL,
  art           VARCHAR(20)  NOT NULL DEFAULT 'kraftstoff',
  status_id     INT UNSIGNED NULL,
  kundennummer  VARCHAR(60)  NOT NULL DEFAULT '',
  gueltig_bis   DATE         NULL,
  hat_pin       TINYINT(1)   NOT NULL DEFAULT 0,
  pin           VARCHAR(20)  NOT NULL DEFAULT '',
  -- bei wem die Karte liegt (Mitglied) und wo (Freitext)
  person_id     INT UNSIGNED NULL,
  aufbewahrung  VARCHAR(150) NOT NULL DEFAULT '',
  ausgegeben_am DATE         NULL,
  notiz         TEXT         NULL,
  -- Verbleib: leer = im Bestand, sonst gesperrt / zurueckgegeben / abgelaufen, mit Datum und Grund
  verbleib      VARCHAR(20)  NOT NULL DEFAULT '',
  verbleib_am   DATE         NULL,
  sperrgrund    VARCHAR(255) NOT NULL DEFAULT '',
  is_active     TINYINT(1)   NOT NULL DEFAULT 1,
  created_by    INT UNSIGNED NULL,
  updated_by    INT UNSIGNED NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tk_anbieter (anbieter_id),
  KEY idx_tk_status (status_id),
  CONSTRAINT fk_tk_anbieter FOREIGN KEY (anbieter_id) REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_tk_status   FOREIGN KEY (status_id)   REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_tk_person   FOREIGN KEY (person_id)   REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Zuordnung Karte <-> Fahrzeug: eine Karte fuer mehrere Fahrzeuge, mehrere Karten fuer eines
CREATE TABLE IF NOT EXISTS tankkarte_fahrzeuge (
  tankkarte_id  INT UNSIGNED NOT NULL,
  vehicle_id    INT UNSIGNED NOT NULL,
  PRIMARY KEY (tankkarte_id, vehicle_id),
  KEY idx_tkf_fz (vehicle_id),
  CONSTRAINT fk_tkf_karte FOREIGN KEY (tankkarte_id) REFERENCES tankkarten(id) ON DELETE CASCADE,
  CONSTRAINT fk_tkf_fz    FOREIGN KEY (vehicle_id)   REFERENCES vehicles(id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tankungen: Quittung je Fahrzeug, daraus der Verbrauch je 100 km.
-- betrag darf fehlen (Tankkarte), voll = Volltankung, art kraftstoff, strom (kWh) oder adblue
CREATE TABLE IF NOT EXISTS vehicle_tankungen (
  id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  vehicle_id   INT UNSIGNED  NOT NULL,
  datum        DATE          NOT NULL,
  km_stand     INT UNSIGNED  NULL,
  liter        DECIMAL(8,2)  NOT NULL,
  betrag       DECIMAL(10,2) NULL,
  voll         TINYINT(1)    NOT NULL DEFAULT 1,
  art          VARCHAR(20)   NOT NULL DEFAULT 'kraftstoff',
  -- mit welcher Karte bezahlt wurde
  tankkarte_id INT UNSIGNED  NULL,
  tankstelle   VARCHAR(150)  NOT NULL DEFAULT '',
  beleg_nr     VARCHAR(80)   NOT NULL DEFAULT '',
  notiz        TEXT          NULL,
  user_id      INT UNSIGNED  NULL,
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tank_fz (vehicle_id, datum),
  KEY idx_tank_karte (tankkarte_id),
  CONSTRAINT fk_tank_fz    FOREIGN KEY (vehicle_id)   REFERENCES vehicles(id)   ON DELETE CASCADE,
  CONSTRAINT fk_tank_user  FOREIGN KEY (user_id)      REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_tank_karte FOREIGN KEY (tankkarte_id) REFERENCES tankkarten(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS vehicle_files (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  vehicle_id   INT UNSIGNED NOT NULL,
  order_id     INT UNSIGNED NULL,
  -- Beleg einer Tankung: haengt dort, nicht in der Galerie
  tank_id      INT UNSIGNED NULL,
  art          ENUM('bild','dokument') NOT NULL DEFAULT 'dokument',
  titel        VARCHAR(200) NOT NULL DEFAULT '',
  orig_name    VARCHAR(255) NOT NULL DEFAULT '',
  stored_name  VARCHAR(120) NOT NULL,
  thumb_name   VARCHAR(120) NULL,
  mime         VARCHAR(100) NOT NULL DEFAULT '',
  size_bytes   INT UNSIGNED NOT NULL DEFAULT 0,
  is_cover     TINYINT(1)   NOT NULL DEFAULT 0,
  uploaded_by  INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_vf_fz (vehicle_id, art),
  KEY idx_vf_auftrag (order_id),
  KEY idx_vf_tank (tank_id),
  CONSTRAINT fk_vf_fz      FOREIGN KEY (vehicle_id)  REFERENCES vehicles(id)       ON DELETE CASCADE,
  CONSTRAINT fk_vf_auftrag FOREIGN KEY (order_id)    REFERENCES vehicle_orders(id) ON DELETE CASCADE,
  CONSTRAINT fk_vf_tank    FOREIGN KEY (tank_id)     REFERENCES vehicle_tankungen(id) ON DELETE CASCADE,
  CONSTRAINT fk_vf_user    FOREIGN KEY (uploaded_by) REFERENCES users(id)          ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Merkliste: wer welches Fahrzeug oben angeheftet hat
CREATE TABLE IF NOT EXISTS vehicle_favorites (
  user_id    INT UNSIGNED NOT NULL,
  vehicle_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, vehicle_id),
  KEY idx_vfav_fz (vehicle_id),
  CONSTRAINT fk_vfav_user FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  CONSTRAINT fk_vfav_fz   FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Protokoll der Stein.app-Abrufe (das Rate Limit macht Nachvollziehbarkeit wichtig)
-- Fahrzeuge, die ein Termin braucht (nach vehicles, weil der Fremdschluessel dorthin zeigt)
CREATE TABLE IF NOT EXISTS calendar_vehicles (
  entry_id    INT UNSIGNED NOT NULL,
  vehicle_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (entry_id, vehicle_id),
  KEY idx_cv_vehicle (vehicle_id),
  CONSTRAINT fk_cv_entry   FOREIGN KEY (entry_id)   REFERENCES calendar_entries(id) ON DELETE CASCADE,
  CONSTRAINT fk_cv_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)         ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fahrzeuge je Veranstaltung
CREATE TABLE IF NOT EXISTS event_vehicles (
  event_id    INT UNSIGNED NOT NULL,
  vehicle_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (event_id, vehicle_id),
  KEY idx_ev_vehicle (vehicle_id),
  CONSTRAINT fk_ev_event   FOREIGN KEY (event_id)   REFERENCES events(id)   ON DELETE CASCADE,
  CONSTRAINT fk_ev_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fahrzeuge je Besprechung
CREATE TABLE IF NOT EXISTS meeting_vehicles (
  meeting_id  INT UNSIGNED NOT NULL,
  vehicle_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (meeting_id, vehicle_id),
  KEY idx_mv_vehicle (vehicle_id),
  CONSTRAINT fk_mv_meeting FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
  CONSTRAINT fk_mv_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stein_log (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  status      VARCHAR(20)  NOT NULL DEFAULT 'ok',
  assets      INT UNSIGNED NOT NULL DEFAULT 0,
  zuordnungen INT UNSIGNED NOT NULL DEFAULT 0,
  aenderungen INT UNSIGNED NOT NULL DEFAULT 0,
  dauer_ms    INT UNSIGNED NOT NULL DEFAULT 0,
  message     VARCHAR(500) NOT NULL DEFAULT '',
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_stein_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Audit
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS audit_log (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  user_id    INT UNSIGNED NULL,
  action     VARCHAR(60)  NOT NULL,
  entity     VARCHAR(40)  NOT NULL DEFAULT '',
  entity_id  INT UNSIGNED NULL,
  detail     VARCHAR(500) NOT NULL DEFAULT '',
  ip         VARCHAR(45)  NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Fehlgeschlagene Anmeldeversuche (Brute-Force-Bremse)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_attempts (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  username   VARCHAR(60) NOT NULL,
  ip         VARCHAR(45) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_user (username, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- KI-Auswertung der Dateien (Ollama): Warteschlange und Ergebnis je Datei; ohne Fremdschlüssel,
-- weil datei_id je nach typ auf vehicle_files, event_files, calendar_files oder standort_bilder zeigt
CREATE TABLE IF NOT EXISTS ki_auftraege (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  typ          VARCHAR(20)  NOT NULL,
  datei_id     INT UNSIGNED NOT NULL,
  status       ENUM('offen','laeuft','fertig','fehler') NOT NULL DEFAULT 'offen',
  versuche     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  fehler       VARCHAR(500) NOT NULL DEFAULT '',
  erstellt_am  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  gestartet_am DATETIME     NULL,
  erledigt_am  DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_ki_auftrag (typ, datei_id),
  KEY idx_ki_status (status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS datei_ki (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  typ             VARCHAR(20)  NOT NULL,
  datei_id        INT UNSIGNED NOT NULL,
  zusammenfassung TEXT         NOT NULL,
  tags            VARCHAR(500) NOT NULL DEFAULT '',
  modell          VARCHAR(100) NOT NULL DEFAULT '',
  quelle          VARCHAR(20)  NOT NULL DEFAULT 'text',
  erstellt_am     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  geaendert_am    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_datei_ki (typ, datei_id),
  KEY idx_datei_ki_tags (tags(191))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Entfernungen (!! TEST !!): Adressen zu Koordinaten (Nominatim) und Strecken (OSRM-Demoserver),
-- jeweils einmal angefragt und gemerkt
CREATE TABLE IF NOT EXISTS geo_adressen (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  adresse      VARCHAR(255) NOT NULL,
  text         VARCHAR(255) NOT NULL DEFAULT '',
  lat          DECIMAL(9,6) NULL,
  lng          DECIMAL(9,6) NULL,
  status       ENUM('offen','fertig','fehler') NOT NULL DEFAULT 'offen',
  versuche     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  fehler       VARCHAR(255) NOT NULL DEFAULT '',
  quelle       VARCHAR(40)  NOT NULL DEFAULT '',
  treffer      VARCHAR(255) NOT NULL DEFAULT '',
  erstellt_am  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  erledigt_am  DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_geo_adresse (adresse),
  KEY idx_geo_adr_status (status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS geo_routen (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  von_lat      DECIMAL(9,6) NOT NULL,
  von_lng      DECIMAL(9,6) NOT NULL,
  nach_lat     DECIMAL(9,6) NOT NULL,
  nach_lng     DECIMAL(9,6) NOT NULL,
  km           DECIMAL(8,1) NULL,
  minuten      INT UNSIGNED NULL,
  status       ENUM('offen','fertig','fehler') NOT NULL DEFAULT 'offen',
  versuche     TINYINT UNSIGNED NOT NULL DEFAULT 0,
  fehler       VARCHAR(255) NOT NULL DEFAULT '',
  quelle       VARCHAR(40)  NOT NULL DEFAULT '',
  erstellt_am  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  erledigt_am  DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_geo_route (von_lat, von_lng, nach_lat, nach_lng),
  KEY idx_geo_route_status (status, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- STAN: Dokumentenpaket in Versionen (ZIP je Version, Dateien ausgepackt)
CREATE TABLE IF NOT EXISTS stan_versionen (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nummer       INT UNSIGNED NOT NULL,
  bemerkung    VARCHAR(200) NOT NULL DEFAULT '',
  zip_name     VARCHAR(255) NOT NULL DEFAULT '',
  orig_name    VARCHAR(255) NOT NULL DEFAULT '',
  zip_bytes    BIGINT UNSIGNED NOT NULL DEFAULT 0,
  uploaded_by  INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_stan_nummer (nummer),
  CONSTRAINT fk_stan_ub FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stan_dateien (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  version_id   INT UNSIGNED NOT NULL,
  pfad         VARCHAR(500) NOT NULL,
  name         VARCHAR(255) NOT NULL,
  stored_name  VARCHAR(255) NOT NULL,
  mime         VARCHAR(120) NOT NULL DEFAULT '',
  size_bytes   BIGINT UNSIGNED NOT NULL DEFAULT 0,
  -- lesbarer Text der Datei für die Suche; NULL = noch nicht nachgetragen, '' = nichts lesbar
  text         MEDIUMTEXT   NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_stan_version (version_id),
  CONSTRAINT fk_stan_version FOREIGN KEY (version_id) REFERENCES stan_versionen(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Hochrechnung: je Jahr und Kategorie, wie hochgerechnet wird (Durchschnitt, fester Betrag, gar nicht)
-- Absaetze der STAN-Dateien mit Vektoren fuer die Bedeutungssuche (Embedding-Modell in Ollama)
CREATE TABLE IF NOT EXISTS stan_absaetze (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  datei_id    INT UNSIGNED NOT NULL,
  nr          INT UNSIGNED NOT NULL,
  text        TEXT         NOT NULL,
  -- Einheitsvektor als Folge von float32; NULL = noch nicht beim Modell gewesen
  vektor      MEDIUMBLOB   NULL,
  modell      VARCHAR(80)  NULL,
  erstellt_am DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_stanabs_datei (datei_id, nr),
  KEY idx_stanabs_offen (vektor(1)),
  CONSTRAINT fk_stanabs_datei FOREIGN KEY (datei_id) REFERENCES stan_dateien(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS budget_prognosen (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  jahr          SMALLINT      NOT NULL,
  -- 0 = Buchungen ohne Kategorie; kein Fremdschluessel, damit die Einstellung eine geloeschte Kategorie ueberlebt
  kategorie_id  INT UNSIGNED  NOT NULL DEFAULT 0,
  art           ENUM('auto','fest','aus') NOT NULL DEFAULT 'auto',
  betrag_monat  DECIMAL(12,2) NOT NULL DEFAULT 0,
  notiz         VARCHAR(200)  NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_prognose (jahr, kategorie_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Abstimmungen: Umfragen mit Seiten (JSON), ueber den Connector im Netz, zeitlich begrenzt
CREATE TABLE IF NOT EXISTS umfragen (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  titel         VARCHAR(200)  NOT NULL,
  beschreibung  TEXT          NULL,
  -- Code hinter der kurzen Adresse; teilt sich den Raum mit den Einladungscodes
  code          VARCHAR(16)   NOT NULL,
  connector_id  INT UNSIGNED  NULL,
  status        ENUM('entwurf','offen','geschlossen') NOT NULL DEFAULT 'entwurf',
  beginn        DATETIME      NULL,
  ende          DATETIME      NOT NULL,
  name_feld     TINYINT(1)    NOT NULL DEFAULT 0,
  dank          VARCHAR(500)  NOT NULL DEFAULT '',
  -- Seiten mit Fragen als JSON, siehe src/lib/umfragen.php
  seiten        MEDIUMTEXT    NULL,
  -- Bericht per E-Mail: Rhythmus, Empfaenger aus den Kontakten, KI-Zusammenfassung, Zeitpunkte
  bericht_rhythmus   ENUM('','taeglich','woechentlich','ende') NOT NULL DEFAULT '',
  bericht_ki         TINYINT(1)   NOT NULL DEFAULT 0,
  bericht_zuletzt    DATETIME     NULL,
  bericht_ende_am    DATETIME     NULL,
  created_by    INT UNSIGNED  NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_umfrage_code (code),
  KEY idx_umfrage_status (status, ende)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Entschluesselte Antworten; beim Connector sind sie nach dem Abholen geloescht
CREATE TABLE IF NOT EXISTS umfrage_antworten (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  umfrage_id    INT UNSIGNED  NOT NULL,
  ts            DATETIME      NOT NULL,
  name          VARCHAR(60)   NOT NULL DEFAULT '',
  -- Antworten je Frage als JSON {feld: wert}
  daten         MEDIUMTEXT    NOT NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_umfrage_antwort (umfrage_id, ts),
  CONSTRAINT fk_umfrage_antwort FOREIGN KEY (umfrage_id) REFERENCES umfragen(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Empfaenger der Berichte: Kontakte mit E-Mail-Adresse, beliebig viele je Abstimmung
CREATE TABLE IF NOT EXISTS umfrage_empfaenger (
  umfrage_id    INT UNSIGNED  NOT NULL,
  contact_id    INT UNSIGNED  NOT NULL,
  PRIMARY KEY (umfrage_id, contact_id),
  CONSTRAINT fk_umfrage_empf_umfrage FOREIGN KEY (umfrage_id) REFERENCES umfragen(id) ON DELETE CASCADE,
  CONSTRAINT fk_umfrage_empf_kontakt FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Getraenke: Lieferanten, Getraenkearten, Lager je Platz, Meldungen, Bestellungen
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS getraenke_lieferanten (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name          VARCHAR(100)  NOT NULL,
  email         VARCHAR(150)  NOT NULL DEFAULT '',
  telefon       VARCHAR(60)   NOT NULL DEFAULT '',
  kundennummer  VARCHAR(60)   NOT NULL DEFAULT '',
  strasse       VARCHAR(150)  NOT NULL DEFAULT '',
  plz           VARCHAR(15)   NOT NULL DEFAULT '',
  ort           VARCHAR(100)  NOT NULL DEFAULT '',
  notiz         TEXT          NULL,
  is_active     TINYINT(1)    NOT NULL DEFAULT 1,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS getraenke (
  id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name           VARCHAR(100)  NOT NULL,
  lieferant_id   INT UNSIGNED  NULL,
  gebinde        VARCHAR(60)   NOT NULL DEFAULT 'Kasten',
  -- Inhalt des Gebindes: Zahl der Flaschen und ihre Art (PET 0,5 l, Glas 0,7 l)
  flaschen       INT           NOT NULL DEFAULT 0,
  flasche        VARCHAR(60)   NOT NULL DEFAULT '',
  preis          DECIMAL(10,2) NOT NULL DEFAULT 0,
  -- Preis je Flasche auf der Strichliste
  strichpreis    DECIMAL(6,2)  NOT NULL DEFAULT 0,
  -- Mindestbestand ueber alle Plaetze zusammen; darunter steht das Getraenk im Bedarf
  mindestbestand INT           NOT NULL DEFAULT 0,
  sort_order     INT           NOT NULL DEFAULT 0,
  notiz          VARCHAR(200)  NOT NULL DEFAULT '',
  is_active      TINYINT(1)    NOT NULL DEFAULT 1,
  created_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_getraenk_lieferant (lieferant_id),
  CONSTRAINT fk_getraenk_lieferant FOREIGN KEY (lieferant_id) REFERENCES getraenke_lieferanten(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS getraenke_bestand (
  getraenk_id   INT UNSIGNED  NOT NULL,
  standort_id   INT UNSIGNED  NOT NULL,
  anzahl        INT           NOT NULL DEFAULT 0,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (getraenk_id, standort_id),
  CONSTRAINT fk_gbestand_getraenk FOREIGN KEY (getraenk_id) REFERENCES getraenke(id) ON DELETE CASCADE,
  CONSTRAINT fk_gbestand_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Absender: in wessen Namen bestellt wird (Ortsverband, Helferverein, Regionalstelle)
CREATE TABLE IF NOT EXISTS getraenke_absender (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name          VARCHAR(150)  NOT NULL,
  anschrift     VARCHAR(500)  NOT NULL DEFAULT '',
  email         VARCHAR(150)  NOT NULL DEFAULT '',
  telefon       VARCHAR(60)   NOT NULL DEFAULT '',
  notiz         VARCHAR(200)  NOT NULL DEFAULT '',
  sort_order    INT           NOT NULL DEFAULT 0,
  is_active     TINYINT(1)    NOT NULL DEFAULT 1,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS getraenke_bestellungen (
  id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  nummer          VARCHAR(30)   NOT NULL,
  lieferant_id    INT UNSIGNED  NULL,
  standort_id     INT UNSIGNED  NULL,
  absender_id     INT UNSIGNED  NULL,
  status          ENUM('entwurf','bestellt','geliefert','abgerechnet') NOT NULL DEFAULT 'entwurf',
  notiz           TEXT          NULL,
  mail_text       MEDIUMTEXT    NULL,
  mail_betreff    VARCHAR(200)  NOT NULL DEFAULT '',
  gesendet_am     DATETIME      NULL,
  gesendet_an     VARCHAR(150)  NOT NULL DEFAULT '',
  gesendet_von    INT UNSIGNED  NULL,
  geliefert_am    DATETIME      NULL,
  -- die Rechnung als Ausgabe im Budget
  expense_id      INT UNSIGNED  NULL,
  rechnungsbetrag DECIMAL(12,2) NULL,
  created_by      INT UNSIGNED  NULL,
  created_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_gbestellung_nummer (nummer),
  KEY idx_gbestellung_status (status),
  CONSTRAINT fk_gbestellung_lieferant FOREIGN KEY (lieferant_id) REFERENCES getraenke_lieferanten(id) ON DELETE SET NULL,
  CONSTRAINT fk_gbestellung_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE SET NULL,
  CONSTRAINT fk_gbestellung_absender FOREIGN KEY (absender_id) REFERENCES getraenke_absender(id) ON DELETE SET NULL,
  CONSTRAINT fk_gbestellung_expense FOREIGN KEY (expense_id) REFERENCES expenses(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS getraenke_positionen (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  bestellung_id INT UNSIGNED  NOT NULL,
  getraenk_id   INT UNSIGNED  NOT NULL,
  anzahl        INT           NOT NULL DEFAULT 0,
  geliefert     INT           NULL,
  preis         DECIMAL(10,2) NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_gpos_bestellung (bestellung_id),
  CONSTRAINT fk_gpos_bestellung FOREIGN KEY (bestellung_id) REFERENCES getraenke_bestellungen(id) ON DELETE CASCADE,
  CONSTRAINT fk_gpos_getraenk FOREIGN KEY (getraenk_id) REFERENCES getraenke(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS getraenke_bewegungen (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  getraenk_id   INT UNSIGNED  NOT NULL,
  standort_id   INT UNSIGNED  NOT NULL,
  art           ENUM('zugang','abgang','inventur') NOT NULL,
  anzahl        INT           NOT NULL DEFAULT 0,
  bestand_neu   INT           NOT NULL DEFAULT 0,
  bestellung_id INT UNSIGNED  NULL,
  melder        VARCHAR(60)   NOT NULL DEFAULT '',
  notiz         VARCHAR(200)  NOT NULL DEFAULT '',
  created_by    INT UNSIGNED  NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_gbewegung_platz (standort_id, id),
  CONSTRAINT fk_gbew_getraenk FOREIGN KEY (getraenk_id) REFERENCES getraenke(id) ON DELETE CASCADE,
  CONSTRAINT fk_gbew_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE CASCADE,
  CONSTRAINT fk_gbew_bestellung FOREIGN KEY (bestellung_id) REFERENCES getraenke_bestellungen(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS getraenke_meldungen (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  standort_id   INT UNSIGNED  NOT NULL,
  getraenk_id   INT UNSIGNED  NOT NULL,
  stand         ENUM('leer','knapp','ok') NOT NULL DEFAULT 'leer',
  anzahl        INT           NULL,
  melder        VARCHAR(60)   NOT NULL DEFAULT '',
  gemeldet_am   DATETIME      NOT NULL,
  erledigt_am   DATETIME      NULL,
  bestellung_id INT UNSIGNED  NULL,
  PRIMARY KEY (id),
  KEY idx_gmeldung_offen (erledigt_am, gemeldet_am),
  CONSTRAINT fk_gmeld_getraenk FOREIGN KEY (getraenk_id) REFERENCES getraenke(id) ON DELETE CASCADE,
  CONSTRAINT fk_gmeld_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE CASCADE,
  CONSTRAINT fk_gmeld_bestellung FOREIGN KEY (bestellung_id) REFERENCES getraenke_bestellungen(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Strichliste: Personen (auch andere Schreibweisen) und ihre Striche
CREATE TABLE IF NOT EXISTS getraenke_personen (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name          VARCHAR(60)   NOT NULL,
  -- vom Handy gemeldet und noch nicht bestaetigt
  neu           TINYINT(1)    NOT NULL DEFAULT 0,
  -- andere Schreibweise dieser Person
  ist_person_id INT UNSIGNED  NULL,
  -- wer das ist: ein Benutzer oder ein Kontakt; von dort kommt die E-Mail-Adresse
  user_id       INT UNSIGNED  NULL,
  contact_id    INT UNSIGNED  NULL,
  -- zuletzt per E-Mail um diesen Betrag gebeten, bis zu diesem Strich
  angefragt_am     DATETIME      NULL,
  angefragt_bis_id INT UNSIGNED  NULL,
  angefragt_betrag DECIMAL(8,2)  NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_gperson_name (name),
  UNIQUE KEY uq_gperson_user (user_id),
  UNIQUE KEY uq_gperson_kontakt (contact_id),
  CONSTRAINT fk_gperson_ist FOREIGN KEY (ist_person_id) REFERENCES getraenke_personen(id) ON DELETE CASCADE,
  CONSTRAINT fk_gperson_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
  CONSTRAINT fk_gperson_kontakt FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS getraenke_striche (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  -- vom Handy vergeben: dieselbe Meldung zaehlt nur einmal, und es kann sie zuruecknehmen
  uid           CHAR(32)      NOT NULL,
  person_id     INT UNSIGNED  NOT NULL,
  getraenk_id   INT UNSIGNED  NOT NULL,
  standort_id   INT UNSIGNED  NULL,
  anzahl        INT           NOT NULL DEFAULT 1,
  preis         DECIMAL(6,2)  NOT NULL DEFAULT 0,
  strich_am     DATETIME      NOT NULL,
  bezahlt_am    DATETIME      NULL,
  created_by    INT UNSIGNED  NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_strich_uid (uid),
  KEY idx_strich_offen (bezahlt_am, person_id),
  CONSTRAINT fk_strich_person FOREIGN KEY (person_id) REFERENCES getraenke_personen(id) ON DELETE CASCADE,
  CONSTRAINT fk_strich_getraenk FOREIGN KEY (getraenk_id) REFERENCES getraenke(id),
  CONSTRAINT fk_strich_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Empfaenger des Besprechungsprotokolls: einzelne Kontakte und ganze Verteiler
CREATE TABLE IF NOT EXISTS meeting_protokoll_empfaenger (
  meeting_id    INT UNSIGNED  NOT NULL,
  contact_id    INT UNSIGNED  NOT NULL,
  PRIMARY KEY (meeting_id, contact_id),
  CONSTRAINT fk_mprot_meeting FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
  CONSTRAINT fk_mprot_kontakt FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS meeting_protokoll_verteiler (
  meeting_id    INT UNSIGNED  NOT NULL,
  group_id      INT UNSIGNED  NOT NULL,
  PRIMARY KEY (meeting_id, group_id),
  CONSTRAINT fk_mprotv_meeting FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
  CONSTRAINT fk_mprotv_gruppe FOREIGN KEY (group_id) REFERENCES contact_groups(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Newsletter: hochgeladene PDFs an Adresslisten, Versandliste, Sperrliste (nur Pruefsummen)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS newsletter (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  titel         VARCHAR(200)  NOT NULL,
  betreff       VARCHAR(200)  NOT NULL DEFAULT '',
  text          TEXT          NULL,
  orig_name     VARCHAR(255)  NOT NULL DEFAULT '',
  stored_name   VARCHAR(120)  NOT NULL DEFAULT '',
  mime          VARCHAR(100)  NOT NULL DEFAULT '',
  size_bytes    INT UNSIGNED  NOT NULL DEFAULT 0,
  status        ENUM('entwurf','geplant','laeuft','gesendet') NOT NULL DEFAULT 'entwurf',
  senden_am     DATETIME      NULL,
  gestartet_am  DATETIME      NULL,
  gesendet_am   DATETIME      NULL,
  connector_id  INT UNSIGNED  NULL,
  -- frei eingetragene Adressen, eine je Zeile
  adressen      TEXT          NULL,
  created_by    INT UNSIGNED  NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_newsletter_status (status, senden_am)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS newsletter_kontakte (
  newsletter_id INT UNSIGNED  NOT NULL,
  contact_id    INT UNSIGNED  NOT NULL,
  PRIMARY KEY (newsletter_id, contact_id),
  CONSTRAINT fk_nlk_newsletter FOREIGN KEY (newsletter_id) REFERENCES newsletter(id) ON DELETE CASCADE,
  CONSTRAINT fk_nlk_kontakt FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS newsletter_verteiler (
  newsletter_id INT UNSIGNED  NOT NULL,
  group_id      INT UNSIGNED  NOT NULL,
  PRIMARY KEY (newsletter_id, group_id),
  CONSTRAINT fk_nlv_newsletter FOREIGN KEY (newsletter_id) REFERENCES newsletter(id) ON DELETE CASCADE,
  CONSTRAINT fk_nlv_gruppe FOREIGN KEY (group_id) REFERENCES contact_groups(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Versandliste: beim Einplanen festgehalten, je Zeile eine Mail
CREATE TABLE IF NOT EXISTS newsletter_versand (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  newsletter_id INT UNSIGNED  NOT NULL,
  email         VARCHAR(150)  NOT NULL,
  name          VARCHAR(150)  NOT NULL DEFAULT '',
  -- Kennung der Adresse (HMAC) fuer den Abmeldelink
  token         CHAR(64)      NOT NULL,
  gesendet_am   DATETIME      NULL,
  fehler        VARCHAR(300)  NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY idx_nlversand_offen (newsletter_id, gesendet_am),
  CONSTRAINT fk_nlversand_newsletter FOREIGN KEY (newsletter_id) REFERENCES newsletter(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sperrliste: nur die Kennung (HMAC) der Adresse, nie die Adresse selbst
CREATE TABLE IF NOT EXISTS newsletter_sperre (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  token         CHAR(64)      NOT NULL,
  grund         VARCHAR(200)  NOT NULL DEFAULT '',
  gesperrt_am   DATETIME      NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_nlsperre_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Unterkunft: Maengel und Aufgaben am Gebaeude, auch aus einem Divera-Formular
CREATE TABLE IF NOT EXISTS unterkunft_punkte (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titel           VARCHAR(200) NOT NULL,
  beschreibung    TEXT         NULL,
  art             VARCHAR(20)  NOT NULL DEFAULT 'mangel',
  -- Platz aus den Stell- und Lagerplaetzen; ort_text fuer das, was dort nicht steht
  standort_id     INT UNSIGNED NULL,
  ort_text        VARCHAR(200) NOT NULL DEFAULT '',
  prioritaet_id   INT UNSIGNED NULL,
  status_id       INT UNSIGNED NULL,
  melder_user_id  INT UNSIGNED NULL,
  melder_name     VARCHAR(150) NOT NULL DEFAULT '',
  zustaendig_id   INT UNSIGNED NULL,
  firma           VARCHAR(150) NOT NULL DEFAULT '',
  faellig_am      DATE         NULL,
  erledigt_am     DATETIME     NULL,
  divera_form_id  VARCHAR(60)  NOT NULL DEFAULT '',
  divera_entry_id VARCHAR(60)  NOT NULL DEFAULT '',
  divera_status   TINYINT      NULL,
  created_by      INT UNSIGNED NULL,
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_up_status (status_id),
  KEY idx_up_standort (standort_id),
  KEY idx_up_divera (divera_form_id, divera_entry_id),
  CONSTRAINT fk_up_status   FOREIGN KEY (status_id)      REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_up_prio     FOREIGN KEY (prioritaet_id)  REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_up_standort FOREIGN KEY (standort_id)    REFERENCES standorte(id)  ON DELETE SET NULL,
  CONSTRAINT fk_up_melder   FOREIGN KEY (melder_user_id) REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_up_zust     FOREIGN KEY (zustaendig_id)  REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_up_cb       FOREIGN KEY (created_by)     REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Verlauf je Punkt: jeder Statuswechsel und jede Notiz
CREATE TABLE IF NOT EXISTS unterkunft_log (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  punkt_id   INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NULL,
  autor      VARCHAR(150) NOT NULL DEFAULT '',
  quelle     VARCHAR(20)  NOT NULL DEFAULT 'mensch',
  text       TEXT         NULL,
  status_alt INT UNSIGNED NULL,
  status_neu INT UNSIGNED NULL,
  created_at DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ul_punkt (punkt_id, created_at),
  CONSTRAINT fk_ul_punkt FOREIGN KEY (punkt_id) REFERENCES unterkunft_punkte(id) ON DELETE CASCADE,
  CONSTRAINT fk_ul_user  FOREIGN KEY (user_id)  REFERENCES users(id)             ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Termine, Veranstaltungen und Besprechungen, die als Termin in Divera 24/7 stehen
CREATE TABLE IF NOT EXISTS divera_termine (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  typ         VARCHAR(20)  NOT NULL,
  ref_id      INT UNSIGNED NOT NULL,
  divera_id   INT UNSIGNED NULL,
  foreign_id  VARCHAR(60)  NOT NULL,
  -- Empfaenger, Gruppen, Push, Rueckmeldung, Text als JSON
  optionen    TEXT         NULL,
  beginn      DATETIME     NULL,
  -- offen, gesendet, fehler, archiviert
  status      VARCHAR(20)  NOT NULL DEFAULT 'offen',
  versuche    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  fehler      VARCHAR(300) NOT NULL DEFAULT '',
  gesendet_am DATETIME     NULL,
  geprueft_am DATETIME     NULL,
  -- Zaehler aus Divera als JSON: empfaenger, gelesen, antworten
  stand       TEXT         NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_divera_termin (typ, ref_id),
  KEY idx_divera_termin_status (status, beginn)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Dateiablage: eigene Kategorien als Baum und die Dokumente darin. Die Ablagen der
-- anderen Module (Fahrzeuge, Veranstaltungen ...) stehen nicht hier – sie werden
-- beim Anzeigen als gesperrte Kategorien dazugerechnet (ablage.php)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ablage_kategorien (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  parent_id    INT UNSIGNED NULL,
  name         VARCHAR(150) NOT NULL,
  beschreibung VARCHAR(500) NOT NULL DEFAULT '',
  -- nur fuer die Leitung sichtbar; gilt auch fuer alles darunter
  nur_leitung  TINYINT(1)   NOT NULL DEFAULT 0,
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ak_parent (parent_id, name),
  CONSTRAINT fk_ak_parent FOREIGN KEY (parent_id)  REFERENCES ablage_kategorien(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ak_cb     FOREIGN KEY (created_by) REFERENCES users(id)             ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ablage_dateien (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  kategorie_id INT UNSIGNED NOT NULL,
  art          VARCHAR(20)  NOT NULL DEFAULT 'dokument',
  titel        VARCHAR(200) NOT NULL DEFAULT '',
  orig_name    VARCHAR(255) NOT NULL DEFAULT '',
  stored_name  VARCHAR(120) NOT NULL,
  thumb_name   VARCHAR(120) NULL,
  mime         VARCHAR(120) NOT NULL DEFAULT '',
  size_bytes   INT UNSIGNED NOT NULL DEFAULT 0,
  uploaded_by  INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ad_kategorie (kategorie_id, created_at),
  CONSTRAINT fk_ad_kategorie FOREIGN KEY (kategorie_id) REFERENCES ablage_kategorien(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ad_user      FOREIGN KEY (uploaded_by)  REFERENCES users(id)             ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Belege zu Ausgaben und Einnahmen: Rechnung, Quittung, Bescheid
CREATE TABLE IF NOT EXISTS expense_files (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  expense_id   INT UNSIGNED NOT NULL,
  art          VARCHAR(20)  NOT NULL DEFAULT 'dokument',
  titel        VARCHAR(200) NOT NULL DEFAULT '',
  orig_name    VARCHAR(255) NOT NULL DEFAULT '',
  stored_name  VARCHAR(120) NOT NULL,
  thumb_name   VARCHAR(120) NULL,
  mime         VARCHAR(120) NOT NULL DEFAULT '',
  size_bytes   INT UNSIGNED NOT NULL DEFAULT 0,
  uploaded_by  INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_xf_buchung (expense_id),
  CONSTRAINT fk_xf_buchung FOREIGN KEY (expense_id)  REFERENCES expenses(id) ON DELETE CASCADE,
  CONSTRAINT fk_xf_user    FOREIGN KEY (uploaded_by) REFERENCES users(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Karten: Kartenausschnitte (Mittelpunkt, Zoom), die Bibliothek der hochgeladenen
-- Symbole (SVG und Bilder), Abschnitte und die auf einer Karte gesetzten Symbole (Einheiten)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS karten (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(150) NOT NULL,
  beschreibung VARCHAR(500) NOT NULL DEFAULT '',
  lat          DECIMAL(9,6) NOT NULL,
  lng          DECIMAL(9,6) NOT NULL,
  zoom         TINYINT UNSIGNED NOT NULL DEFAULT 14,
  fahrzeuge    TINYINT(1)   NOT NULL DEFAULT 0,
  -- die Karte gehoert zu einem Einsatz; der Fremdschluessel kommt in der Wanderung,
  -- weil einsaetze erst weiter unten angelegt wird
  einsatz_id   INT UNSIGNED NULL,
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_karte_einsatz (einsatz_id),
  CONSTRAINT fk_karte_cb FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS karten_symbole (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(150) NOT NULL,
  gruppe       VARCHAR(100) NOT NULL DEFAULT '',
  orig_name    VARCHAR(255) NOT NULL DEFAULT '',
  stored_name  VARCHAR(120) NOT NULL,
  mime         VARCHAR(120) NOT NULL DEFAULT '',
  size_bytes   INT UNSIGNED NOT NULL DEFAULT 0,
  -- woher das Symbol stammt (etwa "github:eigner/name@stand") und unter welcher Lizenz; leer = selbst hochgeladen
  quelle       VARCHAR(200) NOT NULL DEFAULT '',
  lizenz       VARCHAR(80)  NOT NULL DEFAULT '',
  uploaded_by  INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ksym_gruppe (gruppe, name),
  KEY idx_ksym_quelle (quelle),
  CONSTRAINT fk_ksym_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Abschnitte einer Karte (Einsatzabschnitte, Unterabschnitte): fassen Einheiten zusammen,
-- je Abschnitt steht neben der Karte die Teilstaerke
CREATE TABLE IF NOT EXISTS karten_abschnitte (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  karte_id     INT UNSIGNED NOT NULL,
  name         VARCHAR(100) NOT NULL,
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_kabs_karte (karte_id),
  CONSTRAINT fk_kabs_karte FOREIGN KEY (karte_id)   REFERENCES karten(id) ON DELETE CASCADE,
  CONSTRAINT fk_kabs_cb    FOREIGN KEY (created_by) REFERENCES users(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ein gesetztes Symbol ist eine Einheit: mit Staerke (Fuehrer / Unterfuehrer / Helfer),
-- wahlweise in einem Abschnitt; ohne lat/lng steht sie nur in der Liste neben der Karte
CREATE TABLE IF NOT EXISTS karten_marker (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  karte_id     INT UNSIGNED NOT NULL,
  symbol_id    INT UNSIGNED NOT NULL,
  abschnitt_id INT UNSIGNED NULL,
  lat          DECIMAL(9,6) NULL,
  lng          DECIMAL(9,6) NULL,
  groesse      SMALLINT UNSIGNED NOT NULL DEFAULT 40,
  drehung      SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  beschriftung VARCHAR(150) NOT NULL DEFAULT '',
  staerke_f    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  staerke_u    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  staerke_h    SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_kmark_karte (karte_id),
  KEY idx_kmark_symbol (symbol_id),
  KEY idx_kmark_abschnitt (abschnitt_id),
  CONSTRAINT fk_kmark_karte     FOREIGN KEY (karte_id)     REFERENCES karten(id)            ON DELETE CASCADE,
  CONSTRAINT fk_kmark_symbol    FOREIGN KEY (symbol_id)    REFERENCES karten_symbole(id)    ON DELETE RESTRICT,
  CONSTRAINT fk_kmark_abschnitt FOREIGN KEY (abschnitt_id) REFERENCES karten_abschnitte(id) ON DELETE SET NULL,
  CONSTRAINT fk_kmark_cb        FOREIGN KEY (created_by)   REFERENCES users(id)             ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Einsaetze: ein Einsatz geht ueber einen oder mehrere Tage. Jeder Tag (oder jede
-- Schicht) hat Datum, Zeit, Staerke (Fuehrer / Unterfuehrer / Helfer) und Taetigkeit.
-- beginn und ende am Einsatz sind daraus abgeleitet (fuer Liste und Kalender).
-- event_id: die Veranstaltung, aus der der Einsatz entstanden ist (umgewandelt).
-- Ausgaben und Einnahmen haengen ueber expenses.einsatz_id am Einsatz.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS einsaetze (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nummer        VARCHAR(40)  NOT NULL DEFAULT '',
  titel         VARCHAR(200) NOT NULL,
  art_id        INT UNSIGNED NULL,
  status        ENUM('laufend','beendet','abgerechnet','abgeschlossen') NOT NULL DEFAULT 'laufend',
  anforderer    VARCHAR(200) NOT NULL DEFAULT '',
  ort           VARCHAR(200) NOT NULL DEFAULT '',
  beginn        DATETIME     NOT NULL,
  ende          DATETIME     NULL,
  jahr          SMALLINT     NOT NULL,
  fachgruppe_id INT UNSIGNED NULL,
  event_id      INT UNSIGNED NULL,
  beschreibung  TEXT         NULL,
  notiz         TEXT         NULL,
  created_by    INT UNSIGNED NULL,
  updated_by    INT UNSIGNED NULL,
  created_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_einsatz_beginn (beginn),
  KEY idx_einsatz_jahr (jahr, status),
  KEY idx_einsatz_nummer (nummer),
  KEY idx_einsatz_event (event_id),
  CONSTRAINT fk_einsatz_art FOREIGN KEY (art_id)        REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_einsatz_fg  FOREIGN KEY (fachgruppe_id) REFERENCES list_items(id) ON DELETE SET NULL,
  CONSTRAINT fk_einsatz_event FOREIGN KEY (event_id)    REFERENCES events(id)     ON DELETE SET NULL,
  CONSTRAINT fk_einsatz_cb  FOREIGN KEY (created_by)    REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_einsatz_ub  FOREIGN KEY (updated_by)    REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Eine Zeile ist die Einsatzzeit einer Einheit an einem Tag: mehrere Zeilen je Tag sind
-- mehrere Fachgruppen (oder Schichten) mit eigenen Uhrzeiten, je Zeile die Fahrzeuge dazu.
-- bis kleiner oder gleich von heisst: die Schicht endet am Folgetag
CREATE TABLE IF NOT EXISTS einsatz_tage (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  einsatz_id  INT UNSIGNED NOT NULL,
  datum       DATE         NOT NULL,
  von         TIME         NULL,
  bis         TIME         NULL,
  fachgruppe_id INT UNSIGNED NULL,
  staerke_f   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  staerke_u   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  staerke_h   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  taetigkeit  VARCHAR(500) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY idx_etag_einsatz (einsatz_id, datum),
  KEY idx_etag_fg (fachgruppe_id),
  CONSTRAINT fk_etag_einsatz FOREIGN KEY (einsatz_id)    REFERENCES einsaetze(id)  ON DELETE CASCADE,
  CONSTRAINT fk_etag_fg      FOREIGN KEY (fachgruppe_id) REFERENCES list_items(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS einsatz_vehicles (
  einsatz_id  INT UNSIGNED NOT NULL,
  vehicle_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (einsatz_id, vehicle_id),
  KEY idx_efz_vehicle (vehicle_id),
  CONSTRAINT fk_efz_einsatz FOREIGN KEY (einsatz_id) REFERENCES einsaetze(id) ON DELETE CASCADE,
  CONSTRAINT fk_efz_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fahrzeuge je Zeile (Tag, Schicht, Fachgruppe) mit den gefahrenen Kilometern und den
-- Betriebsstunden (Aggregat, Pumpe, Radlader – mit oder ohne Kilometer);
-- einsatz_vehicles ist die Summe daraus
CREATE TABLE IF NOT EXISTS einsatz_tag_vehicles (
  tag_id      INT UNSIGNED NOT NULL,
  vehicle_id  INT UNSIGNED NOT NULL,
  km          DECIMAL(7,1) NULL,
  betriebsstunden DECIMAL(6,1) NULL,
  PRIMARY KEY (tag_id, vehicle_id),
  KEY idx_etfz_vehicle (vehicle_id),
  CONSTRAINT fk_etfz_tag     FOREIGN KEY (tag_id)     REFERENCES einsatz_tage(id) ON DELETE CASCADE,
  CONSTRAINT fk_etfz_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Dokumente eines Einsatzes. herkunft: upload (hochgeladen), auftrag (Einsatzauftrag Fb Fue 3,
-- im Browser als PDF erzeugt; daten haelt die Felder des Vordrucks als JSON zum Weiterschreiben),
-- karte (Lagekarte als PDF aus dem Kartenmodul, karte_id nennt die Karte)
CREATE TABLE IF NOT EXISTS einsatz_files (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  einsatz_id   INT UNSIGNED NOT NULL,
  art          VARCHAR(20)  NOT NULL DEFAULT 'dokument',
  herkunft     VARCHAR(20)  NOT NULL DEFAULT 'upload',
  titel        VARCHAR(200) NOT NULL DEFAULT '',
  orig_name    VARCHAR(255) NOT NULL DEFAULT '',
  stored_name  VARCHAR(120) NOT NULL,
  thumb_name   VARCHAR(120) NULL,
  mime         VARCHAR(120) NOT NULL DEFAULT '',
  size_bytes   INT UNSIGNED NOT NULL DEFAULT 0,
  daten        MEDIUMTEXT   NULL,
  karte_id     INT UNSIGNED NULL,
  uploaded_by  INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ezf_einsatz (einsatz_id, herkunft),
  KEY idx_ezf_karte (karte_id),
  CONSTRAINT fk_ezf_einsatz FOREIGN KEY (einsatz_id)  REFERENCES einsaetze(id) ON DELETE CASCADE,
  CONSTRAINT fk_ezf_karte   FOREIGN KEY (karte_id)    REFERENCES karten(id)    ON DELETE SET NULL,
  CONSTRAINT fk_ezf_user    FOREIGN KEY (uploaded_by) REFERENCES users(id)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Fremde Kraefte im Einsatz: Einheiten anderer Organisationen, je Tag eine Zeile mit Zeit und
-- Staerke. symbol_id ist das taktische Zeichen, mit dem die Einheit auf einer Karte des Einsatzes steht.
CREATE TABLE IF NOT EXISTS einsatz_fremde (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  einsatz_id  INT UNSIGNED NOT NULL,
  datum       DATE         NOT NULL,
  von         TIME         NULL,
  bis         TIME         NULL,
  einheit     VARCHAR(150) NOT NULL DEFAULT '',
  symbol_id   INT UNSIGNED NULL,
  staerke_f   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  staerke_u   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  staerke_h   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  KEY idx_efremd_einsatz (einsatz_id, datum),
  KEY idx_efremd_symbol (symbol_id),
  CONSTRAINT fk_efremd_einsatz FOREIGN KEY (einsatz_id) REFERENCES einsaetze(id)      ON DELETE CASCADE,
  CONSTRAINT fk_efremd_symbol  FOREIGN KEY (symbol_id)  REFERENCES karten_symbole(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Vorlagen fuer den Einsatzauftrag (Fb Fue 3): die Felder des Vordrucks als JSON, unter einem Namen.
-- einsatz_id oder event_id gesetzt: nur an diesem Einsatz bzw. dieser Veranstaltung; beide leer: ueberall.
CREATE TABLE IF NOT EXISTS einsatz_auftrag_vorlagen (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  einsatz_id  INT UNSIGNED NULL,
  event_id    INT UNSIGNED NULL,
  name        VARCHAR(150) NOT NULL,
  daten       MEDIUMTEXT   NOT NULL,
  created_by  INT UNSIGNED NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_eav_einsatz (einsatz_id),
  KEY idx_eav_event (event_id),
  CONSTRAINT fk_eav_einsatz FOREIGN KEY (einsatz_id) REFERENCES einsaetze(id) ON DELETE CASCADE,
  CONSTRAINT fk_eav_event   FOREIGN KEY (event_id)   REFERENCES events(id)    ON DELETE CASCADE,
  CONSTRAINT fk_eav_user    FOREIGN KEY (created_by) REFERENCES users(id)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Technisches Material: Geraete (Pumpen, Aggregate) und Material in Mengen (Sandsaecke, EGS).
-- Jede Art hat ihre eigenen Eigenschaften: felder nennt sie, eine Zeile je Eigenschaft im Format
-- schluessel|Beschriftung|typ (text, textarea, number, bool, date) - wie die Zusatzfelder der Fahrzeuge.
CREATE TABLE IF NOT EXISTS material_arten (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  felder      TEXT         NULL,
  sort_order  INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_matart_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Ein Stueck oder ein Posten. menge und einheit fuer Material in Mengen (500 Stueck, 40 m);
-- extra haelt die Eigenschaften seiner Art als JSON.
CREATE TABLE IF NOT EXISTS material (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  art_id        INT UNSIGNED  NULL,
  bezeichnung   VARCHAR(150)  NOT NULL,
  kennung       VARCHAR(60)   NOT NULL DEFAULT '',
  hersteller    VARCHAR(80)   NOT NULL DEFAULT '',
  modell        VARCHAR(80)   NOT NULL DEFAULT '',
  menge         DECIMAL(10,1) NULL,
  einheit       VARCHAR(20)   NOT NULL DEFAULT '',
  fachgruppe_id INT UNSIGNED  NULL,
  standort_id   INT UNSIGNED  NULL,
  -- verlastet auf diesem Fahrzeug; der Lagerort bleibt der Platz in der Unterkunft
  vehicle_id    INT UNSIGNED  NULL,
  -- Eintrag der Stein.APP, zu dem dieses Material gehoert; der Abgleich haelt Namen und Status aktuell
  stein_asset_id VARCHAR(60)  NULL,
  stein_name    VARCHAR(150)  NOT NULL DEFAULT '',
  stein_status  VARCHAR(60)   NOT NULL DEFAULT '',
  -- soll spaeter im Ausstattungskatalog fuer die Fachberater stehen
  katalog       TINYINT(1)    NOT NULL DEFAULT 0,
  notiz         TEXT          NULL,
  extra         TEXT          NULL,
  is_active     TINYINT(1)    NOT NULL DEFAULT 1,
  created_by    INT UNSIGNED  NULL,
  updated_by    INT UNSIGNED  NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_material_stein (stein_asset_id),
  KEY idx_material_art (art_id, bezeichnung),
  KEY idx_material_fg (fachgruppe_id),
  KEY idx_material_standort (standort_id),
  KEY idx_material_vehicle (vehicle_id),
  CONSTRAINT fk_material_vehicle  FOREIGN KEY (vehicle_id)    REFERENCES vehicles(id)       ON DELETE SET NULL,
  CONSTRAINT fk_material_art      FOREIGN KEY (art_id)        REFERENCES material_arten(id) ON DELETE SET NULL,
  CONSTRAINT fk_material_fg       FOREIGN KEY (fachgruppe_id) REFERENCES list_items(id)     ON DELETE SET NULL,
  CONSTRAINT fk_material_standort FOREIGN KEY (standort_id)   REFERENCES standorte(id)      ON DELETE SET NULL,
  CONSTRAINT fk_material_cb       FOREIGN KEY (created_by)    REFERENCES users(id)          ON DELETE SET NULL,
  CONSTRAINT fk_material_ub       FOREIGN KEY (updated_by)    REFERENCES users(id)          ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Protokoll einer Karte: wann welche Einheit oder welches Fahrzeug gesetzt, versetzt oder
-- herausgenommen wurde – von wo nach wo, von wem. Daraus rechnet die Anwendung, wie lange
-- jedes im Einsatz war. marker_id ist bewusst kein Fremdschluessel: die Zeilen bleiben,
-- wenn die Einheit von der Karte verschwindet; name haelt fest, wie sie hiess.
CREATE TABLE IF NOT EXISTS karten_protokoll (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  karte_id     INT UNSIGNED NOT NULL,
  art          VARCHAR(12)  NOT NULL DEFAULT 'einheit',
  marker_id    INT UNSIGNED NULL,
  vehicle_id   INT UNSIGNED NULL,
  name         VARCHAR(200) NOT NULL DEFAULT '',
  aktion       VARCHAR(12)  NOT NULL DEFAULT 'gesetzt',
  von_lat      DECIMAL(9,6) NULL,
  von_lng      DECIMAL(9,6) NULL,
  lat          DECIMAL(9,6) NULL,
  lng          DECIMAL(9,6) NULL,
  meter        INT UNSIGNED NULL,
  abschnitt    VARCHAR(100) NOT NULL DEFAULT '',
  staerke      VARCHAR(24)  NOT NULL DEFAULT '',
  user_id      INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_kprot_karte (karte_id, created_at),
  KEY idx_kprot_vehicle (vehicle_id),
  CONSTRAINT fk_kprot_karte   FOREIGN KEY (karte_id)   REFERENCES karten(id)   ON DELETE CASCADE,
  CONSTRAINT fk_kprot_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL,
  CONSTRAINT fk_kprot_user    FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Einweisungen in Fahrzeuge, wie sie ueber das Formular am QR-Code gemeldet wurden. fahrzeuge haelt
-- als JSON fest, was zum Zeitpunkt der Meldung galt (Bezeichnung, Hersteller, Typ) - der Vordruck
-- soll auch dann noch stimmen, wenn das Fahrzeug spaeter umbenannt oder geloescht wird.
CREATE TABLE IF NOT EXISTS einweisungen (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  helfer      VARCHAR(120) NOT NULL,
  einweiser   VARCHAR(120) NOT NULL DEFAULT '',
  fahrzeuge   TEXT         NOT NULL,
  gemeldet_am DATETIME     NOT NULL,
  -- wann der Vordruck auf dem Drucker ausgegeben wurde, und warum es zuletzt nicht ging
  gedruckt_am DATETIME     NULL,
  druck_fehler VARCHAR(255) NOT NULL DEFAULT '',
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_einweisung_zeit (gemeldet_am)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Funkmessungen: Feldstaerke (dBm) und Funkzelle des TETRA-Netzes mit dem Standort des Handys, gemeldet
-- ueber den QR-Code eines Connectors. dbm NULL heisst: kein Empfang. genauigkeit ist die des Standorts
-- in Metern. uid ist die Pruefsumme des verschluesselten Pakets - dieselbe Messung kommt nie doppelt an.
CREATE TABLE IF NOT EXISTS funkmessungen (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  uid         CHAR(32)     NOT NULL,
  gemessen_am DATETIME     NOT NULL,
  lat         DECIMAL(9,6) NOT NULL,
  lng         DECIMAL(9,6) NOT NULL,
  genauigkeit SMALLINT UNSIGNED NULL,
  dbm         SMALLINT     NULL,
  zelle       VARCHAR(20)  NOT NULL DEFAULT '',
  geraet      ENUM('hrt','mrt') NOT NULL DEFAULT 'hrt',
  melder      VARCHAR(60)  NOT NULL DEFAULT '',
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_funkmessung_uid (uid),
  KEY idx_funkmessung_zeit (gemessen_am)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS=1;
