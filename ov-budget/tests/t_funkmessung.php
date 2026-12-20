<?php
declare(strict_types=1);
/*
 * Funkmessung: Zugang beim Connector, Seite und Skript, verschlüsselte Messung,
 * Prüfen und Ablegen im Multitool, Filter, Raster für die Karte – und der ganze
 * Weg vom Handy bis zum Datensatz.
 */
$tmp = sys_get_temp_dir() . '/ovb-funkmessung-test';
@mkdir($tmp, 0777, true);
$leeren = static function (string $o) use (&$leeren): void {
    foreach (glob($o . '/*') ?: [] as $f) { if (is_dir($f)) { $leeren($f); @rmdir($f); } else { @unlink($f); } }
};
$leeren($tmp);
$quelle = (string)file_get_contents(dirname(__DIR__, 2) . '/connector/src/connector.php');
$quelle = str_replace("dirname(__DIR__) . '/daten'", var_export($tmp . '/daten', true), $quelle);
@mkdir(__DIR__ . '/alt', 0777, true);
file_put_contents(__DIR__ . '/alt/connector_funkmessung.php', $quelle);
require __DIR__ . '/alt/connector_funkmessung.php';
$_SERVER['REMOTE_ADDR'] = '10.0.0.1';

$GLOBALS['settings'] = ['ov_name' => 'THW Ortsverband Musterstadt'];
$GLOBALS['inserts'] = []; $GLOBALS['execs'] = []; $GLOBALS['merker'] = []; $GLOBALS['fragen'] = [];
function db_all(string $sql, array $p = []): array {
    if (str_contains($sql, 'FROM settings')) {
        $r = [];
        foreach ($GLOBALS['settings'] as $k => $v) { $r[] = ['skey' => $k, 'svalue' => $v, 'sgroup' => 'x', 'stype' => 'text', 'label' => '', 'hint' => '', 'sort_order' => 0]; }
        return $r;
    }
    $GLOBALS['fragen'][] = [$sql, $p];
    return str_contains($sql, 'GROUP BY zelle') ? [['zelle' => '1234', 'n' => 3], ['zelle' => 'LA 77', 'n' => 1]] : [];
}
function db_row(string $sql, array $p = []): ?array { return null; }
function db_val(string $sql, array $p = [], mixed $d = null) {
    if (str_contains($sql, 'FROM settings WHERE skey')) { return $GLOBALS['merker'][$p[0]] ?? $d; }
    if (str_contains($sql, 'FROM funkmessungen WHERE uid')) { return in_array($p[0], array_column(array_column($GLOBALS['inserts'], 1), 'uid'), true) ? 1 : $d; }
    return $d;
}
function db_exec(string $sql, array $p = []): int {
    if (str_contains($sql, 'INSERT INTO settings')) { $GLOBALS['merker'][$p[0]] = $p[1]; }
    $GLOBALS['execs'][] = [$sql, $p];
    return 1;
}
function db_insert(string $t, array $d): int { $GLOBALS['inserts'][] = [$t, $d]; return count($GLOBALS['inserts']); }
function db_lock(string $n, int $w = 0): bool { return true; }
function db_unlock(string $n): void {}
function can(string $was, mixed $ctx = null): bool { return true; }
function current_user(): ?array { return ['id' => 1, 'role' => 'leitung', 'display_name' => 'Tina Tester']; }

$app = dirname(__DIR__);
foreach (['util', 'settings', 'lists', 'view', 'webpush', 'mail', 'connector', 'karten', 'funkmessung'] as $lib) { require $app . '/src/lib/' . $lib . '.php'; }

$ok = 0; $fail = 0;
$check = function (string $n, bool $c) use (&$ok, &$fail) { if ($c) { $ok++; } else { $fail++; echo "FAIL: $n\n"; } };
$lies = static fn(string $pfad): string => (string)file_get_contents($app . '/' . $pfad);
$wirft = static function (callable $f): ?ConException { try { $f(); } catch (ConException $e) { return $e; } return null; };

/* ---------- Zugang und QR-Code ---------- */
$token = funk_zugang();
$check('Zugang wird beim ersten Gebrauch erzeugt und bleibt dann', (bool)preg_match('/^[A-Za-z0-9_-]{20,80}$/', $token) && funk_zugang() === $token && ($GLOBALS['merker']['funkmessung_token'] ?? '') === $token);
$con = ['id' => 3, 'name' => 'Briefkasten', 'url' => 'https://ov.example.de/connector/', 'kurz_url' => '', 'is_active' => 1, 'fuer_funkmessung' => 1, 'pem' => 'x', 'server_pub' => 'y'];
$check('QR-Adresse: Seite der Funkmessung mit dem Zugang – kein Schlüssel nötig, das Formular ist immer dasselbe', funk_qr_url($con) === 'https://ov.example.de/connector/index.php?p=funk&t=' . $token);
$check('Zweck „Funkmessung": Connector taugt nur mit Haken, in Betrieb und gekoppelt', connector_taugt($con, 'funkmessung') && !connector_taugt(['fuer_funkmessung' => 0] + $con, 'funkmessung')
    && !connector_taugt(['is_active' => 0] + $con, 'funkmessung') && !connector_taugt(['fuer_funkmessung' => 0, 'fuer_fahrzeuge' => 1] + $con, 'funkmessung')
    && isset(CONNECTOR_ZWECKE['funkmessung']) && in_array('funk_abholen', CONNECTOR_ABHOLEN, true));
$alt = $token;
funk_zugang_erneuern();
$token = funk_zugang();
$check('Code erneuern: neuer Zugang', $token !== $alt && (bool)preg_match('/^[A-Za-z0-9_-]{20,80}$/', $token));

/* ---------- Connector ---------- */
$kennung = connector_kennung($token);
$check('Connector nimmt die Prüfsumme an und erkennt daran den Zugang', con_funk_setzen([$kennung]) === 1 && con_funk($token) === $kennung && $kennung === con_kennung($token));
$check('unbrauchbare Einträge fallen weg', con_funk_setzen(['zu kurz', ['x'], 12, str_repeat('G', 64), $token]) === 0 && con_funk($token) === null);
con_funk_setzen([$kennung]);
$check('auf der Platte des Connectors steht der Zugang nicht', !str_contains((string)file_get_contents($tmp . '/daten/funk.json'), $token));
$check('unbekannter, unförmiger oder alter Zugang: nichts', con_funk('ZZZZZZZZZZZZZZZZZZZZZZZZ') === null && con_funk('../x') === null && con_funk('') === null && con_funk($alt) === null);
$check('Messung über den alten Code abgewiesen', $wirft(static fn() => con_funkmessung_ablegen($alt, 'geheim')) !== null);
$check('leere, zu große oder unförmige Messung abgewiesen', $wirft(static fn() => con_funkmessung_ablegen($token, '')) !== null
    && $wirft(static fn() => con_funkmessung_ablegen($token, str_repeat('x', CON_MAX_MELDUNG + 1))) !== null && $wirft(static fn() => con_funkmessung_ablegen($token, '<script>')) !== null);
con_funkmessung_ablegen($token, 'geheimtext-A');
con_funkmessung_ablegen($token, 'geheimtext-B');
$ordner = $tmp . '/daten/funkmessungen/' . $kennung;
$geholt = con_funkmessungen_abholen(1);
$check('abholen: höchstens max, mit dem Zugang als Prüfsumme und der Ankunftszeit; abgeholt ist gelöscht', count($geholt) === 1 && $geholt[0]['zugang'] === $kennung && str_starts_with($geholt[0]['daten'], 'geheimtext-')
    && abs($geholt[0]['ts'] - time()) < 5 && count(glob($ordner . '/*.json')) === 1);
$behalten = [];
$nochmal = con_funkmessungen_abholen(10, $behalten);
$check('abholen mit Quittung: bleibt liegen, bis der Empfang bestätigt ist', count($nochmal) === 1 && count($behalten) === 1 && count(glob($ordner . '/*.json')) === 1);
// Die Bremse je Zugang: Zähler kurz vor die Grenze stellen, dann greift sie – mit 429, damit das Handy die Messung behält
con_schreiben('limit.json', ['f:' . $kennung => ['start' => time(), 'anzahl' => CON_LIMIT_FUNK]]);
$bremse = $wirft(static fn() => con_funkmessung_ablegen($token, 'geheimtext-C'));
$check('je Zugang begrenzt – als 429', $bremse !== null && $bremse->getCode() === 429 && CON_LIMIT_FUNK >= 600);
@unlink($tmp . '/daten/limit.json');
$s = con_status();
$check('Zustand und Ablage kennen die Funkmessung', $s['funk'] === 1 && $s['funkmessungen'] === 1 && con_daten_erwartet('funk.json', false) && con_daten_erwartet('funkmessungen', true)
    && version_compare(CON_VERSION, '1.12.0', '>='));
$check('Zugang zurückgezogen: wartende Messungen fliegen weg', con_funk_setzen([]) === 0 && !is_dir($ordner));
con_funk_setzen([$kennung]);

/* ---------- Seite und Skript des Connectors ---------- */
$bekannt = false;
ob_start(); require dirname(__DIR__, 2) . '/connector/src/seite_funk.php'; $html = ob_get_clean();
$check('Seite ohne gültigen Zugang: Hinweis, kein Formular', str_contains($html, 'gilt nicht (mehr)') && !str_contains($html, 'id="formular"'));
con_schreiben('kopplung.json', ['ov_pubkey' => 'PUB']);
$bekannt = true;
ob_start(); require dirname(__DIR__, 2) . '/connector/src/seite_funk.php'; $html = ob_get_clean();
$check('Seite mit Zugang: Geräteart, Funkzelle, Feldstärke, „kein Empfang", Name, Standort – alles beschriftet', str_contains($html, 'data-token="' . $token . '"') && str_contains($html, 'data-schluessel="PUB"')
    && str_contains($html, 'name="geraet" value="hrt" checked') && str_contains($html, 'name="geraet" value="mrt"') && str_contains($html, '<legend>Gemessen mit</legend>')
    && str_contains($html, 'for="zelle"') && str_contains($html, 'for="dbm"') && str_contains($html, 'id="ohne"') && str_contains($html, 'for="melder"')
    && str_contains($html, 'id="ort" role="status"') && str_contains($html, 'aria-live="polite"') && str_contains($html, 'assets/funk.js') && str_contains($html, 'name="referrer" content="no-referrer"'));
$js = (string)file_get_contents(dirname(__DIR__, 2) . '/connector/public/assets/funk.js');
$check('Skript: verschlüsselt wie die Standortmeldung, schickt an den richtigen Pfad, setzt Text nie als HTML', str_contains($js, "'OV-Budget Standort v1'") && str_contains($js, "namedCurve: 'P-256'")
    && str_contains($js, "{ name: 'AES-GCM', iv: abgeleitet.slice(32, 44) }") && str_contains($js, "index.php?p=funkmessung") && str_contains($js, 'JSON.stringify({ t: token, daten: paket })')
    && !str_contains($js, 'innerHTML') && CONNECTOR_INFO === 'OV-Budget Standort v1');
$check('Skript: Feldstärke ohne Minus getippt und negativ gesendet, Standort mit Genauigkeit und Uhrzeit, alter Standort wird nicht gesendet', str_contains($js, 'wert = -Math.round(wert);')
    && str_contains($js, 'wert < 20 || wert > 130') && str_contains($js, 'genauigkeit: fix.coords.accuracy || null') && str_contains($js, 'zeit: Math.floor(Date.now() / 1000)')
    && str_contains($js, 'enableHighAccuracy: true') && str_contains($js, 'Date.now() - fixZeit > FRISCH_MS'));
$check('Skript: erst merken, dann schicken – ohne Netz und bei 429 bleibt die Messung in der Warteschlange, abgelehnt fliegt sie raus', str_contains($js, "wartendeSetzen(wartende().concat([paket]));")
    && str_contains($js, "if (antwort.status === 429 || antwort.status >= 500) { return 'spaeter'; }") && str_contains($js, "}, function () { return 'spaeter'; });")
    && str_contains($js, "window.addEventListener('online'") && (bool)preg_match('/function \(fehler\) \{\s+laeuft = false;\s+weg\(\);/', $js));
$index = (string)file_get_contents(dirname(__DIR__, 2) . '/connector/public/index.php');
$check('Connector: Zugänge setzen und abholen nur signiert, Seite bremst Durchprobieren, Messung je Anschluss begrenzt, 429 kommt als 429 an', str_contains($index, "'funkzugang');") && str_contains($index, "'funk_abholen');")
    && (bool)preg_match("/case 'funk':\\s+\\\$bekannt = con_funk\\(\\\$token\\) !== null;\\s+if \\(!\\\$bekannt && !con_fehlgriff\\(\\)\\)/", $index)
    && (bool)preg_match("/case 'funkmessung':.*?con_limit_frei\\('ipf:' \\. con_anschluss\\(\\), CON_LIMIT_FUNK_ANSCHLUSS\\).*?con_funkmessung_ablegen/s", $index)
    && str_contains($index, '$ex->getCode() === 429 ? 429 : 400'));

/* ---------- Messung prüfen ---------- */
$jetzt = 1797000000;
$gut = ['dbm' => -87, 'zelle' => " la\t1234 ", 'geraet' => 'mrt', 'lat' => 48.1234567, 'lng' => 9.7654321, 'genauigkeit' => 7.6, 'zeit' => $jetzt - 60, 'melder' => "  Anna\x01 Muster "];
$satz = funk_messung_pruefen($gut, $jetzt - 30, $jetzt);
$check('Messung: gesäubert, gerundet, Uhrzeit des Handys', $satz === ['gemessen_am' => date('Y-m-d H:i:s', $jetzt - 60), 'lat' => 48.123457, 'lng' => 9.765432, 'genauigkeit' => 8,
    'dbm' => -87, 'zelle' => 'LA 1234', 'geraet' => 'mrt', 'melder' => 'Anna Muster']);
$check('Feldstärke ohne Minus oder als Text gilt trotzdem; unbekannte Geräteart ist das Handfunkgerät', funk_messung_pruefen(['dbm' => 87] + $gut, $jetzt, $jetzt)['dbm'] === -87
    && funk_messung_pruefen(['dbm' => '-92.4'] + $gut, $jetzt, $jetzt)['dbm'] === -92 && funk_messung_pruefen(['geraet' => 'x'] + $gut, $jetzt, $jetzt)['geraet'] === 'hrt');
$check('Feldstärke außerhalb des Möglichen oder keine Zahl: nichts', funk_messung_pruefen(['dbm' => -8] + $gut, $jetzt, $jetzt) === null && funk_messung_pruefen(['dbm' => -140] + $gut, $jetzt, $jetzt) === null
    && funk_messung_pruefen(['dbm' => 'stark'] + $gut, $jetzt, $jetzt) === null && funk_messung_pruefen(['dbm' => [1]] + $gut, $jetzt, $jetzt) === null && funk_messung_pruefen(['dbm' => NAN] + $gut, $jetzt, $jetzt) === null);
$ohne = funk_messung_pruefen(['dbm' => null, 'zelle' => ''] + $gut, $jetzt, $jetzt);
$check('„kein Empfang": ohne Feldstärke und ohne Funkzelle gültig; eine Feldstärke ohne Funkzelle nicht', $ohne !== null && $ohne['dbm'] === null && $ohne['zelle'] === ''
    && funk_messung_pruefen(['zelle' => '  '] + $gut, $jetzt, $jetzt) === null);
$check('Standort fehlt, liegt außerhalb der Erde oder ist 0/0: nichts', funk_messung_pruefen(['lat' => null] + $gut, $jetzt, $jetzt) === null && funk_messung_pruefen(['lat' => 91] + $gut, $jetzt, $jetzt) === null
    && funk_messung_pruefen(['lng' => -181] + $gut, $jetzt, $jetzt) === null && funk_messung_pruefen(['lat' => 0, 'lng' => 0] + $gut, $jetzt, $jetzt) === null
    && funk_messung_pruefen(['lat' => 'Nord'] + $gut, $jetzt, $jetzt) === null);
$check('Funkzelle mit Zeichen, die keine Anzeige zeigt: nichts; überlange wird gekürzt', funk_messung_pruefen(['zelle' => '<b>1</b>'] + $gut, $jetzt, $jetzt) === null
    && funk_messung_pruefen(['zelle' => "1'; DROP"] + $gut, $jetzt, $jetzt) === null && mb_strlen(funk_messung_pruefen(['zelle' => str_repeat('7', 40)] + $gut, $jetzt, $jetzt)['zelle']) === 20
    && mb_strlen(funk_messung_pruefen(['melder' => str_repeat('ä', 200)] + $gut, $jetzt, $jetzt)['melder']) === 60);
$check('aus dem Funkloch: Tage später angekommen, es gilt die Uhrzeit der Messung', funk_messung_pruefen(['zeit' => $jetzt - 5 * 86400] + $gut, $jetzt, $jetzt)['gemessen_am'] === date('Y-m-d H:i:s', $jetzt - 5 * 86400));
$check('Uhr des Handys geht vor: es gilt die Ankunft; ohne Uhrzeit oder älter als ' . FUNK_ALTER_TAGE . ' Tage: nichts', funk_messung_pruefen(['zeit' => $jetzt + 9000] + $gut, $jetzt - 30, $jetzt)['gemessen_am'] === date('Y-m-d H:i:s', $jetzt - 30)
    && funk_messung_pruefen(['zeit' => 0] + $gut, $jetzt, $jetzt) === null && funk_messung_pruefen(['zeit' => $jetzt - (FUNK_ALTER_TAGE + 1) * 86400] + $gut, $jetzt, $jetzt) === null);
$check('Genauigkeit fehlt oder ist unsinnig: leer; riesige gedeckelt', funk_messung_pruefen(['genauigkeit' => null] + $gut, $jetzt, $jetzt)['genauigkeit'] === null
    && funk_messung_pruefen(['genauigkeit' => -3] + $gut, $jetzt, $jetzt)['genauigkeit'] === null && funk_messung_pruefen(['genauigkeit' => 9e9] + $gut, $jetzt, $jetzt)['genauigkeit'] === 65535);

/* ---------- Ablegen ---------- */
$GLOBALS['inserts'] = [];
$check('Datensatz mit Prüfsumme des Pakets; dasselbe Paket noch einmal gibt keinen zweiten', funk_ablegen($satz, str_repeat('a', 32)) === true && funk_ablegen($satz, str_repeat('a', 32)) === false
    && funk_ablegen($satz, str_repeat('b', 32)) === true && count($GLOBALS['inserts']) === 2 && $GLOBALS['inserts'][0][0] === 'funkmessungen'
    && $GLOBALS['inserts'][0][1] === ['uid' => str_repeat('a', 32)] + $satz);
$check('Anzeige und Stufen', funk_dbm_text(-87) === '−87 dBm' && funk_dbm_text(null) === 'kein Empfang' && funk_stufe(-60) === 0 && funk_stufe(-75) === 0 && funk_stufe(-75.1) === 1
    && funk_stufe(-95) === 2 && funk_stufe(-104.9) === 3 && funk_stufe(-105.1) === 4 && funk_stufe(FUNK_OHNE_NETZ_DBM) === 4 && FUNK_STUFEN[4]['ab'] === null);

/* ---------- Filter und Rohdaten ---------- */
$f = funk_filter(['von' => '2026-12-20', 'bis' => '2026-12-01', 'geraet' => 'mrt', 'zelle' => ' 1234 ', 'genau' => '50', 'reichweite' => '500', 'sort' => 'dbm', 'richtung' => 'auf']);
$check('Filter: vertauschte Tage gedreht, nur Bekanntes', $f === ['von' => '2026-12-01', 'bis' => '2026-12-20', 'geraet' => 'mrt', 'zelle' => '1234', 'genau' => 50, 'reichweite' => 500, 'sort' => 'dbm', 'ab' => false]);
$leer = funk_filter(['von' => '20.12.2026', 'bis' => ['x'], 'geraet' => 'frt', 'zelle' => ['x'], 'genau' => '-5', 'reichweite' => '7', 'sort' => 'id; DROP', 'richtung' => 'quer']);
$check('Filter: Unsinn wird zur Vorgabe – alles, 300 m, neueste zuerst', $leer === ['von' => '', 'bis' => '', 'geraet' => '', 'zelle' => '', 'genau' => 0, 'reichweite' => 300, 'sort' => 'zeit', 'ab' => true]
    && funk_filter(['sort' => 'dbm'])['ab'] === false && funk_filter(['sort' => 'dbm', 'richtung' => 'ab'])['ab'] === true);
$check('WHERE: ganze Tage, alles als Parameter', funk_where($f) === ['1 = 1 AND gemessen_am >= ? AND gemessen_am <= ? AND geraet = ? AND zelle = ? AND genauigkeit IS NOT NULL AND genauigkeit <= ?',
    ['2026-12-01 00:00:00', '2026-12-20 23:59:59', 'mrt', '1234', 50]] && funk_where($leer) === ['1 = 1', []]);
$GLOBALS['fragen'] = [];
funk_query($f, 50, 100);
funk_query(['sort' => 'nix', 'ab' => true] + $leer);
funk_punkte($f);
$check('Abfragen: Spalte aus der festen Liste, Blättern, Karte auf die neuesten begrenzt', str_ends_with($GLOBALS['fragen'][0][0], 'ORDER BY dbm ASC, id ASC LIMIT 50 OFFSET 100')
    && str_ends_with($GLOBALS['fragen'][1][0], 'WHERE 1 = 1 ORDER BY gemessen_am DESC, id DESC') && str_ends_with($GLOBALS['fragen'][2][0], 'LIMIT ' . FUNK_KARTE_MAX)
    && !str_contains($GLOBALS['fragen'][2][0], 'melder') && funk_zellen() === ['1234' => 3, 'LA 77' => 1]);

/* ---------- Raster ---------- */
$abstand = static fn(array $a, float $lat, float $lng): float => hypot((($a[0] + $a[2]) / 2 - $lat) * 111320, (($a[1] + $a[3]) / 2 - $lng) * 111320 * cos(deg2rad($lat)));
$check('ohne Messungen kein Feld', funk_raster([], 300)['felder'] === []);
$eine = funk_raster([['lat' => 48.0, 'lng' => 9.0, 'dbm' => -80]], 300);
$weitestes = max(array_map(static fn(array $a): float => $abstand($a, 48.0, 9.0), $eine['felder']));
$check('eine Messung: Felder von einem Fünftel der Reichweite, alle mit ihrem Wert, keines weiter weg als die Reichweite', $eine['feld'] === 60 && $eine['reichweite'] === 300 && count($eine['felder']) > 60
    && count($eine['felder']) < 100 && array_unique(array_column($eine['felder'], 4)) === [-80.0] && $weitestes <= 300.5 && array_sum(array_column($eine['felder'], 5)) === 1);
$breite = ($eine['felder'][0][2] - $eine['felder'][0][0]) * 111320;
$laenge = ($eine['felder'][0][3] - $eine['felder'][0][1]) * 111320 * cos(deg2rad(48.0));
$check('ein Feld ist in beiden Richtungen so breit wie angegeben', abs($breite - 60) < 0.5 && abs($laenge - 60) < 0.5);
// Zwei Messungen 400 m auseinander (Ost–West): dazwischen ein Übergang, nahe der einen gilt fast ihr Wert
$zwei = funk_raster([['lat' => 48.0, 'lng' => 9.0, 'dbm' => -70], ['lat' => 48.0, 'lng' => 9.0 + 400 / (111320 * cos(deg2rad(48.0))), 'dbm' => -100]], 300);
$beiA = null; $mitte = null;
foreach ($zwei['felder'] as $a) {
    if ($a[5] === 1 && $a[1] <= 9.0 && $a[3] > 9.0) { $beiA = $a[4]; }
    if ($a[0] <= 48.0 && $a[2] > 48.0 && $abstand($a, 48.0, 9.0 + 200 / (111320 * cos(deg2rad(48.0)))) < 45) { $mitte = $a[4]; }
}
$werte = array_column($zwei['felder'], 4);
$check('zwei Messungen: nahe zählt mehr, dazwischen liegt der Wert dazwischen, nichts außerhalb der Messwerte', $beiA !== null && $beiA > -75 && $mitte !== null && $mitte < -78 && $mitte > -92
    && min($werte) >= -100 && max($werte) <= -70);
$fern = funk_raster([['lat' => 48.0, 'lng' => 9.0, 'dbm' => -70], ['lat' => 48.5, 'lng' => 9.0, 'dbm' => -100]], 300);
$check('weit auseinander (55 km): zwei Inseln, dazwischen nichts – keine Farbe, wo niemand gemessen hat', count($fern['felder']) === 2 * count($eine['felder'])
    && array_values(array_unique(array_column($fern['felder'], 4))) == [-70.0, -100.0]);
$check('„kein Empfang" geht mit dem festen Wert ein', array_unique(array_column(funk_raster([['lat' => 48.0, 'lng' => 9.0, 'dbm' => null]], 100)['felder'], 4)) === [(float)FUNK_OHNE_NETZ_DBM]);
$viele = [];
for ($i = 0; $i < 40; $i++) { $viele[] = ['lat' => 48.0 + $i * 0.02, 'lng' => 9.0 + ($i % 7) * 0.03, 'dbm' => -70 - $i]; }
$grob = funk_raster($viele, 300, 500);
$check('zu viele Felder: die Felder werden gröber, bis es passt – und jede Messung bleibt sichtbar', count($grob['felder']) <= 500 && $grob['feld'] > 60 && $grob['feld'] % 60 === 0
    && array_sum(array_column($grob['felder'], 5)) === 40 && count(funk_raster($viele, 300)['felder']) > 500);
$start = microtime(true);
$gross = [];
mt_srand(7);
for ($i = 0; $i < 3000; $i++) { $gross[] = ['lat' => 48.0 + mt_rand(0, 9000) / 1e5, 'lng' => 9.0 + mt_rand(0, 9000) / 1e5, 'dbm' => -mt_rand(60, 110)]; }
$r = funk_raster($gross, 300);
$check('3000 Messungen auf 10 × 7 km: in vertretbarer Zeit und höchstens 20000 Felder', count($r['felder']) <= 20000 && count($r['felder']) > 1000 && microtime(true) - $start < 8);

$karte = funk_karte([['lat' => '48.100000', 'lng' => '9.200000', 'dbm' => '-88', 'genauigkeit' => 5], ['lat' => '48.300000', 'lng' => '9.100000', 'dbm' => null, 'genauigkeit' => null]], 200);
$check('Daten der Karte: Grenzen, Stufen, Raster, Punkte als Zahlen – kein Name, keine Uhrzeit', $karte['grenzen'] === [48.1, 9.1, 48.3, 9.2] && $karte['punkte'] === [[48.1, 9.2, -88], [48.3, 9.1, null]]
    && $karte['reichweite'] === 200 && $karte['feld'] === 40 && $karte['stufen'] === FUNK_STUFEN && $karte['ohneNetz'] === FUNK_OHNE_NETZ_DBM && count($karte['felder']) > 50
    && str_contains($karte['kacheln'], '{z}') && funk_karte([], 300)['grenzen'] === null);

/* ---------- Der ganze Weg: Handy → Connector → Multitool ---------- */
[$ovPem, $ovPunkt] = p256_keypair();
$handy = static function (array $inhalt) use ($ovPunkt): string {
    [$handyPem, $handyPunkt] = p256_keypair();
    $gemeinsam = openssl_pkey_derive(p256_public_pem($ovPunkt), openssl_pkey_get_private($handyPem));
    $salz = random_bytes(16);
    $abgeleitet = hash_hkdf('sha256', $gemeinsam, 44, CONNECTOR_INFO, $salz);
    $tag = '';
    $geheim = openssl_encrypt((string)json_encode($inhalt), 'aes-256-gcm', substr($abgeleitet, 0, 32), OPENSSL_RAW_DATA, substr($abgeleitet, 32, 12), $tag);
    return b64u_encode("\x01" . $handyPunkt . $salz . $geheim . $tag);
};
con_funkmessungen_abholen(500);
$paket = $handy(['dbm' => -93, 'zelle' => '4711', 'geraet' => 'hrt', 'lat' => 48.4, 'lng' => 9.9, 'genauigkeit' => 12, 'zeit' => time() - 5, 'melder' => 'Clara Probe']);
con_funkmessung_ablegen($token, $paket);
$platte = implode('', array_map('file_get_contents', glob($ordner . '/*.json')));
$check('Messung beim Connector nicht lesbar: weder Wert noch Zelle, Ort oder Name', !str_contains($platte, 'Clara') && !str_contains($platte, '4711') && !str_contains($platte, '48.4') && !str_contains($platte, '-93'));
$geholt = con_funkmessungen_abholen();
$daten = connector_entschluesseln($geholt[0]['daten'], $ovPem, ['lat', 'lng', 'zeit']);
$satz2 = funk_messung_pruefen($daten, $geholt[0]['ts']);
$check('im Multitool: entschlüsselt und geprüft', $satz2 !== null && $satz2['dbm'] === -93 && $satz2['zelle'] === '4711' && $satz2['lat'] === 48.4 && $satz2['lng'] === 9.9 && $satz2['genauigkeit'] === 12 && $satz2['melder'] === 'Clara Probe');
try { connector_entschluesseln($geholt[0]['daten'], p256_keypair()[0], ['lat', 'lng', 'zeit']); $check('mit fremdem Schlüssel nicht lesbar', false); }
catch (Throwable $e) { $check('mit fremdem Schlüssel nicht lesbar', true); }

/* ---------- Einbau ---------- */
$lib = $lies('src/lib/funkmessung.php');
$check('Abholen: Messungen eines zurückgezogenen Zugangs zählen nicht, die Prüfsumme des Pakets verhindert Doppelte, abgeholt wird mit Quittung', str_contains($lib, "hash_equals(\$kennung, (string)(\$m['zugang'] ?? ''))")
    && str_contains($lib, "substr(hash('sha256', \$paket), 0, 32)") && str_contains($lib, "connector_call(\$c, 'funk_abholen'") && str_contains($lib, "connector_call(\$c, 'funkzugang', ['zugaenge' => [\$kennung]])"));
$seite = $lies('src/pages/funkmessungen.php');
$check('Seite: sehen mit „Funkgeräte sehen", ändern nur die Leitung; CSV schützt freie Texte vor Formeln', str_contains($seite, "if (!can('view_radios'))") && (bool)preg_match("/'POST'\\) \\{\\s+if \\(!\\\$darf\\)/", $seite)
    && str_contains($seite, "\$darf = can('manage_radios');") && str_contains($seite, "csv_sicher([(string)\$m['zelle']])") && str_contains($seite, "csv_sicher([(string)\$m['melder']])"));
$sicht = $lies('views/funkmessungen.php');
$check('Ansicht: Legende mit Namen (nicht nur Farbe), Karte mit Tastatur und Beschreibung, Werte auch als Tabelle, Löschen mit Rückfrage und Schutz', str_contains($sicht, 'class="funk-legende"') && str_contains($sicht, "e(\$s['name'])")
    && str_contains($sicht, 'tabindex="0"') && str_contains($sicht, 'aria-describedby="funk-wert"') && str_contains($sicht, 'aria-sort=') && str_contains($sicht, 'data-confirm="Messung vom')
    && substr_count($sicht, 'csrf_field()') === 3 && str_contains($sicht, "'format' => 'csv'"));
$karteJs = $lies('public/assets/js/funkkarte.js');
$check('Kartenskript: zeichnet nur, lädt nichts nach, setzt Text nie als HTML', !str_contains($karteJs, 'innerHTML') && !str_contains($karteJs, 'fetch(') && !str_contains($karteJs, 'XMLHttpRequest')
    && str_contains($karteJs, "flaeche.addEventListener('keydown'") && str_contains($lies('views/layout.php'), "asset('js/funkkarte.js')"));
$check('Verdrahtung: Bibliothek geladen, Route, Navigation, Zeitplan, Knopf bei den Funkgeräten', str_contains($lies('src/bootstrap.php'), "/lib/funkmessung.php'") && str_contains($lies('public/index.php'), "'funkmessungen'      => 'funkmessungen',")
    && str_contains($lies('src/lib/nav.php'), "'radio_group_edit', 'funkmessungen']") && str_contains($lies('public/cron.php'), 'funk_sync()') && str_contains($lies('views/radios.php'), "url('funkmessungen')"));
$check('Connector-Verwaltung: Haken für den Zweck, gespeichert, in der Übersicht', str_contains($lies('views/admin/connector.php'), 'name="fuer_funkmessung"')
    && str_contains($lies('src/lib/connector.php'), "'fuer_funkmessung'     => post_bool('fuer_funkmessung') ? 1 : 0,") && str_contains($lies('views/admin/connectors.php'), "'fuer_funkmessung'"));
$schema = $lies('sql/schema.sql');
$wanderung = $lies('src/cli/migrate.php');
$tabelle = static fn(string $t): string => preg_match('/CREATE TABLE(?: IF NOT EXISTS)? funkmessungen \((.*?)\) ENGINE/s', $t, $m) ? (string)preg_replace('/\s+/', ' ', $m[1]) : '';
$check('Schema und Wanderung 123: Zweck am Connector, Tabelle der Messungen – in beiden gleich', str_contains($schema, 'fuer_funkmessung     TINYINT(1)   NOT NULL DEFAULT 0,')
    && str_contains($wanderung, 'ADD COLUMN fuer_funkmessung TINYINT(1) NOT NULL DEFAULT 0 AFTER fuer_einweisung') && str_contains($wanderung, "\$merken('123_funkmessung');")
    && $tabelle($schema) !== '' && $tabelle($schema) === $tabelle($wanderung) && str_contains($tabelle($schema), 'UNIQUE KEY uq_funkmessung_uid (uid)') && str_contains($tabelle($schema), 'dbm SMALLINT NULL'));

$leeren($tmp);
echo "$ok bestanden, $fail fehlgeschlagen\n";
