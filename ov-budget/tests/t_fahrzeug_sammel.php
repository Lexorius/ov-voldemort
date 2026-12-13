<?php
declare(strict_types=1);
/*
 * Fahrzeugliste: mehrere Fahrzeuge auf einmal – in den Ausstattungskatalog,
 * „benötigt Einweisung", einer Veranstaltung oder einem Termin zuordnen.
 */
session_start();
$GLOBALS['settings'] = ['waehrung' => 'EUR'];
$GLOBALS['inserts'] = []; $GLOBALS['updates'] = []; $GLOBALS['execs'] = []; $GLOBALS['rechte'] = [];
$GLOBALS['fz'] = [
    4  => ['id' => 4, 'bezeichnung' => 'GKW 1', 'traeger_id' => null, 'katalog' => 0, 'einweisung' => 1],
    7  => ['id' => 7, 'bezeichnung' => 'Boot', 'traeger_id' => 8, 'katalog' => 1, 'einweisung' => 0],
    8  => ['id' => 8, 'bezeichnung' => 'Bootsanhänger', 'traeger_id' => null, 'katalog' => 0, 'einweisung' => 0],
    12 => ['id' => 12, 'bezeichnung' => 'MTW', 'traeger_id' => null, 'katalog' => 0, 'einweisung' => 0],
];
function db_all(string $sql, array $p = []): array {
    if (str_contains($sql, 'FROM settings')) {
        $r = [];
        foreach ($GLOBALS['settings'] as $k => $v) { $r[] = ['skey' => $k, 'svalue' => $v, 'sgroup' => 'x', 'stype' => 'text', 'label' => '', 'hint' => '', 'sort_order' => 0]; }
        return $r;
    }
    if (preg_match('/FROM vehicles WHERE id IN \(([\d,]+)\)/', $sql, $m)) {   // vorhandene Nummern und Merkmale
        $GLOBALS['fzsql'][] = $sql;
        return array_values(array_intersect_key($GLOBALS['fz'], array_flip(array_map('intval', explode(',', $m[1])))));
    }
    if (str_contains($sql, 'LEFT JOIN vehicles tr ON tr.id = v.traeger_id')) {   // Trägerfahrzeuge
        $out = [];
        foreach ($p as $id) {
            if (isset($GLOBALS['fz'][(int)$id])) {
                $v = $GLOBALS['fz'][(int)$id];
                $out[] = $v + ['traeger_bezeichnung' => $v['traeger_id'] ? $GLOBALS['fz'][$v['traeger_id']]['bezeichnung'] : null];
            }
        }
        return $out;
    }
    if (str_contains($sql, 'FROM event_vehicles ev') && str_contains($sql, 'WHERE ev.event_id')) { return $GLOBALS['in_veranstaltung'] ?? []; }
    if (str_contains($sql, 'FROM calendar_vehicles cv') && str_contains($sql, 'WHERE cv.entry_id')) { return $GLOBALS['im_termin'] ?? []; }
    if (str_contains($sql, 'JOIN calendar_entries k ON k.id = cv.entry_id')) { $GLOBALS['konfliktfrage'] = $p; return $GLOBALS['andere_termine'] ?? []; }
    if (str_contains($sql, 'SELECT id, bezeichnung FROM vehicles')) { return array_values($GLOBALS['fz']); }
    return [];
}
function db_row(string $sql, array $p = []): ?array {
    if (str_contains($sql, 'FROM calendar_entries k')) { return $GLOBALS['termine'][(int)($p[0] ?? 0)] ?? null; }
    if (str_contains($sql, 'FROM events e')) { return $GLOBALS['events'][(int)($p[0] ?? 0)] ?? null; }
    return null;
}
function db_val(string $sql, array $p = [], mixed $d = null) { return $d; }
function db_exec(string $sql, array $p = []): int { $GLOBALS['execs'][] = [$sql, $p]; return 1; }
function db_insert(string $t, array $d): int { $GLOBALS['inserts'][] = [$t, $d]; return count($GLOBALS['inserts']); }
function db_update(string $t, array $d, string $w, array $p): int { $GLOBALS['updates'][] = [$t, $d, $p]; return 1; }
function db_lock(string $n, int $w = 0): bool { return true; }
function db_unlock(string $n): void {}
final class StubStmtS { public function execute(array $p): bool { return true; } }
final class StubPdoS { public function prepare(string $s): StubStmtS { return new StubStmtS(); } }
function db(): StubPdoS { return new StubPdoS(); }
function can(string $was, mixed $ctx = null): bool { return $GLOBALS['rechte'][$was] ?? true; }
function current_user(): ?array { return ['id' => 7, 'role' => 'leitung', 'display_name' => 'Tina Tester']; }

$app = dirname(__DIR__);
foreach (['util', 'settings', 'lists', 'view', 'vehicles', 'events', 'kalender'] as $lib) { require $app . '/src/lib/' . $lib . '.php'; }

$ok = 0; $fail = 0;
$check = function (string $n, bool $c) use (&$ok, &$fail) { if ($c) { $ok++; } else { $fail++; echo "FAIL: $n\n"; } };
$lies = static fn(string $pfad): string => (string)file_get_contents($app . '/' . $pfad);
$user = current_user();
$zuruecksetzen = static function (): void { $GLOBALS['inserts'] = []; $GLOBALS['updates'] = []; $GLOBALS['execs'] = []; };
$geaendert = static fn(): array => array_values(array_filter($GLOBALS['updates'], static fn($u) => $u[0] === 'vehicles'));
$journal = static fn(): array => array_values(array_filter($GLOBALS['inserts'], static fn($i) => $i[0] === 'vehicle_journal'));

/* ---------- Merkmale ---------- */
$n = vehicle_merkmal_setzen([4, '7', 12, 0, -3, 4], 'katalog', true, $user);
$check('Ausstattungskatalog für mehrere: geschrieben nur, wo es sich ändert', $n === 2 && $geaendert() === [['vehicles', ['katalog' => 1], [4]], ['vehicles', ['katalog' => 1], [12]]]);
$check('je geändertem Fahrzeug ein Eintrag im Journal', count($journal()) === 2 && $journal()[0][1]['feld'] === 'katalog' && $journal()[0][1]['alt_wert'] === 'nein' && $journal()[0][1]['neu_wert'] === 'ja'
    && (int)$journal()[0][1]['vehicle_id'] === 4);
$zuruecksetzen();
$check('Einweisung entfernen: nur beim einen, das sie hatte', vehicle_merkmal_setzen([4, 7, 8], 'einweisung', false, $user) === 1 && $geaendert() === [['vehicles', ['einweisung' => 0], [4]]]);
$zuruecksetzen();
$check('nur die beiden vorgesehenen Merkmale – kein beliebiges Feld, nichts ohne Fahrzeuge', vehicle_merkmal_setzen([4], 'is_active', false, $user) === 0 && vehicle_merkmal_setzen([4], 'bezeichnung = 1 --', true, $user) === 0
    && vehicle_merkmal_setzen([], 'katalog', true, $user) === 0 && $GLOBALS['updates'] === [] && FZ_SAMMEL_MERKMALE === ['katalog', 'einweisung']);

/* ---------- Einplanen ---------- */
$GLOBALS['in_veranstaltung'] = [['id' => 12, 'bezeichnung' => 'MTW']];
$zuruecksetzen();
$res = vehicle_einplanen([4, 12], 'veranstaltung', 31);
$neu = array_values(array_filter($GLOBALS['inserts'], static fn($i) => $i[0] === 'event_vehicles'));
$check('Veranstaltung: was schon eingeplant ist, bleibt; nur das neue kommt dazu', $res['neu'] === [4] && $res['traeger'] === [] && array_column(array_column($neu, 1), 'vehicle_id') === [12, 4]
    && array_unique(array_column(array_column($neu, 1), 'event_id')) === [31]);
$zuruecksetzen();
$res = vehicle_einplanen([12], 'veranstaltung', 31);
$check('alles schon eingeplant: nichts geschrieben', $res['neu'] === [] && $GLOBALS['inserts'] === [] && $GLOBALS['execs'] === []);
$GLOBALS['im_termin'] = [];
$zuruecksetzen();
$res = vehicle_einplanen([7], 'termin', 55);
$neu = array_values(array_filter($GLOBALS['inserts'], static fn($i) => $i[0] === 'calendar_vehicles'));
$check('Termin: wer das Boot einplant, plant den Anhänger mit', $res['neu'] === [7, 8] && count($res['traeger']) === 1 && $res['traeger'][0]['bezeichnung'] === 'Bootsanhänger'
    && array_column(array_column($neu, 1), 'vehicle_id') === [7, 8] && array_unique(array_column(array_column($neu, 1), 'entry_id')) === [55]);

/* ---------- Aus dem Formular ---------- */
$GLOBALS['events'] = [31 => ['id' => 31, 'titel' => 'Tag der offenen Tür', 'beginn' => '2027-05-08 10:00:00', 'ende' => '2027-05-08 17:00:00', 'status' => 'geplant']];
$GLOBALS['termine'] = [55 => ['id' => 55, 'titel' => 'Ausbildung Wasser', 'beginn' => '2027-06-12 08:00:00', 'ende' => null, 'created_by' => 99, 'ganztag' => 0]];
$_POST = ['fz' => [], 'was' => 'katalog_an'];
$check('nichts markiert: Hinweis, nichts geschrieben', vehicle_sammel_aus_post($user)[0][0] === 'error');
$_POST = ['fz' => ['999', 'abc', '-1'], 'was' => 'katalog_an'];
$check('nur unbekannte Nummern: wie nichts markiert', str_contains(vehicle_sammel_aus_post($user)[0][1], 'markieren'));
$_POST = ['fz' => ['4', '12'], 'was' => ''];
$check('keine Aktion gewählt: Hinweis', vehicle_sammel_aus_post($user)[0][0] === 'error');
$_POST = ['fz' => ['4', '12'], 'was' => 'loeschen'];
$zuruecksetzen();
$check('unbekannte Aktion: nichts geschrieben', vehicle_sammel_aus_post($user)[0][0] === 'error' && $GLOBALS['updates'] === [] && $GLOBALS['inserts'] === []);

$_POST = ['fz' => ['4', '7', '12', '999'], 'was' => 'katalog_an'];
$zuruecksetzen();
$m = vehicle_sammel_aus_post($user);
$check('in den Katalog: Erfolg mit Zahl der wirklich geänderten', $m === [['success', '2 Fahrzeuge in den Ausstattungskatalog aufgenommen.']] && count($geaendert()) === 2);
$_POST = ['fz' => ['7'], 'was' => 'katalog_an'];
$zuruecksetzen();
$check('war schon so: Hinweis statt Erfolg', vehicle_sammel_aus_post($user)[0][0] === 'info' && $GLOBALS['updates'] === []);
$_POST = ['fz' => ['12'], 'was' => 'einweisung_an'];
$zuruecksetzen();
$check('benötigt Einweisung: Einzahl im Text', vehicle_sammel_aus_post($user) === [['success', '1 Fahrzeug als „benötigt Einweisung" markiert.']] && $geaendert() === [['vehicles', ['einweisung' => 1], [12]]]);
$GLOBALS['rechte']['manage_vehicles'] = false;
$zuruecksetzen();
$check('ohne Recht an den Fahrzeugen: abgewiesen', vehicle_sammel_aus_post($user)[0][0] === 'error' && $GLOBALS['updates'] === []);
unset($GLOBALS['rechte']['manage_vehicles']);

$GLOBALS['in_veranstaltung'] = [];
$_POST = ['fz' => ['4', '12'], 'was' => 'veranstaltung', 'event_id' => '31'];
$zuruecksetzen();
$m = vehicle_sammel_aus_post($user);
$check('Veranstaltung: eingeplant, Titel in der Meldung', $m === [['success', '2 Fahrzeuge für die Veranstaltung „Tag der offenen Tür" eingeplant.']]
    && count(array_filter($GLOBALS['inserts'], static fn($i) => $i[0] === 'event_vehicles')) === 2);
$_POST = ['fz' => ['4'], 'was' => 'veranstaltung', 'event_id' => '77'];
$zuruecksetzen();
$check('unbekannte oder keine Veranstaltung: abgewiesen', vehicle_sammel_aus_post($user)[0][0] === 'error' && $GLOBALS['inserts'] === []);
$GLOBALS['rechte']['manage_events'] = false;
$_POST = ['fz' => ['4'], 'was' => 'veranstaltung', 'event_id' => '31'];
$check('ohne Recht an den Veranstaltungen: abgewiesen', vehicle_sammel_aus_post($user)[0][0] === 'error' && $GLOBALS['inserts'] === []);
unset($GLOBALS['rechte']['manage_events']);

$GLOBALS['andere_termine'] = [['vehicle_id' => 7, 'id' => 60, 'titel' => 'Übung See', 'beginn' => '2027-06-12 07:00:00', 'ende' => '2027-06-12 12:00:00', 'ganztag' => 0, 'quelle' => 'termin']];
$_POST = ['fz' => ['7'], 'was' => 'termin', 'termin_id' => '55'];
$zuruecksetzen();
$m = vehicle_sammel_aus_post($user);
$check('Termin: eingeplant samt Anhänger, mit Hinweis auf den Anhänger', $m[0] === ['success', '2 Fahrzeuge für den Termin „Ausbildung Wasser" eingeplant.'] && $m[1][0] === 'info' && str_contains($m[1][1], 'Bootsanhänger'));
$check('Doppelbuchung: Warnung, eingeplant wird trotzdem; der eigene Termin zählt nicht als Konflikt', $m[2][0] === 'warn' && str_contains($m[2][1], 'Boot') && str_contains($m[2][1], 'Übung See')
    && count(array_filter($GLOBALS['inserts'], static fn($i) => $i[0] === 'calendar_vehicles')) === 2 && in_array(55, $GLOBALS['konfliktfrage'], true));
unset($GLOBALS['andere_termine']);
$fremd = ['id' => 8, 'role' => 'user', 'display_name' => 'Uwe'];
$zuruecksetzen();
$check('Termin eines anderen, ohne Leitung: abgewiesen', vehicle_sammel_aus_post($fremd)[0][0] === 'error' && $GLOBALS['inserts'] === []);
$GLOBALS['termine'][55]['created_by'] = 8;
$check('eigener Termin: darf', vehicle_sammel_aus_post($fremd)[0][0] === 'success');
$_POST = [];

/* ---------- Verdrahtung ---------- */
$aktion = $lies('src/pages/vehicle_action.php');
$check('Aktion: läuft über die geprüfte Funktion; zurück in die gefilterte Liste, nur mit bekannten Filtern', str_contains($aktion, "case 'sammel':") && str_contains($aktion, 'vehicle_sammel_aus_post($user)')
    && str_contains($aktion, 'array_flip(FZ_LISTEN_FILTER)') && FZ_LISTEN_FILTER === ['q', 'status_id', 'typ_id', 'fachgruppe_id', 'alle', 'favoriten']);
$seite = $lies('src/pages/vehicles.php');
$check('Seite: Veranstaltungen und Termine nur, die diese Person bearbeiten darf', str_contains($seite, "can('manage_vehicles') && can('manage_events')") && str_contains($seite, 'kalender_darf_bearbeiten($t, $user)'));
$css = $lies('public/assets/css/app.css');
$check('Markierfelder verschwinden, solange der Abschnitt zugeklappt ist', str_contains($css, 'details.fz-sammel:not([open]) ~ section .fz-wahl { display: none; }'));
$check('„Alle markieren" erreicht auch Felder, die dem Formular nur zugeordnet sind', str_contains($lies('public/assets/js/app.js'), 'alle.form.elements'));

echo "$ok bestanden, $fail fehlgeschlagen\n";
