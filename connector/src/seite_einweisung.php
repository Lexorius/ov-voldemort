<?php
/**
 * Formular „Einweisung in Fahrzeuge" – das Ziel des QR-Codes in der
 * Fahrzeughalle. Wer eingewiesen wurde, trägt seinen Namen und den des
 * Einweisenden ein und hakt die Fahrzeuge an.
 *
 * Welche Fahrzeuge es gibt, weiß der Server nicht: Die Liste liegt hier nur
 * verschlüsselt. Der Schlüssel steht im Anker der Adresse (hinter dem #),
 * also im QR-Code, und wird vom Browser nie mitgeschickt – erst der Browser
 * macht aus dem Geheimtext die Liste. Die Meldung geht verschlüsselt zurück.
 *
 * Nach dem Melden lässt sich das Formular neu starten – für die Nächste oder den Nächsten am
 * selben Gerät. Der Name des Ausbilders bleibt dabei stehen; der Browser merkt ihn sich
 * (nur auf diesem Gerät, der Server erfährt davon nichts).
 *
 * @var ?array $eintrag  ['kennung' => …, 'daten' => Geheimtext] oder null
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
<title>Einweisung in Fahrzeuge</title>
<style>
  :root { --akzent: #003399; --rand: #cbd5e1; }
  * { box-sizing: border-box; }
  body { margin: 0 auto; max-width: 32rem; padding: 1.2rem 1rem 3rem;
         font: 17px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif; color: #111827; background: #f8fafc; }
  h1 { font-size: 1.25rem; margin: .2rem 0 .1rem; }
  .karte { background: #fff; border: 1px solid var(--rand); border-radius: 12px; padding: 1rem; margin-top: 1rem; }
  fieldset { border: 0; padding: 0; margin: 1rem 0 0; }
  legend { font-size: .9rem; color: #475569; padding: 0; margin-bottom: .3rem; }
  .fahrzeug { display: flex; gap: .7rem; align-items: flex-start; border: 1px solid var(--rand); border-radius: 10px;
              padding: .7rem .8rem; margin-top: .4rem; cursor: pointer; }
  .fahrzeug:has(input:checked) { border-color: var(--akzent); background: #eef2ff; }
  .fahrzeug input { width: 1.3rem; height: 1.3rem; margin-top: .15rem; flex: none; }
  .fahrzeug__name { font-weight: 600; }
  .fahrzeug__dazu { color: #64748b; font-size: .85rem; }
  input[type=text] { width: 100%; padding: .7rem; font: inherit; border: 1px solid var(--rand); border-radius: 10px; }
  label.feld { display: block; font-size: .9rem; color: #475569; margin: .8rem 0 .2rem; }
  label.feld:first-child { margin-top: 0; }
  button { display: block; width: 100%; padding: .9rem 1rem; margin: 1rem 0 0; font: inherit; font-weight: 600;
           color: #fff; background: var(--akzent); border: 0; border-radius: 10px; cursor: pointer; min-height: 52px; }
  button[disabled] { opacity: .6; }
  button.zweit { color: var(--akzent); background: #fff; border: 1px solid var(--akzent); }
  button[hidden] { display: none; }
  .meldung { margin-top: .8rem; padding: .7rem .9rem; border-radius: 10px; background: #eef2ff; font-size: .95rem; }
  .meldung.gut { background: #f0fdf4; color: #14532d; }
  .meldung.schlecht { background: #fef2f2; color: #7f1d1d; }
  .meldung:empty { display: none; }
  .klein { font-size: .82rem; color: #64748b; }
</style>
</head>
<body>

<?php if ($eintrag === null || $schluessel === ''): ?>
  <h1>Das klappt nicht</h1>
  <div class="karte">
    <p><?= $eintrag === null
        ? 'Dieser QR-Code gilt nicht (mehr). Vermutlich wurde er erneuert – bitte den aktuellen Aushang nehmen.'
        : 'Der Dienst ist noch nicht eingerichtet. Bitte im Ortsverband Bescheid geben.' ?></p>
  </div>
<?php else: ?>
  <h1>Einweisung in Fahrzeuge</h1>
  <p class="klein">Nach der Einweisung ausfüllen. Daraus entsteht im Ortsverband der Vordruck für die Unterschriften.
    Die Fahrzeugliste wird erst hier im Browser entschlüsselt, und die Meldung geht verschlüsselt zurück – der Server kann beides nicht lesen.</p>

  <div class="karte" id="box"
       data-token="<?= $h($token) ?>"
       data-basis="<?= $h($basis) ?>"
       data-schluessel="<?= $h($schluessel) ?>"
       data-liste="<?= $h((string)$eintrag['daten']) ?>">
    <form id="formular" novalidate hidden>
      <label class="feld" for="helfer">Dein Name</label>
      <input type="text" id="helfer" maxlength="120" autocomplete="name" placeholder="Vorname Nachname" required>
      <label class="feld" for="einweiser">Eingewiesen durch <span class="klein">(Ausbilder – wird auf diesem Gerät gemerkt)</span></label>
      <input type="text" id="einweiser" maxlength="120" placeholder="Vorname Nachname" required>
      <fieldset>
        <legend>In welche Fahrzeuge wurdest du eingewiesen?</legend>
        <div id="fahrzeuge"></div>
      </fieldset>
      <button type="submit" id="senden">Einweisung melden</button>
      <button type="button" class="zweit" id="leeren">Neu beginnen</button>
    </form>
    <div class="meldung" id="meldung"></div>
    <button type="button" class="zweit" id="weiter" hidden>Weitere Einweisung melden</button>
    <noscript><p class="meldung schlecht">Ohne JavaScript geht es hier nicht – Liste und Meldung werden
      im Browser ent- und verschlüsselt.</p></noscript>
  </div>
  <p class="klein">Gemeldet werden die beiden Namen, die angehakten Fahrzeuge und der Zeitpunkt.</p>
  <script src="<?= $h($basis) ?>assets/einweisung.js" defer></script>
<?php endif; ?>

<?php require __DIR__ . '/fuss.php'; ?>
</body>
</html>
