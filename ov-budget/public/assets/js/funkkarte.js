/*
 * Funkmessung: das Raster der Feldstärke über der Karte – ohne fremde Bibliothek.
 *
 * Kacheln und Rechnung wie bei den Lagekarten (karte.js): 256 Pixel, Web-Mercator, der
 * Zustand ist Mittelpunkt und Zoom. Darüber liegt eine Zeichenfläche mit den Feldern des
 * Rasters, ab Zoom 15 auch mit den einzelnen Messpunkten. Gerechnet hat das Raster der
 * Server (funk_raster); hier wird nur gezeichnet.
 *
 *   ziehen, Pfeiltasten   verschieben        Mausrad, +/−, Doppelklick, zwei Finger   zoomen
 *   Zeiger auf ein Feld   Feldstärke und Zahl der Messungen stehen unter der Karte
 */
(function () {
  var flaeche = document.querySelector('[data-funkkarte]');
  if (!flaeche) { return; }
  var K;
  try { K = JSON.parse(flaeche.getAttribute('data-funkkarte') || ''); } catch (e) { return; }
  if (!K || !K.grenzen) { return; }

  var KACHEL = 256;
  var PUNKTE_AB_ZOOM = 15;
  var ausgabe = document.querySelector('[data-funkkarte-wert]');
  var kacheln = {};
  var zustand = { lat: 0, lng: 0, zoom: K.zoomMin };

  function neu(tag, klasse, text) {
    var el = document.createElement(tag);
    if (klasse) { el.className = klasse; }
    if (text !== undefined) { el.textContent = text; }
    return el;
  }
  var kachelEbene = flaeche.appendChild(neu('div', 'lagekarte__kacheln'));
  var bild = flaeche.appendChild(neu('canvas', 'funkkarte__raster'));
  var stift = bild.getContext('2d');

  function weltX(lng, z) { return (lng + 180) / 360 * KACHEL * Math.pow(2, z); }
  function weltY(lat, z) {
    var s = Math.sin(Math.max(-85.05, Math.min(85.05, lat)) * Math.PI / 180);
    return (0.5 - Math.log((1 + s) / (1 - s)) / (4 * Math.PI)) * KACHEL * Math.pow(2, z);
  }
  function lngVon(x, z) { return x / (KACHEL * Math.pow(2, z)) * 360 - 180; }
  function latVon(y, z) {
    var n = Math.PI - 2 * Math.PI * y / (KACHEL * Math.pow(2, z));
    return 180 / Math.PI * Math.atan(0.5 * (Math.exp(n) - Math.exp(-n)));
  }
  function ecke() {
    return { x: weltX(zustand.lng, zustand.zoom) - flaeche.clientWidth / 2, y: weltY(zustand.lat, zustand.zoom) - flaeche.clientHeight / 2 };
  }
  function punktIn(ev) {
    var r = flaeche.getBoundingClientRect();
    return { x: ev.clientX - r.left, y: ev.clientY - r.top };
  }
  function stufe(dbm) {
    for (var i = 0; i < K.stufen.length; i++) {
      if (K.stufen[i].ab !== null && dbm >= K.stufen[i].ab) { return K.stufen[i]; }
    }
    return K.stufen[K.stufen.length - 1];
  }

  /* ---------- Ausschnitt: so weit hinein, dass alle Messungen zu sehen sind ---------- */
  (function () {
    var g = K.grenzen;   // [latSüd, lngWest, latNord, lngOst]
    var z = K.zoomMax;
    var rand = 60;
    while (z > K.zoomMin && (weltX(g[3], z) - weltX(g[1], z) > flaeche.clientWidth - rand
        || weltY(g[0], z) - weltY(g[2], z) > flaeche.clientHeight - rand)) { z--; }
    zustand.zoom = Math.min(z, 17);
    zustand.lng = (g[1] + g[3]) / 2;
    zustand.lat = latVon((weltY(g[0], z) + weltY(g[2], z)) / 2, z);
  })();

  /* ---------- Zeichnen ---------- */
  var geplant = false;
  function zeichnen() {
    if (geplant) { return; }
    geplant = true;
    window.requestAnimationFrame(function () { geplant = false; jetztZeichnen(); });
  }
  function jetztZeichnen() {
    var z = zustand.zoom;
    var n = Math.pow(2, z);
    var e = ecke();
    var b = flaeche.clientWidth;
    var h = flaeche.clientHeight;
    var gebraucht = {};
    for (var x = Math.floor(e.x / KACHEL); x <= Math.floor((e.x + b) / KACHEL); x++) {
      for (var y = Math.max(0, Math.floor(e.y / KACHEL)); y <= Math.min(n - 1, Math.floor((e.y + h) / KACHEL)); y++) {
        var key = z + '/' + x + '/' + y;
        gebraucht[key] = true;
        var img = kacheln[key];
        if (!img) {
          img = neu('img', 'lagekarte__kachel');
          img.alt = '';
          img.draggable = false;
          img.referrerPolicy = 'strict-origin-when-cross-origin';   // die Kachelserver von OpenStreetMap verlangen eine Herkunftsangabe
          img.onerror = function () { this.style.visibility = 'hidden'; };
          var wx = ((x % n) + n) % n;
          img.src = K.kacheln.replace('{s}', 'abc'.charAt((wx + y) % 3)).replace('{z}', z).replace('{x}', wx).replace('{y}', y);
          kacheln[key] = kachelEbene.appendChild(img);
        }
        img.style.transform = 'translate(' + Math.round(x * KACHEL - e.x) + 'px,' + Math.round(y * KACHEL - e.y) + 'px)';
      }
    }
    Object.keys(kacheln).forEach(function (key) {
      if (!gebraucht[key]) { kachelEbene.removeChild(kacheln[key]); delete kacheln[key]; }
    });

    var dichte = window.devicePixelRatio || 1;
    if (bild.width !== Math.round(b * dichte) || bild.height !== Math.round(h * dichte)) {
      bild.width = Math.round(b * dichte);
      bild.height = Math.round(h * dichte);
    }
    stift.setTransform(dichte, 0, 0, dichte, 0, 0);
    stift.clearRect(0, 0, b, h);
    stift.globalAlpha = 0.62;
    K.felder.forEach(function (f) {   // [latSüd, lngWest, latNord, lngOst, dBm, Anzahl]
      var x1 = weltX(f[1], z) - e.x;
      var x2 = weltX(f[3], z) - e.x;
      var y1 = weltY(f[2], z) - e.y;
      var y2 = weltY(f[0], z) - e.y;
      // Weit herausgezoomt wäre ein Feld kleiner als ein Pixel – dann bleibt es als Punkt von 3 Pixeln sichtbar
      var br = Math.max(3, x2 - x1 + 0.6);
      var ho = Math.max(3, y2 - y1 + 0.6);
      if (x1 + br < 0 || y1 + ho < 0 || x1 > b || y1 > h) { return; }
      stift.fillStyle = stufe(f[4]).farbe;
      stift.fillRect(x1, y1, br, ho);
    });
    stift.globalAlpha = 1;
    if (z >= PUNKTE_AB_ZOOM) {
      stift.lineWidth = 2;
      stift.strokeStyle = '#fff';
      K.punkte.forEach(function (p) {   // [lat, lng, dBm oder null]
        var px = weltX(p[1], z) - e.x;
        var py = weltY(p[0], z) - e.y;
        if (px < -8 || py < -8 || px > b + 8 || py > h + 8) { return; }
        stift.beginPath();
        stift.arc(px, py, 5, 0, 2 * Math.PI);
        stift.fillStyle = stufe(p[2] === null ? K.ohneNetz : p[2]).farbe;
        stift.fill();
        stift.stroke();
      });
    }
  }

  function zoomen(zoom, px, py) {
    zoom = Math.max(K.zoomMin, Math.min(K.zoomMax, Math.round(zoom)));
    if (zoom === zustand.zoom) { return; }
    if (px === undefined) { px = flaeche.clientWidth / 2; py = flaeche.clientHeight / 2; }
    var e = ecke();
    var haltLng = lngVon(e.x + px, zustand.zoom);
    var haltLat = latVon(e.y + py, zustand.zoom);
    zustand.zoom = zoom;
    zustand.lng = lngVon(weltX(haltLng, zoom) - px + flaeche.clientWidth / 2, zoom);
    zustand.lat = latVon(weltY(haltLat, zoom) - py + flaeche.clientHeight / 2, zoom);
    zeichnen();
  }
  function schieben(dx, dy) {
    zustand.lng = lngVon(weltX(zustand.lng, zustand.zoom) + dx, zustand.zoom);
    zustand.lat = latVon(weltY(zustand.lat, zustand.zoom) + dy, zustand.zoom);
    zeichnen();
  }

  /* ---------- Wert unter dem Zeiger ---------- */
  function komma(v) { return String(Math.abs(v)).replace('.', ','); }
  function wertBei(px, py) {
    if (!ausgabe) { return; }
    var e = ecke();
    var lng = lngVon(e.x + px, zustand.zoom);
    var lat = latVon(e.y + py, zustand.zoom);
    for (var i = 0; i < K.felder.length; i++) {
      var f = K.felder[i];
      if (lat >= f[0] && lat < f[2] && lng >= f[1] && lng < f[3]) {
        ausgabe.textContent = 'Hier: −' + komma(f[4]) + ' dBm (' + stufe(f[4]).name + '), '
          + (f[5] === 0 ? 'aus Messungen in der Nähe geschätzt.' : f[5] + (f[5] === 1 ? ' Messung' : ' Messungen') + ' in diesem Feld.');
        return;
      }
    }
    ausgabe.textContent = 'Hier wurde im Umkreis von ' + K.reichweite + ' m nicht gemessen.';
  }

  /* ---------- Bedienen ---------- */
  var zeiger = {};
  var zug = null;
  var spreizung = null;
  function zahl() { return Object.keys(zeiger).length; }
  function abstand() {
    var k = Object.keys(zeiger);
    return Math.hypot(zeiger[k[0]].x - zeiger[k[1]].x, zeiger[k[0]].y - zeiger[k[1]].y);
  }
  flaeche.addEventListener('pointerdown', function (ev) {
    if (ev.button !== 0 || ev.target.closest('.lagekarte__knoepfe, .lagekarte__quelle')) { return; }
    zeiger[ev.pointerId] = { x: ev.clientX, y: ev.clientY };
    try { flaeche.setPointerCapture(ev.pointerId); } catch (e) { /* ohne geht es auch */ }
    if (zahl() === 2) { zug = null; spreizung = abstand(); return; }
    zug = { x: ev.clientX, y: ev.clientY, wx: weltX(zustand.lng, zustand.zoom), wy: weltY(zustand.lat, zustand.zoom) };
  });
  flaeche.addEventListener('pointermove', function (ev) {
    var p = punktIn(ev);
    if (!zeiger[ev.pointerId]) { wertBei(p.x, p.y); return; }
    zeiger[ev.pointerId] = { x: ev.clientX, y: ev.clientY };
    if (zahl() === 2 && spreizung) {
      var a = abstand();
      if (a > spreizung * 1.5) { zoomen(zustand.zoom + 1); spreizung = a; }
      else if (a < spreizung / 1.5) { zoomen(zustand.zoom - 1); spreizung = a; }
      return;
    }
    if (!zug) { return; }
    flaeche.classList.add('is-gezogen');
    zustand.lng = lngVon(zug.wx - (ev.clientX - zug.x), zustand.zoom);
    zustand.lat = latVon(zug.wy - (ev.clientY - zug.y), zustand.zoom);
    zeichnen();
  });
  function ende(ev) {
    if (zeiger[ev.pointerId] && zug && Math.abs(ev.clientX - zug.x) + Math.abs(ev.clientY - zug.y) < 5) {
      var p = punktIn(ev);
      wertBei(p.x, p.y);   // antippen am Handy: Wert an dieser Stelle
    }
    delete zeiger[ev.pointerId];
    if (zahl() < 2) { spreizung = null; }
    if (zahl() === 0) { zug = null; flaeche.classList.remove('is-gezogen'); }
  }
  flaeche.addEventListener('pointerup', ende);
  flaeche.addEventListener('pointercancel', ende);

  var radZeit = 0;
  flaeche.addEventListener('wheel', function (ev) {
    ev.preventDefault();
    var jetzt = Date.now();
    if (jetzt - radZeit < 140 || ev.deltaY === 0) { return; }
    radZeit = jetzt;
    var p = punktIn(ev);
    zoomen(zustand.zoom + (ev.deltaY < 0 ? 1 : -1), p.x, p.y);
  }, { passive: false });
  flaeche.addEventListener('dblclick', function (ev) {
    if (ev.target.closest('.lagekarte__knoepfe')) { return; }
    var p = punktIn(ev);
    zoomen(zustand.zoom + 1, p.x, p.y);
  });
  flaeche.addEventListener('keydown', function (ev) {
    var weg = { ArrowLeft: [-80, 0], ArrowRight: [80, 0], ArrowUp: [0, -80], ArrowDown: [0, 80] }[ev.key];
    if (weg) { ev.preventDefault(); schieben(weg[0], weg[1]); }
    else if (ev.key === '+' || ev.key === '=') { zoomen(zustand.zoom + 1); }
    else if (ev.key === '-') { zoomen(zustand.zoom - 1); }
    else { return; }
    wertBei(flaeche.clientWidth / 2, flaeche.clientHeight / 2);   // mit der Tastatur gilt die Mitte der Karte
  });

  var knoepfe = flaeche.appendChild(neu('div', 'lagekarte__knoepfe'));
  [['+', 'Hineinzoomen', 1], ['−', 'Herauszoomen', -1]].forEach(function (k) {
    var b = knoepfe.appendChild(neu('button', '', k[0]));
    b.type = 'button';
    b.title = k[1];
    b.setAttribute('aria-label', k[1]);
    b.addEventListener('click', function () { zoomen(zustand.zoom + k[2]); });
  });

  var quelle = flaeche.appendChild(neu('div', 'lagekarte__quelle'));
  if (/openstreetmap/i.test(K.quelle + K.kacheln)) {
    var verweis = quelle.appendChild(neu('a', '', K.quelle || '© OpenStreetMap'));
    verweis.href = 'https://www.openstreetmap.org/copyright';
    verweis.target = '_blank';
    verweis.rel = 'noopener';
  } else {
    quelle.textContent = K.quelle || '';
  }

  window.addEventListener('resize', zeichnen);
  zeichnen();
})();
