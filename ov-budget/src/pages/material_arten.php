<?php
declare(strict_types=1);

/* Arten von technischem Material und ihre Eigenschaften – eine Seite, je Art ein kleines Formular */
require_login();
if (!can('manage_material')) {
    flash('error', 'Die Arten pflegt die Leitung.');
    redirect_route('material');
}

$errors = [];
$fehlerBei = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $art = material_art_find(post_int('id'));
    if (post_str('action') === 'loeschen' && $art) {
        material_art_delete($art);
        flash('success', 'Art „' . (string)$art['name'] . '" gelöscht. Ihr Material steht jetzt ohne Art da.');
        redirect_route('material_arten');
    }
    [$neu, $errors] = material_art_save_from_post($art);
    if ($neu) {
        flash('success', $art ? 'Art gespeichert.' : 'Art angelegt.');
        redirect_route('material_arten');
    }
    $fehlerBei = $art ? (int)$art['id'] : 0;
}

render('material_arten', [
    'title'     => 'Arten von technischem Material',
    'arten'     => material_arten(),
    'errors'    => $errors,
    // bei einem Fehler stehen die Eingaben wieder in dem Formular, aus dem sie kamen
    'fehlerBei' => $fehlerBei,
    'eingabe'   => $fehlerBei !== null ? ['name' => post_str('name'), 'felder' => post_str('felder'), 'sort_order' => post_int('sort_order', 0)] : null,
]);
