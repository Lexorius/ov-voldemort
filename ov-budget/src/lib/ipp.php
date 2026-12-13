<?php
declare(strict_types=1);

/**
 * Drucken über IPP (Internet Printing Protocol) – ohne CUPS-Bibliothek, nur
 * so viel, wie ein Druckauftrag braucht: Drucker befragen, Auftrag prüfen
 * lassen, PDF drucken.
 *
 * Geschickt wird das PDF, wie es ist. Eine CUPS-Warteschlange nimmt das
 * immer; ein Drucker, der direkt angesprochen wird, nur, wenn er PDF kann –
 * ipp_drucker_info() sagt es. Gedruckt wird nur im eigenen Netz: Auf den
 * Vordrucken stehen Namen.
 */

const IPP_DRUCKEN = 0x0002;
const IPP_AUFTRAG_PRUEFEN = 0x0004;
const IPP_DRUCKER_ABFRAGEN = 0x000B;
const IPP_ZEITLIMIT_SEK = 20;

class IppException extends RuntimeException
{
}

/**
 * Aus der eingetragenen Adresse die beiden Formen machen, die IPP braucht: wohin die Anfrage geht
 * (http/https) und wie der Drucker im Auftrag heißt (ipp/ipps). Erlaubt sind http, https, ipp, ipps –
 * mit Pfad, ohne Zugangsdaten, nur im eigenen Netz. Ohne Port gilt 631. Rückgabe:
 * ['ziel' => …, 'drucker' => …] oder ['fehler' => Text]. Reine Funktion.
 */
function ipp_adresse(string $url): array
{
    $url = trim($url);
    if ($url === '') {
        return ['fehler' => 'Keine Druckeradresse eingetragen.'];
    }
    $t = parse_url($url);
    $schema = strtolower((string)($t['scheme'] ?? ''));
    if (!is_array($t) || !in_array($schema, ['http', 'https', 'ipp', 'ipps'], true) || empty($t['host'])) {
        return ['fehler' => 'Die Adresse muss mit http://, https://, ipp:// oder ipps:// beginnen, z. B. http://192.168.1.5:631/printers/Buero.'];
    }
    if (isset($t['user']) || isset($t['pass']) || isset($t['query']) || isset($t['fragment'])) {
        return ['fehler' => 'Nur Schema, Rechner, Port und Pfad – ohne Benutzername, Passwort oder Parameter.'];
    }
    $pfad = (string)($t['path'] ?? '');
    if ($pfad === '' || $pfad === '/' || !preg_match('#^/[A-Za-z0-9._~%/+-]+$#', $pfad)) {
        return ['fehler' => 'Es fehlt der Pfad des Druckers, z. B. /printers/Buero oder /ipp/print.'];
    }
    if (!ki_host_privat((string)$t['host'])) {
        return ['fehler' => 'Nur Drucker im eigenen Netz sind erlaubt: private IP-Adressen (10.x, 172.16–31.x, 192.168.x), Rechnernamen ohne Punkt oder Namen auf .local, .lan, .home, .internal.'];
    }
    $sicher = in_array($schema, ['https', 'ipps'], true);
    $rechner = (str_contains((string)$t['host'], ':') ? '[' . trim((string)$t['host'], '[]') . ']' : (string)$t['host']) . ':' . (int)($t['port'] ?? 631);
    return ['ziel' => ($sicher ? 'https' : 'http') . '://' . $rechner . $pfad, 'drucker' => ($sicher ? 'ipps' : 'ipp') . '://' . $rechner . $pfad];
}

/**
 * Eine IPP-Anfrage zusammensetzen. $attribute: [[Kennzeichen, Name, Wert oder Liste von Werten], …] –
 * Zeichensatz und Sprache stehen immer vorn, wie IPP es verlangt. Reine Funktion.
 */
function ipp_paket(int $vorgang, int $nummer, array $attribute, string $dokument = ''): string
{
    $attribute = array_merge([[0x47, 'attributes-charset', 'utf-8'], [0x48, 'attributes-natural-language', 'de']], $attribute);
    $p = "\x01\x01" . pack('n', $vorgang) . pack('N', $nummer) . "\x01";
    foreach ($attribute as [$art, $name, $werte]) {
        foreach (array_values((array)$werte) as $i => $wert) {
            $wert = (string)$wert;
            $bezeichner = $i === 0 ? $name : '';   // weitere Werte desselben Attributs tragen keinen Namen
            $p .= chr($art) . pack('n', strlen($bezeichner)) . $bezeichner . pack('n', strlen($wert)) . $wert;
        }
    }
    return $p . "\x03" . $dokument;
}

/**
 * Eine IPP-Antwort lesen: ['status' => Zahl, 'attribute' => [Name => [Werte]]]. Ganze Zahlen und
 * Aufzählungen kommen als Zahl, Wahrheitswerte als bool, alles andere als Text. Wirft IppException,
 * wenn die Antwort kein IPP ist. Reine Funktion.
 */
function ipp_antwort_lesen(string $roh): array
{
    if (strlen($roh) < 9) {
        throw new IppException('Der Drucker antwortete nicht mit IPP – stimmt die Adresse?');
    }
    $aus = ['status' => unpack('n', substr($roh, 2, 2))[1], 'attribute' => []];
    $pos = 8;
    $name = '';
    $laenge = strlen($roh);
    while ($pos < $laenge) {
        $art = ord($roh[$pos++]);
        if ($art === 0x03) {
            break;
        }
        if ($art < 0x10) {
            continue;   // Beginn einer Gruppe
        }
        if ($pos + 2 > $laenge) {
            break;
        }
        $n = unpack('n', substr($roh, $pos, 2))[1];
        $pos += 2;
        if ($n > 0) {
            $name = substr($roh, $pos, $n);
        }
        $pos += $n;
        if ($pos + 2 > $laenge) {
            break;
        }
        $w = unpack('n', substr($roh, $pos, 2))[1];
        $pos += 2;
        $wert = substr($roh, $pos, $w);
        $pos += $w;
        if (($art === 0x21 || $art === 0x23) && $w === 4) {
            $wert = unpack('N', $wert)[1];
        } elseif ($art === 0x22 && $w === 1) {
            $wert = $wert !== "\x00";
        }
        $aus['attribute'][$name][] = $wert;
    }
    return $aus;
}

/** Anfrage an den Drucker schicken und die Antwort lesen. Die Prüfungen hängen über $GLOBALS['ipp_http_attrappe'] eine Attrappe ein. */
function ipp_senden(string $url, int $vorgang, array $attribute, string $dokument = ''): array
{
    $adresse = ipp_adresse($url);
    if (isset($adresse['fehler'])) {
        throw new IppException($adresse['fehler']);
    }
    $paket = ipp_paket($vorgang, random_int(1, 0x7fffffff), array_merge([[0x45, 'printer-uri', $adresse['drucker']]], $attribute), $dokument);
    if (isset($GLOBALS['ipp_http_attrappe']) && is_callable($GLOBALS['ipp_http_attrappe'])) {
        return ipp_antwort_lesen((string)($GLOBALS['ipp_http_attrappe'])($adresse['ziel'], $paket));
    }
    if (!function_exists('curl_init')) {
        throw new IppException('Zum Drucken fehlt die PHP-Erweiterung curl.');
    }
    $ch = curl_init($adresse['ziel']);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $paket,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/ipp', 'Expect:'],
        CURLOPT_TIMEOUT        => IPP_ZEITLIMIT_SEK,
        CURLOPT_CONNECTTIMEOUT => 6,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTP | CURLPROTO_HTTPS,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_USERAGENT      => 'OV-Multitool',
    ]);
    $roh = curl_exec($ch);
    $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    $fehler = curl_error($ch);
    if ($roh === false) {
        throw new IppException('Der Drucker ist nicht erreichbar: ' . ($fehler ?: 'keine Verbindung'));
    }
    if ($code !== 200) {
        throw new IppException('Der Drucker lehnt die Anfrage ab (HTTP ' . $code . ')' . ($code === 401 || $code === 403 ? ' – er verlangt eine Anmeldung oder lässt diesen Rechner nicht zu.' : '.'));
    }
    return ipp_antwort_lesen((string)$roh);
}

/** Was der Drucker auf einen Fehler sagt – seine Meldung oder die Nummer. Reine Funktion. */
function ipp_fehlertext(array $antwort): string
{
    $meldung = trim((string)($antwort['attribute']['status-message'][0] ?? ''));
    return $meldung !== '' ? $meldung : sprintf('Status 0x%04x', (int)$antwort['status']);
}

/**
 * Den Drucker befragen: Name, Zustand, ob er Aufträge annimmt und ob er PDF kann.
 * Rückgabe: ['ok' => bool, 'fehler' => Text, 'name', 'annahme' => bool, 'pdf' => bool, 'zustand' => Text]
 */
function ipp_drucker_info(string $url): array
{
    try {
        $a = ipp_senden($url, IPP_DRUCKER_ABFRAGEN, [[0x44, 'requested-attributes',
            ['printer-name', 'printer-make-and-model', 'printer-state', 'printer-is-accepting-jobs', 'document-format-supported']]]);
    } catch (IppException $ex) {
        return ['ok' => false, 'fehler' => $ex->getMessage()];
    }
    if ($a['status'] >= 0x0100) {
        return ['ok' => false, 'fehler' => 'Der Drucker meldet: ' . ipp_fehlertext($a)];
    }
    $attr = $a['attribute'];
    return [
        'ok'      => true,
        'fehler'  => '',
        'name'    => trim((string)($attr['printer-make-and-model'][0] ?? $attr['printer-name'][0] ?? '')),
        'annahme' => ($attr['printer-is-accepting-jobs'][0] ?? true) !== false,
        'pdf'     => in_array('application/pdf', array_map('strval', $attr['document-format-supported'] ?? []), true),
        'zustand' => [3 => 'bereit', 4 => 'druckt gerade', 5 => 'angehalten'][(int)($attr['printer-state'][0] ?? 0)] ?? 'unbekannt',
    ];
}

/**
 * Ein PDF drucken – oder mit $nurPruefen den Auftrag nur prüfen lassen, ohne dass Papier herauskommt.
 * Rückgabe: ['ok' => bool, 'auftrag' => Nummer oder null, 'fehler' => Text]
 */
function ipp_drucken(string $url, string $pdf, string $titel, bool $nurPruefen = false): array
{
    $attribute = [
        [0x42, 'requesting-user-name', 'OV-Multitool'],
        [0x42, 'job-name', mb_substr(trim((string)preg_replace('/[\x00-\x1f\x7f]/u', ' ', $titel)), 0, 120) ?: 'OV-Multitool'],
        [0x49, 'document-format', 'application/pdf'],
    ];
    try {
        $a = $nurPruefen ? ipp_senden($url, IPP_AUFTRAG_PRUEFEN, $attribute) : ipp_senden($url, IPP_DRUCKEN, $attribute, $pdf);
    } catch (IppException $ex) {
        return ['ok' => false, 'auftrag' => null, 'fehler' => $ex->getMessage()];
    }
    if ($a['status'] >= 0x0100) {
        return ['ok' => false, 'auftrag' => null, 'fehler' => 'Der Drucker meldet: ' . ipp_fehlertext($a)];
    }
    return ['ok' => true, 'auftrag' => isset($a['attribute']['job-id'][0]) ? (int)$a['attribute']['job-id'][0] : null, 'fehler' => ''];
}
