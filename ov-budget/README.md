# OV-Multitool

Verwaltung für einen THW-Ortsverband: Einsätze mit Einsatzauftrag (Fb Fü 3)
und Lagekarten, Wünsche und Budget, Aufgaben, Kontakte, Besprechungen,
Veranstaltungen, Abstimmungen, Getränke, Newsletter, Fahrzeuge mit Tanken und
Verbrauch, Funkgeräte, SIM-Karten, Tankkarten und Verbrauch – mit Anbindung an
**Stein.APP**, **Divera 24/7** und **Home Assistant**. Läuft auf dem Handy wie
am PC; das Menü ist ein Baum mit Gruppen, am Handy mit großen Tippflächen.

Das Add-on bringt **alles mit**: Datenbank (MariaDB), Webserver und Anwendung
stecken im Container. Weitere Add-ons sind nicht nötig. Erreichbar über die
Seitenleiste von Home Assistant, ohne Port nach außen.

## ⚠ Sicherheitshinweis: PHP2Shell (Oktober 2026)

PHP hat am 21.10.2026 zwei kritische Lücken geschlossen (CVE-2026-109618,
CVE-2026-109619; behoben ab 8.5.12 / 8.4.27 / 8.3.36 / 8.2.35). Das Add-on
prüft beim Bauen seine PHP-Fassung, warnt in der Verwaltung und hat die vom
PHP-Projekt empfohlenen Schutzmaßnahmen an Bord; der Connector meldet die
PHP-Fassung des Hosters. Bis die Meldung in der Verwaltung grün ist, keinen
Port des Add-ons aus dem Internet erreichbar machen. Einzelheiten im Reiter
**Dokumentation** unter „Sicherheitslücke PHP2Shell".

**Nachtrag 19.11.2026:** PHP hat weitere Sicherheitsfassungen veröffentlicht
(8.5.13 / 8.4.28 / 8.3.37 / 8.2.36). Ab 2.1.95.1 baut das Add-on auf Alpine
edge, das sie schon liefert; Prüfung und Alarm gelten für diese Fassungen.

**Nachtrag 17.12.2026:** Es gibt wieder neue Sicherheitsfassungen (8.5.14 /
8.4.29 / 8.3.38 / 8.2.37). Ab 2.1.105.1 gelten Prüfung und Alarm für sie. Die
kritischen Lücken treffen das Add-on nicht, womöglich aber einen Connector,
dessen Hoster PHP als Apache-Modul betreibt.

## Funktionen

### Als App
- **Auf Handy und Rechner installierbar** (Web-App-Manifest mit eigenem
  Symbol): *Zum Home-Bildschirm* am Handy, *App installieren* in Chrome
  und Edge – eigenes Fenster, eigenes Symbol, Name und Farbe aus den
  Einstellungen. Am besten über den direkten Port mit HTTPS, siehe DOCS.md.

### Wünsch dir was
- Bedarfe mit Bezeichnung, Anzahl, Betrag, Dringlichkeit, Fachgruppe,
  Kategorie, Status, „nice to have", „ist STAN" (Soll-Ausstattung), Frist
  und eigenen Zusatzfeldern
- Angebote als Anlage, Abstimmung, Kommentare, CSV-Export
- Übernahme aus **Divera-24/7-Formularen** mit frei zuordenbaren Feldern
- **„Freigegeben, bitte bestellen"** mit **Bestellberechtigungen** je Rolle und
  Funktion, auch mit Betragsgrenze und Vier-Augen-Prinzip
- **Bestellungen** fassen mehrere Wünsche zusammen – eine Nummer, ein
  Lieferant, eine Rechnung; Buchungen gehören zu mehreren Wünschen und
  Fahrzeugen

### Abstimmungen
- **Umfragen** mit einer oder mehreren Seiten, hier zusammengeklickt: Auswahl,
  Ankreuzen, Ja/Nein, Skala, Freitext, Hinweistexte, Pflichtfragen
- Über den Connector im Netz: **QR-Code** zum Scannen, **Link** zum
  Weitergeben, **Zeitfenster** mit Beginn und Ende
- Antworten werden im Browser **verschlüsselt**, liegen beim Connector nur
  als Geheimtext und sind nach dem Abholen dort gelöscht; Auswertung mit
  Balken, Durchschnitt und CSV
- **Ergebnis per E-Mail** an beliebig viele Kontakte (Dropdown mit Suchfeld
  und „+ Hinzufügen"): täglich, wöchentlich oder am Ende, jeder Empfänger
  eine eigene Nachricht, auf Wunsch mit KI-Zusammenfassung; dafür ein eigener
  **E-Mail-Versand** über SMTP in der Verwaltung, mit Testnachricht

### Newsletter
- **PDF hochladen und verschicken** an Kontakte, Verteiler und freie
  Adressen, sofort oder zu einem Zeitpunkt, in Portionen
- **Abmeldelink** über den Connector; die **Sperrliste** speichert nur
  Prüfsummen, keine Adressen
- Betreff und Text vor dem Versand änderbar, Probe an sich selbst,
  KI-Zusammenfassung des PDFs für die Verwaltung
- **Nur für interne Newsletter:** Adressen nur mit Zustimmung der Empfänger,
  rechtliche Voraussetzungen (Einwilligung, Datenschutz, Impressum,
  Abmeldung) beachten – das Modul zeigt den Hinweis selbst

### Besprechungen: Protokoll per E-Mail
- **Protokoll als PDF**, im Add-on selbst erzeugt – Eckdaten, Anwesenheit,
  Tagesordnungspunkte mit Ergebnis und Anmerkungen, Aufgaben, Notizen
- **Empfänger aus den Kontakten**: einzelne Kontakte oder ganze Verteiler,
  jede Person einmal; Betreff und Text vor dem Versand änderbar

### Getränke
- **Lieferanten und Getränkearten** (Wasser, Schorle, Cola-Mix) mit Gebinde,
  Preis und Mindestbestand; Bestellungen je Lieferant gebündelt
- **Lager je Stell- und Lagerplatz** mit Zugang, Abgang und Inventur
- **„Ist leer" per QR-Code** am Regal über den Connector, verschlüsselt
- **Strichliste mit NFC-Tags**: ein Tag je Getränk, der Strich entsteht von
  selbst für den Namen auf dem Handy; offene Beträge je Person, Kassieren,
  Abrechnung als PDF und Zahlungsbitte per E-Mail mit GiroCode
- **Bestellung per E-Mail** nach Prüfung durch eine verantwortliche Person,
  Lieferung ins Lager, **Rechnung als Ausgabe ins Budget**

### Budget
- Jahresbudget, **Ausgaben** (Haus, Nebenkosten, Getränke, Tanken …) und
  **Einnahmen** (Einsätze, technische Hilfeleistung, Spenden …)
- Übersicht nach Kategorie und Monat mit Grafik
- **Auslagen**: an jeder Ausgabe, welcher Helfer vorgestreckt hat und wann
  erstattet wurde; die Liste zeigt, wer noch auf sein Geld wartet
- **Termine mit Fahrzeugen und Standorten**: Fahrzeuge je Termin, mehrere
  Plätze aus den Stell- und Lagerplätzen plus freier Ort, auch bei
  Veranstaltungen; die Platzseite zeigt ihre Belegung; die Fahrzeugakte zeigt ihre
  Termine, die Startseite, welche Fahrzeuge diese Woche verplant sind
- **KI-Auswertung der Dateien** (abschaltbar, standardmäßig aus): ein Ollama im
  eigenen Netz fasst Dokumente und Fotos zusammen und vergibt Schlagwörter;
  Dateisuche über alle Ablagen
- **Belege als Datei** an jeder Ausgabe und Einnahme – Rechnung, Quittung
  oder Bescheid gleich beim Erfassen mitgeben; in der Dateiablage unter
  Budget, mit Zusammenfassung und Schlagwörtern der KI
- **Hochrechnung aufs Jahresende**: wiederkehrende Ausgaben je Kategorie aus
  dem Durchschnitt der letzten zwölf Monate (Tanken) oder als fester Betrag
  (Telefon), dazu Energie und Wasser aus den Zählern – voraussichtlich frei
  oder überzogen, auch in der Budgetübersicht
- **Objektkonten** als zweite Auswertung: mehrere Kategorien laufen auf ein
  Konto (etwa Getränke und Lebensmittel auf Verpflegung), die Statistik nach
  Kategorien bleibt daneben bestehen
- **Belegliste einlesen**: die Belegliste des Haushaltssystems als PDF, ohne
  KI nach Positionen gelesen und über die Summe geprüft; Zeilen bestehenden
  Buchungen zuordnen oder als neue anlegen, beliebig oft einlesbar;
  Sammelbuchungen (viele Zeilen an einer Buchung) und Verknüpfen auch vom
  Formular der Buchung aus; Zeilen markieren und in einem Zug zuordnen oder
  überspringen
- **Budgettöpfe verwalten**: anlegen, ändern, stilllegen und zum Jahreswechsel
  aus dem Vorjahr übernehmen
- **Stand je Ausgabe**: bezahlt, gebucht (Rechnung liegt vor) oder geplant;
  die Übersicht zeigt Gebuchtes und Geplantes getrennt, dazu die Kosten der
  Veranstaltungen samt Verpflegung
- **Stichtag** fürs Jahresbudget: danach lehnt die Anwendung Ausgaben ab,
  mit Countdown und Erinnerung an die Leitung
- **Einnahmen planen**: Einsatz abgerechnet → Rechnung oder Gebührenbescheid
  der Regionalstelle → Mittel zugesagt → eingegangen, je Stufe mit Datum,
  Betrag und Nummer; Übersicht nach Stufen, Forderungen und Kürzungen;
  Ampel für Abrechnungen, die 30, 60 oder 90 Tage auf Geld warten, und eine
  fertige **Anfrage an die Regionalstelle** zum Bearbeitungsstand
- **Nebenkosten-Anhalt** aus dem Verbrauchsmodul für die Planung des
  nächsten Jahres
- Auf Wunsch „unscharf" gerundet auf 10, 100 oder 1.000

### Aufgaben
- Für den Ortsverband, Fachgruppen, Funktionen oder einzelne Personen

### Kalender
- **Alle Termine an einem Ort**: eigene Termine für sich, die Fachgruppe,
  eine Funktion oder den Ortsverband, dazu Besprechungen, Veranstaltungen,
  Fristen, fällige Aufgaben und Budget-Stichtage aus den Modulen
- **Feiertage** des Bundeslands gerechnet, **Kalender aus Home Assistant**
  eingebunden
- **Kalender-Abo (ICS)** in die andere Richtung: Termine, Veranstaltungen,
  Besprechungen und Fahrzeugfristen als Abonnement für Home Assistant
  (Remote Calendar), Outlook, Google und das Handy – mit Token, Sperre nach
  Fehlversuchen, ohne persönliche Termine und Namen
- **In Besprechungen mitnehmen**: anstehende Termine mit einem Klick auf die
  Tagesordnung

### Funkgeräte
- HRT, MRT, Feststationen und Meldeempfänger mit Seriennummer, Inventarnummer,
  Funkrufname und Prüffrist
- **Karten hineinbuchen**, Geräte **Fahrzeugen** zuordnen – von der
  Fahrzeugakte bis zur ISSI durchsehbar
- **Gruppen** für Koffer, Ladeschalen und Sätze
- **QR-Code am Lagerort**: „Gerät ist da" oder „alle 8 Geräte sind da",
  verschlüsselt über den Connector
- **Fest verbaute Geräte** (MRT, Feststation) zählen am Lagerort nicht mit
  und gelten als gesehen, sobald ihr Fahrzeug einen Standort meldet

### Verbrauch
- **Strom-, Gas- und Wasserzähler** mit Ständen aus **Home Assistant**
  (Abfrage im einstellbaren Takt), von Hand oder **per QR-Code am Zähler**
- **Impulszähler** aus Home Assistant an Handzählern: ein Reed-Kontakt, der
  je Liter zählt, liefert die Zwischenstände; jede Ablesung von Hand eicht
- **Tarife** mit Zeitraum, Verbrauch und Kosten je Monat und Jahr; Warnung,
  wenn ein Zähler lange keinen Stand hat oder ein Monat ohne Tarif ist
- **Kosten je Bereich**: Verbrauch und Kosten je Gebäude, Halle, Stockwerk
  entlang der Stell- und Lagerplätze, mit Anteil am Hauptzähler
- **Unterzähler** für Stockwerke oder Hallen mit Anteil am Hauptzähler,
  ohne doppelte Kosten
- **Solaranlage**: Erzeugung und Einspeisung als eigene Zähler, daraus
  Eigenverbrauch, Gesamtverbrauch und Autarkie; Erlös über die
  **Einspeisevergütung**
- **Auffälliger Verbrauch**: Sprung gegenüber den Wochen davor oder nachts
  laufendes Wasser, als Warnung und als Meldung; Erinnerung „Zähler bitte
  ablesen"
- **Berichte zum Drucken**: je Zähler mit Vorjahresvergleich und fürs ganze
  Jahr für Präsentationen; **Verbrauchsprofil** je Wochentag und Tagesstunde
  mit den stärksten Zeiten
- CSV-Export aller Stände

### Sicherung
- Datenbank und Dateiablage als **ZIP** sichern, herunterladen, hochladen
  und **wiederherstellen** – mit Sicherheitskopie vorher
- auf Wunsch **automatisch** alle *n* Tage, ältere werden ausgedünnt

### SIM- und TETRA-Karten
- **Mobilfunk** mit Rufnummer, ICCID und Vertrag oder **TETRA-Sicherheitskarte**
  mit ISSI und OPTA
- Vertrag und PIN/PUK nur, wenn die Karte sie hat – beides wird zugeschaltet
- Anbieter, Tarif, Datenvolumen, Kosten und Vertragsende
- Zuordnung zu **Fahrzeug, Fachgruppe, Person** oder zum Ortsverband; in der
  Fahrzeugakte stehen die Karten des Fahrzeugs
- **Arten und Status frei pflegbar** (Datenkarte, Telefon, Fahrzeugrouter,
  Tablet, Telemetrie, Reserve …)
- PIN und PUK verdeckt und nur für die Leitung, CSV-Bestandsliste
- Warnung, wenn ein Vertrag ausläuft

### Unterkunft
- **Offene Punkte am Gebäude**: Mängel und Aufgaben mit Ort, Dringlichkeit,
  Zuständigkeit, Frist und Verlauf je Punkt
- **Defekte aus einem Divera-Formular** abrufen, den Ort mit den Plätzen
  abgleichen, Bearbeitungsstand an Divera zurückmelden
- Räume und Lagerflächen, **Gebäudekosten** aus den Objektkonten und
  **Zähler** auf einer Seite; jede Platzseite zeigt ihre offenen Punkte

### Karten
- **Kartenausschnitte auf OpenStreetMap** mit eigenen Symbolen: per
  Rechtsklick setzen, ziehen, beschriften, in Größe und Drehung anpassen
- **Stärke je Einheit** (Führer/Unterführer/Helfer) und **Gesamtstärke
  neben der Karte**; **Abschnitte** mit Teilstärke, in denen sich Einheiten
  anlegen, ändern und löschen lassen – auch ohne Stelle auf der Karte
- **Vollbild** für den Monitor im Führungsraum: Karte und Stärke auf dem
  ganzen Bildschirm; Einheiten und Abschnitte erneuern sich dort von selbst
  (alle 15 Sekunden, einstellbar)
- **Symbolbibliothek** für SVG und Bilder, nach Gruppen; SVG wird beim
  Hochladen auf Skript und Verweise nach außen geprüft
- **Fahrzeuge einblendbar** an ihrer zuletzt gemeldeten Position; die
  Karte erneuert sie von selbst (alle 30 Sekunden, einstellbar) und lässt
  sie an die neue Stelle gleiten – mit ihrem **taktischen Zeichen**, das sich je Fahrzeug
  aus der Bibliothek wählen lässt
- **Fahrzeuge von Hand setzen**: Wer sich 5 Minuten nicht per GPS (Divera,
  QR-Code) gemeldet hat, lässt sich auf der Karte ziehen; die Position
  steht dann am Fahrzeug
- **Symbole von GitHub holen**: ein Repository mit Zeichen auf Knopfdruck
  übernehmen, mit Lizenzanzeige und Auswahl der Ordner. Mitgeliefert wird
  kein Zeichen, von selbst geladen wird nichts
- **Protokoll und Einsatzzeiten**: wann welche Einheit und welches Fahrzeug
  gesetzt, versetzt oder herausgenommen wurde, von wem – und wie lange jedes
  im Einsatz ist; als CSV
- **In den Einsatz speichern**: der Ausschnitt mit Stärke, Einsatzzeiten und
  Protokoll als PDF am Einsatz

### Dateiablage
- **Alle Dokumente in einem Baum**: eigene Kategorien, beliebig tief
  geschachtelt, auf Wunsch nur für die Leitung sichtbar
- Die **Dateiablagen der Module** als gesperrte Kategorien 🔒 daneben:
  Fahrzeuge je Fahrzeug, Veranstaltungen, Termine und Wünsche je Jahr,
  Plätze, STAN, Newsletter, Budget je Jahr mit Ausgaben und Einnahmen
- Jedes Dokument geht durch die **KI im eigenen Netz** und bekommt
  Zusammenfassung und Schlagwörter; Suche über Namen und Schlagwörter

### Technisches Material
- **Geräte und Material** neben den Fahrzeugen: Pumpen, Aggregate, Sandsäcke,
  EGS – mit Menge und Einheit, Fachgruppe und Lagerort
- **Eigenschaften je Art**, frei festlegbar: eine Pumpe hat eine
  Förderleistung, ein Sandsack eine Füllung – sechzehn Arten ab Werk
- **Auf Fahrzeugen verlastet** (steht dann in der Fahrzeugakte) und mit
  **Einträgen der Stein.APP** verknüpfbar, deren Status mitgeführt wird
- Merkmal **Ausstattungskatalog** an Material und Fahrzeugen als Vorarbeit
  für den Katalog der Fachberater

### Tankkarten und Ladekarten
- **Mehrere Anbieter** (DKV, UTA, Shell, Aral, TotalEnergies, EnBW, Ladenetze …)
  aus einer pflegbaren Auswahlliste
- **Schaltet frei**: Kraftstoff, Laden (E-Fahrzeug) oder beides
- **Zuordnung zu Fahrzeugen** in beide Richtungen: eine Karte für mehrere
  Fahrzeuge, mehrere Karten für eines; dazu „liegt bei" und Aufbewahrung
- PIN verdeckt und nur für die Leitung, Warnung vor Ablauf, CSV-Bestandsliste
- **Verbleib** gesperrt, zurückgegeben oder abgelaufen mit Datum – bei Sperrung
  mit Pflicht-Begründung
- **CSV-Import** mit Spaltenerkennung, Vorschau, Fahrzeugen über Kennzeichen
  oder Bezeichnung und Anbietern aus der Datei
- In der Fahrzeugakte und beim Erfassen einer Tankung; Strom in kWh je 100 km

### Kontakte
- Ansprechpartner mit eigenen Zusatzfeldern
- **Anrufen und mailen mit einem Tipp**; Rufnummern werden international
  gespeichert (+49 …)
- Verteiler für Einladungen mit Rückmeldung, CSV für den Serienbrief
- Import aus Excel/CSV, Outlook, Google Kontakte und vCard mit
  Dublettenerkennung
- **Dubletten finden** über E-Mail, Rufnummer und Namen; zusammenführen
  mit Auswahl je Feld, Verweise wandern mit
- **KI-Vorschlag für die Kategorie** (Ollama im eigenen Netz), nur aus
  der vorhandenen Auswahlliste, übernommen wird von Hand

### Besprechungen
- Talking Points im Themenspeicher, Tagesordnung mit Zeitplan
- **Anmerkungen und Diskussion** zu jedem Punkt, solange er nicht abgeschlossen ist
- **Themenarchiv**: besprochene, beschlossene, abgelehnte und vertagte Themen
  mit Ergebnis und Aufgaben, durchsuchbar
- **Themen über Divera einreichen**: ein Divera-Formular füllt den Themenspeicher
- **Status-Rückmeldung an Divera**: Weitergeleitet → In Bearbeitung → Abgeschlossen
- **Aufgaben aus der Besprechung**: je Punkt vorausgefüllt, mehrere Punkte auf
  einmal übernehmen oder frei anlegen; Übersicht in Besprechung und Protokoll
- **Bezüge je Punkt** zu Terminen, Veranstaltungen (mit Budgettopf und
  Verpflegung im Protokoll), Fahrzeugen und Funkgeräten – umgekehrt in
  Fahrzeugakte, Gerät, Termin und Veranstaltung sichtbar
- **Budgetübersicht als Tagesordnungspunkt**: Stand und Verwendung nach
  Zweck mit Anteilen für Ausgaben und Einnahmen, auch im Protokoll
- **Wiederkehrende Termine** („alle 2 Wochen montags", „jeden 2. Montag im Monat")
- **Mehrere Tage** (Klausur, Lehrgang), **Fahrzeuge** mit Warnung vor
  Doppelbuchungen und **externe Teilnehmer** aus den Kontakten je Besprechung
- **In der Unterkunft, online oder außer Haus**: „Jetzt beitreten" mit dem
  Webex- oder Teams-Link, „Navigation starten" zur Anschrift
- **Anwesenheit**: teilgenommen, entschuldigt, nicht erschienen
- Tagesordnung und Protokoll zum Drucken

### Einsätze
- **Einsatz über einen oder mehrere Tage**: je Tag und Einheit eine Zeile
  mit Zeit, **Fachgruppe**, **Fahrzeugen samt gefahrenen Kilometern und
  Betriebsstunden**,
  Stärke (Führer/Unterführer/Helfer) und Tätigkeit – mehrere Fachgruppen am
  selben Tag mit eigenen Uhrzeiten; daraus **Einsatztage, Einsatzstunden und
  Helferstunden**, auch je Fachgruppe und je Fahrzeug
- **Einsatzauftrag (Fb Fü 3)** in einer Maske mit Vorschau, als PDF am
  Einsatz gespeichert (Dateiablage › Einsätze); Dokumente und Fotos dazu
- Einsatznummer mit Vorschlag, Art, Stand (läuft, beendet, abgerechnet,
  abgeschlossen), Anforderer, Ort; zugeordnete Karten
- **Ausgaben und Einnahmen je Einsatz** aus dem Budget, mit dem, was noch
  aussteht; **Ergebnis** (Gewinn grün, Verlust rot) auch in der Liste,
  **Kuchendiagramme** für Ausgaben zu Einnahmen und je Kategorie; im
  Kalender an jedem Einsatztag

### Veranstaltungen
- Termin, Ort, Status und Beschreibung; Budgettopf und geplante Kosten
- **Arten**: Ausbildung, Übung, Helferversammlung, Empfang, Grillabend, Feier,
  Tag der offenen Tür, Jugendveranstaltung – erweiterbar, mit eigener Farbe
- **Ausgaben im Blick**: Buchungen aus dem Budgetmodul lassen sich der
  Veranstaltung zuordnen, die Seite zeigt geplant gegen tatsächlich
- **Dateien** wie Rechnungen, Angebote und Programm
- **Fahrzeuge** je Veranstaltung mit Warnung vor Doppelbuchungen – Fahrzeugakte
  und Startseite zeigen sie als verplant
- **Gästeliste aus den Kontakten** – einzeln, als ganzer Verteiler oder frei
  mit Namen
- **Oder nur eine Zahl**: Ausbildungen und Übungen kommen ohne Gästeliste aus –
  dort zählen nur Teilnehmer geplant und tatsächlich
- **Einladung per kurzer Adresse** (`https://i.example.de/AB23CD`): zusagen,
  absagen, Begleiter ankündigen oder eine Vertretung nennen – ohne Zugang zur
  Anwendung, verschlüsselt über einen Connector
- **Einlassliste zum Drucken** mit Kästchen zum Abhaken und der Summe der
  erwarteten Personen; Gästeliste als CSV für Excel
- **Einladungsliste für den Serienbrief**: Anschrift, Briefanrede,
  Einladungslink und QR-Code je Person
- Je Veranstaltung einstellbar: wie viele Begleiter erlaubt sind, ob
  Kommentare und Vertretungen erlaubt sind, bis wann zurückgemeldet wird und
  wie lang der Einladungscode ist
- **Einsatzauftrag (Fb Fü 3)** auch zu einer Veranstaltung, etwa für eine
  Übung – als PDF bei den Dateien; **„In Einsatz umwandeln"** legt aus der
  Veranstaltung einen Einsatz an (Tage, Fahrzeuge, Teilnehmerzahl,
  Buchungen), die Veranstaltung bleibt bestehen
- **Verpflegung kalkulieren** für Ausbildung, Übung und Einsatz: **Tagessatz**
  je Person mit Gültigkeit von–bis, prozentual auf Frühstück, Mittag- und
  Abendessen verteilt; Dauer und Mahlzeiten je Kalendertag aus dem Zeitraum
  vorbelegt, Rechnung neben dem schon Gebuchten

### Fahrzeuge
- **Fahrzeugakte** mit Funkrufname, Kennzeichen, ISSI, OPTA, RIC und den
  Fristen HU, SP und UVV; Sitzplätze, maximale Zuladung und **Treibstoffart**
  (Diesel, Diesel HVO, Benzin, Super, Super mit Bleizusatz, Super E10)
- **Kapazitätsliste** zum Planen von Fahrten: Personen und Zuladung je
  Fahrzeug, filterbar nach Art, Fachgruppe, Status und Mindestwerten, mit
  Summe der Auswahl
- **Journal, das sich nicht nachträglich ändern lässt** – jede Änderung, jeder
  Auftragsschritt, jede Meldung; eine Prüfsummen-Kette zeigt Manipulationen an
- **Instandsetzungsaufträge** mit eigener Nummer, der Nummer der
  THW-Verwaltung, Werkstatt, Kosten und Bearbeitungsstand
- **Tanken und Verbrauch**: Tankquittungen je Fahrzeug mit Belegfoto,
  Verbrauch je 100 km von Volltankung zu Volltankung – auch ohne Beträge
  (Tankkarte); Strom in kWh je 100 km; Verlauf, Jahreswerte,
  Auffälligkeiten, CSV
- **Sortierbare Liste und Kachelansicht** mit Stempeln „Nicht einsatzbereit",
  „In Wartung", „Bedingt einsatzbereit" und „Im Einsatz" (auch aus dem
  Divera-Funkstatus), Favoriten je Person
- **Mehrere Fahrzeuge auf einmal**: in der Liste anhaken und in den
  Ausstattungskatalog aufnehmen, „benötigt Einweisung" setzen oder für eine
  Veranstaltung oder einen Termin einplanen – zum Aufklappen
- **Wünsche je Fahrzeug**: Ersatzteile und Ausstattung hängen an der Akte
- **Karte in der Fahrzeugakte** (OpenStreetMap) mit der letzten Position
- **„Jetzt Position setzen"** am Handy: Standort des Geräts übernehmen
- **QR-Code je Fahrzeug**: Standort melden ohne Anmeldung, verschlüsselt über
  den mitgelieferten Connector; Parkpositionen landen im Journal
- **Einweisung per QR-Code**: Fahrzeuge mit dem Merkmal „benötigt
  Einweisung" stehen in einem Formular hinter einem QR-Code für die
  Fahrzeughalle – Name, Ausbilder, Fahrzeuge anhaken; das Formular lässt
  sich für die Nächsten neu starten, der Ausbilder bleibt gemerkt
- **Funkmessung**: Feldstärke und Funkzelle des Digitalfunks per QR-Code
  melden, mit Standort, Genauigkeit und Uhrzeit vom Handy – verschlüsselt,
  auch aus dem Funkloch; Rohdaten mit Filter und CSV, Raster der Feldstärke
  über OpenStreetMap
- **Vordruck für die Helferakte** als PDF aus jeder Meldung, mit Feldern für
  Ort, Datum und beide Unterschriften; auf Wunsch druckt ein **IPP-Drucker**
  im eigenen Netz ihn von selbst (höchstens 30 je Stunde)
- Die Fahrzeugliste liegt beim Connector **nur verschlüsselt**, der Schlüssel
  steht im QR-Code; *Liste neu senden* und *Neu erzeugen* in der Übersicht
- Merkmal **Ausstattungskatalog** je Fahrzeug als Vorarbeit für den Katalog
  der Fachberater
- **Bilder** (mit Titelbild) und **Dokumente** an Fahrzeugen
- **Fotogalerie je Auftrag**: Fotos beim Melden direkt aus der Kamera anhängen,
  Dokumente getrennt davon; Fotos verlieren beim Speichern den Aufnahmeort

### STAN
- Die **Stärke- und Ausstattungsnachweisung** als Dokumentenpaket: ein ZIP
  hochladen, jedes Paket zählt als neue Version; Dateien ausgepackt und
  einzeln abrufbar, ältere Versionen bleiben, einzelne PDFs nachreichbar
- **Durchsuchbar** nach Name, Inhalt (Volltext aus PDF und Office) und, mit
  KI-Auswertung, nach Zusammenfassung und Schlagwörtern je Dokument
- **Fragen an die STAN**: Chat mit dem Ollama-Textmodell, das nur aus
  passenden Dateien antwortet und die Quellen nennt – gefunden über eine
  **Bedeutungssuche** mit Embedding-Modell (Absätze mit Vektoren) plus
  Stichwörter, Kürzel und Dateinamen

### Connector
- Kleines PHP-Skript auf einem öffentlichen Webserver für alles, was ohne
  Anmeldung erreichbar sein muss: Einladungen, Abstimmungen, Standortmeldung,
  „Gerät ist da", Zählerstand, Getränke, Einweisung in Fahrzeuge und
  Funkmessung per QR-Code, Strichliste per NFC, Abmeldelink des Newsletters
- Ende-zu-Ende verschlüsselt (ECDH, AES-GCM), der Connector sieht nur
  Chiffrate; die Anwendung holt die Meldungen alle zwei Minuten ab
- **Fußzeile mit Betreiber, Impressum und Datenschutz**, aus den
  Einstellungen der Anwendung an alle Connectoren verteilt
- **„Ist der Connector sauber?"**: Prüfsummen aller Dateien und Suche nach
  fremden Dateien, täglich geprüft, Meldung an Home Assistant bei Befund
- **Störungsmeldung**, wenn ein Connector länger nicht antwortet, und
  Entwarnung, wenn er wieder da ist

### Home Assistant
- **Kennzahlen über MQTT** mit Auto-Discovery aus jedem Modul: Budget mit
  Jahresbudget, Ausgaben und Einnahmen, Wünsche, Aufgaben, Themen, nächste
  Besprechung und Veranstaltung, Fahrzeuge und Fristen, Funkgeräte,
  SIM-Karten, Verbrauch und Solar, Sicherungen und Connectoren
- Nur Zahlen, Zeitpunkte und Beträge – keine Namen, Kennungen oder Rufnummern
- Optional **je Fahrzeug eigene Entitäten** samt Standort auf der Karte
- Zugang kommt vom Mosquitto-Add-on oder aus den Einstellungen
- **Web Push im Browser** – ohne Companion-App, auch bei geschlossener Seite
- **Benachrichtigungen aufs Handy** über die Companion-App: neue Aufgabe,
  fällige Aufgaben, neuer Wunsch zur Freigabe, Instandsetzungsmeldung,
  Fahrzeugausfall, ablaufende Fristen, Besprechung am nächsten Tag

### Stein.APP
- Abgleich von Status, HU, SP, Kennzeichen, ISSI und Funkrufname; jede
  Änderung steht in der Fahrzeugakte
- Schonend gegenüber dem Rate Limit: ein Aufruf je Abgleich, Vorgabe alle
  10 Minuten, Pause bei HTTP 429; optional per **Webhook** sofort
- Unbekannte Fahrzeuge mit Kennzeichen auf Wunsch automatisch als Akte anlegen –
  vorhandene Akten werden vorher über Kennzeichen, Bezeichnung oder
  Funkrufname erkannt und verknüpft statt doppelt angelegt
- Verknüpfungen **umhängen** oder lösen; Gelöstes wird nicht von selbst neu
  angelegt, sondern bleibt zum Zuordnen stehen
- Mitschnitt der Antworten zur Fehlersuche – ohne den API-Schlüssel

### Divera 24/7 – Termine
- **Termine, Veranstaltungen und Besprechungen als Termin in Divera** anlegen,
  nachziehen und bei Absage archivieren – je Eintrag ein Haken im Formular
- Empfänger alle der Einheit oder ausgewählte Divera-Gruppen, Push,
  Rückmeldung (Ja, Unsicher, Nein), Beschreibung nur auf Wunsch
- Rückmeldungen (Empfänger, gelesen, geantwortet) als Plakette auf der Seite

### Divera 24/7 – Fahrzeuge
- **Funkstatus (FMS) als Fahrtenbuch** im Journal: „Status 3 – Einsatz
  übernommen um 14:32 Uhr"
- Letzte **Position** mit Kartenlink und die zugeordnete **Besatzung**
- OPTA und RIC aus den Stammdaten

### Verwaltung
- Benutzer mit Rollen (Mitglied, Leitung, Administration) und Funktionen
- **Bibliotheken und Lizenzen**: eine Seite mit allen mitgelieferten
  Bibliotheken (einsatzauftrag, jsPDF, qrcode-generator), ihren Urhebern,
  Lizenzen, Quellen und Lizenztexten – Verweis im Fuß jeder Seite
- **THW-Kontakte** als eigener Menüpunkt: Dienststellen als Baum
  (Landesverband › Regionalstelle › Ortsverbände) mit Anschrift und
  Erreichbarkeit, dazu Funktionspostfächer und zentrale Rufnummern mit Zweck
  und den Haken „offizielles Netz" / „Behördennetz"
- **Stell- und Lagerplätze** als Baum: Gebäude, Hallen und Höfe mit
  Stockwerken, Räumen, Stellplätzen, Schränken und Regalen, Serien wie
  „Raum 1–16" auf einmal – je Platz mit Bildern, GPS-Koordinaten und Karte;
  Fahrzeuge, Zähler, Funkgeräte und Funkgruppen werden Plätzen zugeordnet;
  **Standortübersicht** für alle zum Durchklicken, was wo ist, mit
  **Hallenplan**: Foto oder Skizze, auf der jedes Fahrzeug an seinem Platz steht
- **Entfernungen (!! TEST !!)**: Luftlinie und Fahrstrecke von der Unterkunft
  zu Terminen, Veranstaltungen und THW-Dienststellen – über OpenStreetMap
  und den OSRM-Demoserver, standardmäßig aus, eine Anfrage je Abruf
- **Zweiter Faktor** mit Authenticator-App und Backup-Codes, als Pflicht je
  Rolle einstellbar
- Alle Auswahllisten, Texte und Regeln frei einstellbar; **Menü als Baum**
  mit Gruppen (Grundvorschlag, in der Verwaltung umbaubar) – am Handy als
  Blatt mit großen Tippflächen
- **Sicherheitslage**: Die Verwaltungsseite zeigt, ob PHP und nginx die
  bekannten Sicherheitsfassungen enthalten; der Bau des Add-ons prüft es mit
- Protokoll aller Änderungen; unten auf jeder Seite steht die laufende
  Version, ein Klick zeigt, was neu ist
- Jede Veröffentlichung hat eine eigene vierstellige Fassungsnummer

Die ausführliche Anleitung steht im Reiter **Dokumentation**.

*Privates Projekt, kein offizielles Angebot des THW.*
