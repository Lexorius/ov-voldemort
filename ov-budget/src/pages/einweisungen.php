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
                : sprintf('%d Meldung(en) geholt, %d übernommen%s%s.', $res['geholt'], $res['uebernommen'], $res['fehler'] ? ', ' . $res['fehler'] . ' unbrauchbar' : '',
                    $res['gedruckt'] ? ', ' . $res['gedruckt'] . ' gedruckt' : ''));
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
    } elseif ($aktion === 'liste_senden') {
        // Dieselbe Liste mit demselben Schlüssel noch einmal schicken – der QR-Code bleibt, wie er ist
        try {
            $n = 0;
            foreach (connector_liste('einweisung') as $c) {
                einweisung_push($c, true);
                $n++;
            }
            flash($n ? 'success' : 'error', $n ? 'Fahrzeugliste neu gesendet. Der QR-Code bleibt derselbe.' : 'Kein Connector für die Einweisung eingerichtet.');
        } catch (Throwable $ex) {
            flash('error', 'Der Connector war nicht zu erreichen: ' . $ex->getMessage());
        }
    } elseif ($aktion === 'drucker') {
        $fehler = einweisung_drucker_speichern(post_str('drucker_url'), post_bool('auto_druck') === 1);
        flash($fehler === null ? 'success' : 'error', $fehler ?? (einweisung_drucker_url() === '' ? 'Kein Drucker eingetragen – gedruckt wird aus dem Browser.'
            : 'Drucker gespeichert.' . (einweisung_auto_druck() ? ' Neue Meldungen werden von selbst gedruckt.' : '')));
    } elseif ($aktion === 'drucker_pruefen') {
        $info = ipp_drucker_info(einweisung_drucker_url());
        if (!$info['ok']) {
            flash('error', $info['fehler']);
        } else {
            flash($info['pdf'] && $info['annahme'] ? 'success' : 'error', sprintf('%s: %s, nimmt Aufträge %s, %s.', $info['name'] !== '' ? $info['name'] : 'Der Drucker antwortet', $info['zustand'],
                $info['annahme'] ? 'an' : 'gerade nicht an', $info['pdf'] ? 'kann PDF' : 'kann kein PDF – die Vordrucke lassen sich dort nicht direkt drucken'));
        }
    } elseif ($aktion === 'testseite') {
        $res = ipp_drucken(einweisung_drucker_url(), einweisung_testseite_pdf(), 'OV-Multitool Testseite');
        flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Testseite an den Drucker geschickt.' : 'Testseite nicht gedruckt: ' . $res['fehler']);
    } elseif ($aktion === 'drucken' && ($e = einweisung_find(post_int('id')))) {
        $res = einweisung_drucken($e);
        flash($res['ok'] ? 'success' : 'error', $res['ok'] ? 'Vordruck für ' . (string)$e['helfer'] . ' an den Drucker geschickt.' : 'Nicht gedruckt: ' . $res['fehler']);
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
    'druckerUrl'   => einweisung_drucker_url(),
    'autoDruck'    => einweisung_auto_druck(),
]);
