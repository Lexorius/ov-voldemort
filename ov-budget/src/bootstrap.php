<?php
declare(strict_types=1);

if (PHP_VERSION_ID < 80100) {
    exit('Diese Anwendung benötigt PHP 8.1 oder neuer. Gefunden: ' . PHP_VERSION);
}

mb_internal_encoding('UTF-8');

// Zeitzone: php.ini, sonst TZ (Home Assistant setzt sie), sonst Berlin
$tz = ini_get('date.timezone') ?: (string)(getenv('TZ') ?: '');
if ($tz === '' || !@date_default_timezone_set($tz)) {
    date_default_timezone_set('Europe/Berlin');
}

require __DIR__ . '/lib/util.php';
require __DIR__ . '/lib/sicherheit.php';

if (app_config('debug', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);
}

require __DIR__ . '/lib/db.php';
require __DIR__ . '/lib/settings.php';
require __DIR__ . '/lib/lists.php';
require __DIR__ . '/lib/auth.php';
require __DIR__ . '/lib/totp.php';
require __DIR__ . '/lib/view.php';
require __DIR__ . '/lib/manifest.php';
require __DIR__ . '/lib/wishes.php';
require __DIR__ . '/lib/order_rights.php';
require __DIR__ . '/lib/todos.php';
require __DIR__ . '/lib/expenses.php';
require __DIR__ . '/lib/objektkonten.php';
require __DIR__ . '/lib/bestellungen.php';
require __DIR__ . '/lib/import.php';
require __DIR__ . '/lib/contacts.php';
require __DIR__ . '/lib/kontakt_dubletten.php';
require __DIR__ . '/lib/kontakt_ki.php';
require __DIR__ . '/lib/meetings.php';
require __DIR__ . '/lib/series.php';
require __DIR__ . '/lib/attendance.php';
require __DIR__ . '/lib/pdf.php';
require __DIR__ . '/lib/protokoll.php';
require __DIR__ . '/lib/uploads.php';
require __DIR__ . '/lib/vehicles.php';
require __DIR__ . '/lib/vehicle_files.php';
require __DIR__ . '/lib/tanken.php';
require __DIR__ . '/lib/tankkarten.php';
require __DIR__ . '/lib/tankkarten_import.php';
require __DIR__ . '/lib/speicher.php';
require __DIR__ . '/lib/stein.php';
require __DIR__ . '/lib/divera.php';
require __DIR__ . '/lib/divera_vehicles.php';
require __DIR__ . '/lib/divera_termine.php';
require __DIR__ . '/lib/mqtt.php';
require __DIR__ . '/lib/ha_export.php';
require __DIR__ . '/lib/notify.php';
require __DIR__ . '/lib/webpush.php';
require __DIR__ . '/lib/mail.php';
require __DIR__ . '/lib/connector.php';
require __DIR__ . '/lib/events.php';
require __DIR__ . '/lib/einsaetze.php';
require __DIR__ . '/lib/material.php';
require __DIR__ . '/lib/belegliste.php';
require __DIR__ . '/lib/ipp.php';
require __DIR__ . '/lib/einweisung.php';
require __DIR__ . '/lib/funkmessung.php';
require __DIR__ . '/lib/sims.php';
require __DIR__ . '/lib/radios.php';
require __DIR__ . '/lib/backup.php';
require __DIR__ . '/lib/verbrauch.php';
require __DIR__ . '/lib/prognose.php';
require __DIR__ . '/lib/kalender.php';
require __DIR__ . '/lib/ics.php';
require __DIR__ . '/lib/tp_links.php';
require __DIR__ . '/lib/standorte.php';
require __DIR__ . '/lib/unterkunft.php';
require __DIR__ . '/lib/thw.php';
require __DIR__ . '/lib/ki.php';
require __DIR__ . '/lib/geo.php';
require __DIR__ . '/lib/stan.php';
require __DIR__ . '/lib/stan_chat.php';
require __DIR__ . '/lib/stan_embed.php';
require __DIR__ . '/lib/umfragen.php';
require __DIR__ . '/lib/getraenke.php';
require __DIR__ . '/lib/girocode.php';
require __DIR__ . '/lib/strichliste.php';
require __DIR__ . '/lib/newsletter.php';
require __DIR__ . '/lib/ablage.php';
require __DIR__ . '/lib/expense_files.php';
require __DIR__ . '/lib/karten.php';
require __DIR__ . '/lib/karten_github.php';
require __DIR__ . '/lib/karten_protokoll.php';
require __DIR__ . '/lib/lizenzen.php';
require __DIR__ . '/lib/nav.php';

/** Ist die Anwendung eingerichtet? */
function app_installed(): bool
{
    if (!is_file(dirname(__DIR__) . '/config/config.php')) {
        return false;
    }
    try {
        return (int)db_val('SELECT COUNT(*) FROM users', [], 0) > 0;
    } catch (Throwable) {
        return false;
    }
}

session_boot();
