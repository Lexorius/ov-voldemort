<?php
declare(strict_types=1);

/*
 * Belegliste aus dem Haushaltssystem: PDF einlesen, Zeilen bestehenden
 * Buchungen zuordnen oder als neue Buchung übernehmen.
 *   ?jahr=…      Haushaltsjahr (Vorgabe: das neueste mit Zeilen)
 *   ?zustand=…   offen (Vorgabe), zugeordnet, ausgeblendet, alle
 *   ?titel=…     nur dieser Titel / dieses Objekt
 *   ?q=…         Suche in Empfänger, Angaben, Nummer
 * Markierte Zeilen lassen sich an jede Buchung des Jahres hängen; mit Filter auch alle offenen Zeilen der Auswahl.
 */
$user = require_login();
if (!can('manage_budget')) {
    flash('error', 'Die Belegliste liest die Leitung ein.');
    redirect_route('budget');
}

$zustand = array_key_exists(get_str('zustand'), BELEGLISTE_ZUSTAND) ? get_str('zustand') : 'offen';
$filter = ['zustand' => $zustand, 'titel' => trim(get_str('titel')), 'q' => trim(get_str('q'))];
$hier = array_filter(['jahr' => get_int('jahr'), 'zustand' => $zustand === 'offen' ? '' : $zustand, 'titel' => $filter['titel'], 'q' => $filter['q'], 'seite' => get_int('seite')]);

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post_str('action') === 'einlesen') {
        $f = $_FILES['datei'] ?? null;
        if (!$f || (int)$f['error'] === UPLOAD_ERR_NO_FILE) {
            $errors[] = 'Bitte die Belegliste als PDF auswählen.';
        } elseif ((int)$f['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Die Datei konnte nicht hochgeladen werden (Fehlercode ' . (int)$f['error'] . ').';
        } elseif ((int)$f['size'] > min(upload_max_bytes(), BELEGLISTE_MAX_BYTES)) {
            $errors[] = 'Die Datei ist zu groß (höchstens ' . bytes_human(min(upload_max_bytes(), BELEGLISTE_MAX_BYTES)) . ').';
        } elseif (!is_uploaded_file((string)$f['tmp_name']) || (string)file_get_contents((string)$f['tmp_name'], false, null, 0, 5) !== '%PDF-') {
            $errors[] = 'Das ist kein PDF.';
        } else {
            // Die Datei wird nur gelesen und nicht aufbewahrt
            $erg = belegliste_einlesen((string)$f['tmp_name']);
            $errors = $erg['fehler'];
            if (!$errors) {
                flash('success', sprintf('Belegliste des Haushaltsjahres %d (Stand %s) eingelesen: %d neue %s, %d bekannt%s.',
                    $erg['jahr'], de_date($erg['stand']), $erg['neu'], $erg['neu'] === 1 ? 'Zeile' : 'Zeilen', $erg['gleich'] + $erg['status'],
                    $erg['status'] > 0 ? ' – bei ' . $erg['status'] . ' davon hat sich der Status geändert' : ''));
                redirect_route('belegliste', ['jahr' => $erg['jahr']]);
            }
        }
    } elseif (post_str('action') === 'markierte_weg') {
        // Die angehakten Zeilen in einem Zug „nicht übernehmen" – sie lassen sich wieder aufnehmen
        $markiert = array_values(array_filter(array_map('intval', (array)post('markiert', [])), static fn($i) => $i > 0));
        if (!$markiert) {
            flash('error', 'Bitte erst die Zeilen markieren, die nicht übernommen werden sollen.');
        } else {
            $erg = belegliste_uebernehmen(array_fill_keys($markiert, 'weg'), false, $user);
            flash($erg['ausgeblendet'] > 0 ? 'success' : 'info', sprintf('%d %s nicht übernommen. Unter „nicht übernommen" %s wieder aufnehmen.',
                $erg['ausgeblendet'], $erg['ausgeblendet'] === 1 ? 'Zeile' : 'Zeilen', $erg['ausgeblendet'] === 1 ? 'lässt sie sich' : 'lassen sie sich'));
        }
        redirect_route('belegliste', $hier);
    } elseif (in_array(post_str('action'), ['sammel', 'markierte'], true)) {
        // „markierte": die angehakten Zeilen; „sammel": alle offenen Zeilen der gefilterten Auswahl, auch über die Seite hinaus
        $markiert = post_str('action') === 'markierte' ? array_values(array_filter(array_map('intval', (array)post('markiert', [])), static fn($i) => $i > 0)) : null;
        if ($markiert === []) {
            flash('error', 'Bitte erst die Zeilen markieren, die zugeordnet werden sollen.');
        } elseif ($markiert === null && $filter['titel'] === '' && $filter['q'] === '') {
            // Nur mit Filter: sonst hinge mit einem Klick die ganze Liste an einer Buchung
            flash('error', 'Für eine Sammelbuchung bitte erst nach Titel/Objekt filtern oder suchen.');
        } elseif (!post_int('sammel_buchung')) {
            flash('error', 'Bitte die Buchung wählen, zu der die Zeilen gehören.');
        } else {
            $erg = belegliste_sammel_zuordnen(get_int('jahr') ?: (belegliste_jahre()[0] ?? 0), $markiert === null ? ['titel' => $filter['titel'], 'q' => $filter['q']] : [],
                (int)post_int('sammel_buchung'), $markiert);
            if (!$erg['buchung']) {
                flash('error', 'Diese Buchung gibt es in dem Haushaltsjahr nicht.');
            } else {
                flash($erg['zugeordnet'] > 0 ? 'success' : 'info', sprintf('%d %s (zusammen %s) der Buchung „%s" (%s) zugeordnet.%s', $erg['zugeordnet'], $erg['zugeordnet'] === 1 ? 'Zeile' : 'Zeilen',
                    money($erg['summe']), (string)$erg['buchung']['bezeichnung'], money((float)$erg['buchung']['betrag_brutto']),
                    $erg['andere_art'] > 0 ? ' ' . $erg['andere_art'] . ' blieben offen: Sie sind ' . ($erg['buchung']['art'] === 'ausgabe' ? 'Einnahmen, die Buchung ist eine Ausgabe.' : 'Ausgaben, die Buchung ist eine Einnahme.') : ''));
            }
        }
        redirect_route('belegliste', array_diff_key($hier, ['seite' => 1]));
    } elseif (post_int('zurueck')) {
        belegliste_zuruecksetzen((int)post_int('zurueck'));
        flash('success', 'Die Zeile ist wieder offen.');
        redirect_route('belegliste', $hier);
    } else {
        $ziele = post('ziel', []);
        $erg = belegliste_uebernehmen(is_array($ziele) ? $ziele : [], post_bool('rest_neu') === 1, $user);
        $teile = array_filter([
            $erg['neu'] > 0 ? $erg['neu'] . ($erg['neu'] === 1 ? ' Buchung angelegt' : ' Buchungen angelegt') : '',
            $erg['zugeordnet'] > 0 ? $erg['zugeordnet'] . ' zugeordnet' : '',
            $erg['ausgeblendet'] > 0 ? $erg['ausgeblendet'] . ' nicht übernommen' : '',
        ]);
        if ($teile) {
            flash('success', implode(', ', $teile) . '.');
        }
        foreach ($erg['fehler'] as $grund => $nummern) {
            flash('error', 'Beleg ' . implode(', ', $nummern) . ': ' . $grund);
        }
        if (!$teile && !$erg['fehler']) {
            flash('info', 'Es war nichts ausgewählt.');
        }
        redirect_route('belegliste', $hier);
    }
}

$jahre = belegliste_jahre();
$jahr = get_int('jahr') ?: ($jahre[0] ?? (int)date('Y'));
$alle = belegliste_query($jahr, $filter);
$blatt = seiten_blaettern(count($alle), get_int('seite') ?: 1, LISTE_JE_SEITE);
$zeilen = array_slice($alle, $blatt['offset'], $blatt['pro_seite']);
$offene = array_values(array_filter($zeilen, static fn($z) => $z['expense_id'] === null && (int)$z['ignoriert'] === 0));
$kandidaten = belegliste_kandidaten($offene, $jahr);
// Markierte Zeilen lassen sich immer zuordnen; „alle der Auswahl" nur bei offenen Zeilen und mit Filter
$alleDerAuswahl = $zustand === 'offen' && $alle && ($filter['titel'] !== '' || $filter['q'] !== '');

render('belegliste', [
    'title'      => 'Belegliste',
    'jahr'       => $jahr,
    'jahre'      => $jahre,
    'filter'     => $filter,
    'zahlen'     => belegliste_zahlen($jahr),
    'titelListe' => belegliste_titel($jahr),
    'zeilen'     => $zeilen,
    'kandidaten' => $kandidaten,
    'vorwahl'    => belegliste_vorwahl($offene, $kandidaten),
    'blatt'      => $blatt,
    'hier'       => $hier,
    'sammel'     => $offene ? [
        'alle'      => $alleDerAuswahl,
        'summe'     => $alleDerAuswahl ? round(array_sum(array_map('belegliste_buchungsbetrag', $alle)), 2) : 0.0,
        'buchungen' => db_all('SELECT id, art, datum, bezeichnung, betrag_brutto FROM expenses WHERE jahr = ? ORDER BY datum DESC, id DESC', [$jahr]),
    ] : null,
    'errors'     => $errors,
]);
