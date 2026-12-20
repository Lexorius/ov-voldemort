# OV-Multitool

Verwaltung für einen THW-Ortsverband: Einsätze mit Lagekarten, Wünsche, Budget
und Aufgaben, Kalender, Besprechungen, Veranstaltungen und Abstimmungen,
Kontakte und Newsletter, Fahrzeugakten, technisches Material, Funkgeräte und
Karten, Unterkunft mit Zählern und Getränken, Dateiablage – mit Anbindung an
Stein.APP, Divera 24/7 und Home Assistant.
Das Add-on bringt **alles mit** – Datenbank, Webserver und Anwendung stecken im
Container. Weitere Add-ons sind nicht nötig.

Unten auf jeder Seite steht die laufende Version; ein Klick darauf zeigt, was
sich zuletzt geändert hat.

## Installation

1. **Einstellungen → Add-ons → Add-on Store → ⋮ → Repositories** und
   `https://github.com/Lexorius/ov-voldemort` hinzufügen.
2. In der Liste erscheint *OV-Multitool*. **Installieren** – der erste Build dauert
   je nach Hardware einige Minuten, auf einem Raspberry Pi auch länger.
3. Optional unter *Konfiguration* den Namen des Ortsverbands und ein
   Wunschpasswort setzen. Man kann aber auch einfach starten.
4. **Starten**, dann **Protokoll** öffnen. Dort steht das Startpasswort, falls
   keines vergeben wurde.
5. „In Seitenleiste anzeigen" einschalten – fertig.

Beim ersten Start richtet sich alles selbst ein: MariaDB wird initialisiert, ein
zufälliges Datenbankpasswort erzeugt, Datenbank und Benutzer angelegt, Schema und
Grunddaten eingespielt und der Administrator erstellt. Spätere Starts erkennen
den Bestand und ändern nichts daran.

## Konfiguration

| Option | Bedeutung |
|---|---|
| `ov_name` | Name des Ortsverbands. Wird beim ersten Start als Überschrift übernommen, später in der Anwendung änderbar. |
| `zeitzone` | Zeitzone für Anwendung und Datenbank, Vorgabe `Europe/Berlin`. Leer = die von Home Assistant. |
| `admin_username` | Benutzername des ersten Zugangs. Nur beim allerersten Start angelegt. |
| `admin_password` | Mindestens 10 Zeichen. Leer lassen: dann erzeugt der erste Start ein Zufallspasswort und schreibt es ins Protokoll. |
| `db_name` | Name der Datenbank, Vorgabe `ovbudget`. |
| `db_host`, `db_port`, `db_user`, `db_password` | **Leer lassen.** Nur ausfüllen, wenn statt der mitgelieferten Datenbank eine vorhandene genutzt werden soll. |
| `debug` | PHP-Meldungen im Browser. Nur zur Fehlersuche. |

### Beispiel

```yaml
ov_name: THW Ortsverband Musterstadt
zeitzone: Europe/Berlin
admin_username: obmann
admin_password: ""
db_name: ovbudget
db_host: ""
db_port: 3306
db_user: ""
db_password: ""
debug: false
```

### Lieber das MariaDB-Add-on verwenden?

Geht auch: im MariaDB-Add-on eine Datenbank samt Login anlegen und hier
`db_host: core-mariadb` mit `db_user` und `db_password` eintragen. Dann startet
der Container seine eigene Datenbank nicht.

### Zugriff ohne Ingress

Normalerweise läuft alles über die Seitenleiste, es muss kein Port geöffnet
werden. Für den direkten Aufruf im Heimnetz unter *Konfiguration → Netzwerk*
einen Port für `8099/tcp` vergeben, dann `http://homeassistant.local:8099`.

## Als App auf Handy und Rechner

Das Multitool lässt sich wie eine App installieren: eigenes Symbol auf dem
Startbildschirm oder in der Taskleiste, eigenes Fenster ohne Browserleisten.
Technisch ist das eine *Progressive Web App*: Die Seite bringt ein Manifest
(`manifest.php`) und Symbole mit, der Browser erledigt den Rest – es gibt
nichts aus einem App-Store zu laden.

So geht es:

* **Android (Chrome, Edge, Samsung Internet):** Seite öffnen, Menü (⋮) →
  *App installieren* beziehungsweise *Zum Startbildschirm hinzufügen*.
* **iPhone und iPad (Safari):** Teilen-Knopf → *Zum Home-Bildschirm*.
* **Windows, Mac, Linux (Chrome, Edge):** In der Adressleiste erscheint ein
  kleines Symbol *App installieren*; alternativ Menü → *Speichern und
  teilen* → *App installieren*. Firefox am Rechner installiert keine
  Web-Apps.

Name und Farbe kommen aus den Einstellungen: *Name der Anwendung* steht
in der Titelleiste, der *Kurzname* unter dem Symbol auf dem Startbildschirm
(dort passen etwa zwölf Zeichen), die *Akzentfarbe* färbt die Titelleiste
der App. Die Startseite der App ist das Dashboard.

**Welche Adresse nehmen?** Die App merkt sich die Adresse, von der aus sie
installiert wurde.

* Über den **direkten Port** (siehe *Zugriff ohne Ingress*) läuft die App
  unabhängig von Home Assistant – das ist die verlässliche Wahl. Damit der
  Browser die Installation anbietet, muss die Adresse per **HTTPS**
  erreichbar sein (ein Reverse-Proxy wie das Add-on *NGINX Proxy Manager*
  oder *Caddy* mit einem eigenen Hostnamen). Über schlichtes `http://` im
  Heimnetz legt das Handy nur eine Verknüpfung mit Symbol an, die im
  Browser öffnet – auch brauchbar, nur ohne eigenes Fenster.
* Über den **Ingress** von Home Assistant geht die Installation ebenfalls,
  wenn Home Assistant selbst per HTTPS läuft. Die App hängt dann aber an der
  Ingress-Sitzung: Die läuft nach einigen Minuten ohne die geöffnete
  Home-Assistant-Oberfläche ab, und die App zeigt *401 Unauthorized*. Dann
  hilft nur, Home Assistant einmal zu öffnen. Für den Dauerbetrieb – etwa den
  Monitor im Führungsraum mit der Lagekarte – ist der direkte Port die
  bessere Wahl.

Die Anmeldung in der App ist dieselbe wie im Browser; die Sitzung hält so
lange wie dort. Benachrichtigungen im Browser (Web Push) laufen in der App
genauso.

## Daten und Sicherung

Alles Dauerhafte liegt unter `/data`:

```
/data/mysql      Datenbank
/data/uploads    hochgeladene Angebote
/data/sessions   Anmeldesitzungen
/data/dbpass     erzeugtes Datenbankpasswort
```

Das normale Home-Assistant-Backup erfasst diesen Ordner vollständig. Das Add-on
ist als `backup: cold` eingetragen, wird also für die Dauer der Sicherung
angehalten, damit die Datenbankdateien in sich stimmig sind.

### Hinweis über jedem Upload-Feld

Über jedem Feld, das Dokumente oder Bilder annimmt, steht ein Hinweis, was
nicht in die Ablage gehört. Der Text steht unter *Verwaltung →
Einstellungen → Allgemein → Hinweis über jedem Upload-Feld* und gilt für
alle Module zugleich; mitgeliefert ist „Keine Dokumente mit
personenbezogenen Daten, keine als VS und höher eingestuften Dokumente."
Mehrere Zeilen sind möglich, ein leeres Feld blendet den Hinweis aus. Der
Hinweis erinnert nur – geprüft wird der Inhalt einer Datei nicht. Bei den
Datenimporten (Kontakte, Tankkarten) und beim Einspielen einer Sicherung
steht er nicht, denn dort sind Personendaten der Zweck.

### Speicherplatz

Die Verwaltungsseite zeigt unter „Speicherplatz", wie groß die Datenbank
ist, was die Dateiablage belegt und wie viel auf der Platte darunter noch
frei ist. Wird es knapp (unter 10 % oder unter 500 MB frei), steht das rot
dabei – dann alte Sicherungen löschen oder Platz schaffen. „Einzelheiten"
schlüsselt die Ablage nach Ordnern auf (Fahrzeuge, Veranstaltungen,
Einsätze, Plätze, Dateiablage, Budget, Karten, Sicherungen) und nennt die
größten Tabellen der Datenbank.

### Sicherung und Wiederherstellung

Unter *Verwaltung → Sicherung* (nur Administration) entsteht auf Knopfdruck
eine ZIP-Datei mit der ganzen Datenbank und der Dateiablage. „Ganz" heißt:
jede Tabelle, die es in der Datenbank gibt – auch Einstellungen, Protokoll,
Zweiter Faktor und der Stand der Wanderungen –, mit Struktur, Inhalt und
AUTO_INCREMENT; dazu jede Datei unter der Ablage (Angebote, Fahrzeuge,
Veranstaltungen, Termine, Plätze, Stein.APP-Mitschnitte), nur der Ordner der
Sicherungen selbst bleibt draußen. Sie lässt sich
herunterladen, auf dem Server aufheben und jederzeit wiederherstellen.

* **Inhalt:** `datenbank.sql` (alle Tabellen mit Struktur und Inhalt),
  `dateien/` (Angebote, Fahrzeug- und Veranstaltungsdateien) und
  `sicherung.json` (Fassung, Zeitpunkt, Anlass, Zahlen). Der Auszug ist
  gewöhnliches SQL und ließe sich notfalls auch mit dem `mysql`-Befehl
  einspielen.
* **Ablage:** im Datenordner unter `sicherungen/` (im Add-on
  `/data/uploads/sicherungen`). Damit sind die Sicherungen zugleich Teil eines
  Home-Assistant-Backups.
* **Automatisch:** unter *Einstellungen → Sicherung* alle *n* Tage, nachts
  mit dem Abruf über `cron.php`. Es bleiben so viele, wie dort eingestellt;
  von Hand angelegte Sicherungen werden nie automatisch gelöscht.
* **Wiederherstellen** ersetzt Datenbank und Dateiablage vollständig durch
  den gesicherten Stand. Es verlangt das eigene Passwort und ein getipptes
  Bestätigungswort. Vorher legt die Anwendung selbst eine Sicherung des
  aktuellen Stands an (*vor-wiederherstellung*), danach laufen die
  Wanderungen, damit auch eine Sicherung aus einer älteren Fassung passt.
  Nach dem Einspielen gelten die Benutzer aus der Sicherung – auch der
  eigene Zugang.
* **Hochladen:** Eine früher heruntergeladene Sicherung lässt sich wieder auf
  den Server bringen, etwa nach einem Umzug; sie erscheint dann in der Liste.
* **Vertraulich behandeln:** Passwörter stehen darin nur als Hash, aber die
  Zugangsdaten zu Divera, Stein.APP und MQTT sowie PIN und PUK der SIM-Karten
  im Klartext.

Bei einer Handinstallation braucht PHP die Erweiterung `zip`; im Add-on ist
sie enthalten.

### Sicherheit im Betrieb

* **`public/install.php` nach der Einrichtung löschen.** Der Assistent
  verweigert zwar die Arbeit, sobald eine Konfiguration mit erreichbarer
  Datenbank oder Umgebungsvariablen da sind – aber eine Datei, die es nicht
  gibt, kann niemand versuchen. Im Add-on ist sie gar nicht erst enthalten.
* **Nur über HTTPS betreiben.** Das Sitzungscookie wird dann als `secure`
  gesetzt; dahinter darf ein Proxy stehen, der `X-Forwarded-Proto` setzt.
* **Der Token für `cron.php` steht in der Adresse** und damit im
  Zugriffsprotokoll des Webservers. Ihn nur dort verwenden, wo das Protokoll
  nicht in fremde Hände kommt, oder den Abruf über die Kommandozeile laufen
  lassen (`php public/cron.php`).
* **Exporte sind gegen Formeln geschützt.** Eine Zelle, die mit `=`, `+`,
  `-` oder `@` beginnt und keine Rufnummer oder Zahl ist, bekommt im CSV ein
  Hochkomma davor. Tabellenkalkulationen führen sie dann nicht aus.
* **Anmeldesperre:** Nach acht Fehlversuchen (einstellbar) ist ein
  Benutzername 15 Minuten gesperrt. Wer die Sperre absichtlich auslöst, kann
  damit eine Person kurz aussperren – die Zahlen lassen sich in den
  Einstellungen anpassen.

## Was kann die Anwendung?

* **Wünsch dir was** – Bedarfe mit Bezeichnung, Anzahl, Betrag,
  Dringlichkeit, Fachgruppe, Kategorie, Status, „nice to have", „ist STAN"
  (der Gegenstand steht in der Stärke- und Ausstattungsnachweisung, ist
  also Soll-Ausstattung – mit Marke, Filter und eigener Summe), Frist,
  Angebots-Uploads, Abstimmung und Kommentaren. CSV-Export inklusive.
* **Aufgaben** – für den Ortsverband, einzelne Fachgruppen, Funktionen oder
  Personen. Wer angemeldet ist, sieht unter „Für mich" alles aus dem eigenen
  Zuständigkeitsbereich.
* **Kalender** – alle Termine an einem Ort, siehe den eigenen Abschnitt
  unten.
* **Budget** – Gesamtbudget je Haushaltsjahr, **Ausgaben** (Haus, Nebenkosten,
  Getränke, Tanken ...) und **Einnahmen** (Kostenerstattung für Einsätze,
  technische Hilfeleistung, Spenden ...) mit Einsatz- oder Auftragsnummer.
  Die Übersicht rechnet Budget plus Einnahmen minus Ausgaben und schlüsselt
  nach Kategorie und Monat auf. Mehrwertsteuer spielt dabei keine Rolle: Es
  gibt je Buchung und je Wunsch einen Betrag – den, der tatsächlich fließt.
  Jede Ausgabe hat einen **Stand**: *bezahlt*, *gebucht* (Rechnung liegt
  vor oder ist bestellt, noch nicht bezahlt – zählt schon als Ausgabe und
  wird in den Kacheln gesondert genannt) oder *geplant* (noch keine Rechnung
  – zählt nur in der Planung). Ein Zahlungsdatum setzt den Stand auf
  bezahlt. Geplantes ist in allen Listen gestreift gekennzeichnet und die
  Zeile hinterlegt, bei Einnahmen heißt es *erwartet*. Übersicht,
  Mittel-Balken und Verlauf zeigen gebucht und geplant
  getrennt. Die Listen der Ausgaben und Einnahmen blättern, 25 je Seite
  (im Filter auf 50, 100 oder 200 umstellbar), oben und unten; die Spalten
  stehen so, dass der Betrag ohne Scrollen zu sehen ist: Bearbeiten-Symbol
  (✎), Datum, Bezeichnung, Kategorie, Betrag, Beleg, Fachgruppe, Topf. Das Jahresbudget kann einen **Stichtag** haben: Bis
  einschließlich diesem Tag darf Geld auf das Jahresbudget ausgegeben
  werden, spätere Ausgaben lehnt die Anwendung ab – nur geplante lassen sich
  noch vormerken. Übersicht und Startseite zählen die Tage herunter, die
  Leitung wird 30, 14, 7 und 1 Tag vorher und am Tag selbst erinnert.
  **Einnahmen gehen einen längeren Weg:** *erwartet* (Einsatz gelaufen,
  Abrechnung noch nicht erstellt) → *abgerechnet* (Einsatzabrechnung
  eingereicht) → *gestellt* (die Regionalstelle hat Rechnung oder
  Gebührenbescheid gestellt) → *zugesagt* (Mittel sind dem OV versprochen)
  → *eingegangen / zugewiesen*. Je Stufe lassen sich Datum, Betrag und beim
  Bescheid die Nummer eintragen; jedes Datum hebt den Stand auf seine Stufe.
  Nur Eingegangenes zählt als Einnahme und ins verfügbare Budget; Zugesagtes
  steht darunter getrennt („mit Zusagen … verfügbar"), abgerechnet und
  gestellt sind **Forderungen**, erwartet ist Planung. Der Verlauf über das
  Jahr stapelt je Monat eingegangen, zugesagt und Forderungen sowie bezahlt
  und offene Rechnungen. Die Einnahmenliste zeigt oben den **Stand der Einnahmen**: je
  Stufe Anzahl und Summe (Klick filtert), was der OV haben sollte, und wo
  Beträge bekannt sind, um wie viel die Bescheide hinter den Abrechnungen
  zurückbleiben. Jede Zeile nennt ihren Weg mit Daten, Nummer und Beträgen.
  **Ampel:** Eine Abrechnung, die 30 Tage nach dem Abrechnungsdatum (sonst
  Bescheid, sonst Buchung) noch nicht eingegangen ist, wird gelb, ab 60
  Tagen orange, ab 90 rot – in der Liste, im Stand der Einnahmen, in der
  Budgetübersicht und auf der Startseite. Die Leitung bekommt je Stufe eine
  Meldung. **Anfrage an die Regionalstelle:** Der Knopf im Stand der
  Einnahmen baut eine E-Mail, die alle wartenden Abrechnungen mit Datum,
  Betrag, Einsatz- und Bescheidnummer aufzählt und um den Bearbeitungsstand
  bittet – wahlweise nur die über 30 Tage, einzelne lassen sich abwählen.
  Text kopieren, drucken oder im Mailprogramm öffnen; Anrede und Adresse der
  Regionalstelle stehen unter *Einstellungen → Budget*. Der Abschnitt **Offen und
  geplant** der Übersicht listet alles ohne Zahlung, dazu die
  **Veranstaltungen des Jahres** mit geplanten Kosten und kalkulierter
  Verpflegung abzüglich dessen, was schon gebucht ist; die Kachel „Noch frei"
  sagt, was nach dieser Planung bleibt. Gibt es Zähler im Verbrauchsmodul,
  zeigen Übersicht und Jahresbudget die **Nebenkosten des Vorjahres** – im
  laufenden Jahr aufs ganze Jahr hochgerechnet – als Anhalt für Strom, Gas
  und Wasser. Optional unterteilen **Budgettöpfe** das Jahr;
  sie werden unter *Budget → Budgettöpfe verwalten* gepflegt – anlegen,
  ändern, stilllegen und zum Jahreswechsel aus dem Vorjahr übernehmen.
  Mit **„Freigegeben, bitte bestellen"** wird ein Wunsch zur Bestellung
  freigegeben; die Übersicht listet alles Freigegebene, bis es als bestellt
  markiert ist. Mehrere freigegebene Wünsche beim selben Lieferanten werden
  angehakt und als **eine Bestellung** zusammengefasst (*Budget →
  Bestellungen*): Sie bekommt eine Nummer (B-2026-003), Lieferant, Datum und
  Auftragsnummer, die Wünsche werden „bestellt". „Rechnung erfassen" legt
  die Buchung mit allen Wünschen und ihren Fahrzeugen vor; „geliefert" setzt
  die Wünsche auf beschafft, „storniert" gibt sie wieder frei. Jede Buchung
  lässt sich außerdem **mehreren Wünschen und mehreren Fahrzeugen** zuordnen
  – Wunsch und Fahrzeugakte zeigen ihre Buchungen samt Summe. Wer freigeben (optional bis zu einem Betrag) und wer
  bestellen darf, wird unter *Verwaltung → Bestellberechtigungen* je Rolle und
  je Funktion festgelegt – etwa Ortsbeauftragte:r unbegrenzt, Zugführer:in bis
  500 €, Verwaltungsbeauftragte:r bestellt.
* **Fahrzeuge** – Fahrzeugstamm mit Funkrufname, **ISSI**, Kennzeichen,
  **Treibstoffart** und Fristen (HU, SP, UVV) und je Fahrzeug eine
  **Fahrzeugakte**. Ihr **Journal** wird nur ergänzt: Einträge lassen sich weder
  ändern noch löschen, jeder trägt die Prüfsumme des vorherigen, und
  „Journal auf Veränderungen prüfen" rechnet die Kette nach. Schadensmeldungen
  und **Instandsetzungsaufträge** mit fortlaufender Nummer, Werkstatt, Kosten
  und Bearbeitungsstand – jeder Schritt landet in der Akte. Dazu die **Nummer
  der THW-Verwaltung**: Sie vergibt die Nummern, hier werden sie übernommen
  und sind durchsuchbar; jede Änderung steht im Journal.
  Die Fahrzeugliste lässt sich **sortieren** (Name, Status, Fachgruppe,
  Kennzeichen, nächste Frist, offene Aufträge, Kilometerstand, Funkstatus,
  zuletzt angelegt), als **Liste oder Kacheln** anzeigen, und einzelne
  Fahrzeuge lassen sich mit dem Stern **anheften** – sie stehen dann oben und
  lassen sich allein anzeigen. Sortierung und Ansicht merkt sich die Sitzung.
  In der Kachelansicht liegt bei nicht einsatzbereiten Fahrzeugen ein schräger
  Stempel über dem Bild (auch bei „In Wartung" und „Ausgemustert").
  **Wünsche** lassen sich einem Fahrzeug zuordnen – etwa Ersatzteile oder
  Ausstattung. Sie erscheinen dann in der Fahrzeugakte, und in der Wunschliste
  lässt sich nach Fahrzeug filtern.
  **Bilder** je Fahrzeug (mit Titelbild in Liste und Akte) und **Dokumente**
  wie Fahrzeugschein oder Prüfberichte. Jeder Instandsetzungsauftrag hat eine
  eigene **Fotogalerie** – Fotos lassen sich schon beim Melden anhängen (am
  Handy direkt aus der Kamera) und später jederzeit ergänzen – dazu eine
  getrennte Liste für Dokumente wie Kostenvoranschlag, Werkstattbericht oder
  Rechnung. In der Auftragsliste des Fahrzeugs steht, wie viele Fotos und
  Dokumente hängen. Fotos werden
  neu gespeichert, damit der Aufnahmeort aus den Metadaten verschwindet.
* **Stein.APP** – Abgleich der Fahrzeuge über die Schnittstelle der Stein.APP
  (gleicher API-Schlüssel wie für die Home-Assistant-Integration). Alle zehn
  Minuten wird der komplette Stand geholt und jede Änderung an Status, HU, SP,
  Kennzeichen, Bemerkung oder Einsatzvorbehalt in die Fahrzeugakte geschrieben.
  Auf Wunsch sofort per Webhook; Mitschnitt der Antworten zur Fehlersuche.
* **Divera 24/7 – Fahrzeuge** – Funkstatus (FMS) als Fahrtenbuch im Journal,
  letzte Position mit Kartenlink, Besatzung sowie OPTA und RIC.
* **Funkgeräte** – HRT, MRT, Feststationen und Meldeempfänger mit
  Seriennummer, Inventarnummer, Funkrufname und Prüffrist. Karten werden in
  Geräte **gebucht**, Geräte einem **Fahrzeug** (oder einer Fachgruppe, einer
  Person) zugeordnet – von der Fahrzeugakte bis zur ISSI durchsehbar. Geräte
  lassen sich zu **Gruppen** bündeln (Koffer, Ladeschale, Satz), und auf Gerät
  wie Gruppe kann ein **QR-Code** für die Bestandskontrolle hängen. Siehe
  *Funkgeräte* weiter unten.
* **SIM- und TETRA-Karten** – Bestand mit Rufnummer, Kartennummer (ICCID), Anbieter,
  Tarif, Datenvolumen, Kosten und Vertragsende. Jede Karte gehört zu einem
  **Fahrzeug**, einer **Fachgruppe**, einer **Person** oder allgemein zum
  Ortsverband; in der Fahrzeugakte stehen die Karten des Fahrzeugs. Art und
  Status kommen aus den Auswahllisten und lassen sich erweitern. PIN und PUK
  stehen verdeckt und nur für die Leitung. Siehe *SIM-Karten* weiter unten.
* **Kontakte** – Ansprechpartner bei Kommune, Feuerwehr, Presse, Firmen und
  Förderern, dazu Verteiler für Einladungen mit Rückmeldungen und einer
  CSV-Ausgabe für den Serienbrief. Neben den Standardfeldern lassen sich
  eigene Felder definieren. Import aus Excel, Outlook, Google Kontakte und vCard
  mit Vorschau und Dublettenerkennung. **Rufnummern und E-Mail-Adressen sind
  anklickbar** – am Handy wählt ein Tipp direkt.

  **Dubletten** (Schaltfläche in der Kontaktliste, nur Leitung) sucht
  doppelt angelegte Kontakte: gleiche E-Mail-Adresse, gleiche Rufnummer
  (Telefon und Mobil kreuzweise, international verglichen), gleicher Name;
  dazu gleicher Nachname mit fehlendem Vornamen oder Initiale bei gleicher
  Organisation, Tippfehler im Nachnamen („Schmid"/„Schmidt") und doppelte
  Organisationen ohne Ansprechpartner. Schreibweise, Umlaute und
  Satzzeichen spielen keine Rolle, inaktive Kontakte werden mitgeprüft.
  Jede Gruppe hat eine Stufe – *sicher*, *wahrscheinlich* oder *möglich*
  (gleiches Postfach oder gleiche Zentrale, aber ein anderer Name). Mit
  **Zusammenführen** stehen die Kontakte nebeneinander: ein Kontakt bleibt
  (vorgeschlagen wird der mit den meisten Angaben und Verweisen), je Feld
  lässt sich der Wert wählen, Notizen auch untereinander; alle Verweise –
  Verteiler, Termine, THW-Dienststellen, Anwesenheiten, Protokollempfänger,
  Gästelisten, Abstimmungsberichte, Newsletter – wandern auf den
  verbliebenen Kontakt, die anderen werden gelöscht. **„Keine Dublette"**
  merkt sich ein Paar; es taucht nicht mehr auf und lässt sich unten auf
  der Seite wieder freigeben.

  **KI-Vorschlag für die Kategorie.** Ist die KI-Auswertung eingeschaltet
  und der Schalter „Kontakte: Kategorie vorschlagen" an, bekommt das
  Textmodell je Kontakt die Auswahlliste „Kontaktkategorien" samt
  Beschreibungen (Verwaltung → Auswahllisten) und darf genau eine davon
  nennen. Alles, was nicht in der Liste steht, wird beim Lesen der Antwort
  verworfen – die KI legt nie neue Kategorien an und setzt auch keine. Der
  Vorschlag steht im Kontakt als Haken am Feld „Kategorie": bei Kontakten
  ohne Kategorie vorangehakt (Speichern übernimmt ihn), bei Kontakten mit
  Kategorie abgehakt; abgehakt gespeichert heißt verworfen. Gesammelt
  stehen die Vorschläge unter *Kontakte → KI-Vorschläge* mit Übernehmen
  oder Verwerfen je Kontakt, „… ohne Kategorie übernehmen" für alle, die
  noch keine hatten, und „Alle ohne Kategorie einreihen". Neue Kontakte
  ohne Kategorie werden beim Anlegen von selbst eingereiht, bestehende
  über „Kategorie vorschlagen lassen" im Kontakt. Abgearbeitet wird über
  die KI-Warteschlange (minütlicher Abruf); Fehler stehen unter
  *Verwaltung → KI-Auswertung*. An das Modell gehen Name, Organisation,
  Funktion, Ort, E-Mail-Domain, Notiz und Zusatzfelder (keine Haken) –
  keine Rufnummern, keine Anschrift, und wie immer nur an ein Ollama im
  eigenen Netz.

  Rufnummern werden beim Speichern und beim Import international geschrieben:
  aus „0151 123456" wird „+49 151 123456", aus „0201/1234567" wird
  „+49 2011234567". Die Landesvorwahl steht unter *Einstellungen → Allgemein*
  (Vorgabe +49) und gilt für Nummern mit führender 0. Nummern, die schon mit +
  oder 00 beginnen, bleiben bei ihrem Land. Steht im Feld ein Hinweis statt
  einer Nummer („über das Büro"), bleibt der Text unverändert stehen.
  Bestehende Kontakte werden beim nächsten Start einmalig umgeschrieben.
* **Newsletter** – hochgeladene PDF-Newsletter an Kontakte, Verteiler und
  freie Adressen, mit Abmeldelink über den Connector, Sperrliste aus
  Prüfsummen, Zeitplanung und KI-Zusammenfassung – siehe den eigenen Abschnitt.
* **Protokoll per E-Mail** – das Besprechungsprotokoll als PDF an Kontakte
  oder ganze Verteiler aus dem Kontaktmodul, siehe den eigenen Abschnitt.
* **Getränke** – Lieferanten, Getränkearten, Lager je Stell- und
  Lagerplatz, „ist leer" per QR-Code über den Connector, Strichliste mit
  NFC-Tags, Bestellungen per E-Mail nach Prüfung, Rechnung als Ausgabe ins Budget – siehe den eigenen
  Abschnitt unten.
* **Abstimmungen** – Umfragen mit einer oder mehreren Seiten, hier
  zusammengeklickt und über den Connector im Netz; QR-Code zum Scannen und
  Link zum Weitergeben, Zeitfenster, Antworten verschlüsselt – siehe den
  eigenen Abschnitt unten.
* **Einsätze** – was der Ortsverband gefahren ist: Einsatznummer, Art, Stand,
  Anforderer und Ort, **ein oder mehrere Tage** – je Tag und Einheit eine
  Zeile mit Zeit, **Fachgruppe**, **Fahrzeugen** (gefahrene Kilometer,
  Betriebsstunden), Stärke und Tätigkeit; daraus Einsatztage, Einsatzstunden
  und Helferstunden, auch je Fachgruppe und je Fahrzeug. **Einsatzauftrag
  (Fb Fü 3)** als PDF, Dokumente, zugeordnete Karten, **Ausgaben und
  Einnahmen** aus dem Budget mit Saldo. Eine Veranstaltung lässt sich in
  einen Einsatz umwandeln. Siehe *Einsätze* weiter unten.
* **Karten** – Kartenausschnitte auf OpenStreetMap mit eigenen Symbolen,
  Einheiten mit Stärke und Abschnitten, Fahrzeugen an ihrer Position; mit
  **Protokoll**, wann was gesetzt und versetzt wurde, **Einsatzzeiten** je
  Einheit und Fahrzeug und der Lage als PDF im Einsatz. Siehe *Karten*.
* **Veranstaltungen** – Termin, Ort, **Art** (Ausbildung, Übung,
  Helferversammlung, Empfang, Grillabend, Feier, Tag der offenen Tür,
  Jugendveranstaltung – in der Verwaltung erweiterbar) und Status, dazu ein Budgettopf mit
  geplanten Kosten. Buchungen aus dem Budgetmodul lassen sich der Veranstaltung
  zuordnen; die Seite stellt geplant und tatsächlich nebeneinander und listet
  die Buchungen. **Rechnungen, Angebote und das Programm** hängen als Datei
  daran. Die **Gästeliste** kommt aus den Kontakten – einzeln, als ganzer
  Verteiler oder frei mit Namen. Jede eingeladene Person bekommt einen eigenen
  **Einladungscode**; über eine kurze Adresse sagt sie zu, ab, kündigt
  Begleiter an oder nennt eine Vertretung. Je Veranstaltung ist einstellbar,
  wie viele Begleiter erlaubt sind, ob Kommentare und Vertretungen erlaubt
  sind und bis wann zurückgemeldet wird. Für den Eingang gibt es die
  **Einlassliste zum Drucken** (mit Kästchen zum Abhaken) und die Gästeliste
  als **CSV**. Siehe *Veranstaltungen und Einladungen* weiter unten.
* **Besprechungen** – Talking Points im Themenspeicher sammeln, auf die
  Tagesordnung setzen, während der Sitzung Ergebnisse festhalten und daraus
  Aufgaben machen – einzeln über das vorausgefüllte Aufgabenformular, mehrere
  Punkte auf einmal mit gemeinsamer Zuständigkeit und Frist oder als freie
  Aufgabe der Besprechung. Die Besprechung listet alle ihre Aufgaben, die
  Aufgabe verweist zurück. Tagesordnung und Protokoll (mit Aufgabenliste) zum Drucken. Regelmäßige
  Termine wie „alle 2 Wochen montags" oder „jeden 2. Montag im Monat" als Serie.
  **Anwesenheit:** Eingeladene aus dem Ortsverband, aus den Kontakten (auch ganze
  Verteiler) oder als freier Name; je Person teilgenommen, entschuldigt oder
  nicht erschienen. Die Zählung steht über der Liste, die Namen im Protokoll.
* **Divera 24/7 – Formulare** – Formulare abrufen, Felder frei zuordnen und Einträge als
  Wünsche übernehmen. Mit Vorschau, Dubletten-Erkennung und optionalem
  automatischem Abruf. Ein Formular kann stattdessen auch **Themen für
  Besprechungen** sammeln: Jeder Eintrag wird ein Talking Point im
  Themenspeicher (Titel, Beschreibung, Fachgruppe, Priorität, Zeitbedarf,
  Einreicher). So lassen sich Themen direkt in Divera einreichen.

## Auslagen von Helfern

Hat ein Helfer etwas vorgestreckt, steht das an der Ausgabe: im Formular
unter „Auslage" der Helfer (aus den Zugängen oder als freier Name, etwa für
jemanden ohne Zugang). Die Auslage geht drei Stufen: **von Helfer
ausgelegt** (bezahlt, Auszahlung noch nicht beantragt) → **an die
Regionalstelle weitergegeben** (Datum der Helferauszahlung) → **Helfer hat
sein Geld bekommen** (Datum). Jedes Datum hebt die Auslage auf seine Stufe.
Solange das letzte Datum fehlt, wartet der Helfer: Die Ausgabenliste zeigt
oben, wer auf wie viel wartet und wie viel davon schon bei der
Regionalstelle liegt, jede Buchung trägt eine Plakette (orange: noch nicht
weitergegeben, blau: bei der Regionalstelle), und der Filter „Auslagen"
trennt die Stufen. Der CSV-Export führt alle drei Spalten mit.

## Belege zu Ausgaben und Einnahmen

Zu jeder Buchung im Budget gehört ein Stück Papier – die Rechnung, die
Quittung, der Bescheid der Regionalstelle. Im Formular einer Ausgabe oder
Einnahme steht dafür der Abschnitt **Beleg als Datei**: eine oder mehrere
Dateien auswählen (PDF, Foto, Scan; dieselben Dateiarten wie an
Fahrzeugen), auf Wunsch eine Bezeichnung dazu, und mit „Eintragen" oder
„Speichern" hängt der Beleg an der Buchung. Das geht gleich beim Erfassen
und jederzeit später.

* **An der Buchung** stehen unter dem Formular die angehängten Belege mit
  Größe, Datum und wer sie angehängt hat; jeder lässt sich einzeln
  entfernen. Fotos werden ohne Aufnahmeort neu gespeichert, bleiben aber
  groß genug zum Lesen.
* **In der Liste** der Ausgaben und Einnahmen steht je Beleg eine 📎 neben
  der Belegnummer – ein Klick öffnet die Datei. Sehen dürfen die Belege
  alle, die die Buchungen sehen.
* **KI-Auswertung:** Jeder Beleg bekommt Zusammenfassung und Schlagwörter
  (Schalter *Belege der Ausgaben und Einnahmen auswerten*); das Modell
  erfährt dabei Bezeichnung, Datum und Lieferant der Buchung.
* **Dateiablage:** Alle Belege stehen dort unter *Budget › Jahr ›
  Ausgaben* und *Budget › Jahr › Einnahmen* und sind über Dateinamen,
  Schlagwörter sowie Bezeichnung, Lieferant und Belegnummer der Buchung
  zu finden.

Wird eine Buchung gelöscht, werden ihre Belege mit gelöscht – die
Sicherheitsfrage nennt sie. Schlägt beim Speichern eine Eingabe fehl,
sind die ausgewählten Dateien noch nicht gespeichert und müssen noch
einmal ausgewählt werden; lehnt die Anwendung nur den Beleg ab (zu groß,
falsche Dateiart), ist die Buchung gespeichert und der Beleg lässt sich
dort nachreichen.

## Hochrechnung aufs Jahresende

*Budget → Hochrechnung* zeigt, was das Jahr voraussichtlich kostet, damit
niemand im November von der Telefonrechnung überrascht wird.

* **Wiederkehrende Rechnungen** markiert man an der Ausgabe selbst: beim
  Anlegen oder Bearbeiten unter „Beleg" das Feld *Wiederkehrende Rechnung*
  auf *monatlich*, *vierteljährlich* oder *jährlich* stellen (Vorgabe:
  einmalig). Die Hochrechnung bündelt gleich benannte Buchungen zu einer
  Serie und rechnet mit dem zuletzt gebuchten Betrag weiter – monatlich für
  die Monate nach der letzten Buchung, vierteljährlich je Quartal, jährlich
  einmal, falls dieses Jahr noch nicht gebucht. Zusammengefasst wird über
  Lieferant und Kategorie, so dass „Nebenkostenabrechnung 2025" und
  „Nebenkosten 2026" eine Serie sind. Eine Serie, die nur aus geplanten
  Buchungen besteht und nie bezahlt wurde (etwa eine Sprit-Pauschale fürs
  Jahr), schätzt nichts – ihr Betrag zählt bei der Planung. Die Liste der Ausgaben zeigt
  ein „↻". Diese Buchungen fallen aus dem Kategorie-Durchschnitt heraus,
  damit nichts doppelt zählt.
* **Je Kategorie** (für alle übrigen Ausgaben) nimmt die Anwendung den Durchschnitt der letzten zwölf
  vollen Monate – auch über den Jahreswechsel hinweg – und rechnet ihn auf
  die verbleibenden Monate hoch: *Hochrechnung = bisher gebucht + Durchschnitt
  × Restmonate*. Gezählt wird ab dem ersten Monat mit Buchung; Monate ohne
  Buchung danach zählen als 0, so dass Tanken (mal 60 €, mal 300 €, mal gar
  nichts) und ein Jahresbeitrag (einmal 1.200 €) sinnvoll gemittelt werden.
* **Verlauf**: *regelmäßig* (jeden Monat etwa gleich, wie Telefon),
  *schwankend*, *stark schwankend*, *zu wenig Daten*. Bei regelmäßigen
  Posten schlägt die Seite vor, den Betrag fest einzutragen.
* **Hochrechnen als**: *Durchschnitt* (Vorgabe), *fester Betrag je Monat*
  (etwa 49,90 € Telefon ab dem neuen Vertrag) oder *nicht hochrechnen* (für
  einmalige Anschaffungen, die sich nicht wiederholen). Dazu eine Notiz. Die
  Einstellung gilt je Jahr und Kategorie; speichern darf die Leitung.
* **Nebenkosten aus den Zählern**: je Hauptzähler mit Tarif die Kosten der
  Monate mit Zählerstand dieses Jahres; die fehlenden Monate bis zum
  Jahresende werden mit dem **gleichen Monat des Vorjahres** gefüllt (Heizung
  im Winter, Wasser im Sommer), ohne Vorjahreswert mit dem Durchschnitt
  dieses Jahres. Die Tabelle zeigt das Vorjahr als Summe und Durchschnitt
  mit. Einspeisung wird als Erlös gegengerechnet. Ein Knopf über der
  Tabelle nimmt die Zähler aus der Hochrechnung oder wieder hinein, je
  Jahr gemerkt – sinnvoll, wenn die Abschläge ohnehin als Ausgaben gebucht
  werden (sonst zählt es doppelt).
* **Unterm Strich**: Verfügbar (Jahresbudget plus Einnahmen) minus
  laufende Hochrechnung minus geplante Buchungen und Veranstaltungen =
  voraussichtlich frei oder überzogen. Geplante Buchungen einer
  wiederkehrenden Serie (etwa die schon eingetragene Novemberrechnung) zählen
  dabei nur einmal – als Planung, nicht noch einmal als Schätzung. Die
  Budgetübersicht zeigt diese Zeile ebenfalls. Für vergangene Jahre ist die Hochrechnung das
  Gebuchte; die Durchschnitte helfen bei der Planung des nächsten Jahres.

## Belegliste aus dem Haushaltssystem

Die Belegliste, die das Haushaltssystem als PDF ausgibt, lässt sich einlesen
und mit den Buchungen abgleichen: *Budget → Buchungen → Belegliste* (für die
OV-Leitung). So zeigt sich, was dort gebucht ist und hier noch fehlt.

**Einlesen.** Die Liste so hochladen, wie das Haushaltssystem sie ausgibt –
nicht gescannt. Gelesen wird **ohne KI**, nach den Positionen der Wörter im
PDF: Was auf derselben Höhe steht, ist eine Zeile; die Spalten ergeben sich
aus der Kopfzeile. Der bloße Textauszug taugt dafür nicht, er verschiebt die
Betragsspalte gegen die Belegzeilen. **Gegenprobe** ist die Summe am Ende der
Liste: Stimmt sie nicht mit den gelesenen Beträgen überein, fehlt sie oder
lässt sich eine Zeile nicht sicher lesen, wird nichts übernommen. Die Datei
selbst wird nicht aufbewahrt; die gelesenen Zeilen – mit den Namen der
Empfänger – stehen danach in der Datenbank.

**Mehrfach einlesen.** Eine Liste lässt sich beliebig oft einlesen, auch mit
anderem Zeitraum. Eine Zeile wird an Haushaltsjahr, Nummer, Titel/Objekt und
Betrag wiedererkannt; dazu kommt nur, was neu ist, und Zuordnungen bleiben.
Der **Status** gehört nicht dazu: Wechselt eine Zeile von **B** (gebucht) auf
**K** (Kasse), ist das keine neue Zeile – der Status wird nachgetragen. Was in
einer späteren Liste fehlt, bleibt stehen.

**Abgleichen.** Je offener Zeile gibt es vier Möglichkeiten:

* **zuordnen** – an eine bestehende Buchung hängen. Zur Wahl stehen Buchungen
  desselben Haushaltsjahres mit gleicher Art und gleichem Betrag (dem der
  Zeile oder dem des ganzen Belegs). Vorgewählt ist nur, was sicher passt:
  dazu gleiche Belegnummer oder gleicher Tag. Die Buchung wird dabei nicht
  verändert.
* **neue Buchung anlegen** – Minus ist eine Ausgabe, alles andere eine
  Einnahme. Übernommen werden Datum, Betrag, Empfänger, Angaben als
  Bezeichnung, die Nummer als Belegnummer und Titel/Objekt als Referenz. Die
  Kategorie wird gesetzt, wenn am Objektkonto mit der Nummer des Titels genau
  eine hängt. **K** wird *bezahlt*; **B** wird bei einer Ausgabe *gebucht*, bei
  einer Einnahme *gestellt*. Steht in der Spalte BETRAG 0,00 (eine Forderung,
  die noch nicht eingegangen ist), gilt der Betrag am Titel. Der Stichtag des
  Haushaltsjahres gilt auch hier.
* **nicht übernehmen** – für Zeilen, die im Budget des Ortsverbands nichts zu
  suchen haben, etwa Mittelzuweisungen. Sie verschwinden aus den offenen
  Zeilen und lassen sich wieder aufnehmen.
* **noch nichts** – die Zeile bleibt offen.

**Markieren und zuordnen.** Jede offene Zeile hat links ein Markierfeld; das
Feld in der Kopfzeile markiert alle offenen Zeilen der Seite. Unter der Liste
steht *Markierte Zeilen einer Buchung zuordnen*: Dort stehen **alle Buchungen
des Haushaltsjahres** zur Wahl – auch die, die bei der Zeile nicht
vorgeschlagen werden, weil ihr Betrag anders ist. *Markierte zuordnen* hängt
die angehakten Zeilen an die gewählte Buchung. *Markierte nicht übernehmen*
überspringt sie in einem Zug, ohne dass eine Buchung gewählt wird – für alles,
was hier nicht gebucht wird; unter *nicht übernommen* lassen sich die Zeilen
wieder aufnehmen.

**Sammelbuchungen.** Manche Buchungen fassen viele Belege zusammen – die
Fahrtkosten vieler Helfer stehen hier als eine Buchung, in der Belegliste als
eine Zeile je Helfer. Dafür die Belegliste so filtern, dass nur diese Zeilen
übrig sind (etwa Titel/Objekt `00421609` und in der Suche die Kennung „FG
FG"), die Buchung wählen und *Alle … Zeilen der Auswahl zuordnen* – das
nimmt auch die Zeilen auf den weiteren Seiten mit.
Der Betrag der Buchung muss dafür nicht zur Summe der Zeilen passen, und die
Buchung wird nicht verändert; zugeordnet werden nur Zeilen derselben Art
(Ausgaben an eine Ausgabe). An jeder Zeile steht danach, wie viele Zeilen an
der Buchung hängen und was sie zusammen ausmachen – so fällt auf, wenn Summe
und Buchung auseinanderlaufen. Kommen mit einer späteren Liste weitere Zeilen
dazu, sind sie wieder offen und werden auf demselben Weg zugeordnet.

**Von der Buchung aus.** Das Formular einer Einnahme oder Ausgabe hat einen
Abschnitt *Belegliste*, sobald zu ihrem Haushaltsjahr eine Liste eingelesen
ist. Er zeigt die verknüpften Zeilen und verknüpft weitere offene: die mit
gleichem Betrag stehen vorn, jede andere Zeile derselben Art lässt sich auch
wählen – etwa, wenn der Betrag hier anders erfasst wurde. Lösen geht dort
ebenso.

Der Haken *Für alle Zeilen dieser Seite ohne Auswahl eine neue Buchung
anlegen* erspart das Durchklicken. Eine Zuordnung lässt sich wieder lösen; die
Buchung bleibt dann bestehen. Wird eine Buchung gelöscht, ist ihre Zeile
wieder offen.

## Objektkonten

Eine zweite Sicht auf die Buchungen, neben der Statistik nach Kategorien.
Ein Objektkonto – mit Kontonummer wie im Haushaltsplan, Name und Farbe –
fasst mehrere Ausgaben- oder Einnahmekategorien zusammen: „Getränke" und
„Lebensmittel" laufen in der Auswertung auf „Verpflegung", in der Statistik
der Übersicht bleiben sie getrennt. Jede Kategorie gehört zu höchstens
einem Konto; wer sie in einem anderen anhakt, nimmt sie dem bisherigen weg.

* **Pflegen** (Leitung, Administration): Budget → Objektkonten → „Objektkonten
  pflegen". Konto anlegen, Kategorien anhaken, stilllegen oder löschen –
  die Kategorien bleiben in jedem Fall erhalten.
* **Auswerten** (wer die Buchungen sehen darf): Budget → Reiter
  „Objektkonten", je Haushaltsjahr. Je Konto Ausgaben und Einnahmen mit
  Anteil am Jahr, aufklappbar die Posten je Kategorie. „Ohne Objektkonto"
  sammelt Kategorien ohne Konto und Buchungen ohne Kategorie. Gezählt wird
  wie in der Übersicht, was gebucht ist (bezahlt oder offen).

## Besprechungen: mehrere Tage, Fahrzeuge, externe Teilnehmer

**Mehrere Tage.** Eine Besprechung kann über mehrere Tage gehen – Klausur,
Lehrgang, Wochenende: im Formular „Ende am" setzen, leer heißt gleicher
Tag. Liste, Seite, Ausdruck und Kalender zeigen dann „20.11.2026 bis
22.11.2026"; die Uhrzeiten gelten für den ersten und den letzten Tag.

**Fahrzeuge** lassen sich wie am Termin zuordnen, etwa der MTW für die
Anfahrt; Boote bringen ihren Anhänger mit. Ein ⚠ warnt, wenn ein Fahrzeug
zu der Zeit schon in einem Termin, einer Veranstaltung oder einer anderen
Besprechung steckt; speichern geht trotzdem, die Seite meldet dann die
Doppelbuchung. Fahrzeugakte und Startseite zeigen die Besprechung als
Verplanung.

**Wo getroffen wird:** „In der Unterkunft", „Online" oder „Außer Haus".
Online braucht den Link zur Besprechung (Webex, Teams, Jitsi – alles mit
https://); die Besprechungsseite zeigt dann den Knopf **„Jetzt
beitreten"**, der Ausdruck nennt den Link. Außer Haus braucht die
Anschrift im Feld „Ort" (Straße, PLZ, Ort); die Seite zeigt **„Navigation
starten"** mit Google Maps, Apple Karten und der Karten-App unter Android
und, wenn die Entfernungsrechnung eingeschaltet ist, Fahrstrecke und
Fahrzeit ab der Unterkunft. Liste und Kalender kennzeichnen Online- und
Außer-Haus-Besprechungen mit 💻 und 📍.

**Externe Teilnehmer** kommen aus dem Kontaktmodul: im Formular unter
„Externe Teilnehmer" wählen – sie landen auf der Anwesenheitsliste der
Besprechung, wo sich auch Mitglieder, ganze Verteiler und frei
eingetragene Namen aufnehmen und Status (teilgenommen, entschuldigt,
nicht erschienen) setzen lassen. Wer einen Kontakt im Formular abwählt,
nimmt ihn von der Liste; Mitglieder und freie Namen bleiben. Das Feld
sehen nur Personen, die das Kontaktmodul sehen dürfen.

## Newsletter

Das Modul schreibt keine Newsletter – es verschickt fertige. Je Newsletter
wird ein PDF hochgeladen, dazu Betreff und Begleittext, die Empfänger und
ein Zeitpunkt.

**Nur für interne Newsletter.** E-Mail-Adressen nur mit Zustimmung der
Empfänger verwenden – Mitglieder, Helferinnen und Helfer, Angehörige, die
den Newsletter ausdrücklich wollen. Für Werbung an Außenstehende ist das
Modul nicht gedacht; die rechtlichen Voraussetzungen (Einwilligung,
Datenschutz, Impressum in der Mail, jederzeit mögliche Abmeldung) liegen in
der Verantwortung des Ortsverbands. Das Modul zeigt diesen Hinweis in der
Liste, beim Bearbeiten und vor dem Versand.

**Empfänger** kommen aus dem Kontaktmodul – einzelne Kontakte mit
E-Mail-Adresse oder ganze Verteiler – und aus einem Feld mit freien
Adressen (eine je Zeile, auch „Name <adresse>"). Jede Adresse ist einmal
dabei, Gesperrte nie.

**Abmeldelink und Sperrliste.** Jede Mail endet mit einer Fußzeile und
einem Abmeldelink beim Connector (Verwendung *Newsletter*). Der Link trägt
eine Kennung, die OV-Multitool je Adresse als HMAC mit einem Geheimnis
dieser Installation errechnet – der Connector sieht nie eine Adresse. Ein
Klick auf *Abmelden* legt die Kennung beim Connector ab; der automatische
Abruf holt sie und setzt sie auf die **Sperrliste**. Die Sperrliste
speichert keine Adressen, nur Kennungen: Beim Versand wird die Kennung
jeder anzuschreibenden Adresse nachgeschlagen. Sperren von Hand geht über
die Adresse, gespeichert wird auch dann nur ihre Kennung. Die Sperre gilt
für alle Newsletter, egal aus welcher Liste die Adresse kommt.

**Mail und Zeitpunkt.** Betreff und Text sind bis zum Versand änderbar;
*Probe an mich* schickt die Mail samt PDF an die eigene Adresse. *Zum
Zeitpunkt verschicken* hält die Empfängerliste fest, wendet die Sperrliste
an und plant den Versand; *Sofort verschicken* ebenso, ab der nächsten
Minute. Der automatische Abruf verschickt dann in Portionen (*Mails je
Abruf*, Vorgabe 50 je Minute). Auf der Seite des Newsletters stehen
Fortschritt und Fehler je Empfänger; Planung und Versand lassen sich
abbrechen.

**KI-Zusammenfassung.** Ist die KI-Auswertung eingeschaltet, fasst sie das
hochgeladene PDF für die Verwaltung zusammen und vergibt Schlagwörter –
wie bei den anderen Ablagen, mit Schalter *Newsletter zusammenfassen*.

**Rechte.** Sehen dürfen Leitung und Admin, per Schalter alle
Angemeldeten; anlegen, planen und verschicken nur die Leitung. Die Liste
blättert mit 50 je Seite.

## Protokoll per E-Mail als PDF

Jede Besprechung kann ihr Protokoll als PDF verschicken. Die Empfänger
kommen aus dem Kontaktmodul und werden beim Bearbeiten der Besprechung
eingetragen: einzelne **Kontakte** mit E-Mail-Adresse oder ganze
**Verteiler** – bei einem Verteiler bekommt jedes Mitglied mit Adresse das
Protokoll, auch wer später in den Verteiler kommt. Jede Person ist nur
einmal dabei, auch wenn sie in mehreren Verteilern steht.

Das PDF erzeugt OV-Multitool selbst, ohne Zusatzsoftware: Eckdaten der
Besprechung, Anwesenheit, die Tagesordnungspunkte mit Ergebnis, Status,
Verantwortlichen und Anmerkungen, die Aufgaben und die Notizen – derselbe
Inhalt wie die Druckansicht, mit Seitenzahlen. *Protokoll als PDF* auf der
Seite der Besprechung zeigt es im Browser, *PDF herunterladen* speichert es.

Verschickt wird im Block *Protokoll per E-Mail*: Betreff und Text sind
vorbelegt und lassen sich ändern, das PDF hängt an, jeder Empfänger
bekommt seine eigene Nachricht. Wann und an wen zuletzt verschickt wurde,
steht danach dort. Dafür muss der E-Mail-Versand eingerichtet sein
(*Verwaltung → E-Mail*). Verschicken geht auch vor dem Abschließen – das
PDF zeigt dann den jetzigen Stand.

## Anmerkungen zu Talking Points

Jeder Talking Point hat eine eigene Seite – erreichbar über seinen Titel im
Themenspeicher, im Archiv und in der Besprechung. Dort lässt sich über den
Punkt diskutieren: Ergänzungen, Rückfragen, Gegenvorschläge.

* Anmerkungen gehen, **solange der Punkt nicht abgeschlossen ist**. Mit einem
  abschließenden Status (besprochen, beschlossen, abgelehnt, zurückgezogen)
  wird die Diskussion zu einem lesbaren Verlauf. Vertagte Punkte bleiben offen.
* Die eigene Anmerkung lässt sich entfernen, die Leitung kann jede entfernen –
  ebenfalls nur, solange der Punkt offen ist.
* Wer den Punkt eingebracht oder schon mitdiskutiert hat, wird benachrichtigt
  (Ereignis *Neue Anmerkung zu einem Talking Point*, einzeln abschaltbar).
* In der Besprechung steht bei jedem Punkt die Zahl der Anmerkungen.
* **Im Ausdruck** erscheinen die Anmerkungen klein unter dem jeweiligen Punkt.
  *Einstellungen → Besprechungen*: nur im Protokoll (Vorgabe), in Tagesordnung
  und Protokoll oder nie; dazu, ob Name und Tag mitgedruckt werden. Oben auf
  der Druckansicht lässt es sich für den einzelnen Ausdruck umschalten.

## Themenarchiv

Der Themenspeicher hat zwei Reiter: **Offen** (noch keiner Besprechung
zugeordnet oder vertagt) und **Archiv**. Das Archiv zeigt alle Themen, die auf
einer Besprechung standen, und abgeschlossene Themen ohne Besprechung – etwa
abgelehnte. Je Thema: Besprechung und Datum (verlinkt), Status, Ergebnis,
Verantwortliche und die daraus entstandenen Aufgaben; bei vertagten Themen,
woher sie kamen und wohin sie weitergingen. Filter: Suche (auch im Ergebnis),
Status, Fachgruppe und Zeitraum.

Ein Thema ablehnen: Status **Abgelehnt** – in der Besprechung beim Ergebnis
oder direkt über *Bearbeiten* im Themenspeicher. Es verschwindet dann aus den
offenen Themen und steht im Archiv.

## Themen über Divera einreichen

1. In Divera ein Formular anlegen, z. B. „Thema für die Leitungsrunde“ mit den
   Feldern *Thema*, *Beschreibung*, *Fachgruppe*, *Priorität*, *Zeitbedarf
   (Minuten)* und *Eingereicht von*. Nur *Thema* ist wirklich nötig.
2. Unter *Verwaltung → Divera 24/7* „Formulare aus Divera abrufen“ und beim
   Formular **Als Themenformular** wählen.
3. „Formularfelder abrufen“ – die Felder werden anhand ihrer Namen
   vorgeschlagen; bei Bedarf anpassen, dann „Speichern und Vorschau“.
4. Für den automatischen Abruf den Haken *Beim automatischen Abruf
   berücksichtigen* setzen. Im Themenspeicher gibt es zusätzlich den Knopf
   **Aus Divera abrufen**, etwa kurz vor der Besprechung.

## Bearbeitungsstand an Divera zurückmelden

Je Formular lässt sich in der Feldzuordnung *Status der Einträge in Divera
setzen* einschalten. Die Einreichenden sehen dann in Divera, wie weit ihr
Eintrag ist:

| Bei uns | Status in Divera |
|---|---|
| Eintrag übernommen | Weitergeleitet |
| Wunsch im Status *freigegeben* bzw. Thema auf einer Tagesordnung | In Bearbeitung |
| Wunsch *bestellt*, beschafft oder abgelehnt bzw. Thema besprochen, beschlossen oder zurückgezogen | Abgeschlossen |

Welche Wunsch-Status als „In Bearbeitung“ und „Abgeschlossen“ gelten, steht
unter *Einstellungen → Divera 24/7* (Slugs, durch Komma getrennt);
abschließende Status zählen immer als abgeschlossen. Es geht nur vorwärts: Was
in Divera schon weiter ist, wird nicht zurückgesetzt. Der Abgleich läuft mit dem
automatischen Abruf (höchstens 25 Meldungen je Durchlauf), per Knopf *Status
jetzt abgleichen* auch sofort. Der persönliche Divera-Schlüssel braucht dafür
Bearbeitungsrechte am Formular; lehnt Divera ab, steht das im Divera-Protokoll.

Stimmt der Einreichername mit einem Benutzer überein, gilt das Thema als von
dieser Person eingebracht (sie kann es dann auch bearbeiten); sonst steht der
Name beim Thema. Nicht zugeordnete Felder landen in der Beschreibung.
* **Verwaltung** – Benutzer und Rollen (Mitglied, Leitung, Administration) sowie
  *alle* Auswahllisten, Texte und Regeln frei konfigurierbar. Das **Menü** ist
  ein Baum mit Gruppen und lässt sich umbauen (siehe *Menü*); die Seite
  **Bibliotheken und Lizenzen** nennt, was von anderen mitgeliefert wird.

## Funkgeräte

Das Modul führt die Geräte selbst – die Karten darin stehen im Kartenmodul.
Wo der Digitalfunk hinreicht, zeigt die **Funkmessung** – siehe *Funkmessung:
Feldstärke und Funkzelle auf der Karte* weiter unten.

* **Je Gerät:** Bezeichnung, Art (HRT, MRT, FRT, Meldeempfänger, Analogfunk …),
  Status, Hersteller, Modell, Seriennummer, Inventarnummer, Funkrufname,
  Standort, Beschaffung und Prüffrist.
* **Karten buchen:** Auf der Geräteseite lässt sich eine freie Karte in das
  Gerät buchen – auf Wunsch übernimmt sie dabei die Zuordnung des Geräts.
  *Entnehmen* legt sie wieder frei. Im Kartenformular steht dasselbe unter
  „Steckt in einem Funkgerät".
* **Zuordnung:** wie bei den Karten zu Fahrzeug, Fachgruppe, Person oder zum
  Ortsverband. Die Fahrzeugakte zeigt die Geräte des Fahrzeugs.
* **Gruppen** sind Lagereinheiten: Koffer, Ladeschale, Regal, der Satz im
  Fahrzeug. Ein Gerät gehört zu höchstens einer Gruppe; die Gruppenseite zeigt
  alle Geräte darin. Die Fachgruppe steht am Gerät unter „Gehört zu" – dafür
  braucht es keine Gruppe.
* **Fest verbaut:** Ein MRT im Fahrzeug oder eine Feststation liegt nie im
  Regal. Das Kennzeichen (Vorgabe aus der Art, änderbar) lässt das Gerät in
  seiner Gruppe stehen, nimmt es aber aus der Zählung „alle Geräte sind da"
  heraus. Gehört es zu einem Fahrzeug, gilt es als gesehen, sobald das
  Fahrzeug einen Standort meldet.

### „Ist am Lagerort" per QR-Code

Auf einem Gerät **oder** auf einer Gruppe lässt sich ein QR-Code erzeugen.
Wer ihn scannt, bekommt eine kleine Seite mit einem Knopf:

* am Gerät: **„Gerät ist am Lagerort"**
* an der Gruppe: **„Alle 8 Geräte sind da"** – oder *Nicht alle*, dann trägt
  man die Zahl ein. Gezählt werden nur die meldbaren Geräte, fest verbaute
  nicht.

Die Meldung geht über den **Connector** und ist im Browser verschlüsselt: Der
Server weiß, dass jemand gemeldet hat, aber weder was noch von wem. Er kennt
nur die Prüfsumme des Zugangs, ob es ein Gerät oder eine Gruppe ist und wie
viele Geräte dazugehören. Bezeichnung und Lagerort stehen im Anker der Adresse
(hinter dem `#`) und erreichen ihn nie.

In OV-Multitool steht danach je Gerät und Gruppe **zuletzt gesehen** samt Namen,
wenn er eingetragen wurde. Meldet jemand eine Gruppe **vollzählig**, gelten
alle Geräte darin als gesehen; bei einer kleineren Zahl bleibt es bei der
Gruppe – dann steht dort „6 von 8 Geräten gemeldet".

Dafür braucht der Connector die Verwendung **Funkgeräte** (*Verwaltung →
Connectoren*). Abgeholt wird im Takt des Standort-Intervalls und auf Knopfdruck.

## STAN

Die Stärke- und Ausstattungsnachweisung liegt als Dokumentenpaket im Reiter
**STAN** – für alle angemeldeten Personen lesbar, gepflegt von Leitung und
Verwaltung.

* **Paket hochladen = neue Version.** Das ganze Paket als ZIP auswählen,
  optional eine Bemerkung („Stand 10/2026"); es wird Version 1, 2, 3 …
  Die Dateien im ZIP (PDF, Office, Text, Bilder) werden ausgepackt und
  einzeln aufgelistet, Unterordner bleiben als Gruppen erhalten,
  Systemdateien (`__MACOSX`, `.DS_Store`, `Thumbs.db`) und fremde
  Dateiarten werden übergangen und gemeldet. Das ZIP selbst bleibt liegen
  und lässt sich als Ganzes wieder herunterladen.
* **Versionen bleiben.** Die höchste Nummer ist die aktuelle; ältere
  Versionen stehen als Chips daneben und lassen sich durchblättern –
  praktisch, um nachzusehen, was sich geändert hat. Eine Version lässt sich
  samt Dateien und ZIP löschen, dann ist die nächsthöhere die aktuelle.
* **Dateien nachreichen.** Einzelne PDFs, die im Paket fehlen oder sich
  geändert haben, kommen zur gezeigten Version dazu, auf Wunsch in einen
  Ordner; einzelne Dateien lassen sich auch entfernen.
* **Grenze:** STAN-Pakete haben eine eigene Grenze unter Einstellungen →
  Allgemein → „STAN-Paket höchstens … MB" (Vorgabe 1024 MB), unabhängig
  von der kleinen Upload-Grenze der Anlagen. Ausgepackt sind höchstens 500 Dateien und 4 GB je Paket
  erlaubt. Ein Paket von einigen hundert MB braucht je nach Leitung ein
  paar Minuten – das Fenster offen lassen. Die Home-Assistant-Oberfläche
  lässt nur 16 MB je Anfrage durch („Maximum request body size 16777216
  exceeded"); darum schneidet der Browser große Dateien in Stücke von 8 MB
  und die Anwendung setzt sie zusammen – mit Fortschrittsanzeige. Ohne
  JavaScript bleibt der normale Upload, der dann über die Oberfläche bei
  16 MB endet. Auch direkt über den Port des Add-ons läuft der Upload in
  Stücken; eine einzelne Anfrage ist bewusst auf 48 MB begrenzt.
* **Fragen an die STAN (Chat).** Unter der Suche lässt sich die STAN in
  eigenen Worten befragen: „Wie viele Notstromaggregate hat die Fachgruppe
  N?" Die Frage erscheint sofort als Sprechblase, drei pulsierende Punkte
  zeigen, dass das Modell arbeitet; ein zweiter Klick währenddessen geht ins
  Leere, und dieselbe Frage kurz hintereinander bekommt die vorhandene
  Antwort statt einer zweiten Anfrage. Welche Dateien zur Frage passen,
  entscheidet die **Bedeutungssuche** (siehe unten) zusammen mit der
  Stichwortsuche: Wortstämme („Aggregate" findet „Aggregat"), Kürzel wie
  „TZ" oder „FK" nur als ganzes Wort, Wortpaare wie „ZTr TZ" und Treffer im
  Dateinamen zählen besonders stark. Die Dateien gehen dem Textmodell in
  Ollama – **ganz, wenn sie ins Kontextfenster passen**, sonst als die
  passenden Absätze oder als Auszüge um die Treffer; wie viel
  hineinpasst, steht unter *Einstellungen → KI-Auswertung → Kontextfenster je
  Anfrage* (Vorgabe 8192 Token, etwa 20.000 Zeichen; 16384 oder 32768 geben
  mehrere ganze Dokumente, brauchen aber mehr Arbeitsspeicher und ein Modell,
  das so viel kann). Die Antwort nennt die Quellen als [1], [2] …, darunter
  stehen die Dateien als Links mit dem Vermerk „vollständig", „Absätze"
  oder „Auszüge";
  was dort nicht steht, soll das Modell nicht erfinden. Der Verlauf bleibt
  in der Sitzung und fließt in die nächsten Fragen ein, „Verlauf leeren"
  setzt ihn zurück. Ohne JavaScript läuft derselbe Chat über das Formular. Gesucht wird in der
  gezeigten Version oder mit dem Haken „alle Versionen" überall. Braucht
  den KI-Hauptschalter, „STAN-Dokumente auswerten" und den Schalter „Fragen
  an die STAN" (Einstellungen → KI-Auswertung); ohne Ollama im eigenen Netz
  gibt es die Karte nicht. Wie alles in der KI-Auswertung: ohne Gewähr, im
  Zweifel in die genannte Datei schauen.
* **Bedeutungssuche.** Mit einem Embedding-Modell in Ollama (Einstellung
  *Embedding-Modell für die Bedeutungssuche*, Vorgabe `nomic-embed-text`,
  einmal `ollama pull nomic-embed-text`; mehrsprachig genauer ist `bge-m3`)
  teilt der minütliche Abruf jede Datei in Absätze von etwa 1.200 Zeichen
  und holt je Absatz einen Vektor. Eine Frage bekommt denselben Vektor, die
  Absätze, die ihr am nächsten liegen, sind die Treffer – auch wenn dort
  „Mobilfunk-Teilnehmerkarte" statt „SIM-Karte" steht. Die Chat-Karte zeigt,
  wie viele Absätze eingelesen sind; nach dem Einschalten dauert das je nach
  Paket ein paar Stunden, weil der Abruf 32 Absätze je Minute holt. Ist das
  Modell nicht da, steht die Meldung von Ollama auf der Karte und der Chat
  arbeitet mit Stichwörtern weiter. Leer gelassen bleibt alles bei der
  Stichwortsuche. Wird der Text einer Datei neu gelesen, werden ihre Absätze
  neu angelegt.
* **Volltext vollständig.** Der minütliche Abruf liest den Text jeder Datei
  (PDF über pdftotext, Office, Text) ganz in die Datenbank – ohne Deckel,
  der früher bei 300.000 Zeichen lag; schon gekürzte Texte werden nach dem
  Update einmal neu gelesen. Nur gescannte PDFs ohne Textebene bleiben
  leer, dafür braucht es das Vision-Modell.
* **Durchsuchbar.** Das Suchfeld oben auf der STAN-Seite findet Dateien
  nach Name und Ordner, nach dem Inhalt (der minütliche Abruf liest PDFs
  über pdftotext, Office- und Textdateien ein und trägt den Volltext nach –
  solange das läuft, steht ein Hinweis) und, wenn die KI-Auswertung
  eingeschaltet ist, nach Zusammenfassung und Schlagwörtern. Gesucht wird
  in der gezeigten Version, mit Haken „alle Versionen" überall. Jeder
  Treffer zeigt, wo er gefunden wurde (Name, Text oder KI) und einen
  Ausschnitt um die Fundstelle.
* **KI-Katalog.** Ist die KI-Auswertung eingeschaltet (Schalter „STAN-Dokumente
  auswerten"), bekommt jedes Dokument im Paket eine Zusammenfassung und
  Schlagwörter – wie die Dateien der Fahrzeugakte –, sichtbar unter der
  Datei und in der allgemeinen Dateisuche. Bilder nur mit Vision-Modell.
* PDFs und Bilder öffnen im Browser, alles andere wird heruntergeladen.
  Die Ablage liegt unter `uploads/stan`, die Sicherung nimmt sie mit.

## THW-Kontakte

Ein eigener Menüpunkt für die Dienststellen, mit denen der Ortsverband zu
tun hat, und für die Funktionspostfächer – sichtbar für alle, gepflegt von
Leitung und Administration.

* **Dienststellen** als Baum: THW-Leitung › Landesverband › Regionalstelle
  › Ortsverbände, dazu sonstige Dienststellen (Logistikzentrum,
  Ausbildungszentrum). Je Dienststelle Kürzel, Anschrift, Telefon, E-Mail
  und Website, alles anklickbar; der „+" am Eintrag legt eine Dienststelle
  darunter an, „✉+" ein Postfach dazu.
* **Funktionspostfächer und zentrale Rufnummern**: Bezeichnung (Einsatz,
  Verwaltung, Ausbildung, Zentrale), E-Mail-Adresse und/oder Rufnummer –
  eines von beiden muss da sein –, wofür es da ist, Dienststelle und die
  Erreichbarkeit als zwei Haken – **offizielles Netz** (Internet) und
  **Behördennetz**. Rufnummern werden international gespeichert und sind
  am Handy mit einem Tipp wählbar. Alles steht in der Tabelle und als Chips
  (✉ oder ☎) an der Dienststelle; die Suche findet auch Rufnummern.
* **Ansprechpartner:** Kontakte aus dem Kontaktmodul – etwa der
  Ortsbeauftragte von OV Neckarsulm – lassen sich einer Dienststelle
  zuordnen, in beide Richtungen: im Formular der Dienststelle unter
  „Ansprechpartner aus dem Kontaktmodul" oder im Kontakt unter
  „THW-Dienststellen". Die Übersicht zeigt sie als Chips an der
  Dienststelle, die Kontaktliste die Dienststellen am Kontakt. Das sehen
  nur Personen, die Kontakte sehen dürfen.
* **Termine:** Im Terminformular lassen sich unter „THW-Dienststellen"
  beteiligte Dienststellen anhängen – in oder mit welchem Ortsverband, mit
  welcher Regionalstelle der Termin stattfindet, auch mehrere. Kalender und
  Startseite zeigen sie mit ⛑ am Eintrag.
* **Suche** über Dienststellen (Name, Kürzel, Ort, PLZ, E-Mail) und
  Postfächer (Name, Adresse, Zweck, Dienststelle); im Baum bleiben die
  Vorfahren eines Treffers stehen, damit der Pfad erkennbar ist.

## Kalender

Ein Klick auf einen Termin öffnet zuerst die **Terminseite**: eine ruhige
Zusammenfassung mit Wann, Wo, Für wen und nur den Abschnitten, an denen
wirklich etwas hängt – Fahrzeuge, Aufträge, THW-Dienststellen, Kontakte,
Dateien, Besprechungen. „Drucken / PDF" öffnet eine Druckfassung auf A4,
„Bearbeiten" führt zum vollständigen Formular. Nach dem Speichern landet
man wieder auf der Terminseite. **Navigation starten** schickt das Ziel
ans Navi des Handys: die GPS-Koordinaten des ersten Platzes mit Lage,
sonst den freien Ort als Adresse, sonst die Anschrift der ersten
THW-Dienststelle – über Google Maps, Apple Karten oder die Karten-App
unter Android.

Ein Termin gilt für ein Ziel (Ortsverband, Fachgruppe, Funktion, Person)
und kann unter „Weitere Fachgruppen" für **mehrere Fachgruppen** zugleich
gelten – sie alle sehen ihn in ihrem Kalender, der Eintrag nennt sie
(„Fachgruppe Bergung + Logistik, Jugend"). Die Leitung darf jede
Fachgruppe dazunehmen, Mitglieder ihre eigene. Jeder Termin kann
**Fahrzeuge** haben (Haken im Formular, wer die Fahrzeuge sehen darf), **mehrere Standorte** aus den Stell- und Lagerplätzen (Gute
Stube, Küche und Schulungsraum zugleich) und einen **freien Ort**
(„Übungsgelände Neckarwiese"); alles steht zusammen am Eintrag. Dasselbe
gilt für Veranstaltungen. Die Seite eines Platzes in der Standortübersicht
zeigt unter „Belegung", welche Termine und Veranstaltungen dort in den
nächsten 60 Tagen stattfinden. Im Terminformular – auch beim Anlegen – lassen sich
unter „Dateien" **Anhänge** mitgeben – Einladung, Programm, Anfahrtsskizze
als PDF, Bild oder erlaubter Dokumenttyp; sie werden beim Eintragen bzw.
Speichern abgelegt, Bilder verkleinert und ohne Aufnahmeort. Vorhandene
Dateien stehen als Liste mit Mülleimer darüber. Öffnen darf sie, wer den
Termin sieht; anhängen und entfernen, wer ihn bearbeiten darf. Unter
„Kontakte" hängen Ansprechpartner, Referenten oder Gäste aus dem
Kontaktmodul am Termin – mit Telefon und E-Mail zum direkten Anrufen; das
sehen nur Personen, die Kontakte sehen dürfen. Alle Auswahllisten
(Plätze, Fahrzeuge, Aufträge, Fachgruppen, Kontakte) haben ein Suchfeld:
Tippen blendet aus, was nicht passt, bei genau einem Treffer ist er schon
gewählt, Eingabetaste fügt ihn hinzu. **Werkstatttermine:** Ein Termin
kann Instandsetzungsaufträge betreffen (Auswahl im Abschnitt Fahrzeuge,
offene Aufträge je Fahrzeug); die Auftragsseite zeigt unter
„Werkstatttermine" alle verknüpften Termine – vorbei oder geplant – und
„+ Termin" legt einen neuen mit Fahrzeug, Auftrag und Werkstatt als Ort
vorbelegt an. Kalender, Startseite und Fahrzeugakte nennen den Auftrag
am Termin (🔧). Die Fahrzeugakte zeigt unter „Termine mit diesem Fahrzeug" die
nächsten zwölf Monate mit Knopf „+ Termin", der das Fahrzeug gleich
anhakt. Die Startseite zeigt oben „Nächste zwei Wochen" als Kalenderraster und
darunter „Fahrzeuge diese Woche verplant" als Karten mit Bild: je Fahrzeug
seine Termine von Montag bis Sonntag, mit Sprung in Akte und Termin.
Steckt ein Fahrzeug zur selben Zeit in zwei Terminen, ist das eine
**Doppelbuchung**: die Karte und die betroffenen Termine sind rot, oben
steht eine Warnung. Im Terminformular werden Plätze und Fahrzeuge über ein
Dropdown mit „+ Hinzufügen" gewählt; die gewählten stehen als Liste mit
Mülleimer darüber. Die Fahrzeuge sind im Dropdown in drei Gruppen (Autos
und LKW, Anhänger, Geräte – nach der Fahrzeugart); wer zur gewählten Zeit
schon in einem anderen Termin steckt, trägt ein ⚠ mit dem Namen des
Termins und steht orange in der Liste. Hinzufügen geht trotzdem, beim
Speichern warnt die Seite. Ohne JavaScript genügt es, im Dropdown zu
wählen und zu speichern.

Ein Monat auf einen Blick oder die nächsten 60 Tage als Liste – mit allem,
was im Ortsverband ein Datum hat. Die Quellen lassen sich oben einzeln ein-
und ausblenden:

* **Eigene Termine:** Jede Person legt Termine **für sich**, für die **eigene
  Fachgruppe** und für die **eigenen Funktionen** an (abschaltbar in den
  Einstellungen); die Leitung auch für den ganzen **Ortsverband** und für
  andere. Ein Termin hat Datum, Uhrzeit oder „ganztägig", optional ein Ende
  (auch mehrtägig), Ort, Beschreibung und Farbe. Sichtbar ist er für die, für
  die er gilt – und für die Leitung. Ein Klick auf eine Tageszahl legt einen
  Termin an diesem Tag an.
* **Aus den Modulen:** Besprechungen, Veranstaltungen und Einsätze (in der
  Farbe ihrer Art, ein mehrtägiger Einsatz an jedem seiner Tage), fällige
  Aufgaben aus dem eigenen Bereich, Fristen (HU, SP, UVV der
  Fahrzeuge, Prüfungen der Funkgeräte, Vertragsenden der SIM-Karten) und der
  Stichtag des Jahresbudgets. Nichts davon wird kopiert – ein Klick führt
  zum Vorgang.
* **Feiertage:** Die gesetzlichen Feiertage des Bundeslands (*Verwaltung →
  Kalender*) werden gerechnet, auch für kommende Jahre, und markieren den Tag
  wie ein Wochenende.
* **Kalender aus Home Assistant:** Unter *Verwaltung → Kalender* stehen alle
  Kalender, die Home Assistant kennt – lokale Kalender, CalDAV, Google,
  Schulferien-Integrationen. Ausgewählte werden im eingestellten Takt geholt
  (30 Tage zurück, ein Jahr voraus) und erscheinen für alle; ohne Home
  Assistant lassen sich Entitäten auch von Hand eintragen.
* **In Besprechungen mitnehmen:** Eine geplante Besprechung zeigt die
  Termine der nächsten Wochen (Einstellung, Vorgabe sechs). Ausgewählte
  kommen als Punkt „Termin: … (Datum)" auf die Tagesordnung – mit Quelle und
  Ort in der Beschreibung –, werden besprochen und stehen im Protokoll.
* **Bezüge am Tagesordnungspunkt:** Jedes Thema kann auf **Termine**,
  **Veranstaltungen**, **Fahrzeuge** und **Funkgeräte** verweisen (Abschnitt
  „Bezüge" im Formular, mehrere je Art). Sie erscheinen als Kennzeichen am
  Punkt, auf der Themenseite und als Zeile im Protokoll; umgekehrt zeigen
  Fahrzeugakte, Gerät, Termin und Veranstaltung unter „In Besprechungen",
  wo sie besprochen wurden – mit Datum, Status und Ergebnis. Eine verknüpfte
  Veranstaltung bringt ihren **Kurzbericht** mit: Wann und wo, Budgettopf,
  geplante und gebuchte Kosten und die Verpflegungskalkulation (Personen,
  Mahlzeiten, Summe) – in der Tagesordnung, auf der Themenseite und im
  gedruckten Protokoll.
* **Budgetübersicht als Tagesordnungspunkt:** „+ Budgetübersicht" in der
  Tagesordnung (oder der Bezug „Budget" am Thema) erklärt in ganzen Sätzen,
  wie viel Geld da war (Zuweisung, eingegangene und zugesagte Einnahmen),
  wie viel ausgegeben ist und was übrig bleibt – dazu **wofür das Geld
  ausgegeben wurde** und **woher die Einnahmen kamen**, je mit prozentualen
  Anteilen, die vorab verteilten Töpfe und der letzte Tag für Ausgaben. So,
  dass es auch Gäste ohne Vorwissen verstehen. Der Stand wird beim Aufruf
  gerechnet; im Protokoll steht er als Text.
* Die Startseite zeigt die nächsten Termine der kommenden 14 Tage.

### Kalender-Abo (ICS) für Home Assistant, Outlook und das Handy

Der Kalender des OV lässt sich abonnieren, in die andere Richtung als der
Import: Unter *Verwaltung → Kalender → Kalender-Abo* erzeugt „Abo
einschalten" ein Token, daraus wird die Adresse `…/ics.php?token=…`. In
Home Assistant kommt sie in die eingebaute Integration **Remote Calendar**
(Einstellungen → Integrationen → Hinzufügen → Remote Calendar); daraus wird
eine normale Kalender-Entität fürs Dashboard, für Automatisierungen und
Benachrichtigungen, alle 15 Minuten neu geholt. Dieselbe Adresse nehmen
Outlook, Google Kalender, Thunderbird und das Handy als Abonnement. Home
Assistant muss das Add-on dafür über seinen Port erreichen, nicht über
Ingress; die Basisadresse unter *Einstellungen → Home Assistant → „Adresse
der Anwendung"* macht aus dem Pfad die fertige Adresse.

**Was hinausgeht**, stellt die Verwaltung ein: Termine für OV, Fachgruppen
und Funktionen, Veranstaltungen, Besprechungen, auf Wunsch Fahrzeugfristen
(HU, SP, UVV) als ganztägige Einträge und Beschreibungen. Persönliche
Termine (Ziel Person), Gästelisten, Tagesordnungen und Namen gehen nie
hinaus; ohne den Haken „Beschreibungen" nur Titel, Zeit und Ort. Mit
`&fachgruppe=ID` am Ende liefert die Adresse nur OV, Funktionen und diese
Gruppe – für den Kalender einer einzelnen Fachgruppe. Das Fenster reicht 30
Tage zurück und ein Jahr voraus, ganztägige Einträge stehen als Datum, alles
andere in UTC, damit jedes Gerät die Uhrzeit richtig zeigt.

**Sicherheit:** Die Adresse ist ohne Anmeldung erreichbar, darum gilt das
Token als Schlüssel – nur an Geräte und Konten geben, denen man das
anvertraut, und bei Verdacht unter *Verwaltung → Kalender* erneuern; das
alte gilt dann sofort nicht mehr, „Abo abschalten" nimmt den Feed ganz
weg. Das Token hat 64 Zeichen aus dem Zufallsgenerator, ein Vergleich läuft
in konstanter Zeit, nach zehn Fehlversuchen von einer Adresse ist sie so
lange gesperrt wie bei der Anmeldung (Vorgabe 15 Minuten), und falsche wie
fehlende Token bekommen dieselbe Antwort. Der Abruf nimmt nur GET an, legt
keine Sitzung und kein Cookie an, wird nicht zwischengespeichert und
schließt Suchmaschinen aus. Die Verwaltung zeigt, wann und von welcher
Adresse zuletzt abgerufen wurde. Jeder Eintrag trägt eine Kennung mit der
Vorsilbe `ovb-`; der Import aus Home Assistant überspringt solche Einträge,
damit der eigene Kalender nicht als Kopie zurückkommt. Nicht zu ändern ist,
dass die Adresse mitsamt Token in den Zugriffsprotokollen des Webservers
steht – wer die Protokolle lesen kann, kann auch den Kalender lesen.

## Verbrauch: Strom, Gas und Wasser

Die Zählerstände auf der Zählerseite stehen seitenweise, 50 je Seite, neueste
zuerst – bei stündlichen Ständen aus Home Assistant wären es sonst Tausende
Zeilen. Unter der Tabelle wird geblättert.

Das Modul führt Zähler und ihre Stände und rechnet daraus Verbrauch und Kosten.

* **Zähler:** Art (Strom, Gas, Wasser), Name, Zählernummer, Standort, Einheit
  des Zählers. Für Gas zusätzlich eine **Umrechnung** m³ → kWh (Brennwert ×
  Zustandszahl, meist rund 10), wenn der Tarif je kWh gilt.
* **Rolle je Zähler:** Ein **Hauptzähler** misst den Bezug vom Versorger.
  Ein **Unterzähler** misst einen Teil davon (Stockwerk, Halle) – er hat
  keine eigenen Kosten und zählt nicht doppelt; die Zählerseite des
  Hauptzählers zeigt die Aufteilung mit Anteilen und dem nicht zugeordneten
  Rest. Jede Zeile nennt den **Zeitraum**, den der Unterzähler abdeckt.
  Beginnt er später oder endet er früher als der Hauptzähler (mehr als
  sieben Tage), warnt die Seite: Anteil am Jahr und „nicht zugeordnet"
  sind dann nicht vergleichbar, weil der Rest Verbrauch aus Zeiten ohne
  Unterzähler enthält. Stattdessen zeigt sie **„im eigenen Zeitraum"** –
  den Anteil am Hauptzähler in genau den Tagen, die der Unterzähler
  abdeckt. Für eine **Solaranlage** gibt es die Rollen **Erzeugung** (was der
  Wechselrichter liefert) und **Einspeisung** (was ins Netz zurückgeht,
  Zählwerk 2.8.0). Daraus rechnet die Übersicht: Eigenverbrauch = Erzeugung
  − Einspeisung, Gesamtverbrauch = Bezug + Eigenverbrauch, Autarkie =
  Eigenverbrauch / Gesamtverbrauch. Mit einem Tarif der Art
  **Einspeisevergütung** wird der Erlös ausgewiesen und von den Kosten
  abgezogen.
* **Kosten je Bereich** (Knopf auf der Verbrauchsseite): Verbrauch und
  Kosten entlang der Stell- und Lagerplätze. Jeder Zähler ist für einen
  Bereich zuständig – der Hauptzähler für das Gebäude, Unterzähler für
  Stockwerke oder Hallen. Die Tabelle zeigt je Bereich Strom, Gas und
  Wasser mit Kosten, darunter „davon in Teilbereichen gemessen" und „nicht
  weiter aufgeteilt", dazu den Anteil am Hauptzähler. Unterzähler kosten
  den Arbeitspreis ihres Hauptzählers, der Grundpreis bleibt beim
  Hauptzähler. Zähler ohne Bereich stehen gesondert, damit man sie zuordnen
  kann. Die Standortübersicht zeigt je Platz dieselben Zahlen, bei Plätzen
  ohne eigenen Zähler die des Gebäudes.
* **Auffälligkeiten:** Die Übersicht warnt, wenn ein Zähler in den letzten
  sieben Tagen je Tag mehr als das Eineinhalbfache (einstellbar) der bis zu
  acht Wochen davor verbraucht hat – das geht schon mit 14 Tagen Vergleich,
  also auch bei neuen Zählern – und bei Wasser, wenn zwischen 1 und 5 Uhr in
  jeder Stunde etwas lief (das braucht stündliche Stände, etwa aus Home
  Assistant). Beides geht auch als Meldung an die Leitung, dazu die
  Erinnerung „Zähler bitte ablesen" für Handzähler ohne frischen Stand.
* **Quelle je Zähler:**
  * **Home Assistant** – eine Entität aus der Liste wählen (Sensoren mit
    Energie-, Gas- oder Wassereinheit) oder die Kennung eintippen. Der Abruf
    über `cron.php` liest den Stand alle *n* Minuten (Vorgabe 60, mindestens
    5); gespeichert wird nur, was sich geändert hat. Ein
    Faktor rechnet um, wenn der Sensor etwa Wh statt kWh liefert. Der Sensor
    muss einen **Zählerstand** liefern, keinen Momentanwert.
  * **Von Hand** – am Bildschirm (Übersicht oder Zählerseite) oder per
    **QR-Code am Zähler**: Wer ihn scannt, tippt den Stand ein – ohne
    Anmeldung, verschlüsselt über den Connector (Verwendung *Zähler*).
  * **Von Hand mit Impulszähler** – für Zähler mit Impulsgeber, etwa einem
    Reed-Kontakt am Wasserzähler, der je Liter einen Impuls an Home
    Assistant gibt. Der Sensor kennt den Zählerstand nicht (er zählt ab
    seinem Einbau bei null), zählt aber auf den Liter genau. Deshalb bleibt
    die Quelle „von Hand", der Sensor wird am Zähler als **Impulszähler**
    mit **Faktor** eingetragen (Liter → m³: 0,001). Jede Ablesung von Hand
    oder per QR-Code speichert den Sensorwert dieses Zeitpunkts und wird so
    zum **Eichpunkt**; der Abruf rechnet danach im HA-Takt *Stand =
    abgelesener Stand + Zuwachs des Sensors × Faktor* und trägt das als
    Zwischenstand mit der Quelle *Impulszähler* ein. Gerechnet wird immer
    vom letzten Eichpunkt aus, nicht von Zwischenstand zu Zwischenstand, so
    addieren sich keine Rundungen. Fängt der Sensor neu bei null an
    (Stromausfall, Neustart), geht es vom letzten Zwischenstand weiter, bis
    die nächste Ablesung neu eicht. Eine nachgetragene Ablesung (älter als
    eine Stunde) holt sich den Sensorwert aus der Geschichte von Home
    Assistant; war Home Assistant beim Eintragen nicht erreichbar, trägt der
    nächste Abruf den Eichpunkt nach. Die Ständetabelle zeigt den Sensorwert
    je Stand, die Zählerseite hat den Knopf „Jetzt den Impulszähler lesen".
    In der Entitätenliste stehen dafür auch Sensoren mit der state_class
    `total_increasing`, auch ohne Einheit.
* **Rechnung:** Zwischen zwei Ablesungen wird der Verbrauch gleichmäßig auf
  die Tage verteilt; so entstehen Monatswerte auch aus unregelmäßigen
  Ablesungen. Ein Rücklauf (Zählerwechsel) zählt nicht als Verbrauch.
* **Tarife** je Art mit Zeitraum von–bis, Arbeitspreis je Einheit und
  Grundpreis je Monat. Für jeden Monat gilt der Tarif, der am 15. gültig ist.
  Kosten = Arbeitspreis × Verbrauch (nach Umrechnung) + Grundpreis anteilig.
* **Übersicht:** je Zähler letzter Stand, Verbrauch in 30 Tagen und im Jahr,
  Kosten; je Art die Jahressumme. Zähler ohne Stand seit über 35 Tagen werden
  angemahnt. CSV-Export aller Stände.
* **Berichte** zum Drucken und für Präsentationen: der **Jahresbericht**
  (Knopf in der Übersicht) mit Kennzahlen je Art, Monatsbalken für Jahr und
  Vorjahr und einer Tabelle aller Zähler; der **Bericht je Zähler** (Knopf
  auf der Zählerseite) mit Verbrauch, Vorjahr, Kosten, Tagesdurchschnitt,
  stärkstem Monat, der Monatstabelle und dem **Verbrauchsprofil**: der
  Durchschnitt je Wochentag und je Tagesstunde, dazu der stärkste Wochentag,
  die stärksten Stunden am Tag und die stärksten Zeiten in der Woche. Das
  Profil steht auch auf der Zählerseite. Eine Tageskurve entsteht erst mit
  stündlichen Ständen (Home Assistant), ein Wochenprofil ab einem Stand je
  Tag und erst, wenn jeder Wochentag einmal vorkam – vorher stehen die
  fehlenden Tage als „–" und die Seite sagt, welche noch fehlen; bei
  selteneren Ablesungen sagt sie das ebenfalls dazu. Im laufenden Jahr wird das Vorjahr
  bis zum selben Tag verglichen. Beide Seiten drucken sich sauber auf A4 –
  „Drucken / PDF" nutzt den Browserdruck.
* **Rechte:** Sehen nur Leitung und Administration, per Einstellung alle
  Mitglieder; wer sieht, darf auch Stände eintragen (abschaltbar).

## SIM-Karten

Wer im Ortsverband Karten für Router, Tablets und Diensthandys verwaltet,
kennt den Zettel im Schrank. Das Modul führt sie stattdessen sauber:

* **Zwei Kartenwelten:** **Mobilfunk** mit Rufnummer, ICCID und Vertrag –
  oder **TETRA-Sicherheitskarte** mit **ISSI** und **OPTA** statt Rufnummer.
  Die Auswahl steht oben im Formular; danach richten sich die Felder.
* **Angaben je Karte:** Rufnummer (international geschrieben wie im
  Kontaktmodul) beziehungsweise ISSI und OPTA, Kartennummer, Art, Status,
  Gerät („steckt in"), und – wenn vorhanden – Vertrag sowie PIN und PUK.
* **Vertrag nur, wenn es einen gibt:** Der Haken *Diese Karte hat einen
  Vertrag* blendet Anbieter, Tarif, Datenvolumen, Kosten und Laufzeit ein.
  Ohne Haken bleiben sie weg – TETRA-Karten und Karten aus dem Bestand des
  Landesverbands haben meist keinen eigenen Vertrag. Dasselbe gilt für
  *PIN und PUK hier hinterlegen*: ohne Haken werden beide Felder beim
  Speichern geleert.
* **Zuordnung:** zu einem **Fahrzeug**, einer **Fachgruppe**, einer **Person**
  oder – ohne feste Zuordnung – zum Ortsverband. Die Fahrzeugakte zeigt die
  Karten des Fahrzeugs gleich mit; von dort lässt sich eine neue Karte mit
  bereits gesetztem Fahrzeug anlegen.
* **Arten und Status** stehen unter *Verwaltung → Auswahllisten*
  (SIM-Kartenarten, Status (SIM-Karten)) und lassen sich erweitern,
  umbenennen und einfärben. Mitgeliefert: Datenkarte, Telefon,
  Fahrzeugrouter, Tablet, Telemetrie (M2M), Reservekarte sowie für den Funk
  TETRA HRT, MRT, FRT und Reservekarte – und die Status Im Einsatz, Reserve,
  Gesperrt, Gekündigt.
* **Vertragsende:** Karten, deren Vertrag in den nächsten 60 Tagen (Vorgabe,
  einstellbar) ausläuft oder schon abgelaufen ist, stehen oben in der
  Zählung und farbig in der Liste.
* **PIN und PUK** sieht nur die Leitung, und auch dort verdeckt – ein Klick
  auf *PIN* blendet den Wert ein. Ob alle Mitglieder die Karten überhaupt
  sehen, steht in den Einstellungen (Vorgabe: nein).
* **CSV** mit allen Angaben einschließlich PIN und PUK – nur für die Leitung.

Eine Rufnummer und eine ISSI können jeweils nur einmal vergeben werden; wer eine Karte ausmustert,
nimmt sie aus dem Bestand, statt sie zu löschen – dann bleibt sie zum
Nachschlagen erhalten.

## Unterkunft

Das Modul **Unterkunft** sammelt alles, was am und im Gebäude zu tun ist,
und hängt die Module zusammen, die es dazu schon gibt.

* **Offene Punkte** – Mängel und Aufgaben in einer Liste: was, wo, wie
  dringend, wer kümmert sich, bis wann, seit wann offen. Filter nach
  Zustand, Art, Status, Dringlichkeit und Ort (ein Platz samt allem
  darunter); oben stehen die Kennzahlen – offen, überfällig, ohne
  Zuständigkeit, ältester Punkt.
* **Melden** – „+ Mangel melden" oder „+ Aufgabe": Titel, Beschreibung,
  Dringlichkeit und der Platz aus den Stell- und Lagerplätzen, dazu
  Freitext für das Genaue. Alle Mitglieder dürfen melden und eigene offene
  Meldungen ändern (einstellbar); Zuständigkeit, Frist, Firma und Status
  setzt die Leitung.
* **Verfolgen** – jeder Punkt hat eine eigene Seite mit **Verlauf**: jede
  Meldung, jeder Statuswechsel und jede Notiz mit Zeit und Person. Status
  kommen aus der Auswahlliste *Status (Unterkunft)* – mitgeliefert:
  Gemeldet, In Arbeit, Firma beauftragt, Wartet, Erledigt, Abgelehnt – und
  lassen sich unter *Verwaltung → Auswahllisten* anpassen. Ein
  abschließender Status trägt das Erledigt-Datum ein.
* **Defekte aus Divera** – unter *Verwaltung → Divera 24/7* ein Formular
  „Als Defektformular" übernehmen und die Felder zuordnen (Was ist defekt,
  Beschreibung, Ort, Dringlichkeit, Gemeldet von). Jeder Eintrag wird ein
  Mangel; der Ort wird mit den Plätzen abgeglichen („Küche" findet den Raum
  Küche, „Halle 1 Tor 3" den Pfad), was nicht passt, bleibt als Freitext
  stehen und erscheint unter „ohne zugeordneten Platz". Mit automatischem
  Abruf kommen neue Meldungen von selbst; mit der Status-Rückmeldung sieht
  der Melder in Divera *Weitergeleitet*, *In Bearbeitung* (in Arbeit,
  beauftragt, wartet) und *Abgeschlossen* – nur vorwärts, wie bei Wünschen
  und Themen. Nicht zugeordnete Felder landen in der Beschreibung.
* **Räume und Lagerflächen** – die Gebäude, Hallen und Höfe aus den Stell-
  und Lagerplätzen mit dem, was darunter liegt, und der Zahl offener Punkte
  je Gebäude; ein Klick führt zum Platz oder zu seinen Punkten. Umgekehrt
  zeigt jede Platzseite „Offene Punkte" und „+ Mangel hier".
* **Gebäudekosten** – die Auswertung der Objektkonten aus dem Budget für
  das Haushaltsjahr: Ausgaben, Anteil, Einnahmen je Konto. Sichtbar für
  alle, die die Buchungen sehen dürfen.
* **Zähler** – Verbrauch und Kosten des Jahres je Art, dazu jeder Zähler
  mit Ort, letztem Stand und Ablesedatum; Zähler ohne frischen Stand fallen
  auf. Sichtbar für alle, die den Verbrauch sehen dürfen.

## Dateiablage

Das Modul **Dateiablage** zeigt alle Dokumente des Ortsverbands in einem
Baum aus Kategorien: links der Baum, rechts die gewählte Kategorie mit
ihren Unterkategorien und Dokumenten. Auf schmalen Bildschirmen steht der
Baum unter dem Inhalt.

* **Eigene Kategorien** (📁) – die Leitung legt sie mit „+ Kategorie" an
  und schachtelt sie mit „+ Unterkategorie" beliebig tief, etwa
  *Verwaltung › Verträge › Miete*. „Bearbeiten" ändert Namen und
  Beschreibung und hängt die Kategorie um – Unterkategorien und Dokumente
  wandern mit. Löschen geht nur leer. Mit dem Haken **Nur Leitung** bleibt
  eine Kategorie samt allem darunter für alle anderen verborgen (👁): im
  Baum, in der Suche und beim Abruf der Datei.
* **Kategorien der Module** (🔒) – jede Dateiablage, die es schon gibt,
  hängt als gesperrte Kategorie im Baum und wird von selbst aktuell
  gehalten:
  *Fahrzeuge* mit je einer Unterkategorie für jedes Fahrzeug (außer Dienst
  gestellte nur, solange Dateien daran hängen), *Veranstaltungen*,
  *Kalender* und *Wünsch dir was* nach Jahr und Eintrag, *Standorte* als
  Baum der Plätze mit Bildern, *STAN* je Version mit den Ordnern des
  Pakets, *Newsletter* mit den PDFs, *Budget* je Haushaltsjahr mit
  *Ausgaben* und *Einnahmen* – darin die Belege, jeder mit seiner Buchung
  (siehe „Belege zu Ausgaben und Einnahmen"), *Karten* mit den Gruppen
  der Symbolbibliothek. Die Namen kommen aus den
  Einstellungen der Module. Gesperrt heißt: umbenennen, umhängen, ablegen
  und entfernen geht nur im Modul – „Im Modul öffnen" führt dorthin.
  Sichtbar ist eine solche Kategorie nur für die, die das Modul sehen
  dürfen; Termine nur, wenn man sie auch im Kalender sieht.
* **Ablegen** – in einer eigenen Kategorie „Dokument ablegen": mehrere
  Dateien auf einmal, Bezeichnung freiwillig (sonst der Dateiname).
  Erlaubt sind dieselben Dateiarten wie an Fahrzeugen und
  Veranstaltungen; Fotos werden ohne Aufnahmeort neu gespeichert und
  bekommen ein Vorschaubild. Unter jedem eigenen Dokument steht
  „Umbenennen, verschieben, entfernen".
* **KI und Schlagwörter** – jedes abgelegte Dokument geht in die
  KI-Auswertung (Schalter *Dokumente der Dateiablage auswerten*) und
  bekommt eine Zusammenfassung und Schlagwörter. Beides lässt sich am
  Dokument nachbessern; ist die KI ausgeschaltet, trägt man die
  Schlagwörter unter „Schlagwörter von Hand" ein. Das gilt auch für die
  Dateien der Module, soweit man sie dort bearbeiten darf.
* **Suchen** – das Suchfeld findet über alle Kategorien hinweg: im Namen
  (Bezeichnung, Dateiname, bei der STAN auch der Ordner) und in den
  Schlagwörtern und Zusammenfassungen. Ein Klick auf ein Schlagwort sucht
  danach; auf der Übersicht stehen die häufigsten.

**Wer darf was:** Sehen dürfen die Ablage alle Mitglieder
(*Alle Mitglieder dürfen die Dateiablage sehen*, abschaltbar). Ablegen
darf die Leitung; mit *Alle Mitglieder dürfen Dokumente ablegen* auch alle
anderen – sie können dann die eigenen Dokumente umbenennen, verschieben
und entfernen. Kategorien pflegt immer die Leitung.

Die Dokumente der eigenen Kategorien liegen im Ordner `ablage` der
Dateiablage auf der Platte und gehören zur Sicherung.

## Karten

Das Modul **Karten** zeigt Kartenausschnitte auf OpenStreetMap, auf die
sich eigene Symbole setzen lassen – das Gelände der Unterkunft, ein
Übungsgebiet, eine Einsatzstelle.

* **Karte anlegen** – „+ Karte": Name, Beschreibung, Mittelpunkt und Zoom.
  Vorbelegt ist die Unterkunft, wenn sie unter *Stell- und Lagerplätze*
  Koordinaten hat, sonst die Mitte Deutschlands. Einfacher als Zahlen: die
  Karte zurechtschieben und **Ausschnitt merken** drücken – so öffnet sie
  ab dann.
* **Bewegen** – ziehen verschiebt, Mausrad, Doppelklick oder + und −
  zoomen, zwei Finger am Handy auch; ⌂ springt zum gemerkten Ausschnitt
  zurück.
* **Symbol setzen** – **Rechtsklick** auf die Stelle öffnet die Auswahl
  aus der Bibliothek, nach Gruppen geordnet und ab neun Symbolen mit
  Suchfeld. Am Handy lange auf die Stelle drücken; „+ Symbol" über der
  Karte öffnet die Auswahl für die Kartenmitte. Ein gesetztes Symbol lässt
  sich **ziehen**; ein **Klick** darauf öffnet Beschriftung, Stärke,
  Abschnitt, Symbol, Größe (12 bis 400 Pixel) und Drehung, dort auch
  „Löschen". Gespeichert wird sofort.
* **Stärke je Einheit** – jedes gesetzte Symbol ist eine Einheit. Ihre
  Stärke wird eingetragen, wie sie gemeldet wird: **Führer/Unterführer/
  Helfer**, etwa „1/2/9“; eine einzelne Zahl zählt als Helfer, die Summe
  rechnet die Anwendung („1/2/9/12“). Sie steht unter dem Symbol auf der
  Karte.
* **Neben der Karte** – oben die **Gesamtstärke** aller Einheiten der
  Karte, darunter die **Abschnitte** (Einsatzabschnitte, Unterabschnitte)
  mit Teilstärke und ihren Einheiten; was keinem Abschnitt zugeordnet ist,
  steht unter „Ohne Abschnitt". „+ Abschnitt" legt einen an, ✎ benennt ihn
  um, × löscht ihn – seine Einheiten bleiben und stehen dann ohne
  Abschnitt. „+ Einheit" in einem Abschnitt öffnet die Symbolauswahl für
  die Kartenmitte und danach gleich die Bearbeitung; mit dem Haken *nur in
  die Liste* entsteht die Einheit **ohne Stelle auf der Karte** – für
  Kräfte im Anmarsch oder in Bereitstellung. Sie zählt zur Stärke, „In die
  Kartenmitte" setzt sie später auf die Karte, „Von der Karte nehmen" holt
  eine gesetzte Einheit zurück in die Liste. Ein Klick auf den Namen
  springt zur Einheit auf der Karte. Am Handy steht die Leiste unter der
  Karte. Die Fahrzeuge zählen nicht zur Stärke – sie sind Fahrzeuge, keine
  Einheiten.
* **Vollbild** – „⛶ Vollbild" über der Karte oder der Knopf ⛶ am Kartenrand
  legt Karte und Stärke-Leiste auf den ganzen Bildschirm, etwa für den
  Monitor im Führungsraum; eingeblendete Fahrzeuge erneuern sich dort
  weiter. Esc oder derselbe Knopf beendet es. Hat der Browser keine
  Vollbild-Schnittstelle (etwa am iPhone), legt sich die Ansicht über die
  Seite.
* **Änderungen kommen überall an** – eine offene Karte holt Einheiten und
  Abschnitte **alle 15 Sekunden** neu (einstellbar von 5 bis 600 unter
  *Einstellungen → Karten*). Was jemand am Laptop setzt, ändert oder
  löscht, erscheint damit auf dem Monitor im Führungsraum und in dessen
  Stärke-Leiste, ohne die Seite neu zu laden. Was man gerade selbst zieht
  oder in der Tafel bearbeitet, bleibt unberührt und wird erst nach dem
  Loslassen beziehungsweise Schließen angeglichen. Unter der Gesamtstärke
  steht der Stand mit Uhrzeit; schlägt ein Abruf fehl, bleibt alles stehen
  und die Karte versucht es weiter. Im Hintergrund ruht der Abruf.
  Eine Einheit, die so neu auf der Karte erscheint, **ploppt auf** – mit
  kurzem Ton, solange **„🔔 Ton"** über der Karte an ist. Der Browser gibt
  Ton erst nach einem Klick auf der Seite frei; auf dem Monitor genügt es,
  den Schalter einmal anzuklicken (die Stellung merkt sich der Browser je
  Karte). Eine anderswo **versetzte Einheit gleitet** an ihre neue Stelle.
  Der Ton entsteht im Browser, es wird keine Datei geladen.
* **Symbole** – die Bibliothek gilt für alle Karten. Hochladen lassen sich
  **SVG** (bleibt in jeder Größe scharf) und Bilder (PNG, JPG, WebP, GIF;
  sie werden auf 1024 Pixel begrenzt), mehrere auf einmal, mit Gruppe und
  Name. Ein Symbol lässt sich nur löschen, wenn es auf keiner Karte mehr
  sitzt und keinem Fahrzeug zugeordnet ist; „Ganze Gruppe löschen" räumt
  eine Gruppe in einem Schritt ab.
* **Symbole von GitHub holen** – die Anwendung bringt keine Zeichen mit
  und lädt nichts von selbst. Über *Symbole → Von GitHub holen* nennt die
  Leitung ein öffentliches Repository (etwa
  `jonas-koeritz/Taktische-Zeichen`), sieht dessen Lizenz und die Pakete –
  die ZIP-Anhänge des neuesten Release und den Quelltext des Hauptzweigs –,
  bestätigt die Lizenz und holt ein Paket auf den Server. Danach zeigt die
  Seite die Ordner des Pakets mit der Zahl ihrer SVG und Bilder; was
  angekreuzt ist, wird übernommen: je Ordner eine Gruppe, der Dateiname
  wird der Name. Quelle und Lizenz stehen danach an jedem Symbol. Ob ihr
  die Zeichen verwenden dürft, regelt die Lizenz des Repositorys – das
  prüft ihr, nicht die Anwendung. Gesprochen wird nur mit GitHub; das
  Paket darf höchstens 300 MB groß sein, wird nie entpackt und nach dem
  Übernehmen oder Verwerfen gelöscht. Ein zweiter Durchgang legt nichts
  doppelt an.
* **Taktisches Zeichen je Fahrzeug** – im Formular des Fahrzeugs lässt
  sich ein Symbol der Bibliothek als taktisches Zeichen wählen. Es steht
  dann in der Fahrzeugliste, an der Fahrzeugakte und auf den Karten an der
  Position des Fahrzeugs.
* **Fahrzeuge** – der Schalter über der Karte blendet alle Fahrzeuge im
  Dienst ein, die eine Position gemeldet haben: mit ihrem taktischen
  Zeichen – ohne Zeichen als Punkt – und dem Funkrufnamen
  (sonst Bezeichnung), beim Überfahren mit Alter und Quelle der Meldung
  (Divera, QR-Code im Fahrzeug, von Hand). Positionen, die älter als ein
  Tag sind, stehen blasser da. Solange der Schalter an ist, **erneuert die
  Karte die Positionen von selbst** – alle 30 Sekunden, einstellbar von 10
  bis 600 unter *Einstellungen → Karten*. Die Fahrzeuge bleiben dabei
  stehen und gleiten an ihre neue Stelle; neue kommen hinzu, außer Dienst
  gestellte verschwinden. Ruht die Seite im Hintergrund, ruht auch der
  Abruf – beim Zurückkommen wird sofort geholt. Über der Karte steht der
  Stand mit Uhrzeit. Frischer als die Quelle wird die Karte nicht: Aus
  Divera kommen Positionen im Takt des Funkstatus-Abrufs (Vorgabe alle
  2 Minuten, *Einstellungen → Divera 24/7*). Der Browser merkt sich die
  Stellung je Karte, der Haken im Formular der Karte ist nur die Vorgabe.
  **Ein- und ausblenden kann die Fahrzeuge jeder, der die Karten sieht** –
  auch wenn das Fahrzeugmodul für Mitglieder abgeschaltet ist. Mit Zugang
  zum Fahrzeugmodul öffnet ein Klick auf das Fahrzeug seine Seite; ohne
  ist es kein Verweis.
* **Fahrzeug von Hand setzen** – meldet sich ein Fahrzeug **5 Minuten
  nicht per GPS** (als GPS gelten der Abruf bei Divera und der QR-Code im
  Fahrzeug; einstellbar, 0 = jederzeit), lässt es sich auf der Karte
  **ziehen** – zu erkennen am gestrichelten Rand des Namens. Die neue
  Stelle wird am Fahrzeug gespeichert (Quelle „von Hand", mit Eintrag im
  Journal) und gilt damit überall: an der Fahrzeugakte, auf allen Karten,
  in Home Assistant. „+ Fahrzeug" über der Karte setzt ein Fahrzeug, das
  noch gar keine Position hat, in die Kartenmitte. Solange ein Fahrzeug
  sich selbst meldet, bleibt es fest. Setzen darf, wer an der Fahrzeugakte
  den Standort setzen darf. Eine von Hand gesetzte Position bleibt stehen,
  bis das Fahrzeug sich wieder meldet: Ein QR-Code-Scan ersetzt sie
  sofort; Divera ersetzt sie, sobald Divera eine **neue** Position nennt –
  Diveras alter Stand überschreibt sie nicht (spätestens nach der
  Schutzzeit unter *Einstellungen → Divera 24/7*).
* **Dateiablage** – die Symbole stehen dort unter *Karten*, je Gruppe eine
  Unterkategorie. Sie sind Piktogramme, keine Dokumente, und laufen nicht
  durch die KI-Auswertung.

**Wer darf was:** Sehen dürfen die Karten alle Mitglieder (abschaltbar) –
samt den Fahrzeugen, die sich dort jeder selbst ein- und ausblendet.
Karten anlegen, den Ausschnitt merken und die Symbolbibliothek pflegen
kann die Leitung. Symbole setzen, versetzen und löschen sowie Stärke und
Abschnitte pflegen darf die Leitung; mit *Alle Mitglieder dürfen Symbole
setzen* auch alle anderen.

**SVG und Sicherheit:** Eine SVG kann Skript enthalten. Deshalb wird jede
beim Hochladen geprüft und abgelehnt, sobald sie Skript, Ereignis-Attribute
(onload, onclick), eingebettete Seiten, eigene Entitäten oder Verweise auf
etwas außerhalb der Datei enthält – die Meldung nennt den Grund. Aus
Inkscape hilft „Speichern unter → Normales SVG" bzw. „Optimiertes SVG".
Ausgeliefert werden Symbole zusätzlich mit einer Regel, die dem Browser
jedes Skript und jedes Nachladen verbietet, und eingebunden nur als Bild.

**Kacheln und Datenschutz:** Die Kartenbilder lädt der Browser jedes
Betrachters direkt vom Kachelserver – in der Vorgabe von den Servern von
OpenStreetMap. Diese sehen dabei die Adresse des Betrachters, den
angefragten Ausschnitt und die Herkunft der Seite (nur Rechnername, keinen
Pfad); Symbole und Fahrzeugpositionen bleiben im Haus. Wer das nicht will
oder die Karte stark nutzt, trägt unter *Einstellungen → Karten* einen
eigenen Kachelserver ein (Platzhalter `{z}`, `{x}`, `{y}`, auf Wunsch
`{s}`); die Quellenangabe unten rechts ist ebenfalls einstellbar und bei
OpenStreetMap Pflicht. Die Server von OpenStreetMap sind für gelegentliche
Nutzung gedacht, nicht für Dauerlast.

### Protokoll und Einsatzzeiten

Jede Karte führt ein Protokoll (Knopf **Protokoll** über der Karte). Es hält
fest,

* wann eine **Einheit** gesetzt, versetzt oder gelöscht wurde,
* wann ein **Fahrzeug** von Hand gezogen wurde,

jeweils mit Uhrzeit, Person, der Stelle davor und danach und der Strecke
dazwischen (Luftlinie). Größe, Drehung und Beschriftung ändern schreibt
nichts hinein.

Daraus rechnet die Seite die **Einsatzzeiten**: Die Zeit einer Einheit läuft
vom Setzen bis zum Löschen – oder bis jetzt, solange sie steht; wer wieder
gesetzt wird, sammelt weiter. „Bewegt" zählt, wie oft und wie weit versetzt
wurde. Das ist nicht die gefahrene Strecke – die **Kilometer je Fahrzeug**
stehen beim Einsatz.

Ein Fahrzeug kommt ins Protokoll, sobald es auf dieser Karte gezogen wird.
Fahrzeuge, die ihre Position selbst melden (Divera, QR-Code), zieht niemand:
Für sie gibt es unter den Einsatzzeiten **„Fahrzeug in den Einsatz nehmen"**;
**„Einsatz beendet"** beendet die Zeit eines Fahrzeugs. Das Protokoll lässt
sich als **CSV** herunterladen. Es bleibt bestehen, auch wenn die Einheit
längst von der Karte ist; mit der Karte wird es gelöscht.

### In den Einsatz speichern

Wer Einsätze erfassen darf, findet unter der Karte **„Lage in den Einsatz
speichern"**: Einsatz wählen (vorbelegt ist der, zu dem die Karte gehört),
**„Als PDF speichern"**. Das PDF zeigt den Ausschnitt, wie er gerade zu
sehen ist – Kacheln, Einheiten mit Beschriftung und Stärke, eingeblendete
Fahrzeuge –, darunter die Stärke nach Abschnitten, die Einsatzzeiten und das
Protokoll. Es wird im Browser gesetzt und auf dem Server am Einsatz abgelegt
(Dateiablage › Einsätze). Gibt ein eigener Kachelserver seine Bilder nicht
zum Auslesen frei, entsteht das PDF ohne Kartenbild.

## Technisches Material

Neben den Fahrzeugen führt der Ortsverband hier, was er sonst an Technik hat:
**Geräte** wie Pumpen und Aggregate und **Material in Mengen** wie Sandsäcke
oder das Einsatzgerüstsystem. Das Modul steht im Menü unter *Technik*. Sehen
kann es jeder Angemeldete, pflegen die **OV-Leitung**.

**Arten und Eigenschaften.** Was es gibt, legt die Leitung unter *Arten und
Eigenschaften* fest. Jede Art hat ihre eigenen Eigenschaften – eine Pumpe eine
Förderleistung und einen Schlauchanschluss, ein Sandsack eine Füllung. Sie
stehen als Text an der Art, eine Zeile je Eigenschaft:

```
foerderleistung|Förderleistung (l/min)|number
antrieb|Antrieb|text
geprueft|geprüft am|date
ex|Ex-geschützt|bool
```

Vorn der **Schlüssel** (ein kurzes Wort ohne Leerzeichen, unter dem der Wert
gespeichert wird), dann die **Beschriftung**, dann der **Typ**: `text`,
`textarea` (mehrere Zeilen), `number`, `bool` (Haken) oder `date`. Fehlt der
Typ, ist es Text. Die Beschriftung lässt sich jederzeit ändern; wer den
Schlüssel ändert, verliert die schon eingetragenen Werte dieser Eigenschaft.
Zum Anfang sind sechzehn Arten angelegt, die sich ändern und löschen lassen:
Pumpe, Sandsäcke, Einsatzgerüstsystem, Stromerzeuger, Anbaugerät (für
Radlader, Bagger, Ladekran), Boot, Arbeitskorb, Hubwagen, Hochdruckreiniger,
Schüttmulde, Betonbearbeitung, Motorkettensäge, Wassersauger, Zelt, Feldbett
und Rasentraktor – jede mit Eigenschaften, die zu ihr passen (ein
Stromerzeuger hat kVA, Tankinhalt und Laufzeit, ein Zelt Grundfläche und
Plätze). Eine gelöschte Art kommt mit einem Update nicht wieder.

**Ein Eintrag.** Bezeichnung, Inventar- oder Seriennummer, Hersteller und
Modell, **Menge und Einheit** (für Material in Mengen: 500 Stück, 40 m – bei
einem einzelnen Gerät bleibt die Menge leer), Fachgruppe, **Lagerort** aus den
Stell- und Lagerplätzen, Notiz – und darunter die Eigenschaften der gewählten
Art. Die Art steht ganz oben im Formular; ein Wechsel lädt es mit den
Eigenschaften der neuen Art neu, deshalb zuerst die Art wählen. *Im Bestand*
aus heißt ausgemustert oder verbraucht: Der Eintrag bleibt zum Nachschlagen.

**Auf einem Fahrzeug.** *Verlastet auf Fahrzeug* ordnet den Eintrag einem
Fahrzeug zu. Er steht dann auch in der Fahrzeugakte im Abschnitt *Technisches
Material*; von dort legt *+ Material* einen neuen Eintrag an, bei dem das
Fahrzeug schon gewählt ist. Der Lagerort bleibt daneben bestehen – er ist der
Platz in der Unterkunft. Wird das Fahrzeug gelöscht, bleibt das Material und
steht danach auf keinem Fahrzeug.

**An der Stein.APP.** Ist der Abgleich mit der Stein.APP eingeschaltet, lässt
sich ein Eintrag mit einem **Eintrag der Stein.APP** verknüpfen – etwa ein
Stromerzeuger oder ein Anhänger voll Material, der dort als eigenes Fahrzeug
geführt wird. Zur Wahl stehen die Einträge, die noch zu keinem Fahrzeug und
keinem Material gehören. Der Abgleich führt Namen und Status am Material mit
(in der Liste als *Stein.APP: …*) und behandelt den Eintrag nicht mehr als
Fahrzeug: Er wird keinem Fahrzeug zugeordnet, nicht als Fahrzeugakte angelegt
und steht unter *Verwaltung → Stein.APP* nicht mehr als offen. Geschrieben
wird in die Stein.APP dabei nichts. Wird die Verknüpfung gelöst oder das
Material gelöscht, steht der Eintrag wieder zur Wahl.

**Ausstattungskatalog.** Der Haken *In den Ausstattungskatalog für die
Fachberater aufnehmen* steht am Material und ebenso an jedem Fahrzeug. Er ist
vorerst nur ein Merkmal: Er legt fest, was später im Katalog erscheinen soll.
Den Katalog selbst gibt es noch nicht – er entsteht, sobald seine Vorlage
vorliegt.

**Die Liste** ist nach Arten geordnet und zeigt je Eintrag die ausgefüllten
Eigenschaften. Gefiltert wird nach Art, Fachgruppe und Bestand; die Suche
geht über Bezeichnung, Nummer, Hersteller, Modell und Notiz.

Wird eine Art gelöscht, bleibt ihr Material und steht danach unter *Ohne Art*.

## Tankkarten

Tankkarten gehören zum Fuhrpark wie SIM-Karten zu den Routern – und seit es
E-Fahrzeuge gibt, auch die **Ladekarten**. Das Modul führt beide:

* **Angaben je Karte:** Anbieter (DKV, UTA, Shell, Aral, TotalEnergies, EnBW
  mobility+, ein Ladenetz … – die Liste steht unter *Verwaltung →
  Auswahllisten* und lässt sich erweitern), Kartennummer, Kundennummer,
  Status, Gültig bis, Ausgabedatum, Notiz.
* **Schaltet frei:** *Kraftstoff*, *Laden (E-Fahrzeug)* oder *beides*. Der
  Filter „Laden" findet auch Karten, die beides können.
* **Zuordnung zu Fahrzeugen** in beide Richtungen: eine Karte für mehrere
  Fahrzeuge (die DKV-Karte für den ganzen Zug) oder mehrere Karten für
  eines (Tank- und Ladekarte am Hybrid). Die Auswahl geht mit Dropdown und
  „+ Hinzufügen" wie bei Terminen. Dazu *Liegt bei* (Mitglied) und
  *Aufbewahrung* als Freitext – Handschuhfach, Schlüsselkasten.
* **PIN** nur, wenn der Haken gesetzt ist; sie sieht allein die Leitung, in
  der Liste verdeckt, ein Klick blendet sie ein. Ohne Haken wird das Feld
  beim Speichern geleert.
* **Verbleib:** *im Bestand*, *Gesperrt*, *Zurückgegeben* oder *Abgelaufen*,
  mit Datum („seit"; leer heißt heute). Bei *Gesperrt* ist ein **Grund**
  Pflicht – verloren, gestohlen, Missbrauch. Alles außer „im Bestand" nimmt
  die Karte aus den Listen; die Fahrzeugakte zeigt gesperrte Karten trotzdem
  mit rotem Hinweis, damit niemand damit losfährt.
* **Ablauf:** Karten, die in den nächsten 60 Tagen (Vorgabe, einstellbar)
  ablaufen oder schon abgelaufen sind, stehen oben in der Zählung und farbig
  in der Liste.
* **Fahrzeugakte:** Die Karten des Fahrzeugs stehen in einem eigenen
  Abschnitt; von dort lässt sich eine neue Karte mit bereits gesetztem
  Fahrzeug anlegen. Beim Erfassen einer Tankung wird die Karte mit
  gespeichert.
* **Sichtbarkeit:** Vorgabe nur Leitung; die Einstellung „Alle Mitglieder
  dürfen Tankkarten sehen" öffnet die Liste ohne PIN. **CSV** mit allen
  Angaben einschließlich PIN – nur für die Leitung.
* **Import aus CSV** („Importieren" in der Liste): aus der Kartenübersicht
  des Anbieters oder der bisherigen Excel-Liste, in drei Schritten wie beim
  Kontakt-Import – hochladen, Spalten zuordnen (die Namen werden erkannt,
  deutsch wie englisch), Vorschau, importieren. Pflicht ist nur die
  Kartennummer; der Anbieter kommt aus der Datei oder als Vorgabe, unbekannte
  Anbieter lassen sich auf Wunsch in der Auswahlliste anlegen. **Fahrzeuge**
  stehen als Kennzeichen oder Bezeichnung in einer Zelle, mehrere mit Komma,
  und werden wie beim Stein.APP-Abgleich erkannt (Schreibweise egal); „Liegt
  bei" über den Namen des Mitglieds, Daten in deutscher oder ISO-Schreibweise
  oder als „06/2027" wie auf der Karte. Vorhanden ist eine Karte bei gleichem
  Anbieter und gleicher Nummer – überspringen oder überschreiben; doppelte
  Zeilen in der Datei werden übersprungen. Eine Vorlage zum Ausfüllen gibt es
  auf der Importseite.

## Impressum und Datenschutz auf dem Connector

Die offenen Seiten des Connectors (Standort melden, Einladung, Lagerort,
Zählerstand, Startseite) zeigen unten Betreiber, Impressum und Datenschutz.
Gepflegt wird das unter *Verwaltung → Einstellungen → Connector*: der Name
des Betreibers und zwei Adressen, etwa die Impressums- und Datenschutzseite
der Vereins-Website. Beim Speichern gehen die Angaben signiert an alle
gekoppelten Connectoren; ein gerade nicht erreichbarer bekommt sie beim
nächsten Abruf. Solange nichts eingetragen ist, bleibt die Fußzeile leer.

## Wenn der Connector nicht antwortet

Jeder Aufruf eines Connectors, der fehlschlägt, wird als Störung gemerkt –
mit Zeitpunkt und Grund, zu sehen unter *Verwaltung → Connectoren*. Dauert
sie länger als die Karenz (*Einstellungen → Connector*, Vorgabe 15 Minuten),
geht eine Meldung an die Leitung, einmal je Ausfall; antwortet der Connector
wieder, kommt eine zweite Meldung mit der Dauer. Home Assistant sieht die
Zahl gestörter Connectoren als Diagnose-Entität.

## Ist der Connector sauber?

Ein Connector steht auf einem öffentlichen Webserver – der einzige Teil, der
nicht hinter Home Assistant liegt. Deshalb prüft OV-Multitool ihn:
*Verwaltung → Connectoren → Connector → Connector prüfen*, und ohne Zutun
einmal täglich mit dem Abruf (abschaltbar unter *Einstellungen → Fahrzeuge*).

* **Maßstab:** OV-Multitool bringt die Prüfsummen (SHA-256) aller Dateien der
  Connector-Fassung mit, die es kennt. Der Connector meldet signiert, was bei
  ihm liegt. Verglichen wird: geändert, fehlt, fremd.
* **Über das Netz:** Die Skripte, die Besucher im Browser ausführen
  (`assets/*.js`), holt OV-Multitool zusätzlich selbst ab und vergleicht sie.
  Ein manipulierter Server kann in der Selbstprüfung lügen – nicht aber
  darüber, was er tatsächlich ausliefert. Dazu Stichproben: Ist `daten/`
  erreichbar, nimmt `?p=zustand` unsignierte Anfragen an, fehlen
  Sicherheitskopfzeilen oder HSTS?
* **Selbstprüfung dort:** Ausführbares in `daten/`, eine Ablage im
  Dokumentenverzeichnis, beschreibbare Programmdateien, `display_errors`.
* **Ergebnis:** *sauber*, *Hinweise* oder *ALARM*, mit jedem Befund im
  Klartext. Bei Alarm geht eine Nachricht an die Leitung (Ereignis
  *Connector-Prüfung schlägt an*), und die Seite sagt, was zu tun ist:
  Dateien ersetzen, `daten/` durchsehen, neu koppeln, QR-Codes neu erzeugen.

Beste Vorsorge: Der Webserver darf `public/` und `src/` des Connectors nicht
beschreiben, nur `daten/`. Dann kann eine Lücke keine Datei dort ablegen –
und die Prüfung sagt, ob das so eingerichtet ist.

## Einsätze

Das Modul hält fest, was der Ortsverband gefahren ist – als Grundlage für
die Einsatzabrechnung und für den Überblick, was ein Einsatz gekostet und
eingebracht hat. Erfassen darf die **OV-Leitung**; unter *Einstellungen →
Einsätze* lässt sich einstellen, ob alle Mitglieder Einsätze sehen und ob
sie selbst erfassen dürfen. Löschen bleibt bei der Leitung.

**Der Einsatz.** Titel oder Einsatzstichwort, **Einsatznummer**, Art, Stand,
Anforderer / Kostenträger, Einsatzort, Fachgruppe, Lage und Auftrag. Als
Nummer ist beim Anlegen die nächste freie des Jahres vorgeschlagen
(`2026-014`); sie lässt sich überschreiben, etwa mit der Nummer der
Leitstelle. Die **Arten** (Einsatz, Technische Hilfeleistung, Amtshilfe,
Absicherung, Fachberatung …) stehen unter *Verwaltung → Auswahllisten →
Einsatzarten*.

| Stand | Bedeutung |
|---|---|
| Läuft | der Einsatz ist noch nicht beendet – steht in der Liste oben |
| Beendet – Abrechnung offen | zurück in der Unterkunft, die Abrechnung fehlt noch |
| Abgerechnet | die Einsatzabrechnung ist eingereicht |
| Abgeschlossen | das Geld ist da, der Vorgang ist erledigt |

**Mehrere Tage, mehrere Fachgruppen.** Ein Einsatz besteht aus Zeilen. Eine
Zeile ist die Einsatzzeit **einer Einheit an einem Tag**:

* **Datum**, **von** und **bis**. Liegt das Ende nicht nach dem Beginn,
  endet die Schicht am Folgetag (22:00 bis 06:00 sind acht Stunden). Ohne
  Uhrzeit zählt der Tag als Einsatztag, aber ohne Stunden; ohne Ende läuft
  die Schicht noch.
* **Stärke**, geschrieben wie gemeldet: Führer/Unterführer/Helfer, etwa
  `1/2/9` – eine einzelne Zahl zählt als Helfer, eine vierte Zahl (die
  Summe) wird neu gerechnet.
* **Fachgruppe** – wer im Einsatz war.
* **Fahrzeuge** – beliebig viele je Zeile, an jedem die **gefahrenen
  Kilometer** und die **Betriebsstunden** (beides freiwillig, eines genügt –
  ein Aggregat, eine Pumpe oder ein Radlader hat nur Stunden). Wer eines
  davon einträgt, hat das Fahrzeug gewählt.
* **Tätigkeit** in einem Satz.

**Mehrere Fachgruppen am selben Tag sind mehrere Zeilen** – jede mit ihren
eigenen Uhrzeiten, ihrer Stärke und ihren Fahrzeugen: die Bergungsgruppe von
08:00 bis 18:00 mit dem GKW, die Fachgruppe N von 10:00 bis 16:00 mit dem
MLW. **„+ Weitere Fachgruppe am selben Tag"** kopiert die letzte Zeile auf
denselben Tag, **„+ Folgetag"** auf den nächsten – bei einem Einsatz über
eine Woche bleibt so nur, die Abweichungen zu ändern; Kilometer und
Betriebsstunden beginnen je Zeile neu. Leere Zeilen werden beim Speichern übergangen.

**Fremde Kräfte.** Einheiten anderer Organisationen – Feuerwehr,
Rettungsdienst, ein anderer Ortsverband – stehen in einem eigenen Block
darunter: je Tag und Einheit eine Zeile mit **Datum**, **von**, **bis**, der
**Einheit** als Freitext und ihrer **Stärke**. Sie zählen nicht in die
Helferstunden des Ortsverbands. Eine Zeile zählt erst, wenn Einheit, Zeit
oder Stärke drinstehen – ein Datum oder ein Zeichen allein wird übergangen;
fehlt zu einer Einheit das Datum, gilt der erste Einsatztag. Wer der Zeile ein **Zeichen** aus der
Symbolbibliothek der Karten gibt, findet die Einheit auf jeder Karte dieses
Einsatzes rechts neben der Karte unter *Fremde Kräfte aus dem Einsatz*: **ein
Klick setzt sie** mit Namen und Stärke in die Kartenmitte, von dort lässt sie
sich an ihre Stelle ziehen. Ohne Zeichen fragt die Karte beim Klick nach
einem. Steht eine Einheit mit diesem Namen schon auf der Karte, verschwindet
sie aus der Auswahl.

Aus den Zeilen rechnet die Seite:

* **Einsatztage** – die verschiedenen Kalendertage,
* **Einsatzstunden** – die Summe der Dauern aller Zeilen,
* **Helferstunden** – je Zeile Dauer mal Gesamtstärke, zusammengezählt,
* **je Fachgruppe** Tage, Stunden und Helferstunden,
* **je Fahrzeug** Tage, Einsatzzeit, gefahrene Kilometer und Betriebsstunden.

Beginn und Ende des Einsatzes ergeben sich aus dem ersten und dem letzten
Tag; damit steht er auch im **Kalender** (Quelle *Einsätze*) an jedem seiner
Tage.

**Einsatzauftrag (Fb Fü 3).** „+ Einsatzauftrag" öffnet eine Maske mit allen
Feldern des Vordrucks – Lage (1a bis 1c), Auftrag, Durchführung (3a bis 3c),
Logistik (4a bis 4g), Führung und Verbindung – und daneben die **Vorschau**
als PDF. Absender (der Ortsverband), Einsatz, die nächste laufende Nummer,
Ort und Datum und die Unterschrift sind vorbelegt; die Lage des Einsatzes
steht in 1a. In den Textfeldern gilt `**fett**` und `*kursiv*`, Zeilen mit
`|` am Anfang werden zur Tabelle; „Übung" setzt das Wasserzeichen ÜBUNG auf
jede Seite. Die Schrift wählt der Satz selbst, damit der Auftrag möglichst
auf eine Seite passt.

**„Als PDF am Einsatz speichern"** legt den Auftrag auf dem Server ab – er
steht dann unter *Einsatzaufträge und Dokumente* und in der **Dateiablage**
unter *Einsätze › Jahr › Einsatz*. „Nur herunterladen" legt nichts ab. Ein
gespeicherter Auftrag bleibt, wie er ist; „Als Vorlage" beginnt den nächsten
mit denselben Texten, neuer Nummer und leerem Empfänger. Gesetzt wird der
Vordruck im Browser von der Bibliothek *einsatzauftrag* (siehe
*Bibliotheken und Lizenzen*); das THW-Zeichen ist nicht enthalten.

**Vorlagen mit Namen.** Unter der Maske stehen zwei weitere Knöpfe:
**„Als Vorlage für diesen Einsatz speichern"** und **„Als globale Vorlage
speichern"**. Beide merken sich die Texte der Maske unter einem Namen – ohne
PDF, ohne laufende Nummer, ohne Ort und Datum und ohne Absendevermerk. Die
Vorlage für den Einsatz steht bei jedem weiteren Auftrag dieses Einsatzes
zur Auswahl, die globale bei jedem Einsatz und jeder Veranstaltung; sie
merkt sich deshalb auch keinen Einsatz und keine Unterschrift. Gespeicherte
Vorlagen stehen oben auf der Seite: *Übernehmen* beginnt den Auftrag mit
ihren Texten, der Papierkorb löscht sie. Ein Name, den es an derselben
Stelle schon gibt, wird überschrieben. An einer Veranstaltung heißen die
Knöpfe entsprechend „für diese Veranstaltung".

**Aus einer Veranstaltung.** Wird aus einer Übung oder Bereitstellung ein
Einsatz, legt **„In Einsatz umwandeln"** auf der Seite der Veranstaltung ihn
an: Titel, Ort, Beschreibung und Fachgruppe, je Kalendertag eine Zeile, die
Fahrzeuge der Veranstaltung und die Teilnehmerzahl als Stärke. Bei einem
einzelnen Tag kommen Beginn und Ende mit; über mehrere Tage bleiben die
Uhrzeiten leer – wann an welchem Tag gearbeitet wurde, weiß die
Veranstaltung nicht. Danach öffnet sich der Einsatz zum Nachtragen. Die
Buchungen der Veranstaltung hängen dann auch am Einsatz, ihre
Einsatzaufträge kommen als Kopie mit. Die Veranstaltung bleibt bestehen;
beide Seiten verweisen aufeinander.

**Dokumente.** Lagemeldungen, Anforderungen und Fotos lassen sich am Einsatz
hochladen. Sie liegen in derselben Ablage wie die Einsatzaufträge und die
Lagekarten aus dem Kartenmodul.

**Karten.** Eine Karte gehört zu einem Einsatz, wenn er beim Bearbeiten der
Karte gewählt ist (oder die Karte über „+ Karte zum Einsatz" angelegt wird).
Sie steht dann auf der Seite des Einsatzes, mit Verweis auf ihr Protokoll
und die Einsatzzeiten. Von der Karte aus legt **„Als PDF speichern"** die
Lage als Lagekarte am Einsatz ab – siehe *Karten*.

**Ausgaben und Einnahmen.** Gebucht wird im Budget – jede Buchung kann zu
einem Einsatz gehören (Feld *Gehört zu Einsatz*). Am schnellsten geht es von
der Seite des Einsatzes aus: **„+ Ausgabe"** und **„+ Einnahme"** öffnen das
Buchungsformular mit dem Bezug und der Einsatznummer; bei einer Einnahme
stehen außerdem der Anforderer als Auftraggeber, die Kategorie
„Einsatzkostenerstattung" und der Stand „erwartet" schon da. Nach dem
Speichern geht es zurück zum Einsatz.

Der Einsatz listet seine Buchungen mit Stand und zeigt **Ausgaben, Einnahmen
und das Ergebnis**: Einnahmen minus Ausgaben, als **Gewinn** grün, als
**Verlust** rot, mit Vorzeichen. Gezählt wird wie im Budget: bezahlt und
gebucht. Daneben steht, was noch aussteht – geplante Ausgaben und Einnahmen,
die erwartet, abgerechnet, gestellt oder zugesagt sind – und das Ergebnis,
wenn alles eingeht. Unter der Buchungsliste zeigen **Kuchendiagramme** die
Anteile: Ausgaben und Einnahmen zueinander (Ausstehendes in hellerer Farbe)
sowie Ausgaben und Einnahmen **nach Kategorie**, sobald es mehr als eine
gibt – in den Farben der Budgetkategorien. In der Einsatzliste trägt jeder
Einsatz mit Buchungen sein Ergebnis als Abzeichen. Das gilt auch über den Jahreswechsel: Die Erstattung, die erst im
Folgejahr kommt, hängt am selben Einsatz. Wer die Buchungen im Budget nicht
sehen darf, sieht auch am Einsatz kein Geld.

Wird ein Einsatz gelöscht, gehen Zeilen, Fahrzeugzuordnung und Dokumente
mit; seine Buchungen bleiben im Budget stehen, seine Karten bleiben
bestehen – beide verlieren nur den Bezug.

## Veranstaltungen und Einladungen

Anlegen und ändern darf die **OV-Leitung**; ob alle Mitglieder Veranstaltungen
sehen, steht unter *Einstellungen → Veranstaltungen*.

### Einsatzauftrag und Umwandeln in einen Einsatz

Zu einer Veranstaltung lässt sich ein **Einsatzauftrag (Fb Fü 3)** schreiben
– etwa für eine Übung: „+ Einsatzauftrag" öffnet die Maske mit Vorschau,
vorbelegt mit Titel, Ort, Absender, der nächsten laufenden Nummer und dem
Datum; bei der Art *Übung* ist das Wasserzeichen „ÜBUNG" vorgewählt.
**„Als PDF an der Veranstaltung speichern"** legt ihn bei den Dateien ab,
gekennzeichnet als Einsatzauftrag; „Als Vorlage" beginnt den nächsten mit
denselben Texten. Mehr zur Maske im Abschnitt *Einsätze*.

**„In Einsatz umwandeln"** macht aus der Veranstaltung einen Einsatz, ohne
sie zu verändern – siehe *Einsätze › Aus einer Veranstaltung*. Den Knopf
sieht, wer Veranstaltungen pflegen und Einsätze erfassen darf; danach steht
dort „Zum Einsatz".

### Fahrzeuge

Jede Veranstaltung kann Fahrzeuge brauchen – den MTW für die Fahrt, den
Anhänger mit dem Zelt, das Boot. Im Formular steht dieselbe Auswahl wie am
Termin: Fahrzeug wählen, „+", Mülleimer zum Entfernen; Boote bringen ihren
Anhänger automatisch mit. Ein ⚠ warnt, wenn ein Fahrzeug zu der Zeit schon
in einem Termin oder einer anderen Veranstaltung steckt; speichern geht
trotzdem, die Seite meldet dann die Doppelbuchung. Die Fahrzeugakte zeigt
Veranstaltungen unter „Termine und Veranstaltungen mit diesem Fahrzeug", die
Startseite zählt sie bei den in der Woche verplanten Fahrzeugen mit, und
auch Termine warnen vor Fahrzeugen, die eine Veranstaltung belegt.

### Gästeliste

Eingeladen wird aus dem Kontaktmodul: einzeln über die Suche, als ganzer
Verteiler oder – für alle, die dort nicht stehen – frei mit Namen. Jede Person
bekommt dabei einen **Einladungscode** aus Ziffern und Großbuchstaben, ohne
die leicht verwechselbaren (0/O, 1/I/L). Die Länge steht in den Einstellungen
und lässt sich je Veranstaltung ändern; sechs Zeichen sind die Vorgabe.

Rückmeldungen lassen sich jederzeit von Hand eintragen – für alle, die anrufen
statt zu klicken. In der Übersicht stehen Zusagen, Absagen, Offene und die
**Gesamtzahl der Personen**: die eingeladene Person (oder ihre Vertretung) plus
ihre Begleiter.

### Arten von Veranstaltungen

Jede Veranstaltung hat eine **Art**: Ausbildung, Übung, Helferversammlung,
Empfang, Grillabend, Feier, Tag der offenen Tür, Jugendveranstaltung oder
Sonstiges. Die Liste steht unter *Verwaltung → Auswahllisten →
Veranstaltungsarten* und lässt sich beliebig erweitern, umbenennen und
einfärben – die Farbe erscheint als Streifen und Plakette in der Übersicht.

In der Liste der Veranstaltungen lässt sich nach der Art filtern; auf den
Ausdrucken steht sie im Kopf.

### Mit Gästeliste oder nur mit einer Zahl

Nicht jede Veranstaltung braucht Namen. Bei einer **Ausbildung oder Übung**
reicht meist, wie viele gekommen sind. Deshalb hat jede Veranstaltung den
Schalter **„Gästeliste mit Einladungen führen"**:

* **an** – Gästeliste aus den Kontakten, Einladungscodes, Rückmeldungen,
  Einlassliste. So wie oben beschrieben.
* **aus** – keine Namen, keine Einladungen. Stattdessen zwei Zahlen:
  **geplant** und **tatsächlich**. Die tatsächliche Zahl lässt sich direkt auf
  der Veranstaltungsseite nachtragen, wenn es vorbei ist.

Welche Arten gleich ohne Liste anfangen, steht unter *Einstellungen →
Veranstaltungen → Arten ohne Gästeliste* (Vorgabe: Ausbildung und Übung).
Beim Anlegen folgt der Schalter der gewählten Art; danach entscheidet, wer die
Veranstaltung anlegt. Umstellen geht jederzeit – eine schon geführte
Gästeliste bleibt dabei erhalten und taucht wieder auf, sobald der Schalter
wieder an ist.

### Gästeliste auf Papier und als Datei

Aus der Veranstaltung heraus:

* **Einlassliste drucken** – alle, die zugesagt haben (Zusagen und
  Vertretungen), mit Kästchen zum Abhaken, Begleiterzahl und der Summe der
  erwarteten Personen unten. Das ist die Liste für den Eingang.
* **Ganze Liste drucken** – alle Eingeladenen mit ihrer Rückmeldung. Über die
  Leiste oben rechts lässt sich auf *nur Zusagen* oder *nur Offene*
  umschalten (praktisch zum Hinterhertelefonieren) und die Nachrichten der
  Gäste aus- und wieder einblenden.
* **Einladungsliste (Serienbrief)** – je eingeladener Person eine Karte mit
  **Anschrift** für den Umschlag, **Briefanrede**, dem Einladungslink als Text
  und einem **QR-Code**, der auf genau diese Einladung zeigt. Umschaltbar auf
  *nur mit Anschrift* (für den Versand) oder *nur Offene* (für die
  Erinnerung), auf Wunsch ohne QR-Codes. Wer im Kontaktmodul keine Anschrift
  hat, steht gestrichelt umrandet dabei – dann weiß man, wen man anders
  einladen muss.
* **CSV** – dieselbe Liste für Excel und den Serienbrief: Anrede, Titel,
  Vorname, Nachname, Organisation, Position, Straße, PLZ, Ort, Land,
  **Briefanrede**, E-Mail, Rufnummern, Rückmeldung sowie **Einladungscode und
  fertiger Einladungslink**. Weil darin Rufnummern und Codes stehen, gibt es
  die Datei nur für die Leitung.

Für einen Serienbrief in Word oder LibreOffice ist die CSV die Datenquelle:
Anschriftfeld aus Straße/PLZ/Ort, Briefanrede als Feld, und den Einladungslink
in den Brieftext. Wer den QR-Code im Brief haben möchte, nimmt die gedruckte
Einladungsliste als Vorlage.

### Einladung im Netz

Damit die Einladung eine Adresse bekommt, braucht es einen **Connector** mit
der Verwendung *Veranstaltungen* (siehe `connector/README.md`). Er wird beim
Bearbeiten der Veranstaltung ausgewählt. Die Adresse ist so kurz wie möglich:

```
https://i.example.de/AB23CD
```

Auf der Seite stehen Titel, Zeitpunkt, Ort und der Hinweistext, den man im
Formular mitgibt. Zur Auswahl stehen *Ich nehme teil*, *Ich kann leider nicht
teilnehmen* und – wenn erlaubt – *Es kommt jemand für mich*, dazu „Mit wie
vielen Begleitern kommen Sie?" und ein Feld für eine Nachricht.

Was der Connector dabei erfährt und was nicht:

| Liegt dort | Liegt dort nicht |
|---|---|
| Titel, Zeitpunkt, Ort, Hinweistext | Namen und Anschriften der Eingeladenen |
| Prüfsummen der Einladungscodes | die Codes selbst |
| verschlüsselte Rückmeldungen | Zusagen, Absagen, Kommentare im Klartext |

OV-Multitool meldet Veranstaltungen und Codes von allein an und holt die
Rückmeldungen ab – im Takt von *Rückmeldungen abholen alle (Minuten)*, Vorgabe
zehn. Dafür muss der automatische Abruf (`cron.php`) laufen; im Add-on tut er
das ohnehin. Auf der Veranstaltungsseite gibt es beide Knöpfe auch von Hand.

Steht bei der Veranstaltung eine **Rückmeldefrist**, nimmt die Seite danach
nichts mehr an. Ist die Veranstaltung abgesagt, sagt sie das.

### Wenn ein Code in falsche Hände gerät

*Code neu* in der Gästeliste erzeugt einen neuen; der alte Link führt beim
nächsten Abgleich ins Leere. Wer ganz von der Liste genommen wird, verliert
seinen Zugang ebenso.

### Verpflegung kalkulieren

Für Ausbildungen, Übungen und Einsätze (einstellbar, welche Arten) lässt sich
je Veranstaltung die Verpflegung rechnen. Grundlage ist ein **Tagessatz** je
Person (*Veranstaltungen → Tagessätze*), gültig von–bis wie ein Tarif und
prozentual auf Frühstück, Mittag- und Abendessen verteilt, üblich 20/40/40.
Ändert sich der Satz im Jahr, bekommt der alte ein Ende und der neue beginnt
am Tag danach; eine Veranstaltung rechnet mit dem Satz, der an ihrem Beginn
gilt. Das Formular zeigt die Dauer und je Kalendertag drei Häkchen für
Frühstück, Mittag- und Abendessen, vorbelegt aus dem Zeitraum: Frühstück,
wenn die Veranstaltung um 8 Uhr schon läuft, Mittag um 12:30, Abend um 18:30.
Vom 1.10. 17:00 bis 3.10. 11:00 sind das ein Abendessen, ein voller Tag und
ein Frühstück – jedes Häkchen lässt sich ändern. Gerechnet wird für die Teilnehmer, also die
Zusagen der Gästeliste oder die geplante Zahl; eine eigene Personenzahl geht
auch. Die Veranstaltungsseite zeigt die Rechnung je Mahlzeit, die Summe und
daneben, was für die Veranstaltung schon gebucht ist. Im Budget zählt die
Kalkulation als **geplante Ausgabe**, bis sie gebucht ist; „Als geplante
Buchung vormerken" legt sie als Buchung mit Stand *geplant* an, die nach der
Rechnung auf *bezahlt* gesetzt wird.

## Abstimmungen

Umfragen für den Ortsverband: Termin fürs Sommerfest, Verpflegung bei der
Übung, Stimmungsbild zur Helferversammlung. Gestaltet wird in OV-Multitool,
beantwortet wird draußen – ohne Anmeldung, über den Connector.

**Gestalten.** *Abstimmungen → + Abstimmung.* Erst die Eckdaten (Titel,
Beschreibung, Zeitfenster, Connector), dann die Seiten: Jede Seite bekommt
eine freiwillige Überschrift, eine Einleitung und beliebig viele Fragen.
Fragetypen:

| Typ | Antwort |
|---|---|
| Eine Antwort | genau eine Antwortmöglichkeit (Auswahl) |
| Mehrere Antworten | mehrere Antwortmöglichkeiten (Ankreuzen) |
| Ja / Nein | ja oder nein |
| Skala | eine Zahl zwischen zwei Grenzen (0 bis 10), mit Beschriftung links und rechts |
| Freitext | ein kurzer oder langer Text |
| Hinweistext | keine Frage – ein Absatz zwischen den Fragen |

Jede Frage kann Pflicht sein. Mehrere Seiten zeigt das Handy nacheinander
mit *Weiter* und *Zurück* und einem Fortschrittsbalken; Pflichtfragen werden
je Seite geprüft. Am Ende lässt sich freiwillig nach dem Namen fragen – aus
heißt: die Abstimmung ist anonym.

**Zeitlich begrenzt.** Das Ende ist Pflicht, der Beginn freiwillig (leer =
sofort nach der Freigabe). Außerhalb des Fensters nimmt die Seite nichts an
und sagt das; einen Tag nach dem Ende verschwindet die Abstimmung vom
Connector ganz.

**Freigeben.** Eine neue Abstimmung ist ein Entwurf und beim Connector
unbekannt. *Freigeben* meldet sie an – dann steht sie im Netz. *Schließen*
holt vorher ab, was noch draußen liegt, und meldet sie ab.

**QR-Code und Link.** Auf der Seite der Abstimmung stehen der QR-Code
(Leinwand, schwarzes Brett, *Drucken*) und der Link zum Weitergeben
(*Link kopieren*, *QR als Bild* für Nachrichten). Die Adresse ist dieselbe
kurze wie bei den Einladungen:

```
https://i.example.de/AB23CD
```

Der Code lässt sich auch auf der Startseite des Connectors eintippen.
*Code neu* macht den alten QR-Code und Link ungültig.

**Verschlüsselt, und beim Connector nichts aufgehoben.** Die Antwort wird im
Browser für den Schlüssel von OV-Multitool verschlüsselt (ECDH auf P-256,
AES-256-GCM – derselbe Weg wie bei Standortmeldungen und Einladungen). Beim
Connector liegt nur Geheimtext; er weiß, dass jemand geantwortet hat, nicht
was und nicht von wem. Der automatische Abruf holt die Antworten im Takt von
*Antworten abholen alle (Minuten)* (Vorgabe fünf) und **löscht sie dabei beim
Connector**. Was dort länger als 30 Tage liegt, weil niemand abholt, wirft
der Connector selbst weg.

Was der Connector dabei erfährt und was nicht:

| Liegt dort | Liegt dort nicht |
|---|---|
| Titel, Beschreibung, Zeitfenster, Fragen | Antworten im Klartext |
| Prüfsumme des Codes | der Code selbst |
| verschlüsselte Antworten bis zum Abholen | Namen |

**Ergebnisse.** Die Seite der Abstimmung zählt je Frage aus: Balken mit
Anzahl und Prozent, bei Skalen der Durchschnitt und die Verteilung, bei
Freitext die Liste. *CSV* liefert eine Zeile je Antwort. *Antworten
löschen* räumt alles weg; das Löschen der Abstimmung nimmt die Antworten
mit. Eine Mehrfachabgabe vom selben Gerät wird auf dem Gerät gemerkt und
als Hinweis gezeigt, aber nicht verhindert – wer zählen will, wer abstimmt,
fragt nach dem Namen.

**Rechte.** Gestalten, freigeben und löschen kann die Leitung. Ob alle
Angemeldeten die Abstimmungen und Ergebnisse sehen, steht in den
Einstellungen (*Alle Angemeldeten sehen Abstimmungen und Ergebnisse*,
Vorgabe aus).

### Ergebnis per E-Mail

Jede Abstimmung kann ihre Ergebnisse von allein verschicken – an einen
oder mehrere Kontakte aus dem Modul Kontakte, die eine E-Mail-Adresse
haben. Jeder Empfänger bekommt eine eigene Nachricht. Beim Bearbeiten
unter *Ergebnis per E-Mail*:

| Bericht | Was kommt |
|---|---|
| täglich | jeden Tag ab der eingestellten Uhrzeit ein Zwischenstand, zum Abschluss das Ergebnis |
| wöchentlich | alle sieben Tage ein Zwischenstand, zum Abschluss das Ergebnis |
| nur am Ende | ein einziger Bericht mit dem Ergebnis |

Der Abschlussbericht geht hinaus, sobald nach dem Ende der letzte Abruf
beim Connector Zeit hatte; so fehlt keine Antwort der letzten Minute. Die
Uhrzeit für Zwischenstände steht in den Einstellungen (*Berichte
verschicken ab (Uhr)*, Vorgabe sieben). Auf der Seite der Abstimmung lässt
sich ein Bericht jederzeit von Hand anstoßen.

Der Bericht ist eine schlichte Textmail: Titel, Zeitraum, Zahl der
Antworten, dann je Frage die Zählung mit Prozent, bei Skalen Durchschnitt
und Verteilung, bei Freitext die Eingaben, zuletzt die freiwillig
angegebenen Namen.

**KI-Zusammenfassung.** Ist die KI-Auswertung eingeschaltet (Ollama im
eigenen Netz, siehe unten), kann der Bericht oben eine Zusammenfassung in
wenigen Sätzen bekommen – Kernaussagen, Mehrheiten, Stimmung aus den
Freitexten. Sie ist am Bericht ankreuzbar und ausdrücklich *ohne Gewähr*.
Ist die KI aus oder nicht erreichbar, geht der Bericht ohne sie hinaus;
die Zahlen stehen ohnehin darunter.

**Voraussetzung: E-Mail-Versand.** Unter *Verwaltung → E-Mail* beziehungsweise
*Einstellungen → E-Mail* werden SMTP-Server, Port, Verschlüsselung
(STARTTLS, SSL/TLS oder keine), Benutzer, Passwort und Absender
eingetragen und mit einer Testnachricht geprüft. OV-Multitool spricht den
Server direkt an; es braucht keinen Mailserver im Add-on. Solange der
Versand aus ist, bleiben Berichte liegen und werden nachgeholt, sobald er
eingeschaltet wird.

## Getränke

Wasser, Apfelschorle, Cola-Mix: Das Modul führt die Getränkearten mit
ihren Lieferanten, den Bestand je Lagerplatz, die Leermeldungen vom
QR-Code und die Bestellungen bis zur Rechnung.

**Lieferanten und Getränke.** Erst die Lieferanten (Name, E-Mail für
Bestellungen, Telefon, Kundennummer), dann die Getränke: Name, Lieferant,
Gebinde („Kasten"), Flaschen je Gebinde und Flaschenart („12 × PET 0,5 l"),
Preis je Gebinde, Mindestbestand. Jedes
Getränk gehört zu genau einem Lieferanten; Bestellungen werden danach
gebündelt – Wasser beim einen, Cola und Schorle beim anderen.

**Lager.** Lagerplätze sind die Stell- und Lagerplätze aus dem
Standortmodul (Halle, Kühlschrank, Regal). Je Getränk und Platz steht eine
Zahl Gebinde; jede Änderung ist eine Bewegung – *Zugang*, *Abgang* oder
*Inventur* (neuer Stand) – mit Zeit, Person und Notiz. Die Übersicht zeigt
Getränke gegen Plätze als Tabelle, rot, was unter dem Mindestbestand liegt.
Der Mindestbestand gilt über alle Plätze zusammen.

**„Ist leer" per QR-Code.** Je Lagerplatz lässt sich ein QR-Code erzeugen
(Connector mit der Verwendung *Getränke*). Wer ihn scannt, sieht die
aktiven Getränke und tippt je Getränk *leer*, *wird knapp* oder *reicht
noch* an, wahlweise mit der Zahl der Kästen, die noch da sind. Die
Meldung wird im Browser verschlüsselt; der Connector kennt nur die
Getränkenamen, nicht den Platz und nicht die Meldung. *Leer* setzt den
Bestand am Platz auf null, eine Zahl ist eine Inventur, *reicht noch*
erledigt offene Meldungen. Alles Offene steht unter **Bedarf**.

**Strichliste.** *Getränke → Strichliste* ersetzt den Zettel am
Kühlschrank: je Person und Getränk die offenen Striche mit Betrag. Der
*Preis je Flasche* steht am Getränk; jeder Strich merkt sich den Preis, der
beim Abholen galt. *Bezahlt* erledigt die Striche, die gerade auf dem Schirm
stehen. Das Lager zählt Kästen und bleibt von der Strichliste unberührt, und
im Budget entsteht keine Buchung.

*Einrichten:* Am Lagerplatz muss ein QR-Code erzeugt sein (siehe oben) –
derselbe Zugang gilt für die Strichliste. Den Code auf der Seite
*Strichliste* mit einem Android-Handy in Chrome öffnen, *NFC-Tags
beschreiben* aufklappen, das Getränk antippen und das Handy an den Tag
halten. Es gibt **einen Tag je Getränk**, nicht je Person; kleine Tags
(NTAG213) reichen. Ein iPhone kann auf Webseiten keine Tags beschreiben:
Dafür stehen die Adressen auf der Seite, zum Beispiel für das Programm „NFC
Tools". Damit niemand die Tags überschreibt, kann man sie mit so einem
Programm sperren – endgültig. Wird der QR-Code des Platzes neu erzeugt,
müssen auch seine Tags neu beschrieben werden.

*Benutzen:* Handy an den Tag halten. Android öffnet die Seite von selbst, auf
dem iPhone tippt man den Hinweis am oberen Rand an. Beim ersten Mal fragt die
Seite den Namen, danach macht jedes Antippen von selbst einen Strich.
*Rückgängig* nimmt ihn zurück. Hält man denselben Tag innerhalb von 15
Sekunden noch einmal dran, fragt die Seite nach; Neuladen macht keinen
weiteren Strich. Im privaten Modus des Browsers und nach dem Löschen der
Cookies fragt sie den Namen neu.

*Namen:* Groß- und Kleinschreibung spielt keine Rolle. Passt der Name zu
niemandem auf der Liste, zählt der Strich trotzdem und steht unter *Neue
Namen*. Die Leitung übernimmt den Namen als neue Person oder ordnet ihn einer
vorhandenen zu; weitere Striche landen dann gleich dort. Geprüft wird der Name
nicht – wer am Kühlschrank steht, kann wie beim Zettel auch für andere einen
Strich machen.

*Verknüpfen:* Eine Person lässt sich mit einem Benutzer oder einem Kontakt
verknüpfen – bei neuen Namen gleich in der Auswahl *gehört zu*, sonst unter
*Abrechnung*. Daher kommt die E-Mail-Adresse; gepflegt wird sie beim Benutzer
oder Kontakt. Kontakte sieht in der Auswahl nur, wer sie auch sonst sehen darf.

*Abrechnen:* Unter *Verwaltung → Einstellungen → Getränke* stehen
**Kontoinhaber** (genau so, wie ihn die Bank führt – sie vergleicht den Namen
bei jeder Überweisung), **IBAN** und die **E-Mail der Kasse**. Danach gibt es
auf der Strichliste:

- *PDF* bei jeder Person: Getränke, Preise, Summe und der GiroCode;
- *E-Mail* bei jeder Person: die Bitte, den Betrag auf das Vereinskonto zu
  überweisen, mit Abrechnung und GiroCode im Anhang. Ist der Knopf gesperrt,
  steht der Grund daneben;
- *Alle um Zahlung bitten*: dasselbe an alle mit offenem Betrag und
  E-Mail-Adresse. Wer um genau diesen Stand schon gebeten wurde, bleibt außen
  vor; nach neuen Strichen nennt die nächste E-Mail den ganzen offenen Betrag.
  Darum Eingänge erst abhaken, dann neu bitten;
- *Gesamtliste* als PDF, auf Wunsch per E-Mail an die Kasse.

Der GiroCode füllt in der Banking-App die Überweisung aus; freigeben muss sie
der Zahlende. Ob das Geld da ist, weiß OV-Multitool nicht: Nach dem Blick aufs
Konto *Bezahlt* drücken. Kamen seit der E-Mail Striche dazu, erledigt *Nur …
bezahlt* genau den angefragten Betrag.

*Was der Connector erfährt:* die Namen der Getränke, mehr nicht. Der Strich
kommt verschlüsselt an, und auch der Name im Cookie ist Geheimtext – der
Schlüssel steht im Tag hinter dem `#` und erreicht den Server nie.

**Absender.** Bestellt wird im Namen des Ortsverbands, des Helfervereins
oder der Regionalstelle: Unter *Absender* stehen Name, Rechnungsanschrift,
E-Mail und Telefon je Absender; Ortsverband und Regionalstelle lassen sich
mit einem Klick aus den THW-Kontakten übernehmen. Beim Anlegen einer Bestellung wird der
Absender gewählt (der erste ist die Vorgabe); die Bestell-Mail nennt ihn
unter „Besteller und Rechnungsempfänger" und in der Unterschrift, der
Betreff trägt seinen Namen. Ohne Absender steht der Name des Ortsverbands
aus den Einstellungen in der Bestellung.

**Bestellen – nach dem Prüfen.** Aus Meldungen und Mindestbestand
schlägt das Modul je Lieferant vor, was fehlt. *Bestellung vorbereiten*
legt einen Entwurf mit diesem Vorschlag an; die verantwortliche Person
ändert Anzahl und Nachricht, prüft Betreff und Text der E-Mail – beides
lässt sich vor dem Versand frei bearbeiten, *Text speichern* merkt es am
Entwurf, *Vorlage neu erzeugen* holt den Vorschlag zurück – und klickt
*Geprüft – per E-Mail bestellen*. Wer danach die Positionen ändert,
bekommt den Text aus der Vorlage neu. Erst dann geht die Bestellung an die
Adresse des Lieferanten (Bestellnummer, Positionen, Lieferadresse aus den
Einstellungen, Abladeplatz, Ansprechpartner), und die Meldungen zu den
bestellten Getränken gelten als erledigt. Dafür muss der E-Mail-Versand
eingerichtet sein (*Verwaltung → E-Mail*).

**Lieferung und Rechnung.** *Lieferung eintragen* bucht die gelieferten
Gebinde als Zugang auf den gewählten Platz. *Rechnung abrechnen* legt eine
Ausgabe im Budget an – Betrag, Datum, Kategorie, Rechnungsnummer, bezahlt
oder noch offen – und verknüpft sie mit der Bestellung; der Stichtag des
Haushaltsjahres wird dabei geprüft wie bei jeder Ausgabe.

**Rechte.** Sehen dürfen standardmäßig alle Angemeldeten (abschaltbar).
Buchen, Bestellungen anlegen und verschicken darf die Leitung, oder alle,
wenn *Alle Angemeldeten dürfen buchen und bestellen* eingeschaltet ist.
Die Ausgabe im Budget legt immer nur die Leitung an.

## Zeitzone

Das Add-on stellt die Zeitzone selbst ein: zuerst die Option `zeitzone` der
Add-on-Konfiguration, sonst die von Home Assistant übergebene `TZ`, sonst
`Europe/Berlin`. Sie gilt für die Anwendung **und** die Datenbank – sonst
stehen in den Protokollen Zeiten aus einer anderen Zeitzone.

Bei einer externen Datenbank stellt die Anwendung die Zeitzone zusätzlich je
Verbindung passend ein. Ob beides zusammenpasst, zeigt die Startseite der
Verwaltung: Gehen Anwendung und Datenbank auseinander, steht dort ein Hinweis.

## Kennzahlen an Home Assistant melden

Unter *Verwaltung → Home Assistant* und *Einstellungen → Home Assistant*
lässt sich der Export einschalten. Die Anwendung meldet die Werte über MQTT;
Home Assistant legt die Entitäten selbst an (Auto-Discovery) und fasst sie zum
Gerät „OV-Multitool" zusammen.

* **Broker:** Ist das Mosquitto-Add-on installiert, holt sich das Add-on die
  Zugangsdaten beim Start automatisch. Sonst Host, Port, Benutzer und Passwort
  in den Einstellungen eintragen.
* **Gemeldet werden:**
  * Budget: Jahresbudget (Zuweisung), verfügbar (mit Einnahmen), Töpfe
    gesamt, verplant (offene Wünsche), frei, Auslastung; Ausgaben, Einnahmen,
    in Rechnung gestellte Einnahmen, offene Rechnungen, geplante Ausgaben
    und Saldo im Haushaltsjahr
  * Wünsche: offen, zur Bestellung freigegeben, Summe der offenen
  * Aufgaben: offen, überfällig; Themen im Themenspeicher
  * Besprechungen: die nächste als Zeitstempel mit Titel und Ort
  * Veranstaltungen: die nächste als Zeitstempel mit Titel, Art und Ort;
    dazu Zusagen, offene Rückmeldungen und erwartete Personen; Anzahl in den
    nächsten 30 Tagen
  * Fahrzeuge: gesamt, einsatzbereit, im Ausfall, offene Aufträge, fällige
    Fristen (HU, SP, UVV)
  * Funkgeräte: gesamt, mit Karte, ohne Zuordnung, Prüfung fällig, länger
    nicht gemeldet
  * SIM- und TETRA-Karten: gesamt, TETRA, ohne Zuordnung, Vertrag läuft aus,
    Kosten je Monat
  * Verbrauch: Strom, Gas und Wasser im Jahr, Kosten, Zähler ohne aktuellen
    Stand
  * Diagnose: gekoppelte Connectoren, letzte Abrufe (Connector, Stein.APP,
    Divera), letzte Sicherung und Anzahl der Sicherungen
* **Je Fahrzeug** (abschaltbar) ein eigenes Gerät mit Status, Funkstatus, HU,
  SP, UVV, Kilometerstand und offenen Aufträgen – dazu als Attribute
  **Kennzeichen, Funkrufname, Fachgruppe** und der **Hinweis zum Funkstatus**
  (Freitext, wie er am Fahrzeug steht); mit der Option
  *Fahrzeugstandort* zusätzlich ein `device_tracker` mit der Position aus
  Divera oder aus den QR-Standortmeldungen.
* **Takt:** Standardmäßig alle 5 Minuten; die Anmeldung der Entitäten wird
  einmal täglich wiederholt, damit neue Fahrzeuge ankommen. Der Knopf
  *Jetzt senden* macht es sofort.
* **Aufräumen:** *Entitäten entfernen* nimmt alle Anmeldungen zurück.

**Was bewusst nicht gemeldet wird:** alles, was jemandem nützt, der den
Broker mitliest. Keine Namen, keine Gästelisten, keine Rufnummern, keine
Funkkennungen (ISSI, OPTA), keine Karten- oder Seriennummern, keine
Zugangsdaten, keine QR-Zugänge – und nicht, welches Funkgerät oder welcher
Koffer gerade am Lagerort ist oder fehlt. Von den Funkgeräten gehen nur
Summen hinaus. Einzig der Fahrzeugstandort ist ein Standort, deshalb ist er
eine eigene Einstellung und in der Vorgabe aus.

**Die Ausnahme sind die Fahrzeuge:** Mit dem Gerät je Fahrzeug gehen
Kennzeichen, Funkrufname und der Hinweis zum Funkstatus an den Broker – ohne
sie ließe sich das Fahrzeug in Home Assistant nicht erkennen. Wer das nicht
möchte, schaltet *Je Fahrzeug* ab; dann gehen von den Fahrzeugen nur Summen
hinaus. In den Hinweis zum Funkstatus gehört deshalb kein Name.

## Benachrichtigungen aufs Handy

Die Anwendung ruft in Home Assistant den Dienst `notify.<Ziel>` auf; auf dem
Handy erscheint die Meldung über die Companion-App. Einschalten unter
*Einstellungen → Home Assistant*, prüfen unter *Verwaltung → Home Assistant*.

1. **Ziel hinterlegen:** Jede Person trägt im eigenen Profil ihr Ziel ein, etwa
   `mobile_app_pixel_8` (also `notify.` weglassen). Die Auswahl kommt aus Home
   Assistant. Für andere setzt es die Benutzerverwaltung.
2. **Adresse für den Link** (optional): Am besten der Panel-Link der
   Anwendung, also `https://DEINE-HA-ADRESSE/hassio/ingress/<add-on-slug>`
   (den Slug zeigt die Adresszeile, z. B. `6c0cd8ac_ov_budget`). Für die
   Companion-App geht auch
   `homeassistant://navigate/hassio/ingress/<add-on-slug>`.

   Die Adresse aus der Browserzeile (`…/api/hassio_ingress/<Token>/…`) taugt
   **nicht**: Das Token wechselt, der Link wäre bald tot. Beim Panel-Link
   führt die Meldung auf die Startseite, weil Home Assistant angehängte
   Parameter nicht in den Ingress-Rahmen weiterreicht. Wer die Anwendung
   zusätzlich unter einer eigenen Adresse erreicht, kann sie hier eintragen –
   dann führt der Link direkt zum Vorgang, wahlweise mit dem Platzhalter
   `{pfad}` an der passenden Stelle.
3. **Testnachricht** verschicken – der Knopf steht auf der Verwaltungsseite.

Gemeldet wird:

| Ereignis | An wen |
|---|---|
| Neue Aufgabe | Zuständige Person, Fachgruppe oder Funktion |
| Aufgabe heute fällig oder überfällig | Zuständige, einmal täglich |
| Neuer Wunsch zur Freigabe | Alle, die ihn in dieser Höhe freigeben dürfen |
| Wunsch freigegeben | Person, die ihn eingetragen hat |
| Neue Instandsetzungsmeldung | Leitung |
| Fahrzeug steht still | Leitung |
| Fristen HU, SP, UVV | Leitung, einmal täglich |
| Besprechung am nächsten Tag | Alle mit eingeschalteten Meldungen, einmal täglich |
| Connector-Prüfung schlägt an | Leitung |
| Connector nicht erreichbar | Leitung, nach der Karenz (Vorgabe 15 Minuten) einmal je Ausfall – und einmal, wenn er wieder antwortet |
| Zähler bitte ablesen | Leitung, einmal täglich; je Zähler höchstens wöchentlich |
| Auffälliger Verbrauch | Leitung, einmal täglich; je Zähler höchstens alle drei Tage |
| Abrechnung wartet auf Geld | Leitung, wenn eine Einnahme 30, 60 oder 90 Tage wartet – je Stufe einmal |
| Stichtag des Jahresbudgets | Leitung, 30, 14, 7 und 1 Tag vorher und am Tag selbst |

Jedes Ereignis lässt sich einzeln abschalten, jede Person kann Meldungen für
sich ganz ausschalten. Die tägliche Runde läuft ab der eingestellten Stunde
(Vorgabe 7 Uhr). Gesendet wird aus dem Minutenlauf heraus: Ereignisse landen
zuerst in einer Warteschlange, deshalb wartet niemand im Browser auf Home
Assistant. Fehlgeschlagene Versuche stehen mit Grund auf der
Verwaltungsseite und werden bis zu dreimal wiederholt.

## Benachrichtigungen im Browser (Web Push)

Zweiter Weg neben der Companion-App: Der Browser bekommt die Meldung direkt,
auch wenn die Seite geschlossen ist. Wer beides eingerichtet hat, bekommt die
Meldung über beide Wege.

1. *Einstellungen → Home Assistant*: **Benachrichtigungen im Browser (Web Push)**
   einschalten, gern mit einer Kontaktadresse für die Push-Dienste.
2. *Verwaltung → Home Assistant*: **Schlüssel erzeugen** – das passiert einmalig
   (VAPID). Tauscht man sie später aus, müssen sich alle Browser neu anmelden.
3. Jede Person meldet ihre Geräte selbst an: *Mein Profil* →
   **In diesem Browser anmelden**, dann die Nachfrage des Browsers bestätigen.
4. Prüfen mit **Testnachricht schicken** – der Knopf steht im Profil direkt
   neben der Anmeldung, sobald dieser Browser angemeldet ist. Für die
   Companion-App gibt es im Profil einen eigenen Testknopf.

Voraussetzungen: eine Verbindung über HTTPS – über den Ingress von Home
Assistant also von selbst, über den direkten Port 8099 nicht. Auf dem iPhone
muss die Seite über *Teilen → Zum Home-Bildschirm* hinzugefügt sein (ab
iOS 16.4). Der Container muss die Push-Dienste von Google und Mozilla
erreichen können.

Gemeldet werden dieselben Ereignisse wie oben. Ein Tipp auf die Meldung öffnet
den Vorgang, sofern die Adresse der Anwendung hinterlegt ist. Läuft ein Abo ab
(Browser neu aufgesetzt, App gelöscht), wird es beim nächsten Versand
automatisch entfernt.

## Boote auf Anhängern, Anhänger am Zugfahrzeug

Boot und Anhänger bleiben zwei Fahrzeuge – das Kennzeichen gehört zum
Anhänger, HU und SP ebenso, das Boot hat seine eigenen Prüfungen. Im
Fahrzeugformular steht unter „Steht auf / wird gezogen von" der Träger;
die Fahrzeugart „Boot" ist in der Auswahlliste vorhanden. Danach zeigt
das Boot in Listen und Kacheln „auf FwA Boot · HN-TH 123", die Suche nach
dem Kennzeichen findet beides, die Akte des Anhängers nennt seine Ladung.
Ohne eigenen Stellplatz steht das Boot dort, wo sein Anhänger steht. Wer
das Boot in einen Termin einplant, bekommt den Anhänger automatisch mit
eingeplant (Hinweis beim Speichern) – so greift die Warnung vor
Doppelbuchungen auch für den Anhänger. Dasselbe gilt für einen Anhänger
mit festem Zugfahrzeug.

## Einweisung in Fahrzeuge per QR-Code

Manche Fahrzeuge darf nur bedienen, wer eingewiesen ist. Die Einweisung wird
auf einem Vordruck festgehalten, der unterschrieben in die Helferakte kommt.
Damit niemand den Vordruck von Hand ausfüllen muss, meldet der Helfer die
Einweisung selbst – über einen QR-Code in der Fahrzeughalle.

**Einrichten.**

1. Am Fahrzeug unter *Bearbeiten → Sonstiges* **Benötigt Einweisung**
   anhaken. Nur diese Fahrzeuge stehen im Formular, und nur, solange sie im
   Dienst sind.
2. In der *Verwaltung* an einem Connector die Verwendung **Fahrzeuge:
   Einweisung melden per QR-Code** anhaken (Connector ab 1.10.0).
3. Unter *Fahrzeuge → Einweisungen* den **QR-Code** drucken und in der
   Fahrzeughalle aufhängen. Es ist ein Code für alle Fahrzeuge.

**Melden.** Wer den Code scannt, sieht ein Formular: *Dein Name*,
*Eingewiesen durch* und die Fahrzeuge zum Anhaken. Eine Anmeldung gibt es
nicht – das Formular prüft nicht, wer meldet; die Unterschriften auf dem
Vordruck sind der Beleg. Nach dem Melden stellt *Weitere Einweisung melden*
das Formular wieder her – praktisch, wenn mehrere am selben Gerät melden;
*Neu beginnen* leert es zwischendurch. Der Name des Ausbilders bleibt dabei
stehen und wird auf dem Gerät gemerkt (ab Connector 1.10.1), sodass er beim
nächsten Scannen schon dasteht. Gemerkt wird nur im Browser dieses Geräts.

**Vordruck.** Die Meldungen holt OV-Multitool alle fünf Minuten ab, mit
*Jetzt abholen* auch sofort. Sie stehen unter *Fahrzeuge → Einweisungen*;
**Vordruck (PDF)** öffnet den ausgefüllten Vordruck zum Drucken: Helfer,
Einweisender, Fahrzeuge mit Hersteller und Typ, die Erklärung und Felder für
Ort, Datum und beide Unterschriften. Der Vordruck hält die Angaben zu den
Fahrzeugen so fest, wie sie bei der Meldung waren – er stimmt auch dann
noch, wenn ein Fahrzeug später umbenannt wird. Dieselbe Meldung zweimal kurz
hintereinander (doppelt getippt) gibt nur einen Eintrag.

**Drucken.** Unter *Drucker* lässt sich ein Drucker im eigenen Netz
eintragen, der über **IPP** angesprochen wird – am einfachsten eine
CUPS-Warteschlange, etwa `http://192.168.1.5:631/printers/Buero`; auch
`ipp://…` geht. CUPS nimmt das PDF immer; ein Drucker, der direkt
angesprochen wird, nur, wenn er PDF kann – *Drucker prüfen* sagt es.
*Testseite drucken* gibt eine Seite aus. Mit eingetragenem Drucker hat jede
Meldung den Knopf *Drucken*, und die Liste zeigt, wann gedruckt wurde oder
warum nicht.

Mit dem Haken **Neue Meldungen von selbst drucken** kommt der Vordruck aus
dem Drucker, sobald die Meldung abgeholt ist – also spätestens fünf Minuten
nach dem Absenden, mit *Jetzt abholen* sofort. Von selbst gedruckt werden
höchstens 30 Vordrucke in einer Stunde: Das Formular ist ohne Anmeldung
erreichbar, und niemand soll darüber einen Stapel Papier auslösen. Was
darüber liegt, bleibt in der Liste und lässt sich von Hand drucken. Nimmt der
Drucker einen Auftrag nicht an, steht der Grund an der Meldung; ein zweiter
Versuch von selbst findet nicht statt. Adressen außerhalb des eigenen Netzes
lehnt die Einstellung ab – auf den Vordrucken stehen Namen.

**Liste neu senden.** Die Fahrzeugliste geht von selbst an den Connector,
sobald sich etwas ändert; der QR-Code bleibt dabei derselbe. *Liste neu
senden* schickt sie auf Wunsch noch einmal – etwa, wenn sie auf dem Connector
verloren ging. Nur *Neu erzeugen* macht den bisherigen Code ungültig.

**Was der Connector weiß – und was nicht.** Übertragen werden Bezeichnung,
Hersteller und Typ der Fahrzeuge, sonst nichts, und auch das nur
**verschlüsselt**: Beim Connector liegt die Liste als Geheimtext. Der
Schlüssel dazu steht im QR-Code hinter dem `#` – diesen Teil einer Adresse
schickt ein Browser nie mit. Erst das Handy macht aus dem Geheimtext die
Liste. Die Meldung wird im Browser für den Schlüssel von OV-Multitool
verschlüsselt; der Connector kann weder die Fahrzeuge noch die Namen lesen.
Wer den QR-Code hat, kann die Liste lesen und Einweisungen melden – mehr
nicht. Hängt der Code einmal dort, wo er nicht hängen soll: *Neu erzeugen*
macht einen neuen Zugang mit neuem Schlüssel; der alte Code gilt dann nicht
mehr, und Meldungen darüber werden verworfen.

## Funkmessung: Feldstärke und Funkzelle auf der Karte

Wo reicht der Digitalfunk hin, und wo nicht? Die Funkmessung sammelt dazu
Messwerte von unterwegs und zeigt sie als Liste und als Karte. Zu finden
unter *Funkgeräte → Funkmessung*; sehen darf sie, wer die Funkgeräte sehen
darf, verwalten die Leitung.

### Einrichten

1. Unter *Verwaltung → Connectoren* beim Connector **Funk: Feldstärke und
   Funkzelle messen per QR-Code** anhaken (Connector ab 1.12.0).
2. Unter *Funkgeräte → Funkmessung* den **QR-Code zum Messen** aufklappen,
   drucken oder als Bild an die Messenden geben. Es gibt einen Code für alle.

### Messen

Ein Handy kann die Feldstärke des Digitalfunks nicht selbst messen. Sie wird
am Funkgerät abgelesen (bei den meisten Geräten im Servicemenü, als Wert in
dBm zusammen mit der Funkzelle) und eingetippt:

* **Gemessen mit** – Handfunkgerät oder Fahrzeugfunkgerät. Ein
  Fahrzeugfunkgerät mit Dachantenne empfängt am selben Ort deutlich besser;
  die Karte lässt sich danach trennen.
* **Funkzelle** – so, wie das Funkgerät sie anzeigt (zum Beispiel die LA).
* **Feldstärke** – nur die Zahl: `87` heißt −87 dBm. Angenommen wird 20 bis
  130.
* **Kein Empfang** – wenn das Funkgerät an dieser Stelle kein Netz hat. Das
  sind die wichtigsten Punkte der Karte; ohne sie sähe ein Funkloch aus wie
  eine Stelle, an der niemand war.
* **Name** – freiwillig.

Standort, Genauigkeit und Uhrzeit kommen vom Handy. Die Seite zeigt, wie
genau der Standort gerade ist; unter freiem Himmel wird er besser. Nach dem
Senden bleiben Geräteart, Funkzelle und Name stehen – für die nächste
Messung reicht die neue Zahl.

**Ohne Handynetz** geht nichts verloren: Das Handy merkt sich die Messung
(schon verschlüsselt) und schickt sie, sobald die Seite wieder Netz hat.
Dazu die Seite offen lassen oder später noch einmal öffnen. Eine Messung
darf bis zu 30 Tage alt ankommen; es gilt die Uhrzeit, zu der gemessen wurde.

### Rohdaten

Die Liste zeigt jede Messung mit Zeitpunkt, Feldstärke, Funkzelle,
Geräteart, Standort, Genauigkeit und Name. Der Filter darüber grenzt ein:
**von – bis** (Tage), Geräteart, Funkzelle und *Standort genauer als*. Ein
Klick auf eine Spaltenüberschrift sortiert, ein zweiter dreht die Richtung.
*Als CSV laden* gibt genau das aus, was der Filter zeigt. Eine vertippte
Messung löscht die Leitung in der Zeile.

Abgeholt wird alle fünf Minuten, mit *Jetzt abholen* sofort.

### Karte

Über der Karte von OpenStreetMap liegt ein Raster in fünf Stufen:

| Stufe | Feldstärke |
|---|---|
| sehr gut (dunkelblau) | ab −75 dBm |
| gut (hellblau) | ab −85 dBm |
| ausreichend (grau) | ab −95 dBm |
| schwach (orange) | ab −105 dBm |
| kaum / kein Empfang (rot) | darunter |

Die Grenzen sind Erfahrungswerte für Handfunkgeräte, keine Norm. Blau und
Rot sind so gewählt, dass sie sich auch ohne Rot-Grün-Unterscheidung
auseinanderhalten lassen; die Stufe steht zusätzlich als Wort unter der
Karte, sobald der Zeiger auf einem Feld steht (am Handy: antippen).

So wird gerechnet: Jedes Feld bekommt den Mittelwert der Messungen im
Umkreis der **Reichweite** (100 m bis 1 km, Vorgabe 300 m); nahe Messungen
zählen mehr. Ein Feld ist ein Fünftel der Reichweite breit. **Wo im Umkreis
niemand gemessen hat, bleibt die Karte leer** – eine Farbe dort wäre
geraten. *Kein Empfang* geht mit −115 dBm ein. Gerechnet werden höchstens
die neuesten 10 000 Messungen des Filters.

Die Karte ist eine Schätzung zwischen Messpunkten, keine Funknetzplanung:
Gebäude, Gelände und Wetter stehen nicht darin. Ab Zoomstufe 15 erscheinen
die einzelnen Messpunkte – daran ist zu sehen, worauf ein Feld beruht.

### Was der Connector sieht

Nichts vom Inhalt. Feldstärke, Funkzelle, Geräteart, Standort, Uhrzeit und
Name werden im Browser für den Schlüssel von OV-Multitool verschlüsselt;
beim Connector liegt nur Geheimtext, und der ist nach dem Abholen gelöscht.
Wer den QR-Code hat, kann Messungen melden, aber keine lesen. *Neu erzeugen*
macht einen neuen Zugang; der alte Code gilt dann nicht mehr, und
Messungen, die noch auf einem Handy warten, kommen nicht mehr an.

Eine Messung mit Name sagt, wo jemand zu einer bestimmten Zeit war. Der
Name ist deshalb freiwillig, und die Liste ist nicht für alle sichtbar.

## Mehrere Fahrzeuge auf einmal bearbeiten

Über der Fahrzeugliste steht – für alle, die Fahrzeuge pflegen – der
Abschnitt **Mehrere Fahrzeuge auf einmal bearbeiten**. Er ist zugeklappt, bis
man ihn braucht; aufgeklappt bekommt jedes Fahrzeug der Liste ein Kästchen,
und *Alle … der Liste markieren* hakt alle an, die gerade zu sehen sind. Wer
vorher filtert (Art, Fachgruppe, Suche), markiert so genau diese.

Für die markierten Fahrzeuge gibt es vier Aktionen:

* **Ausstattungskatalog für die Fachberater** – aufnehmen oder herausnehmen.
* **Einweisung** – *Benötigt Einweisung* setzen oder entfernen; die
  Fahrzeuge stehen dann im Formular hinter dem QR-Code (siehe oben).
* **Einer Veranstaltung zuordnen** – eine kommende Veranstaltung wählen, die
  Fahrzeuge werden dort eingeplant.
* **Einem Termin zuordnen** – ein Termin der nächsten zwölf Monate.

Beim Einplanen gelten dieselben Regeln wie im Formular der Veranstaltung oder
des Termins: Was schon eingeplant ist, bleibt; wer ein Boot einplant, plant
den Anhänger mit; steckt ein Fahrzeug zur selben Zeit schon woanders, gibt es
einen Hinweis auf die Doppelbuchung – eingeplant wird trotzdem. Zur Wahl
stehen nur Veranstaltungen und Termine, die man selbst bearbeiten darf.
Merkmale stehen danach je Fahrzeug im Journal; wo sich nichts ändert, wird
nichts geschrieben. Den Abschnitt gibt es in der Listenansicht, nicht bei den
Kacheln.

## Kapazitäten der Fahrzeuge

In der Fahrzeugakte stehen unter „Bearbeiten" die **Sitzplätze** (Personen
samt Fahrer) und die **maximale Zuladung** in kg. Die Fahrzeugliste hat den
Knopf „Kapazitäten": eine Tabelle aller Fahrzeuge mit beiden Werten,
filterbar nach Art, Fachgruppe, Status, Suchbegriff und Mindestwerten
(„mindestens 9 Sitzplätze"), sortierbar nach Sitzplätzen, Zuladung oder
Name. Oben und in der Fußzeile steht die Summe der gefilterten Fahrzeuge –
so sieht man schnell, ob zwei MTW für 16 Personen reichen. Fahrzeuge ohne
Angabe zählen nicht mit und werden benannt. Im Terminformular nennt das
Fahrzeug-Dropdown die Werte gleich mit.

## Tanken und Verbrauch

Jede Fahrzeugakte hat die Unterseite **Tanken und Verbrauch**. Dort werden
Tankquittungen erfasst: Datum, Kilometerstand, Liter, ob vollgetankt wurde,
auf Wunsch Betrag, Tankstelle, Belegnummer, Bemerkung und ein Foto des Belegs
(am Handy direkt aus der Kamera). Der **Betrag darf fehlen** – mit einer
Tankkarte wie DKV steht er oft nicht auf dem Beleg, die Rechnung kommt
gesammelt. Womit ein Fahrzeug getankt wird, steht in seiner Akte: Beim
Bearbeiten des Fahrzeugs lässt sich die **Treibstoffart** wählen (Diesel,
Diesel HVO, Benzin, Super, Super mit Bleizusatz, Super E10); die Maske für
eine Tankung nennt sie dann als Hinweis, und eine Änderung steht im Journal.
Was die Anwendung aus den Tankungen macht:

* **Verbrauch je 100 km**, gerechnet von Volltankung zu Volltankung. Wer
  nur nachfüllt, lässt den Haken „Vollgetankt" weg; die Liter zählen dann zur
  Strecke bis zur nächsten vollen Tankung. AdBlue wird getrennt geführt und
  zählt nie zum Verbrauch. **Strom** für E-Fahrzeuge wird in kWh erfasst
  und getrennt gerechnet – kWh je 100 km von Vollladung zu Vollladung; ein
  Hybrid hat beides nebeneinander.
* **Tankkarte**: Je Tankung lässt sich die benutzte Karte aus dem Modul
  Tankkarten wählen; die Karten des Fahrzeugs stehen oben in der Auswahl,
  die letzte benutzte ist vorbelegt.
* **Kennzahlen und Verlauf**: Verbrauch im Mittel, zuletzt, Liter und
  Kosten (soweit bekannt), ein Balken je Volltankung und eine Tabelle je
  Jahr. Tankungen, die mehr als 25 % vom Mittel abweichen, sind als
  *auffällig* markiert – meist eine vergessene Teiltankung oder ein
  vertippter Stand.
* **Plausibilität**: Ein Kilometerstand darf nicht unter dem einer
  früheren und nicht über dem einer späteren Tankung liegen. Liegt er über
  dem Stand in den Stammdaten, zieht die Anwendung den Stand nach, mit
  Journaleintrag.
* **Journal**: Jede Tankung, Änderung und Löschung steht in der
  Fahrzeugakte; Belege hängen an der Tankung, nicht in der Bildergalerie.
* **CSV** der Tankungen zum Weiterrechnen.

Alle Mitglieder dürfen Tankungen erfassen und eigene ändern, solange die
Einstellung „Alle Mitglieder dürfen Tankungen erfassen" an ist; fremde
Einträge ändert nur die Leitung. Die letzten fünf Tankungen und der mittlere
Verbrauch stehen auch in der Fahrzeugakte selbst.

## Termine nach Divera 24/7

Termine, Veranstaltungen und Besprechungen lassen sich als Termin in Divera
anlegen – die Helferinnen und Helfer sehen sie dann in der Divera-App,
bekommen auf Wunsch eine Push-Nachricht und melden zurück, ob sie kommen.

* **Einschalten:** *Einstellungen → Divera 24/7 → „Termine nach Divera
  schicken"*. Genommen wird der **persönliche Accesskey**, derselbe wie für
  Formulare und Fahrzeugstammdaten; ist er leer, der System-Accesskey von
  oben. Lehnt Divera den ab (HTTP 403), steht das im Formularabschnitt –
  dann den persönlichen Accesskey eintragen.
* **Je Termin:** Im Formular von Termin, Veranstaltung und Besprechung steht
  ein Abschnitt *Divera 24/7* mit dem Haken „Als Termin in Divera anlegen",
  den Empfängern (alle der Einheit oder ausgewählte Gruppen – die Gruppen
  kommen aus Divera), Push ja oder nein, Rückmeldung erbitten (Ja, Unsicher,
  Nein) und ob die Beschreibung mitgeht. Ohne den Haken bei der
  Beschreibung gehen nur Titel, Zeit und Ort hinaus; Gästelisten,
  Tagesordnungen und Notizen nie.
* **Beim Speichern** wird der Termin in Divera angelegt oder nachgezogen,
  die Seite meldet es. Haken weg, Absage oder Löschen **archiviert** ihn in
  Divera; wird eine abgesagte Besprechung wieder angesetzt, geht sie als
  neuer Termin hinaus. Unsere Kennung steht als Fremdschlüssel in Divera
  („ovb-termin-5"), damit nichts doppelt entsteht. Klappt es gerade nicht,
  etwa weil Divera nicht erreichbar ist, versucht es der minütliche Abruf
  bis zu fünfmal weiter.
* **Rückmeldungen:** Der Abruf holt zu jedem kommenden Termin alle 30
  Minuten (einstellbar) die Zähler aus Divera – Empfänger, gelesen,
  geantwortet. Sie stehen als Plakette auf der Seite des Termins, der
  Veranstaltung oder Besprechung und im Formular.
* **Grenze:** In der kostenlosen Divera-Version darf nur ein Termin je fünf
  Minuten angelegt werden, und Divera speichert dort nur den Titel. Mit der
  ALARM- oder PRO-Version gilt das nicht.

## Fahrzeugdaten aus Divera

Unter *Einstellungen → Divera 24/7* lässt sich *Fahrzeugdaten aus Divera
abgleichen* einschalten (die Divera-Anbindung selbst muss dafür aktiv sein).
Dann holt die Anwendung:

* **Funkstatus** (FMS) mit Zeitpunkt und Freitext – jeder Wechsel steht als
  Fahrtenbuch im Journal der Fahrzeugakte (Rubrik *Funkstatus*), etwa
  „Status 3 – Einsatz übernommen um 14:32 Uhr". Abruf alle 2 Minuten,
  einstellbar. Wechsel zwischen zwei Abrufen sieht die Anwendung nicht.
* **Letzte Position** mit Link auf die Karte (OpenStreetMap), abschaltbar.
* **Besatzung**, die in Divera dem Fahrzeug zugeordnet ist, abschaltbar.
* **Standort von Hand setzen:** In der Fahrzeugakte gibt es unter *Standort*
  den Knopf **Jetzt Position setzen**. Er übernimmt den Standort des Geräts –
  gedacht fürs Handy, wenn ein Fahrzeug irgendwo abgestellt wurde. Der Browser
  fragt dabei um Erlaubnis; nötig ist eine Verbindung über HTTPS (über den
  Ingress gegeben). Der Standort landet mit Genauigkeit im Journal.
  Wer den Auftrag hat, Meldungen zu schreiben, darf das.

  Achtung bei Fahrzeugen, die in Divera hängen: Der nächste Abgleich
  überschreibt die Position wieder. Im Journal bleibt der Eintrag stehen. Mit
  *Standort erneuern alle (Minuten)* lässt sich festlegen, wie lange die von
  Hand gesetzte Position stehen bleibt.
* **Standort melden per QR-Code:** In jedem Fahrzeug kann ein QR-Code hängen.
  Wer ihn scannt, meldet den Standort – ohne Anmeldung und ohne Einblick in die
  Akte. Dafür läuft der mitgelieferte *Connector* auf einem öffentlich
  erreichbaren Webserver; die Meldung wird auf dem Handy verschlüsselt, der
  Connector kann sie nicht lesen. Einrichtung unter *Verwaltung → Standort&shy;meldung
  per QR-Code*, Code je Fahrzeug in der Fahrzeugakte (erzeugen, drucken,
  zurückziehen). Auf dem Connector liegen dabei **nur Prüfsummen** der Zugänge –
  Bezeichnung und Kennzeichen stehen im Anker der Adresse (hinter dem `#`) und
  erreichen den Server nie. Auf der Karte erscheint jede Meldung sofort; ins Journal kommt
  nur eine **Parkposition**, wenn das Fahrzeug länger als die eingestellte Zeit
  im selben Umkreis steht. Eine per QR-Code gemeldete oder von Hand gesetzte
  Position bleibt gegenüber Divera **12 Stunden geschützt** (*Einstellungen →
  Divera 24/7 → QR- und Handposition schützen*); vorher überschrieb der
  nächste Divera-Abruf sie mit Diveras oft älterem Standort, und die
  Parkerkennung kam nie auf ihre Zeit. Verworfene Meldungen – unbekannter
  Zugang, nicht entschlüsselbar, Uhr des Handys falsch – stehen mit Grund
  im Protokoll (*Verwaltung → Protokoll*, Aktion „connector.verworfen").
* **Karte in der Fahrzeugakte:** Zur letzten Position zeigt die Akte eine
  Karte von OpenStreetMap. Der Browser lädt sie direkt von dort; wer das nicht
  möchte, schaltet sie unter *Einstellungen → Fahrzeuge* ab
  (*Karte in der Fahrzeugakte zeigen*) – der Verweis auf die große Karte bleibt.
* **Wie oft der Standort erneuert wird:** *Einstellungen → Divera 24/7* →
  *Standort erneuern alle (Minuten)*. Vorgabe 0 heißt: bei jedem Abruf des
  Funkstatus (alle 2 Minuten). Ein größerer Wert lässt die letzte Position
  stehen, bis die Zeit um ist.
* **Standort im Journal:** Bei jedem Funkstatuswechsel stehen die Koordinaten
  im Journaleintrag. Reine Positionsmeldungen landen nur dort, wenn unter
  *Einstellungen → Divera 24/7* eine Strecke eingetragen ist
  (*Standortwechsel ins Journal ab (Meter)*, Vorgabe 0 = aus) – sonst gäbe es
  alle paar Minuten einen Eintrag.
* **OPTA, RIC**, dazu Kennzeichen und ISSI, falls bei uns noch nichts steht –
  aus der v3-Schnittstelle, die Divera noch als Beta führt. Sie braucht einen
  **persönlichen Accesskey** mit Verwaltungsrechten
  (*Persönlicher Accesskey für /api/v3*); Funkstatus, Position und Besatzung
  kommen mit dem normalen Accesskey.

Divera-Fahrzeuge werden über ISSI, Kennzeichen oder Funkrufname erkannt – nur
wenn genau eines passt. Was offen bleibt, steht unter *Verwaltung →
Divera-Fahrzeuge* zum Zuordnen.

## Stein.APP einrichten

1. In der Stein.APP einen API-Schlüssel erzeugen und die **BU-ID** des
   Ortsverbands notieren – dieselben Angaben wie für die
   Home-Assistant-Integration *THW Stein*.
2. In der Anwendung unter *Verwaltung → Einstellungen → Stein.APP* Schlüssel
   und BU-ID eintragen und den Abgleich einschalten.
3. Unter *Verwaltung → Stein.APP* die Fahrzeuge zuordnen: entweder einer
   bestehenden Fahrzeugakte oder als neue Akte.

**Vorhandenes wird erkannt:** Bevor der Abgleich eine neue Akte anlegt,
sucht er ein Fahrzeug ohne Stein-Verknüpfung mit demselben **Kennzeichen**,
sonst mit derselben **Bezeichnung** oder demselben **Funkrufnamen** –
Groß- und Kleinschreibung, Leerzeichen und Bindestriche spielen dabei keine
Rolle („MLW - OV" trifft „MLW-OV"). Ein eindeutiger Treffer wird verknüpft,
mit Journaleintrag; nur was dann noch übrig ist, wird angelegt oder zum
Zuordnen angeboten.

**Umhängen:** Hängt ein Eintrag am falschen Fahrzeug, etwa an einer doppelt
angelegten Akte, steht unter *Verwaltung → Stein.APP → Verknüpfte Fahrzeuge*
je Zeile „Umhängen auf". Die alte Akte verliert die Verknüpfung, beide
bekommen einen Journaleintrag, der nächste Abgleich holt den Stand frisch.
Eine **gelöste** Verknüpfung legt der Abgleich nicht von selbst neu an – der
Eintrag bleibt in der Liste zum Zuordnen, bis ihn jemand zuordnet.

**Automatisch anlegen** (Einstellung *Unbekannte Fahrzeuge selbst anlegen*)
gilt nur für Einträge mit erkennbarem **Kennzeichen** – entweder in einem
eigenen Feld der Stein.APP oder im Text (z. B. „GKW 1 (THW-84321)" oder
„HB-XY 456"). Anhänger, Aggregate und Geräte ohne Kennzeichen landen
stattdessen in der Liste zum Zuordnen. Typbezeichnungen wie „MLW-IV 2" gelten
nicht als Kennzeichen.

**Grenzen der Schnittstelle** (laut <https://stein.app/api/api/doc/intro>):

* höchstens **20 Anfragen je Minute und IP-Adresse**; wer darüber liegt, wird
  **eine Stunde gesperrt**
* der Zugriff ist auf **IP-Adressen aus Deutschland** beschränkt, von außerhalb
  antwortet die Stein.APP mit 404
* regelmäßiges Abfragen im Minutentakt ist unerwünscht, empfohlen werden
  Webhooks

Der Abgleich macht deshalb je Durchgang genau **einen** Aufruf (die Liste aller
Fahrzeuge der BU-ID) und hält den eingestellten Abstand ein (Vorgabe 10
Minuten). Bei HTTP 429 pausiert er eine Stunde. Im Add-on ruft der Container
`cron.php` jede Minute auf; ob wirklich abgerufen wird, entscheidet das
Intervall. Außerhalb des Add-ons: `cron.php` per Cron aufrufen (Token unter
*Einstellungen → Stein.APP*) oder den Abgleich beim Öffnen des Fahrzeugmoduls
laufen lassen.

**Webhook statt Abfragen:** Die Stein.APP kann Änderungen selbst melden. Dazu in
der Stein.APP bei den Einstellungen des Ortsverbands die Adresse dieser
Anwendung mit dem Pfad `/webhook.php` eintragen und das dort angezeigte
**Webhook-Secret** unter *Einstellungen → Stein.APP* hinterlegen. Die Anwendung
prüft den Header `X-Secret` und gleicht dann ab, höchstens alle 30 Sekunden.
Die Adresse muss von außen erreichbar sein – über Ingress allein ist sie das
nicht.

**Kennzeichen:** Das Feld *THW-Kennzeichen* der Oberfläche heißt in der
Schnittstelle `name` (`label` ist „Fahrzeug / Bez.", `radioName` der
Funkrufname). Die Anwendung nimmt den Inhalt von `name` unverändert, wenn dort
nur ein Kennzeichen steht – auch „THW 99020" mit Leerzeichen –, und sucht sonst
in Bezeichnung, Funkrufname und Bemerkung danach. Bei allem, was kein Fahrzeug
ist (Fachgruppen, Anbaugeräte, Zelte), ist `name` leer; solche Einträge werden
daher nicht automatisch angelegt.

Ein von Hand eingetragenes Kennzeichen bleibt stehen. Kam es dagegen aus der
Stein.APP und ändert sich dort, zieht es nach – der Wechsel steht in der
Fahrzeugakte. Welches Feld bei euch was enthält, zeigt in der Akte der
aufklappbare Punkt *Rohdaten aus der Stein.APP* (nur für die Administration).

**Was der Abgleich sonst führt:** Status, Bemerkung, HU, SP, Einsatzvorbehalt,
Funkrufname, **ISSI**, Kategorie sowie die Löschung eines Fahrzeugs in der
Stein.APP. Funkrufname und ISSI landen im Fahrzeug, solange dort nichts Eigenes
steht; ändern sie sich in der Stein.APP, ziehen sie nach. Der volle Stand steht in der Fahrzeugakte unter *Stand in der
Stein.APP*.

Mit **Verbindung testen** in *Verwaltung → Stein.APP* lässt sich der Schlüssel
prüfen, ohne die Fahrzeuge abzurufen.

**Wenn etwas nicht stimmt:** Unter *Einstellungen → Stein.APP* lässt sich
*Antworten der Stein.APP mitschneiden* einschalten. Dann wird jede Antwort –
auch eine Fehlerantwort – als Datei abgelegt und kann unter *Verwaltung →
Stein.APP* heruntergeladen werden. Der API-Schlüssel steht nicht darin, und
Felder, deren Name nach einem Geheimnis klingt (etwa `webhookSecret`), sind
durch `***` ersetzt. Aufbewahrt werden die letzten 20 Dateien; sie lassen sich
dort auch alle löschen. Der Mitschnitt ist für den Dauerbetrieb nicht gedacht –
die Dateien enthalten alle Fahrzeugdaten im Klartext.

## Zweiter Faktor (Authenticator-App)

Zusätzlich zum Passwort fragt die Anmeldung einen sechsstelligen Code aus
einer Authenticator-App ab (TOTP nach RFC 6238 – Aegis, 2FAS, Google oder
Microsoft Authenticator, Bitwarden, 1Password …). Ein gestohlenes Passwort
allein reicht dann nicht mehr.

* **Einrichten** im eigenen Profil unter *Zweiter Faktor*: QR-Code mit der
  App scannen (oder den Schlüssel abtippen), den ersten Code eintragen. Dann
  erscheinen einmalig **acht Backup-Codes** – ausdrucken oder sicher
  ablegen. Jeder gilt einmal und ersetzt die App, wenn das Handy fehlt.
* **Anmelden:** erst Benutzername und Passwort, dann der Code. Fehlversuche
  zählen wie falsche Passwörter und führen zur selben Sperre. Ein Code gilt
  nur einmal; eine Uhr, die bis 30 Sekunden abweicht, geht noch.
* **Pflicht** unter *Verwaltung → Einstellungen → Sicherheit → Zweiter
  Faktor*: freiwillig, Pflicht für die Administration, für Administration und
  Leitung (Vorgabe) oder für alle. Wer pflichtig ist und ihn noch nicht hat,
  kommt nach der Anmeldung nur ins Profil, bis er eingerichtet ist – wie beim
  Startpasswort. Pflichtige können ihn nicht selbst abschalten.
* **Handy verloren:** Backup-Code verwenden und im Profil neue Codes erzeugen
  oder die App neu einrichten. Sind Handy und Codes weg, setzt die
  Administration unter *Verwaltung → Benutzer* den zweiten Faktor zurück –
  am besten nach Rückruf, danach gilt vorübergehend nur das Passwort. Die
  Benutzerliste zeigt, wer ihn hat und wem er noch fehlt.
* Das Geheimnis liegt in der Datenbank des Add-ons und wandert mit der
  Sicherung; Backup-Codes sind nur als Hash gespeichert.

## Stell- und Lagerplätze

Unter *Verwaltung → Stell- und Lagerplätze* beschreibt der Ortsverband, wo
etwas steht oder liegt – als Baum. Ganz oben stehen **Gebäude**, **Hallen**
und **Höfe**; darunter hängen **Stockwerke** und **Räume** (in Gebäuden),
**Fahrzeugstellplätze** (in Hallen), **Stellplätze auf dem Hof**,
**Schränke** (in Räumen) und **Regale** (in Schränken). Die Anwendung
achtet darauf, dass die Art zum übergeordneten Platz passt.

* **Serie anlegen:** Beim Anlegen „Wie viele auf einmal" und „Erste Nummer"
  setzen – aus „Raum", 16, 1 werden „Raum 1" bis „Raum 16", ein
  Kurzzeichen „R" wird zu R1 … R16. So ist ein Haus mit drei Stockwerken
  und 16 Räumen je Stockwerk in vier Schritten erfasst.
* **Pflege:** Plätze lassen sich innerhalb ihrer Ebene verschieben,
  umhängen (nie unter einen eigenen Unterplatz), stilllegen (bleiben im
  Baum, sind aber nicht mehr auswählbar) und löschen, sobald keine
  Unterplätze mehr daran hängen. Leitung und Administration dürfen pflegen.
* **Lage und Bilder:** Jeder Platz kann **GPS-Koordinaten** tragen – von
  Hand als „Breite, Länge" eingetragen oder am Handy vor Ort mit „Jetzt
  Position setzen" vom Gerät übernommen (der Browser fragt um Erlaubnis).
  Mit Position zeigt die Platzseite eine Karte von OpenStreetMap und einen
  Kartenlink, im Baum steht ein 📍. Dazu lassen sich **Bilder** hochladen
  (vom Regal, der Tür, dem Stellplatz), eines davon als Titelbild, das im
  Baum als kleines Vorschaubild erscheint. Bilder werden verkleinert und
  verlieren den Aufnahmeort; sie liegen in der Dateiablage unter
  `standorte/` und wandern mit der Sicherung.
* **Fahrzeuge:** In der Fahrzeugakte lässt sich unter „Stellplatz
  (Standard)" einer der Plätze wählen – wo das Fahrzeug normalerweise steht.
  Die Akte zeigt den Pfad („Halle 1 › Stellplatz 3") als Verknüpfung zur
  Standortseite, die Fahrzeugliste eine Plakette „📍 Halle 1 › Stellplatz 3"
  (in der Kachelansicht ebenfalls verlinkt), und die Platzseite in der
  Verwaltung alle Fahrzeuge, die dort stehen. Das freie Feld „Standort" bleibt für Vorübergehendes wie „in der
  Werkstatt".
* **Zähler** haben zwei Plätze: **„Zuständig für"** ist der Bereich, dessen
  Verbrauch der Zähler misst – das ganze Haus, ein Stockwerk, ein Raum; er
  gilt auch für alles darunter. **„Zählerplatz (eingebaut in)"** ist der Ort,
  an dem der Zähler hängt, etwa der Hausanschlussraum. Zählerseite und
  Übersicht zeigen beides („für Haupthaus · in Hausanschlussraum"). Die
  Platzseite listet die Zähler, die für sie zuständig sind – auch geerbt
  über einen übergeordneten Platz, etwa der Hauszähler an jedem Stockwerk –
  und die hier eingebauten.
* **Hallenplan:** Auf der Platzseite in der Verwaltung lässt sich ein
  hochgeladenes Bild – Foto oder Skizze der Halle, des Hofs, des
  Stockwerks – „Als Plan" wählen. Danach klickt man im Plan an die Stelle,
  wo ein Unterplatz liegt, wählt ihn aus und speichert; die Lage wird in
  Prozent gemerkt und passt sich jeder Bildschirmgröße an. Die
  Standortübersicht zeigt den Plan mit allen verorteten Plätzen: ein
  Stellplatz mit Fahrzeug erscheint als kleine Fahrzeugkarte mit Bild,
  Name, Statusfarbe und Stempel („In Wartung"), ein leerer Platz als
  Markierung. Klick führt zur Akte bzw. zum Platz.
* **Standortübersicht:** Der Menüpunkt „Standorte" zeigt allen den Baum
  zum Durchklicken – erst Gebäude, Hallen und Höfe, dann Stockwerke, Räume,
  Stellplätze, Schränke, Regale. Jede Karte nennt, was darunter steckt
  („3 Fahrzeuge · 2 Zähler"); auf der Seite einer Halle oder eines Hofs
  zeigen die Kästen der Stellplätze ihre Fahrzeuge gleich mit – Bild,
  Stempel, Name und Status. Die Seite eines Platzes zeigt seine Fahrzeuge
  als Kacheln wie in der Fahrzeugliste – mit Titelbild, Stempel („In
  Wartung", „Nicht einsatzbereit"), Status und Fristen –, dazu Zähler,
  Funkgruppen und Funkgeräte mit Sprung in die jeweilige Akte.
  Gezeigt wird nur, was die Person in den Modulen auch sehen darf. Der
  Name des Menüpunkts ist in den Einstellungen änderbar.
* **Funkgeräte und Gruppen:** Eine Gruppe (Koffer, Ladeschale, Satz)
  bekommt ihren Platz – etwa „Funkraum › Regal 2" – und jedes Gerät kann
  einen eigenen haben, etwa die Feststation im Zugtruppraum. Ein Gerät
  ohne eigenen Platz gilt am Platz seiner Gruppe. Geräteseite, Gruppenseite
  und Liste zeigen den Pfad, die Platzseite ihre Gruppen und Geräte. Die
  freien Felder „Standort" und „Lagerort" bleiben für Hinweise wie
  „oberstes Fach". Material folgt.

## Entfernungen (!! TEST !!)

Luftlinie und Fahrstrecke von der Unterkunft zu einem Ziel: auf der
Terminseite neben „Navigation starten", in der Liste der THW-Kontakte
hinter jeder Anschrift und an der Veranstaltung unter dem Ort. Etwa
„38 km · etwa 45 min · (Luftlinie 29 km)".

**Testbetrieb.** Die Zahlen kommen von zwei öffentlichen, kostenlosen
Diensten ohne Zusage: **Nominatim** (OpenStreetMap) übersetzt Anschriften
in Koordinaten, der **OSRM-Demoserver** rechnet die Fahrstrecke. Beide
können langsam sein oder wegfallen und vertragen keine Last. Darum ist
alles mit **!! TEST !!** gekennzeichnet und so gebaut, dass es die Dienste
schont:

* Standardmäßig **aus**; Hauptschalter in Verwaltung → Einstellungen →
  Entfernungen. Aus heißt: nichts wird angefragt, gemerkte Entfernungen
  bleiben sichtbar.
* **Warteschlange mit Pause.** Jede unbekannte Adresse und jede unbekannte
  Strecke wird vorgemerkt. Der minütliche Abruf nimmt sich genau **eine**
  Anfrage vor – und nur, wenn seit der letzten die eingestellte Pause
  (Vorgabe 120 Sekunden) vergangen ist. Dreißig Dienststellen brauchen
  also rund eine Stunde für die Adressen und noch einmal so lang für die
  Strecken.
* **Einmal gefragt, immer gemerkt.** Dieselbe Adresse und dieselbe Strecke
  gehen nie zweimal hinaus. Beim ersten Aufruf einer Seite steht „wird
  ermittelt …", später die Zahl; die Luftlinie erscheint, sobald die
  Koordinaten da sind.
* Antwortet ein Dienst mit „zu viele Anfragen" (HTTP 429), bleibt der
  Eintrag offen und wird später erneut versucht; eine nicht gefundene
  Adresse ist endgültig – meist hilft eine genauere Schreibweise.

**Einrichten:** Der Unterkunft unter Stell- und Lagerplätze die Lage geben
(GPS-Koordinaten), dann in Verwaltung → Entfernungen diesen Platz als
Ausgangspunkt wählen und in den Einstellungen den Hauptschalter setzen.
„Dienststellen vormerken" stellt alle Anschriften der THW-Kontakte in die
Reihe. Wer OSRM oder Nominatim selbst im Netz betreibt, trägt die eigene
Adresse in den Einstellungen ein – dann ist es kein Test mehr, die
Kennzeichnung bleibt trotzdem.

**Nicht geokodiert** werden Kontakte: das sind Privatadressen.

## KI-Auswertung der Dateien (Ollama)

Ein Ollama im eigenen Netz fasst hochgeladene Dateien zusammen und vergibt
Schlagwörter: Dokumente und Fotos der Fahrzeugakte und der
Instandsetzungsaufträge, Dateien an Veranstaltungen, Anhänge an Terminen,
Bilder der Stell- und Lagerplätze, Anlagen der Wünsche, Belege der
Ausgaben und Einnahmen und die Dokumente der Dateiablage. Unter jeder Datei stehen dann zwei bis vier Sätze und
Schlagwort-Chips; ein Klick auf ein Schlagwort öffnet die **Dateisuche**,
die über alle Ablagen hinweg sucht – jeder sieht nur, was er auch sonst
sehen darf. Alle Dateien in einem Baum zeigt die **Dateiablage** (eigener
Abschnitt oben).

**Ausgeschaltet ist der Normalzustand.** Der Hauptschalter steht in
Verwaltung → Einstellungen → KI-Auswertung. Solange er aus ist, wird
nichts eingereiht, keine Verbindung aufgebaut und nichts verändert; schon
vorhandene Zusammenfassungen bleiben sichtbar und lassen sich weiter von
Hand bearbeiten. Jede Ablage hat zusätzlich einen eigenen Schalter.

**Datenschutz:** Die Adresse von Ollama muss im eigenen Netz liegen –
private IP-Adressen (10.x, 172.16–31.x, 192.168.x), Rechnernamen ohne
Punkt oder Namen auf .local, .lan, .home, .internal. Öffentliche Adressen
nimmt die Einstellung nicht an; die Dokumente verlassen das Haus nicht.

**Einrichten:**

1. Auf einem Rechner im Netz [Ollama](https://ollama.com) installieren und
   ein Modell laden: `ollama pull qwen2.5:7b` für Texte, optional
   `ollama pull llava:7b` für Bilder und gescannte PDFs. Ollama muss aus
   dem Netz erreichbar sein (`OLLAMA_HOST=0.0.0.0`).
2. In den Einstellungen Adresse und Modellnamen eintragen, Hauptschalter an.
3. Verwaltung → KI-Auswertung: „Verbindung testen" zeigt, ob Ollama
   antwortet und ob die eingetragenen Modelle dort liegen.
4. Neue Uploads werden ab dann ausgewertet. „Vorhandene Dateien nachholen"
   reiht den Bestand ein.

**Ablauf:** Beim Hochladen landet die Datei in einer Warteschlange. Der
minütliche Abruf (derselbe wie für Stein.APP, Divera und die Sicherung)
nimmt sich jeweils bis zu drei Dateien vor; je nach Rechner dauert eine
Datei einige Sekunden bis gut eine Minute. Texte aus PDFs liest
`pdftotext` (im Add-on enthalten), Office-Dateien (docx, xlsx, pptx, odt,
ods, odp) werden direkt gelesen, Textdateien sowieso. Bilder und PDFs ohne
Text (gescannt) gehen als Bild ans Vision-Modell – ohne Vision-Modell
werden Bilder gar nicht erst eingereiht. Nach drei Fehlversuchen (etwa
weil Ollama nicht antwortet) bleibt ein Auftrag als „fehlgeschlagen"
liegen; dauerhafte Gründe wie eine unlesbare Dateiart werden nicht
wiederholt. Die Verwaltungsseite zählt die Gründe und bietet
„Fehlgeschlagene erneut" an – etwa nachdem ein Vision-Modell eingetragen
wurde. „Alles neu auswerten" schickt sämtliche Dateien noch einmal durch,
etwa nach einem Modellwechsel. Ist Ollama gar nicht erreichbar – der
Rechner schläft, das Netz ist weg –, verbraucht das keinen Versuch: der
Auftrag geht zurück in die Reihe, die Warteschlange ruht zehn Minuten und
probiert es dann von selbst wieder. Ein Rechner, der nachts in den
Ruhezustand geht, sollte das also nicht tun, solange Dateien warten.

**Nachbessern:** Wer die Datei bearbeiten darf, kann unter ihr
„KI-Auswertung bearbeiten" aufklappen, Zusammenfassung und Schlagwörter
ändern, die Datei neu auswerten lassen oder die Auswertung entfernen. Beim
Löschen einer Datei verschwindet ihre Auswertung mit.

**Grenzen:** Ein 7B-Modell macht Fehler – Beträge und Daten im Text lieber
in der Datei nachsehen. Die Zusammenfassung ist eine Lesehilfe und ein
Suchindex, kein Beleg.

## Sicherheitslücke PHP2Shell (Oktober 2026)

Am 21.10.2026 hat das PHP-Projekt zwei kritische Lücken geschlossen
(CVE-2026-109618, CVE-2026-109619, „PHP2Shell"): unauthentifizierte
Codeausführung über Multipart-Anfragen und den Sitzungs-Upload-Fortschritt,
ausgelöst beim Einlesen der Anfrage, vor jedem Skript und unabhängig von der
Anwendung. Behoben ab PHP 8.5.12, 8.4.27, 8.3.36 und 8.2.35; PHP 8.1 und
älter bekommen keine Releases mehr.

**Wo wir stehen**

* **Add-on:** PHP kommt aus den Alpine-Paketen des Home-Assistant-Basisimages.
  Beim Bauen prüft das Add-on die Fassung gegen die gepatchten, versucht bei
  Bedarf das Paket aus Alpine edge und warnt, wenn beides zu alt ist. Die
  Verwaltungsseite zeigt die laufende PHP-Fassung mit Urteil. Solange kein
  gepatchtes PHP da ist, greifen die vom PHP-Projekt empfohlenen Maßnahmen
  (`session.upload_progress.enabled=Off`, `fatal_error_backtraces=Off`,
  `memory_limit=-1`, kleine Anfragen, ein FPM-Worker je Anfrage) – sie
  mindern, ersetzen aber kein Update. Das Add-on ist über die
  Home-Assistant-Oberfläche nur für angemeldete Personen erreichbar; ein
  direkt freigegebener Port (Add-on-Konfiguration → Netzwerk) sollte bis zum
  Update nicht aus dem Internet erreichbar sein.
* **Connector:** läuft auf einem fremden Webserver mit dem PHP des Hosters.
  „Ist der Connector sauber?" meldet seit dieser Fassung einen Alarm, wenn
  dort ein verwundbares PHP läuft; auch die Connector-Seite zeigt es. Beheben
  kann das nur der Hoster – in dessen Verwaltung die PHP-Fassung auf eine
  gepatchte umstellen (8.4.27 oder neuer). Der Connector selbst nutzt weder
  Sitzungen noch Uploads, PHP liest Multipart-Anfragen aber trotzdem ein.

**Sobald Alpine die gepatchte Fassung liefert:** die nächste Add-on-Fassung
einspielen (jede Fassung baut das Image neu), dann in der Verwaltung prüfen,
dass die Meldung grün ist. Die php.ini-Maßnahmen können danach bleiben.

### Nachtrag: Sicherheitsfassungen vom 19.11.2026, Alpine edge

Am 19.11.2026 hat das PHP-Projekt mit 8.5.13, 8.4.28, 8.3.37 und 8.2.36
weitere Sicherheitsfassungen veröffentlicht: 18 Meldungen, die schwersten als
„kritisch" eingestuft (nach Angabe des Projekts nur bei ungewöhnlicher
Einrichtung). Für OV-Multitool zählen vor allem:

* Codeausführung über den Zeitzonen-Zwischenspeicher (CVE-2026-129496),
* Codeausführung über teilweise überschriebene Sitzungsdateien und über
  abweichende Sitzungs-Serialisierer (CVE-2026-126714, CVE-2026-115560),
* eingeschleuste Anfragen in PHP-FPM über einen ungelesenen Anfragerumpf
  (CVE-2026-129289) und eine Rechteausweitung im FPM (CVE-2026-129291),
* Daten im Klartext bei Adressen mit `HTTPS://` in gemischter Schreibweise
  (CVE-2026-128064).

**Was sich am Add-on ändert (ab 2.1.95.1):**

* Der Bau stellt die Paketquellen des Basisimages von der stabilen
  Alpine-Fassung auf **Alpine edge** um und zieht alle Pakete nach. Dort lag
  PHP 8.5.13 schon, als Alpine 3.24 noch 8.5.12 lieferte. Greift die
  Umstellung nicht, bricht der Bau ab – das Add-on bleibt dann auf der
  bisherigen Fassung, statt unbemerkt auf dem alten Stand weiterzulaufen.
* Die Prüfung beim Bauen, die Meldung in der Verwaltung und der Alarm in
  „Ist der Connector sauber?" gelten jetzt für die Fassungen vom 19.11.2026.
  Ein Connector braucht beim Hoster **8.4.28 oder neuer** (bzw. 8.5.13,
  8.3.37, 8.2.36).

**Was edge bedeutet:** Alpine edge ist der Entwicklungszweig – immer die
neuesten Pakete, aber ohne feste Fassung. Jeder Bau (also jedes Update des
Add-ons) holt den Stand dieses Tages; ein Paket kann dort auch einmal
kaputt sein. Scheitert ein Update am Bau, läuft die bisherige Fassung
weiter. Auch MariaDB kommt aus edge: Springt sie dort auf eine neue
Hauptfassung, stellt sie das Datenverzeichnis beim ersten Start um – zurück
auf eine ältere Fassung geht es danach nur über eine Sicherung. Vor jedem
Update deshalb eine Sicherung anlegen (*Verwaltung → Sicherung*).

### Nachtrag: Sicherheitsfassungen vom 17.12.2026

Am 17.12.2026 sind 8.5.14, 8.4.29, 8.3.38 und 8.2.37 erschienen, mit 15
Meldungen. Die kritischen setzen etwas voraus, das es im **Add-on** nicht
gibt: PHP als Apache-Modul (CVE-2026-151113, CVE-2026-150630), den
JIT-Übersetzer (CVE-2026-150691), den Zeichensatz `gb18030`
(CVE-2026-151070) oder `escapeshellcmd()` mit alten Zeichensätzen
(CVE-2026-128988). Treffen können das Add-on zwei kleinere:

* Abgebrochene Anfragen hinterlassen temporäre Dateien und können die Platte
  füllen (CVE-2024-8928).
* OPcache kann PHP-Prozesse abstürzen lassen (CVE-2026-150690).

**Connector:** Betreibt der Hoster PHP als Apache-Modul, können dort die
beiden Apache-Lücken zählen. Er braucht **8.4.29 oder neuer** (bzw. 8.5.14,
8.3.38, 8.2.37). Ab 2.1.105.1 gelten die Prüfung beim Bauen, die Meldung in
der Verwaltung und der Alarm in „Ist der Connector sauber?" für diese
Fassungen.

### Nachtrag: nginx, Sicherheitsfassungen vom 18. und 23.11.2026

Das nginx-Projekt hat am 18.11.2026 mit 1.30.7 (stabil) und 1.31.9 eine
Reihe von Lücken geschlossen – in HTTP/2, HTTP/3, im `resolver`, bei `alias`
mit `try_files` und in den Mail- und Stream-Modulen (u. a. CVE-2026-123007,
CVE-2026-125283) – und am 23.11.2026 mit 1.30.8 und 1.31.10 eine weitere bei
TLS 1.3 mit `ssl_early_data` (CVE-2026-132779).

**Das Add-on war davon nicht betroffen:** Sein Webserver lauscht ohne TLS auf
einem inneren Port hinter dem Ingress von Home Assistant und nutzt weder
HTTP/2 oder HTTP/3 noch `resolver` oder `alias`. Geprüft wird die Fassung
seit 2.1.99.1 trotzdem, so wie bei PHP:

* Der **Bau** meldet, ob die von Alpine edge gelieferte Fassung mindestens
  1.30.8 (bzw. 1.31.10) ist, und warnt sonst.
* ***Verwaltung*** zeigt die laufende nginx-Fassung und ihr Urteil unter der
  Zeile zu PHP.

nginx kommt wie alles andere bei jedem Bau aus Alpine edge – ein Update des
Add-ons holt die Fassung des Tages. Der Webserver eines **Connectors** gehört
zu dessen Webspace und wird hier nicht geprüft; läuft dort nginx mit TLS, ist
das die Stelle, an der diese Lücken zählen.

## Menü

Das Menü ist ein Baum mit zwei Ebenen: oben stehen einzelne Module und
**Gruppen**, in einer Gruppe ihre Module.

* **Am Desktop** klappt ein Klick auf eine Gruppe ihre Module als zweite
  Zeile unter der Leiste auf. Die Gruppe der Seite, auf der man gerade ist,
  steht von vornherein offen; ein Klick daneben oder Esc bringt sie zurück.
* **Am Handy** steht die Leiste unten. Ein Tipp auf eine Gruppe öffnet ein
  Blatt über der Leiste mit großen Tippflächen in zwei Spalten; Tippen
  daneben oder auf ✕ schließt es. In Ruhe ist alles zu, damit nichts den
  Inhalt verdeckt. Die Leiste selbst lässt sich seitlich wischen.
* Wer in einer Gruppe nur **ein** Modul sehen darf, bekommt dieses Modul
  direkt in die Leiste; Gruppen ohne sichtbares Modul erscheinen nicht.

Ohne eigene Einstellung gilt der **Grundvorschlag**:

| Eintrag | Module |
|---|---|
| Übersicht | – |
| Einsatz | Einsätze, Karten |
| Planung | Wünsch dir was, Budget, Aufgaben |
| Termine | Kalender, Besprechungen, Veranstaltungen, Abstimmungen |
| Kontakte | Kontakte, THW-Kontakte, Newsletter |
| Technik | Fahrzeuge, Funkgeräte, SIM-Karten, Tankkarten, STAN |
| Unterkunft | Unterkunft, Standorte, Verbrauch, Getränke |
| Dateiablage | – |
| Verwaltung | – |

Unter **Verwaltung → Menü** baut die Administration den Baum um – für alle:

* **Gruppen** anlegen, umbenennen (Name und ein kurzes Zeichen) und
  auflösen; beim Auflösen stehen die Module danach einzeln an derselben
  Stelle.
* **Module umhängen**: an jedem Modul die Auswahl „oberste Ebene" oder eine
  Gruppe, dann *Umhängen*.
* **Reihenfolge**: ▲ und ▼ an jedem Eintrag – auf der obersten Ebene und
  innerhalb einer Gruppe.
* **Grundvorschlag wiederherstellen** setzt alles zurück; **Alles auf eine
  Ebene** löst alle Gruppen auf, die Leiste zeigt dann wieder jedes Modul
  einzeln.

Kurze Gruppennamen lohnen sich: Am Handy hat jeder Eintrag der Leiste nur
wenig Platz. Kommt mit einem Update ein Modul dazu, steht es von selbst im
Menü – im Grundvorschlag an seinem Platz, in einem eigenen Baum auf der
obersten Ebene vor der Verwaltung.

## Bibliotheken und Lizenzen

OV-Multitool bringt drei Bibliotheken anderer mit, jede als eigene,
unveränderte Datei unter `public/assets/`, ihr Lizenztext daneben:

| Bibliothek | Wofür | Urheber | Lizenz |
|---|---|---|---|
| [einsatzauftrag](https://github.com/wattnpapa/einsatzauftrag) | Einsatzauftrag „Fb Fü 3" als PDF | Johannes Rudolph | EUPL-1.2 |
| [jsPDF](https://github.com/parallax/jsPDF) | PDF im Browser erzeugen | James Hall, yWorks GmbH u. a. | MIT |
| [qrcode-generator](https://github.com/kazuhikoarase/qrcode-generator) | QR-Codes zeichnen | Kazuhiko Arase | MIT |

Die Seite **Bibliotheken und Lizenzen** (Verweis im Fuß jeder Seite) nennt
zu jeder den Stand, die Quelle und den vollständigen Lizenztext, dazu die
Dienste, die zur Laufzeit genutzt werden (OpenStreetMap, OSRM, Ollama), und
woher geholte Kartensymbole stammen.

*einsatzauftrag* steht unter der EUPL-1.2. Sie wird unverändert
mitgeliefert – ihre TypeScript-Quellen sind nur in eine Browser-Datei
übersetzt –, mit Urhebervermerk, Lizenztext und der Adresse des Quelltexts;
OV-Multitool ruft sie ausschließlich über ihre öffentliche Schnittstelle
auf. Aktualisiert wird mit `scripts/einsatzauftrag-aktualisieren.sh`
(braucht Node.js); danach den Stand in `src/lib/lizenzen.php` nachziehen.
Kommt eine weitere Bibliothek dazu, gehört sie in diese Liste und ihr
Lizenztext als `LICENSE` in ihren Ordner.

## Rollen

| Rolle | Darf |
|---|---|
| Mitglied | Wünsche anlegen und die eigenen bearbeiten, abstimmen, kommentieren, Aufgaben im eigenen Zuständigkeitsbereich bearbeiten; je nach Einstellung Schäden melden und offene Aufträge bearbeiten, Standort und Journal der Fahrzeuge ergänzen, Einsätze und Karten ansehen, Einsätze erfassen, Symbole auf Karten setzen |
| Leitung | zusätzlich: alle Wünsche bearbeiten, Status und Priorität setzen, Budgettöpfe pflegen, alle Aufgaben verwalten, Veranstaltungen anlegen und die Gästeliste führen, Einsätze erfassen und löschen, Einsatzaufträge schreiben, Veranstaltungen in Einsätze umwandeln, Karten und Symbolbibliothek pflegen |
| Administration | zusätzlich: Benutzerverwaltung, Auswahllisten, Einstellungen, Menü, Divera-Anbindung, Protokoll |

## Prüfungen für Entwickler

Im Ordner `tests/` liegen rund 1.900 Prüfungen ohne Datenbank: jede
`t_*.php` prüft ein Modul mit Attrappen für die Datenbank und schreibt am
Ende „N bestanden, M fehlgeschlagen". `php tests/alle.php` führt alle aus,
`php tests/alle.php verbrauch` nur die passenden. Braucht PHP 8.2 oder neuer
mit mbstring, openssl, zip und gd; auf Rechnern ohne mbstring hilft
`OVB_PHP_ARGS="-d auto_prepend_file=tests/mb_shim.php"`. Bei jedem Push
laufen die Prüfungen auf GitHub (Actions → Prüfungen), dazu ein
Syntaxlauf über alle PHP-Dateien der Anwendung und des Connectors.

Die Sicherung lässt sich zusätzlich gegen eine echte MariaDB durchspielen:
`tests/rundlauf_sicherung.php` baut Schema, Wanderungen und Grunddaten in
einer leeren Datenbank auf, trägt Daten mit fiesen Werten und Dateien ein,
sichert, verändert alles, stellt wieder her und vergleicht Tabellen,
Zeilen, Prüfsummen, AUTO_INCREMENT und Dateien. Der Kopf der Datei nennt
den Docker-Aufruf; der Lauf leert die angegebene Datenbank und verlangt
deshalb `OVB_RUNDLAUF=ja`.

## Wenn etwas klemmt

Das Protokoll des Add-ons zeigt jeden Schritt an. Zeilen mit `[run]` kommen vom
Startskript (Datenbank), Zeilen mit `[setup]` von der Einrichtung der Anwendung.

* **„Keine Verbindung zur Datenbank"** bei externer Datenbank: `db_host`,
  `db_user` und `db_password` gehören zusammen und müssen alle gesetzt sein.
* **Das Startpasswort ist weg**: unter *Konfiguration* ein `admin_password`
  setzen hilft nicht – der Zugang wird nur beim ersten Start angelegt. In dem
  Fall über einen anderen Administrator-Zugang zurücksetzen.
* **Nach einem Neustart fehlen Daten**: prüfen, ob das Add-on wirklich die
  eigene Datenbank nutzt (Protokollzeile „Eigene Datenbank wird verwendet").
* **Auswahllisten enthielten jeden Eintrag mehrfach**: Das war ein Fehler in
  Fassungen vor 1.3.0. Beim Start ab 1.3.0 wird das einmalig bereinigt; die
  Protokollzeilen mit `Wanderung 001` zeigen, was zusammengeführt wurde. Der
  Stand davor liegt als Tabelle `list_items_backup_dedupe` in der Datenbank.
