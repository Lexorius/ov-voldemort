<?php
declare(strict_types=1);

/**
 * Sicherheitslage der Laufzeit: Ist das PHP, auf dem die Anwendung (oder
 * ein Connector) läuft, gegen bekannte kritische Lücken gepatcht?
 *
 * PHP2Shell (CVE-2026-109618, CVE-2026-109619), Sicherheitsrelease vom
 * 21.10.2026: unauthentifizierte Codeausführung über Multipart-Anfragen und
 * den Sitzungs-Upload-Fortschritt – vor jedem Skript, unabhängig von der
 * Anwendung. Behoben ab 8.5.12, 8.4.27, 8.3.36, 8.2.35; 8.1 und älter
 * bekommen keine Releases mehr.
 *
 * Sicherheitsrelease vom 19.11.2026 (8.5.13, 8.4.28, 8.3.37, 8.2.36): 18
 * Meldungen, vom PHP-Projekt bis „kritisch" eingestuft – darunter
 * Codeausführung über den Zeitzonen-Zwischenspeicher (CVE-2026-129496) und
 * über Sitzungsdateien (CVE-2026-126714, CVE-2026-115560) sowie
 * eingeschleuste Anfragen in PHP-FPM (CVE-2026-129289).
 *
 * Sicherheitsrelease vom 17.12.2026 (8.5.14, 8.4.29, 8.3.38, 8.2.37): 15 Meldungen. Die kritischen
 * treffen das Add-on nicht (PHP als Apache-Modul, JIT, gb18030, escapeshellcmd), wohl aber womöglich
 * einen Connector beim Hoster, dessen Apache PHP als Modul lädt (CVE-2026-151113, CVE-2026-150630).
 */

/** Ab welcher Fassung je Zweig PHP2Shell geschlossen ist */
const PHP2SHELL_AB = ['8.5' => '8.5.12', '8.4' => '8.4.27', '8.3' => '8.3.36', '8.2' => '8.2.35'];
/** Ab welcher Fassung je Zweig alle hier bekannten Lücken geschlossen sind – zuletzt die vom 17.12.2026 */
const PHP_SICHER_AB = ['8.5' => '8.5.14', '8.4' => '8.4.29', '8.3' => '8.3.38', '8.2' => '8.2.37'];
const PHP_LUECKE = 'PHP2Shell (CVE-2026-109618, CVE-2026-109619)';
const PHP_LUECKEN_NEU = 'die Sicherheitsfassungen bis 17.12.2026 (u. a. CVE-2026-151113, CVE-2026-150630, CVE-2024-8928)';

/**
 * nginx: Sicherheitsfassungen vom 18.11.2026 (1.30.7 / 1.31.9 – u. a. HTTP/2, HTTP/3, resolver,
 * alias mit try_files) und vom 23.11.2026 (1.30.8 / 1.31.10 – CVE-2026-132779, ssl_early_data).
 * Das Add-on nutzt nichts davon: Es lauscht ohne TLS hinter dem Ingress von Home Assistant.
 * Geprüft wird trotzdem – die Konfiguration kann sich ändern, die Fassung soll stimmen.
 */
const NGINX_SICHER_AB = ['1.30' => '1.30.8', '1.31' => '1.31.10'];
const NGINX_LUECKEN = 'die Sicherheitsfassungen vom 18. und 23.11.2026 (u. a. CVE-2026-123007, CVE-2026-125283, CVE-2026-132779)';

/**
 * Fehlen dieser nginx-Fassung bekannte Sicherheitsfassungen? null = nein oder unbekannt, sonst der
 * Grund für Menschen. Zweige vor 1.30 bekommen keine Korrekturen mehr, neuere als bekannt gelten
 * als aktuell. Reine Funktion.
 */
function nginx_verwundbar(string $version): ?string
{
    if (!preg_match('/(\d+)\.(\d+)\.\d+/', $version, $m)) {
        return null;
    }
    $ab = NGINX_SICHER_AB[$m[1] . '.' . $m[2]] ?? null;
    if ($ab === null) {
        return version_compare($m[0], '1.30.0', '<')
            ? sprintf('nginx %s gehört zu einem Zweig ohne Sicherheitsupdates – es fehlen %s.', $m[0], NGINX_LUECKEN)
            : null;
    }
    return version_compare($m[0], $ab, '<') ? sprintf('nginx %s fehlen %s – behoben ab %s.', $m[0], NGINX_LUECKEN, $ab) : null;
}

/**
 * Lage des Webservers für die Verwaltung, aus der Angabe des Servers („nginx/1.30.8").
 * null, wenn kein nginx davor steht oder die Fassung nicht mitkommt. Reine Funktion.
 */
function nginx_lage(string $software): ?array
{
    if (!preg_match('#nginx/(\d+\.\d+)\.\d+#i', $software, $m)) {
        return null;
    }
    $version = substr($m[0], 6);
    $grund = nginx_verwundbar($version);
    return ['version' => $version, 'verwundbar' => $grund !== null, 'grund' => $grund, 'sicher_ab' => NGINX_SICHER_AB[$m[1]] ?? null];
}

/** Ist PHP2Shell in dieser Fassung noch offen? Unbekannte Angaben und neuere Zweige: nein. Reine Funktion. */
function php2shell_offen(string $version): bool
{
    $v = php_version_kern($version);
    if (!preg_match('/^(\d+)\.(\d+)\.\d+$/', $v, $m)) {
        return false;
    }
    $ab = PHP2SHELL_AB[$m[1] . '.' . $m[2]] ?? null;
    return version_compare($v, '8.2.0', '<') || ($ab !== null && version_compare($v, $ab, '<'));
}

/** Nur „8.4.21" aus Angaben wie „8.4.21-r0" oder „8.4.21 (fpm-fcgi)". Reine Funktion. */
function php_version_kern(string $version): string
{
    return preg_match('/\d+\.\d+\.\d+/', $version, $m) ? $m[0] : trim($version);
}

/**
 * Ist diese PHP-Fassung verwundbar? null = gepatcht, sonst der Grund für
 * Menschen. Unbekannte oder leere Angaben gelten als unbekannt (null mit
 * Hinweis über php_lage()). Reine Funktion.
 */
function php_verwundbar(string $version): ?string
{
    $v = php_version_kern($version);
    if (!preg_match('/^(\d+)\.(\d+)\.\d+$/', $v, $m)) {
        return null;
    }
    $zweig = $m[1] . '.' . $m[2];
    if (version_compare($v, '8.2.0', '<')) {
        return sprintf('PHP %s bekommt keine Sicherheitsupdates mehr – %s bleibt offen. Auf 8.4 oder 8.5 wechseln.', $v, PHP_LUECKE);
    }
    $ab = PHP_SICHER_AB[$zweig] ?? null;
    if ($ab === null) {
        return null;   // neuerer Zweig als bekannt – gilt als gepatcht
    }
    if (version_compare($v, $ab, '<')) {
        return php2shell_offen($v)
            ? sprintf('PHP %s ist verwundbar für %s, und es fehlen %s – behoben ab %s.', $v, PHP_LUECKE, PHP_LUECKEN_NEU, $ab)
            : sprintf('PHP %s fehlen %s – behoben ab %s.', $v, PHP_LUECKEN_NEU, $ab);
    }
    return null;
}

/**
 * Lage der eigenen Laufzeit: Fassung, Urteil und welche Schutzmaßnahmen
 * greifen (für die Verwaltungsseite). Liest php.ini-Werte.
 */
function php_lage(): array
{
    $version = PHP_VERSION;
    $grund = php_verwundbar($version);
    $schutz = [
        'upload_progress' => !filter_var((string)ini_get('session.upload_progress.enabled'), FILTER_VALIDATE_BOOLEAN),
        'backtraces'      => version_compare($version, '8.5.0', '<') || !filter_var((string)ini_get('fatal_error_backtraces'), FILTER_VALIDATE_BOOLEAN),
        'memory_limit'    => (string)ini_get('memory_limit'),
        'post_max_size'   => (string)ini_get('post_max_size'),
    ];
    return [
        'version' => $version,
        'sapi'    => PHP_SAPI,
        'verwundbar' => $grund !== null,
        // die Schutzmaßnahmen unten gelten PHP2Shell – nur dann sagt die Verwaltung etwas zu ihnen
        'php2shell' => php2shell_offen($version),
        'grund'   => $grund,
        'sicher_ab' => PHP_SICHER_AB[preg_replace('/^(\d+\.\d+).*/', '$1', $version)] ?? null,
        'schutz'  => $schutz,
        'geschuetzt' => $schutz['upload_progress'] && $schutz['backtraces'],
    ];
}
