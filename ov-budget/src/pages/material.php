<?php
declare(strict_types=1);

/* Technisches Material: Liste nach Arten, jede mit ihren eigenen Eigenschaften */
require_login();

$filter = [
    'q'             => get_str('q'),
    'art_id'        => get_int('art_id'),
    'fachgruppe_id' => get_int('fachgruppe_id'),
    'aktiv'         => get_str('aktiv') === 'alle' ? 'alle' : 'aktiv',
];

render('material', [
    'title'    => 'Technisches Material',
    'material' => material_query($filter),
    'arten'    => material_arten(),
    'filter'   => $filter,
]);
