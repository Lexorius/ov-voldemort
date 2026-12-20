<?php
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

// Kopfzeilen für alle Seiten: keine Inhaltstyp-Raterei, kein Verweis
// nach außen. Einbetten nur von der eigenen Adresse – hinter dem Ingress
// von Home Assistant läuft die Anwendung selbst in einem Rahmen, dort
// entfällt die Regel.
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: same-origin');
if (!app_config('ingress', false)) {
    header('X-Frame-Options: SAMEORIGIN');
}

// Ohne Datenbankkonfiguration (Datei oder OVB_*-Umgebungsvariablen)
// geht es zum Einrichtungsassistenten.
if (!app_config('db')) {
    header('Location: install.php');
    exit;
}

$routes = [
    // öffentlich
    'login'              => 'login',
    'logout'             => 'logout',

    // angemeldet
    'dashboard'          => 'dashboard',
    'profile'            => 'profile',

    'wishes'             => 'wishes',
    'wish'               => 'wish_view',
    'wish_edit'          => 'wish_edit',
    'wish_action'        => 'wish_action',
    'wishes_export'      => 'wishes_export',
    'bestellungen'       => 'bestellungen',
    'bestellung'         => 'bestellung',
    'bestellung_edit'    => 'bestellung_edit',

    'todos'              => 'todos',
    'todo'               => 'todo_view',
    'todo_edit'          => 'todo_edit',
    'todo_action'        => 'todo_action',

    'budget'             => 'budget',
    'budget_edit'        => 'budget_edit',
    'budget_pots'        => 'budget_pots',
    'budget_year_edit'   => 'budget_year_edit',
    'expenses'           => 'expenses',
    'expense_edit'       => 'expense_edit',
    'belegliste'         => 'belegliste',
    'expense_file'       => 'expense_file',
    'expenses_export'    => 'expenses_export',
    'einnahmen_anfrage'  => 'einnahmen_anfrage',
    'budget_objektkonten' => 'budget_objektkonten',
    'budget_prognose'    => 'budget_prognose',
    'objektkonten'       => 'objektkonten',
    'objektkonto_edit'   => 'objektkonto_edit',

    'contacts'           => 'contacts',
    'contact_edit'       => 'contact_edit',
    'contact_groups'     => 'contact_groups',
    'contact_group'      => 'contact_group',
    'contacts_export'    => 'contacts_export',
    'contacts_import'    => 'contacts_import',
    'contacts_dubletten' => 'contacts_dubletten',
    'contacts_ki'        => 'contacts_ki',

    'kalender'           => 'kalender',
    'kalender_termin'    => 'kalender_termin',
    'kalender_edit'      => 'kalender_edit',
    'kalender_file'      => 'kalender_file',
    'ki_action'          => 'ki_action',
    'ki_suche'           => 'ki_suche',
    'admin_kalender'     => 'admin/kalender',
    'admin_standorte'    => 'admin/standorte',
    'admin_standort_edit' => 'admin/standort_edit',
    'standort_bild'      => 'standort_bild',
    'standorte'          => 'standorte',
    'thw'                => 'thw',
    'stan'               => 'stan',
    'stan_file'          => 'stan_file',
    'stan_zip'           => 'stan_zip',
    'stan_upload'        => 'stan_upload',
    'stan_chat'          => 'stan_chat',

    // Dateiablage
    'ablage'             => 'ablage',
    'ablage_kategorie_edit' => 'ablage_kategorie_edit',
    'ablage_datei'       => 'ablage_datei',

    // Karten
    'karten'             => 'karten',
    'karte'              => 'karte',
    'karte_edit'         => 'karte_edit',
    'karten_symbole'     => 'karten_symbole',
    'karten_symbol'      => 'karten_symbol',
    'karten_github'      => 'karten_github',
    'karten_api'         => 'karten_api',
    'karte_protokoll'    => 'karte_protokoll',

    // Unterkunft
    'unterkunft'         => 'unterkunft',
    'unterkunft_punkt'   => 'unterkunft_punkt',
    'unterkunft_punkt_edit' => 'unterkunft_punkt_edit',
    'thw_dienststelle_edit' => 'thw_dienststelle_edit',
    'thw_postfach_edit'  => 'thw_postfach_edit',

    'meetings'           => 'meetings',
    'meeting'            => 'meeting',
    'meeting_edit'       => 'meeting_edit',
    'meeting_series_edit' => 'meeting_series_edit',
    'meeting_action'     => 'meeting_action',
    'meeting_print'      => 'meeting_print',
    'meeting_protokoll'  => 'meeting_protokoll',
    'talking_points'     => 'talking_points',
    'talking_point_edit' => 'talking_point_edit',
    'talking_point'      => 'talking_point',

    // Veranstaltungen
    'events'             => 'events',
    'event'              => 'event',
    'event_edit'         => 'event_edit',
    'event_action'       => 'event_action',
    'event_file'         => 'event_file',
    'event_print'        => 'event_print',
    'event_export'       => 'event_export',
    'event_invites'      => 'event_invites',
    'verpflegung_saetze' => 'verpflegung_saetze',
    'verpflegung_satz_edit' => 'verpflegung_satz_edit',

    // Technisches Material
    'material'           => 'material',
    'material_edit'      => 'material_edit',
    'material_arten'     => 'material_arten',

    // Einsätze
    'einsaetze'          => 'einsaetze',
    'einsatz'            => 'einsatz',
    'einsatz_edit'       => 'einsatz_edit',
    'einsatz_auftrag'    => 'einsatz_auftrag',
    'einsatz_action'     => 'einsatz_action',
    'einsatz_datei'      => 'einsatz_datei',

    // Funkgeräte
    'radios'             => 'radios',
    'funkmessungen'      => 'funkmessungen',
    'radio'              => 'radio',
    'radio_edit'         => 'radio_edit',
    'radio_action'       => 'radio_action',
    'radio_group'        => 'radio_group',
    'radio_group_edit'   => 'radio_group_edit',

    // SIM-Karten
    'sims'               => 'sims',
    'sim_edit'           => 'sim_edit',
    'sims_export'        => 'sims_export',

    // Verbrauch
    'verbrauch'          => 'verbrauch',
    'meter'              => 'meter',
    'meter_edit'         => 'meter_edit',
    'verbrauch_action'   => 'verbrauch_action',
    'verbrauch_export'   => 'verbrauch_export',
    'verbrauch_bericht'  => 'verbrauch_bericht',
    'verbrauch_bereiche' => 'verbrauch_bereiche',
    'meter_bericht'      => 'meter_bericht',
    'tarife'             => 'tarife',
    'tarif_edit'         => 'tarif_edit',

    // Fahrzeuge
    'vehicles'           => 'vehicles',
    'vehicle'            => 'vehicle',
    'vehicle_edit'       => 'vehicle_edit',
    'vehicle_action'     => 'vehicle_action',
    'vehicle_kapazitaet' => 'vehicle_kapazitaet',
    'einweisungen'       => 'einweisungen',
    'einweisung_pdf'     => 'einweisung_pdf',
    'vehicle_order'      => 'vehicle_order',
    'vehicle_order_edit' => 'vehicle_order_edit',
    'vehicle_file'       => 'vehicle_file',
    'vehicle_tanken'     => 'vehicle_tanken',
    'vehicle_tank_edit'  => 'vehicle_tank_edit',
    'vehicle_tanken_export' => 'vehicle_tanken_export',

    // Tankkarten
    'tankkarten'         => 'tankkarten',
    'tankkarte_edit'     => 'tankkarte_edit',
    'tankkarten_export'  => 'tankkarten_export',
    'tankkarten_import'  => 'tankkarten_import',

    'download'           => 'download',
    'neu'                => 'changelog',
    'lizenzen'           => 'lizenzen',

    // Administration
    'admin'              => 'admin/index',
    'admin_users'        => 'admin/users',
    'admin_user_edit'    => 'admin/user_edit',
    'admin_lists'        => 'admin/lists',
    'admin_list_edit'    => 'admin/list_edit',
    'admin_settings'     => 'admin/settings',
    'admin_order_rights' => 'admin/order_rights',
    'admin_stein'        => 'admin/stein',
    'admin_divera_fahrzeuge' => 'admin/divera_fahrzeuge',
    'stein_debug'        => 'stein_debug',
    'push_subscribe'     => 'push_subscribe',
    'push_unsubscribe'   => 'push_unsubscribe',
    'admin_connectors'   => 'admin/connectors',
    'admin_connector'    => 'admin/connector',
    'admin_ha'           => 'admin/ha',
    'admin_divera'       => 'admin/divera',
    'admin_divera_form'  => 'admin/divera_form',
    'admin_log'          => 'admin/log',
    'admin_backup'       => 'admin/backup',
    'admin_ki'           => 'admin/ki',
    'admin_geo'          => 'admin/geo',
    'admin_mail'         => 'admin/mail',
    'admin_nav'          => 'admin/nav',

    // Abstimmungen
    'umfragen'           => 'umfragen',
    'umfrage'            => 'umfrage',
    'umfrage_edit'       => 'umfrage_edit',
    'umfrage_action'     => 'umfrage_action',
    'umfrage_export'     => 'umfrage_export',

    // Getränke
    'getraenke'          => 'getraenke',
    'getraenk_edit'      => 'getraenk_edit',
    'getraenke_lieferant_edit' => 'getraenke_lieferant_edit',
    'getraenke_absender_edit' => 'getraenke_absender_edit',
    'getraenke_bestellung' => 'getraenke_bestellung',
    'getraenke_bestellung_edit' => 'getraenke_bestellung_edit',
    'getraenke_lager'    => 'getraenke_lager',
    'getraenke_striche'  => 'getraenke_striche',
    'getraenke_striche_pdf' => 'getraenke_striche_pdf',
    'getraenke_action'   => 'getraenke_action',

    // Newsletter
    'newsletter'         => 'newsletter',
    'newsletter_detail'  => 'newsletter_detail',
    'newsletter_edit'    => 'newsletter_edit',
    'newsletter_action'  => 'newsletter_action',
    'newsletter_datei'   => 'newsletter_datei',
    'newsletter_sperre'  => 'newsletter_sperre',
];

$route = (string)($_GET['p'] ?? 'dashboard');
if (!isset($routes[$route])) {
    $route = 'dashboard';
}

$publicRoutes = ['login', 'logout'];
if (!in_array($route, $publicRoutes, true)) {
    $currentUser = require_login();

    // Startpasswort muss geändert werden, bevor es weitergeht
    if ((int)$currentUser['must_change_pw'] === 1 && $route !== 'profile') {
        flash('warn', 'Bitte vergib zuerst ein eigenes Passwort.');
        redirect_route('profile');
    }
    // Zweiter Faktor ist für die Rolle Pflicht: erst einrichten
    if ($route !== 'profile' && !totp_aktiv($currentUser) && totp_pflichtig($currentUser)) {
        flash('warn', 'Für deine Rolle ist der zweite Faktor Pflicht. Bitte richte ihn jetzt ein.');
        redirect_route('profile');
    }
}

csrf_check();

try {
    require dirname(__DIR__) . '/src/pages/' . $routes[$route] . '.php';
} catch (PDOException $ex) {
    http_response_code(500);
    if (app_config('debug', false)) {
        throw $ex;
    }
    error_log('OV-Multitool DB-Fehler: ' . $ex->getMessage());
    render('error', [
        'title'   => 'Datenbankfehler',
        'message' => 'Die Anfrage konnte nicht verarbeitet werden. Bitte später erneut versuchen.',
    ]);
} catch (Throwable $ex) {
    http_response_code(500);
    if (app_config('debug', false)) {
        throw $ex;
    }
    error_log('OV-Multitool Fehler: ' . $ex->getMessage());
    render('error', [
        'title'   => 'Unerwarteter Fehler',
        'message' => 'Da ist etwas schiefgelaufen. Bitte die OV-Leitung informieren.',
    ]);
}
