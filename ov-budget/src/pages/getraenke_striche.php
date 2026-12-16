<?php
declare(strict_types=1);

/** Strichliste: offene Striche je Person, neue Namen zuordnen, kassieren, NFC-Tags und QR-Code */
$user = require_login();
if (!can('manage_getraenke')) {
    flash('error', 'Die Strichliste führt die Leitung.');
    redirect_route('getraenke');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $anker = '';
    $person = strich_person_find(post_int('person_id'));
    $aktion = post_str('action');
    if ($aktion === 'person_neu') {
        $id = strich_person_zum_namen(post_str('name'), false);
        flash($id ? 'success' : 'error', $id ? strich_name_sauber(post_str('name')) . ' steht auf der Strichliste.' : 'Bitte einen Namen angeben.');
    } elseif ($aktion === 'strich') {
        $getraenk = getraenk_find(post_int('getraenk_id'));
        $anzahl = (int)post_int('anzahl');
        if ($person === null || $getraenk === null || $anzahl < 1 || $anzahl > STRICH_MAX_ANZAHL) {
            flash('error', 'Person, Getränk und eine Anzahl von 1 bis ' . STRICH_MAX_ANZAHL . ' angeben.');
        } else {
            strich_eintragen((int)$person['id'], $getraenk, $anzahl, bin2hex(random_bytes(16)), null, date('Y-m-d H:i:s'), $user);
            flash('success', sprintf('%s für %s bei %s.', $anzahl === 1 ? 'Ein Strich' : $anzahl . ' Striche', (string)$getraenk['name'], (string)$person['name']));
        }
    } elseif ($aktion === 'strich_weg') {
        $weg = strich_loeschen((int)post_int('id'));
        flash($weg ? 'success' : 'error', $weg ? 'Strich entfernt.' : 'Diesen offenen Strich gibt es nicht (mehr).');
        $anker = '#letzte';
    } elseif ($aktion === 'abholen') {
        try {
            $res = connector_getraenke_sync();
            flash($res['fehler'] ? 'warn' : 'success', sprintf('%d Meldung(en) geholt, %d übernommen%s.', $res['geholt'], $res['uebernommen'],
                $res['fehler'] ? ', ' . $res['fehler'] . ' unbrauchbar' : ''));
        } catch (Throwable $ex) {
            flash('error', 'Der Connector war nicht erreichbar: ' . $ex->getMessage());
        }
    } elseif ($aktion === 'liste_mailen') {
        try {
            mail_senden((string)setting('getraenke_kassenwart_mail', ''), 'Strichliste Getränke, Stand ' . date('d.m.Y'),
                "Hallo,\n\nim Anhang die offenen Beträge der Getränke-Strichliste.\n", '',
                [['name' => 'Strichliste-' . date('Y-m-d') . '.pdf', 'mime' => 'application/pdf', 'inhalt' => strich_pdf_gesamt(strich_personen(), strich_tabelle(strich_offen()))]]);
            flash('success', 'Gesamtliste an die Kasse verschickt.');
        } catch (Throwable $ex) {
            flash('error', 'Die Gesamtliste ging nicht hinaus: ' . $ex->getMessage());
        }
        $anker = '#abrechnung';
    } elseif (in_array($aktion, ['anfordern', 'alle_anfordern'], true) && ($konto = strich_konto()) === null) {
        flash('error', 'Erst das Vereinskonto eintragen (Verwaltung → Einstellungen → Getränke).');
    } elseif ($aktion === 'alle_anfordern') {
        $res = strich_alle_anfordern($konto);
        flash($res['fehler'] ? 'warn' : 'success', sprintf('%d E-Mail(s) verschickt%s.', $res['gesendet'], $res['fehler'] ? ' – nicht erreicht: ' . implode(' · ', $res['fehler']) : ''));
        $anker = '#abrechnung';
    } elseif ($person === null) {
        flash('error', 'Diese Person gibt es nicht (mehr).');
    } elseif ($aktion === 'bezahlt') {
        flash('success', sprintf('%s hat %s bezahlt.', (string)$person['name'], money(strich_bezahlt($person, (int)post_int('bis_id')))));
    } elseif ($aktion === 'uebernehmen') {
        strich_person_uebernehmen($person);
        flash('success', (string)$person['name'] . ' steht jetzt als eigene Person auf der Strichliste.');
    } elseif ($aktion === 'anfordern') {
        try {
            $raus = strich_anfordern($person, $konto);
            flash($raus ? 'success' : 'error', $raus ? (string)$person['name'] . ' hat die Abrechnung per E-Mail bekommen.' : 'Nichts verschickt: kein offener Betrag oder keine E-Mail-Adresse.');
        } catch (Throwable $ex) {
            flash('error', 'Die E-Mail ging nicht hinaus: ' . $ex->getMessage());
        }
    } elseif ($aktion === 'verknuepfen') {
        $f = strich_person_verknuepfen($person, post_str('ziel'));
        flash($f === null ? 'success' : 'error', $f ?? (string)$person['name'] . (post_str('ziel') !== '' ? ' ist verknüpft.' : ' ist nicht mehr verknüpft.'));
        $anker = '#abrechnung';
    } elseif ($aktion === 'zuordnen') {
        // p12 = Person der Strichliste, u12 = Benutzer, k12 = Kontakt
        $ziel = post_str('ziel');
        $f = preg_match('/^[uk]\d+$/D', $ziel) ? strich_person_verknuepfen($person, $ziel) : strich_person_zuordnen($person, strich_person_find((int)substr($ziel, 1)));
        flash($f === null ? 'success' : 'error', $f ?? '„' . (string)$person['name'] . '“ ist zugeordnet – künftige Striche landen gleich richtig.');
    } elseif ($aktion === 'person_loeschen') {
        $f = strich_person_delete($person);
        flash($f === null ? 'success' : 'error', $f ?? (string)$person['name'] . ' gelöscht.');
    }
    redirect(url('getraenke_striche') . $anker);
}

// Plätze mit Zugang beim Connector – derselbe wie beim QR-Code „ist leer"
$plaetze = [];
foreach (getraenke_lagerplaetze() as $p) {
    $c = trim((string)($p['getraenke_qr_token'] ?? '')) !== '' ? connector_find((int)($p['getraenke_qr_connector_id'] ?? 0)) : null;
    if ($c !== null) {
        $plaetze[(int)$p['id']] = $p + ['connector' => $c];
    }
}

render('getraenke_striche', [
    'title'     => 'Strichliste',
    'personen'  => strich_personen(),
    'stamm'     => strich_stamm(),
    'konto'     => strich_konto(),
    'mailBereit' => mail_eingerichtet(),
    'tabelle'   => strich_tabelle(strich_offen()),
    'getraenke' => getraenke_alle(false),
    'letzte'    => strich_letzte(),
    'plaetze'   => $plaetze,
    'platz'     => $plaetze[(int)get_int('standort_id')] ?? (reset($plaetze) ?: null),
    'abholbar'  => (bool)connector_liste('getraenke'),
]);
