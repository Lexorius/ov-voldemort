<?php
/** @var int $jahr @var array $jahre @var array $filter @var array $zahlen @var array $titelListe @var array $zeilen
 *  @var array $kandidaten @var array $vorwahl @var array $blatt @var array $hier @var array $errors @var ?array $sammel */
$sammel ??= null;
$offenAufSeite = count(array_filter($zeilen, static fn($z) => $z['expense_id'] === null && (int)$z['ignoriert'] === 0));
$blaetterer = render_partial('partials/seiten', ['blatt' => $blatt, 'route' => 'belegliste', 'params' => array_diff_key($hier, ['seite' => 1]) + ['jahr' => $jahr],
    'zurueck' => '‹ Zurück', 'weiter' => 'Weiter ›']);
?>
<div class="pagehead">
  <div>
    <h1>Belegliste</h1>
    <p>Die Belegliste aus dem Haushaltssystem einlesen und mit den Buchungen abgleichen. Eine Liste lässt sich beliebig oft einlesen – übernommen wird nur, was neu ist.</p>
  </div>
  <div class="btnrow"><a class="btn btn--sec" href="<?= e(url('expenses', ['jahr' => $jahr])) ?>">Zu den Buchungen</a></div>
</div>

<?php foreach ($errors as $f): ?>
  <div class="alert alert--error"><?= e($f) ?></div>
<?php endforeach; ?>

<section class="card">
  <h2>Liste einlesen</h2>
  <form method="post" enctype="multipart/form-data" class="form" action="<?= e(url('belegliste')) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="einlesen">
    <div class="field">
      <label for="datei">Belegliste als PDF</label>
      <?= upload_hinweis_html() ?><input type="file" id="datei" name="datei" accept="application/pdf,.pdf" required>
      <small class="muted">So, wie das Haushaltssystem sie ausgibt – nicht gescannt. Gelesen wird nach den Positionen im PDF; stimmt die Summe am Ende der Liste nicht mit den gelesenen Beträgen überein,
        wird nichts übernommen. Die Datei selbst wird nicht aufbewahrt. Wechselt eine Zeile nur den Status (B = gebucht, K = Kasse), ist sie keine neue Zeile.</small>
    </div>
    <div class="btnrow"><button class="btn" type="submit">Einlesen</button></div>
  </form>
</section>

<?php if ($jahre): ?>
<form class="card card--tight" method="get" data-autosubmit>
  <input type="hidden" name="p" value="belegliste">
  <div class="filters">
    <div class="field">
      <label for="jahr">Haushaltsjahr</label>
      <select id="jahr" name="jahr">
        <?php foreach ($jahre as $j): ?><option value="<?= $j ?>" <?= $j === $jahr ? 'selected' : '' ?>><?= $j ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="zustand">Zeilen</label>
      <select id="zustand" name="zustand">
        <?php foreach (BELEGLISTE_ZUSTAND as $key => $label): ?>
          <option value="<?= e($key) ?>" <?= $filter['zustand'] === $key ? 'selected' : '' ?>><?= e($label) ?> (<?= (int)$zahlen[$key] ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="titel">Titel / Objekt</label>
      <select id="titel" name="titel">
        <option value="">alle</option>
        <?php foreach ($titelListe as $t => $anzahl): ?>
          <option value="<?= e((string)$t) ?>" <?= (string)$t === $filter['titel'] ? 'selected' : '' ?>><?= e((string)$t) ?> (<?= (int)$anzahl ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="q">Suche</label>
      <input type="search" id="q" name="q" value="<?= e($filter['q']) ?>" placeholder="Empfänger, Angaben, Nummer">
    </div>
    <noscript><button class="btn btn--sec" type="submit">Filtern</button></noscript>
  </div>
</form>

<?php if (!$zeilen): ?>
  <div class="card empty"><?= $filter['zustand'] === 'offen' && $filter['titel'] === '' && $filter['q'] === '' ? 'Keine offenen Zeilen – alles ist zugeordnet oder bewusst nicht übernommen.' : 'Keine Zeilen zu diesem Filter.' ?></div>
<?php else: ?>
  <form method="post" class="card" action="<?= e(url('belegliste', $hier + ['jahr' => $jahr])) ?>">
    <?= csrf_field() ?>
    <?php if ($blaetterer !== ''): ?><div class="seiten--oben"><?= $blaetterer ?></div><?php endif; ?>
    <?php if ($sammel && $offenAufSeite > 0): ?>
      <p class="small muted">Zeilen markieren und unter der Liste in einem Zug <a href="#sammel">überspringen oder einer Buchung zuordnen</a>.</p>
    <?php endif; ?>
    <div class="tablewrap">
      <table class="data">
        <thead><tr><th><?php if ($sammel && $offenAufSeite > 0): ?><input type="checkbox" data-alle-markieren="markiert[]" aria-label="Alle offenen Zeilen dieser Seite markieren" title="Alle markieren"><?php endif; ?></th><th>Nr.</th><th>Datum</th><th>Empfänger, Angaben</th><th>Titel / Objekt</th><th class="num">Betrag</th><th>Status</th><th>Buchung</th></tr></thead>
        <tbody>
        <?php foreach ($zeilen as $z):
            $id = (int)$z['id'];
            $betrag = belegliste_buchungsbetrag($z);
            $einnahme = belegliste_art($z) === 'einnahme';
            $teile = explode(', ', (string)$z['empfaenger'], 2); ?>
          <tr<?= (int)$z['ignoriert'] === 1 ? ' class="is-muted"' : '' ?>>
            <td><?php if ($sammel && $z['expense_id'] === null && (int)$z['ignoriert'] === 0): ?><input type="checkbox" name="markiert[]" value="<?= $id ?>" aria-label="Beleg <?= (int)$z['nr'] ?> markieren"><?php endif; ?></td>
            <td class="nowrap"><?= (int)$z['nr'] ?></td>
            <td class="nowrap"><?= e(de_date((string)$z['datum'])) ?></td>
            <td>
              <strong><?= e(trim($teile[1] ?? $teile[0])) ?></strong>
              <div class="small muted"><?= e((string)$z['angaben']) ?></div>
            </td>
            <td class="small nowrap"><?= e((string)$z['titel']) ?><div class="muted"><?= e((string)$z['fart']) ?></div></td>
            <td class="num nowrap">
              <?= e(money($betrag)) ?>
              <?php if ($einnahme): ?><div class="small muted">Einnahme</div><?php endif; ?>
              <?php if (abs((float)$z['betrag_beleg'] - $betrag) >= 0.005): ?><div class="small muted">Beleg <?= e(money((float)$z['betrag_beleg'])) ?></div><?php endif; ?>
            </td>
            <td class="small"><span class="badge badge--outline" title="<?= e(BELEGLISTE_STATUS[(string)$z['status']] ?? '') ?>"><?= e((string)$z['status']) ?></span>
              <span class="muted"><?= e(BELEGLISTE_STATUS[(string)$z['status']] ?? '') ?></span></td>
            <td>
              <?php if ($z['expense_id'] !== null): ?>
                <a href="<?= e(url('expense_edit', ['id' => $z['expense_id']])) ?>"><?= e((string)$z['buchung_bezeichnung']) ?></a>
                <span class="small muted"><?= e(money((float)$z['buchung_betrag'])) ?></span>
                <?php if ((int)($z['buchung_zeilen'] ?? 1) > 1): ?>
                  <div class="small muted">Sammelbuchung: <?= (int)$z['buchung_zeilen'] ?> Zeilen, zusammen <?= e(money((float)$z['buchung_zeilen_summe'])) ?></div>
                <?php endif; ?>
                <button class="btn btn--sec btn--sm" type="submit" name="zurueck" value="<?= $id ?>" formnovalidate
                        data-confirm="Zuordnung von Beleg <?= (int)$z['nr'] ?> lösen? Die Buchung bleibt bestehen.">Lösen</button>
              <?php elseif ((int)$z['ignoriert'] === 1): ?>
                <span class="small muted">nicht übernommen</span>
                <button class="btn btn--sec btn--sm" type="submit" name="zurueck" value="<?= $id ?>" formnovalidate>Wieder aufnehmen</button>
              <?php else: ?>
                <select name="ziel[<?= $id ?>]" aria-label="Was mit Beleg <?= (int)$z['nr'] ?> geschieht">
                  <option value="">– noch nichts –</option>
                  <option value="neu">neue <?= $einnahme ? 'Einnahme' : 'Ausgabe' ?> anlegen</option>
                  <?php foreach ($kandidaten[$id] ?? [] as $b): ?>
                    <option value="<?= (int)$b['id'] ?>" <?= ($vorwahl[$id] ?? 0) === (int)$b['id'] ? 'selected' : '' ?>>zuordnen: <?= e(de_date((string)$b['datum'])) ?> · <?= e(mb_strimwidth((string)$b['bezeichnung'], 0, 50, '…')) ?></option>
                  <?php endforeach; ?>
                  <option value="weg">nicht übernehmen</option>
                </select>
                <?php if (!($kandidaten[$id] ?? [])): ?><div class="small muted">keine Buchung mit diesem Betrag</div><?php endif; ?>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= $blaetterer ?>
    <?php if ($offenAufSeite > 0): ?>
      <div class="field field--check" style="margin-top:1rem">
        <input type="checkbox" id="rest_neu" name="rest_neu" value="1">
        <label for="rest_neu">Für alle Zeilen dieser Seite ohne Auswahl eine neue Buchung anlegen</label>
      </div>
      <div class="btnrow">
        <button class="btn" type="submit">Auswahl übernehmen</button>
        <span class="small muted">Vorgewählt ist nur, was sicher passt: gleicher Betrag und dazu gleiche Belegnummer oder gleicher Tag. Bestehende Buchungen werden nicht verändert.</span>
      </div>
    <?php endif; ?>
    <?php if ($sammel): $n = (int)$blatt['gesamt']; ?>
      <div id="sammel" style="margin-top:1.2rem">
        <h3>Markierte Zeilen</h3>
        <p class="small">Zeilen links markieren – das Feld in der Kopfzeile markiert alle offenen dieser Seite. Dann entweder überspringen oder einer Buchung zuordnen.</p>
        <div class="btnrow">
          <button class="btn btn--sec" type="submit" name="action" value="markierte_weg" formnovalidate>Markierte nicht übernehmen</button>
          <span class="small muted">Für Zeilen, die hier nicht gebucht werden. Sie verschwinden aus den offenen Zeilen und lassen sich unter „nicht übernommen" wieder aufnehmen.</span>
        </div>
        <div class="field" style="margin-top:1rem">
          <label for="sammel_buchung">Oder zuordnen: Buchung, zu der die markierten Zeilen gehören</label>
          <select id="sammel_buchung" name="sammel_buchung">
            <option value="">– Buchung wählen –</option>
            <?php foreach ($sammel['buchungen'] as $b): ?>
              <option value="<?= (int)$b['id'] ?>"><?= e(de_date((string)$b['datum'])) ?> · <?= e(mb_strimwidth((string)$b['bezeichnung'], 0, 60, '…')) ?> · <?= e(money((float)$b['betrag_brutto'])) ?><?= $b['art'] === 'einnahme' ? ' (Einnahme)' : '' ?></option>
            <?php endforeach; ?>
          </select>
          <small class="muted">Zur Wahl stehen alle Buchungen des Haushaltsjahres, auch die, die bei der Zeile nicht vorgeschlagen werden. Der Betrag muss dafür nicht passen
            (Sammelbuchung, etwa die Fahrtkosten vieler Helfer); die Buchung wird nicht verändert.</small>
        </div>
        <div class="btnrow">
          <button class="btn btn--sec" type="submit" name="action" value="markierte" formnovalidate>Markierte zuordnen</button>
          <?php if ($sammel['alle']): ?>
            <button class="btn btn--sec" type="submit" name="action" value="sammel" formnovalidate
                    data-confirm="<?= $n === 1 ? 'Die Zeile' : 'Alle ' . $n . ' Zeilen' ?> dieser Auswahl der gewählten Buchung zuordnen – auch die auf den anderen Seiten?"><?= $n === 1
                      ? 'Die eine Zeile der Auswahl zuordnen' : 'Alle ' . $n . ' Zeilen der Auswahl zuordnen (zusammen ' . e(money((float)$sammel['summe'])) . ')' ?></button>
          <?php endif; ?>
        </div>
      </div>
    <?php endif; ?>
    <p class="small muted" style="margin-bottom:0"><?= (int)$blatt['gesamt'] === 1 ? '1 Zeile' : (int)$blatt['gesamt'] . ' Zeilen' ?>
      <?= (int)$blatt['seiten'] > 1 ? ' · Seite ' . (int)$blatt['seite'] . ' von ' . (int)$blatt['seiten'] . ' – die Auswahl gilt je Seite' : '' ?>.</p>
  </form>
<?php endif; ?>
<?php endif; ?>
