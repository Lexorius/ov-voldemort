<?php
declare(strict_types=1);
/*
 * Einweisung in Fahrzeuge per QR-Code: Merkmal am Fahrzeug, verschlüsselte
 * Fahrzeugliste beim Connector (der Schlüssel steht nur im QR-Code), Formular,
 * Meldung, Abholen, Datensatz, Vordruck – und der ganze Weg vom Handy bis
 * zum PDF.
 */
$tmp = sys_get_temp_dir() . '/ovb-einweisung-test';
@mkdir($tmp, 0777, true);
$leeren = static function (string $o) use (&$leeren): void {
    foreach (glob($o . '/*') ?: [] as $f) { if (is_dir($f)) { $leeren($f); @rmdir($f); } else { @unlink($f); } }
};
$leeren($tmp);
$quelle = (string)file_get_contents(dirname(__DIR__, 2) . '/connector/src/connector.php');
$quelle = str_replace("dirname(__DIR__) . '/daten'", var_export($tmp . '/daten', true), $quelle);
@mkdir(__DIR__ . '/alt', 0777, true);
file_put_contents(__DIR__ . '/alt/connector_einweisung.php', $quelle);
require __DIR__ . '/alt/connector_einweisung.php';
$_SERVER['REMOTE_ADDR'] = '10.0.0.1';
session_start();

$GLOBALS['settings'] = ['waehrung' => 'EUR', 'ov_name' => 'THW Ortsverband Musterstadt'];
$GLOBALS['inserts'] = []; $GLOBALS['execs'] = []; $GLOBALS['merker'] = []; $GLOBALS['anrufe'] = [];
$GLOBALS['fz'] = [
    ['id' => 4, 'bezeichnung' => 'GKW 1', 'hersteller' => ' MAN ', 'modell' => 'TGM 18.290'],
    ['id' => 9, 'bezeichnung' => 'Radlader <Öl>', 'hersteller' => '', 'modell' => ''],
];
function db_all(string $sql, array $p = []): array {
    if (str_contains($sql, 'FROM settings')) {
        $r = [];
        foreach ($GLOBALS['settings'] as $k => $v) { $r[] = ['skey' => $k, 'svalue' => $v, 'sgroup' => 'x', 'stype' => 'text', 'label' => '', 'hint' => '', 'sort_order' => 0]; }
        return $r;
    }
    if (str_contains($sql, 'FROM vehicles WHERE einweisung = 1')) { $GLOBALS['fzsql'] = $sql; return $GLOBALS['fz']; }
    if (str_contains($sql, 'FROM einweisungen')) { return $GLOBALS['saetze'] ?? []; }
    return [];
}
function db_row(string $sql, array $p = []): ?array { return str_contains($sql, 'FROM einweisungen WHERE id') ? ($GLOBALS['satz'][(int)$p[0]] ?? null) : null; }
function require_login(): array { return current_user(); }
function db_val(string $sql, array $p = [], mixed $d = null) {
    if (str_contains($sql, 'FROM settings WHERE skey')) { return $GLOBALS['merker'][$p[0]] ?? $d; }
    if (str_contains($sql, 'FROM einweisungen WHERE helfer')) { $GLOBALS['doppeltfrage'] = [$sql, $p]; return $GLOBALS['schon_da'] ?? $d; }
    if (str_contains($sql, 'FROM einweisungen WHERE gedruckt_am >=')) { return $GLOBALS['gedruckt_zuletzt'] ?? 0; }
    return $d;
}
function db_exec(string $sql, array $p = []): int {
    if (str_contains($sql, 'INSERT INTO settings')) { $GLOBALS['merker'][$p[0]] = $p[1]; }
    $GLOBALS['execs'][] = [$sql, $p];
    return 1;
}
function db_insert(string $t, array $d): int { $GLOBALS['inserts'][] = [$t, $d]; return 40 + count($GLOBALS['inserts']); }
function db_update(string $t, array $d, string $w, array $p): int { $GLOBALS['updates'][] = [$t, $d, $p]; return 1; }
function db_lock(string $n, int $w = 0): bool { return true; }
function db_unlock(string $n): void {}
final class StubStmtE { public function execute(array $p): bool { return true; } }
final class StubPdoE { public function prepare(string $s): StubStmtE { return new StubStmtE(); } }
function db(): StubPdoE { return new StubPdoE(); }
function can(string $was, mixed $ctx = null): bool { return $GLOBALS['rechte'][$was] ?? true; }
function current_user(): ?array { return ['id' => 1, 'role' => 'leitung', 'display_name' => 'Tina Tester']; }

$app = dirname(__DIR__);
foreach (['util', 'settings', 'lists', 'view', 'webpush', 'mail', 'connector', 'pdf', 'ki', 'ipp', 'einweisung'] as $lib) { require $app . '/src/lib/' . $lib . '.php'; }

$ok = 0; $fail = 0;
$check = function (string $n, bool $c) use (&$ok, &$fail) { if ($c) { $ok++; } else { $fail++; echo "FAIL: $n\n"; } };
$lies = static fn(string $pfad): string => (string)file_get_contents($app . '/' . $pfad);

/* ---------- Fahrzeuge und Verschlüsselung der Liste ---------- */
$fahrzeuge = einweisung_fahrzeuge();
$check('Fahrzeuge fürs Formular: nur mit Merkmal und im Dienst; Bezeichnung, Hersteller, Typ – sonst nichts', $fahrzeuge === [['id' => 4, 'name' => 'GKW 1', 'hersteller' => 'MAN', 'typ' => 'TGM 18.290'],
    ['id' => 9, 'name' => 'Radlader <Öl>', 'hersteller' => '', 'typ' => '']] && str_contains($GLOBALS['fzsql'], 'einweisung = 1 AND is_active = 1') && !str_contains($GLOBALS['fzsql'], 'kennzeichen'));
$schluessel = str_repeat("\x07", 32);
$geheim = einweisung_verschluesseln($fahrzeuge, $schluessel);
$check('Liste verschlüsselt: nichts davon lesbar, base64url', !str_contains($geheim, 'GKW') && !str_contains(b64u_decode($geheim), 'GKW') && !str_contains(b64u_decode($geheim), 'MAN') && (bool)preg_match('/^[A-Za-z0-9_-]{60,}$/', $geheim));
$check('derselbe Inhalt gibt denselben Geheimtext, ein anderer eine andere Nonce', einweisung_verschluesseln($fahrzeuge, $schluessel) === $geheim
    && substr(b64u_decode(einweisung_verschluesseln([$fahrzeuge[0]], $schluessel)), 0, 12) !== substr(b64u_decode($geheim), 0, 12));
$check('mit dem Schlüssel aus dem QR-Code wieder lesbar – so macht es der Browser', einweisung_entschluesseln($geheim, $schluessel) === $fahrzeuge);
$check('falscher Schlüssel, verändertes oder gekürztes Paket: nichts', einweisung_entschluesseln($geheim, str_repeat("\x08", 32)) === null && einweisung_entschluesseln(substr($geheim, 0, -3) . 'AAA', $schluessel) === null
    && einweisung_entschluesseln('abc', $schluessel) === null && einweisung_entschluesseln($geheim, 'kurz') === null);

/* ---------- Zugang und QR-Code ---------- */
$zugang = einweisung_zugang();
$check('Zugang wird beim ersten Gebrauch erzeugt und bleibt dann', (bool)preg_match('/^[A-Za-z0-9_-]{20,80}$/', $zugang['token']) && strlen($zugang['schluessel']) === 32 && einweisung_zugang() === $zugang
    && isset($GLOBALS['merker']['einweisung_token'], $GLOBALS['merker']['einweisung_schluessel']));
$con = ['id' => 3, 'name' => 'Briefkasten', 'url' => 'https://ov.example.de/connector', 'kurz_url' => '', 'is_active' => 1, 'fuer_einweisung' => 1, 'pem' => 'x', 'server_pub' => 'y'];
$adresse = einweisung_qr_url($con);
[$vorn, $anker] = explode('#', $adresse, 2);
$check('QR-Adresse: der Zugang vorn, der Schlüssel der Liste nur hinter dem #', $vorn === 'https://ov.example.de/connector/index.php?p=einweisung&t=' . $zugang['token']
    && $anker === 'k=' . b64u_encode($zugang['schluessel']) && !str_contains($vorn, b64u_encode($zugang['schluessel'])));
$paket = einweisung_paket();
$check('Paket für den Connector: Prüfsumme des Zugangs und Geheimtext – kein Zugang, kein Schlüssel, kein Fahrzeug im Klartext', count($paket) === 1 && array_keys($paket[0]) === ['kennung', 'daten']
    && $paket[0]['kennung'] === connector_kennung($zugang['token']) && einweisung_entschluesseln($paket[0]['daten'], $zugang['schluessel']) === $fahrzeuge
    && !str_contains((string)json_encode($paket), $zugang['token']) && !str_contains((string)json_encode($paket), 'GKW') && !str_contains((string)json_encode($paket), b64u_encode($zugang['schluessel'])));
$alt = $zugang;
einweisung_zugang_erneuern();
$neu = einweisung_zugang();
$check('Code erneuern: neuer Zugang und neuer Schlüssel', $neu['token'] !== $alt['token'] && $neu['schluessel'] !== $alt['schluessel']);
$zugang = $neu;
$merk = $GLOBALS['fz']; $GLOBALS['fz'] = [];
$check('ohne Fahrzeuge kein Paket', einweisung_paket() === []);
$GLOBALS['fz'] = $merk;
$check('Zweck „Einweisung": Connector taugt nur mit Haken, in Betrieb und gekoppelt', connector_taugt($con, 'einweisung') && !connector_taugt(['fuer_einweisung' => 0] + $con, 'einweisung')
    && !connector_taugt(['is_active' => 0] + $con, 'einweisung') && isset(CONNECTOR_ZWECKE['einweisung']) && in_array('einweisung_abholen', CONNECTOR_ABHOLEN, true));

/* ---------- Connector ---------- */
$paket = einweisung_paket();
$token = $zugang['token'];
$kennung = con_kennung($token);
$check('Connector nimmt das Paket an und gibt es zum Zugang heraus', con_einweisung_setzen($paket) === 1 && con_einweisung($token) === ['kennung' => $kennung, 'daten' => $paket[0]['daten']] && $kennung === connector_kennung($token));
$check('unbrauchbare Einträge fallen weg', con_einweisung_setzen([['kennung' => 'zu kurz', 'daten' => $paket[0]['daten']], ['kennung' => str_repeat('a', 64), 'daten' => 'nicht/base64url'],
    ['kennung' => str_repeat('b', 64), 'daten' => str_repeat('A', CON_MAX_EINWEISUNGSLISTE + 1)], ['kennung' => str_repeat('c', 64), 'daten' => 'kurz'], 'kein array']) === 0);
con_einweisung_setzen($paket);
$platte = (string)file_get_contents($tmp . '/daten/einweisung.json');
$check('auf der Platte des Connectors: weder Zugang noch Schlüssel noch ein Fahrzeug', !str_contains($platte, $token) && !str_contains($platte, 'GKW') && !str_contains($platte, 'MAN')
    && !str_contains($platte, b64u_encode($zugang['schluessel'])));
$check('unbekannter oder unförmiger Zugang: nichts', con_einweisung('ZZZZZZZZZZZZZZZZZZZZZZZZ') === null && con_einweisung('../x') === null && con_einweisung($alt['token']) === null);
try { con_einweisungsmeldung_ablegen($alt['token'], 'geheim'); $check('Meldung über den alten Code abgewiesen', false); }
catch (ConException $e) { $check('Meldung über den alten Code abgewiesen', true); }
try { con_einweisungsmeldung_ablegen($token, ''); $check('leere Meldung abgewiesen', false); }
catch (ConException $e) { $check('leere Meldung abgewiesen', true); }
try { con_einweisungsmeldung_ablegen($token, str_repeat('x', CON_MAX_RUECKMELDUNG + 1)); $check('zu große Meldung abgewiesen', false); }
catch (ConException $e) { $check('zu große Meldung abgewiesen', true); }
$gebremst = false;
for ($i = 0; $i < CON_LIMIT_EINWEISUNG + 2; $i++) {
    try { con_einweisungsmeldung_ablegen($token, 'geheimtext-' . $i); }
    catch (ConException $e) { $gebremst = true; break; }
}
$check('je Zugang begrenzt', $gebremst && $i === CON_LIMIT_EINWEISUNG);
$ordner = $tmp . '/daten/einweisungsmeldungen/' . $kennung;
$geholt = con_einweisungsmeldungen_abholen(10);
$check('abholen: höchstens max, mit Zugang als Prüfsumme; abgeholt ist gelöscht', count($geholt) === 10 && $geholt[0]['zugang'] === $kennung && str_starts_with($geholt[0]['daten'], 'geheimtext-')
    && count(glob($ordner . '/*.json')) === CON_LIMIT_EINWEISUNG - 10);
con_einweisungsmeldungen_abholen(500);
@unlink($tmp . '/daten/limit.json');
$s = con_status();
$check('Zustand und Ablage kennen die Einweisung', $s['einweisung'] === 1 && $s['einweisungsmeldungen'] === 0 && con_daten_erwartet('einweisung.json', false) && con_daten_erwartet('einweisungsmeldungen', true)
    && version_compare(CON_VERSION, '1.10.1', '>='));

/* ---------- Seite des Connectors ---------- */
$eintrag = null;
ob_start(); require dirname(__DIR__, 2) . '/connector/src/seite_einweisung.php'; $html = ob_get_clean();
$check('Seite ohne gültigen Zugang: Hinweis, kein Formular', str_contains($html, 'gilt nicht (mehr)') && !str_contains($html, 'data-liste'));
con_schreiben('kopplung.json', ['ov_pubkey' => 'PUB']);
$eintrag = con_einweisung($token);
ob_start(); require dirname(__DIR__, 2) . '/connector/src/seite_einweisung.php'; $html = ob_get_clean();
$check('Seite mit Zugang: Liste nur als Geheimtext, beide Namen, Skript – kein Fahrzeug und kein Schlüssel im Quelltext', str_contains($html, 'data-liste="' . $paket[0]['daten'] . '"')
    && str_contains($html, 'id="helfer"') && str_contains($html, 'id="einweiser"') && str_contains($html, 'id="fahrzeuge"') && str_contains($html, 'einweisung.js') && str_contains($html, 'data-schluessel="PUB"')
    && !str_contains($html, 'GKW') && !str_contains($html, 'Radlader') && !str_contains($html, b64u_encode($zugang['schluessel'])) && str_contains($html, 'name="referrer" content="no-referrer"'));
$js = (string)file_get_contents(dirname(__DIR__, 2) . '/connector/public/assets/einweisung.js');
$check('Skript: Schlüssel aus dem Anker, Liste mit AES-GCM (12 Byte Nonce vorn), Namen nur als Text gesetzt, Meldung an den richtigen Pfad', str_contains($js, "anker.get('k')") && str_contains($js, 'paket.slice(0, 12)')
    && str_contains($js, "'AES-GCM', false, ['decrypt']") && str_contains($js, 'name.textContent = ') && !str_contains($js, 'innerHTML') && str_contains($js, "index.php?p=einweisungsmeldung")
    && str_contains($js, 'helfer: name, einweiser: durch, fahrzeuge: ids'));
$check('Formular: neu beginnen und nach dem Melden weitermachen; der Ausbilder bleibt stehen und wird nur im Browser gemerkt', str_contains($html, 'id="leeren"') && (bool)preg_match('/id="weiter" hidden>Weitere Einweisung melden/', $html)
    && str_contains($html, 'wird auf diesem Gerät gemerkt') && str_contains($js, "localStorage.getItem(MERKER)") && str_contains($js, "localStorage.setItem(MERKER, durch)")
    && (bool)preg_match('/function neuStart\(\) \{\s+var durch = einweiser\.value;\s+formular\.reset\(\);\s+einweiser\.value = durch;/', $js)
    && str_contains($js, "leeren.addEventListener('click', neuStart)") && str_contains($js, "weiter.addEventListener('click', neuStart)") && !str_contains($js, 'einweiser: gemerkt'));
$index = (string)file_get_contents(dirname(__DIR__, 2) . '/connector/public/index.php');
$check('Connector: Liste setzen und abholen nur signiert, Formular bremst Durchprobieren, Meldung je Anschluss begrenzt', str_contains($index, "'einweisungsliste');") && str_contains($index, "'einweisung_abholen');")
    && (bool)preg_match("/case 'einweisung':\\s+\\\$eintrag = con_einweisung\\(\\\$token\\);\\s+if \\(\\\$eintrag === null && !con_fehlgriff\\(\\)\\)/", $index)
    && (bool)preg_match("/case 'einweisungsmeldung':.*?con_limit_frei\\('ip:' \\. con_anschluss\\(\\), 300\\).*?con_einweisungsmeldung_ablegen/s", $index));

/* ---------- Meldung prüfen ---------- */
$jetzt = 1797000000;
$gut = ['helfer' => "  Anna\tMuster  ", 'einweiser' => "Bernd\x01 Beispiel", 'fahrzeuge' => [9, '4', 4, 77, ['x'], 'abc'], 'zeit' => $jetzt - 60];
$satz = einweisung_meldung_pruefen($gut, $fahrzeuge, $jetzt - 30, $jetzt);
$check('Meldung: Namen gesäubert, Fahrzeuge aus der eigenen Liste (nicht aus der Meldung), unbekannte und doppelte weg, sortiert', $satz === ['helfer' => 'Anna Muster', 'einweiser' => 'Bernd Beispiel',
    'fahrzeuge' => [$fahrzeuge[0], $fahrzeuge[1]], 'gemeldet_am' => date('Y-m-d H:i:s', $jetzt - 30)]);
$check('ohne Helfer, ohne Einweisenden oder mit zu kurzem Namen: nichts', einweisung_meldung_pruefen(['helfer' => ''] + $gut, $fahrzeuge, $jetzt, $jetzt) === null
    && einweisung_meldung_pruefen(['einweiser' => ' B '] + $gut, $fahrzeuge, $jetzt, $jetzt) === null && einweisung_meldung_pruefen(['helfer' => ['Anna']] + $gut, $fahrzeuge, $jetzt, $jetzt) === null);
$check('kein gültiges Fahrzeug oder Uhr des Handys um mehr als einen Tag daneben: nichts', einweisung_meldung_pruefen(['fahrzeuge' => [77, 78]] + $gut, $fahrzeuge, $jetzt, $jetzt) === null
    && einweisung_meldung_pruefen(['fahrzeuge' => 'GKW'] + $gut, $fahrzeuge, $jetzt, $jetzt) === null && einweisung_meldung_pruefen(['zeit' => $jetzt - 90000] + $gut, $fahrzeuge, $jetzt, $jetzt) === null);
$check('überlange Namen werden gekürzt', mb_strlen(einweisung_meldung_pruefen(['helfer' => str_repeat('ä', 300)] + $gut, $fahrzeuge, $jetzt, $jetzt)['helfer']) === 120);

$GLOBALS['inserts'] = [];
$id = einweisung_ablegen($satz);
$zeile = $GLOBALS['inserts'][0] ?? [null, []];
$check('Datensatz: Namen, Zeitpunkt, Fahrzeuge als Stand von jetzt', $id === 41 && $zeile[0] === 'einweisungen' && $zeile[1]['helfer'] === 'Anna Muster' && $zeile[1]['einweiser'] === 'Bernd Beispiel'
    && json_decode($zeile[1]['fahrzeuge'], true) === [$fahrzeuge[0], $fahrzeuge[1]] && $zeile[1]['gemeldet_am'] === $satz['gemeldet_am']);
$neuAngelegt = null;
einweisung_ablegen(['helfer' => 'Erster'] + $satz, $neuAngelegt);
$GLOBALS['schon_da'] = 41;
$nochmal = null;
einweisung_ablegen($satz, $nochmal);
$check('Ablegen sagt, ob ein Datensatz entstanden ist – nur dann wird gedruckt', $neuAngelegt === true && $nochmal === false);
array_pop($GLOBALS['inserts']);
$check('dieselbe Meldung kurz danach (doppelt getippt): kein zweiter Datensatz', einweisung_ablegen($satz) === 41 && count($GLOBALS['inserts']) === 1
    && str_contains($GLOBALS['doppeltfrage'][0], 'TIMESTAMPDIFF') && end($GLOBALS['doppeltfrage'][1]) === EINWEISUNG_DOPPELT_SEK);
unset($GLOBALS['schon_da']);

/* ---------- Der ganze Weg: Handy → Connector → Multitool → Vordruck ---------- */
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
// Das Handy liest die Liste mit dem Schlüssel aus dem QR-Code …
parse_str(explode('#', einweisung_qr_url($con))[1], $ausAnker);
$gelesen = einweisung_entschluesseln(con_einweisung($token)['daten'], b64u_decode($ausAnker['k']));
$check('Handy: aus Geheimtext des Connectors und Schlüssel des QR-Codes wird die Fahrzeugliste', $gelesen === $fahrzeuge);
// … und meldet verschlüsselt zurück
con_einweisungsmeldung_ablegen($token, $handy(['helfer' => 'Clara Probe', 'einweiser' => 'Dieter Zeiger', 'fahrzeuge' => [$gelesen[1]['id']], 'zeit' => time()]));
$platte = implode('', array_map('file_get_contents', glob($ordner . '/*.json')));
$check('Meldung beim Connector nicht lesbar', !str_contains($platte, 'Clara') && !str_contains($platte, 'Dieter'));
$geholt = con_einweisungsmeldungen_abholen();
$daten = connector_entschluesseln($geholt[0]['daten'], $ovPem, ['helfer', 'fahrzeuge']);
$satz2 = einweisung_meldung_pruefen($daten, $fahrzeuge, $geholt[0]['ts']);
$check('im Multitool: entschlüsselt, geprüft, mit den Angaben aus der eigenen Liste', $satz2 !== null && $satz2['helfer'] === 'Clara Probe' && $satz2['einweiser'] === 'Dieter Zeiger' && $satz2['fahrzeuge'] === [$fahrzeuge[1]]);
try { connector_entschluesseln($geholt[0]['daten'], p256_keypair()[0], ['helfer', 'fahrzeuge']); $check('mit fremdem Schlüssel nicht lesbar', false); }
catch (Throwable $e) { $check('mit fremdem Schlüssel nicht lesbar', true); }

/* ---------- Vordruck ---------- */
$e = ['id' => 41, 'helfer' => 'Clara Probe', 'einweiser' => 'Dieter Zeiger', 'gemeldet_am' => '2026-12-13 18:30:00', 'fahrzeuge' => json_encode([$fahrzeuge[0], $fahrzeuge[1]])];
$pdf = einweisung_pdf($e, 1797000000);
$check('Vordruck ist ein PDF mit einer Seite', str_starts_with($pdf, '%PDF-') && str_contains($pdf, '%%EOF') && strlen($pdf) > 1500 && substr_count($pdf, '/Type /Page ') + substr_count($pdf, '/Type /Page\n') + substr_count($pdf, '/Type /Page/') <= 1);
$klar = $pdf;
if (preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $pdf, $m)) {
    foreach ($m[1] as $strom) { $roh = @gzuncompress($strom); $klar .= $roh !== false ? $roh : ''; }
}
$check('Vordruck nennt Helfer, Einweisenden, Fahrzeuge, Ortsverband und hat die Felder für Datum und Unterschriften', str_contains($klar, 'Clara Probe') && str_contains($klar, 'Dieter Zeiger') && str_contains($klar, 'GKW 1')
    && str_contains($klar, 'MAN TGM 18.290') && str_contains($klar, 'Musterstadt') && str_contains($klar, 'Ort, Datum') && str_contains($klar, 'Unterschrift Helferin') && str_contains($klar, 'Unterschrift Einweisende')
    && str_contains($klar, '13.12.2026 18:30'));
$check('Fahrzeugtext: mit Hersteller und Typ, sonst nur die Bezeichnung; kaputte Liste gibt nichts', einweisung_fahrzeug_text($fahrzeuge[0]) === 'GKW 1 – MAN TGM 18.290' && einweisung_fahrzeug_text($fahrzeuge[1]) === 'Radlader <Öl>'
    && einweisung_fahrzeuge_von(['fahrzeuge' => 'kein json']) === [] && einweisung_fahrzeuge_von(['fahrzeuge' => '["x", {"name": "A"}]']) === [['name' => 'A']]);

$check('Dateiname des Vordrucks: Umlaute ausgeschrieben, sonst nur Buchstaben, Ziffern und Bindestriche', einweisung_pdf_dateiname(['helfer' => 'Jörg Müßig-Çelik ', 'gemeldet_am' => '2026-12-13 18:30:00']) === 'Einweisung-Joerg-Muessig-elik-2026-12-13.pdf'
    && einweisung_pdf_dateiname(['helfer' => '"; rm -rf /', 'gemeldet_am' => '2026-12-13 18:30:00']) === 'Einweisung-rm-rf-2026-12-13.pdf'
    && einweisung_pdf_dateiname(['helfer' => '…', 'gemeldet_am' => '2026-12-13']) === 'Einweisung-Helfer-2026-12-13.pdf');

/* ---------- Die Seite des Vordrucks wirklich ausführen ---------- */
$GLOBALS['satz'] = [41 => ['helfer' => 'Jörg Müßig'] + $e];
$_GET = ['p' => 'einweisung_pdf', 'id' => '41'];
$gemerkt = $e;   // die Seite läuft im selben Geltungsbereich und setzt $e selbst
ob_start();
require $app . '/src/pages/einweisung_pdf.php';
$ausgabe = (string)ob_get_clean();
$e = $gemerkt;
$check('Seite des Vordrucks läuft durch und liefert das PDF', str_starts_with($ausgabe, '%PDF-') && str_contains($ausgabe, '%%EOF') && strlen($ausgabe) > 1500);
// iconv gibt es im Add-on nicht (nur mbstring) – ein ungeschützter Aufruf läuft auf dem Entwicklungsrechner und bricht im Add-on ab
$ungeschuetzt = [];
foreach (array_merge(glob($app . '/src/lib/*.php') ?: [], glob($app . '/src/pages/*.php') ?: [], glob($app . '/src/pages/admin/*.php') ?: [], glob($app . '/views/*.php') ?: [], glob($app . '/views/*/*.php') ?: [], glob($app . '/public/*.php') ?: []) as $datei) {
    foreach (file($datei) ?: [] as $nr => $zeile) {
        if (preg_match('/(?<![a-z_>$])iconv(_[a-z_]+)?\(/', $zeile) && !str_contains($zeile, "function_exists('iconv')") && !preg_match('#^\s*(//|\*|/\*)#', $zeile)) {
            $vorher = implode('', array_slice(file($datei) ?: [], max(0, $nr - 3), 3));
            if (!str_contains($vorher, "function_exists('iconv')")) { $ungeschuetzt[] = basename($datei) . ':' . ($nr + 1); }
        }
    }
}
$check('kein Aufruf von iconv ohne Prüfung, ob es die Erweiterung gibt' . ($ungeschuetzt ? ': ' . implode(', ', $ungeschuetzt) : ''), $ungeschuetzt === []);

/* ---------- IPP: Adresse, Anfrage, Antwort ---------- */
$check('Druckeradresse: wohin die Anfrage geht und wie der Drucker im Auftrag heißt', ipp_adresse(' http://192.168.146.3:631/printers/RICOH_IM_C3000 ') === ['ziel' => 'http://192.168.146.3:631/printers/RICOH_IM_C3000',
    'drucker' => 'ipp://192.168.146.3:631/printers/RICOH_IM_C3000'] && ipp_adresse('ipp://drucker.local/ipp/print') === ['ziel' => 'http://drucker.local:631/ipp/print', 'drucker' => 'ipp://drucker.local:631/ipp/print']
    && ipp_adresse('ipps://10.0.0.9:8443/ipp/print')['ziel'] === 'https://10.0.0.9:8443/ipp/print' && ipp_adresse('https://cups/printers/A_b-1')['drucker'] === 'ipps://cups:631/printers/A_b-1');
$abgelehnt = true;
foreach (['', 'ftp://192.168.1.5/printers/x', 'http://192.168.1.5:631', 'http://192.168.1.5:631/', 'http://drucker.example.com/printers/x', 'http://8.8.8.8:631/printers/x',
          'http://admin:geheim@192.168.1.5/printers/x', 'http://192.168.1.5/printers/x?a=1', 'http://192.168.1.5/printers/x y', 'nur text', "http://192.168.1.5/printers/x\nHost: boese"] as $schlecht) {
    $abgelehnt = $abgelehnt && isset(ipp_adresse($schlecht)['fehler']);
}
$check('Druckeradresse: nur im eigenen Netz, mit Pfad, ohne Zugangsdaten und Parameter, nur http/https/ipp/ipps', $abgelehnt);
$paketIpp = ipp_paket(IPP_DRUCKEN, 7, [[0x45, 'printer-uri', 'ipp://x/p'], [0x44, 'requested-attributes', ['a', 'bc']]], '%PDF-dokument');
$check('Anfrage: Fassung, Vorgang und Nummer vorn, Zeichensatz und Sprache zuerst, weitere Werte ohne Namen, das Dokument hinter dem Ende', str_starts_with($paketIpp, "\x01\x01\x00\x02\x00\x00\x00\x07\x01\x47\x00\x12attributes-charset\x00\x05utf-8\x48")
    && str_contains($paketIpp, "\x44\x00\x14requested-attributes\x00\x01a\x44\x00\x00\x00\x02bc\x03%PDF-dokument") && strpos($paketIpp, 'attributes-natural-language') < strpos($paketIpp, 'printer-uri'));
$ippAntwort = static function (int $status, array $attr = []): string {
    $p = "\x01\x01" . pack('n', $status) . pack('N', 1) . "\x01";
    foreach ($attr as [$art, $name, $werte]) {
        foreach (array_values((array)$werte) as $i => $wert) {
            $roh = is_int($wert) ? pack('N', $wert) : (is_bool($wert) ? ($wert ? "\x01" : "\x00") : (string)$wert);
            $n = $i === 0 ? $name : '';
            $p .= chr($art) . pack('n', strlen($n)) . $n . pack('n', strlen($roh)) . $roh;
        }
    }
    return $p . "\x03";
};
$gelesenIpp = ipp_antwort_lesen($ippAntwort(0x0000, [[0x47, 'attributes-charset', 'utf-8'], [0x21, 'job-id', 4711], [0x49, 'document-format-supported', ['application/pdf', 'image/urf']], [0x22, 'printer-is-accepting-jobs', false]]));
$check('Antwort: Status, Zahl, mehrere Werte, Wahrheitswert', $gelesenIpp['status'] === 0 && $gelesenIpp['attribute']['job-id'] === [4711]
    && $gelesenIpp['attribute']['document-format-supported'] === ['application/pdf', 'image/urf'] && $gelesenIpp['attribute']['printer-is-accepting-jobs'] === [false]);
try { ipp_antwort_lesen('<html>'); $check('keine IPP-Antwort: Fehler statt Rätselraten', false); }
catch (IppException $ex) { $check('keine IPP-Antwort: Fehler statt Rätselraten', true); }
$check('abgeschnittene Antwort: kein Absturz', ipp_antwort_lesen(substr($ippAntwort(0, [[0x21, 'job-id', 5]]), 0, 14))['status'] === 0);

$GLOBALS['ipp_anfragen'] = [];
$GLOBALS['ipp_antwort'] = $ippAntwort(0x0000, [[0x21, 'job-id', 88]]);
$GLOBALS['ipp_http_attrappe'] = static function (string $ziel, string $paket): string { $GLOBALS['ipp_anfragen'][] = [$ziel, $paket]; return $GLOBALS['ipp_antwort']; };
$drucker = 'http://192.168.146.3:631/printers/RICOH_IM_C3000';
$res = ipp_drucken($drucker, '%PDF-1.4 inhalt', "Einweisung Clara\x01 Probe");
[$zielIpp, $gesendet] = $GLOBALS['ipp_anfragen'][0];
$check('Drucken: Auftrag an die Adresse, als PDF, mit Namen des Auftrags, das PDF hängt an; die Auftragsnummer kommt zurück', $res === ['ok' => true, 'auftrag' => 88, 'fehler' => ''] && $zielIpp === $drucker
    && substr($gesendet, 2, 2) === "\x00\x02" && str_contains($gesendet, 'ipp://192.168.146.3:631/printers/RICOH_IM_C3000') && str_contains($gesendet, "document-format\x00\x0fapplication/pdf")
    && str_contains($gesendet, 'Einweisung Clara  Probe') && str_ends_with($gesendet, "\x03%PDF-1.4 inhalt"));
$res = ipp_drucken($drucker, '%PDF-1.4 inhalt', 'Probe', true);
$check('Auftrag nur prüfen: anderer Vorgang, kein Dokument, kein Papier', $res['ok'] === true && substr($GLOBALS['ipp_anfragen'][1][1], 2, 2) === "\x00\x04" && str_ends_with($GLOBALS['ipp_anfragen'][1][1], "\x03"));
$GLOBALS['ipp_antwort'] = $ippAntwort(0x040a, [[0x41, 'status-message', 'Unsupported document-format "application/pdf".']]);
$res = ipp_drucken($drucker, '%PDF', 'Probe');
$check('Drucker lehnt ab: seine Meldung als Fehler', $res['ok'] === false && str_contains($res['fehler'], 'Unsupported document-format'));
$check('ungültige Adresse: Fehler, keine Anfrage', ipp_drucken('http://8.8.8.8/printers/x', '%PDF', 'Probe')['ok'] === false && count($GLOBALS['ipp_anfragen']) === 3);
$GLOBALS['ipp_antwort'] = $ippAntwort(0x0000, [[0x41, 'printer-make-and-model', 'Ricoh IM C3000 PS'], [0x23, 'printer-state', 3], [0x22, 'printer-is-accepting-jobs', true], [0x49, 'document-format-supported', ['application/octet-stream', 'application/pdf']]]);
$check('Drucker befragen: Name, Zustand, Annahme, PDF', ipp_drucker_info($drucker) === ['ok' => true, 'fehler' => '', 'name' => 'Ricoh IM C3000 PS', 'annahme' => true, 'pdf' => true, 'zustand' => 'bereit']);
$GLOBALS['ipp_antwort'] = $ippAntwort(0x0000, [[0x42, 'printer-name', 'Tinte'], [0x23, 'printer-state', 5], [0x22, 'printer-is-accepting-jobs', false], [0x49, 'document-format-supported', ['image/urf', 'image/pwg-raster']]]);
$info = ipp_drucker_info($drucker);
$check('Drucker ohne PDF, angehalten, nimmt nichts an: wird so gemeldet', $info['pdf'] === false && $info['annahme'] === false && $info['zustand'] === 'angehalten' && $info['name'] === 'Tinte');

/* ---------- Drucker einstellen, drucken, von selbst drucken ---------- */
$check('ohne eingetragenen Drucker: kein Druck von selbst, Drucken sagt warum', einweisung_drucker_url() === '' && einweisung_auto_druck() === false && einweisung_drucken($e)['fehler'] === 'Es ist kein Drucker eingetragen.');
$check('Drucker außerhalb des eigenen Netzes: abgelehnt, nichts gespeichert', str_contains((string)einweisung_drucker_speichern('http://drucker.example.com/printers/x', true), 'eigenen Netz') && einweisung_drucker_url() === '');
$check('Drucker gespeichert, von selbst drucken an', einweisung_drucker_speichern(' ' . $drucker . ' ', true) === null && einweisung_drucker_url() === $drucker && einweisung_auto_druck() === true);
$GLOBALS['ipp_anfragen'] = []; $GLOBALS['updates'] = [];
$GLOBALS['ipp_antwort'] = $ippAntwort(0x0000, [[0x21, 'job-id', 90]]);
$res = einweisung_drucken($e);
$aend = $GLOBALS['updates'][0] ?? [null, [], []];
$check('Vordruck gedruckt: das PDF ging an den Drucker, Zeitpunkt am Datensatz, alter Fehler gelöscht', $res['ok'] === true && str_contains($GLOBALS['ipp_anfragen'][0][1], '%PDF-') && str_contains($GLOBALS['ipp_anfragen'][0][1], 'Einweisung Clara Probe')
    && $aend[0] === 'einweisungen' && (bool)preg_match('/^\d{4}-\d\d-\d\d \d\d:\d\d:\d\d$/', (string)$aend[1]['gedruckt_am']) && $aend[1]['druck_fehler'] === '' && $aend[2] === [41]);
$GLOBALS['updates'] = [];
$GLOBALS['ipp_antwort'] = $ippAntwort(0x0506, [[0x41, 'status-message', 'Printer is not accepting jobs.']]);
$res = einweisung_drucken($e);
$check('Drucker nimmt nichts an: Grund am Datensatz, kein Druckzeitpunkt', $res['ok'] === false && $GLOBALS['updates'] === [['einweisungen', ['druck_fehler' => 'Der Drucker meldet: Printer is not accepting jobs.'], [41]]]);
$GLOBALS['ipp_antwort'] = $ippAntwort(0x0000, [[0x21, 'job-id', 91]]);
$GLOBALS['satz'] = [41 => $e];
$GLOBALS['ipp_anfragen'] = []; $GLOBALS['updates'] = [];
$check('von selbst drucken: unter der Obergrenze wird gedruckt', einweisung_auto_drucken(41) === true && count($GLOBALS['ipp_anfragen']) === 1 && einweisung_auto_drucken(999) === false);
$GLOBALS['gedruckt_zuletzt'] = EINWEISUNG_DRUCK_JE_STUNDE;
$GLOBALS['ipp_anfragen'] = []; $GLOBALS['updates'] = [];
$check('von selbst drucken: an der Obergrenze nicht mehr – kein Auftrag, Hinweis am Datensatz, von Hand geht es weiter', einweisung_auto_drucken(41) === false && $GLOBALS['ipp_anfragen'] === []
    && str_contains((string)($GLOBALS['updates'][0][1]['druck_fehler'] ?? ''), 'Nicht von selbst gedruckt') && einweisung_drucken($e)['ok'] === true);
unset($GLOBALS['gedruckt_zuletzt']);
$testseite = einweisung_testseite_pdf(1797000000);
$check('Testseite ist ein PDF', str_starts_with($testseite, '%PDF-') && str_contains($testseite, '%%EOF'));
$check('leere Adresse schaltet das Drucken ab, auch den Schalter', einweisung_drucker_speichern('', true) === null && einweisung_drucker_url() === '' && einweisung_auto_druck() === false);
$libE = $lies('src/lib/einweisung.php');
$check('Abholen druckt nur neue Meldungen und nur mit Schalter', str_contains($libE, 'if ($neu && einweisung_auto_druck() && einweisung_auto_drucken($id))'));

/* ---------- Ansichten ---------- */
$seite = render_partial('einweisungen', ['connector' => $con, 'fahrzeuge' => $fahrzeuge, 'qrAdresse' => $adresse, 'einweisungen' => [$e]]);
$qrSkripte = $GLOBALS['ovb_qr_js'] ?? null;
$check('Seite: QR-Code mit Erneuern, Fahrzeuge im Formular (maskiert), Abholen', str_contains($seite, 'class="qr-block" data-qr="' . e($adresse) . '"') && str_contains($seite, 'name="action" value="code_neu"')
    && str_contains($seite, 'Radlader &lt;Öl&gt;') && !str_contains($seite, '<Öl>') && str_contains($seite, 'GKW 1</a> – MAN TGM 18.290') && str_contains($seite, 'name="action" value="abholen"'));
$check('Seite: gemeldete Einweisung mit Vordruck als PDF und Löschen', str_contains($seite, 'Clara Probe') && str_contains($seite, 'Dieter Zeiger') && str_contains($seite, 'p=einweisung_pdf&amp;id=41')
    && str_contains($seite, 'name="action" value="loeschen"') && str_contains($seite, 'name="id" value="41"') && str_contains($seite, '13.12.2026 18:30'));
$ohneCon = render_partial('einweisungen', ['connector' => null, 'fahrzeuge' => $fahrzeuge, 'qrAdresse' => '', 'einweisungen' => []]);
$ohneFz = render_partial('einweisungen', ['connector' => $con, 'fahrzeuge' => [], 'qrAdresse' => '', 'einweisungen' => []]);
$ohneQr = $GLOBALS['ovb_qr_js'] ?? null;   // Stand nach der Seite ohne Code, bevor die nächste ihn wieder anfordert
$mitDrucker = render_partial('einweisungen', ['connector' => $con, 'fahrzeuge' => $fahrzeuge, 'qrAdresse' => $adresse, 'druckerUrl' => $drucker, 'autoDruck' => true,
    'einweisungen' => [$e, ['id' => 42, 'gedruckt_am' => '2026-12-13 18:35:00'] + $e, ['id' => 43, 'druck_fehler' => 'Der Drucker meldet: <aus>'] + $e]]);
$check('Seite: „Liste neu senden" neben dem QR-Code', str_contains($seite, 'name="action" value="liste_senden"') && str_contains($seite, 'Liste neu senden'));
$check('Seite: Drucker eintragen, von selbst drucken, prüfen und Testseite – die beiden letzten erst mit eingetragenem Drucker', str_contains($mitDrucker, 'name="drucker_url"') && str_contains($mitDrucker, 'value="' . $drucker . '"')
    && (bool)preg_match('/name="auto_druck" value="1" checked/', $mitDrucker) && str_contains($mitDrucker, 'value="drucker_pruefen"') && str_contains($mitDrucker, 'value="testseite"')
    && str_contains($seite, 'name="drucker_url"') && !str_contains($seite, 'value="drucker_pruefen"') && !str_contains($seite, 'value="testseite"'));
$check('Seite: je Meldung drucken, schon Gedrucktes mit Zeitpunkt und Rückfrage, Fehler maskiert; ohne Drucker kein Druckknopf', substr_count($mitDrucker, 'name="action" value="drucken"') === 3 && str_contains($mitDrucker, '13.12.2026 18:35')
    && str_contains($mitDrucker, 'Nochmal drucken') && str_contains($mitDrucker, 'Der Drucker meldet: &lt;aus&gt;') && !str_contains($seite, 'value="drucken"'));
$layout = $lies('views/layout.php');
$check('Seite mit QR-Code fordert die Skripte an, die ihn zeichnen – ohne Code nicht; das Layout lädt sie nur auf Wunsch', $qrSkripte === true && $ohneQr === false
    && str_contains($layout, "!empty(\$GLOBALS['ovb_qr_js'])") && str_contains($layout, 'js/qr-zeichnen.js') && str_contains($seite, 'id="qr-bild"') && str_contains($seite, 'id="qr-drucken"'));
$check('Seite ohne Connector oder ohne Fahrzeuge: sagt, was fehlt, zeigt keinen Code', str_contains($ohneCon, 'braucht es einen <strong>Connector</strong>') && !str_contains($ohneCon, 'qr-block') && !str_contains($ohneCon, 'value="abholen"')
    && str_contains($ohneFz, 'Benötigt Einweisung') && !str_contains($ohneFz, 'qr-block') && str_contains($ohneFz, 'Noch keine Einweisung gemeldet'));

/* ---------- Verdrahtung ---------- */
$check('Fahrzeug: Haken im Formular, gespeichert, im Journal, in der Akte', str_contains($lies('views/vehicle_edit.php'), 'name="einweisung" value="1"') && str_contains($lies('src/lib/vehicles.php'), "'einweisung'        => post_bool('einweisung')")
    && str_contains($lies('src/lib/vehicles.php'), "'einweisung'        => 'Benötigt Einweisung'") && str_contains($lies('views/vehicle.php'), 'benötigt Einweisung'));
$check('Seiten nur für die Leitung der Fahrzeuge; PDF nicht im Cache und ohne aktive Inhalte', str_contains($lies('src/pages/einweisungen.php'), "can('manage_vehicles')") && str_contains($lies('src/pages/einweisung_pdf.php'), "can('manage_vehicles')")
    && str_contains($lies('src/pages/einweisung_pdf.php'), 'Cache-Control: no-store') && str_contains($lies('src/pages/einweisung_pdf.php'), "default-src \\'none\\'"));
$check('Routen, Bibliothek, Menü, Knopf bei den Fahrzeugen, Abgleich im Minutentakt', str_contains($lies('public/index.php'), "'einweisungen'       => 'einweisungen'") && str_contains($lies('public/index.php'), "'einweisung_pdf'     => 'einweisung_pdf'")
    && str_contains($lies('src/bootstrap.php'), "/lib/einweisung.php'") && str_contains($lies('src/lib/nav.php'), "'einweisungen'") && str_contains($lies('views/vehicles.php'), "url('einweisungen')")
    && str_contains($lies('public/cron.php'), 'einweisung_due()') && str_contains($lies('public/cron.php'), 'einweisung_sync()'));
$check('Connector-Verwaltung: Haken für den Zweck, gespeichert, in der Übersicht', str_contains($lies('views/admin/connector.php'), 'name="fuer_einweisung"') && str_contains($lies('src/lib/connector.php'), "'fuer_einweisung'      => post_bool('fuer_einweisung')")
    && str_contains($lies('views/admin/connectors.php'), "'fuer_einweisung'"));
$schema = $lies('sql/schema.sql');
$wanderung = $lies('src/cli/migrate.php');
$check('Schema und Wanderung 119: Merkmal am Fahrzeug, Zweck am Connector, Tabelle der Einweisungen', str_contains($schema, 'einweisung        TINYINT(1)   NOT NULL DEFAULT 0') && str_contains($schema, 'fuer_einweisung      TINYINT(1)')
    && str_contains($schema, 'CREATE TABLE IF NOT EXISTS einweisungen (') && str_contains($wanderung, 'ALTER TABLE vehicles ADD COLUMN einweisung') && str_contains($wanderung, 'ADD COLUMN fuer_einweisung')
    && str_contains($wanderung, 'CREATE TABLE einweisungen (') && str_contains($wanderung, "\$merken('119_einweisung')"));
$seiteE = $lies('src/pages/einweisungen.php');
$check('Seite: Liste neu senden erzwingt das Senden und fasst den Zugang nicht an; Drucker, Prüfen, Testseite, Drucken je Meldung', str_contains($seiteE, "\$aktion === 'liste_senden'") && str_contains($seiteE, 'einweisung_push($c, true)')
    && !preg_match("/'liste_senden'\\) \\{[^}]*einweisung_zugang_erneuern/s", $seiteE) && str_contains($seiteE, "'drucker_pruefen'") && str_contains($seiteE, "'testseite'") && str_contains($seiteE, "\$aktion === 'drucken'"));
$check('Schema und Wanderung 120: Druckzeitpunkt und Grund am Datensatz', str_contains($schema, 'gedruckt_am DATETIME     NULL') && str_contains($schema, 'druck_fehler VARCHAR(255)') && str_contains($wanderung, 'ADD COLUMN gedruckt_am DATETIME NULL AFTER gemeldet_am')
    && str_contains($wanderung, "\$merken('120_einweisung_druck')") && str_contains($lies('src/bootstrap.php'), "/lib/ipp.php'"));
$check('IPP: kein veraltetes curl_close, keine Weiterleitungen, nur http und https', !str_contains($lies('src/lib/ipp.php'), 'curl_close(') && str_contains($lies('src/lib/ipp.php'), 'CURLOPT_FOLLOWLOCATION => false')
    && str_contains($lies('src/lib/ipp.php'), 'CURLPROTO_HTTP | CURLPROTO_HTTPS'));
$check('Abgleich: Meldungen eines zurückgezogenen Zugangs zählen nicht; die Liste geht nur bei Änderung hinaus', str_contains($lies('src/lib/einweisung.php'), "hash_equals(\$kennung, (string)(\$m['zugang'] ?? ''))")
    && str_contains($lies('src/lib/einweisung.php'), "state_get(\$merker, '') === \$stand"));

$leeren($tmp);
echo "$ok bestanden, $fail fehlgeschlagen\n";
