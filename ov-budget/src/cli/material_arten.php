<?php
declare(strict_types=1);

/*
 * Arten von technischem Material, die mit ausgeliefert werden: Name => Eigenschaften.
 * Eine Zeile je Eigenschaft, schluessel|Beschriftung|typ – wie unter „Arten und Eigenschaften".
 * Die Wanderung 117 legt an, was es dem Namen nach noch nicht gibt; danach gehören die Arten
 * dem Ortsverband. Wer hier einen Schlüssel ändert, ändert nichts an bestehenden Installationen.
 */
return [
    'Stromerzeuger' => "leistung|Leistung (kVA)|number\nspannung|Spannung (V)|text\nsteckdosen|Steckdosen|text\nkraftstoff|Kraftstoff|text\ntank|Tankinhalt (l)|number\n"
        . "laufzeit|Laufzeit je Tankfüllung (h)|number\ngewicht|Gewicht (kg)|number\nfahrbar|fahrbar oder auf Anhänger|bool\ngeprueft|Elektrische Prüfung bis|date",
    'Anbaugerät' => "traeger|Trägergerät (Radlader, Bagger, Ladekran)|text\naufnahme|Aufnahme / Schnellwechsler|text\ntraglast|Traglast (kg)|number\ninhalt|Inhalt (l)|number\n"
        . "breite|Arbeitsbreite (mm)|number\ngewicht|Eigengewicht (kg)|number\nhydraulik|braucht Hydraulikanschluss|bool\ngeprueft|Geprüft bis|date",
    'Boot' => "bauart|Bauart (Stahl, Alu, Schlauch)|text\nlaenge|Länge (m)|number\nbreite|Breite (m)|number\ntragkraft|Tragfähigkeit (kg)|number\npersonen|Zugelassene Personen|number\n"
        . "motor|Motor (kW)|text\ntrailer|Trailer|text",
    'Arbeitskorb' => "traglast|Traglast (kg)|number\npersonen|Personen|number\ntraeger|Passend für|text\ngewicht|Eigengewicht (kg)|number\ngeprueft|Geprüft bis|date",
    'Hubwagen' => "traglast|Traglast (kg)|number\ngabellaenge|Gabellänge (mm)|number\nhubhoehe|Hubhöhe (mm)|number\nantrieb|Antrieb|text\ngeprueft|Geprüft bis|date",
    'Hochdruckreiniger' => "druck|Arbeitsdruck (bar)|number\nfoerdermenge|Fördermenge (l/h)|number\nheisswasser|Heißwasser|bool\nantrieb|Antrieb (230 V, 400 V, Benzin)|text\n"
        . "schlauch|Schlauchlänge (m)|number\ngeprueft|Elektrische Prüfung bis|date",
    'Schüttmulde' => "volumen|Volumen (m³)|number\ntraglast|Traglast (kg)|number\naufnahme|Aufnahme (Gabeltaschen, Kranösen)|text\nkippbar|selbstkippend|bool\ngewicht|Eigengewicht (kg)|number",
    'Betonbearbeitung' => "antrieb|Antrieb (elektrisch, hydraulisch, Benzin)|text\nleistung|Leistung (kW)|number\ntiefe|Schnitt- oder Bohrtiefe (mm)|number\ndurchmesser|Bohrdurchmesser bis (mm)|number\n"
        . "wasser|braucht Wasseranschluss|bool\ngeprueft|Geprüft bis|date",
    'Motorkettensäge' => "antrieb|Antrieb (Benzin, Akku, elektrisch)|text\nschwert|Schwertlänge (cm)|number\nleistung|Leistung (kW)|number\nkette|Kette (Teilung, Sonderkette)|text\ngeprueft|Geprüft bis|date",
    'Wassersauger' => "behaelter|Behälter (l)|number\nleistung|Leistung (W)|number\npumpe|mit Entleerungspumpe|bool\nfoerderleistung|Förderleistung der Pumpe (l/min)|number\ngeprueft|Elektrische Prüfung bis|date",
    'Zelt' => "typ|Typ (z. B. SG 20, SG 30)|text\nflaeche|Grundfläche (m²)|number\nmasse|Maße L × B × H (m)|text\nplaetze|Plätze|number\nboden|mit Zeltboden|bool\nheizung|mit Zeltheizung|bool\n"
        . "beleuchtung|mit Beleuchtung|bool\naufbau|Aufbau (Helfer, Minuten)|text",
    'Feldbett' => "liegeflaeche|Liegefläche (cm)|text\nbelastbar|Belastbar bis (kg)|number\npackmass|Packmaß (cm)|text\nauflage|mit Auflage oder Decke|bool",
    'Rasentraktor' => "leistung|Leistung (kW)|number\nschnittbreite|Schnittbreite (cm)|number\nkraftstoff|Kraftstoff|text\nkupplung|mit Anhängekupplung|bool",
];
