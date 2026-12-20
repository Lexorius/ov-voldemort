<?php
declare(strict_types=1);

/*
 * Funkmessung: der QR-Code für die Messenden, die Rohdaten (Liste, CSV) und das Raster
 * der Feldstärke über der Karte – alles zum selben Filter.
 */
$user = require_login();
if (!can('view_radios')) {
    http_response_code(403);
    render('error', ['title' => 'Kein Zugriff', 'message' => 'Die Funkmessung ist nur für die Leitung sichtbar.']);
    return;
}
$darf = can('manage_radios');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$darf) {
        flash('error', 'Die Funkmessung verwaltet die Leitung.');
        redirect_route('funkmessungen');
    }
    $aktion = post_str('action');
    if ($aktion === 'abholen') {
        try {
            $res = funk_sync();
            flash($res['fehler'] ? 'error' : 'success', $res['connectoren'] === 0
                ? 'Kein Connector für die Funkmessung eingerichtet.'
                : sprintf('%d Messung(en) geholt, %d übernommen%s%s.', $res['geholt'], $res['uebernommen'],
                    $res['doppelt'] ? ', ' . $res['doppelt'] . ' schon vorhanden' : '', $res['fehler'] ? ', ' . $res['fehler'] . ' unbrauchbar' : ''));
        } catch (Throwable $ex) {
            flash('error', 'Der Connector war nicht zu erreichen: ' . $ex->getMessage());
        }
    } elseif ($aktion === 'code_neu') {
        funk_zugang_erneuern();
        try {
            foreach (connector_liste('funkmessung') as $c) {
                funk_push($c, true);
            }
            flash('success', 'Neuer QR-Code erzeugt. Der bisherige gilt nicht mehr – Messungen, die noch auf einem Handy warten, kommen nicht mehr an.');
        } catch (Throwable $ex) {
            flash('error', 'Neuer QR-Code erzeugt, der Connector war aber nicht zu erreichen: ' . $ex->getMessage() . ' Der nächste Abgleich meldet ihn an.');
        }
    } elseif ($aktion === 'loeschen' && ($m = funk_find(post_int('id')))) {
        funk_delete($m);
        flash('success', 'Messung vom ' . de_datetime((string)$m['gemessen_am']) . ' gelöscht.');
    }
    // Zurück zur selben Ansicht: Filter und Seite stehen in der Adresse des Formulars
    redirect_route('funkmessungen', seiten_params([]));
}

$filter = funk_filter($_GET);

if (get_str('format') === 'csv') {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="funkmessungen_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'wb');
    fwrite($out, "\xEF\xBB\xBF");   // BOM, damit Excel die Umlaute richtig anzeigt
    fputcsv($out, ['Gemessen am', 'Feldstaerke dBm', 'Funkzelle', 'Geraeteart', 'Breite', 'Laenge', 'Genauigkeit m', 'Gemeldet von'], ';');
    foreach (funk_query($filter) as $m) {
        // Die Zahlen bleiben Zahlen (auch die negative Feldstärke); nur die freien Texte könnten eine Formel sein
        fputcsv($out, array_merge([(string)$m['gemessen_am'], $m['dbm'] === null ? 'kein Empfang' : (int)$m['dbm']],
            csv_sicher([(string)$m['zelle']]), [FUNK_GERAETE[(string)$m['geraet']] ?? '', (string)$m['lat'], (string)$m['lng'],
            $m['genauigkeit'] === null ? '' : (int)$m['genauigkeit']], csv_sicher([(string)$m['melder']])), ';');
    }
    return;
}

$connector = connector_for('funkmessung');
$gesamt = funk_anzahl($filter);
$blatt = seiten_blaettern($gesamt, get_int('seite') ?: 1, LISTE_JE_SEITE);
$punkte = funk_punkte($filter);

render('funkmessungen', [
    'title'     => 'Funkmessung',
    'darf'      => $darf,
    'connector' => $connector,
    'qrAdresse' => $darf && $connector ? funk_qr_url($connector) : '',
    'filter'    => $filter,
    'zellen'    => funk_zellen(),
    'gesamt'    => $gesamt,
    'blatt'     => $blatt,
    'rows'      => funk_query($filter, $blatt['pro_seite'], $blatt['offset']),
    'karte'     => funk_karte($punkte, $filter['reichweite']),
]);
