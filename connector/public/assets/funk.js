/*
 * Funkmessung – Feldstärke und Funkzelle mit Standort, verschlüsselt für OV-Multitool.
 *
 * Eine Messung:
 *   1. Feldstärke und Funkzelle stehen im Formular, den Standort liefert das Gerät
 *      (die Seite lässt die Ortung laufen, damit er beim Senden schon da ist)
 *   2. alles zusammen wird verschlüsselt – wie bei „Standort melden": flüchtiges
 *      Schlüsselpaar, ECDH (P-256), HKDF-SHA256, AES-GCM
 *   3. das Paket kommt in eine Warteschlange auf diesem Gerät und geht von dort ab
 *
 * Die Warteschlange ist der Grund, warum im Funkloch nichts verloren geht: Wo TETRA
 * schwach ist, fehlt oft auch das Handynetz. In ihr liegt nur Geheimtext.
 */
(function () {
  var box = document.getElementById('box');
  if (!box) { return; }

  var token = box.getAttribute('data-token');
  var serverSchluessel = box.getAttribute('data-schluessel');
  var basis = box.getAttribute('data-basis') || '';
  var formular = document.getElementById('formular');
  var dbm = document.getElementById('dbm');
  var ohne = document.getElementById('ohne');
  var zelle = document.getElementById('zelle');
  var melder = document.getElementById('melder');
  var ort = document.getElementById('ort');
  var meldung = document.getElementById('meldung');
  var warten = document.getElementById('warten');
  var knopf = document.getElementById('senden');
  var MERKER = 'ovb_funk';
  var SCHLANGE = 'ovb_funk_warten';
  var FRISCH_MS = 20000;      // älter darf der Standort beim Senden nicht sein
  var HOECHSTENS = 300;       // so viele Messungen merkt sich das Gerät

  function sage(text, art) {
    meldung.textContent = text;
    meldung.className = 'meldung' + (art ? ' ' + art : '');
  }

  function b64uZuBytes(s) {
    var rest = '='.repeat((4 - (s.length % 4)) % 4);
    var roh = atob((s + rest).replace(/-/g, '+').replace(/_/g, '/'));
    var b = new Uint8Array(roh.length);
    for (var i = 0; i < roh.length; i++) { b[i] = roh.charCodeAt(i); }
    return b;
  }

  function bytesZuB64u(bytes) {
    var s = '';
    var b = new Uint8Array(bytes);
    for (var i = 0; i < b.length; i++) { s += String.fromCharCode(b[i]); }
    return btoa(s).replace(/\+/g, '-').replace(/\//g, '_').replace(/=+$/, '');
  }

  function lager(name, wert) {
    try {
      if (wert === undefined) { return JSON.parse(window.localStorage.getItem(name) || 'null'); }
      window.localStorage.setItem(name, JSON.stringify(wert));
    } catch (e) { /* privater Modus: dann wird nichts gemerkt */ }
    return null;
  }

  if (!window.isSecureContext || !window.crypto || !window.crypto.subtle || !navigator.geolocation) {
    sage('Dieses Gerät kann hier nicht messen. Nötig sind eine verschlüsselte Verbindung (https) '
      + 'und ein aktueller Browser.', 'schlecht');
    knopf.disabled = true;
    ort.textContent = '';
    return;
  }

  /* ---------- Was auf diesem Gerät stehen bleibt: Geräteart, Funkzelle, Name ---------- */
  var gemerkt = lager(MERKER) || {};
  if (gemerkt.geraet === 'mrt') { formular.elements.geraet.value = 'mrt'; }
  if (typeof gemerkt.zelle === 'string') { zelle.value = gemerkt.zelle; }
  if (typeof gemerkt.melder === 'string') { melder.value = gemerkt.melder; }

  ohne.addEventListener('change', function () {
    dbm.disabled = ohne.checked;
    if (ohne.checked) { dbm.value = ''; }
  });

  /* ---------- Standort: läuft mit, solange die Seite offen ist ---------- */
  var fix = null;
  var fixZeit = 0;
  var verweigert = false;
  function ortZeigen(fehler) {
    verweigert = verweigert || !!(fehler && fehler.code === 1);
    if (verweigert) {
      ort.textContent = 'Ohne Erlaubnis für den Standort geht es nicht.';
      ort.className = 'ort schlecht';
      return;
    }
    if (!fix || Date.now() - fixZeit > FRISCH_MS) {
      ort.textContent = 'Standort wird ermittelt …';
      ort.className = 'ort';
      return;
    }
    var m = Math.round(fix.coords.accuracy || 0);
    ort.textContent = 'Standort auf ' + m + ' m genau.' + (m > 50 ? ' Unter freiem Himmel wird er besser.' : '');
    ort.className = 'ort' + (m > 50 ? '' : ' gut');
  }
  navigator.geolocation.watchPosition(function (pos) {
    fix = pos;
    fixZeit = Date.now();
    verweigert = false;
    ortZeigen();
  }, ortZeigen, { enableHighAccuracy: true, maximumAge: 5000, timeout: 30000 });
  window.setInterval(ortZeigen, 5000);

  /* ---------- Verschlüsseln – dasselbe Format wie die Standortmeldung ---------- */
  async function verschluesseln(inhalt) {
    var empfaenger = await crypto.subtle.importKey(
      'raw', b64uZuBytes(serverSchluessel), { name: 'ECDH', namedCurve: 'P-256' }, false, []);
    var eigenes = await crypto.subtle.generateKey({ name: 'ECDH', namedCurve: 'P-256' }, false, ['deriveBits']);
    var geheim = await crypto.subtle.deriveBits({ name: 'ECDH', public: empfaenger }, eigenes.privateKey, 256);
    var eigenerPunkt = new Uint8Array(await crypto.subtle.exportKey('raw', eigenes.publicKey));

    var salz = crypto.getRandomValues(new Uint8Array(16));
    var grund = await crypto.subtle.importKey('raw', geheim, 'HKDF', false, ['deriveBits']);
    var info = new TextEncoder().encode('OV-Budget Standort v1');
    var abgeleitet = new Uint8Array(await crypto.subtle.deriveBits(
      { name: 'HKDF', hash: 'SHA-256', salt: salz, info: info }, grund, 352));   // 32 Byte Schlüssel + 12 Byte Nonce
    var schluessel = await crypto.subtle.importKey('raw', abgeleitet.slice(0, 32), 'AES-GCM', false, ['encrypt']);

    var geheimtext = new Uint8Array(await crypto.subtle.encrypt(
      { name: 'AES-GCM', iv: abgeleitet.slice(32, 44) }, schluessel, new TextEncoder().encode(JSON.stringify(inhalt))));

    var paket = new Uint8Array(1 + 65 + 16 + geheimtext.length);
    paket[0] = 1;                       // Fassung des Formats
    paket.set(eigenerPunkt, 1);
    paket.set(salz, 66);
    paket.set(geheimtext, 82);
    return bytesZuB64u(paket);
  }

  /* ---------- Warteschlange: erst merken, dann schicken ---------- */
  function schlange() {
    var l = lager(SCHLANGE);
    return Array.isArray(l) ? l : [];
  }
  var imSpeicher = null;   // Ersatz, wenn das Gerät nichts speichern lässt – hält, solange die Seite offen ist
  function wartende() { return imSpeicher || schlange(); }
  function wartendeSetzen(l) {
    l = l.slice(-HOECHSTENS);
    lager(SCHLANGE, l);
    imSpeicher = schlange().length === l.length ? null : l;
    warten.textContent = l.length ? l.length + (l.length === 1 ? ' Messung wartet' : ' Messungen warten')
      + ' auf Netz. Seite offen lassen oder später noch einmal öffnen.' : '';
  }

  /** 'ok' | 'spaeter' (kein Netz, Server überlastet) – oder Fehler, wenn der Server die Messung ablehnt */
  function schicken(paket) {
    return fetch(basis + 'index.php?p=funkmessung', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ t: token, daten: paket })
    }).then(function (antwort) {
      if (antwort.ok) { return 'ok'; }
      if (antwort.status === 429 || antwort.status >= 500) { return 'spaeter'; }
      return antwort.json().catch(function () { return {}; }).then(function (e) {
        throw new Error(e.fehler || ('Server antwortete mit ' + antwort.status));
      });
    }, function () { return 'spaeter'; });
  }

  var laeuft = false;
  function abschicken(danach) {
    var l = wartende();
    if (laeuft || !l.length) { if (danach) { danach(l.length === 0, ''); } return; }
    laeuft = true;
    var erstes = l[0];
    var weg = function () { wartendeSetzen(wartende().filter(function (p) { return p !== erstes; })); };
    schicken(erstes).then(function (wie) {
      laeuft = false;
      if (wie !== 'ok') { if (danach) { danach(false, ''); } return; }
      weg();
      abschicken(danach);
    }, function (fehler) {
      laeuft = false;
      weg();   // abgelehnt bleibt abgelehnt – nicht ewig wiederholen
      if (danach) { danach(false, fehler.message); } else { sage('Eine gemerkte Messung wurde abgelehnt: ' + fehler.message, 'schlecht'); }
    });
  }
  wartendeSetzen(wartende());
  abschicken(null);
  window.addEventListener('online', function () { abschicken(null); });
  window.setInterval(function () { abschicken(null); }, 30000);

  /* ---------- Senden ---------- */
  function zeitText() {
    var d = new Date();
    return ('0' + d.getHours()).slice(-2) + ':' + ('0' + d.getMinutes()).slice(-2) + ':' + ('0' + d.getSeconds()).slice(-2);
  }

  formular.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var wert = null;
    if (!ohne.checked) {
      var roh = dbm.value.trim().replace(',', '.').replace(/^[-−–]\s*/, '');
      wert = Number(roh);
      if (roh === '' || !isFinite(wert) || wert < 20 || wert > 130) {
        sage('Feldstärke als Zahl zwischen 20 und 130 eintragen – oder „Kein Empfang" anhaken.', 'schlecht');
        dbm.focus();
        return;
      }
      wert = -Math.round(wert);
    }
    var funkzelle = zelle.value.trim().replace(/\s+/g, ' ').toUpperCase();
    if (!ohne.checked && funkzelle === '') {
      sage('Bitte die Funkzelle eintragen, wie das Funkgerät sie anzeigt.', 'schlecht');
      zelle.focus();
      return;
    }
    if (!fix || Date.now() - fixZeit > FRISCH_MS) {
      sage('Noch kein frischer Standort – einen Moment warten und noch einmal senden.', 'schlecht');
      return;
    }
    var geraet = formular.elements.geraet.value === 'mrt' ? 'mrt' : 'hrt';
    var name = melder.value.trim().slice(0, 60);
    lager(MERKER, { geraet: geraet, zelle: funkzelle, melder: name });
    zelle.value = funkzelle;

    var genau = Math.round(fix.coords.accuracy || 0);
    var text = zeitText() + ' · ' + (wert === null ? 'kein Empfang' : '−' + (-wert) + ' dBm')
      + (funkzelle ? ' · Zelle ' + funkzelle : '') + ' · auf ' + genau + ' m';
    knopf.disabled = true;
    verschluesseln({
      dbm: wert,
      zelle: funkzelle,
      geraet: geraet,
      lat: fix.coords.latitude,
      lng: fix.coords.longitude,
      genauigkeit: fix.coords.accuracy || null,
      zeit: Math.floor(Date.now() / 1000),
      melder: name
    }).then(function (paket) {
      wartendeSetzen(wartende().concat([paket]));
      abschicken(function (leer, fehler) {
        knopf.disabled = false;
        if (fehler) { sage('Abgelehnt: ' + fehler, 'schlecht'); return; }
        sage(text + (leer ? ' – gesendet.' : ' – gemerkt, geht ab, sobald Netz da ist.'), leer ? 'gut' : '');
      });
      dbm.value = '';
      ohne.checked = false;
      dbm.disabled = false;
      dbm.focus();
    }).catch(function (fehler) {
      knopf.disabled = false;
      sage('Hat nicht geklappt: ' + ((fehler && fehler.message) || 'unbekannter Grund') + '.', 'schlecht');
    });
  });
})();
