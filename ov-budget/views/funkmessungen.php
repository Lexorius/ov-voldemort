<?php
/** @var bool $darf @var ?array $connector @var string $qrAdresse @var array $filter @var array $zellen @var int $gesamt @var array $blatt @var array $rows @var array $karte */
// Das Layout lädt die Skripte für QR-Code und Karte nur auf Wunsch
$GLOBALS['ovb_qr_js'] = $qrAdresse !== '';
$GLOBALS['ovb_funkkarte_js'] = $karte['punkte'] !== [];
// Was vom Filter in der Adresse steht – für Sortierlinks, Blätterer, CSV und die Formulare der Tabelle
$hier = array_filter(['von' => $filter['von'], 'bis' => $filter['bis'], 'geraet' => $filter['geraet'], 'zelle' => $filter['zelle'],
    'genau' => $filter['genau'] ?: '', 'reichweite' => $filter['reichweite'] === 300 ? '' : $filter['reichweite']], static fn($v): bool => (string)$v !== '');
$sortiert = $hier + ['sort' => $filter['sort'], 'richtung' => $filter['ab'] ? 'ab' : 'auf'];
$kopf = static function (string $feld, string $text) use ($filter, $hier): string {
    $aktiv = $filter['sort'] === $feld;
    // Ein Klick auf die sortierte Spalte dreht die Richtung; eine andere beginnt absteigend (Neuestes, Stärkstes zuerst)
    $ab = $aktiv ? !$filter['ab'] : true;
    return '<th' . ($aktiv ? ' aria-sort="' . ($filter['ab'] ? 'descending' : 'ascending') . '"' : '') . '><a href="'
        . e(url('funkmessungen', $hier + ['sort' => $feld, 'richtung' => $ab ? 'ab' : 'auf']) . '#rohdaten') . '">' . e($text)
        . ($aktiv ? ' <span aria-hidden="true">' . ($filter['ab'] ? '▼' : '▲') . '</span>' : '') . '</a></th>';
};
$stufen = FUNK_STUFEN;
?>
<div class="pagehead">
  <div>
    <h1>Funkmessung</h1>
    <p>Feldstärke und Funkzelle des Digitalfunks, unterwegs gemessen: am Funkgerät abgelesen, am Handy eingetragen – Standort und Uhrzeit legt das Handy dazu.</p>
  </div>
  <div class="btnrow"><a class="btn btn--sec" href="<?= e(url('radios')) ?>">Zu den Funkgeräten</a></div>
</div>

<?php if ($darf): ?>
<section class="card" id="qr">
  <details<?= $gesamt === 0 && $hier === [] ? ' open' : '' ?>>
    <summary>QR-Code zum Messen</summary>
    <?php if (!$connector): ?>
      <p class="small">Zum Messen braucht es einen <strong>Connector</strong> mit der Verwendung „Funk: Feldstärke und Funkzelle messen per QR-Code" –
        einzurichten in der <a href="<?= e(url('admin_connectors')) ?>">Verwaltung</a>.</p>
    <?php else: ?>
      <div class="qr-block" data-qr="<?= e($qrAdresse) ?>" data-qr-titel="Funkmessung" data-qr-untertitel="Feldstärke und Funkzelle melden"
           data-qr-hinweis="Am Funkgerät ablesen, hier eintragen, senden – Standort und Uhrzeit kommen vom Handy.">
        <div class="qr-bild" id="qr-bild"></div>
        <div>
          <p class="small">Wer misst, scannt den Code, wählt Hand- oder Fahrzeugfunkgerät und trägt Funkzelle und Feldstärke ein – ohne Anmeldung.
            Funkzelle, Geräteart und Name bleiben auf dem Handy stehen; für die nächste Messung reicht die neue Zahl.</p>
          <p class="small muted">Die Messung wird im Browser für OV-Multitool verschlüsselt: Der Connector sieht nur, dass ein Paket ankam. Ohne Netz merkt sich das Handy
            die Messung verschlüsselt und schickt sie später. Wer den Code hat, kann Messungen melden – lesen kann er keine. Läuft über <strong><?= e((string)$connector['name']) ?></strong>.</p>
          <div class="btnrow">
            <button class="btn btn--sec btn--sm" type="button" id="qr-drucken">Drucken</button>
            <button class="btn btn--sec btn--sm" type="button" id="qr-laden">QR als Bild</button>
            <form method="post" action="<?= e(url('funkmessungen')) ?>" class="inline-form"><?= csrf_field() ?>
              <input type="hidden" name="action" value="abholen">
              <button class="btn btn--sec btn--sm" type="submit" title="Sonst holt der Zeitplan alle <?= FUNKMESSUNG_INTERVALL_MINUTEN ?> Minuten ab.">Jetzt abholen</button></form>
            <form method="post" action="<?= e(url('funkmessungen')) ?>" class="inline-form"><?= csrf_field() ?>
              <input type="hidden" name="action" value="code_neu">
              <button class="btn btn--sec btn--sm" type="submit" data-confirm="Neuen QR-Code erzeugen? Der bisherige gilt dann nicht mehr; Messungen, die noch auf einem Handy warten, gehen verloren.">Neu erzeugen</button></form>
          </div>
        </div>
      </div>
    <?php endif; ?>
  </details>
</section>
<?php endif; ?>

<form class="card card--tight" method="get" action="<?= e(url('funkmessungen')) ?>">
  <input type="hidden" name="p" value="funkmessungen">
  <div class="filters funk-filter">
    <div class="field">
      <label for="von">Von</label>
      <input type="date" id="von" name="von" value="<?= e($filter['von']) ?>">
    </div>
    <div class="field">
      <label for="bis">Bis</label>
      <input type="date" id="bis" name="bis" value="<?= e($filter['bis']) ?>">
    </div>
    <div class="field">
      <label for="geraet">Gemessen mit</label>
      <select id="geraet" name="geraet">
        <option value="">beidem</option>
        <?php foreach (FUNK_GERAETE as $key => $label): ?>
          <option value="<?= e($key) ?>" <?= $key === $filter['geraet'] ? 'selected' : '' ?>><?= e($label) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="zelle">Funkzelle</label>
      <select id="zelle" name="zelle">
        <option value="">alle</option>
        <?php foreach ($zellen as $name => $n): ?>
          <option value="<?= e((string)$name) ?>" <?= (string)$name === $filter['zelle'] ? 'selected' : '' ?>><?= e((string)$name) ?> (<?= (int)$n ?>)</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="genau">Standort genauer als</label>
      <select id="genau" name="genau">
        <option value="">egal</option>
        <?php foreach ([10, 25, 50, 100] as $m): ?>
          <option value="<?= $m ?>" <?= $m === $filter['genau'] ? 'selected' : '' ?>><?= $m ?> m</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field">
      <label for="reichweite">Reichweite der Karte</label>
      <select id="reichweite" name="reichweite">
        <?php foreach (FUNK_REICHWEITEN as $m): ?>
          <option value="<?= $m ?>" <?= $m === $filter['reichweite'] ? 'selected' : '' ?>><?= $m ?> m</option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="btnrow">
      <button class="btn" type="submit">Anzeigen</button>
      <?php if ($hier !== []): ?><a class="btn btn--sec" href="<?= e(url('funkmessungen')) ?>">Alle</a><?php endif; ?>
    </div>
  </div>
</form>

<section class="card" id="karte">
  <div class="card__head"><h2>Karte</h2><span class="muted small"><?= count($karte['punkte']) ?> Messung<?= count($karte['punkte']) === 1 ? '' : 'en' ?></span></div>
  <?php if ($karte['punkte'] === []): ?>
    <div class="empty"><?= $hier === [] ? 'Noch keine Messungen.' : 'Zu diesem Filter gibt es keine Messungen.' ?></div>
  <?php else: ?>
    <ul class="funk-legende" aria-label="Farben der Karte">
      <?php foreach ($stufen as $i => $s): ?>
        <li><span class="funk-legende__farbe" style="background:<?= e($s['farbe']) ?>" aria-hidden="true"></span>
          <?= e($s['name']) ?> <span class="muted">(<?= $s['ab'] === null ? 'unter −' . abs((int)$stufen[$i - 1]['ab']) : 'ab −' . abs((int)$s['ab']) ?> dBm)</span></li>
      <?php endforeach; ?>
    </ul>
    <div class="lagekarte__flaeche funkkarte" data-funkkarte="<?= e((string)json_encode($karte, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?>"
         tabindex="0" role="application" aria-label="Karte der Feldstärke. Pfeiltasten verschieben, Plus und Minus zoomen; die Werte stehen auch in der Tabelle darunter." aria-describedby="funk-wert"></div>
    <p class="small" id="funk-wert" data-funkkarte-wert role="status">Zeiger auf ein Feld oder antippen: Feldstärke an dieser Stelle.</p>
    <p class="small muted" style="margin-bottom:0">Jedes Feld ist <?= (int)$karte['feld'] ?> m breit und zeigt den Mittelwert der Messungen im Umkreis von <?= (int)$karte['reichweite'] ?> m – nahe zählen mehr.
      Wo niemand gemessen hat, bleibt die Karte leer. „Kein Empfang" geht mit −<?= abs(FUNK_OHNE_NETZ_DBM) ?> dBm ein. Ab Zoomstufe 15 erscheinen die einzelnen Messpunkte.
      <?php if (count($karte['punkte']) >= FUNK_KARTE_MAX): ?><strong>Gerechnet sind nur die neuesten <?= FUNK_KARTE_MAX ?> Messungen – bitte den Zeitraum eingrenzen.</strong><?php endif; ?>
      <?php if ($filter['geraet'] === ''): ?>Hand- und Fahrzeugfunkgeräte sind hier gemischt; ein Fahrzeugfunkgerät empfängt am selben Ort besser – der Filter trennt sie.<?php endif; ?></p>
  <?php endif; ?>
</section>

<section class="card" id="rohdaten">
  <div class="card__head"><h2>Rohdaten</h2><span class="muted small"><?= $gesamt ?><?= $blatt['seiten'] > 1 ? ' · ' . $blatt['von'] . '–' . $blatt['bis'] : '' ?></span>
    <?php if ($gesamt > 0): ?><a class="btn btn--sec btn--sm" href="<?= e(url('funkmessungen', $sortiert + ['format' => 'csv'])) ?>">Als CSV laden</a><?php endif; ?></div>
  <?php if (!$rows): ?>
    <div class="empty"><?= $hier === [] ? 'Noch keine Messungen.' : 'Zu diesem Filter gibt es keine Messungen.' ?></div>
  <?php else: ?>
    <div class="tablewrap">
      <table class="data">
        <thead><tr><?= $kopf('zeit', 'Gemessen am') ?><?= $kopf('dbm', 'Feldstärke') ?><?= $kopf('zelle', 'Funkzelle') ?><?= $kopf('geraet', 'Gemessen mit') ?>
          <th>Standort</th><?= $kopf('genau', 'Genauigkeit') ?><?= $kopf('melder', 'Gemeldet von') ?><?php if ($darf): ?><th aria-label="Aktionen"></th><?php endif; ?></tr></thead>
        <tbody>
        <?php foreach ($rows as $m): ?>
          <?php $s = $stufen[funk_stufe($m['dbm'] === null ? FUNK_OHNE_NETZ_DBM : (float)$m['dbm'])]; ?>
          <tr>
            <td class="nowrap"><?= e(de_datetime((string)$m['gemessen_am'])) ?></td>
            <td class="nowrap"><span class="funk-legende__farbe" style="background:<?= e($s['farbe']) ?>" aria-hidden="true"></span>
              <strong><?= e(funk_dbm_text($m['dbm'])) ?></strong> <span class="muted small"><?= e($s['name']) ?></span></td>
            <td><?= e((string)$m['zelle']) ?></td>
            <td><?= e(FUNK_GERAETE[(string)$m['geraet']] ?? '') ?></td>
            <td class="nowrap mono small"><a href="https://www.openstreetmap.org/?mlat=<?= e((string)$m['lat']) ?>&amp;mlon=<?= e((string)$m['lng']) ?>#map=17/<?= e((string)$m['lat']) ?>/<?= e((string)$m['lng']) ?>"
                target="_blank" rel="noopener noreferrer"><?= e((string)$m['lat']) ?>, <?= e((string)$m['lng']) ?></a></td>
            <td class="nowrap"><?= $m['genauigkeit'] === null ? '<span class="muted">–</span>' : (int)$m['genauigkeit'] . ' m' ?></td>
            <td><?= e((string)$m['melder']) ?></td>
            <?php if ($darf): ?>
              <td class="nowrap">
                <form method="post" action="<?= e(url('funkmessungen', $sortiert + ['seite' => $blatt['seite']]) . '#rohdaten') ?>" class="inline-form"><?= csrf_field() ?>
                  <input type="hidden" name="action" value="loeschen"><input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                  <button class="btn btn--sec btn--sm" type="submit" data-confirm="Messung vom <?= e(de_datetime((string)$m['gemessen_am'])) ?> (<?= e(funk_dbm_text($m['dbm'])) ?>) löschen?">Löschen</button></form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?= render_partial('partials/seiten', ['blatt' => $blatt, 'route' => 'funkmessungen', 'params' => $sortiert, 'anker' => 'rohdaten', 'zurueck' => '‹ Zurück', 'weiter' => 'Weiter ›']) ?>
  <?php endif; ?>
</section>
