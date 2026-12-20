<?php
declare(strict_types=1);

/**
 * Einstieg des Connectors. Alles läuft über diese Datei.
 *
 *   ?p=melden&fz=<Zugang>   Seite für das Handy (aus dem QR-Code)
 *   ?p=position             Meldung des Handys (POST, verschlüsselt)
 *   /<Code>, /e/<Code>      Einladungsseite einer Veranstaltung
 *   oder ?e=<Code>
 *   ?p=rueckmeldung         Rückmeldung auf eine Einladung (POST, verschlüsselt)
 *   ?p=koppeln              einmalige Kopplung mit OV-Multitool (POST)
 *   ?p=fahrzeuge            Liste der Zugänge setzen (POST, signiert)
 *   ?p=veranstaltungen      Veranstaltungen und Einladungen setzen (POST, signiert)
 *   ?p=abholen              Standortmeldungen abholen (POST, signiert)
 *   ?p=rueckmeldungen       Rückmeldungen abholen (POST, signiert)
 *   ?p=bestand&g=<Zugang>   Seite "ist am Lagerort" (QR am Funkgerät/Koffer)
 *   ?p=bestandsmeldung      Meldung dazu (POST, verschlüsselt)
 *   ?p=bestandsliste        Zugänge setzen (POST, signiert)
 *   ?p=bestand_abholen      Bestandsmeldungen abholen (POST, signiert)
 *   ?p=zaehler&z=<Zugang>   Seite "Zählerstand melden" (QR am Zähler)
 *   ?p=zaehlerstand         Meldung dazu (POST, verschlüsselt)
 *   ?p=zaehlerliste         Zugänge setzen (POST, signiert)
 *   ?p=zaehler_abholen      Zählerstände abholen (POST, signiert)
 *   ?p=umfrage&u=<Code>     Abstimmung: Umfrage mit einer oder mehreren Seiten
 *   /<Code>                 dito über die kurze Adresse, wenn der Code keine Einladung ist
 *   ?p=umfrage_antwort      Antwort auf eine Abstimmung (POST, verschlüsselt)
 *   ?p=umfragen             Abstimmungen setzen (POST, signiert)
 *   ?p=umfrage_abholen      Antworten abholen (POST, signiert)
 *   ?p=getraenke&t=<Zugang> Seite „Getränke melden" (QR am Lagerplatz)
 *   ?p=getraenkemeldung     Meldung dazu (POST, verschlüsselt)
 *   ?p=strich&t=<Zugang>    Strichliste (NFC-Tag am Kühlschrank); mit &d=<Getränk> entsteht der Strich von selbst.
 *                           Der Strich geht als Getränkemeldung ein.
 *   ?p=strichname           Name fürs Cookie der Strichliste (POST, verschlüsselt)
 *   ?p=getraenkeliste       Zugänge und Getränke setzen (POST, signiert)
 *   ?p=getraenke_abholen    Getränkemeldungen abholen (POST, signiert)
 *   ?p=einweisung&t=<Zugang> Formular „Einweisung in Fahrzeuge" (QR in der Fahrzeughalle; Schlüssel der Liste hinter dem #)
 *   ?p=einweisungsmeldung   Meldung dazu (POST, verschlüsselt)
 *   ?p=einweisungsliste     Zugang und verschlüsselte Fahrzeugliste setzen (POST, signiert)
 *   ?p=einweisung_abholen   Meldungen abholen (POST, signiert)
 *   ?p=funk&t=<Zugang>      Seite „Funkmessung": Feldstärke und Funkzelle mit Standort
 *   ?p=funkmessung          Messung dazu (POST, verschlüsselt)
 *   ?p=funkzugang           Zugänge setzen (POST, signiert)
 *   ?p=funk_abholen         Messungen abholen (POST, signiert)
 *   ?p=abmelden&a=<Kennung> Abmeldeseite des Newsletters (GET zeigt, POST meldet ab)
 *   ?p=abmeldungen_abholen  Abmeldungen abholen (POST, signiert)
 *   ?p=zustand              Zahlen für OV-Multitool (POST, signiert)
 *   ?p=pruefung             Selbstprüfung: Dateien und Befunde (POST, signiert)
 *   ?p=einstellungen        Betreiber, Impressum, Datenschutz setzen (POST, signiert)
 *   sonst                   Startseite: Feld für den Einladungscode
 *
 * Die kurze Adresse (z. B. https://i.example.de/AB23CD, auch mit /e/ davor)
 * kommt über eine Umschreibregel des Webservers hier an; siehe public/.htaccess.
 */
require dirname(__DIR__) . '/src/connector.php';

header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header('X-Robots-Tag: noindex, nofollow');
header('X-Frame-Options: DENY');

/** Nur echte Zeichenketten annehmen – ?fz[]=… käme sonst als "Array" an */
function nur_text(mixed $wert): string
{
    return is_string($wert) ? trim($wert) : '';
}

$p = nur_text($_GET['p'] ?? '');
$token = nur_text($_GET['fz'] ?? '');

// Einladungscode: aus ?e= oder aus dem Pfad hinter index.php (kurze Adresse)
$code = nur_text($_GET['e'] ?? '');
// Zugang der Bestandsmeldung (QR am Funkgerät oder am Koffer)
if ($token === '') {
    $token = nur_text($_GET['g'] ?? '');
}
if ($token === '') {
    $token = nur_text($_GET['z'] ?? '');
}
if ($token === '') {
    $token = nur_text($_GET['t'] ?? '');
}
if ($code === '' && ($_SERVER['PATH_INFO'] ?? '') !== '') {
    // /index.php/AB23CD und /index.php/e/AB23CD meinen dasselbe
    $code = (string)preg_replace('#^e/#', '', trim(nur_text($_SERVER['PATH_INFO']), '/'));
}
// Code einer Abstimmung: ?u=…; über die kurze Adresse kommt er als ?e= an
if ($code === '' && nur_text($_GET['u'] ?? '') !== '') {
    $code = nur_text($_GET['u']);
    $p = $p === '' ? 'umfrage' : $p;
}
if ($code !== '' && $p === '') {
    $p = 'einladung';
}

// Andere Verfahren als diese drei hat der Connector nicht zu beantworten
if (!in_array(strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')), ['GET', 'HEAD', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, HEAD, POST');
    header('Content-Type: text/plain; charset=UTF-8');
    exit("Nur GET, HEAD und POST.
");
}

// Ohne verschlüsselte Verbindung nehmen wir nichts entgegen und geben nichts heraus
if (!con_https()) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=UTF-8');
    exit("Dieser Dienst arbeitet nur über https.\n");
}

/** JSON beantworten und dabei signieren, wenn die Kopplung steht */
function antwort(array $daten, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=UTF-8');
    $koerper = (string)json_encode($daten, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if (con_gekoppelt()) {
        $sig = con_signiere($koerper);
        if ($sig !== '') {
            header('X-Signatur: ' . $sig);
        }
    }
    echo $koerper;
    exit;
}

function fehler(string $text, int $code = 400): never
{
    antwort(['ok' => false, 'fehler' => $text], $code);
}

/**
 * Kopfzeilen der beiden offenen Seiten.
 *
 * Die Seiten laden nur ihr eigenes Skript, dürfen nirgends eingebettet werden
 * und sollen in keinem Zwischenspeicher landen – auf ihnen steht, wohin ein
 * Fahrzeug gehört oder wozu jemand eingeladen ist.
 */
function seiten_kopf(bool $html = false): void
{
    header('Content-Type: text/' . ($html ? 'html' : 'plain') . '; charset=UTF-8');
    header('Cache-Control: no-store, private');
    header("Content-Security-Policy: default-src 'none'; script-src 'self'; style-src 'unsafe-inline'; "
        . "connect-src 'self'; form-action 'self'; base-uri 'none'; frame-ancestors 'none'");
}

/** Rumpf lesen – mit Deckel, damit niemand den Server vollschreibt */
function koerper_lesen(int $hoechstens = 65536): string
{
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > $hoechstens) {
        fehler('Die Anfrage ist zu groß.', 413);
    }
    $roh = (string)file_get_contents('php://input', false, null, 0, $hoechstens + 1);
    if (strlen($roh) > $hoechstens) {
        fehler('Die Anfrage ist zu groß.', 413);
    }
    return $roh;
}

try {
    // Kurze Codes (Einladung, Abstimmung) ließen sich durchprobieren. Wer zu oft
    // danebengreift, bekommt deshalb eine Stunde lang gar keine Antwort mehr –
    // auch keinen Treffer. Die langen Zugänge der QR-Codes sind nicht zu erraten.
    if (in_array($p, ['einladung', 'rueckmeldung', 'umfrage', 'umfrage_antwort'], true) && con_gesperrt()) {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            fehler('Zu viele Versuche von diesem Anschluss. Bitte später erneut.', 429);
        }
        seiten_kopf();
        http_response_code(429);
        exit("Zu viele Versuche von diesem Anschluss. Bitte später erneut.\n");
    }
    switch ($p) {
        /* ---------------- Kopplung ---------------- */
        case 'koppeln':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                fehler('Nur POST.', 405);
            }
            $daten = json_decode(koerper_lesen(), true);
            if (!is_array($daten)) {
                fehler('Kein gültiges JSON.');
            }
            antwort(['ok' => true] + con_koppeln(
                (string)($daten['code'] ?? ''),
                (string)($daten['pubkey'] ?? '')
            ));

        /* ---------------- Meldung vom Handy ---------------- */
        case 'position':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                fehler('Nur POST.', 405);
            }
            $daten = json_decode(koerper_lesen(), true);
            if (!is_array($daten)) {
                fehler('Kein gültiges JSON.');
            }
            // Zusätzlich je Absender bremsen, damit niemand fremde Zugänge durchprobiert
            if (!con_limit_frei('ip:' . con_anschluss(), 300)) {
                fehler('Zu viele Meldungen von diesem Anschluss. Bitte später erneut.', 429);
            }
            con_meldung_ablegen(nur_text($daten['fz'] ?? ''), nur_text($daten['daten'] ?? ''));
            antwort(['ok' => true]);

        /* ---------------- Von OV-Multitool, signiert ---------------- */
        case 'fahrzeuge':
            $daten = con_pruefe_anfrage(koerper_lesen(), (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'fahrzeuge');
            $anzahl = con_fahrzeuge_setzen((array)($daten['fahrzeuge'] ?? []));
            con_notiz('fahrzeuge.gesetzt', (string)$anzahl);
            antwort(['ok' => true, 'fahrzeuge' => $anzahl]);

        case 'abholen':
            $daten = con_pruefe_anfrage(koerper_lesen(), (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'abholen');
            con_alte_wegwerfen('meldungen');
            [$liste, $quittung] = con_abholen('abholen', $daten, 'con_meldungen_abholen');
            antwort(['ok' => true, 'meldungen' => $liste] + $quittung);

        /* ---------------- Rückmeldung auf eine Einladung ---------------- */
        case 'rueckmeldung':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                fehler('Nur POST.', 405);
            }
            $daten = json_decode(koerper_lesen(), true);
            if (!is_array($daten)) {
                fehler('Kein gültiges JSON.');
            }
            // Auch hier je Absender bremsen, damit niemand Codes durchprobiert
            if (!con_limit_frei('ip:' . con_anschluss(), 300)) {
                fehler('Zu viele Anfragen von diesem Anschluss. Bitte später erneut.', 429);
            }
            con_rueckmeldung_ablegen(nur_text($daten['code'] ?? ''), nur_text($daten['daten'] ?? ''));
            antwort(['ok' => true]);

        /* ---------------- Von OV-Multitool, signiert ---------------- */
        case 'veranstaltungen':
            $daten = con_pruefe_anfrage(koerper_lesen(131072),
                (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'veranstaltungen');
            $res = con_veranstaltungen_setzen(
                (array)($daten['veranstaltungen'] ?? []),
                (array)($daten['einladungen'] ?? [])
            );
            con_notiz('veranstaltungen.gesetzt', $res['veranstaltungen'] . '/' . $res['einladungen']);
            antwort(['ok' => true] + $res);

        case 'rueckmeldungen':
            $daten = con_pruefe_anfrage(koerper_lesen(), (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'rueckmeldungen');
            con_alte_wegwerfen('rueckmeldungen');
            [$liste, $quittung] = con_abholen('rueckmeldungen', $daten, 'con_rueckmeldungen_abholen');
            antwort(['ok' => true, 'rueckmeldungen' => $liste] + $quittung);

        /* ---------------- Bestand: Meldung vom Handy ---------------- */
        case 'bestandsmeldung':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                fehler('Nur POST.', 405);
            }
            $daten = json_decode(koerper_lesen(), true);
            if (!is_array($daten)) {
                fehler('Kein gültiges JSON.');
            }
            if (!con_limit_frei('ip:' . con_anschluss(), 300)) {
                fehler('Zu viele Meldungen von diesem Anschluss. Bitte später erneut.', 429);
            }
            con_bestandsmeldung_ablegen(nur_text($daten['g'] ?? ''), nur_text($daten['daten'] ?? ''));
            antwort(['ok' => true]);

        /* ---------------- Bestand: von OV-Multitool, signiert ---------------- */
        case 'bestandsliste':
            $daten = con_pruefe_anfrage(koerper_lesen(131072),
                (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'bestandsliste');
            $anzahl = con_bestand_setzen((array)($daten['bestand'] ?? []));
            con_notiz('bestand.gesetzt', (string)$anzahl);
            antwort(['ok' => true, 'bestand' => $anzahl]);

        case 'bestand_abholen':
            $daten = con_pruefe_anfrage(koerper_lesen(), (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'bestand_abholen');
            con_alte_wegwerfen('bestandsmeldungen');
            [$liste, $quittung] = con_abholen('bestand_abholen', $daten, 'con_bestandsmeldungen_abholen');
            antwort(['ok' => true, 'meldungen' => $liste] + $quittung);

        /* ---------------- Zähler: Meldung vom Handy ---------------- */
        case 'zaehlerstand':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                fehler('Nur POST.', 405);
            }
            $daten = json_decode(koerper_lesen(), true);
            if (!is_array($daten)) {
                fehler('Kein gültiges JSON.');
            }
            if (!con_limit_frei('ip:' . con_anschluss(), 300)) {
                fehler('Zu viele Meldungen von diesem Anschluss. Bitte später erneut.', 429);
            }
            con_zaehlerstand_ablegen(nur_text($daten['z'] ?? ''), nur_text($daten['daten'] ?? ''));
            antwort(['ok' => true]);

        /* ---------------- Zähler: von OV-Multitool, signiert ---------------- */
        case 'zaehlerliste':
            $daten = con_pruefe_anfrage(koerper_lesen(131072),
                (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'zaehlerliste');
            $anzahl = con_zaehler_setzen((array)($daten['zaehler'] ?? []));
            con_notiz('zaehler.gesetzt', (string)$anzahl);
            antwort(['ok' => true, 'zaehler' => $anzahl]);

        case 'zaehler_abholen':
            $daten = con_pruefe_anfrage(koerper_lesen(), (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'zaehler_abholen');
            con_alte_wegwerfen('zaehlerstaende');
            [$liste, $quittung] = con_abholen('zaehler_abholen', $daten, 'con_zaehlerstaende_abholen');
            antwort(['ok' => true, 'meldungen' => $liste] + $quittung);

        /* ---------------- Abstimmung: Antwort aus dem Browser ---------------- */
        case 'umfrage_antwort':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                fehler('Nur POST.', 405);
            }
            $daten = json_decode(koerper_lesen(CON_MAX_ANTWORT + 1024), true);
            if (!is_array($daten)) {
                fehler('Kein gültiges JSON.');
            }
            if (!con_limit_frei('ip:' . con_anschluss(), 300)) {
                fehler('Zu viele Anfragen von diesem Anschluss. Bitte später erneut.', 429);
            }
            con_umfrage_antwort_ablegen(nur_text($daten['u'] ?? ''), nur_text($daten['daten'] ?? ''));
            antwort(['ok' => true]);

        /* ---------------- Abstimmungen: von OV-Multitool, signiert ---------------- */
        case 'umfragen':
            $daten = con_pruefe_anfrage(koerper_lesen(1048576),
                (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'umfragen');
            $anzahl = con_umfragen_setzen((array)($daten['umfragen'] ?? []));
            con_notiz('umfragen.gesetzt', (string)$anzahl);
            antwort(['ok' => true, 'umfragen' => $anzahl]);

        case 'umfrage_abholen':
            $daten = con_pruefe_anfrage(koerper_lesen(), (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'umfrage_abholen');
            con_alte_wegwerfen('umfrageantworten');
            [$liste, $quittung] = con_abholen('umfrage_abholen', $daten, 'con_umfrage_antworten_abholen');
            antwort(['ok' => true, 'antworten' => $liste] + $quittung);

        /* ---------------- Getränke: Meldung vom Handy ---------------- */
        case 'getraenkemeldung':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                fehler('Nur POST.', 405);
            }
            $daten = json_decode(koerper_lesen(), true);
            if (!is_array($daten)) {
                fehler('Kein gültiges JSON.');
            }
            if (!con_limit_frei('ip:' . con_anschluss(), 300)) {
                fehler('Zu viele Meldungen von diesem Anschluss. Bitte später erneut.', 429);
            }
            con_getraenkemeldung_ablegen(nur_text($daten['t'] ?? ''), nur_text($daten['daten'] ?? ''));
            antwort(['ok' => true]);

        /* ---------------- Strichliste: Name fürs Cookie ---------------- */
        case 'strichname':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                fehler('Nur POST.', 405);
            }
            $daten = json_decode(koerper_lesen(), true);
            if (!is_array($daten)) {
                fehler('Kein gültiges JSON.');
            }
            if (!con_limit_frei('ip:' . con_anschluss(), 300)) {
                fehler('Zu viele Meldungen von diesem Anschluss. Bitte später erneut.', 429);
            }
            $name = nur_text($daten['name'] ?? '');
            if (con_getraenke(nur_text($daten['t'] ?? '')) === null || !con_strichname_gueltig($name)) {
                fehler('Das ist kein gültiger Name für diese Strichliste.');
            }
            con_strichname_merken($name);
            antwort(['ok' => true]);

        /* ---------------- Strichliste: Seite hinter dem NFC-Tag ---------------- */
        case 'strich':
            $eintrag = con_getraenke($token);
            if ($eintrag === null && !con_fehlgriff()) {
                seiten_kopf();
                http_response_code(429);
                exit("Zu viele Versuche von diesem Anschluss. Bitte später erneut.\n");
            }
            $name = nur_text($_COOKIE[CON_STRICH_COOKIE] ?? '');
            $name = con_strichname_gueltig($name) ? $name : '';
            if ($eintrag !== null && $name !== '') {
                con_strichname_merken($name);   // wer die Seite nutzt, bleibt angemeldet
            }
            seiten_kopf(true);
            require dirname(__DIR__) . '/src/seite_strich.php';
            exit;

        /* ---------------- Getränke: von OV-Multitool, signiert ---------------- */
        case 'getraenkeliste':
            $daten = con_pruefe_anfrage(koerper_lesen(262144),
                (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'getraenkeliste');
            $anzahl = con_getraenke_setzen((array)($daten['getraenke'] ?? []));
            con_notiz('getraenke.gesetzt', (string)$anzahl);
            antwort(['ok' => true, 'getraenke' => $anzahl]);

        case 'getraenke_abholen':
            $daten = con_pruefe_anfrage(koerper_lesen(), (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'getraenke_abholen');
            con_alte_wegwerfen('getraenkemeldungen');
            [$liste, $quittung] = con_abholen('getraenke_abholen', $daten, 'con_getraenkemeldungen_abholen');
            antwort(['ok' => true, 'meldungen' => $liste] + $quittung);

        /* ---------------- Getränke: Seite am Lagerplatz ---------------- */
        case 'getraenke':
            $eintrag = con_getraenke($token);
            if ($eintrag === null && !con_fehlgriff()) {
                seiten_kopf();
                http_response_code(429);
                exit("Zu viele Versuche von diesem Anschluss. Bitte später erneut.\n");
            }
            seiten_kopf(true);
            require dirname(__DIR__) . '/src/seite_getraenke.php';
            exit;

        /* ---------------- Einweisung: Meldung vom Handy ---------------- */
        case 'einweisungsmeldung':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                fehler('Nur POST.', 405);
            }
            $daten = json_decode(koerper_lesen(), true);
            if (!is_array($daten)) {
                fehler('Kein gültiges JSON.');
            }
            if (!con_limit_frei('ip:' . con_anschluss(), 300)) {
                fehler('Zu viele Meldungen von diesem Anschluss. Bitte später erneut.', 429);
            }
            con_einweisungsmeldung_ablegen(nur_text($daten['t'] ?? ''), nur_text($daten['daten'] ?? ''));
            antwort(['ok' => true]);

        /* ---------------- Einweisung: von OV-Multitool, signiert ---------------- */
        case 'einweisungsliste':
            $daten = con_pruefe_anfrage(koerper_lesen(262144),
                (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'einweisungsliste');
            $anzahl = con_einweisung_setzen((array)($daten['einweisung'] ?? []));
            con_notiz('einweisung.gesetzt', (string)$anzahl);
            antwort(['ok' => true, 'einweisung' => $anzahl]);

        case 'einweisung_abholen':
            $daten = con_pruefe_anfrage(koerper_lesen(), (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'einweisung_abholen');
            con_alte_wegwerfen('einweisungsmeldungen');
            [$liste, $quittung] = con_abholen('einweisung_abholen', $daten, 'con_einweisungsmeldungen_abholen');
            antwort(['ok' => true, 'meldungen' => $liste] + $quittung);

        /* ---------------- Einweisung: Formular vom QR-Code ---------------- */
        case 'einweisung':
            $eintrag = con_einweisung($token);
            if ($eintrag === null && !con_fehlgriff()) {
                seiten_kopf();
                http_response_code(429);
                exit("Zu viele Versuche von diesem Anschluss. Bitte später erneut.\n");
            }
            seiten_kopf(true);
            require dirname(__DIR__) . '/src/seite_einweisung.php';
            exit;

        /* ---------------- Funkmessung: Messung vom Handy ---------------- */
        case 'funkmessung':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                fehler('Nur POST.', 405);
            }
            $daten = json_decode(koerper_lesen(), true);
            if (!is_array($daten)) {
                fehler('Kein gültiges JSON.');
            }
            if (!con_limit_frei('ipf:' . con_anschluss(), CON_LIMIT_FUNK_ANSCHLUSS)) {
                fehler('Zu viele Messungen von diesem Anschluss. Bitte später erneut.', 429);
            }
            con_funkmessung_ablegen(nur_text($daten['t'] ?? ''), nur_text($daten['daten'] ?? ''));
            antwort(['ok' => true]);

        /* ---------------- Funkmessung: von OV-Multitool, signiert ---------------- */
        case 'funkzugang':
            $daten = con_pruefe_anfrage(koerper_lesen(), (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'funkzugang');
            $anzahl = con_funk_setzen((array)($daten['zugaenge'] ?? []));
            con_notiz('funk.gesetzt', (string)$anzahl);
            antwort(['ok' => true, 'zugaenge' => $anzahl]);

        case 'funk_abholen':
            $daten = con_pruefe_anfrage(koerper_lesen(), (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'funk_abholen');
            con_alte_wegwerfen('funkmessungen');
            [$liste, $quittung] = con_abholen('funk_abholen', $daten, 'con_funkmessungen_abholen');
            antwort(['ok' => true, 'meldungen' => $liste] + $quittung);

        /* ---------------- Funkmessung: Seite vom QR-Code ---------------- */
        case 'funk':
            $bekannt = con_funk($token) !== null;
            if (!$bekannt && !con_fehlgriff()) {
                seiten_kopf();
                http_response_code(429);
                exit("Zu viele Versuche von diesem Anschluss. Bitte später erneut.\n");
            }
            seiten_kopf(true);
            require dirname(__DIR__) . '/src/seite_funk.php';
            exit;

        /* ---------------- Newsletter: abmelden ---------------- */
        case 'abmelden':
            $kennung = strtolower(nur_text($_POST['a'] ?? $_GET['a'] ?? ''));
            $erledigt = false;
            $fehlerText = '';
            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                try {
                    con_abmeldung_ablegen($kennung);
                    $erledigt = true;
                    con_notiz('abmeldung', '');
                } catch (ConException $ex) {
                    $fehlerText = $ex->getMessage();
                }
            }
            seiten_kopf(true);
            require dirname(__DIR__) . '/src/seite_abmelden.php';
            exit;

        case 'abmeldungen_abholen':
            $daten = con_pruefe_anfrage(koerper_lesen(), (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'abmeldungen_abholen');
            [$liste, $quittung] = con_abholen('abmeldungen_abholen', $daten, 'con_abmeldungen_abholen');
            antwort(['ok' => true, 'abmeldungen' => $liste] + $quittung);

        /* ---------------- Abstimmung: die Umfrageseite ---------------- */
        case 'umfrage':
            $umfrage = con_umfrage($code);
            if ($umfrage === null && !con_fehlgriff()) {
                seiten_kopf();
                http_response_code(429);
                exit("Zu viele Versuche von diesem Anschluss. Bitte später erneut.\n");
            }
            seiten_kopf(true);
            require dirname(__DIR__) . '/src/seite_umfrage.php';
            exit;

        /* ---------------- Zähler: Seite am Zähler ---------------- */
        case 'zaehler':
            $eintrag = con_zaehler($token);
            if ($eintrag === null && !con_fehlgriff()) {
                seiten_kopf();
                http_response_code(429);
                exit("Zu viele Versuche von diesem Anschluss. Bitte später erneut.\n");
            }
            seiten_kopf(true);
            require dirname(__DIR__) . '/src/seite_zaehler.php';
            exit;

        /* ---------------- Bestand: Seite am Lagerort ---------------- */
        case 'bestand':
            $eintrag = con_bestand($token);
            if ($eintrag === null && !con_fehlgriff()) {
                seiten_kopf();
                http_response_code(429);
                exit("Zu viele Versuche von diesem Anschluss. Bitte später erneut.\n");
            }
            seiten_kopf(true);
            require dirname(__DIR__) . '/src/seite_bestand.php';
            exit;

        /* ---------------- Zahlen für OV-Multitool ---------------- */
        case 'zustand':
            con_pruefe_anfrage(koerper_lesen(), (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'zustand');
            antwort(['ok' => true, 'zustand' => con_status()]);

        /* ---------------- Fußzeile: Betreiber, Impressum, Datenschutz ---------------- */
        case 'einstellungen':
            $daten = con_pruefe_anfrage(koerper_lesen(), (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'einstellungen');
            $neu = con_einstellungen_setzen((array)($daten['einstellungen'] ?? []));
            con_notiz('einstellungen.gesetzt', implode(',', array_keys(array_filter($neu))));
            antwort(['ok' => true, 'einstellungen' => $neu]);

        /* ---------------- Selbstprüfung für OV-Multitool ---------------- */
        case 'pruefung':
            con_pruefe_anfrage(koerper_lesen(), (string)($_SERVER['HTTP_X_SIGNATUR'] ?? ''), 'pruefung');
            antwort(['ok' => true, 'pruefung' => con_pruefung()]);

        /* ---------------- Einladungsseite ---------------- */
        case 'einladung':
            $einladung = con_einladung($code);
            // Einladungen und Abstimmungen teilen sich die kurze Adresse
            if ($einladung === null && ($umfrage = con_umfrage($code)) !== null) {
                seiten_kopf(true);
                require dirname(__DIR__) . '/src/seite_umfrage.php';
                exit;
            }
            // Wer die richtige Adresse hat, darf sie beliebig oft öffnen.
            // Wer daneben greift, wird gebremst – sonst ließen sich Codes durchprobieren.
            if ($einladung === null && !con_fehlgriff()) {
                seiten_kopf();
                http_response_code(429);
                exit("Zu viele Versuche von diesem Anschluss. Bitte später erneut.\n");
            }
            seiten_kopf(true);
            require dirname(__DIR__) . '/src/seite_einladung.php';
            exit;

        /* ---------------- Seite für das Handy ---------------- */
        case 'melden':
            $bekannt = con_fahrzeug($token) !== null;
            if (!$bekannt && !con_fehlgriff()) {
                seiten_kopf();
                http_response_code(429);
                exit("Zu viele Versuche von diesem Anschluss. Bitte später erneut.\n");
            }
            seiten_kopf(true);
            require dirname(__DIR__) . '/src/seite_melden.php';
            exit;

        /* ---------------- Startseite ---------------- */
        default:
            // Hier stehen bewusst keine Zahlen: Wie viele Fahrzeuge oder
            // Einladungen es gibt, geht nur OV-Multitool etwas an (?p=zustand).
            $gekoppelt = con_gekoppelt();
            $schreibbar = is_writable(con_dir());
            seiten_kopf(true);
            require dirname(__DIR__) . '/src/seite_start.php';

            // Beim ersten Aufruf den Kopplungscode anlegen
            if (!$gekoppelt) {
                con_kopplungscode();
            }
            exit;
    }
} catch (ConException $ex) {
    // 429 heißt für die Seite der Funkmessung: merken und später noch einmal schicken
    fehler($ex->getMessage(), $ex->getCode() === 429 ? 429 : 400);
} catch (Throwable $ex) {
    con_notiz('fehler', $ex->getMessage());
    fehler('Unerwarteter Fehler.', 500);
}
