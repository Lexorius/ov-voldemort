<?php
/**
 * Strichliste für Getränke – das Ziel der NFC-Tags am Kühlschrank.
 *
 * Steht in der Adresse ein Getränk (d=…), macht die Seite den Strich von selbst, sobald
 * auf dem Handy ein Name hinterlegt ist. Ohne Getränk zeigt sie die Auswahl –
 * dafür gibt es einen QR-Code. Unten lassen sich NFC-Tags beschreiben.
 *
 * Der Name liegt im Cookie, aber nur als Geheimtext: Der Browser verschlüsselt
 * ihn mit dem Schlüssel aus dem Anker der Adresse (hinter dem #), den der Server
 * nie sieht. Ein Cookie und nicht der Speicher des Browsers, weil iPhones diesen
 * nach sieben Tagen ohne Antippen der Seite leeren – und angetippt wird hier
 * gerade nichts. Ein vom Server gesetztes Cookie bleibt.
 *
 * @var ?array $eintrag  ['kennung' => …, 'getraenke' => [[id, name, gebinde], …]] oder null
 * @var string $token
 * @var string $name     Name als Geheimtext aus dem Cookie oder leer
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
<title>Strichliste</title>
<style>
  :root { --akzent: #003399; --rand: #cbd5e1; }
  * { box-sizing: border-box; }
  [hidden] { display: none !important; }
  body { margin: 0 auto; max-width: 32rem; padding: 1.2rem 1rem 3rem;
         font: 17px/1.5 system-ui, -apple-system, "Segoe UI", sans-serif; color: #111827; background: #f8fafc; }
  h1 { font-size: 1.25rem; margin: .2rem 0 .1rem; }
  h2 { font-size: 1rem; margin: 0 0 .4rem; }
  .karte { background: #fff; border: 1px solid var(--rand); border-radius: 12px; padding: 1rem; margin-top: 1rem; }
  input[type=text] { width: 100%; padding: .7rem; font: inherit; border: 1px solid var(--rand); border-radius: 10px; }
  label { display: block; font-size: .9rem; color: #475569; margin: 0 0 .2rem; }
  button { display: block; width: 100%; padding: .9rem 1rem; margin: .6rem 0 0; font: inherit; font-weight: 600;
           color: #fff; background: var(--akzent); border: 0; border-radius: 10px; cursor: pointer; min-height: 52px; }
  button[disabled] { opacity: .6; }
  button.zweit { color: var(--akzent); background: #fff; border: 1px solid var(--akzent); }
  .meldung { margin-top: 1rem; padding: 1rem; border-radius: 12px; background: #eef2ff; font-size: 1.15rem; font-weight: 600; }
  .meldung.gut { background: #dcfce7; color: #14532d; }
  .meldung.schlecht { background: #fef2f2; color: #7f1d1d; }
  .meldung:empty { display: none; }
  .klein { font-size: .82rem; color: #64748b; }
  summary { cursor: pointer; font-weight: 600; min-height: 2rem; }
</style>
</head>
<body>

<h1>Strichliste</h1>
<?php if ($eintrag === null || $schluessel === ''): ?>
  <div class="karte">
    <p><?= $eintrag === null
        ? 'Dieser Tag oder QR-Code gilt nicht (mehr). Bitte im Ortsverband Bescheid geben – es wurde kein Strich gemacht.'
        : 'Der Dienst ist noch nicht eingerichtet. Bitte im Ortsverband Bescheid geben.' ?></p>
  </div>
<?php else: ?>
  <div id="box"
       data-token="<?= $h($token) ?>"
       data-basis="<?= $h($basis) ?>"
       data-schluessel="<?= $h($schluessel) ?>"
       data-name="<?= $h($name) ?>">
    <div class="meldung" id="meldung" role="status" aria-live="polite"></div>
    <button type="button" id="nochmal" hidden></button>
    <button type="button" class="zweit" id="zurueck" hidden>Rückgängig</button>

    <form class="karte" id="namensfeld" novalidate hidden>
      <label for="name">Dein Name auf der Strichliste</label>
      <input type="text" id="name" maxlength="60" autocomplete="name" placeholder="Vorname Nachname" required>
      <button type="submit" id="merken">Merken</button>
      <p class="klein">Dieses Handy merkt sich den Namen (verschlüsselt, in einem Cookie). Danach macht jedes Antippen
        eines Tags von selbst einen Strich für dich. Kennt die Strichliste den Namen noch nicht, ordnet ihn die Leitung einmal zu.</p>
    </form>

    <div class="karte" id="auswahl" hidden>
      <h2>Einen Strich machen für …</h2>
      <?php foreach ($eintrag['getraenke'] as $g): ?>
        <button type="button" data-getraenk="<?= (int)$g['id'] ?>"><?= $h((string)$g['name']) ?></button>
      <?php endforeach; ?>
      <p class="klein">Der Strich zählt bei <strong id="wer"></strong>.</p>
      <button type="button" class="zweit" id="wechseln">Anderer Name</button>
    </div>

    <details class="karte" id="nfc" hidden>
      <summary>NFC-Tags beschreiben</summary>
      <p class="klein" id="nfchinweis">Getränk antippen, dann das Handy an den Tag halten. Was vorher auf dem Tag stand, wird überschrieben.</p>
      <div class="meldung" id="nfcmeldung" role="status" aria-live="polite"></div>
      <div id="nfcliste">
        <?php foreach ($eintrag['getraenke'] as $g): ?>
          <button type="button" class="zweit" data-tag="<?= (int)$g['id'] ?>">Tag für <?= $h((string)$g['name']) ?></button>
        <?php endforeach; ?>
        <button type="button" class="zweit" data-tag="0">Tag für die Auswahl</button>
      </div>
    </details>
    <noscript><p class="meldung schlecht">Ohne JavaScript geht es hier nicht – Name und Strich werden im Browser
      verschlüsselt.</p></noscript>
  </div>
  <p class="klein">Übertragen werden Name, Getränk und Zeitpunkt – verschlüsselt, dieser Server kann sie nicht lesen.</p>
  <script src="<?= $h($basis) ?>assets/strich.js" defer></script>
<?php endif; ?>

<?php require __DIR__ . '/fuss.php'; ?>
</body>
</html>
