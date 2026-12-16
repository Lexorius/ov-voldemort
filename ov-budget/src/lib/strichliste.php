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
 * Das Lager rührt die Strichliste nicht an: Es zählt Kästen, sie zählt Flaschen.
 */

/** Höchstens so viele Striche auf einmal von Hand – ein Tippfehler soll keine Tausend ergeben */
const STRICH_MAX_ANZAHL = 99;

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
    return $id ? db_row('SELECT * FROM getraenke_personen WHERE id = ?', [$id]) : null;
}

function strich_personen(): array
{
    return db_all('SELECT * FROM getraenke_personen ORDER BY name');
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
    db_exec('UPDATE getraenke_personen SET ist_person_id = ?, neu = 0 WHERE id = ? OR ist_person_id = ?',
        [(int)$ziel['id'], (int)$p['id'], (int)$p['id']]);
    audit('strichliste.zugeordnet', 'strich_person', (int)$ziel['id'], (string)$p['name'] . ' = ' . (string)$ziel['name']);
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
                          SUM(s.anzahl) AS anzahl, SUM(s.anzahl * s.preis) AS betrag, MAX(s.id) AS bis_id
                   FROM getraenke_striche s JOIN getraenke_personen p ON p.id = s.person_id
                   WHERE s.bezahlt_am IS NULL GROUP BY COALESCE(p.ist_person_id, p.id), s.getraenk_id');
}

/**
 * Personen gegen Getränke: [person_id => ['je' => [getraenk_id => n], 'anzahl', 'betrag', 'bis_id']].
 * Reine Funktion.
 */
function strich_tabelle(array $offen): array
{
    $out = [];
    foreach ($offen as $o) {
        $pid = (int)$o['person_id'];
        $z = $out[$pid] ?? ['je' => [], 'anzahl' => 0, 'betrag' => 0.0, 'bis_id' => 0];
        $z['je'][(int)$o['getraenk_id']] = (int)$o['anzahl'];
        $z['anzahl'] += (int)$o['anzahl'];
        $z['betrag'] = round($z['betrag'] + (float)$o['betrag'], 2);
        $z['bis_id'] = max($z['bis_id'], (int)$o['bis_id']);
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
