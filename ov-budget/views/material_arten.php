<?php
/** @var array $arten @var array $errors @var ?int $fehlerBei @var ?array $eingabe */
// Ein Formular je Art; nach einem Fehler stehen die Eingaben wieder in dem, aus dem sie kamen
$formular = static function (?array $a) use ($fehlerBei, $eingabe): string {
    $id = (int)($a['id'] ?? 0);
    $w = $fehlerBei === $id && $eingabe !== null ? $eingabe + ($a ?? []) : ($a ?? ['name' => '', 'felder' => '', 'sort_order' => 0]);
    $html = '<form method="post" class="form" action="' . e(url('material_arten')) . '">' . csrf_field()
        . '<input type="hidden" name="id" value="' . ($id ?: '') . '">'
        . '<div class="grid2">'
        . '<div class="field"><label for="name' . $id . '">Name der Art *</label>'
        . '<input type="text" id="name' . $id . '" name="name" required maxlength="100" value="' . e((string)$w['name']) . '" placeholder="z. B. Pumpe"></div>'
        . '<div class="field"><label for="sort' . $id . '">Reihenfolge</label>'
        . '<input type="number" id="sort' . $id . '" name="sort_order" value="' . (int)$w['sort_order'] . '" step="10"></div>'
        . '</div>'
        . '<div class="field"><label for="felder' . $id . '">Eigenschaften – eine je Zeile</label>'
        . '<textarea id="felder' . $id . '" name="felder" rows="' . max(3, substr_count((string)$w['felder'], "\n") + 2) . '" class="mono" spellcheck="false" '
        . 'placeholder="foerderleistung|Förderleistung (l/min)|number">' . e((string)$w['felder']) . '</textarea></div>'
        . '<div class="btnrow"><button class="btn" type="submit">' . ($id ? 'Speichern' : 'Art anlegen') . '</button>';
    if ($id) {
        $anzahl = (int)($a['anzahl'] ?? 0);
        $html .= '<button class="btn btn--danger" type="submit" name="action" value="loeschen" formnovalidate data-confirm="Art „' . e((string)$a['name']) . '“ löschen?'
            . ($anzahl > 0 ? ' ' . ($anzahl === 1 ? 'Ihr einer Eintrag bleibt' : 'Ihre ' . $anzahl . ' Einträge bleiben') . ' und stehen danach ohne Art da.' : '') . '">Löschen</button>'
            . '<span class="small muted">' . ($anzahl === 1 ? '1 Eintrag' : $anzahl . ' Einträge') . ' dieser Art</span>';
    }
    return $html . '</div></form>';
};
?>
<div class="pagehead">
  <div>
    <h1>Arten und Eigenschaften</h1>
    <p>Jede Art von technischem Material hat ihre eigenen Eigenschaften: eine Pumpe eine Förderleistung, ein Sandsack eine Füllung.</p>
  </div>
  <div class="btnrow"><a class="btn btn--sec" href="<?= e(url('material')) ?>">Zurück zur Liste</a></div>
</div>

<?php foreach ($errors as $f): ?>
  <div class="alert alert--error"><?= e($f) ?></div>
<?php endforeach; ?>

<section class="card">
  <h2>So werden Eigenschaften geschrieben</h2>
  <p class="small">Eine Zeile je Eigenschaft: <code>schluessel|Beschriftung|typ</code>. Der Schlüssel ist ein kurzes Wort ohne Leerzeichen, unter dem der Wert gespeichert wird –
    wer ihn später ändert, verliert die schon eingetragenen Werte dieser Eigenschaft. Die Beschriftung lässt sich jederzeit ändern.</p>
  <p class="small" style="margin-bottom:0">Typen: <code>text</code> (eine Zeile), <code>textarea</code> (mehrere Zeilen), <code>number</code> (Zahl), <code>bool</code> (Haken), <code>date</code> (Datum).
    Fehlt der Typ, ist es Text. Zeilen mit <code>#</code> am Anfang sind Anmerkungen.</p>
</section>

<?php foreach ($arten as $a): ?>
  <section class="card" id="art<?= (int)$a['id'] ?>">
    <h2><?= e((string)$a['name']) ?></h2>
    <?= $formular($a) ?>
  </section>
<?php endforeach; ?>

<section class="card" id="neu">
  <h2>Neue Art</h2>
  <?= $formular(null) ?>
</section>
