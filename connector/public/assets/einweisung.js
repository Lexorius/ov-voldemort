/*
 * Einweisung in Fahrzeuge melden.
 *
 * Zwei Schlüssel, zwei Richtungen:
 *  - Die Fahrzeugliste liegt beim Connector nur als Geheimtext (AES-256-GCM). Der Schlüssel dazu
 *    steht im Anker der Adresse (#k=…), also im QR-Code, und erreicht den Server nie.
 *  - Die Meldung geht denselben Weg wie alle Meldungen: flüchtiges Schlüsselpaar, ECDH auf P-256,
 *    HKDF, AES-256-GCM – lesbar nur für OV-Multitool.
 *
 * Nach dem Melden lässt sich das Formular neu starten; der Name des Ausbilders bleibt stehen und
 * wird im Browser gemerkt (localStorage – nur auf diesem Gerät).
 */
(function () {
  var box = document.getElementById('box');
  if (!box) { return; }

  var token = box.getAttribute('data-token');
  var basis = box.getAttribute('data-basis') || '';
  var serverSchluessel = box.getAttribute('data-schluessel');
  var formular = document.getElementById('formular');
  var meldung = document.getElementById('meldung');
  var helfer = document.getElementById('helfer');
  var einweiser = document.getElementById('einweiser');
  var knopf = document.getElementById('senden');
  var ziel = document.getElementById('fahrzeuge');
  var leeren = document.getElementById('leeren');
  var weiter = document.getElementById('weiter');
  var MERKER = 'ovb_einweiser';

  // Der Ausbilder weist meist mehrere ein: Sein Name bleibt auf diesem Gerät gemerkt
  try {
    var gemerkt = window.localStorage.getItem(MERKER);
    if (gemerkt && einweiser) { einweiser.value = gemerkt; }
  } catch (e) { /* privater Modus: dann eben nicht */ }

  /* Formular neu starten: Name und Fahrzeuge leer, der Ausbilder bleibt stehen */
  function neuStart() {
    var durch = einweiser.value;
    formular.reset();
    einweiser.value = durch;
    formular.hidden = false;
    knopf.disabled = false;
    weiter.hidden = true;
    sage('');
    helfer.focus();
  }
  leeren.addEventListener('click', neuStart);
  weiter.addEventListener('click', neuStart);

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

  if (!window.isSecureContext || !window.crypto || !window.crypto.subtle) {
    sage('Dieses Gerät kann hier nicht melden. Nötig sind eine verschlüsselte Verbindung (https) '
      + 'und ein aktueller Browser.', 'schlecht');
    return;
  }

  /* Die Liste: 12 Byte Nonce, dann Geheimtext mit Prüfsumme */
  async function listeLesen() {
    var anker = new URLSearchParams((window.location.hash || '').replace(/^#/, ''));
    var k = anker.get('k');
    if (!k) { throw new Error('ohne Schlüssel'); }
    var paket = b64uZuBytes(box.getAttribute('data-liste') || '');
    var schluessel = await crypto.subtle.importKey('raw', b64uZuBytes(k), 'AES-GCM', false, ['decrypt']);
    var klar = await crypto.subtle.decrypt({ name: 'AES-GCM', iv: paket.slice(0, 12) }, schluessel, paket.slice(12));
    var liste = JSON.parse(new TextDecoder().decode(klar));
    if (!Array.isArray(liste) || !liste.length) { throw new Error('leere Liste'); }
    return liste;
  }

  function listeZeigen(liste) {
    liste.forEach(function (f) {
      var id = parseInt(f.id, 10);
      if (!id) { return; }
      var zeile = document.createElement('label');
      zeile.className = 'fahrzeug';
      var feld = document.createElement('input');
      feld.type = 'checkbox';
      feld.value = String(id);
      var text = document.createElement('span');
      var name = document.createElement('span');
      name.className = 'fahrzeug__name';
      name.textContent = String(f.name || 'Fahrzeug');
      text.appendChild(name);
      var dazu = [f.hersteller, f.typ].filter(function (t) { return t && String(t).trim() !== ''; }).join(' ');
      if (dazu) {
        var klein = document.createElement('div');
        klein.className = 'fahrzeug__dazu';
        klein.textContent = dazu;
        text.appendChild(klein);
      }
      zeile.appendChild(feld);
      zeile.appendChild(text);
      ziel.appendChild(zeile);
    });
  }

  async function verschluesseln(inhalt) {
    var empfaenger = await crypto.subtle.importKey(
      'raw', b64uZuBytes(serverSchluessel), { name: 'ECDH', namedCurve: 'P-256' }, false, []);
    var eigenes = await crypto.subtle.generateKey({ name: 'ECDH', namedCurve: 'P-256' }, false, ['deriveBits']);
    var geheim = await crypto.subtle.deriveBits({ name: 'ECDH', public: empfaenger }, eigenes.privateKey, 256);
    var eigenerPunkt = new Uint8Array(await crypto.subtle.exportKey('raw', eigenes.publicKey));

    var salz = crypto.getRandomValues(new Uint8Array(16));
    var basisSchluessel = await crypto.subtle.importKey('raw', geheim, 'HKDF', false, ['deriveBits']);
    var info = new TextEncoder().encode('OV-Budget Standort v1');
    var abgeleitet = new Uint8Array(await crypto.subtle.deriveBits(
      { name: 'HKDF', hash: 'SHA-256', salt: salz, info: info }, basisSchluessel, 352));
    var schluessel = await crypto.subtle.importKey('raw', abgeleitet.slice(0, 32), 'AES-GCM', false, ['encrypt']);
    var nonce = abgeleitet.slice(32, 44);

    var geheimtext = new Uint8Array(await crypto.subtle.encrypt(
      { name: 'AES-GCM', iv: nonce }, schluessel, new TextEncoder().encode(JSON.stringify(inhalt))));

    var paket = new Uint8Array(1 + 65 + 16 + geheimtext.length);
    paket[0] = 1;
    paket.set(eigenerPunkt, 1);
    paket.set(salz, 66);
    paket.set(geheimtext, 82);
    return bytesZuB64u(paket);
  }

  async function melden(inhalt) {
    var daten = await verschluesseln(inhalt);
    var antwort = await fetch(basis + 'index.php?p=einweisungsmeldung', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ t: token, daten: daten })
    });
    var ergebnis = await antwort.json().catch(function () { return {}; });
    if (!antwort.ok || !ergebnis.ok) {
      throw new Error(ergebnis.fehler || ('Server antwortete mit ' + antwort.status));
    }
  }

  listeLesen().then(function (liste) {
    listeZeigen(liste);
    formular.hidden = false;
  }).catch(function () {
    sage('Die Fahrzeugliste ließ sich nicht entschlüsseln. Bitte den QR-Code vom aktuellen Aushang scannen – '
      + 'eine abgetippte oder gekürzte Adresse reicht nicht.', 'schlecht');
  });

  formular.addEventListener('submit', function (ev) {
    ev.preventDefault();
    var ids = Array.prototype.map.call(ziel.querySelectorAll('input[type=checkbox]:checked'), function (f) { return parseInt(f.value, 10); });
    var name = helfer.value.trim().slice(0, 120);
    var durch = einweiser.value.trim().slice(0, 120);
    if (name.length < 2 || durch.length < 2) {
      sage('Bitte beide Namen eintragen.', 'schlecht');
      return;
    }
    if (!ids.length) {
      sage('Bitte mindestens ein Fahrzeug anhaken.', 'schlecht');
      return;
    }
    try { window.localStorage.setItem(MERKER, durch); } catch (e) { /* egal */ }
    knopf.disabled = true;
    sage('Wird verschlüsselt und gesendet …');
    melden({ helfer: name, einweiser: durch, fahrzeuge: ids, zeit: Math.floor(Date.now() / 1000) }).then(function () {
      sage('Gemeldet. Der Vordruck für die Unterschriften entsteht im Ortsverband. Danke!', 'gut');
      formular.hidden = true;
      weiter.hidden = false;
    }).catch(function (fehler) {
      knopf.disabled = false;
      sage('Hat nicht geklappt: ' + ((fehler && fehler.message) || 'unbekannter Grund') + '.', 'schlecht');
    });
  });
})();
