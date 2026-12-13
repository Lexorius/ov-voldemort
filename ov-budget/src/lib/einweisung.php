<?php
declare(strict_types=1);

/**
 * Einweisung in Fahrzeuge per QR-Code.
 *
 * Fahrzeuge mit dem Merkmal „benötigt Einweisung" stehen in einem Formular,
 * das über den Connector erreichbar ist: Wer eingewiesen wurde, scannt den
 * QR-Code in der Fahrzeughalle, trägt seinen Namen und den des Einweisenden
 * ein und hakt die Fahrzeuge an. Aus der Meldung entsteht hier der Vordruck
 * für die Unterschriften – er gehört in die Helferakte.
 *
 * Verschlüsselt in beide Richtungen:
 *  - Die Fahrzeugliste (Bezeichnung, Hersteller, Typ) geht als Geheimtext
 *    zum Connector (AES-256-GCM). Den Schlüssel kennt nur OV-Multitool – und
 *    der QR-Code: Er steht hinter dem # der Adresse und erreicht den Server
 *    nie. Der Connector kann die Liste also nicht lesen.
 *  - Die Meldung kommt wie alle Meldungen verschlüsselt für den Schlüssel
 *    von OV-Multitool zurück.
 */

/** Wie oft Meldungen abgeholt werden (Minuten) */
const EINWEISUNG_INTERVALL_MINUTEN = 5;
/** Dieselbe Meldung noch einmal (doppelt getippt) zählt innerhalb dieser Zeit nicht neu (Sekunden) */
const EINWEISUNG_DOPPELT_SEK = 600;
/** Mehr Vordrucke druckt die App in einer Stunde nicht von selbst – das Formular ist ohne Anmeldung erreichbar */
const EINWEISUNG_DRUCK_JE_STUNDE = 30;

/* ==================================================================== */
/* Fahrzeuge und Zugang                                                  */
/* ==================================================================== */

/** Fahrzeuge im Dienst, die eine Einweisung brauchen: [['id', 'name', 'hersteller', 'typ'], …] */
function einweisung_fahrzeuge(): array
{
    $liste = [];
    foreach (db_all('SELECT id, bezeichnung, hersteller, modell FROM vehicles WHERE einweisung = 1 AND is_active = 1 ORDER BY bezeichnung, id') as $v) {
        $liste[] = ['id' => (int)$v['id'], 'name' => (string)$v['bezeichnung'], 'hersteller' => trim((string)$v['hersteller']), 'typ' => trim((string)$v['modell'])];
    }
    return $liste;
}

/**
 * Zugang (steht beim Connector als Prüfsumme) und Schlüssel der Fahrzeugliste – beides
 * steckt im QR-Code. Wird beim ersten Gebrauch erzeugt. Rückgabe: ['token', 'schluessel' (32 Byte)].
 */
function einweisung_zugang(): array
{
    $token = state_get('einweisung_token', '');
    $schluessel = b64u_decode(state_get('einweisung_schluessel', ''));
    if (!preg_match('/^[A-Za-z0-9_-]{20,80}$/', $token) || strlen($schluessel) !== 32) {
        $token = connector_token_neu();
        $schluessel = random_bytes(32);
        state_save('einweisung_token', $token);
        state_save('einweisung_schluessel', b64u_encode($schluessel));
    }
    return ['token' => $token, 'schluessel' => $schluessel];
}

/** Neuen Zugang und neuen Schlüssel erzeugen – der bisherige QR-Code gilt danach nicht mehr */
function einweisung_zugang_erneuern(): void
{
    state_save('einweisung_token', '');
    state_save('einweisung_schluessel', '');
    einweisung_zugang();
    audit('einweisung.code_erneuert', 'einweisung');
}

/**
 * Die Liste verschlüsseln: 12 Byte Nonce, Geheimtext, 16 Byte Prüfsumme – base64url.
 * Die Nonce ergibt sich aus Schlüssel und Inhalt: Derselbe Inhalt gibt denselben Geheimtext
 * (so erkennt der Abgleich, ob sich etwas geändert hat), ein anderer nie dieselbe Nonce. Reine Funktion.
 */
function einweisung_verschluesseln(array $liste, string $schluessel): string
{
    $klar = (string)json_encode(array_values($liste), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $nonce = substr(hash_hmac('sha256', $klar, $schluessel, true), 0, 12);
    $tag = '';
    $geheim = openssl_encrypt($klar, 'aes-256-gcm', $schluessel, OPENSSL_RAW_DATA, $nonce, $tag);
    if ($geheim === false) {
        throw new RuntimeException('Die Fahrzeugliste ließ sich nicht verschlüsseln.');
    }
    return b64u_encode($nonce . $geheim . $tag);
}

/** Gegenstück – so liest der Browser die Liste. null, wenn Schlüssel oder Paket nicht passen. Reine Funktion. */
function einweisung_entschluesseln(string $paket, string $schluessel): ?array
{
    $roh = b64u_decode($paket);
    if (strlen($roh) < 12 + 16 || strlen($schluessel) !== 32) {
        return null;
    }
    $klar = openssl_decrypt(substr($roh, 12, -16), 'aes-256-gcm', $schluessel, OPENSSL_RAW_DATA, substr($roh, 0, 12), substr($roh, -16));
    $liste = $klar === false ? null : json_decode($klar, true);
    return is_array($liste) ? $liste : null;
}

/** Adresse im QR-Code: der Zugang in der Adresse, der Schlüssel der Liste hinter dem # */
function einweisung_qr_url(array $c): string
{
    $zugang = einweisung_zugang();
    return connector_url($c) . '/index.php?p=einweisung&t=' . rawurlencode($zugang['token']) . '#k=' . b64u_encode($zugang['schluessel']);
}

/* ==================================================================== */
/* Abgleich mit dem Connector                                            */
/* ==================================================================== */

/** Was der Connector bekommt: die Prüfsumme des Zugangs und die Liste als Geheimtext. Ohne Fahrzeuge nichts. */
function einweisung_paket(): array
{
    $fahrzeuge = einweisung_fahrzeuge();
    if (!$fahrzeuge) {
        return [];
    }
    $zugang = einweisung_zugang();
    return [['kennung' => connector_kennung($zugang['token']), 'daten' => einweisung_verschluesseln($fahrzeuge, $zugang['schluessel'])]];
}

/** Liste anmelden – geschickt wird nur, wenn sich etwas geändert hat */
function einweisung_push(array $c, bool $erzwingen = false): array
{
    $paket = einweisung_paket();
    $stand = hash('sha256', (string)json_encode($paket));
    $merker = 'connector_einweisung_' . (int)$c['id'];
    if (!$erzwingen && state_get($merker, '') === $stand) {
        return ['gesendet' => false];
    }
    connector_call($c, 'einweisungsliste', ['einweisung' => $paket]);
    state_save($merker, $stand);
    return ['gesendet' => true];
}

/** Meldungen abholen und übernehmen. Rückgabe: ['geholt', 'uebernommen', 'fehler'] */
function einweisung_fetch(array $c): array
{
    $res = ['geholt' => 0, 'uebernommen' => 0, 'fehler' => 0, 'gedruckt' => 0];
    if (!connector_taugt($c, 'einweisung')) {
        return $res;
    }
    $antwort = connector_call($c, 'einweisung_abholen', ['max' => 200]);
    $meldungen = (array)($antwort['meldungen'] ?? []);
    $res['geholt'] = count($meldungen);
    if (!$meldungen) {
        return $res;
    }
    $kennung = connector_kennung(einweisung_zugang()['token']);
    $fahrzeuge = einweisung_fahrzeuge();
    usort($meldungen, static fn($a, $b) => (int)($a['ts'] ?? 0) <=> (int)($b['ts'] ?? 0));
    foreach ($meldungen as $m) {
        // Meldungen eines erneuerten (zurückgezogenen) Zugangs zählen nicht mehr
        if (!hash_equals($kennung, (string)($m['zugang'] ?? ''))) {
            $res['fehler']++;
            continue;
        }
        try {
            $daten = connector_entschluesseln((string)($m['daten'] ?? ''), (string)$c['pem'], ['helfer', 'fahrzeuge']);
        } catch (Throwable $ex) {
            $res['fehler']++;
            continue;
        }
        $satz = einweisung_meldung_pruefen($daten, $fahrzeuge, (int)($m['ts'] ?? time()));
        if ($satz === null) {
            $res['fehler']++;
            continue;
        }
        $neu = false;
        $id = einweisung_ablegen($satz, $neu);
        $res['uebernommen']++;
        // Nur eine wirklich neue Meldung geht von selbst auf den Drucker – eine doppelt getippte nicht noch einmal
        if ($neu && einweisung_auto_druck() && einweisung_auto_drucken($id)) {
            $res['gedruckt']++;
        }
    }
    return $res;
}

/** Anmelden und abholen bei allen Connectoren für die Einweisung */
function einweisung_sync(): array
{
    $res = ['connectoren' => 0, 'gesendet' => 0, 'geholt' => 0, 'uebernommen' => 0, 'fehler' => 0, 'gedruckt' => 0];
    foreach (connector_liste('einweisung') as $c) {
        $res['connectoren']++;
        $res['gesendet'] += einweisung_push($c)['gesendet'] ? 1 : 0;
        foreach (einweisung_fetch($c) as $k => $v) {
            $res[$k] += $v;
        }
    }
    state_save('connector_einweisung_letzter_abruf', (string)time());
    return $res;
}

/** Ist ein Abgleich fällig? */
function einweisung_due(?int $jetzt = null): bool
{
    $jetzt ??= time();
    if (!connector_for('einweisung')) {
        return false;
    }
    return $jetzt - (int)state_get('connector_einweisung_letzter_abruf', '0') >= EINWEISUNG_INTERVALL_MINUTEN * 60;
}

/* ==================================================================== */
/* Meldungen                                                             */
/* ==================================================================== */

/**
 * Eine entschlüsselte Meldung prüfen und zum Datensatz machen. Die Angaben zu den Fahrzeugen
 * kommen aus der eigenen Liste, nie aus der Meldung – die nennt nur Nummern. null, wenn ein Name
 * fehlt, kein gültiges Fahrzeug dabei ist oder die Uhrzeit des Handys mehr als einen Tag danebenliegt.
 * Reine Funktion.
 */
function einweisung_meldung_pruefen(array $daten, array $fahrzeuge, int $ts, ?int $jetzt = null): ?array
{
    $name = static fn(mixed $wert): string => is_string($wert)
        ? mb_substr(trim((string)preg_replace('/\s+/u', ' ', (string)preg_replace('/[\x00-\x1f\x7f]/u', ' ', $wert))), 0, 120) : '';
    $helfer = $name($daten['helfer'] ?? '');
    $einweiser = $name($daten['einweiser'] ?? '');
    if (mb_strlen($helfer) < 2 || mb_strlen($einweiser) < 2) {
        return null;
    }
    $zeit = (int)($daten['zeit'] ?? 0);
    if ($zeit > 0 && abs(($jetzt ?? time()) - $zeit) > 86400) {
        return null;
    }
    $bekannt = array_column($fahrzeuge, null, 'id');
    $gewaehlt = [];
    foreach ((array)($daten['fahrzeuge'] ?? []) as $id) {
        if (is_scalar($id) && isset($bekannt[(int)$id])) {
            $gewaehlt[(int)$id] = $bekannt[(int)$id];
        }
    }
    if (!$gewaehlt) {
        return null;
    }
    ksort($gewaehlt);
    return ['helfer' => $helfer, 'einweiser' => $einweiser, 'fahrzeuge' => array_values($gewaehlt), 'gemeldet_am' => date('Y-m-d H:i:s', $ts > 0 ? $ts : time())];
}

/**
 * Datensatz ablegen. Dieselbe Meldung kurz hintereinander (doppelt getippt) wird nicht noch einmal
 * angelegt – $neu sagt, ob ein Datensatz entstanden ist. Rückgabe: id.
 */
function einweisung_ablegen(array $satz, ?bool &$neu = null): int
{
    $neu = false;
    $json = (string)json_encode($satz['fahrzeuge'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $gleich = db_val('SELECT id FROM einweisungen WHERE helfer = ? AND einweiser = ? AND fahrzeuge = ? AND ABS(TIMESTAMPDIFF(SECOND, gemeldet_am, ?)) <= ? LIMIT 1',
        [$satz['helfer'], $satz['einweiser'], $json, $satz['gemeldet_am'], EINWEISUNG_DOPPELT_SEK]);
    if ($gleich) {
        return (int)$gleich;
    }
    $id = db_insert('einweisungen', ['helfer' => $satz['helfer'], 'einweiser' => $satz['einweiser'], 'fahrzeuge' => $json, 'gemeldet_am' => $satz['gemeldet_am']]);
    $neu = true;
    audit('einweisung.gemeldet', 'einweisung', $id, $satz['helfer'] . ' · ' . count($satz['fahrzeuge']) . ' Fahrzeug(e)');
    return $id;
}

/** Die gemeldeten Einweisungen, neueste zuerst */
function einweisung_alle(int $limit = 300): array
{
    return db_all('SELECT * FROM einweisungen ORDER BY gemeldet_am DESC, id DESC LIMIT ' . max(1, $limit));
}

function einweisung_find(?int $id): ?array
{
    return $id ? db_row('SELECT * FROM einweisungen WHERE id = ?', [$id]) : null;
}

/** Die Fahrzeuge eines Datensatzes als Liste. Reine Funktion. */
function einweisung_fahrzeuge_von(array $e): array
{
    $liste = json_decode((string)($e['fahrzeuge'] ?? ''), true);
    return is_array($liste) ? array_values(array_filter($liste, 'is_array')) : [];
}

/** „GKW 1 – MAN TGM 18.290" bzw. nur die Bezeichnung. Reine Funktion. */
function einweisung_fahrzeug_text(array $f): string
{
    $dazu = trim(trim((string)($f['hersteller'] ?? '')) . ' ' . trim((string)($f['typ'] ?? '')));
    return trim((string)($f['name'] ?? '')) . ($dazu !== '' ? ' – ' . $dazu : '');
}

function einweisung_delete(array $e): void
{
    db_exec('DELETE FROM einweisungen WHERE id = ?', [(int)$e['id']]);
    audit('einweisung.geloescht', 'einweisung', (int)$e['id'], (string)$e['helfer']);
}

/* ==================================================================== */
/* Drucken                                                               */
/* ==================================================================== */

/** Die eingetragene Adresse des Druckers – oder leer */
function einweisung_drucker_url(): string
{
    return trim(state_get('einweisung_drucker_url', ''));
}

/** Sollen neue Meldungen von selbst gedruckt werden? Nur mit eingetragenem Drucker. */
function einweisung_auto_druck(): bool
{
    return state_get('einweisung_auto_druck', '0') === '1' && einweisung_drucker_url() !== '';
}

/** Drucker und Schalter speichern. Eine leere Adresse schaltet das Drucken ab. Rückgabe: Fehlertext oder null. */
function einweisung_drucker_speichern(string $url, bool $auto): ?string
{
    $url = trim($url);
    if ($url !== '' && isset(($adresse = ipp_adresse($url))['fehler'])) {
        return $adresse['fehler'];
    }
    state_save('einweisung_drucker_url', $url);
    state_save('einweisung_auto_druck', $auto && $url !== '' ? '1' : '0');
    audit('einweisung.drucker', 'einweisung', null, $url === '' ? 'kein Drucker' : $url . ($auto ? ' · druckt von selbst' : ''));
    return null;
}

/** Den Vordruck einer Einweisung drucken und das Ergebnis am Datensatz festhalten. Rückgabe: ['ok', 'fehler'] */
function einweisung_drucken(array $e): array
{
    $url = einweisung_drucker_url();
    if ($url === '') {
        return ['ok' => false, 'fehler' => 'Es ist kein Drucker eingetragen.'];
    }
    $res = ipp_drucken($url, einweisung_pdf($e), 'Einweisung ' . (string)$e['helfer']);
    db_update('einweisungen', $res['ok']
        ? ['gedruckt_am' => date('Y-m-d H:i:s'), 'druck_fehler' => '']
        : ['druck_fehler' => mb_substr($res['fehler'], 0, 255)], 'id = ?', [(int)$e['id']]);
    return ['ok' => $res['ok'], 'fehler' => $res['fehler']];
}

/**
 * Eine neue Meldung von selbst drucken – bis zur Obergrenze je Stunde. Darüber bleibt der Vordruck
 * ungedruckt und lässt sich von Hand drucken: Das Formular ist ohne Anmeldung erreichbar, und niemand
 * soll darüber einen Stapel Papier auslösen. Rückgabe: gedruckt?
 */
function einweisung_auto_drucken(int $id): bool
{
    $e = einweisung_find($id);
    if (!$e) {
        return false;
    }
    $zuletzt = (int)db_val('SELECT COUNT(*) FROM einweisungen WHERE gedruckt_am >= ?', [date('Y-m-d H:i:s', time() - 3600)], 0);
    if ($zuletzt >= EINWEISUNG_DRUCK_JE_STUNDE) {
        db_update('einweisungen', ['druck_fehler' => sprintf('Nicht von selbst gedruckt: schon %d Ausdrucke in der letzten Stunde.', $zuletzt)], 'id = ?', [$id]);
        return false;
    }
    return einweisung_drucken($e)['ok'];
}

/** Eine Seite zum Ausprobieren des Druckers. Reine Funktion bis auf den Namen des Ortsverbands. */
function einweisung_testseite_pdf(?int $jetzt = null): string
{
    $pdf = new OvbPdf('Testseite', 'OV-Multitool', $jetzt);
    $pdf->titel('Testseite');
    $pdf->absatz(trim((string)setting('ov_name', '')), false, 0.0, true);
    $pdf->abstand(10);
    $pdf->absatz('Diese Seite kommt aus OV-Multitool. Wenn sie lesbar aus dem Drucker kommt – mit Umlauten: ä ö ü ß –, '
        . 'ist der Drucker für die Vordrucke der Einweisungen richtig eingetragen.');
    $pdf->schluessel('Gedruckt am', date('d.m.Y H:i', $jetzt ?? time()), 120.0);
    return $pdf->ausgabe();
}

/* ==================================================================== */
/* Vordruck                                                              */
/* ==================================================================== */

/**
 * Dateiname des Vordrucks: „Einweisung-Clara-Mueller-2026-12-13.pdf". Umlaute werden ausgeschrieben,
 * alles andere außer Buchstaben und Ziffern wird zum Bindestrich. Ohne iconv – das gibt es im Add-on nicht.
 * Reine Funktion.
 */
function einweisung_pdf_dateiname(array $e): string
{
    $name = str_replace(['ä', 'ö', 'ü', 'ß', 'Ä', 'Ö', 'Ü'], ['ae', 'oe', 'ue', 'ss', 'Ae', 'Oe', 'Ue'], (string)($e['helfer'] ?? ''));
    $name = mb_substr(trim((string)preg_replace('/[^A-Za-z0-9]+/', '-', $name), '-'), 0, 60);
    return 'Einweisung-' . ($name !== '' ? $name : 'Helfer') . '-' . substr((string)($e['gemeldet_am'] ?? ''), 0, 10) . '.pdf';
}

/**
 * Der Vordruck zur Dokumentation der Einweisung als PDF: wer, durch wen, in welche Fahrzeuge –
 * mit Feldern für Ort, Datum und die Unterschriften. Er gehört unterschrieben in die Helferakte.
 */
function einweisung_pdf(array $e, ?int $jetzt = null): string
{
    $ov = trim((string)setting('ov_name', ''));
    $pdf = new OvbPdf('Einweisung in Fahrzeuge – ' . (string)$e['helfer'], $ov !== '' ? $ov : 'OV-Multitool', $jetzt);
    $pdf->titel('Einweisung in Fahrzeuge');
    if ($ov !== '') {
        $pdf->absatz($ov, false, 0.0, true);
    }
    $pdf->abstand(10);
    $pdf->schluessel('Helferin / Helfer', (string)$e['helfer'], 120.0);
    $pdf->schluessel('Eingewiesen durch', (string)$e['einweiser'], 120.0);
    $pdf->schluessel('Gemeldet am', de_datetime((string)$e['gemeldet_am']), 120.0);
    $pdf->abstand(8);
    $pdf->ueberschrift('Fahrzeuge');
    foreach (einweisung_fahrzeuge_von($e) as $f) {
        $pdf->punkt(einweisung_fahrzeug_text($f));
    }
    $pdf->abstand(10);
    $pdf->ueberschrift('Erklärung');
    $pdf->absatz('Die Helferin / der Helfer wurde in die oben genannten Fahrzeuge eingewiesen: Bedienung, Besonderheiten des Fahrzeugs, '
        . 'Sicherheitseinrichtungen und das Verhalten bei Störungen. Offene Fragen wurden geklärt. '
        . 'Mit ihrer Unterschrift bestätigen beide, dass die Einweisung stattgefunden hat.');
    $pdf->abstand(26);
    $pdf->absatz('Ort, Datum:  ______________________________________');
    // Die Unterschriften untereinander: Die Schrift ist nicht dicktengleich, zwei Felder nebeneinander stünden schief
    foreach (['Unterschrift Helferin / Helfer', 'Unterschrift Einweisende / Einweisender'] as $feld) {
        $pdf->abstand(30);
        $pdf->absatz('________________________________________________');
        $pdf->absatz($feld, false, 0.0, true);
    }
    $pdf->abstand(30);
    $pdf->linie();
    $pdf->absatz('Erfasst über das Formular am QR-Code. Dieser Vordruck gehört unterschrieben in die Helferakte.', false, 0.0, true);
    return $pdf->ausgabe();
}
