<?php
declare(strict_types=1);
/*
 * Strichliste für Getränke: Seite hinter dem NFC-Tag, Name im Cookie nur als Geheimtext,
 * der Strich vom Handy bis in die Tabelle, Rücknahme, Personen, Kassieren, Ansicht.
 * Abrechnung: Verknüpfung mit Benutzern und Kontakten, GiroCode, PDF, Zahlungsbitte per E-Mail.
 */
$tmp = sys_get_temp_dir() . '/ovb-strich-test';
@mkdir($tmp, 0777, true);
$leeren = static function (string $o) use (&$leeren): void {
    foreach (glob($o . '/*') ?: [] as $f) { if (is_dir($f)) { $leeren($f); @rmdir($f); } else { @unlink($f); } }
};
$leeren($tmp);
$repo = dirname(__DIR__, 2);
$quelle = (string)file_get_contents($repo . '/connector/src/connector.php');
$quelle = str_replace("dirname(__DIR__) . '/daten'", var_export($tmp . '/daten', true), $quelle);
@mkdir(__DIR__ . '/alt', 0777, true);
file_put_contents(__DIR__ . '/alt/connector_strich.php', $quelle);
require __DIR__ . '/alt/connector_strich.php';
$_SERVER['REMOTE_ADDR'] = '10.0.0.1';
session_start();

$GLOBALS['settings'] = ['waehrung' => 'EUR'];
$GLOBALS['merker'] = []; $GLOBALS['execs'] = []; $GLOBALS['updates'] = []; $GLOBALS['werte'] = [];
$ohne = ['user_id' => null, 'contact_id' => null, 'verknuepft' => null, 'email' => '', 'angefragt_am' => null, 'angefragt_bis_id' => null, 'angefragt_betrag' => null];
$GLOBALS['posten'] = []; $GLOBALS['schon'] = 1;
$GLOBALS['personen'] = [
    ['id' => 1, 'name' => 'Anna Klein', 'neu' => 0, 'ist_person_id' => null, 'user_id' => 7, 'verknuepft' => 'Anna Klein', 'email' => 'anna@example.org',
        'angefragt_am' => '2026-12-14 18:00:00', 'angefragt_bis_id' => 12, 'angefragt_betrag' => '3.50'] + $ohne,
    ['id' => 2, 'name' => 'Anna K.', 'neu' => 0, 'ist_person_id' => 1] + $ohne,
    ['id' => 3, 'name' => 'Ben <Groß>', 'neu' => 1, 'ist_person_id' => null] + $ohne,
    ['id' => 4, 'name' => 'Clara', 'neu' => 0, 'ist_person_id' => null] + $ohne,
];
$GLOBALS['getraenke'] = [
    ['id' => 1, 'name' => 'Cola-Mix', 'gebinde' => 'Kasten', 'strichpreis' => '1.20', 'is_active' => 1],
    ['id' => 2, 'name' => 'Wasser', 'gebinde' => 'Kasten', 'strichpreis' => '0.50', 'is_active' => 1],
    ['id' => 3, 'name' => 'Altbier', 'gebinde' => 'Kasten', 'strichpreis' => '0.00', 'is_active' => 0],
];
function db_all(string $sql, array $p = []): array {
    if (str_contains($sql, 'FROM settings')) {
        $r = [];
        foreach ($GLOBALS['settings'] as $k => $v) { $r[] = ['skey' => $k, 'svalue' => $v, 'sgroup' => 'x', 'stype' => 'text', 'label' => '', 'hint' => '', 'sort_order' => 0]; }
        return $r;
    }
    if (str_contains($sql, 'FROM users WHERE is_active')) { return [['id' => 7, 'name' => 'Anna Klein'], ['id' => 8, 'name' => 'ben <groß>']]; }
    if (str_contains($sql, 'FROM contacts WHERE is_active')) { return [['id' => 7, 'titel' => '', 'vorname' => 'Carl', 'nachname' => 'Kontakt', 'organisation' => '']]; }
    if (str_contains($sql, 'GROUP BY g.id')) { return $GLOBALS['posten']; }
    if (str_contains($sql, 'FROM getraenke_personen p')) { return $GLOBALS['personen']; }
    return [];
}
function db_row(string $sql, array $p = []): ?array {
    if (str_contains($sql, 'FROM getraenke_personen WHERE name')) { foreach ($GLOBALS['personen'] as $x) { if (mb_strtolower($x['name']) === mb_strtolower($p[0])) { return $x; } } return null; }
    if (preg_match('/WHERE p\.(user_id|contact_id) = \? AND p\.id <> \?/', $sql, $m)) { foreach ($GLOBALS['personen'] as $x) { if ($x[$m[1]] === $p[0] && $x['id'] !== $p[1]) { return $x; } } return null; }
    if (str_contains($sql, 'FROM getraenke_personen p')) { foreach ($GLOBALS['personen'] as $x) { if ($x['id'] === (int)$p[0]) { return $x; } } return null; }
    if (str_contains($sql, 'FROM getraenke g')) { foreach ($GLOBALS['getraenke'] as $x) { if ($x['id'] === (int)$p[0]) { return $x; } } return null; }
    return null;
}
function db_val(string $sql, array $p = [], mixed $d = null) {
    if (str_contains($sql, 'FROM settings WHERE skey')) { return $GLOBALS['merker'][$p[0]] ?? $d; }
    foreach ($GLOBALS['werte'] as $teil => $wert) { if (str_contains($sql, $teil)) { return $wert; } }
    return $d;
}
function db_exec(string $sql, array $p = []): int {
    if (str_contains($sql, 'INSERT INTO settings')) { $GLOBALS['merker'][$p[0]] = $p[1]; return 1; }
    if (str_contains($sql, 'INTO getraenke_personen') && db_row('FROM getraenke_personen WHERE name', [$p[0]]) === null) {
        $GLOBALS['personen'][] = ['id' => count($GLOBALS['personen']) + 1, 'name' => $p[0], 'neu' => $p[1], 'ist_person_id' => null];
    }
    $GLOBALS['execs'][] = [$sql, $p];
    return str_contains($sql, 'AND NOT (angefragt_bis_id') ? $GLOBALS['schon'] : 1;
}
function db_insert(string $t, array $d): int { return 1; }
function db_update(string $t, array $d, string $w, array $p): int { $GLOBALS['updates'][] = [$t, $d, $p]; return 1; }
function can(string $was, mixed $ctx = null): bool { return $was !== ($GLOBALS['verboten'] ?? ''); }
function current_user(): ?array { return ['id' => 1, 'role' => 'leitung', 'display_name' => 'Tina Tester']; }

$app = dirname(__DIR__);
foreach (['util', 'settings', 'lists', 'view', 'webpush', 'mail', 'contacts', 'pdf', 'girocode', 'connector', 'getraenke', 'strichliste'] as $lib) { require $app . '/src/lib/' . $lib . '.php'; }

$ok = 0; $fail = 0;
$check = function (string $n, bool $c) use (&$ok, &$fail) { if ($c) { $ok++; } else { $fail++; echo "FAIL: $n\n"; } };
$striche = static fn(): array => array_values(array_filter($GLOBALS['execs'], static fn($x) => str_contains($x[0], 'INTO getraenke_striche')));

/* ---------- Adresse und Schlüssel ---------- */
$token = 'AbCdEfGhIjKlMnOpQrStUvWxYz012345';
$con = ['id' => 1, 'url' => 'https://connector.ov-musterstadt.example', 'name' => 'Web'];
$mitGetraenk = strich_url($con, $token, 12);
$k = explode('#k=', $mitGetraenk)[1] ?? '';
$check('Adresse: Getränk vor, Schlüssel hinter dem #', str_starts_with($mitGetraenk, $con['url'] . '/index.php?p=strich&t=' . $token . '&d=12#k=') && strlen(b64u_decode($k)) === 16);
$check('ohne Getränk zur Auswahl, derselbe Schlüssel auf jedem Tag', strich_url($con, $token) === $con['url'] . '/index.php?p=strich&t=' . $token . '#k=' . $k);
$check('passt auf einen kleinen Tag (NTAG213: 144 Byte, davon 8 für den Rahmen; https:// zählt 1)', strlen($mitGetraenk) - 8 <= 136);

/* ---------- Connector: Name im Cookie und Seite ---------- */
$geheimName = b64u_encode(random_bytes(12 + 10 + 16));
$check('Geheimtext als Name erlaubt, anderes nicht', con_strichname_gueltig($geheimName) && !con_strichname_gueltig('Anna Klein') && !con_strichname_gueltig('')
    && !con_strichname_gueltig(str_repeat('a', 401)) && !con_strichname_gueltig($geheimName . '"><b>') && !con_strichname_gueltig($geheimName . "\n"));
$laengster = b64u_encode(random_bytes(12 + 60 * 4 + 16));
$check('auch der längste Name (60 Zeichen) passt ins Cookie', con_strichname_gueltig($laengster));

con_schreiben('kopplung.json', ['ov_pubkey' => 'PUB']);
con_getraenke_setzen([['kennung' => con_kennung($token), 'getraenke' => [['id' => 1, 'name' => 'Cola-Mix', 'gebinde' => 'Kasten'], ['id' => 2, 'name' => 'Wasser <still>', 'gebinde' => '']]]]);
$seite = static function (?array $eintrag, string $token, string $name) use ($repo): string {
    ob_start();
    require $repo . '/connector/src/seite_strich.php';
    return (string)ob_get_clean();
};
$html = $seite(null, 'x', '');
$check('Seite ohne gültigen Zugang: Hinweis, kein Skript', str_contains($html, 'kein Strich gemacht') && !str_contains($html, 'strich.js') && !str_contains($html, 'data-schluessel'));
$html = $seite(con_getraenke($token), $token, $geheimName);
$check('Seite: Getränke als Knöpfe, Tags je Getränk und für die Auswahl, Name nur als Geheimtext', str_contains($html, 'data-getraenk="1">Cola-Mix<') && str_contains($html, 'Wasser &lt;still&gt;')
    && str_contains($html, 'data-tag="2"') && str_contains($html, 'data-tag="0"') && str_contains($html, 'data-name="' . $geheimName . '"') && str_contains($html, 'assets/strich.js'));
$router = (string)file_get_contents($repo . '/connector/public/index.php');
$js = (string)file_get_contents($repo . '/connector/public/assets/strich.js');
$check('Router kennt Seite und Name; der Name braucht einen gültigen Zugang', str_contains($router, "case 'strich':") && str_contains($router, "case 'strichname':")
    && str_contains($router, "con_getraenke(nur_text(\$daten['t'] ?? '')) === null || !con_strichname_gueltig(\$name)"));
$check('Cookie: nur https, nicht für Skripte, überlebt 400 Tage', preg_match("/'secure'\s+=> true/", $quelle) === 1 && preg_match("/'httponly'\s+=> true/", $quelle) === 1 && CON_STRICH_COOKIE_TAGE === 400);
$check('Skript: Getränk verschwindet aus der Adresse, bevor der Strich gemacht wird', strpos($js, 'replaceState') !== false && strpos($js, 'replaceState') < strpos($js, "senden('getraenkemeldung'"));

/* ---------- Der ganze Weg: Handy → Connector → Strichliste ---------- */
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
$halle = ['id' => 5, 'name' => 'Halle 1'];
$uid = str_repeat('ab', 16);
con_getraenkemeldung_ablegen($token, $handy(['strich' => ['uid' => $uid, 'g' => 1, 'name' => ' anna   k. ']]));
$platte = implode('', array_map('file_get_contents', glob($tmp . '/daten/getraenkemeldungen/*/*.json') ?: []));
$check('beim Connector steht kein Name', $platte !== '' && !str_contains(strtolower($platte), 'anna'));
$geholt = con_getraenkemeldungen_abholen();
$daten = connector_entschluesseln($geholt[0]['daten'], $ovPem, []);
$check('Strich übernommen', strich_meldung_anwenden($halle, $daten, 1765900000));
$s = $striche()[0] ?? null;
$check('zugeordneter Name landet bei der Person, Preis und Zeit stehen fest', $s !== null && $s[1] === [$uid, 1, 1, 5, 1, 1.2, date('Y-m-d H:i:s', 1765900000), null]);
$check('dieselbe Meldung zweimal: die Datenbank übergeht die zweite', str_starts_with($s[0], 'INSERT IGNORE'));
$abholen = (string)file_get_contents($app . '/src/lib/connector.php');
$check('Striche kommen vor der Prüfung der Handy-Uhr dran – auch nach einem Ausfall gelten sie noch',
    strpos($abholen, "isset(\$daten['strich'])") < strpos($abholen, 'abs(time() - $gemeldet)', strpos($abholen, 'function connector_fetch_getraenke')));

$GLOBALS['execs'] = [];
$check('Rücknahme löscht nur den offenen Strich', strich_meldung_anwenden($halle, ['storno' => $uid], 0)
    && $GLOBALS['execs'][0] === ['DELETE FROM getraenke_striche WHERE uid = ? AND bezahlt_am IS NULL', [$uid]]);
$GLOBALS['execs'] = [];
$schlecht = [['storno' => 'x'], ['storno' => ['a']], ['strich' => 'x'], ['strich' => ['uid' => 'kurz', 'g' => 1, 'name' => 'Anna']], ['strich' => ['uid' => $uid, 'g' => 99, 'name' => 'Anna']],
    ['strich' => ['uid' => $uid, 'g' => [1], 'name' => 'Anna']], ['strich' => ['uid' => $uid, 'g' => 1, 'name' => ' A ']], ['strich' => ['uid' => $uid, 'g' => 1, 'name' => ['Anna']]], ['strich' => ['uid' => $uid, 'g' => 1]]];
$check('Unbrauchbares schreibt nichts', array_filter($schlecht, static fn($d) => strich_meldung_anwenden($halle, $d, 0)) === [] && $GLOBALS['execs'] === []);
strich_meldung_anwenden($halle, ['strich' => ['uid' => $uid, 'g' => 2, 'name' => 'Dora Neu']], time());
$check('unbekannter Name: als neu angelegt, der Strich zählt schon', end($GLOBALS['personen'])['name'] === 'Dora Neu' && end($GLOBALS['personen'])['neu'] === 1 && $striche()[0][1][1] === 5);
array_pop($GLOBALS['personen']);

/* ---------- Personen ---------- */
$check('Name geglättet und gekürzt', strich_name_sauber("  Anna\t\n Klein\x00 ") === 'Anna Klein' && strich_name_sauber('A') === '' && mb_strlen(strich_name_sauber(str_repeat('ä', 90))) === 60);
$person = static fn(int $id): ?array => strich_person_find($id);
$check('zuordnen: nicht zu sich selbst, nicht zu einer Schreibweise, nicht zu niemandem', strich_person_zuordnen($person(3), $person(3)) !== null
    && strich_person_zuordnen($person(3), $person(2)) !== null && strich_person_zuordnen($person(3), null) !== null);
$GLOBALS['execs'] = [];
$check('zuordnen: was schon auf den Namen zeigte, zieht mit um', strich_person_zuordnen($person(1), $person(4)) === null && $GLOBALS['execs'][0][1] === [4, 1, 1] && str_contains($GLOBALS['execs'][0][0], 'OR ist_person_id = ?'));
$GLOBALS['updates'] = [];
strich_person_zum_namen('ben <groß>', false);
$check('trägt die Leitung einen neuen Namen ein, gilt er als bestätigt', ($GLOBALS['updates'][0][1] ?? null) === ['neu' => 0, 'ist_person_id' => null] && $GLOBALS['updates'][0][2] === [3]);
$GLOBALS['werte'] = ['COUNT(*) FROM getraenke_striche' => 2];
$check('löschen: nicht mit offenen Strichen – ein neuer Name schon', strich_person_delete($person(1)) !== null && strich_person_delete($person(3)) === null);
$check('Getränk mit Strichen lässt sich nicht löschen', str_contains((string)getraenk_delete($GLOBALS['getraenke'][0]), 'Strichliste'));

/* ---------- Tabelle und Kassieren ---------- */
$offen = [
    ['person_id' => '1', 'getraenk_id' => '1', 'anzahl' => '3', 'betrag' => '3.60', 'bis_id' => '17', 'angefragt' => '2.40'],
    ['person_id' => '1', 'getraenk_id' => '2', 'anzahl' => '1', 'betrag' => '0.50', 'bis_id' => '12', 'angefragt' => '0.50'],
    ['person_id' => '3', 'getraenk_id' => '2', 'anzahl' => '2', 'betrag' => '1.00', 'bis_id' => '20', 'angefragt' => '0'],
];
$tabelle = strich_tabelle($offen);
$check('Tabelle: je Person Striche, Betrag, letzter Strich', $tabelle[1] === ['je' => [1 => 3, 2 => 1], 'anzahl' => 4, 'betrag' => 4.1, 'bis_id' => 17, 'angefragt' => 2.9] && $tabelle[3]['betrag'] === 1.0 && strich_tabelle([]) === []);
$GLOBALS['werte'] = ['SUM(anzahl * preis)' => '4.10']; $GLOBALS['execs'] = [];
$check('bezahlt: nur bis zum letzten Strich auf dem Schirm, samt zugeordneten Namen', strich_bezahlt($person(1), 17) === 4.1
    && $GLOBALS['execs'][0][1] === [17, 1, 1] && str_contains($GLOBALS['execs'][0][0], 'bezahlt_am IS NULL AND id <= ?') && str_contains($GLOBALS['execs'][0][0], 'OR ist_person_id = ?'));

/* ---------- Verknüpfen mit Benutzern und Kontakten ---------- */
$GLOBALS['updates'] = [];
$check('verknüpfen: Kontakt setzt den Kontakt und löst einen Benutzer', strich_person_verknuepfen($person(4), 'k7') === null
    && $GLOBALS['updates'][0] === ['getraenke_personen', ['neu' => 0, 'user_id' => null, 'contact_id' => 7], [4]]);
$GLOBALS['execs'] = []; $GLOBALS['updates'] = [];
$check('schon vergeben: ein neuer Name wird mit der Person zusammengelegt, eine bestätigte Person abgelehnt', strich_person_verknuepfen($person(3), 'u7') === null && $GLOBALS['execs'][0][1] === [1, 3, 3]
    && str_contains((string)strich_person_verknuepfen($person(4), 'u7'), 'schon zu Anna Klein') && $GLOBALS['updates'] === []);
$check('verknüpfen: Unbekanntes und Schreibweisen abgelehnt', strich_person_verknuepfen($person(4), 'u99') !== null && strich_person_verknuepfen($person(4), 'x7') !== null && strich_person_verknuepfen($person(2), 'u8') !== null);
$GLOBALS['verboten'] = 'view_contacts';
$check('ohne Recht auf Kontakte: weder in der Auswahl noch per Hand', !isset(strich_stamm()['Kontakte']) && strich_person_verknuepfen($person(4), 'k7') !== null);
$GLOBALS['verboten'] = '';

/* ---------- IBAN, GiroCode, QR ---------- */
$check('IBAN: Leerzeichen und Kleinbuchstaben egal, Prüfziffer und Länge zählen', iban_sauber('de89 3704 0044 0532 0130 00') === 'DE89370400440532013000'
    && array_unique(array_map('iban_sauber', ["DE89\u{a0}3704\u{202f}0044 0532 0130 00", "\u{200e}DE89-3704-0044-0532-0130-00", 'IBAN: DE89 3704 0044 0532 0130 00'])) === ['DE89370400440532013000']
    && iban_sauber('DE88370400440532013000') === '' && iban_sauber('DE8937040044053201300') === '' && iban_sauber('') === '' && iban_sauber('AT611904300234573201') !== '');
$check('GiroCode: Zeilen wie im Standard, Betrag mit Punkt', explode("\n", girocode_text("Förder\nverein", 'DE89370400440532013000', 1234.5, 'Getränke Anna'))
    === ['BCD', '002', '1', 'SCT', '', 'Förder verein', 'DE89370400440532013000', 'EUR1234.50', '', '', 'Getränke Anna']);
$lang = girocode_text(str_repeat('Ä', 90), 'DE89370400440532013000', 1.0, str_repeat('ß', 200));
$check('GiroCode: nie länger als erlaubt und nie mitten im Zeichen gekürzt', strlen($lang) <= GIROCODE_MAX_BYTES && mb_check_encoding($lang, 'UTF-8') && count(qr_matrix($lang, 0)) === 69);
// Prüfsummen von Matrizen, die mit public/assets/js/qrcode.js Feld für Feld verglichen wurden
$muster = str_repeat('BCD002SCT Übung äöü 0815 xyz!', 20);
$summen = [];
foreach ([122, 152, 180, 213, 251, 287, 331] as $n) { $summen[] = substr(md5(implode('', qr_matrix(substr($muster, 0, $n)))), 0, 8); }
$check('QR-Code: Versionen 7 bis 13 wie die Bibliothek im Browser', implode(' ', $summen) === '706749ca cb6a340a 5224abd6 09c9ae55 c274915f 4f813809 b346b9fc');
$zulang = false;
try { qr_matrix(str_repeat('x', 332)); } catch (InvalidArgumentException) { $zulang = true; }
$check('QR-Code: zu langer Text wird abgelehnt, nicht abgeschnitten', $zulang);

/* ---------- Abrechnung ---------- */
$check('ohne Konto keine Zahlungsbitte', strich_konto() === null);
$GLOBALS['settings'] += ['getraenke_konto_inhaber' => 'Förderverein (Test)', 'getraenke_konto_iban' => 'DE89 3704 0044 0532 0130 00', 'ov_name' => 'OV Musterstadt'];
settings_reset_cache();
$konto = strich_konto();
$check('Konto aus den Einstellungen', $konto === ['inhaber' => 'Förderverein (Test)', 'iban' => 'DE89370400440532013000']);
$GLOBALS['posten'] = [
    ['name' => 'Cola-Mix', 'preis' => '1.20', 'anzahl' => '3', 'bis_id' => '17', 'von' => '2026-12-01 20:00:00', 'bis' => '2026-12-16 20:00:00'],
    ['name' => 'Wasser', 'preis' => '0.10', 'anzahl' => '3', 'bis_id' => '12', 'von' => '2026-11-30 20:00:00', 'bis' => '2026-12-02 20:00:00'],
];
$r = strich_rechnung($person(1));
$check('Rechnung: Betrag, letzter Strich, Zeitraum', $r['betrag'] === 3.9 && $r['bis_id'] === 17 && $r['von'] === '2026-11-30 20:00:00' && $r['bis'] === '2026-12-16 20:00:00');
$jetzt = mktime(12, 0, 0, 12, 17, 2026);
$pdf = strich_pdf_person($person(1), $r, $konto, $jetzt);
$check('PDF: Posten, Summe, Konto, GiroCode', str_starts_with($pdf, '%PDF') && str_contains($pdf, OvbPdf::kodieren('Getränke Anna Klein 17.12.2026')) && str_contains($pdf, OvbPdf::kodieren(money(3.9)))
    && str_contains($pdf, 'DE89 3704 0044 0532 0130 00') && substr_count($pdf, " re\n") > 300);
$check('PDF ohne Konto: keine Überweisung, kein Code', !str_contains(strich_pdf_person($person(1), $r, null, $jetzt), ' re'));

$mails = [];
$GLOBALS['mail_attrappe'] = static function (...$m) use (&$mails): void { $mails[] = $m; };
$GLOBALS['execs'] = [];
$check('E-Mail: an die verknüpfte Adresse, mit Betrag, IBAN, PDF und GiroCode', strich_anfordern($person(1), $konto, false, $jetzt) && $mails[0][0] === 'anna@example.org'
    && str_contains($mails[0][1], money(3.9)) && str_contains($mails[0][2], 'IBAN: DE89 3704 0044 0532 0130 00') && str_contains($mails[0][2], '3 × Cola-Mix')
    && str_starts_with($mails[0][4][0]['inhalt'], '%PDF') && str_starts_with($mails[0][4][1]['inhalt'], "\x89PNG"));
$check('gemerkt: wann, bis zu welchem Strich, wie viel', $GLOBALS['execs'][0][1] === ['2026-12-17 12:00:00', 17, '3.90', 1]);
$check('ohne E-Mail-Adresse geht nichts hinaus', !strich_anfordern($person(4), $konto) && count($mails) === 1);
$GLOBALS['schon'] = 0;
$check('an alle: wer um genau diesen Stand schon gebeten wurde, bekommt keine zweite', strich_alle_anfordern($konto) === ['gesendet' => 0, 'fehler' => []] && count($mails) === 1);
$GLOBALS['schon'] = 1;
$alle = $GLOBALS['personen'];
$GLOBALS['personen'][] = ['id' => 9, 'name' => 'Neu', 'neu' => 1, 'email' => 'neu@example.org', 'ist_person_id' => null] + $ohne;
$check('an alle: nur bestätigte Personen mit Adresse', strich_alle_anfordern($konto)['gesendet'] === 1);
foreach ([10, 11, 12] as $i) { $GLOBALS['personen'][] = ['id' => $i, 'name' => 'P' . $i, 'neu' => 0, 'email' => "p$i@example.org", 'ist_person_id' => null] + $ohne; }
$GLOBALS['mail_attrappe'] = static function () use (&$mails): void { $mails[] = 'versuch'; throw new MailException('Server weg'); };
$vorher = count($mails); $GLOBALS['updates'] = [];
$res = strich_alle_anfordern($konto);
$check('Mailserver weg: nach zwei Fehlern ist Schluss, die Merker stehen wieder wie vorher', $res['gesendet'] === 0 && count($res['fehler']) === 3 && count($mails) - $vorher === 2
    && $GLOBALS['updates'][0][1] === ['angefragt_am' => '2026-12-14 18:00:00', 'angefragt_bis_id' => 12, 'angefragt_betrag' => '3.50'] && $GLOBALS['updates'][0][2] === [1]);
$GLOBALS['personen'] = $alle;
$GLOBALS['posten'] = [['name' => 'Cola-Mix', 'preis' => '0.00', 'anzahl' => '3', 'bis_id' => '17', 'von' => '2026-12-01 20:00:00', 'bis' => '2026-12-16 20:00:00']];
$check('Striche ohne Preis: keine E-Mail über 0 Euro', !strich_anfordern($person(1), $konto) && count($mails) - $vorher === 2);
$gesamt = strich_pdf_gesamt($GLOBALS['personen'], $tabelle, $jetzt);
$check('Gesamtliste: alle mit offenen Strichen und die Summe', str_contains($gesamt, 'Anna Klein') && str_contains($gesamt, OvbPdf::kodieren('Ben <Groß>')) && !str_contains($gesamt, 'Clara') && str_contains($gesamt, OvbPdf::kodieren(money(5.1))));

$grund = static fn(array $p, float $betrag = 4.1, ?array $k = ['x'], bool $mail = true): string => strich_mail_hindernis($p, $betrag, $k, $mail);
$check('Grund, warum keine E-Mail geht', $grund($person(1)) === '' && $grund($person(1), 0.0) === 'kein Betrag offen' && $grund($person(4)) === 'mit niemandem verknüpft'
    && $grund(['email' => ''] + $person(1)) === 'keine E-Mail-Adresse bei Anna Klein' && str_contains($grund($person(1), 4.1, ['x'], false), 'nicht eingerichtet') && str_contains($grund($person(1), 4.1, null), 'ungültig'));

/* ---------- Ansicht ---------- */
$ansicht = static function (array $d) use ($app, $konto): string {
    extract($d + ['stamm' => strich_stamm(), 'konto' => $konto, 'mailBereit' => true]);
    ob_start();
    require $app . '/views/getraenke_striche.php';
    return (string)ob_get_clean();
};
$platz = $halle + ['getraenke_qr_token' => $token, 'connector' => $con];
$html = $ansicht(['personen' => $GLOBALS['personen'], 'tabelle' => $tabelle, 'getraenke' => $GLOBALS['getraenke'], 'plaetze' => [5 => $platz], 'platz' => $platz, 'abholbar' => true,
    'letzte' => [['id' => 17, 'strich_am' => '2026-12-16 20:00:00', 'bezahlt_am' => null, 'person_name' => 'Anna K.', 'getraenk_name' => 'Cola-Mix', 'anzahl' => 1, 'preis' => '1.20', 'standort_name' => 'Halle 1', 'benutzer' => null],
        ['id' => 9, 'strich_am' => '2026-12-10 20:00:00', 'bezahlt_am' => '2026-12-11 08:00:00', 'person_name' => 'Clara', 'getraenk_name' => 'Wasser', 'anzahl' => 2, 'preis' => '0.50', 'standort_name' => null, 'benutzer' => 'Tina']]]);
$check('Ansicht: neuer Name zum Zuordnen, entschärft', str_contains($html, 'Ben &lt;Groß&gt;') && !str_contains($html, 'Ben <Groß>') && str_contains($html, 'name="ziel"'));
$check('Ansicht: gleichnamiger Benutzer vorgewählt, aber nur bei neuen Namen', substr_count($html, ' selected>ben &lt;groß&gt;') === 1 && substr_count($html, ' selected') === 1);
$check('Ansicht: kassieren auch nur bis zur Zahlungsbitte; E-Mail nur mit Adresse', str_contains($html, 'name="bis_id" value="12"') && str_contains($html, 'Nur ' . e(money(2.9)) . ' bezahlt') && substr_count($html, 'value="anfordern"') === 1);
$check('Ansicht: Summe, Schreibweise zum Trennen, Kassieren bis Strich 17', str_contains($html, e(money(5.1))) && str_contains($html, 'auch „Anna K.“') && str_contains($html, 'name="bis_id" value="17"'));
$check('Ansicht: nur Getränke mit offenen Strichen sind Spalten; inaktive nicht im Formular', !str_contains($html, 'Altbier'));
$check('Ansicht: offener Strich lässt sich entfernen, bezahlter nicht', substr_count($html, 'value="strich_weg"') === 1);
$check('Ansicht: QR-Code und Adresse je Getränk, Skripte fürs Zeichnen angefordert', $GLOBALS['ovb_qr_js'] === true && str_contains($html, 'data-qr="' . e(strich_url($con, $token)) . '"') && str_contains($html, e(strich_url($con, $token, 1))));
$html = $ansicht(['personen' => [], 'tabelle' => [], 'getraenke' => [], 'letzte' => [], 'plaetze' => [], 'platz' => null, 'abholbar' => false]);
$check('leere Ansicht führt zum Zugang', $GLOBALS['ovb_qr_js'] === false && str_contains($html, 'QR-Code erzeugen') && str_contains($html, 'niemand auf der Strichliste'));
$html = $ansicht(['personen' => $GLOBALS['personen'], 'tabelle' => $tabelle, 'getraenke' => $GLOBALS['getraenke'], 'letzte' => [], 'plaetze' => [], 'platz' => null, 'abholbar' => false, 'konto' => null]);
$check('Ansicht ohne Konto: Hinweis, keine Knöpfe für E-Mails', str_contains($html, 'fehlt das Vereinskonto') && !str_contains($html, 'anfordern"') && str_contains($html, ' disabled>E-Mail<') && str_contains($html, 'getraenke_striche_pdf'));

$leeren($tmp);
echo "$ok bestanden, $fail fehlgeschlagen\n";
