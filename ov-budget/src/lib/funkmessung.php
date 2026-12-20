<?php
declare(strict_types=1);

/*
 * Funkmessung: Feldstärke und Funkzelle des TETRA-Netzes, gemessen unterwegs.
 *
 * Wer misst, öffnet über einen QR-Code die Seite eines Connectors, liest am Funkgerät
 * Feldstärke und Funkzelle ab und tippt sie ein. Das Handy legt Standort, Genauigkeit
 * und Uhrzeit dazu und verschlüsselt alles für OV-Multitool – der Connector sieht nur,
 * dass ein Paket ankam. Hier werden die Messungen abgeholt, geprüft und abgelegt:
 * als Rohdaten (Liste, CSV) und als Raster über der Karte.
 *
 * Das Raster rechnet nur in der Nähe von Messungen. Wo niemand gemessen hat, bleibt
 * die Karte leer – eine Farbe dort wäre geraten.
 */

/** So oft holt der Zeitplan Messungen ab (Minuten) */
const FUNKMESSUNG_INTERVALL_MINUTEN = 5;

/** Womit gemessen wurde – ein Fahrzeugfunkgerät mit Dachantenne empfängt am selben Ort deutlich besser */
const FUNK_GERAETE = ['hrt' => 'Handfunkgerät', 'mrt' => 'Fahrzeugfunkgerät'];

/** Was als Feldstärke durchgeht (dBm) – darunter empfängt kein Gerät, darüber steht man an der Antenne */
const FUNK_DBM_MIN = -130;
const FUNK_DBM_MAX = -20;

/** Mit diesem Wert geht „kein Empfang" ins Raster ein: unter der Empfindlichkeit der Geräte */
const FUNK_OHNE_NETZ_DBM = -115;

/** Eine Messung darf so alt ankommen – im Funkloch wartet sie auf dem Handy aufs Netz (Tage) */
const FUNK_ALTER_TAGE = 30;

/** So viele Messungen rechnet die Karte höchstens ein (die neuesten) */
const FUNK_KARTE_MAX = 10000;

/** Reichweiten des Rasters zur Auswahl (Meter) */
const FUNK_REICHWEITEN = [100, 200, 300, 500, 1000];

/**
 * Stufen der Karte: ab welcher Feldstärke (dBm), wie sie heißt, welche Farbe. Blau heißt
 * brauchbar, Rot heißt Lücke, Grau liegt dazwischen – auch ohne Rot-Grün-Unterscheidung lesbar.
 * Die Grenzen sind Erfahrungswerte für Handfunkgeräte, keine Norm.
 */
const FUNK_STUFEN = [
    ['ab' => -75,  'name' => 'sehr gut',            'farbe' => '#2166ac'],
    ['ab' => -85,  'name' => 'gut',                 'farbe' => '#67a9cf'],
    ['ab' => -95,  'name' => 'ausreichend',         'farbe' => '#8c8c8c'],
    ['ab' => -105, 'name' => 'schwach',             'farbe' => '#ef8a62'],
    ['ab' => null, 'name' => 'kaum / kein Empfang', 'farbe' => '#b2182b'],
];

/* ==================================================================== */
/* Zugang und Abgleich mit dem Connector                                 */
/* ==================================================================== */

/** Der Zugang im QR-Code – beim Connector steht er nur als Prüfsumme. Wird beim ersten Gebrauch erzeugt. */
function funk_zugang(): string
{
    $token = state_get('funkmessung_token', '');
    if (!preg_match('/^[A-Za-z0-9_-]{20,80}$/', $token)) {
        $token = connector_token_neu();
        state_save('funkmessung_token', $token);
    }
    return $token;
}

/** Neuen Zugang erzeugen – der bisherige QR-Code gilt danach nicht mehr */
function funk_zugang_erneuern(): void
{
    state_save('funkmessung_token', '');
    funk_zugang();
    audit('funkmessung.code_erneuert', 'funkmessung');
}

/** Adresse im QR-Code */
function funk_qr_url(array $c): string
{
    return connector_url($c) . '/index.php?p=funk&t=' . rawurlencode(funk_zugang());
}

/** Zugang anmelden – geschickt wird nur, wenn sich etwas geändert hat */
function funk_push(array $c, bool $erzwingen = false): array
{
    $kennung = connector_kennung(funk_zugang());
    $merker = 'connector_funkmessung_' . (int)$c['id'];
    if (!$erzwingen && state_get($merker, '') === $kennung) {
        return ['gesendet' => false];
    }
    connector_call($c, 'funkzugang', ['zugaenge' => [$kennung]]);
    state_save($merker, $kennung);
    return ['gesendet' => true];
}

/** Messungen abholen und übernehmen. Rückgabe: ['geholt', 'uebernommen', 'doppelt', 'fehler'] */
function funk_fetch(array $c): array
{
    $res = ['geholt' => 0, 'uebernommen' => 0, 'doppelt' => 0, 'fehler' => 0];
    if (!connector_taugt($c, 'funkmessung')) {
        return $res;
    }
    $antwort = connector_call($c, 'funk_abholen', ['max' => 500]);
    $meldungen = (array)($antwort['meldungen'] ?? []);
    $res['geholt'] = count($meldungen);
    $kennung = connector_kennung(funk_zugang());
    foreach ($meldungen as $m) {
        $paket = (string)($m['daten'] ?? '');
        // Messungen eines erneuerten (zurückgezogenen) Zugangs zählen nicht mehr
        if (!hash_equals($kennung, (string)($m['zugang'] ?? ''))) {
            $res['fehler']++;
            continue;
        }
        try {
            $daten = connector_entschluesseln($paket, (string)$c['pem'], ['lat', 'lng', 'zeit']);
        } catch (Throwable $ex) {
            $res['fehler']++;
            continue;
        }
        $satz = funk_messung_pruefen($daten, (int)($m['ts'] ?? 0));
        if ($satz === null) {
            $res['fehler']++;
            continue;
        }
        $res[funk_ablegen($satz, substr(hash('sha256', $paket), 0, 32)) ? 'uebernommen' : 'doppelt']++;
    }
    return $res;
}

/** Anmelden und abholen bei allen Connectoren für die Funkmessung */
function funk_sync(): array
{
    $res = ['connectoren' => 0, 'gesendet' => 0, 'geholt' => 0, 'uebernommen' => 0, 'doppelt' => 0, 'fehler' => 0];
    foreach (connector_liste('funkmessung') as $c) {
        $res['connectoren']++;
        $res['gesendet'] += funk_push($c)['gesendet'] ? 1 : 0;
        foreach (funk_fetch($c) as $k => $v) {
            $res[$k] += $v;
        }
    }
    state_save('connector_funkmessung_letzter_abruf', (string)time());
    return $res;
}

/** Ist ein Abgleich fällig? */
function funk_due(?int $jetzt = null): bool
{
    $jetzt ??= time();
    if (!connector_for('funkmessung')) {
        return false;
    }
    return $jetzt - (int)state_get('connector_funkmessung_letzter_abruf', '0') >= FUNKMESSUNG_INTERVALL_MINUTEN * 60;
}

/* ==================================================================== */
/* Messungen                                                             */
/* ==================================================================== */

/**
 * Eine entschlüsselte Messung prüfen und zum Datensatz machen. $ts ist der Eingang beim
 * Connector. Die Uhrzeit nennt das Handy – eine Messung aus dem Funkloch kommt später an,
 * als sie entstand. Sie darf aber nicht nach ihrem Eingang liegen (Uhr falsch gestellt)
 * und nicht älter sein als FUNK_ALTER_TAGE; dann gilt der Eingang bzw. nichts.
 * null, wenn Standort oder Feldstärke fehlen oder nicht sein können. Reine Funktion.
 */
function funk_messung_pruefen(array $daten, int $ts, ?int $jetzt = null): ?array
{
    $jetzt ??= time();
    $ts = $ts > 0 ? min($ts, $jetzt) : $jetzt;
    $zahl = static fn(mixed $w): ?float => (is_int($w) || is_float($w) || (is_string($w) && is_numeric($w))) && is_finite((float)$w) ? (float)$w : null;

    $lat = $zahl($daten['lat'] ?? null);
    $lng = $zahl($daten['lng'] ?? null);
    if ($lat === null || $lng === null || abs($lat) > 90 || abs($lng) > 180 || ($lat == 0.0 && $lng == 0.0)) {
        return null;
    }

    $dbm = null;
    if (($daten['dbm'] ?? null) !== null) {
        $wert = $zahl($daten['dbm']);
        if ($wert === null) {
            return null;
        }
        // Die Feldstärke ist immer negativ; wer das Minus vergisst, meint es trotzdem
        $dbm = (int)round(-abs($wert));
        if ($dbm < FUNK_DBM_MIN || $dbm > FUNK_DBM_MAX) {
            return null;
        }
    }

    $text = static fn(mixed $w, int $max): string => is_string($w)
        ? mb_substr(trim((string)preg_replace('/\s+/u', ' ', (string)preg_replace('/[\x00-\x1f\x7f]/u', ' ', $w))), 0, $max) : '';
    $zelle = mb_strtoupper($text($daten['zelle'] ?? '', 20));
    if (!preg_match('/^[0-9A-ZÄÖÜ .:\/#-]*$/u', $zelle)) {
        return null;
    }
    // Eine Feldstärke ohne Funkzelle gibt es nicht – nur „kein Empfang" kommt ohne aus
    if ($dbm !== null && $zelle === '') {
        return null;
    }

    $zeit = (int)($zahl($daten['zeit'] ?? null) ?? 0);
    if ($zeit < $ts - FUNK_ALTER_TAGE * 86400) {
        return null;
    }
    $genau = $zahl($daten['genauigkeit'] ?? null);

    return [
        'gemessen_am' => date('Y-m-d H:i:s', min($zeit, $ts)),
        'lat'         => round($lat, 6),
        'lng'         => round($lng, 6),
        'genauigkeit' => $genau !== null && $genau > 0 ? (int)min(65535, round($genau)) : null,
        'dbm'         => $dbm,
        'zelle'       => $zelle,
        'geraet'      => ($daten['geraet'] ?? '') === 'mrt' ? 'mrt' : 'hrt',
        'melder'      => $text($daten['melder'] ?? '', 60),
    ];
}

/**
 * Datensatz ablegen. $uid ist die Prüfsumme des verschlüsselten Pakets: Liefert der Connector
 * dieselbe Messung noch einmal (Quittung verloren, Handy schickt doppelt), entsteht kein
 * zweiter Datensatz. Rückgabe: Ist einer entstanden?
 */
function funk_ablegen(array $satz, string $uid): bool
{
    if (db_val('SELECT id FROM funkmessungen WHERE uid = ? LIMIT 1', [$uid])) {
        return false;
    }
    db_insert('funkmessungen', ['uid' => $uid] + $satz);
    return true;
}

function funk_find(?int $id): ?array
{
    return $id ? db_row('SELECT * FROM funkmessungen WHERE id = ?', [$id]) : null;
}

function funk_delete(array $m): void
{
    db_exec('DELETE FROM funkmessungen WHERE id = ?', [(int)$m['id']]);
    audit('funkmessung.geloescht', 'funkmessung', (int)$m['id'], (string)$m['gemessen_am'] . ' · ' . funk_dbm_text($m['dbm']));
}

/** „−87 dBm" oder „kein Empfang". Reine Funktion. */
function funk_dbm_text(mixed $dbm): string
{
    return $dbm === null ? 'kein Empfang' : '−' . abs((int)$dbm) . ' dBm';
}

/** Stufe einer Feldstärke: Index in FUNK_STUFEN. Reine Funktion. */
function funk_stufe(float $dbm): int
{
    foreach (FUNK_STUFEN as $i => $s) {
        if ($s['ab'] !== null && $dbm >= $s['ab']) {
            return $i;
        }
    }
    return count(FUNK_STUFEN) - 1;
}

/* ==================================================================== */
/* Filter, Rohdaten                                                      */
/* ==================================================================== */

/**
 * Den Filter aus der Adresse lesen: von/bis (Tag), Geräteart, Funkzelle, größte erlaubte
 * Ungenauigkeit des Standorts (Meter, 0 = egal), Reichweite des Rasters, Sortierung.
 * Nur Bekanntes kommt durch. Reine Funktion.
 */
function funk_filter(array $q): array
{
    $tag = static fn(mixed $w): string => is_string($w) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $w) && strtotime($w) !== false ? $w : '';
    $von = $tag($q['von'] ?? '');
    $bis = $tag($q['bis'] ?? '');
    if ($von !== '' && $bis !== '' && $von > $bis) {
        [$von, $bis] = [$bis, $von];
    }
    $sort = is_string($q['sort'] ?? null) && isset(FUNK_SORT[$q['sort']]) ? $q['sort'] : 'zeit';
    return [
        'von'        => $von,
        'bis'        => $bis,
        'geraet'     => is_string($q['geraet'] ?? null) && isset(FUNK_GERAETE[$q['geraet']]) ? $q['geraet'] : '',
        'zelle'      => is_string($q['zelle'] ?? null) ? mb_substr(trim($q['zelle']), 0, 20) : '',
        'genau'      => max(0, min(5000, (int)(is_scalar($q['genau'] ?? null) ? $q['genau'] : 0))),
        'reichweite' => in_array((int)(is_scalar($q['reichweite'] ?? null) ? $q['reichweite'] : 0), FUNK_REICHWEITEN, true) ? (int)$q['reichweite'] : 300,
        'sort'       => $sort,
        'ab'         => ($q['richtung'] ?? '') === 'auf' ? false : (($q['richtung'] ?? '') === 'ab' ? true : $sort === 'zeit'),
    ];
}

/** Wonach die Rohdaten sortiert werden können: Name in der Adresse → Spalte */
const FUNK_SORT = ['zeit' => 'gemessen_am', 'dbm' => 'dbm', 'zelle' => 'zelle', 'genau' => 'genauigkeit', 'geraet' => 'geraet', 'melder' => 'melder'];

/** WHERE-Teil und Parameter zum Filter. Reine Funktion. */
function funk_where(array $f): array
{
    $wo = ['1 = 1'];
    $p = [];
    if (($f['von'] ?? '') !== '') {
        $wo[] = 'gemessen_am >= ?';
        $p[] = $f['von'] . ' 00:00:00';
    }
    if (($f['bis'] ?? '') !== '') {
        $wo[] = 'gemessen_am <= ?';
        $p[] = $f['bis'] . ' 23:59:59';
    }
    if (($f['geraet'] ?? '') !== '') {
        $wo[] = 'geraet = ?';
        $p[] = $f['geraet'];
    }
    if (($f['zelle'] ?? '') !== '') {
        $wo[] = 'zelle = ?';
        $p[] = $f['zelle'];
    }
    if ((int)($f['genau'] ?? 0) > 0) {
        $wo[] = 'genauigkeit IS NOT NULL AND genauigkeit <= ?';
        $p[] = (int)$f['genau'];
    }
    return [implode(' AND ', $wo), $p];
}

function funk_anzahl(array $f): int
{
    [$wo, $p] = funk_where($f);
    return (int)db_val('SELECT COUNT(*) FROM funkmessungen WHERE ' . $wo, $p, 0);
}

/** Die Rohdaten zum Filter, sortiert; ohne $limit alle */
function funk_query(array $f, ?int $limit = null, int $offset = 0): array
{
    [$wo, $p] = funk_where($f);
    $spalte = FUNK_SORT[$f['sort'] ?? 'zeit'] ?? 'gemessen_am';
    $richtung = !empty($f['ab']) ? 'DESC' : 'ASC';
    return db_all('SELECT * FROM funkmessungen WHERE ' . $wo . ' ORDER BY ' . $spalte . ' ' . $richtung . ', id ' . $richtung
        . ($limit !== null ? ' LIMIT ' . max(1, $limit) . ' OFFSET ' . max(0, $offset) : ''), $p);
}

/** Was die Karte braucht: Ort und Feldstärke der neuesten Messungen zum Filter */
function funk_punkte(array $f): array
{
    [$wo, $p] = funk_where($f);
    return db_all('SELECT lat, lng, dbm, genauigkeit FROM funkmessungen WHERE ' . $wo . ' ORDER BY gemessen_am DESC, id DESC LIMIT ' . FUNK_KARTE_MAX, $p);
}

/** Die Funkzellen, die in den Messungen vorkommen – für die Auswahl im Filter */
function funk_zellen(): array
{
    return array_column(db_all("SELECT zelle, COUNT(*) AS n FROM funkmessungen WHERE zelle <> '' GROUP BY zelle ORDER BY zelle"), 'n', 'zelle');
}

/* ==================================================================== */
/* Raster für die Karte                                                  */
/* ==================================================================== */

/**
 * Aus den Messungen ein Raster rechnen. Die Fläche wird in quadratische Felder geteilt; jedes
 * Feld bekommt den Mittelwert der Messungen im Umkreis von $reichweite Metern, nahe zählen mehr
 * (Gewicht 1/Abstand²). Felder ohne Messung in Reichweite gibt es nicht – dort bleibt die Karte
 * leer. „Kein Empfang" (dbm null) zählt als FUNK_OHNE_NETZ_DBM.
 *
 * Gemittelt werden die dBm-Werte selbst, nicht die Leistung: Ein einzelner starker Wert soll
 * die schwachen daneben nicht überdecken. Ein Feld ist ein Fünftel der Reichweite breit; würden
 * es mehr als $maxFelder, werden die Felder so lange verdoppelt, bis es passt.
 *
 * Rückgabe: ['feld' => Meter, 'reichweite' => Meter,
 *            'felder' => [[latSüd, lngWest, latNord, lngOst, dBm, Messungen im Feld], …]]. Reine Funktion.
 */
function funk_raster(array $messungen, int $reichweite = 300, int $maxFelder = 20000): array
{
    $reichweite = max(20, $reichweite);
    $feld = max(10, (int)round($reichweite / 5));
    if (!$messungen) {
        return ['feld' => $feld, 'reichweite' => $reichweite, 'felder' => []];
    }
    $lat0 = (float)$messungen[0]['lat'];
    $lng0 = (float)$messungen[0]['lng'];
    // Meter je Grad – in der Breite fest, in der Länge schrumpft es zum Pol hin
    $mLat = 111320.0;
    $mLng = max(1.0, 111320.0 * cos(deg2rad($lat0)));
    $r2 = (float)$reichweite * $reichweite;

    do {
        $summe = [];
        $gewicht = [];
        $anzahl = [];
        $weit = (int)ceil($reichweite / $feld);
        $passt = true;
        foreach ($messungen as $m) {
            $x = ((float)$m['lng'] - $lng0) * $mLng;
            $y = ((float)$m['lat'] - $lat0) * $mLat;
            $i0 = (int)floor($x / $feld);
            $j0 = (int)floor($y / $feld);
            $wert = $m['dbm'] === null ? FUNK_OHNE_NETZ_DBM : (int)$m['dbm'];
            for ($i = $i0 - $weit; $i <= $i0 + $weit; $i++) {
                for ($j = $j0 - $weit; $j <= $j0 + $weit; $j++) {
                    $dx = ($i + 0.5) * $feld - $x;
                    $dy = ($j + 0.5) * $feld - $y;
                    $d2 = $dx * $dx + $dy * $dy;
                    $eigenes = $i === $i0 && $j === $j0;
                    // Das Feld, in dem die Messung liegt, zählt immer – auch wenn seine Mitte bei groben Feldern weiter weg ist
                    if ($d2 > $r2 && !$eigenes) {
                        continue;
                    }
                    // Der Zuschlag hält das Gewicht endlich, wenn eine Messung genau in der Mitte liegt
                    $w = 1 / ($d2 + $feld * $feld / 4);
                    $k = $i . ':' . $j;
                    $summe[$k] = ($summe[$k] ?? 0.0) + $w * $wert;
                    $gewicht[$k] = ($gewicht[$k] ?? 0.0) + $w;
                    if ($eigenes) {
                        $anzahl[$k] = ($anzahl[$k] ?? 0) + 1;
                    }
                }
            }
            if (count($summe) > $maxFelder) {
                $passt = false;
                $feld *= 2;
                break;
            }
        }
    } while (!$passt);

    $felder = [];
    foreach ($summe as $k => $s) {
        [$i, $j] = array_map('intval', explode(':', $k));
        $felder[] = [
            round($lat0 + $j * $feld / $mLat, 6), round($lng0 + $i * $feld / $mLng, 6),
            round($lat0 + ($j + 1) * $feld / $mLat, 6), round($lng0 + ($i + 1) * $feld / $mLng, 6),
            round($s / $gewicht[$k], 1), $anzahl[$k] ?? 0,
        ];
    }
    return ['feld' => $feld, 'reichweite' => $reichweite, 'felder' => $felder];
}

/**
 * Alles, was die Karte braucht, als eine Struktur für data-funkkarte: Kacheln, Stufen,
 * Raster, Messpunkte und der Ausschnitt, der alles zeigt. Reine Funktion bis auf die Kacheladresse.
 */
function funk_karte(array $punkte, int $reichweite): array
{
    $raster = funk_raster($punkte, $reichweite);
    $lat = array_map('floatval', array_column($punkte, 'lat'));
    $lng = array_map('floatval', array_column($punkte, 'lng'));
    return [
        'kacheln'    => karten_kachel_url(),
        'quelle'     => (string)setting('karten_kachel_quelle', '© OpenStreetMap-Mitwirkende'),
        'zoomMin'    => KARTEN_ZOOM_MIN,
        'zoomMax'    => KARTEN_ZOOM_MAX,
        'grenzen'    => $punkte ? [min($lat), min($lng), max($lat), max($lng)] : null,
        'stufen'     => FUNK_STUFEN,
        'ohneNetz'   => FUNK_OHNE_NETZ_DBM,
        'feld'       => $raster['feld'],
        'reichweite' => $raster['reichweite'],
        'felder'     => $raster['felder'],
        'punkte'     => array_map(static fn(array $m): array => [(float)$m['lat'], (float)$m['lng'], $m['dbm'] === null ? null : (int)$m['dbm']], $punkte),
    ];
}
