/* OV-Multitool – kleine Helfer, bewusst ohne Framework */
(function () {
  'use strict';

  var euro = new Intl.NumberFormat('de-DE', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  /* Wischbare Navigation am Handy: den aktiven Eintrag in die Mitte holen.
     Bewusst über scrollLeft statt scrollIntoView – das würde die Seite mitverschieben. */
  var leiste = document.querySelector('.mainnav__inner');
  var aktiv = leiste && leiste.querySelector('.mainnav__item.is-active');
  if (aktiv && leiste.scrollWidth > leiste.clientWidth) {
    leiste.scrollLeft = aktiv.offsetLeft - (leiste.clientWidth - aktiv.offsetWidth) / 2;
  }

  /* An den Rändern zeigen, dass es weitergeht: Verlauf und Pfeil.
     Ein Rest von zwei Pixeln bleibt unbeachtet – gebrochene Zoomstufen
     lassen scrollLeft sonst nie ganz bei null oder ganz am Ende landen. */
  if (leiste) {
    var navLeiste = leiste.closest('.mainnav');
    var pfeile = navLeiste ? navLeiste.querySelectorAll('[data-nav-pfeil]') : [];

    var zeigeRaender = function () {
      // Solange die Leiste nicht sichtbar ist (Breite 0), lässt sich nichts messen
      if (!leiste.clientWidth) {
        return;
      }
      var rest = leiste.scrollWidth - leiste.clientWidth - leiste.scrollLeft;
      navLeiste.classList.toggle('hat-links', leiste.scrollLeft > 2);
      navLeiste.classList.toggle('hat-rechts', rest > 2);
    };

    if (navLeiste) {
      leiste.addEventListener('scroll', zeigeRaender, { passive: true });
      window.addEventListener('resize', zeigeRaender);
      Array.prototype.forEach.call(pfeile, function (pfeil) {
        pfeil.addEventListener('click', function () {
          // Den Wert direkt setzen; weich läuft es über scroll-behavior in der
          // CSS. scrollBy mit behavior verschlucken manche Umgebungen.
          var weite = Math.max(120, Math.round(leiste.clientWidth * 0.7));
          var richtung = parseInt(pfeil.getAttribute('data-nav-pfeil'), 10) || 1;
          var ziel = leiste.scrollLeft + weite * richtung;
          leiste.scrollLeft = Math.max(0, Math.min(ziel, leiste.scrollWidth - leiste.clientWidth));
          zeigeRaender();
        });
      });
      zeigeRaender();
    }
  }

  /* Menübaum: Eine Gruppe in der Leiste zeigt ihre Module, statt gleich zu ihrem ersten Modul zu
     springen. Am Desktop als zweite Zeile – dort steht die Gruppe der aufgerufenen Seite in Ruhe
     offen. Am Handy als Blatt über der Leiste: in Ruhe ist alles zu, damit nichts den Inhalt
     verdeckt; Tippen neben das Blatt, auf ✕ oder Esc schließt es. Offen ist höchstens eine. */
  var navGruppen = document.querySelectorAll('[data-nav-gruppe]');
  if (navGruppen.length) {
    var navWurzel = document.querySelector('.mainnav');
    var navPanels = document.querySelectorAll('[data-nav-panel]');
    var navAktiv = document.querySelector('[data-nav-panel][data-nav-aktiv]');
    var navAktivId = navAktiv ? navAktiv.getAttribute('data-nav-panel') : null;
    var navSchmal = window.matchMedia('(max-width: 859px)');
    var navRuhe = function () { return navSchmal.matches ? null : navAktivId; };
    var navOffen = null;
    var navZeigen = function (id) {
      navOffen = id;
      Array.prototype.forEach.call(navPanels, function (p) { p.hidden = p.getAttribute('data-nav-panel') !== id; });
      Array.prototype.forEach.call(navGruppen, function (g) {
        g.setAttribute('aria-expanded', g.getAttribute('data-nav-gruppe') === id ? 'true' : 'false');
      });
      // Am Handy liegt das Blatt über der Seite: abdunkeln und die Seite dahinter festhalten
      document.body.classList.toggle('nav-offen', navSchmal.matches && id !== null);
    };
    navWurzel.classList.add('hat-js');
    navZeigen(navRuhe());
    Array.prototype.forEach.call(navGruppen, function (g) {
      g.addEventListener('click', function (ev) {
        // mit gedrückter Taste (neuer Tab) bleibt es beim Verweis auf das erste Modul
        if (ev.ctrlKey || ev.metaKey || ev.shiftKey || ev.button > 0) { return; }
        ev.preventDefault();
        var id = g.getAttribute('data-nav-gruppe');
        navZeigen(navOffen === id ? (navSchmal.matches ? null : (id === navAktivId ? null : navAktivId)) : id);
        if (navOffen === id && navSchmal.matches) {
          // im Blatt gleich das aufgerufene Modul oder das erste in die Hand geben
          var panel = document.getElementById('nav-' + id);
          var ziel = panel && (panel.querySelector('.mainnav__unter.is-active') || panel.querySelector('.mainnav__unter'));
          if (ziel) { ziel.focus({ preventScroll: true }); }
        }
      });
    });
    document.addEventListener('click', function (ev) {
      if (ev.target.closest('[data-nav-zu]')) { navZeigen(navRuhe()); return; }
      if (navOffen !== navRuhe() && !ev.target.closest('.mainnav')) { navZeigen(navRuhe()); }
    });
    document.addEventListener('keydown', function (ev) {
      if (ev.key === 'Escape' && navOffen !== navRuhe()) { navZeigen(navRuhe()); }
    });
    // Beim Drehen des Handys oder Ändern der Fensterbreite in den Ruhezustand der neuen Ansicht
    var navWechsel = function () { navZeigen(navRuhe()); };
    if (navSchmal.addEventListener) { navSchmal.addEventListener('change', navWechsel); } else if (navSchmal.addListener) { navSchmal.addListener(navWechsel); }
  }

  function num(el) {
    if (!el) return 0;
    var v = String(el.value || '').replace(/\s|€/g, '');
    if (v.indexOf(',') > -1) v = v.replace(/\./g, '').replace(',', '.');
    var n = parseFloat(v);
    return isNaN(n) ? 0 : n;
  }

  /* Gesamtbetrag im Wunschformular automatisch berechnen */
  var anzahl = document.getElementById('f-anzahl');
  var einzel = document.getElementById('f-netto-einzel');
  var gesamt = document.getElementById('f-netto-gesamt');
  var hinweis = document.getElementById('f-gesamt-hinweis');

  if (anzahl && einzel && gesamt) {
    var touched = false;
    gesamt.addEventListener('input', function () { touched = true; });

    function recalc() {
      var total = num(anzahl) * num(einzel);
      if (!touched || !gesamt.value) {
        gesamt.value = total > 0 ? euro.format(total) : '';
      }
      if (hinweis) {
        hinweis.textContent = total > 0 ? 'Rechnerisch: ' + euro.format(total) + ' €' : '';
      }
    }
    anzahl.addEventListener('input', recalc);
    einzel.addEventListener('input', recalc);
    recalc();
  }

  /* Zielauswahl im Aufgabenformular umschalten */
  var targetType = document.getElementById('f-target-type');
  if (targetType) {
    var toggleTarget = function () {
      ['fachgruppe', 'funktion', 'user'].forEach(function (t) {
        var box = document.getElementById('target-' + t);
        if (box) box.hidden = (targetType.value !== t);
      });
    };
    targetType.addEventListener('change', toggleTarget);
    toggleTarget();
  }

  /* Serien: nur die Felder zeigen, die zum gewählten Rhythmus gehören */
  var regel = document.getElementById('f-regel');
  if (regel) {
    var einheit = document.getElementById('f-intervall-einheit');
    var zeigeRegel = function () {
      document.querySelectorAll('[data-regel]').forEach(function (feld) {
        feld.hidden = feld.getAttribute('data-regel').split(' ').indexOf(regel.value) === -1;
      });
      if (einheit) einheit.textContent = regel.value === 'woche' ? 'Woche(n)' : 'Monat(e)';
    };
    regel.addEventListener('change', zeigeRegel);
    zeigeRegel();
  }

  /* Filter beim Ändern direkt anwenden */
  /* Veranstaltung: Gästeliste oder nur eine Zahl.
     Manche Arten (Ausbildung, Übung) kommen ohne Liste aus – beim Anlegen
     folgt der Haken der gewählten Art, danach entscheidet die Person. */
  var gaesteliste = document.getElementById('gaesteliste');
  if (gaesteliste) {
    var einladungen = document.getElementById('einladungen-block');
    var art = document.getElementById('typ_id');

    var zeigen = function () {
      if (einladungen) { einladungen.hidden = !gaesteliste.checked; }
    };
    gaesteliste.addEventListener('change', zeigen);
    zeigen();

    if (art && art.getAttribute('data-neu') === '1') {
      var ohne = (art.getAttribute('data-ohne-liste') || '').split(',').filter(Boolean);
      art.addEventListener('change', function () {
        gaesteliste.checked = ohne.indexOf(art.value) === -1;
        zeigen();
      });
    }
  }

  /* Abschnitte, die an einem Haken hängen (Vertrag, PIN und PUK) */
  /* Tankkarten: der Grund der Sperrung erscheint nur, wenn „Gesperrt" gewählt ist */
  document.querySelectorAll('[data-verbleib]').forEach(function (wahl) {
    var grund = document.querySelector('[data-verbleib-grund]');
    if (!grund) { return; }
    var zeigen = function () { grund.hidden = wahl.value !== 'gesperrt'; };
    wahl.addEventListener('change', zeigen);
    zeigen();
  });

  document.querySelectorAll('[data-schalter]').forEach(function (haken) {
    var name = haken.getAttribute('data-schalter');
    var bloecke = document.querySelectorAll('[data-schalter-block="' + name + '"]');
    var zeige = function () {
      Array.prototype.forEach.call(bloecke, function (b) { b.hidden = !haken.checked; });
    };
    haken.addEventListener('change', zeige);
    zeige();
  });

  /* SIM-Karte: Mobilfunk oder TETRA – je Welt andere Felder */
  var karteArt = document.querySelector('[data-karte-art]');
  if (karteArt) {
    var artFelder = document.querySelectorAll('[data-art-feld]');
    var zeigeArt = function () {
      Array.prototype.forEach.call(artFelder, function (feld) {
        feld.hidden = feld.getAttribute('data-art-feld') !== karteArt.value;
      });
    };
    karteArt.addEventListener('change', zeigeArt);
    zeigeArt();
  }

  /* Karten und Funkgeräte: nur das Auswahlfeld zeigen, das zur Zuordnung passt.
     Ohne JavaScript stehen alle drei da – gespeichert wird trotzdem das richtige. */
  var zielAuswahl = document.querySelector('[data-ziel-auswahl]');
  if (zielAuswahl) {
    var felder = document.querySelectorAll('[data-ziel-feld]');
    var zeigeZiel = function () {
      Array.prototype.forEach.call(felder, function (feld) {
        feld.hidden = feld.getAttribute('data-ziel-feld') !== zielAuswahl.value;
      });
    };
    zielAuswahl.addEventListener('change', zeigeZiel);
    zeigeZiel();
  }

  document.querySelectorAll('form[data-autosubmit] select').forEach(function (sel) {
    sel.addEventListener('change', function () { sel.form.submit(); });
  });

  /* Listen mit Markierfeldern: das Feld in der Kopfzeile markiert alle Zeilen der Seite (data-alle-markieren = Name der Felder) */
  document.querySelectorAll('input[data-alle-markieren]').forEach(function (alle) {
    alle.addEventListener('change', function () {
      // form.elements statt querySelectorAll: so zählen auch Felder, die außerhalb stehen und per form="…" dazugehören
      Array.prototype.forEach.call(alle.form.elements, function (feld) {
        if (feld.type === 'checkbox' && feld.name === alle.getAttribute('data-alle-markieren')) { feld.checked = alle.checked; }
      });
    });
  });

  /* Symbolwahl (taktisches Zeichen): neben der Auswahl das gewählte Zeichen zeigen */
  document.querySelectorAll('select[data-symbol-wahl]').forEach(function (sel) {
    var bild = document.getElementById(sel.getAttribute('data-symbol-wahl'));
    if (!bild) { return; }
    sel.addEventListener('change', function () {
      var o = sel.options[sel.selectedIndex];
      var src = o ? o.getAttribute('data-src') : '';
      if (src) { bild.src = src; bild.hidden = false; } else { bild.hidden = true; bild.removeAttribute('src'); }
    });
  });

  /* Verdeckte Werte (z. B. Cron-Aufruf mit Token): anzeigen und kopieren */
  document.querySelectorAll('[data-geheim]').forEach(function (el) {
    var verdeckt = el.textContent;
    var box = el.nextElementSibling;
    if (!box) return;
    var zeigen = box.querySelector('[data-geheim-zeigen]');
    var kopieren = box.querySelector('[data-geheim-kopieren]');
    if (zeigen) {
      // Beschriftung kommt aus dem Knopf selbst; data-aus sagt, wie er im
      // offenen Zustand heißt (Vorgabe passt für den Cron-Aufruf)
      var anText = zeigen.textContent;
      var ausText = zeigen.getAttribute('data-aus') || 'Token verbergen';
      zeigen.addEventListener('click', function () {
        var offen = el.textContent !== verdeckt;
        el.textContent = offen ? verdeckt : el.getAttribute('data-geheim');
        zeigen.textContent = offen ? anText : ausText;
      });
    }
    if (kopieren && navigator.clipboard) {
      kopieren.addEventListener('click', function () {
        navigator.clipboard.writeText(el.getAttribute('data-geheim')).then(function () {
          var alt = kopieren.textContent;
          kopieren.textContent = 'Kopiert';
          setTimeout(function () { kopieren.textContent = alt; }, 1500);
        });
      });
    } else if (kopieren) {
      kopieren.hidden = true;
    }
  });

  /* Hallenplan bearbeiten: ein Klick ins Bild füllt die Prozentwerte und zeigt die Markierung */
  document.querySelectorAll('[data-plan-editor]').forEach(function (plan) {
    var form = document.querySelector('form[data-plan-form]');
    var bild = plan.querySelector('img');
    var neu = plan.querySelector('.plan__marker--neu');
    if (!form || !bild) { return; }
    plan.addEventListener('click', function (ev) {
      var r = bild.getBoundingClientRect();
      if (r.width === 0 || r.height === 0) { return; }
      var x = Math.min(100, Math.max(0, (ev.clientX - r.left) / r.width * 100));
      var y = Math.min(100, Math.max(0, (ev.clientY - r.top) / r.height * 100));
      form.x.value = x.toFixed(1);
      form.y.value = y.toFixed(1);
      if (neu) {
        neu.style.left = x + '%';
        neu.style.top = y + '%';
        neu.hidden = false;
        var wahl = form.kind_id;
        var label = neu.querySelector('.plan__label');
        if (label && wahl && wahl.options[wahl.selectedIndex]) {
          label.textContent = wahl.options[wahl.selectedIndex].textContent.replace(' (im Plan)', '');
        }
      }
    });
  });

  /* "Jetzt Position setzen": erst den Standort holen, dann absenden */
  document.querySelectorAll('form[data-position]').forEach(function (form) {
    var hinweis = document.getElementById('position-hinweis');
    var knopf = form.querySelector('button[type=submit]');

    function sage(text) {
      if (hinweis) { hinweis.textContent = text; }
    }

    if (!navigator.geolocation) {
      sage('Dieses Gerät gibt seinen Standort nicht heraus.');
      if (knopf) { knopf.disabled = true; }
      return;
    }

    form.addEventListener('submit', function (ev) {
      if (form.lat.value !== '') {
        return;   // zweiter Durchlauf: jetzt wirklich abschicken
      }
      ev.preventDefault();
      if (knopf) { knopf.disabled = true; }
      sage('Standort wird ermittelt – bitte die Nachfrage des Browsers bestätigen …');

      navigator.geolocation.getCurrentPosition(function (pos) {
        form.lat.value = pos.coords.latitude;
        form.lng.value = pos.coords.longitude;
        form.genauigkeit.value = pos.coords.accuracy || '';
        form.submit();
      }, function (fehler) {
        if (knopf) { knopf.disabled = false; }
        sage(fehler.code === 1
          ? 'Ohne Erlaubnis geht es nicht. Sie lässt sich in den Browser-Einstellungen für diese Seite setzen.'
          : 'Der Standort ließ sich nicht ermitteln: ' + (fehler.message || 'unbekannter Grund') + '.');
      }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 10000 });
    });
  });

  /* Rückfrage vor dem Löschen.
     data-confirm2 hängt eine zweite Frage an – für Schritte, die anderen
     draußen etwas kaputtmachen, etwa einen ausgehängten QR-Code. */
  document.querySelectorAll('[data-confirm]').forEach(function (el) {
    el.addEventListener('click', function (ev) {
      if (!window.confirm(el.getAttribute('data-confirm'))) {
        ev.preventDefault();
        return;
      }
      var zweite = el.getAttribute('data-confirm2');
      if (zweite && !window.confirm(zweite)) {
        ev.preventDefault();
      }
    });
  });

  /* Auswahl zeigen und vor zu großen Dateien warnen.
     Früher wurde die Auswahl bei Übergröße einfach geleert – am Handy sah es
     dann aus, als ließe sich gar kein Foto auswählen. */
  document.querySelectorAll('input[type=file][data-max-mb]').forEach(function (inp) {
    /* Mehrfachauswahl nur am Rechner: die Auswahldialoge mancher Handys geben
       bei "multiple" gar keine Datei zurück. Einzeln klappt es dort. */
    var amHandy = window.matchMedia && window.matchMedia('(pointer: coarse)').matches;
    if (amHandy && inp.hasAttribute('multiple')) {
      inp.removeAttribute('multiple');
      inp.setAttribute('data-einzeln', '1');
    }

    var grundtext = inp.getAttribute('data-einzeln')
      ? 'Auf diesem Gerät lässt sich eine Datei auf einmal auswählen – weitere nach dem Hochladen hinzufügen.'
      : '';
    var hinweis = document.createElement('div');
    hinweis.className = 'small muted';
    hinweis.style.marginTop = '.3rem';
    hinweis.textContent = grundtext;
    inp.insertAdjacentElement('afterend', hinweis);

    function mb(bytes) { return (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB'; }

    inp.addEventListener('change', function () {
      var grenze = parseFloat(inp.getAttribute('data-max-mb')) || 0;
      var dateien = inp.files || [];
      var gross = [];
      var summe = 0;
      for (var i = 0; i < dateien.length; i++) {
        summe += dateien[i].size;
        if (grenze > 0 && dateien[i].size > grenze * 1048576) {
          gross.push(dateien[i].name + ' (' + mb(dateien[i].size) + ')');
        }
      }
      var knopf = inp.form ? inp.form.querySelector('button[type=submit]') : null;

      if (!dateien.length) {
        hinweis.textContent = grundtext;
        hinweis.className = 'small muted';
        if (knopf) { knopf.disabled = false; }
        return;
      }
      var nachsatz = inp.getAttribute('data-einzeln')
        ? ' Weitere nach dem Hochladen hinzufügen.' : '';
      if (gross.length) {
        hinweis.className = 'small';
        hinweis.style.color = 'var(--bad)';
        hinweis.textContent = 'Zu groß (Grenze ' + grenze + ' MB): ' + gross.join(', ')
          + '. Die Grenze lässt sich in den Einstellungen erhöhen.';
        if (knopf) { knopf.disabled = true; }
        return;
      }
      hinweis.className = 'small muted';
      hinweis.style.color = '';
      hinweis.textContent = dateien.length + ' Datei(en) ausgewählt, zusammen ' + mb(summe) + '.' + nachsatz;
      if (knopf) { knopf.disabled = false; }
    });
  });

  // Veranstaltung: Tagesraster der Verpflegung aus Datum und Uhrzeit, Dauer dazu
  var vtTabelle = document.getElementById('verpflegung-tage');
  if (vtTabelle) {
    var vtGespeichert = {};
    try { vtGespeichert = JSON.parse(vtTabelle.getAttribute('data-tage') || '{}') || {}; } catch (e) { vtGespeichert = {}; }
    var vtDauer = document.getElementById('verpflegung-dauer');
    var vtAngefasst = {};
    vtTabelle.addEventListener('change', function (ev) {
      var m = ev.target && ev.target.name ? ev.target.name.match(/^vt\[(\d{4}-\d{2}-\d{2})\]\[(\w+)\]$/) : null;
      if (m) { vtAngefasst[m[1]] = vtAngefasst[m[1]] || {}; vtAngefasst[m[1]][m[2]] = ev.target.checked; }
    });
    var feld = function (id) { return document.getElementById(id); };
    var iso = function (d) {
      return d.getFullYear() + '-' + ('0' + (d.getMonth() + 1)).slice(-2) + '-' + ('0' + d.getDate()).slice(-2);
    };
    var lesbar = function (d) {
      return ['So', 'Mo', 'Di', 'Mi', 'Do', 'Fr', 'Sa'][d.getDay()] + ' ' + ('0' + d.getDate()).slice(-2) + '.' + ('0' + (d.getMonth() + 1)).slice(-2) + '.';
    };
    var bauen = function () {
      var datum = feld('datum') ? feld('datum').value : '';
      if (!datum) { vtTabelle.querySelector('tbody').innerHTML = ''; return; }
      var a = new Date(datum + 'T' + ((feld('beginn_zeit') && feld('beginn_zeit').value) || '00:00') + ':00');
      var endeDatum = (feld('ende_datum') && feld('ende_datum').value) || datum;
      var b = new Date(endeDatum + 'T' + ((feld('ende_zeit') && feld('ende_zeit').value) || '23:59') + ':00');
      if (isNaN(a.getTime())) { return; }
      if (isNaN(b.getTime()) || b < a) { b = new Date(datum + 'T23:59:00'); }
      // Nur Häkchen behalten, die jemand selbst gesetzt hat – der Rest folgt dem Zeitraum
      var aktuell = vtAngefasst;
      var zeilen = '';
      var tag = new Date(a.getFullYear(), a.getMonth(), a.getDate());
      var n = 0;
      while (tag <= b && n < 60) {
        var key = iso(tag);
        var eigene = aktuell[key] || {};
        var gespeichert = vtGespeichert[key] || null;
        zeilen += '<tr><td>' + lesbar(tag) + '</td>';
        [['fruehstueck', 8, 0], ['mittag', 12, 30], ['abend', 18, 30]].forEach(function (mz) {
          var t = new Date(tag.getFullYear(), tag.getMonth(), tag.getDate(), mz[1], mz[2]);
          var an = Object.prototype.hasOwnProperty.call(eigene, mz[0]) ? !!eigene[mz[0]]
            : (gespeichert ? !!gespeichert[mz[0]] : (t >= a && t <= b));
          zeilen += '<td><input type="checkbox" name="vt[' + key + '][' + mz[0] + ']" value="1"' + (an ? ' checked' : '') + '></td>';
        });
        zeilen += '</tr>';
        tag.setDate(tag.getDate() + 1);
        n++;
      }
      vtTabelle.querySelector('tbody').innerHTML = zeilen;
      if (vtDauer) {
        var min = Math.round((b - a) / 60000);
        var tage = Math.floor(min / 1440), std = Math.floor((min % 1440) / 60);
        vtDauer.textContent = min > 0
          ? 'Dauer: ' + (tage ? tage + (tage === 1 ? ' Tag ' : ' Tage ') : '') + (std ? std + ' Std.' : '') + ' – ' + n + ' Kalendertag' + (n === 1 ? '' : 'e')
          : '';
      }
    };
    ['datum', 'beginn_zeit', 'ende_datum', 'ende_zeit'].forEach(function (id) {
      if (feld(id)) { feld(id).addEventListener('change', bauen); }
    });
    bauen();
  }

  // Veranstaltung: Verpflegungsfelder nur mit Häkchen; bei neuer Veranstaltung Vorgabe aus der Art
  var verpflegung = document.getElementById('verpflegung');
  var verpflegungFelder = document.querySelector('[data-verpflegung-felder]');
  var typWahl = document.getElementById('typ_id');
  if (verpflegung && verpflegungFelder) {
    var verpflegungAngefasst = false;
    var zeigeVerpflegung = function () { verpflegungFelder.hidden = !verpflegung.checked; };
    verpflegung.addEventListener('change', function () { verpflegungAngefasst = true; zeigeVerpflegung(); });
    if (typWahl && typWahl.getAttribute('data-neu') === '1') {
      var passende = (typWahl.getAttribute('data-verpflegung') || '').split(',');
      typWahl.addEventListener('change', function () {
        if (verpflegungAngefasst) { return; }
        verpflegung.checked = passende.indexOf(typWahl.value) !== -1;
        zeigeVerpflegung();
      });
    }
    zeigeVerpflegung();
  }

  // Funkgerät: "fest verbaut" aus der Art vorbelegen, solange das Häkchen nicht von Hand gesetzt wurde
  var festArt = document.querySelector('select[data-fest-vorgabe]');
  var festHaken = document.getElementById('fest_verbaut');
  if (festArt && festHaken) {
    var angefasst = false;
    festHaken.addEventListener('change', function () { angefasst = true; });
    festArt.addEventListener('change', function () {
      if (angefasst) { return; }
      var opt = festArt.options[festArt.selectedIndex];
      festHaken.checked = !!(opt && opt.getAttribute('data-fest') === '1');
    });
  }

  // Text eines Feldes in die Zwischenablage (data-kopieren="#feld")
  document.querySelectorAll('[data-kopieren]').forEach(function (knopf) {
    knopf.addEventListener('click', function () {
      var feld = document.querySelector(knopf.getAttribute('data-kopieren'));
      if (!feld) return;
      var text = 'value' in feld ? feld.value : feld.textContent;
      var fertig = function () {
        var alt = knopf.textContent;
        knopf.textContent = 'Kopiert';
        setTimeout(function () { knopf.textContent = alt; }, 1500);
      };
      if (navigator.clipboard) {
        navigator.clipboard.writeText(text).then(fertig);
      } else if ('select' in feld) {
        feld.select();
        document.execCommand('copy');
        fertig();
      }
    });
  });

  // Kalender: ganztägig schaltet die Uhrzeiten ab
  var ganztag = document.querySelector('input[data-ganztag]');
  if (ganztag) {
    var zeiten = function () {
      document.querySelectorAll('input[data-zeitfeld]').forEach(function (f) { f.disabled = ganztag.checked; });
    };
    ganztag.addEventListener('change', zeiten);
    zeiten();
  }

  // Zähler: Hauptzähler-Feld nur bei der Rolle Unterzähler
  var rolleWahl = document.querySelector('select[data-rolle]');
  if (rolleWahl) {
    var zeigeRolle = function () {
      document.querySelectorAll('[data-rolle-block]').forEach(function (b) {
        b.hidden = b.getAttribute('data-rolle-block') !== rolleWahl.value;
      });
    };
    rolleWahl.addEventListener('change', zeigeRolle);
    zeigeRolle();
  }

  // Zähler: Block für Home Assistant nur bei dieser Quelle, Auswahl ins Textfeld
  var quelleRadios = document.querySelectorAll('[data-schalter-radio="quelle"]');
  if (quelleRadios.length) {
    var zeigeQuelle = function () {
      var gewaehlt = document.querySelector('[data-schalter-radio="quelle"]:checked');
      document.querySelectorAll('[data-quelle-block]').forEach(function (b) {
        b.hidden = !gewaehlt || b.getAttribute('data-quelle-block') !== gewaehlt.value;
      });
    };
    quelleRadios.forEach(function (r) { r.addEventListener('change', zeigeQuelle); });
    zeigeQuelle();
  }
  document.querySelectorAll('select[data-ziel]').forEach(function (wahl) {
    var ziel = document.getElementById(wahl.getAttribute('data-ziel'));
    if (!ziel) { return; }
    wahl.addEventListener('change', function () { if (wahl.value) { ziel.value = wahl.value; } });
  });
  // Impulszähler: zählt der Sensor Liter und der Zähler m³, Faktor 0,001 vorschlagen – solange noch 1 drinsteht
  var impulsWahl = document.getElementById('impuls_entity_wahl');
  var impulsFaktor = document.querySelector('[data-impuls-faktor]');
  var zaehlerEinheit = document.getElementById('einheit');
  if (impulsWahl && impulsFaktor && zaehlerEinheit) {
    impulsWahl.addEventListener('change', function () {
      var opt = impulsWahl.options[impulsWahl.selectedIndex];
      var einheit = (opt && opt.getAttribute('data-einheit') || '').toLowerCase();
      var ist = impulsFaktor.value.trim();
      if (ist !== '' && ist !== '1') { return; }
      var zaehler = zaehlerEinheit.value.trim().toLowerCase();
      if ((einheit === 'l' || einheit === 'liter') && (zaehler === 'm³' || zaehler === 'm3')) {
        impulsFaktor.value = '0,001';
      } else if ((einheit === 'wh') && zaehler === 'kwh') {
        impulsFaktor.value = '0,001';
      }
    });
  }

  /* Auswahl mit sehr vielen Einträgen (taktische Zeichen): Die Liste steht einmal auf der Seite, in
     <template id="…">, und kommt erst in die Auswahl, wenn jemand sie öffnet (select[data-optionen="…"]).
     Sonst trüge jede Zeile eines Formulars Hunderte Einträge mit sich. */
  function optionenFuellen(ev) {
    var s = ev.target && ev.target.closest ? ev.target.closest('select[data-optionen]') : null;
    if (!s || s.getAttribute('data-gefuellt')) { return; }
    var vorlage = document.getElementById(s.getAttribute('data-optionen'));
    if (!vorlage) { return; }
    var wert = s.value;
    s.innerHTML = vorlage.innerHTML;
    s.value = wert;
    s.setAttribute('data-gefuellt', '1');
  }
  document.addEventListener('focusin', optionenFuellen);
  document.addEventListener('pointerdown', optionenFuellen);

  /* Zeilen eines Einsatzes (Tag, Fachgruppe, Fahrzeuge): „+ Leere Zeile" hängt eine leere an,
     „+ Folgetag" die letzte ausgefüllte mit dem nächsten Datum, „+ Weitere Fachgruppe" dieselbe
     auf denselben Tag, der Mülleimer nimmt eine heraus. Jede Zeile hat eine Kennung
     (tag_key[]), unter der ihre Fahrzeuge stehen: tag_fz[kennung][], tag_km[kennung][fahrzeug],
     tag_bh[kennung][fahrzeug]. */
  document.querySelectorAll('[data-zeilen]').forEach(function (block) {
    var rumpf = block.querySelector('[data-zeilen-body]');
    if (!rumpf) { return; }
    function zeilen() { return Array.prototype.slice.call(rumpf.querySelectorAll('[data-zeile]')); }
    function felder(zeile) { return Array.prototype.slice.call(zeile.querySelectorAll('input:not([type=hidden]), select, textarea')); }
    function datumFeld(zeile) { return zeile.querySelector('input[type=date]'); }
    function leerFeld(f) { return f.type === 'checkbox' ? !f.checked : f.value === ''; }
    function istLeer(zeile) { return felder(zeile).every(leerFeld); }
    function leeren(zeile) {
      felder(zeile).forEach(function (f) {
        if (f.type === 'checkbox') { f.checked = false; } else if (f.tagName === 'SELECT') { f.selectedIndex = 0; } else { f.value = ''; }
      });
      fahrzeugZahl(zeile);
    }
    function fahrzeugZahl(zeile) {
      var zahl = zeile.querySelector('[data-zeile-fz-zahl]');
      if (!zahl) { return; }
      var n = zeile.querySelectorAll('input[type=checkbox]:checked').length;
      zahl.textContent = n > 0 ? '(' + n + ')' : '';
    }
    function naechsteKennung() {
      var max = -1;
      rumpf.querySelectorAll('[data-zeile-key]').forEach(function (f) { max = Math.max(max, parseInt(f.value, 10) || 0); });
      return max + 1;
    }
    // Eine neue Zeile aus der letzten: gleiche Felder, eigene Kennung in allen Namen
    function neueZeile() {
      var alle = zeilen();
      var zeile = alle[alle.length - 1].cloneNode(true);
      var alt = zeile.querySelector('[data-zeile-key]').value;
      var k = String(naechsteKennung());
      zeile.querySelector('[data-zeile-key]').value = k;
      zeile.querySelectorAll('[name]').forEach(function (f) {
        f.name = f.name.replace('tag_fz[' + alt + ']', 'tag_fz[' + k + ']').replace('tag_km[' + alt + ']', 'tag_km[' + k + ']').replace('tag_bh[' + alt + ']', 'tag_bh[' + k + ']');
      });
      leeren(zeile);
      rumpf.appendChild(zeile);
      return zeile;
    }
    function folgetag(datum) {
      var m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(datum || '');
      if (!m) { return ''; }
      // in UTC rechnen, damit die Zeitumstellung keinen Tag verschluckt
      return new Date(Date.UTC(+m[1], +m[2] - 1, +m[3] + 1)).toISOString().slice(0, 10);
    }
    function letzteMitDatum() {
      var letzte = null;
      zeilen().forEach(function (z) { if (datumFeld(z) && datumFeld(z).value !== '') { letzte = z; } });
      return letzte;
    }
    // Die Vorlage in eine freie Zeile übernehmen: alles außer Kilometern und Betriebsstunden, die zählt jede Zeile neu
    function kopieren(vorlage, tage) {
      var ziel = null;
      zeilen().forEach(function (z) { if (!ziel && z !== vorlage && istLeer(z)) { ziel = z; } });
      if (!ziel) { ziel = neueZeile(); }
      if (vorlage) {
        var von = felder(vorlage);
        var nach = felder(ziel);
        for (var i = 0; i < nach.length && i < von.length; i++) {
          if (nach[i].type === 'checkbox') { nach[i].checked = von[i].checked; }
          else if (/^tag_(km|bh)\[/.test(nach[i].name)) { nach[i].value = ''; }
          else {
            // Eine Auswahl, die ihre Liste erst beim Öffnen lädt (data-optionen), kennt den Wert vielleicht noch nicht
            var gewaehlt = von[i].tagName === 'SELECT' ? von[i].options[von[i].selectedIndex] : null;
            if (gewaehlt && gewaehlt.value !== '' && !Array.prototype.some.call(nach[i].options, function (o) { return o.value === gewaehlt.value; })) {
              nach[i].appendChild(gewaehlt.cloneNode(true));
            }
            nach[i].value = von[i].value;
          }
        }
        datumFeld(ziel).value = tage > 0 ? folgetag(datumFeld(vorlage).value) : datumFeld(vorlage).value;
        var fz = ziel.querySelector('details');
        var fzVon = vorlage.querySelector('details');
        if (fz && fzVon) { fz.open = fzVon.open; }
        fahrzeugZahl(ziel);
      }
      var erstes = ziel.querySelector(vorlage ? (tage > 0 ? 'input[type=time]' : 'select') : 'input[type=date]');
      if (erstes) { erstes.focus(); }
    }
    block.querySelectorAll('[data-zeile-neu]').forEach(function (knopf) {
      knopf.addEventListener('click', function () {
        var erstes = neueZeile().querySelector('input[type=date]');
        if (erstes) { erstes.focus(); }
      });
    });
    block.querySelectorAll('[data-zeile-folgetag]').forEach(function (knopf) {
      knopf.addEventListener('click', function () { kopieren(letzteMitDatum(), 1); });
    });
    block.querySelectorAll('[data-zeile-kopie]').forEach(function (knopf) {
      knopf.addEventListener('click', function () { kopieren(letzteMitDatum(), 0); });
    });
    rumpf.addEventListener('click', function (ev) {
      var knopf = ev.target.closest('[data-zeile-weg]');
      if (!knopf) { return; }
      var zeile = knopf.closest('[data-zeile]');
      // die letzte Zeile bleibt als Vorlage stehen und wird nur geleert
      if (zeilen().length > 1) { zeile.remove(); } else { leeren(zeile); }
    });
    rumpf.addEventListener('change', function (ev) {
      var zeile = ev.target.closest('[data-zeile]');
      if (zeile && ev.target.type === 'checkbox') { fahrzeugZahl(zeile); }
    });
    // Wer Kilometer oder Betriebsstunden einträgt, hat das Fahrzeug gewählt
    rumpf.addEventListener('input', function (ev) {
      if (!/^tag_(km|bh)\[/.test(ev.target.name || '') || ev.target.value === '') { return; }
      var haken = ev.target.parentNode.querySelector('input[type=checkbox]');
      if (haken && !haken.checked) { haken.checked = true; fahrzeugZahl(ev.target.closest('[data-zeile]')); }
    });
  });

  /* Auswahlliste: Dropdown + „Hinzufügen" füllt die Liste, der Mülleimer nimmt wieder heraus */
  document.querySelectorAll('[data-wahl]').forEach(function (wahl) {
    var name = wahl.getAttribute('data-wahl');
    var liste = wahl.querySelector('[data-wahl-liste]');
    var select = wahl.querySelector('[data-wahl-select]');
    var knopf = wahl.querySelector('[data-wahl-add]');
    if (!liste || !select || !knopf) { return; }

    function text(s) { return document.createTextNode(s); }

    function hinzufuegen() {
      var opt = select.options[select.selectedIndex];
      if (!opt || opt.value === '' || opt.disabled) { return; }
      if (liste.querySelector('li[data-id="' + opt.value + '"]')) { select.value = ''; return; }
      var li = document.createElement('li');
      li.className = 'wahl__eintrag' + (opt.dataset.warn ? ' wahl__eintrag--warn' : '');
      li.setAttribute('data-id', opt.value);
      var hidden = document.createElement('input');
      hidden.type = 'hidden'; hidden.name = name + '[]'; hidden.value = opt.value;
      var span = document.createElement('span');
      span.className = 'wahl__text';
      span.appendChild(text(opt.dataset.text || opt.textContent));
      if (opt.dataset.sub) { var sub = document.createElement('span'); sub.className = 'muted small'; sub.textContent = ' ' + opt.dataset.sub; span.appendChild(sub); }
      if (opt.dataset.warn) { var warn = document.createElement('span'); warn.className = 'small wahl__warn'; warn.textContent = ' ⚠ ' + opt.dataset.warn; span.appendChild(warn); }
      var weg = document.createElement('button');
      weg.type = 'button'; weg.className = 'wahl__weg'; weg.title = 'Eintrag entfernen'; weg.textContent = '🗑';
      li.appendChild(hidden); li.appendChild(span); li.appendChild(weg);
      liste.appendChild(li);
      opt.disabled = true;
      select.value = '';
    }

    knopf.addEventListener('click', hinzufuegen);
    select.addEventListener('keydown', function (ev) {
      if (ev.key === 'Enter') { ev.preventDefault(); hinzufuegen(); }
    });

    /* Suchfeld: blendet alles aus, was nicht passt; bei genau einem Treffer ist er schon gewählt */
    var suche = wahl.querySelector('[data-wahl-suche]');
    if (suche) {
      function filtern() {
        var q = suche.value.trim().toLowerCase();
        var treffer = [];
        Array.prototype.forEach.call(select.options, function (opt) {
          if (opt.value === '') { return; }
          var gruppe = opt.parentElement && opt.parentElement.tagName === 'OPTGROUP' ? opt.parentElement.label : '';
          var text = ((opt.dataset.text || opt.textContent) + ' ' + (opt.dataset.sub || '') + ' ' + gruppe).toLowerCase();
          var passt = q === '' || text.indexOf(q) !== -1;
          opt.hidden = !passt;
          if (passt && !opt.disabled) { treffer.push(opt); }
        });
        Array.prototype.forEach.call(select.querySelectorAll('optgroup'), function (g) {
          g.hidden = Array.prototype.every.call(g.querySelectorAll('option'), function (o) { return o.hidden; });
        });
        if (q !== '' && treffer.length === 1) { select.value = treffer[0].value; }
        else if (q !== '' && (select.selectedIndex < 0 || select.options[select.selectedIndex].hidden)) { select.value = ''; }
      }
      suche.addEventListener('input', filtern);
      suche.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter') { ev.preventDefault(); hinzufuegen(); suche.value = ''; filtern(); }
      });
    }
    liste.addEventListener('click', function (ev) {
      var weg = ev.target.closest('.wahl__weg');
      if (!weg) { return; }
      var li = weg.closest('li');
      var opt = select.querySelector('option[value="' + li.getAttribute('data-id') + '"]');
      if (opt) { opt.disabled = false; }
      li.remove();
    });
  });

  /* Fragen an die STAN ohne Seitenwechsel: Frage sofort als Sprechblase, pulsierende Punkte,
     bis die Antwort da ist. Ein zweiter Klick geht währenddessen ins Leere. */
  document.querySelectorAll('form[data-stan-chat]').forEach(function (form) {
    if (!window.fetch || !window.FormData) { return; }
    var ziel = form.getAttribute('data-stan-chat');
    var feld = form.querySelector('textarea[name=frage]');
    var verlauf = form.parentNode.querySelector('[data-chat-verlauf]');
    var senden = form.querySelector('[data-chat-senden]');
    var leeren = form.querySelector('[data-chat-leeren]');
    var laeuft = false;
    function blase(klasse, text) {
      var el = document.createElement('div');
      el.className = klasse;
      if (text !== undefined) { el.textContent = text; }
      verlauf.appendChild(el);
      verlauf.hidden = false;
      el.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      return el;
    }
    function antwortBlase(eintrag) {
      var el = document.createElement('div');
      el.className = 'chat__antwort';
      var meta = document.createElement('div');
      meta.className = 'chat__meta';
      meta.textContent = (eintrag.am_text || '') + (eintrag.modell ? ' · ' + eintrag.modell : '') + (eintrag.wiederholt ? ' · schon beantwortet' : '');
      el.appendChild(meta);
      var text = document.createElement('div');
      text.className = 'chat__text';
      text.textContent = eintrag.antwort || '';
      el.appendChild(text);
      if (eintrag.quellen && eintrag.quellen.length) {
        var ol = document.createElement('ol');
        ol.className = 'chat__quellen';
        eintrag.quellen.forEach(function (q) {
          var li = document.createElement('li');
          var a = document.createElement('a');
          a.href = q.url; a.target = '_blank'; a.rel = 'noopener'; a.textContent = q.name;
          li.appendChild(a);
          var sp = document.createElement('span');
          sp.className = 'muted';
          sp.textContent = ' Version ' + q.version_nummer + (q.ordner ? ' · 📁 ' + q.ordner : '') + ' · ' + (q.art_text || (q.vollstaendig ? 'vollständig' : 'Auszüge'));
          li.appendChild(sp);
          ol.appendChild(li);
        });
        el.appendChild(ol);
      }
      return el;
    }
    form.addEventListener('submit', function (ev) {
      var knopf = ev.submitter || document.activeElement;
      if (knopf && knopf.hasAttribute('data-chat-leeren')) {
        ev.preventDefault();
        if (laeuft) { return; }
        var fdL = new FormData(form);
        fdL.set('action', 'chat_leeren');
        fetch(ziel, { method: 'POST', body: fdL, credentials: 'same-origin' }).then(function () {
          verlauf.innerHTML = '';
          verlauf.hidden = true;
          leeren.hidden = true;
        });
        return;
      }
      ev.preventDefault();
      var frage = (feld.value || '').trim();
      if (frage === '' || laeuft) { return; }
      laeuft = true;
      feld.disabled = true;
      senden.disabled = true;
      blase('chat__frage', frage);
      var warten = blase('chat__antwort');
      warten.innerHTML = '<div class="chat__tippt" aria-label="Die KI arbeitet"><span></span><span></span><span></span></div>';
      var fd = new FormData(form);
      fd.set('action', 'chat');
      fd.set('frage', frage);
      fetch(ziel, { method: 'POST', body: fd, credentials: 'same-origin' }).then(function (r) {
        return r.json().catch(function () { return { ok: false, fehler: 'Unerwartete Antwort (HTTP ' + r.status + ').' }; });
      }).then(function (d) {
        var neu;
        if (d.ok && d.eintrag) {
          neu = antwortBlase(d.eintrag);
          feld.value = '';
          if (leeren) { leeren.hidden = false; }
        } else {
          neu = document.createElement('div');
          neu.className = 'chat__antwort chat__antwort--fehler';
          neu.textContent = d.fehler || 'Die Anfrage ist fehlgeschlagen.';
        }
        verlauf.replaceChild(neu, warten);
        neu.scrollIntoView({ block: 'nearest', behavior: 'smooth' });
      }).catch(function () {
        warten.className = 'chat__antwort chat__antwort--fehler';
        warten.textContent = 'Keine Verbindung – bitte noch einmal versuchen.';
      }).then(function () {
        laeuft = false;
        feld.disabled = false;
        senden.disabled = false;
        feld.focus();
      });
    });
  });

  // Große Dateien in Stücken hochladen (STAN): Home Assistant lässt nur 16 MB je Anfrage durch
  document.querySelectorAll('form[data-stueckweise]').forEach(function (form) {
    if (!window.fetch || !window.FormData || !window.File || !File.prototype.slice) { return; }
    var ziel = form.getAttribute('data-stueckweise');
    var stueck = (parseFloat(form.getAttribute('data-stueck-mb')) || 8) * 1048576;
    var anzeige = form.querySelector('.stan__fortschritt');
    var knopf = form.querySelector('button[type=submit]');
    function zeigen(text, fehler) {
      if (!anzeige) { return; }
      anzeige.hidden = false;
      anzeige.textContent = text;
      anzeige.className = 'stan__fortschritt small' + (fehler ? ' alert alert--error' : ' muted');
    }
    function kennung() {
      var b = new Uint8Array(16);
      (window.crypto || window.msCrypto).getRandomValues(b);
      return Array.prototype.map.call(b, function (x) { return ('0' + x.toString(16)).slice(-2); }).join('');
    }
    function senden(daten) {
      return fetch(ziel, { method: 'POST', body: daten, credentials: 'same-origin' }).then(function (r) {
        return r.json().catch(function () { return { ok: false, fehler: 'Unerwartete Antwort (HTTP ' + r.status + ').' }; });
      });
    }
    function hochladen(datei, nr, gesamt) {
      var id = kennung();
      var teile = Math.max(1, Math.ceil(datei.size / stueck));
      var csrf = form.querySelector('input[name=_csrf]');
      var index = 0;
      function naechstes() {
        if (index >= teile) { return Promise.resolve(); }
        var fd = new FormData();
        fd.append('_csrf', csrf ? csrf.value : '');
        fd.append('action', 'chunk');
        fd.append('upload_id', id);
        fd.append('index', String(index));
        fd.append('total', String(teile));
        fd.append('name', datei.name);
        fd.append('chunk', datei.slice(index * stueck, Math.min(datei.size, (index + 1) * stueck)), 'stueck.bin');
        zeigen((gesamt > 1 ? 'Datei ' + nr + ' von ' + gesamt + ': ' : '') + datei.name + ' – ' + Math.round(100 * index / teile) + ' % hochgeladen …');
        return senden(fd).then(function (a) {
          if (!a.ok) { throw new Error(a.fehler || 'Upload abgebrochen.'); }
          index++;
          return naechstes();
        });
      }
      return naechstes().then(function () {
        var fd = new FormData();
        fd.append('_csrf', csrf ? csrf.value : '');
        fd.append('action', 'fertig');
        fd.append('upload_id', id);
        fd.append('ziel', form.getAttribute('data-ziel') || 'paket');
        ['bemerkung', 'version_id', 'ordner'].forEach(function (n) {
          var el = form.querySelector('[name=' + n + ']');
          if (el) { fd.append(n, el.value); }
        });
        zeigen(datei.name + ' – wird eingespielt …');
        return senden(fd).then(function (a) {
          if (!a.ok) { throw new Error(a.fehler || 'Einspielen fehlgeschlagen.'); }
          return a.redirect;
        });
      });
    }
    form.addEventListener('submit', function (ev) {
      var eingaben = Array.prototype.slice.call(form.querySelectorAll('input[type=file]'));
      var dateien = [];
      eingaben.forEach(function (inp) { Array.prototype.push.apply(dateien, inp.files || []); });
      if (!dateien.length) { return; }
      ev.preventDefault();
      if (knopf) { knopf.disabled = true; }
      var weiter = null;
      var kette = Promise.resolve();
      dateien.forEach(function (d, i) {
        kette = kette.then(function () { return hochladen(d, i + 1, dateien.length); }).then(function (r) { weiter = r || weiter; });
      });
      kette.then(function () {
        zeigen('Fertig – Seite wird neu geladen …');
        window.location.href = weiter || window.location.href;
      }).catch(function (err) {
        zeigen('Fehler: ' + err.message, true);
        if (knopf) { knopf.disabled = false; }
      });
    });
  });

  /* Als App: Der Service Worker (sw.js, neben index.php) gehört zur
     Installierbarkeit und nimmt Web-Push an. Ohne HTTPS (außer localhost)
     gibt es keinen – dann still bleiben, die Seite läuft auch so. */
  if ('serviceWorker' in navigator && window.isSecureContext) {
    var swPfad = new URL('sw.js', window.location.href.split('?')[0]).pathname;
    navigator.serviceWorker.register(swPfad).catch(function () { /* z. B. kein HTTPS */ });
  }

  // Statusauswahl der Anwesenheit sofort sichtbar machen
  document.querySelectorAll('.chips').forEach(function (gruppe) {
    gruppe.addEventListener('change', function (ev) {
      if (!ev.target.matches('input[type=radio]')) return;
      gruppe.querySelectorAll('.chip--radio').forEach(function (chip) {
        chip.classList.toggle('is-on', chip.contains(ev.target));
      });
    });
  });
})();
