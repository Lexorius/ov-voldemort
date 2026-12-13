<?php
declare(strict_types=1);

if (!can('view_vehicles')) {
    http_response_code(403);
    render('error', ['title' => 'Kein Zugriff', 'message' => 'Die Fahrzeuge sind nur für die Leitung sichtbar.']);
    return;
}

// Die Abgleiche laufen höchstens einmal je Intervall
stein_sync_if_due();
divera_vehicles_sync_if_due();

$user = current_user();

// Sortierung und Ansicht merken sich je Sitzung – beim nächsten Besuch steht es wieder so
$sort = array_key_exists(get_str('sort'), vehicle_sorts())
    ? get_str('sort')
    : (string)($_SESSION['ovb_fz_sort'] ?? 'standard');
$_SESSION['ovb_fz_sort'] = $sort;

$ansicht = in_array(get_str('ansicht'), ['liste', 'kacheln'], true)
    ? get_str('ansicht')
    : (string)($_SESSION['ovb_fz_ansicht'] ?? 'liste');
$_SESSION['ovb_fz_ansicht'] = $ansicht;

$filter = [
    'q'             => get_str('q'),
    'status_id'     => get_int('status_id'),
    'typ_id'        => get_int('typ_id'),
    'fachgruppe_id' => get_int('fachgruppe_id'),
    'nur_aktive'    => get_str('alle') === '1' ? 0 : 1,
    'nur_favoriten' => get_str('favoriten') === '1' ? 1 : 0,
    'user_id'       => (int)$user['id'],
    'sort'          => $sort,
];
$fahrzeuge = vehicle_mit_stellplatz_pfad(vehicle_query($filter), function_exists('standort_all') ? standort_all() : []);
$warnTage = setting_int('fahrzeug_frist_warnung_tage', 30);

$fristen = [];
$auffaellig = 0;
foreach ($fahrzeuge as $v) {
    $fristen[(int)$v['id']] = vehicle_deadlines($v, $warnTage);
    foreach ($fristen[(int)$v['id']] as $f) {
        if ($f['status'] !== 'ok') {
            $auffaellig++;
            break;
        }
    }
}

$titelbilder = vfile_covers(array_column($fahrzeuge, 'id'));

render('vehicles', [
    'title'      => (string)setting('fahrzeug_modul_name', 'Fahrzeuge'),
    'fahrzeuge'  => $fahrzeuge,
    'titelbilder' => $titelbilder,
    'fristen'    => $fristen,
    'auffaellig' => $auffaellig,
    'filter'     => $filter,
    'sort'       => $sort,
    'ansicht'    => $ansicht,
    'nurFavoriten' => get_str('favoriten') === '1',
    'favoriten'  => count(vehicle_favorites((int)$user['id'])),
    'alle'       => get_str('alle') === '1',
    'auftraege'  => order_query(['offen' => 1, 'limit' => 10]),
    'steinAktiv' => stein_enabled(),
    'steinStand' => stein_last_sync(),
    // Sammelaktionen: nur, wer Fahrzeuge pflegt; Veranstaltungen und Termine, die diese Person bearbeiten darf
    'sammelDarf'    => can('manage_vehicles'),
    'sammelEvents'  => can('manage_vehicles') && can('manage_events') ? array_slice(event_query(['zeit' => 'kommend', 'sort' => 'alt']), 0, 60) : [],
    'sammelTermine' => can('manage_vehicles') ? array_slice(array_values(array_filter(
        kalender_termine(date('Y-m-d'), date('Y-m-d', time() + 365 * 86400), $user), static fn($t) => kalender_darf_bearbeiten($t, $user))), 0, 100) : [],
]);
