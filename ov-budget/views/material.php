<?php
/** @var array $material @var array $arten @var array $filter */
$darf = can('manage_material');
// je Art einmal lesen, welche Eigenschaften sie hat
$felderJeArt = [];
foreach ($arten as $a) {
    $felderJeArt[(int)$a['id']] = material_art_felder($a);
}
$letzteArt = false;
?>
<div class="pagehead">
  <div>
    <h1>Technisches Material</h1>
    <p>Geräte wie Pumpen und Aggregate, Material in Mengen wie Sandsäcke oder EGS. Jede Art hat ihre eigenen Eigenschaften.</p>
  </div>
  <div class="btnrow">
    <?php if ($darf): ?>
      <a class="btn" href="<?= e(url('material_edit', $filter['art_id'] ? ['art_id' => $filter['art_id']] : [])) ?>">+ Material</a>
      <a class="btn btn--sec" href="<?= e(url('material_arten')) ?>">Arten und Eigenschaften</a>
    <?php endif; ?>
  </div>
</div>

<form class="card card--tight" method="get" data-autosubmit>
  <input type="hidden" name="p" value="material">
  <div class="filters">
    <div class="field">
      <label for="q">Suche</label>
      <input type="search" id="q" name="q" value="<?= e((string)$filter['q']) ?>" placeholder="Bezeichnung, Kennung, Hersteller">
    </div>
    <div class="field">
      <label for="art_id">Art</label>
      <select id="art_id" name="art_id">
        <option value="">alle</option>
        <?php foreach ($arten as $a): ?>
          <option value="<?= (int)$a['id'] ?>" <?= (int)$a['id'] === (int)$filter['art_id'] ? 'selected' : '' ?>><?= e((string)$a['name']) ?> (<?= (int)$a['anzahl'] ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="fachgruppe_id">Fachgruppe</label>
      <select id="fachgruppe_id" name="fachgruppe_id"><?= list_options('fachgruppe', $filter['fachgruppe_id'], 'alle') ?></select>
    </div>
    <div class="field">
      <label for="aktiv">Bestand</label>
      <select id="aktiv" name="aktiv">
        <option value="aktiv">nur im Bestand</option>
        <option value="alle" <?= $filter['aktiv'] === 'alle' ? 'selected' : '' ?>>auch Ausgemustertes</option>
      </select>
    </div>
    <noscript><button class="btn btn--sec" type="submit">Filtern</button></noscript>
  </div>
</form>

<?php if (!$material): ?>
  <div class="card empty">
    <?= $arten ? 'Hier steht noch nichts' . (array_filter($filter, static fn($v) => $v !== '' && $v !== null && $v !== 0 && $v !== 'aktiv') ? ' zu diesem Filter' : '') . '.'
               : 'Noch keine Art angelegt – zuerst unter „Arten und Eigenschaften" festlegen, was es gibt.' ?>
  </div>
<?php else: ?>
  <div class="card">
    <div class="tablewrap">
      <table class="data">
        <thead><tr><th>Bezeichnung</th><th>Eigenschaften</th><th class="num">Menge</th><th>Fachgruppe</th><th>Lagerort, Fahrzeug</th><?php if ($darf): ?><th></th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($material as $m):
            $artId = (int)($m['art_id'] ?? 0);
            $eigenschaften = material_eigenschaften($m, $felderJeArt[$artId] ?? []);
            if ($artId !== $letzteArt): $letzteArt = $artId; ?>
          <tr class="data__gruppe"><th colspan="<?= $darf ? 6 : 5 ?>" scope="colgroup"><?= e((string)($m['art_name'] ?? 'Ohne Art')) ?></th></tr>
        <?php endif; ?>
          <tr<?= (int)$m['is_active'] === 1 ? '' : ' class="is-muted"' ?>>
            <td>
              <strong><?= e((string)$m['bezeichnung']) ?></strong>
              <?php if ((int)$m['is_active'] !== 1): ?> <span class="badge badge--outline">ausgemustert</span><?php endif; ?>
              <?php if (!empty($m['katalog'])): ?> <span class="badge badge--outline">Ausstattungskatalog</span><?php endif; ?>
              <?php $zusatz = array_filter([(string)$m['hersteller'], (string)$m['modell'], (string)$m['kennung'] !== '' ? 'Nr. ' . (string)$m['kennung'] : '']); ?>
              <?php if ($zusatz): ?><div class="small muted"><?= e(implode(' · ', $zusatz)) ?></div><?php endif; ?>
              <?php if (trim((string)($m['stein_asset_id'] ?? '')) !== ''): ?>
                <div class="small muted">Stein.APP: <?= e(trim((string)$m['stein_name']) ?: (string)$m['stein_asset_id']) ?><?= trim((string)$m['stein_status']) !== '' ? ' – ' . e((string)$m['stein_status']) : '' ?></div>
              <?php endif; ?>
            </td>
            <td class="small">
              <?php foreach ($eigenschaften as [$label, $wert]): ?>
                <div><span class="muted"><?= e($label) ?>:</span> <?= nl2br(e($wert)) ?></div>
              <?php endforeach; ?>
              <?php if (trim((string)($m['notiz'] ?? '')) !== ''): ?><div class="muted"><?= nl2br(e((string)$m['notiz'])) ?></div><?php endif; ?>
            </td>
            <td class="num nowrap"><?= e(material_menge_text($m)) ?: '–' ?></td>
            <td><?= !empty($m['fachgruppe_label']) ? badge(['label' => $m['fachgruppe_label'], 'color' => $m['fachgruppe_color'] ?? '']) : '<span class="muted">–</span>' ?></td>
            <td class="small">
              <?= e((string)($m['standort_name'] ?? '')) ?: (empty($m['vehicle_id']) ? '<span class="muted">–</span>' : '') ?>
              <?php if (!empty($m['vehicle_id'])): ?>
                <div>auf <a href="<?= e(url('vehicle', ['id' => $m['vehicle_id']])) ?>"><?= e((string)($m['fahrzeug_name'] ?? '') ?: 'Fahrzeug Nr. ' . (int)$m['vehicle_id']) ?></a></div>
              <?php endif; ?>
            </td>
            <?php if ($darf): ?>
              <td class="nowrap"><a class="btn btn--sec btn--sm" href="<?= e(url('material_edit', ['id' => $m['id']])) ?>" aria-label="<?= e((string)$m['bezeichnung']) ?> bearbeiten">Bearbeiten</a></td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="small muted" style="margin-bottom:0"><?= count($material) === 1 ? '1 Eintrag' : count($material) . ' Einträge' ?>.</p>
  </div>
<?php endif; ?>
