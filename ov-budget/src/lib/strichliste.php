<?php
declare(strict_types=1);

/**
 * Strichliste für Getränke: Wer hat wie viele Flaschen genommen, und was ist offen?
 *
 * Striche kommen vom Handy – ein NFC-Tag am Kühlschrank öffnet die Seite des
 * Connectors, und die macht den Strich von selbst für den Namen, der auf dem Handy
 * hinterlegt ist – oder werden hier von Hand eingetragen.
 *
 * Der Weg vom Handy läuft über den Zugang des Lagerplatzes (derselbe wie beim
 * QR-Code „ist leer") und kommt verschlüsselt an. Der Name im Cookie des
 * Handys ist ebenfalls verschlüsselt: Den Schlüssel kennen nur OV-Multitool
 * und der Tag, er steht hinter dem # der Adresse und erreicht den Connector nie.
 *
 * Passt ein Name zu niemandem, wird er als „neu" angelegt und zählt schon mit;
 * die Leitung übernimmt ihn oder ordnet ihn einer Person zu. Zugeordnete
 * Schreibweisen bleiben als eigene Zeile stehen (ist_person_id), damit der
 * nächste Strich gleich richtig landet.
 *
 * Eine Person lässt sich mit einem Benutzer oder einem Kontakt verknüpfen. Von dort kommt
 * die E-Mail-Adresse für die Abrechnung: PDF mit GiroCode und die Bitte um Überweisung.
 *
 * Das Lager rührt die Strichliste nicht an: Es zählt Kästen, sie zählt Flaschen.
 */

/** Höchstens so viele Striche auf einmal von Hand – ein Tippfehler soll keine Tausend ergeben */
const STRICH_MAX_ANZAHL = 99;

/** Zeile der Tabelle für jemanden ohne offene Striche */
const STRICH_LEER = ['je' => [], 'anzahl' => 0, 'betrag' => 0.0, 'bis_id' => 0, 'angefragt' => 0.0];

/** Person samt dem, mit dem sie verknüpft ist: Name und E-Mail-Adresse von Benutzer oder Kontakt */
const STRICH_PERSON_SQL = "SELECT p.*, COALESCE(NULLIF(u.display_name, ''), u.username, NULLIF(TRIM(CONCAT(c.vorname, ' ', c.nachname)), ''), c.organisation) AS verknuepft,
        COALESCE(u.email, c.email, '') AS email
    FROM getraenke_personen p LEFT JOIN users u ON u.id = p.user_id LEFT JOIN contacts c ON c.id = p.contact_id";

/* ==================================================================== */
/* Zugang vom Handy                                                      */
/* ==================================================================== */

/** Schlüssel für den Namen im Cookie (16 Byte – ein kleiner NFC-Tag fasst nur gut 130 Zeichen) */
function strich_schluessel(): string
{
    $schluessel = b64u_decode(state_get('getraenke_strich_schluessel', ''));
    if (strlen($schluessel) !== 16) {
        $schluessel = random_bytes(16);
        state_save('getraenke_strich_schluessel', b64u_encode($schluessel));
    }
    return $schluessel;
}

/** Adresse für Tag oder QR-Code. Mit Getränk entsteht der Strich von selbst, ohne zeigt sie die Auswahl. */
function strich_url(array $c, string $token, int $getraenkId = 0): string
{
    return connector_url($c) . '/index.php?p=strich&t=' . rawurlencode($token) . ($getraenkId > 0 ? '&d=' . $getraenkId : '')
        . '#k=' . b64u_encode(strich_schluessel());
}

/**
 * Eine entschlüsselte Meldung übernehmen: ein Strich oder seine Rücknahme. Die Kennung (uid)
 * vergibt das Handy; kommt dieselbe Meldung noch einmal, entsteht kein zweiter Strich.
 * Rückgabe: ob die Meldung brauchbar war.
 */
function strich_meldung_anwenden(array $standort, array $daten, int $ts): bool
{
    $uid = static fn(mixed $wert): string => is_string($wert) && preg_match('/^[a-f0-9]{32}$/', $wert) ? $wert : '';
    if (isset($daten['storno'])) {
        if (($id = $uid($daten['storno'])) === '') {
            return false;
        }
        db_exec('DELETE FROM getraenke_striche WHERE uid = ? AND bezahlt_am IS NULL', [$id]);
        return true;
    }
    $s = is_array($daten['strich'] ?? null) ? $daten['strich'] : [];
    $id = $uid($s['uid'] ?? null);
    $getraenk = is_scalar($s['g'] ?? null) ? getraenk_find((int)$s['g']) : null;
    if ($id === '' || $getraenk === null) {
        return false;
    }
    $person = strich_person_zum_namen(is_string($s['name'] ?? null) ? $s['name'] : '');
    if ($person === null) {
        return false;
    }
    strich_eintragen($person, $getraenk, 1, $id, (int)$standort['id'], date('Y-m-d H:i:s', $ts > 0 ? $ts : time()));
    return true;
}

/* ==================================================================== */
/* Personen                                                              */
/* ==================================================================== */

/** Leerraum und Steuerzeichen glätten; „" heißt: kein brauchbarer Name. Reine Funktion. */
function strich_name_sauber(string $name): string
{
    $name = trim(mb_substr(trim((string)preg_replace('/[\x00-\x1f\x7f\s]+/u', ' ', $name)), 0, 60));
    return mb_strlen($name) < 2 ? '' : $name;
}

/**
 * Person zu einem Namen (Groß- und Kleinschreibung egal – so vergleicht die Datenbank).
 * Unbekannte Namen werden angelegt, vom Handy als „neu"; trägt die Leitung den Namen ein
 * ($vomHandy = false), gilt er als bestätigt. Rückgabe: id oder null.
 */
function strich_person_zum_namen(string $name, bool $vomHandy = true): ?int
{
    $name = strich_name_sauber($name);
    if ($name === '') {
        return null;
    }
    db_exec('INSERT IGNORE INTO getraenke_personen (name, neu) VALUES (?, ?)', [$name, $vomHandy ? 1 : 0]);
    $p = db_row('SELECT * FROM getraenke_personen WHERE name = ?', [$name]);
    if ($p !== null && !$vomHandy && (int)$p['neu'] === 1) {
        strich_person_uebernehmen($p);
    }
    return $p !== null ? (int)($p['ist_person_id'] ?: $p['id']) : null;
}

function strich_person_find(?int $id): ?array
{
    return $id ? db_row(STRICH_PERSON_SQL . ' WHERE p.id = ?', [$id]) : null;
}

function strich_personen(): array
{
    return db_all(STRICH_PERSON_SQL . ' ORDER BY p.name');
}

/** Einen neuen Namen als eigene Person übernehmen – oder eine Zuordnung wieder lösen */
function strich_person_uebernehmen(array $p): void
{
    db_update('getraenke_personen', ['neu' => 0, 'ist_person_id' => null], 'id = ?', [(int)$p['id']]);
    audit('strichliste.person', 'strich_person', (int)$p['id'], (string)$p['name']);
}

/** Einen Namen einer Person zuordnen; seine Striche zählen ab dann bei ihr. Rückgabe: Fehlertext oder null */
function strich_person_zuordnen(array $p, ?array $ziel): ?string
{
    if ($ziel === null || (int)$ziel['id'] === (int)$p['id'] || !empty($ziel['ist_person_id'])) {
        return 'Bitte eine andere Person der Strichliste wählen.';
    }
    // Was schon auf diesen Namen zeigte, zieht mit um – Zuordnungen gehen nie über zwei Ecken
    // und eine Schreibweise ist selbst kein Benutzer oder Kontakt, das ist nur ihre Person
    db_exec('UPDATE getraenke_personen SET ist_person_id = ?, neu = 0, user_id = NULL, contact_id = NULL WHERE id = ? OR ist_person_id = ?',
        [(int)$ziel['id'], (int)$p['id'], (int)$p['id']]);
    audit('strichliste.zugeordnet', 'strich_person', (int)$ziel['id'], (string)$p['name'] . ' = ' . (string)$ziel['name']);
    return null;
}

/**
 * Wen man einer Person zuordnen kann: [Gruppe => [Wert => Name]], Wert = u12 (Benutzer) oder k34 (Kontakt).
 * Kontakte nur für den, der sie auch sonst sehen darf.
 */
function strich_stamm(): array
{
    $out = ['Benutzer' => [], 'Kontakte' => []];
    foreach (db_all("SELECT id, COALESCE(NULLIF(display_name, ''), username) AS name FROM users WHERE is_active = 1 ORDER BY name") as $u) {
        $out['Benutzer']['u' . $u['id']] = (string)$u['name'];
    }
    foreach (can('view_contacts') ? db_all('SELECT id, titel, vorname, nachname, organisation FROM contacts WHERE is_active = 1 ORDER BY nachname, vorname, organisation') : [] as $c) {
        $out['Kontakte']['k' . $c['id']] = contact_name($c);
    }
    return array_filter($out);
}

/**
 * Person mit einem Benutzer oder Kontakt verknüpfen ('' löst die Verknüpfung). Wer schon zu einer
 * anderen Person der Liste gehört, wird mit ihr zusammengelegt, wenn der Name neu ist – sonst abgelehnt.
 * Rückgabe: Fehlertext oder null
 */
function strich_person_verknuepfen(array $p, string $wert): ?string
{
    if ($wert === '') {
        db_update('getraenke_personen', ['user_id' => null, 'contact_id' => null], 'id = ?', [(int)$p['id']]);
        audit('strichliste.verknuepfung_geloest', 'strich_person', (int)$p['id'], (string)$p['name']);
        return null;
    }
    $wer = null;
    foreach (strich_stamm() as $gruppe) {
        $wer ??= $gruppe[$wert] ?? null;
    }
    if ($wer === null || !empty($p['ist_person_id'])) {
        return 'Bitte einen Benutzer oder Kontakt wählen.';
    }
    $spalte = $wert[0] === 'u' ? 'user_id' : 'contact_id';
    $id = (int)substr($wert, 1);
    $schon = db_row(STRICH_PERSON_SQL . ' WHERE p.' . $spalte . ' = ? AND p.id <> ?', [$id, (int)$p['id']]);
    if ($schon !== null) {
        return (int)$p['neu'] === 1 ? strich_person_zuordnen($p, $schon) : $wer . ' gehört auf der Strichliste schon zu ' . $schon['name'] . '.';
    }
    db_update('getraenke_personen', ['neu' => 0, 'user_id' => null, 'contact_id' => null, $spalte => $id], 'id = ?', [(int)$p['id']]);
    audit('strichliste.verknuepft', 'strich_person', (int)$p['id'], $p['name'] . ' = ' . $wer);
    return null;
}

/** Person samt Strichen löschen. Offene Striche einer bestätigten Person gehen nicht still verloren. */
function strich_person_delete(array $p): ?string
{
    if ((int)$p['neu'] !== 1 && (int)db_val('SELECT COUNT(*) FROM getraenke_striche WHERE bezahlt_am IS NULL AND person_id IN
            (SELECT id FROM getraenke_personen WHERE id = ? OR ist_person_id = ?)', [(int)$p['id'], (int)$p['id']], 0) > 0) {
        return (string)$p['name'] . ' hat noch offene Striche – erst bezahlen oder die Striche entfernen.';
    }
    db_exec('DELETE FROM getraenke_personen WHERE id = ?', [(int)$p['id']]);
    audit('strichliste.person_geloescht', 'strich_person', (int)$p['id'], (string)$p['name']);
    return null;
}

/* ==================================================================== */
/* Striche                                                               */
/* ==================================================================== */

/** Strich eintragen, mit dem Preis von jetzt. Dieselbe Kennung zählt nur einmal. */
function strich_eintragen(int $personId, array $getraenk, int $anzahl, string $uid, ?int $standortId, string $wann, ?array $user = null): void
{
    db_exec('INSERT IGNORE INTO getraenke_striche (uid, person_id, getraenk_id, standort_id, anzahl, preis, strich_am, created_by) VALUES (?,?,?,?,?,?,?,?)',
        [$uid, $personId, (int)$getraenk['id'], $standortId, $anzahl, (float)($getraenk['strichpreis'] ?? 0), $wann, $user['id'] ?? null]);
}

/** Offene Striche je Person und Getränk; zugeordnete Namen zählen bei ihrer Person */
function strich_offen(): array
{
    return db_all('SELECT COALESCE(p.ist_person_id, p.id) AS person_id, s.getraenk_id,
                          SUM(s.anzahl) AS anzahl, SUM(s.anzahl * s.preis) AS betrag, MAX(s.id) AS bis_id,
                          SUM(IF(s.id <= COALESCE(h.angefragt_bis_id, 0), s.anzahl * s.preis, 0)) AS angefragt
                   FROM getraenke_striche s JOIN getraenke_personen p ON p.id = s.person_id
                   JOIN getraenke_personen h ON h.id = COALESCE(p.ist_person_id, p.id)
                   WHERE s.bezahlt_am IS NULL GROUP BY COALESCE(p.ist_person_id, p.id), s.getraenk_id');
}

/**
 * Personen gegen Getränke: [person_id => ['je' => [getraenk_id => n], 'anzahl', 'betrag', 'bis_id', 'angefragt']].
 * „angefragt“ ist der Teil des Betrags, um den schon per E-Mail gebeten wurde. Reine Funktion.
 */
function strich_tabelle(array $offen): array
{
    $out = [];
    foreach ($offen as $o) {
        $pid = (int)$o['person_id'];
        $z = $out[$pid] ?? STRICH_LEER;
        $z['je'][(int)$o['getraenk_id']] = (int)$o['anzahl'];
        $z['anzahl'] += (int)$o['anzahl'];
        $z['betrag'] = round($z['betrag'] + (float)$o['betrag'], 2);
        $z['bis_id'] = max($z['bis_id'], (int)$o['bis_id']);
        $z['angefragt'] = round($z['angefragt'] + (float)$o['angefragt'], 2);
        $out[$pid] = $z;
    }
    return $out;
}

/**
 * Offene Striche einer Person als bezahlt abhaken – nur die, die beim Kassieren auf dem Schirm
 * standen (bis $bisId). Was inzwischen dazukam, bleibt offen. Rückgabe: Betrag.
 */
function strich_bezahlt(array $p, int $bisId): float
{
    $wo = 'bezahlt_am IS NULL AND id <= ? AND person_id IN (SELECT id FROM getraenke_personen WHERE id = ? OR ist_person_id = ?)';
    $werte = [$bisId, (int)$p['id'], (int)$p['id']];
    $betrag = (float)db_val('SELECT COALESCE(SUM(anzahl * preis), 0) FROM getraenke_striche WHERE ' . $wo, $werte, 0);
    if (db_exec('UPDATE getraenke_striche SET bezahlt_am = NOW() WHERE ' . $wo, $werte) > 0) {
        audit('strichliste.bezahlt', 'strich_person', (int)$p['id'], (string)$p['name'] . ': ' . money($betrag));
    }
    return $betrag;
}

/** Die letzten Striche, neueste zuerst */
function strich_letzte(int $limit = 40): array
{
    return db_all('SELECT s.*, p.name AS person_name, g.name AS getraenk_name, o.name AS standort_name, u.display_name AS benutzer
                   FROM getraenke_striche s
                   JOIN getraenke_personen p ON p.id = s.person_id
                   JOIN getraenke g ON g.id = s.getraenk_id
                   LEFT JOIN standorte o ON o.id = s.standort_id
                   LEFT JOIN users u ON u.id = s.created_by
                   ORDER BY s.id DESC LIMIT ' . max(1, min(500, $limit)));
}

/** Einen offenen Strich entfernen. Rückgabe: ob es ihn gab */
function strich_loeschen(int $id): bool
{
    $s = db_row('SELECT s.anzahl, p.name AS person_name, g.name AS getraenk_name FROM getraenke_striche s
                 JOIN getraenke_personen p ON p.id = s.person_id JOIN getraenke g ON g.id = s.getraenk_id
                 WHERE s.id = ? AND s.bezahlt_am IS NULL', [$id]);
    if ($s === null || db_exec('DELETE FROM getraenke_striche WHERE id = ? AND bezahlt_am IS NULL', [$id]) < 1) {
        return false;
    }
    audit('strichliste.strich_entfernt', 'strich', $id, $s['anzahl'] . ' × ' . $s['getraenk_name'] . ' · ' . $s['person_name']);
    return true;
}

/* ==================================================================== */
/* Abrechnung: PDF, GiroCode, E-Mail                                     */
/* ==================================================================== */

/** Das Vereinskonto aus den Einstellungen; null, solange Inhaber oder gültige IBAN fehlen */
function strich_konto(): ?array
{
    $inhaber = trim((string)setting('getraenke_konto_inhaber', ''));
    $iban = iban_sauber((string)setting('getraenke_konto_iban', ''));
    return $inhaber !== '' && $iban !== '' ? ['inhaber' => $inhaber, 'iban' => $iban] : null;
}

/** Warum geht an diese Person gerade keine Zahlungsbitte? '' = es geht. */
function strich_mail_hindernis(array $p, float $betrag, ?array $konto, bool $mailBereit): string
{
    return match (true) {
        $konto === null && trim((string)setting('getraenke_konto_inhaber', '')) === '' => 'Kontoinhaber fehlt in den Einstellungen',
        $konto === null && trim((string)setting('getraenke_konto_iban', '')) === '' => 'IBAN fehlt in den Einstellungen',
        $konto === null => 'IBAN in den Einstellungen ist ungültig',
        !$mailBereit => 'E-Mail-Versand ist nicht eingerichtet',
        $p['verknuepft'] === null => 'mit niemandem verknüpft',
        !mail_adresse_gueltig((string)$p['email']) => 'keine E-Mail-Adresse bei ' . $p['verknuepft'],
        $betrag <= 0 => 'kein Betrag offen',
        default => '',
    };
}

/** Was eine Person gerade offen hat, je Getränk und Preis: ['posten', 'betrag', 'bis_id', 'von', 'bis'] */
function strich_rechnung(array $p): array
{
    $posten = db_all('SELECT g.name, s.preis, SUM(s.anzahl) AS anzahl, MAX(s.id) AS bis_id, MIN(s.strich_am) AS von, MAX(s.strich_am) AS bis
                      FROM getraenke_striche s JOIN getraenke g ON g.id = s.getraenk_id
                      WHERE s.bezahlt_am IS NULL AND s.person_id IN (SELECT id FROM getraenke_personen WHERE id = ? OR ist_person_id = ?)
                      GROUP BY g.id, g.name, s.preis ORDER BY g.name, s.preis', [(int)$p['id'], (int)$p['id']]);
    $betrag = 0.0;
    foreach ($posten as $z) {
        $betrag = round($betrag + (int)$z['anzahl'] * (float)$z['preis'], 2);
    }
    return ['posten' => $posten, 'betrag' => $betrag, 'bis_id' => $posten ? max(array_map('intval', array_column($posten, 'bis_id'))) : 0,
        'von' => $posten ? min(array_column($posten, 'von')) : null, 'bis' => $posten ? max(array_column($posten, 'bis')) : null];
}

function strich_zweck(array $p, int $jetzt): string
{
    return 'Getränke ' . $p['name'] . ' ' . date('d.m.Y', $jetzt);
}

/** QR-Code zum Überweisen, als Matrix */
function strich_girocode(array $konto, array $p, float $betrag, int $jetzt): array
{
    return qr_matrix(girocode_text($konto['inhaber'], $konto['iban'], $betrag, strich_zweck($p, $jetzt)));
}

/** Abrechnung einer Person als PDF; mit Konto steht der GiroCode dabei */
function strich_pdf_person(array $p, array $rechnung, ?array $konto, ?int $jetzt = null): string
{
    $jetzt ??= time();
    $ov = trim((string)setting('ov_name', ''));
    $pdf = new OvbPdf('Getränke-Abrechnung – ' . $p['name'], $ov !== '' ? $ov : 'OV-Multitool', $jetzt);
    $pdf->titel('Getränke-Abrechnung');
    $pdf->absatz($ov, false, 0.0, true);
    $pdf->abstand(10);
    $pdf->schluessel('Name', (string)$p['name']);
    $pdf->schluessel('Stand', date('d.m.Y', $jetzt));
    $pdf->schluessel('Zeitraum', $rechnung['von'] !== null ? de_date(substr((string)$rechnung['von'], 0, 10)) . ' bis ' . de_date(substr((string)$rechnung['bis'], 0, 10)) : '');
    $pdf->abstand(12);
    $pdf->zeile([['Getränk', 270.0], ['Anzahl', -60.0], ['Preis', -70.0], ['Betrag', -80.0]], true);
    $pdf->linie();
    foreach ($rechnung['posten'] as $z) {
        $pdf->zeile([[(string)$z['name'], 270.0], [(string)(int)$z['anzahl'], -60.0], [money((float)$z['preis']), -70.0], [money((int)$z['anzahl'] * (float)$z['preis']), -80.0]]);
    }
    $pdf->linie();
    $pdf->zeile([['Offen', 400.0], [money($rechnung['betrag']), -80.0]], true);
    if ($konto !== null && $rechnung['betrag'] > 0) {
        $pdf->abstand(14);
        $pdf->ueberschrift('Bitte überweisen');
        $pdf->schluessel('Empfänger', $konto['inhaber']);
        $pdf->schluessel('IBAN', trim(chunk_split($konto['iban'], 4, ' ')));
        $pdf->schluessel('Betrag', money($rechnung['betrag']));
        $pdf->schluessel('Zweck', strich_zweck($p, $jetzt));
        $pdf->abstand(12);
        $pdf->qr(strich_girocode($konto, $p, $rechnung['betrag'], $jetzt), 130.0);
        $pdf->abstand(14);    // weißer Rand: vier Felder
        $pdf->absatz('GiroCode: mit der Banking-App scannen, die Überweisung ist dann ausgefüllt.', false, 0.0, true);
    }
    return $pdf->ausgabe();
}

/** Gesamtliste als PDF: alle mit offenen Strichen */
function strich_pdf_gesamt(array $personen, array $tabelle, ?int $jetzt = null): string
{
    $jetzt ??= time();
    $ov = trim((string)setting('ov_name', ''));
    $pdf = new OvbPdf('Strichliste Getränke', $ov !== '' ? $ov : 'OV-Multitool', $jetzt);
    $pdf->titel('Strichliste Getränke');
    $pdf->absatz(($ov !== '' ? $ov . ' · ' : '') . 'Stand ' . date('d.m.Y H:i', $jetzt), false, 0.0, true);
    $pdf->abstand(12);
    $pdf->zeile([['Name', 220.0], ['Striche', -60.0], ['Offen', -80.0], ['  Um Zahlung gebeten', 120.0]], true);
    $pdf->linie();
    $striche = 0;
    $summe = 0.0;
    foreach ($personen as $p) {
        $z = $tabelle[(int)$p['id']] ?? null;
        if ($z === null) {
            continue;
        }
        $striche += $z['anzahl'];
        $summe = round($summe + $z['betrag'], 2);
        $pdf->zeile([[(string)$p['name'], 220.0], [(string)$z['anzahl'], -60.0], [money($z['betrag']), -80.0],
            [$z['angefragt'] > 0 ? '  ' . de_date(substr((string)$p['angefragt_am'], 0, 10)) : '', 120.0]]);
    }
    $pdf->linie();
    $pdf->zeile([['Summe', 220.0], [(string)$striche, -60.0], [money($summe), -80.0]], true);
    return $pdf->ausgabe();
}

/**
 * Person per E-Mail um Überweisung bitten: Text, Abrechnung als PDF, GiroCode als Bild.
 * Mit $nurNeues bleibt weg, wer um genau diesen Stand schon gebeten wurde – auch wenn zwei gleichzeitig
 * auf „an alle“ drücken. Rückgabe: ob eine E-Mail hinausging; wirft MailException.
 */
function strich_anfordern(array $p, array $konto, bool $nurNeues = false, ?int $jetzt = null): bool
{
    $jetzt ??= time();
    $r = strich_rechnung($p);
    if ($r['betrag'] <= 0 || !mail_adresse_gueltig((string)$p['email'])) {
        return false;
    }
    $betrag = number_format($r['betrag'], 2, '.', '');
    // Erst merken, dann senden: So gewinnt bei zwei Klicks nur einer
    if (db_exec('UPDATE getraenke_personen SET angefragt_am = ?, angefragt_bis_id = ?, angefragt_betrag = ? WHERE id = ?'
            . ($nurNeues ? ' AND NOT (angefragt_bis_id <=> ? AND angefragt_betrag <=> ?)' : ''),
        array_merge([date('Y-m-d H:i:s', $jetzt), $r['bis_id'], $betrag, (int)$p['id']], $nurNeues ? [$r['bis_id'], $betrag] : [])) < 1 && $nurNeues) {
        return false;
    }
    $ov = trim((string)setting('ov_name', ''));
    $text = 'Hallo ' . $p['name'] . ",\n\n"
        . 'auf der Getränke-Strichliste stehen bei dir ' . money($r['betrag']) . " offen:\n\n"
        . implode("\n", array_map(static fn(array $z): string => '- ' . (int)$z['anzahl'] . ' × ' . $z['name'] . ' zu ' . money((float)$z['preis']), $r['posten'])) . "\n\n"
        . "Bitte überweise den Betrag auf das Vereinskonto:\n\n"
        . 'Empfänger: ' . $konto['inhaber'] . "\n"
        . 'IBAN: ' . trim(chunk_split($konto['iban'], 4, ' ')) . "\n"
        . 'Betrag: ' . money($r['betrag']) . "\n"
        . 'Verwendungszweck: ' . strich_zweck($p, $jetzt) . "\n\n"
        . "Am schnellsten geht es mit dem GiroCode im Anhang: mit der Banking-App scannen oder das Bild dort öffnen.\n"
        . "Wenn du schon bezahlt hast, ist diese Nachricht erledigt.\n\n"
        . "Viele Grüße\n" . ($ov !== '' ? $ov : 'OV-Multitool') . "\n";
    try {
        mail_senden((string)$p['email'], 'Getränke: bitte ' . money($r['betrag']) . ' überweisen', $text, (string)$p['name'], [
            ['name' => 'Getraenke-Abrechnung.pdf', 'mime' => 'application/pdf', 'inhalt' => strich_pdf_person($p, $r, $konto, $jetzt)],
            ['name' => 'GiroCode.png', 'mime' => 'image/png', 'inhalt' => qr_png(strich_girocode($konto, $p, $r['betrag'], $jetzt))],
        ]);
    } catch (Throwable $ex) {
        db_update('getraenke_personen', ['angefragt_am' => $p['angefragt_am'], 'angefragt_bis_id' => $p['angefragt_bis_id'], 'angefragt_betrag' => $p['angefragt_betrag']], 'id = ?', [(int)$p['id']]);
        throw $ex;
    }
    audit('strichliste.angefragt', 'strich_person', (int)$p['id'], $p['name'] . ': ' . money($r['betrag']));
    return true;
}

/**
 * Alle mit offenem Betrag um Überweisung bitten. Scheitern zwei E-Mails nacheinander, liegt es am
 * Mailserver: dann ist Schluss, statt bei jedem auf ihn zu warten. Rückgabe: ['gesendet', 'fehler' => [Text, …]]
 */
function strich_alle_anfordern(array $konto): array
{
    // Viele E-Mails dauern; wer die Seite schließt, soll den Versand nicht halb abbrechen
    ignore_user_abort(true);
    set_time_limit(0);
    $gesendet = $hintereinander = 0;
    $fehler = [];
    foreach (strich_personen() as $p) {
        if (!empty($p['ist_person_id']) || (int)$p['neu'] === 1) {
            continue;
        }
        try {
            if (strich_anfordern($p, $konto, true)) {
                $gesendet++;
                $hintereinander = 0;
            }
        } catch (Throwable $ex) {
            $fehler[] = $p['name'] . ': ' . $ex->getMessage();
            if (++$hintereinander === 2) {
                $fehler[] = 'abgebrochen, der Rest wurde nicht versucht';
                break;
            }
        }
    }
    return ['gesendet' => $gesendet, 'fehler' => $fehler];
}
