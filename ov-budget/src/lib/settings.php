<?php
declare(strict_types=1);

/** Alle Einstellungen (gecacht pro Request) */
function settings_all(bool $neu = false): array
{
    static $cache = null;
    if ($cache === null || $neu) {
        $cache = [];
        foreach (db_all('SELECT * FROM settings ORDER BY sgroup, sort_order, skey') as $r) {
            $cache[$r['skey']] = $r;
        }
    }
    return $cache;
}

/** Nach einer Wiederherstellung gelten die eingelesenen Werte nicht mehr */
function settings_reset_cache(): void
{
    settings_all(true);
}

function setting(string $key, mixed $default = null): mixed
{
    $all = settings_all();
    if (!isset($all[$key])) {
        return $default;
    }
    $v = $all[$key]['svalue'];
    return ($v === null || $v === '') ? $default : $v;
}

function setting_bool(string $key, bool $default = false): bool
{
    $v = setting($key, $default ? '1' : '0');
    return in_array((string)$v, ['1', 'true', 'ja', 'yes', 'on'], true);
}

/**
 * Das aktuelle Haushaltsjahr: die Einstellung, wenn sie gesetzt ist, sonst
 * das Kalenderjahr. 0 heißt „automatisch" – so springt die Anwendung zum
 * Jahreswechsel von selbst weiter.
 */
function haushaltsjahr(): int
{
    $fest = setting_int('haushaltsjahr', 0);
    return $fest > 0 ? $fest : (int)date('Y');
}

function setting_int(string $key, int $default = 0): int
{
    return (int)setting($key, $default);
}

function setting_float(string $key, float $default = 0.0): float
{
    return (float)str_replace(',', '.', (string)setting($key, $default));
}

function setting_save(string $key, ?string $value): void
{
    db_exec(
        'INSERT INTO settings (skey, svalue) VALUES (?,?) ON DUPLICATE KEY UPDATE svalue = VALUES(svalue)',
        [$key, $value]
    );
}

/** Gruppe für Merkwerte der Anwendung, die niemand von Hand pflegt */
const SETTINGS_INTERN = '_intern';

/**
 * Merkwert speichern (letzter Abruf, Pause, offene Zuordnungen …).
 * Er landet in einer eigenen Gruppe und erscheint nicht in der Einstellungsmaske –
 * sonst würde ein Speichern dort einen veralteten Stand zurückschreiben.
 */
function state_save(string $key, ?string $value): void
{
    db_exec(
        'INSERT INTO settings (skey, svalue, sgroup, label) VALUES (?,?,?,?)
         ON DUPLICATE KEY UPDATE svalue = VALUES(svalue), sgroup = VALUES(sgroup)',
        [$key, $value, SETTINGS_INTERN, $key]
    );
}

/**
 * Merkwert frisch aus der Datenbank – am Zwischenspeicher dieses Aufrufs vorbei.
 * Nötig, wenn ein anderer Prozess ihn inzwischen geändert haben kann.
 */
function state_get(string $key, string $default = ''): string
{
    $wert = db_val('SELECT svalue FROM settings WHERE skey = ?', [$key], null);
    return $wert === null || $wert === '' ? $default : (string)$wert;
}

/** Gruppierte Einstellungen für die Adminmaske – ohne interne Merkwerte */
function settings_grouped(): array
{
    $out = [];
    foreach (settings_all() as $s) {
        if (str_starts_with((string)$s['sgroup'], '_')) {
            continue;
        }
        $out[$s['sgroup']][] = $s;
    }
    return $out;
}

/**
 * Welche Werte speichert ein Absenden der Einstellungsmaske?
 *
 * Nur die Einstellungen der angezeigten Gruppe. Ein nicht angehakter Schalter
 * fehlt im Formular ganz – würde man alle Einstellungen durchgehen, stünde
 * danach jeder Schalter der anderen Gruppen auf „aus".
 * Reine Funktion: bekommt die Einstellungen der Gruppe und $_POST.
 */
function settings_from_post(array $gruppe, array $post): array
{
    $out = [];
    foreach ($gruppe as $def) {
        $skey = (string)$def['skey'];
        $feld = 's_' . $skey;
        if ($def['stype'] === 'bool') {
            $out[$skey] = isset($post[$feld]) ? '1' : '0';
            continue;
        }
        if ($def['stype'] === 'password' && !empty($post[$feld . '__leeren'])) {
            $out[$skey] = '';
            continue;
        }
        if (!array_key_exists($feld, $post)) {
            continue;
        }
        $wert = trim((string)$post[$feld]);
        // Leeres Passwortfeld = unverändert lassen
        if ($def['stype'] === 'password' && $wert === '') {
            continue;
        }
        $out[$skey] = $wert;
    }
    return $out;
}

/**
 * Frei definierbare Zusatzfelder, im Admin als Text gepflegt – eine Zeile
 * je Feld im Format:  schluessel|Beschriftung|typ
 *
 * Genutzt von Wünschen und Kontakten. Die Werte landen als JSON in der
 * Spalte "extra" des jeweiligen Datensatzes.
 */
function extra_fields(string $settingKey): array
{
    return extra_felder_parsen((string)setting($settingKey, ''));
}

/** Die Feldliste aus ihrem Text lesen – auch für Felder, die nicht in den Einstellungen stehen (Materialarten). Reine Funktion. */
function extra_felder_parsen(string $raw): array
{
    $out = [];
    foreach (preg_split('/\r?\n/', $raw) ?: [] as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $parts = array_map('trim', explode('|', $line));
        $key = slugify($parts[0] ?? '');
        if ($key === '') {
            continue;
        }
        // ohne Typ ist es Text – vorher blieb der Typ dann leer und PHP warnte
        $typ = $parts[2] ?? 'text';
        $out[$key] = [
            'key'   => $key,
            'label' => $parts[1] ?? $parts[0],
            'type'  => in_array($typ, ['text', 'textarea', 'number', 'bool', 'date'], true) ? $typ : 'text',
        ];
    }
    return $out;
}

function wish_extra_fields(): array
{
    return extra_fields('wunsch_extra_felder');
}

function contact_extra_fields(): array
{
    return extra_fields('kontakte_extra_felder');
}

/** Gespeicherte Werte der Zusatzfelder eines Datensatzes lesen */
function extra_values(array $row): array
{
    $v = json_decode((string)($row['extra'] ?? ''), true);
    return is_array($v) ? $v : [];
}

/** Werte der Zusatzfelder aus dem Formular einsammeln */
function extra_from_post(array $felder): ?string
{
    if (!$felder) {
        return null;
    }
    $werte = [];
    foreach ($felder as $key => $def) {
        $werte[$key] = $def['type'] === 'bool' ? post_bool('extra_' . $key) : post_str('extra_' . $key);
    }
    return json_encode($werte, JSON_UNESCAPED_UNICODE);
}
