<?php
/** @var array $material @var ?array $art @var array $arten @var array $felder @var array $extra @var array $standorte @var array $errors
 *  @var array $fahrzeuge @var bool $steinAn @var array $steinFrei */
$fzId = (int)($material['vehicle_id'] ?? 0);
$steinId = trim((string)($material['stein_asset_id'] ?? ''));
$isNew = empty($material['id']);
$artId = (int)($art['id'] ?? 0);
$aktive = array_values(array_filter($standorte, static fn($x) => (int)$x['is_active'] === 1 || (int)$x['id'] === (int)($material['standort_id'] ?? 0)));
$menge = $material['menge'] ?? null;
$mengeText = $menge === null || $menge === '' ? '' : (is_numeric($menge) ? num_input((float)$menge, true, 1) : (string)$menge);
?>
<div class="pagehead">
  <div><h1><?= $isNew ? 'Material anlegen' : 'Material bearbeiten' ?></h1></div>
  <div class="btnrow"><a class="btn btn--sec" href="<?= e(url('material')) ?>">Abbrechen</a></div>
</div>

<?php foreach ($errors as $f): ?>
  <div class="alert alert--error"><?= e($f) ?></div>
<?php endforeach; ?>

<?php if (!$arten): ?>
  <div class="alert alert--warn">Es gibt noch keine Art. <a href="<?= e(url('material_arten')) ?>">Arten und Eigenschaften</a> legt fest, was es gibt und was dazu festgehalten wird.</div>
<?php else: ?>
  <?php /* Die Art bestimmt die Felder weiter unten – deshalb ein eigenes kleines Formular, das die Seite mit der gewählten Art neu lädt */ ?>
  <form class="card card--tight" method="get" data-autosubmit>
    <input type="hidden" name="p" value="material_edit">
    <?php if (!$isNew): ?><input type="hidden" name="id" value="<?= (int)$material['id'] ?>"><?php endif; ?>
    <?php if ($isNew && $fzId): ?><input type="hidden" name="vehicle_id" value="<?= $fzId ?>"><?php endif; ?>
    <div class="field" style="margin:0">
      <label for="art_wahl">Art</label>
      <select id="art_wahl" name="art_id">
        <option value="">– ohne Art –</option>
        <?php foreach ($arten as $a): ?>
          <option value="<?= (int)$a['id'] ?>" <?= (int)$a['id'] === $artId ? 'selected' : '' ?>><?= e((string)$a['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <small class="muted">Die Art legt fest, welche Eigenschaften unten stehen. Ein Wechsel lädt das Formular neu – bitte zuerst wählen, dann ausfüllen.</small>
      <noscript><button class="btn btn--sec btn--sm" type="submit">Art übernehmen</button></noscript>
    </div>
  </form>
<?php endif; ?>

<form method="post" class="form" action="<?= e($isNew ? url('material_edit') : url('material_edit', ['id' => $material['id']])) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="art_id" value="<?= $artId ?: '' ?>">

  <section class="card">
    <h2><?= $art ? e((string)$art['name']) : 'Material' ?></h2>
    <div class="grid2">
      <div class="field">
        <label for="bezeichnung">Bezeichnung *</label>
        <input type="text" id="bezeichnung" name="bezeichnung" required maxlength="150" value="<?= e((string)($material['bezeichnung'] ?? '')) ?>"
               placeholder="z. B. Tauchpumpe TP 8/1" <?= $isNew ? 'autofocus' : '' ?>>
      </div>
      <div class="field">
        <label for="kennung">Inventar- oder Seriennummer</label>
        <input type="text" id="kennung" name="kennung" maxlength="60" value="<?= e((string)($material['kennung'] ?? '')) ?>">
      </div>
    </div>
    <div class="grid2">
      <div class="field">
        <label for="hersteller">Hersteller</label>
        <input type="text" id="hersteller" name="hersteller" maxlength="80" value="<?= e((string)($material['hersteller'] ?? '')) ?>">
      </div>
      <div class="field">
        <label for="modell">Modell</label>
        <input type="text" id="modell" name="modell" maxlength="80" value="<?= e((string)($material['modell'] ?? '')) ?>">
      </div>
    </div>
    <div class="grid2">
      <div class="field">
        <label for="menge">Menge</label>
        <input type="text" id="menge" name="menge" inputmode="decimal" maxlength="14" value="<?= e($mengeText) ?>" placeholder="z. B. 500">
        <small class="muted">Für Material in Mengen. Bei einem einzelnen Gerät leer lassen.</small>
      </div>
      <div class="field">
        <label for="einheit">Einheit</label>
        <input type="text" id="einheit" name="einheit" maxlength="20" value="<?= e((string)($material['einheit'] ?? '')) ?>" placeholder="Stück, m, Paletten">
      </div>
    </div>
    <div class="grid2">
      <div class="field">
        <label for="fachgruppe_id">Fachgruppe</label>
        <select id="fachgruppe_id" name="fachgruppe_id"><?= list_options('fachgruppe', (int)($material['fachgruppe_id'] ?? 0), 'ortsverbandsweit') ?></select>
      </div>
      <div class="field">
        <label for="standort_id">Lagerort</label>
        <?php if ($aktive): ?>
          <select id="standort_id" name="standort_id"><?= standort_optionen($aktive, (int)($material['standort_id'] ?? 0), '– kein fester Platz –') ?></select>
        <?php else: ?>
          <select id="standort_id" name="standort_id" disabled><option>– noch keine Plätze angelegt –</option></select>
        <?php endif; ?>
      </div>
    </div>
    <div class="grid2">
      <div class="field">
        <label for="vehicle_id">Verlastet auf Fahrzeug</label>
        <select id="vehicle_id" name="vehicle_id">
          <option value="">– auf keinem Fahrzeug –</option>
          <?php foreach ($fahrzeuge as $v): ?>
            <option value="<?= (int)$v['id'] ?>" <?= (int)$v['id'] === $fzId ? 'selected' : '' ?>><?= e((string)$v['bezeichnung']) ?><?= trim((string)($v['kennzeichen'] ?? '')) !== '' ? ' · ' . e((string)$v['kennzeichen']) : '' ?></option>
          <?php endforeach; ?>
          <?php if ($fzId && !in_array($fzId, array_map('intval', array_column($fahrzeuge, 'id')), true)): ?>
            <option value="<?= $fzId ?>" selected><?= e((string)($material['fahrzeug_name'] ?? '') ?: 'Fahrzeug Nr. ' . $fzId) ?> (nicht im Dienst)</option>
          <?php endif; ?>
        </select>
        <small class="muted">Das Material steht dann auch in der Fahrzeugakte.</small>
      </div>
      <?php if ($steinAn || $steinId !== ''): ?>
        <div class="field">
          <label for="stein_asset_id">Eintrag der Stein.APP</label>
          <select id="stein_asset_id" name="stein_asset_id">
            <option value="">– nicht verknüpft –</option>
            <?php if ($steinId !== '' && !isset($steinFrei[$steinId])): ?>
              <option value="<?= e($steinId) ?>" selected><?= e(trim((string)($material['stein_name'] ?? '')) ?: $steinId) ?></option>
            <?php endif; ?>
            <?php foreach ($steinFrei as $sid => $a): ?>
              <option value="<?= e((string)$sid) ?>" <?= (string)$sid === $steinId ? 'selected' : '' ?>><?= e((string)$a['name']) ?><?= trim((string)$a['funk']) !== '' ? ' · ' . e((string)$a['funk']) : '' ?></option>
            <?php endforeach; ?>
          </select>
          <small class="muted">Zur Wahl stehen die Einträge der Stein.APP, die noch zu keinem Fahrzeug und keinem Material gehören. Der Abgleich führt Namen und Status mit.</small>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <?php if ($felder): ?>
    <section class="card" id="eigenschaften">
      <h2>Eigenschaften: <?= e((string)$art['name']) ?></h2>
      <div class="grid2">
        <?php foreach ($felder as $key => $def): $val = (string)($extra[$key] ?? ''); ?>
          <div class="field<?= $def['type'] === 'bool' ? ' field--check' : '' ?>">
            <?php if ($def['type'] === 'bool'): ?>
              <input type="checkbox" id="extra_<?= e($key) ?>" name="extra_<?= e($key) ?>" value="1" <?= $val === '1' ? 'checked' : '' ?>>
              <label for="extra_<?= e($key) ?>"><?= e($def['label']) ?></label>
            <?php elseif ($def['type'] === 'textarea'): ?>
              <label for="extra_<?= e($key) ?>"><?= e($def['label']) ?></label>
              <textarea id="extra_<?= e($key) ?>" name="extra_<?= e($key) ?>" rows="2"><?= e($val) ?></textarea>
            <?php else: ?>
              <label for="extra_<?= e($key) ?>"><?= e($def['label']) ?></label>
              <input type="<?= $def['type'] === 'date' ? 'date' : 'text' ?>" <?= $def['type'] === 'number' ? 'inputmode="decimal"' : '' ?>
                     id="extra_<?= e($key) ?>" name="extra_<?= e($key) ?>" value="<?= e($val) ?>">
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </section>
  <?php endif; ?>

  <section class="card">
    <h2>Sonstiges</h2>
    <div class="field">
      <label for="notiz">Notiz</label>
      <textarea id="notiz" name="notiz" rows="2"><?= e((string)($material['notiz'] ?? '')) ?></textarea>
    </div>
    <div class="field field--check">
      <input type="checkbox" id="katalog" name="katalog" value="1" <?= !empty($material['katalog']) ? 'checked' : '' ?>>
      <label for="katalog">In den Ausstattungskatalog für die Fachberater aufnehmen</label>
    </div>
    <small class="muted" style="margin-top:-.6rem">Vorerst nur ein Merkmal – der Katalog selbst folgt, sobald seine Vorlage vorliegt.</small>
    <div class="field field--check">
      <input type="checkbox" id="is_active" name="is_active" value="1" <?= (int)($material['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
      <label for="is_active">Im Bestand</label>
    </div>
    <small class="muted" style="margin-top:-.6rem">Aus heißt: ausgemustert oder verbraucht – der Eintrag bleibt zum Nachschlagen erhalten.</small>
    <div class="btnrow">
      <button class="btn" type="submit"><?= $isNew ? 'Anlegen' : 'Speichern' ?></button>
      <a class="btn btn--sec" href="<?= e(url('material')) ?>">Abbrechen</a>
    </div>
  </section>
</form>

<?php if (!$isNew): ?>
  <section class="card">
    <h2>Löschen</h2>
    <p class="small">Nur, wenn es den Eintrag nie gab. Sonst besser aus dem Bestand nehmen.</p>
    <form method="post" class="inline-form" action="<?= e(url('material_edit', ['id' => $material['id']])) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="loeschen">
      <button class="btn btn--danger" type="submit" data-confirm="„<?= e((string)$material['bezeichnung']) ?>“ endgültig löschen?">Löschen</button>
    </form>
  </section>
<?php endif; ?>
