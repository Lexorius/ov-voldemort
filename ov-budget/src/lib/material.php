<?php
declare(strict_types=1);

/**
 * Technisches Material: Geräte (Pumpen, Aggregate) und Material in Mengen
 * (Sandsäcke, EGS). Jede Art hat ihre eigenen Eigenschaften – eine Pumpe eine
 * Förderleistung, ein Sandsack eine Füllung. Die Eigenschaften einer Art
 * stehen als Text an der Art (material_arten.felder), im selben Format wie
 * die Zusatzfelder der Fahrzeuge; die Werte liegen als JSON am Material.
 */

/* ==================================================================== */
/* Arten                                                                 */
/* ==================================================================== */

/** Alle Arten in ihrer Reihenfolge, mit der Zahl ihrer Einträge (anzahl) */
function material_arten(): array
{
    return db_all('SELECT a.*, (SELECT COUNT(*) FROM material m WHERE m.art_id = a.id) AS anzahl
                   FROM material_arten a ORDER BY a.sort_order, a.name, a.id');
}

function material_art_find(?int $id): ?array
{
    return $id ? db_row('SELECT * FROM material_arten WHERE id = ?', [$id]) : null;
}

/** Die Eigenschaften einer Art: [schluessel => ['key', 'label', 'type']]. Ohne Art keine. Reine Funktion. */
function material_art_felder(?array $art): array
{
    return $art ? extra_felder_parsen((string)($art['felder'] ?? '')) : [];
}

/** Art aus dem Formular anlegen oder ändern. Gibt [id, fehler[]] zurück. */
function material_art_save_from_post(?array $art): array
{
    $name = mb_substr(trim((string)preg_replace('/\s+/u', ' ', post_str('name'))), 0, 100);
    if ($name === '') {
        return [null, ['Bitte der Art einen Namen geben.']];
    }
    $gleich = db_val('SELECT id FROM material_arten WHERE name = ? AND id <> ?', [$name, (int)($art['id'] ?? 0)]);
    if ($gleich) {
        return [null, [sprintf('Die Art „%s" gibt es schon.', $name)]];
    }
    $daten = ['name' => $name, 'felder' => trim(str_replace("\r", '', post_str('felder'))), 'sort_order' => (int)post_int('sort_order', 0)];
    if ($art) {
        db_update('material_arten', $daten, 'id = ?', [(int)$art['id']]);
        $id = (int)$art['id'];
    } else {
        $id = db_insert('material_arten', $daten);
    }
    audit($art ? 'material.art_geaendert' : 'material.art_angelegt', 'material_art', $id, $name);
    return [$id, []];
}

/** Art löschen. Ihr Material bleibt und steht danach ohne Art da; seine gespeicherten Eigenschaften bleiben in der Datenbank. */
function material_art_delete(array $art): void
{
    db_exec('DELETE FROM material_arten WHERE id = ?', [(int)$art['id']]);
    audit('material.art_geloescht', 'material_art', (int)$art['id'], (string)$art['name']);
}

/* ==================================================================== */
/* Material                                                              */
/* ==================================================================== */

function material_select(): string
{
    return 'SELECT m.*, a.name AS art_name, a.felder AS art_felder, fg.label AS fachgruppe_label, fg.color AS fachgruppe_color, s.name AS standort_name
            FROM material m
            LEFT JOIN material_arten a ON a.id = m.art_id
            LEFT JOIN list_items fg ON fg.id = m.fachgruppe_id
            LEFT JOIN standorte s ON s.id = m.standort_id';
}

function material_find(?int $id): ?array
{
    return $id ? db_row(material_select() . ' WHERE m.id = ?', [$id]) : null;
}

/** Liste mit Filtern: q (Bezeichnung, Kennung, Hersteller, Modell, Notiz), art_id, fachgruppe_id, aktiv ('alle' zeigt auch Ausgemustertes) */
function material_query(array $f = []): array
{
    $w = [];
    $p = [];
    if (trim((string)($f['q'] ?? '')) !== '') {
        $w[] = '(m.bezeichnung LIKE ? OR m.kennung LIKE ? OR m.hersteller LIKE ? OR m.modell LIKE ? OR m.notiz LIKE ?)';
        $like = '%' . trim((string)$f['q']) . '%';
        array_push($p, $like, $like, $like, $like, $like);
    }
    if (!empty($f['art_id'])) {
        $w[] = 'm.art_id = ?';
        $p[] = (int)$f['art_id'];
    }
    if (!empty($f['fachgruppe_id'])) {
        $w[] = 'm.fachgruppe_id = ?';
        $p[] = (int)$f['fachgruppe_id'];
    }
    if (($f['aktiv'] ?? 'aktiv') !== 'alle') {
        $w[] = 'm.is_active = 1';
    }
    return db_all(material_select() . ($w ? ' WHERE ' . implode(' AND ', $w) : '')
        . ' ORDER BY (a.id IS NULL), a.sort_order, a.name, m.bezeichnung, m.id', $p);
}

/** „500 Stück", „40 m", „2,5 t" – leer ohne Menge. Reine Funktion. */
function material_menge_text(array $m): string
{
    if (($m['menge'] ?? null) === null || $m['menge'] === '') {
        return '';
    }
    return trim(num_input((float)$m['menge'], true, 1) . ' ' . trim((string)($m['einheit'] ?? '')));
}

/**
 * Die ausgefüllten Eigenschaften eines Materials zum Anzeigen: [[label, wert], …] in der
 * Reihenfolge der Art. Ja/Nein-Felder nur, wenn angehakt; Daten deutsch. Reine Funktion.
 */
function material_eigenschaften(array $m, array $felder): array
{
    $werte = extra_values($m);
    $out = [];
    foreach ($felder as $key => $def) {
        $wert = trim((string)($werte[$key] ?? ''));
        if ($def['type'] === 'bool') {
            if ($wert === '1') {
                $out[] = [$def['label'], 'ja'];
            }
            continue;
        }
        if ($wert === '') {
            continue;
        }
        $out[] = [$def['label'], $def['type'] === 'date' ? de_date($wert) : $wert];
    }
    return $out;
}

/** Material aus dem Formular speichern. Die Eigenschaften richten sich nach der gewählten Art. Gibt [id, fehler[]] zurück. */
function material_save_from_post(?array $m, array $user): array
{
    $fehler = [];
    $bezeichnung = mb_substr(trim(post_str('bezeichnung')), 0, 150);
    if ($bezeichnung === '') {
        $fehler[] = 'Bitte eine Bezeichnung angeben.';
    }
    $art = material_art_find(post_int('art_id'));
    $mengeRoh = trim(post_str('menge'));
    $menge = $mengeRoh === '' ? null : post_dec('menge');
    if ($menge !== null && ($menge < 0 || $menge > 999999999)) {
        $fehler[] = 'Die Menge ist keine brauchbare Zahl.';
    }
    if ($fehler) {
        return [null, $fehler];
    }
    $daten = [
        'art_id'        => $art ? (int)$art['id'] : null,
        'bezeichnung'   => $bezeichnung,
        'kennung'       => mb_substr(trim(post_str('kennung')), 0, 60),
        'hersteller'    => mb_substr(trim(post_str('hersteller')), 0, 80),
        'modell'        => mb_substr(trim(post_str('modell')), 0, 80),
        'menge'         => $menge !== null ? round($menge, 1) : null,
        'einheit'       => mb_substr(trim(post_str('einheit')), 0, 20),
        'fachgruppe_id' => post_int('fachgruppe_id') ?: null,
        'standort_id'   => post_int('standort_id') ?: null,
        'notiz'         => post_str('notiz'),
        'extra'         => extra_from_post(material_art_felder($art)),
        'is_active'     => post_bool('is_active'),
        'updated_by'    => (int)$user['id'],
    ];
    if ($m) {
        $id = (int)$m['id'];
        db_update('material', $daten, 'id = ?', [$id]);
        audit('material.bearbeitet', 'material', $id, $bezeichnung);
    } else {
        $daten['created_by'] = (int)$user['id'];
        $id = db_insert('material', $daten);
        audit('material.angelegt', 'material', $id, $bezeichnung);
    }
    return [$id, []];
}

function material_delete(array $m): void
{
    db_exec('DELETE FROM material WHERE id = ?', [(int)$m['id']]);
    audit('material.geloescht', 'material', (int)$m['id'], (string)$m['bezeichnung']);
}
