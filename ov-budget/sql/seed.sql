-- ============================================================
--  Grunddaten – alles im Adminbereich änderbar
-- ============================================================
SET NAMES utf8mb4;

-- ---------- Fachgruppen / Einheiten des OV ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order) VALUES
('fachgruppe','OV-Stab','ov-stab','#0f766e',10),
('fachgruppe','Zugtrupp','zugtrupp','#0369a1',20),
('fachgruppe','Bergungsgruppe 1','b1','#1d4ed8',30),
('fachgruppe','Bergungsgruppe 2','b2','#1d4ed8',40),
('fachgruppe','FGr N (Notversorgung/Notinstandsetzung)','fgr-n','#7c3aed',50),
('fachgruppe','FGr W (Wassergefahren)','fgr-w','#0891b2',60),
('fachgruppe','FGr R (Räumen)','fgr-r','#b45309',70),
('fachgruppe','FGr E (Elektroversorgung)','fgr-e','#ca8a04',80),
('fachgruppe','FGr WP (Wasserschaden/Pumpen)','fgr-wp','#0e7490',90),
('fachgruppe','FGr Log-V (Verpflegung)','fgr-log-v','#be123c',100),
('fachgruppe','FGr Log-M (Materialwirtschaft)','fgr-log-m','#9f1239',110),
('fachgruppe','Jugendgruppe','jugend','#16a34a',120),
('fachgruppe','Ortsverband (übergreifend)','ov','#334155',130);

-- ---------- Funktionen im OV ----------
INSERT IGNORE INTO list_items (list_key, label, slug, sort_order) VALUES
('funktion','Ortsbeauftragte:r','ob',10),
('funktion','stellv. Ortsbeauftragte:r','stellv-ob',20),
('funktion','Zugführer:in','zugfuehrer',30),
('funktion','stellv. Zugführer:in','stellv-zugfuehrer',40),
('funktion','Gruppenführer:in','gruppenfuehrer',50),
('funktion','Verwaltungsbeauftragte:r','verwaltungsbeauftragter',60),
('funktion','Ausbildungsbeauftragte:r','ausbildungsbeauftragter',70),
('funktion','Beauftragte:r für Öffentlichkeitsarbeit','oeffentlichkeitsarbeit',80),
('funktion','Jugendbetreuer:in','jugendbetreuer',90),
('funktion','Kraftfahrer:in / Fahrdienst','kraftfahrer',100),
('funktion','Fachberater:in','fachberater',110),
('funktion','Koch / Küche','koch',120),
('funktion','IT / Kommunikation','it',130),
('funktion','Liegenschaft / Haustechnik','liegenschaft',140);

-- ---------- Dringlichkeiten (weight = Gewicht für Priorisierung) ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, weight, sort_order, is_default) VALUES
('dringlichkeit','Kritisch – Einsatzfähigkeit gefährdet','kritisch','#b91c1c',100,10,0),
('dringlichkeit','Hoch','hoch','#ea580c',70,20,0),
('dringlichkeit','Mittel','mittel','#ca8a04',40,30,1),
('dringlichkeit','Niedrig','niedrig','#16a34a',15,40,0),
('dringlichkeit','Irgendwann','irgendwann','#64748b',5,50,0);

-- ---------- Status "Wünsch dir was" ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default, is_final) VALUES
('wunsch_status','Neu','neu','#0284c7',10,1,0),
('wunsch_status','In Prüfung','pruefung','#7c3aed',20,0,0),
('wunsch_status','Angebot fehlt','angebot-fehlt','#a16207',30,0,0),
('wunsch_status','Priorisiert','priorisiert','#0d9488',40,0,0),
('wunsch_status','Für Haushalt eingeplant','eingeplant','#1d4ed8',50,0,0),
('wunsch_status','Freigegeben – bitte bestellen','freigegeben','#ea580c',55,0,0),
('wunsch_status','Bestellt','bestellt','#0891b2',60,0,0),
('wunsch_status','Beschafft','beschafft','#15803d',70,0,1),
('wunsch_status','Zurückgestellt','zurueckgestellt','#64748b',80,0,0),
('wunsch_status','Abgelehnt','abgelehnt','#b91c1c',90,0,1);

-- ---------- Kategorien ----------
INSERT IGNORE INTO list_items (list_key, label, slug, sort_order) VALUES
('kategorie','Ausstattung / Gerät',    'ausstattung',10),
('kategorie','Werkzeug',               'werkzeug',20),
('kategorie','PSA / Bekleidung',       'psa',30),
('kategorie','Fahrzeug / Anhänger',    'fahrzeug',40),
('kategorie','IT / Kommunikation',     'it',50),
('kategorie','Liegenschaft',           'liegenschaft',60),
('kategorie','Ausbildung',             'ausbildung',70),
('kategorie','Verpflegung',            'verpflegung',80),
('kategorie','Verbrauchsmaterial',     'verbrauch',90),
('kategorie','Öffentlichkeitsarbeit',  'oea',100),
('kategorie','Sonstiges',              'sonstiges',110);

-- ---------- Einheiten (Mengeneinheit) ----------
INSERT IGNORE INTO list_items (list_key, label, slug, sort_order, is_default) VALUES
('einheit','Stück','stk',10,1),
('einheit','Paar','paar',20,0),
('einheit','Satz','satz',30,0),
('einheit','Meter','m',40,0),
('einheit','Liter','l',50,0),
('einheit','Pauschal','pauschal',60,0);

-- ---------- ToDo-Status ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default, is_final) VALUES
('todo_status','Offen','offen','#0284c7',10,1,0),
('todo_status','In Arbeit','in-arbeit','#ca8a04',20,0,0),
('todo_status','Wartet auf Zuarbeit','wartet','#7c3aed',30,0,0),
('todo_status','Erledigt','erledigt','#15803d',40,0,1),
('todo_status','Verworfen','verworfen','#64748b',50,0,1);

-- ---------- ToDo-Priorität ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, weight, sort_order, is_default) VALUES
('todo_prioritaet','Sofort','sofort','#b91c1c',100,10,0),
('todo_prioritaet','Hoch','hoch','#ea580c',70,20,0),
('todo_prioritaet','Normal','normal','#0284c7',40,30,1),
('todo_prioritaet','Niedrig','niedrig','#16a34a',10,40,0);

-- ---------- Ausgabenkategorien (Budgetmodul) ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order) VALUES
('ausgabe_kategorie','Liegenschaft / Haus',        'haus',        '#b45309',10),
('ausgabe_kategorie','Nebenkosten (Strom, Wasser, Heizung)','nebenkosten','#a16207',20),
('ausgabe_kategorie','Reparatur / Instandhaltung', 'reparatur',   '#92400e',30),
('ausgabe_kategorie','Kraftstoff / Tanken',        'tanken',      '#1d4ed8',40),
('ausgabe_kategorie','Fahrzeugunterhalt',          'fahrzeug',    '#1e40af',50),
('ausgabe_kategorie','Getraenke',                  'getraenke',   '#0891b2',60),
('ausgabe_kategorie','Verpflegung',                'verpflegung', '#0e7490',70),
('ausgabe_kategorie','Ausstattung / Geraet',       'ausstattung', '#7c3aed',80),
('ausgabe_kategorie','Werkzeug',                   'werkzeug',    '#6d28d9',90),
('ausgabe_kategorie','PSA / Bekleidung',           'psa',         '#be123c',100),
('ausgabe_kategorie','IT / Kommunikation',         'it',          '#0369a1',110),
('ausgabe_kategorie','Buero / Porto',              'buero',       '#475569',120),
('ausgabe_kategorie','Ausbildung',                 'ausbildung',  '#15803d',130),
('ausgabe_kategorie','Jugendarbeit',               'jugend',      '#16a34a',140),
('ausgabe_kategorie','Oeffentlichkeitsarbeit',     'oea',         '#c2410c',150),
('ausgabe_kategorie','Gebuehren / Versicherungen', 'gebuehren',   '#64748b',160),
('ausgabe_kategorie','Sonstiges',                  'sonstiges',   '#94a3b8',170);

-- ---------- Einnahmekategorien (Budgetmodul) ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order) VALUES
('einnahme_kategorie','Einsatzkostenerstattung',        'einsatz',      '#15803d',10),
('einnahme_kategorie','Technische Hilfeleistung (THG)', 'thg',          '#166534',20),
('einnahme_kategorie','Amtshilfe / Anforderung',        'amtshilfe',    '#047857',30),
('einnahme_kategorie','Absicherung / Sanitaetsdienst',  'absicherung',  '#0d9488',40),
('einnahme_kategorie','Ausbildung / Lehrgangserstattung','ausbildung',  '#0891b2',50),
('einnahme_kategorie','Spenden',                        'spenden',      '#7c3aed',60),
('einnahme_kategorie','Zuwendung / Foerderung',         'foerderung',   '#6d28d9',70),
('einnahme_kategorie','Helfervereinigung',              'hv',           '#a16207',80),
('einnahme_kategorie','Verkauf / Erloese',              'verkauf',      '#ca8a04',90),
('einnahme_kategorie','Erstattung Nebenkosten',         'erstattung',   '#0369a1',100),
('einnahme_kategorie','Sonstiges',                      'sonstiges',    '#64748b',110);

-- ---------- Kontaktkategorien ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order) VALUES
('kontakt_kategorie','Kommune / Verwaltung',   'kommune',    '#1d4ed8',10),
('kontakt_kategorie','Politik',                'politik',    '#1e40af',20),
('kontakt_kategorie','Behoerde',               'behoerde',   '#0369a1',30),
('kontakt_kategorie','Feuerwehr',              'feuerwehr',  '#b91c1c',40),
('kontakt_kategorie','Rettungsdienst',         'rettung',    '#be123c',50),
('kontakt_kategorie','Polizei',                'polizei',    '#0f766e',60),
('kontakt_kategorie','THW (andere Dienststelle)','thw',      '#003399',70),
('kontakt_kategorie','Hilfsorganisation',      'hilfsorg',   '#0891b2',80),
('kontakt_kategorie','Presse / Medien',        'presse',     '#c2410c',90),
('kontakt_kategorie','Firma / Lieferant',      'firma',      '#7c3aed',100),
('kontakt_kategorie','Foerderer / Spender',    'foerderer',  '#15803d',110),
('kontakt_kategorie','Helfervereinigung',      'hv',         '#a16207',120),
('kontakt_kategorie','Verein',                 'verein',     '#0d9488',130),
('kontakt_kategorie','Privatperson',           'privat',     '#64748b',140),
('kontakt_kategorie','Sonstiges',              'sonstiges',  '#94a3b8',150);

-- ---------- Einladungsstatus ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default, is_final) VALUES
('einladung_status','Offen',          'offen',      '#64748b',10,1,0),
('einladung_status','Eingeladen',     'eingeladen', '#0284c7',20,0,0),
('einladung_status','Zugesagt',       'zugesagt',   '#15803d',30,0,1),
('einladung_status','Abgesagt',       'abgesagt',   '#b91c1c',40,0,1),
('einladung_status','Keine Rueckmeldung','keine',   '#a16207',50,0,0);

-- ---------- Besprechungsarten ----------
-- ---------- Fahrzeuge ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default, is_final) VALUES
('fahrzeug_typ','Mannschaftstransportwagen (MTW)','mtw','#0369a1',10,0,0),
('fahrzeug_typ','Gerätekraftwagen (GKW)',        'gkw','#b45309',20,0,0),
('fahrzeug_typ','Lastkraftwagen',                'lkw','#7c3aed',30,0,0),
('fahrzeug_typ','Anhänger',                      'anhaenger','#0d9488',40,0,0),
('fahrzeug_typ','Boot',                          'boot','#0e7490',45,0,0),
('fahrzeug_typ','Gerät / Aggregat',              'geraet','#64748b',50,0,0),
('fahrzeug_typ','Sonstiges Fahrzeug',            'sonstiges','#94a3b8',60,0,0);

INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default, is_final) VALUES
('fahrzeug_status','Einsatzbereit',          'einsatzbereit','#15803d',10,1,0),
('fahrzeug_status','Bedingt einsatzbereit',  'bedingt','#a16207',20,0,0),
('fahrzeug_status','Im Einsatz',             'im-einsatz','#0284c7',30,0,0),
('fahrzeug_status','In Wartung / Werkstatt', 'wartung','#7c3aed',40,0,0),
('fahrzeug_status','Nicht einsatzbereit',    'nicht-einsatzbereit','#b91c1c',50,0,0),
('fahrzeug_status','Ausgemustert',           'ausgemustert','#64748b',60,0,1);

INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default, is_final) VALUES
('auftrag_art','Schadensmeldung',   'schaden','#b91c1c',10,1,0),
('auftrag_art','Instandsetzung',    'instandsetzung','#c2410c',20,0,0),
('auftrag_art','Wartung / Inspektion','wartung','#0284c7',30,0,0),
('auftrag_art','Hauptuntersuchung / SP','hu','#7c3aed',40,0,0),
('auftrag_art','UVV-Prüfung',       'uvv','#0d9488',50,0,0),
('auftrag_art','Unfallschaden',     'unfall','#991b1b',60,0,0),
('auftrag_art','Beschaffung / Umbau','umbau','#a16207',70,0,0);

INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default, is_final) VALUES
('auftrag_status','Gemeldet',       'gemeldet','#0284c7',10,1,0),
('auftrag_status','Angenommen',     'angenommen','#1d4ed8',20,0,0),
('auftrag_status','In der Werkstatt','werkstatt','#7c3aed',30,0,0),
('auftrag_status','Teile bestellt', 'teile','#a16207',40,0,0),
('auftrag_status','Erledigt',       'erledigt','#15803d',50,0,1),
('auftrag_status','Verworfen',      'verworfen','#64748b',60,0,1);

INSERT IGNORE INTO list_items (list_key, label, slug, color, weight, sort_order, is_default, is_final) VALUES
('auftrag_prioritaet','Fahrzeug steht still','still','#b91c1c',30,10,0,0),
('auftrag_prioritaet','Hoch',                'hoch','#c2410c',20,20,0,0),
('auftrag_prioritaet','Normal',              'normal','#0284c7',10,30,1,0),
('auftrag_prioritaet','Bei Gelegenheit',     'gelegenheit','#64748b',0,40,0,0);

-- ---------- Teilnahme an Besprechungen ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default, is_final) VALUES
('teilnahme_status','Eingeladen',       'eingeladen',   '#64748b',10,1,0),
('teilnahme_status','Zugesagt',         'zugesagt',     '#0284c7',20,0,0),
('teilnahme_status','Teilgenommen',     'teilgenommen', '#15803d',30,0,1),
('teilnahme_status','Entschuldigt',     'entschuldigt', '#a16207',40,0,1),
('teilnahme_status','Nicht erschienen', 'fehlt',        '#b91c1c',50,0,1);

INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default) VALUES
('besprechung_typ','OV-Stab / Leitungsrunde',   'ov-stab',        '#003399',10,0),
('besprechung_typ','Zugfuehrerbesprechung',     'zugfuehrer',     '#1d4ed8',20,0),
('besprechung_typ','Gruppenfuehrerbesprechung', 'gruppenfuehrer', '#0369a1',30,0),
('besprechung_typ','Dienstbesprechung',         'dienst',         '#0f766e',40,1),
('besprechung_typ','Helferversammlung',         'helferversammlung','#15803d',50,0),
('besprechung_typ','Jugendgruppe',              'jugend',         '#16a34a',60,0),
('besprechung_typ','Sonstiges',                 'sonstiges',      '#64748b',70,0);

-- ---------- Arten von Funkgeraeten ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default) VALUES
('funk_typ','Handsprechfunk (HRT)',   'hrt',        '#0369a1',10,1),
('funk_typ','Fahrzeugfunk (MRT)',     'mrt',        '#b45309',20,0),
('funk_typ','Feststation (FRT)',      'frt',        '#7c3aed',30,0),
('funk_typ','Digitaler Meldeempfaenger','dme',      '#15803d',40,0),
('funk_typ','Analogfunk 2m',          'analog-2m',  '#64748b',50,0),
('funk_typ','Analogfunk 4m',          'analog-4m',  '#475569',60,0),
('funk_typ','Zubehoer',               'zubehoer',   '#94a3b8',70,0);

INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default, is_final) VALUES
('funk_status','Im Einsatz',   'aktiv',       '#15803d',10,1,0),
('funk_status','Reserve',      'reserve',     '#0369a1',20,0,0),
('funk_status','In Reparatur', 'reparatur',   '#b45309',30,0,0),
('funk_status','Defekt',       'defekt',      '#b91c1c',40,0,0),
('funk_status','Ausgemustert', 'ausgemustert','#64748b',50,0,1);

-- ---------- Arten von SIM-Karten ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default) VALUES
('sim_typ','Datenkarte',              'daten',       '#0369a1',10,1),
('sim_typ','Telefon',                 'telefon',     '#15803d',20,0),
('sim_typ','Fahrzeugrouter',          'router',      '#b45309',30,0),
('sim_typ','Tablet',                  'tablet',      '#7c3aed',40,0),
('sim_typ','Telemetrie (M2M)',        'm2m',         '#0891b2',50,0),
('sim_typ','Reservekarte',            'reserve',     '#64748b',60,0),
('sim_typ','TETRA Handsprechfunk (HRT)',  'tetra-hrt',   '#be123c',70,0),
('sim_typ','TETRA Fahrzeugfunk (MRT)',    'tetra-mrt',   '#9f1239',80,0),
('sim_typ','TETRA Feststation (FRT)',     'tetra-frt',   '#7f1d1d',90,0),
('sim_typ','TETRA Reservekarte',          'tetra-reserve','#64748b',100,0);

INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default, is_final) VALUES
('sim_status','Im Einsatz',  'aktiv',      '#15803d',10,1,0),
('sim_status','Reserve',     'reserve',    '#0369a1',20,0,0),
('sim_status','Gesperrt',    'gesperrt',   '#b45309',30,0,0),
('sim_status','Gekuendigt',  'gekuendigt', '#b91c1c',40,0,1);

-- ---------- Tankkarten: Anbieter und Status ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default) VALUES
('tankkarte_anbieter','DKV',            'dkv',      '#1d4ed8',10,1),
('tankkarte_anbieter','UTA',            'uta',      '#0f766e',20,0),
('tankkarte_anbieter','Shell',          'shell',    '#ca8a04',30,0),
('tankkarte_anbieter','Aral',           'aral',     '#0369a1',40,0),
('tankkarte_anbieter','TotalEnergies',  'total',    '#b91c1c',50,0),
('tankkarte_anbieter','EnBW mobility+', 'enbw',     '#ea580c',60,0),
('tankkarte_anbieter','Ladenetz (sonstige)', 'ladenetz', '#7c3aed',70,0),
('tankkarte_anbieter','Sonstige',       'sonstige', '#64748b',80,0);

INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default, is_final) VALUES
('tankkarte_status','Im Einsatz',  'aktiv',      '#15803d',10,1,0),
('tankkarte_status','Reserve',     'reserve',    '#0369a1',20,0,0);

-- ---------- Unterkunft: Status der Maengel und Aufgaben ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default, is_final) VALUES
('unterkunft_status','Gemeldet',            'gemeldet',   '#0284c7',10,1,0),
('unterkunft_status','In Arbeit',           'in-arbeit',  '#b45309',20,0,0),
('unterkunft_status','Firma beauftragt',    'beauftragt', '#7c3aed',30,0,0),
('unterkunft_status','Wartet (Material, Termin)', 'wartet', '#64748b',40,0,0),
('unterkunft_status','Erledigt',            'erledigt',   '#15803d',50,0,1),
('unterkunft_status','Abgelehnt / kein Mangel', 'abgelehnt', '#b91c1c',60,0,1);

-- ---------- Arten von Veranstaltungen ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default) VALUES
('veranstaltung_typ','Ausbildung',            'ausbildung',      '#0369a1',10,0),
('veranstaltung_typ','Übung',                 'uebung',          '#b45309',20,0),
('veranstaltung_typ','Einsatz',               'einsatz',         '#b91c1c',25,0),
('veranstaltung_typ','Helferversammlung',     'helferversammlung','#15803d',30,0),
('veranstaltung_typ','Empfang',               'empfang',         '#7c3aed',40,0),
('veranstaltung_typ','Grillabend',            'grillabend',      '#be123c',50,0),
('veranstaltung_typ','Feier',                 'feier',           '#db2777',60,0),
('veranstaltung_typ','Tag der offenen Tür',   'tag-der-offenen-tuer','#0891b2',70,0),
('veranstaltung_typ','Jugendveranstaltung',   'jugend',          '#16a34a',80,0),
('veranstaltung_typ','Sonstiges',             'sonstiges',       '#64748b',90,1);

-- ---------- Arten von Einsaetzen ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default) VALUES
('einsatz_art','Einsatz',                         'einsatz',       '#b91c1c',10,1),
('einsatz_art','Technische Hilfeleistung',        'thl',           '#c2410c',20,0),
('einsatz_art','Amtshilfe / Anforderung',         'amtshilfe',     '#047857',30,0),
('einsatz_art','Absicherung / Bereitstellung',    'absicherung',   '#0d9488',40,0),
('einsatz_art','Fachberatung',                    'fachberatung',  '#0369a1',50,0),
('einsatz_art','Sonstiges',                       'sonstiges',     '#64748b',90,0);

-- ---------- Status der Talking Points ----------
INSERT IGNORE INTO list_items (list_key, label, slug, color, sort_order, is_default, is_final) VALUES
('tp_status','Offen',         'offen',         '#0284c7',10,1,0),
('tp_status','Besprochen',    'besprochen',    '#15803d',20,0,1),
('tp_status','Beschlossen',   'beschlossen',   '#166534',30,0,1),
('tp_status','Vertagt',       'vertagt',       '#b45309',40,0,0),
('tp_status','Abgelehnt',     'abgelehnt',     '#b91c1c',45,0,1),
('tp_status','Zurueckgezogen','zurueckgezogen','#64748b',50,0,1);

-- ---------- Anlage-Typen ----------
INSERT IGNORE INTO list_items (list_key, label, slug, sort_order, is_default) VALUES
('anlage_typ','Angebot','angebot',10,1),
('anlage_typ','Datenblatt','datenblatt',20,0),
('anlage_typ','Foto','foto',30,0),
('anlage_typ','Sonstiges','sonstiges',40,0);

-- ============================================================
--  Einstellungen
-- ============================================================
INSERT IGNORE INTO settings (skey, svalue, label, hint, stype, sgroup, sort_order) VALUES
('app_name','OV-Multitool','Name der Anwendung','Erscheint im Kopf und Browser-Titel','text','Allgemein',10),
('ov_name','THW Ortsverband Musterstadt','Name des Ortsverbands','','text','Allgemein',20),
('telefon_landesvorwahl','+49','Landesvorwahl für Rufnummern','Nummern mit führender 0 werden damit international gespeichert (z. B. 0151… wird +49 151…).','text','Allgemein',35),
('ov_kurz','OV Musterstadt','Kurzname','Für die mobile Ansicht','text','Allgemein',30),
('theme_color','#003399','Akzentfarbe','THW-Blau ist #003399','color','Allgemein',40),
('footer_text','Interne Planungshilfe – keine offizielle Beschaffungsplattform.','Fußzeile','','textarea','Allgemein',50),
('login_hinweis','Zugang erhältst du von der OV-Leitung.','Hinweistext auf der Anmeldeseite','','textarea','Allgemein',60),
('upload_hinweis','Keine Dokumente mit personenbezogenen Daten, keine als VS und höher eingestuften Dokumente.','Hinweis über jedem Upload-Feld','Steht in allen Modulen über jedem Feld zum Hochladen von Dokumenten und Bildern. Leer = kein Hinweis.','textarea','Allgemein',65),
('waehrung','EUR','Währung','ISO-Code, z.B. EUR','text','Allgemein',70),
('haushaltsjahr','0','Aktuelles Haushaltsjahr','0 = automatisch das Kalenderjahr. Nur setzen, wenn Budget und Wünsche bewusst in einem anderen Jahr laufen sollen.','number','Budget',10),
('budget_warn_prozent','90','Warnschwelle Budgetauslastung (%)','Ab diesem Wert wird der Topf rot dargestellt','number','Budget',30),
('regionalstelle_name','Regionalstelle','Regionalstelle (Anrede in der Anfrage)','z. B. „Regionalstelle Heilbronn" – erscheint in der Anfrage zu offenen Abrechnungen','text','Budget',60),
('regionalstelle_email','','E-Mail der Regionalstelle','Empfänger der Anfrage zu offenen Abrechnungen (Knopf „Im Mailprogramm öffnen")','text','Budget',61),

('wunsch_modul_name','Wünsch dir was','Bezeichnung des Wunsch-Moduls','','text','Wünsche',10),
('wunsch_intro','Trage hier ein, was deine Fachgruppe braucht. Je besser die Begründung und je konkreter das Angebot, desto einfacher die Priorisierung.','Einleitungstext im Wunsch-Modul','','textarea','Wünsche',20),
('wunsch_angebot_pflicht_ab','500','Angebot verpflichtend ab Nettobetrag','0 = nie verpflichtend','number','Wünsche',30),
('wunsch_begruendung_pflicht','1','Begründung ist Pflichtfeld','','bool','Wünsche',40),
('wunsch_voting_aktiv','1','Abstimmung (Daumen hoch) aktiv','Alle angemeldeten Benutzer dürfen Wünsche unterstützen','bool','Wünsche',50),
('wunsch_voting_punkte','5','Maximale Stimmen pro Person','0 = unbegrenzt','number','Wünsche',60),
('wunsch_user_darf_status','0','Normale Benutzer dürfen Status ändern','Sonst nur Leitung/Admin','bool','Wünsche',70),
('upload_max_mb','32','Maximale Dateigröße Upload (MB)','Gilt für Anlagen, Fahrzeugdateien, Belege, Newsletter-PDFs und Importe. Höchstens 32 – mehr lässt die Anwendung nicht zu.','number','Wünsche',80),
('upload_erlaubte_typen','pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,odt,ods','Erlaubte Dateiendungen','Komma-getrennt','text','Wünsche',90),
('wunsch_extra_felder','','Zusätzliche Freifelder','Ein Feld pro Zeile, Format: schluessel|Beschriftung|typ (text,textarea,number,bool,date)','textarea','Wünsche',100),

('todo_modul_name','Aufgaben','Bezeichnung des ToDo-Moduls','','text','Aufgaben',10),
('todo_intro','Aufgaben für den Ortsverband, einzelne Fachgruppen, Funktionen oder Personen.','Einleitungstext im Aufgaben-Modul','','textarea','Aufgaben',20),
('todo_user_darf_anlegen','1','Normale Benutzer dürfen Aufgaben anlegen','','bool','Aufgaben',30),
('todo_faellig_warntage','7','Aufgaben als "bald fällig" markieren (Tage)','','number','Aufgaben',40),

('ha_benachrichtigung_aktiv','0','Benachrichtigungen über Home Assistant','Meldungen gehen an notify.<Ziel> – in der Regel die Companion-App. Je Person wird das Ziel im Profil hinterlegt.','bool','Home Assistant',100),
('ha_benachrichtigung_stunde','7','Tägliche Erinnerungen ab (Stunde)','Fällige Aufgaben, Fristen und die Besprechung von morgen','number','Home Assistant',110),
('ha_benachrichtigung_basis_url','','Adresse der Anwendung','Fuer den Link in der Meldung. Am besten der Panel-Link, z. B. https://DEINE-HA-ADRESSE/hassio/ingress/<add-on>. Die Adresse aus der Browserzeile enthaelt ein wechselndes Token und taugt nicht. Leer lassen = kein Link.','text','Home Assistant',120),
('notify_aufgabe_neu','1','Melden: neue Aufgabe','','bool','Home Assistant',130),
('notify_aufgabe_faellig','1','Melden: Aufgabe faellig','','bool','Home Assistant',131),
('notify_wunsch_freigabe','1','Melden: neuer Wunsch zur Freigabe','','bool','Home Assistant',132),
('notify_wunsch_freigegeben','1','Melden: eigener Wunsch freigegeben oder bestellt','','bool','Home Assistant',133),
('notify_auftrag_neu','1','Melden: neue Instandsetzungsmeldung','','bool','Home Assistant',134),
('notify_fahrzeug_ausfall','1','Melden: Fahrzeug faellt aus','','bool','Home Assistant',135),
('notify_fristen','1','Melden: Fristen laufen ab','','bool','Home Assistant',136),
('notify_besprechung','1','Melden: Besprechung am naechsten Tag','','bool','Home Assistant',137),
('notify_connector_alarm','1','Melden: Connector-Pruefung schlaegt an','An die Leitung, wenn die taegliche Pruefung fremde oder veraenderte Dateien findet','bool','Home Assistant',138),
('notify_tp_anmerkung','1','Melden: neue Anmerkung zu einem Talking Point','','bool','Home Assistant',138),
('notify_connector_offline','1','Melden: Connector nicht erreichbar','An die Leitung nach der Karenz aus den Connector-Einstellungen, und einmal, wenn er wieder antwortet','bool','Home Assistant',139),
('notify_zaehler_ablesen','1','Melden: Zaehler bitte ablesen','Handzaehler ohne frischen Stand und Zaehler, fuer die Home Assistant keinen Wert liefert – je Zaehler hoechstens woechentlich','bool','Home Assistant',140),
('notify_verbrauch_anomalie','1','Melden: auffaelliger Verbrauch','Sprung gegenueber den Wochen davor oder nachts durchgehend laufendes Wasser','bool','Home Assistant',141),
('notify_abrechnung_wartet','1','Melden: Abrechnung wartet auf Geld','Nach 30, 60 und 90 Tagen ohne Eingang, je Stufe einmal','bool','Home Assistant',142),
('notify_budget_stichtag','1','Melden: Stichtag des Jahresbudgets','30, 14, 7 und 1 Tag vorher sowie am Tag selbst, mit dem noch freien Betrag','bool','Home Assistant',143),
('push_aktiv','0','Benachrichtigungen im Browser (Web Push)','Meldungen erscheinen auch bei geschlossener Seite. Braucht HTTPS; auf dem iPhone muss die Seite zum Home-Bildschirm hinzugefügt sein.','bool','Home Assistant',140),
('push_kontakt','','Kontaktadresse für die Push-Dienste','E-Mail-Adresse, die Google und Mozilla bei Problemen anschreiben können','text','Home Assistant',141),
('ha_mqtt_aktiv','0','Kennzahlen an Home Assistant melden','Über MQTT mit Auto-Discovery. Ohne eigene Angaben unten wird der Broker des Mosquitto-Add-ons genutzt.','bool','Home Assistant',10),
('ha_mqtt_intervall_minuten','5','Meldung alle (Minuten)','','number','Home Assistant',20),
('ha_mqtt_fahrzeuge','0','Je Fahrzeug eigene Entitäten','Status, Funkstatus, HU, SP, UVV, Kilometerstand und offene Aufträge je Fahrzeug – ohne Funkkennungen','bool','Home Assistant',30),
('ha_mqtt_position','0','Fahrzeugstandort als Karte-Eintrag','Position aus Divera oder aus den QR-Standortmeldungen; erzeugt je Fahrzeug einen device_tracker. Verrät, wo ein Fahrzeug steht – nur einschalten, wenn der Broker vertrauenswürdig ist','bool','Home Assistant',40),
('ha_mqtt_basis','ovbudget','Themenbaum (MQTT-Topic)','Vorgabe ovbudget. Nur Kleinbuchstaben, Ziffern, - und _','text','Home Assistant',50),
('ha_mqtt_host','','Broker-Host','Leer lassen, wenn das Mosquitto-Add-on genutzt werden soll','text','Home Assistant',60),
('ha_mqtt_port','1883','Broker-Port','','number','Home Assistant',70),
('ha_mqtt_user','','Broker-Benutzer','','text','Home Assistant',80),
('ha_mqtt_passwort','','Broker-Passwort','','password','Home Assistant',90),
('divera_aktiv','0','Divera-24/7-Anbindung aktiv','','bool','Divera 24/7',10),
('divera_base_url','https://app.divera247.com/api','Basis-URL der Divera-API','Ohne abschließenden Schrägstrich','text','Divera 24/7',20),
('divera_accesskey','','Divera Accesskey','System-Benutzer-Accesskey aus der Divera-Verwaltung','password','Divera 24/7',30),
('divera_forms_path','/v2/reporttypes','Pfad: Formularliste','Wird an die Basis-URL angehängt. Divera nennt Formulare reporttypes.','text','Divera 24/7',40),
('divera_entries_path','/v2/reporttypes/{form_id}/reports','Pfad: Formulareinträge','{form_id} wird ersetzt. Divera liefert 50 je Seite; weitere Seiten holt die Anwendung selbst.','text','Divera 24/7',50),
('divera_auth_mode','query','Übergabe des Accesskeys','query = ?accesskey=... , header = Authorization: Bearer ...','select','Divera 24/7',60),
('divera_timeout','15','Timeout in Sekunden','','number','Divera 24/7',70),
('divera_import_status','neu','Status für importierte Wünsche','slug aus der Liste wunsch_status','text','Divera 24/7',80),
('divera_formular_intervall_minuten','15','Formulare automatisch abrufen alle (Minuten)','Gilt für Formulare mit automatischem Import. Jeder Abruf holt alle Seiten (50 Einträge je Seite).','number','Divera 24/7',95),
('divera_status_bearbeitung','freigegeben','Rückmeldung „In Bearbeitung“ bei Wunsch-Status','Slugs aus der Liste wunsch_status, durch Komma getrennt. Gilt nur für Formulare mit Status-Rückmeldung. Themen gelten als in Bearbeitung, sobald sie auf einer Tagesordnung stehen.','text','Divera 24/7',96),
('divera_status_abgeschlossen','bestellt','Rückmeldung „Abgeschlossen“ bei Wunsch-Status','Slugs aus der Liste wunsch_status, durch Komma getrennt. Abschließende Status (z. B. beschafft, abgelehnt) gelten immer als abgeschlossen, besprochene Themen ebenso.','text','Divera 24/7',97),
('divera_position_intervall_minuten','0','Standort erneuern alle (Minuten)','0 = bei jedem Abruf des Funkstatus. Sonst bleibt die letzte Position stehen, bis die Zeit um ist – schont Schreibzugriffe und haelt die Karte ruhiger.','number','Divera 24/7',101),
('divera_position_schutz_minuten','720','QR- und Handposition schützen (Minuten)','So lange überschreibt Divera eine per QR-Code gemeldete oder von Hand gesetzte Position nicht. 0 = Divera darf immer; sonst gilt die jüngste Meldung aus dem Fahrzeug.','number','Divera 24/7',103),
('divera_position_journal_meter','0','Standortwechsel ins Journal ab (Meter)','0 = aus. Sonst ein Journaleintrag, sobald sich ein Fahrzeug seit dem letzten Eintrag weiter als angegeben bewegt hat. Beim Funkstatuswechsel steht der Standort ohnehin dabei.','number','Divera 24/7',102),
('divera_fahrzeuge_aktiv','0','Fahrzeugdaten aus Divera abgleichen','Funkstatus, Position und Besatzung (v2) sowie OPTA, RIC, Kennzeichen und ISSI (v3)','bool','Divera 24/7',100),
('divera_status_intervall_minuten','2','Funkstatus abrufen alle (Minuten)','Ein Aufruf je Abruf. Wechsel dazwischen gehen verloren – kurze Abstände geben ein genaueres Fahrtenbuch.','number','Divera 24/7',110),
('divera_stamm_intervall_minuten','60','Stammdaten abrufen alle (Minuten)','OPTA, RIC, Kennzeichen, ISSI ändern sich selten','number','Divera 24/7',120),
('divera_personal_key','','Persönlicher Accesskey für /api/v3','Für die Formulare (Wünsch dir was) und die Stammdaten der Fahrzeuge. Leer = der Accesskey oben.','password','Divera 24/7',130),
('divera_status_journal','1','Funkstatus ins Journal schreiben','Jeder Statuswechsel steht dann als Fahrtenbuch in der Fahrzeugakte','bool','Divera 24/7',140),
('divera_position_speichern','1','Position der Fahrzeuge speichern','Letzte bekannte Position mit Link auf die Karte','bool','Divera 24/7',150),
('divera_besatzung_anzeigen','1','Besatzung laut Divera anzeigen','Namen der zugeordneten Personen in der Fahrzeugakte','bool','Divera 24/7',160),
('divera_termine_aktiv','0','Termine nach Divera schicken','Termine, Veranstaltungen und Besprechungen auf Wunsch als Termin in Divera anlegen, nachziehen, bei Absage archivieren. Persönlicher Accesskey, sonst der oben; bei HTTP 403 den persönlichen eintragen. Kostenlose Version: ein Termin je fünf Minuten.','bool','Divera 24/7',85),
('divera_termine_push','1','Divera-Termine: Push als Vorgabe','Vorbelegung des Hakens „Push-Nachricht" im Formular','bool','Divera 24/7',86),
('divera_termine_intervall_minuten','30','Divera-Termine: Rückmeldungen holen alle … Minuten','Empfänger, gelesen und geantwortet je Termin; mindestens 5','number','Divera 24/7',87),
('divera_cron_token','','Token für den automatischen Abruf','Aufruf: /cron.php?token=... (leer = deaktiviert). Der fertige Aufruf steht verdeckt unter Verwaltung → Divera 24/7.','password','Divera 24/7',90),

('fahrzeug_modul_name','Fahrzeuge','Bezeichnung des Fahrzeugmoduls','','text','Fahrzeuge',10),
('fahrzeug_intro','Fahrzeuge des Ortsverbands mit Fahrzeugakte, Journal und Instandsetzungsauftraegen.','Einleitungstext im Fahrzeugmodul','','textarea','Fahrzeuge',20),
('fahrzeug_user_darf_sehen','1','Alle Mitglieder duerfen Fahrzeuge sehen','Sonst nur Leitung und Administration. Gilt für das Fahrzeugmodul – auf den Karten erscheinen die Fahrzeuge für alle, die die Karten sehen.','bool','Fahrzeuge',30),
('fahrzeug_user_darf_melden','1','Alle Mitglieder duerfen Schaeden melden','Legt einen Auftrag an und schreibt ins Journal','bool','Fahrzeuge',40),
('fahrzeug_user_darf_tanken','1','Alle Mitglieder duerfen Tankungen erfassen','Tankquittung mit Kilometerstand und Litern in der Fahrzeugakte; daraus rechnet die Anwendung den Verbrauch je 100 km. Eigene Eintraege darf man aendern, fremde nur die Leitung.','bool','Fahrzeuge',42),
('connector_aktiv','0','Standortmeldung per QR-Code','Fahrzeuge bekommen einen QR-Code, ueber den jede Person ohne Zugang den Standort melden kann. Braucht den OV-Multitool-Connector auf einem oeffentlich erreichbaren Webserver.','bool','Fahrzeuge',80),
('connector_pruefung_taeglich','1','Connectoren täglich prüfen','Dateien mit den Prüfsummen von OV-Multitool vergleichen, Skripte über das Netz holen, Ablage und Signaturen testen. Bei Alarm Nachricht an die Leitung.','bool','Fahrzeuge',83),
('connector_betreiber','','Betreiber in der Fußzeile','Erscheint auf den Seiten des Connectors, z. B. der Name des Ortsverbands. Leer = keine Angabe.','text','Connector',10),
('connector_impressum_url','','Adresse des Impressums','Vollständige Adresse mit https://, z. B. die Impressumsseite der Vereins-Website. Wird als Link „Impressum" auf jeder Connector-Seite gezeigt.','text','Connector',20),
('connector_datenschutz_url','','Adresse der Datenschutzerklärung','Vollständige Adresse mit https://. Wird als Link „Datenschutz" auf jeder Connector-Seite gezeigt.','text','Connector',30),
('connector_warn_minuten','15','Störung melden nach … Minuten','Antwortet ein Connector so lange nicht, geht eine Meldung an die Leitung. Abgeholt wird alle zwei Minuten.','number','Connector',40),
('connector_intervall_minuten','2','Meldungen abholen alle (Minuten)','','number','Fahrzeuge',82),
('connector_park_minuten','60','Parkposition ab (Minuten)','So lange muss ein Fahrzeug an derselben Stelle stehen, bevor es einen Journaleintrag gibt','number','Fahrzeuge',83),
('connector_park_radius_meter','50','Derselbe Ort bis (Meter)','Wie weit sich ein Fahrzeug bewegen darf, ohne dass es als Ortswechsel gilt','number','Fahrzeuge',84),
('fahrzeug_karte','1','Karte in der Fahrzeugakte zeigen','Bindet eine Karte von OpenStreetMap ein. Der Browser laedt sie direkt dort; ohne Internet oder wenn das nicht gewuenscht ist, bleibt der Verweis auf die Karte.','bool','Fahrzeuge',75),
('fahrzeug_frist_warnung_tage','30','Vorwarnung fuer HU, SP und UVV (Tage)','Ab wann eine Frist als bald faellig gilt','number','Fahrzeuge',50),
('fahrzeug_dokument_typen','pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx,odt,ods,txt','Erlaubte Dokumenttypen bei Fahrzeugen','Dateiendungen, durch Komma getrennt. Die Groesse begrenzt die allgemeine Upload-Grenze.','text','Fahrzeuge',55),
('fahrzeug_extra_felder','','Zusaetzliche Felder fuer Fahrzeuge','Ein Feld pro Zeile, Format: schluessel|Beschriftung|typ (text,textarea,number,bool,date)','textarea','Fahrzeuge',60),

('stein_aktiv','0','Stein.APP-Abgleich aktiv','Holt regelmaessig den Stand aller Fahrzeuge und schreibt Aenderungen ins Journal','bool','Stein.APP',10),
('stein_api_key','','API-Schluessel (Bearer-Token)','Aus der Stein.APP, gleicher Schluessel wie fuer die Home-Assistant-Integration','password','Stein.APP',20),
('stein_bu_id','','BU-ID des Ortsverbands','Nummer der Organisationseinheit in der Stein.APP','text','Stein.APP',30),
('stein_intervall_minuten','10','Abstand zwischen zwei Abrufen (Minuten)','Die Schnittstelle hat ein striktes Rate Limit. Weniger als 10 Minuten sind nicht zu empfehlen.','number','Stein.APP',40),
('stein_sync_beim_aufruf','1','Abgleich beim Oeffnen des Moduls','Nur, wenn der letzte Abruf laenger als das Intervall zurueckliegt','bool','Stein.APP',50),
('stein_auto_anlegen','0','Unbekannte Fahrzeuge selbst anlegen','Nur mit erkennbarem Kennzeichen; alles andere wird in der Verwaltung zum Zuordnen angeboten','bool','Stein.APP',60),
('stein_base_url','https://stein.app/api/api/ext','Basis-URL der Schnittstelle','Nur aendern, wenn die Stein.APP umzieht','text','Stein.APP',70),
('stein_timeout','15','Zeitlimit je Abruf (Sekunden)','','number','Stein.APP',80),
('stein_webhook_secret','','Webhook-Secret der Stein.APP','Aus den OV-Einstellungen der Stein.APP. Damit meldet die Stein.APP Aenderungen sofort an /webhook.php - das ist schonender als regelmaessiges Abfragen. Die Adresse muss dafuer von aussen erreichbar sein.','password','Stein.APP',85),
('stein_debug','0','Antworten der Stein.APP mitschneiden','Nur zur Fehlersuche: legt die Antworten als Datei zum Herunterladen ab (Verwaltung - Stein.APP). Der API-Schluessel steht nicht darin. Hoechstens 20 Dateien, danach werden die aeltesten geloescht.','bool','Stein.APP',95),
('cron_token','','Token fuer den automatischen Abruf','Aufruf: /cron.php?token=... (leer = nur ueber die Kommandozeile)','password','Stein.APP',90),
('budget_modul_name','Budget','Bezeichnung des Budget-Moduls','','text','Budget',5),
('budget_intro','Gesamtbudget des Haushaltsjahres, laufende Ausgaben und die daraus entstehende Uebersicht.','Einleitungstext im Budget-Modul','','textarea','Budget',6),
('budget_rundung','0','Betraege in der Uebersicht runden','0 = centgenau, sonst auf 10, 100 oder 1000 runden. Betrifft nur die Budgetuebersicht, nicht die Listen.','select','Budget',35),
('bestell_eigene_freigeben','1','Eigene Wünsche selbst freigeben erlaubt','Aus = Vier-Augen-Prinzip: Wer einen Wunsch angelegt hat, darf ihn nicht selbst zur Bestellung freigeben','bool','Budget',60),
('ausgaben_user_darf_sehen','1','Alle Mitglieder duerfen Buchungen sehen','Ausgaben und Einnahmen. Sonst nur Leitung und Administration','bool','Budget',50),
('kontakte_modul_name','Kontakte','Bezeichnung des Kontakt-Moduls','','text','Kontakte',10),
('kontakte_intro','Ansprechpartner des Ortsverbands und Verteiler fuer Einladungen.','Einleitungstext im Kontakt-Modul','','textarea','Kontakte',20),
('kontakte_user_darf_sehen','0','Alle Mitglieder duerfen Kontakte sehen','Kontakte enthalten personenbezogene Daten. Standard: nur Leitung und Administration.','bool','Kontakte',30),
('kontakte_anrede_vorgabe','Sehr geehrte Damen und Herren','Vorgabe fuer die Briefanrede','Wird verwendet, wenn beim Kontakt keine eigene Anrede hinterlegt ist','text','Kontakte',40),
('kontakte_extra_felder','','Zusaetzliche Felder fuer Kontakte','Ein Feld pro Zeile, Format: schluessel|Beschriftung|typ (text,textarea,number,bool,date)','textarea','Kontakte',50),
('besprechung_modul_name','Besprechungen','Bezeichnung des Besprechungs-Moduls','','text','Besprechungen',10),
('tp_bezeichnung','Talking Points','Bezeichnung fuer die Themen','z.B. Talking Points, Themen oder Tagesordnungspunkte','text','Besprechungen',20),
('besprechung_intro','Themen sammeln, auf Besprechungen setzen und Ergebnisse festhalten.','Einleitungstext','','textarea','Besprechungen',30),
('besprechung_user_darf_sehen','1','Alle Mitglieder duerfen Besprechungen sehen','Sonst nur Leitung und Administration','bool','Besprechungen',40),
('tp_user_darf_anlegen','1','Alle Mitglieder duerfen Themen einbringen','Eigene Themen bleiben bearbeitbar, bis sie besprochen sind','bool','Besprechungen',50),
('protokoll_anmerkungen','protokoll','Anmerkungen im Ausdruck','Ob die Anmerkungen zu den Talking Points klein gedruckt mit erscheinen. Beim Drucken laesst es sich jedes Mal umschalten.','select','Besprechungen',70),
('protokoll_anmerkungen_namen','1','Im Ausdruck Namen und Zeitpunkt der Anmerkungen zeigen','Aus = nur der Text','bool','Besprechungen',71),
('tp_dauer_vorgabe','10','Vorgabedauer je Thema (Minuten)','Fuer die geplanten Uhrzeiten in der Tagesordnung','number','Besprechungen',60),
('serie_vorlauf_tage','60','Wiederkehrende Besprechungen: Termine im Voraus (Tage)','So weit in die Zukunft werden Termine einer Serie angelegt, damit man Themen daraufsetzen kann','number','Besprechungen',70),
('funk_modul_name','Funkgeraete','Bezeichnung des Funkmoduls','','text','Funkgeraete',10),
('funk_intro','Funkgeraete des Ortsverbands mit Karte, Zuordnung und Pruefung.','Einleitungstext im Funkmodul','','textarea','Funkgeraete',20),
('funk_user_darf_sehen','0','Alle Mitglieder duerfen Funkgeraete sehen','Sonst nur Leitung und Administration','bool','Funkgeraete',30),
('funk_pruefung_warnung_tage','30','Vorwarnung fuer die Pruefung (Tage)','Ab wann eine Pruefung als bald faellig gilt','number','Funkgeraete',40),
('sim_modul_name','SIM-Karten','Bezeichnung des SIM-Moduls','','text','SIM-Karten',10),
('sim_intro','Karten des Ortsverbands mit Rufnummer, Vertrag und Zuordnung zu Fahrzeug, Fachgruppe oder Person.','Einleitungstext im SIM-Modul','','textarea','SIM-Karten',20),
('sim_user_darf_sehen','0','Alle Mitglieder duerfen SIM-Karten sehen','PIN und PUK bleiben in jedem Fall der Leitung vorbehalten','bool','SIM-Karten',30),
('unterkunft_modul_name','Unterkunft','Bezeichnung des Unterkunftsmoduls','','text','Unterkunft',10),
('unterkunft_intro','Alles, was am und im Gebäude zu tun ist: Mängel, Aufgaben, Räume, Kosten und Zähler.','Einleitungstext im Unterkunftsmodul','','textarea','Unterkunft',20),
('unterkunft_user_darf_sehen','1','Alle Mitglieder duerfen die Unterkunft sehen','Offene Punkte, Räume und Verlauf. Gebäudekosten und Zähler nur, wer sie auch in Budget und Verbrauch sehen darf.','bool','Unterkunft',30),
('unterkunft_user_darf_melden','1','Alle Mitglieder duerfen Mängel melden','Eigene Meldungen darf man ändern, solange sie offen sind. Status, Zuständigkeit und Frist setzt die Leitung.','bool','Unterkunft',40),
('ablage_modul_name','Dateiablage','Bezeichnung der Dateiablage','','text','Dateiablage',10),
('ablage_intro','Alle Dokumente des Ortsverbands an einem Ort: eigene Kategorien und die Ablagen der Module.','Einleitungstext in der Dateiablage','','textarea','Dateiablage',20),
('ablage_user_darf_sehen','1','Alle Mitglieder duerfen die Dateiablage sehen','Kategorien mit dem Haken „Nur Leitung“ bleiben verborgen. Die Ablagen der Module sieht nur, wer das Modul sehen darf.','bool','Dateiablage',30),
('ablage_user_darf_hochladen','0','Alle Mitglieder duerfen Dokumente ablegen','Eigene Dokumente darf man umbenennen, verschieben und entfernen. Kategorien legt die Leitung an.','bool','Dateiablage',40),
('karten_modul_name','Karten','Bezeichnung des Kartenmoduls','','text','Karten',10),
('karten_intro','Kartenausschnitte mit eigenen Symbolen und den Fahrzeugen, die ihre Position gemeldet haben.','Einleitungstext im Kartenmodul','','textarea','Karten',20),
('karten_user_darf_sehen','1','Alle Mitglieder duerfen die Karten sehen','Wer die Karten sieht, kann dort auch die Fahrzeuge mit ihrer Position ein- und ausblenden – unabhängig vom Fahrzeugmodul.','bool','Karten',30),
('karten_user_darf_setzen','0','Alle Mitglieder duerfen Symbole setzen','Symbole auf einer Karte setzen, verschieben, beschriften und entfernen. Kartenausschnitte und die Symbolbibliothek pflegt die Leitung.','bool','Karten',40),
('karten_kachel_url','https://tile.openstreetmap.org/{z}/{x}/{y}.png','Adresse der Kartenkacheln','Vorgabe sind die Server von OpenStreetMap – der Browser lädt die Kacheln direkt von dort. Wer einen eigenen Kachelserver betreibt, trägt ihn hier ein; die Platzhalter {z}, {x} und {y} müssen vorkommen.','text','Karten',50),
('karten_fahrzeug_sekunden','30','Fahrzeuge auf der Karte erneuern alle (Sekunden)','Eine offene Karte holt die Positionen in diesem Takt neu (10 bis 600). Frischer als der Abruf des Funkstatus bei Divera werden sie dadurch nicht.','number','Karten',55),
('karten_lage_sekunden','15','Einheiten auf der Karte erneuern alle (Sekunden)','Eine offene Karte holt Einheiten und Abschnitte in diesem Takt neu (5 bis 600) – so erscheint, was jemand an einem anderen Gerät setzt, auch auf dem Monitor im Führungsraum.','number','Karten',56),
('karten_fahrzeug_hand_minuten','5','Fahrzeug von Hand setzbar nach (Minuten ohne GPS)','Meldet sich ein Fahrzeug so lange nicht per Divera oder QR-Code, lässt es sich auf der Karte ziehen; die Position steht dann am Fahrzeug. 0 = jederzeit.','number','Karten',57),
('karten_kachel_quelle','© OpenStreetMap-Mitwirkende','Quellenangabe auf der Karte','Steht unten rechts auf jeder Karte. OpenStreetMap verlangt die Nennung.','text','Karten',60),
('einsatz_modul_name','Einsätze','Bezeichnung des Einsatzmoduls','','text','Einsätze',10),
('einsatz_intro','Einsätze des Ortsverbands: Tage und Schichten mit Stärke, eingesetzte Fahrzeuge, Ausgaben und Einnahmen an einer Stelle.','Einleitungstext im Einsatzmodul','','textarea','Einsätze',20),
('einsatz_user_darf_sehen','1','Alle Mitglieder duerfen Einsätze sehen','Ausgaben und Einnahmen eines Einsatzes sieht nur, wer auch die Buchungen im Budget sehen darf.','bool','Einsätze',30),
('einsatz_user_darf_erfassen','0','Alle Mitglieder duerfen Einsätze erfassen','Einsätze anlegen und ändern, Tage und Stärke nachtragen. Löschen darf nur die Leitung.','bool','Einsätze',40),
('tankkarte_modul_name','Tankkarten','Bezeichnung des Tankkartenmoduls','','text','Tankkarten',10),
('tankkarte_intro','Tank- und Ladekarten des Ortsverbands mit Anbieter, Zuordnung zu Fahrzeugen und Gueltigkeit.','Einleitungstext im Tankkartenmodul','','textarea','Tankkarten',20),
('tankkarte_user_darf_sehen','0','Alle Mitglieder duerfen Tankkarten sehen','Die PIN bleibt in jedem Fall der Leitung vorbehalten','bool','Tankkarten',30),
('tankkarte_gueltig_warnung_tage','60','Vorwarnung fuer das Ablaufdatum (Tage)','Ab wann eine Karte als bald ablaufend gilt','number','Tankkarten',40),
('kalender_modul_name','Kalender','Bezeichnung des Kalendermoduls','','text','Kalender',10),
('kalender_intro','Termine des Ortsverbands, der Fachgruppen und Funktionen – dazu Besprechungen, Veranstaltungen, Fristen und Feiertage.','Einleitungstext im Kalender','','textarea','Kalender',20),
('kalender_user_darf_anlegen','1','Alle Mitglieder dürfen Termine anlegen','Für sich, die eigene Fachgruppe und die eigenen Funktionen. Sonst nur die Leitung.','bool','Kalender',30),
('kalender_bundesland','BW','Bundesland für die Feiertage','Die gesetzlichen Feiertage werden gerechnet.','select','Kalender',40),
('kalender_ha_entitaeten','','Kalender aus Home Assistant','Entitäten mit Komma, z. B. calendar.dienstplan – bequemer unter Verwaltung → Kalender','text','Kalender',50),
('kalender_ics_token','','Kalender-Abo (ICS): Token','Nur über den Knopf unter Verwaltung → Kalender erzeugen. Leer = kein Abo. Wer das Token kennt, liest den Kalender des OV ohne Anmeldung.','password','Kalender',60),
('kalender_ics_termine','1','Kalender-Abo: Termine','Termine für den OV, Fachgruppen und Funktionen – persönliche Termine nie','bool','Kalender',61),
('kalender_ics_veranstaltungen','1','Kalender-Abo: Veranstaltungen','Ohne Gästeliste, nur Titel, Zeit und Ort','bool','Kalender',62),
('kalender_ics_besprechungen','1','Kalender-Abo: Besprechungen','Titel, Zeit und Ort – keine Tagesordnung','bool','Kalender',63),
('kalender_ics_fristen','0','Kalender-Abo: Fahrzeugfristen','HU, SP und UVV je Fahrzeug als ganztägiger Eintrag','bool','Kalender',64),
('kalender_ics_beschreibung','0','Kalender-Abo: Beschreibungen mitgeben','Aus heißt: nur Titel, Zeit und Ort gehen hinaus','bool','Kalender',65),
('kalender_ha_intervall_minuten','60','Kalender aus Home Assistant holen alle … Minuten','Mindestens 5. Geholt werden 30 Tage zurück und ein Jahr voraus.','number','Kalender',60),
('kalender_besprechung_wochen','6','Besprechung: Termine der nächsten … Wochen anbieten','Was in der Besprechung mitgenommen werden kann','number','Kalender',70),
('verbrauch_modul_name','Verbrauch','Bezeichnung des Verbrauchsmoduls','','text','Verbrauch',10),
('thw_modul_name','THW-Kontakte','Bezeichnung des Moduls THW-Kontakte','Dienststellen (Landesverband, Regionalstelle, Ortsverbände) und Funktionspostfächer.','text','Allgemein',16),
('stan_modul_name','STAN','Bezeichnung des Moduls STAN','Die Stärke- und Ausstattungsnachweisung als Dokumentenpaket in Versionen.','text','Allgemein',17),
('stan_max_mb','1024','STAN-Paket höchstens … MB','Eigene Grenze für STAN-Pakete und nachgereichte Dateien, unabhängig von der Upload-Grenze der Anlagen. Das Add-on lässt bis 2048 MB durch.','number','Allgemein',18),
('standort_modul_name','Standorte','Bezeichnung der Standortübersicht','Menüpunkt, unter dem alle durch Gebäude, Stockwerke und Räume klicken und sehen, was dort ist.','text','Allgemein',15),
('verbrauch_intro','Zählerstände für Strom, Gas und Wasser – aus Home Assistant, von Hand oder per QR-Code am Zähler.','Einleitungstext im Verbrauchsmodul','','textarea','Verbrauch',20),
('verbrauch_user_darf_sehen','0','Alle Mitglieder dürfen den Verbrauch sehen','Sonst nur Leitung und Administration','bool','Verbrauch',30),
('verbrauch_user_darf_ablesen','1','Wer sehen darf, darf auch Stände eintragen','Sonst nur die Leitung','bool','Verbrauch',40),
('verbrauch_ha_intervall_minuten','60','Zähler aus Home Assistant lesen alle … Minuten','Läuft mit dem Abruf über cron.php, mindestens 5. Ein neuer Stand wird nur gespeichert, wenn er sich geändert hat.','number','Verbrauch',50),
('verbrauch_anomalie_faktor','1.5','Auffällig ab dem … -Fachen','Die letzte Woche gegen den Tagesdurchschnitt der bis zu acht Wochen davor; mindestens 14 Tage Vergleich. 1,5 = anderthalbfach.','number','Verbrauch',60),
('sim_vertrag_warnung_tage','60','Vorwarnung fuer das Vertragsende (Tage)','Ab wann eine Karte als bald faellig gilt','number','SIM-Karten',40),
('veranstaltung_modul_name','Veranstaltungen','Bezeichnung des Veranstaltungsmoduls','','text','Veranstaltungen',10),
('veranstaltung_intro','Veranstaltungen des Ortsverbands: Termin, Budget, Rechnungen und die Gaesteliste an einer Stelle.','Einleitungstext im Veranstaltungsmodul','','textarea','Veranstaltungen',20),
('veranstaltung_user_darf_sehen','1','Alle Mitglieder duerfen Veranstaltungen sehen','Anlegen und aendern darf nur die OV-Leitung','bool','Veranstaltungen',30),
('veranstaltung_code_laenge','6','Laenge des Einladungscodes','Anzahl der Zeichen hinter der kurzen Adresse. Vorgabe fuer neue Veranstaltungen, je Veranstaltung aenderbar. Mehr Zeichen heisst schwerer zu erraten.','number','Veranstaltungen',40),
('veranstaltung_begleiter_max','0','Begleiter je eingeladener Person (Vorgabe)','0 = niemand bringt jemanden mit. Je Veranstaltung aenderbar.','number','Veranstaltungen',50),
('veranstaltung_kommentare','1','Kommentare auf der Einladungsseite (Vorgabe)','Eingeladene koennen der Rueckmeldung eine Nachricht mitgeben. Je Veranstaltung aenderbar.','bool','Veranstaltungen',60),
('veranstaltung_ohne_gaesteliste','ausbildung,uebung','Arten ohne Gaesteliste','Kurznamen der Veranstaltungsarten, durch Komma getrennt (siehe Verwaltung - Auswahllisten - Veranstaltungsarten). Bei diesen Arten wird beim Anlegen nur die Teilnehmerzahl erfasst, keine Einladungen. Je Veranstaltung umschaltbar.','text','Veranstaltungen',65),
('veranstaltung_verpflegung','ausbildung,uebung,einsatz','Arten mit Verpflegung','Bei diesen Arten ist „Verpflegung kalkulieren" von vornherein angehakt. Kurznamen der Arten, mit Komma getrennt.','text','Veranstaltungen',60),
('veranstaltung_intervall_minuten','10','Rueckmeldungen abholen alle (Minuten)','Wie oft der automatische Abruf beim Connector nach neuen Rueckmeldungen sieht','number','Veranstaltungen',70),
('session_lifetime','43200','Session-Laufzeit in Sekunden','Standard: 12 Stunden','number','Sicherheit',10),
('login_max_versuche','8','Fehlversuche bis Sperre','Sperre gilt pro Benutzername für die Sperrdauer','number','Sicherheit',20),
('login_sperre_minuten','15','Sperrdauer in Minuten','','number','Sicherheit',30),
('passwort_min_laenge','10','Mindestlänge Passwort','','number','Sicherheit',40),
('totp_pflicht','leitung','Zweiter Faktor (Authenticator-App)','Wer ihn einrichten muss. Pflichtige ohne zweiten Faktor kommen nach der Anmeldung nur ins Profil, bis er eingerichtet ist.','select','Sicherheit',50),
('backup_automatisch_tage','0','Automatische Sicherung alle … Tage','0 = aus. Läuft nachts mit dem Abruf über cron.php (im Add-on eingerichtet). Die Sicherungen liegen im Datenordner unter sicherungen/.','number','Sicherung',10),
('backup_aufheben_anzahl','7','Automatische Sicherungen aufheben','So viele der automatischen Sicherungen bleiben, ältere werden gelöscht. Von Hand angelegte bleiben immer.','number','Sicherung',20),
('ki_aktiv','0','KI-Auswertung einschalten','Hauptschalter. Aus = es wird nichts eingereiht, keine Verbindung aufgebaut und nichts verändert; schon vorhandene Zusammenfassungen bleiben sichtbar.','bool','KI-Auswertung',10),
('ki_ollama_url','','Adresse von Ollama','Nur im eigenen Netz, z. B. http://192.168.1.20:11434 oder http://ollama:11434. Öffentliche Adressen werden abgelehnt – die Dokumente verlassen das Haus nicht.','text','KI-Auswertung',20),
('ki_modell','qwen2.5:7b','Textmodell','Name des Modells in Ollama, das Texte zusammenfasst (ollama pull qwen2.5:7b). Bewährt: qwen2.5:7b, llama3.1:8b, mistral.','text','KI-Auswertung',30),
('ki_vision_modell','','Vision-Modell (optional)','Modell, das Bilder und gescannte PDFs beschreibt, z. B. llava:7b oder minicpm-v. Leer = Bilder und gescannte PDFs werden nicht ausgewertet.','text','KI-Auswertung',40),
('ki_timeout_sek','120','Zeitlimit je Datei (Sekunden)','Kleine Rechner brauchen für ein 7B-Modell gut eine Minute je Dokument. Zwischen 10 und 600.','number','KI-Auswertung',50),
('ki_embedding_modell','nomic-embed-text','Embedding-Modell für die Bedeutungssuche','Modell in Ollama, das Absätze der STAN in Vektoren verwandelt (ollama pull nomic-embed-text; mehrsprachig genauer: bge-m3). Leer = nur Stichwortsuche. Der minütliche Abruf liest die Absätze nach und nach ein.','text','KI-Auswertung',57),
('ki_num_ctx','8192','Kontextfenster je Anfrage (Token)','Wie viel Text Ollama je Anfrage sieht. 8192 passt für 7B-Modelle mit 8 GB RAM; 16384 oder 32768 geben dem STAN-Chat ganze Dokumente, brauchen aber mehr Arbeitsspeicher und ein Modell, das so viel kann.','number','KI-Auswertung',55),
('ki_max_zeichen','12000','Höchstens … Zeichen Text je Datei','Längere Dokumente werden für das Modell gekürzt, der Anfang zählt. Mehr Zeichen = genauer, aber langsamer.','number','KI-Auswertung',60),
('ki_fahrzeuge','1','Fahrzeugakte und Aufträge auswerten','Dokumente und Fotos an Fahrzeugen und Instandsetzungsaufträgen.','bool','KI-Auswertung',70),
('ki_veranstaltungen','1','Dateien der Veranstaltungen auswerten','Rechnungen, Angebote, Pläne an Veranstaltungen.','bool','KI-Auswertung',80),
('ki_termine','1','Anhänge der Termine auswerten','Einladungen und Unterlagen am Termin.','bool','KI-Auswertung',90),
('ki_standorte','1','Bilder der Stell- und Lagerplätze auswerten','Nur mit Vision-Modell sinnvoll.','bool','KI-Auswertung',100),
('ki_stan','1','STAN-Dokumente auswerten','Zusammenfassung und Schlagwörter je Dokument im STAN-Paket – macht die STAN durchsuchbar.','bool','KI-Auswertung',110),
('ki_stan_chat','1','Fragen an die STAN (Chat)','Auf der STAN-Seite Fragen in eigenen Worten stellen; das Textmodell antwortet aus passenden Auszuegen der Dateien und nennt die Quellen. Braucht den Hauptschalter und „STAN-Dokumente auswerten".','bool','KI-Auswertung',115),
('ki_newsletter','1','Newsletter zusammenfassen','Zusammenfassung des hochgeladenen Newsletter-PDFs für die Verwaltung.','bool','KI-Auswertung',120),
('ki_kontakte','1','Kontakte: Kategorie vorschlagen','Je Kontakt schlägt das Textmodell eine Kategorie aus der Auswahlliste vor, nie eine neue; übernommen wird von Hand. Es gehen Name, Organisation, Funktion, Ort, E-Mail-Domain und Notiz mit – keine Rufnummern, keine Anschrift.','bool','KI-Auswertung',125),
('ki_wuensche','1','Anlagen der Wünsche auswerten','Angebote, Rechnungen und Datenblätter an den Wünschen – mit Zusammenfassung und Schlagwörtern in der Dateiablage.','bool','KI-Auswertung',124),
('ki_ablage','1','Dokumente der Dateiablage auswerten','Jedes Dokument, das in einer eigenen Kategorie der Dateiablage landet, bekommt eine Zusammenfassung und Schlagwörter.','bool','KI-Auswertung',126),
('ki_buchungen','1','Belege der Ausgaben und Einnahmen auswerten','Rechnungen, Quittungen und Bescheide an den Buchungen im Budget – mit Zusammenfassung und Schlagwörtern in der Dateiablage.','bool','KI-Auswertung',127),
('newsletter_modul_name','Newsletter','Bezeichnung des Moduls Newsletter','Hochgeladene PDF-Newsletter an Adresslisten verschicken, mit Abmeldelink und Sperrliste.','text','Newsletter',10),
('newsletter_user_darf_sehen','0','Alle Angemeldeten sehen die Newsletter','Aus = nur die Leitung. Anlegen, planen und verschicken kann in jedem Fall nur die Leitung.','bool','Newsletter',20),
('newsletter_je_abruf','50','Mails je Abruf','So viele Newsletter-Mails verschickt der automatische Abruf je Minute – schonend für den Mailserver.','number','Newsletter',30),
('newsletter_intervall_minuten','10','Abmeldungen abholen alle (Minuten)','Wie oft der automatische Abruf beim Connector nach Abmeldungen sieht; vor jedem Versand wird die Sperrliste ohnehin angewandt.','number','Newsletter',40),
('newsletter_fusstext','','Fußzeile mit Abmeldelink','Steht unter jedem Newsletter; {link} wird der Abmeldelink, {ov} der Name des Ortsverbands. Leer = „Du bekommst diesen Newsletter von {ov}. Abbestellen: {link}".','textarea','Newsletter',50),
('umfrage_modul_name','Abstimmungen','Bezeichnung des Moduls Abstimmungen','Umfragen mit einer oder mehreren Seiten, über den Connector im Netz, Antworten verschlüsselt.','text','Abstimmungen',10),
('umfrage_user_darf_sehen','0','Alle Angemeldeten sehen Abstimmungen und Ergebnisse','Aus = nur die Leitung. Gestalten, freigeben und löschen kann in jedem Fall nur die Leitung.','bool','Abstimmungen',20),
('umfrage_intervall_minuten','5','Antworten abholen alle (Minuten)','Wie oft der automatische Abruf beim Connector nach neuen Antworten sieht. Beim Connector bleibt nach dem Abholen nichts liegen.','number','Abstimmungen',30),
('umfrage_code_laenge','6','Länge des Codes','Anzahl der Zeichen hinter der kurzen Adresse. Mehr Zeichen heißt schwerer zu erraten.','number','Abstimmungen',40),
('umfrage_bericht_stunde','7','Berichte verschicken ab (Uhr)','Tägliche und wöchentliche Berichte gehen frühestens ab dieser vollen Stunde hinaus, beim nächsten automatischen Abruf.','number','Abstimmungen',50),
('getraenke_modul_name','Getränke','Bezeichnung des Moduls Getränke','Lieferanten, Getränkearten, Lager je Platz, Leermeldungen per QR-Code, Bestellungen per E-Mail, Abrechnung ins Budget.','text','Getränke',10),
('getraenke_user_darf_sehen','1','Alle Angemeldeten sehen Bestand und Bestellungen','Aus = nur die Leitung.','bool','Getränke',20),
('getraenke_user_darf_verwalten','0','Alle Angemeldeten dürfen buchen und bestellen','Aus = buchen, Bestellungen anlegen und verschicken kann nur die Leitung. Die Rechnung ins Budget legt in jedem Fall nur die Leitung.','bool','Getränke',30),
('getraenke_lieferadresse','','Lieferadresse','Steht in jeder Bestell-Mail unter „Lieferung an", eine Zeile je Adresszeile. Leer = nur der gewählte Platz.','textarea','Getränke',40),
('getraenke_bestell_hinweis','','Hinweistext in Bestellungen','Steht in jeder Bestell-Mail vor dem Gruß, z. B. Öffnungszeiten oder „Leergut steht bereit".','textarea','Getränke',50),
('getraenke_intervall_minuten','5','Meldungen abholen alle (Minuten)','Wie oft der automatische Abruf beim Connector nach Leermeldungen sieht.','number','Getränke',60),
('getraenke_konto_inhaber','','Strichliste: Kontoinhaber','Wem das Vereinskonto gehört – genau so, wie die Bank den Namen führt; Banken vergleichen ihn bei jeder Überweisung. Steht in Abrechnung, E-Mail und GiroCode.','text','Getränke',70),
('getraenke_konto_iban','','Strichliste: IBAN','Das Vereinskonto, auf das die Getränke überwiesen werden. Ohne gültige IBAN gibt es keine Zahlungsbitte per E-Mail.','text','Getränke',80),
('getraenke_kassenwart_mail','','Strichliste: E-Mail der Kasse','Dorthin geht die Gesamtliste als PDF, wenn man sie auf der Strichliste verschickt.','text','Getränke',90),
('mail_aktiv','0','E-Mail-Versand einschalten','Hauptschalter. Aus = es geht keine Nachricht hinaus; Berichte der Abstimmungen bleiben liegen.','bool','E-Mail',10),
('mail_host','','SMTP-Server','Rechnername des Postausgangsservers, z. B. smtp.example.de oder mail.thw-musterstadt.de.','text','E-Mail',20),
('mail_port','587','Port','587 für STARTTLS, 465 für SSL/TLS, 25 ohne Verschlüsselung.','number','E-Mail',30),
('mail_sicherheit','starttls','Verschlüsselung','','select','E-Mail',40),
('mail_benutzer','','Benutzername','Meist die E-Mail-Adresse des Postfachs. Leer = ohne Anmeldung (nur bei einem Server im eigenen Netz).','text','E-Mail',50),
('mail_passwort','','Passwort','','password','E-Mail',60),
('mail_absender','','Absenderadresse','Die Adresse, von der die Nachrichten kommen. Viele Anbieter verlangen, dass sie zum Postfach gehört.','text','E-Mail',70),
('mail_absender_name','OV-Multitool','Absendername','Erscheint vor der Adresse, z. B. „THW OV Musterstadt".','text','E-Mail',80),
('geo_aktiv','0','Entfernungen rechnen (!! TEST !!)','Testbetrieb über öffentliche Dienste ohne Gewähr: Nominatim (OpenStreetMap) übersetzt Adressen, der OSRM-Demoserver rechnet Strecken. Aus = es wird nichts angefragt; schon gemerkte Entfernungen bleiben sichtbar.','bool','Entfernungen (!! TEST !!)',10),
('geo_pause_sek','120','Pause zwischen zwei Anfragen (Sekunden)','Höchstens eine Anfrage je Abruf und nur nach dieser Pause – die öffentlichen Dienste vertragen keine Last. Mindestens 30, höchstens 3600.','number','Entfernungen (!! TEST !!)',20),
('geo_nominatim_url','https://nominatim.openstreetmap.org','Adressdienst (Nominatim)','Übersetzt Anschriften in Koordinaten. Wer Nominatim oder Photon selbst betreibt, trägt hier seine Adresse ein.','text','Entfernungen (!! TEST !!)',30),
('geo_osrm_url','https://router.project-osrm.org','Streckendienst (OSRM) – !! TEST !!','Öffentlicher Demoserver des OSRM-Projekts, ohne Zusage, dass er läuft. Wer OSRM selbst betreibt (Docker im eigenen Netz), trägt hier seine Adresse ein.','text','Entfernungen (!! TEST !!)',40);

-- ---------- Bestellberechtigungen ----------
-- Nur Vorgaben: vorhandene Zeilen bleiben unberührt, Änderungen in der
-- Verwaltung werden also nicht überschrieben.
INSERT IGNORE INTO bestell_rechte (rolle, darf_freigeben, darf_bestellen) VALUES
('admin',1,1),
('leitung',1,1),
('user',0,0);

INSERT IGNORE INTO bestell_rechte (funktion_id, darf_freigeben, darf_bestellen)
SELECT id, 1, 0 FROM list_items WHERE list_key = 'funktion' AND slug IN ('ob','stellv-ob');

INSERT IGNORE INTO bestell_rechte (funktion_id, darf_freigeben, darf_bestellen)
SELECT id, 0, 1 FROM list_items WHERE list_key = 'funktion' AND slug = 'verwaltungsbeauftragter';
