<?php
/**
 * Automatische Abrufe: Stein.APP und Divera 24/7.
 * Aufruf: /cron.php?token=...   (Token in den Einstellungen hinterlegen)
 * Alternativ per CLI: php public/cron.php
 *
 * Der Aufruf darf oft kommen (im Add-on jede Minute) – jeder Abruf prüft
 * selbst, ob er an der Reihe ist.
 */
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$cli = PHP_SAPI === 'cli';
if (!$cli) {
    header('Content-Type: text/plain; charset=UTF-8');
}

// Beide Anbindungen teilen sich den Token; der alte Divera-Token gilt weiter
$tokens = array_values(array_filter([
    (string)setting('cron_token', ''),
    (string)setting('divera_cron_token', ''),
]));

if (!$cli) {
    if (!$tokens) {
        http_response_code(403);
        exit("Der automatische Abruf ist nicht aktiviert (kein Token hinterlegt).\n");
    }
    $gegeben = (string)($_GET['token'] ?? '');
    $passt = false;
    foreach ($tokens as $t) {
        $passt = hash_equals($t, $gegeben) || $passt;
    }
    if (!$passt) {
        http_response_code(403);
        exit("Ungültiges Token.\n");
    }
}

/*
 * Die Abrufe laufen unabhängig voneinander: Scheitert einer, laufen die
 * anderen trotzdem. Stein.APP und Divera schreiben in verschiedene Felder;
 * gemeinsame (Kennzeichen, ISSI, Funkrufname) füllt Divera nur, wenn sie leer sind.
 */
$abrufe = [
    'Stein.APP'         => static fn() => stein_enabled() ? [stein_sync()] : [],
    'Divera-Stammdaten' => static fn() => divera_vehicles_enabled() ? [divera_vehicles_sync_master()] : [],
    'Divera-Funkstatus' => static fn() => divera_vehicles_enabled() ? [divera_vehicles_sync_status()] : [],
    'Divera-Termine'    => static function (): array {
        if (!divera_termine_aktiv()) {
            return [];
        }
        $r = divera_termine_cron();
        if ($r['gesendet'] === 0 && $r['fehler'] === 0 && $r['geprueft'] === 0) {
            return [];
        }
        return [['status' => $r['fehler'] > 0 ? 'fehler' : 'ok', 'message' => sprintf('%d Termin(e) nach Divera, %d Stand geholt%s', $r['gesendet'], $r['geprueft'],
            $r['meldungen'] ? ' – ' . implode(' · ', array_slice($r['meldungen'], 0, 3)) : '')]];
    },
    'QR-Standortmeldungen' => static function (): array {
        if (!connector_due()) {
            return [];
        }
        $res = connector_fetch_all();
        if ($res['geholt'] === 0 && $res['fehler'] === 0) {
            return [];
        }
        return [['status' => $res['fehler'] ? 'fehler' : 'ok', 'message' => sprintf(
            '%d Meldung(en) geholt, %d übernommen, %d Parkposition(en)%s',
            $res['geholt'], $res['uebernommen'], $res['parkpositionen'],
            $res['fehler'] ? ', ' . $res['fehler'] . ' unbrauchbar' : ''
        )]];
    },
    'Bestandsmeldungen' => static function (): array {
        if (!connector_bestand_due()) {
            return [];
        }
        $res = connector_bestand_sync();
        if ($res['gesendet'] === 0 && $res['geholt'] === 0 && $res['fehler'] === 0) {
            return [];
        }
        return [['status' => $res['fehler'] ? 'fehler' : 'ok', 'message' => sprintf(
            '%d Meldung(en) geholt, %d übernommen%s',
            $res['geholt'], $res['uebernommen'],
            $res['fehler'] ? ', ' . $res['fehler'] . ' unbrauchbar' : ''
        )]];
    },
    'Einladungen'       => static function (): array {
        if (!connector_events_due()) {
            return [];
        }
        $res = connector_events_sync();
        if ($res['gesendet'] === 0 && $res['geholt'] === 0 && $res['fehler'] === 0) {
            return [];
        }
        return [['status' => $res['fehler'] ? 'fehler' : 'ok', 'message' => sprintf(
            '%d Connector(en) neu angemeldet, %d Rückmeldung(en) geholt, %d übernommen%s',
            $res['gesendet'], $res['geholt'], $res['uebernommen'],
            $res['fehler'] ? ', ' . $res['fehler'] . ' unbrauchbar' : ''
        )]];
    },
    'Zählerstände'      => static function (): array {
        $aus = [];
        $ha = verbrauch_ha_sync();
        if ($ha['gelesen'] > 0) {
            $aus[] = ['status' => $ha['fehler'] ? 'fehler' : 'ok', 'message' => sprintf(
                'Home Assistant: %d gelesen, %d neue Stände%s', $ha['gelesen'], $ha['neu'],
                $ha['fehler'] ? ', ' . $ha['fehler'] . ' Fehler' : '')];
        }
        if (connector_zaehler_due()) {
            $res = connector_zaehler_sync();
            if ($res['gesendet'] > 0 || $res['geholt'] > 0 || $res['fehler'] > 0) {
                $aus[] = ['status' => $res['fehler'] ? 'fehler' : 'ok', 'message' => sprintf(
                    'QR: %d Meldung(en) geholt, %d übernommen%s', $res['geholt'], $res['uebernommen'],
                    $res['fehler'] ? ', ' . $res['fehler'] . ' unbrauchbar' : '')];
            }
        }
        return $aus;
    },
    'Abstimmungen' => static function (): array {
        if (!connector_umfragen_due()) {
            return [];
        }
        $res = connector_umfragen_sync();
        if ($res['gesendet'] === 0 && $res['geholt'] === 0 && $res['fehler'] === 0) {
            return [];
        }
        return [['status' => $res['fehler'] ? 'fehler' : 'ok', 'message' => sprintf(
            '%d Antwort(en) geholt, %d übernommen%s%s', $res['geholt'], $res['uebernommen'],
            $res['fehler'] ? ', ' . $res['fehler'] . ' unbrauchbar' : '',
            $res['gesendet'] ? ', ' . $res['gesendet'] . ' Connector(en) neu versorgt' : '')]];
    },
    'Getränke' => static function (): array {
        if (!connector_getraenke_due()) {
            return [];
        }
        $res = connector_getraenke_sync();
        if ($res['gesendet'] === 0 && $res['geholt'] === 0 && $res['fehler'] === 0) {
            return [];
        }
        return [['status' => $res['fehler'] ? 'fehler' : 'ok', 'message' => sprintf(
            'QR: %d Meldung(en) geholt, %d übernommen%s', $res['geholt'], $res['uebernommen'],
            $res['fehler'] ? ', ' . $res['fehler'] . ' unbrauchbar' : '')]];
    },
    'Einweisung' => static function (): array {
        if (!einweisung_due()) {
            return [];
        }
        $res = einweisung_sync();
        if ($res['gesendet'] === 0 && $res['geholt'] === 0 && $res['fehler'] === 0) {
            return [];
        }
        return [['status' => $res['fehler'] ? 'fehler' : 'ok', 'message' => sprintf(
            'QR: %d Einweisung(en) geholt, %d übernommen%s%s', $res['geholt'], $res['uebernommen'],
            $res['fehler'] ? ', ' . $res['fehler'] . ' unbrauchbar' : '', $res['gedruckt'] ? ', ' . $res['gedruckt'] . ' gedruckt' : '')]];
    },
    'Funkmessung' => static function (): array {
        if (!funk_due()) {
            return [];
        }
        $res = funk_sync();
        if ($res['gesendet'] === 0 && $res['geholt'] === 0) {
            return [];
        }
        return [['status' => $res['fehler'] ? 'fehler' : 'ok', 'message' => sprintf(
            'QR: %d Funkmessung(en) geholt, %d übernommen%s', $res['geholt'], $res['uebernommen'],
            $res['fehler'] ? ', ' . $res['fehler'] . ' unbrauchbar' : '')]];
    },
    'Newsletter' => static function (): array {
        $aus = [];
        $r = newsletter_versand_abarbeiten(max(1, setting_int('newsletter_je_abruf', 50)));
        if ($r['gestartet'] > 0 || $r['gesendet'] > 0 || $r['fehler'] > 0 || $r['fertig'] > 0) {
            $aus[] = ['status' => $r['fehler'] ? 'fehler' : 'ok', 'message' => sprintf('%d Mail(s) verschickt%s%s%s', $r['gesendet'],
                $r['fehler'] ? ', ' . $r['fehler'] . ' Fehler' : '', $r['gestartet'] ? ', ' . $r['gestartet'] . ' gestartet' : '', $r['fertig'] ? ', ' . $r['fertig'] . ' fertig' : '')];
        }
        if (connector_newsletter_due()) {
            $a = connector_newsletter_sync();
            if ($a['geholt'] > 0) {
                $aus[] = ['status' => 'ok', 'message' => sprintf('%d Abmeldung(en) geholt, %d neu gesperrt', $a['geholt'], $a['gesperrt'])];
            }
        }
        return $aus;
    },
    'Abstimmungsberichte' => static function (): array {
        $r = umfrage_berichte_senden();
        if ($r['gesendet'] === 0 && !$r['fehler']) {
            return [];
        }
        return [['status' => $r['fehler'] ? 'fehler' : 'ok', 'message' => sprintf('%d Bericht(e) verschickt%s',
            $r['gesendet'], $r['fehler'] ? '; Fehler: ' . implode(' · ', $r['fehler']) : '')]];
    },
    'Connector-Fußzeile' => static function (): array {
        $r = connector_push_einstellungen_all();
        if ($r['gesendet'] === 0 && !$r['fehler']) {
            return [];
        }
        return [['status' => $r['fehler'] ? 'fehler' : 'ok', 'message' => sprintf('%d Connector(en) versorgt%s',
            $r['gesendet'], $r['fehler'] ? ', nicht erreichbar: ' . implode(', ', array_keys($r['fehler'])) : '')]];
    },
    'Connector-Prüfung' => static function (): array {
        $r = connector_pruefung_taeglich();
        if ($r['geprueft'] === 0 && $r['fehler'] === 0) {
            return [];
        }
        return [['status' => $r['alarm'] || $r['fehler'] ? 'fehler' : 'ok', 'message' => sprintf(
            '%d Connector(en) geprüft%s%s', $r['geprueft'],
            $r['alarm'] ? ', ' . $r['alarm'] . ' mit ALARM' : '',
            $r['fehler'] ? ', ' . $r['fehler'] . ' nicht erreichbar' : '')]];
    },
    'Kalender'          => static function (): array {
        if (!kalender_ha_due()) {
            return [];
        }
        $r = kalender_ha_sync();
        return [['status' => $r['fehler'] ? 'fehler' : 'ok', 'message' => sprintf('%d Kalender aus Home Assistant, %d Einträge%s',
            $r['kalender'], $r['eintraege'], $r['fehler'] ? ', Fehler: ' . implode(', ', array_keys($r['fehler'])) : '')]];
    },
    'Connector-Störungen' => static function (): array {
        $n = connector_ausfall_melden();
        return $n === 0 ? [] : [['status' => 'fehler', 'message' => sprintf('Ausfall gemeldet an %d Empfänger', $n)]];
    },
    'Entfernungen'      => static function (): array {
        // !! TEST !! – genau eine Anfrage je Abruf, nur nach der eingestellten Pause
        $r = geo_warteschlange_abarbeiten();
        return $r['art'] === null ? [] : [['status' => $r['ok'] ? 'ok' : 'fehler', 'message' => $r['text']]];
    },
    'STAN-Text'         => static function (): array {
        $r = stan_text_nachholen(10);
        return $r['bearbeitet'] === 0 ? [] : [['status' => 'ok', 'message' => sprintf('%d Datei(en) gelesen, %d mit Text', $r['bearbeitet'], $r['mit_text'])]];
    },
    'STAN-Absätze'      => static function (): array {
        if (!stan_embed_aktiv()) {
            return [];
        }
        $r = stan_embed_nachholen();
        if ($r['dateien'] === 0 && $r['absaetze'] === 0 && $r['fehler'] === '') {
            return [];
        }
        return [['status' => $r['fehler'] !== '' ? 'fehler' : 'ok', 'message' => sprintf('%d Datei(en) in Absätze geteilt, %d Absätze eingelesen%s', $r['dateien'], $r['absaetze'], $r['fehler'] !== '' ? ' – ' . $r['fehler'] : '')]];
    },
    'KI-Auswertung'     => static function (): array {
        if (!ki_aktiv()) {
            return [];
        }
        $r = ki_warteschlange_abarbeiten();
        if ($r['bearbeitet'] === 0 && !$r['ruhe']) {
            return [];
        }
        return [['status' => $r['fehler'] || $r['ruhe'] ? 'fehler' : 'ok', 'message' => sprintf('%d Datei(en) ausgewertet, %d übersprungen, %d fehlgeschlagen%s',
            $r['fertig'], $r['uebersprungen'], $r['fehler'], $r['meldungen'] ? ': ' . implode('; ', $r['meldungen']) : '')]];
    },
    'Sicherung'         => static function (): array {
        $m = backup_automatisch();
        return $m === null ? [] : [['status' => 'ok', 'message' => $m]];
    },
    'Benachrichtigungen' => static function (): array {
        $n = notify_taeglich();
        $res = notify_flush();
        notify_cleanup();
        if ($res['gesendet'] === 0 && $res['fehler'] === 0 && $n === 0) {
            return [];
        }
        return [['status' => $res['fehler'] ? 'fehler' : 'ok', 'message' => sprintf(
            '%d gesendet, %d neu eingereiht%s', $res['gesendet'], $n,
            $res['fehler'] ? ', Fehler: ' . $res['meldung'] : ''
        )]];
    },
    'Home Assistant'    => static function (): array {
        $due = ha_due();
        if (!$due['faellig']) {
            return [];
        }
        $res = ha_publish($due['discovery']);
        return [['status' => 'ok', 'message' => sprintf('%d Nachricht(en) an MQTT%s',
            $res['nachrichten'], $due['discovery'] ? ', Entitäten angemeldet' : '')]];
    },
];
foreach ($abrufe as $name => $abruf) {
    try {
        foreach ($abruf() as $res) {
            if ($res['status'] !== 'wartet') {
                printf("%s: %s – %s\n", $name, $res['status'], $res['message']);
            }
        }
    } catch (Throwable $ex) {
        printf("%s: FEHLER – %s\n", $name, $ex->getMessage());
    }
}

if (!divera_enabled()) {
    exit("Divera-Anbindung ist deaktiviert oder unvollständig konfiguriert.\n");
}

$forms = db_all('SELECT * FROM divera_forms WHERE auto_import = 1 OR status_sync = 1');
if (!$forms) {
    exit("Kein Formular für den automatischen Import vorgemerkt.\n");
}

// Der Minutentakt ist für die Fahrzeuge gedacht; Formulare reichen seltener.
// Ein Abruf kann mehrere Seiten umfassen (50 Einträge je Seite).
$intervall = max(1, setting_int('divera_formular_intervall_minuten', 15));
if (time() - (int)state_get('divera_formular_letzter_abruf', '0') < $intervall * 60) {
    exit("Divera-Formulare: noch nicht an der Reihe.\n");
}
state_save('divera_formular_letzter_abruf', (string)time());

$gesamt = ['created' => 0, 'skipped' => 0, 'failed' => 0];

foreach ($forms as $form) {
    try {
        if (!(int)$form['auto_import']) {
            continue;
        }
        $res = divera_import_form($form, null);
        $gesamt['created'] += $res['created'];
        $gesamt['skipped'] += $res['skipped'];
        $gesamt['failed'] += $res['failed'];
        printf(
            "%s: %d geprüft, %d neu, %d bekannt, %d Fehler\n",
            $form['name'],
            $res['total'],
            $res['created'],
            $res['skipped'],
            $res['failed']
        );
    } catch (Throwable $ex) {
        db_insert('divera_log', [
            'form_id' => (string)$form['form_id'],
            'status'  => 'fehler',
            'message' => mb_substr($ex->getMessage(), 0, 500),
        ]);
        printf("%s: FEHLER – %s\n", $form['name'], $ex->getMessage());
    }
}

// Bearbeitungsstand zurückmelden – auch für Formulare ohne automatischen Import
foreach ($forms as $form) {
    if (!(int)($form['status_sync'] ?? 0)) {
        continue;
    }
    try {
        $st = divera_status_sync_form($form);
        if ($st['gemeldet'] > 0 || $st['fehler'] !== '') {
            printf("%s: %d Status an Divera gemeldet%s\n", $form['name'], $st['gemeldet'],
                $st['fehler'] !== '' ? ' – FEHLER: ' . $st['fehler'] : '');
        }
    } catch (Throwable $ex) {
        printf("%s: Statusmeldung FEHLER – %s\n", $form['name'], $ex->getMessage());
    }
}

// Nur ins Änderungsprotokoll, wenn sich etwas getan hat – sonst stünde dort jeder Durchlauf
if ($gesamt['created'] > 0 || $gesamt['failed'] > 0) {
    audit('divera.cron', 'divera_form', null,
        sprintf('%d neu, %d bekannt, %d Fehler', $gesamt['created'], $gesamt['skipped'], $gesamt['failed']));
}

printf("Fertig: %d neue Einträge (Wünsche oder Themen).\n", $gesamt['created']);
