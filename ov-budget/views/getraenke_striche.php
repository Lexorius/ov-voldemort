<?php
/**
 * @var array $personen @var array $tabelle @var array $getraenke @var array $letzte
 * @var array $plaetze @var ?array $platz @var bool $abholbar
 * @var array $stamm @var ?array $konto @var bool $mailBereit
 */
// Das Layout lädt die Skripte, die den QR-Code zeichnen, nur auf Wunsch
$GLOBALS['ovb_qr_js'] = $platz !== null;

$aktive = array_values(array_filter($getraenke, static fn($g) => (int)$g['is_active'] === 1));
$haupt = $neue = $auch = [];
foreach ($personen as $p) {
    if (!empty($p['ist_person_id'])) {
        $auch[(int)$p['ist_person_id']][] = $p;
    } elseif ((int)$p['neu'] === 1) {
        $neue[] = $p;
    } else {
        $haupt[] = $p;
    }
}
// Spalten: nur Getränke, bei denen gerade etwas offen ist
$benutzt = [];
foreach ($tabelle as $z) {
    $benutzt += $z['je'];
}
$spalten = array_values(array_filter($getraenke, static fn($g) => isset($benutzt[(int)$g['id']])));
$leer = STRICH_LEER;
// Benutzer und Kontakte als Auswahl; der gleichnamige ist vorgewählt, bestätigen muss ihn trotzdem jemand
$stammOptionen = static function (string $vorwahl = '') use ($stamm): string {
    $out = '';
    foreach ($stamm as $gruppe => $leute) {
        $out .= '<optgroup label="' . e($gruppe) . '">';
        foreach ($leute as $wert => $name) {
            $passt = $vorwahl !== '' && mb_strtolower($name) === mb_strtolower($vorwahl);
            $out .= '<option value="' . e($wert) . '"' . ($passt ? ' selected' : '') . '>' . e($name) . '</option>';
            $vorwahl = $passt ? '' : $vorwahl;
        }
        $out .= '</optgroup>';
    }
    return $out;
};
$formular = static fn(string $aktion, int $personId): string => '<form method="post" action="' . e(url('getraenke_striche')) . '" class="inline-form">' . csrf_field()
    . '<input type="hidden" name="action" value="' . e($aktion) . '"><input type="hidden" name="person_id" value="' . $personId . '">';
?>
<div class="pagehead">
  <div>
    <h1>Strichliste</h1>
    <p>Handy an den NFC-Tag am Kühlschrank halten, und der Strich ist gemacht. Hier steht, wer wie viel offen hat.
       Den Preis je Flasche trägt man am Getränk ein; der Lagerbestand bleibt davon unberührt.</p>
  </div>
  <div class="btnrow">
    <a class="btn btn--sec" href="<?= e(url('getraenke')) ?>">Zu den Getränken</a>
    <?php if ($abholbar): ?>
      <form method="post" action="<?= e(url('getraenke_striche')) ?>" class="inline-form"><?= csrf_field() ?>
        <input type="hidden" name="action" value="abholen">
        <button class="btn btn--sec" type="submit">Striche abholen</button></form>
    <?php endif; ?>
  </div>
</div>

<?php if ($neue): ?>
  <section class="card" id="neu">
    <div class="card__head"><h2>Neue Namen <span class="badge" style="background:#a16207"><?= count($neue) ?></span></h2>
      <span class="small muted">vom Handy, noch niemandem zugeordnet</span></div>
    <div class="tablewrap">
      <table class="data">
        <thead><tr><th>Name auf dem Handy</th><th class="num">Striche</th><th class="num">Offen</th><th>Wer ist das?</th></tr></thead>
        <tbody>
        <?php foreach ($neue as $p): $pid = (int)$p['id']; $z = $tabelle[$pid] ?? $leer; ?>
          <tr>
            <td><strong><?= e((string)$p['name']) ?></strong></td>
            <td class="num"><?= $z['anzahl'] ?></td>
            <td class="num"><?= e(money($z['betrag'])) ?></td>
            <td><div class="btnrow">
              <?php if ($haupt || $stamm): ?>
                <?= $formular('zuordnen', $pid) ?>
                  <select name="ziel" aria-label="Person für <?= e((string)$p['name']) ?>" required><option value="">– gehört zu –</option>
                    <?php if ($haupt): ?><optgroup label="Auf der Strichliste">
                      <?php foreach ($haupt as $h): ?><option value="p<?= (int)$h['id'] ?>"><?= e((string)$h['name']) ?></option><?php endforeach; ?></optgroup><?php endif; ?>
                    <?= $stammOptionen((string)$p['name']) ?></select>
                  <button class="btn btn--sec btn--sm" type="submit">Zuordnen</button></form>
              <?php endif; ?>
              <?= $formular('uebernehmen', $pid) ?><button class="btn btn--sm" type="submit">Neue Person</button></form>
              <?= $formular('person_loeschen', $pid) ?><button class="btn btn--sec btn--sm" type="submit" data-confirm="<?= e((string)$p['name']) ?> mit <?= $z['anzahl'] ?> Strich(en) löschen?">Löschen</button></form>
            </div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<section class="card" id="offen">
  <div class="card__head"><h2>Offen</h2>
    <strong><?= e(money(array_sum(array_column($tabelle, 'betrag')))) ?></strong></div>
  <?php if (!$haupt): ?>
    <div class="empty">Noch steht niemand auf der Strichliste.</div>
  <?php else: ?>
    <div class="tablewrap">
      <table class="data">
        <thead><tr><th>Name</th><?php foreach ($spalten as $g): ?><th class="num"><?= e((string)$g['name']) ?></th><?php endforeach; ?><th class="num">Betrag</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($haupt as $p): $pid = (int)$p['id']; $z = $tabelle[$pid] ?? $leer; ?>
          <tr<?= $z['anzahl'] === 0 ? ' class="is-muted"' : '' ?>>
            <td><strong><?= e((string)$p['name']) ?></strong>
              <?php if ($p['verknuepft'] !== null): ?>
                <div class="small muted"><?= (int)$p['user_id'] ? 'Benutzer' : 'Kontakt' ?>: <?= e((string)$p['verknuepft']) ?></div>
              <?php endif; ?>
              <?php if ($z['angefragt'] > 0): ?>
                <div class="small muted">um <?= e(money($z['angefragt'])) ?> gebeten am <?= e(de_date(substr((string)$p['angefragt_am'], 0, 10))) ?></div>
              <?php endif; ?>
              <?php foreach ($auch[$pid] ?? [] as $a): ?>
                <div class="small muted">auch „<?= e((string)$a['name']) ?>“
                  <?= $formular('uebernehmen', (int)$a['id']) ?><button class="btn btn--sec btn--sm" type="submit" title="Wieder als eigene Person führen">Trennen</button></form></div>
              <?php endforeach; ?></td>
            <?php foreach ($spalten as $g): ?><td class="num"><?= $z['je'][(int)$g['id']] ?? '<span class="muted">–</span>' ?></td><?php endforeach; ?>
            <td class="num"><strong><?= e(money($z['betrag'])) ?></strong></td>
            <td><div class="btnrow">
              <?php if ($z['anzahl'] > 0): ?>
                <?= $formular('bezahlt', $pid) ?><input type="hidden" name="bis_id" value="<?= $z['bis_id'] ?>">
                  <button class="btn btn--sm" type="submit" data-confirm="Hat <?= e((string)$p['name']) ?> <?= e(money($z['betrag'])) ?> bezahlt? <?= $z['anzahl'] ?> Strich(e) sind dann erledigt.">Bezahlt</button></form>
                <?php if ($z['angefragt'] > 0 && $z['angefragt'] < $z['betrag']): ?>
                  <?= $formular('bezahlt', $pid) ?><input type="hidden" name="bis_id" value="<?= (int)$p['angefragt_bis_id'] ?>">
                    <button class="btn btn--sec btn--sm" type="submit" title="Was nach der E-Mail dazukam, bleibt offen" data-confirm="Hat <?= e((string)$p['name']) ?> die angefragten <?= e(money($z['angefragt'])) ?> bezahlt? Neuere Striche bleiben offen.">Nur <?= e(money($z['angefragt'])) ?> bezahlt</button></form>
                <?php endif; ?>
                <a class="btn btn--sec btn--sm" href="<?= e(url('getraenke_striche_pdf', ['id' => $pid])) ?>" target="_blank" rel="noopener">PDF</a>
              <?php else: ?>
                <?= $formular('person_loeschen', $pid) ?><button class="btn btn--sec btn--sm" type="submit" data-confirm="<?= e((string)$p['name']) ?> von der Strichliste nehmen? Auch die bezahlten Striche werden gelöscht.">Löschen</button></form>
              <?php endif; ?>
              <?php $hindernis = strich_mail_hindernis($p, $z['betrag'], $konto, $mailBereit); ?>
              <?php if ($hindernis === ''): ?>
                <?= $formular('anfordern', $pid) ?><button class="btn btn--sec btn--sm" type="submit" data-confirm="<?= e((string)$p['verknuepft']) ?> per E-Mail bitten, <?= e(money($z['betrag'])) ?> zu überweisen?">E-Mail</button></form>
              <?php else: ?>
                <button class="btn btn--sec btn--sm" type="button" disabled>E-Mail</button>
              <?php endif; ?>
            </div><?php if ($hindernis !== ''): ?><div class="small muted">E-Mail: <?= e($hindernis) ?></div><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
  <form method="post" action="<?= e(url('getraenke_striche')) ?>" class="getraenke-buchen" style="margin-top:.8rem"><?= csrf_field() ?>
    <input type="hidden" name="action" value="person_neu">
    <input type="text" name="name" required minlength="2" maxlength="60" placeholder="Name" aria-label="Name der neuen Person" style="max-width:16rem">
    <button class="btn btn--sec btn--sm" type="submit">Auf die Liste setzen</button>
  </form>
</section>

<?php if ($haupt): $kasse = trim((string)setting('getraenke_kassenwart_mail', '')); ?>
  <section class="card" id="abrechnung">
    <div class="card__head"><h2>Abrechnung</h2>
      <div class="btnrow">
        <a class="btn btn--sec btn--sm" href="<?= e(url('getraenke_striche_pdf')) ?>" target="_blank" rel="noopener">Gesamtliste (PDF)</a>
        <?php if ($mailBereit && $kasse !== ''): ?>
          <form method="post" action="<?= e(url('getraenke_striche')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="liste_mailen">
            <button class="btn btn--sec btn--sm" type="submit" data-confirm="Gesamtliste an <?= e($kasse) ?> schicken?">An die Kasse mailen</button></form>
        <?php endif; ?>
        <?php if ($konto !== null && $mailBereit): ?>
          <form method="post" action="<?= e(url('getraenke_striche')) ?>" class="inline-form"><?= csrf_field() ?><input type="hidden" name="action" value="alle_anfordern">
            <button class="btn btn--sm" type="submit" data-confirm="Alle mit offenem Betrag und E-Mail-Adresse um Überweisung bitten? Wer um genau diesen Betrag schon gebeten wurde, bekommt keine zweite E-Mail.">Alle um Zahlung bitten</button></form>
        <?php endif; ?>
      </div></div>
    <?php if ($konto === null): ?><p class="small">Für die Zahlungsbitte fehlt das Vereinskonto: Kontoinhaber und eine gültige IBAN eintragen unter <em>Verwaltung → Einstellungen → Getränke</em>.</p><?php endif; ?>
    <?php if (!$mailBereit): ?><p class="small">Der E-Mail-Versand ist nicht eingerichtet (<em>Verwaltung → Einstellungen → E-Mail</em>).</p><?php endif; ?>
    <p class="small muted">Die E-Mail-Adresse kommt vom Benutzer oder Kontakt, mit dem die Person verknüpft ist.</p>
    <form method="post" action="<?= e(url('getraenke_striche')) ?>" class="getraenke-buchen"><?= csrf_field() ?>
      <input type="hidden" name="action" value="verknuepfen">
      <select name="person_id" aria-label="Person der Strichliste" required><option value="">– Person –</option>
        <?php foreach ($haupt as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e((string)$p['name']) ?><?= $p['verknuepft'] !== null ? ' = ' . e((string)$p['verknuepft']) : '' ?></option><?php endforeach; ?></select>
      <select name="ziel" aria-label="Benutzer oder Kontakt"><option value="">– nicht verknüpfen –</option><?= $stammOptionen() ?></select>
      <button class="btn btn--sec btn--sm" type="submit">Verknüpfen</button>
    </form>
  </section>
<?php endif; ?>

<?php if ($haupt && $aktive): ?>
  <section class="card" id="hand">
    <div class="card__head"><h2>Striche von Hand</h2><span class="small muted">etwa vom Papierzettel</span></div>
    <form method="post" action="<?= e(url('getraenke_striche')) ?>" class="getraenke-buchen"><?= csrf_field() ?>
      <input type="hidden" name="action" value="strich">
      <select name="person_id" aria-label="Person" required><option value="">– Person –</option>
        <?php foreach ($haupt as $p): ?><option value="<?= (int)$p['id'] ?>"><?= e((string)$p['name']) ?></option><?php endforeach; ?></select>
      <input type="number" name="anzahl" min="1" max="<?= STRICH_MAX_ANZAHL ?>" value="1" aria-label="Anzahl" style="width:5rem">
      <select name="getraenk_id" aria-label="Getränk" required><option value="">– Getränk –</option>
        <?php foreach ($aktive as $g): ?><option value="<?= (int)$g['id'] ?>"><?= e((string)$g['name']) ?><?= (float)$g['strichpreis'] > 0 ? ' · ' . e(money((float)$g['strichpreis'])) : '' ?></option><?php endforeach; ?></select>
      <button class="btn btn--sec btn--sm" type="submit">Strich machen</button>
    </form>
  </section>
<?php endif; ?>

<section class="card" id="nfc">
  <div class="card__head"><h2>NFC-Tags und QR-Code</h2>
    <?php if (count($plaetze) > 1): ?>
      <div class="btnrow"><?php foreach ($plaetze as $sid => $p): ?>
        <a class="btn btn--sm<?= (int)$platz['id'] === $sid ? '' : ' btn--sec' ?>" href="<?= e(url('getraenke_striche', ['standort_id' => $sid])) ?>#nfc"><?= e((string)$p['name']) ?></a>
      <?php endforeach; ?></div>
    <?php endif; ?></div>
  <?php if ($platz === null): ?>
    <p class="small">Dafür braucht ein Lagerplatz einen Zugang beim Connector: <a href="<?= e(url('getraenke_lager')) ?>">Lager öffnen</a>,
      Platz wählen, <strong>QR-Code erzeugen</strong>. Derselbe Zugang gilt dann auch für die Strichliste.</p>
  <?php else: $token = (string)$platz['getraenke_qr_token']; $qrAdresse = strich_url($platz['connector'], $token); ?>
    <div class="qr-block" data-qr="<?= e($qrAdresse) ?>" data-qr-titel="Strichliste" data-qr-untertitel="<?= e((string)$platz['name']) ?>"
         data-qr-hinweis="Scannen, Getränk antippen – der Strich ist gemacht.">
      <div class="qr-bild" id="qr-bild"></div>
      <div>
        <p class="small"><strong>Tags beschreiben:</strong> den Code mit einem Android-Handy in Chrome öffnen, unten <em>NFC-Tags beschreiben</em>
          aufklappen, Getränk antippen, Handy an den Tag halten. Ein Tag je Getränk, nicht je Person – alle benutzen dieselben. Kleine Tags (NTAG213) reichen.</p>
        <p class="small"><strong>Benutzen:</strong> Beim ersten Mal fragt die Seite den Namen und merkt ihn sich auf dem Handy. Danach macht
          jedes Antippen von selbst einen Strich. Wer kein NFC hat, scannt diesen Code und wählt das Getränk.</p>
        <p class="small muted">Der Name liegt verschlüsselt im Cookie des Handys; der Schlüssel steht im Tag hinter dem <span class="mono">#</span>,
          der Connector kennt ihn nicht. Geprüft wird der Name nicht – wie beim Zettel am Kühlschrank. Läuft über <strong><?= e((string)$platz['connector']['name']) ?></strong>.</p>
        <div class="btnrow">
          <button class="btn btn--sec btn--sm" type="button" id="qr-drucken">Drucken</button>
          <button class="btn btn--sec btn--sm" type="button" id="qr-laden">QR als Bild</button>
        </div>
      </div>
    </div>
    <details style="margin-top:.8rem">
      <summary>Adressen für andere NFC-Programme (z. B. auf dem iPhone)</summary>
      <div class="tablewrap">
        <table class="data">
          <thead><tr><th>Getränk</th><th>Adresse für den Tag</th></tr></thead>
          <tbody>
          <?php foreach ($aktive as $g): ?>
            <tr><td><?= e((string)$g['name']) ?></td><td class="small mono" style="word-break:break-all"><?= e(strich_url($platz['connector'], $token, (int)$g['id'])) ?></td></tr>
          <?php endforeach; ?>
          <tr><td class="muted">zum Auswählen</td><td class="small mono" style="word-break:break-all"><?= e($qrAdresse) ?></td></tr>
          </tbody>
        </table>
      </div>
    </details>
  <?php endif; ?>
</section>

<section class="card" id="letzte">
  <div class="card__head"><h2>Letzte Striche</h2></div>
  <?php if (!$letzte): ?><div class="empty">Noch kein Strich.</div><?php else: ?>
    <div class="tablewrap">
      <table class="data">
        <thead><tr><th>Wann</th><th>Wer</th><th class="num">Anzahl</th><th>Getränk</th><th class="num">Preis</th><th>Woher</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($letzte as $s): $bezahlt = !empty($s['bezahlt_am']); ?>
          <tr<?= $bezahlt ? ' class="is-muted"' : '' ?>>
            <td class="small nowrap"><?= e(de_datetime((string)$s['strich_am'])) ?></td>
            <td><?= e((string)$s['person_name']) ?></td>
            <td class="num"><?= (int)$s['anzahl'] ?></td>
            <td><?= e((string)$s['getraenk_name']) ?></td>
            <td class="num"><?= e(money((float)$s['preis'])) ?></td>
            <td class="small muted"><?= e((string)($s['benutzer'] ?: ($s['standort_name'] ?? ''))) ?></td>
            <td><?php if ($bezahlt): ?><span class="small">bezahlt</span><?php else: ?>
              <form method="post" action="<?= e(url('getraenke_striche')) ?>" class="inline-form"><?= csrf_field() ?>
                <input type="hidden" name="action" value="strich_weg"><input type="hidden" name="id" value="<?= (int)$s['id'] ?>">
                <button class="btn btn--sec btn--sm" type="submit" data-confirm="Diesen Strich entfernen?">Entfernen</button></form><?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
