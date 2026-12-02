<?php
declare(strict_types=1);

/**
 * Belegliste aus dem Haushaltssystem einlesen (PDF) und mit den Buchungen
 * abgleichen.
 *
 * Gelesen wird ohne KI, nach den Positionen der Wörter im PDF: Der bloße
 * Textauszug verschiebt die Betragsspalte gegen die Belegzeilen, und dann
 * steht jeder Betrag in der falschen Zeile. Hier gehört zusammen, was auf
 * derselben Höhe steht; die Spalten ergeben sich aus der Kopfzeile. Gegenprobe
 * ist die Summe am Ende der Liste – stimmt sie nicht, wird nichts übernommen.
 *
 * Eine Zeile wird wiedererkannt an Haushaltsjahr, Nummer, Titel/Objekt und
 * Betrag. Der Status (B = gebucht, K = Kasse) wechselt von Liste zu Liste und
 * gehört deshalb nicht dazu: Ändert er sich, ist das keine neue Zeile.
 */

const BELEGLISTE_STATUS = ['B' => 'gebucht', 'K' => 'Kasse'];
const BELEGLISTE_MAX_BYTES = 10 * 1024 * 1024;
const BELEGLISTE_ZUSTAND = ['offen' => 'offen', 'zugeordnet' => 'zugeordnet', 'ausgeblendet' => 'nicht übernommen', 'alle' => 'alle'];

/* ==================================================================== */
/* Lesen                                                                 */
/* ==================================================================== */

/** Das PDF als Wörter mit Position (pdftotext -bbox). Wirft RuntimeException mit einem Grund für den Benutzer. */
function belegliste_pdf_xhtml(string $pfad): string
{
    $prog = ki_programm_finden('pdftotext');
    if ($prog === null) {
        throw new RuntimeException('pdftotext fehlt auf dem Rechner – die Liste kann nicht gelesen werden.');
    }
    $still = DIRECTORY_SEPARATOR === '\\' ? 'NUL' : '/dev/null';
    $out = shell_exec(escapeshellarg($prog) . ' -bbox -enc UTF-8 ' . escapeshellarg($pfad) . ' - 2>' . $still);
    if (!is_string($out) || !str_contains($out, '<word ')) {
        throw new RuntimeException('Die Datei ließ sich nicht als PDF mit Text lesen. Eine gescannte Liste ohne Textebene geht nicht.');
    }
    return $out;
}

/** Wörter mit Position je Seite: [[['x', 'y', 't'], …], …] – y von oben. Reine Funktion. */
function belegliste_woerter(string $xhtml): array
{
    $seiten = [];
    foreach (array_slice(preg_split('/<page\b/', $xhtml) ?: [], 1) as $teil) {
        preg_match_all('/<word xMin="([\d.\-]+)" yMin="([\d.\-]+)" xMax="[\d.\-]+" yMax="[\d.\-]+">(.*?)<\/word>/s', $teil, $m, PREG_SET_ORDER);
        $woerter = [];
        foreach ($m as $w) {
            $woerter[] = ['x' => (float)$w[1], 'y' => (float)$w[2], 't' => trim(html_entity_decode($w[3], ENT_QUOTES | ENT_HTML5, 'UTF-8'))];
        }
        $seiten[] = $woerter;
    }
    return $seiten;
}

/** Wörter einer Seite zu Zeilen: was auf derselben Höhe steht (bis 3 pt), von links nach rechts. Reine Funktion. */
function belegliste_zeilen_bilden(array $woerter): array
{
    usort($woerter, static fn($a, $b) => [$a['y'], $a['x']] <=> [$b['y'], $b['x']]);
    $zeilen = [];
    $hoehe = null;
    foreach ($woerter as $w) {
        if ($hoehe === null || $w['y'] - $hoehe > 3) {
            $zeilen[] = [];
            $hoehe = $w['y'];
        }
        $zeilen[count($zeilen) - 1][] = $w;
    }
    foreach ($zeilen as &$z) {
        usort($z, static fn($a, $b) => $a['x'] <=> $b['x']);
    }
    return $zeilen;
}

/** „-1.234,56" → -1234.56; alles andere null. Reine Funktion. */
function belegliste_betrag(string $s): ?float
{
    return preg_match('/^-?(\d{1,3}(\.\d{3})+|\d+),\d\d$/', $s) ? (float)str_replace(['.', ','], ['', '.'], $s) : null;
}

/** Wo die Spalten beginnen, aus der Kopfzeile. null, wenn eine fehlt. Reine Funktion. */
function belegliste_spalten(array $kopf): ?array
{
    $sp = [];
    foreach ($kopf as $w) {
        foreach (['datum' => 'Datum', 'empf' => 'Bewirtschafter', 'angaben' => 'Angaben', 'titel' => 'Titel/Objekt', 'fart' => 'FArt', 'status' => 'Status'] as $key => $wort) {
            if (!isset($sp[$key]) && str_starts_with($w['t'], $wort)) {
                $sp[$key] = $w['x'];
            }
        }
    }
    return count($sp) === 6 ? $sp : null;
}

/**
 * Die Liste aus den Wörtern lesen. Rückgabe: ['jahr', 'stand', 'summe', 'zeilen' => [...], 'fehler' => [...]].
 * Mit Fehlern ist die Liste nicht zu gebrauchen. Reine Funktion.
 */
function belegliste_lesen(array $seiten): array
{
    $aus = ['jahr' => null, 'stand' => null, 'summe' => null, 'zeilen' => [], 'fehler' => []];
    $sp = null;
    foreach ($seiten as $s => $woerter) {
        foreach (belegliste_zeilen_bilden($woerter) as $z) {
            $erstes = $z[0]['t'];
            $text = implode(' ', array_column($z, 't'));
            if ($erstes === 'Haushaltsjahr:') {
                if (preg_match('/Haushaltsjahr:\s*(\d{4})\b/', $text, $m)) {
                    $aus['jahr'] = (int)$m[1];
                }
                if (preg_match('/Stand:\s*(\d\d)\.(\d\d)\.(\d{4})/', $text, $m)) {
                    $aus['stand'] = "$m[3]-$m[2]-$m[1]";
                }
            } elseif ($erstes === 'NR') {
                $sp = belegliste_spalten($z) ?? $sp;
            } elseif ($erstes === 'Summe') {
                foreach ($z as $w) {
                    $aus['summe'] ??= belegliste_betrag($w['t']);
                }
            } elseif ($sp !== null && count($z) > 1 && ctype_digit($erstes) && $z[0]['x'] < $sp['datum'] - 1) {
                $zeile = belegliste_zeile_lesen($z, $sp);
                if ($zeile === null) {
                    $aus['fehler'][] = sprintf('Seite %d, Beleg %s: Die Zeile ließ sich nicht sicher lesen.', $s + 1, $erstes);
                } else {
                    $aus['zeilen'][] = $zeile;
                }
            }
        }
    }
    if ($aus['jahr'] === null) {
        $aus['fehler'][] = 'Das Haushaltsjahr steht nicht in der Datei – ist das eine Belegliste?';
    }
    if (!$aus['zeilen'] && !$aus['fehler']) {
        $aus['fehler'][] = 'In der Datei steht keine Belegzeile.';
    }
    if ($aus['zeilen']) {
        $summe = round(array_sum(array_column($aus['zeilen'], 'betrag')), 2);
        if ($aus['summe'] === null) {
            $aus['fehler'][] = 'Die Summenzeile am Ende fehlt – die Liste ist nicht vollständig.';
        } elseif (abs($summe - $aus['summe']) > 0.005) {
            $aus['fehler'][] = sprintf('Die gelesenen Beträge ergeben %s, auf der Liste steht als Summe %s. Es wurde nichts übernommen.', money($summe), money($aus['summe']));
        }
    }
    return $aus;
}

/** Eine Belegzeile aus ihren Wörtern. null, wenn Datum oder einer der drei Beträge fehlt. Reine Funktion. */
function belegliste_zeile_lesen(array $z, array $sp): ?array
{
    $teile = ['empf' => [], 'angaben' => [], 'titel' => [], 'fart' => [], 'status' => []];
    $betraege = [];
    $datum = null;
    foreach (array_slice($z, 1) as $w) {
        $x = $w['x'];
        $t = $w['t'];
        if ($x < $sp['empf'] - 2) {
            if (preg_match('/^(\d\d)\.(\d\d)\.(\d{4})$/', $t, $m) && checkdate((int)$m[2], (int)$m[1], (int)$m[3])) {
                $datum = "$m[3]-$m[2]-$m[1]";
            }
        } elseif ($x < $sp['angaben'] - 2) {
            $teile['empf'][] = $t;
        } elseif ($x < $sp['titel'] - 2) {
            $teile['angaben'][] = $t;
        } elseif ($x < $sp['fart'] - 2) {
            $teile['titel'][] = $t;
        } elseif (($b = belegliste_betrag($t)) !== null) {
            $betraege[] = $b;
        } elseif ($t !== '€') {
            $teile[$x >= $sp['status'] - 12 ? 'status' : 'fart'][] = $t;
        }
    }
    if ($datum === null || count($betraege) !== 3) {
        return null;
    }
    return [
        'nr'           => (int)$z[0]['t'],
        'datum'        => $datum,
        'empfaenger'   => mb_substr(implode(' ', $teile['empf']), 0, 200),
        'angaben'      => mb_substr(implode(' ', $teile['angaben']), 0, 200),
        'titel'        => mb_substr(implode('', $teile['titel']), 0, 20),
        'fart'         => mb_substr(implode('', $teile['fart']), 0, 10),
        'betrag'       => $betraege[0],
        'betrag_titel' => $betraege[1],
        'betrag_beleg' => $betraege[2],
        'status'       => mb_substr(implode('', $teile['status']), 0, 5),
    ];
}

/* ==================================================================== */
/* Wiedererkennen                                                        */
/* ==================================================================== */

/** Woran eine Zeile wiedererkannt wird: Nummer, Titel/Objekt, Betrag – ohne den Status. Reine Funktion. */
function belegliste_schluessel(array $z): string
{
    return (int)$z['nr'] . '|' . (string)$z['titel'] . '|' . number_format((float)$z['betrag_titel'], 2, '.', '');
}

/**
 * Eine gelesene Liste gegen das Bekannte desselben Haushaltsjahres halten.
 * Rückgabe: ['neu' => Zeilen mit lfd, 'status' => [id => neuer Status], 'gleich' => Anzahl]. Reine Funktion.
 */
function belegliste_abgleich(array $zeilen, array $bekannt): array
{
    $vorhanden = [];
    foreach ($bekannt as $b) {
        $vorhanden[belegliste_schluessel($b) . '|' . (int)$b['lfd']] = $b;
    }
    $aus = ['neu' => [], 'status' => [], 'gleich' => 0];
    $zaehler = [];
    foreach ($zeilen as $z) {
        // lfd zählt durch, was in Nummer, Titel und Betrag gleich ist – in der Reihenfolge der Liste
        $k = belegliste_schluessel($z);
        $z['lfd'] = $zaehler[$k] ?? 0;
        $zaehler[$k] = $z['lfd'] + 1;
        $b = $vorhanden[$k . '|' . $z['lfd']] ?? null;
        if ($b === null) {
            $aus['neu'][] = $z;
        } elseif ((string)$b['status'] !== (string)$z['status']) {
            $aus['status'][(int)$b['id']] = (string)$z['status'];
        } else {
            $aus['gleich']++;
        }
    }
    return $aus;
}

/**
 * Eine hochgeladene Liste lesen und nur das Neue ablegen. Rückgabe:
 * ['fehler' => [...]] oder ['fehler' => [], 'jahr', 'stand', 'neu', 'status', 'gleich'].
 */
function belegliste_einlesen(string $pfad): array
{
    try {
        return belegliste_ablegen(belegliste_lesen(belegliste_woerter(belegliste_pdf_xhtml($pfad))));
    } catch (RuntimeException $ex) {
        return ['fehler' => [$ex->getMessage()]];
    }
}

/** Eine gelesene Liste ablegen: neue Zeilen anlegen, geänderten Status nachtragen, sonst nichts anfassen */
function belegliste_ablegen(array $gelesen): array
{
    if ($gelesen['fehler']) {
        return ['fehler' => $gelesen['fehler']];
    }
    $jahr = (int)$gelesen['jahr'];
    $abgleich = belegliste_abgleich($gelesen['zeilen'], db_all('SELECT id, nr, titel, betrag_titel, lfd, status FROM belegliste_zeilen WHERE jahr = ?', [$jahr]));
    db()->beginTransaction();
    try {
        foreach ($abgleich['neu'] as $z) {
            db_insert('belegliste_zeilen', ['jahr' => $jahr] + $z);
        }
        foreach ($abgleich['status'] as $id => $status) {
            db_update('belegliste_zeilen', ['status' => $status], 'id = ?', [$id]);
        }
        db()->commit();
    } catch (Throwable $ex) {
        db()->rollBack();
        throw $ex;
    }
    $erg = ['fehler' => [], 'jahr' => $jahr, 'stand' => $gelesen['stand'], 'neu' => count($abgleich['neu']), 'status' => count($abgleich['status']), 'gleich' => $abgleich['gleich']];
    audit('belegliste.eingelesen', 'belegliste', null, sprintf('Haushaltsjahr %d, Stand %s: %d neu, %d mit neuem Status, %d unverändert',
        $jahr, de_date($gelesen['stand']), $erg['neu'], $erg['status'], $erg['gleich']));
    return $erg;
}

/* ==================================================================== */
/* Anzeigen                                                              */
/* ==================================================================== */

/** Haushaltsjahre, zu denen Zeilen vorliegen – das neueste zuerst */
function belegliste_jahre(): array
{
    return array_map('intval', array_column(db_all('SELECT DISTINCT jahr FROM belegliste_zeilen ORDER BY jahr DESC'), 'jahr'));
}

/** Wie viele Zeilen eines Jahres offen, zugeordnet und nicht übernommen sind */
function belegliste_zahlen(int $jahr): array
{
    $z = db_row('SELECT COALESCE(SUM(expense_id IS NULL AND ignoriert = 0), 0) AS offen, COALESCE(SUM(expense_id IS NOT NULL), 0) AS zugeordnet,
                        COALESCE(SUM(expense_id IS NULL AND ignoriert = 1), 0) AS ausgeblendet, COUNT(*) AS alle
                 FROM belegliste_zeilen WHERE jahr = ?', [$jahr]) ?? [];
    return array_map('intval', $z + ['offen' => 0, 'zugeordnet' => 0, 'ausgeblendet' => 0, 'alle' => 0]);
}

/** Titel/Objekt eines Jahres mit der Zahl ihrer Zeilen: [titel => anzahl] */
function belegliste_titel(int $jahr): array
{
    return array_column(db_all('SELECT titel, COUNT(*) AS anzahl FROM belegliste_zeilen WHERE jahr = ? GROUP BY titel ORDER BY titel', [$jahr]), 'anzahl', 'titel');
}

/** Zeilen eines Jahres. Filter: zustand (offen, zugeordnet, ausgeblendet, alle), titel, q. Neueste zuerst. */
function belegliste_query(int $jahr, array $f = []): array
{
    $w = ['z.jahr = ?'];
    $p = [$jahr];
    $zustand = (string)($f['zustand'] ?? 'offen');
    if ($zustand === 'offen') {
        $w[] = 'z.expense_id IS NULL AND z.ignoriert = 0';
    } elseif ($zustand === 'zugeordnet') {
        $w[] = 'z.expense_id IS NOT NULL';
    } elseif ($zustand === 'ausgeblendet') {
        $w[] = 'z.expense_id IS NULL AND z.ignoriert = 1';
    }
    if (trim((string)($f['titel'] ?? '')) !== '') {
        $w[] = 'z.titel = ?';
        $p[] = trim((string)$f['titel']);
    }
    if (trim((string)($f['q'] ?? '')) !== '') {
        $w[] = '(z.empfaenger LIKE ? OR z.angaben LIKE ? OR z.nr = ?)';
        $like = '%' . trim((string)$f['q']) . '%';
        array_push($p, $like, $like, ctype_digit(trim((string)$f['q'])) ? (int)trim((string)$f['q']) : -1);
    }
    // buchung_zeilen und buchung_zeilen_summe: wie viele Zeilen an derselben Buchung hängen und was sie zusammen ausmachen (Sammelbuchung)
    return db_all('SELECT z.*, e.bezeichnung AS buchung_bezeichnung, e.art AS buchung_art, e.betrag_brutto AS buchung_betrag,
                          (SELECT COUNT(*) FROM belegliste_zeilen x WHERE x.expense_id = z.expense_id) AS buchung_zeilen,
                          (SELECT SUM(CASE WHEN ABS(x.betrag) >= 0.005 THEN x.betrag ELSE x.betrag_titel END)
                             FROM belegliste_zeilen x WHERE x.expense_id = z.expense_id) AS buchung_zeilen_summe
                   FROM belegliste_zeilen z LEFT JOIN expenses e ON e.id = z.expense_id
                   WHERE ' . implode(' AND ', $w) . ' ORDER BY z.datum DESC, z.nr DESC, z.id', $p);
}

/* ==================================================================== */
/* Zuordnen und Buchen                                                   */
/* ==================================================================== */

/**
 * Der Betrag, mit dem eine Zeile das Budget trifft: die Spalte BETRAG; steht dort 0,00
 * (Forderungen, die noch nicht eingegangen sind), der Betrag am Titel. Reine Funktion.
 */
function belegliste_buchungsbetrag(array $z): float
{
    return abs((float)$z['betrag']) >= 0.005 ? (float)$z['betrag'] : (float)$z['betrag_titel'];
}

/** Minus ist eine Ausgabe, alles andere eine Einnahme. Reine Funktion. */
function belegliste_art(array $z): string
{
    return belegliste_buchungsbetrag($z) < 0 ? 'ausgabe' : 'einnahme';
}

/**
 * Buchungen, die zu den Zeilen passen könnten: gleiche Art und gleicher Betrag – der der Zeile
 * oder der des ganzen Belegs. Eine Buchung, die schon an einer Zeile mit anderer Nummer hängt,
 * steht nicht mehr zur Wahl. Je Zeile das nächste Datum zuerst; „sicher" heißt gleiche
 * Belegnummer oder gleicher Tag. Rückgabe: [zeileId => [buchung, …]]. Reine Funktion.
 * $vergeben: [expenseId => [nr => true]]
 */
function belegliste_kandidaten_aus(array $zeilen, array $buchungen, array $vergeben): array
{
    $nachBetrag = [];
    foreach ($buchungen as $b) {
        $nachBetrag[$b['art'] . '|' . number_format((float)$b['betrag_brutto'], 2, '.', '')][] = $b;
    }
    $aus = [];
    foreach ($zeilen as $z) {
        $art = belegliste_art($z);
        $liste = [];
        foreach (array_unique([number_format(abs(belegliste_buchungsbetrag($z)), 2, '.', ''), number_format(abs((float)$z['betrag_beleg']), 2, '.', '')]) as $betrag) {
            foreach ($nachBetrag[$art . '|' . $betrag] ?? [] as $b) {
                $eid = (int)$b['id'];
                if (isset($vergeben[$eid]) && !isset($vergeben[$eid][(int)$z['nr']])) {
                    continue;
                }
                $b['abstand'] = (int)abs((strtotime((string)$b['datum']) - strtotime((string)$z['datum'])) / 86400);
                $b['sicher'] = trim((string)$b['beleg_nr']) === (string)(int)$z['nr'] || (string)$b['datum'] === (string)$z['datum'];
                $liste[$eid] = $b;
            }
        }
        usort($liste, static fn($a, $b) => [$a['abstand'], $a['id']] <=> [$b['abstand'], $b['id']]);
        $aus[(int)$z['id']] = $liste;
    }
    return $aus;
}

/** Dasselbe mit den Buchungen des Haushaltsjahres aus der Datenbank */
function belegliste_kandidaten(array $zeilen, int $jahr): array
{
    if (!$zeilen) {
        return [];
    }
    $vergeben = [];
    foreach (db_all('SELECT expense_id, nr FROM belegliste_zeilen WHERE expense_id IS NOT NULL AND jahr = ?', [$jahr]) as $v) {
        $vergeben[(int)$v['expense_id']][(int)$v['nr']] = true;
    }
    return belegliste_kandidaten_aus($zeilen, db_all('SELECT id, art, datum, bezeichnung, lieferant, betrag_brutto, beleg_nr FROM expenses WHERE jahr = ?', [$jahr]), $vergeben);
}

/**
 * Was im Formular vorgewählt wird: die eine sichere Buchung einer Zeile. Träfe dieselbe
 * Buchung Zeilen mit verschiedenen Nummern, wird für keine vorgewählt. [zeileId => expenseId]. Reine Funktion.
 */
function belegliste_vorwahl(array $zeilen, array $kandidaten): array
{
    $wahl = [];
    $nummern = [];
    foreach ($zeilen as $z) {
        $sicher = array_values(array_filter($kandidaten[(int)$z['id']] ?? [], static fn($b) => !empty($b['sicher'])));
        if (count($sicher) === 1) {
            $wahl[(int)$z['id']] = (int)$sicher[0]['id'];
            $nummern[(int)$sicher[0]['id']][(int)$z['nr']] = true;
        }
    }
    return array_filter($wahl, static fn($eid) => count($nummern[$eid]) === 1);
}

/**
 * Kategorie je Art und Titel/Objekt – nur, wo am Objektkonto mit dieser Nummer genau eine
 * Kategorie hängt: ['ausgabe' => ['421609' => 12], 'einnahme' => [...]]. Führende Nullen zählen nicht.
 */
function belegliste_kategorien(): array
{
    $je = [];
    foreach (db_all("SELECT li.id, li.list_key, o.nummer FROM list_items li JOIN objektkonten o ON o.id = li.objektkonto_id
                     WHERE li.is_active = 1 AND o.is_active = 1 AND o.nummer <> '' AND li.list_key IN ('ausgabe_kategorie', 'einnahme_kategorie')") as $r) {
        $je[$r['list_key'] === 'ausgabe_kategorie' ? 'ausgabe' : 'einnahme'][ltrim(trim((string)$r['nummer']), '0')][] = (int)$r['id'];
    }
    $aus = ['ausgabe' => [], 'einnahme' => []];
    foreach ($je as $art => $konten) {
        foreach ($konten as $nummer => $ids) {
            if (count($ids) === 1) {
                $aus[$art][$nummer] = $ids[0];
            }
        }
    }
    return $aus;
}

/**
 * Die Buchung, die aus einer Zeile entsteht. Kasse heißt bezahlt; gebucht heißt bei einer
 * Ausgabe „Rechnung liegt vor", bei einer Einnahme „Rechnung ist gestellt". Reine Funktion.
 */
function belegliste_buchungsdaten(array $z, array $user, array $kategorien): array
{
    $betrag = round(abs(belegliste_buchungsbetrag($z)), 2);
    $art = belegliste_art($z);
    $kasse = (string)$z['status'] === 'K';
    // „Bewirtschafter, Empfänger" – für die Buchung zählt der Empfänger
    $teile = explode(', ', (string)$z['empfaenger'], 2);
    $empfaenger = trim($teile[1] ?? $teile[0]);
    $daten = [
        'art'           => $art,
        'jahr'          => (int)$z['jahr'],
        'datum'         => (string)$z['datum'],
        'bezeichnung'   => mb_substr(trim((string)$z['angaben']) ?: ($empfaenger ?: 'Beleg ' . (int)$z['nr']), 0, 200),
        'kategorie_id'  => $kategorien[$art][ltrim((string)$z['titel'], '0')] ?? null,
        'betrag_brutto' => $betrag,
        'mwst_satz'     => 0.0,
        'betrag_netto'  => $betrag,
        'lieferant'     => mb_substr($empfaenger, 0, 150),
        'beleg_nr'      => (string)(int)$z['nr'],
        'referenz'      => (string)$z['titel'],
        'status'        => $kasse ? 'bezahlt' : ($art === 'ausgabe' ? 'offen' : 'gestellt'),
        'notiz'         => sprintf('Aus der Belegliste des Haushaltsjahres %d übernommen (Titel/Objekt %s, %s).', (int)$z['jahr'], (string)$z['titel'], (string)$z['fart']),
        'created_by'    => (int)$user['id'],
        'updated_by'    => (int)$user['id'],
    ];
    if ($art === 'einnahme' && !$kasse) {
        $daten['gestellt_am'] = (string)$z['datum'];
        $daten['gestellt_betrag'] = $betrag;
    }
    return $daten;
}

/**
 * Die Auswahl aus dem Formular ausführen. $ziele: [zeileId => '' (nichts) | 'neu' | 'weg' | expenseId];
 * $restNeu macht aus „nichts" eine neue Buchung. Nur offene Zeilen werden angefasst, zugeordnet wird nur,
 * was als Kandidat zur Zeile passt. Rückgabe: ['neu', 'zugeordnet', 'ausgeblendet', 'fehler' => [grund => [nr, …]]].
 */
function belegliste_uebernehmen(array $ziele, bool $restNeu, array $user): array
{
    $erg = ['neu' => 0, 'zugeordnet' => 0, 'ausgeblendet' => 0, 'fehler' => []];
    $ids = array_values(array_filter(array_map('intval', array_keys($ziele)), static fn($i) => $i > 0));
    if (!$ids) {
        return $erg;
    }
    $zeilen = db_all('SELECT * FROM belegliste_zeilen WHERE expense_id IS NULL AND ignoriert = 0 AND id IN (' . implode(',', $ids) . ') ORDER BY id');
    $kandidaten = [];
    foreach (array_unique(array_map('intval', array_column($zeilen, 'jahr'))) as $jahr) {
        $kandidaten += belegliste_kandidaten(array_values(array_filter($zeilen, static fn($z) => (int)$z['jahr'] === $jahr)), $jahr);
    }
    $kategorien = belegliste_kategorien();
    $vergeben = [];   // in diesem Durchgang: expenseId => nr
    foreach ($zeilen as $z) {
        $id = (int)$z['id'];
        $ziel = is_scalar($ziele[$id] ?? '') ? trim((string)($ziele[$id] ?? '')) : '';
        if ($ziel === '' && $restNeu) {
            $ziel = 'neu';
        }
        if ($ziel === '') {
            continue;
        }
        if ($ziel === 'weg') {
            db_update('belegliste_zeilen', ['ignoriert' => 1], 'id = ?', [$id]);
            $erg['ausgeblendet']++;
        } elseif ($ziel === 'neu') {
            $daten = belegliste_buchungsdaten($z, $user, $kategorien);
            $sperre = $daten['art'] === 'ausgabe' ? budget_sperre_pruefen((int)$daten['jahr'], $daten['datum'], $daten['status']) : null;
            if ($sperre !== null) {
                $erg['fehler'][$sperre][] = (int)$z['nr'];
                continue;
            }
            $eid = db_insert('expenses', $daten);
            db_update('belegliste_zeilen', ['expense_id' => $eid], 'id = ?', [$id]);
            audit($daten['art'] . '.erfasst', 'expense', $eid, $daten['bezeichnung'] . ' / ' . money($daten['betrag_brutto']) . ' (Belegliste)');
            $erg['neu']++;
        } else {
            $eid = (int)$ziel;
            $passt = in_array($eid, array_map('intval', array_column($kandidaten[$id] ?? [], 'id')), true);
            if (!$passt || (isset($vergeben[$eid]) && $vergeben[$eid] !== (int)$z['nr'])) {
                $erg['fehler']['Die gewählte Buchung passt nicht (mehr) zu der Zeile.'][] = (int)$z['nr'];
                continue;
            }
            db_update('belegliste_zeilen', ['expense_id' => $eid], 'id = ?', [$id]);
            $vergeben[$eid] = (int)$z['nr'];
            $erg['zugeordnet']++;
        }
    }
    if ($erg['neu'] + $erg['zugeordnet'] + $erg['ausgeblendet'] > 0) {
        audit('belegliste.uebernommen', 'belegliste', null, sprintf('%d neu gebucht, %d zugeordnet, %d nicht übernommen', $erg['neu'], $erg['zugeordnet'], $erg['ausgeblendet']));
    }
    return $erg;
}

/**
 * Sammelbuchung: alle offenen Zeilen einer Auswahl an eine Buchung hängen, die sie zusammenfasst –
 * etwa die Fahrtkosten vieler Helfer. Der Betrag muss dafür nicht passen; die Art schon: An eine
 * Ausgabe kommen nur Ausgaben. Mit $nurIds gilt statt der ganzen Auswahl nur, was markiert wurde.
 * Rückgabe: ['buchung' => Zeile oder null, 'zugeordnet', 'summe', 'andere_art'].
 */
function belegliste_sammel_zuordnen(int $jahr, array $filter, int $expenseId, ?array $nurIds = null): array
{
    $buchung = db_row('SELECT id, art, bezeichnung, betrag_brutto FROM expenses WHERE id = ? AND jahr = ?', [$expenseId, $jahr]);
    $erg = ['buchung' => $buchung, 'zugeordnet' => 0, 'summe' => 0.0, 'andere_art' => 0];
    if (!$buchung) {
        return $erg;
    }
    foreach (belegliste_query($jahr, ['zustand' => 'offen'] + $filter) as $z) {
        if ($nurIds !== null && !in_array((int)$z['id'], $nurIds, true)) {
            continue;
        }
        if (belegliste_art($z) !== (string)$buchung['art']) {
            $erg['andere_art']++;
            continue;
        }
        db_update('belegliste_zeilen', ['expense_id' => (int)$buchung['id']], 'id = ?', [(int)$z['id']]);
        $erg['zugeordnet']++;
        $erg['summe'] = round($erg['summe'] + belegliste_buchungsbetrag($z), 2);
    }
    if ($erg['zugeordnet'] > 0) {
        audit('belegliste.sammelbuchung', 'expense', (int)$buchung['id'], sprintf('%d Zeilen der Belegliste, zusammen %s', $erg['zugeordnet'], money($erg['summe'])));
    }
    return $erg;
}

/* ==================================================================== */
/* Von der Buchung aus                                                   */
/* ==================================================================== */

/** Zeilen der Belegliste, die an einer Buchung hängen */
function belegliste_fuer_buchung(int $expenseId): array
{
    return db_all('SELECT * FROM belegliste_zeilen WHERE expense_id = ? ORDER BY datum DESC, nr DESC, id', [$expenseId]);
}

/**
 * Offene Zeilen, die sich an diese Buchung hängen lassen: gleiches Haushaltsjahr, gleiche Art.
 * 'passt' markiert die mit gleichem Betrag (dem der Zeile oder dem des ganzen Belegs); sie stehen vorn.
 */
function belegliste_offene_fuer_buchung(array $expense): array
{
    $betrag = round((float)$expense['betrag_brutto'], 2);
    $zeilen = [];
    foreach (belegliste_query((int)$expense['jahr'], ['zustand' => 'offen']) as $z) {
        if (belegliste_art($z) === (string)$expense['art']) {
            $z['passt'] = abs(abs(belegliste_buchungsbetrag($z)) - $betrag) < 0.005 || abs(abs((float)$z['betrag_beleg']) - $betrag) < 0.005;
            $zeilen[] = $z;
        }
    }
    usort($zeilen, static fn($a, $b) => $b['passt'] <=> $a['passt']);   // stabil: sonst bleibt die Reihenfolge der Liste
    return $zeilen;
}

/**
 * Eine offene Zeile von der Buchung aus verknüpfen. Der Betrag darf abweichen – wer hier wählt, hat die
 * Buchung vor sich und entscheidet bewusst. Jahr und Art müssen passen. Rückgabe: Fehlertext oder null.
 */
function belegliste_verknuepfen(int $zeileId, array $expense): ?string
{
    $z = db_row('SELECT * FROM belegliste_zeilen WHERE id = ?', [$zeileId]);
    if (!$z || $z['expense_id'] !== null || (int)$z['ignoriert'] === 1) {
        return 'Diese Zeile der Belegliste ist nicht (mehr) offen.';
    }
    if ((int)$z['jahr'] !== (int)$expense['jahr'] || belegliste_art($z) !== (string)$expense['art']) {
        return 'Diese Zeile gehört zu einem anderen Haushaltsjahr oder ist keine ' . ($expense['art'] === 'ausgabe' ? 'Ausgabe' : 'Einnahme') . '.';
    }
    db_update('belegliste_zeilen', ['expense_id' => (int)$expense['id']], 'id = ?', [$zeileId]);
    audit('belegliste.verknuepft', 'expense', (int)$expense['id'], 'Beleg ' . (int)$z['nr'] . ' / ' . money(belegliste_buchungsbetrag($z)));
    return null;
}

/** Zuordnung lösen (die Buchung bleibt) oder eine nicht übernommene Zeile wieder aufnehmen */
function belegliste_zuruecksetzen(int $id): void
{
    db_update('belegliste_zeilen', ['expense_id' => null, 'ignoriert' => 0], 'id = ?', [$id]);
}
