# Änderungsverlauf

## 2.1.106.0

Der Connector wird 1.12.0: bitte die neue Fassung hochladen, sonst gibt es
die Seite zum Messen nicht.

- **Neu: Funkmessung.** Unter *Funkgeräte → Funkmessung* gibt es einen
  QR-Code zum Messen. Wer misst, liest am Funkgerät **Feldstärke und
  Funkzelle** ab und tippt sie am Handy ein; das Handy legt **Standort mit
  Genauigkeit und Uhrzeit** dazu. Funkzelle, Geräteart (Hand- oder
  Fahrzeugfunkgerät) und Name bleiben stehen – für die nächste Messung
  reicht die neue Zahl. *Kein Empfang* lässt sich ebenfalls melden.
- **Alles verschlüsselt.** Die Messung wird im Browser für OV-Multitool
  verschlüsselt; der Connector sieht nur, dass ein Paket ankam.
- **Im Funkloch geht nichts verloren.** Ohne Handynetz merkt sich das Handy
  die Messung (verschlüsselt) und schickt sie, sobald die Seite wieder Netz
  hat.
- **Rohdaten** als Liste: nach Tagen von–bis, Geräteart, Funkzelle und
  Genauigkeit des Standorts filtern, nach jeder Spalte sortieren, als CSV
  laden. Die Leitung kann einzelne Messungen löschen.
- **Karte** über OpenStreetMap: ein Raster zeigt die Feldstärke in fünf
  Stufen, gerechnet aus den Messungen im wählbaren Umkreis (100 m bis 1 km).
  Wo niemand gemessen hat, bleibt die Karte leer. Der Wert unter dem Zeiger
  steht darunter; weit hineingezoomt erscheinen die einzelnen Messpunkte.
- Einzurichten unter *Verwaltung → Connectoren*: beim Connector **Funk:
  Feldstärke und Funkzelle messen per QR-Code** anhaken.

## 2.1.105.1

- **PHP 8.5.14: Sicherheitsfassung vom 17.12.2026.** Das Add-on baut sie beim
  Update aus Alpine edge ein; die Verwaltung zeigt die laufende Fassung und
  meldet sich, wenn sie älter ist. Die kritischen Lücken treffen das Add-on
  nicht, behoben sind unter anderem liegen gebliebene temporäre Dateien
  (CVE-2024-8928) und Abstürze durch OPcache (CVE-2026-150690).
- **Connector: Der Alarm gilt jetzt ab PHP 8.4.29 / 8.5.14** (bzw. 8.3.38,
  8.2.37). Er kann nach dem Update also neu anschlagen, obwohl sich am
  Connector nichts geändert hat: Beim Hoster die neuere PHP-Fassung wählen.
  Wichtig ist das vor allem, wo PHP als Apache-Modul läuft
  (CVE-2026-151113, CVE-2026-150630).

## 2.1.105.0

- **Strichliste: Der Knopf *E-Mail* steht jetzt bei jeder Person.** Geht
  gerade keine Nachricht, ist er gesperrt und der Grund steht daneben – etwa
  eine ungültige IBAN, kein eingerichteter E-Mail-Versand oder keine Adresse.
- **Behoben: kopierte IBAN wurde abgelehnt**, wenn sie geschützte Leerzeichen,
  unsichtbare Zeichen, Bindestriche oder ein „IBAN:" davor enthielt.

## 2.1.104.0

Der Connector bleibt bei 1.11.0, hochzuladen ist nichts.

- **Strichliste: Namen mit Benutzern und Kontakten verknüpfen.** Ein neuer
  Name lässt sich gleich einem Benutzer oder Kontakt zuordnen; der
  gleichnamige ist vorgewählt. Wer schon auf der Liste steht, wird unter
  *Abrechnung* verknüpft. Von dort kommt die E-Mail-Adresse.
- **Abrechnung als PDF**: je Person mit Getränken, Preisen, Summe und
  GiroCode, dazu eine Gesamtliste aller offenen Beträge – zum Ansehen oder
  per Knopf an die Kasse.
- **Bitte um Überweisung per E-Mail**, einzeln oder an alle mit offenem
  Betrag. Im Anhang liegen die Abrechnung und der **GiroCode** (der QR-Code
  für Banking-Apps; giropay selbst gibt es seit Ende 2024 nicht mehr). Wer um
  genau diesen Stand schon gebeten wurde, bekommt bei „an alle" keine zweite
  Nachricht.
- **Kassieren nach der E-Mail**: Kamen inzwischen Striche dazu, erledigt *Nur
  … bezahlt* genau den angefragten Betrag, der Rest bleibt offen.
- Neue Einstellungen unter *Getränke*: Kontoinhaber, IBAN und E-Mail der
  Kasse. Ohne Kontoinhaber und gültige IBAN geht keine Zahlungsbitte hinaus.

## 2.1.103.0

Mit dieser Fassung gehört **Connector 1.11.0** – bitte die Dateien des
Connectors hochladen (neu: `src/seite_strich.php`, `public/assets/strich.js`;
geändert: `src/connector.php`, `public/index.php`, `manifest.json`). Ohne sie
antworten die NFC-Tags nicht.

- **Getränke: Strichliste.** Unter *Getränke → Strichliste* steht, wer wie
  viele Flaschen offen hat – je Person und Getränk, mit Betrag. *Bezahlt*
  erledigt genau die Striche, die auf dem Schirm standen; was inzwischen
  dazukam, bleibt offen. Striche lassen sich auch von Hand eintragen (etwa
  vom Papierzettel) und einzeln entfernen. Führen darf die Liste, wer
  Getränke verwaltet.
- **Preis je Flasche** steht als neues Feld am Getränk. Jeder Strich merkt
  sich den Preis, der beim Abholen galt; eine spätere Änderung gilt nur für
  neue Striche.
- **Striche per NFC.** Ein Tag je Getränk am Kühlschrank: Handy dranhalten,
  und der Strich ist gemacht. Beim ersten Mal fragt die Seite den Namen und
  merkt ihn sich auf dem Handy. Ein Tipp nimmt den Strich zurück. Derselbe
  Tag zweimal kurz nacheinander fragt nach, Neuladen der Seite macht keinen
  weiteren Strich. Ohne NFC geht es über einen QR-Code mit Auswahl.
- **NFC-Tags beschreiben** geht direkt auf der Seite des Connectors, mit
  Chrome auf einem Android-Handy. Für andere Programme stehen die Adressen
  unter *Getränke → Strichliste*.
- **Neue Namen** vom Handy zählen gleich mit und warten auf die Leitung: als
  neue Person übernehmen oder einer vorhandenen zuordnen. Die Zuordnung
  bleibt gemerkt und lässt sich wieder trennen.
- Der Name liegt auf dem Handy in einem Cookie, verschlüsselt. Der Schlüssel
  steht im Tag hinter dem `#`; der Connector erfährt weder Namen noch
  Getränk.
- Der Zugang ist derselbe wie beim QR-Code „ist leer" des Lagerplatzes: Wird
  der neu erzeugt, müssen auch die Tags dieses Platzes neu beschrieben
  werden. Der Lagerbestand bleibt von der Strichliste unberührt.
- Connector: je Lagerplatz jetzt bis zu 300 Meldungen in der Stunde
  (bisher 60), weil die Striche mitzählen.

## 2.1.102.0

- **Fahrzeuge: mehrere auf einmal bearbeiten.** Über der Fahrzeugliste steht
  der Abschnitt *Mehrere Fahrzeuge auf einmal bearbeiten* – zugeklappt, bis
  man ihn braucht. Aufgeklappt bekommt jedes Fahrzeug der Liste ein
  Kästchen, dazu *Alle … der Liste markieren*. Für die markierten Fahrzeuge
  gibt es vier Aktionen:
  - in den **Ausstattungskatalog** für die Fachberater aufnehmen oder
    herausnehmen,
  - **Benötigt Einweisung** setzen oder entfernen,
  - für eine kommende **Veranstaltung** einplanen,
  - für einen **Termin** der nächsten zwölf Monate einplanen.
- Beim Einplanen bleibt, was schon eingeplant ist. Ein Anhänger oder
  Trägerfahrzeug kommt von selbst mit; bei einer Doppelbuchung gibt es einen
  Hinweis, eingeplant wird trotzdem – genau wie im Formular des Termins.
  Merkmale stehen je Fahrzeug im Journal, geschrieben wird nur, wo sich
  etwas ändert.
- Zur Wahl stehen nur Veranstaltungen und Termine, die man bearbeiten darf.
  Nach einer Aktion bleiben Filter und Abschnitt, wie sie waren. Für die
  Listenansicht; in der Kachelansicht gibt es den Abschnitt nicht.

## 2.1.101.3

- **README nachgezogen:** Die drei README-Dateien beschreiben jetzt auch
  die Einweisung per QR-Code mit Vordruck und Druck, das Markieren und die
  Sammelbuchungen der Belegliste, das Merkmal Ausstattungskatalog und die
  Prüfung von PHP und nginx. Im README des Add-ons stand die Einweisung
  versehentlich unter „Abstimmungen"; die Dateiliste im README des
  Connectors nennt wieder alle Seiten und Skripte. An der Anwendung und am
  Connector ändert sich nichts.

## 2.1.101.2

- **Beschreibung nachgezogen:** Die Kurzbeschreibung des Add-ons und die
  Einleitung der Dokumentation nennen wieder alle Module – neu dabei
  Kalender, THW-Kontakte, technisches Material, STAN, Unterkunft mit
  Standorten und Zählern, Dateiablage, die Belegliste im Budget und die
  Einweisung per QR-Code. „Verbrauch" stand doppelt. An der Anwendung und am
  Connector ändert sich nichts.

## 2.1.101.1

Mit dieser Fassung gehört **Connector 1.10.1** – bitte die Dateien des
Connectors neu hochladen (`public/assets/einweisung.js`,
`src/seite_einweisung.php`, `src/connector.php`, `manifest.json`).

- **Einweisung – Formular neu starten:** Nach dem Melden steht unter der
  Bestätigung *Weitere Einweisung melden*: Das Formular ist wieder da, für
  die Nächste oder den Nächsten am selben Gerät. Im Formular selbst leert
  *Neu beginnen* Namen und Fahrzeuge.
- **Einweisung – Ausbilder wird gemerkt:** Der Name unter *Eingewiesen
  durch* bleibt beim Neustart stehen und wird im Browser gemerkt – beim
  nächsten Scannen auf demselben Gerät steht er schon da. Gemerkt wird nur
  auf dem Gerät; der Connector erfährt davon nichts.

## 2.1.101.0

- **Einweisungen: Vordruck von selbst drucken.** Unter *Fahrzeuge →
  Einweisungen → Drucker* lässt sich ein Drucker im eigenen Netz eintragen
  (IPP – etwa eine CUPS-Warteschlange wie
  `http://192.168.1.5:631/printers/Buero`). Mit dem Haken *Neue Meldungen
  von selbst drucken* kommt der Vordruck aus dem Drucker, sobald die Meldung
  abgeholt ist. *Drucker prüfen* sagt, ob er antwortet und PDF kann,
  *Testseite drucken* gibt eine Seite aus.
- **Von Hand drucken:** Mit eingetragenem Drucker hat jede Meldung den Knopf
  *Drucken*. Die Liste zeigt, wann gedruckt wurde – oder warum nicht.
- **Obergrenze:** Von selbst gedruckt werden höchstens 30 Vordrucke in einer
  Stunde. Das Formular ist ohne Anmeldung erreichbar; darüber soll niemand
  einen Stapel Papier auslösen. Was darüber liegt, bleibt in der Liste und
  lässt sich von Hand drucken. Eine doppelt getippte Meldung wird nicht
  zweimal gedruckt.
- **Liste neu senden:** Der Knopf neben dem QR-Code schickt die
  Fahrzeugliste noch einmal an den Connector – etwa, wenn sie dort verloren
  ging. Zugang und Schlüssel bleiben; der QR-Code muss nicht getauscht
  werden.
- Gedruckt wird nur im eigenen Netz, ohne Weiterleitungen; der Drucker
  bekommt das PDF, wie es ist. Am Connector ändert sich nichts.
- Wanderung 120: `gedruckt_am` und `druck_fehler` an `einweisungen`.

## 2.1.100.2

- **Fehler behoben – Einweisungen: Vordruck ließ sich nicht öffnen.** Ein
  Klick auf *Vordruck (PDF)* endete mit „unerwarteter Fehler": Die Seite
  bildete den Dateinamen mit `iconv`, und diese PHP-Erweiterung gibt es im
  Add-on nicht. Der Dateiname entsteht jetzt ohne sie
  (`Einweisung-Joerg-Mueller-2026-12-13.pdf`). Ein Test führt die Seite aus
  und prüft, dass nirgends `iconv` ohne Rückfrage aufgerufen wird; geprüft
  auch im Abbild des Add-ons. Am Connector ändert sich nichts.

## 2.1.100.1

- **Fehler behoben – Einweisungen: QR-Code fehlte.** Unter *Fahrzeuge →
  Einweisungen* blieb das Feld für den QR-Code leer: Die Seite hat die
  Skripte nicht angefordert, die ihn zeichnen. Jetzt erscheint der Code,
  und *Drucken* und *QR als Bild* funktionieren. Am Connector ändert sich
  nichts.

## 2.1.100.0

Mit dieser Fassung gehört **Connector 1.10.0** – bitte die Dateien des
Connectors neu hochladen (neu: `public/assets/einweisung.js`,
`src/seite_einweisung.php`; geändert: `public/index.php`,
`src/connector.php`, `manifest.json`).

- **Neu: Einweisung in Fahrzeuge per QR-Code.** Fahrzeuge haben das Merkmal
  *Benötigt Einweisung* (im Formular unter „Sonstiges"). Unter *Fahrzeuge →
  Einweisungen* steht ein QR-Code für die Fahrzeughalle: Wer eingewiesen
  wurde, scannt ihn, trägt seinen Namen und den des Einweisenden ein und hakt
  die Fahrzeuge an – ohne Anmeldung.
- **Vordruck für die Helferakte:** Aus jeder Meldung entsteht ein Vordruck
  als PDF – Helfer, Einweisender, Fahrzeuge mit Hersteller und Typ, Felder
  für Ort, Datum und beide Unterschriften. Er öffnet sich aus der Liste der
  gemeldeten Einweisungen zum Drucken.
- **Verschlüsselt in beide Richtungen:** Die Fahrzeugliste (Bezeichnung,
  Hersteller, Typ) liegt beim Connector nur als Geheimtext. Der Schlüssel
  steht im QR-Code hinter dem `#` und erreicht den Server nie – erst der
  Browser entschlüsselt. Die Meldung kommt wie alle Meldungen verschlüsselt
  zurück. Der Connector kennt weder die Fahrzeuge noch die Namen.
- **Neuer Zweck am Connector:** *Fahrzeuge: Einweisung melden per QR-Code* –
  in der Verwaltung am Connector anhaken. Meldungen werden alle fünf Minuten
  abgeholt, auf der Seite auch sofort. *Neu erzeugen* zieht den QR-Code
  zurück; Meldungen über den alten Code zählen dann nicht mehr.
- **Noch nicht dabei:** der Druck direkt auf einen IPP-Drucker. Der Vordruck
  wird vorerst aus dem Browser gedruckt.
- Wanderung 119: `vehicles.einweisung`, `connectors.fuer_einweisung`,
  Tabelle `einweisungen`.

## 2.1.99.3

Mit dieser Fassung gehört **Connector 1.9.1** – bitte die Dateien des
Connectors neu hochladen (`public/.htaccess`, `public/index.php`,
`src/connector.php`).

- **Connector – Einladungsadresse auch mit /e/:** Die kurze Adresse
  `https://i.example.de/AB23CD` gilt jetzt genauso mit dem Zusatz `/e/`:
  `https://i.example.de/e/AB23CD` führt zur selben Einladungsseite. Für
  Apache steckt das in `public/.htaccess`, für nginx in der Regel aus der
  README des Connectors. So kommen Gäste auch an, wenn Einladungen einmal
  mit dem Zusatz verschickt wurden.

## 2.1.99.2

- **Belegliste: markierte Zeilen überspringen.** Unter der Liste steht
  jetzt *Markierte nicht übernehmen*: Alle angehakten Zeilen verschwinden in
  einem Zug aus den offenen – ohne dass eine Buchung gewählt werden muss.
  Bisher ließen sich markierte Zeilen nur zuordnen; überspringen ging nur
  Zeile für Zeile. Unter *nicht übernommen* lassen sie sich wieder
  aufnehmen. Über der Liste verweist eine Zeile auf diesen Abschnitt.

## 2.1.99.1

- **Belegliste: Zeilen markieren und zuordnen.** Jede offene Zeile hat ein
  Markierfeld, das Feld in der Kopfzeile markiert alle offenen Zeilen der
  Seite. Die markierten Zeilen lassen sich unter der Liste an **jede Buchung
  des Haushaltsjahres** hängen – auch an eine, die bei der Zeile nicht
  vorgeschlagen wird, weil ihr Betrag anders ist. Das geht ohne Filter; die
  Buchung wird nicht verändert, zugeordnet werden nur Zeilen derselben Art.
  *Alle Zeilen der Auswahl zuordnen* (über die Seite hinaus) bleibt daneben
  und braucht weiter einen Filter.
- **nginx wird wie PHP auf Sicherheitsfassungen geprüft.** Der Bau meldet,
  ob die von Alpine edge gelieferte Fassung die Sicherheitsfassungen vom
  18. und 23.11.2026 enthält (ab 1.30.8 im stabilen Zweig, 1.31.10 im
  Hauptzweig – u. a. CVE-2026-123007, CVE-2026-125283, CVE-2026-132779), und
  warnt, wenn nicht. *Verwaltung* zeigt die Lage neben der von PHP.
- **Betroffen war das Add-on nicht:** Die Lücken stecken in TLS, HTTP/2,
  HTTP/3, `resolver` und `alias` mit `try_files`. Der Webserver im Add-on
  lauscht ohne TLS hinter dem Ingress von Home Assistant und nutzt nichts
  davon; eine Prüfung hält fest, dass das so bleibt. Mit diesem Bau kommt
  trotzdem die aktuelle Fassung.
- Nicht geprüft wird der Webserver eines Connectors: Er gehört zum
  jeweiligen Webspace.

## 2.1.99.0

- **Belegliste: Sammelbuchungen.** Fasst eine Buchung viele Belege zusammen
  – etwa die Fahrtkosten vieler Helfer –, lassen sich alle offenen Zeilen
  einer Auswahl auf einmal an sie hängen: in der Belegliste nach
  Titel/Objekt filtern oder suchen (z. B. Titel `00421609` und „FG FG"),
  unter *Sammelbuchung* die Buchung wählen, *Alle … Zeilen zuordnen*. Der
  Betrag der Buchung muss dafür nicht passen, und sie wird nicht verändert.
  An den Zeilen steht danach, wie viele an der Buchung hängen und was sie
  zusammen ausmachen. Angeboten wird das nur mit Filter – sonst hinge mit
  einem Klick die ganze Liste an einer Buchung.
- **Belegliste von der Buchung aus:** Das Formular einer Einnahme oder
  Ausgabe hat einen Abschnitt *Belegliste*. Er zeigt die verknüpften Zeilen
  (mit Summe gegen den Betrag der Buchung) und verknüpft weitere offene
  Zeilen des Haushaltsjahres – die mit gleichem Betrag stehen vorn, andere
  gehen auch. Lösen geht dort ebenso.

## 2.1.98.0

- **Neu: Belegliste einlesen.** Unter *Budget → Buchungen → Belegliste* lässt
  sich die Belegliste aus dem Haushaltssystem als PDF hochladen. Jede Zeile
  steht danach mit Nummer, Datum, Empfänger, Angaben, Titel/Objekt, Betrag und
  Status in einer Liste und lässt sich einer bestehenden Buchung **zuordnen**,
  als **neue Buchung anlegen** oder bewusst **nicht übernehmen**.
- **Gelesen wird ohne KI,** nach den Positionen im PDF. Ein Versuch mit der
  lokalen KI auf dem Textauszug ergab 45 falsche Beträge bei 46 Zeilen, weil
  der Auszug die Betragsspalte gegen die Belegzeilen verschiebt. Gegenprobe
  ist die Summe am Ende der Liste: Stimmt sie nicht mit den gelesenen
  Beträgen überein, wird nichts übernommen. Gescannte Listen ohne Textebene
  werden abgewiesen. Die Datei selbst wird nicht aufbewahrt.
- **Mehrfach einlesen:** Eine Zeile wird an Haushaltsjahr, Nummer,
  Titel/Objekt und Betrag wiedererkannt. Beim nächsten Einlesen kommt nur
  dazu, was neu ist; Zuordnungen bleiben. Wechselt eine Zeile den Status
  (B = gebucht, K = Kasse), ist das keine neue Zeile – der Status wird
  nachgetragen.
- **Zuordnen:** Zur Wahl stehen Buchungen gleicher Art mit gleichem Betrag
  (dem der Zeile oder dem des ganzen Belegs). Vorgewählt ist nur, was sicher
  passt: dazu gleiche Belegnummer oder gleicher Tag. Bestehende Buchungen
  werden nicht verändert.
- **Neue Buchung aus einer Zeile:** Minus ist eine Ausgabe, sonst eine
  Einnahme. Belegnummer und Titel/Objekt werden übernommen, die Kategorie,
  wenn am Objektkonto mit dieser Nummer genau eine hängt. K wird *bezahlt*,
  B bei Ausgaben *gebucht*, bei Einnahmen *gestellt*. Der Stichtag des
  Haushaltsjahres gilt auch hier.
- Wanderung 118: Tabelle `belegliste_zeilen`.

## 2.1.97.0

- **Technisches Material auf Fahrzeugen:** Je Eintrag lässt sich wählen, auf
  welchem Fahrzeug er verlastet ist. Die Liste zeigt das Fahrzeug mit Verweis
  auf die Akte, und die Fahrzeugakte bekommt einen Abschnitt *Technisches
  Material* mit allem, was auf dem Fahrzeug liegt – samt *+ Material*, das
  das Fahrzeug gleich vorwählt. Der Lagerort bleibt daneben bestehen.
- **Technisches Material an der Stein.APP:** Ein Eintrag lässt sich mit einem
  Eintrag der Stein.APP verknüpfen. Zur Wahl stehen die, die noch zu keinem
  Fahrzeug und keinem Material gehören. Der Abgleich führt Namen und Status
  am Material mit und behandelt den Eintrag nicht mehr als Fahrzeug: Er wird
  nicht über die Bezeichnung einem Fahrzeug zugeordnet, nicht als
  Fahrzeugakte angelegt und steht unter *Verwaltung → Stein.APP* nicht mehr
  als offen. Wird die Verknüpfung gelöst oder das Material gelöscht, steht
  der Eintrag sofort wieder zur Wahl.
- **Merkmal „Ausstattungskatalog":** Fahrzeuge und technisches Material
  haben einen Haken *In den Ausstattungskatalog für die Fachberater
  aufnehmen*. Vorerst ist das nur ein Merkmal, sichtbar in Liste und Akte –
  der Katalog selbst folgt, sobald seine Vorlage vorliegt. Am Fahrzeug steht
  die Änderung im Journal.
- **Mehr Arten ab Werk:** Zu Pumpe, Sandsäcken und EGS kommen dreizehn Arten
  mit passenden Eigenschaften – Stromerzeuger, Anbaugerät (für Radlader,
  Bagger, Ladekran), Boot, Arbeitskorb, Hubwagen, Hochdruckreiniger,
  Schüttmulde, Betonbearbeitung, Motorkettensäge, Wassersauger, Zelt,
  Feldbett, Rasentraktor. Angelegt wird einmal und nur, was es dem Namen
  nach noch nicht gibt; danach lassen sie sich ändern und löschen. Pumpe und
  EGS bekommen weitere Eigenschaften (Schmutzwasser, Korngröße, Gewicht;
  System, Bausatz) – aber nur, wenn dort noch der ausgelieferte Text steht.
- Wanderung 117: Spalten `vehicle_id`, `stein_asset_id`, `stein_name`,
  `stein_status`, `katalog` an `material`, `katalog` an `vehicles`.

## 2.1.96.0

- **Neu: Technisches Material.** Ein eigenes Modul neben den Fahrzeugen für
  Geräte wie Pumpen und Aggregate und für Material in Mengen wie Sandsäcke
  oder EGS – im Menü unter *Technik*. Je Eintrag Bezeichnung, Inventar- oder
  Seriennummer, Hersteller, Modell, Menge und Einheit, Fachgruppe und
  Lagerort. Sehen kann es jeder Angemeldete, pflegen die Leitung.
- **Eigenschaften je Art:** Jede Art von Material hat ihre eigenen,
  frei festlegbaren Eigenschaften – eine Pumpe eine Förderleistung, ein
  Sandsack eine Füllung. Die Leitung legt sie unter *Arten und Eigenschaften*
  fest, im selben Format wie die Zusatzfelder der Fahrzeuge. Drei Arten sind
  als Anfang angelegt: Pumpe, Sandsäcke, Einsatzgerüstsystem.
- **Zusatzfelder ohne Typ:** Eine Zeile wie `antrieb|Antrieb` ohne Typ führte
  zu einer Warnung und einem Feld ohne Typ – bei Fahrzeugen, Wünschen und
  Kontakten. Ohne Typ ist es jetzt verlässlich Text.
- Zwei Prüfungen der Einladungen scheiterten seit dem 29.11.2026, weil ihre
  Testdaten eine Rückmeldefrist in diesem November hatten. Die Testdaten
  liegen jetzt weit in der Zukunft.

## 2.1.95.4

- **Einsätze – Fahrzeuge in der Liste wieder ganz:** Seit 2.1.95.3 zerfiel
  eine Fahrzeugbezeichnung wie „GKW · 22/51 · THW 99029" in drei Abzeichen,
  weil das Trennzeichen der Liste dasselbe war wie das in der Bezeichnung.
  Die Liste trennt die Fahrzeuge jetzt eindeutig; jedes Fahrzeug steht
  wieder in einem Abzeichen.

## 2.1.95.3

- **Einsätze – Fahrzeuge in der Liste brechen um:** Alle Fahrzeuge eines
  Einsatzes standen in einem einzigen Abzeichen, das nicht umbrach und bei
  vielen Fahrzeugen über den Seitenrand lief. Jetzt bekommt jedes Fahrzeug
  sein eigenes Abzeichen, die Reihe bricht wie die anderen um.

## 2.1.95.2

- **Budget – Ausgaben und Einnahmen blättern und zeigen den Betrag ohne
  Scrollen:** Die Listen blättern jetzt mit 25 je Seite (im Filter auf 50,
  100 oder 200 umstellbar), der Blätterer steht oben und unten – auch am
  Handy. Die Spalten stehen neu: Bearbeiten-Symbol (✎), Datum, Bezeichnung,
  Kategorie, Betrag, Beleg, Fachgruppe, Topf. Bisher lag der Betrag ganz
  rechts und war auf schmaleren Bildschirmen erst nach seitlichem Scrollen
  zu sehen; der Knopf *Bearbeiten* ist nur noch ein Symbol.

## 2.1.95.1

- **Sicherheitsfassungen von PHP vom 19.11.2026 – das Add-on baut jetzt auf
  Alpine edge:** PHP hat mit 8.5.13, 8.4.28, 8.3.37 und 8.2.36 achtzehn
  Lücken geschlossen, darunter Codeausführung über den
  Zeitzonen-Zwischenspeicher (CVE-2026-129496) und über Sitzungsdateien
  (CVE-2026-126714) sowie eingeschleuste Anfragen in PHP-FPM
  (CVE-2026-129289). Die stabile Alpine-Fassung des Basisimages lieferte
  noch 8.5.12; der Bau stellt die Paketquellen deshalb auf Alpine edge um
  und zieht alle Pakete nach. Greift die Umstellung nicht, bricht der Bau
  ab.
- **Prüfung, Verwaltung und Connector-Alarm auf dem neuen Stand:** Die
  Verwaltung nennt jetzt, ob nur die Fassung vom 19.11. fehlt oder auch
  PHP2Shell offen ist. Ein Connector braucht beim Hoster 8.4.28 oder neuer –
  bis dahin meldet „Ist der Connector sauber?" einen Alarm.
- **PHP 8.5 statt 8.4:** Der Bau nahm bisher immer PHP 8.4, obwohl 8.5 da
  war – er verlangte ein OPcache-Paket, das es seit 8.5 nicht mehr gibt, weil
  OPcache dort fest eingebaut ist. Jetzt läuft das Add-on auf PHP 8.5.13. Die
  Prüfungen laufen zusätzlich auf 8.5.
- **Vor dem Update eine Sicherung anlegen.** Edge ist der Entwicklungszweig
  von Alpine: jeder Bau holt den Stand des Tages, auch von nginx und
  MariaDB. Einzelheiten in der Dokumentation unter „Sicherheitslücke
  PHP2Shell › Nachtrag".

## 2.1.95.0

- **Einsätze – Ergebnis je Einsatz:** Neben Ausgaben und Einnahmen steht
  jetzt das **Ergebnis**: Gewinn grün, Verlust rot, mit Vorzeichen; daneben,
  was es wird, wenn geplante Ausgaben und erwartete Einnahmen eingehen. Die
  Summenzeile der Buchungen nennt es ebenso, und in der Einsatzliste trägt
  jeder Einsatz mit Buchungen sein Ergebnis als Abzeichen.
- **Einsätze – Kuchendiagramme:** Unter den Buchungen zeigen Kuchen die
  Anteile: Ausgaben und Einnahmen zueinander (mit dem, was noch aussteht,
  in hellerer Farbe), dazu Ausgaben und Einnahmen nach Kategorie, sobald es
  mehr als eine gibt. Die Kategorien kommen in ihrer Budgetfarbe.
- **Einsätze – fremde Kräfte werden nicht mehr grundlos angemeckert:** Eine
  Zeile, in der nur ein Datum oder nur ein Zeichen stand, galt als
  ausgefüllt und verlangte eine Einheit – nach dem Fehler stand sie wieder
  da. Jetzt zählt eine Zeile erst mit Einheit, Zeit oder Stärke. Fehlt zu
  einer Einheit das Datum, gilt der erste Einsatztag. Nach einem Fehler
  bleibt ein gewähltes Zeichen erhalten.

## 2.1.94.0

- **Als App auf Handy und Rechner:** Das Multitool bringt ein eigenes
  Symbol und ein Web-App-Manifest mit. Am Handy *Zum Home-Bildschirm*
  (Android: Menü von Chrome; iPhone: Teilen-Knopf in Safari), am Rechner
  in Chrome oder Edge *App installieren* in der Adressleiste – danach
  startet die Anwendung in einem eigenen Fenster ohne Browserleisten, mit
  eigenem Symbol in Taskleiste und Startbildschirm. Name, Kurzname und
  Akzentfarbe kommen aus den Einstellungen. Das Symbol erscheint auch im
  Browser-Reiter und als Symbol des Add-ons. Die Einzelheiten – vor allem,
  warum dafür der direkte Port mit HTTPS besser ist als der Ingress – stehen
  in der Anleitung unter *Als App auf Handy und Rechner*.

## 2.1.93.1

- **Einsätze – das Formular wird nicht mehr riesig:** Bei den fremden Kräften
  brachte jede Zeile die ganze Liste der taktischen Zeichen mit. Mit einer
  großen Symbolbibliothek (im Test knapp 900 Zeichen) waren das rund 140 kB
  je Zeile. Die Liste steht jetzt einmal auf der Seite und kommt erst beim
  Öffnen in die Auswahl; je Zeile steht nur das gewählte Zeichen.

## 2.1.93.0

- **Einsatzauftrag – Vorlagen mit Namen:** Unter der Maske stehen zwei neue
  Knöpfe. *Als Vorlage für diesen Einsatz speichern* merkt sich die Texte
  für weitere Aufträge desselben Einsatzes, *Als globale Vorlage speichern*
  für jeden Einsatz und jede Veranstaltung. Gespeichert werden nur die
  Texte – kein PDF, keine laufende Nummer, kein Datum, kein Absendevermerk;
  die globale Vorlage merkt sich auch keinen Einsatz und keine Unterschrift.
  Die Vorlagen stehen oben auf der Seite zum Übernehmen und Löschen. Wie
  bisher lässt sich auch ein gespeicherter Auftrag als Vorlage für den
  nächsten nehmen.

## 2.1.92.3

- **Hochrechnung – fester Monatsbetrag mit Punkt:** Ein Betrag wie `45.90`
  wurde als 4590 € gelesen und blähte die Hochrechnung auf das Hundertfache
  auf. Ein Punkt vor zwei Stellen ist jetzt ein Dezimalpunkt, vor drei
  Stellen weiter ein Tausenderpunkt.
- **Bestellberechtigungen – unlesbare Grenze ist nicht mehr „unbegrenzt":**
  Eine Freigabegrenze, die sich nicht als Zahl lesen ließ, wurde als „keine
  Grenze" gespeichert. Jetzt wird sie 0 – das fällt in der Liste auf, statt
  still jede Summe freizugeben. `500,-` wird als 500 gelesen. Ein leeres
  Feld heißt weiterhin unbegrenzt.
- **Aufgeräumt:** 15 Funktionen ohne Aufrufer entfernt; Veranstaltungen und
  Kalender legen Dateien jetzt über denselben Baustein ab wie Ablage,
  Belege und Einsätze. Am Verhalten ändert sich nichts.

## 2.1.92.2

- **Hochrechnung – Zählerkosten waren zu niedrig:** Monate nach der letzten
  Ablesung galten als „nichts verbraucht" und damit als bekannt. Wer im
  August zuletzt abgelesen hatte, bekam im November drei Monate zu wenig –
  und entsprechend zu viel freies Budget. Diese Monate gelten jetzt als
  unbekannt und werden wie die künftigen aus dem Vorjahr oder dem
  Durchschnitt geschätzt.
- **Minutenabruf läuft als Webserver-Benutzer:** Bisher lief er als root.
  Legte er einen Ordner an – etwa für Sicherungen –, konnte die Weboberfläche
  bis zum nächsten Neustart nicht hineinschreiben.
- **Home Assistant – die Anleitung sagt, was je Fahrzeug hinausgeht:** Mit
  dem Gerät je Fahrzeug gehen Kennzeichen, Funkrufname, Fachgruppe und der
  Hinweis zum Funkstatus an den Broker. Das stand bisher nicht da, und das
  README versprach „keine Kennungen". Am Verhalten ändert sich nichts; wer
  es nicht möchte, schaltet *Je Fahrzeug* ab.

## 2.1.92.1

- **Budget – einzelne Buchungen nur mit dem Recht dazu:** Die Übersicht
  zeigte die letzten Buchungen und die Seite einer Bestellung ihre
  Rechnungen auch denen, die Buchungen sonst nicht sehen dürfen. Die Summen
  bleiben für alle sichtbar, die einzelnen Buchungen nicht mehr.
- **Tagesordnung – fremde private Termine bleiben privat:** Über einen
  Tagesordnungspunkt ließ sich der Titel eines Kalendertermins lesen, den
  man nicht sehen darf. Anhängen und auswählen lässt sich jetzt nur, was man
  auch im Kalender sieht; ein Termin, den die Leitung angehängt hat, bleibt
  beim Speichern durch andere erhalten.
- **Fahrzeugjournal – kein falscher Alarm nach dem Löschen eines Kontos:**
  Die Prüfung meldete danach jeden Eintrag dieser Person als verändert. Das
  Journal behält die Kennung des Verfassers jetzt. Einträge von Konten, die
  vor diesem Update gelöscht wurden, lassen sich nicht mehr heilen.
- **Abstimmungen – Bericht nach einem Fehlschlag:** Ließ sich ein Bericht
  nicht verschicken, versuchte es der Tages- und der Abschlussbericht jede
  Minute neu, der Wochenbericht erst nach sechs Tagen. Jetzt gilt für alle:
  eine Stunde Pause, dann der nächste Versuch.

## 2.1.92.0

- **Einsätze – fremde Kräfte:** Einheiten anderer Organisationen lassen sich
  jetzt am Einsatz festhalten – in einem eigenen Block unter den eigenen
  Zeilen, je Tag und Einheit mit Datum, Uhrzeit, Einheit als Freitext und
  Stärke. *+ Folgetag* kopiert die letzte Zeile auf den nächsten Tag. Sie
  stehen auf der Seite des Einsatzes in einer eigenen Tabelle und zählen
  nicht in die Helferstunden des Ortsverbands.
- **Karten – fremde Kräfte mit einem Klick setzen:** Auf einer Karte, die zu
  einem Einsatz gehört, stehen seine fremden Kräfte rechts neben der Karte
  zur Auswahl. Ein Klick setzt die Einheit mit Namen und Stärke in die
  Kartenmitte – mit dem Zeichen, das am Einsatz für sie gewählt ist; ohne
  Zeichen fragt die Karte nach einem. Was schon auf der Karte steht, fällt
  aus der Auswahl.

## 2.1.91.4

Mit dieser Fassung gehört **Connector 1.9.0** – bitte die Dateien des
Connectors neu hochladen. Ein älterer Connector arbeitet weiter wie bisher,
nur ohne die beiden Verbesserungen unten.

- **Connector – nichts geht mehr beim Abholen verloren:** Bisher löschte der
  Connector Meldungen, Rückmeldungen und Antworten, während er sie
  herausgab. Brach die Verbindung in dem Moment ab, waren sie auf beiden
  Seiten weg. Jetzt bleiben sie liegen, bis OV-Multitool beim nächsten
  Abholen den Empfang bestätigt; sonst kommen sie noch einmal. Abruf und
  Knopf *Abholen* laufen nie gleichzeitig.
- **Connector – Codes lassen sich nicht mehr durchprobieren:** Die Bremse
  zählte falsche Codes nur beim Öffnen der Seite, nicht beim Absenden – und
  wer gesperrt war, bekam auf einen richtigen Code trotzdem die Seite. Jetzt
  zählt auch das Absenden, und nach 60 Fehlgriffen gibt es für Einladungen
  und Abstimmungen eine Stunde lang gar keine Antwort. Bei IPv6 zählt das
  Netz statt der einzelnen Adresse.
- **Benachrichtigungen – nur an bekannte Push-Dienste:** Die Adresse, an die
  eine Benachrichtigung geht, nennt der Browser. Angenommen werden jetzt nur
  die Dienste von Chrome/Edge/Android, Firefox, Safari, Windows und Samsung –
  ein erfundenes Abo kann den Server nicht mehr auf Rechner im eigenen Netz
  schicken. Meldet ein Gerät danach *unbekannter Push-Dienst*, bitte Bescheid
  geben.
- **Bilder – sehr große Flächen werden nicht mehr geöffnet:** Ein Bild mit
  mehr als 64 Megapixeln bleibt, wie es hochgeladen wurde, statt beim
  Verkleinern den ganzen Arbeitsspeicher zu belegen.
- **Getränke – Rechnung ohne Kategorie:** Das Buchen einer Getränkerechnung
  ohne gewählte Kategorie endete in einer Fehlerseite, ebenso das Liefern
  ohne Lagerort. Beides geht jetzt.

## 2.1.91.3

- **Veranstaltungen – Einladungscodes nur noch für die Leitung:** Die
  Gästeliste zeigte Code und Link jedes Gastes allen, die Veranstaltungen
  sehen dürfen – damit ließ sich im Namen eines Gastes zu- oder absagen.
  Die Spalte *Einladung* sieht jetzt nur, wer die Veranstaltung bearbeiten
  darf.
- **Wünsche – Freigabe ließ sich über die Statusauswahl umgehen:** Wer einen
  Wunsch ohne Freigabe gleich auf *Bestellt* oder *Beschafft* setzte, kam an
  Freigaberecht, Betragsgrenze und Vier-Augen-Regel vorbei. Jetzt gilt dafür
  dieselbe Prüfung wie beim Freigeben, und die Freigabe wird mit Name und
  Zeit festgehalten. Wird ein freigegebener Wunsch beim Bestellen teurer,
  wird der neue Betrag geprüft.
- **Newsletter – geplanter Versand ging nach dem Ändern an die alten
  Empfänger:** Speichern setzt die Planung jetzt wirklich zurück, wie es auf
  der Seite steht – danach neu einplanen.
- **Newsletter – „Versand abbrechen" bricht ab:** Lief gerade eine Portion,
  ging sie trotzdem ganz hinaus, und der Newsletter galt danach als
  verschickt. Jetzt hört der Versand nach der laufenden Mail auf, und der
  Newsletter bleibt Entwurf.
- **Bestellungen – nach einem Löschen ging keine neue mehr:** Die laufende
  Nummer kam aus der Anzahl der Bestellungen; nach dem Löschen einer älteren
  wurde eine vergebene Nummer noch einmal vergeben und das Anlegen scheiterte
  bis zum Jahreswechsel. Sie folgt jetzt auf die höchste vergebene Nummer –
  auch bei den Getränkebestellungen.

## 2.1.91.2

- **Einsätze – Speichern ganz oder gar nicht:** Kopf und Zeilen eines
  Einsatzes werden jetzt in einem Zug gespeichert. Scheiterte bisher eine
  Zeile mittendrin – etwa weil ein Fahrzeug inzwischen gelöscht war –,
  waren die alten Zeilen schon weg; jetzt bleibt alles, wie es war.
- **Einsätze – Fahrzeuge gingen beim Speichern verloren:** Wer Einsätze
  bearbeiten, aber das Fahrzeugmodul nicht sehen durfte, bekam im Formular
  keine Fahrzeugfelder – und löschte beim Speichern Fahrzeuge, Kilometer und
  Betriebsstunden aller Zeilen. Die Fahrzeuge eines Einsatzes sieht jetzt,
  wer den Einsatz sieht; in die Fahrzeugakte führt weiterhin nur ein Verweis
  für die, die sie sehen dürfen.

## 2.1.91.1

- **Anleitung und Beschreibungen nachgezogen:** README, Anleitung und die
  Beschreibung des Add-ons nennen jetzt alles, was seit 2.1.88.0 dazukam –
  Einsätze mit Einsatzauftrag, Fachgruppen, Fahrzeugen, Kilometern und
  Betriebsstunden, das Protokoll der Karten, die Treibstoffart der
  Fahrzeuge, das Menü als Baum und die Seite *Bibliotheken und Lizenzen* –
  auch dort, wo es bisher fehlte: bei den Rollen, den Auswahllisten und
  Einstellungen, dem Speicherplatz und der Ordnerübersicht. Am Programm
  ändert sich nichts.

## 2.1.91.0

- **Menü als Baum:** Die Leiste zeigt nicht mehr alle 24 Module nebeneinander,
  sondern **Gruppen** mit ihren Modulen. Der **Grundvorschlag**: Übersicht,
  Dateiablage und Verwaltung stehen für sich, dazu die Gruppen *Einsatz*
  (Einsätze, Karten), *Planung* (Wünsche, Budget, Aufgaben), *Termine*
  (Kalender, Besprechungen, Veranstaltungen, Abstimmungen), *Kontakte*
  (Kontakte, THW-Kontakte, Newsletter), *Technik* (Fahrzeuge, Funkgeräte,
  SIM-Karten, Tankkarten, STAN) und *Unterkunft* (Unterkunft, Standorte,
  Verbrauch, Getränke). Am **Desktop** klappt eine Gruppe ihre Module als
  zweite Zeile unter der Leiste auf; die Gruppe der aufgerufenen Seite steht
  von vornherein offen. Am **Handy** öffnet ein Tipp auf die Gruppe ein
  Blatt über der Leiste – große Tippflächen in zwei Spalten, Tippen daneben
  oder auf ✕ schließt es; in Ruhe verdeckt nichts den Inhalt. Wer in einer
  Gruppe nur ein Modul sehen darf, bekommt dieses Modul direkt; Gruppen ohne
  sichtbares Modul erscheinen nicht. Ohne JavaScript führt eine Gruppe zu
  ihrem ersten Modul und zeigt die übrigen als Zeile.
- **Verwaltung → Menü:** Der Baum lässt sich umbauen – Gruppen anlegen,
  umbenennen (mit eigenem Zeichen) und auflösen, Module in eine Gruppe oder
  auf die oberste Ebene hängen, alles nach oben und unten schieben. Dazu
  „Grundvorschlag wiederherstellen“ und „Alles auf eine Ebene“ (die Leiste
  wie bisher). Module, die mit einem Update neu dazukommen, stehen von
  selbst im Menü. **Eine früher eingestellte Reihenfolge der Leiste gilt
  nicht mehr** – das Menü beginnt mit dem Grundvorschlag.

## 2.1.90.0

- **Veranstaltungen – Einsatzauftrag (Fb Fü 3):** Auch zu einer Veranstaltung
  lässt sich ein Einsatzauftrag schreiben, etwa für eine Übung. „+
  Einsatzauftrag“ öffnet dieselbe Maske mit Vorschau wie am Einsatz; Titel,
  Ort, Absender, die nächste laufende Nummer und das Datum stehen schon da,
  bei der Art **Übung** ist das Wasserzeichen „ÜBUNG“ vorgewählt. **„Als PDF
  an der Veranstaltung speichern“** legt den Auftrag auf dem Server bei den
  Dateien der Veranstaltung ab (Dateiablage › Veranstaltungen, dort als
  Einsatzauftrag gekennzeichnet); ein gespeicherter dient dem nächsten als
  Vorlage.
- **Veranstaltung in einen Einsatz umwandeln:** „In Einsatz umwandeln“ auf
  der Seite der Veranstaltung legt einen Einsatz an – mit Titel, Ort,
  Beschreibung und Fachgruppe, je Kalendertag einer Zeile, den Fahrzeugen
  der Veranstaltung und der Teilnehmerzahl als Stärke. Bei einem einzelnen
  Tag kommen Beginn und Ende mit; über mehrere Tage bleiben die Uhrzeiten
  leer und werden im Einsatz nachgetragen. Die **Buchungen** der
  Veranstaltung hängen danach auch am Einsatz, ihre **Einsatzaufträge**
  werden als Kopie mitgenommen. Die Veranstaltung bleibt mit Gästeliste und
  Dateien bestehen; beide Seiten verweisen aufeinander, ein zweites Mal
  umwandeln geht nicht. Nötig ist das Recht, Veranstaltungen zu pflegen und
  Einsätze zu erfassen.
- Neue Spalten `event_files.herkunft`, `event_files.daten` und
  `einsaetze.event_id` (Wanderung 112).

## 2.1.89.0

- **Einsätze – mehrere Fachgruppen und Fahrzeuge je Tag:** Eine Zeile ist
  jetzt die Einsatzzeit **einer Einheit an einem Tag**. Jede Zeile hat ihre
  **Fachgruppe**, ihre eigenen Uhrzeiten, ihre Stärke und ihre **Fahrzeuge**
  – mehrere Fachgruppen am selben Tag sind mehrere Zeilen, „+ Weitere
  Fachgruppe am selben Tag“ legt die nächste an. An jedem Fahrzeug lassen
  sich die **gefahrenen Kilometer** und die **Betriebsstunden** eintragen –
  eines von beiden genügt, ein Aggregat oder eine Pumpe hat nur Stunden. Die
  Seite des Einsatzes rechnet **je Fachgruppe** Tage, Stunden und
  Helferstunden und **je Fahrzeug** Tage, Einsatzzeit, Kilometer und
  Betriebsstunden. Die Fahrzeuge des Einsatzes
  ergeben sich aus den Zeilen; das frühere Feld dafür entfällt.
- **Einsatzauftrag (Fb Fü 3) als PDF:** Am Einsatz öffnet „+ Einsatzauftrag“
  eine Maske mit allen Feldern des Vordrucks (Lage 1a–1c, Auftrag,
  Durchführung 3a–3c, Logistik 4a–4g, Führung und Verbindung) und einer
  **Vorschau** daneben. Absender, Einsatz, die nächste laufende Nummer, Ort
  und Datum stehen schon da. **„Als PDF am Einsatz speichern“** legt den
  fertigen Auftrag auf dem Server ab – er steht dann am Einsatz und in der
  Dateiablage; „Nur herunterladen“ geht auch. Ein gespeicherter Auftrag
  bleibt, wie er ist, und dient dem nächsten als Vorlage. Den Vordruck setzt
  die Bibliothek *einsatzauftrag* von Johannes Rudolph (EUPL-1.2) mit *jsPDF*
  (MIT); beide liegen unverändert bei und laufen nur im Browser.
- **Dokumente am Einsatz:** Lagemeldungen, Anforderungen und Fotos lassen
  sich am Einsatz hochladen. Die **Dateiablage** bekommt die gesperrte
  Kategorie **Einsätze** (Jahr › Einsatz); Einsatzaufträge und Lagekarten
  sind dort gekennzeichnet.
- **Karten – Protokoll und Einsatzzeiten:** Jede Karte führt ein
  **Protokoll**: wann welche Einheit gesetzt, versetzt oder gelöscht und
  welches Fahrzeug von Hand gezogen wurde – mit Uhrzeit, Person, der Stelle
  davor und danach und der Strecke. Daraus rechnet die Seite *Protokoll*,
  **wie lange jede Einheit und jedes Fahrzeug im Einsatz ist** (vom Setzen
  bis zum Herausnehmen, sonst bis jetzt). Fahrzeuge, die ihre Position
  selbst melden, kommen über „Fahrzeug in den Einsatz nehmen“ hinein und
  über „Einsatz beendet“ wieder heraus. Das Protokoll gibt es als CSV.
- **Karten – in den Einsatz speichern:** Eine Karte lässt sich einem Einsatz
  zuordnen und steht dann auf dessen Seite. **„Als PDF speichern“** auf der
  Karte legt den Ausschnitt, wie er gerade zu sehen ist, samt Stärke nach
  Abschnitten, Einsatzzeiten und Protokoll als **Lagekarte** am Einsatz ab.
- **Bibliotheken und Lizenzen:** Neue Seite (Verweis im Fuß jeder Seite) mit
  allen mitgelieferten Bibliotheken – *einsatzauftrag*, *jsPDF*,
  *qrcode-generator* –, ihren Urhebern, Lizenzen, Quellen, dem Stand und den
  vollständigen Lizenztexten; dazu die genutzten Dienste (OpenStreetMap,
  OSRM, Ollama) und die Quellen der geholten Kartensymbole. Die Lizenztexte
  liegen als Dateien neben den Bibliotheken.
- **Fahrzeuge – Treibstoffart:** In der Fahrzeugakte lässt sich festhalten,
  womit getankt wird: Diesel, Diesel HVO, Benzin, Super, Super mit
  Bleizusatz oder Super E10. Die Angabe steht in der Akte, im Journal (wenn
  sie sich ändert) und als Hinweis beim Erfassen einer Tankung.
- Neue Tabellen `einsatz_tag_vehicles`, `einsatz_files`, `karten_protokoll`,
  neue Spalten `einsatz_tage.fachgruppe_id`, `karten.einsatz_id` und
  `vehicles.kraftstoff` (Wanderungen 109 bis 111).

## 2.1.88.0

- **Einsätze:** Neues Modul für das, was der Ortsverband gefahren ist. Ein
  Einsatz hat Titel, **Einsatznummer** (vorgeschlagen wird die nächste freie
  des Jahres, etwa „2026-014“), Art, Stand, Anforderer, Ort und Fachgruppe –
  und geht über **einen oder mehrere Tage**: je Tag oder je Schicht eine
  Zeile mit Datum, von–bis, **Stärke** (Führer/Unterführer/Helfer, etwa
  „1/2/9“) und Tätigkeit. Zwei Schichten am selben Tag sind zwei Zeilen;
  liegt das Ende nicht nach dem Beginn, endet die Schicht am Folgetag
  (22:00 bis 06:00). „+ Folgetag“ kopiert die letzte Zeile auf den nächsten
  Tag. Daraus rechnet die Seite **Einsatztage, Einsatzstunden und
  Helferstunden** (Dauer mal Stärke). Dazu die **eingesetzten Fahrzeuge**.
  Stände: läuft, beendet – Abrechnung offen, abgerechnet, abgeschlossen. Die
  Arten (Einsatz, Technische Hilfeleistung, Amtshilfe, Absicherung,
  Fachberatung …) stehen als Auswahlliste in der Verwaltung.
- **Budget – Ausgaben und Einnahmen je Einsatz:** Jede Buchung kann zu einem
  Einsatz gehören (**„Gehört zu Einsatz“** im Buchungsformular). Auf der
  Seite des Einsatzes legen **„+ Ausgabe“** und **„+ Einnahme“** die Buchung
  im Budget an – der Bezug, die Einsatznummer und bei Einnahmen Kostenträger,
  die Kategorie „Einsatzkostenerstattung“ und der Stand „erwartet“ stehen
  schon da; nach dem Speichern geht es zurück zum Einsatz. Der Einsatz
  zeigt seine Buchungen mit Stand, **Ausgaben, Einnahmen und Saldo** (wie im
  Budget zählt, was bezahlt oder gebucht ist) und daneben, was noch aussteht:
  geplante Ausgaben und Einnahmen, die abgerechnet, gestellt oder zugesagt
  sind. Buchungsliste, Budgetübersicht und CSV-Export nennen den Einsatz.
  Wird ein Einsatz gelöscht, bleiben seine Buchungen im Budget und verlieren
  nur den Bezug.
- **Kalender:** Neue Quelle **Einsätze** – ein Einsatz steht an jedem seiner
  Tage, mit Fahrzeugen und Link auf seine Seite.
- Neue Einstellungen unter *Einsätze* (Name, Einleitung, ob alle Mitglieder
  Einsätze sehen und erfassen dürfen; Löschen bleibt bei der Leitung). Neue
  Tabellen `einsaetze`, `einsatz_tage`, `einsatz_vehicles` und die Spalte
  `expenses.einsatz_id` (Wanderung 108).

## 2.1.87.2

- **Karten – Plopp und Gleiten:** Erscheint eine Einheit, die ein anderes
  Gerät gesetzt hat, auf der Karte, **ploppt sie auf** – mit einem kurzen
  Ton, solange der Schalter **„🔔 Ton"** über der Karte an ist (der
  Browser gibt Ton erst nach einem Klick auf der Seite frei; der Schalter
  genügt, die Stellung merkt sich der Browser je Karte). Eine anderswo
  **versetzte Einheit gleitet** in knapp einer Sekunde an ihre neue Stelle,
  statt zu springen. Der Ton entsteht im Browser, es wird keine Datei
  geladen; bei „reduzierter Bewegung" im System entfallen die Bewegungen.

## 2.1.87.1

- **Karten – Änderungen kommen überall an:** Eine offene Karte holt
  **Einheiten und Abschnitte alle 15 Sekunden neu** (einstellbar von 5 bis
  600 unter *Einstellungen → Karten*). Was jemand am Laptop setzt, ändert
  oder löscht, erscheint damit auch auf dem Monitor im Führungsraum und in
  dessen Stärke-Leiste, ohne die Seite neu zu laden. Bisher kamen nur die
  Fahrzeuge von selbst. Die Antwort wird an Ort und Stelle eingearbeitet;
  was man gerade selbst zieht oder in der Tafel bearbeitet, bleibt
  unberührt. Unter der Gesamtstärke steht der Stand mit Uhrzeit. Im
  Hintergrund ruht der Abruf, beim Zurückkommen wird sofort geholt.

## 2.1.87.0

- **Karten – Stärke und Abschnitte:** Jedes gesetzte Symbol ist jetzt eine
  **Einheit mit Stärke**, geschrieben wie gemeldet: Führer/Unterführer/
  Helfer, etwa „1/2/9“ (eine einzelne Zahl zählt als Helfer). Die Stärke
  steht unter dem Symbol auf der Karte. **Neben der Karte** steht die
  **Gesamtstärke** aller Einheiten, darunter die **Abschnitte**
  (Einsatzabschnitte, Unterabschnitte) mit ihrer Teilstärke und ihren
  Einheiten. Dort lassen sich Abschnitte anlegen, umbenennen und löschen
  (die Einheiten bleiben) sowie Einheiten hinzufügen, ändern und löschen –
  auch **ohne Stelle auf der Karte**, etwa Kräfte im Anmarsch; „In die
  Kartenmitte" setzt sie später auf die Karte, „Von der Karte nehmen" holt
  sie zurück in die Liste. Ein Klick auf ein Symbol öffnet neben
  Beschriftung, Größe und Drehung jetzt auch Stärke, Abschnitt und das
  Symbol selbst. Am Handy steht die Leiste unter der Karte. Wer Symbole
  setzen darf, pflegt auch Stärke und Abschnitte.
- **Karten – Vollbild:** „⛶ Vollbild" über der Karte (und der Knopf ⛶ am
  Kartenrand) legt Karte und Stärke-Leiste auf den ganzen Bildschirm – für
  den Monitor im Führungsraum. Esc oder derselbe Knopf beendet es. Browser
  ohne Vollbild-Schnittstelle (etwa am iPhone) bekommen die Ansicht über
  der Seite.

## 2.1.86.1

- **Karten:** Die Fahrzeuge kann jetzt **jeder ein- und ausblenden, der
  die Karten sieht**. Bisher erschien der Schalter nur mit Zugang zum
  Fahrzeugmodul – ist *Alle Mitglieder dürfen Fahrzeuge sehen*
  abgeschaltet, sah ihn nur die Leitung. Ohne Zugang zum Fahrzeugmodul
  führt vom Fahrzeug auf der Karte kein Verweis zur Fahrzeugakte, und eine
  Position von Hand setzen bleibt an das Recht der Fahrzeugakte gebunden.

## 2.1.86.0

- **Karten – Fahrzeuge von Hand setzen:** Ein Fahrzeug, das sich
  **5 Minuten nicht per GPS gemeldet** hat (Divera oder QR-Code;
  einstellbar unter *Einstellungen → Karten*), lässt sich auf der Karte
  ziehen. Die neue Stelle wird **am Fahrzeug gespeichert** – mit Eintrag
  im Journal – und gilt damit an der Fahrzeugakte, auf allen Karten und in
  Home Assistant. „+ Fahrzeug" setzt eines, das noch keine Position hat, in
  die Kartenmitte. Fahrzeuge, die sich selbst melden, bleiben fest; setzen
  darf, wer an der Fahrzeugakte den Standort setzen darf.
- **Divera:** Der Schutz von Hand gesetzter und per QR-Code gemeldeter
  Positionen gegen Diveras älteren Stand griff bisher nicht – der Abgleich
  las die Quelle der Position nicht mit und überschrieb sie beim nächsten
  Abruf. Jetzt bleibt sie stehen. Eine von Hand gesetzte Position weicht
  außerdem sofort, wenn Divera eine **neue** Position nennt; dafür merkt
  sich jedes Fahrzeug, was Divera zuletzt meldete.

## 2.1.85.0

- **Karten:** Eingeblendete Fahrzeuge erneuern sich von selbst und ohne
  Flackern. Die Karte holt die Positionen alle 30 Sekunden (bisher jede
  Minute; einstellbar von 10 bis 600 unter *Einstellungen → Karten*) und
  passt die Fahrzeuge an Ort und Stelle an: Wer sich bewegt hat, gleitet
  an die neue Stelle, neue kommen hinzu, außer Dienst gestellte
  verschwinden, ein geändertes taktisches Zeichen wird getauscht. Im
  Hintergrund ruht der Abruf; beim Zurückkommen auf die Seite und nach
  einer Netzunterbrechung wird sofort geholt. Über der Karte steht der
  Stand mit Uhrzeit – schlägt ein Abruf fehl, bleiben die Fahrzeuge stehen
  und die Karte versucht es weiter.

## 2.1.84.1

- **Sicherheit – Meldungen:** Die farbigen Meldungen oben auf der Seite
  („… entfernt", „… gelöscht", „… verschoben") gaben Namen ungeprüft als
  HTML aus. Wer ein Dokument, eine Kategorie, einen Beleg, eine Karte, einen
  Platz, eine Dienststelle, ein Postfach, ein Getränk, einen Budgettopf oder
  einen Kontakt etwa `<img src=x onerror=…>` nannte, konnte damit ein Skript
  in der Sitzung dessen ausführen, der den Eintrag später löschte, verschob
  oder umschaltete – in der Ablage oft die Leitung. Jetzt maskiert die
  Ausgabe jede Meldung; Namen erscheinen als das, was eingegeben wurde.
  Auch Fehlertexte von Uploads (mit Dateinamen) sind damit abgedeckt.
- Für Entwickler: `flash()` nimmt reinen Text und wird bei der Ausgabe
  maskiert – kein `e()` mehr davor. Für die wenigen Meldungen mit gewolltem
  HTML (Link zur Aufgabe, hervorgehobenes Startpasswort, Divera-Import) gibt
  es `flash_html()`; dort steht jede Variable in `e()` oder hinter `(int)`.
- Neuer Test `t_flash.php`: prüft die Ausgabe und jeden Aufruf im Quelltext –
  `e()` oder HTML in `flash()` fällt ebenso auf wie eine unmaskierte Variable
  in `flash_html()`.

## 2.1.84.0

- **Karten – Symbole von GitHub holen:** Unter *Symbole → Von GitHub
  holen* lässt sich ein öffentliches Repository mit Zeichen in die
  Bibliothek übernehmen, zum Beispiel taktische Zeichen. Es geschieht nur
  auf Knopfdruck und in drei Schritten: Repository nennen, Paket wählen und
  **Lizenz bestätigen**, Ordner ankreuzen. Geholt wird ein ZIP-Anhang des
  neuesten Release (dort liegen meist die fertigen Zeichen) oder der
  Quelltext des Hauptzweigs. Mitgeliefert wird kein Zeichen, von selbst
  geladen wird nichts; Quelle und Lizenz stehen an jedem Symbol. Gesprochen
  wird nur mit GitHub, das Paket ist auf 300 MB begrenzt, wird nicht
  entpackt und danach gelöscht; jede SVG läuft durch die Prüfung.
- **Karten:** SVG mit eingebetteter Schrift werden angenommen (bisher als
  „lädt etwas nach" abgelehnt). Gruppen der Bibliothek lassen sich im
  Ganzen löschen; große Bibliotheken klappen ihre Gruppen zu.
- **Fahrzeuge – taktisches Zeichen:** Jedem Fahrzeug lässt sich ein Symbol
  der Bibliothek zuordnen. Es steht in der Liste, an der Fahrzeugakte und
  auf den Karten an der Position des Fahrzeugs statt des Punkts. Ein
  zugeordnetes Symbol lässt sich nicht löschen.

## 2.1.83.0

- **Karten:** Neues Modul mit Kartenausschnitten auf OpenStreetMap. Jede
  **Karte** ist ein benannter Ausschnitt (Mittelpunkt, Zoom) mit eigenen
  Symbolen; „Ausschnitt merken" hält fest, wie sie öffnet. Per
  **Rechtsklick** – am Handy lange drücken oder „+ Symbol" – setzt man ein
  Symbol aus der Bibliothek, zieht es an eine andere Stelle und stellt per
  Klick Beschriftung, Größe und Drehung ein. Die **Symbolbibliothek** nimmt
  SVG (in jeder Größe scharf) und Bilder (PNG, JPG, WebP, GIF), geordnet
  nach Gruppen. Eine SVG wird beim Hochladen geprüft und abgelehnt, wenn sie
  Skript, Ereignis-Attribute oder Verweise nach außen enthält. Mit dem
  Schalter **Fahrzeuge** erscheinen die Fahrzeuge an ihrer zuletzt
  gemeldeten Position (Divera, QR-Code, von Hand) mit Funkrufname und
  Alter der Meldung, jede Minute frisch; alte Positionen blasser. Die Karte
  kommt ohne fremde Bibliothek aus; die Kacheln lädt der Browser direkt vom
  eingestellten Kachelserver. Neue Einstellungen (Name, Einleitung, wer
  sehen und Symbole setzen darf, Kachelserver, Quellenangabe).
- **Dateiablage:** Neue gesperrte Kategorie **Karten** mit den Gruppen der
  Symbolbibliothek als Unterkategorien. Symbole sind Piktogramme und laufen
  nicht durch die KI-Auswertung.

## 2.1.82.0

- **Hinweis über jedem Upload-Feld:** Über jedem Feld, das Dokumente oder
  Bilder annimmt, steht jetzt ein Hinweis, was nicht hochgeladen werden
  soll – in der Dateiablage, an Buchungen, Wünschen, Fahrzeugen, Aufträgen,
  Tankungen, Veranstaltungen, Terminen, Plätzen, in der STAN und beim
  Newsletter. Der Text steht in den Einstellungen unter *Allgemein →
  Hinweis über jedem Upload-Feld*; Vorgabe: „Keine Dokumente mit
  personenbezogenen Daten, keine als VS und höher eingestuften Dokumente."
  Leer = kein Hinweis. Die Datenimporte (Kontakte, Tankkarten) und das
  Einspielen einer Sicherung tragen ihn nicht.

## 2.1.81.0

- **Budget: Belege zu Ausgaben und Einnahmen.** Beim Erfassen und beim
  Bearbeiten einer Buchung lässt sich die Rechnung, die Quittung oder der
  Bescheid gleich als Datei mitgeben – mehrere auf einmal, PDF, Foto oder
  Scan, mit freiwilliger Bezeichnung. Die Belege stehen an der Buchung
  (ansehen, einzeln entfernen) und in der Liste als 📎 neben der
  Belegnummer; sehen darf sie, wer die Buchungen sieht. Wird eine Buchung
  gelöscht, gehen ihre Belege mit. Jeder Beleg geht durch die
  **KI-Auswertung** (neuer Schalter *Belege der Ausgaben und Einnahmen
  auswerten*) und bekommt Zusammenfassung und Schlagwörter.
- **Dateiablage:** Neue gesperrte Kategorie **Budget** mit
  *Jahr › Ausgaben* und *Jahr › Einnahmen*; an jedem Beleg steht seine
  Buchung. Die Suche findet Belege auch über Bezeichnung, Lieferant und
  Belegnummer der Buchung.

## 2.1.80.0

- **Dateiablage:** Neues Modul, das alle Dokumente des Ortsverbands in
  einem **Baum aus Kategorien** zeigt. **Eigene Kategorien** lassen sich
  beliebig tief schachteln, anlegen, umbenennen, umhängen und – leer –
  löschen; mit dem Haken „Nur Leitung" bleibt eine Kategorie samt allem
  darunter verborgen. Die **Dateiablagen der Module** hängen als gesperrte
  Kategorien mit 🔒 daneben und werden weiter im Modul gepflegt: Fahrzeuge
  (je Fahrzeug eine Unterkategorie), Veranstaltungen, Termine und Wünsche
  (je Jahr und Eintrag), Stell- und Lagerplätze (der Baum der Plätze), STAN
  (je Version die Ordner des Pakets) und Newsletter. Jeder sieht nur, was
  er auch im Modul sehen darf. Dokumente in eigenen Kategorien lassen sich
  ablegen (mehrere auf einmal), umbenennen, verschieben und entfernen;
  **jedes geht durch die KI-Auswertung** und bekommt Zusammenfassung und
  **Schlagwörter**, die sich am Dokument nachbessern lassen – auch von
  Hand, wenn die KI aus ist. Die **Suche** geht über Namen, Schlagwörter
  und Zusammenfassungen aller Ablagen. Neue Einstellungen (Name,
  Einleitung, wer sehen und ablegen darf).
- **KI-Auswertung:** Auch die **Anlagen der Wünsche** (Angebote,
  Rechnungen) werden jetzt ausgewertet, mit eigenem Schalter. Vorhandene
  Anlagen holt „Vorhandene Dateien nachholen" unter Verwaltung →
  KI-Auswertung nach.

## 2.1.79.0

- **Unterkunft:** Neues Modul für alles, was am und im Gebäude zu tun
  ist. **Offene Punkte** – Mängel und Aufgaben mit Ort aus den Stell- und
  Lagerplätzen, Dringlichkeit, Zuständigkeit, Frist, Firma und einem
  **Verlauf** je Punkt (Meldung, Statuswechsel, Notizen); Kennzahlen zu
  offenen, überfälligen und unversorgten Punkten, Filter, Blättern.
  **Defekte aus Divera:** Formulare lassen sich „Als Defektformular"
  einbinden – jeder Eintrag wird ein Mangel, der Ort wird mit den Plätzen
  abgeglichen, der Bearbeitungsstand geht auf Wunsch an Divera zurück.
  Dazu auf einer Seite: Räume und Lagerflächen mit offenen Punkten je
  Gebäude, **Gebäudekosten** aus den Objektkonten des Budgets und die
  **Zähler** mit Verbrauch, Kosten und letztem Stand. Platzseiten zeigen
  ihre offenen Punkte und „+ Mangel hier". Neue Auswahlliste Status
  (Unterkunft), neue Einstellungen (Name, Einleitung, wer sehen und melden
  darf).

## 2.1.78.1

- **Divera-Termine:** Der Abschnitt im Formular fehlte, wenn kein
  persönlicher Accesskey hinterlegt war. Jetzt gilt wie überall sonst: ohne
  persönlichen Schlüssel der System-Accesskey; lehnt Divera ihn ab, steht
  der Hinweis mit HTTP 403 im Abschnitt.

## 2.1.78.0

- **Termine nach Divera 24/7:** Termine, Veranstaltungen und Besprechungen
  lassen sich mit einem Haken im Formular als Termin in Divera anlegen –
  Empfänger alle der Einheit oder ausgewählte Gruppen aus Divera, Push,
  Rückmeldung (Ja, Unsicher, Nein), Beschreibung nur auf Wunsch. Änderungen
  ziehen nach, Haken weg, Absage oder Löschen archiviert den Termin in
  Divera, eine wieder angesetzte Besprechung geht neu hinaus. Der Abruf
  holt Empfänger, gelesen und geantwortet als Plakette auf die Seite und
  versucht Fehlgeschlagenes bis zu fünfmal weiter. Neue Einstellungen unter
  Divera 24/7 (Schalter, Push-Vorgabe, Abruf-Takt); braucht den
  persönlichen Accesskey.

## 2.1.77.1

- **Kalender-Abo:** „Adresse zeigen" tat nichts, weil der Knopf nicht in dem
  Kasten stand, den das Skript erwartet; dazu „Adresse kopieren" in die
  Zwischenablage. Lange Adressen brechen um.

## 2.1.77.0

- **Kalender-Abo (ICS):** Der Kalender des OV als Abonnement unter
  `/ics.php?token=…` für Home Assistant (Integration „Remote Calendar"),
  Outlook, Google, Thunderbird und das Handy. Unter Verwaltung → Kalender:
  Token erzeugen, erneuern oder abschalten, wählen, was hinausgeht (Termine
  für OV, Fachgruppen und Funktionen, Veranstaltungen, Besprechungen,
  Fahrzeugfristen, Beschreibungen), je Fachgruppe über `&fachgruppe=ID`.
  Persönliche Termine, Gästelisten, Tagesordnungen und Namen gehen nie
  hinaus. Sicherheit: 64-stelliges Zufallstoken, Vergleich in konstanter
  Zeit, Sperre je IP nach zehn Fehlversuchen, nur GET, keine Sitzung, kein
  Zwischenspeicher, keine Suchmaschinen; der Import aus Home Assistant
  überspringt Einträge aus dem eigenen Abo.

## 2.1.76.0

- **Verbrauch – Faktor verlor seine Nachkommastellen:** Das Zählerformular
  zeigte Faktoren und Umrechnung mit zwei Nachkommastellen, aus 0,001 wurde
  beim erneuten Öffnen eine 0, die das nächste Speichern zu 1 machte – ein
  Impulszähler in Litern ließ den Stand dann um ganze Kubikmeter springen.
  Faktoren und Umrechnung zeigen jetzt bis zu sechs Stellen, der Arbeitspreis
  im Tarif vier. Wer in der Entitätenliste einen Liter-Sensor für einen
  m³-Zähler wählt, bekommt 0,001 vorgeschlagen, solange noch 1 im Feld
  steht; der Hinweis am Feld warnt deutlicher.

## 2.1.75.0

- **Verbrauch – Impulszähler aus Home Assistant:** Ein von Hand oder per
  QR-Code abgelesener Zähler kann einen Impulszähler aus Home Assistant
  bekommen, etwa einen Reed-Kontakt am Wasserzähler, der je Liter zählt.
  Der Sensor kennt den Zählerstand nicht, zählt aber genau: Jede Ablesung
  von Hand speichert seinen Wert und wird zum Eichpunkt, der Abruf rechnet
  danach im HA-Takt *abgelesener Stand + Zuwachs des Sensors × Faktor* und
  trägt Zwischenstände mit der Quelle „Impulszähler" ein. Rechnung immer
  vom Eichpunkt aus, Neustart des Sensors bei null abgefangen, nachgetragene
  Ablesungen holen den Sensorwert aus der Geschichte von Home Assistant.
  Neuer Block im Zählerformular unter „Von Hand", Knopf „Jetzt den
  Impulszähler lesen", Sensorwert in der Ständetabelle, Marke in der
  Übersicht. Die Entitätenliste nennt auch Sensoren mit state_class
  `total_increasing`. Spalten impuls_entity, impuls_faktor und impuls_wert
  samt Wanderung 099.

## 2.1.74.0

- **Wünsch dir was – „Ist STAN":** Neuer Haken am Wunsch, wenn der
  Gegenstand in der Stärke- und Ausstattungsnachweisung steht – also
  Soll-Ausstattung ist und kein Zusatzwunsch. Blaue Marke „STAN" in Liste
  und Wunschseite, Filterchips „nur STAN" / „ohne STAN", eigene Kachel mit
  Summe und Zahl der STAN-Wünsche, Spalte „STAN" im CSV. Beim Divera-Import
  lässt sich ein Ja/Nein-Feld „Ist STAN" (auch „Soll-Ausstattung")
  zuordnen. Bestehende Wünsche bekommen den Haken beim Start als „nein".

## 2.1.73.0

- **STAN-Chat – Bedeutungssuche:** Mit einem Embedding-Modell in Ollama
  (neue Einstellung, Vorgabe nomic-embed-text) teilt der minütliche Abruf
  die STAN-Dateien in Absätze und holt je Absatz einen Vektor; eine Frage
  findet so die Absätze, die ihr der Bedeutung nach am nächsten liegen, auch
  ohne gleiche Wörter. Die Chat-Karte zeigt den Stand des Einlesens; ohne
  Modell bleibt die Stichwortsuche. Quellen heißen jetzt „vollständig",
  „Absätze" oder „Auszüge".
- **STAN-Chat – Stichwortsuche:** Kürzel wie „TZ" oder „FK" zählen als
  ganzes Wort (bisher verworfen, „Einsatz" zählt nicht als TZ), Wortpaare
  wie „ZTr TZ" oder „Fachgruppe N" und Treffer im Dateinamen wiegen
  schwer – die Datei zum Zugtrupp steht damit zuerst.

## 2.1.72.0

- **STAN-Chat:** Die Frage erscheint sofort als Sprechblase, drei
  pulsierende Punkte zeigen die Arbeit des Modells, die Antwort kommt ohne
  Seitenwechsel. Ein zweiter Klick währenddessen geht ins Leere, dieselbe
  Frage kurz hintereinander bekommt die vorhandene Antwort. Passende Dateien
  gehen **ganz** an das Modell, wenn sie ins Kontextfenster passen, sonst als
  Auszüge; die Quellen tragen den Vermerk „vollständig" oder „Auszüge".
- **KI:** Neue Einstellung „Kontextfenster je Anfrage (Token)" (Vorgabe
  8192) – ohne sie nimmt Ollama nur 2048 Token und schneidet den Rest still
  ab. Größere Fenster geben dem STAN-Chat mehr Text, brauchen aber mehr
  Arbeitsspeicher.
- **STAN:** Der Volltext wird ohne Deckel gespeichert (bisher 300.000
  Zeichen); schon gekürzte Texte liest der Abruf nach dem Update neu.

## 2.1.71.0

- **STAN – Fragen an die STAN:** Chat mit dem Textmodell in Ollama unter der
  Suche. Aus der Frage werden Stichwörter, daraus die passenden Dateien und
  die Stellen um die Treffer; nur diese Auszüge bekommt das Modell, die
  Antwort nennt die Quellen [1], [2] … mit Links auf die Dateien. Verlauf
  in der Sitzung, „Verlauf leeren", Suche in der gezeigten oder in allen
  Versionen. Eigener Schalter „Fragen an die STAN" unter KI-Auswertung,
  dazu Hauptschalter und „STAN-Dokumente auswerten"; Ollama nur im eigenen
  Netz wie bisher.

## 2.1.70.1

- **Start:** Die Wanderung brach mit „Data too long for column 'hint'" ab –
  der Hinweistext zum neuen Schalter „Kontakte: Kategorie vorschlagen" war
  länger als die Spalte erlaubt. Gekürzt; eine Prüfung wacht jetzt über die
  Textlängen in seed.sql. Wer 2.1.70.0 gestartet hat: Die Aufräum-Wanderung
  095 (Schlagwortliste aus 2.1.69.0) läuft beim nächsten Start nach.

## 2.1.70.0

- **Kontakte – Kategorie-Vorschlag der KI:** Ist die KI-Auswertung
  eingeschaltet (neuer Schalter „Kontakte: Kategorie vorschlagen"),
  schlägt das Textmodell je Kontakt eine Kategorie vor – **ausschließlich
  aus der vorhandenen Auswahlliste „Kontaktkategorien"**, die es samt
  Beschreibungen mitbekommt; alles andere in der Antwort fällt weg, neue
  Kategorien legt die KI nie an, und sie setzt auch keine. Der Vorschlag
  steht im Kontakt als Haken am Feld „Kategorie" (bei Kontakten ohne
  Kategorie vorangehakt, sonst nicht) und gesammelt auf der neuen Seite
  „KI-Vorschläge" in den Kontakten mit Übernehmen/Verwerfen je Kontakt,
  „… ohne Kategorie übernehmen" und „Alle ohne Kategorie einreihen". Die
  Kontaktliste zeigt den Vorschlag neben der Kategorie und filtert „mit
  KI-Vorschlag". Neue Kontakte ohne Kategorie werden beim Anlegen
  eingereiht, bestehende per „Kategorie vorschlagen lassen"; verarbeitet
  wird über die KI-Warteschlange. An das Modell gehen Name, Organisation,
  Funktion, Ort, E-Mail-Domain, Notiz und Zusatzfelder – keine
  Rufnummern, keine Anschrift; wie bei allen KI-Funktionen nur an ein
  Ollama im eigenen Netz. Dubletten-Zusammenführung nimmt den Vorschlag mit.
- **Aufgeräumt:** Fassung 2.1.69.0 hatte dafür kurz eine eigene Liste
  „Schlagwörter (Kontakte)" angelegt. Sie ist wieder weg – samt Tabellen
  und Listeneinträgen, der Start räumt sie auf; die KI nutzt die
  vorhandenen Kategorien.

## 2.1.68.0

- **Kontakte – Dubletten:** Neue Seite „Dubletten" in den Kontakten (für
  die Leitung). Gefunden werden Kontakte mit gleicher E-Mail-Adresse,
  gleicher Rufnummer (Telefon und Mobil kreuzweise, international
  verglichen) oder gleichem Namen; dazu gleicher Nachname mit fehlendem
  Vornamen oder Initiale bei gleicher Organisation, Tippfehler im Nachnamen
  und doppelte Organisationen ohne Ansprechpartner. Groß-/Kleinschreibung,
  Umlaute und Satzzeichen spielen keine Rolle, inaktive Kontakte werden
  mitgeprüft. Jede Gruppe hat eine Stufe: *sicher*, *wahrscheinlich* oder
  *möglich* (gleiches Postfach oder gleiche Zentrale, aber anderer Name).
  **Zusammenführen** zeigt die Kontakte nebeneinander: ein Kontakt bleibt
  (vorgeschlagen wird der vollste), je Feld lässt sich der Wert wählen,
  Notizen auch untereinander; Verteiler, Termine, THW-Dienststellen,
  Anwesenheiten, Protokollempfänger, Gästelisten, Abstimmungsberichte und
  Newsletter wandern auf den verbliebenen Kontakt, die anderen werden
  gelöscht. **„Keine Dublette"** merkt sich ein Paar, es taucht nicht mehr
  auf und lässt sich unten auf der Seite wieder freigeben.

## 2.1.67.1

- **Uploads:** Grenze je Datei von 10 auf 32 MB angehoben – Vorgabe für
  neue Installationen, bestehende mit noch 10 MB werden beim Start
  umgestellt. Mehr als 32 MB lässt die Einstellung nicht zu; PHP im Add-on
  erlaubt 40 MB, der Rest ist Luft für den Rahmen der Anfrage.

## 2.1.67.0

- **Tankkarten – Import:** CSV-Import in drei Schritten (hochladen,
  Spalten zuordnen, Vorschau, importieren) wie beim Kontakt-Import.
  Spaltennamen werden deutsch und englisch erkannt, Anbieter und Status
  über die Auswahllisten, unbekannte Anbieter auf Wunsch neu angelegt,
  Fahrzeuge über Kennzeichen oder Bezeichnung (mehrere je Zelle), „Liegt
  bei" über den Namen, Daten auch als „06/2027". Vorhandene Karten
  (gleicher Anbieter, gleiche Nummer) überspringen oder überschreiben,
  Vorlage zum Ausfüllen.

## 2.1.66.1

- **Doku:** READMEs und Add-on-Beschreibung auf den Stand gebracht –
  Tanken und Verbrauch, Tankkarten mit Verbleib, Stein.APP-Zuordnung und
  Umhängen, Rollen, Auswahllisten und Einstellungen.

## 2.1.66.0

- **Tankkarten:** Verbleib statt Haken „Im Bestand" – *im Bestand*,
  *Gesperrt*, *Zurückgegeben* oder *Abgelaufen*, mit Datum („seit", leer =
  heute). Bei *Gesperrt* ist ein Grund Pflicht (verloren, gestohlen,
  Missbrauch …). Liste, Fahrzeugakte und CSV zeigen Verbleib und Grund;
  gesperrte Karten stehen rot in der Fahrzeugakte. Die Status „Gesperrt" und
  „Abgelaufen" aus der Auswahlliste wandern in den Verbleib; die Migration
  übernimmt bestehende Karten.

## 2.1.65.1

- **Stein.APP:** Der Abgleich legt keine doppelten Akten mehr an – vor dem
  Anlegen sucht er ein Fahrzeug ohne Verknüpfung mit demselben Kennzeichen,
  sonst mit derselben Bezeichnung oder demselben Funkrufnamen (Schreibweise,
  Leerzeichen und Bindestriche egal) und verknüpft es. Unter Verwaltung →
  Stein.APP lässt sich eine Verknüpfung auf ein anderes Fahrzeug
  **umhängen** oder lösen; Gelöstes wird nicht mehr von selbst neu
  angelegt, sondern bleibt zum Zuordnen stehen. Ausgemusterte Fahrzeuge
  stehen in der Liste der Verknüpften mit Hinweis.

## 2.1.65.0

- **Tankkarten:** Neues Modul, aufgebaut wie die SIM-Karten – Anbieter aus
  einer pflegbaren Auswahlliste (DKV, UTA, Shell, Aral, TotalEnergies, EnBW
  mobility+, Ladenetz, Sonstige), Kartennummer, Kundennummer, Status, Gültig
  bis, PIN verdeckt nur für die Leitung, „liegt bei" und Aufbewahrung.
  **Schaltet frei:** Kraftstoff, Laden (E-Fahrzeug) oder beides – Ladekarten
  werden genauso geführt. **Zuordnung zu Fahrzeugen** in beide Richtungen
  (eine Karte für mehrere Fahrzeuge, mehrere Karten für eines) mit Dropdown
  und „+ Hinzufügen". Warnung vor Ablauf, Filter, CSV. Eigener Abschnitt in
  der Fahrzeugakte, Modul in der Navigation, neue Einstellungen (Name,
  Einleitung, Sichtbarkeit, Vorwarnung).
- **Tanken:** Je Tankung lässt sich die benutzte Tankkarte wählen (Karten
  des Fahrzeugs zuerst, die letzte vorbelegt). Neue Art **Strom** in kWh für
  E-Fahrzeuge, getrennt gerechnet als kWh je 100 km von Vollladung zu
  Vollladung, mit eigenen Kennzahlen und Verlauf; Hybride haben beides.

## 2.1.64.0

- **Fahrzeuge – Tanken und Verbrauch:** Unterseite je Fahrzeug für
  Tankquittungen (Datum, Kilometerstand, Liter, Volltankung, Betrag
  freiwillig – mit Tankkarte fehlt er oft –, Tankstelle, Belegnummer,
  Belegfoto). Daraus der **Verbrauch je 100 km** von Volltankung zu
  Volltankung, Teiltankungen zählen zur Strecke, AdBlue getrennt. Kennzahlen,
  Verlauf je Volltankung, Werte je Jahr, Auffälligkeiten über 25 % neben dem
  Mittel, CSV. Kilometerstände werden auf Plausibilität geprüft und ziehen den
  Stand in den Stammdaten nach; alles steht im Journal. Neue Einstellung
  „Alle Mitglieder dürfen Tankungen erfassen" (an), fremde Einträge ändert nur
  die Leitung. Die Fahrzeugakte zeigt die letzten fünf Tankungen.

## 2.1.63.0

- **Budget:** Geplante Ausgaben und erwartete Einnahmen fallen jetzt auf –
  eigenes gestreiftes Kennzeichen statt des blassen Umrisses und die ganze
  Zeile hinterlegt, in der Liste der Ausgaben und Einnahmen (Tabelle und
  Handy-Karten), unter „Buchungen ohne Zahlung" der Übersicht sowie in den
  Buchungen von Fahrzeug, Wunsch und Bestellung. Bei Einnahmen heißt das
  Kennzeichen „erwartet", so wie die Stufe im Filter.

## 2.1.62.2

- **Doku:** README mit eigenem Abschnitt „Newsletter" samt dem Hinweis
  „Nur für interne Newsletter"; E-Mail-Versand, automatische Abrufe und
  Einstellungen auf den Stand gebracht (Getränke, Protokoll, Newsletter).
  Add-on- und GitHub-Beschreibung nennen die neuen Module.

## 2.1.62.1

- **Newsletter:** Hinweis „Nur für interne Newsletter – E-Mail-Adressen nur
  mit Zustimmung verwenden, rechtliche Voraussetzungen beachten" in der
  Liste, beim Bearbeiten vor den Empfängern und auf der Seite des
  Newsletters vor dem Versand; auch in der Dokumentation.

## 2.1.62.0

- **Neues Modul Newsletter:** hochgeladene PDF-Newsletter an Kontakte,
  Verteiler und freie Adressen verschicken – sofort oder zu einem
  Zeitpunkt, in Portionen je Abruf, mit Fortschritt und Fehlern je
  Empfänger. Betreff und Text bis zum Versand änderbar, Probe an die eigene
  Adresse. Jede Mail trägt einen Abmeldelink über den Connector (Verwendung
  „Newsletter", Connector 1.8.0); wer sich abmeldet, landet auf der
  Sperrliste, die nur Prüfsummen der Adressen speichert. Die KI fasst das
  PDF für die Verwaltung zusammen. Liste mit 50 je Seite.

## 2.1.61.2

- **Protokoll als PDF:** Trennlinien zwischen den Themen sowie vor den
  Aufgaben und den Notizen – wie die Kästen der Druckansicht.

## 2.1.61.1

- **Protokoll als PDF:** Im Add-on brach die Erzeugung mit „undefined function
  iconv" ab – die Erweiterung ist dort nicht installiert. Die
  Zeichenumwandlung läuft jetzt über mbstring, das immer da ist; Zahlen im
  PDF werden unabhängig von der Systemsprache geschrieben.

## 2.1.61.0

- **Blättern in allen langen Listen:** vergangene Veranstaltungen (bisher
  bei 50 abgeschnitten), Themenarchiv (bisher bei 300), Fahrzeugjournal
  (bisher 100 mit „alle anzeigen"), Buchungen, Aufgaben, Wünsche – je 50 je
  Seite, Filter bleiben beim Blättern erhalten, Summen und Kacheln zählen
  weiter alle Treffer. Das Protokoll der Verwaltung blättert mit 100 je
  Seite direkt in der Datenbank statt bei 300 Einträgen aufzuhören.

## 2.1.60.1

- **Kontakte:** Die Liste blättert seitenweise, 50 je Seite, mit Suche und
  Filtern in den Links. Zahlen und die Adressliste zum Kopieren zählen
  weiter alle gefundenen Kontakte.
- **Besprechungen:** Anstehende und zurückliegende blättern getrennt, je 20
  je Seite; zurückliegende sind nicht mehr auf 50 begrenzt.

## 2.1.60.0

- **Besprechungen: Protokoll per E-Mail als PDF.** Beim Bearbeiten lassen
  sich Empfänger aus dem Kontaktmodul eintragen – einzelne Kontakte mit
  E-Mail-Adresse oder ganze Verteiler, deren Mitglieder jeweils eine eigene
  Nachricht bekommen. Das PDF erzeugt OV-Multitool selbst (Eckdaten,
  Anwesenheit, TOPs mit Ergebnis und Anmerkungen, Aufgaben, Notizen,
  Seitenzahlen); „Protokoll als PDF" zeigt es, „PDF herunterladen" speichert
  es. Betreff und Text sind vorbelegt und änderbar, der letzte Versand wird
  an der Besprechung vermerkt. Der E-Mail-Versand kann jetzt Anhänge.

## 2.1.59.1

- **Kalender:** Am Tag der Zeitumstellung rutschte das Monatsraster um
  einen Tag – der 25. Oktober 2026 stand doppelt, der 27. unter Mittwoch.
  Tage werden jetzt als Kalendertage gezählt statt mit 24 Stunden; das gilt
  auch für Wochenanfang, mehrtägige Einträge, Feiertage und den Blick der
  Besprechungen.

## 2.1.59.0

- **Getränke:** je Getränk die Zahl der Flaschen im Gebinde und die
  Flaschenart (PET 0,5 l, Glas 0,7 l …); steht in Übersicht, Lager,
  Bestellung, Bestell-Mail und auf der Meldeseite des Connectors.
- **Getränke:** Betreff und Text der Bestell-Mail sind vor dem Versand
  bearbeitbar – mit *Text speichern*, *Vorlage neu erzeugen* und dem
  Versand direkt aus dem Formular. Geändert wird der Text nur am Entwurf;
  wer die Positionen ändert, bekommt ihn aus der Vorlage neu.

## 2.1.58.1

- **Getränke:** Absender lassen sich aus den THW-Kontakten übernehmen – die
  Dienststelle wählen, Name, Anschrift, E-Mail und Telefon sind vorbelegt.

## 2.1.58.0

- **Getränke: Absender der Bestellung.** Ortsverband, Helferverein oder
  Regionalstelle lassen sich als Absender mit Rechnungsanschrift, E-Mail und
  Telefon anlegen und je Bestellung wählen. Die Bestell-Mail nennt den
  Absender unter „Besteller und Rechnungsempfänger" und in der Unterschrift,
  der Betreff trägt seinen Namen; Übersicht und Bestellung zeigen ihn.

## 2.1.57.1

- **Getränke:** Lieferanten haben jetzt Straße und Hausnummer, PLZ und Ort;
  die Anschrift steht in der Übersicht und am Kopf der Bestellung.

## 2.1.57.0

- **Neues Modul Getränke:** Lieferanten und Getränkearten (Wasser, Schorle,
  Cola-Mix) mit Gebinde, Preis und Mindestbestand; Lager je Stell- und
  Lagerplatz mit Zugang, Abgang und Inventur; „ist leer" oder „wird knapp"
  per QR-Code am Regal über den Connector (Verwendung „Getränke", Connector
  1.7.0); Bedarf je Lieferant aus Meldungen und Mindestbestand; Bestellung
  als Entwurf, nach dem Prüfen per E-Mail an den Lieferanten; Lieferung als
  Zugang ins Lager; Rechnung als Ausgabe ins Budget, verknüpft mit der
  Bestellung. Einstellungsgruppe „Getränke" mit Lieferadresse und
  Hinweistext für die Bestell-Mail.

## 2.1.56.1

- **README:** eigene Abschnitte zu Abstimmungen und E-Mail-Versand, der
  Connector-Abschnitt nennt die Abstimmungen, die KI-Zusammenfassung der
  Berichte und die neuen Einstellungen sind aufgeführt.

## 2.1.56.0

- **Abstimmungen:** Die Empfänger des Berichts werden wie überall sonst
  gewählt – Dropdown mit Suchfeld und „+ Hinzufügen", die Gewählten als Liste
  mit Mülleimer. Ohne JavaScript nimmt Speichern den Eintrag aus dem
  Dropdown mit.

## 2.1.55.0

- **Abstimmungen: mehrere Empfänger je Bericht.** Statt eines Kontakts
  lassen sich beliebig viele Kontakte mit E-Mail-Adresse wählen; jeder
  bekommt eine eigene Nachricht, die KI-Zusammenfassung wird einmal geholt.
  Scheitert ein Empfänger, gehen die anderen trotzdem hinaus und der Fehler
  steht in der Meldung. Der bisher eingetragene Kontakt wird übernommen.

## 2.1.54.0

- **E-Mail-Versand:** neue Einstellungsgruppe „E-Mail" (SMTP-Server, Port,
  STARTTLS/SSL, Benutzer, Passwort, Absender) und eine Verwaltungsseite
  „E-Mail" mit Zustand und Testnachricht. OV-Multitool spricht den Server
  selbst an, ohne Mailserver im Add-on.
- **Abstimmungen: Ergebnis per E-Mail.** Je Abstimmung ein Kontakt und ein
  Rhythmus – täglich, wöchentlich oder nur am Ende. Zwischenstände gehen ab
  einer einstellbaren Uhrzeit, das Ergebnis, sobald nach dem Ende die letzten
  Antworten abgeholt sind. Auf Wunsch fasst die KI (Ollama, wenn
  eingeschaltet) die Ergebnisse oben im Bericht zusammen, ohne Gewähr; fällt
  sie aus, geht der Bericht ohne sie. Knopf „jetzt senden" auf der Seite der
  Abstimmung.
- **Abstimmungen:** deutlicherer Hinweis im Entwurf, dass der Link erst nach
  dem Freigeben geht. Connector 1.6.1: bei einer einzigen Seite kein
  Fortschrittsbalken mehr.

## 2.1.53.0

- **Neues Modul Abstimmungen:** Umfragen mit einer oder mehreren Seiten werden
  in der Oberfläche zusammengeklickt (Auswahl, Ankreuzen, Ja/Nein, Skala,
  Freitext, Hinweistexte, Pflichtfragen) und über den Connector ins Netz
  gestellt. QR-Code zum Scannen und Drucken, Link und QR-Bild zum
  Weitergeben, der Code auch zum Eintippen auf der Startseite des
  Connectors. Jede Abstimmung hat ein Zeitfenster; außerhalb nimmt die Seite
  nichts an. Die Antworten werden im Browser verschlüsselt, liegen beim
  Connector nur als Geheimtext und werden beim Abholen dort gelöscht.
  Auswertung je Frage mit Balken, Durchschnitt und CSV; Antworten und
  Abstimmung lassen sich löschen. Connector-Fassung 1.6.0 (Verwendung
  „Abstimmungen" in der Verwaltung ankreuzen und die Dateien auf dem
  Webserver erneuern).

## 2.1.52.0

- **Nebenkosten-Hochrechnung aus den Zählern:** Die fehlenden Monate bis
  zum Jahresende werden jetzt mit dem gleichen Monat des Vorjahres gefüllt
  statt mit dem Durchschnitt – Heizung im Winter, Wasser im Sommer. Die
  Tabelle zeigt das Vorjahr als Summe und Durchschnitt je Zähler. Ein Knopf
  direkt auf der Hochrechnungsseite nimmt die Zähler aus der Hochrechnung
  oder wieder hinein, je Jahr gemerkt.

## 2.1.51.1

- Sicherheitshinweis zu PHP2Shell (CVE-2026-109618/-109619) in beiden
  README-Dateien: Lage, Maßnahmen des Add-ons, was Betreiber tun müssen.

## 2.1.51.0

- **PHP2Shell (CVE-2026-109618, CVE-2026-109619):** Das Add-on prüft beim
  Bauen die PHP-Fassung gegen die gepatchten (8.5.12/8.4.27/8.3.36/8.2.35),
  lädt bei Bedarf das Paket aus Alpine edge und warnt sonst; die Verwaltung
  zeigt die laufende Fassung mit Urteil. Bis ein gepatchtes PHP da ist,
  greifen die vom PHP-Projekt empfohlenen Maßnahmen: kein
  Sitzungs-Upload-Fortschritt, keine Backtraces, keine PHP-Speichergrenze,
  Anfragen auf 48 MB begrenzt (Uploads laufen ohnehin in 8-MB-Stücken), ein
  FPM-Worker je Anfrage. „Ist der Connector sauber?" schlägt Alarm, wenn der
  Connector auf einem verwundbaren PHP läuft.

## 2.1.50.4

- **Wiederkehrende Serien sauberer:** Zusammengefasst wird jetzt über
  Lieferant und Kategorie, so dass jährliche Rechnungen mit wechselndem
  Namen („Nebenkostenabrechnung 2025", „Nebenkosten 2026") eine Serie sind
  statt zwei. Serien, die nur aus geplanten Buchungen bestehen und nie
  bezahlt wurden, schätzen nichts mehr – ihr Betrag zählt bei der Planung,
  nicht doppelt.

## 2.1.50.3

- **Hochrechnung zieht Geplantes ab:** Geplante Buchungen und Veranstaltungen
  gehören jetzt in die Hochrechnung aufs Jahresende und werden vom
  Verfügbaren abgezogen – vorher standen sie nur als Nebensatz daneben.
  Geplante Buchungen einer wiederkehrenden Serie zählen dabei nur einmal:
  als Planung, nicht noch einmal als Schätzung.

## 2.1.50.2

- **Hochrechnung entschärft:** Der Monatsdurchschnitt je Kategorie ist jetzt
  das bisher Gebuchte geteilt durch die vergangenen Monate des Jahres –
  vorher zählte nur das Zwölf-Monats-Fenster, und wer alles in einem Monat
  gebucht hatte, bekam diesen Monat mal Restmonate obendrauf. Kategorien
  mit Buchungen in weniger als drei Monaten werden nicht mehr hochgerechnet;
  die Spalte „Ø je Monat" nennt die Grundlage.

## 2.1.50.1

- Hochrechnung: Die Kategorien hießen „Kategorie #281", weil die falsche
  Auswahlliste gelesen wurde – jetzt die Ausgabenkategorien mit Namen und
  Farbe.

## 2.1.50.0

- **Wiederkehrende Rechnung an der Ausgabe:** neues Feld „Wiederkehrende
  Rechnung" (monatlich, vierteljährlich, jährlich; Vorgabe einmalig). Die
  Hochrechnung führt solche Buchungen als Serien mit dem zuletzt gebuchten
  Betrag weiter und zeigt, was noch offen ist; der Kategorie-Durchschnitt
  gilt nur noch für die übrigen, einmaligen Ausgaben. Die Ausgabenliste
  kennzeichnet wiederkehrende Rechnungen mit „↻".

## 2.1.49.0

- **Hochrechnung aufs Jahresende:** neuer Reiter im Budget. Je Kategorie der
  Durchschnitt der letzten zwölf vollen Monate (Tanken schwankt, zählt
  gemittelt), wahlweise ein fester Betrag je Monat (Telefon) oder „nicht
  hochrechnen" (einmalige Anschaffungen); Verlauf als regelmäßig/schwankend
  mit Vorschlag. Energie und Wasser kommen aus den Zählern dazu, Einspeisung
  als Erlös. Unterm Strich: voraussichtlich frei oder überzogen, auch nach
  den geplanten Vorhaben – die Budgetübersicht zeigt die Zeile mit.

## 2.1.48.2

- **Stempel überall:** auch auf den Fahrzeugkarten der Startseite, auf dem
  Titelbild in der Fahrzeugakte (groß) und als kleine Marke neben dem Namen
  in der Fahrzeugliste – in denselben Farben wie auf den Kacheln.

## 2.1.48.1

- **Startseite zeigt nur noch aktuelle Fahrzeuge:** „Fahrzeuge jetzt und
  diese Woche verplant" lässt Termine weg, die schon zu Ende sind, und
  beginnt beim heutigen Tag statt am Montag. Vergangene Verplanungen stehen
  weiter in der Fahrzeugakte und im Kalender.

## 2.1.48.0

- **Mehr Stempel auf den Fahrzeugkacheln:** neben „Nicht einsatzbereit",
  „In Wartung" und „Ausgemustert" jetzt auch „Bedingt einsatzbereit" (gelb)
  und „Im Einsatz" (blau) – letzteres auch, wenn Divera den Funkstatus 3, 4,
  7 oder 8 meldet. Gilt auf der Fahrzeugübersicht, der Startseite, der
  Standortübersicht und im Hallenplan.

## 2.1.47.1

- **QR-Standortmeldung gegen Divera geschützt:** Bisher überschrieb der
  nächste Divera-Abruf (Vorgabe: bei jedem Funkstatus-Abruf) eine gerade
  per QR-Code gemeldete oder von Hand gesetzte Position mit Diveras oft
  älterem Standort – die Meldung war nach Minuten wieder weg, und die
  Parkerkennung kam nie auf ihre 60 Minuten. Jetzt bleibt eine solche
  Position 12 Stunden geschützt (Einstellung „QR- und Handposition
  schützen", 0 = wie bisher). Die Fahrzeugakte nennt die Quelle der Position
  („per QR-Code gemeldet", „aus Divera", „von Hand gesetzt").
- **Verworfene Connector-Meldungen im Protokoll:** unbekannter Zugang,
  nicht entschlüsselbar oder Uhr des Handys falsch stehen jetzt mit Grund
  unter Verwaltung → Protokoll statt stumm verloren zu gehen.

## 2.1.47.0

- **STAN durchsuchbar:** Suchfeld auf der STAN-Seite über Dateiname, Ordner
  und Inhalt – der minütliche Abruf liest PDFs (pdftotext), Office- und
  Textdateien ein und trägt den Volltext nach. Treffer zeigen Fundort und
  einen Ausschnitt; wahlweise in der gezeigten oder in allen Versionen.
- **STAN mit KI katalogisiert:** Ist die KI-Auswertung an (neuer Schalter
  „STAN-Dokumente auswerten"), bekommt jedes Dokument Zusammenfassung und
  Schlagwörter, sichtbar unter der Datei, in der STAN-Suche und in der
  allgemeinen Dateisuche.

## 2.1.46.2

- **STAN-Upload:** Der Fehlerfänger der Stück-Schnittstelle machte auch
  unterdrückte Warnungen zu Fehlern („unlink … No such file or directory")
  und brach damit gleich beim ersten Stück ab. Behoben.

## 2.1.46.1

- **STAN-Upload im Add-on repariert:** Das Aufräumen alter Stücke nutzte ein
  Glob-Muster, das es auf Alpine Linux nicht gibt – daher „HTTP 500" beim
  stückweisen Upload. Fehler der Stück-Schnittstelle kommen jetzt als
  lesbare Meldung im Browser an.

## 2.1.46.0

- **STAN-Pakete über die Home-Assistant-Oberfläche:** Die Oberfläche lässt
  nur 16 MB je Anfrage durch („Maximum request body size 16777216
  exceeded"). Der Browser überträgt Pakete und nachgereichte Dateien jetzt
  in Stücken von 8 MB mit Fortschrittsanzeige, die Anwendung setzt sie
  zusammen; liegengebliebene Stücke werden nach einem Tag weggeräumt.

## 2.1.45.1

- **Große STAN-Pakete:** eigene Grenze „STAN-Paket höchstens … MB" (Vorgabe
  1024 MB) statt der 10-MB-Grenze der Anlagen; das Add-on lässt jetzt bis
  2 GB je Upload durch und wartet bis 15 Minuten auf große Dateien;
  ausgepackt bis 4 GB je Paket.

## 2.1.45.0

- **Neuer Reiter STAN:** Die Stärke- und Ausstattungsnachweisung als
  Dokumentenpaket. Ein ZIP mit allen PDFs hochladen – jedes Paket wird eine
  neue Version (1, 2, 3 …), die Dateien werden ausgepackt und einzeln
  gezeigt, nach Ordnern gruppiert; das ZIP bleibt zum Herunterladen liegen.
  Ältere Versionen bleiben erhalten und lassen sich durchblättern, einzelne
  Dateien lassen sich nachreichen oder entfernen, eine Version samt Paket
  löschen. Systemdateien und fremde Dateiarten im ZIP werden übergangen.

## 2.1.44.0

- **Zentrale Rufnummern bei den THW-Kontakten:** Ein Funktionspostfach kann
  jetzt eine E-Mail-Adresse, eine zentrale Rufnummer oder beides tragen
  (etwa „Zentrale" der Regionalstelle). Rufnummern werden international
  gespeichert, sind in Tabelle und Chips mit einem Tipp wählbar, die Suche
  findet sie.

## 2.1.43.0

- **Zählerstände seitenweise:** Die Liste der Stände auf der Zählerseite zeigt
  50 je Seite, neueste zuerst, mit Blätterer („‹ Neuer", Seitenzahlen,
  „Älter ›") – bei stündlichen Ständen aus Home Assistant wurde sie sonst
  endlos. Der Blätterer ist ein Baustein für weitere lange Listen.

## 2.1.42.0

- **Besprechung in der Unterkunft, online oder außer Haus:** neue Auswahl
  „Wo" im Formular. Online mit Link (Webex, Teams, Jitsi) – die
  Besprechungsseite zeigt „Jetzt beitreten", der Ausdruck den Link. Außer
  Haus mit Anschrift im Feld „Ort" – die Seite zeigt „Navigation starten"
  (Google Maps, Apple Karten, Karten-App) und, wenn eingeschaltet, die
  Entfernung ab der Unterkunft. Liste und Kalender kennzeichnen 💻 und 📍.

## 2.1.41.0

- **Besprechungen über mehrere Tage:** neues Feld „Ende am" für Klausur,
  Lehrgang oder Wochenende; Liste, Seite, Ausdruck und Kalender zeigen den
  Zeitraum.
- **Fahrzeuge an Besprechungen:** dieselbe Auswahl wie an Terminen und
  Veranstaltungen, mit Anhänger-Automatik und Warnung vor Doppelbuchungen in
  alle Richtungen (Termin, Veranstaltung, Besprechung). Fahrzeugakte und
  Startseite zeigen Besprechungen als Verplanung, der Kalender nennt die
  Fahrzeuge am Eintrag.
- **Externe Teilnehmer an Besprechungen:** im Formular Kontakte wählen – sie
  stehen dann auf der Anwesenheitsliste, abgewählte verschwinden von ihr.

## 2.1.40.0

- **Fahrzeuge an Veranstaltungen:** Im Veranstaltungsformular lassen sich
  Fahrzeuge wie am Termin zuordnen (Autos und LKW, Anhänger, Geräte; Boote
  bringen ihren Anhänger mit). Doppelbuchungen mit Terminen und anderen
  Veranstaltungen werden markiert und beim Speichern gemeldet – in beide
  Richtungen. Die Veranstaltungsseite zeigt die Fahrzeuge, die Fahrzeugakte
  ihre Veranstaltungen, die Startseite zählt sie bei den in der Woche
  verplanten Fahrzeugen mit, der Kalender nennt sie am Eintrag.

## 2.1.39.0

- **Entfernungen (!! TEST !!):** Luftlinie und Fahrstrecke von der
  Unterkunft zu Terminen (neben „Navigation starten"), THW-Dienststellen
  (hinter der Anschrift) und Veranstaltungen (unter dem Ort). Adressen
  übersetzt Nominatim (OpenStreetMap), Strecken rechnet der öffentliche
  OSRM-Demoserver – beides ohne Gewähr, deshalb überall als Test
  gekennzeichnet und standardmäßig aus. Warteschlange mit langen Pausen:
  genau eine Anfrage je Abruf, Vorgabe alle 120 Sekunden; jede Adresse und
  jede Strecke wird nur einmal angefragt und dann gemerkt. Verwaltungsseite
  mit Ausgangspunkt (Platz mit GPS-Koordinaten), Zählern, Fehlerliste und
  „Dienststellen vormerken".

## 2.1.38.2

- **Schlafender Ollama-Rechner verbraucht keine Versuche mehr:** Kommt keine
  Verbindung zustande, geht der Auftrag unverbraucht zurück, die
  Warteschlange ruht zehn Minuten und probiert es dann wieder; die
  Verwaltungsseite zeigt die Ruhe an, „Jetzt abarbeiten" übergeht sie.
  Zeitüberschreitung beim Rechnen und fehlende Verbindung sind jetzt
  getrennte Meldungen.

## 2.1.38.1

- **Bilder besser beschrieben:** eigener Prompt für das Vision-Modell (nur,
  was zu sehen ist – keine Sätze über Fehlendes), Antwortlänge begrenzt und
  Wiederholungsschleifen gebremst („token repeat limit reached"),
  Satzfetzen aus vier und mehr Wörtern sind keine Schlagwörter mehr.
  Neuer Knopf „Alles neu auswerten" für den Modellwechsel.

## 2.1.38.0

- **KI-Auswertung nach dem ersten Lauf nachgeschärft:** Bilder werden ohne
  eingetragenes Vision-Modell gar nicht erst eingereiht (auch nicht beim
  Nachholen); dauerhafte Gründe – kein Vision-Modell, Dateiart nicht lesbar,
  Datei fehlt – werden nicht dreimal wiederholt. Die Verwaltungsseite zählt,
  woran es scheitert. Schlagwörter ohne Daten, Nummern und Beträge – die
  gehören in die Zusammenfassung.

## 2.1.37.2

- README des Repositories auf den Stand der Anwendung gebracht: alle Module, Anbindungen, KI-Auswertung, Sicherheit, Rollen, Verzeichnisse; Beschreibung und Themen auf GitHub gesetzt.

## 2.1.37.1

- Prüfung der KI-Adressregel unabhängig von der PHP-Fassung; Dateisuche ohne Warnung, wenn eine Datei kein Datum hat.

## 2.1.37.0

- **KI-Auswertung der Dateien (Ollama):** Ein Ollama im eigenen Netz fasst
  hochgeladene Dokumente und Fotos zusammen und vergibt Schlagwörter – in
  der Fahrzeugakte und an Aufträgen, an Veranstaltungen, Terminen und
  Plätzen. Unter der Datei stehen Zusammenfassung und Schlagwort-Chips;
  die neue Dateisuche findet über alle Ablagen hinweg. Wer die Datei
  bearbeiten darf, kann die Auswertung anpassen, neu anstoßen oder
  entfernen. **Standardmäßig aus und jederzeit abschaltbar** – Hauptschalter
  und ein Schalter je Ablage; aus heißt: nichts wird eingereiht, keine
  Verbindung, nichts verändert. Nur Adressen im eigenen Netz werden
  angenommen. Verwaltungsseite mit Verbindungstest, Warteschlange,
  Fehlerliste und „Vorhandene Dateien nachholen". PDFs über pdftotext
  (neu im Add-on), Office-Dateien direkt, Bilder und gescannte PDFs über
  ein optionales Vision-Modell.

## 2.1.36.0

- **Boote auf Anhängern:** Fahrzeuge haben ein Trägerfahrzeug („Steht auf
  / wird gezogen von") und es gibt die Fahrzeugart „Boot". Das Boot zeigt
  Kennzeichen und Stellplatz seines Anhängers mit, der Anhänger seine
  Ladung; die Suche nach dem Kennzeichen findet beides. Wer das Boot in
  einen Termin einplant, bekommt den Anhänger automatisch mit eingeplant,
  damit die Doppelbuchungswarnung auch für ihn gilt.

## 2.1.35.0

- **Navigation vom Termin aus:** Die Terminseite hat den Knopf „Navigation
  starten", der das Ziel ans Navi des Handys gibt – GPS-Koordinaten des
  Platzes, sonst der freie Ort, sonst die Anschrift der THW-Dienststelle.
  Links für Google Maps, Apple Karten und die Karten-App unter Android.

## 2.1.34.0

- **Terminseite:** Ein Klick auf einen Termin im Kalender, auf der
  Startseite, in der Fahrzeugakte oder am Auftrag öffnet zuerst eine
  Zusammenfassung – Wann, Wo, Für wen, Beschreibung und nur die
  Abschnitte, an denen etwas hängt. „Drucken / PDF" liefert eine
  Druckfassung des einzelnen Termins, „Bearbeiten" führt zum vollständigen
  Formular, das nach dem Speichern zur Terminseite zurückkehrt.

## 2.1.33.0

- **Kontakte an THW-Dienststellen:** Ansprechpartner aus dem Kontaktmodul
  lassen sich einer Dienststelle zuordnen – im Formular der Dienststelle
  oder im Kontakt selbst, beide Richtungen pflegen dieselbe Zuordnung. Die
  THW-Kontakte zeigen die Personen als Chips an der Dienststelle, die
  Kontaktliste die Dienststellen am Kontakt (nur mit Kontaktrecht).

## 2.1.32.0

- **Termine mit THW-Dienststellen:** Unter „THW-Dienststellen" lassen sich
  beteiligte Dienststellen an einen Termin hängen – in oder mit welchem
  Ortsverband, welcher Regionalstelle er stattfindet, auch mehrere. Die
  Auswahl kennt Gruppen nach Art und das Suchfeld; Kalender und Startseite
  zeigen die Dienststellen mit ⛑ am Eintrag.

## 2.1.31.0

- **THW-Kontakte:** Neuer Menüpunkt. Dienststellen als Baum – THW-Leitung,
  Landesverband, Regionalstelle, Ortsverbände, sonstige – mit Kürzel,
  Anschrift, Telefon, E-Mail und Website. Davon getrennt die
  Funktionspostfächer: Bezeichnung, Adresse, wofür sie da sind, zugehörige
  Dienststelle und die Erreichbarkeit über das offizielle Netz und/oder
  das Behördennetz. Suche über beides; Pflege durch die Leitung, sichtbar
  für alle. Der Menüname ist einstellbar.

## 2.1.30.1

- Prüfung des zweiten Faktors zeitfest gemacht: Sie kippte, wenn das
  30-Sekunden-Fenster während des Laufs wechselte. Keine Änderung an der
  Anwendung.

## 2.1.30.0

- **Transportkapazität:** Fahrzeuge haben Sitzplätze (Personen samt Fahrer)
  und maximale Zuladung in kg – in Formular, Akte und im Fahrzeug-Dropdown
  des Terminformulars.
- **Kapazitätsliste** (Knopf in der Fahrzeugliste): alle Fahrzeuge mit
  beiden Werten, filterbar nach Art, Fachgruppe, Status, Suche und
  Mindestwerten, sortierbar; Summe der Auswahl oben und unten.

## 2.1.29.0

- **Suchfeld in den Auswahllisten:** Plätze, Fahrzeuge, Aufträge,
  Fachgruppen und Kontakte lassen sich durch Tippen filtern; bei genau
  einem Treffer ist er schon gewählt, Eingabetaste fügt ihn hinzu.
- **Kontakte am Termin:** Ansprechpartner, Referenten oder Gäste aus dem
  Kontaktmodul hängen am Termin, mit Telefon und E-Mail zum direkten
  Anrufen. Kalender und Startseite nennen sie mit 👤 – nur für Personen,
  die Kontakte sehen dürfen.

## 2.1.28.1

- **Dateien direkt im Terminformular:** Der Abschnitt „Dateien" steckt jetzt
  im Formular selbst, auch beim Anlegen eines neuen Termins. Ausgewählte
  Dateien werden beim Eintragen bzw. Speichern mit abgelegt; vorhandene
  stehen als Liste mit Mülleimer darüber.

## 2.1.28.0

- **Werkstatttermine:** Termine und Instandsetzungsaufträge sind
  verknüpfbar – im Terminformular über die Auswahl „Instandsetzungsaufträge",
  vom Auftrag aus über „+ Termin" (Fahrzeug, Auftrag und Werkstatt
  vorbelegt). Die Auftragsseite listet alle Werkstatttermine (vorbei oder
  geplant), Kalender, Startseite und Fahrzeugakte nennen den Auftrag am
  Termin mit 🔧.
- **Aufgaben im Kalender:** Fällige Aufgaben tragen das Symbol ☑ und den
  Zusatz „Aufgabe", damit sie sich von Terminen unterscheiden.

- **Dateien an Terminen:** Jeder gespeicherte Termin hat einen Abschnitt
  „Dateien" für Einladung, Programm oder Anfahrtsskizze (PDF, Bilder,
  erlaubte Dokumenttypen). Öffnen darf sie, wer den Termin sieht; anhängen
  und entfernen, wer ihn bearbeiten darf. Die Dateien liegen in der Ablage
  unter „termine" und wandern mit in die Sicherung.

## 2.1.26.0

- **Mehrere Fachgruppen je Termin:** Unter „Weitere Fachgruppen" lassen
  sich über Dropdown und Liste beliebig viele Fachgruppen an einen Termin
  hängen. Er gilt dann für alle: Sie sehen ihn im Kalender, Einträge nennen
  sie mit. Die Leitung darf jede Fachgruppe dazunehmen, Mitglieder ihre
  eigene.

## 2.1.25.0

- **Termin- und Veranstaltungsformular aufgeräumt:** Plätze und Fahrzeuge
  werden über ein Dropdown mit „+ Hinzufügen" gewählt, die gewählten stehen
  als Liste mit Mülleimer zum Entfernen. Fahrzeuge im Dropdown nach
  Gruppen (Autos und LKW, Anhänger, Geräte), schon belegte mit ⚠ und
  orange in der Liste. Ohne JavaScript: wählen und speichern fügt hinzu.

## 2.1.24.0

- **Startseite:** oben ein Raster „Nächste zwei Wochen" mit allen
  Einträgen je Tag (Feiertage, Termine, Besprechungen, Veranstaltungen,
  Fristen), darunter „Fahrzeuge diese Woche verplant" als Karten mit
  Bild, deutlich sichtbarer als bisher.
- **Doppelbuchungen:** Steckt ein Fahrzeug zur selben Zeit in zwei
  Terminen, sind Karte und Termine rot und eine Warnung steht darüber. Im
  Terminformular sind Fahrzeuge, die zur gewählten Zeit schon verplant
  sind, orange mit dem Namen des anderen Termins; beim Speichern warnt
  die Seite, speichert aber.
- **Terminformular:** Fahrzeuge in drei Blöcken – Autos und LKW, Anhänger,
  Geräte – nach der Fahrzeugart.

## 2.1.23.0

- **Mehrere Standorte je Termin und Veranstaltung:** Statt eines einzelnen
  Platzes lassen sich mehrere anhaken – Gute Stube, Küche und
  Schulungsraum zugleich. Termin- und Veranstaltungsformular zeigen die
  Plätze als Haken mit ihrem Pfad, Kalender, Listen und Seiten nennen sie
  zusammen mit dem freien Ort. Die Platzseite in der Standortübersicht
  zeigt unter „Belegung" die Termine und Veranstaltungen der nächsten 60
  Tage. Der einzelne Platz aus 2.1.22.0 wird beim Update übernommen.

## 2.1.22.0

- **Termine mit Fahrzeugen und Standort:** Jeder Termin kann Fahrzeuge
  haben, einen Standort aus den Stell- und Lagerplätzen und einen freien
  Ort. Kalender und Startseite zeigen die Fahrzeuge am Eintrag, die
  Fahrzeugakte ihre Termine der nächsten zwölf Monate („+ Termin" hakt das
  Fahrzeug gleich an), und die Startseite listet, welche Fahrzeuge diese
  Woche in Terminen verplant sind – je Fahrzeug mit Tag, Uhrzeit, Titel
  und Ort.

## 2.1.21.1

- **Auslagen in Stufen:** von Helfer ausgelegt → an die Regionalstelle
  weitergegeben (Datum der Helferauszahlung) → Helfer hat sein Geld
  bekommen. Plaketten in orange und blau, Filter je Stufe, der Hinweis in
  der Ausgabenliste nennt, was noch nicht weitergegeben ist und was bei der
  Regionalstelle liegt. CSV mit Spalte „Weitergegeben am".

## 2.1.21.0

- **Auslagen von Helfern:** An jeder Ausgabe lässt sich eintragen, welcher
  Helfer das Geld vorgestreckt hat (aus den Zugängen oder als freier Name)
  und wann der OV erstattet hat. Offene Auslagen stehen oben in der
  Ausgabenliste mit Summe je Helfer, jede Buchung trägt eine Plakette, der
  Filter „Auslagen" zeigt offene oder erstattete. Auch im CSV-Export.

## 2.1.20.0

- **Objektkonten:** Neue Sicht im Budget. Ein Objektkonto (Nummer, Name,
  Farbe) fasst mehrere Ausgaben- oder Einnahmekategorien zusammen – etwa
  Getränke und Lebensmittel auf Verpflegung. Die Statistik nach Kategorien
  bleibt, der neue Reiter „Objektkonten" wertet je Haushaltsjahr nach Konto
  aus: Ausgaben, Einnahmen, Anteile, aufklappbar die Posten je Kategorie,
  „Ohne Objektkonto" für den Rest. Pflegen unter Budget → Objektkonten →
  „Objektkonten pflegen" (Leitung).

## 2.1.19.1

- **Neuinstallation repariert:** Seit 2.1.3.0 ließ sich das Schema auf einer
  frischen Datenbank nicht einspielen („Foreign key constraint is
  incorrectly formed"), weil `tp_links` und `expense_links` auf Tabellen
  verwiesen, die erst weiter unten angelegt wurden. Bestehende Anlagen
  waren nicht betroffen – dort kamen die Tabellen aus der Wanderung. Die
  Blöcke stehen jetzt an der richtigen Stelle, das Schema schaltet die
  Fremdschlüsselprüfung beim Einspielen aus, eine Prüfung wacht darüber.
- **Sicherung geprüft:** Ein echter Rundlauf gegen MariaDB 11.4 (Sichern,
  alles kaputt machen, Wiederherstellen, Prüfsummen vergleichen) bestätigt:
  alle 55 Tabellen, alle Zeilen, alle Dateien und auch Sonderzeichen,
  Nullbytes und AUTO_INCREMENT kommen identisch zurück. Das Skript liegt als
  `tests/rundlauf_sicherung.php` bei.

## 2.1.19.0

- **Speicherplatz in der Verwaltung:** Größe der Datenbank, der Dateiablage
  und der Festplatte darunter mit Belegungsbalken; rot, wenn es knapp wird.
  „Einzelheiten" zeigt die Ablage nach Ordnern und die größten Tabellen.

## 2.1.18.0

- **Hallenplan:** Ein Bild der Halle, des Hofs oder des Stockwerks wird in
  der Verwaltung „Als Plan" gewählt; per Klick im Plan werden die
  Unterplätze darauf verortet. Die Standortübersicht zeigt den Plan mit
  jedem Fahrzeug an seinem Stellplatz – Bild, Name, Statusfarbe, Stempel –
  und leeren Plätzen als Markierung. Klick führt zur Akte bzw. zum Platz.

## 2.1.17.0

- **Kosten je Bereich:** Neue Seite im Verbrauchsmodul. Verbrauch und
  Kosten für Strom, Gas und Wasser entlang der Stell- und Lagerplätze –
  Gebäude, Hallen, Stockwerke, Räume – aus den Zählern, die dafür zuständig
  sind. Je Bereich „davon in Teilbereichen gemessen" und „nicht weiter
  aufgeteilt", dazu der Anteil am Bereich des Hauptzählers. Zähler ohne
  Bereich werden gesondert aufgeführt.
- Die Standortübersicht zeigt je Platz Energie und Kosten des laufenden
  Jahres, bei Plätzen ohne eigenen Zähler die des Gebäudes.

## 2.1.16.1

- **Verbrauchsprofil bei jungen Zählern:** Nach drei Tagen stündlicher Stände
  zeigte das Wochenprofil Montag bis Sonntag mit „0,0" für Tage ohne Daten
  und kürte einen „stärksten" und „schwächsten" Wochentag. Jetzt stehen
  Wochentage ohne Stand als „–", das Wochenprofil gilt erst, wenn jeder
  Wochentag einmal vorkam, und die Seite nennt die fehlenden Tage.
- Die Grundlage heißt nun „70 Stände über 2,9 Tage" statt „69 Abschnitte",
  damit es nicht mit der Tabelle „Abschnitte" (von Ablesetag zu Ablesetag)
  verwechselt wird.

## 2.1.16.0

- **Unterzähler: Zeiträume sichtbar.** Die Aufteilung auf Unterzähler zeigt
  je Zeile den abgedeckten Zeitraum. Beginnt ein Unterzähler später oder
  endet er früher als der Hauptzähler, warnt die Seite deutlich, markiert
  die Zeilen mit ⚠ und zeigt den Anteil „im eigenen Zeitraum" – den Anteil
  am Hauptzähler in genau diesen Tagen. „Nicht zugeordnet" trägt dann den
  Hinweis „Zeiträume verschieden".
- **„je Tag" auch bei Tagesabschnitten:** Bei täglichen Ablesungen (etwa aus
  Home Assistant) blieb die Spalte leer; jetzt erscheint der Wert ab sechs
  Stunden Abstand. Die Zählerkarten der Übersicht nennen zu den letzten
  30 Tagen auch den Verbrauch je Tag.

## 2.1.15.0

- **Stellplatz in der Fahrzeugliste:** Jedes Fahrzeug mit Stellplatz trägt
  eine Plakette „📍 Halle 1 › Stellplatz 3" – in Liste und Kacheln, in der
  Kachel verlinkt zur Standortseite.
- **Fahrzeugakte:** Der Stellplatz ist eine Verknüpfung zur Standortseite.

## 2.1.14.0

- **Fahrzeuge gleich im Kasten des Stellplatzes:** Auf der Seite einer
  Halle oder eines Hofs zeigen die Kästen der Stellplätze ihre Fahrzeuge
  direkt – Bild mit Stempel, Name, Funkrufname, Kennzeichen und Status,
  verlinkt zur Akte. Der Kasten selbst führt weiter zum Platz.

## 2.1.13.0

- **Fahrzeuge am Platz als Kachel:** In der Standortübersicht und auf der
  Platzseite der Verwaltung erscheinen Fahrzeuge mit demselben Bild wie in
  der Fahrzeugliste – Titelbild, Stempel („In Wartung", „Nicht
  einsatzbereit", „Ausgemustert"), Status, FMS-Status, Fristen und offene
  Aufträge. Die Kachel ist jetzt ein gemeinsames Teilstück.

## 2.1.12.0

- **Standortübersicht:** Neuer Menüpunkt „Standorte" für alle. Gebäude,
  Hallen und Höfe anklicken, darunter Stockwerke, Räume, Stellplätze,
  Schränke und Regale – jede Karte zeigt, was darunter steckt, die Seite
  eines Platzes seine Fahrzeuge, Zähler, Funkgruppen und Funkgeräte mit
  Sprung in die Akte. Sichtbar ist nur, was die Person auch sonst sehen
  darf. Der Name des Menüpunkts ist einstellbar.

## 2.1.11.0

- **Funkgeräte und Gruppen am Platz:** Funkgeräte-Gruppen und einzelne
  Geräte lassen sich einem Stell- oder Lagerplatz zuordnen – etwa „Funkraum
  › Regal 2". Ein Gerät ohne eigenen Platz gilt am Platz seiner Gruppe.
  Geräte-, Gruppenseite und Liste zeigen den Pfad, die Platzseite in der
  Verwaltung ihre Gruppen und Geräte. „Standort" und „Lagerort" bleiben als
  freie Felder.

## 2.1.10.0

- **Zähler mit zwei Plätzen:** „Zuständig für" ist der Bereich, den der
  Zähler misst (Haus, Stockwerk, Raum – gilt auch für alles darunter),
  „Zählerplatz (eingebaut in)" der Ort, an dem er hängt. Zählerseite und
  Übersicht zeigen beides; die Platzseite nennt zuständige Zähler, auch
  geerbt über übergeordnete Plätze, und die hier eingebauten.
- Beim Update wird der bisherige Platz als zuständiger Bereich übernommen.

## 2.1.9.0

- **Zähler am Platz:** Im Zählerformular lässt sich ein Stell- oder
  Lagerplatz wählen – vom Gebäude bis zum Raum. Zählerseite und Übersicht
  zeigen den Pfad bzw. Platznamen, die Platzseite in der Verwaltung ihre
  Zähler. Das freie Feld „Standort" bleibt für Hinweise wie „hinter der Tür".

## 2.1.8.0

### Fahrzeuge mit festem Stellplatz

- In der Fahrzeugakte gibt es „Stellplatz (Standard)" – eine Auswahl aus den
  Stell- und Lagerplätzen der Verwaltung. Die Akte zeigt den Pfad, die
  Fahrzeugliste den Platznamen, die Platzseite alle Fahrzeuge dort.
- Das freie Feld „Standort" bleibt für Vorübergehendes.

## 2.1.7.0

### Stell- und Lagerplätze: Bilder, Koordinaten, Karte

- Jeder Platz kann **GPS-Koordinaten** tragen: von Hand als „Breite, Länge"
  oder am Handy mit **„Jetzt Position setzen"** vom Gerät. Mit Position zeigt
  die Platzseite eine **Karte** (OpenStreetMap) samt Kartenlink, im Baum
  steht ein 📍.
- **Bilder** je Platz hochladen, eines als Titelbild; der Baum zeigt es als
  kleines Vorschaubild. Bilder werden verkleinert und verlieren den
  Aufnahmeort.

## 2.1.6.0

### Stell- und Lagerplätze

- Neu unter *Verwaltung → Stell- und Lagerplätze*: ein Baum aus Gebäuden,
  Hallen und Höfen mit Stockwerken, Räumen, Fahrzeugstellplätzen,
  Stellplätzen auf dem Hof, Schränken und Regalen. Die Art muss zum
  übergeordneten Platz passen – ein Regal liegt im Schrank, ein
  Fahrzeugstellplatz in der Halle.
- **Serien:** „Raum", 16, ab 1 legt „Raum 1" bis „Raum 16" auf einmal an,
  Kurzzeichen bekommen die Nummer angehängt.
- Verschieben innerhalb der Ebene, umhängen, stilllegen, löschen ohne
  Unterplätze. Pfad wie „Haupthaus › 1. Stock › Raum 12" als Grundlage für
  spätere Zuordnungen von Fahrzeugen, Geräten und Material.

## 2.1.5.3

### Korrektur: Add-on startete nicht mehr

- Die Wanderung für die Bezüge der Tagesordnungspunkte scheiterte an einer
  Zeile mit unbekanntem Typ („Data truncated for column 'typ'") und riss den
  Start in eine Neustart-Schleife. Die Werteliste wird jetzt robust gesetzt:
  Zeilen mit unbekanntem Typ werden entfernt, die Änderung läuft ohne
  strengen SQL-Modus.
- **Ein Fehler in einer Wanderung stoppt die Anwendung nicht mehr.** Sie
  startet trotzdem, der Fehler steht im Protokoll und wird der
  Administration auf der Übersicht gezeigt; der nächste Start versucht es
  erneut.

## 2.1.5.2

- **Budgetübersicht verständlicher:** Der Tagesordnungspunkt spricht jetzt in
  ganzen Sätzen – „Zugewiesen wurden …, dazu kamen … an eigenen Einnahmen,
  zusammen standen … zur Verfügung. Ausgegeben sind …, übrig bleiben …" –
  und überschreibt die Anteile mit „Wofür das Geld ausgegeben wurde" und
  „Woher die Einnahmen kamen". Fachbegriffe wie Zuweisung, gebucht,
  Forderungen und Stichtag sind erklärt oder ersetzt.

## 2.1.5.1

- Korrektur: Prozentanteile der Budgetübersicht als ganze Zahl (Prüfung schlug an).

## 2.1.5.0

### Budgetübersicht als Tagesordnungspunkt

- „+ Budgetübersicht" in der Tagesordnung einer geplanten Besprechung legt
  den Punkt „Budget JJJJ: Stand und Verwendung" an; alternativ bekommt ein
  Thema den Bezug „Budget" im Formular (laufendes und voriges Jahr).
- Der Punkt zeigt Zuweisung, eingegangene und zugesagte Einnahmen, gebuchte
  Ausgaben, freien Rest, Stichtag – und die **Verwendung nach Zweck mit
  prozentualen Anteilen**, getrennt für Ausgaben und Einnahmen, dazu die
  Töpfe mit Auslastung. Im gedruckten Protokoll als Text, auf Themenseite
  und Tagesordnung mit Balken.

## 2.1.4.0

### Tagesordnungspunkte und Veranstaltungen

- Themen verweisen jetzt auch auf **Veranstaltungen** (Abschnitt „Bezüge",
  zur Auswahl stehen die anstehenden). Die Veranstaltungsseite zeigt unter
  „In Besprechungen", wo sie Thema war.
- Eine verknüpfte Veranstaltung bringt ihren **Kurzbericht** mit: Wann und
  wo, **Budgettopf**, geplante und gebuchte Kosten und die
  **Verpflegungskalkulation** mit Personen, Mahlzeiten und Summe – in der
  Tagesordnung, auf der Themenseite und im gedruckten Protokoll.

## 2.1.3.0

### Tagesordnungspunkte mit Bezügen

- Jedes Thema kann auf **Termine**, **Fahrzeuge** und **Funkgeräte**
  verweisen – mehrere je Art, im Abschnitt „Bezüge" des Formulars. Zur
  Auswahl stehen die Termine der nächsten Wochen aus dem Kalender sowie
  aktive Fahrzeuge und Geräte.
- Die Bezüge stehen als Kennzeichen am Punkt in der Tagesordnung und auf
  der Themenseite und als Zeile im gedruckten Protokoll.
- Umgekehrt zeigen Fahrzeugakte, Funkgerät und Termin unter „In
  Besprechungen", in welchen Punkten sie vorkamen – mit Datum, Status und
  Ergebnis. Ein über „Termine mitnehmen" übernommener eigener Termin ist
  automatisch verknüpft.

## 2.1.2.0

### Anfrage an die Regionalstelle

- Neuer Knopf im Stand der Einnahmen: **Anfrage an die Regionalstelle**. Die
  Seite zählt alle wartenden Abrechnungen auf – mit Abrechnungsdatum, Betrag,
  Einsatz-/Auftragsnummer, Aktenzeichen, Bescheidnummer und Wartezeit –
  und formuliert die Bitte um den Bearbeitungsstand als fertige E-Mail.
  Wahlweise nur Abrechnungen über 30 Tage, einzelne lassen sich abwählen.
- Text anpassen, kopieren, drucken oder direkt im Mailprogramm öffnen.
  Anrede und E-Mail-Adresse der Regionalstelle unter *Einstellungen → Budget*.

## 2.1.1.2

- Prüfung ergänzt, die den Einnahmen-Fehler aus 2.1.1.1 künftig abfängt.

## 2.1.1.1

- **Einnahmen landeten nach dem Speichern bei den Ausgaben** – auch bei
  „Eintragen und nächste". Die Art stand nur im Formular, nicht in der
  Adresse; jetzt gilt beim Speichern die Art aus dem Formular.

## 2.1.1.0

### Bestellungen mit mehreren Wünschen, Buchungen mit mehreren Bezügen

- **Bestellungen** (*Budget → Bestellungen*): In der Budgetübersicht werden
  mehrere freigegebene Wünsche angehakt und als eine Bestellung angelegt –
  Nummer B-JJJJ-NNN, Lieferant, Datum, Auftragsnummer. Die Wünsche werden
  „bestellt"; „geliefert" setzt sie auf beschafft, „storniert" gibt sie
  wieder frei. Die Bestellung zeigt Bestellwert, Gebuchtes und offenen Rest.
- **Rechnung erfassen** von der Bestellung aus: Buchung mit Lieferant,
  Betrag, Auftragsnummer und allen Wünschen samt ihren Fahrzeugen vorbelegt.
- **Mehrere Bezüge je Buchung:** Ausgaben und Einnahmen lassen sich mehreren
  Wünschen und mehreren Fahrzeugen zuordnen. Wunsch und Fahrzeugakte zeigen
  ihre Buchungen mit Summe; die Buchungsliste nennt alle Bezüge.

### Korrektur

- Übersicht und Kalender brachen in 2.1.0.0 mit „Datenbankfehler" ab, wenn
  SIM-Karten vorhanden waren (Vertragsende-Fristen fragten eine Spalte ab,
  die es nicht gibt). Behoben; dazu hält eine einzelne kaputte Quelle den
  Kalender nicht mehr auf.

## 2.1.0.0

### Kalender

- Neues Modul **Kalender**: Monat oder die nächsten 60 Tage als Liste, Quellen
  einzeln ein- und ausblendbar. Eigene Termine legt jede Person für sich,
  die eigene Fachgruppe und die eigenen Funktionen an, die Leitung für alle;
  sichtbar sind sie für die, für die sie gelten.
- **Aus den Modulen** ohne Kopie: Besprechungen, Veranstaltungen, fällige
  Aufgaben, Fristen (HU, SP, UVV, Funkprüfung, SIM-Vertrag) und der Stichtag
  des Jahresbudgets – ein Klick führt zum Vorgang.
- **Feiertage** des Bundeslands werden gerechnet (*Verwaltung → Kalender*),
  **Kalender aus Home Assistant** lassen sich dort auswählen und werden
  regelmäßig geholt.
- **Besprechungen:** Eine geplante Besprechung bietet die Termine der
  nächsten Wochen an – ausgewählte kommen als Punkt auf die Tagesordnung.
- Startseite mit den nächsten Terminen. Menüleiste: neues Modul, Reihenfolge
  wie gewohnt einstellbar.

## 2.0.16.1

- **Budgetseite zeigt das aktuelle Jahr.** Bisher sprang sie auf das neueste
  Jahr mit Daten, etwa ein schon angelegtes Folgejahr. Jetzt gilt überall
  das Kalenderjahr; die Einstellung „Aktuelles Haushaltsjahr" steht auf 0 =
  automatisch und wird nur gebraucht, wenn bewusst ein anderes Jahr laufen
  soll. Beim Aktualisieren wird das fest eingetragene 2026 auf automatisch
  gesetzt.

## 2.0.16.0

### Stichtag fürs Jahresbudget, Ausgaben gebucht und geplant

- Das **Jahresbudget** hat einen **Stichtag**: Bis einschließlich diesem Tag
  darf Geld darauf ausgegeben werden. Ausgaben mit späterem Datum lehnt die
  Anwendung ab – nur „geplant" lässt sich noch vormerken. Übersicht,
  Startseite und Ausgabenformular zählen die Tage herunter; die Leitung
  wird 30, 14, 7 und 1 Tag vorher und am Tag selbst erinnert, mit dem noch
  freien Betrag.
- **Ausgaben als gebucht und geplant:** Der Stand „offen" heißt jetzt
  *gebucht* (Rechnung liegt vor oder ist bestellt, noch nicht bezahlt). Die
  Kachel „Ausgaben gebucht" nennt Unbezahltes und Geplantes, der
  Mittel-Balken zeigt bezahlt, gebucht und geplant getrennt, der Verlauf
  stapelt geplante Ausgaben als eigene Stufe.

## 2.0.15.0

### Budgetseite: Zusagen und Rechnungen getrennt

- **Verfügbar** ist nur noch Budget plus eingegangene Einnahmen. Zugesagte
  Mittel stehen darunter getrennt, mit eigenem Balken und „mit Zusagen …
  verfügbar"; Forderungen (abgerechnet, gestellt) daneben.
- Der Mittel-Balken zeigt bezahlte Ausgaben und **offene Rechnungen**
  schraffiert getrennt.
- Der **Verlauf über das Jahr** stapelt je Monat eingegangen, zugesagt und
  Forderungen bei den Einnahmen sowie bezahlt und offene Rechnungen bei den
  Ausgaben – mit Legende.

## 2.0.14.0

### Ampel für wartende Abrechnungen

- Eine Einnahme, die 30 Tage nach der Abrechnung (sonst dem Bescheid, sonst
  der Buchung) noch nicht eingegangen ist, trägt ein gelbes Kennzeichen
  „wartet seit … Tagen", ab 60 Tagen orange, ab 90 rot – in der
  Einnahmenliste, im Stand der Einnahmen mit den ältesten Fällen, in der
  Budgetübersicht und auf der Startseite.
- Die Leitung bekommt je Abrechnung und Stufe einmal eine Meldung;
  Home Assistant zählt die Abrechnungen über 30 Tage.

## 2.0.13.0

### Einnahmen planen

- Einnahmen haben jetzt einen **Weg**: erwartet → abgerechnet (Einsatzabrechnung
  eingereicht) → gestellt (Rechnung oder Gebührenbescheid der Regionalstelle)
  → zugesagt (Mittel versprochen) → eingegangen / zugewiesen. Je Stufe mit
  Datum, Betrag und beim Bescheid der Nummer; jedes Datum hebt den Stand.
- **Stand der Einnahmen** oben in der Einnahmenliste: je Stufe Anzahl und
  Summe, was der OV haben sollte, und wie viel die Bescheide hinter den
  Abrechnungen zurückbleiben. Jede Zeile zeigt ihren Weg.
- Eingegangen und zugesagt zählen als Einnahme des Jahres, abgerechnet und
  gestellt als Forderungen; die Budgetübersicht nennt beides. CSV mit allen
  Stufen, MQTT mit zugesagten Einnahmen.
- Bisher „offene" Einnahmen gelten als gestellt.

## 2.0.12.0

### Warnen statt nachschauen

- **Connector nicht erreichbar:** Schlägt ein Aufruf fehl, merkt sich die
  Anwendung die Störung mit Grund. Dauert sie länger als die Karenz
  (*Einstellungen → Connector*, Vorgabe 15 Minuten), geht eine Meldung an
  die Leitung – einmal je Ausfall, dazu eine Entwarnung mit Dauer, sobald er
  wieder antwortet. Die Connector-Seiten zeigen die Störung, MQTT die Zahl
  gestörter Connectoren.
- **Zähler bitte ablesen:** Tägliche Erinnerung an die Leitung für
  Handzähler ohne frischen Stand und Zähler, für die Home Assistant keinen
  Wert liefert – je Zähler höchstens wöchentlich.
- **Auffälliger Verbrauch:** Die Übersicht warnt, wenn ein Zähler in den
  letzten sieben Tagen je Tag mehr als das Eineinhalbfache (einstellbar)
  der Wochen davor verbraucht hat – schon ab 14 Tagen Vergleich, also auch
  bei neuen Zählern – und bei Wasser, wenn nachts zwischen 1 und 5 Uhr
  durchgehend etwas lief. Beides auch als Meldung, je Zähler höchstens alle
  drei Tage.

## 2.0.11.0

### Budget: offen, geplant und die Nebenkosten von morgen

- Jede Buchung hat einen **Stand**: bezahlt, **offen** (Rechnung gestellt
  bzw. erhalten, Geld noch nicht geflossen) oder **geplant** (noch keine
  Rechnung). Offen zählt als Ist und wird in den Kacheln gesondert genannt –
  etwa „davon 1.200 € in Rechnung gestellt, noch nicht eingegangen".
  Geplant zählt nur in der Planung. Listen filtern nach Stand.
- **Veranstaltungen im Budget:** Geplante Kosten und kalkulierte
  Verpflegung der Veranstaltungen des Jahres erscheinen als geplante
  Ausgaben, abzüglich dessen, was schon gebucht ist. Die Kachel „Noch frei"
  sagt, was nach der Planung bleibt; ein neuer Abschnitt listet alles Offene
  und Geplante. Von der Veranstaltung aus lässt sich die Verpflegung als
  geplante Buchung vormerken.
- **Nebenkosten aus dem Verbrauch:** Übersicht und Jahresbudget zeigen, was
  Strom, Gas und Wasser im Vorjahr gekostet haben – im laufenden Jahr
  hochgerechnet – als Anhalt für die Töpfe des nächsten Jahres.
- MQTT: in Rechnung gestellte Einnahmen, offene Rechnungen, geplante
  Ausgaben. Startseite nennt Geplantes und Offenes.

## 2.0.10.0

### Zweiter Faktor mit Authenticator-App

- Im Profil lässt sich ein **zweiter Faktor** einrichten: QR-Code mit einer
  Authenticator-App scannen (TOTP nach RFC 6238), ersten Code bestätigen,
  acht **Backup-Codes** einmalig ausdrucken. Die Anmeldung fragt danach
  Passwort und Code ab; Fehlversuche zählen wie falsche Passwörter.
- **Pflicht je Rolle** unter *Einstellungen → Sicherheit*: Vorgabe ist
  Pflicht für Administration und Leitung. Wer pflichtig ist und ihn noch
  nicht hat, kommt nach der Anmeldung nur ins Profil, bis er eingerichtet ist.
- Die Administration kann den zweiten Faktor einer Person zurücksetzen,
  wenn Handy und Backup-Codes verloren sind; die Benutzerliste zeigt, wer
  ihn hat.

## 2.0.9.0

### Prüfungen im Repository

- Die rund 1.900 Prüfungen (Verbrauch, Veranstaltungen, Funkgeräte, Karten,
  Fahrzeuge, Divera, Stein.APP, MQTT, Sicherung, Connector, Rechte …) liegen
  jetzt unter `tests/` und laufen mit `php tests/alle.php` ohne Datenbank.
- GitHub Actions führt sie bei jedem Push mit PHP 8.2 und 8.4 aus, davor
  einen Syntaxlauf über Anwendung und Connector.

## 2.0.8.1

- **README** auf den Stand der Anwendung gebracht: Verbrauch mit
  Unterzählern, Solar, Berichten und Profil, Verpflegung, fest verbaute
  Funkgeräte, Connector mit Fußzeile und Prüfung, MQTT aus allen Modulen,
  Menüleiste und Fassungsnummern.

## 2.0.8.0

### Verbrauch: Unterzähler und Solaranlage

- Jeder Zähler hat eine **Rolle**: Hauptzähler (Bezug), **Unterzähler**
  eines Hauptzählers, **Erzeugung** oder **Einspeisung** einer Solaranlage.
- **Unterzähler** messen Stockwerke oder Hallen, tragen keine eigenen
  Kosten und zählen nicht doppelt. Die Übersicht zeigt ihren Anteil am
  Hauptzähler, die Seite des Hauptzählers die Aufteilung samt Rest.
- **Solar:** Aus Erzeugung und Einspeisung rechnet die Übersicht
  Eigenverbrauch, Gesamtverbrauch und Autarkie. Ein Tarif der neuen Art
  **Einspeisevergütung** weist den Erlös aus und zieht ihn von den Kosten
  ab. Jahresbericht und MQTT (Erzeugung, Einspeisung, Autarkie) ziehen mit.
- **Verbrauchsprofil:** Die Achsenbeschriftung liegt jetzt unter der
  Grundlinie, alle Balken stehen auf derselben Höhe.

## 2.0.7.0

### Verbrauch: Wann wird verbraucht?

- Je Zähler ein **Profil**: Durchschnitt je Wochentag und je Tagesstunde
  als Balken, dazu der stärkste und schwächste Wochentag, die drei stärksten
  Stunden am Tag, der Nachtanteil und die drei stärksten Zeiten in der Woche
  (etwa „Di 18–19 Uhr"). Auf der Zählerseite und im Bericht.
- Jeder Abschnitt zwischen zwei Ablesungen wird gleichmäßig auf seine
  Stunden verteilt. Stündliche Stände aus Home Assistant ergeben eine echte
  Tageskurve, tägliche ein Wochenprofil; bei selteneren Ablesungen sagt die
  Seite, dass innerhalb des Tages oder der Woche nur gemittelt wird.

## 2.0.6.0

### Verbrauch: Berichte je Zähler und fürs Jahr

- **Jahresbericht** (Übersicht → Jahresbericht): Kennzahlen je Art mit
  Veränderung zum Vorjahr und Kosten, Monatsbalken für Jahr und Vorjahr je
  Art, Tabelle aller Zähler. Querformat, für Beamer und Ausdruck.
- **Bericht je Zähler** (Zählerseite → Bericht): Verbrauch, Vorjahr,
  Kosten, Tagesdurchschnitt, stärkster Monat, Ablesungen, Monatsbalken und
  Monatstabelle mit Veränderung und Kosten.
- Im laufenden Jahr wird das Vorjahr bis zum selben Tag verglichen, damit
  die Prozentzahl nicht schief liegt. „Drucken / PDF" nutzt den Browserdruck.

## 2.0.5.1

- Tagesraster der Verpflegung: Beim Ändern von Datum oder Uhrzeit folgen
  jetzt nur die Häkchen dem Zeitraum, die niemand selbst gesetzt hat. Vorher
  behielt der bisher letzte Tag seine alten Häkchen, statt zum vollen Tag zu
  werden, wenn das Ende nach hinten rückte.

## 2.0.5.0

### Verpflegung: Dauer und Mahlzeiten je Tag

- Das Formular zeigt die **Dauer** der Veranstaltung und ein **Tagesraster**:
  je Kalendertag drei Häkchen für Frühstück, Mittag- und Abendessen,
  vorbelegt aus Beginn und Ende. Vom 1.10. 17:00 bis 3.10. 11:00 ergibt das
  ein Abendessen, einen vollen Tag und ein Frühstück.
- Das Raster baut sich sofort um, wenn Datum oder Uhrzeit geändert werden;
  gesetzte Häkchen bleiben dabei erhalten. Die Tage werden mit der
  Veranstaltung gespeichert, die Rechnung folgt daraus.
- Die Veranstaltungsseite nennt die Kalendertage mit ihren Mahlzeiten
  (F Frühstück, M Mittag, A Abend) über der Rechnung.

## 2.0.4.0

### Verpflegung: Tagessatz statt Einzelsätze

- Die drei festen Sätze je Mahlzeit sind ersetzt durch einen **Tagessatz je
  Person**, gültig von–bis wie ein Tarif und prozentual auf Frühstück,
  Mittag- und Abendessen verteilt (Vorgabe 20/40/40). Gepflegt unter
  *Veranstaltungen → Tagessätze*; ein neuer Satz übernimmt die Verteilung
  des bisherigen.
- Eine Veranstaltung rechnet mit dem Satz, der an ihrem Beginn gilt – so
  bleiben alte Kalkulationen richtig, wenn sich der Satz im Jahr ändert.
- Waren die Einzelsätze schon eingetragen, entstehen daraus beim
  Aktualisieren ein Tagessatz und die passende Verteilung.

## 2.0.3.0

### Verpflegung bei Veranstaltungen

- Je Veranstaltung lässt sich die **Verpflegung kalkulieren**: Frühstück,
  Mittagessen und Abendessen je Person, mit Sätzen aus den Einstellungen
  (*Einstellungen → Veranstaltungen*). Bei Ausbildungen, Übungen und
  Einsätzen ist das von vornherein angehakt – welche Arten, ist einstellbar.
- Lässt man die Mahlzeiten leer, schlägt die Anwendung sie aus dem Zeitraum
  vor. Gerechnet wird für die Teilnehmer, wahlweise für eine eigene Zahl.
- Die Veranstaltungsseite zeigt die Rechnung je Mahlzeit, die Summe und die
  für die Veranstaltung schon gebuchten Ausgaben daneben.
- Neue Veranstaltungsart **Einsatz**.

## 2.0.2.0

### Funkgeräte: fest verbaute Geräte zählen nicht mit

In der Praxis wurden Gruppen als Fachgruppen angelegt, mit allen Geräten –
auch den MRTs in den Fahrzeugen. Dann war „alle 9 Geräte sind da" am Regal
nie erreichbar, weil zwei davon im Auto stecken.

- **Neues Kennzeichen „fest verbaut"** am Gerät, vorbelegt aus der Art
  (MRT und Feststation ja, HRT und Meldeempfänger nein), im Formular
  änderbar. Ein verbautes Gerät bleibt in seiner Gruppe, zählt beim
  QR-Code aber nicht mit: Der Code sagt jetzt „Alle 7 Geräte sind da", die
  Gruppenseite zeigt „9 Geräte, davon 2 fest verbaut".
- Gehört ein verbautes Gerät zu einem Fahrzeug, gilt es als gesehen, sobald
  das Fahrzeug einen Standort meldet – es ist da, wo das Auto ist.
- **Bestand nachgezogen:** Beim Aktualisieren werden vorhandene MRTs und
  Feststationen einmalig als fest verbaut gekennzeichnet. Bestehende Gruppen
  bleiben, wie sie sind, und stimmen damit sofort.
- Formular und Anleitung sagen jetzt klar, dass eine Gruppe eine
  Lagereinheit ist und die Fachgruppe am Gerät steht.
- Die Zugänge beim Connector werden mit den neuen Zahlen neu angemeldet;
  gedruckte QR-Codes bleiben gültig.

## 2.0.1.0

### Impressum und Datenschutz auf dem Connector

- Die offenen Seiten des Connectors haben eine Fußzeile mit Betreiber,
  Impressum und Datenschutz. Gepflegt unter *Verwaltung → Einstellungen →
  Connector*, signiert an alle Connectoren geschickt – beim Speichern, beim
  Koppeln und beim Abruf, sobald sich etwas ändert.
- Connector Fassung 1.5.0 mit `?p=einstellungen` – die Dateien auf dem
  Webserver bitte aktualisieren.

## 2.0.0.0

### OV-Budget heißt jetzt OV-Multitool

Aus der Budgetliste ist über die Zeit das Werkzeug für den ganzen Ortsverband
geworden: Wünsche und Budget, Aufgaben, Kontakte, Besprechungen,
Veranstaltungen, Fahrzeugakten, Funkgeräte, SIM-Karten, Verbrauch. Der Name
zieht nach.

- Kopfzeile, Anmeldung, Browser-Titel, Home-Assistant-Gerät, Sicherungen,
  Connector und Anleitung sagen jetzt **OV-Multitool**. Wer den Namen der
  Anwendung unter *Einstellungen → Allgemein* selbst gesetzt hatte, behält
  seinen.
- Was gleich bleibt, damit nichts verloren geht: der Slug des Add-ons, die
  Datenbank, das Sitzungscookie, der MQTT-Themenbaum, die Kennungen der
  Entitäten in Home Assistant und das Verschlüsselungsverfahren des
  Connectors. Ältere Sicherungen lassen sich weiter einspielen.

### Menüleiste in eigener Reihenfolge

- Neu unter *Verwaltung → Menüleiste*: Die Module lassen sich mit Pfeilen
  nach oben und unten schieben; die Reihenfolge gilt für alle. Wer ein Modul
  nicht sehen darf, bekommt es weiterhin nicht angezeigt.

### Fassungen

- Ab jetzt hat jede Veröffentlichung eine eigene Fassungsnummer, auch die
  kleinste – gleiche Nummern für verschiedene Stände gibt es nicht mehr. Die
  Nummer hat vier Stellen: Hauptfassung, Modul, Ergänzung, Korrektur.

## 1.48.1

- **Verbrauch bleibt schnell, auch mit Jahren an Ständen.** Die Rechnung lädt
  nur noch die Stände des betrachteten Zeitraums (den letzten davor, alle
  darin, den ersten danach) statt der ganzen Geschichte eines Zählers. Die
  Jahresliste kommt aus erstem und letztem Stand, dafür gibt es einen neuen
  Index. Die Kennzahlen für MQTT werden nur neu gerechnet, wenn sich ein
  Stand, ein Zähler oder ein Tarif geändert hat – sonst kommen sie aus dem
  Zwischenspeicher.
- **Abschnitte am Zähler** fassen jetzt je Kalendertag zusammen. Mit
  stündlichen Ständen aus Home Assistant standen dort Zeilen mit null Tagen
  und hochgerechneten Tageswerten; jetzt gibt es je Ablesetag eine Zeile, der
  Tagesdurchschnitt erscheint nur bei Abschnitten über mehrere Tage.
- **Zähler aus Home Assistant** werden jetzt in Minuten statt Stunden
  abgefragt, Vorgabe 60, mindestens 5 (*Einstellungen → Verbrauch*). Eine
  bestehende Einstellung in Stunden wird umgerechnet. Gespeichert wird
  weiterhin nur ein Stand, der sich geändert hat.

## 1.48.0

### Ist der Connector sauber?

Der Connector ist der einzige Teil auf einem öffentlichen Server. OV-Budget
kann ihn jetzt prüfen – auf Knopfdruck und täglich mit dem Abruf.

- **Maßstab:** OV-Budget kennt die Prüfsummen aller Dateien der
  Connector-Fassung. Der Connector meldet signiert, was bei ihm liegt;
  verglichen wird: geändert, fehlt, fremd.
- **Über das Netz:** Die Skripte für die Besucher holt OV-Budget selbst ab
  und vergleicht sie – ein manipulierter Server kann in der Selbstprüfung
  lügen, nicht aber darüber, was er ausliefert. Dazu Stichproben auf offene
  Ablage, unsignierte Anfragen, fehlende Kopfzeilen und HSTS.
- **Selbstprüfung** auf dem Connector: Ausführbares in `daten/`, Ablage im
  Web, beschreibbare Programmdateien, `display_errors`.
- Ergebnis *sauber*, *Hinweise* oder *ALARM* mit jedem Befund im Klartext
  und einer Anleitung, was bei Alarm zu tun ist. Bei Alarm Nachricht an die
  Leitung (neues Ereignis).
- Connector Fassung 1.4.0 mit `?p=pruefung` und `bin/manifest.php` – die
  Dateien auf dem Webserver bitte aktualisieren.

## 1.47.0

### Verbrauch: Strom, Gas und Wasser

Neues Modul für Zählerstände und was daraus folgt.

- **Zähler** je Art mit Nummer, Standort und Einheit; bei Gas eine Umrechnung
  m³ → kWh für den Tarif.
- **Quelle wählbar:** aus **Home Assistant** – die passenden Sensoren stehen
  zur Auswahl, der Abruf liest den Stand alle 24 Stunden (einstellbar) – oder
  **von Hand**, am Bildschirm oder **per QR-Code am Zähler**. Der QR-Weg läuft
  verschlüsselt über den Connector; der kennt weder Zähler noch Stand.
- **Rechnung:** Verbrauch je Monat und Jahr aus der Kette der Stände,
  gleichmäßig auf die Tage verteilt; Zählerwechsel werden erkannt.
- **Tarife** für Strom, Gas und Wasser getrennt, jeweils mit Zeitraum
  von–bis, Arbeitspreis und Grundpreis. Kosten je Monat und Jahr.
- Übersicht mit Jahressummen, Mahnung für Zähler ohne aktuellen Stand,
  CSV-Export.
- MQTT: Verbrauch je Art im Jahr, Kosten, Zähler ohne aktuellen Stand.
- Connector jetzt Fassung 1.3.0 mit der Verwendung „Zähler" – die Dateien
  auf dem Webserver bitte aktualisieren.

## 1.46.0

### Budget ohne Mehrwertsteuer

- **Ein Betrag je Buchung und je Wunsch.** MwSt-Satz, Netto und Brutto sind
  aus allen Formularen, Listen, Exporten und der Übersicht verschwunden. Bei
  Ausgaben und Einnahmen zählt der Betrag, der tatsächlich fließt. Bestehende
  Buchungen werden beim Aktualisieren angeglichen: Der bisherige Bruttobetrag
  ist der Betrag.
- Die Einstellungen *Standard-MwSt-Satz* und *Beträge werden erfasst als*
  entfallen.

### Übersicht zeigt das Jahr, nicht einen Topf

- Die Startseite zeigt jetzt das **Jahresbudget**: Zuweisung plus Einnahmen,
  davon ausgegeben, was frei ist – mit Balken, wie auf der Budgetseite. Die
  Kennzahl oben heißt „Budget frei" und rechnet ebenso.
- Budgettöpfe erscheinen dort nur noch, wenn es mehr als einen gibt. Ein
  einzelner Topf sagt nichts, was das Jahr nicht schon sagt.

### MQTT rechnet mit dem Jahresbudget

- **Jahresbudget** (bisher: Summe der Töpfe), neu **verfügbar** (mit
  Einnahmen) und **Budgettöpfe gesamt**. **Frei** und **Auslastung** gehen
  jetzt von Zuweisung plus Einnahmen abzüglich Ausgaben aus – dieselben
  Zahlen wie auf der Budgetseite. **Verplant** sind alle offenen Wünsche,
  nicht nur die in Töpfen.

## 1.45.0

### MQTT: alle Module melden Kennzahlen

Der Export an Home Assistant deckt jetzt jedes Modul ab – mit derselben
Regel wie bisher, nur strenger gefasst: **Zahlen, Zeitpunkte und Beträge,
nichts, was einem Mitleser des Brokers nützt.**

- **Veranstaltungen:** die nächste als Zeitstempel mit Titel, Art und Ort;
  Zusagen, offene Rückmeldungen und erwartete Personen dazu; Anzahl in den
  nächsten 30 Tagen. Keine Gäste, keine Namen.
- **Funkgeräte:** gesamt, mit Karte, ohne Zuordnung, Prüfung fällig, länger
  nicht gemeldet. Nur Summen – nicht, welches Gerät oder welcher Koffer am
  Lagerort ist oder fehlt.
- **SIM- und TETRA-Karten:** gesamt, TETRA, ohne Zuordnung, Vertrag läuft
  aus, Kosten je Monat. Keine Rufnummern, keine ICCID, keine ISSI.
- **Ausgaben:** Ausgaben, Einnahmen und Saldo im Haushaltsjahr – neben dem
  verplanten Budget jetzt auch das tatsächlich Ausgegebene.
- **Diagnose:** gekoppelte Connectoren und ihr letzter Abruf, letzte
  Sicherung und Anzahl der Sicherungen. Home Assistant kann warnen, wenn
  länger nicht gesichert wurde.
- **Fahrzeuge:** UVV-Frist je Fahrzeug dazu. **Entfernt:** ISSI und OPTA aus
  den Fahrzeugattributen – Funkkennungen gehören nicht in den Broker.
- Der Hinweis zum Fahrzeugstandort sagt jetzt, dass die Position auch aus den
  QR-Meldungen kommt und dass es ein Standort ist – Vorgabe bleibt aus.

## 1.44.1

### Rechte nachgezogen

Ergebnis einer zweiten Durchsicht aller Seiten, Aktionszweige und Ansichten:

- **Abgeschlossene Aufträge** konnten Mitglieder mit Melderecht über die
  Adresse der Bearbeitungsseite weiterhin ändern, obwohl die Ansicht den Knopf
  dafür schon ausblendete. Jetzt gilt an beiden Stellen dieselbe Regel: offene
  Aufträge bearbeitet, wer melden darf; abgeschlossene nur die Leitung.
- **Rücksprung nach einer Wunsch-Aktion** (Abstimmen, Kommentieren) prüfte
  das Ziel nur auf einen führenden Schrägstrich – dieselbe Lücke wie zuletzt
  beim Anmelden, jetzt mit derselben Regel geschlossen.

Alles andere hielt: Jede Seite prüft ihr Recht, jeder Aktionszweig seins,
fremde Objekte sind über die ID nur erreichbar, wo sie ohnehin für alle
sichtbar sind, und PIN, PUK sowie Zugangsdaten stehen nur in Ansichten der
Leitung beziehungsweise Administration.

## 1.44.0

### Sicherung und Wiederherstellung

Neu unter *Verwaltung → Sicherung*, nur für die Administration.

- **Sichern:** Ein Knopf packt die ganze Datenbank und die Dateiablage in
  eine ZIP-Datei. Sie liegt im Datenordner unter `sicherungen/` und lässt sich
  herunterladen. Der Datenbankauszug ist gewöhnliches SQL.
- **Automatisch:** Unter *Einstellungen → Sicherung* alle *n* Tage, nachts
  mit dem Abruf über `cron.php`. Es bleiben so viele, wie eingestellt; von Hand
  angelegte werden nie automatisch gelöscht.
- **Wiederherstellen:** Ersetzt Datenbank und Dateiablage durch den
  gesicherten Stand. Verlangt das eigene Passwort und das getippte Wort
  WIEDERHERSTELLEN. Vorher entsteht automatisch eine Sicherung des jetzigen
  Stands, danach laufen die Wanderungen – auch eine Sicherung aus einer
  älteren Fassung passt so zur laufenden.
- **Hochladen:** Eine heruntergeladene Sicherung wieder auf den Server
  bringen, etwa nach einem Umzug.
- Jede dieser Handlungen steht im Protokoll.
- Das Add-on bringt die PHP-Erweiterung `zip` jetzt mit; bei einer
  Handinstallation muss sie vorhanden sein.

## 1.43.3

### Sicherheit

Ergebnis einer Durchsicht der ganzen Anwendung. Nichts davon war offen
ausnutzbar, aber jede Stelle war eine Lücke im Zaun:

- **Rücksprung nach dem Anmelden:** Eine Adresse wie `//fremd.example/…`
  begann mit einem Schrägstrich und galt als intern – wer darüber zur
  Anmeldung kam, wäre danach auf eine fremde Seite geschickt worden. Jetzt
  gilt nur, was wirklich in dieser Anwendung liegt.
- **CSV-Exporte gegen Formeln geschützt:** Tabellenkalkulationen führen
  Zellen aus, die mit `=`, `+`, `-` oder `@` beginnen. Ein so benannter
  Wunsch hätte beim Öffnen des Exports in Excel etwas anrichten können. Solche
  Zellen bekommen ein Hochkomma davor; Rufnummern und Beträge bleiben, wie sie
  sind. Gilt für Kontakte, Wünsche, Ausgaben, SIM-Karten und Gästelisten.
- **Einrichtungsassistent:** Lief bisher auch dann, wenn eine Konfiguration
  da war, aber die Datenbank gerade nicht antwortete – und hätte sie dabei
  überschrieben. Er verweigert das jetzt, ebenso wenn die Datenbank aus der
  Umgebung kommt (Container, Add-on).
- **Anmeldung antwortet gleich schnell,** ob es den Benutzernamen gibt oder
  nicht. Vorher ließ sich aus der Antwortzeit ablesen, welche Namen vergeben
  sind.
- **Kopfzeilen** für alle Seiten: kein Erraten des Inhaltstyps
  (`nosniff`), kein Verweis auf die aufgerufene Adresse nach außen
  (`Referrer-Policy`), Einbetten nur von der eigenen Adresse – außer hinter
  dem Ingress von Home Assistant, wo die Anwendung selbst im Rahmen läuft.
- Die Anleitung hat einen Abschnitt „Sicherheit im Betrieb".

## 1.43.2

### Kontakte auf dem Handy

- **Einheitliche Symbole:** Mobil, Telefon und E-Mail haben jetzt eigene,
  einfarbige Symbole in gleicher Größe und Strichstärke. Vorher standen dort
  ein buntes Handy-Emoji neben zwei Schriftzeichen, die jedes Handy anders
  darstellt – mal schwarz, mal farbig, mal größer.
- **Je Kontaktweg eine Zeile**, die Symbole bündig untereinander. Lange
  E-Mail-Adressen brechen sauber um statt die Karte zu sprengen.
- **Karten richtig gebaut:** Die ganze Karte war ein Link, und darin steckten
  die Links zum Anrufen und Schreiben. Das ist kein gültiges HTML; manche
  Browser haben die Karte deshalb zerlegt. Jetzt führt der Name zum
  Bearbeiten, Nummer und Adresse bleiben eigene Tippflächen.

## 1.43.1

### Navigation zeigt, dass es weitergeht

Mit elf Modulen passt die Leiste nicht mehr auf einen Handybildschirm. Bisher
musste man ahnen, dass sich seitlich wischen lässt – jetzt sieht man es:

- An jeder Seite, an der es weitergeht, liegt ein **weicher Verlauf** über der
  Leiste, dazu ein **Pfeil zum Antippen** (‹ und ›).
- Beides verschwindet, sobald der Rand erreicht ist – am Anfang gibt es nur
  den Pfeil nach rechts, am Ende nur den nach links.
- Ein Tipp auf den Pfeil rückt die Leiste um etwa eine Bildschirmbreite weiter.
- Der aktive Eintrag rückt weiterhin beim Öffnen in die Mitte.

## 1.43.0

### Funkgeräte

Neues Modul für die Geräte selbst – die Karten darin bleiben im Kartenmodul.

- **Je Gerät:** Bezeichnung, Art (HRT, MRT, FRT, Meldeempfänger, Analogfunk,
  Zubehör), Status, Hersteller, Modell, Seriennummer, Inventarnummer,
  Funkrufname, Standort, Beschaffung und Prüffrist. Arten und Status sind
  Auswahllisten und damit frei pflegbar.
- **Karten buchen:** Eine freie SIM- oder TETRA-Karte lässt sich in ein Gerät
  buchen – auf Wunsch übernimmt sie dabei dessen Zuordnung. *Entnehmen* legt
  sie wieder frei. Im Kartenformular steht dasselbe unter „Steckt in einem
  Funkgerät".
- **Geräte zu Fahrzeugen:** wie bei den Karten zu Fahrzeug, Fachgruppe, Person
  oder zum Ortsverband. Die Fahrzeugakte hat einen Abschnitt „Funkgeräte".
- **Gruppen:** Koffer, Ladeschale, Satz – mit Lagerort und eigener Seite.

### „Ist am Lagerort" per QR-Code

- Auf einem **Gerät** oder einer ganzen **Gruppe** lässt sich ein QR-Code
  erzeugen. Wer ihn scannt, meldet mit einem Tipp: *Gerät ist am Lagerort*
  beziehungsweise *Alle 8 Geräte sind da* – oder trägt eine kleinere Zahl ein.
- Läuft über den **Connector** und ist **im Browser verschlüsselt**: Der Server
  weiß nur, dass jemand gemeldet hat. Gespeichert sind dort die Prüfsumme des
  Zugangs, ob Gerät oder Gruppe und die Anzahl der Geräte – Bezeichnung und
  Lagerort stehen im Anker der Adresse und erreichen ihn nie.
- Je Gerät und Gruppe steht danach **zuletzt gesehen** mit Namen. Eine
  vollzählige Gruppenmeldung setzt alle Geräte darin auf „gesehen"; bei einer
  kleineren Zahl bleibt es bei der Gruppe („6 von 8 gemeldet").
- Dafür hat der Connector eine dritte Verwendung: **Funkgeräte**. Connector
  jetzt Fassung 1.2.0 – die Dateien auf dem Webserver bitte aktualisieren.
- Die Übersicht zählt, wie viele Geräte länger als 30 Tage nicht gemeldet
  wurden.

## 1.42.0

### TETRA-Sicherheitskarten, Vertrag und PIN zuschaltbar

- **Zwei Kartenwelten:** Eine Karte ist entweder **Mobilfunk** (Rufnummer,
  ICCID, Vertrag) oder eine **TETRA-Sicherheitskarte** mit **ISSI** und
  **OPTA**. Die Auswahl steht oben im Formular, die Felder richten sich
  danach. In der Liste steht bei TETRA die ISSI, darunter die OPTA, dazu eine
  Plakette; gefiltert werden kann nach Kartenwelt, und oben wird gezählt, wie
  viele Sicherheitskarten geführt werden.
- Neue Arten für den Funk: **TETRA HRT, MRT, FRT** und **TETRA Reservekarte** –
  wie die übrigen frei änderbar.
- **Vertrag zuschaltbar:** Der Haken *Diese Karte hat einen Vertrag* blendet
  Anbieter, Tarif, Datenvolumen, Kosten und Laufzeit ein. Ohne Haken bleibt
  der Abschnitt weg, in der Liste steht „ohne Vertrag", und die Karte zählt
  weder bei den monatlichen Kosten noch bei den auslaufenden Verträgen mit.
- **PIN und PUK zuschaltbar:** Der Haken *PIN und PUK hier hinterlegen* zeigt
  die beiden Felder. Ohne Haken werden sie beim Speichern geleert – wer sie
  nicht in der Anwendung führen will, bekommt sie so auch wieder los.
- Eine **ISSI** lässt sich wie eine Rufnummer nur einmal vergeben.
- Bestehende Karten bekommen die Haken beim Update automatisch gesetzt, wenn
  Vertragsangaben oder eine PIN hinterlegt sind (Wanderung 028).

## 1.41.0

### SIM-Karten

Neues Modul für die Karten des Ortsverbands – Router im Fahrzeug, Tablet der
Fachgruppe, Diensthandy.

- **Je Karte:** Rufnummer (international geschrieben wie im Kontaktmodul),
  Kartennummer (ICCID), Art, Status, Gerät, Anbieter, Tarif, Datenvolumen,
  monatliche Kosten, Vertragsende, PIN und PUK.
- **Zuordnung** zu einem **Fahrzeug**, einer **Fachgruppe**, einer **Person**
  oder zum Ortsverband. In der **Fahrzeugakte** steht ein eigener Abschnitt
  mit den Karten des Fahrzeugs; von dort lässt sich eine neue Karte mit schon
  gesetztem Fahrzeug anlegen.
- **Arten und Status sind Auswahllisten** und damit frei erweiterbar,
  umbenennbar und einfärbbar. Mitgeliefert sind Datenkarte, Telefon,
  Fahrzeugrouter, Tablet, Telemetrie (M2M) und Reservekarte sowie die Status
  Im Einsatz, Reserve, Gesperrt und Gekündigt.
- **PIN und PUK** stehen verdeckt und nur für die Leitung; ein Klick blendet
  sie kurz ein. Ob alle Mitglieder die Karten sehen, ist einstellbar
  (Vorgabe: nein).
- **Vertragsende im Blick:** Karten, deren Vertrag in den nächsten 60 Tagen
  ausläuft (einstellbar) oder schon abgelaufen ist, werden gezählt und farbig
  hervorgehoben.
- Filter nach Art, Status, Zuordnung und Suche über Nummer, ICCID, Anbieter
  und Gerät; dazu eine **CSV-Bestandsliste** für die Leitung.
- Dieselbe Rufnummer lässt sich nicht zweimal eintragen. Ausgemusterte Karten
  bleiben zum Nachschlagen erhalten.

## 1.40.1

### Veranstaltungsseite aufgeräumt

- **Löschen** steht nicht mehr unter der Veranstaltung, sondern beim
  **Bearbeiten** – dort, wo man ohnehin ist, wenn etwas weg soll. Rot, mit
  zwei Rückfragen, wie bei den Budgettöpfen.
- **Gäste einladen** und **Datei hinzufügen** sind jetzt eingeklappt. Sie
  öffnen sich von selbst, solange noch niemand eingeladen oder nichts
  abgelegt ist – und während einer Kontaktsuche bleibt der Einladen-Block
  offen, damit die Treffer sichtbar sind.

## 1.40.0

### Budgettöpfe verwalten

Ein zweiter Topf ließ sich bisher kaum anlegen: Der Verweis *Topf anlegen*
stand nur da, solange es **keinen** Topf gab. Danach kam man nur noch über
„bearbeiten" an einem bestehenden Topf ins Formular.

- Neuer Knopf **Budgettöpfe verwalten** oben auf der Budgetseite, dazu ein
  Reiter *Töpfe* in der Budget-Navigation und ein **+ Topf** direkt an der
  Topf-Übersicht.
- Die neue Seite zeigt je Topf Betrag, Verplantes aus Wünschen, tatsächlich
  Ausgegebenes sowie die Zahl der Wünsche und Buchungen – und oben, wie viel
  vom Jahresbudget noch **nicht verteilt** ist.
- **Stilllegen und Aktivieren** mit einem Klick: Ein stillgelegter Topf lässt
  sich nicht mehr auswählen, alle bisherigen Zuordnungen bleiben.
- **Aus dem Vorjahr übernehmen**: Zum Jahreswechsel die Töpfe des Vorjahres in
  einem Schritt anlegen. Gleichnamige Töpfe bleiben unberührt, stillgelegte
  kommen nicht mit; die Beträge stehen danach zum Prüfen bereit.

## 1.39.0

### Veranstaltungen ohne Gästeliste

Nicht jede Veranstaltung braucht Namen – bei einer Ausbildung oder Übung
reicht, wie viele gekommen sind.

- Neuer Schalter je Veranstaltung: **Gästeliste mit Einladungen führen**. Ist
  er aus, gibt es statt Gästeliste und Einladungen nur zwei Zahlen:
  **Teilnehmer geplant** und **tatsächlich**.
- Die tatsächliche Zahl lässt sich direkt auf der Veranstaltungsseite
  nachtragen, wenn es vorbei ist.
- Welche **Arten** gleich ohne Liste anfangen, steht in den Einstellungen
  (Vorgabe: Ausbildung und Übung). Beim Anlegen folgt der Schalter der
  gewählten Art; danach entscheidet, wer die Veranstaltung anlegt.
- Umstellen geht jederzeit: Eine schon geführte Gästeliste bleibt erhalten und
  taucht wieder auf, sobald der Schalter wieder an ist.
- In der Übersicht steht bei diesen Veranstaltungen die Teilnehmerzahl statt
  der Zusagen, dazu die Plakette „ohne Gästeliste".

## 1.38.0

### Arten von Veranstaltungen

- Jede Veranstaltung bekommt eine **Art**. Mitgeliefert werden Ausbildung,
  Übung, Helferversammlung, Empfang, Grillabend, Feier, Tag der offenen Tür,
  Jugendveranstaltung und Sonstiges.
- Die Liste steht unter *Verwaltung → Auswahllisten → Veranstaltungsarten*:
  erweitern, umbenennen, umsortieren, einfärben oder stilllegen – wie bei den
  Besprechungsarten.
- Die Farbe der Art führt in der Übersicht: farbiger Streifen an der Karte und
  eine Plakette neben dem Status. Ohne Art bleibt es beim Status.
- In der Liste lässt sich **nach Art filtern**; auf Gästeliste, Einlassliste
  und Einladungsliste steht sie im Kopf.

## 1.37.0

### Einladungsliste für den Serienbrief

- Neue Druckansicht **Einladungsliste**: je eingeladener Person eine Karte mit
  **Anschrift** für den Umschlag, **Briefanrede** (wie im Kontaktmodul, eigene
  Anrede geht vor), dem **Einladungslink** als Text und einem **QR-Code**, der
  auf genau diese Einladung zeigt.
- Umschaltbar auf *nur mit Anschrift* – für den Versand – oder *nur Offene*
  für die Erinnerung; die QR-Codes lassen sich weglassen.
- Wer im Kontaktmodul keine Anschrift hat, steht gestrichelt umrandet dabei,
  und oben wird gezählt, wie viele das sind.
- Die **CSV der Gästeliste** trägt jetzt die Felder für den Serienbrief:
  Anrede, Titel, Vorname, Nachname, Organisation, Position, Straße, PLZ, Ort,
  Land und die Briefanrede – zusätzlich zu Rückmeldung, Code und Link.
- Die QR-Codes zeichnet der Browser mit der schon vorhandenen Bibliothek.

## 1.36.0

### Gästeliste zum Mitnehmen

- **Einlassliste drucken:** alle, die zugesagt haben, mit Kästchen zum
  Abhaken, Begleiterzahl, Vertretung und Nachricht – unten die Summe der
  erwarteten Personen. Das ist die Liste für den Eingang.
- **Ganze Liste drucken:** alle Eingeladenen mit ihrer Rückmeldung. Oben
  rechts lässt sich zwischen *alle*, *nur Zusagen* und *nur Offene*
  umschalten und die Nachrichten der Gäste aus- und einblenden.
- **CSV:** dieselbe Liste für Excel – mit E-Mail, Rufnummern, Einladungscode
  und fertigem Einladungslink. Weil darin Rufnummern und Codes stehen, gibt
  es die Datei nur für die Leitung.
- Beides steht in der Veranstaltung über der Gästeliste.

## 1.35.3

### Nach dem Test am laufenden Connector

Der Connector auf dem Webserver wurde von außen geprüft: Kopfzeilen, Ablage,
Endpunkte, Begrenzungen. Alles Wesentliche hielt; eine Kleinigkeit ist
nachgezogen:

- **PUT, DELETE und OPTIONS** beantwortete der Connector wie ein GET – also
  mit der Startseite. Jetzt kommt darauf ein sauberes `405` samt `Allow`.
  Geändert wurde dadurch nie etwas, aber es gehört sich nicht.

Connector Fassung 1.1.3.

## 1.35.2

### Connector zeigt nichts mehr

- Die **Startseite des Connectors nennt keine Zahlen mehr** – weder Fahrzeuge
  noch Veranstaltungen, Einladungen oder Wartendes, auch nicht die Fassung.
  Stattdessen steht dort ein **Feld für den Einladungscode**: Wer von der
  Einladung nur den Code abgetippt hat, kommt darüber zu seiner Veranstaltung.
- Die Zahlen gibt es weiterhin – aber nur **signiert für OV-Budget**. In der
  Verwaltung unter *Connectoren* gibt es dafür den Knopf **Zustand abfragen**:
  Fassung und PHP-Version, angemeldete Fahrzeuge, Veranstaltungen und
  Einladungen, Wartendes und der freie Platz auf der Platte.
- Solange die Kopplung aussteht, steht auf der Startseite die
  Einrichtungsanleitung – zu dem Zeitpunkt gibt es noch nichts zu verraten.
- Die Startseite verlangt jetzt ebenfalls https.

Connector Fassung 1.1.2; die Dateien auf dem Webserver bitte aktualisieren.

## 1.35.1

### Connector nachgehärtet

Nach einem Angriffstest gegen den Connector (Kopplung raten, Anfragen fälschen
und wiedereinspielen, aus Pfaden ausbrechen, Meldungen mitlesen, den Server
vollschreiben – 43 Versuche, alle abgewehrt) sind die Ecken nachgezogen, die
der Test nicht abdeckt:

- **Durchprobieren wird gebremst:** 60 Fehlgriffe je Anschluss und Stunde,
  danach 429. Wer die richtige Adresse hat, merkt davon nichts – gezählt wird
  nur, was ins Leere greift. Damit lassen sich kurze Einladungscodes nicht
  systematisch absuchen.
- **Kopfzeilen der offenen Seiten:** `Content-Security-Policy` (nur das eigene
  Skript, keine fremden Quellen), `frame-ancestors 'none'` und
  `X-Frame-Options: DENY` gegen Einbetten, `Cache-Control: no-store`.
- **`?p=info` entfernt** – die Melde-Seite brauchte den Endpunkt nicht, er war
  nur ein Orakel für gültige Zugänge.
- **Eingaben:** `?fz[]=…` und Ähnliches werden als das behandelt, was sie sind
  (keine Zeichenkette), statt als „Array".
- **Protokoll:** Steuerzeichen werden ersetzt, damit sich über eine
  Fehlermeldung keine eigenen Zeilen einschmuggeln lassen.
- **Aufräumen:** Unabgeholtes verschwindet nach 30 Tagen. Die Schutzdateien im
  Datenordner werden auch nachträglich angelegt.
- Ohne JavaScript sagen beide Seiten jetzt, warum es nicht geht.
- Neu in der Anleitung: was offen bleibt – der Code steht im Zugriffsprotokoll
  des Webservers, und `X-Forwarded-Proto` wird geglaubt.

Connector jetzt Fassung 1.1.1; die Dateien auf dem Webserver bitte
aktualisieren.

## 1.35.0

### Veranstaltungen

Neues Modul: Veranstaltungen anlegen, Geld im Blick behalten, einladen.

- **Termin und Ort**, Status (geplant, läuft, abgeschlossen, abgesagt),
  Fachgruppe und Beschreibung.
- **Budget:** ein Budgettopf und geplante Kosten; Buchungen aus dem
  Budgetmodul lassen sich einer Veranstaltung zuordnen. Die Seite stellt
  geplant und tatsächlich nebeneinander und listet alle Buchungen.
- **Dateien** je Veranstaltung – Rechnungen, Angebote, Programm; auf Wunsch
  mit dem Betrag als Merkposten. Bilder werden neu gespeichert und verlieren
  dabei ihre Metadaten.
- **Gästeliste** aus dem Kontaktmodul: einzeln, als ganzer Verteiler oder frei
  mit Namen. Rückmeldungen lassen sich auch von Hand eintragen.
- **Übersicht:** Zusagen, Absagen, Offene und die Gesamtzahl der Personen –
  eingeladene Person plus Begleiter.
- Anlegen und ändern darf die OV-Leitung; ob alle Mitglieder Veranstaltungen
  sehen, ist einstellbar.

### Einladungen über eine kurze Adresse

- Jede eingeladene Person bekommt einen eigenen **Einladungscode** aus Ziffern
  und Großbuchstaben, ohne die leicht verwechselbaren (0/O, 1/I/L). Die Länge
  ist einstellbar (Vorgabe sechs Zeichen).
- Der Code steht in einer möglichst kurzen Adresse, z. B.
  `https://i.example.de/AB23CD`. Ausgeliefert wird die Seite vom Connector.
- Dort stehen Titel, Zeitpunkt, Ort und ein eigener Hinweistext, dazu die
  Auswahl: *Ich nehme teil*, *Ich kann leider nicht teilnehmen* oder *Es kommt
  jemand für mich*. Wenn erlaubt, dazu „Mit wie vielen Begleitern kommen Sie?"
  und ein Feld für eine Nachricht.
- **Verschlüsselt wie die Standortmeldungen:** Die Rückmeldung wird im Browser
  für OV-Budget verschlüsselt. Der Connector kennt Titel, Zeitpunkt und Ort –
  die Seite muss sie zeigen –, aber keine Namen und keine Antworten. Von den
  Codes liegen dort nur Prüfsummen.
- Je Veranstaltung einstellbar: Begleiter je Person, Kommentare, Vertretungen,
  Rückmeldefrist. Nach der Frist nimmt die Seite nichts mehr an.
- Anmelden und Abholen laufen von allein (Vorgabe: alle zehn Minuten) und auf
  Knopfdruck. *Code neu* zieht eine einzelne Einladung zurück.

### Mehrere Connectoren

- Connectoren stehen jetzt unter *Verwaltung → Connectoren*; es können
  mehrere sein. Jeder trägt eine eigene Kopplung, eine kurze Adresse für
  Einladungen und seine Verwendung: **Fahrzeuge**, **Veranstaltungen** oder
  beides.
- Am Fahrzeug steht, über welchen Connector sein QR-Code läuft; beim Erzeugen
  lässt er sich auswählen, wenn es mehrere gibt.
- Der bisherige Connector wird beim Update samt Schlüsseln übernommen, seine
  Adresse wandert aus den Einstellungen in die Liste. Vorhandene QR-Codes
  bleiben gültig.
- Der Connector meldet sich jetzt als Fassung 1.1.0. Die Dateien auf dem
  Webserver bitte mit aktualisieren – für kurze Einladungsadressen braucht es
  dort außerdem eine Umschreibregel (liegt für Apache als `.htaccess` bei, für
  nginx steht sie in `connector/README.md`).

## 1.34.0

### Connector kennt die Fahrzeuge nicht mehr

- Bisher lagen Bezeichnung und Kennzeichen sowie der Zugang im Klartext in
  `daten/fahrzeuge.json` auf dem öffentlichen Webserver. Das ist jetzt anders:
  - Übertragen und gespeichert wird nur noch die **Prüfsumme** des Zugangs
    (SHA-256). Aus der Datei lässt sich kein gültiger QR-Code mehr bauen.
  - Bezeichnung und Kennzeichen stehen im **Anker der Adresse** (hinter dem
    `#`). Browser schicken ihn nicht mit – die Melde-Seite zeigt den Namen
    trotzdem, der Server erfährt ihn nie.
  - Auch die Ordner der wartenden Meldungen heißen nach der Prüfsumme.
- Damit liegen auf dem Server nur Prüfsummen, Geheimtext und Zeitpunkte.
- Die Zugänge werden nach dem Update einmal automatisch neu angemeldet.
  Wichtig: Bereits gedruckte QR-Codes bitte neu ausdrucken – ohne den Anker
  zeigt die Seite nur „Fahrzeug" statt der Bezeichnung.

## 1.33.1

### QR-Code: zweite Rückfrage vor folgenreichen Schritten

- *Neu erzeugen* und *Zurückziehen* fragen jetzt zweimal. Die erste Frage sagt,
  was passiert, die zweite fragt „Bist du wirklich sicher?" – beides betrifft
  einen Code, der im Fahrzeug hängt und danach unbrauchbar wäre.
- Dafür gibt es allgemein die Möglichkeit, an jeden Knopf eine zweite Rückfrage
  zu hängen (`data-confirm2`).

## 1.33.0

### Standort melden per QR-Code

- Neu im Repository: der **Connector** (Ordner `connector/`) – eine kleine
  PHP-Anwendung für einen öffentlich erreichbaren Webserver. In den Fahrzeugen
  hängt ein QR-Code; wer ihn scannt, meldet den Standort ohne Anmeldung und
  ohne Zugang zu OV-Budget.
- **Ende zu Ende verschlüsselt:** Das Handy verschlüsselt die Position im
  Browser für den Schlüssel von OV-Budget. Der Connector speichert nur
  Geheimtext und löscht ihn beim Abholen.
- **Kopplung:** einmalig mit einem Code, der auf dem Server in einer Datei
  steht; danach tauschen beide Seiten ihre öffentlichen Schlüssel aus und jede
  Anfrage ist signiert (mit Zeitfenster, Einmalkennung und Zweck).
- **Melde-Seite:** einmal senden, alle 60 oder alle 500 Sekunden – nur solange
  die Seite offen ist. Fahrzeugname und Kennzeichen stehen oben, das Namensfeld
  ist freiwillig und wird auf dem Gerät gemerkt.
- **In der Fahrzeugakte:** Knopf *QR-Code erzeugen*, Anzeige zum Aufhängen und
  Drucken, neu erzeugen und zurückziehen. Die Karte zeigt jede Meldung sofort;
  ins Journal kommt nur eine **Parkposition** (Vorgabe: ab 60 Minuten im
  selben Umkreis von 50 Metern, beides einstellbar).
- Begrenzungen gegen Missbrauch: 120 Meldungen je Fahrzeug und Stunde, 300 je
  Anschluss, höchstens 500 wartende Meldungen, nur über HTTPS.
- Der QR-Code wird im Browser gezeichnet – mit qrcode-generator 1.4.4 von
  Kazuhiko Arase (MIT), abgelegt unter `public/assets/js/qrcode.js`.

## 1.32.0

### „Jetzt Position setzen" am Handy

- Die Fahrzeugakte hat einen eigenen Abschnitt **Standort** – jetzt auch bei
  Fahrzeugen ohne Divera-Anbindung, mit Karte und Koordinaten.
- Neuer Knopf **Jetzt Position setzen**: Der Browser fragt um Erlaubnis und
  übermittelt den Standort des Geräts. Er wird am Fahrzeug gespeichert und
  mit Genauigkeit im Journal vermerkt.
- In der Akte steht, woher der Standort kommt: von Hand gesetzt oder aus
  Divera abgerufen.
- Hängt das Fahrzeug an Divera, überschreibt der nächste Abgleich die
  Position wieder; der Journaleintrag bleibt. Wie lange eine gesetzte Position
  stehen bleibt, regelt *Standort erneuern alle (Minuten)*.

## 1.31.0

### Karte in der Fahrzeugakte

- Hat ein Fahrzeug eine Position aus Divera, zeigt die Akte sie jetzt auf
  einer Karte von OpenStreetMap – mit Markierung, direkt in der Seite.
- Abschaltbar unter *Einstellungen → Fahrzeuge* (*Karte in der Fahrzeugakte
  zeigen*). Dann bleibt es beim bisherigen Verweis auf die große Karte. Die
  Karte wird vom Browser direkt bei OpenStreetMap geladen.

### Wie oft der Standort erneuert wird

- Neue Einstellung *Standort erneuern alle (Minuten)* unter Divera 24/7.
  Vorgabe 0 = mit jedem Abruf des Funkstatus (also alle 2 Minuten).
- Mit einem größeren Wert bleibt die letzte Position stehen, bis die Zeit um
  ist. Das spart Schreibzugriffe und hält die Karte ruhig, ohne den
  Funkstatus zu verlangsamen.

## 1.30.1

### Standort im Journal der Fahrzeugakte

- Bisher wurden die Koordinaten aus Divera nur am Fahrzeug gespeichert und bei
  jedem Abruf überschrieben – im Journal stand nichts davon.
- Jetzt steht der Standort **im Eintrag zum Funkstatuswechsel** mit dabei. So
  ist nachvollziehbar, wo das Fahrzeug bei „Einsatz übernommen" stand, ohne
  dass das Journal volläuft.
- Wer mehr will: *Einstellungen → Divera 24/7* → **Standortwechsel ins Journal
  ab (Meter)**. Ab dieser Strecke gibt es einen eigenen Eintrag mit alter und
  neuer Position. Vorgabe ist 0, also aus.

## 1.30.0

### Kacheln: Stempel für nicht einsatzbereite Fahrzeuge

- Über der Kachel liegt jetzt ein schräger Stempel, wenn das Fahrzeug nicht
  einsatzbereit ist. Auch „In Wartung" (rot) und „Ausgemustert" (grau)
  bekommen einen; alles andere bleibt ohne.

### Wünsche für ein Fahrzeug

- Ein Wunsch lässt sich einem Fahrzeug zuordnen, etwa ein Ersatzteil oder
  Ausstattung. Das Feld steht im Wunschformular, wenn es Fahrzeuge gibt.
- Die Fahrzeugakte zeigt einen eigenen Abschnitt mit den Wünschen für dieses
  Fahrzeug, samt Knopf **+ Wunsch** – das Fahrzeug ist dann vorausgewählt.
- In der Wunschliste lässt sich nach Fahrzeug filtern; im Wunsch selbst führt
  ein Verweis zur Fahrzeugakte.

## 1.29.0

### Fahrzeuge: sortieren, Kacheln, Favoriten

- Die Fahrzeugliste lässt sich **sortieren**: Name auf- und absteigend,
  Status, Fachgruppe, Kennzeichen, nächste Frist zuerst, offene Aufträge
  zuerst, Kilometerstand, Funkstatus oder zuletzt angelegt. Ausgemusterte
  stehen immer hinten.
- Neue **Kachelansicht** mit Titelbild, Status und Fristen; oben rechts lässt
  sich zwischen Liste und Kacheln umschalten. Sortierung und Ansicht merkt
  sich die Sitzung.
- **Favoriten:** Mit dem Stern lässt sich ein Fahrzeug anheften. In der
  Standardsortierung stehen angeheftete oben, und der Filter *Nur meine
  angehefteten* blendet den Rest aus. Die Auswahl gilt je Person; auf der
  Fahrzeugseite gibt es denselben Knopf.

### Instandsetzungsaufträge: Nummer der THW-Verwaltung

- Neues Feld neben der Auftragsnummer der Werkstatt. Die Verwaltung vergibt
  die Nummer, hier wird sie übernommen.
- Die Nummer steht in der Auftragsliste des Fahrzeugs unter der eigenen
  Nummer und lässt sich suchen; jede Änderung steht im Journal.

## 1.28.1

### Anmerkungen im Ausdruck

- Tagesordnung und Protokoll drucken die Anmerkungen zu den Talking Points
  jetzt klein unter dem jeweiligen Punkt mit.
- Einstellbar unter *Einstellungen → Besprechungen*: nur im Protokoll
  (Vorgabe), in Tagesordnung und Protokoll oder nie – und ob Name und Tag der
  Anmerkung dabeistehen.
- Oben in der Druckansicht lässt es sich für den einzelnen Ausdruck umschalten
  („mit Anmerkungen" / „ohne Anmerkungen"); der Schalter selbst wird nicht
  mitgedruckt.

## 1.28.0

### Talking Points: Anmerkungen und Diskussion

- Jeder Talking Point hat jetzt eine eigene Seite mit Beschreibung, Stand und
  einer **Diskussion**. Erreichbar über den Titel im Themenspeicher, im
  Archiv und auf der Besprechungsseite; dort steht auch die Zahl der
  Anmerkungen.
- Anmerkungen sind möglich, **solange der Punkt nicht abgeschlossen ist**
  (besprochen, beschlossen, abgelehnt oder zurückgezogen). Danach bleibt die
  Diskussion lesbar. Vertagte Punkte bleiben offen.
- Die eigene Anmerkung lässt sich wieder entfernen, die Leitung kann jede
  entfernen – beides nur, solange der Punkt offen ist.
- Neues Benachrichtigungsereignis: Wer den Punkt eingebracht oder schon
  mitdiskutiert hat, bekommt neue Anmerkungen gemeldet (über die
  Companion-App oder Web Push). Ein Tipp führt direkt zur Anmerkung.

## 1.27.9

### HTTP 401 beim Öffnen von Dateien am Handy

- Bilder, Dokumente und die Druckansichten öffneten sich in einem neuen Tab.
  Hinter dem Ingress von Home Assistant fehlt dort die Anmeldung – in der
  Companion-App kam deshalb „401". Diese Seiten öffnen jetzt im selben Tab;
  mit „Zurück" geht es weiter wie vorher.
- Links auf fremde Seiten (Produktseite eines Wunsches, Karte) öffnen weiter
  in einem neuen Tab.

## 1.27.8

### Am Handy: eine Datei auf einmal statt gar keine

- Wird auf einem Gerät mit Touch-Bedienung mehr als ein Foto ausgewählt,
  übernahmen manche Auswahldialoge gar nichts. Auf solchen Geräten fragt das
  Feld jetzt eine Datei auf einmal ab; ein Hinweis unter dem Feld sagt, dass
  weitere nach dem Hochladen hinzukommen können. Am Rechner bleibt die
  Mehrfachauswahl.

## 1.27.7

### Am Handy ließen sich keine Fotos auswählen

- Das Feld für Fotos hatte einen Filter (`accept="image/*"`). Manche
  Auswahldialoge auf dem Handy liefern damit gar keine Datei zurück: Die
  Galerie öffnet sich, man wählt Bilder aus, und im Formular bleibt alles
  leer. Der Filter ist jetzt weg – bei den Dokumenten gab es ihn nie, dort
  funktionierte die Auswahl deshalb. Welche Dateien erlaubt sind, prüft
  weiterhin die Anwendung beim Speichern.
- Die Größenprüfung im Browser leert die Auswahl nicht mehr stillschweigend.
  Stattdessen steht unter dem Feld, wie viele Dateien gewählt wurden und wie
  groß sie zusammen sind; ist etwas zu groß, wird es benannt und das
  Absenden gesperrt. Der bisherige Hinweis kam als Dialogfenster und konnte
  vom Browser unterdrückt werden.

## 1.27.6

### Dateien an Fahrzeugen: sagen, woran es hakt

- Schlägt das Hochladen fehl, weil der Ordner der Ablage fehlt oder für den
  Webserver nicht beschreibbar ist, steht das jetzt als Meldung da – mit Pfad
  und dem Benutzer, unter dem der Webserver läuft. Vorher passierte scheinbar
  nichts.
- Kommt gar keine Datei an (etwa weil sie zu groß für die Übertragung war),
  sagt die Meldung auch das.
- Beim Öffnen einer Datei wird jetzt unterschieden: Gibt es den Eintrag nicht,
  bleibt es bei „nicht gefunden". Ist der Eintrag da, aber die Datei fehlt in
  der Ablage, steht genau das da – vorher kam nur eine nackte 404.
- Neu in der Verwaltung: die Karte **Dateiablage** mit Pfad, Schreibrecht,
  Anzahl der Dateien und den Einträgen, zu denen keine Datei mehr existiert.

## 1.27.5

### Links in Benachrichtigungen: Panel-Adresse wird erkannt

- Zeigt die hinterlegte Adresse auf das Ingress-Panel (`…/hassio/ingress/…`)
  oder ist es ein App-Verweis (`homeassistant://…`), hängt die Anwendung
  keinen Pfad mehr an. Home Assistant reicht ihn ohnehin nicht weiter; der
  Link blieb dadurch nur unnötig lang.
- Neuer Platzhalter `{pfad}`: Wer die Anwendung unter einer eigenen Adresse
  erreicht, bestimmt damit, wo der Pfad eingesetzt wird.
- Der Hinweistext in den Einstellungen sagt jetzt, welche Adresse taugt – die
  aus der Browserzeile enthält ein wechselndes Token und gehört nicht dorthin.

## 1.27.4

### Klarere Meldungen beim Testversand

- Antwortet Home Assistant mit einem Fehler, steht jetzt der Grund aus der
  Antwort dabei statt nur „400: Bad Request", dazu der aufgerufene Dienst.
- Kennt Home Assistant das eingetragene Ziel nicht, sagt die Meldung das und
  zählt die vorhandenen notify-Dienste auf.
- Dienste, die mit dem Feld für den Link nichts anfangen können, bekommen die
  Nachricht automatisch ein zweites Mal ohne diesen Zusatz.
- Lässt sich eine Nachricht nicht als JSON verpacken, wird das gemeldet,
  statt eine leere Anfrage zu schicken.

## 1.27.3

### Ursache gefunden: Das Add-on sah die Container-Umgebung gar nicht

- Das Basisimage von Home Assistant startet die Anwendung über s6-overlay.
  Dienste erben dort die Umgebung des Containers **nicht** – sie liegt als
  einzelne Dateien unter `/run/s6/container_environment`. Deshalb fehlten
  `SUPERVISOR_TOKEN` (Benachrichtigungen, MQTT-Zugang vom Supervisor) und
  auch `TZ`. Das Startskript liest die Umgebung jetzt selbst ein.
- Zusätzlich liest die Anwendung das Token notfalls direkt aus dieser Ablage.
- Unter *Verwaltung → Home Assistant* steht, woher der Zugang stammt.

## 1.27.2

### „SUPERVISOR_TOKEN fehlt" beim Lesen der Benachrichtigungsziele

- Der Webserver-Prozess bekommt die Umgebungsvariablen des Containers nicht
  zuverlässig mit; dadurch fand die Seite kein Token für Home Assistant,
  obwohl das Add-on eines hat. Der Start legt es jetzt zusätzlich in einer
  Datei ab, die nur der Webserver lesen darf.
- Der ältere Name `HASSIO_TOKEN` wird ebenfalls akzeptiert.
- Unter *Verwaltung → Home Assistant* steht jetzt, ob ein Zugang vorliegt und
  woher er stammt.

## 1.27.1

### Testnachricht direkt im Profil

- Unter *Mein Profil* steht jetzt neben „Abmelden" ein Knopf
  **Testnachricht schicken** – er geht an die angemeldeten Browser dieser
  Person. Vorher ging das nur über die Verwaltung.
- Wer ein Ziel in Home Assistant hinterlegt hat, findet daneben einen eigenen
  Testknopf für die Companion-App.
- Nach dem An- oder Abmelden lädt die Seite neu, damit der Testknopf sofort
  passt. War die Anmeldung abgelaufen, sagt die Meldung das und der Eintrag
  wird entfernt.

## 1.27.0

### Benachrichtigungen im Browser (Web Push)

- Neben der Companion-App gibt es jetzt echten Web Push: Meldungen erscheinen
  auch bei geschlossener Seite, ohne dass Home Assistant auf dem Gerät nötig
  ist. Wer beide Wege eingerichtet hat, bekommt die Meldung über beide.
- **Einrichtung:** in den Einstellungen einschalten, unter *Verwaltung → Home
  Assistant* einmalig die VAPID-Schlüssel erzeugen, danach meldet sich jede
  Person im eigenen Profil mit ihren Geräten an. Dort steht auch, welche
  Geräte angemeldet sind und wann sie zuletzt erreicht wurden.
- Verschlüsselung und Anmeldung beim Push-Dienst sind nach RFC 8291 und
  RFC 8292 selbst umgesetzt – ohne Fremdbibliothek, nur mit OpenSSL.
- Abgelaufene Anmeldungen (Browser neu aufgesetzt) werden beim Versand
  automatisch entfernt.
- Nötig ist HTTPS; über den Ingress von Home Assistant ist das gegeben. Auf dem
  iPhone muss die Seite zum Home-Bildschirm hinzugefügt sein.

## 1.26.0

### Benachrichtigungen über Home Assistant

- Meldungen gehen über `notify.<Ziel>` an die Companion-App: neue Aufgabe,
  fällige und überfällige Aufgaben, neuer Wunsch zur Freigabe, freigegebener
  eigener Wunsch, neue Instandsetzungsmeldung, Fahrzeugausfall, ablaufende
  Fristen und die Besprechung am nächsten Tag.
- **Je Person ein Ziel:** im eigenen Profil oder über die Benutzerverwaltung;
  die Auswahl kommt aus Home Assistant. Wer nichts hinterlegt, bekommt nichts.
  Meldungen lassen sich je Person und je Ereignis abschalten.
- **Warteschlange statt Warten:** Ereignisse werden eingereiht, der
  Minutenlauf schickt sie los und wiederholt bis zu dreimal. Der Verlauf samt
  Fehlergrund steht unter *Verwaltung → Home Assistant*, dort gibt es auch
  eine Testnachricht.
- Mit hinterlegter Adresse führt ein Tipp auf die Meldung direkt zum Vorgang.
- Die täglichen Erinnerungen laufen ab der eingestellten Stunde (Vorgabe 7 Uhr).

## 1.25.2

### Home Assistant: Meldung im Änderungsprotokoll schlug fehl

- Nach *Jetzt senden* erschien die Meldung „audit(): Argument #2 ($entity)
  must be of type string, null given". Gesendet wurde trotzdem alles; nur der
  Protokolleintrag scheiterte. Jetzt steht dort ordentlich „mqtt".
- Neuer Test: Kein Aufruf von `audit()` oder `flash()` in der ganzen Anwendung
  übergibt `null`, wo Text erwartet wird.

## 1.25.1

### Start schlug fehl: Rufnummern-Wanderung fand ihre Funktion nicht

- Die Wanderung aus 1.24.0 lud `contacts.php`, um Rufnummern umzuschreiben.
  `phone_human()` war aber nach `util.php` umgezogen. Folge: `PHP Fatal error:
  Call to undefined function phone_human()` beim Start, der Container startete
  in einer Schleife neu. Jetzt wird die richtige Datei geladen.
- Neuer Test: Jede Funktion, die eine Wanderung aufruft, muss entweder
  eingebaut sein oder aus einer Datei stammen, die `migrate.php` selbst lädt.

## 1.25.0

### Home Assistant: Kennzahlen über MQTT

- Neue Seite *Verwaltung → Home Assistant*: Der Ortsverband erscheint in Home
  Assistant als Gerät „OV-Budget" mit Sensoren für Budget, Wünsche, Aufgaben,
  Themen, nächste Besprechung, Fahrzeuge, offene Instandsetzungsaufträge und
  fällige Fristen. Die Entitäten legt Home Assistant selbst an (MQTT
  Auto-Discovery).
- **Zugang ohne Tipparbeit:** Ist das Mosquitto-Add-on installiert, holt sich
  das Add-on Host, Benutzer und Passwort beim Start vom Supervisor. Ein eigener
  Broker lässt sich in den Einstellungen eintragen.
- **Je Fahrzeug** auf Wunsch ein eigenes Gerät mit Status, Funkstatus, HU, SP,
  Kilometerstand und offenen Aufträgen – und, wenn gewünscht, dem Standort aus
  Divera auf der Karte.
- Gemeldet wird alle 5 Minuten (einstellbar), die Anmeldung der Entitäten
  einmal täglich. *Jetzt senden* und *Entitäten entfernen* gibt es als Knopf.
- Gemeldet werden nur Zahlen, Zeitpunkte und Fahrzeugdaten – keine Namen.

## 1.24.0

### Kontakte: anrufen und mailen mit einem Tipp

- Rufnummern und E-Mail-Adressen sind in der Kontaktliste, im Verteiler und im
  Bearbeiten-Formular anklickbar (`tel:` und `mailto:`). Am Handy wählt ein
  Tipp direkt, am PC öffnet sich ein Softphone, falls eingerichtet.
- In der Handy-Ansicht der Kontaktliste standen bisher weder Nummer noch
  E-Mail – jetzt stehen Mobil, Telefon und E-Mail dort antippbar.
- **Rufnummern international:** Beim Speichern und beim Import wird aus
  „0151 123456" die Form „+49 151 123456". Erkannt werden Schreibweisen mit
  Klammern, Schrägstrich, Bindestrichen und „(0)"; steht eine zweite Nummer im
  Feld, zählt die erste. Text statt Nummer bleibt unverändert.
- Die Landesvorwahl ist einstellbar (Einstellungen → Allgemein, Vorgabe +49).
- Beim nächsten Start werden bestehende Kontakte einmalig umgeschrieben.

## 1.23.0

### Instandsetzungsaufträge: Fotos je Auftrag

- Jeder Auftrag hat jetzt eine eigene **Fotogalerie** mit Vorschaubildern,
  getrennt von den Dokumenten (Kostenvoranschlag, Werkstattbericht, Rechnung).
- **Beim Melden fotografieren:** Das Formular „Auftrag / Meldung" nimmt Fotos
  direkt entgegen; am Handy bietet es die Kamera an. Weitere Fotos lassen sich
  jederzeit am Auftrag ergänzen.
- Die Auftragsliste des Fahrzeugs zeigt, wie viele Fotos und Dokumente hängen.
- Wie bisher werden große Fotos verkleinert und verlieren dabei ihre Metadaten
  (etwa den Aufnahmeort); jedes Hinzufügen und Entfernen steht im Journal.

## 1.22.0

### Themenspeicher: Archiv und Status „Abgelehnt“

- Neuer Reiter **Archiv** im Themenspeicher: alle Themen, die auf einer
  Besprechung standen, und abgeschlossene Themen ohne Besprechung. Mit
  Besprechung und Datum, Status, Ergebnis, Verantwortlichen und den daraus
  entstandenen Aufgaben (erledigte durchgestrichen). Vertagte Themen zeigen,
  woher sie kamen und wo sie weitergingen.
- Filter nach Suchbegriff (auch im Ergebnis), Status, Fachgruppe und Zeitraum.
  Gezeigt werden die neuesten 300 Themen.
- Neuer Status **Abgelehnt** für Talking Points. Er gilt als abschließend:
  Das Thema verlässt die offenen Themen und steht im Archiv. Mit
  Status-Rückmeldung wird der Divera-Eintrag „Abgeschlossen“.

## 1.21.0

### Divera-Formulare: Bearbeitungsstand zurückmelden

- Neu je Formular: *Status der Einträge in Divera setzen* (standardmäßig aus).
  Übernommene Einträge werden **Weitergeleitet**, freigegebene Wünsche und
  Themen auf einer Tagesordnung **In Bearbeitung**, bestellte, beschaffte,
  abgelehnte Wünsche sowie besprochene Themen **Abgeschlossen**.
- Welche Wunsch-Status „In Bearbeitung“ bzw. „Abgeschlossen“ auslösen, ist in
  den Einstellungen unter Divera 24/7 einstellbar.
- Es geht nur vorwärts: Einen in Divera von Hand weitergeschalteten Status
  erkennt der Abruf und dreht ihn nicht zurück.
- Der Abgleich läuft mit dem automatischen Abruf, nach jedem manuellen Import
  und per Knopf *Status jetzt abgleichen*. Höchstens 25 Meldungen je Durchlauf.
  Beim ersten Fehler (etwa fehlenden Rechten) wird abgebrochen und protokolliert.

## 1.20.1

### Cron-Token nicht mehr im Klartext

- Unter *Verwaltung → Divera 24/7* steht der Cron-Aufruf jetzt mit verdecktem
  Token. **Token anzeigen** blendet ihn bei Bedarf ein, **Befehl kopieren**
  legt den vollständigen Aufruf in die Zwischenablage, ohne ihn zu zeigen.
- Der Aufruf nutzt das allgemeine Cron-Token, falls gesetzt, sonst das
  Divera-Token – genau wie `cron.php` selbst.
- In den Einstellungen sind beide Cron-Tokens jetzt Passwortfelder: Ein leeres
  Feld behält den gespeicherten Wert. Mit dem neuen Haken *gespeicherten Wert
  löschen* lässt sich ein Token (und jedes andere Passwortfeld) entfernen.

## 1.20.0

### Themenspeicher: Themen über ein Divera-Formular einreichen

- Ein eingebundenes Divera-Formular kann jetzt entweder **Wünsche** (wie
  bisher) oder **Themen für Besprechungen** liefern. Beim Einbinden wählt man
  „Als Wunschformular“ oder „Als Themenformular“, später lässt es sich in der
  Feldzuordnung umstellen.
- Jeder Eintrag eines Themenformulars wird ein Talking Point im
  Themenspeicher. Zuordenbar sind Thema, Beschreibung, Fachgruppe, Priorität,
  Zeitbedarf und „Eingereicht von“; die Felder werden anhand ihrer Namen
  vorgeschlagen. Nicht zugeordnete Felder und Anhänge werden in der
  Beschreibung genannt.
- Passt der Einreichername zu einem Benutzer, gilt das Thema als von dieser
  Person eingebracht. Sonst steht der Name am Thema („eingebracht von …
  · über Divera“).
- Der automatische Abruf berücksichtigt Themenformulare wie Wunschformulare.
  Im Themenspeicher holt **Aus Divera abrufen** neue Einreichungen sofort.
  Dort steht auch ein Hinweis, über welches Formular man Themen einreichen kann.
- Jede Einreichung wird nur einmal übernommen. Das Divera-Protokoll verlinkt auf
  das entstandene Thema.

## 1.19.0

### Besprechungen: Aufgaben direkt aus der Sitzung

- **Aufgaben wissen, woher sie kommen:** Jede Aufgabe kann auf ihre
  Besprechung und ihren Talking Point verweisen. In der Aufgabe steht
  „Aus Besprechung …" mit Link zurück.
- **+ Aufgabe je Punkt:** Öffnet das normale Aufgabenformular, vorausgefüllt
  mit Titel, festgehaltenem Ergebnis, Hintergrund, Fachgruppe und Priorität.
  Zuständigkeit (auch einzelne Personen) und Frist wählt man selbst. Aus einem
  Punkt dürfen mehrere Aufgaben entstehen; nach dem Speichern geht es zurück in
  die Besprechung.
- **Freie Aufgaben:** „+ Aufgabe" im neuen Abschnitt „Aufgaben aus dieser
  Besprechung" legt eine Aufgabe ohne Talking Point an, die trotzdem zur
  Besprechung gehört.
- **Talking Points als Aufgaben übernehmen:** Mehrere Punkte auf einmal, mit
  gemeinsamer Zuständigkeit (wie der Punkt, ganzer OV, Fachgruppe, Funktion
  oder Person) und optionaler Frist. Vorausgewählt sind Punkte mit Ergebnis,
  aus denen noch keine Aufgabe entstanden ist.
- **Überblick:** Die Besprechung listet alle ihre Aufgaben mit Zuständigkeit,
  Frist und Status, jeder Punkt zeigt seine eigenen. Das gedruckte Protokoll
  enthält eine Aufgabenliste.
- Bereits früher aus Talking Points angelegte Aufgaben werden beim Start ihrer
  Besprechung zugeordnet.

## 1.18.0

### Wünsch dir was: Divera-Import an die echte Schnittstelle angepasst

Geprüft gegen die Dokumentation der Divera-Formularschnittstelle
(<https://api.divera247.com/docs/api_v2_reporttype.yaml>). Der bisherige
Import passte nicht dazu:

- **Falsche Pfade:** Formulare heißen bei Divera `reporttypes`, ihre Einträge
  `reports`. Die bisherigen Vorgaben (`/v2/forms`, `/v2/forms/{form_id}/entries`)
  führten ins Leere. Wer sie nicht selbst geändert hatte, bekommt beim Start
  die richtigen.
- **Werte gingen verloren:** Divera liefert jedes Feld als Paar aus
  Felddefinition und Wert. Der Import las nur die Feldnamen – jeder Wunsch hieß
  „Divera-Import …" und stand auf 0 €. Jetzt kommen Bezeichnung, Anzahl,
  Betrag, Frist und alle anderen Felder an.
- **Auswahlfelder:** Bei Auswahl, Liste und Mehrfachauswahl liefert Divera die
  Kennung der Option statt ihres Textes. Der Import übersetzt sie jetzt
  („hoch", „Bergungsgruppe", „Einsatz, Ausbildung"). Überschriften-Felder
  fallen weg.
- **Mehr als 50 Einträge:** Divera liefert 50 je Seite; der Import holt jetzt
  alle Seiten.
- **Zuordnung vorgeschlagen:** „Formularfelder abrufen" liest die Felder auch
  aus der Formulardefinition – es muss also noch kein Eintrag vorhanden sein –
  und füllt leere Zuordnungen mit einem Vorschlag (Bezeichnung, Anzahl,
  Nettobetrag, Dringlichkeit …). Vorhandene Zuordnungen bleiben.
- **Anhänge:** Divera liefert Dateianhänge verschlüsselt aus, sie lassen sich
  nicht übernehmen. Der Wunsch vermerkt stattdessen, wie viele Dateien in
  Divera hängen.
- Die Formularschnittstelle verlangt den **persönlichen Accesskey**; ist er
  hinterlegt, wird er dafür genommen.
- Der automatische Formular-Import läuft nicht mehr im Minutentakt, sondern
  alle 15 Minuten (einstellbar) – ein Abruf kann jetzt mehrere Seiten umfassen.
- Das Änderungsprotokoll bekam bisher jede Minute einen Eintrag „divera.cron",
  auch ohne Import. Jetzt nur noch, wenn etwas angelegt wurde oder schiefging.

## 1.17.1

- **Build repariert:** Version 1.17.0 ließ sich nicht installieren. Das
  Dockerfile kopiert seit dieser Version den Änderungsverlauf in den Container,
  die `.dockerignore` schloss aber alle `*.md`-Dateien vom Build aus – der
  Build brach ab, weil `CHANGELOG.md` fehlte. Die Datei ist jetzt ausdrücklich
  zugelassen.

## 1.17.0

- **Versionsanzeige:** Unten auf jeder Seite steht jetzt, welche Version läuft.
  Ein Klick darauf öffnet **„Was ist neu"** mit den letzten Änderungen aus
  diesem Verlauf.
- **Beschreibung im Add-on-Store:** Das Info-Fenster von Home Assistant zeigt
  jetzt eine Übersicht aller Funktionen (neue Datei `README.md` im Add-on),
  die Kurzbeschreibung nennt alle Module.
- Die Add-on-Option `zeitzone` hat eine Beschriftung und Erklärung und steht
  in der Dokumentation.

## 1.16.1

### Einstellungen: Schalter gingen beim Speichern anderer Gruppen aus

- **Fehler behoben:** Das Speichern einer Gruppe unter *Verwaltung →
  Einstellungen* setzte **alle** Ja/Nein-Schalter der ganzen Anwendung, nicht
  nur die der angezeigten Gruppe. Da ein nicht angehakter Schalter im Formular
  gar nicht mitgeschickt wird, standen danach alle Schalter der anderen
  Gruppen auf „aus" – etwa der Stein.APP-Abgleich, nachdem man unter
  „Divera 24/7" gespeichert hatte. Jetzt wird nur die angezeigte Gruppe
  gespeichert.
- Interne Merkwerte (letzter Abruf, Pause nach Rate Limit, offene
  Zuordnungen) standen bisher als Textfelder unter „Allgemein" und wurden beim
  Speichern mit veralteten Werten überschrieben. Sie liegen jetzt in einer
  eigenen, unsichtbaren Gruppe.
### Stein.APP und Divera gleichzeitig

- Beide Abgleiche laufen unabhängig: Scheitert einer (etwa mit einem
  Datenbankfehler), laufen die anderen im Minutentakt trotzdem weiter.
  Bisher brach ein Fehler beim Stein-Abgleich auch den Divera-Abruf ab.
- Jeder Abgleich läuft nur einmal zur Zeit. Treffen Minutentakt und ein
  Seitenaufruf zusammen, wartet der zweite – und prüft danach frisch, ob
  überhaupt noch abgerufen werden muss. So gibt es keinen doppelten Aufruf
  gegen das Rate Limit der Stein.APP.
- Einträge ins Journal werden je Fahrzeug nacheinander geschrieben. Zwei
  gleichzeitige Einträge konnten sonst auf denselben Vorgänger zeigen, und
  die Prüfung hätte fälschlich eine Veränderung gemeldet.
- Beide schreiben in getrennte Felder: Status, HU und SP kommen aus der
  Stein.APP, Funkstatus, Position und Besatzung aus Divera. Kennzeichen, ISSI
  und Funkrufname füllt Divera nur, wenn sie leer sind – die Werte können
  also nicht hin- und herspringen.

### Hinweis

- Einmal wieder einschalten ist nötig: Schalter, die der Fehler schon
  ausgeschaltet hat, bleiben aus – welche vorher an waren, lässt sich nicht
  mehr erkennen. Bitte die Gruppen Stein.APP, Divera 24/7, Fahrzeuge, Budget,
  Kontakte und Besprechungen einmal durchsehen.

## 1.16.0

### Fahrzeugdaten aus Divera 24/7

- **Funkstatus als Fahrtenbuch:** Die Anwendung ruft den FMS-Status der
  Fahrzeuge ab (`/api/v2/pull/vehicle-status`, Vorgabe alle 2 Minuten) und
  schreibt jeden Wechsel mit Uhrzeit und Freitext ins Journal der
  Fahrzeugakte – Rubrik *Funkstatus*. Der aktuelle Status steht farbig in der
  Fahrzeugliste und in der Akte.
- **Letzte Position** mit Link auf OpenStreetMap und die **Besatzung**, die in
  Divera zugeordnet ist. Beides lässt sich abschalten.
- **Stammdaten:** OPTA und RIC als neue Felder am Fahrzeug, dazu Kennzeichen
  und ISSI, wenn bei uns noch nichts steht (`/api/v3/vehicles`, Vorgabe
  stündlich). Die v3-Schnittstelle ist bei Divera noch Beta und braucht einen
  persönlichen Accesskey mit Verwaltungsrechten.
- **Zuordnung:** Divera-Fahrzeuge werden über ISSI (auch eine von mehreren),
  Kennzeichen (egal ob mit Leerzeichen oder Bindestrich) oder Funkrufname
  erkannt – nur wenn genau eines passt. Der Rest steht unter
  *Verwaltung → Divera-Fahrzeuge* zum Zuordnen, mit Protokoll der Abrufe.
- Das Journal kennt jetzt die Quelle *Divera*; Suche in der Fahrzeugliste auch
  nach OPTA.
- Bestehende Installationen bekommen die neuen Spalten beim nächsten Start.

## 1.15.0

### Bilder und Dokumente an Fahrzeugen und Aufträgen

- **Bilder** je Fahrzeug in einer Galerie. Das erste Bild wird Titelbild und
  erscheint in der Fahrzeugliste und oben in der Akte; ein anderes lässt sich
  mit einem Klick zum Titelbild machen.
- **Dokumente** je Fahrzeug – Fahrzeugschein, Prüfberichte, Anleitungen. Welche
  Dateitypen erlaubt sind, steht in *Einstellungen → Fahrzeuge*. HTML, SVG,
  PHP und Ähnliches kommen nie durch, auch wenn man sie dort einträgt; eine
  Datei, deren Inhalt nicht zur Endung passt, wird abgelehnt.
- **An Aufträgen**: Fotos vom Schaden, Kostenvoranschlag, Rechnung. Bilder
  werden dabei selbst erkannt. In der Fahrzeugakte stehen sie mit Verweis auf
  den Auftrag.
- **Fotos vom Handy** werden neu gespeichert. Dabei fallen die Metadaten weg,
  auch der Aufnahmeort. Galeriebilder werden zusätzlich auf 1600 Pixel
  verkleinert, gedreht, falls das Handy nur eine Drehangabe gespeichert hat,
  und bekommen ein Vorschaubild. Fotos, die als Dokument hochgeladen werden
  (etwa der Fahrzeugschein), behalten ihre Auflösung. PDFs und andere
  Dokumente bleiben unverändert.
- Hochladen dürfen alle, die Schäden melden dürfen; Entfernen und Titelbild
  setzen die Leitung. Jedes Hinzufügen und Entfernen steht im Journal, das eine
  eigene Rubrik *Dateien* bekommt.
- Das Add-on bringt dafür die PHP-Erweiterungen GD und EXIF mit. Ohne sie
  werden Bilder unverändert gespeichert.

### Kleinigkeiten

- Veraltete Aufrufe für PHP 8.5 ersetzt (`finfo_close`, `imagedestroy`), auch
  bei den Anlagen der Wünsche.

## 1.14.0

### ISSI am Fahrzeug

- Fahrzeuge haben jetzt ein eigenes Feld für die **ISSI** (Funkrufkennung).
  Sie steht in der Fahrzeugliste unter Bezeichnung und Funkrufname, in den
  Stammdaten der Akte und lässt sich im Formular pflegen. Mehrere Kennungen
  in einem Feld („7120028, 7120029, 7140977") sind möglich.
- Die **Suche** in der Fahrzeugliste findet Fahrzeuge auch über die ISSI.
- Der Abgleich mit der Stein.APP übernimmt die ISSI, solange im Fahrzeug nichts
  Eigenes steht; ändert sie sich dort, zieht sie nach. Jede Änderung steht im
  Journal.
- Bestehende Installationen bekommen die Spalte beim nächsten Start.

## 1.13.1

- An echten Daten eines Ortsverbands geprüft: Das THW-Kennzeichen steht in der
  Schnittstelle im Feld `name`. Auch die Schreibweise mit zwei Leerzeichen
  („THW  99020") wird sauber übernommen.
- Beim automatischen Anlegen ist die **Bezeichnung** jetzt das Feld
  „Fahrzeug / Bez." der Stein.APP (`label`) – vorher wurden Bezeichnung,
  Funkrufname und Kennzeichen aneinandergehängt.

## 1.13.0

### Antworten der Stein.APP mitschneiden

Zur Fehlersuche gibt es einen Schalter *Antworten der Stein.APP mitschneiden*
(*Einstellungen → Stein.APP*, standardmäßig aus).

- Ist er an, wird jede Antwort der Schnittstelle als Datei abgelegt – auch
  Fehlerantworten wie „404" oder „429".
- Unter *Verwaltung → Stein.APP* stehen die Mitschnitte zum **Herunterladen**,
  mit Zeitpunkt und Größe, und lassen sich dort auch alle löschen.
- **Der API-Schlüssel steht nicht darin.** Zusätzlich werden Felder, deren Name
  nach einem Geheimnis klingt (`secret`, `token`, `password`, `webhookSecret`
  und ähnliche), durch `***` ersetzt – auch tief verschachtelt.
- Jede Datei enthält Zeitpunkt, angefragte Adresse, HTTP-Status und die
  Antwort als gültiges JSON. Antworten, die kein JSON sind, stehen als Text
  darin.
- Aufbewahrt werden die letzten 20 Dateien, ältere räumt die Anwendung selbst
  weg. Herunterladen darf nur die Administration.

## 1.12.1

### Kennzeichen aus dem Feld der Stein.APP

- Das Feld *THW-Kennzeichen* der Stein.APP wird jetzt direkt genommen. In der
  Schnittstelle heißt es nicht so – es steckt im Feld `name`. Steht dort nur
  ein Kennzeichen, wird es **unverändert** übernommen, also auch „THW 99020"
  mit Leerzeichen statt Bindestrich.
- Ändert sich das Kennzeichen in der Stein.APP, zieht es nach – aber nur, wenn
  es von dort stammt. Ein von Hand eingetragenes bleibt stehen.
- In der Fahrzeugakte gibt es für die Administration den aufklappbaren Punkt
  **Rohdaten aus der Stein.APP**. Dort steht, was die Schnittstelle je Fahrzeug
  wirklich liefert.

## 1.12.0

### Stein.APP: Abgleich an die Spezifikation angepasst

Grundlage sind jetzt die offizielle Spezifikation
(<https://stein.app/api/api/doc/api-doc.yaml>) und die Hinweise unter
<https://stein.app/api/api/doc/intro>.

- **Kennzeichen** werden übernommen. Ein eigenes Feld dafür kennt die
  Schnittstelle nicht, deshalb liest die Anwendung es aus Bezeichnung, Name,
  Funkrufname und Bemerkung – und trägt es ein, solange im Fahrzeug keines
  steht. Das gilt nicht mehr nur beim Anlegen, sondern bei jedem Abgleich; der
  Fund steht in der Fahrzeugakte.
- Neu mitgeführt wird, ob ein Fahrzeug **in der Stein.APP gelöscht** wurde.
  Gelöschte Fahrzeuge werden nicht mehr automatisch angelegt.
- Fehlende Ja/Nein-Angaben gelten als „nein". Der erste Abgleich meldet dadurch
  keinen Wechsel des Einsatzvorbehalts mehr, den es nie gab.
- Die Fahrzeugakte zeigt unter **Stand in der Stein.APP** Status, Kategorie,
  ISSI, Einsatzvorbehalt, Bemerkung, HU und SP sowie wer dort zuletzt etwas
  geändert hat. Die Verknüpfung lässt sich dort auch lösen.
- **Verbindung testen** in *Verwaltung → Stein.APP* prüft den Schlüssel über
  einen eigenen, sehr kleinen Endpunkt, ohne die Fahrzeuge abzurufen.

### Rate Limit und Webhook

- Die Grenzen sind jetzt bekannt: **20 Anfragen je Minute und IP**, sonst
  **eine Stunde Sperre**. Nach HTTP 429 pausiert der Abruf deshalb eine Stunde
  statt wie bisher 30 Minuten.
- Antwortet die Stein.APP mit 404, weist die Meldung auf die Sperre für
  IP-Adressen außerhalb Deutschlands hin.
- **Webhook**: Neue Adresse `/webhook.php`. Trägt man sie in der Stein.APP ein
  und hinterlegt das Webhook-Secret in den Einstellungen, meldet die Stein.APP
  Änderungen von selbst – das ist schonender als regelmäßiges Abfragen. Der
  Aufruf wird über den Header `X-Secret` geprüft; abgeglichen wird höchstens
  alle 30 Sekunden. Die Adresse muss von außen erreichbar sein.
- *Verwaltung → Stein.APP* nennt die Grenzen und den Zustand des Webhooks.

## 1.11.2

- Beschriftungen und Hinweistexte der Einstellungen werden beim Start
  aufgefrischt. Bisher wurden sie nur beim allerersten Start angelegt – wer
  schon eine Installation hatte, sah neben einer Option weiterhin den alten
  Erklärtext. Betrifft nur die Texte; die eingestellten Werte bleiben
  unverändert.

## 1.11.1

### Zeitzone

- Der Container stellt die Zeitzone jetzt immer ein – für die Anwendung **und**
  die mitgelieferte MariaDB. Vorher lief die Datenbank in UTC, weshalb im
  Protokoll der Stein.APP-Abrufe Zeiten zwei Stunden daneben standen.
- Neue Add-on-Option **`zeitzone`** (Vorgabe `Europe/Berlin`). Ohne Angabe gilt
  die von Home Assistant übergebene `TZ`, sonst Europe/Berlin.
- Bei einer externen Datenbank setzt die Anwendung die Zeitzone der Verbindung
  passend zu PHP – auch über den Wechsel auf Sommerzeit hinweg.
- Die Startseite der Verwaltung warnt, wenn die Zeit der Anwendung und die der
  Datenbank um mehr als zwei Minuten auseinandergehen.

### Automatisch angelegte Fahrzeuge

- Die Einstellung *Unbekannte Fahrzeuge selbst anlegen* legt eine Akte nur noch
  dann an, wenn ein **Kennzeichen** erkennbar ist: in einem Kennzeichenfeld der
  Stein.APP oder im Text (THW-84321, HB-XY 456). Anhänger, Aggregate und Geräte
  ohne Kennzeichen erscheinen weiterhin in der Verwaltung zum Zuordnen, dort mit
  dem Hinweis „kein Kennzeichen erkannt".
- Das erkannte Kennzeichen wird in die neue Akte übernommen – auch beim
  Zuordnen von Hand.

## 1.11.0

### Neues Modul: Fahrzeuge mit Fahrzeugakte

- **Fahrzeugstamm** mit Bezeichnung, Funkrufname, Kennzeichen, Art, Fachgruppe,
  Technik, Standort und den Fristen **HU, SP und UVV**. Abgelaufene und bald
  fällige Fristen stehen in der Liste, in der Akte und auf der Startseite.
- **Fahrzeugakte mit Journal:** Jede Änderung an den Stammdaten, jeder
  Auftragsschritt, jede Notiz und jede Meldung aus der Stein.APP landet als
  Eintrag im Journal. Einträge lassen sich **nicht ändern und nicht löschen** –
  es gibt dafür keine Funktion. Zusätzlich trägt jeder Eintrag die Prüfsumme
  des vorherigen; „Journal auf Veränderungen prüfen" rechnet die Kette nach und
  meldet, wenn jemand an der Datenbank vorbei etwas verändert oder gelöscht hat.
- **Instandsetzungsaufträge** mit fortlaufender Nummer (z. B. 2026-0007), Art,
  Priorität, Werkstatt, Auftragsnummer der Werkstatt, geschätzten und
  tatsächlichen Kosten sowie einem Bearbeitungsstand von *Gemeldet* bis
  *Erledigt*. Ein Auftrag kann als „Fahrzeug steht still" markiert werden.
- Mitglieder dürfen **Schäden melden** und ins Journal schreiben (abschaltbar);
  Stammdaten und Auftragsstand pflegt die Leitung.

### Schnittstelle zur Stein.APP

- Regelmäßiger Abgleich über `GET /assets/?buIds=<BU-ID>` mit Bearer-Token –
  derselbe Schlüssel wie für die Home-Assistant-Integration *THW Stein*.
- **Rate Limit ernst genommen:** je Durchgang genau ein Aufruf, dazwischen
  mindestens das eingestellte Intervall (Vorgabe 10 Minuten). Bei HTTP 429
  legt der Abruf von selbst eine Pause ein. Im Add-on ruft der Container
  `cron.php` jede Minute auf; abgerufen wird nur, wenn das Intervall um ist.
- Aus dem kompletten Stand wird der Unterschied zum letzten Abruf berechnet.
  Änderungen an Status, Bemerkung, HU, SP, Einsatzvorbehalt, Funkrufname und
  Kategorie stehen danach in der Fahrzeugakte.
- *Verwaltung → Stein.APP*: Fahrzeuge zuordnen oder als neue Akte übernehmen,
  Abgleich von Hand starten, Protokoll der Abrufe ansehen.

## 1.10.0

### Anwesenheit bei Besprechungen

- Jede Besprechung hat einen Abschnitt **Anwesenheit**. Je Person lässt sich
  *Eingeladen*, *Zugesagt*, *Teilgenommen*, *Entschuldigt* oder *Nicht
  erschienen* setzen, dazu eine kurze Bemerkung. Die Bezeichnungen und Farben
  sind wie überall über die Auswahlliste *Status (Teilnahme)* änderbar.
- **Eingeladene** kommen aus drei Quellen: Benutzer des Ortsverbands, Kontakte
  (einzeln oder als ganzer Verteiler) und frei eingetippte Namen.
- **Liste übernehmen:** Bei einem Termin ohne Teilnehmerliste bietet die
  Anwendung die Liste des letzten Termins derselben Serie oder Besprechungsart
  zum Übernehmen an; der Status beginnt dann wieder bei *eingeladen*.
- Sammelknöpfe setzen alle noch offenen Einträge auf einmal, etwa „Alle offenen:
  waren da". Über der Liste stehen die Zahlen: wie viele da waren, entschuldigt
  oder nicht erschienen.
- Im **Protokoll-Ausdruck** stehen Anwesende, Entschuldigte und Nicht
  Erschienene mit Namen, in der **Tagesordnung** die Eingeladenen. Das bisherige
  Freitextfeld bleibt als Ergänzung erhalten.
- Mitglieder ohne Verwaltungsrecht sehen die Liste, ändern können sie nur
  Leitung und Administration.

## 1.9.0

### Bestellberechtigungen nach Rolle und Funktion

- Neue Seite *Verwaltung → Bestellberechtigungen*: Für jede Rolle
  (Administration, Leitung, Mitglied) und jede Funktion im OV lässt sich
  festlegen, ob sie Wünsche **freigeben** darf, **bis zu welchem Nettobetrag**
  (leer = unbegrenzt) und ob sie Wünsche **als bestellt markieren** darf.
- Hat jemand mehrere Rollen oder Funktionen, reicht eine Berechtigung, und die
  höchste Grenze gilt. Unten auf der Seite steht, was das für jeden aktiven
  Benutzer bedeutet.
- **Vier-Augen-Prinzip** zuschaltbar: Eigene Wünsche muss dann eine andere
  Person freigeben.
- Beim Wunsch steht, wer ihn freigeben kann. Wer grundsätzlich berechtigt ist,
  aber nicht für diesen Betrag, sieht den Grund statt des Knopfes.
- Die Freigabe lässt sich nicht mehr über die Statusauswahl oder das
  Bearbeitungsformular umgehen. Wird ein freigegebener Wunsch nachträglich
  teurer, braucht das eine Freigabeberechtigung für den neuen Betrag.
- Vorgaben: Administration und Leitung behalten ihre bisherigen Rechte
  (freigeben unbegrenzt, bestellen). Neu dürfen Ortsbeauftragte:r und
  stellv. Ortsbeauftragte:r freigeben, Verwaltungsbeauftragte:r als bestellt
  markieren. Vorhandene Einstellungen werden bei Updates nicht überschrieben.

## 1.8.0

### „Freigegeben, bitte bestellen"

- Neuer Knopf **„Freigegeben, bitte bestellen"** in der Budgetübersicht und
  beim Wunsch. Er setzt den neuen Status *Freigegeben – bitte bestellen* und
  vermerkt, wer wann freigegeben hat. Vor dem Freigeben fragt die Anwendung mit
  Bezeichnung und Nettobetrag nach.
- Die Budgetübersicht zeigt oben **„Freigegeben – bitte bestellen"** mit Anzahl
  und Summe und darunter die Wünsche, die noch auf Freigabe warten (die 15
  wichtigsten). **„Ist bestellt"** setzt den Status *Bestellt*; der
  Freigabevermerk bleibt am Wunsch erhalten.
- Die Startseite weist auf freigegebene, noch nicht bestellte Wünsche hin.
- Freigeben und Bestellt-Markieren dürfen Leitung und Administration.
- Bestehende Installationen erhalten den Status und zwei Spalten
  (`freigegeben_von`, `freigegeben_am`) beim nächsten Start automatisch.

## 1.7.0

### Wiederkehrende Besprechungen

Unter *Besprechungen → + Serie* lassen sich regelmäßige Termine anlegen.

- **Rhythmen:** wöchentlich oder alle n Wochen („alle 2 Wochen montags"),
  monatlich an einem Wochentag („jeden 2. Montag im Monat", „jeden letzten
  Freitag"), monatlich an einem Kalendertag („am 15."), jeweils auch nur jeden
  n-ten Monat.
- Der Rhythmus richtet sich am Startdatum aus – es legt fest, in welcher Woche
  „alle 2 Wochen" beginnt. Gibt es einen Monatstag nicht, gilt der Monatsletzte.
- Vor dem Speichern zeigt eine **Vorschau** die nächsten Termine.
- Aus der Serie entstehen die Termine der nächsten Wochen als echte
  Besprechungen (Vorlauf einstellbar, Vorgabe 60 Tage). Dadurch lassen sich
  Themen schon auf die nächste Dienstbesprechung setzen und je Termin ein
  Protokoll führen. Neue Termine rücken automatisch nach.
- **Einzelne Termine** lassen sich verschieben oder absagen, ohne die Serie zu
  ändern; die Serie legt sie nicht erneut an. Offene Themen eines abgesagten
  Termins wandern zurück in den Themenspeicher.
- Wird eine Serie geändert, pausiert oder gelöscht, werden nur künftige Termine
  neu erzeugt oder entfernt, die noch niemand angefasst hat. Termine mit
  Themen, Notizen oder eigenen Änderungen bleiben unverändert.

### Behoben

- Per Skript ausgeblendete Formularfelder blieben sichtbar, weil eine
  CSS-Regel das hidden-Attribut überstimmte. Betroffen war auch das
  Aufgabenformular: dort standen die Auswahlfelder für Fachgruppe, Funktion und
  Person immer alle gleichzeitig da.

## 1.6.0

### Kontakt-Import

Unter *Kontakte → Importieren* lassen sich Kontakte in drei Schritten übernehmen:
Datei hochladen, Zuordnung prüfen, importieren.

- **CSV** aus Excel, LibreOffice, Outlook (deutsch und englisch) und Google
  Kontakte. Trennzeichen und Zeichensatz werden erkannt – auch der
  Windows-Zeichensatz, den Excel auf deutschen Rechnern schreibt, und die
  UTF-16-Dateien aus Outlooks „Unicode"-Export.
- **vCard** (.vcf) in den Versionen 2.1, 3.0 und 4.0, etwa vom Handy, aus iCloud
  oder Thunderbird; mehrere Kontakte je Datei. Bei mehreren Adressen oder
  Nummern gewinnt die dienstliche.
- Die **Spaltenzuordnung** wird anhand der Spaltennamen geschätzt und lässt sich
  je Spalte ändern – auch auf die frei definierten Zusatzfelder.
- **Vorschau** vor dem Speichern: je Zeile, ob neu angelegt, ergänzt,
  überschrieben oder übersprungen wird, und warum.
- **Dubletten** werden über die E-Mail-Adresse erkannt, ohne E-Mail über Name
  und Organisation. Wahlweise überspringen, nur leere Felder ergänzen,
  überschreiben oder trotzdem neu anlegen. Doppelte Einträge innerhalb der
  Datei werden immer nur einmal übernommen.
- Kategorien aus der Datei werden streng zugeordnet und auf Wunsch neu angelegt.
- Importierte Kontakte lassen sich gleich auf einen Verteiler setzen.
- Der Import läuft in einer Transaktion: bricht er ab, bleibt der Bestand
  unverändert.
- Vorlage zum Ausfüllen als CSV.

### Besprechungen und Talking Points

Neues Modul, um Themen für Besprechungen zu sammeln und Ergebnisse festzuhalten.

- **Themenspeicher**: Jedes Mitglied kann Themen einbringen (abschaltbar), mit
  Hintergrund, Dringlichkeit, betroffener Fachgruppe und Zeitbedarf.
- **Besprechungen** mit Art, Datum, Uhrzeit, Ort, Leitung und Protokollführung;
  Ort, Leitung und Uhrzeit werden von der letzten Besprechung derselben Art
  übernommen.
- Themen auf die **Tagesordnung** setzen, einzeln oder mehrere auf einmal, und
  die Reihenfolge verschieben. Aus dem Zeitbedarf ergeben sich geplante
  Uhrzeiten und das voraussichtliche Ende.
- Während der Sitzung je Thema **Status, Verantwortliche und Ergebnis**
  festhalten und mit einem Klick **eine Aufgabe daraus machen**.
- **Vertagte Themen** landen wieder im Themenspeicher. Übernommen wird eine
  Kopie, damit das Protokoll der ersten Besprechung unverändert bleibt. Beim
  Abschließen einer Besprechung gelten noch offene Themen als vertagt.
- **Druckansicht** als Tagesordnung (mit Platz für Notizen) oder als Protokoll.
- Besprechungsarten und Themenstatus sind im Admin pflegbar, die Bezeichnung
  „Talking Points" ist umbenennbar.

### Sonstiges

- Die Navigation am Handy lässt sich seitlich wischen, statt bei vielen
  Modulen die Beschriftungen abzuschneiden; der aktive Eintrag rückt beim
  Laden ins Bild.

## 1.5.0

### Budgetübersicht kann unscharf

Unter *Verwaltung → Einstellungen → Budget* lässt sich einstellen, ob die
Übersicht centgenau rechnet oder auf **10, 100 oder 1.000** gerundet anzeigt.
Gerundet entfallen die Nachkommastellen, und ein Hinweis nennt die Stufe.
Betroffen ist nur die Übersichtsseite – die Listen und die CSV-Ausgaben
bleiben immer centgenau, ebenso die Rechnung im Hintergrund.

### Kontaktverwaltung

Neuer Bereich für die Ansprechpartner ausserhalb des Ortsverbands.

- **Kontakte** mit Anrede, Titel, Name, Organisation, Funktion, Kategorie,
  E-Mail, Telefon, Anschrift, Briefanrede und Notiz
- **frei definierbare Zusatzfelder**, wie schon bei den Wünschen: eine Zeile
  je Feld unter *Einstellungen → Kontakte*, Typen text, textarea, number,
  bool und date. Sie erscheinen im Formular und in der CSV-Ausgabe.
- **Verteiler** für Einladungen: Kontakte einzeln oder gleich kategorieweise
  übernehmen, je Kontakt Status (offen, eingeladen, zugesagt, abgesagt),
  Personenzahl und Bemerkung festhalten
- **CSV für den Serienbrief** inklusive fertiger Briefanrede, die aus Anrede
  und Nachname gebildet wird, wenn keine eigene hinterlegt ist
- **E-Mail-Adressen zum Kopieren** für das Blindkopie-Feld
- Kategorien und Einladungsstatus sind wie alles andere im Admin pflegbar
- Kontakte enthalten personenbezogene Daten: standardmässig sehen sie nur
  Leitung und Administration, freigebbar per Einstellung

## 1.4.1

- CSS und JavaScript bekommen einen Versionsstempel in der Adresse. Der
  Webserver lässt beide eine Woche zwischenspeichern; ohne Stempel benutzte
  der Browser nach einer Aktualisierung weiter die alte Datei – neue Regeln
  blieben wirkungslos, etwa beim Monatsdiagramm im Budget, das dadurch als
  blosse Liste von Monatsnamen erschien.

## 1.4.0

### Einnahmen im Budget

Neben den Ausgaben lassen sich jetzt auch **Einnahmen** erfassen – vor allem
Kostenerstattungen für Einsätze und technische Hilfeleistung.

- eigene Kategorienliste: Einsatzkostenerstattung, technische Hilfeleistung,
  Amtshilfe, Absicherung, Ausbildung, Spenden, Förderung, Verkauf und mehr,
  frei pflegbar unter Verwaltung → Auswahllisten
- Feld für die **Einsatz- oder Auftragsnummer**, dazu Auftraggeber und
  Rechnungsnummer; die Beschriftungen wechseln je nach Richtung
- die Übersicht rechnet **Jahresbudget + Einnahmen − Ausgaben**: verfügbare
  Mittel, Verbrauch, freier Rest
- Aufschlüsselung nach Kategorie für beide Richtungen nebeneinander
- Monatsverlauf zeigt Einnahmen und Ausgaben als zwei Balken je Monat
- getrennte Listen und CSV-Ausgaben unter Budget → Ausgaben / Einnahmen

Bestehende Buchungen gelten unverändert als Ausgabe.

## 1.3.0

### Doppelte Grunddaten bereinigt

`list_items` hatte keinen eindeutigen Schlüssel, deshalb blieb das
`INSERT IGNORE` in `seed.sql` wirkungslos: **jeder Containerstart hat die
Grunddaten erneut eingefügt.** Beim nächsten Start räumt eine Wanderung das auf:

- vor der Bereinigung wird `list_items` nach `list_items_backup_dedupe` kopiert
- gleiche Einträge werden zusammengeführt; behalten wird der tatsächlich
  verwendete, bei Gleichstand der älteste
- vorhandene Zuordnungen (Wünsche, Aufgaben, Benutzer, Töpfe) werden auf den
  behaltenen Eintrag umgebogen, **erst danach** werden die dann unbenutzten
  Dubletten gelöscht – es geht also keine Zuordnung verloren
- anschliessend sorgt ein eindeutiger Schlüssel dafür, dass es nicht wieder
  passieren kann

### Budget: Jahresbudget und Ausgaben

- **Gesamtbudget je Haushaltsjahr** eintragbar
- **Ausgaben nachpflegen** mit Datum, Kategorie, Betrag, MwSt, Lieferant,
  Belegnummer, Fachgruppe, optionalem Budgettopf und Bezug zu einem Wunsch
- Kategorien wie Haus, Nebenkosten, Getränke, Tanken, Fahrzeugunterhalt frei
  pflegbar unter Verwaltung → Auswahllisten
- **Budgetübersicht**: verbraucht gegen Jahresbudget, Aufschlüsselung nach
  Kategorie, Verlauf über die zwölf Monate, Töpfe mit tatsächlichen Ausgaben
  und die noch offenen Wünsche
- Ausgabenliste mit Filtern und CSV-Ausgabe
- Beträge wahlweise brutto oder netto erfassen, der andere Wert wird berechnet

## 1.2.2

- Rechte repariert: Die beim Start erzeugte `config/config.php` gehörte root
  und war mit 0640 für den Webserver-Benutzer nicht lesbar – jede Seite endete
  mit "Permission denied". Die Datei wird jetzt dem Webserver-Benutzer
  übereignet; schlägt das fehl, wird sie allgemein lesbar gemacht.
- Eindeutige Fehlermeldung im Protokoll, falls die Konfiguration einmal nicht
  lesbar sein sollte.

## 1.2.1

- Build repariert: Das Image baut jetzt auf dem Home-Assistant-Basisimage auf
  und installiert PHP aus den Alpine-Paketen. Zuvor wurde ein Helfer des
  offiziellen PHP-Images vorausgesetzt, den der Supervisor nicht bereitstellt
  (`docker-php-ext-install: not found`).
- Die PHP-Version wird beim Bauen ermittelt, weil Alpine sie im Paketnamen
  führt und sie je Alpine-Fassung wechselt.

## 1.2.0

- Umbau zu einem regulären Add-on-Repository: das Add-on liegt jetzt im
  Unterordner `ov-budget/`, sodass sich die GitHub-URL direkt unter
  *Repositories* im Add-on Store hinzufügen lässt.
- Dokumentation als `DOCS.md` im Add-on selbst.

## 1.1.0

- Das Add-on bringt seine eigene MariaDB mit und installiert sich vollständig
  allein. Das MariaDB-Add-on ist nicht mehr nötig, kann aber weiterhin über
  `db_host` verwendet werden.
- Datenbank, Uploads und Sitzungen liegen unter `/data`; `backup: cold` sorgt
  für konsistente Sicherungen.
- Geordnetes Herunterfahren der Datenbank beim Stoppen des Add-ons.

## 1.0.0

- Erste Fassung: Wunschliste, Aufgaben, Budgettöpfe, Divera-24/7-Anbindung,
  Benutzerverwaltung und frei konfigurierbare Auswahllisten.
- Ingress-Unterstützung, optionaler direkter Zugriff über Port 8099.
