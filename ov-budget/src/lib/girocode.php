<?php
declare(strict_types=1);

/**
 * GiroCode: der QR-Code auf Rechnungen, den die Banking-Apps lesen (EPC069-12).
 * Er füllt die Überweisung aus – Empfänger, IBAN, Betrag, Verwendungszweck;
 * freigeben muss sie der Zahlende selbst.
 *
 * Der QR-Code entsteht hier in PHP, weil er in PDF und E-Mail steht: Die
 * Skripte der Oberfläche zeichnen nur im Browser. Der Standard verlangt
 * Fehlerkorrektur M und höchstens Version 13, mehr kann der Zeichner nicht.
 */

/** Version => [Datenwörter, Blöcke, Korrekturwörter je Block], alles Stufe M */
const QR_VERSIONEN = [
    7 => [124, 4, 18], 8 => [154, 4, 22], 9 => [182, 5, 22], 10 => [216, 5, 26], 11 => [254, 5, 30], 12 => [290, 8, 22], 13 => [334, 9, 22],
];
const GIROCODE_MAX_BYTES = 331;

/* ==================================================================== */
/* IBAN und Inhalt des GiroCodes                                         */
/* ==================================================================== */

/**
 * IBAN ohne Leerzeichen und in Großbuchstaben; '' = keine gültige IBAN (Prüfziffer). Kopierte IBANs bringen oft
 * geschützte Leerzeichen, unsichtbare Zeichen, Bindestriche oder ein „IBAN:“ mit. Reine Funktion.
 */
function iban_sauber(string $iban): string
{
    $iban = strtoupper((string)preg_replace('/^[^A-Z0-9]*IBAN\b|[^A-Z0-9]+/iu', '', $iban));
    if (!preg_match('/^[A-Z]{2}\d{2}[A-Z0-9]{11,30}$/D', $iban) || (str_starts_with($iban, 'DE') && strlen($iban) !== 22)) {
        return '';
    }
    $rest = 0;
    foreach (str_split(substr($iban, 4) . substr($iban, 0, 4)) as $z) {
        foreach (str_split((string)base_convert($z, 36, 10)) as $ziffer) {
            $rest = ($rest * 10 + (int)$ziffer) % 97;
        }
    }
    return $rest === 1 ? $iban : '';
}

/** Der Inhalt des GiroCodes. Ein zu langer Verwendungszweck wird gekürzt. Reine Funktion. */
function girocode_text(string $inhaber, string $iban, float $betrag, string $zweck): string
{
    $zeile = static fn(string $t, int $max): string => mb_substr(trim((string)preg_replace('/\s+/u', ' ', $t)), 0, $max);
    // Kennung, Fassung, Zeichensatz UTF-8, SEPA-Überweisung, BIC (im SEPA-Raum nicht nötig), Empfänger, IBAN, Betrag,
    // Zweckschlüssel und Referenz leer, Verwendungszweck
    $kopf = implode("\n", ['BCD', '002', '1', 'SCT', '', $zeile($inhaber, 70), $iban, 'EUR' . number_format($betrag, 2, '.', ''), '', '', '']);
    return $kopf . mb_strcut($zeile($zweck, 140), 0, GIROCODE_MAX_BYTES - strlen($kopf), 'UTF-8');
}

/* ==================================================================== */
/* QR-Code                                                               */
/* ==================================================================== */

/**
 * QR-Code (Byte-Modus, Stufe M, Version 7 bis 13) als Zeilen aus '0' und '1', ohne Rand.
 * $maske nur für die Tests; sonst gewinnt die mit den wenigsten störenden Mustern. Reine Funktion.
 */
function qr_matrix(string $text, ?int $maske = null): array
{
    $laenge = strlen($text);
    $version = null;
    foreach (QR_VERSIONEN as $v => [$worte]) {
        if ($laenge + ($v < 10 ? 2 : 3) <= $worte) {
            $version = $v;
            break;
        }
    }
    if ($version === null) {
        throw new InvalidArgumentException('Der Text ist zu lang für den QR-Code.');
    }
    $groesse = $version * 4 + 17;
    $bits = qr_bits($text, $version);

    // Feste Muster; null = Platz für Daten
    $m = array_fill(0, $groesse, array_fill(0, $groesse, null));
    for ($i = 8; $i < $groesse - 8; $i++) {
        $m[6][$i] = $m[$i][6] = ($i + 1) % 2;
    }
    foreach ([[3, 3], [3, $groesse - 4], [$groesse - 4, 3]] as [$z, $s]) {
        for ($r = max(0, $z - 4); $r <= min($groesse - 1, $z + 4); $r++) {
            for ($c = max(0, $s - 4); $c <= min($groesse - 1, $s + 4); $c++) {
                $m[$r][$c] = in_array(max(abs($r - $z), abs($c - $s)), [0, 1, 3], true) ? 1 : 0;
            }
        }
    }
    $mitte = intdiv($groesse, 2);
    foreach ([[6, $mitte], [$mitte, 6], [$mitte, $mitte], [$mitte, $groesse - 7], [$groesse - 7, $mitte], [$groesse - 7, $groesse - 7]] as [$z, $s]) {
        for ($r = $z - 2; $r <= $z + 2; $r++) {
            for ($c = $s - 2; $c <= $s + 2; $c++) {
                $m[$r][$c] = max(abs($r - $z), abs($c - $s)) === 1 ? 0 : 1;
            }
        }
    }
    $angabe = qr_bch($version, 12, 0x1f25);
    for ($i = 0; $i < 18; $i++) {
        $m[intdiv($i, 3)][$groesse - 11 + $i % 3] = $m[$groesse - 11 + $i % 3][intdiv($i, 3)] = ($angabe >> $i) & 1;
    }
    $format = static function (array $m, int $maske) use ($groesse): array {
        $f = qr_bch($maske, 10, 0x537) ^ 0x5412;    // Stufe M hat die Kennung 00
        for ($i = 0; $i < 15; $i++) {
            $bit = ($f >> $i) & 1;
            $m[$i < 6 ? $i : ($i < 8 ? $i + 1 : 8)][$i < 8 ? 8 : ($i === 8 ? 7 : 14 - $i)] = $bit;
            $m[$i < 8 ? 8 : $groesse - 15 + $i][$i < 8 ? $groesse - 1 - $i : 8] = $bit;
        }
        $m[$groesse - 8][8] = 1;
        return $m;
    };
    $m = $format($m, 0);

    // Freie Felder in der Reihenfolge der Daten: Doppelspalten von rechts, abwechselnd hoch und runter
    $felder = [];
    for ($rechts = $groesse - 1; $rechts > 0; $rechts -= 2) {
        $rechts = $rechts === 6 ? 5 : $rechts;
        for ($i = 0; $i < $groesse; $i++) {
            $r = (($rechts + 1) & 2) === 0 ? $groesse - 1 - $i : $i;
            foreach ([$rechts, $rechts - 1] as $c) {
                if ($m[$r][$c] === null) {
                    $felder[] = [$r, $c];
                }
            }
        }
    }

    $beste = [];
    $wenigste = PHP_INT_MAX;
    foreach ($maske !== null ? [$maske] : range(0, 7) as $nr) {
        $fertig = $format($m, $nr);
        foreach ($felder as $i => [$r, $c]) {
            $fertig[$r][$c] = (int)($bits[$i] ?? 0) ^ (int)(match ($nr) {
                0 => ($r + $c) % 2,
                1 => $r % 2,
                2 => $c % 3,
                3 => ($r + $c) % 3,
                4 => (intdiv($r, 2) + intdiv($c, 3)) % 2,
                5 => $r * $c % 2 + $r * $c % 3,
                6 => ($r * $c % 2 + $r * $c % 3) % 2,
                7 => (($r + $c) % 2 + $r * $c % 3) % 2,
            } === 0);
        }
        $zeilen = array_map('implode', $fertig);
        $punkte = qr_strafpunkte($zeilen);
        if ($punkte < $wenigste) {
            $wenigste = $punkte;
            $beste = $zeilen;
        }
    }
    return $beste;
}

/** Prüfanteil an eine Zahl hängen (BCH), für Version und Format. Reine Funktion. */
function qr_bch(int $wert, int $stellen, int $polynom): int
{
    $rest = $wert;
    for ($i = 0; $i < $stellen; $i++) {
        $rest = ($rest << 1) ^ (($rest >> ($stellen - 1)) & 1) * $polynom;
    }
    return ($wert << $stellen) | $rest;
}

/** Text samt Fehlerkorrektur als Bitfolge, Blöcke verschränkt. Reine Funktion. */
function qr_bits(string $text, int $version): string
{
    [$worte, $anzahl, $korrektur] = QR_VERSIONEN[$version];
    $bits = '0100' . sprintf($version < 10 ? '%08b' : '%016b', strlen($text));
    foreach (str_split($text) as $z) {
        $bits .= sprintf('%08b', ord($z));
    }
    $daten = array_map('bindec', str_split($bits . '0000', 8));
    for ($i = 0; count($daten) < $worte; $i++) {
        $daten[] = $i % 2 === 0 ? 0xEC : 0x11;
    }

    // Rechnen im Körper mit 256 Elementen: Potenzen und Logarithmen
    $exp = $log = [];
    for ($i = 0, $x = 1; $i < 255; $i++) {
        $exp[$i] = $x;
        $log[$x] = $i;
        $x = ($x << 1) ^ ($x > 127 ? 0x11d : 0);
    }
    $mal = static fn(int $a, int $b): int => $a && $b ? $exp[($log[$a] + $log[$b]) % 255] : 0;
    $teiler = [1];
    for ($i = 0; $i < $korrektur; $i++) {
        $teiler[] = 0;
        for ($j = $i + 1; $j > 0; $j--) {
            $teiler[$j] ^= $mal($teiler[$j - 1], $exp[$i]);
        }
    }

    $bloecke = $pruef = [];
    for ($b = 0, $ab = 0; $b < $anzahl; $b++) {
        // Die hinteren Blöcke sind um ein Wort länger, wenn es nicht aufgeht
        $n = intdiv($worte, $anzahl) + ($b >= $anzahl - $worte % $anzahl ? 1 : 0);
        $bloecke[$b] = array_slice($daten, $ab, $n);
        $ab += $n;
        $rest = array_merge($bloecke[$b], array_fill(0, $korrektur, 0));
        for ($i = 0; $i < $n; $i++) {
            $faktor = $rest[$i];
            foreach ($teiler as $j => $t) {
                $rest[$i + $j] ^= $mal($t, $faktor);
            }
        }
        $pruef[$b] = array_slice($rest, $n);
    }
    $out = '';
    foreach ([$bloecke, $pruef] as $teil) {
        for ($i = 0, $max = count(end($teil)); $i < $max; $i++) {
            foreach ($teil as $block) {
                $out .= isset($block[$i]) ? sprintf('%08b', $block[$i]) : '';
            }
        }
    }
    return $out;
}

/** Wie sehr stören Muster das Lesen? Die vier Regeln des Standards. Reine Funktion. */
function qr_strafpunkte(array $zeilen): int
{
    $n = count($zeilen);
    $punkte = 0;
    $felder = array_map('str_split', $zeilen);
    $spalten = array_map(static fn(int $c): string => implode('', array_column($felder, $c)), range(0, $n - 1));
    foreach (array_merge($zeilen, $spalten) as $z) {
        preg_match_all('/0{5,}|1{5,}/', $z, $laeufe);
        foreach ($laeufe[0] as $lauf) {
            $punkte += strlen($lauf) - 2;
        }
        $punkte += 40 * (preg_match_all('/(?=10111010000)/', $z) + preg_match_all('/(?=00001011101)/', $z));
    }
    for ($r = 0; $r < $n - 1; $r++) {
        for ($c = 0; $c < $n - 1; $c++) {
            $f = $zeilen[$r][$c];
            $punkte += $f === $zeilen[$r][$c + 1] && $f === $zeilen[$r + 1][$c] && $f === $zeilen[$r + 1][$c + 1] ? 3 : 0;
        }
    }
    $dunkel = substr_count(implode('', $zeilen), '1') * 100 / ($n * $n);
    return $punkte + 10 * (int)floor(abs($dunkel - 50) / 5);
}

/** QR-Code als PNG mit dem vorgeschriebenen Rand von vier Feldern */
function qr_png(array $zeilen, int $feld = 8): string
{
    $seite = (count($zeilen) + 8) * $feld;
    $bild = imagecreate($seite, $seite);
    imagecolorallocate($bild, 255, 255, 255);       // die erste Farbe füllt den Grund
    $schwarz = imagecolorallocate($bild, 0, 0, 0);
    foreach ($zeilen as $r => $zeile) {
        foreach (str_split($zeile) as $c => $an) {
            if ($an === '1') {
                imagefilledrectangle($bild, ($c + 4) * $feld, ($r + 4) * $feld, ($c + 5) * $feld - 1, ($r + 5) * $feld - 1, (int)$schwarz);
            }
        }
    }
    ob_start();
    imagepng($bild);
    return (string)ob_get_clean();
}
