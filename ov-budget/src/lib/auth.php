<?php
declare(strict_types=1);

function session_boot(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    session_name((string)app_config('session_name', 'ovbudget'));
    session_set_cookie_params([
        'lifetime' => 0,
        // Bewusst '/': hinter dem Ingress von Home Assistant wechselt der
        // Pfad je Sitzung, ein pfadgebundenes Cookie ginge dabei verloren.
        'path'     => '/',
        'httponly' => true,
        'secure'   => $https,
        'samesite' => 'Lax',
    ]);
    session_start();
}

function current_user(): ?array
{
    static $user = null;
    static $loaded = false;

    if ($loaded) {
        return $user;
    }
    $loaded = true;

    $id = $_SESSION['uid'] ?? null;
    if (!$id) {
        return null;
    }

    // Sitzungslaufzeit prüfen
    $lifetime = setting_int('session_lifetime', 43200);
    if ($lifetime > 0 && (time() - (int)($_SESSION['last_seen'] ?? 0)) > $lifetime) {
        auth_logout();
        return null;
    }
    $_SESSION['last_seen'] = time();

    $user = db_row('SELECT * FROM users WHERE id = ? AND is_active = 1', [$id]);
    if (!$user) {
        auth_logout();
        return null;
    }
    $user['functions'] = array_map(
        static fn($r) => (int)$r['function_id'],
        db_all('SELECT function_id FROM user_functions WHERE user_id = ?', [$id])
    );
    return $user;
}

function user_functions(int $userId): array
{
    return array_map(
        static fn($r) => (int)$r['function_id'],
        db_all('SELECT function_id FROM user_functions WHERE user_id = ?', [$userId])
    );
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) {
        $_SESSION['after_login'] = current_url();
        redirect_route('login');
    }
    return $u;
}

function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role'], $roles, true)) {
        http_response_code(403);
        render('error', ['title' => 'Kein Zugriff', 'message' => 'Für diesen Bereich fehlen dir die Rechte.']);
        exit;
    }
    return $u;
}

/* ---------------- Rechte ---------------- */

function can(string $what, mixed $ctx = null): bool
{
    $u = current_user();
    if (!$u) {
        return false;
    }
    $role = $u['role'];
    $admin = $role === 'admin';
    $leitung = $admin || $role === 'leitung';

    return match ($what) {
        'admin'          => $admin,
        'manage_users'   => $admin,
        'manage_budget'  => $leitung,
        // Bestellrechte hängen an Rolle und Funktionen, siehe order_rights.php
        'release_wish'   => is_array($ctx) ? wish_release_denied($ctx, $u) === null : order_rights_for_user($u)['freigeben'],
        'order_wish'     => order_rights_for_user($u)['bestellen'],
        'view_expenses'  => $leitung || setting_bool('ausgaben_user_darf_sehen', true),
        'manage_contacts' => $leitung,
        'view_contacts'  => $leitung || setting_bool('kontakte_user_darf_sehen', false),
        'manage_vehicles' => $leitung,
        'manage_material' => $leitung,
        'view_vehicles'  => $leitung || setting_bool('fahrzeug_user_darf_sehen', true),
        'report_vehicle' => $leitung || setting_bool('fahrzeug_user_darf_melden', true),
        'tank_vehicle'   => $leitung || setting_bool('fahrzeug_user_darf_tanken', true),
        'manage_events'  => $leitung,
        'manage_umfragen' => $leitung,
        'manage_newsletter' => $leitung,
        'view_newsletter' => $leitung || setting_bool('newsletter_user_darf_sehen', false),
        'manage_getraenke' => $leitung || setting_bool('getraenke_user_darf_verwalten', false),
        'view_getraenke' => $leitung || setting_bool('getraenke_user_darf_sehen', true),
        'view_umfragen'  => $leitung || setting_bool('umfrage_user_darf_sehen', false),
        'manage_radios'  => $leitung,
        'view_radios'    => $leitung || setting_bool('funk_user_darf_sehen', false),
        'manage_sims'    => $leitung,
        'view_sims'      => $leitung || setting_bool('sim_user_darf_sehen', false),
        'manage_tankkarten' => $leitung,
        'view_tankkarten'   => $leitung || setting_bool('tankkarte_user_darf_sehen', false),
        'manage_unterkunft' => $leitung,
        'view_unterkunft'   => $leitung || setting_bool('unterkunft_user_darf_sehen', true),
        'report_unterkunft' => $leitung || setting_bool('unterkunft_user_darf_melden', true),
        // Dateiablage: Kategorien pflegt die Leitung; hochladen darf, wem es die Einstellung erlaubt
        'manage_ablage'  => $leitung,
        'view_ablage'    => $leitung || setting_bool('ablage_user_darf_sehen', true),
        'upload_ablage'  => $leitung || (setting_bool('ablage_user_darf_sehen', true) && setting_bool('ablage_user_darf_hochladen', false)),
        // Karten: Ausschnitte und Symbolbibliothek pflegt die Leitung; Symbole setzen darf, wem es die Einstellung erlaubt
        'manage_karten'  => $leitung,
        'view_karten'    => $leitung || setting_bool('karten_user_darf_sehen', true),
        'mark_karten'    => $leitung || (setting_bool('karten_user_darf_sehen', true) && setting_bool('karten_user_darf_setzen', false)),
        // Einsätze: erfassen darf die Leitung oder wem es die Einstellung erlaubt; löschen nur die Leitung
        'view_einsaetze'   => $leitung || setting_bool('einsatz_user_darf_sehen', true),
        'manage_einsaetze' => $leitung || (setting_bool('einsatz_user_darf_sehen', true) && setting_bool('einsatz_user_darf_erfassen', false)),
        'delete_einsaetze' => $leitung,
        'manage_verbrauch' => $leitung,
        'view_verbrauch' => $leitung || setting_bool('verbrauch_user_darf_sehen', false),
        'read_meter'     => $leitung || (setting_bool('verbrauch_user_darf_sehen', false)
                              && setting_bool('verbrauch_user_darf_ablesen', true)),
        'view_events'    => $leitung || setting_bool('veranstaltung_user_darf_sehen', true),
        'manage_meetings' => $leitung,
        'view_meetings'  => $leitung || setting_bool('besprechung_user_darf_sehen', true),
        'create_talking_point' => $leitung || setting_bool('tp_user_darf_anlegen', true),
        'manage_wishes'  => $leitung,   // Status, Priorisierung, fremde Wünsche bearbeiten
        'manage_todos'   => $leitung,
        'create_wish'    => true,
        'vote'           => setting_bool('wunsch_voting_aktiv', true),
        'change_status'  => $leitung || setting_bool('wunsch_user_darf_status', false),
        'create_todo'    => $leitung || setting_bool('todo_user_darf_anlegen', true),
        'manage_kalender' => $leitung,
        'create_kalender' => $leitung || setting_bool('kalender_user_darf_anlegen', true),

        'edit_wish'      => $leitung || (is_array($ctx) && (int)($ctx['created_by'] ?? 0) === (int)$u['id']
                              && (int)(list_item((int)($ctx['status_id'] ?? 0))['is_final'] ?? 0) === 0),
        'delete_wish'    => $leitung || (is_array($ctx) && (int)($ctx['created_by'] ?? 0) === (int)$u['id']),

        'edit_todo'      => $leitung || (is_array($ctx) && (
                              (int)($ctx['created_by'] ?? 0) === (int)$u['id'] || todo_is_mine($ctx, $u)
                            )),
        default          => false,
    };
}

/** Gehört die Aufgabe zum Zuständigkeitsbereich des Benutzers? */
function todo_is_mine(array $todo, ?array $u = null): bool
{
    $u ??= current_user();
    if (!$u) {
        return false;
    }
    return match ($todo['target_type']) {
        'ov'         => true,
        'fachgruppe' => (int)$todo['target_id'] === (int)($u['fachgruppe_id'] ?? 0),
        'funktion'   => in_array((int)$todo['target_id'], $u['functions'] ?? user_functions((int)$u['id']), true),
        'user'       => (int)$todo['target_id'] === (int)$u['id'],
        default      => false,
    };
}

/* ---------------- Anmeldung ---------------- */

function auth_attempt(string $username, string $password): array
{
    $username = trim($username);
    $maxTries = setting_int('login_max_versuche', 8);
    $blockMin = setting_int('login_sperre_minuten', 15);

    if ($maxTries > 0) {
        $fails = (int)db_val(
            'SELECT COUNT(*) FROM login_attempts WHERE username = ? AND created_at > (NOW() - INTERVAL ? MINUTE)',
            [$username, $blockMin],
            0
        );
        if ($fails >= $maxTries) {
            return [false, sprintf('Zu viele Fehlversuche. Bitte in %d Minuten erneut probieren.', $blockMin)];
        }
    }

    $user = db_row('SELECT * FROM users WHERE username = ?', [$username]);
    if ($user) {
        $ok = password_verify($password, $user['password_hash']);
    } else {
        // Auch bei unbekanntem Namen einen Hash prüfen: Sonst antwortet die
        // Anmeldung hier merklich schneller, und aus der Zeit ließe sich
        // ablesen, welche Benutzernamen es gibt.
        password_verify($password, auth_blindhash());
        $ok = false;
    }

    if (!$ok) {
        db_exec('INSERT INTO login_attempts (username, ip) VALUES (?,?)', [
            mb_substr($username, 0, 60),
            substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        ]);
        return [false, 'Benutzername oder Passwort ist falsch.'];
    }

    if ((int)$user['is_active'] !== 1) {
        return [false, 'Dieser Zugang ist deaktiviert. Bitte an die OV-Leitung wenden.'];
    }

    // Hash bei Bedarf modernisieren
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db_update('users', ['password_hash' => password_hash($password, PASSWORD_DEFAULT)], 'id = ?', [$user['id']]);
    }

    // Zweiter Faktor: Passwort stimmt, die Sitzung gibt es erst nach dem Code
    if (totp_aktiv($user)) {
        $_SESSION['totp_pending'] = ['uid' => (int)$user['id'], 'username' => $username, 'seit' => time()];
        return [true, '', true];
    }

    auth_sitzung_starten($user, $username);
    return [true, '', false];
}

/** Die angemeldete Sitzung anlegen – nach Passwort oder nach Passwort und Code */
function auth_sitzung_starten(array $user, string $username): void
{
    unset($_SESSION['totp_pending']);
    session_regenerate_id(true);
    $_SESSION['uid'] = (int)$user['id'];
    $_SESSION['last_seen'] = time();
    db_exec('UPDATE users SET last_login = NOW() WHERE id = ?', [$user['id']]);
    db_exec('DELETE FROM login_attempts WHERE username = ?', [$username]);
}

/** Wartet die Anmeldung gerade auf den zweiten Faktor? */
function auth_zweiter_faktor_offen(): bool
{
    $p = $_SESSION['totp_pending'] ?? null;
    if (!is_array($p) || (time() - (int)($p['seit'] ?? 0)) > TOTP_ANMELDUNG_SEKUNDEN) {
        unset($_SESSION['totp_pending']);
        return false;
    }
    return true;
}

/**
 * Zweiter Schritt der Anmeldung: Code aus der App oder Backup-Code.
 * Fehlversuche zählen wie falsche Passwörter und führen zur selben Sperre.
 * Liefert [ok, Meldung, Art] mit Art 'app' oder 'backup'.
 */
function auth_zweiter_faktor(string $eingabe): array
{
    if (!auth_zweiter_faktor_offen()) {
        return [false, 'Die Anmeldung ist abgelaufen. Bitte noch einmal von vorn.', ''];
    }
    $p = $_SESSION['totp_pending'];
    $username = (string)$p['username'];
    $maxTries = setting_int('login_max_versuche', 8);
    $blockMin = setting_int('login_sperre_minuten', 15);
    if ($maxTries > 0) {
        $fails = (int)db_val(
            'SELECT COUNT(*) FROM login_attempts WHERE username = ? AND created_at > (NOW() - INTERVAL ? MINUTE)',
            [$username, $blockMin],
            0
        );
        if ($fails >= $maxTries) {
            unset($_SESSION['totp_pending']);
            return [false, sprintf('Zu viele Fehlversuche. Bitte in %d Minuten erneut probieren.', $blockMin), ''];
        }
    }
    $user = db_row('SELECT * FROM users WHERE id = ? AND is_active = 1', [(int)$p['uid']]);
    if (!$user || !totp_aktiv($user)) {
        unset($_SESSION['totp_pending']);
        return [false, 'Die Anmeldung ist abgelaufen. Bitte noch einmal von vorn.', ''];
    }
    $art = totp_zweiter_faktor_pruefen($user, $eingabe);
    if ($art === null) {
        db_exec('INSERT INTO login_attempts (username, ip) VALUES (?,?)', [
            mb_substr($username, 0, 60),
            substr((string)($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
        ]);
        return [false, 'Der Code ist nicht richtig. Bitte den aktuellen Code aus der App eingeben – oder einen Backup-Code.', ''];
    }
    auth_sitzung_starten($user, $username);
    return [true, '', $art];
}

/** Ein fester Hash nur für den Zeitvergleich – zu keinem Passwort passend */
function auth_blindhash(): string
{
    static $hash = null;
    return $hash ??= password_hash(bin2hex(random_bytes(16)), PASSWORD_DEFAULT);
}

function auth_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

function password_problem(string $pw): ?string
{
    $min = setting_int('passwort_min_laenge', 10);
    if (mb_strlen($pw) < $min) {
        return sprintf('Das Passwort muss mindestens %d Zeichen lang sein.', $min);
    }
    return null;
}
