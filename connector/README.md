# OV-Multitool-Connector

Briefkasten für alles, was von außen zu OV-Multitool hereinkommt. Er läuft auf
einem öffentlich erreichbaren Webserver mit PHP 8.1 oder neuer und hat zwei
Aufgaben:

* **Fahrzeuge** – Standortmeldungen aus dem QR-Code im Fahrzeug. Wer ihn
  scannt, landet auf einer kleinen Seite und kann einmalig oder im Takt den
  Standort melden.
* **Veranstaltungen** – Einladungen. Hinter einer kurzen Adresse
  (`https://i.example.de/AB23CD`) steht eine Seite mit Titel, Zeitpunkt und
  Ort; dort sagt man zu, ab, kündigt Begleiter an oder nennt eine Vertretung.
* **Bestand** – „ist am Lagerort". Am Funkgerät oder am Koffer hängt ein
  QR-Code; ein Tipp meldet, dass das Gerät da ist – bei einer Gruppe wahlweise
  „alle 8 Geräte" oder eine kleinere Zahl.
* **Zähler** – Zählerstand melden. Am Strom-, Gas- oder Wasserzähler hängt
  ein QR-Code; wer abliest, tippt den Stand ein.
* **Getränke** – „ist leer" oder „wird knapp". Am Lagerplatz oder Kühlschrank
  hängt ein QR-Code; die Seite listet die Getränke, ein Tipp meldet den
  Stand, wahlweise mit der Zahl der Kästen, die noch da sind.
* **Strichliste** – ein NFC-Tag je Getränk am Kühlschrank. Handy dranhalten,
  und der Strich entsteht von selbst für den Namen, der auf dem Handy
  hinterlegt ist. Auf derselben Seite lassen sich die Tags beschreiben
  (Chrome auf Android).
* **Einweisung** – Einweisung in Fahrzeuge melden. In der Fahrzeughalle hängt
  ein QR-Code; die Seite fragt den Namen, den Einweisenden und die Fahrzeuge
  ab. Daraus entsteht in OV-Multitool der Vordruck für die Helferakte.
* **Funkmessung** – Feldstärke und Funkzelle des Digitalfunks melden. Die
  Seite fragt ab, was am Funkgerät steht; Standort, Genauigkeit und Uhrzeit
  legt das Handy dazu. Ohne Netz merkt sich das Handy die Messung und
  schickt sie später.
* **Newsletter** – der Abmeldelink. Jede Newsletter-Mail trägt einen Link
  hierher; ein Klick und eine Bestätigung, und OV-Multitool setzt die Adresse
  auf seine Sperrliste.
* **Abstimmungen** – Umfragen mit einer oder mehreren Seiten, in OV-Multitool
  gestaltet. Hinter einer kurzen Adresse oder einem QR-Code steht die
  Umfrageseite; sie nimmt nur im Zeitfenster an. Die Antworten kommen
  verschlüsselt an und sind nach dem Abholen gelöscht.

Beides ohne Anmeldung, ohne Zugang zu OV-Multitool und ohne Home Assistant.
Welche der beiden Aufgaben ein Connector übernimmt, steht in OV-Multitool unter
*Verwaltung → Connectoren*; es können auch beide sein, und es können mehrere
Connectoren nebeneinander stehen.

## Was der Connector nicht kann

Er kann die Meldungen **nicht lesen**. Handy und Browser verschlüsseln sie an
Ort und Stelle für den öffentlichen Schlüssel von OV-Multitool (ECDH auf P-256,
dann AES-256-GCM). Hier liegt nur Geheimtext, und der wird beim Abholen
gelöscht.

Er weiß auch **nicht, um wen es geht**:

* Von den Zugängen der Fahrzeuge und den Einladungscodes sind nur
  **Prüfsummen** (SHA-256) gespeichert, nie die Codes selbst. Aus einer
  erbeuteten `daten/einladungen.json` lässt sich keine gültige Einladung bauen.
* **Fahrzeuge:** Bezeichnung und Kennzeichen stehen im **Anker der Adresse**,
  also hinter dem `#`. Browser schicken den Anker nicht an den Server; die
  Melde-Seite setzt ihn selbst ein.
* **Veranstaltungen:** Titel, Zeitpunkt, Ort und der Hinweistext liegen im
  Klartext hier – die Einladungsseite muss sie zeigen. **Wer eingeladen ist,
  steht nicht hier**: keine Namen, keine Adressen, keine Rückmeldungen im
  Klartext.
* **Zähler:** Gespeichert sind nur die Prüfsumme des Zugangs, die Art und die
  Einheit – ohne die ließe sich „kWh" nicht schreiben. Name, Nummer und die
  gemeldeten Stände kennt der Server nicht.
* **Getränke:** Je Zugang nur die Prüfsumme und die Namen der Getränke mit
  Gebinde – die Seite muss „Wasser · Kasten" schreiben können. Welcher
  Lagerplatz es ist, steht im Anker der Adresse; die Meldungen sind
  verschlüsselt.
* **Strichliste:** Der Name liegt im Cookie des Handys (`ovb_strich`, 400
  Tage), aber nur als Geheimtext. Der Schlüssel steht im NFC-Tag hinter dem
  `#` und erreicht den Server nie. Wer wofür einen Strich macht, ist
  verschlüsselt.
* **Einweisung:** Die Fahrzeugliste (Bezeichnung, Hersteller, Typ) liegt hier
  nur als Geheimtext. Der Schlüssel steht im QR-Code hinter dem `#` und
  erreicht den Server nie; erst der Browser entschlüsselt. Der Connector
  kennt also weder die Fahrzeuge noch – die Meldungen sind verschlüsselt –
  die Namen.
* **Funkmessung:** Feldstärke, Funkzelle, Standort, Uhrzeit und Name werden
  im Browser gemeinsam verschlüsselt. Hier liegt, wann ein Paket ankam –
  nicht, was drinsteht. Vom Zugang ist nur eine Prüfsumme gespeichert. Die
  Warteschlange auf dem Handy enthält ebenfalls nur Geheimtext.
* **Newsletter:** Vom Abmeldelink kennt der Connector nur eine Kennung, die
  OV-Multitool je Adresse errechnet hat – nie die Adresse selbst. Er merkt
  sich die Kennung, bis sie abgeholt ist.
* **Abstimmungen:** Titel, Beschreibung, Zeitfenster und die Fragen liegen im
  Klartext hier – die Umfrageseite muss sie zeigen. Vom Code nur die
  Prüfsumme. **Die Antworten nicht:** Sie werden im Browser verschlüsselt,
  liegen hier nur als Geheimtext und werden beim Abholen gelöscht.
* **Bestand:** Gespeichert sind nur die Prüfsumme des Zugangs, ob es ein
  einzelnes Gerät oder eine Gruppe ist und wie viele Geräte dazugehören – ohne
  diese Zahl ließe sich „alle 8 Geräte" nicht schreiben. Bezeichnung und
  Lagerort stehen im **Anker der Adresse** und erreichen den Server nie.

Ein Unterschied bleibt: Den Einladungscode bekommt der Server beim Aufruf zu
sehen, sonst könnte er die Seite nicht ausliefern. Gespeichert wird er nicht,
und für sich genommen sagt er nichts darüber aus, wer ihn bekommen hat.

Und er **zeigt nichts**: Seine Startseite verrät weder, wie viele Fahrzeuge
oder Einladungen er kennt, noch ob gerade etwas wartet, noch welche Fassung
er hat. Dort steht nur ein Feld für den Einladungscode – für alle, die von
der Einladung nur den Code abgetippt haben. Wie es ihm geht, fragt OV-Multitool
signiert ab: *Verwaltung → Connectoren → Zustand abfragen*.

## Einrichten

1. Den Ordner `connector/` auf den Webserver legen.
2. Das Dokumentenverzeichnis auf **`connector/public`** zeigen lassen.
   Liegt `daten/` im Web, wären Kopplungscode und Protokoll erreichbar; für
   Apache liegt vorsichtshalber eine `.htaccess` darin.
3. Die Startseite einmal im Browser aufrufen. Dabei legt der Connector
   `daten/` an und schreibt einen Kopplungscode nach
   `daten/kopplungscode.txt`.
4. Den Code per FTP oder SSH holen — er steht bewusst nicht auf der Webseite.
5. In OV-Multitool unter *Verwaltung → Connectoren* einen Connector anlegen,
   Adresse und Code eintragen, die Verwendung ankreuzen und koppeln.

Danach tauschen beide Seiten ihre öffentlichen Schlüssel aus, der Code ist
verbraucht, und jede weitere Anfrage ist signiert.

Neu koppeln: auf dem Server `daten/kopplung.json` löschen, dann beginnt es
wieder bei Schritt 3.

## Kurze Einladungsadressen

Einladungen sollen auf Papier kurz sein. Ohne weiteres Zutun lautet die
Adresse `https://ov.example.de/connector/index.php?e=AB23CD` – das geht, ist
aber nichts zum Abtippen.

Schöner ist ein eigener Name für dieselbe Installation, etwa
`https://i.example.de`. In OV-Multitool wird er beim Connector als *kurze
Adresse* eingetragen, dann stehen Einladungen so auf dem Papier:

```
https://i.example.de/AB23CD
```

Auch `https://i.example.de/e/AB23CD` führt zur selben Seite – falls
Einladungen einmal mit dem Zusatz `/e/` verschickt wurden, kommen die
Gäste trotzdem an.

Der Webserver muss den Code auf `index.php` umschreiben. Für **Apache** liegt
die Regel bereits in `public/.htaccess` (dafür `AllowOverride All` oder die
Regel direkt in den vHost). Für **nginx**:

```nginx
server {
    server_name i.example.de;
    root /var/www/connector/public;
    index index.php;

    # /AB23CD und /e/AB23CD -> index.php?e=AB23CD
    location ~ "^/(?:e/)?([0-9A-Za-z]{4,16})/?$" {
        try_files $uri /index.php?e=$1;
    }

    location / { try_files $uri $uri/ /index.php?$query_string; }

    location ~ \.php$ {
        include fastcgi_params;
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
    }
}
```

## Voraussetzungen

* PHP 8.1+ mit `openssl` und `json`
* HTTPS – ohne verschlüsselte Verbindung lehnt der Connector alles ab
* Schreibrecht auf `connector/daten/`

## Sicherheit in Stichworten

* **Kopplung:** 72 Bit Zufall, zehn Fehlversuche je Stunde, danach Sperre.
* **Anfragen von OV-Multitool:** ECDSA-signiert, höchstens fünf Minuten alt,
  jede Einmalkennung nur einmal, der Zweck steht mit in der Signatur.
* **Antworten:** signiert der Connector, damit OV-Multitool die Gegenseite prüfen
  kann.
* **Meldungen von außen:** bewusst ohne Anmeldung — wer den QR-Code oder die
  Einladung hat, darf melden. Begrenzt auf 120 Standortmeldungen je Fahrzeug
  und Stunde, 20 Rückmeldungen je Einladung und Stunde sowie 300 je Anschluss;
  höchstens 500 unabgeholte je Zugang, größere Pakete als 4 KB (Standort) bzw.
  8 KB (Rückmeldung) werden abgewiesen.
* **Bestandsmeldungen:** 60 je Zugang und Stunde.
* **Zählerstände:** 30 je Zugang und Stunde.
* **Durchprobieren:** 60 Fehlgriffe je Anschluss und Stunde, danach 429. Wer
  die richtige Adresse hat, darf sie beliebig oft öffnen — gezählt wird nur,
  was ins Leere greift, beim Öffnen wie beim Absenden. Wer seine Fehlgriffe
  aufgebraucht hat, bekommt bei Einladungen und Abstimmungen eine Stunde lang
  auch auf einen richtigen Code keine Antwort — sonst verriete die Antwort,
  welcher Code stimmt. Bei IPv6 zählt das Netz (/64), nicht die einzelne
  Adresse.
* **Abholen mit Quittung:** Was OV-Multitool abholt, bleibt liegen, bis es
  beim nächsten Abholen den Empfang bestätigt — erst dann wird gelöscht. Geht
  eine Antwort unterwegs verloren, kommt dasselbe noch einmal. Ein älteres
  OV-Multitool ohne Quittung wird wie bisher bedient: gelöscht beim Abholen.
* **Die beiden offenen Seiten** laufen mit `Content-Security-Policy`
  (nur eigenes Skript, keine fremden Quellen), `frame-ancestors 'none'` gegen
  Einbetten und `Cache-Control: no-store`.
* **Aufräumen:** Was nach 30 Tagen niemand abgeholt hat, wirft der Connector
  weg. Das Protokoll hält nur fest, *dass* etwas passiert ist — ohne Codes,
  ohne Zugänge, ohne Inhalte.
* **Rückmeldefrist:** Steht bei der Veranstaltung eine, nimmt der Connector
  danach nichts mehr an.
* **Zurückziehen:** In OV-Multitool den QR-Code oder den Einladungscode neu
  erzeugen oder die Person von der Gästeliste nehmen — beim nächsten Abgleich
  verwirft der Connector auch die wartenden Meldungen dazu.
* **Ablage:** nur Prüfsummen der Zugänge und Codes, verschlüsselte Meldungen,
  Zeitstempel und die Angaben, die auf der Einladungsseite stehen müssen.
* **Zahlen nur signiert:** Bestand und Wartendes gibt der Connector allein
  dem gekoppelten OV-Multitool heraus (`?p=zustand`), nicht der Startseite.
  Solange die Kopplung aussteht, steht dort die Einrichtungsanleitung – zu dem
  Zeitpunkt gibt es noch nichts zu verraten.

## Impressum und Datenschutz

Jede offene Seite hat eine Fußzeile mit Betreiber, Impressum und
Datenschutz. Die drei Angaben werden in OV-Multitool gepflegt (*Verwaltung →
Einstellungen → Connector*) und signiert an jeden gekoppelten Connector
geschickt – beim Speichern, beim Koppeln und beim Abruf, sobald sie sich
ändern. Der Connector nimmt nur Web-Adressen an (`http://` oder `https://`)
und lässt alles andere leer. Solange nichts geschickt wurde, zeigt die
Fußzeile nichts.

## Ist der Connector sauber?

OV-Multitool kann das prüfen: *Verwaltung → Connectoren → Connector prüfen*,
auf Wunsch täglich mit Nachricht an die Leitung. Die Prüfung hat zwei Teile:

* **Selbstprüfung** (signierte Anfrage `?p=pruefung`): Der Connector meldet
  jede Datei unter `public/` und `src/` mit SHA-256, dazu Befunde – Dateien,
  die nicht zu ihm gehören, Ausführbares in `daten/`, eine Ablage im
  Dokumentenverzeichnis, beschreibbare Programmdateien, `display_errors`.
* **Eigener Maßstab:** OV-Multitool bringt die Prüfsummen der Fassung mit, die
  es kennt (`connector-manifest.json`), und vergleicht: geändert, fehlt,
  fremd. Zusätzlich holt es die Skripte, die Besucher im Browser ausführen
  (`assets/*.js`), **selbst über das Netz** und vergleicht sie – ein
  manipulierter Server kann in der Selbstprüfung lügen, aber nicht darüber,
  was er ausliefert. Dazu Stichproben: Ist `daten/` von außen erreichbar,
  nimmt `?p=zustand` unsignierte Anfragen an, fehlen Sicherheitskopfzeilen?

Nach jeder Änderung an `public/` oder `src/` die Prüfsummen neu festhalten:

```
php bin/manifest.php
```

Das schreibt `manifest.json` hier und `ov-budget/src/connector-manifest.json`.

Was die Prüfung **nicht** kann: einen Server erkennen, der die Selbstprüfung
fälscht *und* die Skripte unverändert ausliefert. Deshalb ist die beste
Vorsorge, dass der Webserver `public/` und `src/` gar nicht beschreiben darf
– dann kann eine Lücke in PHP keine Datei dort ablegen. Die Prüfung sagt, ob
das so ist.

## Was offen bleibt

Drei Dinge lassen sich nicht wegprogrammieren — sie gehören zum Aufbau:

* **Wer den Code hat, darf melden.** Ein abfotografierter QR-Code oder eine
  weitergereichte Einladung funktioniert bis zum Zurückziehen. Deshalb steht in
  der Fahrzeugakte bei jeder Position, woher sie kommt, und in der Gästeliste,
  ob eine Rückmeldung über die Einladung oder von Hand kam. Zurückziehen geht
  jederzeit: neuer QR-Code, neuer Einladungscode, Person von der Liste nehmen.
* **Das Zugriffsprotokoll des Webservers sieht die Codes.** Sie stehen in der
  Adresse (`/AB23CD`), sonst ließe sich die Seite nicht ausliefern. Wer den
  Server betreibt, sollte die Protokolle also kurz halten oder ohne Pfad
  schreiben. In der Anwendung selbst wird nichts davon gespeichert.
* **`X-Forwarded-Proto` wird geglaubt.** Steht ein Proxy davor, muss er den
  Kopf selbst setzen und von außen kommende überschreiben — sonst lässt sich
  die HTTPS-Prüfung damit umgehen. Ohne Proxy zählt nur, was der Webserver
  meldet.

## Dateien

```
connector/
├── public/            <- Dokumentenverzeichnis
│   ├── index.php      Einstieg, alle Aufrufe
│   ├── .htaccess      kurze Einladungsadressen (Apache)
│   └── assets/        Skripte der Seiten – verschlüsseln im Browser:
│                      melden.js, einladung.js, bestand.js, zaehler.js,
│                      umfrage.js, getraenke.js, strich.js, einweisung.js,
│                      funk.js
├── src/
│   ├── connector.php  Ablage, Kopplung, Signaturen, Begrenzungen
│   ├── seite_start.php       Feld für den Einladungscode
│   ├── seite_melden.php      Standort eines Fahrzeugs melden
│   ├── seite_einladung.php   Einladung mit Rückmeldung
│   ├── seite_bestand.php     "ist am Lagerort"
│   ├── seite_zaehler.php     "Zählerstand melden"
│   ├── seite_umfrage.php     Abstimmung
│   ├── seite_getraenke.php   "ist leer" am Lagerplatz
│   ├── seite_strich.php      Strichliste hinter dem NFC-Tag
│   ├── seite_einweisung.php  Einweisung in Fahrzeuge melden
│   ├── seite_funk.php        Funkmessung: Feldstärke und Funkzelle
│   ├── seite_abmelden.php    Abmeldung vom Newsletter
│   └── fuss.php              Betreiber, Impressum, Datenschutz
├── bin/manifest.php   Prüfsummen festhalten
├── manifest.json      Prüfsummen dieser Fassung
└── daten/             wird beim ersten Aufruf angelegt (nicht ins Web!)
```
