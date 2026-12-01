<?php
declare(strict_types=1);
/*
 * Technisches Material: Arten mit eigenen Eigenschaften, Speichern, Menge,
 * Anzeige der Eigenschaften, Liste, Formular und die Verdrahtung.
 */
session_start();
$GLOBALS['settings'] = ['waehrung' => 'EUR'];
$GLOBALS['inserts'] = []; $GLOBALS['updates'] = []; $GLOBALS['execs'] = []; $GLOBALS['sql'] = [];
$GLOBALS['rechte'] = [];
$GLOBALS['arten'] = [
    3 => ['id' => 3, 'name' => 'Pumpe', 'felder' => "foerderleistung|Förderleistung (l/min)|number\n# Anmerkung\nantrieb|Antrieb\ngeprueft|geprüft am|date\nex|Ex-geschützt|bool\nbemerkung|Bemerkung|textarea", 'sort_order' => 10, 'anzahl' => 2],
    4 => ['id' => 4, 'name' => 'Sandsäcke', 'felder' => "fuellung|Füllung|text\ngefuellt|gefüllt|bool", 'sort_order' => 20, 'anzahl' => 1],
];
function db_all(string $sql, array $p = []): array {
    $GLOBALS['sql'][] = [$sql, $p];
    if (str_contains($sql, 'FROM settings')) {
        $r = [];
        foreach ($GLOBALS['settings'] as $k => $v) { $r[] = ['skey' => $k, 'svalue' => $v, 'sgroup' => 'x', 'stype' => 'text', 'label' => '', 'hint' => '', 'sort_order' => 0]; }
        return $r;
    }
    if (str_contains($sql, 'FROM material_arten a')) { return array_values($GLOBALS['arten']); }
    if (str_contains($sql, 'FROM material m')) { return $GLOBALS['liste'] ?? []; }
    return [];
}
function db_row(string $sql, array $p = []): ?array { return str_contains($sql, 'FROM material_arten') ? ($GLOBALS['arten'][(int)($p[0] ?? 0)] ?? null) : null; }
function db_val(string $sql, array $p = [], mixed $d = null) { return str_contains($sql, 'FROM material_arten WHERE name') ? ($GLOBALS['name_vergeben'] ?? $d) : $d; }
function db_exec(string $sql, array $p = []): int { $GLOBALS['execs'][] = [$sql, $p]; return 1; }
function db_insert(string $t, array $d): int { $GLOBALS['inserts'][] = [$t, $d]; return 70 + count($GLOBALS['inserts']); }
function db_update(string $t, array $d, string $w, array $p): int { $GLOBALS['updates'][] = [$t, $d, $p]; return 1; }
final class StubStmtM { public function execute(array $p): bool { return true; } }
final class StubPdoM { public function prepare(string $s): StubStmtM { return new StubStmtM(); } }
function db(): StubPdoM { return new StubPdoM(); }
function can(string $was, mixed $ctx = null): bool { return $GLOBALS['rechte'][$was] ?? true; }
function current_user(): ?array { return ['id' => 7, 'role' => 'leitung', 'display_name' => 'Tina Tester', 'fachgruppe_id' => null]; }

$app = dirname(__DIR__);
foreach (['util', 'settings', 'lists', 'view', 'standorte', 'material'] as $lib) { require $app . '/src/lib/' . $lib . '.php'; }

$ok = 0; $fail = 0;
$check = function (string $n, bool $c) use (&$ok, &$fail) { if ($c) { $ok++; } else { $fail++; echo "FAIL: $n\n"; } };
$lies = static fn(string $pfad): string => (string)file_get_contents($app . '/' . $pfad);

/* ---------- Eigenschaften einer Art ---------- */
$felder = material_art_felder($GLOBALS['arten'][3]);
$check('Eigenschaften der Art: Schlüssel, Beschriftung, Typ – Anmerkungen fallen weg, ohne Typ ist es Text', array_keys($felder) === ['foerderleistung', 'antrieb', 'geprueft', 'ex', 'bemerkung']
    && $felder['foerderleistung'] === ['key' => 'foerderleistung', 'label' => 'Förderleistung (l/min)', 'type' => 'number'] && $felder['antrieb']['type'] === 'text' && $felder['ex']['type'] === 'bool');
$check('ohne Art und ohne Felder: keine Eigenschaften', material_art_felder(null) === [] && material_art_felder(['felder' => null]) === [] && material_art_felder(['felder' => " \n# nur Anmerkung\n"]) === []);
$check('die Zusatzfelder der Einstellungen lesen weiter denselben Text', extra_felder_parsen("Größe M|Größe\nnotiz||textarea\nfalsch|Falsch|unsinn") === [
    'groesse-m' => ['key' => 'groesse-m', 'label' => 'Größe', 'type' => 'text'], 'notiz' => ['key' => 'notiz', 'label' => '', 'type' => 'textarea'], 'falsch' => ['key' => 'falsch', 'label' => 'Falsch', 'type' => 'text']]);

/* ---------- Arten speichern ---------- */
$_POST = ['name' => '  '];
[$id, $f] = material_art_save_from_post(null);
$check('Art ohne Namen: Fehler', $id === null && count($f) === 1 && $GLOBALS['inserts'] === []);
$GLOBALS['name_vergeben'] = 3;
$_POST = ['name' => 'Pumpe', 'felder' => ''];
[$id, $f] = material_art_save_from_post(null);
$check('Art mit vergebenem Namen: Fehler', $id === null && str_contains($f[0], 'gibt es schon'));
unset($GLOBALS['name_vergeben']);
$_POST = ['name' => "  Notstrom \n aggregat ", 'felder' => "leistung|Leistung (kVA)|number\r\ntank|Tank (l)|number\r\n", 'sort_order' => '40'];
[$id, $f] = material_art_save_from_post(null);
$check('Art angelegt: Name gesäubert, Felder ohne Wagenrücklauf', $id === 71 && $f === [] && $GLOBALS['inserts'][0] === ['material_arten', ['name' => 'Notstrom aggregat', 'felder' => "leistung|Leistung (kVA)|number\ntank|Tank (l)|number", 'sort_order' => 40]]);
[$id, $f] = material_art_save_from_post($GLOBALS['arten'][4]);
$check('Art geändert: Update statt Insert', $id === 4 && count($GLOBALS['inserts']) === 1 && $GLOBALS['updates'][0][0] === 'material_arten' && $GLOBALS['updates'][0][2] === [4]);
material_art_delete($GLOBALS['arten'][4]);
$check('Art löschen', str_contains(end($GLOBALS['execs'])[0], 'DELETE FROM material_arten') && end($GLOBALS['execs'])[1] === [4]);

/* ---------- Material speichern ---------- */
$GLOBALS['inserts'] = []; $GLOBALS['updates'] = [];
$_POST = ['bezeichnung' => ' ', 'art_id' => '3', 'menge' => '-5'];
[$id, $f] = material_save_from_post(null, current_user());
$check('ohne Bezeichnung und mit negativer Menge: zwei Fehler, nichts gespeichert', $id === null && count($f) === 2 && $GLOBALS['inserts'] === []);
$_POST = ['bezeichnung' => ' Tauchpumpe TP 8/1 ', 'art_id' => '3', 'kennung' => 'THW-0815', 'hersteller' => 'Mast', 'modell' => 'TP 8/1', 'menge' => '', 'einheit' => '',
    'fachgruppe_id' => '21', 'standort_id' => '5', 'notiz' => 'im GKW', 'is_active' => '1',
    'extra_foerderleistung' => '800', 'extra_antrieb' => 'elektrisch 400 V', 'extra_geprueft' => '2026-10-01', 'extra_ex' => '1', 'extra_fremd' => 'gehört nicht zur Art'];
[$id, $f] = material_save_from_post(null, current_user());
$zeile = $GLOBALS['inserts'][0][1] ?? [];
$check('Gerät angelegt: Felder, keine Menge, Ersteller', $id === 71 && $f === [] && $GLOBALS['inserts'][0][0] === 'material' && $zeile['bezeichnung'] === 'Tauchpumpe TP 8/1' && $zeile['art_id'] === 3
    && $zeile['menge'] === null && $zeile['fachgruppe_id'] === 21 && $zeile['standort_id'] === 5 && $zeile['is_active'] === 1 && $zeile['created_by'] === 7 && $zeile['updated_by'] === 7);
$check('Eigenschaften: genau die der Art, nichts Fremdes', json_decode((string)$zeile['extra'], true) === ['foerderleistung' => '800', 'antrieb' => 'elektrisch 400 V', 'geprueft' => '2026-10-01', 'ex' => 1, 'bemerkung' => '']);
$_POST = ['bezeichnung' => 'Sandsäcke Jute', 'art_id' => '4', 'menge' => '1.250,5', 'einheit' => ' Stück ', 'extra_fuellung' => 'Sand 0/2'];
[$id, $f] = material_save_from_post(['id' => 9, 'bezeichnung' => 'alt'], current_user());
$aend = $GLOBALS['updates'][0] ?? [];
$check('Material in Mengen geändert: deutsche Zahl, Einheit, Update, nicht im Bestand ohne Haken', $id === 9 && $aend[0] === 'material' && $aend[2] === [9] && $aend[1]['menge'] === 1250.5
    && $aend[1]['einheit'] === 'Stück' && $aend[1]['is_active'] === 0 && !isset($aend[1]['created_by']) && json_decode((string)$aend[1]['extra'], true) === ['fuellung' => 'Sand 0/2', 'gefuellt' => 0]);
$_POST = ['bezeichnung' => 'Leiter', 'art_id' => '999'];
[$id, $f] = material_save_from_post(null, current_user());
$check('unbekannte Art: ohne Art gespeichert, ohne Eigenschaften', $f === [] && end($GLOBALS['inserts'])[1]['art_id'] === null && end($GLOBALS['inserts'])[1]['extra'] === null);
material_delete(['id' => 9, 'bezeichnung' => 'Sandsäcke Jute']);
$check('Material löschen', str_contains(end($GLOBALS['execs'])[0], 'DELETE FROM material WHERE id') && end($GLOBALS['execs'])[1] === [9]);
$_POST = [];

/* ---------- Anzeige ---------- */
$check('Menge: ohne Nachkommanull, mit Einheit, leer ohne Menge', material_menge_text(['menge' => '500.0', 'einheit' => 'Stück']) === '500 Stück' && material_menge_text(['menge' => '2.5', 'einheit' => 't']) === '2,5 t'
    && material_menge_text(['menge' => '40.0', 'einheit' => '']) === '40' && material_menge_text(['menge' => null, 'einheit' => 'Stück']) === '');
$pumpe = ['id' => 1, 'art_id' => 3, 'art_name' => 'Pumpe', 'bezeichnung' => 'Tauchpumpe <TP>', 'kennung' => 'THW-0815', 'hersteller' => 'Mast', 'modell' => 'TP 8/1', 'menge' => null, 'einheit' => '',
    'fachgruppe_label' => 'FGr WP', 'fachgruppe_color' => '#0369a1', 'standort_name' => 'Halle 2', 'notiz' => '', 'is_active' => 1,
    'extra' => json_encode(['foerderleistung' => '800', 'antrieb' => '', 'geprueft' => '2026-10-01', 'ex' => 1, 'bemerkung' => "Zeile 1\nZeile 2", 'alt' => 'gibt es nicht mehr'])];
$check('Eigenschaften zum Anzeigen: Reihenfolge der Art, Leeres und Fremdes fehlt, Datum deutsch, Haken als „ja"', material_eigenschaften($pumpe, $felder) === [
    ['Förderleistung (l/min)', '800'], ['geprüft am', '01.10.2026'], ['Ex-geschützt', 'ja'], ['Bemerkung', "Zeile 1\nZeile 2"]]);
$check('Haken nicht gesetzt: die Eigenschaft erscheint nicht', material_eigenschaften(['extra' => json_encode(['ex' => 0, 'gefuellt' => ''])], $felder) === []);

/* ---------- Abfrage ---------- */
$GLOBALS['sql'] = [];
material_query(['q' => ' pumpe ', 'art_id' => 3, 'fachgruppe_id' => 21]);
[$abfrage, $werte] = end($GLOBALS['sql']);   // nicht $sql: das wäre im Hauptprogramm dieselbe Variable wie $GLOBALS['sql']
$check('Liste: Suche, Art, Fachgruppe, nur Bestand – nach Art und Bezeichnung sortiert', str_contains($abfrage, 'm.bezeichnung LIKE ?') && str_contains($abfrage, 'm.art_id = ?') && str_contains($abfrage, 'm.fachgruppe_id = ?')
    && str_contains($abfrage, 'm.is_active = 1') && str_contains($abfrage, 'ORDER BY (a.id IS NULL), a.sort_order') && $werte === ['%pumpe%', '%pumpe%', '%pumpe%', '%pumpe%', '%pumpe%', 3, 21]);
material_query(['aktiv' => 'alle']);
$check('Liste mit Ausgemustertem: keine Einschränkung', !str_contains(end($GLOBALS['sql'])[0], 'WHERE'));

/* ---------- Ansichten ---------- */
$saecke = ['id' => 2, 'art_id' => 4, 'art_name' => 'Sandsäcke', 'bezeichnung' => 'Sandsäcke Jute', 'kennung' => '', 'hersteller' => '', 'modell' => '', 'menge' => '500.0', 'einheit' => 'Stück',
    'fachgruppe_label' => null, 'standort_name' => null, 'notiz' => 'Palette 3', 'is_active' => 0, 'extra' => json_encode(['fuellung' => 'Sand', 'gefuellt' => 1])];
$ohneArt = ['id' => 3, 'art_id' => null, 'art_name' => null, 'bezeichnung' => 'Leiter', 'kennung' => '', 'hersteller' => '', 'modell' => '', 'menge' => null, 'einheit' => '', 'notiz' => '', 'is_active' => 1, 'extra' => null];
$filter = ['q' => '', 'art_id' => null, 'fachgruppe_id' => null, 'aktiv' => 'alle'];
$liste = render_partial('material', ['material' => [$pumpe, $saecke, $ohneArt], 'arten' => array_values($GLOBALS['arten']), 'filter' => $filter]);
$check('Liste: je Art eine Zwischenüberschrift, auch „Ohne Art"', substr_count($liste, 'class="data__gruppe"') === 3 && str_contains($liste, '>Pumpe</th>') && str_contains($liste, '>Sandsäcke</th>') && str_contains($liste, '>Ohne Art</th>'));
$check('Liste: Bezeichnung maskiert, Eigenschaften der jeweiligen Art, Menge, Lagerort, ausgemustert', str_contains($liste, 'Tauchpumpe &lt;TP&gt;') && !str_contains($liste, '<TP>')
    && str_contains($liste, 'Förderleistung (l/min):</span> 800') && str_contains($liste, 'Füllung:</span> Sand') && str_contains($liste, 'gefüllt:</span> ja') && !str_contains($liste, 'gibt es nicht mehr')
    && str_contains($liste, '500 Stück') && str_contains($liste, 'Halle 2') && str_contains($liste, 'Mast · TP 8/1 · Nr. THW-0815') && str_contains($liste, 'ausgemustert'));
$check('Liste mit Pflegerecht: Anlegen, Arten, Bearbeiten', str_contains($liste, 'p=material_edit') && str_contains($liste, 'p=material_arten') && str_contains($liste, 'p=material_edit&amp;id=1'));
$GLOBALS['rechte']['manage_material'] = false;
$nurLesen = render_partial('material', ['material' => [$pumpe], 'arten' => array_values($GLOBALS['arten']), 'filter' => $filter]);
$check('Liste ohne Pflegerecht: lesen ja, kein Anlegen, kein Bearbeiten', str_contains($nurLesen, 'Tauchpumpe') && !str_contains($nurLesen, 'p=material_edit') && !str_contains($nurLesen, 'p=material_arten'));
unset($GLOBALS['rechte']['manage_material']);
$leer = render_partial('material', ['material' => [], 'arten' => [], 'filter' => $filter]);
$check('leere Liste ohne Arten: Hinweis auf die Arten', str_contains($leer, 'Noch keine Art angelegt'));

$maske = render_partial('material_edit', ['material' => $pumpe, 'art' => $GLOBALS['arten'][3], 'arten' => array_values($GLOBALS['arten']), 'felder' => $felder,
    'extra' => extra_values($pumpe), 'standorte' => [], 'errors' => []]);
$check('Formular: Art oben zum Wechseln (lädt neu), darunter als verstecktes Feld', str_contains($maske, 'data-autosubmit') && str_contains($maske, 'name="p" value="material_edit"')
    && (bool)preg_match('/<option value="3" selected>Pumpe/', $maske) && str_contains($maske, 'type="hidden" name="art_id" value="3"') && str_contains($maske, 'type="hidden" name="id" value="1"'));
$check('Formular: die Eigenschaften der Art mit ihren Werten, je Typ das passende Feld', str_contains($maske, 'name="extra_foerderleistung" value="800"') && str_contains($maske, 'inputmode="decimal"')
    && (bool)preg_match('/type="date"[^>]*name="extra_geprueft" value="2026-10-01"/', $maske) && (bool)preg_match('/type="checkbox"[^>]*name="extra_ex" value="1" checked/', $maske)
    && (bool)preg_match('/<textarea[^>]*name="extra_bemerkung"[^>]*>Zeile 1\nZeile 2</', $maske) && !str_contains($maske, 'extra_alt') && str_contains($maske, 'Eigenschaften: Pumpe'));
$neu = render_partial('material_edit', ['material' => ['id' => null, 'art_id' => null, 'bezeichnung' => '', 'is_active' => 1], 'art' => null, 'arten' => array_values($GLOBALS['arten']), 'felder' => [],
    'extra' => [], 'standorte' => [], 'errors' => ['Bitte eine Bezeichnung angeben.']]);
$check('Formular neu, ohne Art: keine Eigenschaften, kein Löschen, Fehler steht da', !str_contains($neu, 'id="eigenschaften"') && !str_contains($neu, 'value="loeschen"') && str_contains($neu, 'Bitte eine Bezeichnung angeben.'));
$artenSeite = render_partial('material_arten', ['arten' => array_values($GLOBALS['arten']), 'errors' => ['Die Art „Pumpe" gibt es schon.'], 'fehlerBei' => 0,
    'eingabe' => ['name' => 'Pumpe', 'felder' => 'x|X', 'sort_order' => 5]]);
$check('Arten: je Art ein Formular mit Feldern und Zahl der Einträge, dazu eins für eine neue', substr_count($artenSeite, 'name="felder"') === 3 && str_contains($artenSeite, 'foerderleistung|Förderleistung (l/min)|number')
    && str_contains($artenSeite, '2 Einträge dieser Art') && str_contains($artenSeite, '1 Eintrag dieser Art') && substr_count($artenSeite, 'value="loeschen"') === 2);
$check('Arten nach einem Fehler: die Eingabe steht wieder im Formular für die neue Art', (bool)preg_match('/id="name0"[^>]*value="Pumpe"/', $artenSeite) && str_contains($artenSeite, '>x|X</textarea>') && str_contains($artenSeite, 'gibt es schon'));

/* ---------- Verdrahtung ---------- */
$index = $lies('public/index.php');
$check('Routen und Seiten', str_contains($index, "'material'           => 'material'") && str_contains($index, "'material_edit'      => 'material_edit'") && str_contains($index, "'material_arten'     => 'material_arten'")
    && is_file($app . '/src/pages/material.php') && is_file($app . '/src/pages/material_edit.php') && is_file($app . '/src/pages/material_arten.php'));
$check('Bibliothek geladen, Recht bekannt, Pflegeseiten prüfen es', str_contains($lies('src/bootstrap.php'), "/lib/material.php'") && str_contains($lies('src/lib/auth.php'), "'manage_material' => \$leitung")
    && str_contains($lies('src/pages/material_edit.php'), "can('manage_material')") && str_contains($lies('src/pages/material_arten.php'), "can('manage_material')"));
$schema = $lies('sql/schema.sql');
$wanderung = $lies('src/cli/migrate.php');
foreach (['material_arten', 'material'] as $tabelle) {
    $check("Tabelle $tabelle in Schema und Wanderung", str_contains($schema, "CREATE TABLE IF NOT EXISTS $tabelle (") && str_contains($wanderung, "CREATE TABLE $tabelle ("));
}
$check('Wanderung 116: Arten als Anfang nur einmal und nur in die leere Tabelle', str_contains($wanderung, "\$merken('116_technisches_material')") && str_contains($wanderung, "!\$erledigt('116_technisches_material')")
    && str_contains($wanderung, 'SELECT COUNT(*) FROM material_arten'));

echo "$ok bestanden, $fail fehlgeschlagen\n";
