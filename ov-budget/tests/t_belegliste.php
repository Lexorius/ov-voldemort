<?php
declare(strict_types=1);
/*
 * Belegliste aus dem Haushaltssystem: Lesen nach Positionen, Gegenprobe über
 * die Summe, Wiedererkennen beim erneuten Einlesen (der Status B/K macht keine
 * neue Zeile), Zuordnen zu Buchungen, Anlegen neuer Buchungen, Ansicht.
 */
session_start();
$GLOBALS['settings'] = ['waehrung' => 'EUR'];
$GLOBALS['inserts'] = []; $GLOBALS['updates'] = []; $GLOBALS['tx'] = []; $GLOBALS['audit'] = [];
function db_all(string $sql, array $p = []): array {
    if (str_contains($sql, 'FROM settings')) {
        $r = [];
        foreach ($GLOBALS['settings'] as $k => $v) { $r[] = ['skey' => $k, 'svalue' => $v, 'sgroup' => 'x', 'stype' => 'text', 'label' => '', 'hint' => '', 'sort_order' => 0]; }
        return $r;
    }
    if (str_contains($sql, 'FROM belegliste_zeilen WHERE expense_id = ?')) { return $GLOBALS['an_buchung'] ?? []; }
    if (str_contains($sql, 'WHERE expense_id IS NULL AND ignoriert = 0 AND id IN')) { $GLOBALS['in'] = $sql; return $GLOBALS['offen'] ?? []; }
    if (str_contains($sql, 'SELECT expense_id, nr FROM belegliste_zeilen')) { return $GLOBALS['vergeben'] ?? []; }
    if (str_contains($sql, 'FROM expenses WHERE jahr')) { return $GLOBALS['buchungen'] ?? []; }
    if (str_contains($sql, 'JOIN objektkonten')) { return $GLOBALS['konten'] ?? []; }
    if (str_contains($sql, 'FROM belegliste_zeilen WHERE jahr')) { return $GLOBALS['bekannt'] ?? []; }
    if (str_contains($sql, 'FROM belegliste_zeilen z')) { $GLOBALS['abfrage'] = [$sql, $p]; return $GLOBALS['liste'] ?? []; }
    return [];
}
function db_row(string $sql, array $p = []): ?array {
    if (str_contains($sql, 'FROM belegliste_zeilen WHERE id = ?')) { return $GLOBALS['zeile'] ?? null; }
    if (str_contains($sql, 'FROM expenses WHERE id = ? AND jahr = ?')) { return $p === [60, 2026] ? ['id' => 60, 'art' => 'ausgabe', 'bezeichnung' => 'Auszahlung Fahrtgelder', 'betrag_brutto' => '5084.25'] : null; }
    return str_contains($sql, 'FROM budget_years') ? ($GLOBALS['budgetjahr'] ?? null) : null;
}
function db_val(string $sql, array $p = [], mixed $d = null) { return $d; }
function db_exec(string $sql, array $p = []): int { return 1; }
function db_insert(string $t, array $d): int { $GLOBALS['inserts'][] = [$t, $d]; return 500 + count($GLOBALS['inserts']); }
function db_update(string $t, array $d, string $w, array $p): int { $GLOBALS['updates'][] = [$t, $d, $p]; return 1; }
final class StubStmtB { public function execute(array $p): bool { $GLOBALS['audit'][] = $p; return true; } }
final class StubPdoB {
    public function prepare(string $s): StubStmtB { return new StubStmtB(); }
    public function beginTransaction(): bool { $GLOBALS['tx'][] = 'begin'; return true; }
    public function commit(): bool { $GLOBALS['tx'][] = 'commit'; return true; }
    public function rollBack(): bool { $GLOBALS['tx'][] = 'rollback'; return true; }
}
function db(): StubPdoB { return new StubPdoB(); }
function can(string $was, mixed $ctx = null): bool { return true; }
function current_user(): ?array { return ['id' => 7, 'role' => 'leitung', 'display_name' => 'Tina Tester']; }

$app = dirname(__DIR__);
foreach (['util', 'settings', 'lists', 'view', 'expenses', 'belegliste'] as $lib) { require $app . '/src/lib/' . $lib . '.php'; }

$ok = 0; $fail = 0;
$check = function (string $n, bool $c) use (&$ok, &$fail) { if ($c) { $ok++; } else { $fail++; echo "FAIL: $n\n"; } };
$lies = static fn(string $pfad): string => (string)file_get_contents($app . '/' . $pfad);

/* ---------- eine nachgebaute Liste, so wie pdftotext -bbox sie ausgibt ---------- */
$w = static fn(float $x, float $y, string $t): array => ['x' => $x, 'y' => $y, 't' => $t];
$kopf = static function (int $seite) use ($w): array {
    $z = [$w(255.2, 43.1, 'Belegliste'), $w(42.5, 65.0, 'Haushaltsjahr:'), $w(110.0, 65.0, '2026'), $w(300.0, 65.0, 'Stand:'), $w(340.0, 65.0, '02.12.2026'), $w(600.0, 65.0, 'Seite:'), $w(640.0, 65.0, (string)$seite)];
    foreach ([[42.5, 'NR'], [62.4, 'Datum'], [107.6, 'Bewirtschafter,'], [167.9, 'Empfänger/Pflichtiger'], [276.0, 'Angaben'], [310.0, 'zur'], [325.0, 'Buchung'], [418.0, 'Titel/Objekt'], [474.0, 'FArt'],
              [560.0, 'BETRAG'], [605.0, 'BETRAG'], [640.0, 'Titel/Obj'], [715.0, 'BETRAG'], [750.0, 'Beleg'], [781.0, 'Status']] as [$x, $t]) {
        $z[] = $w($x, 99.2, $t);
    }
    return $z;
};
$zeile = static function (float $y, string $nr, string $datum, string $empf, string $angaben, string $titel, string $fart, array $betraege, string $status) use ($w): array {
    $z = [$w(42.5, $y, $nr), $w(62.4, $y, $datum), $w(418.0, $y, $titel)];
    foreach (explode(' ', $empf) as $i => $t) { $z[] = $w(107.6 + $i * 20, $y, $t); }
    foreach (explode(' ', $angaben) as $i => $t) { $z[] = $w(276.0 + $i * 30, $y, $t); }
    if ($fart !== '') { $z[] = $w(474.0, $y, $fart); }
    foreach ([[560.0, 590.0], [639.0, 668.0], [736.0, 765.0]] as $i => [$x, $euro]) {
        if (isset($betraege[$i])) { $z[] = $w($x, $y, $betraege[$i]); $z[] = $w($euro, $y, '€'); }
    }
    if ($status !== '') { $z[] = $w(791.0, $y, $status); }
    return $z;
};
// Poppler gibt die Wörter spaltenweise aus, nicht zeilenweise – genau daran scheitert der bloße Textauszug
$xhtml = static function (array $seiten): string {
    $out = '<html><body><doc>';
    foreach ($seiten as $woerter) {
        usort($woerter, static fn($a, $b) => [$a['x'], $a['y']] <=> [$b['x'], $b['y']]);
        $out .= "\n  <page width=\"841.68\" height=\"595.44\">";
        foreach ($woerter as $wo) {
            $out .= sprintf("\n    <word xMin=\"%.6f\" yMin=\"%.6f\" xMax=\"%.6f\" yMax=\"%.6f\">%s</word>", $wo['x'], $wo['y'], $wo['x'] + 12, $wo['y'] + 9, htmlspecialchars($wo['t'], ENT_QUOTES | ENT_XML1));
        }
        $out .= "\n  </page>";
    }
    return $out . "\n</doc></body></html>";
};
$seite1 = array_merge($kopf(1),
    $zeile(121.2, '309', '01.12.2026', 'TV BA THW OV Musterstadt, Markt & Co', 'Verbrauchsmaterial 2612', '00651043', 'F05E', ['-71,38', '-71,38', '-71,38'], 'B'),
    $zeile(130.5, '308', '01.12.2026', 'TV BA THW OV Musterstadt, Telefon AG', 'Kommunikationskosten', '00421633', 'F05E', ['-67,00', '-67,00', '-67,00'], 'B'),
    $zeile(139.8, '193', '29.10.2026', 'TV BA THW OV Musterstadt, Die Bahn Gm', 'THW-ABR OHBR-26-0024', '00421641', 'F22E', ['0,00', '2.538,66', '2.538,66'], 'B'),
    [$w(540.0, 560.0, '1')]);
$seite2 = array_merge($kopf(2),
    $zeile(121.2, '94', '05.03.2026', 'TV BA THW OV Musterstadt, Zuweisung', 'Zuweisung SB-Mittel', '00421552', 'F05E', ['43.503,97', '43.503,97', '43.503,97'], 'K'),
    $zeile(130.5, '184', '27.10.2025', 'TV BA THW OV Musterstadt, BImA', 'Reinigung OV', '03499973', 'F31E', ['-5.160,00', '-5.160,00', '-1.720,00'], 'K'),
    [$w(42.5, 160.0, 'Summe'), $w(560.0, 160.0, '38.205,59'), $w(600.0, 160.0, '€')]);

/* ---------- Lesen ---------- */
$check('Betrag: deutsche Schreibweise mit Tausenderpunkt und Vorzeichen, sonst nichts', belegliste_betrag('-1.234,56') === -1234.56 && belegliste_betrag('43.503,97') === 43503.97 && belegliste_betrag('0,00') === 0.0
    && belegliste_betrag('-71,38') === -71.38 && belegliste_betrag('12,5') === null && belegliste_betrag('1.23,45') === null && belegliste_betrag('€') === null && belegliste_betrag('01.12.2026') === null);
$seiten = belegliste_woerter($xhtml([$seite1, $seite2]));
$check('Wörter: je Seite eine Liste, Sonderzeichen entschlüsselt', count($seiten) === 2 && count($seiten[0]) === count($seite1) && in_array('&', array_column($seiten[0], 't'), true)
    && in_array('Empfänger/Pflichtiger', array_column($seiten[0], 't'), true));
$gebildet = belegliste_zeilen_bilden([$w(60, 100.0, 'b'), $w(42, 101.5, 'a'), $w(42, 109.3, 'c'), $w(90, 99.0, 'd')]);
$check('Zeilen: was auf einer Höhe steht, gehört zusammen – von links nach rechts, egal in welcher Reihenfolge es kam', count($gebildet) === 2
    && array_column($gebildet[0], 't') === ['a', 'b', 'd'] && array_column($gebildet[1], 't') === ['c']);
$g = belegliste_lesen($seiten);
$check('Liste gelesen: Jahr, Stand, fünf Zeilen über zwei Seiten, Summe, keine Fehler', $g['jahr'] === 2026 && $g['stand'] === '2026-12-02' && count($g['zeilen']) === 5 && $g['summe'] === 38205.59 && $g['fehler'] === []);
$check('Zeile: jedes Feld aus seiner Spalte – der Betrag der eigenen Zeile, nicht der Nachbarzeile', $g['zeilen'][0] === ['nr' => 309, 'datum' => '2026-12-01', 'empfaenger' => 'TV BA THW OV Musterstadt, Markt & Co',
    'angaben' => 'Verbrauchsmaterial 2612', 'titel' => '00651043', 'fart' => 'F05E', 'betrag' => -71.38, 'betrag_titel' => -71.38, 'betrag_beleg' => -71.38, 'status' => 'B'] && $g['zeilen'][1]['betrag'] === -67.0);
$check('Zeile mit drei verschiedenen Beträgen und Tausenderpunkten, auf der zweiten Seite', $g['zeilen'][2]['betrag'] === 0.0 && $g['zeilen'][2]['betrag_titel'] === 2538.66
    && $g['zeilen'][4]['betrag'] === -5160.0 && $g['zeilen'][4]['betrag_beleg'] === -1720.0 && $g['zeilen'][4]['datum'] === '2025-10-27' && $g['zeilen'][3]['status'] === 'K');
$falsch = $seite2; $falsch[count($falsch) - 2] = $w(560.0, 160.0, '38.205,60');
$check('Summe stimmt nicht: Fehler mit beiden Zahlen', count($f = belegliste_lesen([$seite1, $falsch])['fehler']) === 1 && str_contains($f[0], '38.205,59') && str_contains($f[0], '38.205,60'));
$check('Summenzeile fehlt (letzte Seite nicht dabei): Fehler', count($f = belegliste_lesen([$seite1])['fehler']) === 1 && str_contains($f[0], 'Summenzeile'));
$lueckig = array_merge($kopf(1), $zeile(121.2, '5', '01.02.2026', 'TV, Markt', 'Sprit', '00421578', 'F05E', ['-10,00', '-10,00'], 'K'), [$w(42.5, 160.0, 'Summe'), $w(560.0, 160.0, '-10,00')]);
$check('Zeile ohne dritten Betrag: nicht geraten, sondern Fehler mit Seite und Beleg', in_array('Seite 1, Beleg 5: Die Zeile ließ sich nicht sicher lesen.', belegliste_lesen([$lueckig])['fehler'], true));
$check('falsches Datum: Fehler', belegliste_lesen([array_merge($kopf(1), $zeile(121.2, '5', '31.02.2026', 'TV, Markt', 'Sprit', '00421578', 'F05E', ['-1,00', '-1,00', '-1,00'], 'K'))])['zeilen'] === []);
$check('kein PDF dieser Art: Haushaltsjahr fehlt, keine Zeile', str_contains(belegliste_lesen([[$w(10, 10, 'Rechnung'), $w(40, 10, '4711')]])['fehler'][0], 'Haushaltsjahr') && belegliste_lesen([])['fehler'] !== []);
$ohneKopf = array_merge([$w(42.5, 65.0, 'Haushaltsjahr:'), $w(110.0, 65.0, '2026')], $zeile(121.2, '5', '01.02.2026', 'TV, Markt', 'Sprit', '00421578', 'F05E', ['-1,00', '-1,00', '-1,00'], 'K'));
$check('ohne Kopfzeile sind die Spalten unbekannt: keine Zeile gelesen', belegliste_lesen([$ohneKopf])['zeilen'] === [] && belegliste_spalten($kopf(1)) !== null && belegliste_spalten([$w(42.5, 99, 'NR'), $w(62, 99, 'Datum')]) === null);

/* ---------- Wiedererkennen ---------- */
$check('Schlüssel: Nummer, Titel, Betrag am Titel – ohne Status', belegliste_schluessel(['nr' => '309', 'titel' => '00651043', 'betrag_titel' => '-71.38', 'status' => 'B']) === '309|00651043|-71.38'
    && belegliste_schluessel($g['zeilen'][0]) === belegliste_schluessel(['status' => 'K'] + $g['zeilen'][0]));
$erst = belegliste_abgleich($g['zeilen'], []);
$check('erstes Einlesen: alles neu', count($erst['neu']) === 5 && $erst['status'] === [] && $erst['gleich'] === 0 && array_sum(array_column($erst['neu'], 'lfd')) === 0);
$bekannt = [];
foreach ($erst['neu'] as $i => $z) { $bekannt[] = ['id' => 10 + $i, 'jahr' => 2026, 'expense_id' => null, 'ignoriert' => 0] + $z; }
$wieder = belegliste_abgleich($g['zeilen'], $bekannt);
$check('dieselbe Liste noch einmal: nichts neu', $wieder['neu'] === [] && $wieder['status'] === [] && $wieder['gleich'] === 5);
$spaeter = $g['zeilen'];
$spaeter[0]['status'] = 'K';
$spaeter[1]['status'] = 'K';
array_unshift($spaeter, ['nr' => 310, 'datum' => '2026-12-03', 'empfaenger' => 'TV, Neu', 'angaben' => 'Neu', 'titel' => '00421560', 'fart' => 'F05E', 'betrag' => -5.0, 'betrag_titel' => -5.0, 'betrag_beleg' => -5.0, 'status' => 'B']);
$wechsel = belegliste_abgleich($spaeter, $bekannt);
$check('spätere Liste: nur die eine neue Zeile ist neu; B wird K ohne neue Zeile', count($wechsel['neu']) === 1 && $wechsel['neu'][0]['nr'] === 310 && $wechsel['status'] === [10 => 'K', 11 => 'K'] && $wechsel['gleich'] === 3);
$doppelt = [$g['zeilen'][0], $g['zeilen'][0], $g['zeilen'][1]];
$d1 = belegliste_abgleich($doppelt, []);
$check('zwei in allem gleiche Zeilen: beide bleiben, durchgezählt', array_column($d1['neu'], 'lfd') === [0, 1, 0]);
$check('und werden beim nächsten Mal beide wiedererkannt', belegliste_abgleich($doppelt, [['id' => 1] + $d1['neu'][0], ['id' => 2] + $d1['neu'][1], ['id' => 3] + $d1['neu'][2]])['gleich'] === 3);
$check('kürzere Liste (anderer Zeitraum): was fehlt, wird nicht angefasst', belegliste_abgleich([$g['zeilen'][4]], $bekannt) === ['neu' => [], 'status' => [], 'gleich' => 1]);

$GLOBALS['bekannt'] = $bekannt;
$erg = belegliste_ablegen(['jahr' => 2026, 'stand' => '2026-12-03', 'summe' => 0.0, 'zeilen' => $spaeter, 'fehler' => []]);
$neu = array_values(array_filter($GLOBALS['inserts'], static fn($i) => $i[0] === 'belegliste_zeilen'));
$check('Ablegen: eine neue Zeile mit Jahr und lfd, zwei Status nachgetragen, in einer Transaktion', $erg === ['fehler' => [], 'jahr' => 2026, 'stand' => '2026-12-03', 'neu' => 1, 'status' => 2, 'gleich' => 3]
    && count($neu) === 1 && $neu[0][1]['jahr'] === 2026 && $neu[0][1]['nr'] === 310 && $neu[0][1]['lfd'] === 0 && !isset($neu[0][1]['id'])
    && $GLOBALS['updates'] === [['belegliste_zeilen', ['status' => 'K'], [10]], ['belegliste_zeilen', ['status' => 'K'], [11]]] && $GLOBALS['tx'] === ['begin', 'commit']);
$GLOBALS['inserts'] = []; $GLOBALS['updates'] = []; $GLOBALS['tx'] = [];
$check('Ablegen mit Lesefehler: nichts geschrieben', belegliste_ablegen(['fehler' => ['x'], 'zeilen' => $spaeter, 'jahr' => 2026]) === ['fehler' => ['x']] && $GLOBALS['inserts'] === [] && $GLOBALS['tx'] === []);

/* ---------- Zuordnen ---------- */
$z309 = ['id' => 10, 'jahr' => 2026, 'expense_id' => null, 'ignoriert' => 0] + $g['zeilen'][0];
$z308 = ['id' => 11, 'jahr' => 2026, 'expense_id' => null, 'ignoriert' => 0] + $g['zeilen'][1];
$z193 = ['id' => 12, 'jahr' => 2026, 'expense_id' => null, 'ignoriert' => 0] + $g['zeilen'][2];
$z184 = ['id' => 14, 'jahr' => 2026, 'expense_id' => null, 'ignoriert' => 0] + $g['zeilen'][4];
$check('Betrag und Art der Buchung: Spalte BETRAG, bei 0,00 der Betrag am Titel; Minus ist Ausgabe', belegliste_buchungsbetrag($z309) === -71.38 && belegliste_art($z309) === 'ausgabe'
    && belegliste_buchungsbetrag($z193) === 2538.66 && belegliste_art($z193) === 'einnahme' && belegliste_buchungsbetrag($z184) === -5160.0);
$buchungen = [
    ['id' => 1, 'art' => 'ausgabe', 'datum' => '2026-11-20', 'bezeichnung' => 'Einkauf früher', 'lieferant' => '', 'betrag_brutto' => '71.38', 'beleg_nr' => ''],
    ['id' => 2, 'art' => 'ausgabe', 'datum' => '2026-12-01', 'bezeichnung' => 'Einkauf Markt', 'lieferant' => '', 'betrag_brutto' => '71.38', 'beleg_nr' => ''],
    ['id' => 3, 'art' => 'einnahme', 'datum' => '2026-12-01', 'bezeichnung' => 'Einnahme gleicher Höhe', 'lieferant' => '', 'betrag_brutto' => '71.38', 'beleg_nr' => ''],
    ['id' => 4, 'art' => 'ausgabe', 'datum' => '2026-06-01', 'bezeichnung' => 'Telefon', 'lieferant' => '', 'betrag_brutto' => '67.00', 'beleg_nr' => ' 308 '],
    ['id' => 5, 'art' => 'ausgabe', 'datum' => '2026-01-05', 'bezeichnung' => 'Reinigung Monat', 'lieferant' => '', 'betrag_brutto' => '1720.00', 'beleg_nr' => ''],
    ['id' => 6, 'art' => 'ausgabe', 'datum' => '2026-12-02', 'bezeichnung' => 'schon vergeben', 'lieferant' => '', 'betrag_brutto' => '71.38', 'beleg_nr' => ''],
];
$k = belegliste_kandidaten_aus([$z309, $z308, $z193, $z184], $buchungen, [6 => [200 => true], 4 => [308 => true]]);
$check('Kandidaten: gleiche Art und gleicher Betrag, nächstes Datum zuerst; anderweitig Vergebenes fehlt', array_column($k[10], 'id') === [2, 1] && $k[10][0]['sicher'] === true && $k[10][1]['sicher'] === false && $k[10][1]['abstand'] === 11);
$check('Kandidaten: gleiche Belegnummer ist sicher, auch bei anderem Datum; an derselben Nummer Vergebenes bleibt wählbar', array_column($k[11], 'id') === [4] && $k[11][0]['sicher'] === true);
$check('Kandidaten: auch der Betrag des ganzen Belegs zählt; ohne passende Buchung leer', array_column($k[14], 'id') === [5] && $k[12] === []);
$check('Vorwahl: nur die eine sichere Buchung', belegliste_vorwahl([$z309, $z308, $z193, $z184], $k) === [10 => 2, 11 => 4]);
$zwilling = ['id' => 20, 'nr' => 400] + $z309;
$check('Vorwahl: träfe eine Buchung zwei Zeilen mit verschiedenen Nummern, wird keine vorgewählt', belegliste_vorwahl([$z309, $zwilling], belegliste_kandidaten_aus([$z309, $zwilling], $buchungen, [])) === []);
$teil = ['id' => 21] + $z309;
$check('Vorwahl: zwei Zeilen desselben Belegs dürfen an dieselbe Buchung', belegliste_vorwahl([$z309, $teil], belegliste_kandidaten_aus([$z309, $teil], $buchungen, [])) === [10 => 2, 21 => 2]);

/* ---------- Buchen ---------- */
$kategorien = ['ausgabe' => ['651043' => 31], 'einnahme' => ['421641' => 44]];
$b = belegliste_buchungsdaten($z309, current_user(), $kategorien);
$check('Buchung aus einer gebuchten Ausgabe: Betrag ohne Vorzeichen, Empfänger ohne Bewirtschafter, Nummer und Titel, Kategorie über das Objektkonto, Rechnung liegt vor', $b['art'] === 'ausgabe' && $b['jahr'] === 2026
    && $b['datum'] === '2026-12-01' && $b['bezeichnung'] === 'Verbrauchsmaterial 2612' && $b['lieferant'] === 'Markt & Co' && $b['betrag_brutto'] === 71.38 && $b['betrag_netto'] === 71.38 && $b['beleg_nr'] === '309'
    && $b['referenz'] === '00651043' && $b['kategorie_id'] === 31 && $b['status'] === 'offen' && $b['created_by'] === 7 && !isset($b['gestellt_am']) && str_contains($b['notiz'], 'Belegliste'));
$check('Buchung aus der Kasse: bezahlt', belegliste_buchungsdaten(['status' => 'K'] + $z309, current_user(), [])['status'] === 'bezahlt' && belegliste_buchungsdaten(['status' => 'K'] + $z309, current_user(), [])['kategorie_id'] === null);
$e = belegliste_buchungsdaten($z193, current_user(), $kategorien);
$check('gebuchte Einnahme: Rechnung gestellt, mit Datum und Betrag der Stufe; aus der Kasse eingegangen', $e['art'] === 'einnahme' && $e['betrag_brutto'] === 2538.66 && $e['status'] === 'gestellt' && $e['gestellt_am'] === '2026-10-29'
    && $e['gestellt_betrag'] === 2538.66 && $e['kategorie_id'] === 44 && belegliste_buchungsdaten(['status' => 'K'] + $z193, current_user(), [])['status'] === 'bezahlt');
$check('ohne Angaben: der Empfänger als Bezeichnung, sonst die Nummer', belegliste_buchungsdaten(['angaben' => ''] + $z309, current_user(), [])['bezeichnung'] === 'Markt & Co'
    && belegliste_buchungsdaten(['angaben' => '', 'empfaenger' => ''] + $z309, current_user(), [])['bezeichnung'] === 'Beleg 309');
$GLOBALS['konten'] = [['id' => 31, 'list_key' => 'ausgabe_kategorie', 'nummer' => '00651043'], ['id' => 32, 'list_key' => 'ausgabe_kategorie', 'nummer' => '421633'], ['id' => 33, 'list_key' => 'ausgabe_kategorie', 'nummer' => '0421633'],
    ['id' => 44, 'list_key' => 'einnahme_kategorie', 'nummer' => '00421641']];
$check('Kategorie je Titel: nur, wo genau eine am Objektkonto hängt; führende Nullen zählen nicht', belegliste_kategorien() === ['ausgabe' => ['651043' => 31], 'einnahme' => ['421641' => 44]]);

$GLOBALS['offen'] = [$z309, $z308, $z193, $z184];
$GLOBALS['buchungen'] = $buchungen;
$GLOBALS['vergeben'] = [];
$GLOBALS['inserts'] = []; $GLOBALS['updates'] = [];
$erg = belegliste_uebernehmen([10 => '2', 11 => 'neu', 12 => 'weg', 14 => '', 'x' => '1', -3 => 'neu'], false, current_user());
$buch = array_values(array_filter($GLOBALS['inserts'], static fn($i) => $i[0] === 'expenses'));
$check('Übernehmen: eine zugeordnet, eine neu gebucht, eine nicht übernommen, eine unberührt', $erg === ['neu' => 1, 'zugeordnet' => 1, 'ausgeblendet' => 1, 'fehler' => []] && count($buch) === 1 && $buch[0][1]['beleg_nr'] === '308'
    && $buch[0][1]['kategorie_id'] === null && $GLOBALS['updates'] === [['belegliste_zeilen', ['expense_id' => 2], [10]], ['belegliste_zeilen', ['expense_id' => 501], [11]], ['belegliste_zeilen', ['ignoriert' => 1], [12]]]);
$check('Übernehmen: nur offene Zeilen mit ganzen Nummern werden überhaupt geholt', str_contains($GLOBALS['in'], 'id IN (10,11,12,14)'));
$GLOBALS['inserts'] = []; $GLOBALS['updates'] = [];
$erg = belegliste_uebernehmen([10 => '4', 11 => '99'], false, current_user());
$check('Übernehmen: eine Buchung, die nicht zur Zeile passt, wird abgewiesen – nichts geschrieben', $erg['zugeordnet'] === 0 && $erg['fehler'] === ['Die gewählte Buchung passt nicht (mehr) zu der Zeile.' => [309, 308]] && $GLOBALS['updates'] === []);
$GLOBALS['offen'] = [$z309, $zwilling];
$erg = belegliste_uebernehmen([10 => '2', 20 => '2'], false, current_user());
$check('Übernehmen: dieselbe Buchung für zwei verschiedene Belege – nur der erste bekommt sie', $erg['zugeordnet'] === 1 && $erg['fehler'] === ['Die gewählte Buchung passt nicht (mehr) zu der Zeile.' => [400]]);
$GLOBALS['offen'] = [$z309, $z193];
$GLOBALS['inserts'] = []; $GLOBALS['updates'] = [];
$erg = belegliste_uebernehmen([10 => '', 12 => ''], true, current_user());
$check('Haken „Rest als neue Buchung": Zeilen ohne Auswahl werden gebucht', $erg['neu'] === 2 && count(array_filter($GLOBALS['inserts'], static fn($i) => $i[0] === 'expenses')) === 2);
$GLOBALS['budgetjahr'] = ['jahr' => 2026, 'stichtag' => '2026-11-15'];
$GLOBALS['inserts'] = []; $GLOBALS['updates'] = [];
$erg = belegliste_uebernehmen([10 => 'neu', 12 => 'neu'], false, current_user());
$check('Stichtag des Haushaltsjahres gilt auch hier: die Ausgabe danach wird nicht gebucht, die Einnahme schon', $erg['neu'] === 1 && count($erg['fehler']) === 1 && array_values($erg['fehler'])[0] === [309]
    && str_contains((string)array_key_first($erg['fehler']), 'Stichtag') && array_column(array_column(array_filter($GLOBALS['inserts'], static fn($i) => $i[0] === 'expenses'), 1), 'art') === ['einnahme']);
unset($GLOBALS['budgetjahr']);
$check('nichts gewählt: nichts getan', belegliste_uebernehmen([], true, current_user()) === ['neu' => 0, 'zugeordnet' => 0, 'ausgeblendet' => 0, 'fehler' => []]);
$GLOBALS['updates'] = [];
belegliste_zuruecksetzen(11);
$check('Zurücksetzen: Zuordnung und „nicht übernommen" weg, die Buchung bleibt', $GLOBALS['updates'] === [['belegliste_zeilen', ['expense_id' => null, 'ignoriert' => 0], [11]]]);

/* ---------- Sammelbuchung ---------- */
$GLOBALS['liste'] = [$z309, $z308, $z193];
$GLOBALS['updates'] = []; $GLOBALS['audit'] = [];
$erg = belegliste_sammel_zuordnen(2026, ['zustand' => 'alle', 'titel' => '00421609', 'q' => 'FG FG'], 60);
$check('Sammelbuchung: alle offenen Ausgaben der Auswahl an die eine Buchung, unabhängig vom Betrag; die Einnahme bleibt offen', $erg['zugeordnet'] === 2 && $erg['summe'] === -138.38 && $erg['andere_art'] === 1
    && $erg['buchung']['id'] === 60 && $GLOBALS['updates'] === [['belegliste_zeilen', ['expense_id' => 60], [10]], ['belegliste_zeilen', ['expense_id' => 60], [11]]]);
$check('Sammelbuchung: es gilt die Auswahl, aber immer nur Offenes – auch wenn der Filter „alle" sagt', str_contains($GLOBALS['abfrage'][0], 'z.expense_id IS NULL AND z.ignoriert = 0')
    && $GLOBALS['abfrage'][1] === [2026, '00421609', '%FG FG%', '%FG FG%', -1] && count($GLOBALS['audit']) === 1);
$GLOBALS['updates'] = [];
$erg = belegliste_sammel_zuordnen(2026, ['titel' => '00421609'], 61);
$check('Sammelbuchung: unbekannte Buchung oder anderes Haushaltsjahr – nichts zugeordnet', $erg['buchung'] === null && $erg['zugeordnet'] === 0 && belegliste_sammel_zuordnen(2025, [], 60)['buchung'] === null && $GLOBALS['updates'] === []);
$GLOBALS['liste'] = [$z309, $z308, $z193, $z184];
$GLOBALS['updates'] = [];
$erg = belegliste_sammel_zuordnen(2026, [], 60, [11, 12, 14, 999]);
$check('markierte Zeilen: nur die angehakten, nur offene des Jahres, nur gleiche Art – ohne Filter, unabhängig vom Betrag', $erg['zugeordnet'] === 2 && $erg['andere_art'] === 1 && $erg['summe'] === -5227.0
    && $GLOBALS['updates'] === [['belegliste_zeilen', ['expense_id' => 60], [11]], ['belegliste_zeilen', ['expense_id' => 60], [14]]] && $GLOBALS['abfrage'][1] === [2026]);
$GLOBALS['updates'] = [];
$check('nichts markiert: nichts zugeordnet', belegliste_sammel_zuordnen(2026, [], 60, [])['zugeordnet'] === 0 && $GLOBALS['updates'] === []);
$GLOBALS['liste'] = [];

/* ---------- Von der Buchung aus ---------- */
$buchung = ['id' => 2, 'art' => 'ausgabe', 'jahr' => 2026, 'datum' => '2026-12-01', 'bezeichnung' => 'Einkauf Markt', 'betrag_brutto' => '67.00'];
$GLOBALS['liste'] = [$z309, $z308, $z193, $z184];
$zurWahl = belegliste_offene_fuer_buchung($buchung);
$check('offene Zeilen für eine Buchung: gleiche Art, die mit gleichem Betrag vorn, sonst die Reihenfolge der Liste', array_column($zurWahl, 'nr') === [308, 309, 184] && array_column($zurWahl, 'passt') === [true, false, false]
    && str_contains($GLOBALS['abfrage'][0], 'z.expense_id IS NULL AND z.ignoriert = 0'));
$check('auch der Betrag des ganzen Belegs gilt als passend', belegliste_offene_fuer_buchung(['betrag_brutto' => '1720.00'] + $buchung)[0]['nr'] === 184);
$GLOBALS['liste'] = [];
$GLOBALS['updates'] = [];
$GLOBALS['zeile'] = $z309;
$check('von der Buchung aus verknüpfen: geht auch bei anderem Betrag', belegliste_verknuepfen(10, $buchung) === null && $GLOBALS['updates'] === [['belegliste_zeilen', ['expense_id' => 2], [10]]]);
$GLOBALS['updates'] = [];
$GLOBALS['zeile'] = ['expense_id' => 7] + $z309;
$vergeben = belegliste_verknuepfen(10, $buchung);
$GLOBALS['zeile'] = ['ignoriert' => 1] + $z309;
$weg2 = belegliste_verknuepfen(10, $buchung);
$GLOBALS['zeile'] = null;
$check('schon vergebene, nicht übernommene oder unbekannte Zeile: Fehler, nichts geschrieben', str_contains((string)$vergeben, 'nicht (mehr) offen') && str_contains((string)$weg2, 'nicht (mehr) offen')
    && str_contains((string)belegliste_verknuepfen(99, $buchung), 'nicht (mehr) offen') && $GLOBALS['updates'] === []);
$GLOBALS['zeile'] = $z193;
$falscheArt = belegliste_verknuepfen(12, $buchung);
$GLOBALS['zeile'] = ['jahr' => 2025] + $z309;
$check('andere Art oder anderes Haushaltsjahr: Fehler, nichts geschrieben', str_contains((string)$falscheArt, 'keine Ausgabe') && str_contains((string)belegliste_verknuepfen(10, $buchung), 'anderen Haushaltsjahr') && $GLOBALS['updates'] === []);
$GLOBALS['zeile'] = null;

$formVars = ['art' => 'ausgabe', 'errors' => [], 'budgets' => [], 'wishes' => [], 'events' => [], 'helfer' => [], 'stichtag' => ['stichtag' => null, 'tage' => null, 'gesperrt' => false], 'belege' => [],
    'belegKi' => ['ergebnisse' => [], 'auftraege' => []],
    'expense' => $buchung + ['beschreibung' => '', 'kategorie_id' => null, 'fachgruppe_id' => null, 'budget_id' => null, 'wish_id' => null, 'event_id' => null, 'betrag_netto' => '67.00', 'lieferant' => '', 'beleg_nr' => '',
        'referenz' => '', 'notiz' => '', 'bezahlt_am' => null, 'status' => 'bezahlt', 'ausgelegt_von' => null, 'ausgelegt_name' => '', 'weitergegeben_am' => null, 'erstattet_am' => null]];
$mitListe = render_partial('expense_edit', $formVars + ['listenzeilen' => [['expense_id' => 2] + $z308, ['id' => 15, 'nr' => 400, 'expense_id' => 2, 'empfaenger' => 'TV, <Böse>'] + $z309], 'listeOffen' => $zurWahl]);
$check('Buchungsformular: verknüpfte Zeilen mit Lösen, Summe gegen den Betrag der Buchung', str_contains($mitListe, '<section class="card" id="belegliste"') && substr_count($mitListe, 'name="action" value="belegliste_weg"') === 2
    && str_contains($mitListe, 'name="zeile" value="11"') && str_contains($mitListe, '&lt;Böse&gt;') && !str_contains($mitListe, '<Böse>') && str_contains($mitListe, '2 Zeilen, zusammen -138,38') && str_contains($mitListe, 'diese Buchung: 67,00'));
$check('Buchungsformular: offene Zeilen zur Wahl, die mit gleichem Betrag in eigener Gruppe', (bool)preg_match('/<optgroup label="Gleicher Betrag">\s*<option value="11">Nr\. 308 · 01\.12\.2026 · Telefon AG · -67,00/', $mitListe)
    && (bool)preg_match('/<optgroup label="Andere offene Zeilen">\s*<option value="10">Nr\. 309/', $mitListe) && str_contains($mitListe, 'name="action" value="belegliste_dazu"') && str_contains($mitListe, 'p=belegliste&amp;jahr=2026'));
$ohneListe = render_partial('expense_edit', $formVars);
$check('Buchungsformular ohne eingelesene Liste: kein Abschnitt', !str_contains($ohneListe, 'id="belegliste"') && str_contains($ohneListe, 'value="delete"'));
$buchungSeite = $lies('src/pages/expense_edit.php');
$check('Buchungsseite: verknüpfen und lösen, lösen nur bei Zeilen dieser Buchung', str_contains($buchungSeite, "'belegliste_dazu'") && str_contains($buchungSeite, "'belegliste_weg'")
    && str_contains($buchungSeite, "=== (int)\$expense['id']) {\n            belegliste_zuruecksetzen(\$zeile);") && str_contains($buchungSeite, 'belegliste_offene_fuer_buchung($expense)'));

/* ---------- Abfrage ---------- */
belegliste_query(2026, ['zustand' => 'offen', 'titel' => ' 00421633 ', 'q' => ' 308 ']);
[$abfrage, $werte] = $GLOBALS['abfrage'];
$check('Liste: Jahr, offen heißt ohne Buchung und nicht ausgeblendet, Titel, Suche auch nach der Nummer', str_contains($abfrage, 'z.expense_id IS NULL AND z.ignoriert = 0') && str_contains($abfrage, 'z.titel = ?')
    && $werte === [2026, '00421633', '%308%', '%308%', 308]);
belegliste_query(2026, ['zustand' => 'alle', 'q' => 'Markt']);
$check('Liste „alle": keine Einschränkung nach Zustand; Text sucht nicht nach einer Nummer', !str_contains($GLOBALS['abfrage'][0], 'ignoriert') && $GLOBALS['abfrage'][1] === [2026, '%Markt%', '%Markt%', -1]);

/* ---------- Ansicht ---------- */
$zugeordnet = ['id' => 30, 'expense_id' => 2, 'buchung_bezeichnung' => 'Einkauf <Markt>', 'buchung_betrag' => '71.38', 'buchung_art' => 'ausgabe'] + $z308;
$weg = ['id' => 31, 'ignoriert' => 1] + $z193;
$basis = ['jahr' => 2026, 'jahre' => [2026, 2025], 'filter' => ['zustand' => 'alle', 'titel' => '', 'q' => ''], 'zahlen' => ['offen' => 2, 'zugeordnet' => 1, 'ausgeblendet' => 1, 'alle' => 4],
    'titelListe' => ['00651043' => 1, '00421633' => 1], 'blatt' => seiten_blaettern(4, 1, 50), 'hier' => ['zustand' => 'alle'], 'errors' => []];
$html = render_partial('belegliste', $basis + ['zeilen' => [['buchung_bezeichnung' => null] + $z309, $zugeordnet, $weg, ['buchung_bezeichnung' => null] + $z184], 'kandidaten' => [10 => $k[10], 14 => []], 'vorwahl' => [10 => 2]]);
$check('Ansicht: Hochladen als PDF, mit Schutz gegen fremde Aufrufe', str_contains($html, 'enctype="multipart/form-data"') && str_contains($html, 'name="action" value="einlesen"') && str_contains($html, 'accept="application/pdf,.pdf"')
    && substr_count($html, 'name="_csrf"') === 2);
$check('Ansicht, offene Zeile: neu anlegen, die passenden Buchungen (die sichere vorgewählt), nicht übernehmen', (bool)preg_match('/<select name="ziel\[10\]"/', $html) && str_contains($html, '<option value="neu">neue Ausgabe anlegen</option>')
    && (bool)preg_match('/<option value="2" selected>zuordnen: 01\.12\.2026 · Einkauf Markt/', $html) && (bool)preg_match('/<option value="1" >zuordnen: 20\.11\.2026/', $html) && str_contains($html, '<option value="weg">nicht übernehmen</option>'));
$check('Ansicht: Empfänger ohne Bewirtschafter und maskiert, Betrag, Status ausgeschrieben, abweichender Belegbetrag', str_contains($html, '<strong>Markt &amp; Co</strong>') && str_contains($html, '-71,38') && str_contains($html, 'gebucht')
    && str_contains($html, 'Kasse') && str_contains($html, 'Beleg -1.720,00') && str_contains($html, 'keine Buchung mit diesem Betrag'));
$check('Ansicht, zugeordnete Zeile: Verweis auf die Buchung (maskiert) und Lösen; nicht übernommene: wieder aufnehmen', str_contains($html, 'p=expense_edit&amp;id=2') && str_contains($html, 'Einkauf &lt;Markt&gt;') && !str_contains($html, '<Markt>')
    && (bool)preg_match('/name="zurueck" value="30"[^>]*>\s*Lösen|name="zurueck" value="30" formnovalidate\s+data-confirm="[^"]*">Lösen/', $html) && (bool)preg_match('/name="zurueck" value="31" formnovalidate>Wieder aufnehmen/', $html)
    && !str_contains($html, 'name="ziel[30]"') && !str_contains($html, 'name="ziel[31]"'));
$check('Ansicht: Filter mit Zahlen je Zustand, Haken für den Rest, Auswahl übernehmen', str_contains($html, 'offen (2)') && str_contains($html, 'nicht übernommen (1)') && str_contains($html, 'name="rest_neu"') && str_contains($html, 'Auswahl übernehmen')
    && str_contains($html, '00421633 (1)'));
$check('Ansicht ohne die Angaben dazu: kein Zuordnen in Mengen, keine Markierfelder', !str_contains($html, 'name="sammel_buchung"') && !str_contains($html, 'name="markiert[]"'));
$sammelSeite = render_partial('belegliste', ['zeilen' => [['buchung_bezeichnung' => null] + $z309, ['buchung_zeilen' => 84, 'buchung_zeilen_summe' => '-4670.85'] + $zugeordnet], 'kandidaten' => [10 => []], 'vorwahl' => [],
    'filter' => ['zustand' => 'offen', 'titel' => '00421609', 'q' => 'FG FG'], 'blatt' => seiten_blaettern(84, 1, 50), 'hier' => ['titel' => '00421609', 'q' => 'FG FG'],
    'sammel' => ['alle' => true, 'summe' => -4670.85, 'buchungen' => [['id' => 60, 'art' => 'ausgabe', 'datum' => '2026-10-17', 'bezeichnung' => 'Auszahlung <Fahrtgelder>', 'betrag_brutto' => '5084.25'],
        ['id' => 54, 'art' => 'einnahme', 'datum' => '2026-10-16', 'bezeichnung' => 'SB Sammeltopf', 'betrag_brutto' => '3000.00']]]] + $basis);
$check('Ansicht mit Filter: Sammelbuchung mit Zahl und Summe der Auswahl, Buchungen zur Wahl (maskiert), Rückfrage vor dem Zuordnen', str_contains($sammelSeite, 'Alle 84 Zeilen der Auswahl zuordnen (zusammen -4.670,85')
    && str_contains($sammelSeite, '<option value="60">17.10.2026 · Auszahlung &lt;Fahrtgelder&gt; · 5.084,25') && str_contains($sammelSeite, '(Einnahme)</option>')
    && (bool)preg_match('/name="action" value="sammel" formnovalidate\s+data-confirm="Alle 84 Zeilen[^"]*">Alle 84 Zeilen/', $sammelSeite) && str_contains($sammelSeite, 'titel=00421609'));
$check('Ansicht: jede offene Zeile hat ein Markierfeld, die Kopfzeile eines für alle; zugeordnete Zeilen haben keins', substr_count($sammelSeite, 'name="markiert[]"') === 1 && str_contains($sammelSeite, 'name="markiert[]" value="10"')
    && str_contains($sammelSeite, 'data-alle-markieren="markiert[]"') && str_contains($sammelSeite, 'name="action" value="markierte"') && !str_contains($sammelSeite, 'name="markiert[]" value="30"'));
$ohneFilter = render_partial('belegliste', ['zeilen' => [['buchung_bezeichnung' => null] + $z309], 'kandidaten' => [10 => []], 'vorwahl' => [], 'filter' => ['zustand' => 'offen', 'titel' => '', 'q' => ''],
    'sammel' => ['alle' => false, 'summe' => 0.0, 'buchungen' => [['id' => 60, 'art' => 'ausgabe', 'datum' => '2026-10-17', 'bezeichnung' => 'Auszahlung Fahrtgelder', 'betrag_brutto' => '5084.25']]]] + $basis);
$check('Ansicht ohne Filter: markieren und jeder Buchung des Jahres zuordnen geht, „alle der Auswahl" nicht', str_contains($ohneFilter, 'name="markiert[]" value="10"') && str_contains($ohneFilter, '<option value="60">')
    && str_contains($ohneFilter, 'name="action" value="markierte"') && !str_contains($ohneFilter, 'name="action" value="sammel"'));
$check('Ansicht: markierte Zeilen lassen sich in einem Zug überspringen, ohne eine Buchung zu wählen; oben steht der Verweis dorthin', str_contains($ohneFilter, 'name="action" value="markierte_weg" formnovalidate>Markierte nicht übernehmen')
    && strpos($ohneFilter, 'value="markierte_weg"') < strpos($ohneFilter, 'id="sammel_buchung"') && str_contains($ohneFilter, '<a href="#sammel">') && !str_contains($html, 'markierte_weg'));
$GLOBALS['offen'] = [$z309, $z308];
$GLOBALS['updates'] = [];
$GLOBALS['vergeben'] = [];   // weiter oben heißt eine Variable des Hauptprogramms genauso
$erg = belegliste_uebernehmen(array_fill_keys([10, 11, 999], 'weg'), false, current_user());
$check('markierte nicht übernehmen: jede offene der markierten Zeilen, sonst nichts', $erg['ausgeblendet'] === 2 && $erg['neu'] === 0 && $GLOBALS['updates'] === [['belegliste_zeilen', ['ignoriert' => 1], [10]], ['belegliste_zeilen', ['ignoriert' => 1], [11]]]);
$check('Seite: „markierte nicht übernehmen" braucht mindestens eine markierte Zeile und geht über dieselbe Prüfung wie die Einzelauswahl', str_contains($lies('src/pages/belegliste.php'), "post_str('action') === 'markierte_weg'")
    && str_contains($lies('src/pages/belegliste.php'), "belegliste_uebernehmen(array_fill_keys(\$markiert, 'weg'), false, \$user)"));
$js = $lies('public/assets/js/app.js');
$check('Skript: das Feld in der Kopfzeile markiert alle Felder gleichen Namens im Formular', str_contains($js, "input[data-alle-markieren]") && str_contains($js, "feld.name === alle.getAttribute('data-alle-markieren')"));
$check('Ansicht: an einer Sammelbuchung steht, wie viele Zeilen daran hängen und was sie zusammen ausmachen', str_contains($sammelSeite, 'Sammelbuchung: 84 Zeilen, zusammen -4.670,85') && !str_contains($html, 'Sammelbuchung:'));
$leer = render_partial('belegliste', ['jahre' => [], 'zeilen' => [], 'kandidaten' => [], 'vorwahl' => [], 'blatt' => seiten_blaettern(0, 1, 50), 'errors' => ['Das ist kein PDF.']] + $basis);
$check('Ansicht ohne eingelesene Liste: nur das Hochladen, Fehler steht da', str_contains($leer, 'name="datei"') && str_contains($leer, 'Das ist kein PDF.') && !str_contains($leer, 'name="zustand"') && !str_contains($leer, 'Auswahl übernehmen'));
$alles = render_partial('belegliste', ['zeilen' => [], 'kandidaten' => [], 'vorwahl' => [], 'filter' => ['zustand' => 'offen', 'titel' => '', 'q' => '']] + $basis);
$check('Ansicht ohne offene Zeilen: sagt, dass alles erledigt ist', str_contains($alles, 'Keine offenen Zeilen'));

/* ---------- Verdrahtung ---------- */
$seite = $lies('src/pages/belegliste.php');
$check('Seite: nur mit Budget-Pflegerecht, nur echte PDF-Uploads in begrenzter Größe, Datei wird nicht aufbewahrt', str_contains($seite, "can('manage_budget')") && str_contains($seite, "'%PDF-'") && str_contains($seite, 'is_uploaded_file')
    && str_contains($seite, 'BELEGLISTE_MAX_BYTES') && !str_contains($seite, 'move_uploaded_file'));
$check('Seite: „alle der Auswahl" nur mit Filter und nur bei offenen Zeilen; markierte brauchen keinen Filter, aber mindestens eine Zeile', str_contains($seite, "\$markiert === null && \$filter['titel'] === '' && \$filter['q'] === ''")
    && str_contains($seite, "\$zustand === 'offen' && \$alle") && str_contains($seite, 'if ($markiert === []) {') && str_contains($seite, "'sammel'     => \$offene ? ["));
$check('Route, Bibliothek, Menü, Knopf bei den Buchungen', str_contains($lies('public/index.php'), "'belegliste'         => 'belegliste'") && str_contains($lies('src/bootstrap.php'), "/lib/belegliste.php'")
    && str_contains($lies('src/lib/nav.php'), "'belegliste'") && str_contains($lies('views/expenses.php'), "url('belegliste'"));
$schema = $lies('sql/schema.sql');
$wanderung = $lies('src/cli/migrate.php');
$check('Tabelle in Schema und Wanderung 118: wiedererkannt ohne den Status, Buchung löschen löst nur die Zuordnung', str_contains($schema, 'CREATE TABLE IF NOT EXISTS belegliste_zeilen (') && str_contains($wanderung, 'CREATE TABLE belegliste_zeilen (')
    && substr_count($schema . $wanderung, 'UNIQUE KEY uq_belegzeile (jahr, nr, titel, betrag_titel, lfd)') === 2 && substr_count($schema . $wanderung, 'REFERENCES expenses(id) ON DELETE SET NULL') >= 2
    && str_contains($wanderung, "\$merken('118_belegliste')"));
$check('gelesen wird mit pdftotext -bbox, mit maskiertem Pfad', str_contains($lies('src/lib/belegliste.php'), "' -bbox -enc UTF-8 ' . escapeshellarg(\$pfad)"));

echo "$ok bestanden, $fail fehlgeschlagen\n";
