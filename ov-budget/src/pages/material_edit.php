<?php
declare(strict_types=1);

/*
 * Technisches Material anlegen, ändern, löschen.
 *   ?art_id=…   die Art – beim Anlegen vorgewählt, beim Bearbeiten ein Wechsel der Art:
 *               das Formular zeigt dann die Eigenschaften der neuen Art
 *   ?vehicle_id=…  beim Anlegen aus der Fahrzeugakte: das Fahrzeug ist vorgewählt
 */
$user = require_login();
if (!can('manage_material')) {
    flash('error', 'Technisches Material pflegt die Leitung.');
    redirect_route('material');
}

$id = get_int('id');
$material = material_find($id);
if ($id && !$material) {
    http_response_code(404);
    render('error', ['title' => 'Nicht gefunden', 'message' => 'Dieses Material gibt es nicht (mehr).']);
    return;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post_str('action') === 'loeschen' && $material) {
        material_delete($material);
        flash('success', '„' . (string)$material['bezeichnung'] . '" gelöscht.');
        redirect_route('material');
    }
    [$neu, $errors] = material_save_from_post($material, $user);
    if ($neu) {
        flash('success', $material ? 'Gespeichert.' : 'Angelegt.');
        redirect_route('material');
    }
    // Eingaben bei Fehlern erhalten – auch die Eigenschaften der Art
    $eingabe = [];
    foreach ($_POST as $k => $v) {
        if (str_starts_with((string)$k, 'extra_')) {
            $eingabe[substr((string)$k, 6)] = is_scalar($v) ? (string)$v : '';
        }
    }
    $material = array_merge($material ?? [], $_POST, ['id' => $material['id'] ?? null, 'extra' => json_encode($eingabe)]);
}

if (!$material) {
    $material = ['id' => null, 'art_id' => null, 'bezeichnung' => '', 'kennung' => '', 'hersteller' => '', 'modell' => '',
        'menge' => null, 'einheit' => '', 'fachgruppe_id' => $user['fachgruppe_id'] ?? null, 'standort_id' => null,
        'vehicle_id' => get_int('vehicle_id'), 'stein_asset_id' => null, 'stein_name' => '', 'katalog' => 0,
        'notiz' => '', 'extra' => null, 'is_active' => 1];
}
// Die Art aus der Adresse geht vor: so wechselt die Auswahl oben die Eigenschaften, ohne zu speichern
if ($_SERVER['REQUEST_METHOD'] !== 'POST' && get_int('art_id')) {
    $material['art_id'] = get_int('art_id');
}
$art = material_art_find((int)($material['art_id'] ?? 0) ?: null);

render('material_edit', [
    'title'     => $material['id'] ? 'Material bearbeiten' : 'Material anlegen',
    'material'  => $material,
    'art'       => $art,
    'arten'     => material_arten(),
    'felder'    => material_art_felder($art),
    'extra'     => extra_values($material),
    'standorte' => function_exists('standort_all') ? standort_all() : [],
    'fahrzeuge' => vehicle_query(['nur_aktive' => 1]),
    'steinAn'   => stein_enabled(),
    'steinFrei' => stein_enabled() ? material_stein_frei() : [],
    'errors'    => $errors,
]);
