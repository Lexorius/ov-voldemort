<?php /** @var array $zahlen @var array $zeit @var array $ablage @var ?array $speicher @var ?array $php */
$speicher ??= null; $php ??= null; ?>
<div class="pagehead">
  <div>
    <h1>Verwaltung</h1>
    <p>Hier werden Benutzer, Auswahllisten, Texte und die Divera-Anbindung gepflegt.</p>
  </div>
</div>

<div class="stats">
  <div class="stat"><div class="stat__label">Benutzer</div><div class="stat__value"><?= $zahlen['benutzer'] ?></div></div>
  <div class="stat"><div class="stat__label">Wünsche</div><div class="stat__value"><?= $zahlen['wuensche'] ?></div></div>
  <div class="stat"><div class="stat__label">Aufgaben</div><div class="stat__value"><?= $zahlen['aufgaben'] ?></div></div>
  <div class="stat"><div class="stat__label">Listeneinträge</div><div class="stat__value"><?= $zahlen['listen'] ?></div></div>
</div>

<?php if ($php): ?>
  <div class="alert <?= $php['verwundbar'] ? (!$php['php2shell'] || $php['geschuetzt'] ? 'alert--warn' : 'alert--error') : 'alert--info' ?>">
    <strong>PHP <?= e($php['version']) ?> (<?= e($php['sapi']) ?>):</strong>
    <?php if ($php['verwundbar']): ?>
      <?= e($php['grund']) ?>
      <?= !$php['php2shell'] ? '' : ($php['geschuetzt'] ? 'Die Schutzmaßnahmen aus dem PHP-Advisory sind aktiv (kein Sitzungs-Upload-Fortschritt, keine Backtraces, ein Worker je Anfrage, kleine Anfragen) – das mindert, ersetzt aber kein Update.' : '<strong>Schutzmaßnahmen fehlen</strong> – bitte das Add-on auf die aktuelle Fassung bringen.') ?>
      Das Add-on holt beim Bauen die gepatchte Fassung, sobald Alpine sie liefert: dann einfach die nächste Fassung einspielen und hier nachsehen.
    <?php else: ?>
      auf dem Stand der Sicherheitsfassungen vom 19.11.2026, PHP2Shell (CVE-2026-109618/-109619) eingeschlossen<?= $php['sicher_ab'] ? ' – mindestens ' . e($php['sicher_ab']) : '' ?>.
    <?php endif; ?>
    <span class="small muted">Verwaltung → Connectoren prüft die PHP-Fassung der Connectoren mit.</span>
  </div>
<?php endif; ?>

<?php if ($nginx ?? null): ?>
  <div class="alert <?= $nginx['verwundbar'] ? 'alert--warn' : 'alert--info' ?>">
    <strong>nginx <?= e($nginx['version']) ?>:</strong>
    <?php if ($nginx['verwundbar']): ?>
      <?= e($nginx['grund']) ?>
      Das Add-on nutzt die betroffenen Funktionen nicht (kein TLS, kein HTTP/2 oder HTTP/3, kein resolver) – ein Update ist trotzdem fällig:
      Das Add-on holt beim Bauen die aktuelle Fassung von Alpine, also die nächste Fassung einspielen oder das Add-on neu bauen und hier nachsehen.
    <?php else: ?>
      auf dem Stand der Sicherheitsfassungen vom 18. und 23.11.2026<?= $nginx['sicher_ab'] ? ' – mindestens ' . e($nginx['sicher_ab']) : '' ?>.
    <?php endif; ?>
    <span class="small muted">Gemeint ist der Webserver im Add-on. Der Webserver eines Connectors gehört zu dessen Webspace und wird hier nicht geprüft.</span>
  </div>
<?php endif; ?>

<?php if ($zeit['versatz'] > 120): ?>
  <div class="alert alert--warn">
    <strong>Anwendung und Datenbank zeigen unterschiedliche Zeiten.</strong>
    Anwendung: <?= e(de_datetime($zeit['app'])) ?> (<?= e($zeit['zone']) ?>),
    Datenbank: <?= e(de_datetime($zeit['db'])) ?>.
    Dadurch stehen in Protokollen Zeiten, die daneben liegen. Im Home-Assistant-Add-on
    lässt sich die Zeitzone in der Add-on-Konfiguration setzen (<span class="mono">zeitzone</span>),
    sonst über die Umgebungsvariable <span class="mono">TZ</span> des Containers.
  </div>
<?php endif; ?>

<div class="adminmenu">
  <a href="<?= e(url('admin_users')) ?>"><div class="card"><h3>Benutzer</h3>
    <p>Zugänge anlegen, Rollen, Fachgruppe und Funktionen zuordnen, Passwörter zurücksetzen.</p></div></a>
  <a href="<?= e(url('admin_lists')) ?>"><div class="card"><h3>Auswahllisten</h3>
    <p>Fachgruppen, Funktionen, Kategorien, Dringlichkeiten, Status und Einheiten – inklusive Farben und Reihenfolge.</p></div></a>
  <a href="<?= e(url('admin_settings')) ?>"><div class="card"><h3>Einstellungen</h3>
    <p>Bezeichnungen, Einleitungstexte, Pflichtfelder, Upload-Grenzen, Haushaltsjahr und Sicherheit.</p></div></a>
  <a href="<?= e(url('admin_order_rights')) ?>"><div class="card"><h3>Bestellberechtigungen</h3>
    <p>Wer Wünsche zur Bestellung freigeben darf – etwa Ortsbeauftragte:r, auch mit Betragsgrenze – und wer bestellt.</p></div></a>
  <div class="card">
    <h3>Dateiablage</h3>
    <p class="small">Bilder und Dokumente der Fahrzeuge liegen unter
      <span class="mono"><?= e($ablage['pfad']) ?></span>.</p>
    <p class="small">
      <?php if (!$ablage['vorhanden']): ?>
        <strong style="color:var(--bad)">Der Ordner fehlt.</strong>
      <?php elseif (!$ablage['beschreibbar']): ?>
        <strong style="color:var(--bad)">Nicht beschreibbar</strong> – der Webserver läuft als
        „<?= e($ablage['benutzer'] ?: 'unbekannt') ?>". Hochladen kann deshalb nicht klappen.
      <?php else: ?>
        <?= (int)$ablage['dateien'] ?> Datei(en) abgelegt, <?= (int)$ablage['eintraege'] ?> Einträge geprüft.
      <?php endif; ?>
    </p>
    <?php if ($ablage['fehlend']): ?>
      <p class="small" style="color:var(--warn)"><?= count($ablage['fehlend']) ?> Eintrag/Einträge ohne Datei
        auf der Platte, z. B.
        <?= e(implode(', ', array_map(static fn($f) => (string)($f['titel'] ?: $f['stored_name']),
            array_slice($ablage['fehlend'], 0, 3)))) ?>.
        Diese Dateien sind beim Hochladen nicht angekommen oder später verloren gegangen.</p>
    <?php endif; ?>
  </div>

  <?php if ($speicher): $db = $speicher['db']; $ab = $speicher['ablage']; $pl = $speicher['platte']; ?>
  <div class="card" id="speicher">
    <h3>Speicherplatz</h3>
    <div class="speicher">
      <div class="speicher__zeile"><span>Datenbank<?= $db['name'] !== '' ? ' <span class="mono muted small">' . e($db['name']) . '</span>' : '' ?></span>
        <strong><?= e(bytes_human((int)$db['gesamt'])) ?></strong></div>
      <div class="speicher__zeile"><span>Dateiablage <span class="muted small"><?= (int)$ab['dateien'] ?> Datei(en)</span></span>
        <strong><?= $ab['vorhanden'] ? e(bytes_human((int)$ab['bytes'])) : '–' ?></strong></div>
      <?php if ($pl): ?>
        <div class="speicher__zeile"><span>Festplatte darunter</span>
          <strong<?= $pl['knapp'] ? ' style="color:var(--bad)"' : '' ?>><?= e(bytes_human((int)$pl['frei'])) ?> frei</strong></div>
        <div class="speicher__balken<?= $pl['knapp'] ? ' speicher__balken--voll' : ($pl['prozent'] >= 80 ? ' speicher__balken--warn' : '') ?>" title="<?= (int)$pl['prozent'] ?> % belegt">
          <span style="width:<?= (int)$pl['prozent'] ?>%"></span></div>
        <p class="small muted" style="margin:.25rem 0 0"><?= e(bytes_human((int)$pl['belegt'])) ?> von <?= e(bytes_human((int)$pl['gesamt'])) ?> belegt (<?= (int)$pl['prozent'] ?> %)<?= $pl['knapp'] ? ' – <strong style="color:var(--bad)">wird knapp</strong>: alte Sicherungen löschen oder Platz schaffen' : '' ?>.</p>
      <?php else: ?>
        <p class="small muted" style="margin:.25rem 0 0">Die Platte unter der Ablage lässt sich nicht abfragen.</p>
      <?php endif; ?>
    </div>
    <details class="mt">
      <summary class="small">Einzelheiten</summary>
      <?php if ($ab['ordner']): ?>
        <p class="small" style="margin:.4rem 0 .2rem"><strong>Dateiablage</strong> <span class="mono muted"><?= e($ab['pfad']) ?></span></p>
        <table class="data"><tbody>
          <?php foreach ($ab['ordner'] as $o): ?>
            <tr><td class="small"><?= e($o['label']) ?></td><td class="num small"><?= $o['dateien'] > 0 ? (int)$o['dateien'] . ' Datei(en)' : '' ?></td><td class="num small"><?= e(bytes_human((int)$o['bytes'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody></table>
      <?php endif; ?>
      <?php if ($db['tabellen']): ?>
        <p class="small" style="margin:.6rem 0 .2rem"><strong>Datenbank</strong> <span class="muted"><?= (int)$db['anzahl'] ?> Tabellen, die größten:</span></p>
        <table class="data"><tbody>
          <?php foreach (array_slice($db['tabellen'], 0, 8) as $t): ?>
            <tr><td class="small mono"><?= e($t['name']) ?></td><td class="num small"><?= number_format($t['zeilen'], 0, ',', '.') ?> Zeilen</td><td class="num small"><?= e(bytes_human((int)$t['bytes'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody></table>
        <p class="small muted" style="margin:.3rem 0 0">Zeilenzahlen sind Schätzungen der Datenbank.</p>
      <?php endif; ?>
    </details>
  </div>
  <?php endif; ?>

  <a href="<?= e(url('admin_connectors')) ?>"><div class="card"><h3>Connectoren</h3>
    <p>Briefkästen auf öffentlichen Webservern: Standort per QR-Code und Einladungen zu
       Veranstaltungen. Koppeln, anmelden, abholen.</p></div></a>
  <a href="<?= e(url('admin_standorte')) ?>"><div class="card"><h3>Stell- und Lagerplätze</h3>
    <p class="small muted">Gebäude, Hallen, Höfe – mit Stockwerken, Räumen, Stellplätzen, Schränken und Regalen.</p></div></a>
  <a href="<?= e(url('admin_kalender')) ?>"><div class="card"><h3>Kalender</h3>
    <p class="small muted">Feiertage je Bundesland, Kalender aus Home Assistant einbinden.</p></div></a>
  <a href="<?= e(url('admin_ha')) ?>"><div class="card"><h3>Home Assistant</h3>
    <p>Kennzahlen und Fahrzeuge über MQTT an Home Assistant melden – mit Auto-Discovery.</p></div></a>
  <a href="<?= e(url('admin_stein')) ?>"><div class="card"><h3>Stein.APP</h3>
    <p>Fahrzeuge aus der Stein.APP abgleichen, zuordnen und das Protokoll der Abrufe ansehen.</p></div></a>
  <a href="<?= e(url('admin_divera_fahrzeuge')) ?>"><div class="card"><h3>Divera-Fahrzeuge</h3>
    <p>Funkstatus, Position und Besatzung aus Divera; Fahrzeuge zuordnen und Abrufe ansehen.</p></div></a>
  <a href="<?= e(url('admin_divera')) ?>"><div class="card"><h3>Divera 24/7</h3>
    <p>Zugang einrichten, Formulare abrufen, Felder zuordnen und Einträge als Wünsche übernehmen.</p></div></a>
  <a href="<?= e(url('budget')) ?>"><div class="card"><h3>Budget</h3>
    <p>Haushaltsjahre und Budgettöpfe pflegen.</p></div></a>
  <a href="<?= e(url('admin_nav')) ?>"><div class="card"><h3>Menü</h3>
    <p>Der Menübaum: Gruppen anlegen, Module umhängen und die Reihenfolge festlegen – für alle Benutzer.</p></div></a>
  <a href="<?= e(url('admin_geo')) ?>"><div class="card"><h3>Entfernungen <span class="badge badge--warn">!! TEST !!</span></h3>
    <p>Luftlinie und Fahrstrecke von der Unterkunft zu Terminen, Veranstaltungen und Dienststellen –
       über OpenStreetMap und den OSRM-Demoserver, eine Anfrage je Abruf.</p></div></a>
  <a href="<?= e(url('admin_mail')) ?>"><div class="card"><h3>E-Mail</h3>
    <p>Postausgang über einen SMTP-Server für die Berichte der Abstimmungen – mit Testnachricht.</p></div></a>
  <a href="<?= e(url('admin_ki')) ?>"><div class="card"><h3>KI-Auswertung</h3>
    <p>Ein Ollama im eigenen Netz fasst hochgeladene Dateien zusammen und vergibt Schlagwörter –
       abschaltbar, mit Dateisuche.</p></div></a>
  <a href="<?= e(url('admin_backup')) ?>"><div class="card"><h3>Sicherung</h3>
    <p>Datenbank und Dateiablage als ZIP sichern, herunterladen, hochladen und wiederherstellen –
       auf Wunsch automatisch.</p></div></a>
  <a href="<?= e(url('admin_log')) ?>"><div class="card"><h3>Protokoll</h3>
    <p>Wer hat wann was geändert – und was der letzte Divera-Abruf gemeldet hat.</p></div></a>
</div>
