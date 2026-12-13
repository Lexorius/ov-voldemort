<?php
/** @var ?array $connector @var array $fahrzeuge @var string $qrAdresse @var array $einweisungen @var string $druckerUrl @var bool $autoDruck */
$druckerUrl ??= '';
$autoDruck ??= false;
// Das Layout lädt die Skripte, die den QR-Code zeichnen, nur auf Wunsch
$GLOBALS['ovb_qr_js'] = $qrAdresse !== '';
?>
<div class="pagehead">
  <div>
    <h1>Einweisungen</h1>
    <p>Wer in ein Fahrzeug eingewiesen wurde, meldet das über den QR-Code in der Fahrzeughalle. Hier entsteht daraus der Vordruck für die Unterschriften – er gehört in die Helferakte.</p>
  </div>
  <div class="btnrow"><a class="btn btn--sec" href="<?= e(url('vehicles')) ?>">Zu den Fahrzeugen</a></div>
</div>

<section class="card" id="qr">
  <div class="card__head"><h2>QR-Code für die Fahrzeughalle</h2></div>
  <?php if (!$connector): ?>
    <p class="small">Für das Formular braucht es einen <strong>Connector</strong> mit der Verwendung „Fahrzeuge: Einweisung melden per QR-Code" –
      einzurichten in der <a href="<?= e(url('admin_connectors')) ?>">Verwaltung</a>.</p>
  <?php elseif (!$fahrzeuge): ?>
    <p class="small">Noch hat kein Fahrzeug das Merkmal <strong>Benötigt Einweisung</strong>. Es steht im Formular des Fahrzeugs unter „Sonstiges".</p>
  <?php else: ?>
    <div class="qr-block" data-qr="<?= e($qrAdresse) ?>" data-qr-titel="Einweisung in Fahrzeuge" data-qr-untertitel="Nach der Einweisung scannen"
         data-qr-hinweis="Namen eintragen, Fahrzeuge anhaken, melden – daraus entsteht der Vordruck für die Unterschriften.">
      <div class="qr-bild" id="qr-bild"></div>
      <div>
        <p class="small">In der Fahrzeughalle aufhängen. Wer den Code scannt, sieht die Fahrzeuge unten und meldet seine Einweisung – ohne Anmeldung.</p>
        <p class="small muted">Der Code enthält den Schlüssel der Fahrzeugliste (hinter dem <span class="mono">#</span>). Der Connector bekommt die Liste nur verschlüsselt
          und kann sie nicht lesen; auch die Meldung kommt verschlüsselt zurück. Wer den Code hat, kann die Liste lesen und melden – nicht mehr. Läuft über <strong><?= e((string)$connector['name']) ?></strong>.</p>
        <div class="btnrow">
          <button class="btn btn--sec btn--sm" type="button" id="qr-drucken">Drucken</button>
          <button class="btn btn--sec btn--sm" type="button" id="qr-laden">QR als Bild</button>
          <form method="post" action="<?= e(url('einweisungen')) ?>" class="inline-form"><?= csrf_field() ?>
            <input type="hidden" name="action" value="code_neu">
            <button class="btn btn--sec btn--sm" type="submit" data-confirm="Neuen QR-Code erzeugen? Der bisherige gilt dann nicht mehr, und der Aushang muss getauscht werden.">Neu erzeugen</button></form>
          <form method="post" action="<?= e(url('einweisungen')) ?>" class="inline-form"><?= csrf_field() ?>
            <input type="hidden" name="action" value="liste_senden">
            <button class="btn btn--sec btn--sm" type="submit" title="Schickt die Fahrzeugliste noch einmal an den Connector. Der QR-Code bleibt derselbe.">Liste neu senden</button></form>
        </div>
      </div>
    </div>
  <?php endif; ?>
</section>

<section class="card" id="fahrzeuge">
  <div class="card__head"><h2>Fahrzeuge im Formular</h2><span class="muted small"><?= count($fahrzeuge) ?></span></div>
  <?php if (!$fahrzeuge): ?>
    <div class="empty">Kein Fahrzeug im Dienst hat das Merkmal „Benötigt Einweisung".</div>
  <?php else: ?>
    <ul class="small" style="margin:0;padding-left:1.2rem">
      <?php foreach ($fahrzeuge as $f): ?>
        <li><a href="<?= e(url('vehicle', ['id' => $f['id']])) ?>"><?= e((string)$f['name']) ?></a><?php $dazu = trim($f['hersteller'] . ' ' . $f['typ']); ?><?= $dazu !== '' ? ' – ' . e($dazu) : '' ?></li>
      <?php endforeach; ?>
    </ul>
    <p class="small muted" style="margin-bottom:0">Übertragen werden Bezeichnung, Hersteller und Typ – sonst nichts. Ändert sich die Liste, bekommt der Connector sie beim nächsten Abgleich neu; der QR-Code bleibt derselbe.</p>
  <?php endif; ?>
</section>

<section class="card" id="drucker">
  <div class="card__head"><h2>Drucker</h2></div>
  <form method="post" class="form" action="<?= e(url('einweisungen')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="drucker">
    <div class="field">
      <label for="drucker_url">Adresse des Druckers (IPP)</label>
      <input type="url" id="drucker_url" name="drucker_url" maxlength="255" value="<?= e($druckerUrl) ?>" placeholder="http://192.168.1.5:631/printers/Buero">
      <small class="muted">Eine CUPS-Warteschlange (<span class="mono">…:631/printers/Name</span>) oder ein Drucker, der PDF über IPP annimmt. Nur im eigenen Netz – auf den Vordrucken stehen Namen. Leer heißt: drucken aus dem Browser.</small>
    </div>
    <div class="field field--check">
      <input type="checkbox" id="auto_druck" name="auto_druck" value="1" <?= $autoDruck ? 'checked' : '' ?>>
      <label for="auto_druck">Neue Meldungen von selbst drucken</label>
    </div>
    <small class="muted" style="margin-top:-.6rem">Der Vordruck kommt dann aus dem Drucker, sobald die Meldung abgeholt ist – höchstens <?= EINWEISUNG_DRUCK_JE_STUNDE ?> in einer Stunde, denn das Formular ist ohne Anmeldung erreichbar.</small>
    <div class="btnrow">
      <button class="btn" type="submit">Speichern</button>
      <?php if ($druckerUrl !== ''): ?>
        <button class="btn btn--sec" type="submit" name="action" value="drucker_pruefen" formnovalidate>Drucker prüfen</button>
        <button class="btn btn--sec" type="submit" name="action" value="testseite" formnovalidate data-confirm="Eine Testseite auf dem eingetragenen Drucker ausgeben?">Testseite drucken</button>
      <?php endif; ?>
    </div>
  </form>
</section>

<section class="card" id="meldungen">
  <div class="card__head">
    <h2>Gemeldete Einweisungen</h2>
    <div class="btnrow">
      <span class="muted small"><?= count($einweisungen) ?></span>
      <?php if ($connector): ?>
        <form method="post" action="<?= e(url('einweisungen')) ?>" class="inline-form"><?= csrf_field() ?>
          <input type="hidden" name="action" value="abholen">
          <button class="btn btn--sec btn--sm" type="submit">Jetzt abholen</button></form>
      <?php endif; ?>
    </div>
  </div>
  <?php if (!$einweisungen): ?>
    <div class="empty">Noch keine Einweisung gemeldet. Meldungen werden alle <?= EINWEISUNG_INTERVALL_MINUTEN ?> Minuten abgeholt.</div>
  <?php else: ?>
    <div class="tablewrap">
      <table class="data">
        <thead><tr><th>Gemeldet</th><th>Helferin / Helfer</th><th>Eingewiesen durch</th><th>Fahrzeuge</th><th>Gedruckt</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($einweisungen as $x): ?>
          <tr>
            <td class="nowrap"><?= e(de_datetime((string)$x['gemeldet_am'])) ?></td>
            <td><strong><?= e((string)$x['helfer']) ?></strong></td>
            <td><?= e((string)$x['einweiser']) ?></td>
            <td class="small">
              <?php foreach (einweisung_fahrzeuge_von($x) as $f): ?><div><?= e(einweisung_fahrzeug_text($f)) ?></div><?php endforeach; ?>
            </td>
            <td class="small">
              <?php if (!empty($x['gedruckt_am'])): ?><?= e(de_datetime((string)$x['gedruckt_am'])) ?><?php elseif (trim((string)($x['druck_fehler'] ?? '')) === ''): ?><span class="muted">–</span><?php endif; ?>
              <?php if (trim((string)($x['druck_fehler'] ?? '')) !== ''): ?><div class="badge badge--outline badge--bad" style="white-space:normal"><?= e((string)$x['druck_fehler']) ?></div><?php endif; ?>
            </td>
            <td class="nowrap">
              <a class="btn btn--sec btn--sm" href="<?= e(url('einweisung_pdf', ['id' => $x['id']])) ?>" target="_blank" rel="noopener">Vordruck (PDF)</a>
              <?php if ($druckerUrl !== ''): ?>
                <form method="post" action="<?= e(url('einweisungen')) ?>" class="inline-form"><?= csrf_field() ?>
                  <input type="hidden" name="action" value="drucken"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
                  <button class="btn btn--sec btn--sm" type="submit"<?= !empty($x['gedruckt_am']) ? ' data-confirm="Der Vordruck wurde schon gedruckt. Noch einmal drucken?"' : '' ?>><?= !empty($x['gedruckt_am']) ? 'Nochmal drucken' : 'Drucken' ?></button></form>
              <?php endif; ?>
              <form method="post" action="<?= e(url('einweisungen')) ?>" class="inline-form"><?= csrf_field() ?>
                <input type="hidden" name="action" value="loeschen"><input type="hidden" name="id" value="<?= (int)$x['id'] ?>">
                <button class="btn btn--sec btn--sm" type="submit" data-confirm="Einweisung von <?= e((string)$x['helfer']) ?> löschen? Der unterschriebene Vordruck in der Helferakte bleibt davon unberührt.">Löschen</button></form>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="small muted" style="margin-bottom:0">Der Vordruck öffnet sich als PDF<?= $druckerUrl !== '' ? ' oder geht mit „Drucken" auf den eingetragenen Drucker' : ' zum Drucken' ?>. Die Namen stehen so da, wie sie im Formular eingetragen wurden – das Formular prüft nicht, wer meldet.</p>
  <?php endif; ?>
</section>
