<?php
/**
 * Seite „Funkmessung" – das Ziel des QR-Codes für Messfahrten. Wer misst, liest am
 * Funkgerät Feldstärke und Funkzelle ab und tippt sie ein; das Handy legt seinen
 * Standort mit Genauigkeit und die Uhrzeit dazu.
 *
 * Alles zusammen wird im Browser für OV-Multitool verschlüsselt. Der Server sieht,
 * dass ein Paket ankam – nicht, was drinsteht. Ohne Netz merkt sich der Browser
 * die (schon verschlüsselte) Messung und schickt sie später.
 *
 * @var bool   $bekannt  gilt der Zugang?
 * @var string $token
 */
declare(strict_types=1);

$k = con_kopplung();
$schluessel = (string)($k['ov_pubkey'] ?? '');
$basis = rtrim(strtr(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/index.php')), '\\', '/'), '/') . '/';
$h = static fn(string $t): string => htmlspecialchars($t, ENT_QUOTES);
?>
<!doctype html>
<html lang="de">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow">
<meta name="referrer" content="no-referrer">
<title>Funkmessung</title>
<style>
  :root { --akzent: #003399; --rand: #cbd5e1; }
  * { box-sizing: border-box; }
  body { margin: 0 auto; max-width: 32rem; padding: 1.2rem 1rem 3rem;
         font: 17px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif; color: #111827; background: #f8fafc; }
  h1 { font-size: 1.25rem; margin: .2rem 0 .1rem; }
  .karte { background: #fff; border: 1px solid var(--rand); border-radius: 12px; padding: 1rem; margin-top: 1rem; }
  fieldset { border: 0; padding: 0; margin: 0; }
  legend, label.feld { display: block; font-size: .9rem; color: #475569; padding: 0; margin: .8rem 0 .2rem; }
  fieldset:first-child legend { margin-top: 0; }
  .wahl { display: flex; gap: .5rem; }
  .wahl label { flex: 1; display: flex; gap: .5rem; align-items: center; border: 1px solid var(--rand); border-radius: 10px;
                padding: .7rem .8rem; cursor: pointer; min-height: 52px; }
  .wahl label:has(input:checked) { border-color: var(--akzent); background: #eef2ff; font-weight: 600; }
  .wahl input, .haken input { width: 1.3rem; height: 1.3rem; flex: none; }
  input[type=text] { width: 100%; padding: .7rem; font: inherit; border: 1px solid var(--rand); border-radius: 10px; }
  .dbm { display: flex; align-items: center; gap: .5rem; }
  .dbm input { font-size: 1.6rem; font-weight: 600; text-align: right; }
  .dbm span { font-size: 1.2rem; color: #475569; white-space: nowrap; }
  .haken { display: flex; gap: .6rem; align-items: center; margin-top: .6rem; cursor: pointer; }
  button { display: block; width: 100%; padding: .9rem 1rem; margin: 1rem 0 0; font: inherit; font-weight: 600;
           color: #fff; background: var(--akzent); border: 0; border-radius: 10px; cursor: pointer; min-height: 52px; }
  button[disabled] { opacity: .6; }
  .ort { margin-top: .8rem; padding: .6rem .9rem; border-radius: 10px; background: #f1f5f9; font-size: .95rem; }
  .ort.gut { background: #f0fdf4; color: #14532d; }
  .ort.schlecht { background: #fef2f2; color: #7f1d1d; }
  .meldung { margin-top: .8rem; padding: .7rem .9rem; border-radius: 10px; background: #eef2ff; font-size: .95rem; }
  .meldung.gut { background: #f0fdf4; color: #14532d; }
  .meldung.schlecht { background: #fef2f2; color: #7f1d1d; }
  .meldung:empty { display: none; }
  .klein { font-size: .82rem; color: #64748b; }
</style>
</head>
<body>

<?php if (!$bekannt || $schluessel === ''): ?>
  <h1>Das klappt nicht</h1>
  <div class="karte">
    <p><?= !$bekannt
        ? 'Dieser QR-Code gilt nicht (mehr). Vermutlich wurde er erneuert – bitte den aktuellen nehmen.'
        : 'Der Dienst ist noch nicht eingerichtet. Bitte im Ortsverband Bescheid geben.' ?></p>
  </div>
<?php else: ?>
  <h1>Funkmessung</h1>
  <p class="klein">Feldstärke und Funkzelle am Funkgerät ablesen und eintragen. Das Handy legt Standort und Uhrzeit dazu.
    Alles wird hier im Browser verschlüsselt – der Server kann nichts davon lesen.</p>

  <div class="karte" id="box" data-token="<?= $h($token) ?>" data-basis="<?= $h($basis) ?>" data-schluessel="<?= $h($schluessel) ?>">
    <form id="formular" novalidate>
      <fieldset>
        <legend>Gemessen mit</legend>
        <div class="wahl">
          <label><input type="radio" name="geraet" value="hrt" checked> Handfunkgerät</label>
          <label><input type="radio" name="geraet" value="mrt"> Fahrzeugfunkgerät</label>
        </div>
      </fieldset>

      <label class="feld" for="zelle">Funkzelle <span class="klein">(wie am Funkgerät angezeigt, z. B. die LA – bleibt stehen)</span></label>
      <input type="text" id="zelle" maxlength="20" autocomplete="off" autocapitalize="characters" placeholder="z. B. 12345">

      <label class="feld" for="dbm">Feldstärke <span class="klein">(nur die Zahl: 87 heißt −87 dBm)</span></label>
      <div class="dbm"><span aria-hidden="true">−</span>
        <input type="text" id="dbm" maxlength="5" inputmode="decimal" autocomplete="off" placeholder="87" aria-describedby="dbm-einheit">
        <span id="dbm-einheit">dBm</span></div>
      <label class="haken"><input type="checkbox" id="ohne"> Kein Empfang – das Funkgerät hat hier kein Netz</label>

      <label class="feld" for="melder">Dein Name <span class="klein">(freiwillig, wird auf diesem Gerät gemerkt)</span></label>
      <input type="text" id="melder" maxlength="60" autocomplete="name" placeholder="z. B. Anna">

      <div class="ort" id="ort" role="status">Standort wird ermittelt …</div>
      <button type="submit" id="senden">Messung senden</button>
    </form>
    <div class="meldung" id="meldung" role="status" aria-live="polite"></div>
    <div class="meldung" id="warten" role="status" aria-live="polite"></div>
    <noscript><p class="meldung schlecht">Ohne JavaScript geht es hier nicht – die Messung wird im Browser verschlüsselt.</p></noscript>
  </div>
  <p class="klein">Gemeldet werden Feldstärke, Funkzelle, Geräteart, Standort mit Genauigkeit, Uhrzeit und – wenn eingetragen – dein Name.
    Ohne Netz merkt sich dieses Gerät die Messung verschlüsselt und schickt sie, sobald die Seite wieder Netz hat – so lange offen lassen oder später noch einmal öffnen.</p>
  <script src="<?= $h($basis) ?>assets/funk.js" defer></script>
<?php endif; ?>

<?php require __DIR__ . '/fuss.php'; ?>
</body>
</html>
