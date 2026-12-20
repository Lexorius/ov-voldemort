<?php
declare(strict_types=1);

/**
 * OV-Multitool-Connector: Briefkasten für alles, was von außen hereinkommt.
 *
 * Der Connector steht auf einem öffentlich erreichbaren Webserver und hat
 * zwei Aufgaben:
 *
 *   Fahrzeuge       – Standortmeldungen von Handys (QR-Code im Fahrzeug)
 *   Veranstaltungen – Rückmeldungen auf Einladungen (kurze Adresse mit Code)
 *   Bestand         – "ist am Lagerort" für Funkgeräte und ganze Gruppen
 *   Zähler          – Zählerstände für Strom, Gas und Wasser
 *   Abstimmungen    – Umfragen mit einer oder mehreren Seiten, Antworten verschlüsselt
 *   Getränke        – „ist leer" oder „wird knapp" vom QR-Code am Lagerplatz; Strichliste per NFC-Tag
 *   Newsletter      – der Abmeldelink: wer nichts mehr bekommen will, landet auf einer Sperrliste
 *   Einweisung      – Formular „Einweisung in Fahrzeuge" vom QR-Code in der Fahrzeughalle
 *   Funkmessung     – Feldstärke und Funkzelle mit dem Standort des Handys
 *
 * Beides nimmt er entgegen und gibt es an OV-Multitool weiter – mehr nicht.
 *
 * Zwei Dinge sind wichtig:
 *
 * 1. Er kann die Meldungen nicht lesen. Das Handy verschlüsselt sie im Browser
 *    für den öffentlichen Schlüssel von OV-Multitool; hier liegt nur Geheimtext,
 *    und der wird gelöscht, sobald OV-Multitool den Empfang bestätigt hat.
 * 1a. Er kennt die Fahrzeuge nicht. Gespeichert werden nur Prüfsummen der
 *    Zugänge; Bezeichnung und Kennzeichen stehen im Anker der Adresse
 *    (hinter dem #) und erreichen den Server nie.
 * 1b. Von den Veranstaltungen kennt er nur, was die Einladungsseite zeigen
 *    muss: Titel, Zeitpunkt, Ort und den Hinweistext. Wer eingeladen ist,
 *    weiß er nicht – von den Einladungscodes liegen nur Prüfsummen hier,
 *    und die Rückmeldungen sind verschlüsselt.
 * 1c. Von den Abstimmungen kennt er die Fragen – die Seite muss sie zeigen.
 *    Die Antworten nicht: Sie kommen verschlüsselt an, liegen verschlüsselt
 *    und sind nach dem Abholen weg.
 * 1d. Die Fahrzeuge der Einweisung kennt er nicht, obwohl das Formular sie zeigt: Die Liste liegt
 *    hier als Geheimtext. Der Schlüssel steht im QR-Code hinter dem # und erreicht den Server nie;
 *    erst der Browser entschlüsselt.
 * 1e. Wer auf der Strichliste steht, weiß er nicht: Der Name liegt im Cookie des Handys, aber nur als
 *    Geheimtext; der Schlüssel steht im NFC-Tag hinter dem #. Der Strich kommt verschlüsselt an.
 * 1f. Von einer Funkmessung sieht er nichts: Feldstärke, Funkzelle, Standort, Zeitpunkt und Name
 *    verschlüsselt der Browser gemeinsam. Hier liegt, wann ein Paket ankam – nicht, was drinsteht.
 * 2. Er redet nur mit einem gekoppelten OV-Multitool. Die Kopplung passiert
 *    einmalig mit einem Code, danach ist jede Anfrage signiert.
 *
 * Gespeichert wird in Dateien unterhalb von daten/ – keine Datenbank nötig.
 */

const CON_VERSION = '1.12.0';

/** Höchstalter einer signierten Anfrage in Sekunden (gegen Wiedereinspielen) */
const CON_ZEITFENSTER = 300;
/** Meldungen je Fahrzeug und Stunde */
const CON_LIMIT_STUNDE = 120;
/** Mehr als so viele unabgeholte Meldungen hebt der Connector nicht auf */
const CON_MAX_OFFEN = 500;
/** Größte erlaubte Meldung in Byte */
const CON_MAX_MELDUNG = 4096;
/** Rückmeldungen je Einladung und Stunde */
const CON_LIMIT_EINLADUNG = 20;
/** Bestandsmeldungen je Zugang und Stunde */
const CON_LIMIT_BESTAND = 60;
/** Zählerstände je Zugang und Stunde */
const CON_LIMIT_ZAEHLER = 30;
/** Fehlgriffe je Anschluss und Stunde (Zugänge oder Codes durchprobieren) */
const CON_LIMIT_FEHLGRIFF = 60;
/** So lange hebt der Connector Unabgeholtes auf, dann wirft er es weg (Tage) */
const CON_AUFHEBEN_TAGE = 30;
/** Größte erlaubte Rückmeldung in Byte */
const CON_MAX_RUECKMELDUNG = 8192;
/** Antworten je Abstimmung und Stunde – eine Helferversammlung stimmt in Minuten ab */
const CON_LIMIT_UMFRAGE = 300;
/** Größte erlaubte Antwort auf eine Abstimmung in Byte */
const CON_MAX_ANTWORT = 16384;
/** Was eine Frage sein kann */
const CON_UMFRAGE_TYPEN = ['einfach', 'mehrfach', 'skala', 'janein', 'text', 'hinweis'];
/** Getränkemeldungen je Lagerplatz und Stunde – Striche zählen mit, und nach dem Dienst haben alle Durst */
const CON_LIMIT_GETRAENKE = 300;
/** Cookie der Strichliste: der Name als Geheimtext. Länger als 400 Tage hebt kein Browser ein Cookie auf. */
const CON_STRICH_COOKIE = 'ovb_strich';
const CON_STRICH_COOKIE_TAGE = 400;
/** Was eine Getränkemeldung sagen kann */
const CON_GETRAENKE_STAND = ['leer', 'knapp', 'ok'];
/** Einweisungen je Zugang und Stunde – nach einer Ausbildung melden viele kurz nacheinander */
const CON_LIMIT_EINWEISUNG = 60;
/** Größte verschlüsselte Fahrzeugliste in Byte (base64url) */
const CON_MAX_EINWEISUNGSLISTE = 65536;
/** Funkmessungen je Zugang und Stunde – auf einer Messfahrt tippen mehrere alle paar Sekunden eine */
const CON_LIMIT_FUNK = 1200;
/** Funkmessungen je Anschluss und Stunde – eigener Zähler: aus dem Funkloch kommen die gemerkten auf einmal */
const CON_LIMIT_FUNK_ANSCHLUSS = 900;
/** Abmeldungen vom Newsletter je Anschluss und Stunde */
const CON_LIMIT_ABMELDUNG = 20;

class ConException extends RuntimeException
{
}

/** Läuft die Anfrage über https? Hinter einem Proxy zählt X-Forwarded-Proto. */
function con_https(): bool
{
    if (($_SERVER['HTTPS'] ?? '') !== '' && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }
    // Für lokale Versuche
    return in_array((string)($_SERVER['REMOTE_ADDR'] ?? ''), ['127.0.0.1', '::1'], true);
}

/* ==================================================================== */
/* Ablage                                                                */
/* ==================================================================== */

function con_dir(string $unter = ''): string
{
    $basis = dirname(__DIR__) . '/daten';
    if (!is_dir($basis)) {
        @mkdir($basis, 0770, true);
    }
    // Falls das Wurzelverzeichnis des Webservers doch auf den Ordner darüber zeigt.
    // Auch nachträglich: Ein von Hand angelegter Ordner wäre sonst ungeschützt.
    if (!is_file($basis . '/.htaccess')) {
        @file_put_contents($basis . '/.htaccess', "Require all denied\nDeny from all\n");
    }
    if (!is_file($basis . '/index.html')) {
        @file_put_contents($basis . '/index.html', '');
    }
    $pfad = $unter === '' ? $basis : $basis . '/' . trim($unter, '/');
    if ($unter !== '' && !is_dir($pfad)) {
        @mkdir($pfad, 0770, true);
    }
    return $pfad;
}

function con_lesen(string $datei, array $vorgabe = []): array
{
    $roh = @file_get_contents(con_dir() . '/' . $datei);
    $daten = is_string($roh) ? json_decode($roh, true) : null;
    return is_array($daten) ? $daten : $vorgabe;
}

/**
 * Lesen, ändern, schreiben – unter einer Sperre.
 * Ohne das könnten zwei gleichzeitige Meldungen denselben Zähler
 * überschreiben und so die Begrenzung aushebeln.
 */
function con_aendern(string $datei, callable $aendern): mixed
{
    $sperre = fopen(con_dir() . '/' . $datei . '.lock', 'c');
    if ($sperre === false) {
        throw new ConException('Die Ablage ist nicht beschreibbar.');
    }
    try {
        flock($sperre, LOCK_EX);
        $daten = con_lesen($datei);
        $ergebnis = $aendern($daten);
        con_schreiben($datei, $daten);
        return $ergebnis;
    } finally {
        flock($sperre, LOCK_UN);
        fclose($sperre);
    }
}

/** Schreiben mit Sperre, damit sich gleichzeitige Meldungen nicht überholen */
function con_schreiben(string $datei, array $daten): void
{
    $pfad = con_dir() . '/' . $datei;
    $tmp = $pfad . '.tmp' . bin2hex(random_bytes(4));
    file_put_contents($tmp, json_encode($daten, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    @chmod($tmp, 0660);
    rename($tmp, $pfad);
}

/* ==================================================================== */
/* Base64url und Schlüssel                                               */
/* ==================================================================== */

function con_b64u(string $daten): string
{
    return rtrim(strtr(base64_encode($daten), '+/', '-_'), '=');
}

function con_unb64u(string $text): string
{
    $text = rtrim(strtr(trim($text), '-_', '+/'), '=');
    $rest = strlen($text) % 4;
    if ($rest > 0) {
        $text .= str_repeat('=', 4 - $rest);
    }
    $roh = base64_decode($text, true);
    if ($roh === false) {
        throw new ConException('Ungültige Base64url-Zeichenkette.');
    }
    return $roh;
}

/** Öffentlichen P-256-Punkt (65 Byte) als PEM verpacken. Reine Funktion. */
function con_pubkey_pem(string $punkt): string
{
    if (strlen($punkt) !== 65 || $punkt[0] !== "\x04") {
        throw new ConException('Der öffentliche Schlüssel hat nicht die erwarteten 65 Byte.');
    }
    $der = hex2bin('3059301306072a8648ce3d020106082a8648ce3d030107034200') . $punkt;
    return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode($der), 64, "\n") . "-----END PUBLIC KEY-----\n";
}

/** Neues Schlüsselpaar: [PEM privat, öffentlicher Punkt (65 Byte)] */
function con_keypair(): array
{
    $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
    if (!$key) {
        throw new ConException('Schlüsselpaar konnte nicht erzeugt werden: ' . openssl_error_string());
    }
    openssl_pkey_export($key, $pem);
    $d = openssl_pkey_get_details($key);
    $punkt = "\x04" . str_pad((string)$d['ec']['x'], 32, "\x00", STR_PAD_LEFT)
                    . str_pad((string)$d['ec']['y'], 32, "\x00", STR_PAD_LEFT);
    return [(string)$pem, $punkt];
}

/* ==================================================================== */
/* Kopplung                                                              */
/* ==================================================================== */

function con_kopplung(): array
{
    return con_lesen('kopplung.json');
}

function con_gekoppelt(): bool
{
    $k = con_kopplung();
    return trim((string)($k['ov_pubkey'] ?? '')) !== '';
}

/**
 * Beim ersten Aufruf einen Kopplungscode erzeugen und in eine Datei legen.
 * Er steht bewusst nicht auf einer Webseite – wer koppeln will, braucht
 * Zugriff auf den Server.
 */
function con_kopplungscode(): string
{
    $pfad = con_dir() . '/kopplungscode.txt';
    $vorhanden = is_file($pfad) ? trim((string)file_get_contents($pfad)) : '';
    if ($vorhanden !== '') {
        return $vorhanden;
    }
    $code = strtoupper(bin2hex(random_bytes(9)));
    $code = implode('-', str_split($code, 6));   // z. B. A1B2C3-D4E5F6-071829
    file_put_contents($pfad, $code . "\n");
    @chmod($pfad, 0640);
    return $code;
}

/**
 * Kopplung durchführen: OV-Multitool schickt Code und seinen öffentlichen
 * Schlüssel, bekommt unseren zurück. Danach ist der Code verbraucht.
 */
function con_koppeln(string $code, string $ovPubkey): array
{
    if (con_gekoppelt()) {
        throw new ConException('Dieser Connector ist bereits gekoppelt. Zum Neukoppeln die Datei '
            . 'daten/kopplung.json auf dem Server löschen.');
    }
    if (!con_limit_frei('kopplung', 10)) {
        con_notiz('kopplung.gesperrt', '');
        throw new ConException('Zu viele Fehlversuche. Bitte eine Stunde warten.');
    }
    $erwartet = con_kopplungscode();
    if (!hash_equals($erwartet, strtoupper(trim($code)))) {
        con_notiz('kopplung.fehlversuch', '');
        usleep(300000);   // bremst Rateversuche zusätzlich
        throw new ConException('Der Kopplungscode stimmt nicht.');
    }
    $punkt = con_unb64u($ovPubkey);
    con_pubkey_pem($punkt);   // wirft, wenn er nicht taugt

    [$pem, $eigenerPunkt] = con_keypair();
    con_schreiben('kopplung.json', [
        'ov_pubkey'     => con_b64u($punkt),
        'eigener_pem'   => $pem,
        'eigener_punkt' => con_b64u($eigenerPunkt),
        'gekoppelt_am'  => date('c'),
    ]);
    @unlink(con_dir() . '/kopplungscode.txt');
    con_notiz('kopplung.ok', '');

    return ['pubkey' => con_b64u($eigenerPunkt), 'version' => CON_VERSION];
}

/* ==================================================================== */
/* Signaturen                                                            */
/* ==================================================================== */

/**
 * Anfrage von OV-Multitool prüfen: Signatur, Alter, Einmaligkeit.
 * Gibt den entschlüsselten Rumpf als Array zurück.
 */
function con_pruefe_anfrage(string $koerper, string $signatur, string $pfad = ''): array
{
    $k = con_kopplung();
    if (trim((string)($k['ov_pubkey'] ?? '')) === '') {
        throw new ConException('Dieser Connector ist noch nicht gekoppelt.');
    }
    $pem = con_pubkey_pem(con_unb64u((string)$k['ov_pubkey']));
    $ok = openssl_verify($koerper, con_unb64u($signatur), $pem, OPENSSL_ALGO_SHA256);
    if ($ok !== 1) {
        throw new ConException('Die Signatur stimmt nicht.');
    }

    $daten = json_decode($koerper, true);
    if (!is_array($daten)) {
        throw new ConException('Die Anfrage war kein gültiges JSON.');
    }
    $ts = (int)($daten['ts'] ?? 0);
    if (abs(time() - $ts) > CON_ZEITFENSTER) {
        throw new ConException('Die Anfrage ist zu alt oder die Uhren laufen auseinander.');
    }
    $nonce = (string)($daten['nonce'] ?? '');
    if ($nonce === '' || !con_nonce_neu($nonce, $ts)) {
        throw new ConException('Diese Anfrage gab es schon.');
    }
    // Sonst ließe sich eine mitgeschnittene Anfrage an einem anderen Zweck verwenden
    if ($pfad !== '' && (string)($daten['zweck'] ?? '') !== $pfad) {
        throw new ConException('Die Anfrage gehört zu einem anderen Zweck.');
    }
    return $daten;
}

/** Antwort signieren, damit OV-Multitool sicher ist, mit wem es spricht */
function con_signiere(string $koerper): string
{
    $k = con_kopplung();
    $pem = (string)($k['eigener_pem'] ?? '');
    if ($pem === '' || !openssl_sign($koerper, $sig, openssl_pkey_get_private($pem), OPENSSL_ALGO_SHA256)) {
        return '';
    }
    return con_b64u($sig);
}

/** Einmalkennungen merken, alte vergessen */
function con_nonce_neu(string $nonce, int $ts): bool
{
    if (!preg_match('/^[a-f0-9]{16,64}$/i', $nonce)) {
        return false;
    }
    return (bool)con_aendern('nonces.json', static function (array &$alle) use ($nonce, $ts): bool {
        $grenze = time() - CON_ZEITFENSTER * 2;
        $alle = array_filter($alle, static fn($t) => (int)$t >= $grenze);
        if (isset($alle[$nonce])) {
            return false;
        }
        $alle[$nonce] = $ts;
        return true;
    });
}

/**
 * Ein Fehlgriff: jemand hat einen Zugang oder einen Einladungscode versucht,
 * den es nicht gibt. Ein paar davon sind normal (alter QR-Code, vertippt) –
 * viele heißen: Hier probiert jemand durch.
 *
 * Gezählt wird je Anschluss, und nur die Fehlgriffe: Wer die richtige Adresse
 * hat, darf die Seite so oft öffnen, wie er mag.
 */
function con_fehlgriff(): bool
{
    return con_limit_frei('f:' . con_anschluss(), CON_LIMIT_FEHLGRIFF);
}

/**
 * Hat dieser Anschluss seine Fehlgriffe aufgebraucht? Dann bekommt er eine
 * Stunde lang auch auf einen richtigen Code keine Antwort mehr – sonst
 * verriete gerade die Antwort, welcher der durchprobierten Codes stimmt.
 */
function con_gesperrt(): bool
{
    $e = con_lesen('limit.json')['f:' . con_anschluss()] ?? null;
    return is_array($e) && time() - (int)($e['start'] ?? 0) < 3600 && (int)($e['anzahl'] ?? 0) >= CON_LIMIT_FEHLGRIFF;
}

/**
 * Kennung des Anschlusses für die Begrenzungen. Bei IPv6 zählt das Netz
 * (/64): Ein Anschluss hat dort Milliarden Adressen und könnte sonst mit
 * jeder Anfrage als neuer Absender auftreten.
 */
function con_anschluss(): string
{
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $roh = @inet_pton($ip);
    // ::ffff:1.2.3.4 ist eine IPv4-Adresse in IPv6-Schreibweise – die bleibt ganz
    if (is_string($roh) && strlen($roh) === 16 && !str_starts_with($roh, str_repeat("\0", 10) . "\xff\xff")) {
        $ip = bin2hex(substr($roh, 0, 8));
    }
    return substr(sha1($ip), 0, 16);
}

/* ==================================================================== */
/* Fahrzeuge                                                             */
/* ==================================================================== */

/**
 * Wie ein Zugang in der Ablage steht: als Prüfsumme, nie im Klartext.
 * Wer die Datei erbeutet, kann damit keine Meldungen abgeben – aus der
 * Prüfsumme lässt sich der Zugang nicht zurückrechnen. Reine Funktion.
 */
function con_kennung(string $token): string
{
    return hash('sha256', 'ovb-zugang:' . $token);
}

/**
 * Die Liste kommt komplett von OV-Multitool und ersetzt die bisherige.
 * Übertragen werden nur Prüfsummen – Bezeichnung und Kennzeichen der
 * Fahrzeuge bleiben in OV-Multitool und stehen für die Melde-Seite im
 * Adressanker, der den Server nie erreicht.
 */
function con_fahrzeuge_setzen(array $liste): int
{
    $neu = [];
    foreach ($liste as $fz) {
        $kennung = strtolower(trim((string)(is_array($fz) ? ($fz['kennung'] ?? '') : $fz)));
        if (preg_match('/^[a-f0-9]{64}$/', $kennung)) {
            $neu[$kennung] = true;
        }
    }
    con_schreiben('fahrzeuge.json', $neu);

    // Meldungen zurückgezogener Fahrzeuge wegwerfen
    foreach (glob(con_dir('meldungen') . '/*') ?: [] as $ordner) {
        if (!isset($neu[basename($ordner)])) {
            con_ordner_leeren($ordner);
            @rmdir($ordner);
        }
    }
    return count($neu);
}

/** Sieht der Zugang überhaupt wie einer aus? Reine Funktion. */
function con_token_gueltig(string $token): bool
{
    return (bool)preg_match('/^[A-Za-z0-9_-]{20,80}$/', $token);
}

/** Ist dieser Zugang angemeldet? Rückgabe: seine Kennung oder null. */
function con_fahrzeug(string $token): ?string
{
    if (!con_token_gueltig($token)) {
        return null;
    }
    $kennung = con_kennung($token);
    return isset(con_lesen('fahrzeuge.json')[$kennung]) ? $kennung : null;
}

/* ==================================================================== */
/* Meldungen                                                             */
/* ==================================================================== */

/**
 * Meldung eines Handys ablegen. $inhalt ist bereits verschlüsselt und wird
 * hier nur weggeschrieben – der Connector sieht keine Koordinaten.
 */
function con_meldung_ablegen(string $token, string $inhalt): void
{
    $kennung = con_fahrzeug($token);
    if ($kennung === null) {
        throw new ConException('Unbekannter Zugang. Vermutlich wurde der QR-Code zurückgezogen.');
    }
    if ($inhalt === '' || strlen($inhalt) > CON_MAX_MELDUNG) {
        throw new ConException('Die Meldung hat eine unerwartete Größe.');
    }
    if (!con_limit_frei($kennung)) {
        throw new ConException('Für dieses Fahrzeug kamen gerade sehr viele Meldungen. Bitte später erneut.');
    }

    $ordner = con_dir('meldungen/' . $kennung);
    $offen = glob($ordner . '/*.json') ?: [];
    if (count($offen) >= CON_MAX_OFFEN) {
        sort($offen);
        @unlink($offen[0]);   // ältesten wegwerfen, sonst läuft die Platte voll
    }
    $name = sprintf('%d-%s.json', time(), bin2hex(random_bytes(5)));
    file_put_contents($ordner . '/' . $name, json_encode([
        'ts'    => time(),
        'daten' => $inhalt,
    ], JSON_UNESCAPED_SLASHES));
}

/** Meldungen abholen – gelöscht wird nach con_abgeholt() */
function con_meldungen_abholen(int $max = 200, ?array &$behalten = null): array
{
    $out = [];
    foreach (glob(con_dir('meldungen') . '/*') ?: [] as $ordner) {
        $kennung = basename($ordner);
        foreach (glob($ordner . '/*.json') ?: [] as $datei) {
            if (count($out) >= $max) {
                break 2;
            }
            $roh = json_decode((string)@file_get_contents($datei), true);
            con_abgeholt($datei, $behalten);
            if (is_array($roh) && isset($roh['daten'])) {
                $out[] = ['fz' => $kennung, 'ts' => (int)($roh['ts'] ?? 0), 'daten' => (string)$roh['daten']];
            }
        }
    }
    return $out;
}

/**
 * Uraltes Unabgeholtes wegwerfen. Holt OV-Multitool längere Zeit nichts ab
 * (abgeschaltet, umgezogen), soll das hier nicht ewig liegen bleiben.
 */
function con_alte_wegwerfen(string $unter): void
{
    $grenze = time() - CON_AUFHEBEN_TAGE * 86400;
    foreach (glob(con_dir($unter) . '/*/*.json') ?: [] as $datei) {
        if ((int)@filemtime($datei) < $grenze) {
            @unlink($datei);
        }
    }
}

/** Eine abgeholte Datei: gleich löschen – oder nur merken, bis der Empfang bestätigt ist */
function con_abgeholt(string $datei, ?array &$behalten): void
{
    if ($behalten === null) {
        @unlink($datei);
        return;
    }
    $behalten[] = substr($datei, strlen(con_dir()) + 1);
}

/**
 * Abholen mit Empfangsbestätigung. Ginge die Antwort unterwegs verloren,
 * wäre das Abgeholte sonst auf beiden Seiten weg. Deshalb bleibt es liegen,
 * bis OV-Multitool beim nächsten Abholen die Quittung dieser Lieferung
 * mitschickt – erst dann wird gelöscht. Kommt die Quittung nicht, wird
 * dasselbe noch einmal geliefert.
 *
 * Ein älteres OV-Multitool schickt keine Quittung; dann wird wie früher
 * beim Abholen gelöscht. Rückgabe: [Liste, Zusatz für die Antwort]
 */
function con_abholen(string $zweck, array $daten, callable $holen): array
{
    $max = (int)($daten['max'] ?? 200);
    if (!array_key_exists('quittung', $daten)) {
        return [$holen($max), []];
    }
    $offen = con_lesen('abholung.json')[$zweck] ?? null;
    if (is_array($offen) && hash_equals((string)($offen['quittung'] ?? ''), (string)$daten['quittung'])) {
        foreach ((array)($offen['dateien'] ?? []) as $datei) {
            @unlink(con_dir() . '/' . $datei);
        }
    }
    $behalten = [];
    $liste = $holen($max, $behalten);
    $quittung = bin2hex(random_bytes(8));
    con_aendern('abholung.json', static function (array &$alle) use ($zweck, $quittung, $behalten): bool {
        $alle[$zweck] = ['quittung' => $quittung, 'dateien' => $behalten];
        return true;
    });
    return [$liste, ['quittung' => $quittung]];
}

/** Wie viele Meldungen kamen in der letzten Stunde? Begrenzt Missbrauch. */
function con_limit_frei(string $schluessel, int $hoechstens = CON_LIMIT_STUNDE): bool
{
    return (bool)con_aendern('limit.json', static function (array &$alle) use ($schluessel, $hoechstens): bool {
        $jetzt = time();
        // Abgelaufene Zeitfenster wegwerfen, damit die Datei nicht wächst
        foreach ($alle as $k => $e) {
            if ($jetzt - (int)($e['start'] ?? 0) >= 7200) {
                unset($alle[$k]);
            }
        }
        $eintrag = $alle[$schluessel] ?? ['start' => $jetzt, 'anzahl' => 0];
        if ($jetzt - (int)$eintrag['start'] >= 3600) {
            $eintrag = ['start' => $jetzt, 'anzahl' => 0];
        }
        if ((int)$eintrag['anzahl'] >= $hoechstens) {
            $alle[$schluessel] = $eintrag;
            return false;
        }
        $eintrag['anzahl'] = (int)$eintrag['anzahl'] + 1;
        $alle[$schluessel] = $eintrag;
        return true;
    });
}

/* ==================================================================== */
/* Veranstaltungen und Einladungen                                       */
/* ==================================================================== */

/**
 * Was der Connector über eine Veranstaltung wissen darf. Titel, Zeitpunkt
 * und Ort muss die Einladungsseite zeigen – alles andere bleibt in
 * OV-Multitool. Reine Funktion.
 */
function con_veranstaltung_saeubern(array $v): ?array
{
    $kennung = strtolower(trim((string)($v['kennung'] ?? '')));
    if (!preg_match('/^[a-f0-9]{64}$/', $kennung)) {
        return null;
    }
    $text = static fn(string $wert, int $laenge): string => mb_substr(
        trim(preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f]/u', '', $wert) ?? ''), 0, $laenge);

    return [
        'kennung'       => $kennung,
        'titel'         => $text((string)($v['titel'] ?? ''), 200),
        'beginn'        => $text((string)($v['beginn'] ?? ''), 30),
        'ende'          => $text((string)($v['ende'] ?? ''), 30),
        'ort'           => $text((string)($v['ort'] ?? ''), 200),
        'hinweis'       => $text((string)($v['hinweis'] ?? ''), 2000),
        'bis'           => preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($v['bis'] ?? ''))
            ? (string)$v['bis'] : '',
        'status'        => in_array((string)($v['status'] ?? ''), ['geplant', 'laeuft', 'abgesagt', 'abgeschlossen'], true)
            ? (string)$v['status'] : 'geplant',
        'begleiter_max' => max(0, min(50, (int)($v['begleiter_max'] ?? 0))),
        'kommentare'    => !empty($v['kommentare']) ? 1 : 0,
        'vertretung'    => !empty($v['vertretung']) ? 1 : 0,
    ];
}

/**
 * Veranstaltungen und Einladungen setzen – beide Listen kommen komplett von
 * OV-Multitool und ersetzen die bisherigen. Von den Codes kommen nur Prüfsummen.
 */
function con_veranstaltungen_setzen(array $veranstaltungen, array $einladungen): array
{
    $neu = [];
    foreach ($veranstaltungen as $v) {
        $sauber = is_array($v) ? con_veranstaltung_saeubern($v) : null;
        if ($sauber !== null) {
            $neu[$sauber['kennung']] = $sauber;
        }
    }
    $codes = [];
    foreach ($einladungen as $code => $veranstaltung) {
        $code = strtolower(trim((string)$code));
        $veranstaltung = strtolower(trim((string)$veranstaltung));
        if (preg_match('/^[a-f0-9]{64}$/', $code) && isset($neu[$veranstaltung])) {
            $codes[$code] = $veranstaltung;
        }
    }
    con_schreiben('veranstaltungen.json', $neu);
    con_schreiben('einladungen.json', $codes);

    // Rückmeldungen zurückgezogener Einladungen wegwerfen
    foreach (glob(con_dir('rueckmeldungen') . '/*') ?: [] as $ordner) {
        if (!isset($codes[basename($ordner)])) {
            con_ordner_leeren($ordner);
            @rmdir($ordner);
        }
    }
    return ['veranstaltungen' => count($neu), 'einladungen' => count($codes)];
}

/** So steht ein Einladungscode in der Ablage: als Prüfsumme. Reine Funktion. */
function con_code_kennung(string $code): string
{
    return hash('sha256', 'ovb-einladung:' . strtoupper(trim($code)));
}

/** Sieht die Zeichenfolge wie ein Einladungscode aus? Reine Funktion. */
function con_code_gueltig(string $code): bool
{
    return (bool)preg_match('/^[0-9A-Za-z]{4,16}$/', trim($code));
}

/**
 * Zu einem Code die Veranstaltung suchen.
 * Rückgabe: ['kennung' => Prüfsumme des Codes, 'veranstaltung' => Angaben]
 * oder null, wenn der Code nicht (mehr) gilt.
 */
function con_einladung(string $code): ?array
{
    if (!con_code_gueltig($code)) {
        return null;
    }
    $kennung = con_code_kennung($code);
    $ziel = con_lesen('einladungen.json')[$kennung] ?? null;
    if (!is_string($ziel)) {
        return null;
    }
    $v = con_lesen('veranstaltungen.json')[$ziel] ?? null;
    return is_array($v) ? ['kennung' => $kennung, 'veranstaltung' => $v] : null;
}

/** Ist die Rückmeldefrist abgelaufen? Reine Funktion. */
function con_frist_vorbei(array $veranstaltung, ?string $heute = null): bool
{
    $bis = (string)($veranstaltung['bis'] ?? '');
    if ($bis === '') {
        return false;
    }
    return ($heute ?? date('Y-m-d')) > $bis;
}

/**
 * Rückmeldung ablegen. $inhalt ist bereits verschlüsselt – der Connector
 * erfährt weder Namen noch Antwort.
 */
function con_rueckmeldung_ablegen(string $code, string $inhalt): void
{
    $einladung = con_einladung($code);
    if ($einladung === null) {
        con_fehlgriff();   // auch beim Absenden zählen, nicht nur beim Öffnen der Seite
        throw new ConException('Diese Einladung gilt nicht (mehr).');
    }
    if (con_frist_vorbei($einladung['veranstaltung'])) {
        throw new ConException('Die Rückmeldefrist ist abgelaufen.');
    }
    if ($inhalt === '' || strlen($inhalt) > CON_MAX_RUECKMELDUNG) {
        throw new ConException('Die Rückmeldung hat eine unerwartete Größe.');
    }
    if (!con_limit_frei('e:' . $einladung['kennung'], CON_LIMIT_EINLADUNG)) {
        throw new ConException('Für diese Einladung kamen gerade sehr viele Rückmeldungen. Bitte später erneut.');
    }

    $ordner = con_dir('rueckmeldungen/' . $einladung['kennung']);
    $offen = glob($ordner . '/*.json') ?: [];
    if (count($offen) >= CON_MAX_OFFEN) {
        sort($offen);
        @unlink($offen[0]);
    }
    $name = sprintf('%d-%s.json', time(), bin2hex(random_bytes(5)));
    file_put_contents($ordner . '/' . $name, json_encode([
        'ts'    => time(),
        'daten' => $inhalt,
    ], JSON_UNESCAPED_SLASHES));
}

/** Rückmeldungen abholen – gelöscht wird nach con_abgeholt() */
function con_rueckmeldungen_abholen(int $max = 200, ?array &$behalten = null): array
{
    $out = [];
    foreach (glob(con_dir('rueckmeldungen') . '/*') ?: [] as $ordner) {
        $kennung = basename($ordner);
        foreach (glob($ordner . '/*.json') ?: [] as $datei) {
            if (count($out) >= $max) {
                break 2;
            }
            $roh = json_decode((string)@file_get_contents($datei), true);
            con_abgeholt($datei, $behalten);
            if (is_array($roh) && isset($roh['daten'])) {
                $out[] = ['code' => $kennung, 'ts' => (int)($roh['ts'] ?? 0), 'daten' => (string)$roh['daten']];
            }
        }
    }
    return $out;
}

/* ==================================================================== */
/* Bestand: Funkgeräte und Gruppen am Lagerort                           */
/* ==================================================================== */

/**
 * Die Liste kommt komplett von OV-Multitool und ersetzt die bisherige.
 * Gespeichert wird je Eintrag nur: Prüfsumme des Zugangs, ob es ein
 * einzelnes Gerät oder eine Gruppe ist, und wie viele Geräte dazugehören –
 * die Seite muss "alle 8 Geräte" schreiben können. Keine Bezeichnungen.
 */
function con_bestand_setzen(array $liste): int
{
    $neu = [];
    foreach ($liste as $eintrag) {
        if (!is_array($eintrag)) {
            continue;
        }
        $kennung = strtolower(trim((string)($eintrag['kennung'] ?? '')));
        if (!preg_match('/^[a-f0-9]{64}$/', $kennung)) {
            continue;
        }
        $neu[$kennung] = [
            'art'    => (string)($eintrag['art'] ?? '') === 'gruppe' ? 'gruppe' : 'geraet',
            'anzahl' => max(0, min(9999, (int)($eintrag['anzahl'] ?? 0))),
        ];
    }
    con_schreiben('bestand.json', $neu);

    // Meldungen zurückgezogener Zugänge wegwerfen
    foreach (glob(con_dir('bestandsmeldungen') . '/*') ?: [] as $ordner) {
        if (!isset($neu[basename($ordner)])) {
            con_ordner_leeren($ordner);
            @rmdir($ordner);
        }
    }
    return count($neu);
}

/**
 * Zu einem Zugang die Angaben holen.
 * Rückgabe: ['kennung' => …, 'art' => 'geraet'|'gruppe', 'anzahl' => int] oder null
 */
function con_bestand(string $token): ?array
{
    if (!con_token_gueltig($token)) {
        return null;
    }
    $kennung = con_kennung($token);
    $eintrag = con_lesen('bestand.json')[$kennung] ?? null;
    if (!is_array($eintrag)) {
        return null;
    }
    return [
        'kennung' => $kennung,
        'art'     => (string)($eintrag['art'] ?? 'geraet'),
        'anzahl'  => (int)($eintrag['anzahl'] ?? 0),
    ];
}

/** Bestandsmeldung ablegen – verschlüsselt, der Connector liest sie nicht */
function con_bestandsmeldung_ablegen(string $token, string $inhalt): void
{
    $eintrag = con_bestand($token);
    if ($eintrag === null) {
        throw new ConException('Dieser QR-Code gilt nicht (mehr).');
    }
    if ($inhalt === '' || strlen($inhalt) > CON_MAX_MELDUNG) {
        throw new ConException('Die Meldung hat eine unerwartete Größe.');
    }
    if (!con_limit_frei('b:' . $eintrag['kennung'], CON_LIMIT_BESTAND)) {
        throw new ConException('Für diesen Code kamen gerade sehr viele Meldungen. Bitte später erneut.');
    }

    $ordner = con_dir('bestandsmeldungen/' . $eintrag['kennung']);
    $offen = glob($ordner . '/*.json') ?: [];
    if (count($offen) >= CON_MAX_OFFEN) {
        sort($offen);
        @unlink($offen[0]);
    }
    file_put_contents($ordner . '/' . sprintf('%d-%s.json', time(), bin2hex(random_bytes(5))),
        json_encode(['ts' => time(), 'daten' => $inhalt], JSON_UNESCAPED_SLASHES));
}

/** Bestandsmeldungen abholen – gelöscht wird nach con_abgeholt() */
function con_bestandsmeldungen_abholen(int $max = 200, ?array &$behalten = null): array
{
    $out = [];
    foreach (glob(con_dir('bestandsmeldungen') . '/*') ?: [] as $ordner) {
        $kennung = basename($ordner);
        foreach (glob($ordner . '/*.json') ?: [] as $datei) {
            if (count($out) >= $max) {
                break 2;
            }
            $roh = json_decode((string)@file_get_contents($datei), true);
            con_abgeholt($datei, $behalten);
            if (is_array($roh) && isset($roh['daten'])) {
                $out[] = ['zugang' => $kennung, 'ts' => (int)($roh['ts'] ?? 0), 'daten' => (string)$roh['daten']];
            }
        }
    }
    return $out;
}

/* ==================================================================== */
/* Zähler: Stände für Strom, Gas und Wasser                              */
/* ==================================================================== */

/**
 * Die Liste kommt komplett von OV-Multitool und ersetzt die bisherige.
 * Je Zugang nur die Prüfsumme, die Art und die Einheit – die Seite muss
 * "kWh" schreiben können. Keine Namen, keine Nummern, keine Stände.
 */
function con_zaehler_setzen(array $liste): int
{
    $neu = [];
    foreach ($liste as $eintrag) {
        if (!is_array($eintrag)) {
            continue;
        }
        $kennung = strtolower(trim((string)($eintrag['kennung'] ?? '')));
        if (!preg_match('/^[a-f0-9]{64}$/', $kennung)) {
            continue;
        }
        $art = (string)($eintrag['art'] ?? '');
        $neu[$kennung] = [
            'art'     => in_array($art, ['strom', 'gas', 'wasser'], true) ? $art : 'strom',
            'einheit' => mb_substr(preg_replace('/[^\p{L}\p{N}³\/ ]/u', '', (string)($eintrag['einheit'] ?? '')) ?? '', 0, 10),
        ];
    }
    con_schreiben('zaehler.json', $neu);
    foreach (glob(con_dir('zaehlerstaende') . '/*') ?: [] as $ordner) {
        if (!isset($neu[basename($ordner)])) {
            con_ordner_leeren($ordner);
            @rmdir($ordner);
        }
    }
    return count($neu);
}

/** Zu einem Zugang die Angaben – oder null */
function con_zaehler(string $token): ?array
{
    if (!con_token_gueltig($token)) {
        return null;
    }
    $kennung = con_kennung($token);
    $eintrag = con_lesen('zaehler.json')[$kennung] ?? null;
    if (!is_array($eintrag)) {
        return null;
    }
    return ['kennung' => $kennung, 'art' => (string)($eintrag['art'] ?? 'strom'),
            'einheit' => (string)($eintrag['einheit'] ?? '')];
}

/** Zählerstand ablegen – verschlüsselt, der Connector liest ihn nicht */
function con_zaehlerstand_ablegen(string $token, string $inhalt): void
{
    $eintrag = con_zaehler($token);
    if ($eintrag === null) {
        throw new ConException('Dieser QR-Code gilt nicht (mehr).');
    }
    if ($inhalt === '' || strlen($inhalt) > CON_MAX_MELDUNG) {
        throw new ConException('Die Meldung hat eine unerwartete Größe.');
    }
    if (!con_limit_frei('z:' . $eintrag['kennung'], CON_LIMIT_ZAEHLER)) {
        throw new ConException('Für diesen Zähler kamen gerade sehr viele Meldungen. Bitte später erneut.');
    }
    $ordner = con_dir('zaehlerstaende/' . $eintrag['kennung']);
    $offen = glob($ordner . '/*.json') ?: [];
    if (count($offen) >= CON_MAX_OFFEN) {
        sort($offen);
        @unlink($offen[0]);
    }
    file_put_contents($ordner . '/' . sprintf('%d-%s.json', time(), bin2hex(random_bytes(5))),
        json_encode(['ts' => time(), 'daten' => $inhalt], JSON_UNESCAPED_SLASHES));
}

/** Zählerstände abholen – gelöscht wird nach con_abgeholt() */
function con_zaehlerstaende_abholen(int $max = 200, ?array &$behalten = null): array
{
    $out = [];
    foreach (glob(con_dir('zaehlerstaende') . '/*') ?: [] as $ordner) {
        $kennung = basename($ordner);
        foreach (glob($ordner . '/*.json') ?: [] as $datei) {
            if (count($out) >= $max) {
                break 2;
            }
            $roh = json_decode((string)@file_get_contents($datei), true);
            con_abgeholt($datei, $behalten);
            if (is_array($roh) && isset($roh['daten'])) {
                $out[] = ['zugang' => $kennung, 'ts' => (int)($roh['ts'] ?? 0), 'daten' => (string)$roh['daten']];
            }
        }
    }
    return $out;
}

/* ==================================================================== */
/* Abstimmungen: Umfragen mit einer oder mehreren Seiten                */
/* ==================================================================== */

/** So steht der Code einer Abstimmung in der Ablage: als Prüfsumme. Reine Funktion. */
function con_umfrage_kennung(string $code): string
{
    return hash('sha256', 'ovb-umfrage:' . strtoupper(trim($code)));
}

/**
 * Die Seiten einer Abstimmung säubern: nur bekannte Fragetypen, Texte
 * begrenzt, höchstens 20 Seiten mit je 50 Fragen und 30 Antwortmöglichkeiten.
 * Was nicht taugt, fällt stillschweigend weg. Reine Funktion.
 */
function con_umfrage_seiten_saeubern(array $seiten): array
{
    $text = static fn(string $wert, int $laenge): string => mb_substr(
        trim(preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f]/u', '', $wert) ?? ''), 0, $laenge);
    $out = [];
    foreach (array_slice(array_values($seiten), 0, 20) as $s) {
        if (!is_array($s)) {
            continue;
        }
        $felder = [];
        foreach (array_slice(array_values((array)($s['felder'] ?? [])), 0, 50) as $f) {
            if (!is_array($f)) {
                continue;
            }
            $typ = (string)($f['typ'] ?? '');
            $id = (string)($f['id'] ?? '');
            if (!in_array($typ, CON_UMFRAGE_TYPEN, true) || !preg_match('/^[a-z0-9_]{1,20}$/', $id)) {
                continue;
            }
            $e = ['id' => $id, 'typ' => $typ, 'frage' => $text((string)($f['frage'] ?? ''), 500),
                  'pflicht' => !empty($f['pflicht']) && $typ !== 'hinweis' ? 1 : 0];
            if ($e['frage'] === '') {
                continue;
            }
            if ($typ === 'einfach' || $typ === 'mehrfach') {
                $optionen = [];
                foreach (array_slice(array_values((array)($f['optionen'] ?? [])), 0, 30) as $o) {
                    $o = $text(is_scalar($o) ? (string)$o : '', 200);
                    if ($o !== '') {
                        $optionen[] = $o;
                    }
                }
                if (count($optionen) < 2) {
                    continue;
                }
                $e['optionen'] = $optionen;
            } elseif ($typ === 'skala') {
                $min = max(0, min(10, (int)($f['min'] ?? 1)));
                $e['min'] = $min;
                $e['max'] = max($min + 1, min(10, (int)($f['max'] ?? 5)));
                $e['links'] = $text((string)($f['links'] ?? ''), 60);
                $e['rechts'] = $text((string)($f['rechts'] ?? ''), 60);
            } elseif ($typ === 'text') {
                $e['lang'] = !empty($f['lang']) ? 1 : 0;
            }
            $felder[] = $e;
        }
        if (!$felder) {
            continue;
        }
        $out[] = ['titel' => $text((string)($s['titel'] ?? ''), 200),
                  'text' => $text((string)($s['text'] ?? ''), 2000), 'felder' => $felder];
    }
    return $out;
}

/**
 * Was der Connector über eine Abstimmung wissen darf: Titel, Beschreibung,
 * Zeitfenster und die Fragen – das muss die Seite zeigen. Ohne Ende keine
 * Abstimmung: Sie ist immer zeitlich begrenzt. Reine Funktion.
 */
function con_umfrage_saeubern(array $u): ?array
{
    $kennung = strtolower(trim((string)($u['kennung'] ?? '')));
    if (!preg_match('/^[a-f0-9]{64}$/', $kennung)) {
        return null;
    }
    $seiten = con_umfrage_seiten_saeubern((array)($u['seiten'] ?? []));
    $ende = (int)($u['ende_ts'] ?? 0);
    if (!$seiten || $ende <= 0) {
        return null;
    }
    $text = static fn(string $wert, int $laenge): string => mb_substr(
        trim(preg_replace('/[\x00-\x08\x0b\x0c\x0e-\x1f]/u', '', $wert) ?? ''), 0, $laenge);
    return [
        'kennung'      => $kennung,
        'titel'        => $text((string)($u['titel'] ?? ''), 200),
        'beschreibung' => $text((string)($u['beschreibung'] ?? ''), 2000),
        'beginn_ts'    => max(0, (int)($u['beginn_ts'] ?? 0)),
        'ende_ts'      => $ende,
        'name_feld'    => !empty($u['name_feld']) ? 1 : 0,
        'dank'         => $text((string)($u['dank'] ?? ''), 500),
        'seiten'       => $seiten,
    ];
}

/**
 * Die Liste kommt komplett von OV-Multitool und ersetzt die bisherige.
 * Antworten auf Abstimmungen, die nicht mehr dabei sind, werden weggeworfen –
 * OV-Multitool holt deshalb erst ab und meldet dann an.
 */
function con_umfragen_setzen(array $liste): int
{
    $neu = [];
    foreach ($liste as $u) {
        $sauber = is_array($u) ? con_umfrage_saeubern($u) : null;
        if ($sauber !== null) {
            $neu[$sauber['kennung']] = $sauber;
        }
    }
    con_schreiben('umfragen.json', $neu);
    foreach (glob(con_dir('umfrageantworten') . '/*') ?: [] as $ordner) {
        if (!isset($neu[basename($ordner)])) {
            con_ordner_leeren($ordner);
            @rmdir($ordner);
        }
    }
    return count($neu);
}

/** Zu einem Code die Abstimmung – oder null, wenn es sie nicht (mehr) gibt */
function con_umfrage(string $code): ?array
{
    if (!con_code_gueltig($code)) {
        return null;
    }
    $u = con_lesen('umfragen.json')[con_umfrage_kennung($code)] ?? null;
    return is_array($u) ? $u : null;
}

/** 'wartet' (noch nicht offen), 'offen' oder 'vorbei'. Reine Funktion. */
function con_umfrage_zustand(array $u, ?int $jetzt = null): string
{
    $jetzt ??= time();
    if ((int)($u['beginn_ts'] ?? 0) > $jetzt) {
        return 'wartet';
    }
    return $jetzt > (int)($u['ende_ts'] ?? 0) ? 'vorbei' : 'offen';
}

/**
 * Antwort ablegen. $inhalt ist bereits verschlüsselt – der Connector erfährt
 * weder, was angekreuzt wurde, noch von wem. Außerhalb des Zeitfensters wird
 * nichts angenommen.
 */
function con_umfrage_antwort_ablegen(string $code, string $inhalt): void
{
    $u = con_umfrage($code);
    if ($u === null) {
        con_fehlgriff();   // auch beim Absenden zählen, nicht nur beim Öffnen der Seite
        throw new ConException('Diese Abstimmung gibt es nicht (mehr).');
    }
    $zustand = con_umfrage_zustand($u);
    if ($zustand === 'wartet') {
        throw new ConException('Diese Abstimmung ist noch nicht geöffnet.');
    }
    if ($zustand === 'vorbei') {
        throw new ConException('Diese Abstimmung ist beendet.');
    }
    if ($inhalt === '' || strlen($inhalt) > CON_MAX_ANTWORT) {
        throw new ConException('Die Antwort hat eine unerwartete Größe.');
    }
    if (!con_limit_frei('u:' . $u['kennung'], CON_LIMIT_UMFRAGE)) {
        throw new ConException('Für diese Abstimmung kamen gerade sehr viele Antworten. Bitte gleich noch einmal.');
    }
    $ordner = con_dir('umfrageantworten/' . $u['kennung']);
    $offen = glob($ordner . '/*.json') ?: [];
    if (count($offen) >= CON_MAX_OFFEN * 4) {
        sort($offen);
        @unlink($offen[0]);
    }
    file_put_contents($ordner . '/' . sprintf('%d-%s.json', time(), bin2hex(random_bytes(5))),
        json_encode(['ts' => time(), 'daten' => $inhalt], JSON_UNESCAPED_SLASHES));
}

/** Antworten abholen – gelöscht wird nach con_abgeholt() */
function con_umfrage_antworten_abholen(int $max = 200, ?array &$behalten = null): array
{
    $out = [];
    foreach (glob(con_dir('umfrageantworten') . '/*') ?: [] as $ordner) {
        $kennung = basename($ordner);
        $dateien = glob($ordner . '/*.json') ?: [];
        sort($dateien);
        foreach ($dateien as $datei) {
            if (count($out) >= $max) {
                break 2;
            }
            $roh = json_decode((string)@file_get_contents($datei), true);
            con_abgeholt($datei, $behalten);
            if (is_array($roh) && isset($roh['daten'])) {
                $out[] = ['umfrage' => $kennung, 'ts' => (int)($roh['ts'] ?? 0), 'daten' => (string)$roh['daten']];
            }
        }
    }
    return $out;
}

/* ==================================================================== */
/* Getränke: „ist leer" vom QR-Code am Lagerplatz                        */
/* ==================================================================== */

/**
 * Die Liste kommt komplett von OV-Multitool und ersetzt die bisherige.
 * Je Zugang (ein QR-Code je Lagerplatz) die Prüfsumme und die Getränke,
 * die dort gemeldet werden können: Nummer, Name, Gebinde – die Seite muss
 * „Wasser · Kasten" schreiben können. Der Name des Platzes steht im Anker
 * der Adresse und erreicht den Server nie.
 */
function con_getraenke_setzen(array $liste): int
{
    $text = static fn(string $wert, int $laenge): string => mb_substr(
        trim(preg_replace('/[\x00-\x1f\x7f]/u', ' ', $wert) ?? ''), 0, $laenge);
    $neu = [];
    foreach ($liste as $eintrag) {
        if (!is_array($eintrag)) {
            continue;
        }
        $kennung = strtolower(trim((string)($eintrag['kennung'] ?? '')));
        if (!preg_match('/^[a-f0-9]{64}$/', $kennung)) {
            continue;
        }
        $getraenke = [];
        foreach (array_slice(array_values((array)($eintrag['getraenke'] ?? [])), 0, 100) as $g) {
            if (!is_array($g) || (int)($g['id'] ?? 0) <= 0) {
                continue;
            }
            $name = $text((string)($g['name'] ?? ''), 80);
            if ($name === '') {
                continue;
            }
            $getraenke[] = ['id' => (int)$g['id'], 'name' => $name, 'gebinde' => $text((string)($g['gebinde'] ?? ''), 40)];
        }
        if ($getraenke) {
            $neu[$kennung] = ['getraenke' => $getraenke];
        }
    }
    con_schreiben('getraenke.json', $neu);
    foreach (glob(con_dir('getraenkemeldungen') . '/*') ?: [] as $ordner) {
        if (!isset($neu[basename($ordner)])) {
            con_ordner_leeren($ordner);
            @rmdir($ordner);
        }
    }
    return count($neu);
}

/** Zu einem Zugang die Getränke – oder null */
function con_getraenke(string $token): ?array
{
    if (!con_token_gueltig($token)) {
        return null;
    }
    $kennung = con_kennung($token);
    $eintrag = con_lesen('getraenke.json')[$kennung] ?? null;
    if (!is_array($eintrag) || empty($eintrag['getraenke'])) {
        return null;
    }
    return ['kennung' => $kennung, 'getraenke' => (array)$eintrag['getraenke']];
}

/** Getränkemeldung ablegen – verschlüsselt, der Connector liest sie nicht */
function con_getraenkemeldung_ablegen(string $token, string $inhalt): void
{
    $eintrag = con_getraenke($token);
    if ($eintrag === null) {
        throw new ConException('Dieser QR-Code gilt nicht (mehr).');
    }
    if ($inhalt === '' || strlen($inhalt) > CON_MAX_RUECKMELDUNG) {
        throw new ConException('Die Meldung hat eine unerwartete Größe.');
    }
    if (!con_limit_frei('g:' . $eintrag['kennung'], CON_LIMIT_GETRAENKE)) {
        throw new ConException('Für diesen Lagerplatz kamen gerade sehr viele Meldungen. Bitte später erneut.');
    }
    $ordner = con_dir('getraenkemeldungen/' . $eintrag['kennung']);
    $offen = glob($ordner . '/*.json') ?: [];
    if (count($offen) >= CON_MAX_OFFEN) {
        sort($offen);
        @unlink($offen[0]);
    }
    file_put_contents($ordner . '/' . sprintf('%d-%s.json', time(), bin2hex(random_bytes(5))),
        json_encode(['ts' => time(), 'daten' => $inhalt], JSON_UNESCAPED_SLASHES));
}

/** Ist das ein Name als Geheimtext, wie ihn der Browser schickt? Reine Funktion. */
function con_strichname_gueltig(string $wert): bool
{
    return (bool)preg_match('/^[A-Za-z0-9_-]{38,400}$/D', $wert);
}

/** Den Namen der Strichliste ins Cookie legen – lesen kann ihn nur der Browser mit dem Schlüssel aus dem Tag */
function con_strichname_merken(string $wert): void
{
    setcookie(CON_STRICH_COOKIE, $wert, [
        'expires'  => time() + CON_STRICH_COOKIE_TAGE * 86400,
        'path'     => rtrim(strtr(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '\\', '/'), '/') . '/',
        'secure'   => true,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

/** Getränkemeldungen abholen – gelöscht wird nach con_abgeholt() */
function con_getraenkemeldungen_abholen(int $max = 200, ?array &$behalten = null): array
{
    $out = [];
    foreach (glob(con_dir('getraenkemeldungen') . '/*') ?: [] as $ordner) {
        $kennung = basename($ordner);
        $dateien = glob($ordner . '/*.json') ?: [];
        sort($dateien);
        foreach ($dateien as $datei) {
            if (count($out) >= $max) {
                break 2;
            }
            $roh = json_decode((string)@file_get_contents($datei), true);
            con_abgeholt($datei, $behalten);
            if (is_array($roh) && isset($roh['daten'])) {
                $out[] = ['zugang' => $kennung, 'ts' => (int)($roh['ts'] ?? 0), 'daten' => (string)$roh['daten']];
            }
        }
    }
    return $out;
}

/* ==================================================================== */
/* Einweisung in Fahrzeuge: Formular vom QR-Code                         */
/* ==================================================================== */

/**
 * Die Liste kommt komplett von OV-Multitool und ersetzt die bisherige. Je Zugang die
 * Prüfsumme und die Fahrzeugliste als Geheimtext (base64url) – lesen kann sie nur, wer
 * den Schlüssel aus dem QR-Code hat. Der Connector prüft Form und Größe, mehr kann er nicht.
 */
function con_einweisung_setzen(array $liste): int
{
    $neu = [];
    foreach ($liste as $eintrag) {
        if (!is_array($eintrag)) {
            continue;
        }
        $kennung = strtolower(trim((string)($eintrag['kennung'] ?? '')));
        $daten = (string)($eintrag['daten'] ?? '');
        // 12 Byte Nonce + 16 Byte Prüfsumme sind schon 38 Zeichen – kürzer kann kein Geheimtext sein
        if (preg_match('/^[a-f0-9]{64}$/', $kennung) && strlen($daten) <= CON_MAX_EINWEISUNGSLISTE && preg_match('/^[A-Za-z0-9_-]{40,}$/', $daten)) {
            $neu[$kennung] = ['daten' => $daten];
        }
    }
    con_schreiben('einweisung.json', $neu);
    foreach (glob(con_dir('einweisungsmeldungen') . '/*') ?: [] as $ordner) {
        if (!isset($neu[basename($ordner)])) {
            con_ordner_leeren($ordner);
            @rmdir($ordner);
        }
    }
    return count($neu);
}

/** Zu einem Zugang die verschlüsselte Fahrzeugliste – oder null */
function con_einweisung(string $token): ?array
{
    if (!con_token_gueltig($token)) {
        return null;
    }
    $kennung = con_kennung($token);
    $eintrag = con_lesen('einweisung.json')[$kennung] ?? null;
    if (!is_array($eintrag) || (string)($eintrag['daten'] ?? '') === '') {
        return null;
    }
    return ['kennung' => $kennung, 'daten' => (string)$eintrag['daten']];
}

/** Meldung einer Einweisung ablegen – verschlüsselt, der Connector liest sie nicht */
function con_einweisungsmeldung_ablegen(string $token, string $inhalt): void
{
    $eintrag = con_einweisung($token);
    if ($eintrag === null) {
        throw new ConException('Dieser QR-Code gilt nicht (mehr).');
    }
    if ($inhalt === '' || strlen($inhalt) > CON_MAX_RUECKMELDUNG) {
        throw new ConException('Die Meldung hat eine unerwartete Größe.');
    }
    if (!con_limit_frei('w:' . $eintrag['kennung'], CON_LIMIT_EINWEISUNG)) {
        throw new ConException('Gerade kamen sehr viele Meldungen. Bitte später erneut.');
    }
    $ordner = con_dir('einweisungsmeldungen/' . $eintrag['kennung']);
    $offen = glob($ordner . '/*.json') ?: [];
    if (count($offen) >= CON_MAX_OFFEN) {
        sort($offen);
        @unlink($offen[0]);
    }
    file_put_contents($ordner . '/' . sprintf('%d-%s.json', time(), bin2hex(random_bytes(5))),
        json_encode(['ts' => time(), 'daten' => $inhalt], JSON_UNESCAPED_SLASHES));
}

/** Meldungen abholen – gelöscht wird nach con_abgeholt() */
function con_einweisungsmeldungen_abholen(int $max = 200, ?array &$behalten = null): array
{
    $out = [];
    foreach (glob(con_dir('einweisungsmeldungen') . '/*') ?: [] as $ordner) {
        $kennung = basename($ordner);
        $dateien = glob($ordner . '/*.json') ?: [];
        sort($dateien);
        foreach ($dateien as $datei) {
            if (count($out) >= $max) {
                break 2;
            }
            $roh = json_decode((string)@file_get_contents($datei), true);
            con_abgeholt($datei, $behalten);
            if (is_array($roh) && isset($roh['daten'])) {
                $out[] = ['zugang' => $kennung, 'ts' => (int)($roh['ts'] ?? 0), 'daten' => (string)$roh['daten']];
            }
        }
    }
    return $out;
}

/* ==================================================================== */
/* Funkmessung: Feldstärke und Funkzelle mit Standort                    */
/* ==================================================================== */

/**
 * Die Zugänge kommen komplett von OV-Multitool und ersetzen die bisherigen – als Prüfsummen,
 * den Zugang selbst kennt nur der QR-Code. Mehr braucht die Seite nicht: Das Formular ist
 * immer dasselbe. Meldungen zurückgezogener Zugänge fliegen weg.
 */
function con_funk_setzen(array $kennungen): int
{
    $neu = [];
    foreach ($kennungen as $kennung) {
        $kennung = is_string($kennung) ? strtolower(trim($kennung)) : '';
        if (preg_match('/^[a-f0-9]{64}$/', $kennung)) {
            $neu[$kennung] = 1;
        }
    }
    con_schreiben('funk.json', $neu);
    foreach (glob(con_dir('funkmessungen') . '/*') ?: [] as $ordner) {
        if (!isset($neu[basename($ordner)])) {
            con_ordner_leeren($ordner);
            @rmdir($ordner);
        }
    }
    return count($neu);
}

/** Gilt dieser Zugang? Rückgabe: seine Prüfsumme – oder null */
function con_funk(string $token): ?string
{
    if (!con_token_gueltig($token)) {
        return null;
    }
    $kennung = con_kennung($token);
    return isset(con_lesen('funk.json')[$kennung]) ? $kennung : null;
}

/** Eine Messung ablegen – verschlüsselt, der Connector liest sie nicht */
function con_funkmessung_ablegen(string $token, string $inhalt): void
{
    $kennung = con_funk($token);
    if ($kennung === null) {
        throw new ConException('Dieser QR-Code gilt nicht (mehr).');
    }
    if ($inhalt === '' || strlen($inhalt) > CON_MAX_MELDUNG || !preg_match('/^[A-Za-z0-9_-]+$/', $inhalt)) {
        throw new ConException('Die Messung hat eine unerwartete Form.');
    }
    if (!con_limit_frei('f:' . $kennung, CON_LIMIT_FUNK)) {
        throw new ConException('Gerade kamen sehr viele Messungen. Bitte später erneut.', 429);
    }
    $ordner = con_dir('funkmessungen/' . $kennung);
    $offen = glob($ordner . '/*.json') ?: [];
    if (count($offen) >= CON_MAX_OFFEN) {
        sort($offen);
        @unlink($offen[0]);
    }
    file_put_contents($ordner . '/' . sprintf('%d-%s.json', time(), bin2hex(random_bytes(5))),
        json_encode(['ts' => time(), 'daten' => $inhalt], JSON_UNESCAPED_SLASHES));
}

/** Messungen abholen – gelöscht wird nach con_abgeholt() */
function con_funkmessungen_abholen(int $max = 200, ?array &$behalten = null): array
{
    $out = [];
    foreach (glob(con_dir('funkmessungen') . '/*') ?: [] as $ordner) {
        $kennung = basename($ordner);
        $dateien = glob($ordner . '/*.json') ?: [];
        sort($dateien);
        foreach ($dateien as $datei) {
            if (count($out) >= $max) {
                break 2;
            }
            $roh = json_decode((string)@file_get_contents($datei), true);
            con_abgeholt($datei, $behalten);
            if (is_array($roh) && isset($roh['daten'])) {
                $out[] = ['zugang' => $kennung, 'ts' => (int)($roh['ts'] ?? 0), 'daten' => (string)$roh['daten']];
            }
        }
    }
    return $out;
}

/* ==================================================================== */
/* Newsletter: Abmeldungen                                               */
/* ==================================================================== */

/**
 * Der Abmeldelink trägt eine Kennung, die OV-Multitool je Adresse
 * errechnet hat (HMAC). Der Connector weiß nicht, welche Adresse dahinter
 * steht – er merkt sich nur die Kennung, bis OV-Multitool sie abholt und
 * die Adresse auf seine Sperrliste setzt. Reine Funktion.
 */
function con_abmeldung_gueltig(string $kennung): bool
{
    return (bool)preg_match('/^[a-f0-9]{64}$/', $kennung);
}

/** Abmeldung ablegen – je Kennung nur einmal, sonst würde Wiederholen die Ablage füllen */
function con_abmeldung_ablegen(string $kennung): void
{
    $kennung = strtolower(trim($kennung));
    if (!con_abmeldung_gueltig($kennung)) {
        throw new ConException('Dieser Abmeldelink ist nicht vollständig.');
    }
    if (!con_limit_frei('ab:' . con_anschluss(), CON_LIMIT_ABMELDUNG)) {
        throw new ConException('Zu viele Abmeldungen von diesem Anschluss. Bitte später erneut.');
    }
    $pfad = con_dir('abmeldungen') . '/' . $kennung . '.json';
    if (!is_file($pfad)) {
        file_put_contents($pfad, json_encode(['ts' => time()], JSON_UNESCAPED_SLASHES));
    }
}

/** Abmeldungen abholen – gelöscht wird nach con_abgeholt() */
function con_abmeldungen_abholen(int $max = 500, ?array &$behalten = null): array
{
    $out = [];
    $dateien = glob(con_dir('abmeldungen') . '/*.json') ?: [];
    sort($dateien);
    foreach ($dateien as $datei) {
        if (count($out) >= $max) {
            break;
        }
        $kennung = basename($datei, '.json');
        $roh = json_decode((string)@file_get_contents($datei), true);
        con_abgeholt($datei, $behalten);
        if (con_abmeldung_gueltig($kennung)) {
            $out[] = ['kennung' => $kennung, 'ts' => (int)($roh['ts'] ?? 0)];
        }
    }
    return $out;
}

/* ==================================================================== */
/* Einstellungen von OV-Multitool: Betreiber, Impressum, Datenschutz     */
/* ==================================================================== */

/** Nur eine Web-Adresse durchlassen – kein javascript:, keine Steuerzeichen. Reine Funktion. */
function con_url_sauber(string $url): string
{
    $url = trim($url);
    if ($url === '' || strlen($url) > 300 || preg_match('/[\x00-\x20\x7f"\'<>]/', $url)) {
        return '';
    }
    return preg_match('#^https?://[^/]+#i', $url) ? $url : '';
}

/** Angaben für die Fußzeile ablegen. Rückgabe: was übernommen wurde. */
function con_einstellungen_setzen(array $daten): array
{
    $text = static fn(string $t): string => mb_substr(trim((string)preg_replace('/[\x00-\x1f\x7f]/u', ' ', $t)), 0, 120);
    $neu = [
        'betreiber'       => $text((string)($daten['betreiber'] ?? '')),
        'impressum_url'   => con_url_sauber((string)($daten['impressum_url'] ?? '')),
        'datenschutz_url' => con_url_sauber((string)($daten['datenschutz_url'] ?? '')),
    ];
    con_schreiben('einstellungen.json', $neu);
    return $neu;
}

/** Angaben für die Fußzeile – leer, solange OV-Multitool nichts geschickt hat */
function con_einstellungen(): array
{
    $e = con_lesen('einstellungen.json');
    return [
        'betreiber'       => (string)($e['betreiber'] ?? ''),
        'impressum_url'   => con_url_sauber((string)($e['impressum_url'] ?? '')),
        'datenschutz_url' => con_url_sauber((string)($e['datenschutz_url'] ?? '')),
    ];
}

/* ==================================================================== */
/* Prüfung: Sind alle Dateien die, die sie sein sollen?                  */
/* ==================================================================== */

/** Dateien, die zum Connector gehören: alles unter public/ und src/ */
function con_dateien_auflisten(string $wurzel): array
{
    $out = [];
    foreach (['public', 'src'] as $ordner) {
        $basis = $wurzel . '/' . $ordner;
        if (!is_dir($basis)) {
            continue;
        }
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($basis, FilesystemIterator::SKIP_DOTS));
        foreach ($it as $f) {
            if ($f->isFile()) {
                $rel = $ordner . '/' . str_replace('\\', '/', substr($f->getPathname(), strlen($basis) + 1));
                $out[$rel] = $f->getPathname();
            }
        }
    }
    ksort($out);
    return $out;
}

/** Prüfsummen aller Dateien – Grundlage der manifest.json. Reine Funktion bis aufs Lesen. */
function con_manifest_erzeugen(string $wurzel): array
{
    $dateien = [];
    foreach (con_dateien_auflisten($wurzel) as $rel => $pfad) {
        $dateien[$rel] = ['sha256' => hash_file('sha256', $pfad), 'bytes' => (int)filesize($pfad)];
    }
    return ['programm' => 'OV-Multitool-Connector', 'version' => CON_VERSION, 'erzeugt' => date('c'), 'dateien' => $dateien];
}

/** Was in daten/ liegen darf – alles andere ist verdächtig. Reine Funktion. */
function con_daten_erwartet(string $name, bool $istOrdner): bool
{
    if ($istOrdner) {
        return in_array($name, ['meldungen', 'rueckmeldungen', 'bestandsmeldungen', 'zaehlerstaende', 'umfrageantworten', 'getraenkemeldungen', 'abmeldungen', 'einweisungsmeldungen', 'funkmessungen'], true);
    }
    if (in_array($name, ['.htaccess', 'index.html', 'kopplung.json', 'kopplungscode.txt', 'fahrzeuge.json', 'einstellungen.json',
                         'veranstaltungen.json', 'einladungen.json', 'bestand.json', 'zaehler.json', 'umfragen.json', 'getraenke.json', 'einweisung.json', 'funk.json',
                         'nonces.json', 'limit.json', 'abholung.json', 'protokoll.log'], true)) {
        return true;
    }
    return (bool)preg_match('/^[a-z]+\.json\.(lock|tmp[0-9a-f]{8})$/', $name);
}

/**
 * Selbstprüfung: alle Dateien mit Prüfsumme, dazu Befunde. Was hier steht,
 * hat ein manipulierter Server selbst geschrieben – OV-Multitool vergleicht
 * deshalb mit seinem eigenen Maßstab und prüft die ausgelieferten Dateien
 * zusätzlich über das Netz.
 */
function con_pruefung(?string $wurzel = null): array
{
    $wurzel ??= dirname(__DIR__);
    $dateien = [];
    $schreibbar = 0;
    foreach (con_dateien_auflisten($wurzel) as $rel => $pfad) {
        $dateien[$rel] = [
            'sha256'     => hash_file('sha256', $pfad),
            'bytes'      => (int)filesize($pfad),
            'geaendert'  => date('c', (int)filemtime($pfad)),
            'schreibbar' => is_writable($pfad),
        ];
        if (is_writable($pfad)) {
            $schreibbar++;
        }
    }
    $befunde = [];

    // Fremde Dateien laut eigener manifest.json (OV-Multitool rechnet das selbst noch einmal)
    $eigenes = json_decode((string)@file_get_contents($wurzel . '/manifest.json'), true);
    $fremd = [];
    if (is_array($eigenes) && is_array($eigenes['dateien'] ?? null)) {
        $fremd = array_values(array_diff(array_keys($dateien), array_keys($eigenes['dateien'])));
    }
    foreach ($fremd as $f) {
        $befunde[] = ['stufe' => 'alarm', 'text' => 'Datei gehört nicht zum Connector: ' . $f];
    }

    // Ausführbares in der Ablage: dort dürfen nur JSON, Logs und Sperren liegen
    $daten = con_dir();
    foreach (scandir($daten) ?: [] as $name) {
        if ($name === '.' || $name === '..') {
            continue;
        }
        $pfad = $daten . '/' . $name;
        if (!con_daten_erwartet($name, is_dir($pfad))) {
            $befunde[] = ['stufe' => 'alarm', 'text' => 'Unerwartet in daten/: ' . $name];
        }
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($daten, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        // Die oberste Ebene ist oben schon geprüft; hier zählen die Unterordner
        if ($f->isFile() && $f->getPath() !== $daten
            && preg_match('/\.(php|phtml|phar|pl|py|sh|cgi|htaccess)$/i', $f->getFilename())) {
            $befunde[] = ['stufe' => 'alarm', 'text' => 'Ausführbare Datei in der Ablage: '
                . substr($f->getPathname(), strlen($daten) + 1)];
        }
    }

    // Liegt die Ablage im Web? Dann würde .htaccess allein sie schützen
    $docroot = realpath((string)($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $ablage = realpath($daten);
    if ($docroot && $ablage && str_starts_with($ablage, $docroot)) {
        $befunde[] = ['stufe' => 'alarm', 'text' => 'Die Ablage daten/ liegt im Dokumentenverzeichnis des Webservers.'];
    }
    if (!is_file($daten . '/.htaccess')) {
        $befunde[] = ['stufe' => 'hinweis', 'text' => 'In daten/ fehlt die .htaccess.'];
    }
    if ($schreibbar > 0) {
        $befunde[] = ['stufe' => 'hinweis', 'text' => sprintf('%d Programmdatei(en) sind für den Webserver beschreibbar – '
            . 'besser gehören public/ und src/ einem anderen Benutzer, nur daten/ dem Webserver.', $schreibbar)];
    }
    if (filter_var(ini_get('display_errors'), FILTER_VALIDATE_BOOLEAN)) {
        $befunde[] = ['stufe' => 'hinweis', 'text' => 'display_errors ist eingeschaltet – Fehlermeldungen verraten Pfade.'];
    }
    if (filter_var(ini_get('allow_url_include'), FILTER_VALIDATE_BOOLEAN)) {
        $befunde[] = ['stufe' => 'alarm', 'text' => 'allow_url_include ist eingeschaltet.'];
    }

    return [
        'version'  => CON_VERSION,
        'php'      => PHP_VERSION,
        'zeit'     => date('c'),
        'dateien'  => $dateien,
        'fremd'    => $fremd,
        'befunde'  => $befunde,
    ];
}

/* ==================================================================== */
/* Kleinkram                                                             */
/* ==================================================================== */

function con_ordner_leeren(string $ordner): void
{
    foreach (glob($ordner . '/*') ?: [] as $f) {
        @unlink($f);
    }
}

/** Knappes Protokoll – ohne Inhalte, nur was passiert ist */
function con_notiz(string $was, string $dazu = ''): void
{
    // Steuerzeichen raus: Sonst ließen sich über eine Fehlermeldung eigene
    // Zeilen ins Protokoll schreiben
    $sauber = static fn(string $t): string => mb_substr(
        (string)preg_replace('/[\x00-\x1f\x7f]/u', ' ', $t), 0, 120);
    $zeile = sprintf("%s\t%s\t%s\n", date('c'), $sauber($was), $sauber($dazu));
    @file_put_contents(con_dir() . '/protokoll.log', $zeile, FILE_APPEND);
}

/**
 * Zustand des Connectors – Zahlen, keine Geheimnisse.
 *
 * Das steht bewusst auf keiner Webseite: Wie viele Fahrzeuge oder Einladungen
 * hier hängen, geht nur das gekoppelte OV-Multitool etwas an. Abgefragt wird es
 * signiert über ?p=zustand.
 */
function con_status(): array
{
    $zaehlen = static function (string $unter): int {
        $n = 0;
        foreach (glob(con_dir($unter) . '/*') ?: [] as $ordner) {
            $n += count(glob($ordner . '/*.json') ?: []);
        }
        return $n;
    };
    $k = con_kopplung();
    return [
        'version'         => CON_VERSION,
        'php'             => PHP_VERSION,
        'gekoppelt'       => con_gekoppelt(),
        'seit'            => (string)($k['gekoppelt_am'] ?? ''),
        'fahrzeuge'       => count(con_lesen('fahrzeuge.json')),
        'veranstaltungen' => count(con_lesen('veranstaltungen.json')),
        'einladungen'     => count(con_lesen('einladungen.json')),
        'bestand'         => count(con_lesen('bestand.json')),
        'meldungen'       => $zaehlen('meldungen'),
        'rueckmeldungen'  => $zaehlen('rueckmeldungen'),
        'bestandsmeldungen' => $zaehlen('bestandsmeldungen'),
        'zaehler'         => count(con_lesen('zaehler.json')),
        'zaehlerstaende'  => $zaehlen('zaehlerstaende'),
        'umfragen'        => count(con_lesen('umfragen.json')),
        'umfrageantworten' => $zaehlen('umfrageantworten'),
        'abmeldungen'     => count(glob(con_dir('abmeldungen') . '/*.json') ?: []),
        'getraenke'       => count(con_lesen('getraenke.json')),
        'getraenkemeldungen' => $zaehlen('getraenkemeldungen'),
        'einweisung'      => count(con_lesen('einweisung.json')),
        'einweisungsmeldungen' => $zaehlen('einweisungsmeldungen'),
        'funk'            => count(con_lesen('funk.json')),
        'funkmessungen'   => $zaehlen('funkmessungen'),
        'schreibbar'      => is_writable(con_dir()),
        'frei'            => (int)max(0, (float)@disk_free_space(con_dir())),
    ];
}
