<?php
declare(strict_types=1);

/*
 * Fahrzeuge, Fahrzeugakte und Instandsetzungsaufträge.
 *
 * Das Journal der Akte wird nur angehängt. Es gibt hier bewusst keine
 * Funktion zum Ändern oder Löschen eines Eintrags. Damit eine Änderung
 * an der Datenbank vorbei auffällt, trägt jeder Eintrag den Hash des
 * vorherigen: journal_verify() rechnet die Kette nach.
 */

/**
 * Womit ein Fahrzeug betankt wird. Die Schlüssel stehen in vehicles.kraftstoff;
 * leer heißt: nicht angegeben (Anhänger, Geräte ohne Motor, Elektrofahrzeuge).
 */
const FZ_TREIBSTOFFE = [
    'diesel'     => 'Diesel',
    'diesel_hvo' => 'Diesel HVO',
    'benzin'     => 'Benzin',
    'super'      => 'Super',
    'super_blei' => 'Super mit Bleizusatz',
    'e10'        => 'Super E10',
];

/** Gültiger Schlüssel einer Treibstoffart – sonst leer. Reine Funktion. */
function vehicle_treibstoff(mixed $key): string
{
    $key = trim((string)$key);
    return isset(FZ_TREIBSTOFFE[$key]) ? $key : '';
}

/** „Diesel HVO" – leer, wenn nichts angegeben ist. Reine Funktion. */
function vehicle_treibstoff_text(mixed $key): string
{
    return FZ_TREIBSTOFFE[vehicle_treibstoff($key)] ?? '';
}

/** Felder der Fahrzeugstammdaten, die eine Änderung ins Journal schreiben */
const FZ_JOURNAL_FELDER = [
    'bezeichnung'       => 'Bezeichnung',
    'funkrufname'       => 'Funkrufname',
    'issi'              => 'ISSI',
    'opta'              => 'OPTA',
    'ric'               => 'RIC',
    'kennzeichen'       => 'Kennzeichen',
    'kennung'           => 'Kennung',
    'typ_id'            => 'Art',
    'fachgruppe_id'     => 'Fachgruppe',
    'status_id'         => 'Status',
    'hersteller'        => 'Hersteller',
    'modell'            => 'Modell',
    'baujahr'           => 'Baujahr',
    'fahrgestellnummer' => 'Fahrgestellnummer',
    'erstzulassung'     => 'Erstzulassung',
    'km_stand'          => 'Kilometerstand',
    'betriebsstunden'   => 'Betriebsstunden',
    'sitzplaetze'       => 'Sitzplätze',
    'zuladung_kg'       => 'Zuladung (kg)',
    'kraftstoff'        => 'Treibstoff',
    'traeger_id'        => 'Steht auf / gezogen von',
    'hu_bis'            => 'HU gültig bis',
    'sp_bis'            => 'SP gültig bis',
    'uvv_bis'           => 'UVV gültig bis',
    'standort'          => 'Standort',
    'is_active'         => 'Im Dienst',
    'katalog'           => 'Im Ausstattungskatalog',
    'einweisung'        => 'Benötigt Einweisung',
];

function vehicle_find(int $id): ?array
{
    return db_row(
        'SELECT v.*, t.label AS typ_label, t.color AS typ_color, sp.name AS stellplatz_name, sp.typ AS stellplatz_typ,
                tr.bezeichnung AS traeger_bezeichnung, tr.kennzeichen AS traeger_kennzeichen, tr.standort_id AS traeger_standort_id, trsp.name AS traeger_stellplatz_name,
                (SELECT GROUP_CONCAT(l.bezeichnung ORDER BY l.bezeichnung SEPARATOR \' · \') FROM vehicles l WHERE l.traeger_id = v.id AND l.is_active = 1) AS ladung_namen,
                f.label AS fachgruppe_label,
                s.label AS status_label, s.color AS status_color, s.slug AS status_slug
         FROM vehicles v
         LEFT JOIN list_items t ON t.id = v.typ_id
         LEFT JOIN list_items f ON f.id = v.fachgruppe_id
         LEFT JOIN list_items s ON s.id = v.status_id
         LEFT JOIN standorte sp ON sp.id = v.standort_id
         LEFT JOIN vehicles tr ON tr.id = v.traeger_id
         LEFT JOIN standorte trsp ON trsp.id = tr.standort_id
         WHERE v.id = ?',
        [$id]
    );
}

/** Fahrzeugliste. $f: q, status_id, typ_id, fachgruppe_id, nur_aktive, mit_auftraegen */
/** Sortierungen der Fahrzeugliste: Schlüssel => Beschriftung */
function vehicle_sorts(): array
{
    return [
        'standard'    => 'Favoriten, dann Name',
        'name'        => 'Name (A–Z)',
        'name_ab'     => 'Name (Z–A)',
        'status'      => 'Status',
        'fachgruppe'  => 'Fachgruppe',
        'kennzeichen' => 'Kennzeichen',
        'frist'       => 'nächste Frist zuerst',
        'auftraege'   => 'offene Aufträge zuerst',
        'km'          => 'Kilometerstand',
        'fms'         => 'Funkstatus',
        'neu'         => 'zuletzt angelegt',
    ];
}

/**
 * ORDER BY zu einer Sortierung. Reine Funktion; unbekannte Schlüssel
 * fallen auf die Vorgabe zurück. Ausgemusterte stehen immer hinten.
 */
function vehicle_sort_sql(string $sort): string
{
    $vorne = 'v.is_active DESC, ';
    return $vorne . match ($sort) {
        'name'        => 'v.bezeichnung ASC',
        'name_ab'     => 'v.bezeichnung DESC',
        'status'      => 's.sort_order IS NULL, s.sort_order ASC, v.bezeichnung ASC',
        'fachgruppe'  => 'f.label IS NULL, f.label ASC, v.bezeichnung ASC',
        'kennzeichen' => "NULLIF(v.kennzeichen, '') IS NULL, v.kennzeichen ASC",
        'frist'       => 'naechste_frist ASC, v.bezeichnung ASC',
        'auftraege'   => 'offene_auftraege DESC, v.bezeichnung ASC',
        'km'          => 'v.km_stand IS NULL, v.km_stand DESC',
        'fms'         => 'v.fms_status IS NULL, v.fms_status ASC, v.bezeichnung ASC',
        'neu'         => 'v.id DESC',
        default       => 'favorit DESC, v.bezeichnung ASC',
    };
}

/**
 * Stempel für die Kachel: Text oder null. Reine Funktion.
 * Ausgemustert schlägt den Status – ein ausgemustertes Fahrzeug ist ohnehin weg.
 */
function vehicle_stamp(array $v): ?string
{
    if (!(int)($v['is_active'] ?? 1)) {
        return 'Ausgemustert';
    }
    $slug = (string)($v['status_slug'] ?? '');
    if ($slug === 'nicht-einsatzbereit') {
        return 'Nicht einsatzbereit';
    }
    if ($slug === 'wartung') {
        return 'In Wartung';
    }
    // Divera-Funkstatus 3, 4, 7, 8 heißt: gerade unterwegs im Einsatz
    $fms = isset($v['fms_status']) && $v['fms_status'] !== null && $v['fms_status'] !== '' ? (int)$v['fms_status'] : null;
    if ($slug === 'im-einsatz' || in_array($fms, [3, 4, 7, 8], true)) {
        return 'Im Einsatz';
    }
    if ($slug === 'bedingt') {
        return 'Bedingt einsatzbereit';
    }
    return null;
}

/** Farbe des Stempels als CSS-Zusatz: leer = rot, sonst stempel--gelb, stempel--blau, stempel--grau. Reine Funktion. */
function vehicle_stamp_class(array $v): string
{
    return match (vehicle_stamp($v)) {
        'Ausgemustert'          => 'stempel--grau',
        'Im Einsatz'            => 'stempel--blau',
        'Bedingt einsatzbereit' => 'stempel--gelb',
        default                 => '',
    };
}

/**
 * Jedem Fahrzeug mit Stellplatz den Pfad nachtragen ('stellplatz_pfad',
 * etwa „Halle 1 › Stellplatz 3"). $plaetze: alle Standorte. Reine Funktion.
 */
function vehicle_mit_stellplatz_pfad(array $fahrzeuge, array $plaetze): array
{
    foreach ($fahrzeuge as &$v) {
        $sid = (int)($v['standort_id'] ?? 0);
        $v['stellplatz_pfad'] = $sid > 0 && $plaetze ? standort_pfad($sid, $plaetze) : '';
        if ($v['stellplatz_pfad'] === '') {
            $v['stellplatz_pfad'] = (string)($v['stellplatz_name'] ?? '');
        }
        // Ohne eigenen Platz gilt der des Trägers – das Boot steht, wo sein Anhänger steht
        if ($v['stellplatz_pfad'] === '' && (int)($v['traeger_standort_id'] ?? 0) > 0) {
            $v['standort_id'] = (int)$v['traeger_standort_id'];
            $v['stellplatz_pfad'] = ($plaetze ? standort_pfad((int)$v['traeger_standort_id'], $plaetze) : (string)($v['traeger_stellplatz_name'] ?? '')) . ' (über ' . (string)($v['traeger_bezeichnung'] ?? 'Träger') . ')';
        }
    }
    unset($v);
    return $fahrzeuge;
}

/* ---------- Trägerfahrzeug: Boot auf Anhänger, Anhänger am Zugfahrzeug ---------- */

/** Nur ein anderes, vorhandenes Fahrzeug darf Träger sein – und keine Kette im Kreis (A auf B auf A). */
function vehicle_traeger_pruefen(?int $traegerId, int $eigeneId): ?int
{
    if (!$traegerId || $traegerId === $eigeneId) {
        return null;
    }
    $gesehen = [];
    $id = $traegerId;
    for ($i = 0; $i < 10 && $id > 0; $i++) {
        if ($id === $eigeneId || isset($gesehen[$id])) {
            return null;   // Kreis
        }
        $gesehen[$id] = true;
        $t = db_row('SELECT id, traeger_id FROM vehicles WHERE id = ?', [$id]);
        if (!$t) {
            return $i === 0 ? null : $traegerId;
        }
        $id = (int)($t['traeger_id'] ?? 0);
    }
    return $traegerId;
}

/** Fahrzeuge, die als Träger in Frage kommen: alle aktiven außer dem eigenen */
function vehicle_traeger_auswahl(int $eigeneId): array
{
    return array_values(array_filter(
        db_all('SELECT v.id, v.bezeichnung, v.kennzeichen, t.label AS typ_label FROM vehicles v LEFT JOIN list_items t ON t.id = v.typ_id WHERE v.is_active = 1 ORDER BY v.bezeichnung'),
        static fn($v) => (int)$v['id'] !== $eigeneId
    ));
}

/** Die Ladung eines Trägers: Boote, Geräte, Anhänger, die auf ihm stehen */
function vehicle_ladung(int $id): array
{
    return db_all('SELECT id, bezeichnung, funkrufname, kennzeichen, is_active FROM vehicles WHERE traeger_id = ? ORDER BY bezeichnung', [$id]);
}

/**
 * Zu einer Fahrzeugauswahl die Träger ergänzen: wer das Boot einplant, plant
 * den Anhänger mit. $zeilen: [id => ['bezeichnung', 'traeger_id', 'traeger_bezeichnung']].
 * Rückgabe: [alle ids, ergänzte Zeilen ['id', 'bezeichnung', 'wegen']]. Reine Funktion.
 */
function vehicle_traeger_ergaenzen(array $ids, array $zeilen): array
{
    $alle = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($i) => $i > 0)));
    $ergaenzt = [];
    $schutz = 0;
    for ($i = 0; $i < count($alle) && $schutz++ < 200; $i++) {
        $z = $zeilen[$alle[$i]] ?? null;
        $tr = (int)($z['traeger_id'] ?? 0);
        if ($tr > 0 && !in_array($tr, $alle, true)) {
            $alle[] = $tr;
            $ergaenzt[] = ['id' => $tr, 'bezeichnung' => (string)($z['traeger_bezeichnung'] ?? ('#' . $tr)), 'wegen' => (string)($z['bezeichnung'] ?? '')];
        }
    }
    return [$alle, $ergaenzt];
}

/** Dasselbe mit Blick in die Datenbank */
function vehicle_mit_traegern(array $ids): array
{
    $ids = array_values(array_filter(array_map('intval', $ids), static fn($i) => $i > 0));
    if (!$ids) {
        return [[], []];
    }
    $zeilen = [];
    // Zwei Runden reichen für Boot → Anhänger → Zugfahrzeug
    $suchen = $ids;
    for ($r = 0; $r < 3 && $suchen; $r++) {
        $platz = implode(',', array_fill(0, count($suchen), '?'));
        $neu = [];
        foreach (db_all("SELECT v.id, v.bezeichnung, v.traeger_id, tr.bezeichnung AS traeger_bezeichnung FROM vehicles v LEFT JOIN vehicles tr ON tr.id = v.traeger_id WHERE v.id IN ($platz)", $suchen) as $z) {
            $zeilen[(int)$z['id']] = $z;
            if ((int)($z['traeger_id'] ?? 0) > 0 && !isset($zeilen[(int)$z['traeger_id']])) {
                $neu[] = (int)$z['traeger_id'];
            }
        }
        $suchen = array_values(array_unique($neu));
    }
    return vehicle_traeger_ergaenzen($ids, $zeilen);
}

/** „auf FwA Boot · HN-TH 123" für ein Fahrzeug mit Träger – leer ohne. Reine Funktion. */
function vehicle_traeger_text(array $v): string
{
    if (empty($v['traeger_bezeichnung'])) {
        return '';
    }
    return 'auf ' . $v['traeger_bezeichnung'] . (!empty($v['traeger_kennzeichen']) ? ' · ' . $v['traeger_kennzeichen'] : '');
}

/** Kapazitäten einer Fahrzeugliste zusammenzählen. Reine Funktion. */
function vehicle_kapazitaet_summe(array $rows): array
{
    $out = ['fahrzeuge' => count($rows), 'personen' => 0, 'zuladung' => 0, 'ohne_personen' => 0, 'ohne_zuladung' => 0];
    foreach ($rows as $v) {
        if (($v['sitzplaetze'] ?? null) === null || $v['sitzplaetze'] === '') {
            $out['ohne_personen']++;
        } else {
            $out['personen'] += (int)$v['sitzplaetze'];
        }
        if (($v['zuladung_kg'] ?? null) === null || $v['zuladung_kg'] === '') {
            $out['ohne_zuladung']++;
        } else {
            $out['zuladung'] += (int)$v['zuladung_kg'];
        }
    }
    return $out;
}

/** Kapazitätsliste sortieren: personen, zuladung oder name. Reine Funktion. */
function vehicle_kapazitaet_sortieren(array $rows, string $sort): array
{
    usort($rows, static function ($a, $b) use ($sort) {
        return match ($sort) {
            'zuladung' => [(int)($b['zuladung_kg'] ?? -1), (string)$a['bezeichnung']] <=> [(int)($a['zuladung_kg'] ?? -1), (string)$b['bezeichnung']],
            'name'     => strcasecmp((string)$a['bezeichnung'], (string)$b['bezeichnung']),
            default    => [(int)($b['sitzplaetze'] ?? -1), (string)$a['bezeichnung']] <=> [(int)($a['sitzplaetze'] ?? -1), (string)$b['bezeichnung']],
        };
    });
    return $rows;
}

/** „9 Personen · 1.200 kg" für eine Zeile – leer ohne Angaben. Reine Funktion. */
function vehicle_kapazitaet_text(array $v): string
{
    $teile = [];
    if (($v['sitzplaetze'] ?? null) !== null && $v['sitzplaetze'] !== '') {
        $teile[] = (int)$v['sitzplaetze'] . ' Pers.';
    }
    if (($v['zuladung_kg'] ?? null) !== null && $v['zuladung_kg'] !== '') {
        $teile[] = number_format((int)$v['zuladung_kg'], 0, ',', '.') . ' kg';
    }
    return implode(' · ', $teile);
}

/** Fristen (vehicle_deadlines) als Plaketten – nur die auffälligen. Reine Funktion. */
function vehicle_frist_badges(array $liste): string
{
    $html = '';
    foreach ($liste as $f) {
        if (($f['status'] ?? 'ok') === 'ok') {
            continue;
        }
        $farbe = $f['status'] === 'abgelaufen' ? '#b91c1c' : '#a16207';
        $text = $f['label'] . ' ' . ($f['status'] === 'abgelaufen' ? 'abgelaufen' : 'bis ' . de_date($f['datum']));
        $html .= '<span class="badge" style="background:' . $farbe . '">' . e($text) . '</span>';
    }
    return $html;
}

/**
 * Standort von Hand setzen (vom Handy). Rückgabe: Fehlermeldung oder null.
 * $genauigkeit in Metern, wie der Browser sie meldet.
 */
function vehicle_position_set(array $vehicle, float $lat, float $lng, ?float $genauigkeit, array $user, string $titel = 'Standort gesetzt'): ?string
{
    if (abs($lat) > 90 || abs($lng) > 180 || ($lat === 0.0 && $lng === 0.0)) {
        return 'Die übermittelte Position ist unbrauchbar.';
    }
    $text = sprintf('%.5f, %.5f', $lat, $lng);
    db_update('vehicles', [
        'geo_lat'    => round($lat, 6),
        'geo_lng'    => round($lng, 6),
        'geo_at'     => date('Y-m-d H:i:s'),
        'geo_quelle' => 'mensch',
    ], 'id = ?', [(int)$vehicle['id']]);

    journal_add((int)$vehicle['id'], [
        'art'      => 'notiz',
        'titel'    => $titel,
        'text'     => 'Standort: ' . $text
            . ($genauigkeit !== null && $genauigkeit > 0 ? sprintf(' (±%d m)', (int)round($genauigkeit)) : ''),
        'feld'     => 'geo',
        'neu_wert' => $text,
    ], $user);
    audit('fahrzeug.standort', 'vehicle', (int)$vehicle['id'], $text);
    return null;
}

/** Fahrzeug-ids, die diese Person angeheftet hat */
function vehicle_favorites(int $userId): array
{
    return array_map(static fn($r) => (int)$r['vehicle_id'],
        db_all('SELECT vehicle_id FROM vehicle_favorites WHERE user_id = ?', [$userId]));
}

/** Anheften oder lösen. Rückgabe: true, wenn es jetzt angeheftet ist. */
function vehicle_favorite_toggle(int $userId, int $vehicleId): bool
{
    if (db_val('SELECT 1 FROM vehicle_favorites WHERE user_id = ? AND vehicle_id = ?', [$userId, $vehicleId])) {
        db_exec('DELETE FROM vehicle_favorites WHERE user_id = ? AND vehicle_id = ?', [$userId, $vehicleId]);
        return false;
    }
    db_exec('INSERT IGNORE INTO vehicle_favorites (user_id, vehicle_id) VALUES (?,?)', [$userId, $vehicleId]);
    return true;
}

function vehicle_is_favorite(int $userId, int $vehicleId): bool
{
    return (bool)db_val('SELECT 1 FROM vehicle_favorites WHERE user_id = ? AND vehicle_id = ?', [$userId, $vehicleId]);
}

function vehicle_query(array $f = []): array
{
    $w = [];
    $p = [];
    if (!empty($f['q'])) {
        $w[] = '(v.bezeichnung LIKE ? OR v.funkrufname LIKE ? OR v.kennzeichen LIKE ?'
            . ' OR v.kennung LIKE ? OR v.issi LIKE ? OR v.opta LIKE ? OR tr.kennzeichen LIKE ?)';
        $like = '%' . $f['q'] . '%';
        array_push($p, $like, $like, $like, $like, $like, $like, $like);
    }
    foreach (['status_id', 'typ_id', 'fachgruppe_id'] as $col) {
        if (!empty($f[$col])) {
            $w[] = 'v.' . $col . ' = ?';
            $p[] = (int)$f[$col];
        }
    }
    if (!empty($f['nur_aktive'])) {
        $w[] = 'v.is_active = 1';
    }
    // Kapazität: mindestens so viele Sitzplätze bzw. so viel Zuladung
    if (!empty($f['min_sitzplaetze'])) {
        $w[] = 'v.sitzplaetze >= ?';
        $p[] = (int)$f['min_sitzplaetze'];
    }
    if (!empty($f['min_zuladung'])) {
        $w[] = 'v.zuladung_kg >= ?';
        $p[] = (int)$f['min_zuladung'];
    }
    // Fahrzeuge an bestimmten Stell- und Lagerplätzen bzw. an irgendeinem
    if (!empty($f['standort_ids'])) {
        $ids = array_values(array_filter(array_map('intval', (array)$f['standort_ids'])));
        $w[] = 'v.standort_id IN (' . implode(',', array_fill(0, max(1, count($ids)), '?')) . ')';
        array_push($p, ...($ids ?: [0]));
    }
    if (!empty($f['mit_platz'])) {
        $w[] = 'v.standort_id IS NOT NULL';
    }
    if (!empty($f['nur_favoriten'])) {
        $w[] = 'EXISTS (SELECT 1 FROM vehicle_favorites vf2
                        WHERE vf2.vehicle_id = v.id AND vf2.user_id = ?)';
        $p[] = (int)$f['user_id'];
    }

    // Für die Sortierung nach Favoriten und nach der nächsten Frist
    $favUser = (int)($f['user_id'] ?? 0);
    $vorne = [$favUser];

    return db_all(
        'SELECT v.*, t.label AS typ_label, t.color AS typ_color, sp.name AS stellplatz_name, sp.typ AS stellplatz_typ,
                tr.bezeichnung AS traeger_bezeichnung, tr.kennzeichen AS traeger_kennzeichen, tr.standort_id AS traeger_standort_id, trsp.name AS traeger_stellplatz_name,
                (SELECT GROUP_CONCAT(l.bezeichnung ORDER BY l.bezeichnung SEPARATOR \' · \') FROM vehicles l WHERE l.traeger_id = v.id AND l.is_active = 1) AS ladung_namen,
                f.label AS fachgruppe_label,
                s.label AS status_label, s.color AS status_color, s.slug AS status_slug,
                (SELECT COUNT(*) FROM vehicle_favorites vf
                  WHERE vf.vehicle_id = v.id AND vf.user_id = ?) AS favorit,
                LEAST(COALESCE(v.hu_bis, \'9999-12-31\'),
                      COALESCE(v.sp_bis, \'9999-12-31\'),
                      COALESCE(v.uvv_bis, \'9999-12-31\')) AS naechste_frist,
                (SELECT COUNT(*) FROM vehicle_orders o
                  LEFT JOIN list_items os ON os.id = o.status_id
                 WHERE o.vehicle_id = v.id AND COALESCE(os.is_final,0) = 0) AS offene_auftraege
         FROM vehicles v
         LEFT JOIN list_items t ON t.id = v.typ_id
         LEFT JOIN list_items f ON f.id = v.fachgruppe_id
         LEFT JOIN list_items s ON s.id = v.status_id
         LEFT JOIN standorte sp ON sp.id = v.standort_id
         LEFT JOIN vehicles tr ON tr.id = v.traeger_id
         LEFT JOIN standorte trsp ON trsp.id = tr.standort_id'
        . ($w ? ' WHERE ' . implode(' AND ', $w) : '')
        . ' ORDER BY ' . vehicle_sort_sql((string)($f['sort'] ?? 'standard')),
        array_merge($vorne, $p)
    );
}

function vehicle_by_stein(string $assetId): ?array
{
    return $assetId === '' ? null : db_row('SELECT * FROM vehicles WHERE stein_asset_id = ?', [$assetId]);
}

function vehicle_extra_fields(): array
{
    return extra_fields('fahrzeug_extra_felder');
}

/**
 * Fristen eines Fahrzeugs bewerten: [['feld','label','datum','tage','status'], ...]
 * status: 'abgelaufen', 'bald' oder 'ok'. Ohne Datenbank, damit leicht prüfbar.
 */
function vehicle_deadlines(array $v, int $warnTage = 30, ?string $heute = null): array
{
    $heute ??= date('Y-m-d');
    $out = [];
    foreach (['hu_bis' => 'HU', 'sp_bis' => 'SP', 'uvv_bis' => 'UVV'] as $feld => $label) {
        $datum = $v[$feld] ?? null;
        if (!$datum) {
            continue;
        }
        $tage = (int)floor((strtotime((string)$datum) - strtotime($heute)) / 86400);
        $out[] = [
            'feld'   => $feld,
            'label'  => $label,
            'datum'  => (string)$datum,
            'tage'   => $tage,
            'status' => $tage < 0 ? 'abgelaufen' : ($tage <= $warnTage ? 'bald' : 'ok'),
        ];
    }
    return $out;
}

/* ==================================================================== *
 * Journal
 * ==================================================================== */

/** Hash einer Journalzeile – Grundlage der Kette */
function journal_hash(array $e, string $prev): string
{
    return hash('sha256', implode('|', [
        $prev,
        (int)$e['vehicle_id'],
        (string)$e['created_at'],
        (string)($e['user_id'] ?? ''),
        (string)($e['autor'] ?? ''),
        (string)($e['quelle'] ?? 'mensch'),
        (string)($e['art'] ?? ''),
        (string)($e['titel'] ?? ''),
        (string)($e['text'] ?? ''),
        (string)($e['feld'] ?? ''),
        (string)($e['alt_wert'] ?? ''),
        (string)($e['neu_wert'] ?? ''),
        (string)($e['ref_typ'] ?? ''),
        (string)($e['ref_id'] ?? ''),
    ]));
}

/**
 * Eintrag anhängen. Gibt die id zurück.
 * $e: art, titel, text, feld, alt_wert, neu_wert, ref_typ, ref_id, quelle
 */
function journal_add(int $vehicleId, array $e, ?array $user = null): int
{
    // Einträge aus dem Abgleich haben keinen Benutzer
    if ($user === null && ($e['quelle'] ?? 'mensch') === 'mensch') {
        $user = current_user();
    }

    $eintrag = [
        'vehicle_id' => $vehicleId,
        'created_at' => date('Y-m-d H:i:s'),
        'user_id'    => $user['id'] ?? null,
        'autor'      => mb_substr((string)($e['autor'] ?? ($user['display_name'] ?? $user['username'] ?? '')), 0, 150),
        'quelle'     => in_array($e['quelle'] ?? '', ['stein', 'divera', 'system'], true) ? $e['quelle'] : 'mensch',
        'art'        => mb_substr((string)($e['art'] ?? 'notiz'), 0, 40),
        'titel'      => mb_substr((string)($e['titel'] ?? ''), 0, 200),
        'text'       => (string)($e['text'] ?? ''),
        'feld'       => mb_substr((string)($e['feld'] ?? ''), 0, 60),
        'alt_wert'   => mb_substr((string)($e['alt_wert'] ?? ''), 0, 255),
        'neu_wert'   => mb_substr((string)($e['neu_wert'] ?? ''), 0, 255),
        'ref_typ'    => mb_substr((string)($e['ref_typ'] ?? ''), 0, 20),
        'ref_id'     => $e['ref_id'] ?? null,
    ];

    // Lesen des Vorgängers und Schreiben dürfen nicht von einem zweiten Abruf
    // unterbrochen werden – sonst zeigen zwei Einträge auf denselben Vorgänger
    // und die Prüfung meldet eine Manipulation, die es nicht gab.
    $sperre = 'ovb_journal_' . $vehicleId;
    db_lock($sperre, 10);
    try {
        $prev = (string)db_val(
            'SELECT hash FROM vehicle_journal WHERE vehicle_id = ? ORDER BY id DESC LIMIT 1',
            [$vehicleId],
            ''
        );
        $eintrag['prev_hash'] = $prev;
        $eintrag['hash'] = journal_hash($eintrag, $prev);
        return db_insert('vehicle_journal', $eintrag);
    } finally {
        db_unlock($sperre);
    }
}

/** Änderungen an Stammdaten ins Journal schreiben */
function journal_changes(int $vehicleId, array $alt, array $neu, ?array $user = null, string $quelle = 'mensch'): int
{
    $n = 0;
    foreach (FZ_JOURNAL_FELDER as $feld => $label) {
        if (!array_key_exists($feld, $neu)) {
            continue;
        }
        $a = vehicle_field_text($feld, $alt[$feld] ?? null);
        $b = vehicle_field_text($feld, $neu[$feld]);
        if ($a === $b) {
            continue;
        }
        journal_add($vehicleId, [
            'art'      => 'stammdaten',
            'titel'    => $label . ' geändert',
            'feld'     => $feld,
            'alt_wert' => $a,
            'neu_wert' => $b,
            'quelle'   => $quelle,
        ], $user);
        $n++;
    }
    return $n;
}

/** Feldwert lesbar machen (Listen-IDs, Ja/Nein, Datum) */
function vehicle_field_text(string $feld, mixed $wert): string
{
    if ($wert === null || $wert === '') {
        return '';
    }
    if ($feld === 'traeger_id') {
        $t = db_row('SELECT bezeichnung FROM vehicles WHERE id = ?', [(int)$wert]);
        return $t ? (string)$t['bezeichnung'] : '#' . (int)$wert;
    }
    if (str_ends_with($feld, '_id')) {
        return list_label((int)$wert, '');
    }
    if (in_array($feld, ['is_active', 'katalog', 'einweisung'], true)) {
        return $wert ? 'ja' : 'nein';
    }
    if ($feld === 'kraftstoff') {
        return vehicle_treibstoff_text($wert) ?: trim((string)$wert);
    }
    if (in_array($feld, ['erstzulassung', 'hu_bis', 'sp_bis', 'uvv_bis'], true)) {
        return de_date((string)$wert);
    }
    return trim((string)$wert);
}

function journal_query(int $vehicleId, array $f = []): array
{
    $w = ['j.vehicle_id = ?'];
    $p = [$vehicleId];
    if (!empty($f['art'])) {
        $w[] = 'j.art = ?';
        $p[] = $f['art'];
    }
    if (!empty($f['ref_typ'])) {
        $w[] = 'j.ref_typ = ? AND j.ref_id = ?';
        array_push($p, $f['ref_typ'], (int)($f['ref_id'] ?? 0));
    }
    $sql = 'SELECT j.*, u.display_name AS benutzer
            FROM vehicle_journal j
            LEFT JOIN users u ON u.id = j.user_id
            WHERE ' . implode(' AND ', $w) . ' ORDER BY j.id DESC';
    if (!empty($f['limit'])) {
        $sql .= ' LIMIT ' . (int)$f['limit'];
    }
    return db_all($sql, $p);
}

/**
 * Die Hash-Kette nachrechnen.
 * Rückgabe: ['ok' => bool, 'geprueft' => int, 'fehler' => [['id','grund'], ...]]
 * Reine Funktion – bekommt die Einträge aufsteigend übergeben.
 */
function journal_check_chain(array $eintraege): array
{
    $prev = '';
    $fehler = [];
    foreach ($eintraege as $e) {
        if ((string)$e['prev_hash'] !== $prev) {
            $fehler[] = ['id' => (int)$e['id'], 'grund' => 'Verkettung stimmt nicht – es fehlt ein Eintrag davor.'];
        }
        $soll = journal_hash($e, (string)$e['prev_hash']);
        if (!hash_equals((string)$e['hash'], $soll)) {
            $fehler[] = ['id' => (int)$e['id'], 'grund' => 'Inhalt passt nicht zur Prüfsumme – der Eintrag wurde verändert.'];
        }
        $prev = (string)$e['hash'];
    }
    return ['ok' => $fehler === [], 'geprueft' => count($eintraege), 'fehler' => $fehler];
}

function journal_verify(int $vehicleId): array
{
    return journal_check_chain(
        db_all('SELECT * FROM vehicle_journal WHERE vehicle_id = ? ORDER BY id', [$vehicleId])
    );
}

/* ==================================================================== *
 * Fahrzeug speichern
 * ==================================================================== */

/** Fahrzeug aus dem Formular speichern. Gibt [id, fehler[]] zurück. */
/** Nur einen vorhandenen, aktiven Platz annehmen – sonst keinen */
/** Das gewählte taktische Zeichen – nur, wenn es das Symbol in der Bibliothek gibt */
function vehicle_symbol_pruefen(?int $id): ?int
{
    if (!$id || !function_exists('karten_symbol_find')) {
        return null;
    }
    return karten_symbol_find($id) ? $id : null;
}

function vehicle_stellplatz_pruefen(?int $id): ?int
{
    if (!$id || !function_exists('standort_find')) {
        return null;
    }
    $s = standort_find($id);
    return $s && (int)$s['is_active'] === 1 ? (int)$s['id'] : null;
}

function vehicle_save_from_post(?array $existing, array $user): array
{
    $errors = [];
    $bezeichnung = trim(post_str('bezeichnung'));
    if ($bezeichnung === '') {
        $errors[] = 'Bitte eine Bezeichnung angeben, zum Beispiel „GKW 1".';
    }

    $data = [
        'bezeichnung'       => mb_substr($bezeichnung, 0, 150),
        'funkrufname'       => mb_substr(post_str('funkrufname'), 0, 80),
        'issi'              => mb_substr(post_str('issi'), 0, 80),
        'opta'              => mb_substr(post_str('opta'), 0, 60),
        'ric'               => mb_substr(post_str('ric'), 0, 30),
        'kennzeichen'       => mb_substr(post_str('kennzeichen'), 0, 20),
        'kennung'           => mb_substr(post_str('kennung'), 0, 40),
        'typ_id'            => post_int('typ_id'),
        'fachgruppe_id'     => post_int('fachgruppe_id'),
        'status_id'         => post_int('status_id') ?: list_default_id('fahrzeug_status'),
        'hersteller'        => mb_substr(post_str('hersteller'), 0, 80),
        'modell'            => mb_substr(post_str('modell'), 0, 80),
        'baujahr'           => post_int('baujahr') ?: null,
        'fahrgestellnummer' => mb_substr(post_str('fahrgestellnummer'), 0, 40),
        'erstzulassung'     => post_date('erstzulassung'),
        'km_stand'          => post_int('km_stand'),
        'betriebsstunden'   => post_int('betriebsstunden'),
        'sitzplaetze'       => post_int('sitzplaetze'),
        'zuladung_kg'       => post_int('zuladung_kg'),
        'kraftstoff'        => vehicle_treibstoff(post_str('kraftstoff')),
        'traeger_id'        => vehicle_traeger_pruefen(post_int('traeger_id'), $existing ? (int)$existing['id'] : 0),
        'hu_bis'            => post_date('hu_bis'),
        'sp_bis'            => post_date('sp_bis'),
        'uvv_bis'           => post_date('uvv_bis'),
        'standort'          => mb_substr(post_str('standort'), 0, 150),
        'standort_id'       => vehicle_stellplatz_pruefen(post_int('standort_id')),
        'symbol_id'         => vehicle_symbol_pruefen(post_int('symbol_id')),
        'notiz'             => post_str('notiz'),
        'extra'             => extra_from_post(vehicle_extra_fields()),
        'katalog'           => post_bool('katalog'),
        'einweisung'        => post_bool('einweisung'),
        'is_active'         => post_bool('is_active'),
    ];
    $data['ausgemustert_am'] = $data['is_active'] ? null : (post_date('ausgemustert_am') ?: date('Y-m-d'));

    if ($errors) {
        return [null, $errors];
    }

    if ($existing) {
        db_update('vehicles', $data, 'id = ?', [$existing['id']]);
        $id = (int)$existing['id'];
        journal_changes($id, $existing, $data, $user);
        audit('fahrzeug.bearbeitet', 'vehicle', $id, $data['bezeichnung']);
    } else {
        $data['created_by'] = (int)$user['id'];
        $id = db_insert('vehicles', $data);
        journal_add($id, [
            'art'   => 'anlage',
            'titel' => 'Fahrzeugakte angelegt',
            'text'  => $data['bezeichnung'] . ($data['kennzeichen'] ? ' · ' . $data['kennzeichen'] : ''),
        ], $user);
        audit('fahrzeug.angelegt', 'vehicle', $id, $data['bezeichnung']);
    }

    return [$id, []];
}

/* ==================================================================== *
 * Instandsetzungsaufträge
 * ==================================================================== */

/**
 * Darf diese Person den Auftrag bearbeiten? Die Leitung immer; wer melden
 * darf, nur solange der Auftrag nicht abgeschlossen ist – ein erledigter
 * Auftrag ist Teil der Akte und bleibt, wie er war. Reine Funktion bis auf can().
 */
function order_editable(array $order): bool
{
    if (can('manage_vehicles')) {
        return true;
    }
    return can('report_vehicle') && (int)($order['status_final'] ?? 0) !== 1;
}

function order_find(int $id): ?array
{
    return db_row(
        'SELECT o.*, v.bezeichnung AS fahrzeug, v.kennzeichen,
                a.label AS art_label, a.color AS art_color,
                p.label AS prio_label, p.color AS prio_color, p.weight AS prio_weight,
                s.label AS status_label, s.color AS status_color, s.slug AS status_slug, s.is_final AS status_final,
                u.display_name AS ersteller
         FROM vehicle_orders o
         JOIN vehicles v ON v.id = o.vehicle_id
         LEFT JOIN list_items a ON a.id = o.art_id
         LEFT JOIN list_items p ON p.id = o.prioritaet_id
         LEFT JOIN list_items s ON s.id = o.status_id
         LEFT JOIN users u ON u.id = o.created_by
         WHERE o.id = ?',
        [$id]
    );
}

/** Aufträge. $f: vehicle_id, offen, status_id, limit */
function order_query(array $f = []): array
{
    $w = [];
    $p = [];
    if (!empty($f['vehicle_id'])) {
        $w[] = 'o.vehicle_id = ?';
        $p[] = (int)$f['vehicle_id'];
    }
    if (!empty($f['status_id'])) {
        $w[] = 'o.status_id = ?';
        $p[] = (int)$f['status_id'];
    }
    if (!empty($f['offen'])) {
        $w[] = 'COALESCE(s.is_final, 0) = 0';
    }
    if (!empty($f['q'])) {
        $w[] = '(o.titel LIKE ? OR o.nummer LIKE ? OR o.thw_nummer LIKE ? OR o.auftragsnummer LIKE ?'
            . ' OR o.werkstatt LIKE ?)';
        $like = '%' . $f['q'] . '%';
        array_push($p, $like, $like, $like, $like, $like);
    }
    $sql = 'SELECT o.*, v.bezeichnung AS fahrzeug, v.kennzeichen,
                   (SELECT COUNT(*) FROM vehicle_files f
                     WHERE f.order_id = o.id AND f.art = \'bild\') AS fotos,
                   (SELECT COUNT(*) FROM vehicle_files f
                     WHERE f.order_id = o.id AND f.art = \'dokument\') AS dokumente,
                   a.label AS art_label, a.color AS art_color,
                   p.label AS prio_label, p.color AS prio_color, p.weight AS prio_weight,
                   s.label AS status_label, s.color AS status_color, s.is_final AS status_final
            FROM vehicle_orders o
            JOIN vehicles v ON v.id = o.vehicle_id
            LEFT JOIN list_items a ON a.id = o.art_id
            LEFT JOIN list_items p ON p.id = o.prioritaet_id
            LEFT JOIN list_items s ON s.id = o.status_id'
        . ($w ? ' WHERE ' . implode(' AND ', $w) : '')
        . ' ORDER BY COALESCE(s.is_final,0), p.weight DESC, o.gemeldet_am DESC, o.id DESC';
    if (!empty($f['limit'])) {
        $sql .= ' LIMIT ' . (int)$f['limit'];
    }
    return db_all($sql, $p);
}

/** Fortlaufende Auftragsnummer, z. B. 2026-0007 */
function order_next_number(?string $jahr = null): string
{
    $jahr ??= date('Y');
    $max = (string)db_val(
        'SELECT MAX(nummer) FROM vehicle_orders WHERE nummer LIKE ?',
        [$jahr . '-%'],
        ''
    );
    $lfd = $max !== '' ? (int)substr($max, 5) + 1 : 1;
    return sprintf('%s-%04d', $jahr, $lfd);
}

/** Auftrag anlegen oder ändern. Gibt [id, fehler[]] zurück. */
function order_save_from_post(?array $existing, array $vehicle, array $user): array
{
    $errors = [];
    $titel = trim(post_str('titel'));
    if ($titel === '') {
        $errors[] = 'Bitte kurz beschreiben, worum es geht.';
    }

    $data = [
        'titel'         => mb_substr($titel, 0, 200),
        'beschreibung'  => post_str('beschreibung'),
        'art_id'        => post_int('art_id') ?: list_default_id('auftrag_art'),
        'prioritaet_id' => post_int('prioritaet_id') ?: list_default_id('auftrag_prioritaet'),
        'werkstatt'     => mb_substr(post_str('werkstatt'), 0, 150),
        'auftragsnummer' => mb_substr(post_str('auftragsnummer'), 0, 60),
        'thw_nummer'    => mb_substr(trim(post_str('thw_nummer')), 0, 60),
        'gemeldet_von'  => mb_substr(post_str('gemeldet_von') ?: (string)($user['display_name'] ?: $user['username']), 0, 150),
        'gemeldet_am'   => post_date('gemeldet_am') ?: date('Y-m-d'),
        'faellig_am'    => post_date('faellig_am'),
        'km_stand'      => post_int('km_stand'),
        'kosten_geschaetzt' => post_dec('kosten_geschaetzt') ?: null,
        'ausfall'       => post_bool('ausfall'),
    ];
    if (can('manage_vehicles')) {
        $data['kosten_netto'] = post_dec('kosten_netto') ?: null;
    }

    if ($errors) {
        return [null, $errors];
    }

    if ($existing) {
        db_update('vehicle_orders', $data, 'id = ?', [$existing['id']]);
        $id = (int)$existing['id'];
        if (trim((string)($existing['thw_nummer'] ?? '')) !== trim($data['thw_nummer'])) {
            journal_add((int)$vehicle['id'], [
                'art'      => 'auftrag',
                'titel'    => 'Nummer der THW-Verwaltung ' . ($data['thw_nummer'] !== '' ? 'gesetzt' : 'entfernt'),
                'text'     => $data['thw_nummer'] !== '' ? $data['thw_nummer'] : (string)$existing['thw_nummer'],
                'alt_wert' => (string)($existing['thw_nummer'] ?? ''),
                'neu_wert' => $data['thw_nummer'],
                'ref_typ'  => 'auftrag',
                'ref_id'   => (int)$existing['id'],
            ], $user);
        }
        journal_add((int)$vehicle['id'], [
            'art'     => 'auftrag',
            'titel'   => 'Auftrag ' . $existing['nummer'] . ' bearbeitet',
            'text'    => $data['titel'],
            'ref_typ' => 'auftrag',
            'ref_id'  => $id,
        ], $user);
        audit('auftrag.bearbeitet', 'vehicle_order', $id, $data['titel']);
    } else {
        $data['vehicle_id'] = (int)$vehicle['id'];
        $data['nummer']     = order_next_number();
        $data['status_id']  = list_default_id('auftrag_status');
        $data['created_by'] = (int)$user['id'];
        $id = db_insert('vehicle_orders', $data);
        journal_add((int)$vehicle['id'], [
            'art'     => 'auftrag',
            'titel'   => 'Auftrag ' . $data['nummer'] . ' angelegt: ' . $data['titel'],
            'text'    => $data['beschreibung'],
            'neu_wert' => list_label($data['art_id'], ''),
            'ref_typ' => 'auftrag',
            'ref_id'  => $id,
        ], $user);
        audit('auftrag.angelegt', 'vehicle_order', $id, $data['titel']);
        $empfaenger = array_diff(notify_leitung(), [(int)$user['id']]);
        $wer = sprintf('%s · gemeldet von %s', (string)$vehicle['bezeichnung'], $data['gemeldet_von']);
        notify_queue($empfaenger, 'auftrag_neu', 'Neue Meldung: ' . $data['titel'], $wer,
            '?p=vehicle_order&id=' . $id);
        if (!empty($data['ausfall'])) {
            notify_queue($empfaenger, 'fahrzeug_ausfall',
                'Fahrzeug steht still: ' . (string)$vehicle['bezeichnung'],
                $data['titel'], '?p=vehicle_order&id=' . $id);
        }
    }

    return [$id, []];
}

/**
 * Status eines Auftrags ändern; schreibt den Schritt ins Journal.
 * Gibt eine Fehlermeldung zurück oder null.
 */
function order_set_status(array $order, int $statusId, string $bemerkung, array $user): ?string
{
    $status = list_item($statusId);
    if (!$status || $status['list_key'] !== 'auftrag_status') {
        return 'Unbekannter Status.';
    }
    $data = ['status_id' => $statusId];
    if ((int)$status['is_final'] === 1 && !$order['erledigt_am']) {
        $data['erledigt_am'] = date('Y-m-d');
    }
    if ((int)$status['is_final'] === 0) {
        $data['erledigt_am'] = null;
    }
    db_update('vehicle_orders', $data, 'id = ?', [(int)$order['id']]);

    journal_add((int)$order['vehicle_id'], [
        'art'      => 'auftrag',
        'titel'    => 'Auftrag ' . $order['nummer'] . ': ' . $status['label'],
        'text'     => $bemerkung,
        'feld'     => 'status',
        'alt_wert' => (string)($order['status_label'] ?? ''),
        'neu_wert' => (string)$status['label'],
        'ref_typ'  => 'auftrag',
        'ref_id'   => (int)$order['id'],
    ], $user);
    audit('auftrag.status', 'vehicle_order', (int)$order['id'], $status['label']);
    return null;
}

/* ==================================================================== */
/* Mehrere Fahrzeuge auf einmal (Sammelaktionen der Fahrzeugliste)      */
/* ==================================================================== */

/** Ja/Nein-Merkmale, die sich für mehrere Fahrzeuge auf einmal setzen lassen */
const FZ_SAMMEL_MERKMALE = ['katalog', 'einweisung'];
/** Filter der Fahrzeugliste, die nach einer Sammelaktion erhalten bleiben */
const FZ_LISTEN_FILTER = ['q', 'status_id', 'typ_id', 'fachgruppe_id', 'alle', 'favoriten'];

/**
 * Ein Ja/Nein-Merkmal an mehreren Fahrzeugen setzen. Geschrieben wird nur, wo sich etwas ändert –
 * dann mit Eintrag im Journal, wie beim Speichern der Akte. Rückgabe: Zahl der geänderten Fahrzeuge.
 */
function vehicle_merkmal_setzen(array $ids, string $feld, bool $an, array $user): int
{
    $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn($i) => $i > 0)));
    if (!$ids || !in_array($feld, FZ_SAMMEL_MERKMALE, true)) {
        return 0;
    }
    $wert = $an ? 1 : 0;
    $n = 0;
    foreach (db_all("SELECT id, bezeichnung, $feld FROM vehicles WHERE id IN (" . implode(',', $ids) . ')') as $v) {
        if ((int)$v[$feld] === $wert) {
            continue;
        }
        db_update('vehicles', [$feld => $wert], 'id = ?', [(int)$v['id']]);
        journal_changes((int)$v['id'], $v, [$feld => $wert], $user);
        $n++;
    }
    if ($n > 0) {
        audit('fahrzeug.merkmal', 'vehicle', null, sprintf('%s %s bei %d Fahrzeug(en)', FZ_JOURNAL_FELDER[$feld] ?? $feld, $an ? 'gesetzt' : 'entfernt', $n));
    }
    return $n;
}

/**
 * Fahrzeuge zusätzlich in eine Veranstaltung ('veranstaltung') oder einen Termin ('termin') einplanen.
 * Was dort schon eingeplant ist, bleibt; wer ein Boot einplant, plant den Anhänger mit – wie im Formular.
 * Rückgabe: ['neu' => neu eingeplante Nummern, 'traeger' => [['bezeichnung', 'wegen'], …]]
 */
function vehicle_einplanen(array $ids, string $ziel, int $zielId): array
{
    [$alle, $traeger] = vehicle_mit_traegern($ids);
    $bisher = array_map('intval', array_column($ziel === 'termin' ? kalender_fahrzeuge($zielId) : event_fahrzeuge($zielId), 'id'));
    $neu = array_values(array_diff(array_map('intval', $alle), $bisher));
    if ($neu) {
        $ziel === 'termin' ? kalender_fahrzeuge_setzen($zielId, array_merge($bisher, $neu)) : event_fahrzeuge_setzen($zielId, array_merge($bisher, $neu));
        audit('fahrzeug.eingeplant', $ziel === 'termin' ? 'calendar' : 'event', $zielId, count($neu) . ' Fahrzeug(e) aus der Fahrzeugliste');
    }
    return ['neu' => $neu, 'traeger' => $traeger];
}

/**
 * Die Sammelaktion aus der Fahrzeugliste ausführen: fz[] sind die markierten Fahrzeuge, „was" die Aktion.
 * Jede Aktion prüft ihr eigenes Recht. Rückgabe: Meldungen [[Art, Text], …] für die Anzeige.
 */
function vehicle_sammel_aus_post(array $user): array
{
    $ids = array_values(array_unique(array_filter(array_map('intval', (array)post('fz', [])), static fn($i) => $i > 0)));
    // nur, was es wirklich gibt – die Nummern kommen aus dem Formular
    $ids = $ids ? array_map('intval', array_column(db_all('SELECT id FROM vehicles WHERE id IN (' . implode(',', $ids) . ') ORDER BY id'), 'id')) : [];
    if (!$ids) {
        return [['error', 'Bitte erst Fahrzeuge in der Liste markieren.']];
    }
    $was = post_str('was');
    if (in_array($was, ['katalog_an', 'katalog_aus', 'einweisung_an', 'einweisung_aus'], true)) {
        if (!can('manage_vehicles')) {
            return [['error', 'Dafür fehlen dir die Rechte.']];
        }
        [$feld, $schalter] = explode('_', $was);
        $n = vehicle_merkmal_setzen($ids, $feld, $schalter === 'an', $user);
        $text = ['katalog_an' => 'in den Ausstattungskatalog aufgenommen', 'katalog_aus' => 'aus dem Ausstattungskatalog genommen',
                 'einweisung_an' => 'als „benötigt Einweisung" markiert', 'einweisung_aus' => 'ohne „benötigt Einweisung"'][$was];
        return [$n > 0 ? ['success', sprintf('%d %s %s.', $n, $n === 1 ? 'Fahrzeug' : 'Fahrzeuge', $text)]
                       : ['info', 'Bei den markierten Fahrzeugen war das schon so – nichts geändert.']];
    }
    if ($was === 'veranstaltung' || $was === 'termin') {
        $ziel = $was === 'termin' ? kalender_find((int)post_int('termin_id')) : event_find(post_int('event_id'));
        $darf = $ziel && ($was === 'termin' ? kalender_darf_bearbeiten($ziel, $user) : can('manage_events'));
        if (!$ziel || !$darf) {
            return [['error', $was === 'termin' ? 'Bitte einen Termin wählen, den du bearbeiten darfst.' : 'Bitte eine Veranstaltung wählen.']];
        }
        $res = vehicle_einplanen($ids, $was, (int)$ziel['id']);
        $wo = ($was === 'termin' ? 'den Termin' : 'die Veranstaltung') . ' „' . (string)$ziel['titel'] . '"';
        if (!$res['neu']) {
            return [['info', 'Die markierten Fahrzeuge sind für ' . $wo . ' schon eingeplant.']];
        }
        $meldungen = [['success', sprintf('%d %s für %s eingeplant.', count($res['neu']), count($res['neu']) === 1 ? 'Fahrzeug' : 'Fahrzeuge', $wo)]];
        foreach ($res['traeger'] as $te) {
            $meldungen[] = ['info', sprintf('%s mit eingeplant – trägt %s.', $te['bezeichnung'], $te['wegen'])];
        }
        // Doppelbuchung? Warnen, aber einplanen – wie im Formular
        $konflikte = kalender_fahrzeug_konflikte($res['neu'], (string)$ziel['beginn'], (string)(($ziel['ende'] ?? null) ?: $ziel['beginn']),
            $was === 'termin' ? (int)$ziel['id'] : 0, $was === 'termin' ? 0 : (int)$ziel['id']);
        if ($konflikte) {
            $meldungen[] = ['warn', kalender_konflikt_text($konflikte, db_all('SELECT id, bezeichnung FROM vehicles'))];
        }
        return $meldungen;
    }
    return [['error', 'Bitte wählen, was mit den markierten Fahrzeugen geschehen soll.']];
}
