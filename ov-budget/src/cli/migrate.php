<?php
/**
 * Wanderungen (Migrationen) für bestehende Installationen.
 *
 * Wird von setup.php zwischen schema.sql und seed.sql aufgerufen. Jede
 * Wanderung läuft genau einmal; erledigte werden in schema_migrations
 * vermerkt. Alles hier muss auch auf einer frisch angelegten, leeren
 * Datenbank fehlerfrei durchlaufen.
 */
declare(strict_types=1);

function ovb_table_exists(PDO $pdo, string $table): bool
{
    static $cache = [];
    if (isset($cache[$table])) {
        return $cache[$table];
    }
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = ?'
    );
    $st->execute([$table]);
    return $cache[$table] = ((int)$st->fetchColumn() > 0);
}

function ovb_index_exists(PDO $pdo, string $table, string $index): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.statistics
         WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?'
    );
    $st->execute([$table, $index]);
    return (int)$st->fetchColumn() > 0;
}

function ovb_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $st->execute([$table, $column]);
    return (int)$st->fetchColumn() > 0;
}

/** Spalten, die auf list_items zeigen: [Tabelle, Spalte, zusätzliche Bedingung] */
function ovb_list_item_refs(): array
{
    return [
        ['users',         'fachgruppe_id',         ''],
        ['user_functions', 'function_id',          ''],
        ['bestell_rechte', 'funktion_id',          ''],
        ['wishes',        'fachgruppe_id',         ''],
        ['wishes',        'kategorie_id',          ''],
        ['wishes',        'dringlichkeit_id',      ''],
        ['wishes',        'status_id',             ''],
        ['wishes',        'einheit_id',            ''],
        ['todos',         'status_id',             ''],
        ['todos',         'prioritaet_id',         ''],
        ['todos',         'target_id',             "target_type IN ('fachgruppe','funktion')"],
        ['budgets',       'kategorie_id',          ''],
        ['budgets',       'fachgruppe_id',         ''],
        ['divera_forms',  'default_status_id',     ''],
        ['divera_forms',  'default_fachgruppe_id', ''],
        ['expenses',      'kategorie_id',          ''],
        ['expenses',      'fachgruppe_id',         ''],
        ['contacts',      'kategorie_id',          ''],
        ['contact_group_members', 'status_id',     ''],
        ['meetings',      'typ_id',                ''],
        ['meeting_attendees', 'status_id',         ''],
        ['vehicles',      'typ_id',                ''],
        ['vehicles',      'fachgruppe_id',         ''],
        ['vehicles',      'status_id',             ''],
        ['vehicle_orders', 'art_id',               ''],
        ['vehicle_orders', 'prioritaet_id',        ''],
        ['vehicle_orders', 'status_id',            ''],
        ['meeting_series', 'typ_id',               ''],
        ['talking_points', 'fachgruppe_id',        ''],
        ['talking_points', 'prioritaet_id',        ''],
        ['talking_points', 'status_id',            ''],
        ['events',         'typ_id',              ''],
        ['sims',           'typ_id',              ''],
        ['radios',         'typ_id',              ''],
        ['radios',         'status_id',           ''],
        ['sims',           'status_id',           ''],
        ['sims',           'ziel_id',             "ziel_typ = 'fachgruppe'"],
        ['events',         'fachgruppe_id',       ''],
        ['einsaetze',      'art_id',              ''],
        ['einsaetze',      'fachgruppe_id',       ''],
        ['einsatz_tage',   'fachgruppe_id',       ''],
    ];
}

/** Wie oft wird ein Listeneintrag verwendet? */
function ovb_count_usage(PDO $pdo, int $id): int
{
    $sum = 0;
    foreach (ovb_list_item_refs() as [$table, $column, $extra]) {
        if (!ovb_table_exists($pdo, $table)) {
            continue;
        }
        $sql = sprintf('SELECT COUNT(*) FROM `%s` WHERE `%s` = ?', $table, $column);
        if ($extra !== '') {
            $sql .= ' AND ' . $extra;
        }
        $st = $pdo->prepare($sql);
        $st->execute([$id]);
        $sum += (int)$st->fetchColumn();
    }
    return $sum;
}

/** Verweise von einem Listeneintrag auf einen anderen umbiegen */
function ovb_repoint(PDO $pdo, int $from, int $to): int
{
    $moved = 0;
    foreach (ovb_list_item_refs() as [$table, $column, $extra]) {
        if (!ovb_table_exists($pdo, $table)) {
            continue;
        }
        // user_functions und bestell_rechte haben eindeutige Schlüssel: dort kann
        // das Umbiegen auf einen bereits vorhandenen Eintrag treffen. IGNORE
        // überspringt diese Fälle, die Reste räumt das anschliessende DELETE weg.
        $eindeutig = in_array($table, ['user_functions', 'bestell_rechte'], true);
        $ignore = $eindeutig ? 'IGNORE ' : '';
        $sql = sprintf('UPDATE %s`%s` SET `%s` = ? WHERE `%s` = ?', $ignore, $table, $column, $column);
        if ($extra !== '') {
            $sql .= ' AND ' . $extra;
        }
        $st = $pdo->prepare($sql);
        $st->execute([$to, $from]);
        $moved += $st->rowCount();

        if ($eindeutig) {
            $pdo->prepare(sprintf('DELETE FROM `%s` WHERE `%s` = ?', $table, $column))->execute([$from]);
        }
    }
    return $moved;
}

/**
 * Plant die Zusammenführung, ohne die Datenbank anzufassen.
 *
 * Gruppiert wird nach list_key und slug, ersatzweise nach der Bezeichnung.
 * Behalten wird der am häufigsten verwendete Eintrag; bei Gleichstand der
 * älteste, also der mit der kleinsten id. So bleibt der Eintrag stehen, den
 * die vorhandenen Daten ohnehin meinen.
 *
 * Rückgabe je Gruppe: ['key' => ..., 'keep' => id, 'drop' => [id, ...]]
 */
function ovb_dedupe_plan(array $rows, callable $usage): array
{
    $groups = [];
    foreach ($rows as $r) {
        $key = $r['list_key'] . '|' . (trim((string)$r['slug']) !== ''
            ? 's:' . $r['slug']
            : 'l:' . mb_strtolower(trim((string)$r['label'])));
        $groups[$key][] = $r;
    }

    $plan = [];
    foreach ($groups as $key => $group) {
        if (count($group) < 2) {
            continue;
        }

        // Nach id sortieren, damit bei Gleichstand der aelteste gewinnt
        usort($group, static fn($a, $b) => (int)$a['id'] <=> (int)$b['id']);

        $keep = (int)$group[0]['id'];
        $bestUse = -1;
        foreach ($group as $r) {
            $use = $usage((int)$r['id']);
            if ($use > $bestUse) {
                $bestUse = $use;
                $keep = (int)$r['id'];
            }
        }

        $drop = [];
        foreach ($group as $r) {
            if ((int)$r['id'] !== $keep) {
                $drop[] = (int)$r['id'];
            }
        }
        $plan[] = ['key' => $key, 'keep' => $keep, 'drop' => $drop];
    }
    return $plan;
}

/**
 * Doppelte Einträge in list_items zusammenführen.
 *
 * Ursache: list_items hatte keinen eindeutigen Schlüssel, deshalb hat das
 * INSERT IGNORE in seed.sql bei jedem Start die Grunddaten erneut eingefügt.
 *
 * Vorgehen je Gruppe gleicher Einträge (gleicher list_key und slug):
 *   - behalten wird der am häufigsten verwendete Eintrag, bei Gleichstand
 *     der älteste (kleinste id)
 *   - Verweise der übrigen werden auf den behaltenen umgebogen
 *   - erst danach werden die dann unbenutzten Dubletten gelöscht
 * Es geht also keine Zuordnung verloren.
 */
function ovb_dedupe_list_items(PDO $pdo, callable $say): void
{
    $rows = $pdo->query(
        'SELECT id, list_key, slug, label, is_default, is_active
         FROM list_items ORDER BY list_key, id'
    )->fetchAll(PDO::FETCH_ASSOC);

    $plan = ovb_dedupe_plan($rows, static fn(int $id): int => ovb_count_usage($pdo, $id));

    $geloescht = 0;
    $umgebogen = 0;
    $gruppen = count($plan);

    foreach ($plan as $gruppe) {
        foreach ($gruppe['drop'] as $id) {
            $umgebogen += ovb_repoint($pdo, $id, $gruppe['keep']);

            $rest = ovb_count_usage($pdo, $id);
            if ($rest > 0) {
                // Sollte nach dem Umbiegen nicht vorkommen – dann lieber stehen lassen
                $say(sprintf('Dublette #%d wird noch %d-mal verwendet und bleibt bestehen.', $id, $rest));
                continue;
            }
            $pdo->prepare('DELETE FROM list_items WHERE id = ?')->execute([$id]);
            $geloescht++;
        }
    }

    // Vorgabewert darf es je Liste nur einmal geben. Bewusst als eigener
    // Durchgang: ein Zurücksetzen je Gruppe würde den Vorgabewert einer
    // anderen Gruppe derselben Liste mit löschen.
    foreach ($pdo->query('SELECT DISTINCT list_key FROM list_items')->fetchAll(PDO::FETCH_COLUMN) as $key) {
        $ids = $pdo->prepare(
            'SELECT id FROM list_items WHERE list_key = ? AND is_default = 1 ORDER BY sort_order, id'
        );
        $ids->execute([$key]);
        $alle = $ids->fetchAll(PDO::FETCH_COLUMN);
        if (count($alle) > 1) {
            $behalten = (int)array_shift($alle);
            $in = implode(',', array_map('intval', $alle));
            $pdo->exec('UPDATE list_items SET is_default = 0 WHERE id IN (' . $in . ')');
            $say(sprintf('Liste "%s": Vorgabewert auf einen Eintrag begrenzt (#%d).', $key, $behalten));
        }
    }

    if ($gruppen === 0) {
        $say('Keine doppelten Listeneinträge gefunden.');
    } else {
        $say(sprintf(
            '%d Gruppe(n) mit Dubletten bereinigt: %d Eintrag/Einträge gelöscht, %d Verweis(e) umgebogen.',
            $gruppen,
            $geloescht,
            $umgebogen
        ));
    }
}

/** Leere oder mehrfach vergebene Schlüssel auffüllen, damit der Index greifen kann */
function ovb_fix_list_slugs(PDO $pdo, callable $say): void
{
    $rows = $pdo->query('SELECT id, list_key, slug, label FROM list_items ORDER BY list_key, id')
        ->fetchAll(PDO::FETCH_ASSOC);

    $gesehen = [];
    $geaendert = 0;

    foreach ($rows as $r) {
        $slug = (string)$r['slug'];
        if ($slug === '') {
            $slug = ovb_slugify((string)$r['label']);
        }
        if ($slug === '') {
            $slug = 'eintrag-' . (int)$r['id'];
        }

        $basis = $slug;
        $n = 2;
        while (isset($gesehen[$r['list_key'] . '|' . $slug])) {
            $slug = $basis . '-' . $n++;
        }
        $gesehen[$r['list_key'] . '|' . $slug] = true;

        if ($slug !== (string)$r['slug']) {
            $pdo->prepare('UPDATE list_items SET slug = ? WHERE id = ?')->execute([$slug, (int)$r['id']]);
            $geaendert++;
        }
    }

    if ($geaendert > 0) {
        $say(sprintf('%d Schlüssel ergänzt oder eindeutig gemacht.', $geaendert));
    }
}

function ovb_slugify(string $v): string
{
    $v = strtr($v, ['ä' => 'ae', 'ö' => 'oe', 'ü' => 'ue', 'ß' => 'ss', 'Ä' => 'ae', 'Ö' => 'oe', 'Ü' => 'ue']);
    $v = mb_strtolower(trim($v));
    return trim((string)preg_replace('/[^a-z0-9]+/', '-', $v), '-');
}

/* ==================================================================== */

function ovb_migrate(PDO $pdo, callable $say): void
{
    $pdo->exec(
        'CREATE TABLE IF NOT EXISTS schema_migrations (
            id         VARCHAR(80) NOT NULL,
            applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            note       VARCHAR(255) NOT NULL DEFAULT \'\',
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci'
    );

    $erledigt = static function (string $id) use ($pdo): bool {
        $st = $pdo->prepare('SELECT COUNT(*) FROM schema_migrations WHERE id = ?');
        $st->execute([$id]);
        return (int)$st->fetchColumn() > 0;
    };
    $merken = static function (string $id, string $note = '') use ($pdo): void {
        $pdo->prepare('INSERT IGNORE INTO schema_migrations (id, note) VALUES (?,?)')
            ->execute([$id, mb_substr($note, 0, 255)]);
    };

    /* ---- 001: Dubletten in list_items zusammenführen ---- */
    if (!$erledigt('001_dedupe_list_items')) {
        $say('Wanderung 001: doppelte Listeneinträge prüfen ...');

        /*
         * Vorher eine Kopie ablegen. Das ist DDL und beendet eine offene
         * Transaktion, muss also vor beginTransaction() geschehen. Die Kopie
         * bleibt liegen; sie kostet fast nichts und erlaubt notfalls einen
         * Blick auf den Zustand vor der Bereinigung.
         */
        if (!ovb_table_exists($pdo, 'list_items_backup_dedupe')) {
            try {
                $pdo->exec('CREATE TABLE list_items_backup_dedupe AS SELECT * FROM list_items');
                $say('Sicherungskopie der Listeneinträge angelegt (list_items_backup_dedupe).');
            } catch (PDOException $ex) {
                $say('Hinweis: Sicherungskopie nicht möglich (' . $ex->getMessage() . ').');
            }
        }

        $pdo->beginTransaction();
        try {
            ovb_dedupe_list_items($pdo, $say);
            ovb_fix_list_slugs($pdo, $say);
            $pdo->commit();
        } catch (Throwable $ex) {
            $pdo->rollBack();
            throw $ex;
        }
        $merken('001_dedupe_list_items');
    }

    /* ---- 002: eindeutiger Schlüssel, damit es nicht wieder passiert ---- */
    if (!ovb_index_exists($pdo, 'list_items', 'uq_list_slug')) {
        try {
            $pdo->exec('ALTER TABLE list_items ADD UNIQUE KEY uq_list_slug (list_key, slug)');
            $say('Eindeutiger Schlüssel auf list_items ergänzt – Grunddaten können sich nicht mehr verdoppeln.');
        } catch (PDOException $ex) {
            $say('Hinweis: eindeutiger Schlüssel auf list_items konnte nicht angelegt werden ('
                . $ex->getMessage() . ').');
        }
    }
    $merken('002_unique_list_slug');

    /* ---- 003: Buchungen kennen Einnahmen ---- */
    if (ovb_table_exists($pdo, 'expenses') && !ovb_column_exists($pdo, 'expenses', 'art')) {
        try {
            $pdo->exec(
                "ALTER TABLE expenses
                 ADD COLUMN art ENUM('ausgabe','einnahme') NOT NULL DEFAULT 'ausgabe' AFTER id"
            );
            $say('Buchungen um die Richtung erweitert – Bestand gilt als Ausgabe.');
        } catch (PDOException $ex) {
            $say('Hinweis: Spalte "art" konnte nicht ergänzt werden (' . $ex->getMessage() . ').');
        }
    }
    if (ovb_table_exists($pdo, 'expenses') && !ovb_column_exists($pdo, 'expenses', 'referenz')) {
        try {
            $pdo->exec(
                "ALTER TABLE expenses
                 ADD COLUMN referenz VARCHAR(100) NOT NULL DEFAULT '' AFTER beleg_nr"
            );
            $say('Buchungen um das Feld für Einsatz- und Auftragsnummern erweitert.');
        } catch (PDOException $ex) {
            $say('Hinweis: Spalte "referenz" konnte nicht ergänzt werden (' . $ex->getMessage() . ').');
        }
    }
    $merken('003_expenses_einnahmen');

    /* ---- 004: wiederkehrende Besprechungen ---- */
    // meeting_series selbst legt schema.sql an; hier nur die Ergänzungen an meetings
    if (ovb_table_exists($pdo, 'meetings')) {
        $schritte = [];

        if (!ovb_column_exists($pdo, 'meetings', 'series_id')) {
            $pdo->exec(
                'ALTER TABLE meetings
                 ADD COLUMN series_id INT UNSIGNED NULL AFTER id,
                 ADD COLUMN serien_datum DATE NULL AFTER series_id'
            );
            $schritte[] = 'Spalten';
        }
        if (!ovb_index_exists($pdo, 'meetings', 'uq_serie_termin')) {
            $pdo->exec('ALTER TABLE meetings ADD UNIQUE KEY uq_serie_termin (series_id, serien_datum)');
            $schritte[] = 'Schlüssel';
        }
        if (ovb_table_exists($pdo, 'meeting_series') && !ovb_constraint_exists($pdo, 'meetings', 'fk_meet_serie')) {
            $pdo->exec(
                'ALTER TABLE meetings ADD CONSTRAINT fk_meet_serie
                 FOREIGN KEY (series_id) REFERENCES meeting_series(id) ON DELETE SET NULL'
            );
            $schritte[] = 'Fremdschlüssel';
        }
        $typ = (string)$pdo->query(
            "SELECT COLUMN_TYPE FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'meetings' AND column_name = 'status'"
        )->fetchColumn();
        if ($typ !== '' && !str_contains($typ, 'abgesagt')) {
            $pdo->exec(
                "ALTER TABLE meetings
                 MODIFY status ENUM('geplant','abgeschlossen','abgesagt') NOT NULL DEFAULT 'geplant'"
            );
            $schritte[] = 'Status "abgesagt"';
        }

        if ($schritte) {
            $say('Besprechungen für Serien erweitert: ' . implode(', ', $schritte) . '.');
        }
    }
    $merken('004_meeting_series');

    /* ---- 005: Freigabe von Wünschen zur Bestellung ---- */
    if (ovb_table_exists($pdo, 'wishes') && !ovb_column_exists($pdo, 'wishes', 'freigegeben_von')) {
        $pdo->exec(
            'ALTER TABLE wishes
             ADD COLUMN freigegeben_von INT UNSIGNED NULL AFTER divera_entry_id,
             ADD COLUMN freigegeben_am DATETIME NULL AFTER freigegeben_von'
        );
        if (!ovb_constraint_exists($pdo, 'wishes', 'fk_w_frei')) {
            $pdo->exec(
                'ALTER TABLE wishes ADD CONSTRAINT fk_w_frei
                 FOREIGN KEY (freigegeben_von) REFERENCES users(id) ON DELETE SET NULL'
            );
        }
        $say('Wünsche um die Freigabe zur Bestellung erweitert.');
    }
    $merken('005_wish_freigabe');

    /* ---- 006: Beschriftungen von Einstellungen auffrischen ---- */
    // seed.sql legt Einstellungen nur an (INSERT IGNORE). Aendert sich spaeter
    // die Beschriftung oder der Hinweistext, bekaeme eine bestehende
    // Installation ihn nie zu sehen. Die Werte selbst bleiben unberuehrt.
    if (ovb_table_exists($pdo, 'settings')) {
        $n = ovb_refresh_setting_texts($pdo, APP_ROOT . '/sql/seed.sql');
        if ($n > 0) {
            $say(sprintf('%d Beschriftung(en) von Einstellungen aufgefrischt.', $n));
        }
    }
    $merken('006_setting_texte');

    /* ---- 007: ISSI am Fahrzeug ---- */
    if (ovb_table_exists($pdo, 'vehicles') && !ovb_column_exists($pdo, 'vehicles', 'issi')) {
        $pdo->exec("ALTER TABLE vehicles ADD COLUMN issi VARCHAR(80) NOT NULL DEFAULT '' AFTER funkrufname");
        $say('Fahrzeuge um die ISSI erweitert.');
    }
    $merken('007_vehicle_issi');

    /* ---- 008: Divera-Fahrzeugdaten ---- */
    if (ovb_table_exists($pdo, 'vehicles')) {
        $spalten = [
            'opta'              => "VARCHAR(60) NOT NULL DEFAULT '' AFTER issi",
            'ric'               => "VARCHAR(30) NOT NULL DEFAULT '' AFTER opta",
            'divera_vehicle_id' => 'INT UNSIGNED NULL AFTER ric',
            'fms_status'        => 'TINYINT NULL AFTER divera_vehicle_id',
            'fms_note'          => "VARCHAR(255) NOT NULL DEFAULT '' AFTER fms_status",
            'fms_at'            => 'DATETIME NULL AFTER fms_note',
            'geo_lat'           => 'DECIMAL(9,6) NULL AFTER fms_at',
            'geo_lng'           => 'DECIMAL(9,6) NULL AFTER geo_lat',
            'geo_at'            => 'DATETIME NULL AFTER geo_lng',
            'divera_besatzung'  => 'TEXT NULL AFTER geo_at',
            'divera_daten'      => 'MEDIUMTEXT NULL AFTER divera_besatzung',
            'divera_sync_at'    => 'DATETIME NULL AFTER divera_daten',
        ];
        $neu = [];
        foreach ($spalten as $name => $definition) {
            if (!ovb_column_exists($pdo, 'vehicles', $name)) {
                $pdo->exec("ALTER TABLE vehicles ADD COLUMN $name $definition");
                $neu[] = $name;
            }
        }
        if (!ovb_index_exists($pdo, 'vehicles', 'uq_divera_fz')) {
            $pdo->exec('ALTER TABLE vehicles ADD UNIQUE KEY uq_divera_fz (divera_vehicle_id)');
        }
        if ($neu) {
            $say('Fahrzeuge um Divera-Daten erweitert (' . count($neu) . ' Spalten).');
        }
    }
    if (ovb_table_exists($pdo, 'vehicle_journal')) {
        $typ = (string)$pdo->query(
            "SELECT COLUMN_TYPE FROM information_schema.columns
             WHERE table_schema = DATABASE() AND table_name = 'vehicle_journal' AND column_name = 'quelle'"
        )->fetchColumn();
        if ($typ !== '' && !str_contains($typ, 'divera')) {
            $pdo->exec(
                "ALTER TABLE vehicle_journal
                 MODIFY quelle ENUM('mensch','stein','divera','system') NOT NULL DEFAULT 'mensch'"
            );
        }
    }
    $merken('008_divera_fahrzeuge');

    /* ---- 009: Merkwerte aus der Einstellungsmaske nehmen ---- */
    // Sie wurden bisher in der Gruppe "Allgemein" angelegt und standen dort als
    // Textfelder; ein Speichern schrieb dann veraltete Werte zurück.
    if (ovb_table_exists($pdo, 'settings')) {
        $intern = ['stein_letzter_abruf', 'stein_pause_bis', 'stein_offene_assets',
                   'divera_status_letzter_abruf', 'divera_stamm_letzter_abruf', 'divera_offene_fahrzeuge'];
        $st = $pdo->prepare("UPDATE settings SET sgroup = '_intern', label = skey WHERE skey = ? AND sgroup <> '_intern'");
        $n = 0;
        foreach ($intern as $k) {
            $st->execute([$k]);
            $n += $st->rowCount();
        }
        if ($n > 0) {
            $say(sprintf('%d interne Merkwerte aus der Einstellungsmaske genommen.', $n));
        }
    }
    $merken('009_interne_merkwerte');

    /* ---- 010: richtige Divera-Pfade für Formulare ---- */
    // Die ersten Vorgaben (/v2/forms ...) gibt es bei Divera nicht; nur wer sie
    // nicht selbst geändert hat, bekommt die richtigen.
    if (ovb_table_exists($pdo, 'settings')) {
        $st = $pdo->prepare('UPDATE settings SET svalue = ? WHERE skey = ? AND svalue = ?');
        $st->execute(['/v2/reporttypes', 'divera_forms_path', '/v2/forms']);
        $n = $st->rowCount();
        $st->execute(['/v2/reporttypes/{form_id}/reports', 'divera_entries_path', '/v2/forms/{form_id}/entries']);
        $n += $st->rowCount();
        if ($n > 0) {
            $say('Divera-Pfade für Formulare auf /v2/reporttypes umgestellt.');
        }
    }
    $merken('010_divera_reporttypes');

    /* ---- 011: Aufgaben kennen ihre Besprechung ---- */
    if (ovb_table_exists($pdo, 'todos')) {
        if (!ovb_column_exists($pdo, 'todos', 'meeting_id')) {
            $pdo->exec('ALTER TABLE todos ADD COLUMN meeting_id INT UNSIGNED NULL AFTER wish_id,
                        ADD KEY idx_todo_meeting (meeting_id)');
        }
        if (!ovb_column_exists($pdo, 'todos', 'talking_point_id')) {
            $pdo->exec('ALTER TABLE todos ADD COLUMN talking_point_id INT UNSIGNED NULL AFTER meeting_id,
                        ADD KEY idx_todo_tp (talking_point_id)');
        }
        if (ovb_table_exists($pdo, 'meetings') && !ovb_constraint_exists($pdo, 'todos', 'fk_todo_meeting')) {
            $pdo->exec('ALTER TABLE todos ADD CONSTRAINT fk_todo_meeting
                        FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE SET NULL');
        }
        if (ovb_table_exists($pdo, 'talking_points') && !ovb_constraint_exists($pdo, 'todos', 'fk_todo_tp')) {
            $pdo->exec('ALTER TABLE todos ADD CONSTRAINT fk_todo_tp
                        FOREIGN KEY (talking_point_id) REFERENCES talking_points(id) ON DELETE SET NULL');
        }
        // Bisher angelegte Aufgaben aus Talking Points nachtragen
        if (ovb_table_exists($pdo, 'talking_points')) {
            $n = $pdo->exec('UPDATE todos t JOIN talking_points tp ON tp.todo_id = t.id
                             SET t.talking_point_id = tp.id, t.meeting_id = tp.meeting_id
                             WHERE t.talking_point_id IS NULL');
            if ($n > 0) {
                $say(sprintf('%d Aufgabe(n) ihrer Besprechung zugeordnet.', $n));
            }
        }
    }
    $merken('011_todo_herkunft');

    /* ---- 012: Themen über Divera-Formulare einreichen ---- */
    if (ovb_table_exists($pdo, 'divera_forms') && !ovb_column_exists($pdo, 'divera_forms', 'ziel')) {
        $pdo->exec("ALTER TABLE divera_forms ADD COLUMN ziel VARCHAR(20) NOT NULL DEFAULT 'wunsch' AFTER name");
    }
    if (ovb_table_exists($pdo, 'divera_log') && !ovb_column_exists($pdo, 'divera_log', 'tp_id')) {
        $pdo->exec('ALTER TABLE divera_log ADD COLUMN tp_id INT UNSIGNED NULL AFTER wish_id');
    }
    if (ovb_table_exists($pdo, 'talking_points')) {
        if (!ovb_column_exists($pdo, 'talking_points', 'einbringer_name')) {
            $pdo->exec("ALTER TABLE talking_points ADD COLUMN einbringer_name VARCHAR(150) NOT NULL DEFAULT '' AFTER eingebracht_von");
        }
        if (!ovb_column_exists($pdo, 'talking_points', 'divera_form_id')) {
            $pdo->exec("ALTER TABLE talking_points
                        ADD COLUMN divera_form_id VARCHAR(60) NOT NULL DEFAULT '' AFTER einbringer_name,
                        ADD COLUMN divera_entry_id VARCHAR(60) NOT NULL DEFAULT '' AFTER divera_form_id");
        }
        if (!ovb_index_exists($pdo, 'talking_points', 'idx_tp_divera')) {
            $pdo->exec('ALTER TABLE talking_points ADD KEY idx_tp_divera (divera_form_id, divera_entry_id)');
        }
    }
    $merken('012_divera_themen');

    /* ---- 013: Bearbeitungsstand an Divera zurückmelden ---- */
    if (ovb_table_exists($pdo, 'divera_forms') && !ovb_column_exists($pdo, 'divera_forms', 'status_sync')) {
        $pdo->exec('ALTER TABLE divera_forms ADD COLUMN status_sync TINYINT(1) NOT NULL DEFAULT 0 AFTER ziel');
    }
    foreach (['wishes', 'talking_points'] as $tabelle) {
        if (ovb_table_exists($pdo, $tabelle) && !ovb_column_exists($pdo, $tabelle, 'divera_status')) {
            $pdo->exec("ALTER TABLE $tabelle ADD COLUMN divera_status TINYINT NULL AFTER divera_entry_id");
        }
    }
    $merken('013_divera_status');

    /* ---- 014: Rufnummern der Kontakte international schreiben ---- */
    if (ovb_table_exists($pdo, 'contacts')) {
        // phone_human() steht in util.php; die Wanderung läuft ohne bootstrap.php
        if (!function_exists('phone_human')) {
            require_once APP_ROOT . '/src/lib/util.php';
        }
        $land = '+49';
        $row = $pdo->query("SELECT svalue FROM settings WHERE skey = 'telefon_landesvorwahl'")->fetchColumn();
        if (is_string($row) && trim($row) !== '') {
            $land = trim($row);
        }
        $st = $pdo->prepare('UPDATE contacts SET telefon = ?, mobil = ? WHERE id = ?');
        $n = 0;
        foreach ($pdo->query('SELECT id, telefon, mobil FROM contacts') as $c) {
            $tel = phone_human((string)$c['telefon'], $land);
            $mob = phone_human((string)$c['mobil'], $land);
            if ($tel === (string)$c['telefon'] && $mob === (string)$c['mobil']) {
                continue;
            }
            $st->execute([mb_substr($tel, 0, 60), mb_substr($mob, 0, 60), (int)$c['id']]);
            $n++;
        }
        if ($n > 0) {
            $say(sprintf('%d Kontakt(e): Rufnummern international geschrieben.', $n));
        }
    }
    $merken('014_rufnummern');

    /* ---- 015: Benachrichtigungen über Home Assistant ---- */
    if (ovb_table_exists($pdo, 'users')) {
        if (!ovb_column_exists($pdo, 'users', 'ha_notify')) {
            $pdo->exec("ALTER TABLE users ADD COLUMN ha_notify VARCHAR(120) NOT NULL DEFAULT '' AFTER phone");
        }
        if (!ovb_column_exists($pdo, 'users', 'notify_aktiv')) {
            $pdo->exec('ALTER TABLE users ADD COLUMN notify_aktiv TINYINT(1) NOT NULL DEFAULT 1 AFTER ha_notify');
        }
    }
    $merken('015_benachrichtigungen');

    /* ---- 016: Web-Push-Abos ---- */
    if (!ovb_table_exists($pdo, 'push_subscriptions') && ovb_table_exists($pdo, 'users')) {
        $pdo->exec("CREATE TABLE push_subscriptions (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $say('Tabelle für Web-Push-Abos angelegt.');
    }
    $merken('016_webpush');

    /* ---- 017: Anmerkungen zu Talking Points ---- */
    if (!ovb_table_exists($pdo, 'talking_point_comments') && ovb_table_exists($pdo, 'talking_points')) {
        $pdo->exec("CREATE TABLE talking_point_comments (
  id         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  tp_id      INT UNSIGNED NOT NULL,
  user_id    INT UNSIGNED NULL,
  body       TEXT NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tpc_tp (tp_id, id),
  CONSTRAINT fk_tpc_tp   FOREIGN KEY (tp_id)   REFERENCES talking_points(id) ON DELETE CASCADE,
  CONSTRAINT fk_tpc_user FOREIGN KEY (user_id) REFERENCES users(id)          ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $say('Tabelle für Anmerkungen zu Talking Points angelegt.');
    }
    $merken('017_tp_anmerkungen');

    /* ---- 018: Favoriten bei den Fahrzeugen ---- */
    if (!ovb_table_exists($pdo, 'vehicle_favorites')
        && ovb_table_exists($pdo, 'vehicles') && ovb_table_exists($pdo, 'users')) {
        $pdo->exec("CREATE TABLE vehicle_favorites (
  user_id    INT UNSIGNED NOT NULL,
  vehicle_id INT UNSIGNED NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (user_id, vehicle_id),
  KEY idx_vfav_fz (vehicle_id),
  CONSTRAINT fk_vfav_user FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE CASCADE,
  CONSTRAINT fk_vfav_fz   FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $say('Tabelle für Fahrzeug-Favoriten angelegt.');
    }
    $merken('018_fahrzeug_favoriten');

    /* ---- 019: Nummer der THW-Verwaltung am Instandsetzungsauftrag ---- */
    if (ovb_table_exists($pdo, 'vehicle_orders') && !ovb_column_exists($pdo, 'vehicle_orders', 'thw_nummer')) {
        $pdo->exec("ALTER TABLE vehicle_orders
                    ADD COLUMN thw_nummer VARCHAR(60) NOT NULL DEFAULT '' AFTER auftragsnummer,
                    ADD KEY idx_thw_nummer (thw_nummer)");
    }
    $merken('019_thw_nummer');

    /* ---- 020: Wünsche einem Fahrzeug zuordnen ---- */
    if (ovb_table_exists($pdo, 'wishes')) {
        if (!ovb_column_exists($pdo, 'wishes', 'vehicle_id')) {
            $pdo->exec('ALTER TABLE wishes ADD COLUMN vehicle_id INT UNSIGNED NULL AFTER budget_id,
                        ADD KEY idx_w_fahrzeug (vehicle_id)');
        }
        if (ovb_table_exists($pdo, 'vehicles') && !ovb_constraint_exists($pdo, 'wishes', 'fk_w_fahrzeug')) {
            $pdo->exec('ALTER TABLE wishes ADD CONSTRAINT fk_w_fahrzeug
                        FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL');
        }
    }
    $merken('020_wunsch_fahrzeug');

    /* ---- 021: Herkunft des Standorts ---- */
    if (ovb_table_exists($pdo, 'vehicles') && !ovb_column_exists($pdo, 'vehicles', 'geo_quelle')) {
        $pdo->exec("ALTER TABLE vehicles ADD COLUMN geo_quelle VARCHAR(20) NOT NULL DEFAULT '' AFTER geo_lng");
        // Was schon da ist, kam bisher nur aus Divera
        $pdo->exec("UPDATE vehicles SET geo_quelle = 'divera' WHERE geo_lat IS NOT NULL AND geo_quelle = ''");
    }
    $merken('021_standort_quelle');

    /* ---- 022: QR-Standortmeldung ---- */
    if (ovb_table_exists($pdo, 'vehicles')) {
        foreach ([
            'geo_park_seit'     => 'DATETIME NULL',
            'geo_park_gemeldet' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'qr_token'          => "VARCHAR(80) NOT NULL DEFAULT ''",
        ] as $spalte => $art) {
            if (!ovb_column_exists($pdo, 'vehicles', $spalte)) {
                $pdo->exec("ALTER TABLE vehicles ADD COLUMN $spalte $art");
            }
        }
        if (!ovb_index_exists($pdo, 'vehicles', 'idx_qr_token')) {
            $pdo->exec('ALTER TABLE vehicles ADD KEY idx_qr_token (qr_token)');
        }
    }
    $merken('022_qr_standort');

    /* ---- 023: mehrere Connectoren ---- */
    if (!ovb_table_exists($pdo, 'connectors')) {
        $pdo->exec(
            "CREATE TABLE connectors (
               id                   INT UNSIGNED NOT NULL AUTO_INCREMENT,
               name                 VARCHAR(100) NOT NULL,
               url                  VARCHAR(255) NOT NULL DEFAULT '',
               kurz_url             VARCHAR(255) NOT NULL DEFAULT '',
               fuer_fahrzeuge       TINYINT(1)   NOT NULL DEFAULT 1,
               fuer_veranstaltungen TINYINT(1)   NOT NULL DEFAULT 0,
               is_active            TINYINT(1)   NOT NULL DEFAULT 1,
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
             ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
    if (ovb_table_exists($pdo, 'vehicles') && !ovb_column_exists($pdo, 'vehicles', 'qr_connector_id')) {
        $pdo->exec('ALTER TABLE vehicles ADD COLUMN qr_connector_id INT UNSIGNED NULL AFTER qr_token');
    }
    if (ovb_table_exists($pdo, 'vehicles') && !ovb_constraint_exists($pdo, 'vehicles', 'fk_fz_con')) {
        $pdo->exec('ALTER TABLE vehicles ADD CONSTRAINT fk_fz_con FOREIGN KEY (qr_connector_id)
                    REFERENCES connectors(id) ON DELETE SET NULL');
    }

    // Den bisher einzigen Connector aus den Einstellungen in die Tabelle holen
    if (ovb_table_exists($pdo, 'settings')
        && (int)$pdo->query('SELECT COUNT(*) FROM connectors')->fetchColumn() === 0) {
        $wert = static function (string $schluessel) use ($pdo): string {
            $st = $pdo->prepare('SELECT svalue FROM settings WHERE skey = ?');
            $st->execute([$schluessel]);
            return (string)($st->fetchColumn() ?: '');
        };
        $url = rtrim(trim($wert('connector_url')), '/');
        if ($url !== '') {
            $serverPub = $wert('connector_server_pub');
            $abruf = (int)$wert('connector_letzter_abruf');
            $st = $pdo->prepare(
                'INSERT INTO connectors (name, url, fuer_fahrzeuge, is_active, pem, pubkey,
                                         server_pub, gekoppelt_am, angemeldet_am, letzter_abruf)
                 VALUES (?,?,1,?,?,?,?,?,?,?)'
            );
            $st->execute([
                'Connector',
                $url,
                $wert('connector_aktiv') === '1' ? 1 : 0,
                $wert('connector_pem'),
                $wert('connector_pub'),
                $serverPub,
                $serverPub !== '' ? date('Y-m-d H:i:s') : null,
                // Fassung 2 hiess: die Zugaenge sind dort bereits angemeldet
                $wert('connector_format') === '2' ? date('Y-m-d H:i:s') : null,
                $abruf > 0 ? date('Y-m-d H:i:s', $abruf) : null,
            ]);
            $id = (int)$pdo->lastInsertId();
            if (ovb_column_exists($pdo, 'vehicles', 'qr_connector_id')) {
                $pdo->prepare("UPDATE vehicles SET qr_connector_id = ? WHERE qr_token <> ''")->execute([$id]);
            }
        }
    }
    // Adresse und Schluessel stehen jetzt am Connector, nicht mehr in den Einstellungen
    if (ovb_table_exists($pdo, 'settings')) {
        $pdo->exec("DELETE FROM settings WHERE skey IN
                    ('connector_url','connector_pem','connector_pub','connector_server_pub',
                     'connector_angemeldet','connector_format')");
    }
    $merken('023_connectoren');

    /* ---- 024: Veranstaltungen ---- */
    if (!ovb_table_exists($pdo, 'events')) {
        $pdo->exec(<<<'SQL'
CREATE TABLE events (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titel              VARCHAR(200) NOT NULL,
  beschreibung       TEXT         NULL,
  ort                VARCHAR(200) NOT NULL DEFAULT '',
  beginn             DATETIME     NOT NULL,
  ende               DATETIME     NULL,
  status             ENUM('geplant','laeuft','abgeschlossen','abgesagt') NOT NULL DEFAULT 'geplant',
  jahr               SMALLINT     NOT NULL,
  budget_id          INT UNSIGNED NULL,
  fachgruppe_id      INT UNSIGNED NULL,
  kosten_geplant     DECIMAL(12,2) NOT NULL DEFAULT 0,
  connector_id       INT UNSIGNED NULL,
  code_laenge        TINYINT UNSIGNED NOT NULL DEFAULT 6,
  begleiter_max      TINYINT UNSIGNED NOT NULL DEFAULT 0,
  kommentare_erlaubt TINYINT(1)   NOT NULL DEFAULT 1,
  vertretung_erlaubt TINYINT(1)   NOT NULL DEFAULT 1,
  rueckmeldung_bis   DATE         NULL,
  hinweis            TEXT         NULL,
  einladung_aktiv    TINYINT(1)   NOT NULL DEFAULT 0,
  angemeldet_am      DATETIME     NULL,
  notiz              TEXT         NULL,
  created_by         INT UNSIGNED NULL,
  updated_by         INT UNSIGNED NULL,
  created_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ev_beginn (beginn),
  KEY idx_ev_jahr (jahr, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }
    if (!ovb_table_exists($pdo, 'event_guests')) {
        $pdo->exec(<<<'SQL'
CREATE TABLE event_guests (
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
  CONSTRAINT fk_eg_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }
    if (!ovb_table_exists($pdo, 'event_files')) {
        $pdo->exec(<<<'SQL'
CREATE TABLE event_files (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  event_id     INT UNSIGNED NOT NULL,
  art          VARCHAR(20)  NOT NULL DEFAULT 'dokument',
  titel        VARCHAR(200) NOT NULL DEFAULT '',
  orig_name    VARCHAR(255) NOT NULL DEFAULT '',
  stored_name  VARCHAR(255) NOT NULL,
  thumb_name   VARCHAR(255) NULL,
  mime         VARCHAR(120) NOT NULL DEFAULT '',
  size_bytes   INT UNSIGNED NOT NULL DEFAULT 0,
  betrag       DECIMAL(12,2) NULL,
  uploaded_by  INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ef_event (event_id),
  CONSTRAINT fk_ef_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }
    // Buchungen koennen zu einer Veranstaltung gehoeren
    if (ovb_table_exists($pdo, 'expenses') && !ovb_column_exists($pdo, 'expenses', 'event_id')) {
        $pdo->exec('ALTER TABLE expenses ADD COLUMN event_id INT UNSIGNED NULL AFTER wish_id');
    }
    if (ovb_table_exists($pdo, 'expenses') && !ovb_constraint_exists($pdo, 'expenses', 'fk_exp_ev')) {
        $pdo->exec('ALTER TABLE expenses ADD CONSTRAINT fk_exp_ev FOREIGN KEY (event_id)
                    REFERENCES events(id) ON DELETE SET NULL');
    }
    $merken('024_veranstaltungen');

    /* ---- 025: Arten von Veranstaltungen ---- */
    if (ovb_table_exists($pdo, 'events') && !ovb_column_exists($pdo, 'events', 'typ_id')) {
        $pdo->exec('ALTER TABLE events ADD COLUMN typ_id INT UNSIGNED NULL AFTER status');
    }
    if (ovb_table_exists($pdo, 'events') && !ovb_constraint_exists($pdo, 'events', 'fk_ev_typ')) {
        $pdo->exec('ALTER TABLE events ADD CONSTRAINT fk_ev_typ FOREIGN KEY (typ_id)
                    REFERENCES list_items(id) ON DELETE SET NULL');
    }
    $merken('025_veranstaltungsarten');

    /* ---- 026: Veranstaltungen ohne Gaesteliste ---- */
    if (ovb_table_exists($pdo, 'events')) {
        foreach ([
            'gaesteliste'        => 'TINYINT(1) NOT NULL DEFAULT 1',
            'teilnehmer_geplant' => 'SMALLINT UNSIGNED NULL',
            'teilnehmer_ist'     => 'SMALLINT UNSIGNED NULL',
        ] as $spalte => $art) {
            if (!ovb_column_exists($pdo, 'events', $spalte)) {
                $pdo->exec("ALTER TABLE events ADD COLUMN $spalte $art");
            }
        }
    }
    $merken('026_teilnehmerzahl');

    /* ---- 027: SIM-Karten ---- */
    if (!ovb_table_exists($pdo, 'sims')) {
        $pdo->exec(<<<'SQL'
CREATE TABLE sims (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  rufnummer     VARCHAR(40)  NOT NULL DEFAULT '',
  iccid         VARCHAR(30)  NOT NULL DEFAULT '',
  typ_id        INT UNSIGNED NULL,
  status_id     INT UNSIGNED NULL,
  anbieter      VARCHAR(80)  NOT NULL DEFAULT '',
  tarif         VARCHAR(120) NOT NULL DEFAULT '',
  datenvolumen  VARCHAR(40)  NOT NULL DEFAULT '',
  kosten_monat  DECIMAL(10,2) NULL,
  vertrag_bis   DATE         NULL,
  pin           VARCHAR(20)  NOT NULL DEFAULT '',
  puk           VARCHAR(30)  NOT NULL DEFAULT '',
  geraet        VARCHAR(150) NOT NULL DEFAULT '',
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
  KEY idx_sim_nummer (rufnummer)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }
    $merken('027_simkarten');

    /* ---- 028: TETRA-Karten, Vertrag und PIN zuschaltbar ---- */
    if (ovb_table_exists($pdo, 'sims')) {
        foreach ([
            'karte_art'   => "ENUM('mobilfunk','tetra') NOT NULL DEFAULT 'mobilfunk'",
            'issi'        => "VARCHAR(40) NOT NULL DEFAULT ''",
            'opta'        => "VARCHAR(60) NOT NULL DEFAULT ''",
            'hat_vertrag' => 'TINYINT(1) NOT NULL DEFAULT 0',
            'hat_pin'     => 'TINYINT(1) NOT NULL DEFAULT 0',
        ] as $spalte => $art) {
            if (!ovb_column_exists($pdo, 'sims', $spalte)) {
                $pdo->exec("ALTER TABLE sims ADD COLUMN $spalte $art");
            }
        }
        // Was schon Vertragsangaben oder eine PIN hat, bekommt den Haken gesetzt
        $pdo->exec("UPDATE sims SET hat_vertrag = 1
                    WHERE vertrag_bis IS NOT NULL OR kosten_monat IS NOT NULL
                       OR anbieter <> '' OR tarif <> '' OR datenvolumen <> ''");
        $pdo->exec("UPDATE sims SET hat_pin = 1 WHERE pin <> '' OR puk <> ''");
    }
    $merken('028_tetra_karten');

    /* ---- 029: Funkgeraete, Gruppen und Bestands-QR ---- */
    if (!ovb_table_exists($pdo, 'radio_groups')) {
        $pdo->exec(<<<'SQL'
CREATE TABLE radio_groups (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name            VARCHAR(150) NOT NULL,
  beschreibung    TEXT         NULL,
  lagerort        VARCHAR(150) NOT NULL DEFAULT '',
  ziel_typ        ENUM('ov','fahrzeug','fachgruppe','person') NOT NULL DEFAULT 'ov',
  ziel_id         INT UNSIGNED NULL,
  qr_token        VARCHAR(80)  NOT NULL DEFAULT '',
  qr_connector_id INT UNSIGNED NULL,
  zuletzt_gesehen DATETIME     NULL,
  zuletzt_anzahl  SMALLINT UNSIGNED NULL,
  zuletzt_melder  VARCHAR(60)  NOT NULL DEFAULT '',
  is_active       TINYINT(1)   NOT NULL DEFAULT 1,
  created_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_gruppe_qr (qr_token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }
    if (!ovb_table_exists($pdo, 'radios')) {
        $pdo->exec(<<<'SQL'
CREATE TABLE radios (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  bezeichnung    VARCHAR(150) NOT NULL,
  typ_id         INT UNSIGNED NULL,
  status_id      INT UNSIGNED NULL,
  hersteller     VARCHAR(80)  NOT NULL DEFAULT '',
  modell         VARCHAR(80)  NOT NULL DEFAULT '',
  seriennummer   VARCHAR(60)  NOT NULL DEFAULT '',
  inventarnummer VARCHAR(60)  NOT NULL DEFAULT '',
  funkrufname    VARCHAR(80)  NOT NULL DEFAULT '',
  group_id       INT UNSIGNED NULL,
  qr_token        VARCHAR(80) NOT NULL DEFAULT '',
  qr_connector_id INT UNSIGNED NULL,
  zuletzt_gesehen DATETIME    NULL,
  zuletzt_melder  VARCHAR(60) NOT NULL DEFAULT '',
  ziel_typ       ENUM('ov','fahrzeug','fachgruppe','person') NOT NULL DEFAULT 'ov',
  ziel_id        INT UNSIGNED NULL,
  standort       VARCHAR(150) NOT NULL DEFAULT '',
  beschafft_am   DATE         NULL,
  pruefung_bis   DATE         NULL,
  notiz          TEXT         NULL,
  is_active      TINYINT(1)   NOT NULL DEFAULT 1,
  created_by     INT UNSIGNED NULL,
  updated_by     INT UNSIGNED NULL,
  created_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_funk_ziel (ziel_typ, ziel_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }
    // Fuer Bestandsinstallationen: die Spalten einzeln nachziehen
    if (ovb_table_exists($pdo, 'radios')) {
        foreach ([
            'group_id'        => 'INT UNSIGNED NULL',
            'qr_token'        => "VARCHAR(80) NOT NULL DEFAULT ''",
            'qr_connector_id' => 'INT UNSIGNED NULL',
            'zuletzt_gesehen' => 'DATETIME NULL',
            'zuletzt_melder'  => "VARCHAR(60) NOT NULL DEFAULT ''",
        ] as $spalte => $art) {
            if (!ovb_column_exists($pdo, 'radios', $spalte)) {
                $pdo->exec("ALTER TABLE radios ADD COLUMN $spalte $art");
            }
        }
    }
    if (ovb_table_exists($pdo, 'sims') && !ovb_column_exists($pdo, 'sims', 'radio_id')) {
        $pdo->exec('ALTER TABLE sims ADD COLUMN radio_id INT UNSIGNED NULL AFTER geraet');
    }
    if (ovb_table_exists($pdo, 'sims') && !ovb_constraint_exists($pdo, 'sims', 'fk_sim_funk')) {
        $pdo->exec('ALTER TABLE sims ADD CONSTRAINT fk_sim_funk FOREIGN KEY (radio_id)
                    REFERENCES radios(id) ON DELETE SET NULL');
    }
    if (ovb_table_exists($pdo, 'connectors') && !ovb_column_exists($pdo, 'connectors', 'fuer_bestand')) {
        $pdo->exec('ALTER TABLE connectors ADD COLUMN fuer_bestand TINYINT(1) NOT NULL DEFAULT 0
                    AFTER fuer_veranstaltungen');
    }
    $merken('029_funkgeraete');

    /* ---------- 030: keine Mehrwertsteuer mehr ---------- */
    // Der Betrag ist, was tatsächlich geflossen ist. Beide Spalten tragen
    // denselben Wert, damit ältere Auswertungen und Sicherungen weiter passen.
    if (ovb_table_exists($pdo, 'expenses')) {
        $n = $pdo->exec('UPDATE expenses SET betrag_netto = betrag_brutto, mwst_satz = 0
                         WHERE betrag_netto <> betrag_brutto OR mwst_satz <> 0');
        if ($n > 0) {
            $say("Buchungen ohne Mehrwertsteuer: $n Zeile(n) angeglichen.");
        }
        $pdo->exec('ALTER TABLE expenses ALTER COLUMN mwst_satz SET DEFAULT 0');
    }
    if (ovb_table_exists($pdo, 'wishes')) {
        $pdo->exec('UPDATE wishes SET mwst_satz = 0 WHERE mwst_satz <> 0');
        $pdo->exec('ALTER TABLE wishes ALTER COLUMN mwst_satz SET DEFAULT 0');
    }
    if (ovb_table_exists($pdo, 'settings')) {
        $pdo->exec("DELETE FROM settings WHERE skey IN ('mwst_satz', 'ausgaben_betragsart')");
    }
    $merken('030_ohne_mwst');

    /* ---------- 031: Verbrauch – Zaehler, Staende, Tarife ---------- */
    if (ovb_table_exists($pdo, 'connectors') && !ovb_column_exists($pdo, 'connectors', 'fuer_verbrauch')) {
        $pdo->exec('ALTER TABLE connectors ADD COLUMN fuer_verbrauch TINYINT(1) NOT NULL DEFAULT 0
                    AFTER fuer_bestand');
    }
    $verbrauchSql = <<<'SQL'
-- ------------------------------------------------------------
-- Verbrauch: Zaehler fuer Strom, Gas und Wasser, ihre Staende, Tarife
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS meters (
  id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  art             ENUM('strom','gas','wasser') NOT NULL DEFAULT 'strom',
  name            VARCHAR(150)  NOT NULL,
  zaehlernummer   VARCHAR(80)   NOT NULL DEFAULT '',
  standort        VARCHAR(150)  NOT NULL DEFAULT '',
  einheit         VARCHAR(10)   NOT NULL DEFAULT 'kWh',
  -- Umrechnung Zaehlereinheit -> Tarifeinheit (Gas: m3 -> kWh)
  umrechnung      DECIMAL(10,4) NOT NULL DEFAULT 1.0000,
  quelle          ENUM('manuell','ha') NOT NULL DEFAULT 'manuell',
  ha_entity       VARCHAR(200)  NOT NULL DEFAULT '',
  ha_faktor       DECIMAL(12,6) NOT NULL DEFAULT 1.000000,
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
  CONSTRAINT fk_meter_cb  FOREIGN KEY (created_by)      REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS meter_readings (
  id          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  meter_id    INT UNSIGNED  NOT NULL,
  stand       DECIMAL(14,3) NOT NULL,
  gelesen_am  DATETIME      NOT NULL,
  quelle      ENUM('manuell','ha','qr') NOT NULL DEFAULT 'manuell',
  melder      VARCHAR(60)   NOT NULL DEFAULT '',
  notiz       VARCHAR(255)  NOT NULL DEFAULT '',
  created_by  INT UNSIGNED  NULL,
  created_at  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_reading_meter (meter_id, gelesen_am),
  CONSTRAINT fk_reading_meter FOREIGN KEY (meter_id)   REFERENCES meters(id) ON DELETE CASCADE,
  CONSTRAINT fk_reading_cb    FOREIGN KEY (created_by) REFERENCES users(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tariffs (
  id               INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  art              ENUM('strom','gas','wasser') NOT NULL DEFAULT 'strom',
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
SQL;
    foreach (array_filter(array_map('trim', explode(";\n", $verbrauchSql))) as $anweisung) {
        if (preg_match('/CREATE TABLE IF NOT EXISTS (\w+)/', $anweisung, $m) && !ovb_table_exists($pdo, $m[1])) {
            $pdo->exec($anweisung);
            $say('Tabelle ' . $m[1] . ' angelegt.');
        }
    }
    $merken('031_verbrauch');

    /* ---------- 032: Abfrage aus Home Assistant in Minuten statt Stunden ---------- */
    if (ovb_table_exists($pdo, 'settings')) {
        $st = $pdo->prepare('SELECT svalue FROM settings WHERE skey = ?');
        $st->execute(['verbrauch_ha_intervall_stunden']);
        $alt = $st->fetchColumn();
        if ($alt !== false) {
            $minuten = max(5, (int)$alt * 60);
            $pdo->prepare('INSERT INTO settings (skey, svalue, sgroup, label, stype, sort_order)
                           VALUES (?, ?, ?, ?, ?, ?)
                           ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)')
                ->execute(['verbrauch_ha_intervall_minuten', (string)$minuten, 'Verbrauch',
                           'Zähler aus Home Assistant lesen alle … Minuten', 'number', 50]);
            $pdo->prepare('DELETE FROM settings WHERE skey = ?')->execute(['verbrauch_ha_intervall_stunden']);
            $say("Abfrage aus Home Assistant: $alt Stunden werden $minuten Minuten.");
        }
    }
    $merken('032_ha_intervall_minuten');

    /* ---------- 033: Index auf den Zeitpunkt der Staende ---------- */
    if (ovb_table_exists($pdo, 'meter_readings') && !ovb_index_exists($pdo, 'meter_readings', 'idx_reading_zeit')) {
        $pdo->exec('ALTER TABLE meter_readings ADD KEY idx_reading_zeit (gelesen_am)');
    }
    $merken('033_reading_zeit_index');

    /* ---------- 034: OV-Budget heisst OV-Multitool ---------- */
    if (ovb_table_exists($pdo, 'settings')) {
        $n = $pdo->exec("UPDATE settings SET svalue = 'OV-Multitool' WHERE skey = 'app_name' AND svalue = 'OV-Budget'");
        if ($n > 0) {
            $say('Die Anwendung heisst jetzt OV-Multitool (Name der Anwendung angepasst).');
        }
    }
    $merken('034_multitool');

    /* ---------- 035: fest verbaute Funkgeraete ---------- */
    if (ovb_table_exists($pdo, 'radios') && !ovb_column_exists($pdo, 'radios', 'fest_verbaut')) {
        $pdo->exec('ALTER TABLE radios ADD COLUMN fest_verbaut TINYINT(1) NOT NULL DEFAULT 0 AFTER is_active');
        // Bestand nachziehen: Fahrzeugfunk und Feststationen sind fest verbaut
        $n = $pdo->exec("UPDATE radios r JOIN list_items t ON t.id = r.typ_id
                         SET r.fest_verbaut = 1
                         WHERE t.list_key = 'funk_typ' AND t.slug IN ('mrt', 'frt')");
        if ($n > 0) {
            $say("Funkgeraete: $n Geraet(e) als fest verbaut gekennzeichnet (MRT, FRT).");
        }
    }
    $merken('035_funk_fest_verbaut');

    /* ---------- 036: Verpflegung bei Veranstaltungen ---------- */
    if (ovb_table_exists($pdo, 'events')) {
        foreach ([
            'verpflegung'             => 'TINYINT(1) NOT NULL DEFAULT 0',
            'verpflegung_personen'    => 'SMALLINT UNSIGNED NULL',
            'verpflegung_fruehstueck' => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
            'verpflegung_mittag'      => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
            'verpflegung_abend'       => 'TINYINT UNSIGNED NOT NULL DEFAULT 0',
            'verpflegung_notiz'       => "VARCHAR(255) NOT NULL DEFAULT ''",
        ] as $spalte => $art) {
            if (!ovb_column_exists($pdo, 'events', $spalte)) {
                $pdo->exec("ALTER TABLE events ADD COLUMN $spalte $art");
            }
        }
    }
    $merken('036_verpflegung');

    /* ---------- 037: Tagessatz statt dreier Einzelsaetze ---------- */
    if (!ovb_table_exists($pdo, 'verpflegung_saetze')) {
        $pdo->exec(<<<'SQL'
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
SQL);
        // Bisherige Einzelsaetze (falls schon eingetragen) als ersten Tagessatz uebernehmen
        $st = $pdo->prepare('SELECT skey, svalue FROM settings WHERE skey IN (?, ?, ?)');
        $st->execute(['verpflegung_satz_fruehstueck', 'verpflegung_satz_mittag', 'verpflegung_satz_abend']);
        $alt = ['verpflegung_satz_fruehstueck' => 0.0, 'verpflegung_satz_mittag' => 0.0, 'verpflegung_satz_abend' => 0.0];
        foreach ($st->fetchAll() as $r) {
            $alt[$r['skey']] = (float)str_replace(',', '.', (string)$r['svalue']);
        }
        $summe = array_sum($alt);
        if ($summe > 0) {
            $f = (int)round($alt['verpflegung_satz_fruehstueck'] / $summe * 100);
            $m = (int)round($alt['verpflegung_satz_mittag'] / $summe * 100);
            $pdo->prepare('INSERT INTO verpflegung_saetze (gueltig_von, tagessatz, anteil_fruehstueck, anteil_mittag, anteil_abend, notiz)
                           VALUES (?, ?, ?, ?, ?, ?)')
                ->execute([date('Y-01-01'), round($summe, 2), $f, $m, 100 - $f - $m, 'aus den bisherigen Einzelsaetzen']);
            $say('Verpflegung: bisherige Einzelsaetze als Tagessatz ' . number_format($summe, 2, ',', '.') . ' EUR uebernommen.');
        }
        $pdo->exec("DELETE FROM settings WHERE skey IN ('verpflegung_satz_fruehstueck', 'verpflegung_satz_mittag', 'verpflegung_satz_abend')");
    }
    $merken('037_tagessatz');

    /* ---------- 038: Mahlzeiten je Kalendertag ---------- */
    if (ovb_table_exists($pdo, 'events') && !ovb_column_exists($pdo, 'events', 'verpflegung_tage')) {
        $pdo->exec('ALTER TABLE events ADD COLUMN verpflegung_tage TEXT NULL AFTER verpflegung_notiz');
    }
    $merken('038_verpflegung_tage');

    /* ---------- 039: Zaehlerrollen (Unterzaehler, Solar) und Einspeiseverguetung ---------- */
    if (ovb_table_exists($pdo, 'meters')) {
        if (!ovb_column_exists($pdo, 'meters', 'rolle')) {
            $pdo->exec("ALTER TABLE meters ADD COLUMN rolle ENUM('bezug','unter','erzeugung','einspeisung') NOT NULL DEFAULT 'bezug' AFTER art");
        }
        if (!ovb_column_exists($pdo, 'meters', 'parent_id')) {
            $pdo->exec('ALTER TABLE meters ADD COLUMN parent_id INT UNSIGNED NULL AFTER rolle');
        }
        if (!ovb_constraint_exists($pdo, 'meters', 'fk_meter_parent')) {
            $pdo->exec('ALTER TABLE meters ADD CONSTRAINT fk_meter_parent FOREIGN KEY (parent_id) REFERENCES meters(id) ON DELETE SET NULL');
        }
    }
    if (ovb_table_exists($pdo, 'tariffs')) {
        $pdo->exec("ALTER TABLE tariffs MODIFY art ENUM('strom','gas','wasser','einspeisung') NOT NULL DEFAULT 'strom'");
    }
    $merken('039_zaehler_rollen');

    /* ---------- 040: Zweiter Faktor (TOTP) ---------- */
    foreach ([
        'totp_secret'  => "VARCHAR(64) NOT NULL DEFAULT '' AFTER must_change_pw",
        'totp_aktiv'   => 'TINYINT(1) NOT NULL DEFAULT 0 AFTER totp_secret',
        'totp_seit'    => 'DATETIME NULL AFTER totp_aktiv',
        'totp_letzter' => 'INT UNSIGNED NOT NULL DEFAULT 0 AFTER totp_seit',
        'totp_backup'  => 'TEXT NULL AFTER totp_letzter',
    ] as $spalte => $def) {
        if (!ovb_column_exists($pdo, 'users', $spalte)) {
            $pdo->exec("ALTER TABLE users ADD COLUMN $spalte $def");
        }
    }
    $merken('040_totp');

    /* ---------- 041: Stand einer Buchung (bezahlt, offen, geplant) ---------- */
    if (ovb_table_exists($pdo, 'expenses')) {
        if (!ovb_column_exists($pdo, 'expenses', 'status')) {
            $pdo->exec("ALTER TABLE expenses ADD COLUMN status ENUM('bezahlt','offen','geplant') NOT NULL DEFAULT 'bezahlt' AFTER bezahlt_am");
        }
        if (!ovb_index_exists($pdo, 'expenses', 'idx_exp_status')) {
            $pdo->exec('ALTER TABLE expenses ADD KEY idx_exp_status (jahr, status)');
        }
    }
    $merken('041_buchung_status');

    /* ---------- 042: Weg einer Einnahme (abgerechnet, gestellt, zugesagt) ---------- */
    if (ovb_table_exists($pdo, 'expenses')) {
        $pdo->exec("ALTER TABLE expenses MODIFY status ENUM('bezahlt','offen','geplant','abgerechnet','gestellt','zugesagt') NOT NULL DEFAULT 'bezahlt'");
        foreach ([
            'abgerechnet_am'     => 'DATE NULL AFTER status',
            'abgerechnet_betrag' => 'DECIMAL(12,2) NULL AFTER abgerechnet_am',
            'gestellt_am'        => 'DATE NULL AFTER abgerechnet_betrag',
            'gestellt_betrag'    => 'DECIMAL(12,2) NULL AFTER gestellt_am',
            'gestellt_nr'        => "VARCHAR(100) NOT NULL DEFAULT '' AFTER gestellt_betrag",
            'zugesagt_am'        => 'DATE NULL AFTER gestellt_nr',
            'zugesagt_betrag'    => 'DECIMAL(12,2) NULL AFTER zugesagt_am',
        ] as $spalte => $def) {
            if (!ovb_column_exists($pdo, 'expenses', $spalte)) {
                $pdo->exec("ALTER TABLE expenses ADD COLUMN $spalte $def");
            }
        }
        // Bisher „offen" bei Einnahmen hiess: Rechnung gestellt
        $pdo->exec("UPDATE expenses SET status = 'gestellt', gestellt_am = COALESCE(gestellt_am, datum)
                    WHERE art = 'einnahme' AND status = 'offen'");
    }
    $merken('042_einnahme_stufen');

    /* ---------- 043: Stichtag des Jahresbudgets ---------- */
    if (ovb_table_exists($pdo, 'budget_years') && !ovb_column_exists($pdo, 'budget_years', 'stichtag')) {
        $pdo->exec('ALTER TABLE budget_years ADD COLUMN stichtag DATE NULL AFTER is_active');
    }
    $merken('043_budget_stichtag');

    /* ---------- 044: Haushaltsjahr automatisch (0 = Kalenderjahr) ---------- */
    if (ovb_table_exists($pdo, 'settings')) {
        $pdo->exec("UPDATE settings SET svalue = '0' WHERE skey = 'haushaltsjahr' AND svalue = '2026'");
    }
    $merken('044_haushaltsjahr_automatisch');

    /* ---------- 045: Kalender ---------- */
    if (!ovb_table_exists($pdo, 'calendar_entries')) {
        $pdo->exec("CREATE TABLE calendar_entries (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            titel VARCHAR(200) NOT NULL,
            beschreibung TEXT NULL,
            ort VARCHAR(150) NOT NULL DEFAULT '',
            beginn DATETIME NOT NULL,
            ende DATETIME NULL,
            ganztag TINYINT(1) NOT NULL DEFAULT 0,
            ziel ENUM('ov','fachgruppe','funktion','user') NOT NULL DEFAULT 'user',
            ziel_id INT UNSIGNED NULL,
            farbe VARCHAR(7) NOT NULL DEFAULT '',
            created_by INT UNSIGNED NULL,
            updated_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_cal_beginn (beginn),
            KEY idx_cal_ziel (ziel, ziel_id),
            CONSTRAINT fk_cal_cb FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_cal_ub FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    if (!ovb_table_exists($pdo, 'calendar_ha')) {
        $pdo->exec("CREATE TABLE calendar_ha (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            entity_id VARCHAR(120) NOT NULL,
            kalender_name VARCHAR(100) NOT NULL DEFAULT '',
            uid VARCHAR(190) NOT NULL DEFAULT '',
            titel VARCHAR(200) NOT NULL,
            beschreibung TEXT NULL,
            ort VARCHAR(150) NOT NULL DEFAULT '',
            beginn DATETIME NOT NULL,
            ende DATETIME NULL,
            ganztag TINYINT(1) NOT NULL DEFAULT 0,
            PRIMARY KEY (id),
            KEY idx_calha_beginn (beginn),
            KEY idx_calha_entity (entity_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    $merken('045_kalender');

    /* ---------- 046: Bestellungen und Buchungen mit mehreren Bezuegen ---------- */
    if (!ovb_table_exists($pdo, 'bestellungen')) {
        $pdo->exec("CREATE TABLE bestellungen (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            nummer VARCHAR(30) NOT NULL,
            lieferant VARCHAR(150) NOT NULL DEFAULT '',
            bestellt_am DATE NOT NULL,
            bestell_nr VARCHAR(100) NOT NULL DEFAULT '',
            status ENUM('bestellt','geliefert','abgerechnet','storniert') NOT NULL DEFAULT 'bestellt',
            notiz TEXT NULL,
            created_by INT UNSIGNED NULL,
            updated_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uq_bestellung_nummer (nummer),
            KEY idx_bestellung_status (status, bestellt_am),
            CONSTRAINT fk_best_cb FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_best_ub FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    if (!ovb_table_exists($pdo, 'bestellung_wuensche')) {
        $pdo->exec("CREATE TABLE bestellung_wuensche (
            bestellung_id INT UNSIGNED NOT NULL,
            wish_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (bestellung_id, wish_id),
            KEY idx_bw_wish (wish_id),
            CONSTRAINT fk_bw_best FOREIGN KEY (bestellung_id) REFERENCES bestellungen(id) ON DELETE CASCADE,
            CONSTRAINT fk_bw_wish FOREIGN KEY (wish_id) REFERENCES wishes(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    if (!ovb_table_exists($pdo, 'expense_links')) {
        $pdo->exec("CREATE TABLE expense_links (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            expense_id INT UNSIGNED NOT NULL,
            typ ENUM('wish','vehicle') NOT NULL,
            ziel_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_link (expense_id, typ, ziel_id),
            KEY idx_link_ziel (typ, ziel_id),
            CONSTRAINT fk_link_exp FOREIGN KEY (expense_id) REFERENCES expenses(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        // Bisherige Einzelbezuege uebernehmen
        $pdo->exec("INSERT IGNORE INTO expense_links (expense_id, typ, ziel_id)
                    SELECT id, 'wish', wish_id FROM expenses WHERE wish_id IS NOT NULL");
    }
    if (ovb_table_exists($pdo, 'expenses') && !ovb_column_exists($pdo, 'expenses', 'bestellung_id')) {
        $pdo->exec('ALTER TABLE expenses ADD COLUMN bestellung_id INT UNSIGNED NULL AFTER event_id');
    }
    if (ovb_table_exists($pdo, 'expenses') && !ovb_constraint_exists($pdo, 'expenses', 'fk_exp_best')) {
        $pdo->exec('ALTER TABLE expenses ADD CONSTRAINT fk_exp_best FOREIGN KEY (bestellung_id) REFERENCES bestellungen(id) ON DELETE SET NULL');
    }
    $merken('046_bestellungen');

    /* ---------- 047: Bezuege der Tagesordnungspunkte ---------- */
    if (!ovb_table_exists($pdo, 'tp_links')) {
        $pdo->exec("CREATE TABLE tp_links (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            tp_id INT UNSIGNED NOT NULL,
            typ ENUM('termin','vehicle','radio') NOT NULL,
            ziel_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uq_tp_link (tp_id, typ, ziel_id),
            KEY idx_tp_link_ziel (typ, ziel_id),
            CONSTRAINT fk_tpl_tp FOREIGN KEY (tp_id) REFERENCES talking_points(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    $merken('047_tp_links');

    /* ---------- 048/049: Bezug zu Veranstaltungen und Budget (ziel_id = Haushaltsjahr) ---------- */
    // Beide Schritte setzen die Werteliste in einem Rutsch – robust gegen Zeilen mit unbekanntem Wert,
    // an denen ein MODIFY im strengen Modus scheiterte (Neustart-Schleife in 2.1.4/2.1.5).
    if (ovb_table_exists($pdo, 'tp_links')) {
        $weg = ovb_enum_setzen($pdo, 'tp_links', 'typ', ['termin', 'event', 'vehicle', 'radio', 'budget']);
        if ($weg > 0) {
            $say(sprintf('tp_links: %d Bezug/Bezüge mit unbekanntem Typ entfernt.', $weg));
        }
    }
    $merken('048_tp_links_event');
    $merken('049_tp_links_budget');

    /* ---------- 050: Stell- und Lagerplaetze ---------- */
    if (!ovb_table_exists($pdo, 'standorte')) {
        $pdo->exec("CREATE TABLE standorte (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            parent_id INT UNSIGNED NULL,
            typ ENUM('gebaeude','halle','hof','stockwerk','raum','stellplatz','hofstellplatz','schrank','regal') NOT NULL DEFAULT 'raum',
            name VARCHAR(120) NOT NULL,
            kurz VARCHAR(30) NOT NULL DEFAULT '',
            notiz TEXT NULL,
            sort_order INT NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_by INT UNSIGNED NULL,
            updated_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_standort_parent (parent_id, sort_order),
            CONSTRAINT fk_standort_parent FOREIGN KEY (parent_id) REFERENCES standorte(id) ON DELETE SET NULL,
            CONSTRAINT fk_standort_cb FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
            CONSTRAINT fk_standort_ub FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    $merken('050_standorte');

    /* ---------- 051: Lage und Bilder der Stell- und Lagerplaetze ---------- */
    if (ovb_table_exists($pdo, 'standorte')) {
        foreach ([
            'geo_lat'         => 'DECIMAL(9,6) NULL AFTER notiz',
            'geo_lng'         => 'DECIMAL(9,6) NULL AFTER geo_lat',
            'geo_genauigkeit' => 'DECIMAL(8,1) NULL AFTER geo_lng',
            'geo_quelle'      => "ENUM('geraet','mensch') NULL AFTER geo_genauigkeit",
            'geo_at'          => 'DATETIME NULL AFTER geo_quelle',
        ] as $spalte => $def) {
            if (!ovb_column_exists($pdo, 'standorte', $spalte)) {
                $pdo->exec("ALTER TABLE standorte ADD COLUMN $spalte $def");
            }
        }
    }
    if (!ovb_table_exists($pdo, 'standort_bilder')) {
        $pdo->exec("CREATE TABLE standort_bilder (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            standort_id INT UNSIGNED NOT NULL,
            titel VARCHAR(200) NOT NULL DEFAULT '',
            orig_name VARCHAR(255) NOT NULL DEFAULT '',
            stored_name VARCHAR(120) NOT NULL,
            thumb_name VARCHAR(120) NULL,
            mime VARCHAR(100) NOT NULL DEFAULT '',
            size_bytes INT UNSIGNED NOT NULL DEFAULT 0,
            is_cover TINYINT(1) NOT NULL DEFAULT 0,
            uploaded_by INT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_sb_standort (standort_id, is_cover),
            CONSTRAINT fk_sb_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE CASCADE,
            CONSTRAINT fk_sb_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    $merken('051_standort_lage_bilder');

    /* ---------- 052: Standard-Stellplatz je Fahrzeug ---------- */
    if (ovb_table_exists($pdo, 'vehicles') && ovb_table_exists($pdo, 'standorte')) {
        if (!ovb_column_exists($pdo, 'vehicles', 'standort_id')) {
            $pdo->exec('ALTER TABLE vehicles ADD COLUMN standort_id INT UNSIGNED NULL AFTER standort');
        }
        if (!ovb_constraint_exists($pdo, 'vehicles', 'fk_fz_standort')) {
            $pdo->exec('ALTER TABLE vehicles ADD CONSTRAINT fk_fz_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE SET NULL');
        }
    }
    $merken('052_fahrzeug_stellplatz');

    /* ---------- 053: Zaehler am Platz ---------- */
    if (ovb_table_exists($pdo, 'meters') && ovb_table_exists($pdo, 'standorte')) {
        if (!ovb_column_exists($pdo, 'meters', 'standort_id')) {
            $pdo->exec('ALTER TABLE meters ADD COLUMN standort_id INT UNSIGNED NULL AFTER standort');
        }
        if (!ovb_constraint_exists($pdo, 'meters', 'fk_meter_standort')) {
            $pdo->exec('ALTER TABLE meters ADD CONSTRAINT fk_meter_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE SET NULL');
        }
    }
    $merken('053_zaehler_standort');

    /* ---------- 054: Zaehler misst einen Bereich ---------- */
    if (ovb_table_exists($pdo, 'meters') && ovb_table_exists($pdo, 'standorte')) {
        if (!ovb_column_exists($pdo, 'meters', 'bereich_id')) {
            $pdo->exec('ALTER TABLE meters ADD COLUMN bereich_id INT UNSIGNED NULL AFTER standort_id');
            // Was bisher „Platz" war, war meist der versorgte Bereich – uebernehmen, der Zaehlerplatz wird neu gesetzt
            $pdo->exec('UPDATE meters SET bereich_id = standort_id WHERE bereich_id IS NULL AND standort_id IS NOT NULL');
        }
        if (!ovb_constraint_exists($pdo, 'meters', 'fk_meter_bereich')) {
            $pdo->exec('ALTER TABLE meters ADD CONSTRAINT fk_meter_bereich FOREIGN KEY (bereich_id) REFERENCES standorte(id) ON DELETE SET NULL');
        }
    }
    $merken('054_zaehler_bereich');

    /* ---------- 055: Funkgeraete und Gruppen am Platz ---------- */
    if (ovb_table_exists($pdo, 'standorte')) {
        if (ovb_table_exists($pdo, 'radio_groups')) {
            if (!ovb_column_exists($pdo, 'radio_groups', 'standort_id')) {
                $pdo->exec('ALTER TABLE radio_groups ADD COLUMN standort_id INT UNSIGNED NULL AFTER lagerort');
            }
            if (!ovb_constraint_exists($pdo, 'radio_groups', 'fk_gruppe_standort')) {
                $pdo->exec('ALTER TABLE radio_groups ADD CONSTRAINT fk_gruppe_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE SET NULL');
            }
        }
        if (ovb_table_exists($pdo, 'radios')) {
            if (!ovb_column_exists($pdo, 'radios', 'standort_id')) {
                $pdo->exec('ALTER TABLE radios ADD COLUMN standort_id INT UNSIGNED NULL AFTER standort');
            }
            if (!ovb_constraint_exists($pdo, 'radios', 'fk_funk_standort')) {
                $pdo->exec('ALTER TABLE radios ADD CONSTRAINT fk_funk_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE SET NULL');
            }
        }
    }
    $merken('055_funk_standort');

    /* ---------- 056: Hallenplan ---------- */
    if (ovb_table_exists($pdo, 'standorte')) {
        if (!ovb_column_exists($pdo, 'standorte', 'plan_bild_id')) {
            $pdo->exec('ALTER TABLE standorte ADD COLUMN plan_bild_id INT UNSIGNED NULL AFTER sort_order');
        }
        if (!ovb_column_exists($pdo, 'standorte', 'plan_x')) {
            $pdo->exec('ALTER TABLE standorte ADD COLUMN plan_x DECIMAL(5,2) NULL AFTER plan_bild_id');
            $pdo->exec('ALTER TABLE standorte ADD COLUMN plan_y DECIMAL(5,2) NULL AFTER plan_x');
        }
        if (ovb_table_exists($pdo, 'standort_bilder') && !ovb_constraint_exists($pdo, 'standorte', 'fk_standort_plan')) {
            $pdo->exec('ALTER TABLE standorte ADD CONSTRAINT fk_standort_plan FOREIGN KEY (plan_bild_id) REFERENCES standort_bilder(id) ON DELETE SET NULL');
        }
    }
    $merken('056_hallenplan');

    /* ---------- 057: Objektkonten ---------- */
    if (!ovb_table_exists($pdo, 'objektkonten')) {
        $pdo->exec("CREATE TABLE objektkonten (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    if (ovb_table_exists($pdo, 'list_items') && !ovb_column_exists($pdo, 'list_items', 'objektkonto_id')) {
        $pdo->exec('ALTER TABLE list_items ADD COLUMN objektkonto_id INT UNSIGNED NULL AFTER is_final');
    }
    if (ovb_table_exists($pdo, 'list_items') && !ovb_constraint_exists($pdo, 'list_items', 'fk_list_objektkonto')) {
        $pdo->exec('ALTER TABLE list_items ADD CONSTRAINT fk_list_objektkonto FOREIGN KEY (objektkonto_id) REFERENCES objektkonten(id) ON DELETE SET NULL');
    }
    $merken('057_objektkonten');

    /* ---------- 058: Auslagen von Helfern ---------- */
    if (ovb_table_exists($pdo, 'expenses')) {
        if (!ovb_column_exists($pdo, 'expenses', 'ausgelegt_von')) {
            $pdo->exec('ALTER TABLE expenses ADD COLUMN ausgelegt_von INT UNSIGNED NULL AFTER bezahlt_am');
            $pdo->exec("ALTER TABLE expenses ADD COLUMN ausgelegt_name VARCHAR(100) NOT NULL DEFAULT '' AFTER ausgelegt_von");
            $pdo->exec('ALTER TABLE expenses ADD COLUMN erstattet_am DATE NULL AFTER ausgelegt_name');
        }
        if (!ovb_constraint_exists($pdo, 'expenses', 'fk_exp_auslage')) {
            $pdo->exec('ALTER TABLE expenses ADD CONSTRAINT fk_exp_auslage FOREIGN KEY (ausgelegt_von) REFERENCES users(id) ON DELETE SET NULL');
        }
    }
    $merken('058_auslagen');

    /* ---------- 059: Auslage in Stufen (an die Regionalstelle weitergegeben) ---------- */
    if (ovb_table_exists($pdo, 'expenses') && !ovb_column_exists($pdo, 'expenses', 'weitergegeben_am')) {
        $pdo->exec('ALTER TABLE expenses ADD COLUMN weitergegeben_am DATE NULL AFTER ausgelegt_name');
    }
    $merken('059_auslage_stufen');

    /* ---------- 060: Termine mit Fahrzeugen und Platz ---------- */
    if (ovb_table_exists($pdo, 'calendar_entries')) {
        if (!ovb_column_exists($pdo, 'calendar_entries', 'standort_id')) {
            $pdo->exec('ALTER TABLE calendar_entries ADD COLUMN standort_id INT UNSIGNED NULL AFTER ort');
        }
        if (ovb_table_exists($pdo, 'standorte') && !ovb_constraint_exists($pdo, 'calendar_entries', 'fk_cal_standort')) {
            $pdo->exec('ALTER TABLE calendar_entries ADD CONSTRAINT fk_cal_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE SET NULL');
        }
        if (ovb_table_exists($pdo, 'vehicles') && !ovb_table_exists($pdo, 'calendar_vehicles')) {
            $pdo->exec('CREATE TABLE calendar_vehicles (
                entry_id    INT UNSIGNED NOT NULL,
                vehicle_id  INT UNSIGNED NOT NULL,
                PRIMARY KEY (entry_id, vehicle_id),
                KEY idx_cv_vehicle (vehicle_id),
                CONSTRAINT fk_cv_entry   FOREIGN KEY (entry_id)   REFERENCES calendar_entries(id) ON DELETE CASCADE,
                CONSTRAINT fk_cv_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)         ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
        }
    }
    $merken('060_termin_fahrzeuge');

    /* ---------- 061: mehrere Standorte je Termin und Veranstaltung ---------- */
    if (ovb_table_exists($pdo, 'standorte')) {
        if (ovb_table_exists($pdo, 'calendar_entries') && !ovb_table_exists($pdo, 'calendar_standorte')) {
            $pdo->exec("CREATE TABLE calendar_standorte (
                entry_id    INT UNSIGNED NOT NULL,
                standort_id INT UNSIGNED NOT NULL,
                PRIMARY KEY (entry_id, standort_id),
                KEY idx_cs_standort (standort_id),
                CONSTRAINT fk_cs_ziel     FOREIGN KEY (entry_id)    REFERENCES calendar_entries(id) ON DELETE CASCADE,
                CONSTRAINT fk_cs_standort FOREIGN KEY (standort_id) REFERENCES standorte(id)        ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
            // Den bisherigen einzelnen Platz (2.1.22.0) mitnehmen
            if (ovb_column_exists($pdo, 'calendar_entries', 'standort_id')) {
                $pdo->exec('INSERT IGNORE INTO calendar_standorte (entry_id, standort_id)
                            SELECT id, standort_id FROM calendar_entries WHERE standort_id IS NOT NULL');
            }
        }
        if (ovb_constraint_exists($pdo, 'calendar_entries', 'fk_cal_standort')) {
            $pdo->exec('ALTER TABLE calendar_entries DROP FOREIGN KEY fk_cal_standort');
        }
        if (ovb_column_exists($pdo, 'calendar_entries', 'standort_id')) {
            $pdo->exec('ALTER TABLE calendar_entries DROP COLUMN standort_id');
        }
        if (ovb_table_exists($pdo, 'events') && !ovb_table_exists($pdo, 'event_standorte')) {
            $pdo->exec("CREATE TABLE event_standorte (
                event_id    INT UNSIGNED NOT NULL,
                standort_id INT UNSIGNED NOT NULL,
                PRIMARY KEY (event_id, standort_id),
                KEY idx_es_standort (standort_id),
                CONSTRAINT fk_es_ziel     FOREIGN KEY (event_id)    REFERENCES events(id)    ON DELETE CASCADE,
                CONSTRAINT fk_es_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }
    }
    $merken('061_mehrere_standorte');

    /* ---------- 062: mehrere Fachgruppen je Termin ---------- */
    if (ovb_table_exists($pdo, 'calendar_entries') && !ovb_table_exists($pdo, 'calendar_fachgruppen')) {
        $pdo->exec("CREATE TABLE calendar_fachgruppen (
            entry_id      INT UNSIGNED NOT NULL,
            fachgruppe_id INT UNSIGNED NOT NULL,
            PRIMARY KEY (entry_id, fachgruppe_id),
            KEY idx_cf_fachgruppe (fachgruppe_id),
            CONSTRAINT fk_cf_ziel       FOREIGN KEY (entry_id)      REFERENCES calendar_entries(id) ON DELETE CASCADE,
            CONSTRAINT fk_cf_fachgruppe FOREIGN KEY (fachgruppe_id) REFERENCES list_items(id)       ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    $merken('062_termin_fachgruppen');

    /* ---------- 063: Dateien an Terminen ---------- */
    if (ovb_table_exists($pdo, 'calendar_entries') && !ovb_table_exists($pdo, 'calendar_files')) {
        $pdo->exec("CREATE TABLE calendar_files (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    $merken('063_termin_dateien');

    /* ---------- 064: Werkstatttermine (Termin <-> Instandsetzungsauftrag) ---------- */
    if (ovb_table_exists($pdo, 'calendar_entries') && ovb_table_exists($pdo, 'vehicle_orders') && !ovb_table_exists($pdo, 'calendar_auftraege')) {
        $pdo->exec('CREATE TABLE calendar_auftraege (
            entry_id  INT UNSIGNED NOT NULL,
            order_id  INT UNSIGNED NOT NULL,
            PRIMARY KEY (entry_id, order_id),
            KEY idx_ca_order (order_id),
            CONSTRAINT fk_ca_entry FOREIGN KEY (entry_id) REFERENCES calendar_entries(id) ON DELETE CASCADE,
            CONSTRAINT fk_ca_order FOREIGN KEY (order_id) REFERENCES vehicle_orders(id)   ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }
    $merken('064_werkstatttermine');

    /* ---------- 065: Kontakte am Termin ---------- */
    if (ovb_table_exists($pdo, 'calendar_entries') && ovb_table_exists($pdo, 'contacts') && !ovb_table_exists($pdo, 'calendar_kontakte')) {
        $pdo->exec('CREATE TABLE calendar_kontakte (
            entry_id    INT UNSIGNED NOT NULL,
            contact_id  INT UNSIGNED NOT NULL,
            PRIMARY KEY (entry_id, contact_id),
            KEY idx_ck_contact (contact_id),
            CONSTRAINT fk_ck_entry   FOREIGN KEY (entry_id)   REFERENCES calendar_entries(id) ON DELETE CASCADE,
            CONSTRAINT fk_ck_contact FOREIGN KEY (contact_id) REFERENCES contacts(id)         ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }
    $merken('065_termin_kontakte');

    /* ---------- 066: Transportkapazitaet der Fahrzeuge ---------- */
    if (ovb_table_exists($pdo, 'vehicles') && !ovb_column_exists($pdo, 'vehicles', 'sitzplaetze')) {
        $pdo->exec('ALTER TABLE vehicles ADD COLUMN sitzplaetze SMALLINT UNSIGNED NULL AFTER betriebsstunden');
        $pdo->exec('ALTER TABLE vehicles ADD COLUMN zuladung_kg INT UNSIGNED NULL AFTER sitzplaetze');
    }
    $merken('066_kapazitaet');

    /* ---------- 067: THW-Kontakte (Dienststellen, Funktionspostfaecher) ---------- */
    if (!ovb_table_exists($pdo, 'thw_dienststellen')) {
        $pdo->exec("CREATE TABLE thw_dienststellen (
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    if (!ovb_table_exists($pdo, 'thw_postfaecher')) {
        $pdo->exec("CREATE TABLE thw_postfaecher (
            id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
            dienststelle_id  INT UNSIGNED NULL,
            name             VARCHAR(150) NOT NULL,
            email            VARCHAR(150) NOT NULL,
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    $merken('067_thw_kontakte');

    /* ---------- 068: Termine mit THW-Dienststellen ---------- */
    if (ovb_table_exists($pdo, 'calendar_entries') && ovb_table_exists($pdo, 'thw_dienststellen') && !ovb_table_exists($pdo, 'calendar_dienststellen')) {
        $pdo->exec('CREATE TABLE calendar_dienststellen (
            entry_id         INT UNSIGNED NOT NULL,
            dienststelle_id  INT UNSIGNED NOT NULL,
            PRIMARY KEY (entry_id, dienststelle_id),
            KEY idx_cd_dst (dienststelle_id),
            CONSTRAINT fk_cd_entry FOREIGN KEY (entry_id)        REFERENCES calendar_entries(id)  ON DELETE CASCADE,
            CONSTRAINT fk_cd_dst   FOREIGN KEY (dienststelle_id) REFERENCES thw_dienststellen(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }
    $merken('068_termin_dienststellen');

    /* ---------- 069: Kontakte an THW-Dienststellen ---------- */
    if (ovb_table_exists($pdo, 'thw_dienststellen') && ovb_table_exists($pdo, 'contacts') && !ovb_table_exists($pdo, 'thw_dienststelle_kontakte')) {
        $pdo->exec('CREATE TABLE thw_dienststelle_kontakte (
            dienststelle_id  INT UNSIGNED NOT NULL,
            contact_id       INT UNSIGNED NOT NULL,
            PRIMARY KEY (dienststelle_id, contact_id),
            KEY idx_tdk_contact (contact_id),
            CONSTRAINT fk_tdk_dst     FOREIGN KEY (dienststelle_id) REFERENCES thw_dienststellen(id) ON DELETE CASCADE,
            CONSTRAINT fk_tdk_contact FOREIGN KEY (contact_id)      REFERENCES contacts(id)          ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    }
    $merken('069_thw_kontakte_link');

    /* ---------- 070: Traegerfahrzeug (Boot auf Anhaenger) ---------- */
    if (ovb_table_exists($pdo, 'vehicles')) {
        if (!ovb_column_exists($pdo, 'vehicles', 'traeger_id')) {
            $pdo->exec('ALTER TABLE vehicles ADD COLUMN traeger_id INT UNSIGNED NULL AFTER zuladung_kg');
        }
        if (!ovb_constraint_exists($pdo, 'vehicles', 'fk_fz_traeger')) {
            $pdo->exec('ALTER TABLE vehicles ADD CONSTRAINT fk_fz_traeger FOREIGN KEY (traeger_id) REFERENCES vehicles(id) ON DELETE SET NULL');
        }
    }
    $merken('070_traeger');

    /* ---------- 071: KI-Auswertung der Dateien (Ollama) ---------- */
    if (!ovb_table_exists($pdo, 'ki_auftraege')) {
        $pdo->exec("CREATE TABLE ki_auftraege (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (!ovb_table_exists($pdo, 'datei_ki')) {
        $pdo->exec("CREATE TABLE datei_ki (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    $merken('071_ki');

    /* ---------- 072: Entfernungen (!! TEST !!) ---------- */
    if (!ovb_table_exists($pdo, 'geo_adressen')) {
        $pdo->exec("CREATE TABLE geo_adressen (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (!ovb_table_exists($pdo, 'geo_routen')) {
        $pdo->exec("CREATE TABLE geo_routen (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    $merken('072_geo');

    /* ---------- 073: Fahrzeuge je Veranstaltung ---------- */
    if (!ovb_table_exists($pdo, 'event_vehicles') && ovb_table_exists($pdo, 'events') && ovb_table_exists($pdo, 'vehicles')) {
        $pdo->exec("CREATE TABLE event_vehicles (
  event_id    INT UNSIGNED NOT NULL,
  vehicle_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (event_id, vehicle_id),
  KEY idx_ev_vehicle (vehicle_id),
  CONSTRAINT fk_ev_event   FOREIGN KEY (event_id)   REFERENCES events(id)   ON DELETE CASCADE,
  CONSTRAINT fk_ev_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    $merken('073_event_fahrzeuge');

    /* ---------- 074: Besprechungen über mehrere Tage, Fahrzeuge je Besprechung ---------- */
    if (ovb_table_exists($pdo, 'meetings') && !ovb_column_exists($pdo, 'meetings', 'ende_datum')) {
        $pdo->exec('ALTER TABLE meetings ADD COLUMN ende_datum DATE NULL AFTER ende');
    }
    if (!ovb_table_exists($pdo, 'meeting_vehicles') && ovb_table_exists($pdo, 'meetings') && ovb_table_exists($pdo, 'vehicles')) {
        $pdo->exec("CREATE TABLE meeting_vehicles (
  meeting_id  INT UNSIGNED NOT NULL,
  vehicle_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (meeting_id, vehicle_id),
  KEY idx_mv_vehicle (vehicle_id),
  CONSTRAINT fk_mv_meeting FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
  CONSTRAINT fk_mv_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    $merken('074_besprechung_tage_fahrzeuge');

    /* ---------- 075: Besprechung online, in der Unterkunft oder außer Haus ---------- */
    if (ovb_table_exists($pdo, 'meetings') && !ovb_column_exists($pdo, 'meetings', 'treffen')) {
        $pdo->exec("ALTER TABLE meetings ADD COLUMN treffen ENUM('inhaus','online','ausserhaus') NOT NULL DEFAULT 'inhaus' AFTER ort, ADD COLUMN link VARCHAR(500) NOT NULL DEFAULT '' AFTER treffen");
    }
    $merken('075_besprechung_treffen');

    /* ---------- 076: zentrale Rufnummern bei den Funktionspostfächern ---------- */
    if (ovb_table_exists($pdo, 'thw_postfaecher') && !ovb_column_exists($pdo, 'thw_postfaecher', 'telefon')) {
        $pdo->exec("ALTER TABLE thw_postfaecher MODIFY email VARCHAR(150) NOT NULL DEFAULT '', ADD COLUMN telefon VARCHAR(40) NOT NULL DEFAULT '' AFTER email");
    }
    $merken('076_postfach_telefon');

    /* ---------- 077: STAN als Dokumentenpaket in Versionen ---------- */
    if (!ovb_table_exists($pdo, 'stan_versionen')) {
        $pdo->exec("CREATE TABLE stan_versionen (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (!ovb_table_exists($pdo, 'stan_dateien')) {
        $pdo->exec("CREATE TABLE stan_dateien (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  version_id   INT UNSIGNED NOT NULL,
  pfad         VARCHAR(500) NOT NULL,
  name         VARCHAR(255) NOT NULL,
  stored_name  VARCHAR(255) NOT NULL,
  mime         VARCHAR(120) NOT NULL DEFAULT '',
  size_bytes   BIGINT UNSIGNED NOT NULL DEFAULT 0,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_stan_version (version_id),
  CONSTRAINT fk_stan_version FOREIGN KEY (version_id) REFERENCES stan_versionen(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    $merken('077_stan');

    /* ---------- 078: STAN durchsuchbar – Volltext je Datei ---------- */
    if (ovb_table_exists($pdo, 'stan_dateien') && !ovb_column_exists($pdo, 'stan_dateien', 'text')) {
        $pdo->exec('ALTER TABLE stan_dateien ADD COLUMN text MEDIUMTEXT NULL AFTER size_bytes');
    }
    $merken('078_stan_text');

    /* ---------- 079: Hochrechnung je Kategorie ---------- */
    if (!ovb_table_exists($pdo, 'budget_prognosen')) {
        $pdo->exec("CREATE TABLE budget_prognosen (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  jahr          SMALLINT      NOT NULL,
  -- 0 = Buchungen ohne Kategorie; kein Fremdschluessel, damit die Einstellung eine geloeschte Kategorie ueberlebt
  kategorie_id  INT UNSIGNED  NOT NULL DEFAULT 0,
  art           ENUM('auto','fest','aus') NOT NULL DEFAULT 'auto',
  betrag_monat  DECIMAL(12,2) NOT NULL DEFAULT 0,
  notiz         VARCHAR(200)  NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_prognose (jahr, kategorie_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    $merken('079_prognose');

    /* ---------- 080: wiederkehrende Rechnungen an der Ausgabe ---------- */
    if (ovb_table_exists($pdo, 'expenses') && !ovb_column_exists($pdo, 'expenses', 'wiederkehrend')) {
        $pdo->exec("ALTER TABLE expenses ADD COLUMN wiederkehrend ENUM('','monatlich','vierteljaehrlich','jaehrlich') NOT NULL DEFAULT '' AFTER referenz");
    }
    $merken('080_wiederkehrend');

    /* ---------- 081: Abstimmungen ---------- */
    if (ovb_table_exists($pdo, 'connectors') && !ovb_column_exists($pdo, 'connectors', 'fuer_umfragen')) {
        $pdo->exec('ALTER TABLE connectors ADD COLUMN fuer_umfragen TINYINT(1) NOT NULL DEFAULT 0 AFTER fuer_verbrauch');
    }
    if (!ovb_table_exists($pdo, 'umfragen')) {
        $pdo->exec("CREATE TABLE umfragen (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  titel         VARCHAR(200)  NOT NULL,
  beschreibung  TEXT          NULL,
  code          VARCHAR(16)   NOT NULL,
  connector_id  INT UNSIGNED  NULL,
  status        ENUM('entwurf','offen','geschlossen') NOT NULL DEFAULT 'entwurf',
  beginn        DATETIME      NULL,
  ende          DATETIME      NOT NULL,
  name_feld     TINYINT(1)    NOT NULL DEFAULT 0,
  dank          VARCHAR(500)  NOT NULL DEFAULT '',
  seiten        MEDIUMTEXT    NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (!ovb_table_exists($pdo, 'umfrage_antworten')) {
        $pdo->exec("CREATE TABLE umfrage_antworten (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  umfrage_id    INT UNSIGNED  NOT NULL,
  ts            DATETIME      NOT NULL,
  name          VARCHAR(60)   NOT NULL DEFAULT '',
  daten         MEDIUMTEXT    NOT NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_umfrage_antwort (umfrage_id, ts),
  CONSTRAINT fk_umfrage_antwort FOREIGN KEY (umfrage_id) REFERENCES umfragen(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    $merken('081_umfragen');

    /* ---------- 082: Bericht per E-Mail an den Abstimmungen ---------- */
    if (ovb_table_exists($pdo, 'umfragen') && !ovb_column_exists($pdo, 'umfragen', 'bericht_rhythmus')) {
        $pdo->exec("ALTER TABLE umfragen
            ADD COLUMN bericht_rhythmus ENUM('','taeglich','woechentlich','ende') NOT NULL DEFAULT '' AFTER seiten,
            ADD COLUMN bericht_kontakt_id INT UNSIGNED NULL AFTER bericht_rhythmus,
            ADD COLUMN bericht_ki TINYINT(1) NOT NULL DEFAULT 0 AFTER bericht_kontakt_id,
            ADD COLUMN bericht_zuletzt DATETIME NULL AFTER bericht_ki,
            ADD COLUMN bericht_ende_am DATETIME NULL AFTER bericht_zuletzt");
    }
    $merken('082_umfrage_bericht');

    /* ---------- 083: mehrere Empfänger je Bericht ---------- */
    if (!ovb_table_exists($pdo, 'umfrage_empfaenger')) {
        $pdo->exec("CREATE TABLE umfrage_empfaenger (
  umfrage_id    INT UNSIGNED  NOT NULL,
  contact_id    INT UNSIGNED  NOT NULL,
  PRIMARY KEY (umfrage_id, contact_id),
  CONSTRAINT fk_umfrage_empf_umfrage FOREIGN KEY (umfrage_id) REFERENCES umfragen(id) ON DELETE CASCADE,
  CONSTRAINT fk_umfrage_empf_kontakt FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (ovb_table_exists($pdo, 'umfragen') && ovb_column_exists($pdo, 'umfragen', 'bericht_kontakt_id')) {
        // Den bisherigen einen Kontakt in die Liste übernehmen, dann die Spalte weg
        $pdo->exec('INSERT IGNORE INTO umfrage_empfaenger (umfrage_id, contact_id)
                    SELECT u.id, u.bericht_kontakt_id FROM umfragen u JOIN contacts c ON c.id = u.bericht_kontakt_id
                    WHERE u.bericht_kontakt_id IS NOT NULL');
        $pdo->exec('ALTER TABLE umfragen DROP COLUMN bericht_kontakt_id');
    }
    $merken('083_umfrage_empfaenger');

    /* ---------- 084: Getränke ---------- */
    if (ovb_table_exists($pdo, 'connectors') && !ovb_column_exists($pdo, 'connectors', 'fuer_getraenke')) {
        $pdo->exec('ALTER TABLE connectors ADD COLUMN fuer_getraenke TINYINT(1) NOT NULL DEFAULT 0 AFTER fuer_umfragen');
    }
    if (ovb_table_exists($pdo, 'standorte') && !ovb_column_exists($pdo, 'standorte', 'getraenke_qr_token')) {
        $pdo->exec("ALTER TABLE standorte
            ADD COLUMN getraenke_qr_token VARCHAR(80) NOT NULL DEFAULT '' AFTER plan_y,
            ADD COLUMN getraenke_qr_connector_id INT UNSIGNED NULL AFTER getraenke_qr_token");
    }
    if (!ovb_table_exists($pdo, 'getraenke')) {
        $pdo->exec("CREATE TABLE getraenke (
  id             INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name           VARCHAR(100)  NOT NULL,
  lieferant_id   INT UNSIGNED  NULL,
  gebinde        VARCHAR(60)   NOT NULL DEFAULT 'Kasten',
  preis          DECIMAL(10,2) NOT NULL DEFAULT 0,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (!ovb_table_exists($pdo, 'getraenke_bestand')) {
        $pdo->exec("CREATE TABLE getraenke_bestand (
  getraenk_id   INT UNSIGNED  NOT NULL,
  standort_id   INT UNSIGNED  NOT NULL,
  anzahl        INT           NOT NULL DEFAULT 0,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (getraenk_id, standort_id),
  CONSTRAINT fk_gbestand_getraenk FOREIGN KEY (getraenk_id) REFERENCES getraenke(id) ON DELETE CASCADE,
  CONSTRAINT fk_gbestand_standort FOREIGN KEY (standort_id) REFERENCES standorte(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (!ovb_table_exists($pdo, 'getraenke_bestellungen')) {
        $pdo->exec("CREATE TABLE getraenke_bestellungen (
  id              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  nummer          VARCHAR(30)   NOT NULL,
  lieferant_id    INT UNSIGNED  NULL,
  standort_id     INT UNSIGNED  NULL,
  status          ENUM('entwurf','bestellt','geliefert','abgerechnet') NOT NULL DEFAULT 'entwurf',
  notiz           TEXT          NULL,
  mail_text       MEDIUMTEXT    NULL,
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
  CONSTRAINT fk_gbestellung_expense FOREIGN KEY (expense_id) REFERENCES expenses(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (!ovb_table_exists($pdo, 'getraenke_positionen')) {
        $pdo->exec("CREATE TABLE getraenke_positionen (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (!ovb_table_exists($pdo, 'getraenke_bewegungen')) {
        $pdo->exec("CREATE TABLE getraenke_bewegungen (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (!ovb_table_exists($pdo, 'getraenke_meldungen')) {
        $pdo->exec("CREATE TABLE getraenke_meldungen (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    $merken('084_getraenke');

    /* ---------- 085: Anschrift der Lieferanten ---------- */
    if (ovb_table_exists($pdo, 'getraenke_lieferanten') && !ovb_column_exists($pdo, 'getraenke_lieferanten', 'strasse')) {
        $pdo->exec("ALTER TABLE getraenke_lieferanten
            ADD COLUMN strasse VARCHAR(150) NOT NULL DEFAULT '' AFTER kundennummer,
            ADD COLUMN plz VARCHAR(15) NOT NULL DEFAULT '' AFTER strasse,
            ADD COLUMN ort VARCHAR(100) NOT NULL DEFAULT '' AFTER plz");
    }
    $merken('085_lieferant_anschrift');

    /* ---------- 086: Absender der Bestellungen ---------- */
    if (!ovb_table_exists($pdo, 'getraenke_absender')) {
        $pdo->exec("CREATE TABLE getraenke_absender (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name          VARCHAR(150)  NOT NULL,
  anschrift     VARCHAR(500)  NOT NULL DEFAULT '',
  email         VARCHAR(150)  NOT NULL DEFAULT '',
  telefon       VARCHAR(60)   NOT NULL DEFAULT '',
  notiz         VARCHAR(200)  NOT NULL DEFAULT '',
  sort_order    INT           NOT NULL DEFAULT 0,
  is_active     TINYINT(1)    NOT NULL DEFAULT 1,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (ovb_table_exists($pdo, 'getraenke_bestellungen') && !ovb_column_exists($pdo, 'getraenke_bestellungen', 'absender_id')) {
        $pdo->exec('ALTER TABLE getraenke_bestellungen ADD COLUMN absender_id INT UNSIGNED NULL AFTER standort_id');
        if (!ovb_constraint_exists($pdo, 'getraenke_bestellungen', 'fk_gbestellung_absender')) {
            $pdo->exec('ALTER TABLE getraenke_bestellungen ADD CONSTRAINT fk_gbestellung_absender FOREIGN KEY (absender_id) REFERENCES getraenke_absender(id) ON DELETE SET NULL');
        }
    }
    $merken('086_getraenke_absender');

    /* ---------- 087: Betreff der Bestell-Mail, bearbeitbar ---------- */
    if (ovb_table_exists($pdo, 'getraenke_bestellungen') && !ovb_column_exists($pdo, 'getraenke_bestellungen', 'mail_betreff')) {
        $pdo->exec("ALTER TABLE getraenke_bestellungen ADD COLUMN mail_betreff VARCHAR(200) NOT NULL DEFAULT '' AFTER mail_text");
    }
    $merken('087_getraenke_mail_betreff');

    /* ---------- 088: Flaschen je Gebinde und Flaschenart ---------- */
    if (ovb_table_exists($pdo, 'getraenke') && !ovb_column_exists($pdo, 'getraenke', 'flaschen')) {
        $pdo->exec("ALTER TABLE getraenke
            ADD COLUMN flaschen INT NOT NULL DEFAULT 0 AFTER gebinde,
            ADD COLUMN flasche VARCHAR(60) NOT NULL DEFAULT '' AFTER flaschen");
    }
    $merken('088_getraenke_flaschen');

    /* ---------- 089: Protokoll per E-Mail an Kontakte und Verteiler ---------- */
    if (ovb_table_exists($pdo, 'meetings') && !ovb_column_exists($pdo, 'meetings', 'protokoll_gesendet_am')) {
        $pdo->exec("ALTER TABLE meetings
            ADD COLUMN protokoll_gesendet_am DATETIME NULL AFTER notizen,
            ADD COLUMN protokoll_gesendet_an VARCHAR(1000) NOT NULL DEFAULT '' AFTER protokoll_gesendet_am");
    }
    if (!ovb_table_exists($pdo, 'meeting_protokoll_empfaenger')) {
        $pdo->exec("CREATE TABLE meeting_protokoll_empfaenger (
  meeting_id    INT UNSIGNED  NOT NULL,
  contact_id    INT UNSIGNED  NOT NULL,
  PRIMARY KEY (meeting_id, contact_id),
  CONSTRAINT fk_mprot_meeting FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
  CONSTRAINT fk_mprot_kontakt FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (!ovb_table_exists($pdo, 'meeting_protokoll_verteiler')) {
        $pdo->exec("CREATE TABLE meeting_protokoll_verteiler (
  meeting_id    INT UNSIGNED  NOT NULL,
  group_id      INT UNSIGNED  NOT NULL,
  PRIMARY KEY (meeting_id, group_id),
  CONSTRAINT fk_mprotv_meeting FOREIGN KEY (meeting_id) REFERENCES meetings(id) ON DELETE CASCADE,
  CONSTRAINT fk_mprotv_gruppe FOREIGN KEY (group_id) REFERENCES contact_groups(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    $merken('089_protokoll_empfaenger');

    /* ---------- 090: Newsletter ---------- */
    if (ovb_table_exists($pdo, 'connectors') && !ovb_column_exists($pdo, 'connectors', 'fuer_newsletter')) {
        $pdo->exec('ALTER TABLE connectors ADD COLUMN fuer_newsletter TINYINT(1) NOT NULL DEFAULT 0 AFTER fuer_getraenke');
    }
    if (!ovb_table_exists($pdo, 'newsletter')) {
        $pdo->exec("CREATE TABLE newsletter (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (!ovb_table_exists($pdo, 'newsletter_kontakte')) {
        $pdo->exec("CREATE TABLE newsletter_kontakte (
  newsletter_id INT UNSIGNED  NOT NULL,
  contact_id    INT UNSIGNED  NOT NULL,
  PRIMARY KEY (newsletter_id, contact_id),
  CONSTRAINT fk_nlk_newsletter FOREIGN KEY (newsletter_id) REFERENCES newsletter(id) ON DELETE CASCADE,
  CONSTRAINT fk_nlk_kontakt FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (!ovb_table_exists($pdo, 'newsletter_verteiler')) {
        $pdo->exec("CREATE TABLE newsletter_verteiler (
  newsletter_id INT UNSIGNED  NOT NULL,
  group_id      INT UNSIGNED  NOT NULL,
  PRIMARY KEY (newsletter_id, group_id),
  CONSTRAINT fk_nlv_newsletter FOREIGN KEY (newsletter_id) REFERENCES newsletter(id) ON DELETE CASCADE,
  CONSTRAINT fk_nlv_gruppe FOREIGN KEY (group_id) REFERENCES contact_groups(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (!ovb_table_exists($pdo, 'newsletter_versand')) {
        $pdo->exec("CREATE TABLE newsletter_versand (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (!ovb_table_exists($pdo, 'newsletter_sperre')) {
        $pdo->exec("CREATE TABLE newsletter_sperre (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  token         CHAR(64)      NOT NULL,
  grund         VARCHAR(200)  NOT NULL DEFAULT '',
  gesperrt_am   DATETIME      NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_nlsperre_token (token)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    $merken('090_newsletter');

    /* ---------- 091: Tanken und Verbrauch ---------- */
    if (!ovb_table_exists($pdo, 'vehicle_tankungen')) {
        $pdo->exec("CREATE TABLE vehicle_tankungen (
  id           INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  vehicle_id   INT UNSIGNED  NOT NULL,
  datum        DATE          NOT NULL,
  km_stand     INT UNSIGNED  NULL,
  liter        DECIMAL(8,2)  NOT NULL,
  betrag       DECIMAL(10,2) NULL,
  voll         TINYINT(1)    NOT NULL DEFAULT 1,
  art          VARCHAR(20)   NOT NULL DEFAULT 'kraftstoff',
  tankstelle   VARCHAR(150)  NOT NULL DEFAULT '',
  beleg_nr     VARCHAR(80)   NOT NULL DEFAULT '',
  notiz        TEXT          NULL,
  user_id      INT UNSIGNED  NULL,
  created_at   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_tank_fz (vehicle_id, datum),
  CONSTRAINT fk_tank_fz   FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE,
  CONSTRAINT fk_tank_user FOREIGN KEY (user_id)    REFERENCES users(id)    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle vehicle_tankungen angelegt.');
    }
    if (ovb_table_exists($pdo, 'vehicle_files') && !ovb_column_exists($pdo, 'vehicle_files', 'tank_id')) {
        $pdo->exec('ALTER TABLE vehicle_files
            ADD COLUMN tank_id INT UNSIGNED NULL AFTER order_id,
            ADD KEY idx_vf_tank (tank_id),
            ADD CONSTRAINT fk_vf_tank FOREIGN KEY (tank_id) REFERENCES vehicle_tankungen(id) ON DELETE CASCADE');
        $say('Belege lassen sich an Tankungen hängen.');
    }
    $merken('091_tanken');

    /* ---------- 092: Tankkarten ---------- */
    if (!ovb_table_exists($pdo, 'tankkarten')) {
        $pdo->exec("CREATE TABLE tankkarten (
  id            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nummer        VARCHAR(60)  NOT NULL,
  anbieter_id   INT UNSIGNED NULL,
  art           VARCHAR(20)  NOT NULL DEFAULT 'kraftstoff',
  status_id     INT UNSIGNED NULL,
  kundennummer  VARCHAR(60)  NOT NULL DEFAULT '',
  gueltig_bis   DATE         NULL,
  hat_pin       TINYINT(1)   NOT NULL DEFAULT 0,
  pin           VARCHAR(20)  NOT NULL DEFAULT '',
  person_id     INT UNSIGNED NULL,
  aufbewahrung  VARCHAR(150) NOT NULL DEFAULT '',
  ausgegeben_am DATE         NULL,
  notiz         TEXT         NULL,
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle tankkarten angelegt.');
    }
    if (!ovb_table_exists($pdo, 'tankkarte_fahrzeuge')) {
        $pdo->exec("CREATE TABLE tankkarte_fahrzeuge (
  tankkarte_id  INT UNSIGNED NOT NULL,
  vehicle_id    INT UNSIGNED NOT NULL,
  PRIMARY KEY (tankkarte_id, vehicle_id),
  KEY idx_tkf_fz (vehicle_id),
  CONSTRAINT fk_tkf_karte FOREIGN KEY (tankkarte_id) REFERENCES tankkarten(id) ON DELETE CASCADE,
  CONSTRAINT fk_tkf_fz    FOREIGN KEY (vehicle_id)   REFERENCES vehicles(id)   ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    if (ovb_table_exists($pdo, 'vehicle_tankungen') && !ovb_column_exists($pdo, 'vehicle_tankungen', 'tankkarte_id')) {
        $pdo->exec('ALTER TABLE vehicle_tankungen
            ADD COLUMN tankkarte_id INT UNSIGNED NULL AFTER art,
            ADD KEY idx_tank_karte (tankkarte_id),
            ADD CONSTRAINT fk_tank_karte FOREIGN KEY (tankkarte_id) REFERENCES tankkarten(id) ON DELETE SET NULL');
        $say('Tankungen kennen ihre Tankkarte.');
    }
    $merken('092_tankkarten');

    /* ---------- 093: Verbleib der Tankkarten (gesperrt, zurückgegeben, abgelaufen) ---------- */
    if (ovb_table_exists($pdo, 'tankkarten') && !ovb_column_exists($pdo, 'tankkarten', 'verbleib')) {
        $pdo->exec("ALTER TABLE tankkarten
            ADD COLUMN verbleib VARCHAR(20) NOT NULL DEFAULT '' AFTER notiz,
            ADD COLUMN verbleib_am DATE NULL AFTER verbleib,
            ADD COLUMN sperrgrund VARCHAR(255) NOT NULL DEFAULT '' AFTER verbleib_am");
        // Status „Gesperrt" und „Abgelaufen" aus der Auswahlliste sind jetzt der Verbleib
        $pdo->exec("UPDATE tankkarten k JOIN list_items s ON s.id = k.status_id AND s.list_key = 'tankkarte_status'
                    SET k.verbleib = s.slug, k.verbleib_am = CURDATE(), k.is_active = 0
                    WHERE s.slug IN ('gesperrt', 'abgelaufen')");
        $pdo->exec("UPDATE tankkarten k JOIN list_items s ON s.id = k.status_id AND s.list_key = 'tankkarte_status'
                    SET k.status_id = (SELECT id FROM (SELECT id FROM list_items WHERE list_key = 'tankkarte_status' AND slug = 'aktiv' LIMIT 1) x)
                    WHERE s.slug IN ('gesperrt', 'abgelaufen')");
        $pdo->exec("DELETE FROM list_items WHERE list_key = 'tankkarte_status' AND slug IN ('gesperrt', 'abgelaufen')
                    AND NOT EXISTS (SELECT 1 FROM tankkarten k WHERE k.status_id = list_items.id)");
        $say('Tankkarten haben einen Verbleib (gesperrt, zurückgegeben, abgelaufen) mit Grund.');
    }
    $merken('093_tankkarte_verbleib');

    /* ---------- 094: Upload-Grenze von 10 auf 32 MB, wo noch die alte Vorgabe steht ---------- */
    if (ovb_table_exists($pdo, 'settings')) {
        $n = $pdo->prepare("UPDATE settings SET svalue = '32' WHERE skey = 'upload_max_mb' AND svalue = '10'");
        $n->execute();
        if ($n->rowCount() > 0) {
            $say('Upload-Grenze auf 32 MB angehoben.');
        }
    }
    $merken('094_upload_32');

    /* ---------- 095: Fassung 2.1.69.0 hatte kurz eine eigene Schlagwortliste für Kontakte – weg damit, die KI schlägt jetzt die Kategorie vor ---------- */
    foreach (['contact_tag_vorschlaege', 'contact_tags'] as $t) {
        if (ovb_table_exists($pdo, $t)) {
            $pdo->exec("DROP TABLE `$t`");
            $say("Tabelle $t entfernt.");
        }
    }
    if (ovb_table_exists($pdo, 'list_items')) {
        $n = $pdo->exec("DELETE FROM list_items WHERE list_key = 'kontakt_tag'");
        if ($n > 0) {
            $say('Auswahlliste „Schlagwörter (Kontakte)" entfernt (' . $n . ' Einträge).');
        }
    }
    $merken('095_kontakt_tags_weg');

    /* ---------- 096: STAN-Volltext ohne Deckel – bisher bei 300.000 Zeichen gekürzte Texte neu lesen ---------- */
    if (ovb_table_exists($pdo, 'stan_dateien')) {
        $n = $pdo->prepare('UPDATE stan_dateien SET text = NULL WHERE text IS NOT NULL AND CHAR_LENGTH(text) >= 299000');
        $n->execute();
        if ($n->rowCount() > 0) {
            $say($n->rowCount() . ' STAN-Datei(en) waren gekürzt – der Abruf liest den Text neu ein.');
        }
    }
    $merken('096_stan_volltext');

    /* ---------- 097: Absätze der STAN mit Vektoren (Bedeutungssuche) ---------- */
    if (ovb_table_exists($pdo, 'stan_dateien') && !ovb_table_exists($pdo, 'stan_absaetze')) {
        $pdo->exec("CREATE TABLE stan_absaetze (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  datei_id    INT UNSIGNED NOT NULL,
  nr          INT UNSIGNED NOT NULL,
  text        TEXT         NOT NULL,
  vektor      MEDIUMBLOB   NULL,
  modell      VARCHAR(80)  NULL,
  erstellt_am DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_stanabs_datei (datei_id, nr),
  KEY idx_stanabs_offen (vektor(1)),
  CONSTRAINT fk_stanabs_datei FOREIGN KEY (datei_id) REFERENCES stan_dateien(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle stan_absaetze angelegt – die Bedeutungssuche liest die STAN nach und nach ein.');
    }
    $merken('097_stan_absaetze');

    /* ---------- 098: Wünsche: Gegenstand steht in der STAN ---------- */
    if (ovb_table_exists($pdo, 'wishes') && !ovb_column_exists($pdo, 'wishes', 'ist_stan')) {
        $pdo->exec('ALTER TABLE wishes ADD COLUMN ist_stan TINYINT(1) NOT NULL DEFAULT 0 AFTER nice_to_have');
        $say('Wünsche kennen den Haken „ist STAN".');
    }
    $merken('098_wunsch_stan');

    /* ---------- 099: Impulszähler aus Home Assistant an Handzählern ---------- */
    if (ovb_table_exists($pdo, 'meters')) {
        $schritte = [];
        if (!ovb_column_exists($pdo, 'meters', 'impuls_entity')) {
            $pdo->exec("ALTER TABLE meters ADD COLUMN impuls_entity VARCHAR(200) NOT NULL DEFAULT '' AFTER ha_faktor");
            $pdo->exec('ALTER TABLE meters ADD COLUMN impuls_faktor DECIMAL(12,6) NOT NULL DEFAULT 1.000000 AFTER impuls_entity');
            $schritte[] = 'Entität und Faktor am Zähler';
        }
        if (ovb_table_exists($pdo, 'meter_readings')) {
            if (!ovb_column_exists($pdo, 'meter_readings', 'impuls_wert')) {
                $pdo->exec('ALTER TABLE meter_readings ADD COLUMN impuls_wert DECIMAL(14,3) NULL AFTER notiz');
                $schritte[] = 'Sensorwert je Stand';
            }
            $typ = (string)$pdo->query(
                "SELECT COLUMN_TYPE FROM information_schema.columns
                 WHERE table_schema = DATABASE() AND table_name = 'meter_readings' AND column_name = 'quelle'"
            )->fetchColumn();
            if ($typ !== '' && !str_contains($typ, 'impuls')) {
                $pdo->exec("ALTER TABLE meter_readings
                            MODIFY quelle ENUM('manuell','ha','qr','impuls') NOT NULL DEFAULT 'manuell'");
                $schritte[] = 'Quelle „Impulszähler"';
            }
        }
        if ($schritte) {
            $say('Zähler kennen Impulszähler aus Home Assistant: ' . implode(', ', $schritte) . '.');
        }
    }
    $merken('099_impulszaehler');

    /* ---------- 100: Termine nach Divera 24/7 ---------- */
    if (!ovb_table_exists($pdo, 'divera_termine')) {
        $pdo->exec("CREATE TABLE divera_termine (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  typ         VARCHAR(20)  NOT NULL,
  ref_id      INT UNSIGNED NOT NULL,
  divera_id   INT UNSIGNED NULL,
  foreign_id  VARCHAR(60)  NOT NULL,
  optionen    TEXT         NULL,
  beginn      DATETIME     NULL,
  status      VARCHAR(20)  NOT NULL DEFAULT 'offen',
  versuche    TINYINT UNSIGNED NOT NULL DEFAULT 0,
  fehler      VARCHAR(300) NOT NULL DEFAULT '',
  gesendet_am DATETIME     NULL,
  geprueft_am DATETIME     NULL,
  stand       TEXT         NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_divera_termin (typ, ref_id),
  KEY idx_divera_termin_status (status, beginn)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle divera_termine angelegt.');
    }
    $merken('100_divera_termine');

    /* ---------- 101: Unterkunft – Mängel und Aufgaben am Gebäude ---------- */
    if (!ovb_table_exists($pdo, 'unterkunft_punkte')) {
        $pdo->exec("CREATE TABLE unterkunft_punkte (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titel           VARCHAR(200) NOT NULL,
  beschreibung    TEXT         NULL,
  art             VARCHAR(20)  NOT NULL DEFAULT 'mangel',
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle unterkunft_punkte angelegt.');
    }
    if (!ovb_table_exists($pdo, 'unterkunft_log')) {
        $pdo->exec("CREATE TABLE unterkunft_log (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
    }
    $merken('101_unterkunft');

    /* ---------- 102: Dateiablage – eigene Kategorien als Baum und Dokumente darin ---------- */
    if (!ovb_table_exists($pdo, 'ablage_kategorien')) {
        $pdo->exec("CREATE TABLE ablage_kategorien (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  parent_id    INT UNSIGNED NULL,
  name         VARCHAR(150) NOT NULL,
  beschreibung VARCHAR(500) NOT NULL DEFAULT '',
  nur_leitung  TINYINT(1)   NOT NULL DEFAULT 0,
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ak_parent (parent_id, name),
  CONSTRAINT fk_ak_parent FOREIGN KEY (parent_id)  REFERENCES ablage_kategorien(id) ON DELETE RESTRICT,
  CONSTRAINT fk_ak_cb     FOREIGN KEY (created_by) REFERENCES users(id)             ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle ablage_kategorien angelegt.');
    }
    if (!ovb_table_exists($pdo, 'ablage_dateien')) {
        $pdo->exec("CREATE TABLE ablage_dateien (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle ablage_dateien angelegt.');
    }
    $merken('102_dateiablage');

    /* ---------- 103: Belege zu Ausgaben und Einnahmen ---------- */
    if (!ovb_table_exists($pdo, 'expense_files')) {
        $pdo->exec("CREATE TABLE expense_files (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle expense_files angelegt.');
    }
    $merken('103_buchungsbelege');

    /* ---------- 104: Karten – Ausschnitte, Symbole, gesetzte Symbole ---------- */
    if (!ovb_table_exists($pdo, 'karten')) {
        $pdo->exec("CREATE TABLE karten (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(150) NOT NULL,
  beschreibung VARCHAR(500) NOT NULL DEFAULT '',
  lat          DECIMAL(9,6) NOT NULL,
  lng          DECIMAL(9,6) NOT NULL,
  zoom         TINYINT UNSIGNED NOT NULL DEFAULT 14,
  fahrzeuge    TINYINT(1)   NOT NULL DEFAULT 0,
  einsatz_id   INT UNSIGNED NULL,
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_karte_einsatz (einsatz_id),
  CONSTRAINT fk_karte_cb FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle karten angelegt.');
    }
    if (!ovb_table_exists($pdo, 'karten_symbole')) {
        $pdo->exec("CREATE TABLE karten_symbole (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name         VARCHAR(150) NOT NULL,
  gruppe       VARCHAR(100) NOT NULL DEFAULT '',
  orig_name    VARCHAR(255) NOT NULL DEFAULT '',
  stored_name  VARCHAR(120) NOT NULL,
  mime         VARCHAR(120) NOT NULL DEFAULT '',
  size_bytes   INT UNSIGNED NOT NULL DEFAULT 0,
  quelle       VARCHAR(200) NOT NULL DEFAULT '',
  lizenz       VARCHAR(80)  NOT NULL DEFAULT '',
  uploaded_by  INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_ksym_gruppe (gruppe, name),
  KEY idx_ksym_quelle (quelle),
  CONSTRAINT fk_ksym_user FOREIGN KEY (uploaded_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle karten_symbole angelegt.');
    }
    // Abschnitte vor den Markern: die Marker verweisen darauf (für neue Installationen; Bestand: Schritt 107)
    if (!ovb_table_exists($pdo, 'karten_abschnitte')) {
        $pdo->exec("CREATE TABLE karten_abschnitte (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  karte_id     INT UNSIGNED NOT NULL,
  name         VARCHAR(100) NOT NULL,
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_kabs_karte (karte_id),
  CONSTRAINT fk_kabs_karte FOREIGN KEY (karte_id)   REFERENCES karten(id) ON DELETE CASCADE,
  CONSTRAINT fk_kabs_cb    FOREIGN KEY (created_by) REFERENCES users(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle karten_abschnitte angelegt.');
    }
    if (!ovb_table_exists($pdo, 'karten_marker')) {
        $pdo->exec("CREATE TABLE karten_marker (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle karten_marker angelegt.');
    }
    $merken('104_karten');

    /* ---------- 105: Herkunft der Symbole, taktisches Zeichen je Fahrzeug ---------- */
    if (ovb_table_exists($pdo, 'karten_symbole') && !ovb_column_exists($pdo, 'karten_symbole', 'quelle')) {
        $pdo->exec("ALTER TABLE karten_symbole
            ADD COLUMN quelle VARCHAR(200) NOT NULL DEFAULT '' AFTER size_bytes,
            ADD COLUMN lizenz VARCHAR(80)  NOT NULL DEFAULT '' AFTER quelle,
            ADD KEY idx_ksym_quelle (quelle)");
        $say('Symbole merken sich Quelle und Lizenz.');
    }
    if (ovb_table_exists($pdo, 'vehicles') && !ovb_column_exists($pdo, 'vehicles', 'symbol_id')) {
        $pdo->exec('ALTER TABLE vehicles ADD COLUMN symbol_id INT UNSIGNED NULL AFTER standort_id, ADD KEY idx_fz_symbol (symbol_id)');
        $say('Fahrzeuge bekommen ein taktisches Zeichen.');
    }
    if (ovb_table_exists($pdo, 'karten_symbole') && ovb_column_exists($pdo, 'vehicles', 'symbol_id')
        && !ovb_constraint_exists($pdo, 'vehicles', 'fk_fz_symbol')) {
        $pdo->exec('ALTER TABLE vehicles ADD CONSTRAINT fk_fz_symbol FOREIGN KEY (symbol_id) REFERENCES karten_symbole(id) ON DELETE SET NULL');
    }
    $merken('105_symbol_quelle_fahrzeugzeichen');

    /* ---------- 106: Diveras eigene Position je Fahrzeug – erkennt neue GPS-Meldungen ---------- */
    if (ovb_table_exists($pdo, 'vehicles') && !ovb_column_exists($pdo, 'vehicles', 'divera_lat')) {
        $pdo->exec('ALTER TABLE vehicles
            ADD COLUMN divera_lat DECIMAL(9,6) NULL AFTER symbol_id,
            ADD COLUMN divera_lng DECIMAL(9,6) NULL AFTER divera_lat');
        // Wo die Position schon aus Divera stammt, ist sie zugleich Diveras letzter Stand
        $pdo->exec("UPDATE vehicles SET divera_lat = geo_lat, divera_lng = geo_lng WHERE geo_quelle = 'divera' AND geo_lat IS NOT NULL AND geo_lng IS NOT NULL");
        $say('Fahrzeuge merken sich Diveras eigene Position.');
    }
    $merken('106_divera_position');

    /* ---------- 107: Karten – Stärke je Einheit, Abschnitte, Einheiten ohne Position ---------- */
    if (ovb_table_exists($pdo, 'karten') && !ovb_table_exists($pdo, 'karten_abschnitte')) {
        $pdo->exec("CREATE TABLE karten_abschnitte (
  id           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  karte_id     INT UNSIGNED NOT NULL,
  name         VARCHAR(100) NOT NULL,
  created_by   INT UNSIGNED NULL,
  created_at   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_kabs_karte (karte_id),
  CONSTRAINT fk_kabs_karte FOREIGN KEY (karte_id)   REFERENCES karten(id) ON DELETE CASCADE,
  CONSTRAINT fk_kabs_cb    FOREIGN KEY (created_by) REFERENCES users(id)  ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle karten_abschnitte angelegt.');
    }
    if (ovb_table_exists($pdo, 'karten_marker') && !ovb_column_exists($pdo, 'karten_marker', 'staerke_f')) {
        $pdo->exec("ALTER TABLE karten_marker
            ADD COLUMN abschnitt_id INT UNSIGNED NULL AFTER symbol_id,
            MODIFY COLUMN lat DECIMAL(9,6) NULL,
            MODIFY COLUMN lng DECIMAL(9,6) NULL,
            ADD COLUMN staerke_f SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER beschriftung,
            ADD COLUMN staerke_u SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER staerke_f,
            ADD COLUMN staerke_h SMALLINT UNSIGNED NOT NULL DEFAULT 0 AFTER staerke_u,
            ADD KEY idx_kmark_abschnitt (abschnitt_id)");
        $say('Gesetzte Symbole sind Einheiten mit Stärke und Abschnitt.');
    }
    if (ovb_table_exists($pdo, 'karten_abschnitte') && ovb_column_exists($pdo, 'karten_marker', 'abschnitt_id')
        && !ovb_constraint_exists($pdo, 'karten_marker', 'fk_kmark_abschnitt')) {
        $pdo->exec('ALTER TABLE karten_marker ADD CONSTRAINT fk_kmark_abschnitt FOREIGN KEY (abschnitt_id) REFERENCES karten_abschnitte(id) ON DELETE SET NULL');
    }
    $merken('107_karten_staerke_abschnitte');

    /* ---------- 108: Einsätze – mehrtägig, mit Fahrzeugen; Buchungen bekommen den Bezug zum Einsatz ---------- */
    if (!ovb_table_exists($pdo, 'einsaetze')) {
        $pdo->exec("CREATE TABLE einsaetze (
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
  CONSTRAINT fk_einsatz_cb  FOREIGN KEY (created_by)    REFERENCES users(id)      ON DELETE SET NULL,
  CONSTRAINT fk_einsatz_ub  FOREIGN KEY (updated_by)    REFERENCES users(id)      ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle einsaetze angelegt.');
    }
    if (ovb_table_exists($pdo, 'einsaetze') && !ovb_table_exists($pdo, 'einsatz_tage')) {
        $pdo->exec("CREATE TABLE einsatz_tage (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  einsatz_id  INT UNSIGNED NOT NULL,
  datum       DATE         NOT NULL,
  von         TIME         NULL,
  bis         TIME         NULL,
  staerke_f   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  staerke_u   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  staerke_h   SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  taetigkeit  VARCHAR(500) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY idx_etag_einsatz (einsatz_id, datum),
  CONSTRAINT fk_etag_einsatz FOREIGN KEY (einsatz_id) REFERENCES einsaetze(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle einsatz_tage angelegt.');
    }
    if (ovb_table_exists($pdo, 'einsaetze') && ovb_table_exists($pdo, 'vehicles') && !ovb_table_exists($pdo, 'einsatz_vehicles')) {
        $pdo->exec("CREATE TABLE einsatz_vehicles (
  einsatz_id  INT UNSIGNED NOT NULL,
  vehicle_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (einsatz_id, vehicle_id),
  KEY idx_efz_vehicle (vehicle_id),
  CONSTRAINT fk_efz_einsatz FOREIGN KEY (einsatz_id) REFERENCES einsaetze(id) ON DELETE CASCADE,
  CONSTRAINT fk_efz_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)  ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle einsatz_vehicles angelegt.');
    }
    if (ovb_table_exists($pdo, 'expenses') && !ovb_column_exists($pdo, 'expenses', 'einsatz_id')) {
        $pdo->exec('ALTER TABLE expenses ADD COLUMN einsatz_id INT UNSIGNED NULL AFTER event_id, ADD KEY idx_exp_einsatz (einsatz_id)');
        $say('Buchungen bekommen den Bezug zu einem Einsatz.');
    }
    if (ovb_table_exists($pdo, 'einsaetze') && ovb_column_exists($pdo, 'expenses', 'einsatz_id')
        && !ovb_constraint_exists($pdo, 'expenses', 'fk_exp_einsatz')) {
        $pdo->exec('ALTER TABLE expenses ADD CONSTRAINT fk_exp_einsatz FOREIGN KEY (einsatz_id) REFERENCES einsaetze(id) ON DELETE SET NULL');
    }
    $merken('108_einsaetze');

    /* ---------- 109: Einsätze – Fachgruppe und Fahrzeuge je Zeile, Dokumente am Einsatz ---------- */
    if (ovb_table_exists($pdo, 'einsatz_tage') && !ovb_column_exists($pdo, 'einsatz_tage', 'fachgruppe_id')) {
        $pdo->exec('ALTER TABLE einsatz_tage ADD COLUMN fachgruppe_id INT UNSIGNED NULL AFTER bis, ADD KEY idx_etag_fg (fachgruppe_id)');
        $say('Einsatztage bekommen eine Fachgruppe je Zeile.');
    }
    if (ovb_column_exists($pdo, 'einsatz_tage', 'fachgruppe_id') && !ovb_constraint_exists($pdo, 'einsatz_tage', 'fk_etag_fg')) {
        $pdo->exec('ALTER TABLE einsatz_tage ADD CONSTRAINT fk_etag_fg FOREIGN KEY (fachgruppe_id) REFERENCES list_items(id) ON DELETE SET NULL');
    }
    if (ovb_table_exists($pdo, 'einsatz_tage') && ovb_table_exists($pdo, 'vehicles') && !ovb_table_exists($pdo, 'einsatz_tag_vehicles')) {
        $pdo->exec("CREATE TABLE einsatz_tag_vehicles (
  tag_id      INT UNSIGNED NOT NULL,
  vehicle_id  INT UNSIGNED NOT NULL,
  km          DECIMAL(7,1) NULL,
  betriebsstunden DECIMAL(6,1) NULL,
  PRIMARY KEY (tag_id, vehicle_id),
  KEY idx_etfz_vehicle (vehicle_id),
  CONSTRAINT fk_etfz_tag     FOREIGN KEY (tag_id)     REFERENCES einsatz_tage(id) ON DELETE CASCADE,
  CONSTRAINT fk_etfz_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle einsatz_tag_vehicles angelegt.');
    }
    if (ovb_table_exists($pdo, 'einsaetze') && ovb_table_exists($pdo, 'karten') && !ovb_table_exists($pdo, 'einsatz_files')) {
        $pdo->exec("CREATE TABLE einsatz_files (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle einsatz_files angelegt.');
    }
    $merken('109_einsatz_zeilen_dateien');

    /* ---------- 110: Karten – gehören zu einem Einsatz, Protokoll der Bewegungen ---------- */
    if (ovb_table_exists($pdo, 'karten') && !ovb_column_exists($pdo, 'karten', 'einsatz_id')) {
        $pdo->exec('ALTER TABLE karten ADD COLUMN einsatz_id INT UNSIGNED NULL AFTER fahrzeuge, ADD KEY idx_karte_einsatz (einsatz_id)');
        $say('Karten lassen sich einem Einsatz zuordnen.');
    }
    if (ovb_table_exists($pdo, 'einsaetze') && ovb_column_exists($pdo, 'karten', 'einsatz_id')
        && !ovb_constraint_exists($pdo, 'karten', 'fk_karte_einsatz')) {
        $pdo->exec('ALTER TABLE karten ADD CONSTRAINT fk_karte_einsatz FOREIGN KEY (einsatz_id) REFERENCES einsaetze(id) ON DELETE SET NULL');
    }
    if (ovb_table_exists($pdo, 'karten') && ovb_table_exists($pdo, 'vehicles') && !ovb_table_exists($pdo, 'karten_protokoll')) {
        $pdo->exec("CREATE TABLE karten_protokoll (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle karten_protokoll angelegt.');
    }
    $merken('110_karten_einsatz_protokoll');

    /* ---------- 111: Treibstoffart am Fahrzeug ---------- */
    if (ovb_table_exists($pdo, 'vehicles') && !ovb_column_exists($pdo, 'vehicles', 'kraftstoff')) {
        $pdo->exec("ALTER TABLE vehicles ADD COLUMN kraftstoff VARCHAR(20) NOT NULL DEFAULT '' AFTER zuladung_kg");
        $say('Fahrzeuge bekommen eine Treibstoffart.');
    }
    $merken('111_fahrzeug_treibstoff');

    /* ---------- 112: Einsatzaufträge an Veranstaltungen, Veranstaltung wird Einsatz ---------- */
    if (ovb_table_exists($pdo, 'event_files') && !ovb_column_exists($pdo, 'event_files', 'herkunft')) {
        $pdo->exec("ALTER TABLE event_files
            ADD COLUMN herkunft VARCHAR(20) NOT NULL DEFAULT 'upload' AFTER art,
            ADD COLUMN daten MEDIUMTEXT NULL AFTER betrag");
        $say('Dateien der Veranstaltungen merken sich Herkunft und Felder eines Einsatzauftrags.');
    }
    if (ovb_table_exists($pdo, 'einsaetze') && !ovb_column_exists($pdo, 'einsaetze', 'event_id')) {
        $pdo->exec('ALTER TABLE einsaetze ADD COLUMN event_id INT UNSIGNED NULL AFTER fachgruppe_id, ADD KEY idx_einsatz_event (event_id)');
        $say('Einsätze merken sich die Veranstaltung, aus der sie entstanden sind.');
    }
    if (ovb_table_exists($pdo, 'events') && ovb_column_exists($pdo, 'einsaetze', 'event_id')
        && !ovb_constraint_exists($pdo, 'einsaetze', 'fk_einsatz_event')) {
        $pdo->exec('ALTER TABLE einsaetze ADD CONSTRAINT fk_einsatz_event FOREIGN KEY (event_id) REFERENCES events(id) ON DELETE SET NULL');
    }
    $merken('112_veranstaltung_auftrag_einsatz');

    /* ---------- 113: fremde Kräfte im Einsatz ---------- */
    if (ovb_table_exists($pdo, 'einsaetze') && ovb_table_exists($pdo, 'karten_symbole') && !ovb_table_exists($pdo, 'einsatz_fremde')) {
        $pdo->exec("CREATE TABLE einsatz_fremde (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle einsatz_fremde angelegt.');
    }
    $merken('113_einsatz_fremde');

    /* ---------- 114: Fahrzeugjournal behält die Kennung des Verfassers ---------- */
    // Die Kennung geht in die Prüfsumme der Zeile ein. Mit dem Fremdschlüssel setzte die Datenbank sie
    // beim Löschen eines Kontos auf NULL – danach galt jede Zeile dieser Person als verändert.
    if (ovb_table_exists($pdo, 'vehicle_journal') && ovb_constraint_exists($pdo, 'vehicle_journal', 'fk_vj_user')) {
        $pdo->exec('ALTER TABLE vehicle_journal DROP FOREIGN KEY fk_vj_user');
        $say('Fahrzeugjournal: die Kennung des Verfassers bleibt, auch wenn sein Konto gelöscht wird.');
    }
    $merken('114_journal_verfasser_bleibt');

    /* ---------- 115: Vorlagen für den Einsatzauftrag ---------- */
    if (ovb_table_exists($pdo, 'einsaetze') && ovb_table_exists($pdo, 'events') && !ovb_table_exists($pdo, 'einsatz_auftrag_vorlagen')) {
        $pdo->exec("CREATE TABLE einsatz_auftrag_vorlagen (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        $say('Tabelle einsatz_auftrag_vorlagen angelegt.');
    }
    $merken('115_einsatzauftrag_vorlagen');

    /* ---------- 116: Technisches Material mit Eigenschaften je Art ---------- */
    if (ovb_table_exists($pdo, 'standorte') && !ovb_table_exists($pdo, 'material_arten')) {
        $pdo->exec("CREATE TABLE material_arten (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  name        VARCHAR(100) NOT NULL,
  felder      TEXT         NULL,
  sort_order  INT          NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_matart_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $say('Tabelle material_arten angelegt.');
    }
    if (ovb_table_exists($pdo, 'material_arten') && !ovb_table_exists($pdo, 'material')) {
        $pdo->exec("CREATE TABLE material (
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
  notiz         TEXT          NULL,
  extra         TEXT          NULL,
  is_active     TINYINT(1)    NOT NULL DEFAULT 1,
  created_by    INT UNSIGNED  NULL,
  updated_by    INT UNSIGNED  NULL,
  created_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_material_art (art_id, bezeichnung),
  KEY idx_material_fg (fachgruppe_id),
  KEY idx_material_standort (standort_id),
  CONSTRAINT fk_material_art      FOREIGN KEY (art_id)        REFERENCES material_arten(id) ON DELETE SET NULL,
  CONSTRAINT fk_material_fg       FOREIGN KEY (fachgruppe_id) REFERENCES list_items(id)     ON DELETE SET NULL,
  CONSTRAINT fk_material_standort FOREIGN KEY (standort_id)   REFERENCES standorte(id)      ON DELETE SET NULL,
  CONSTRAINT fk_material_cb       FOREIGN KEY (created_by)    REFERENCES users(id)          ON DELETE SET NULL,
  CONSTRAINT fk_material_ub       FOREIGN KEY (updated_by)    REFERENCES users(id)          ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $say('Tabelle material angelegt.');
    }
    // Einmalig drei Arten als Anfang – danach gehören sie dem Ortsverband und kommen nicht wieder, wenn er sie löscht
    if (!$erledigt('116_technisches_material') && ovb_table_exists($pdo, 'material_arten')
        && (int)$pdo->query('SELECT COUNT(*) FROM material_arten')->fetchColumn() === 0) {
        $st = $pdo->prepare('INSERT INTO material_arten (name, felder, sort_order) VALUES (?,?,?)');
        $st->execute(['Pumpe', "foerderleistung|Förderleistung (l/min)|number\nfoerderhoehe|Förderhöhe (m)|number\nantrieb|Antrieb|text\nanschluss|Schlauchanschluss|text", 10]);
        $st->execute(['Sandsäcke', "fuellung|Füllung|text\ngefuellt|gefüllt|bool", 20]);
        $st->execute(['Einsatzgerüstsystem (EGS)', "bauteil|Bauteil|text\nlaenge|Länge (m)|number", 30]);
        $say('Drei Arten von technischem Material als Anfang angelegt.');
    }
    $merken('116_technisches_material');

    /* ---------- 117: Material auf Fahrzeugen und an der Stein.APP, Merkmal Ausstattungskatalog ---------- */
    if (ovb_table_exists($pdo, 'material') && !ovb_column_exists($pdo, 'material', 'vehicle_id')) {
        $pdo->exec("ALTER TABLE material
            ADD COLUMN vehicle_id INT UNSIGNED NULL AFTER standort_id,
            ADD COLUMN stein_asset_id VARCHAR(60) NULL AFTER vehicle_id,
            ADD COLUMN stein_name VARCHAR(150) NOT NULL DEFAULT '' AFTER stein_asset_id,
            ADD COLUMN stein_status VARCHAR(60) NOT NULL DEFAULT '' AFTER stein_name,
            ADD COLUMN katalog TINYINT(1) NOT NULL DEFAULT 0 AFTER stein_status,
            ADD UNIQUE KEY uq_material_stein (stein_asset_id),
            ADD KEY idx_material_vehicle (vehicle_id)");
        $say('Technisches Material lässt sich Fahrzeugen und Einträgen der Stein.APP zuordnen.');
    }
    if (ovb_table_exists($pdo, 'vehicles') && ovb_table_exists($pdo, 'material') && ovb_column_exists($pdo, 'material', 'vehicle_id')
        && !ovb_constraint_exists($pdo, 'material', 'fk_material_vehicle')) {
        $pdo->exec('ALTER TABLE material ADD CONSTRAINT fk_material_vehicle FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE SET NULL');
    }
    if (ovb_table_exists($pdo, 'vehicles') && !ovb_column_exists($pdo, 'vehicles', 'katalog')) {
        $pdo->exec('ALTER TABLE vehicles ADD COLUMN katalog TINYINT(1) NOT NULL DEFAULT 0 AFTER extra');
        $say('Fahrzeuge und Material bekommen das Merkmal „Ausstattungskatalog".');
    }
    // Weitere Arten als Auslieferung: einmal, und nur, was es dem Namen nach noch nicht gibt
    if (!$erledigt('117_material_fahrzeug_stein_katalog') && ovb_table_exists($pdo, 'material_arten')) {
        $st = $pdo->prepare('INSERT IGNORE INTO material_arten (name, felder, sort_order) VALUES (?,?,?)');
        $neu = 0;
        $platz = 40;
        foreach (require __DIR__ . '/material_arten.php' as $name => $felder) {
            $st->execute([$name, $felder, $platz]);
            $neu += $st->rowCount();
            $platz += 10;
        }
        // Pumpe und EGS bekommen weitere Eigenschaften – nur, solange dort noch der ausgelieferte Text steht
        $st = $pdo->prepare('UPDATE material_arten SET felder = CONCAT(felder, ?) WHERE name = ? AND felder = ?');
        $st->execute(["\nschmutzwasser|für Schmutzwasser|bool\nkorn|Korngröße bis (mm)|number\ngewicht|Gewicht (kg)|number", 'Pumpe',
            "foerderleistung|Förderleistung (l/min)|number\nfoerderhoehe|Förderhöhe (m)|number\nantrieb|Antrieb|text\nanschluss|Schlauchanschluss|text"]);
        $st->execute(["\nsystem|System (Plettac, Layher)|text\nbausatz|Bausatz / Modul|text", 'Einsatzgerüstsystem (EGS)', "bauteil|Bauteil|text\nlaenge|Länge (m)|number"]);
        if ($neu > 0) {
            $say($neu . ' weitere Arten von technischem Material angelegt (Stromerzeuger, Anbaugeräte, Zelte …).');
        }
    }
    $merken('117_material_fahrzeug_stein_katalog');

    /* ---------- 118: Zeilen der Belegliste aus dem Haushaltssystem ---------- */
    if (ovb_table_exists($pdo, 'expenses') && !ovb_table_exists($pdo, 'belegliste_zeilen')) {
        $pdo->exec("CREATE TABLE belegliste_zeilen (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $say('Tabelle belegliste_zeilen angelegt.');
    }
    $merken('118_belegliste');

    /* ---------- 119: Einweisung in Fahrzeuge per QR-Code ---------- */
    if (ovb_table_exists($pdo, 'vehicles') && !ovb_column_exists($pdo, 'vehicles', 'einweisung')) {
        $pdo->exec('ALTER TABLE vehicles ADD COLUMN einweisung TINYINT(1) NOT NULL DEFAULT 0 AFTER katalog');
        $say('Fahrzeuge bekommen das Merkmal „benötigt Einweisung".');
    }
    if (ovb_table_exists($pdo, 'connectors') && !ovb_column_exists($pdo, 'connectors', 'fuer_einweisung')) {
        $pdo->exec('ALTER TABLE connectors ADD COLUMN fuer_einweisung TINYINT(1) NOT NULL DEFAULT 0 AFTER fuer_newsletter');
    }
    if (!ovb_table_exists($pdo, 'einweisungen')) {
        $pdo->exec("CREATE TABLE einweisungen (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  helfer      VARCHAR(120) NOT NULL,
  einweiser   VARCHAR(120) NOT NULL DEFAULT '',
  fahrzeuge   TEXT         NOT NULL,
  gemeldet_am DATETIME     NOT NULL,
  created_at  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_einweisung_zeit (gemeldet_am)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $say('Tabelle einweisungen angelegt.');
    }
    $merken('119_einweisung');

    /* ---------- 120: Vordruck der Einweisung auf einem IPP-Drucker ausgeben ---------- */
    if (ovb_table_exists($pdo, 'einweisungen') && !ovb_column_exists($pdo, 'einweisungen', 'gedruckt_am')) {
        $pdo->exec("ALTER TABLE einweisungen
            ADD COLUMN gedruckt_am DATETIME NULL AFTER gemeldet_am,
            ADD COLUMN druck_fehler VARCHAR(255) NOT NULL DEFAULT '' AFTER gedruckt_am");
    }
    $merken('120_einweisung_druck');

    /* ---------- 121: Strichliste fuer Getraenke ---------- */
    if (ovb_table_exists($pdo, 'getraenke') && !ovb_column_exists($pdo, 'getraenke', 'strichpreis')) {
        $pdo->exec('ALTER TABLE getraenke ADD COLUMN strichpreis DECIMAL(6,2) NOT NULL DEFAULT 0 AFTER preis');
        $say('Getraenke: Preis je Flasche fuer die Strichliste.');
    }
    if (!ovb_table_exists($pdo, 'getraenke_personen')) {
        $pdo->exec("CREATE TABLE getraenke_personen (
  id            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  name          VARCHAR(60)   NOT NULL,
  -- vom Handy gemeldet und noch nicht bestaetigt
  neu           TINYINT(1)    NOT NULL DEFAULT 0,
  -- andere Schreibweise dieser Person
  ist_person_id INT UNSIGNED  NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_gperson_name (name),
  CONSTRAINT fk_gperson_ist FOREIGN KEY (ist_person_id) REFERENCES getraenke_personen(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    }
    if (!ovb_table_exists($pdo, 'getraenke_striche')) {
        $pdo->exec("CREATE TABLE getraenke_striche (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $say('Tabellen der Strichliste angelegt.');
    }
    $merken('121_strichliste');

    /* ---------- 122: Strichliste: Person = Benutzer oder Kontakt, Zahlungsbitte per E-Mail ---------- */
    if (ovb_table_exists($pdo, 'getraenke_personen') && !ovb_column_exists($pdo, 'getraenke_personen', 'user_id')) {
        $pdo->exec('ALTER TABLE getraenke_personen
            ADD COLUMN user_id INT UNSIGNED NULL AFTER ist_person_id,
            ADD COLUMN contact_id INT UNSIGNED NULL AFTER user_id,
            ADD COLUMN angefragt_am DATETIME NULL AFTER contact_id,
            ADD COLUMN angefragt_bis_id INT UNSIGNED NULL AFTER angefragt_am,
            ADD COLUMN angefragt_betrag DECIMAL(8,2) NULL AFTER angefragt_bis_id,
            ADD UNIQUE KEY uq_gperson_user (user_id),
            ADD UNIQUE KEY uq_gperson_kontakt (contact_id),
            ADD CONSTRAINT fk_gperson_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
            ADD CONSTRAINT fk_gperson_kontakt FOREIGN KEY (contact_id) REFERENCES contacts(id) ON DELETE SET NULL');
        $say('Strichliste: Personen lassen sich mit Benutzern und Kontakten verknuepfen.');
    }
    $merken('122_strichliste_abrechnung');

    /* ---------- 123: Funkmessung – Feldstaerke und Funkzelle mit Standort per QR-Code ---------- */
    if (ovb_table_exists($pdo, 'connectors') && !ovb_column_exists($pdo, 'connectors', 'fuer_funkmessung')) {
        $pdo->exec('ALTER TABLE connectors ADD COLUMN fuer_funkmessung TINYINT(1) NOT NULL DEFAULT 0 AFTER fuer_einweisung');
    }
    if (!ovb_table_exists($pdo, 'funkmessungen')) {
        $pdo->exec("CREATE TABLE funkmessungen (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $say('Tabelle funkmessungen angelegt.');
    }
    $merken('123_funkmessung');
}

/**
 * Beschriftung, Hinweis, Typ und Gruppe der Einstellungen aus seed.sql
 * uebernehmen. Der gespeicherte Wert (svalue) bleibt, wie er ist.
 */
function ovb_refresh_setting_texts(PDO $pdo, string $seedFile): int
{
    if (!is_file($seedFile)) {
        return 0;
    }
    $n = 0;
    $st = $pdo->prepare(
        'UPDATE settings SET label = ?, hint = ?, stype = ?, sgroup = ?, sort_order = ?
         WHERE skey = ? AND (label <> ? OR hint <> ? OR stype <> ? OR sgroup <> ? OR sort_order <> ?)'
    );
    foreach (ovb_seed_settings((string)file_get_contents($seedFile)) as $r) {
        $st->execute([
            $r['label'], $r['hint'], $r['stype'], $r['sgroup'], $r['sort'],
            $r['skey'],
            $r['label'], $r['hint'], $r['stype'], $r['sgroup'], $r['sort'],
        ]);
        $n += $st->rowCount();
    }
    return $n;
}

/**
 * Die Einstellungszeilen aus seed.sql lesen. Reine Funktion, damit sie sich
 * ohne Datenbank pruefen laesst.
 * Format je Zeile: ('skey','svalue','label','hint','stype','sgroup',sort),
 */
function ovb_seed_settings(string $sql): array
{
    $out = [];
    $muster = "/^\('([a-z0-9_]+)','((?:[^']|'')*)','((?:[^']|'')*)','((?:[^']|'')*)',"
        . "'([a-z]+)','((?:[^']|'')*)',(\d+)\)[,;]\s*$/mi";
    if (!preg_match_all($muster, $sql, $treffer, PREG_SET_ORDER)) {
        return $out;
    }
    $entf = static fn(string $v): string => str_replace("''", "'", $v);
    foreach ($treffer as $m) {
        $out[] = [
            'skey'   => $m[1],
            'label'  => $entf($m[3]),
            'hint'   => $entf($m[4]),
            'stype'  => $m[5],
            'sgroup' => $entf($m[6]),
            'sort'   => (int)$m[7],
        ];
    }
    return $out;
}

/**
 * Eine ENUM-Spalte auf eine neue Werteliste setzen. Ein schlichtes MODIFY
 * scheitert im strengen SQL-Modus an jeder Zeile, deren Wert nicht in der
 * neuen Liste steht (Fehler 1265 „Data truncated"). Darum: Zeilen mit
 * unbekanntem Wert entfernen, dann ohne strengen Modus ändern.
 */
function ovb_enum_setzen(PDO $pdo, string $table, string $column, array $werte, string $rest = 'NOT NULL'): int
{
    $liste = implode(',', array_map(static fn($w) => $pdo->quote($w), $werte));
    $geloescht = $pdo->exec("DELETE FROM `$table` WHERE `$column` = '' OR `$column` NOT IN ($liste)");
    $modus = (string)$pdo->query('SELECT @@SESSION.sql_mode')->fetchColumn();
    $pdo->exec("SET SESSION sql_mode = ''");
    try {
        $pdo->exec("ALTER TABLE `$table` MODIFY `$column` ENUM($liste) $rest");
    } finally {
        $pdo->exec('SET SESSION sql_mode = ' . $pdo->quote($modus));
    }
    return (int)$geloescht;
}

function ovb_constraint_exists(PDO $pdo, string $table, string $name): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.table_constraints
         WHERE constraint_schema = DATABASE() AND table_name = ? AND constraint_name = ?'
    );
    $st->execute([$table, $name]);
    return (int)$st->fetchColumn() > 0;
}
