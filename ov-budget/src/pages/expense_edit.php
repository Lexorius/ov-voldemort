<?php
declare(strict_types=1);

$user = require_role('admin', 'leitung');

$id = get_int('id');
$expense = $id ? expense_find($id) : null;

// Beim Bearbeiten entscheidet der Datensatz, beim Anlegen die Adresszeile
// Beim Speichern steht die Art im Formular – sonst kämen Einnahmen nach dem Speichern bei den Ausgaben heraus
$art = buchungsart($expense['art'] ?? ($_SERVER['REQUEST_METHOD'] === 'POST' ? post_str('art', get_str('art', 'ausgabe')) : get_str('art', 'ausgabe')));

if ($id && !$expense) {
    http_response_code(404);
    render('error', ['title' => 'Nicht gefunden', 'message' => 'Diese Buchung gibt es nicht (mehr).']);
    return;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (post_str('action') === 'beleg_weg' && $expense) {
        $beleg = xfile_find(post_int('beleg_id'));
        // nur ein Beleg dieser Buchung
        if ($beleg && (int)$beleg['expense_id'] === (int)$expense['id']) {
            xfile_delete($beleg);
            flash('success', 'Beleg „' . (string)($beleg['titel'] ?: $beleg['orig_name']) . '" entfernt.');
        } else {
            flash('error', 'Diesen Beleg gibt es nicht (mehr).');
        }
        redirect(url('expense_edit', ['id' => (int)$expense['id']]) . '#belege');
    }
    // Zeilen der Belegliste aus dem Haushaltssystem an diese Buchung hängen oder wieder lösen
    if (post_str('action') === 'belegliste_dazu' && $expense) {
        $fehler = belegliste_verknuepfen((int)post_int('zeile'), $expense);
        flash($fehler === null ? 'success' : 'error', $fehler ?? 'Zeile der Belegliste verknüpft.');
        redirect(url('expense_edit', ['id' => (int)$expense['id']]) . '#belegliste');
    }
    if (post_str('action') === 'belegliste_weg' && $expense) {
        $zeile = (int)post_int('zeile');
        if ($zeile > 0 && (int)db_val('SELECT expense_id FROM belegliste_zeilen WHERE id = ?', [$zeile], 0) === (int)$expense['id']) {
            belegliste_zuruecksetzen($zeile);
            flash('success', 'Verknüpfung gelöst. Die Zeile ist in der Belegliste wieder offen.');
        }
        redirect(url('expense_edit', ['id' => (int)$expense['id']]) . '#belegliste');
    }
    if (post_str('action') === 'delete' && $expense) {
        // erst die Dateien von der Platte – die Zeilen nähme die Datenbank mit, die Dateien nicht
        xfile_delete_alle((int)$expense['id']);
        db_exec('DELETE FROM expenses WHERE id = ?', [$expense['id']]);
        audit($art . '.geloescht', 'expense', (int)$expense['id'], $expense['bezeichnung']);
        flash('success', 'Buchung gelöscht.');
        redirect_route('expenses', ['jahr' => $expense['jahr'], 'art' => $art]);
    }

    [$newId, $errors] = expense_save_from_post($expense, $user);
    if ($newId) {
        $wort = $art === 'einnahme' ? 'Einnahme' : 'Ausgabe';
        flash('success', $wort . ($expense ? ' gespeichert.' : ' erfasst.'));
        // Belege, die im Formular mitkamen, hängen jetzt an der Buchung
        if (upload_mitgeschickt('belege')) {
            [$anzahl, $belegFehler] = xfile_store_uploads((int)$newId, 'belege', post_str('beleg_titel'), $user);
            foreach ($belegFehler as $f) {
                flash('error', $f);
            }
            if ($anzahl > 0) {
                flash('success', ($anzahl === 1 ? 'Ein Beleg' : $anzahl . ' Belege') . ' angehängt.');
            }
            // Ging ein Beleg nicht durch, zurück in die Buchung – dort lässt er sich gleich noch einmal anhängen
            if ($belegFehler) {
                redirect(url('expense_edit', ['id' => (int)$newId]) . '#belege');
            }
        }
        $ziel = post_int('jahr') ?: (int)date('Y');
        // Vom Einsatz aus gebucht: dorthin zurück, die nächste Buchung trägt den Bezug wieder mit
        $zumEinsatz = post_str('zurueck') === 'einsatz' && post_int('einsatz_id') ? (int)post_int('einsatz_id') : 0;
        if (post_str('weiter') === '1') {
            flash('info', 'Nächste ' . $wort . ' eintragen.');
            redirect_route('expense_edit', ['jahr' => $ziel, 'art' => $art] + ($zumEinsatz ? ['einsatz_id' => $zumEinsatz] : []));
        }
        if ($zumEinsatz) {
            redirect(url('einsatz', ['id' => $zumEinsatz]) . '#geld');
        }
        redirect_route('expenses', ['jahr' => $ziel, 'art' => $art]);
    }
    if (upload_mitgeschickt('belege')) {
        $errors[] = 'Die ausgewählten Belege wurden noch nicht gespeichert – bitte nach dem Berichtigen noch einmal auswählen.';
    }
    $expense = array_merge($expense ?? [], $_POST, ['id' => $expense['id'] ?? null]);
}

if (!$expense) {
    $jahr = get_int('jahr') ?: haushaltsjahr();
    $expense = [
        'id' => null,
        'art' => $art,
        'jahr' => $jahr,
        // Bei einem vergangenen Haushaltsjahr nicht das heutige Datum vorschlagen
        'datum' => $jahr === (int)date('Y') ? date('Y-m-d') : $jahr . '-01-01',
        'bezeichnung' => '', 'beschreibung' => '',
        'kategorie_id' => null, 'fachgruppe_id' => null,
        'budget_id' => get_int('budget_id'), 'wish_id' => get_int('wish_id'),
        'event_id' => get_int('event_id'), 'einsatz_id' => null, 'bestellung_id' => get_int('bestellung_id'),
        'betrag_brutto' => '', 'betrag_netto' => '',
        'lieferant' => '', 'beleg_nr' => '', 'referenz' => '',
        'bezahlt_am' => null, 'ausgelegt_von' => get_int('ausgelegt_von'), 'ausgelegt_name' => '', 'weitergegeben_am' => null, 'erstattet_am' => null, 'notiz' => '',
        'status' => buchung_status(get_str('status', 'bezahlt')),
        'abgerechnet_am' => null, 'abgerechnet_betrag' => null, 'gestellt_am' => null, 'gestellt_betrag' => null,
        'gestellt_nr' => '', 'zugesagt_am' => null, 'zugesagt_betrag' => null,
    ];
    // Vom Einsatz aus angelegt: Bezug, Einsatznummer und – bei Einnahmen – Kostenträger und Kategorie stehen schon da
    $vomEinsatz = can('view_einsaetze') ? einsatz_find(get_int('einsatz_id')) : null;
    if ($vomEinsatz) {
        $expense = array_merge($expense, einsatz_buchung_vorgabe($vomEinsatz, $art, list_id_by_slug('einnahme_kategorie', 'einsatz')));
    }
    // Vorbelegung aus der Adresse, etwa „Verpflegung als geplante Ausgabe" von der Veranstaltung
    if (get_str('bezeichnung') !== '') {
        $expense['bezeichnung'] = mb_substr(get_str('bezeichnung'), 0, 200);
    }
    if (get_str('betrag') !== '') {
        $expense['betrag_brutto'] = round((float)str_replace(',', '.', get_str('betrag')), 2);
    }
    if (get_str('datum') !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', get_str('datum'))) {
        $expense['datum'] = get_str('datum');
        $expense['jahr'] = (int)substr(get_str('datum'), 0, 4);
    }
}

// Bezüge: gespeicherte Verknüpfungen, beim Anlegen aus Adresse oder Bestellung
$links = !empty($expense['id']) ? expense_links((int)$expense['id']) : ['wish' => [], 'vehicle' => []];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $links = ['wish' => array_map('intval', (array)($_POST['wishes'] ?? [])), 'vehicle' => array_map('intval', (array)($_POST['vehicles'] ?? []))];
} elseif (empty($expense['id'])) {
    if (get_int('wish_id')) {
        $links['wish'][] = (int)get_int('wish_id');
    }
    if (get_int('vehicle_id')) {
        $links['vehicle'][] = (int)get_int('vehicle_id');
    }
    $bestellung = get_int('bestellung_id') ? bestellung_find((int)get_int('bestellung_id')) : null;
    if ($bestellung) {
        $expense['bestellung_id'] = (int)$bestellung['id'];
        $expense['lieferant'] = (string)$bestellung['lieferant'];
        $expense['bezeichnung'] = 'Rechnung Bestellung ' . $bestellung['nummer'] . ' · ' . $bestellung['lieferant'];
        $expense['betrag_brutto'] = (float)$bestellung['summe'];
        $expense['referenz'] = (string)$bestellung['bestell_nr'];
        foreach (bestellung_wuensche((int)$bestellung['id']) as $w) {
            $links['wish'][] = (int)$w['id'];
            if ($w['vehicle_id']) {
                $links['vehicle'][] = (int)$w['vehicle_id'];
            }
            if (empty($expense['budget_id']) && $w['budget_id']) {
                $expense['budget_id'] = (int)$w['budget_id'];
            }
        }
    }
}
$links['wish'] = array_values(array_unique($links['wish']));
$links['vehicle'] = array_values(array_unique($links['vehicle']));
// Wünsche zur Auswahl: freigegeben, bestellt, beschafft – und alle schon verknüpften
$wunschIn = $links['wish'] ? ' OR w.id IN (' . implode(',', array_map('intval', $links['wish'])) . ')' : '';
$wort = $art === 'einnahme' ? 'Einnahme' : 'Ausgabe';
$stichtag = $art === 'ausgabe' ? budget_stichtag_info(budget_year((int)$expense['jahr'])['stichtag'] ?? null) : ['stichtag' => null, 'tage' => null, 'gesperrt' => false];

$belege = !empty($expense['id']) ? xfile_list((int)$expense['id']) : [];

render('expense_edit', [
    'belege'   => $belege,
    'listenzeilen' => !empty($expense['id']) ? belegliste_fuer_buchung((int)$expense['id']) : [],
    'listeOffen'   => !empty($expense['id']) ? belegliste_offene_fuer_buchung($expense) : [],
    'belegKi'  => function_exists('ki_fuer_dateien') ? ki_fuer_dateien('buchung', array_column($belege, 'id')) : ['ergebnisse' => [], 'auftraege' => []],
    'belegMaxMb' => (int)round(upload_max_bytes() / 1048576),
    'stichtag' => $stichtag,
    'title'   => $wort . ($expense['id'] ? ' bearbeiten' : ' erfassen'),
    'art'     => $art,
    'expense' => $expense,
    'errors'  => $errors,
    'budgets' => db_all('SELECT id, jahr, name FROM budgets WHERE is_active = 1 ORDER BY jahr DESC, name'),
    'wishes'  => db_all(
        "SELECT w.id, w.bezeichnung, w.netto_gesamt, st.slug AS status_slug, st.label AS status_label
         FROM wishes w LEFT JOIN list_items st ON st.id = w.status_id
         WHERE st.slug IN ('freigegeben','bestellt','beschafft')" . $wunschIn . "
         ORDER BY FIELD(st.slug,'bestellt','freigegeben','beschafft'), w.updated_at DESC LIMIT 300"
    ),
    'vehicles' => can('view_vehicles') ? db_all('SELECT id, bezeichnung, kennzeichen FROM vehicles WHERE is_active = 1 ORDER BY bezeichnung') : [],
    'bestellungen' => db_all(bestellung_select() . " WHERE b.status IN ('bestellt','geliefert')" . (!empty($expense['bestellung_id']) ? ' OR b.id = ' . (int)$expense['bestellung_id'] : '') . ' ORDER BY b.bestellt_am DESC'),
    'links'   => $links,
    'events'  => db_all('SELECT id, titel, beginn FROM events ORDER BY beginn DESC LIMIT 200'),
    'einsaetze' => can('view_einsaetze') ? einsatz_auswahl(!empty($expense['einsatz_id']) ? (int)$expense['einsatz_id'] : null) : [],
    // Kam die Buchung vom Einsatz, geht es nach dem Speichern dorthin zurück
    'zurueckEinsatz' => $_SERVER['REQUEST_METHOD'] === 'POST' ? post_str('zurueck') === 'einsatz' : (empty($expense['id']) && get_int('einsatz_id') > 0),
    // Helfer zur Auswahl – ein schon eingetragener bleibt wählbar, auch wenn sein Zugang ruht
    'helfer'  => $art === 'ausgabe' ? db_all('SELECT id, display_name FROM users WHERE is_active = 1 OR id = ? ORDER BY display_name', [(int)($expense['ausgelegt_von'] ?? 0)]) : [],
]);
