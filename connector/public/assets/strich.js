/*
 * Strichliste: Ein NFC-Tag öffnet diese Seite mit einem Getränk (d=…), und sie macht von selbst
 * einen Strich für den Namen, der auf dem Handy hinterlegt ist.
 *
 * Zwei Schlüssel:
 *  - Der Name liegt im Cookie als Geheimtext (AES-GCM). Der Schlüssel steht im Anker der Adresse
 *    (#k=…), also im Tag, und erreicht den Server nie.
 *  - Der Strich geht denselben Weg wie alle Meldungen: flüchtiges Schlüsselpaar, ECDH auf P-256,
 *    HKDF, AES-256-GCM – lesbar nur für OV-Multitool.
 *
 * Gegen doppelte Striche: Das Getränk verschwindet aus der Adresse, bevor der Strich gemacht wird (Neuladen
 * oder ein wiederhergestellter Tab macht keinen), derselbe Tag kurz hintereinander fragt nach, und
 * jeder Strich hat eine eigene Kennung – ein zweiter Versuch nach einem Netzfehler zählt nicht doppelt.
 */
(function () {
  var box = document.getElementById('box');
  if (!box) { return; }

  var SPERRE_SEK = 15;
  var MERKER = 'ovb_strich_zuletzt';

  var token = box.getAttribute('data-token');
  var basis = box.getAttribute('data-basis') || '';
  var el = function (id) { return document.getElementById(id); };
  var nochmal = el('nochmal');
  var zurueck = el('zurueck');
  var namensfeld = el('namensfeld');
  var auswahl = el('auswahl');

  var namensSchluessel = null;
  var wer = '';
  var wartet = 0;      // Getränk aus dem Tag, solange der Name noch fehlt
  var laeuft = false;

  function sage(text, art) {
    el('meldung').textContent = text;
    el('meldung').className = 'meldung' + (art ? ' ' + art : '');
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

  function getraenkName(id) {
    var knopf = auswahl.querySelector('[data-getraenk="' + id + '"]');
    return knopf ? knopf.textContent : '';
  }

  /* ---------- Adresse: Getränk herausnehmen, bevor irgendetwas passiert ---------- */
  var abfrage = new URLSearchParams(window.location.search);
  var ausTag = parseInt(abfrage.get('d') || '0', 10) || 0;
  var schluesselText = new URLSearchParams((window.location.hash || '').replace(/^#/, '')).get('k') || '';
  function adresse(id) {
    return window.location.origin + window.location.pathname + '?p=strich&t=' + encodeURIComponent(token)
      + (id ? '&d=' + id : '') + '#k=' + schluesselText;
  }
  if (ausTag) { window.history.replaceState(null, '', adresse(0)); }

  if (!window.isSecureContext || !window.crypto || !window.crypto.subtle) {
    sage('Dieses Gerät kann hier keinen Strich machen. Nötig sind eine verschlüsselte Verbindung (https) '
      + 'und ein aktueller Browser.', 'schlecht');
    return;
  }

  /* ---------- Verschlüsseln ---------- */
  async function verschluesseln(inhalt) {
    var empfaenger = await crypto.subtle.importKey(
      'raw', b64uZuBytes(box.getAttribute('data-schluessel')), { name: 'ECDH', namedCurve: 'P-256' }, false, []);
    var eigenes = await crypto.subtle.generateKey({ name: 'ECDH', namedCurve: 'P-256' }, false, ['deriveBits']);
    var geheim = await crypto.subtle.deriveBits({ name: 'ECDH', public: empfaenger }, eigenes.privateKey, 256);
    var eigenerPunkt = new Uint8Array(await crypto.subtle.exportKey('raw', eigenes.publicKey));

    var salz = crypto.getRandomValues(new Uint8Array(16));
    var basisSchluessel = await crypto.subtle.importKey('raw', geheim, 'HKDF', false, ['deriveBits']);
    var info = new TextEncoder().encode('OV-Budget Standort v1');
    var abgeleitet = new Uint8Array(await crypto.subtle.deriveBits(
      { name: 'HKDF', hash: 'SHA-256', salt: salz, info: info }, basisSchluessel, 352));
    var schluessel = await crypto.subtle.importKey('raw', abgeleitet.slice(0, 32), 'AES-GCM', false, ['encrypt']);
    var geheimtext = new Uint8Array(await crypto.subtle.encrypt(
      { name: 'AES-GCM', iv: abgeleitet.slice(32, 44) }, schluessel, new TextEncoder().encode(JSON.stringify(inhalt))));

    var paket = new Uint8Array(1 + 65 + 16 + geheimtext.length);
    paket[0] = 1;
    paket.set(eigenerPunkt, 1);
    paket.set(salz, 66);
    paket.set(geheimtext, 82);
    return bytesZuB64u(paket);
  }

  async function senden(seite, inhalt) {
    var antwort = await fetch(basis + 'index.php?p=' + seite, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.assign({ t: token }, inhalt))
    });
    var ergebnis = await antwort.json().catch(function () { return {}; });
    if (!antwort.ok || !ergebnis.ok) {
      throw new Error(ergebnis.fehler || ('Server antwortete mit ' + antwort.status));
    }
  }

  /* ---------- Name im Cookie ---------- */
  async function nameLesen() {
    var roh = b64uZuBytes(box.getAttribute('data-name') || '');
    if (roh.length < 29) { return ''; }
    try {
      var klar = await crypto.subtle.decrypt({ name: 'AES-GCM', iv: roh.slice(0, 12) }, namensSchluessel, roh.slice(12));
      return new TextDecoder().decode(klar);
    } catch (e) { return ''; }   // anderer Schlüssel: dann eben neu fragen
  }

  async function nameMerken(text) {
    var nonce = crypto.getRandomValues(new Uint8Array(12));
    var geheim = new Uint8Array(await crypto.subtle.encrypt({ name: 'AES-GCM', iv: nonce }, namensSchluessel, new TextEncoder().encode(text)));
    var paket = new Uint8Array(12 + geheim.length);
    paket.set(nonce, 0);
    paket.set(geheim, 12);
    await senden('strichname', { name: bytesZuB64u(paket) });
  }

  /* ---------- Strich machen ---------- */
  function ebenErst(id) {
    try {
      var z = JSON.parse(window.localStorage.getItem(MERKER) || '{}');
      return z.g === id && Math.abs(Date.now() - z.zeit) < SPERRE_SEK * 1000;
    } catch (e) { return false; }
  }

  function knoepfe() {
    Array.prototype.forEach.call(box.querySelectorAll('button'), function (b) { b.disabled = laeuft; });
  }

  function neueKennung() {
    return Array.prototype.map.call(crypto.getRandomValues(new Uint8Array(16)), function (b) {
      return ('0' + b.toString(16)).slice(-2);
    }).join('');
  }

  async function strichMachen(id, kennung) {
    if (laeuft) { return; }
    laeuft = true;
    knoepfe();
    nochmal.hidden = zurueck.hidden = true;
    sage('Strich für ' + getraenkName(id) + ' wird gemacht …');
    try {
      await senden('getraenkemeldung', { daten: await verschluesseln({ strich: { uid: kennung, g: id, name: wer } }) });
      try { window.localStorage.setItem(MERKER, JSON.stringify({ g: id, zeit: Date.now() })); } catch (e) { /* egal */ }
      sage('✓ Ein Strich für ' + getraenkName(id) + ' – ' + wer, 'gut');
      nochmal.textContent = 'Noch ein Strich';
      nochmal.onclick = function () { strichMachen(id, neueKennung()); };
      zurueck.onclick = function () { zuruecknehmen(id, kennung); };
      zurueck.hidden = false;
    } catch (fehler) {
      sage('Kein Strich gemacht: ' + ((fehler && fehler.message) || 'unbekannter Grund') + '.', 'schlecht');
      nochmal.textContent = 'Nochmal versuchen';
      nochmal.onclick = function () { strichMachen(id, kennung); };   // dieselbe Kennung: zählt höchstens einmal
    }
    nochmal.hidden = false;
    laeuft = false;
    knoepfe();
  }

  async function zuruecknehmen(id, kennung) {
    if (laeuft) { return; }
    laeuft = true;
    knoepfe();
    try {
      await senden('getraenkemeldung', { daten: await verschluesseln({ storno: kennung }) });
      try { window.localStorage.removeItem(MERKER); } catch (e) { /* egal */ }
      sage('Der Strich für ' + getraenkName(id) + ' ist zurückgenommen.');
      nochmal.hidden = zurueck.hidden = true;
    } catch (fehler) {
      sage('Nicht zurückgenommen: ' + ((fehler && fehler.message) || 'unbekannter Grund') + '. Der Strich steht noch.', 'schlecht');
    }
    laeuft = false;
    knoepfe();
  }

  /* Was ansteht: erst der Name, dann das Getränk aus dem Tag, sonst die Auswahl */
  function weiter() {
    el('wer').textContent = wer;
    namensfeld.hidden = wer !== '';
    auswahl.hidden = wer === '';
    if (wer === '') {
      if (wartet) { sage('Wer bist du? Danach gibt es einen Strich für ' + getraenkName(wartet) + '.'); }
      return;
    }
    var id = wartet;
    wartet = 0;
    if (!id) { return; }
    if (ebenErst(id)) {
      sage('Den Strich für ' + getraenkName(id) + ' hast du gerade eben schon gemacht.');
      nochmal.textContent = 'Noch ein Strich';
      nochmal.onclick = function () { strichMachen(id, neueKennung()); };
      nochmal.hidden = false;
      return;
    }
    strichMachen(id, neueKennung());
  }

  Array.prototype.forEach.call(auswahl.querySelectorAll('[data-getraenk]'), function (knopf) {
    knopf.addEventListener('click', function () {
      strichMachen(parseInt(knopf.getAttribute('data-getraenk'), 10), neueKennung());
    });
  });

  el('wechseln').addEventListener('click', function () {
    nochmal.hidden = zurueck.hidden = true;
    sage('');
    namensfeld.hidden = false;
    auswahl.hidden = true;
    el('name').value = wer;
    el('name').focus();
  });

  namensfeld.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var text = el('name').value.replace(/\s+/g, ' ').trim().slice(0, 60);
    if (text.length < 2) {
      sage('Bitte deinen Namen eintragen.', 'schlecht');
      return;
    }
    el('merken').disabled = true;
    nameMerken(text).then(function () {
      wer = text;
      sage('');
      weiter();
    }).catch(function (fehler) {
      sage('Der Name ließ sich nicht merken: ' + ((fehler && fehler.message) || 'unbekannter Grund') + '.', 'schlecht');
    }).then(function () { el('merken').disabled = laeuft; });
  });

  /* ---------- NFC-Tags beschreiben (Web NFC: bisher nur Chrome auf Android) ---------- */
  var leser = null;
  var abbruch = null;

  function nfcSage(text, art) {
    el('nfcmeldung').textContent = text;
    el('nfcmeldung').className = 'meldung' + (art ? ' ' + art : '');
  }

  async function tagSchreiben(id) {
    if (abbruch) { abbruch.abort(); }
    var lauf = abbruch = new AbortController();
    var was = id ? getraenkName(id) : 'die Auswahl';
    try {
      if (!leser) {
        // Solange die Seite selbst mitliest, öffnet Android den frisch beschriebenen Tag nicht gleich
        // wieder – sonst gäbe es beim Beschreiben den ersten Strich.
        var neu = new window.NDEFReader();
        await neu.scan();
        leser = neu;
      }
      if (lauf.signal.aborted) { return; }
      nfcSage('Jetzt das Handy an den Tag für ' + was + ' halten …');
      await leser.write({ records: [{ recordType: 'url', data: adresse(id) }] }, { signal: lauf.signal });
      nfcSage('✓ Tag für ' + was + ' beschrieben.', 'gut');
    } catch (fehler) {
      if (lauf.signal.aborted) { return; }
      var art = (fehler && fehler.name) || '';
      nfcSage(art === 'NotAllowedError' ? 'Chrome darf NFC hier nicht benutzen – bitte in den Einstellungen der Seite erlauben.'
        : art === 'NotSupportedError' ? 'Dieses Gerät hat kein NFC, oder der Tag passt nicht.'
        : art === 'NotReadableError' ? 'NFC ist ausgeschaltet – bitte in den Einstellungen des Handys einschalten.'
        : 'Der Tag ließ sich nicht beschreiben. Nochmal antippen und das Handy ruhig an den Tag halten.', 'schlecht');
    }
  }

  function nfcEinrichten() {
    el('nfc').hidden = false;
    if (!('NDEFReader' in window)) {
      el('nfcliste').hidden = true;
      el('nfchinweis').textContent = 'Das kann bisher nur Chrome auf einem Android-Handy mit NFC. Für andere Programme stehen die '
        + 'Adressen in OV-Multitool unter Getränke → Strichliste.';
      return;
    }
    Array.prototype.forEach.call(box.querySelectorAll('[data-tag]'), function (knopf) {
      knopf.addEventListener('click', function () { tagSchreiben(parseInt(knopf.getAttribute('data-tag'), 10)); });
    });
  }

  /* ---------- Los geht es ---------- */
  async function start() {
    var k = schluesselText ? b64uZuBytes(schluesselText) : new Uint8Array(0);
    if (k.length !== 16) {
      sage('Die Adresse ist unvollständig. Bitte den NFC-Tag oder den QR-Code benutzen.', 'schlecht');
      return;
    }
    namensSchluessel = await crypto.subtle.importKey('raw', k, 'AES-GCM', false, ['encrypt', 'decrypt']);
    wer = await nameLesen();
    if (ausTag && !getraenkName(ausTag)) {
      sage('Dieses Getränk gibt es nicht mehr – es wurde kein Strich gemacht. Bitte unten auswählen.', 'schlecht');
    } else {
      wartet = ausTag;
    }
    nfcEinrichten();
    weiter();
  }

  // Lädt der Browser die Seite auf Verdacht vor, darf noch kein Strich entstehen
  if (document.prerendering) {
    document.addEventListener('prerenderingchange', start, { once: true });
  } else {
    start();
  }
})();
