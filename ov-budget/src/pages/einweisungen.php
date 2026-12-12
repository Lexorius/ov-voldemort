<?php
declare(strict_types=1);

/*
 * Einweisungen in Fahrzeuge: der QR-Code für die Fahrzeughalle, die Fahrzeuge,
 * die eine Einweisung brauchen, und die gemeldeten Einweisungen mit ihrem Vordruck.
 */
$user = require_login();
if (!can('manage_vehicles')) {
    flash('error', 'Einweisungen verwaltet die Leitung.');
    redirect_route('vehicles');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aktion = post_str('action');
    if ($aktion === 'abholen') {
        try {
            $res = einweisung_sync();
            flash($res['fehler'] ? 'error' : 'success', $res['connectoren'] === 0
                ? 'Kein Connector für die Einweisung eingerichtet.'
                : sprintf('%d Meldung(en) geholt, %d übernommen%s.', $res['geholt'], $res['uebernommen'], $res['fehler'] ? ', ' . $res['fehler'] . ' unbrauchbar' : ''));
        } catch (Throwable $ex) {
            flash('error', 'Der Connector war nicht zu erreichen: ' . $ex->getMessage());
        }
    } elseif ($aktion === 'code_neu') {
        einweisung_zugang_erneuern();
        try {
            foreach (connector_liste('einweisung') as $c) {
                einweisung_push($c, true);
            }
            flash('success', 'Neuer QR-Code erzeugt. Der bisherige gilt nicht mehr – bitte den Aushang austauschen.');
        } catch (Throwable $ex) {
            flash('error', 'Neuer QR-Code erzeugt, der Connector war aber nicht zu erreichen: ' . $ex->getMessage() . ' Der nächste Abgleich meldet ihn an.');
        }
    } elseif ($aktion === 'loeschen' && ($e = einweisung_find(post_int('id')))) {
        einweisung_delete($e);
        flash('success', 'Einweisung von ' . (string)$e['helfer'] . ' gelöscht.');
    }
    redirect_route('einweisungen');
}

$connector = connector_for('einweisung');
$fahrzeuge = einweisung_fahrzeuge();

render('einweisungen', [
    'title'        => 'Einweisungen',
    'connector'    => $connector,
    'fahrzeuge'    => $fahrzeuge,
    'qrAdresse'    => $connector && $fahrzeuge ? einweisung_qr_url($connector) : '',
    'einweisungen' => einweisung_alle(),
]);
