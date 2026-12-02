<?php
/** @var string $art @var array $expense @var array $errors @var array $budgets @var array $wishes @var array $stichtag
 *  @var array $vehicles @var array $bestellungen @var array $links @var array $einsaetze @var bool $zurueckEinsatz */
$vehicles ??= [];
$bestellungen ??= [];
$einsaetze ??= [];
$zurueckEinsatz ??= false;
$belege ??= [];
$belegKi ??= ['ergebnisse' => [], 'auftraege' => []];
$belegMaxMb ??= 32;
$links ??= ['wish' => [], 'vehicle' => []];
$isNew = empty($expense['id']);
$istEinnahme = $art === 'einnahme';
$wort = $istEinnahme ? 'Einnahme' : 'Ausgabe';

$betragWert = $expense['betrag_brutto'] ?? '';
$zurueck = $zurueckEinsatz && !empty($expense['einsatz_id'])
    ? url('einsatz', ['id' => (int)$expense['einsatz_id']]) . '#geld'
    : url('expenses', ['jahr' => (int)($expense['jahr'] ?? date('Y')), 'art' => $art]);
?>
<div class="pagehead">
  <div>
    <h1><?= e($wort) ?> <?= $isNew ? 'erfassen' : 'bearbeiten' ?></h1>
  </div>
  <a class="btn btn--sec" href="<?= e($zurueck) ?>">Abbrechen</a>
</div>

<?php if ($errors): ?>
  <div class="alert alert--error"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>

<?php if (!$istEinnahme && !empty($stichtag['stichtag'])): ?>
  <div class="alert <?= $stichtag['gesperrt'] ? 'alert--error' : ($stichtag['tage'] <= 30 ? 'alert--warn' : 'alert--info') ?>">
    <?php if ($stichtag['gesperrt']): ?>
      <strong>Haushaltsjahr <?= (int)$expense['jahr'] ?> ist seit dem <?= e(de_date($stichtag['stichtag'])) ?> geschlossen.</strong>
      Ausgaben mit späterem Datum werden abgelehnt – nur „geplant" lässt sich noch vormerken.
    <?php else: ?>
      Stichtag des Haushaltsjahres <?= (int)$expense['jahr'] ?>: <strong><?= e(de_date($stichtag['stichtag'])) ?></strong>
      (noch <?= (int)$stichtag['tage'] ?> Tag<?= (int)$stichtag['tage'] === 1 ? '' : 'e' ?>). Danach dürfen keine Ausgaben mehr auf das Jahresbudget.
    <?php endif; ?>
  </div>
<?php endif; ?>

<form method="post" class="form" enctype="multipart/form-data" action="<?= e(url('expense_edit', $isNew ? ['art' => $art] : ['id' => $expense['id']])) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="art" value="<?= e($art) ?>">
  <?php if ($zurueckEinsatz): ?><input type="hidden" name="zurueck" value="einsatz"><?php endif; ?>

  <section class="card">
    <div class="grid3">
      <div class="field">
        <label for="datum">Datum *</label>
        <input type="date" id="datum" name="datum" required value="<?= e((string)($expense['datum'] ?? '')) ?>">
      </div>
      <div class="field">
        <label for="jahr">Haushaltsjahr</label>
        <input type="number" id="jahr" name="jahr" min="2000" max="2100" value="<?= (int)($expense['jahr'] ?? date('Y')) ?>">
        <small>Weicht nur selten vom Datum ab.</small>
      </div>
      <div class="field">
        <label for="betrag">Betrag *</label>
        <input type="text" inputmode="decimal" id="betrag" name="betrag"<?= $istEinnahme ? '' : ' required' ?> placeholder="0,00"
               value="<?= e(num_input($betragWert)) ?>">
        <small><?= $istEinnahme ? 'Der Betrag, mit dem gerechnet wird – leer: der Betrag der letzten Stufe unten.' : 'Der Betrag, der tatsächlich bezahlt wurde.' ?></small>
      </div>
    </div>

    <div class="field">
      <label for="bezeichnung">Bezeichnung *</label>
      <input type="text" id="bezeichnung" name="bezeichnung" required maxlength="200"
             value="<?= e((string)$expense['bezeichnung']) ?>"
             placeholder="<?= $istEinnahme ? 'z.B. Kostenerstattung Einsatz Hochwasser' : 'z.B. Stromabschlag Februar' ?>">
    </div>
    <div class="field">
      <label for="beschreibung">Beschreibung</label>
      <textarea id="beschreibung" name="beschreibung"><?= e((string)($expense['beschreibung'] ?? '')) ?></textarea>
    </div>
  </section>

  <section class="card">
    <h2>Einordnung</h2>
    <div class="grid3">
      <div class="field">
        <label for="kategorie_id">Kategorie</label>
        <select id="kategorie_id" name="kategorie_id"><?= list_options(buchung_list_key($art), (int)($expense['kategorie_id'] ?? 0)) ?></select>
      </div>
      <div class="field">
        <label for="fachgruppe_id">Fachgruppe</label>
        <select id="fachgruppe_id" name="fachgruppe_id"><?= list_options('fachgruppe', (int)($expense['fachgruppe_id'] ?? 0), 'ortsverbandsweit') ?></select>
      </div>
      <div class="field">
        <label for="budget_id">Budgettopf</label>
        <select id="budget_id" name="budget_id">
          <option value="">– keinem Topf zugeordnet –</option>
          <?php foreach ($budgets as $b): ?>
            <option value="<?= (int)$b['id'] ?>"<?= (int)($expense['budget_id'] ?? 0) === (int)$b['id'] ? ' selected' : '' ?>>
              <?= e($b['jahr'] . ' · ' . $b['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="event_id">Gehört zu Veranstaltung</label>
        <select id="event_id" name="event_id">
          <option value="">– kein Bezug –</option>
          <?php foreach ($events as $v): ?>
            <option value="<?= (int)$v['id'] ?>"<?= (int)($expense['event_id'] ?? 0) === (int)$v['id'] ? ' selected' : '' ?>>
              <?= e(de_date(substr((string)$v['beginn'], 0, 10)) . ' · ' . mb_substr((string)$v['titel'], 0, 60)) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php if ($einsaetze): ?>
      <div class="field">
        <label for="einsatz_id">Gehört zu Einsatz</label>
        <select id="einsatz_id" name="einsatz_id">
          <option value="">– kein Bezug –</option>
          <?php foreach ($einsaetze as $es): ?>
            <option value="<?= (int)$es['id'] ?>"<?= (int)($expense['einsatz_id'] ?? 0) === (int)$es['id'] ? ' selected' : '' ?>>
              <?= e(de_date(substr((string)$es['beginn'], 0, 10)) . ' · ' . mb_substr(einsatz_bezeichnung($es), 0, 60)) ?></option>
          <?php endforeach; ?>
        </select>
        <small class="muted"><?= $istEinnahme ? 'Die Erstattung erscheint beim Einsatz als Einnahme.' : 'Die Ausgabe erscheint beim Einsatz unter den Kosten.' ?></small>
      </div>
      <?php elseif (!empty($expense['einsatz_id'])): ?>
        <input type="hidden" name="einsatz_id" value="<?= (int)$expense['einsatz_id'] ?>">
      <?php endif; ?>
      <?php if (!$istEinnahme): ?>
      <div class="field">
        <label for="bestellung_id">Gehört zu Bestellung</label>
        <select id="bestellung_id" name="bestellung_id">
          <option value="">– keine –</option>
          <?php foreach ($bestellungen as $bs): ?>
            <option value="<?= (int)$bs['id'] ?>"<?= (int)($expense['bestellung_id'] ?? 0) === (int)$bs['id'] ? ' selected' : '' ?>>
              <?= e($bs['nummer'] . ' · ' . $bs['lieferant'] . ' · ' . money((float)$bs['summe'])) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <?php endif; ?>
    </div>
    <input type="hidden" name="bezuege" value="1">
    <div class="grid2 mt">
      <div class="field">
        <label>Gehört zu Wünschen <span class="muted small">(mehrere möglich)</span></label>
        <?php if (!$wishes): ?><p class="small muted">Kein freigegebener, bestellter oder beschaffter Wunsch.</p>
        <?php else: ?>
        <div class="wahlliste">
          <?php foreach ($wishes as $w): ?>
            <label class="wahl"><input type="checkbox" name="wishes[]" value="<?= (int)$w['id'] ?>"<?= in_array((int)$w['id'], $links['wish'], true) ? ' checked' : '' ?>>
              <?= e(mb_substr((string)$w['bezeichnung'], 0, 70)) ?> <span class="muted small">· <?= e(money((float)($w['netto_gesamt'] ?? 0), false)) ?><?= !empty($w['status_label']) ? ' · ' . e((string)$w['status_label']) : '' ?></span></label>
          <?php endforeach; ?>
        </div>
        <?php endif; ?>
      </div>
      <?php if ($vehicles): ?>
      <div class="field">
        <label>Gehört zu Fahrzeugen <span class="muted small">(mehrere möglich)</span></label>
        <div class="wahlliste">
          <?php foreach ($vehicles as $v): ?>
            <label class="wahl"><input type="checkbox" name="vehicles[]" value="<?= (int)$v['id'] ?>"<?= in_array((int)$v['id'], $links['vehicle'], true) ? ' checked' : '' ?>>
              <?= e((string)$v['bezeichnung']) ?><?= $v['kennzeichen'] ? ' <span class="muted small mono">' . e((string)$v['kennzeichen']) . '</span>' : '' ?></label>
          <?php endforeach; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="card">
    <h2><?= $istEinnahme ? 'Abrechnung' : 'Beleg' ?></h2>
    <div class="grid3">
      <div class="field">
        <label for="lieferant"><?= $istEinnahme ? 'Auftraggeber / Kostenträger' : 'Lieferant / Empfänger' ?></label>
        <input type="text" id="lieferant" name="lieferant" value="<?= e((string)($expense['lieferant'] ?? '')) ?>"
               placeholder="<?= $istEinnahme ? 'z.B. Landkreis, Feuerwehr, Firma' : '' ?>">
      </div>
      <div class="field">
        <label for="beleg_nr"><?= $istEinnahme ? 'Aktenzeichen / Vorgangsnummer' : 'Belegnummer' ?></label>
        <input type="text" id="beleg_nr" name="beleg_nr" value="<?= e((string)($expense['beleg_nr'] ?? '')) ?>">
      </div>
      <?php if (!$istEinnahme): ?>
      <div class="field">
        <label for="wiederkehrend">Wiederkehrende Rechnung</label>
        <select id="wiederkehrend" name="wiederkehrend">
          <?php foreach (WIEDERKEHREND as $w => $def): ?>
            <option value="<?= e($w) ?>"<?= wiederkehrend((string)($expense['wiederkehrend'] ?? '')) === $w ? ' selected' : '' ?>><?= e($def['label']) ?></option>
          <?php endforeach; ?>
        </select>
        <small class="muted">Telefon, Versicherung, Wartungsvertrag … – die Hochrechnung rechnet mit dem zuletzt gebuchten Betrag weiter.</small>
      </div>
      <?php endif; ?>
      <div class="field">
        <label for="referenz"><?= $istEinnahme ? 'Einsatz- / Auftragsnummer' : 'Referenz' ?></label>
        <input type="text" id="referenz" name="referenz" value="<?= e((string)($expense['referenz'] ?? '')) ?>"
               placeholder="<?= $istEinnahme ? 'z.B. Einsatz 2026-014' : '' ?>">
      </div>
      <?php if (!$istEinnahme): ?>
      <div class="field">
        <label for="bezahlt_am">Bezahlt am</label>
        <input type="date" id="bezahlt_am" name="bezahlt_am" value="<?= e((string)($expense['bezahlt_am'] ?? '')) ?>">
      </div>
      <?php endif; ?>
    </div>
    <?php if (!$istEinnahme): $helfer ??= []; $ausgelegtVon = (int)($expense['ausgelegt_von'] ?? 0); ?>
    <h3 class="mt">Auslage</h3>
    <p class="small muted">Hat ein Helfer das Geld vorgestreckt? Dann hier eintragen. Der Weg: der Helfer hat bezahlt → die Helferauszahlung
      geht an die Regionalstelle → der Helfer hat sein Geld bekommen. Jedes Datum hebt die Auslage auf seine Stufe; die Ausgabenliste zeigt, wer noch wartet.</p>
    <div class="grid3">
      <div class="field">
        <label for="ausgelegt_von">Ausgelegt von</label>
        <select id="ausgelegt_von" name="ausgelegt_von">
          <option value="">– niemand, direkt vom OV bezahlt –</option>
          <?php foreach ($helfer as $h): ?>
            <option value="<?= (int)$h['id'] ?>"<?= (int)$h['id'] === $ausgelegtVon ? ' selected' : '' ?>><?= e((string)$h['display_name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="field">
        <label for="ausgelegt_name">… oder Name ohne Zugang</label>
        <input type="text" id="ausgelegt_name" name="ausgelegt_name" maxlength="100" value="<?= e((string)($expense['ausgelegt_name'] ?? '')) ?>" placeholder="z. B. Helfer der Nachbar-OV">
      </div>
      <div class="field">
        <label for="weitergegeben_am">An die Regionalstelle weitergegeben am</label>
        <input type="date" id="weitergegeben_am" name="weitergegeben_am" value="<?= e((string)($expense['weitergegeben_am'] ?? '')) ?>">
        <small>Wann die Helferauszahlung beantragt wurde.</small>
      </div>
      <div class="field">
        <label for="erstattet_am">Helfer hat sein Geld bekommen am</label>
        <input type="date" id="erstattet_am" name="erstattet_am" value="<?= e((string)($expense['erstattet_am'] ?? '')) ?>">
        <small>Leer = der Helfer wartet noch.</small>
      </div>
    </div>
    <?php $stufeJetzt = auslage_stufe(['ausgelegt_von' => $ausgelegtVon, 'ausgelegt_name' => (string)($expense['ausgelegt_name'] ?? ''), 'weitergegeben_am' => $expense['weitergegeben_am'] ?? null, 'erstattet_am' => $expense['erstattet_am'] ?? null]); if ($stufeJetzt !== ''): ?>
      <p class="small">Stand: <strong><?= e(AUSLAGE_STUFEN[$stufeJetzt]['label']) ?></strong></p>
    <?php endif; ?>
    <?php endif; ?>
    <?php if ($istEinnahme): ?>
      <?php $stand = buchung_status((string)($expense['status'] ?? 'bezahlt')); if (!array_key_exists($stand, EINNAHME_STUFEN)) { $stand = $stand === 'offen' ? 'gestellt' : 'bezahlt'; } ?>
      <h3 class="mt">Weg der Einnahme</h3>
      <p class="small muted">Der OV rechnet ab, die Regionalstelle stellt Rechnung oder Gebührenbescheid, sagt Mittel zu
        und weist sie zu. Trage ein, was schon passiert ist – jedes Datum hebt den Stand auf seine Stufe. Weichen die
        Beträge ab, siehst du in der Liste, was unterwegs verloren ging.</p>
      <div class="tablewrap">
        <table class="data">
          <thead><tr><th>Stufe</th><th>Datum</th><th>Betrag</th><th>Nummer</th></tr></thead>
          <tbody>
          <?php foreach (EINNAHME_STUFEN_FELDER as $key => $f): ?>
            <tr>
              <td><strong><?= e($f['label']) ?></strong></td>
              <td><input type="date" name="<?= e($f['datum']) ?>" value="<?= e((string)($expense[$f['datum']] ?? '')) ?>"></td>
              <td><?php if (!empty($f['betrag'])): ?>
                <input type="text" inputmode="decimal" name="<?= e($f['betrag']) ?>" placeholder="0,00" style="max-width:9rem"
                       value="<?= e(($expense[$f['betrag']] ?? null) === null || $expense[$f['betrag']] === '' ? '' : num_input($expense[$f['betrag']])) ?>">
                <?php else: ?><span class="small muted">Betrag oben</span><?php endif; ?></td>
              <td><?php if (!empty($f['nr'])): ?>
                <input type="text" name="<?= e($f['nr']) ?>" maxlength="100" placeholder="Rechnungs-/Bescheidnummer" value="<?= e((string)($expense[$f['nr']] ?? '')) ?>">
                <?php endif; ?></td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="field mt">
        <label>Stand</label>
        <div>
          <?php foreach (EINNAHME_STUFEN as $key => $label): ?>
            <label class="wahl"><input type="radio" name="status" value="<?= e($key) ?>"<?= $stand === $key ? ' checked' : '' ?>> <?= e($label) ?></label>
          <?php endforeach; ?>
        </div>
        <small>Nur Eingegangenes zählt als Einnahme und ins Verfügbare. Zugesagtes steht daneben, abgerechnet und
          gestellt sind Forderungen, erwartet ist Planung. Ein Datum unten kann den Stand nur anheben.</small>
      </div>
    <?php else: ?>
    <div class="field">
      <label>Stand</label>
      <?php $stand = buchung_status((string)($expense['status'] ?? 'bezahlt')); ?>
      <div>
        <?php foreach (BUCHUNG_STATUS as $key => $label): ?>
          <label class="wahl"><input type="radio" name="status" value="<?= e($key) ?>"<?= $stand === $key ? ' checked' : '' ?>> <?= e($label) ?></label>
        <?php endforeach; ?>
      </div>
      <small>Bezahlt und gebucht zählen als Ausgaben des Jahres, geplant nur in der Planung. Ein
        Zahlungsdatum setzt den Stand auf bezahlt.</small>
    </div>
    <?php endif; ?>
    <div class="field">
      <label for="notiz">Notiz</label>
      <textarea id="notiz" name="notiz"><?= e((string)($expense['notiz'] ?? '')) ?></textarea>
    </div>
  </section>

  <section class="card">
    <h2>Beleg als Datei</h2>
    <div class="grid2">
      <div class="field">
        <label for="belege"><?= $istEinnahme ? 'Bescheid, Rechnung oder Zahlungsnachweis' : 'Rechnung oder Quittung' ?> <span class="muted">(freiwillig)</span></label>
        <?= upload_hinweis_html() ?><input type="file" id="belege" name="belege[]" multiple>
        <small class="muted">Mehrere auf einmal möglich, je höchstens <?= (int)$belegMaxMb ?> MB – PDF, Foto oder Scan. Der Beleg hängt nach dem Speichern an der <?= e($wort) ?> und steht in der Dateiablage unter Budget.</small>
      </div>
      <div class="field">
        <label for="beleg_titel">Bezeichnung des Belegs <span class="muted">(freiwillig)</span></label>
        <input type="text" id="beleg_titel" name="beleg_titel" maxlength="200" placeholder="sonst der Dateiname">
      </div>
    </div>
    <?php if ($belege): ?><p class="small muted" style="margin-bottom:0"><?= count($belege) === 1 ? 'Ein Beleg hängt' : count($belege) . ' Belege hängen' ?> schon an – <a href="#belege">siehe unten</a>.</p><?php endif; ?>
  </section>

  <div class="btnrow">
    <button class="btn" type="submit"><?= $isNew ? e($wort) . ' eintragen' : 'Speichern' ?></button>
    <?php if ($isNew): ?>
      <button class="btn btn--sec" type="submit" name="weiter" value="1">Eintragen und nächste</button>
    <?php endif; ?>
    <a class="btn btn--sec" href="<?= e($zurueck) ?>">Abbrechen</a>
  </div>
</form>

<?php if (!$isNew && $belege): ?>
  <section class="card" id="belege" style="margin-top:1rem">
    <div class="card__head"><h2>Angehängte Belege</h2><span class="muted small"><?= count($belege) ?></span></div>
    <div class="doclist">
      <?php foreach ($belege as $f): $name = (string)($f['titel'] ?: $f['orig_name']); ?>
        <div class="doc" style="align-items:flex-start">
          <?php if (!empty($f['thumb_name'])): ?>
            <a href="<?= e(url('expense_file', ['id' => $f['id']])) ?>" target="_blank" rel="noopener"><img class="doc__thumb" src="<?= e(url('expense_file', ['id' => $f['id'], 'vorschau' => 1])) ?>" alt="" loading="lazy"></a>
          <?php else: ?>
            <span class="doc__icon" aria-hidden="true"><?= e(strtoupper(pathinfo((string)$f['orig_name'], PATHINFO_EXTENSION) ?: '?')) ?></span>
          <?php endif; ?>
          <div class="doc__text">
            <a href="<?= e(url('expense_file', ['id' => $f['id']])) ?>" target="_blank" rel="noopener"><?= e($name) ?></a>
            <div class="small muted"><?= e(($name !== (string)$f['orig_name'] ? $f['orig_name'] . ' · ' : '') . bytes_human((int)$f['size_bytes']) . ' · ' . de_datetime((string)$f['created_at'])
                . (!empty($f['hochgeladen_von']) ? ' · ' . $f['hochgeladen_von'] : '')) ?></div>
            <?= function_exists('ki_hinweis_html') ? ki_hinweis_html('buchung', $f, $belegKi, true) : '' ?>
          </div>
          <form method="post" action="<?= e(url('expense_edit', ['id' => $expense['id']])) ?>" class="doc__aktion">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="beleg_weg">
            <input type="hidden" name="beleg_id" value="<?= (int)$f['id'] ?>">
            <button class="btn btn--sec btn--sm" type="submit" data-confirm="Beleg „<?= e($name) ?>“ entfernen?">Entfernen</button>
          </form>
        </div>
      <?php endforeach; ?>
    </div>
  </section>
<?php endif; ?>

<?php $listenzeilen ??= []; $listeOffen ??= [];
if (!$isNew && ($listenzeilen || $listeOffen)):
    $zeileText = static function (array $z): string {
        $teile = explode(', ', (string)$z['empfaenger'], 2);
        return 'Nr. ' . (int)$z['nr'] . ' · ' . de_date((string)$z['datum']) . ' · ' . mb_strimwidth(trim($teile[1] ?? $teile[0]), 0, 40, '…') . ' · ' . money(belegliste_buchungsbetrag($z));
    }; ?>
  <section class="card" id="belegliste" style="margin-top:1rem">
    <div class="card__head">
      <h2>Belegliste</h2>
      <a class="btn btn--sec btn--sm" href="<?= e(url('belegliste', ['jahr' => $expense['jahr']])) ?>">Zur Belegliste</a>
    </div>
    <?php if (!$listenzeilen): ?>
      <p class="small muted">Mit dieser Buchung ist noch keine Zeile der Belegliste aus dem Haushaltssystem verknüpft.</p>
    <?php else: ?>
      <div class="tablewrap">
        <table class="data">
          <thead><tr><th>Nr.</th><th>Datum</th><th>Empfänger, Angaben</th><th class="num">Betrag</th><th>Status</th><th></th></tr></thead>
          <tbody>
          <?php foreach ($listenzeilen as $z): $teile = explode(', ', (string)$z['empfaenger'], 2); ?>
            <tr>
              <td class="nowrap"><?= (int)$z['nr'] ?></td>
              <td class="nowrap"><?= e(de_date((string)$z['datum'])) ?></td>
              <td><strong><?= e(trim($teile[1] ?? $teile[0])) ?></strong><div class="small muted"><?= e((string)$z['angaben']) ?> · <?= e((string)$z['titel']) ?></div></td>
              <td class="num nowrap"><?= e(money(belegliste_buchungsbetrag($z))) ?></td>
              <td class="small"><span class="badge badge--outline"><?= e((string)$z['status']) ?></span> <span class="muted"><?= e(BELEGLISTE_STATUS[(string)$z['status']] ?? '') ?></span></td>
              <td>
                <form method="post" class="inline-form" action="<?= e(url('expense_edit', ['id' => $expense['id']])) ?>">
                  <?= csrf_field() ?>
                  <input type="hidden" name="action" value="belegliste_weg">
                  <input type="hidden" name="zeile" value="<?= (int)$z['id'] ?>">
                  <button class="btn btn--sec btn--sm" type="submit" data-confirm="Verknüpfung mit Beleg <?= (int)$z['nr'] ?> lösen? Die Buchung bleibt bestehen.">Lösen</button>
                </form>
              </td>
            </tr>
          <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if (count($listenzeilen) > 1): ?>
        <p class="small muted"><?= count($listenzeilen) ?> Zeilen, zusammen <?= e(money(array_sum(array_map('belegliste_buchungsbetrag', $listenzeilen)))) ?> – diese Buchung: <?= e(money((float)$expense['betrag_brutto'])) ?>.</p>
      <?php endif; ?>
    <?php endif; ?>
    <?php if ($listeOffen): $passend = array_values(array_filter($listeOffen, static fn($z) => !empty($z['passt']))); $andere = array_values(array_filter($listeOffen, static fn($z) => empty($z['passt']))); ?>
      <form method="post" class="form" action="<?= e(url('expense_edit', ['id' => $expense['id']])) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="belegliste_dazu">
        <div class="field">
          <label for="listenzeile">Zeile der Belegliste verknüpfen</label>
          <select id="listenzeile" name="zeile" required>
            <option value=""><?= $passend ? '– Zeile wählen –' : '– keine offene Zeile mit diesem Betrag; andere wählen –' ?></option>
            <?php if ($passend): ?>
              <optgroup label="Gleicher Betrag">
                <?php foreach ($passend as $z): ?><option value="<?= (int)$z['id'] ?>"><?= e($zeileText($z)) ?></option><?php endforeach; ?>
              </optgroup>
            <?php endif; ?>
            <?php if ($andere): ?>
              <optgroup label="Andere offene Zeilen">
                <?php foreach ($andere as $z): ?><option value="<?= (int)$z['id'] ?>"><?= e($zeileText($z)) ?></option><?php endforeach; ?>
              </optgroup>
            <?php endif; ?>
          </select>
          <small class="muted">Zur Wahl stehen die offenen Zeilen des Haushaltsjahres <?= (int)$expense['jahr'] ?>. Die Buchung selbst wird dabei nicht verändert. Viele Zeilen auf einmal (Sammelbuchung) gehen in der Belegliste.</small>
        </div>
        <div class="btnrow"><button class="btn btn--sec" type="submit">Verknüpfen</button></div>
      </form>
    <?php endif; ?>
  </section>
<?php endif; ?>

<?php if (!$isNew): ?>
  <form method="post" class="card" action="<?= e(url('expense_edit', ['id' => $expense['id']])) ?>">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="delete">
    <button class="btn btn--danger" type="submit"
            data-confirm="Diese Buchung <?= $belege ? 'samt ' . (count($belege) === 1 ? 'ihrem Beleg' : 'ihren ' . count($belege) . ' Belegen') . ' ' : '' ?>endgültig löschen?"><?= e($wort) ?> löschen</button>
  </form>
<?php endif; ?>
