/*
 * SafeIntake — browser-side cryptography.
 *
 * Everything sensitive is encrypted here, in the browser, before it is sent.
 * The server only ever receives ciphertext, the wrapped (encrypted) AES key
 * and the organisation's public key fingerprint.
 *
 * Scheme (version 1):
 *   - Organisation key pair: RSA-OAEP, 4096-bit modulus, SHA-256.
 *   - Per report: a fresh random AES-256-GCM key.
 *       payload    = AES-GCM(key, iv1, pad(JSON fields), aad="safeintake:v1:payload")
 *       attachment = AES-GCM(key, iv2, file bytes,       aad="safeintake:v1:attachment")
 *       wrapped    = RSA-OAEP(orgPublicKey, raw AES key)
 *   - The JSON payload is padded to a multiple of 4096 bytes so that the
 *     ciphertext length does not reveal the length of the description.
 *
 * Uses only the WebCrypto API: no third-party library.
 */
(function (global) {
  'use strict';

  var subtle = global.crypto && global.crypto.subtle;
  var VERSION = 1;
  var PAD_BLOCK = 4096;
  var RSA_PARAMS = {
    name: 'RSA-OAEP',
    modulusLength: 4096,
    publicExponent: new Uint8Array([1, 0, 1]),
    hash: 'SHA-256'
  };
  var RSA_IMPORT = { name: 'RSA-OAEP', hash: 'SHA-256' };
  var encoder = new TextEncoder();
  var decoder = new TextDecoder();

  function isSupported() {
    return !!(subtle && global.crypto.getRandomValues && global.isSecureContext !== false);
  }

  function b64encode(buffer) {
    var bytes = buffer instanceof Uint8Array ? buffer : new Uint8Array(buffer);
    var out = '';
    var chunk = 0x8000;
    for (var i = 0; i < bytes.length; i += chunk) {
      out += String.fromCharCode.apply(null, bytes.subarray(i, i + chunk));
    }
    return global.btoa(out);
  }

  function b64decode(text) {
    var bin = global.atob(text);
    var out = new Uint8Array(bin.length);
    for (var i = 0; i < bin.length; i++) {
      out[i] = bin.charCodeAt(i);
    }
    return out;
  }

  function aad(label) {
    return encoder.encode('safeintake:v' + VERSION + ':' + label);
  }

  /* Same format as the server: first 128 bits of SHA-256(SPKI), hex, grouped by 4. */
  async function fingerprint(spkiBytes) {
    var digest = new Uint8Array(await subtle.digest('SHA-256', spkiBytes));
    var hex = Array.prototype.map.call(digest.slice(0, 16), function (b) {
      return b.toString(16).padStart(2, '0');
    }).join('');
    return hex.match(/.{4}/g).join(':');
  }

  function pad(bytes) {
    var total = Math.ceil((bytes.length + 4) / PAD_BLOCK) * PAD_BLOCK;
    var out = new Uint8Array(total);
    new DataView(out.buffer).setUint32(0, bytes.length, false);
    out.set(bytes, 4);
    return out;
  }

  function unpad(bytes) {
    var length = new DataView(bytes.buffer, bytes.byteOffset, bytes.byteLength).getUint32(0, false);
    if (length > bytes.length - 4) {
      throw new Error('Invalid padding');
    }
    return bytes.subarray(4, 4 + length);
  }

  /* ---------- Organisation key pair ---------- */

  async function generateOrganisationKeyPair() {
    var pair = await subtle.generateKey(RSA_PARAMS, true, ['encrypt', 'decrypt']);
    var spki = new Uint8Array(await subtle.exportKey('spki', pair.publicKey));
    var pkcs8 = new Uint8Array(await subtle.exportKey('pkcs8', pair.privateKey));
    return {
      publicKey: b64encode(spki),
      privateKeyPkcs8: b64encode(pkcs8),
      fingerprint: await fingerprint(spki)
    };
  }

  function privateKeyFile(pair, organisationName) {
    return JSON.stringify({
      type: 'safeintake-private-key',
      version: VERSION,
      algorithm: 'RSA-OAEP',
      modulusLength: 4096,
      hash: 'SHA-256',
      organisation: organisationName || '',
      fingerprint: pair.fingerprint,
      created: new Date().toISOString().slice(0, 10),
      warning: 'Keep this file secret and backed up. Anyone holding it can read every report. If it is lost, reports cannot be recovered.',
      pkcs8: pair.privateKeyPkcs8
    }, null, 2);
  }

  /*
   * Reads a private key file and returns a non-extractable CryptoKey plus the
   * fingerprint of the matching public key (derived from the private key, so a
   * tampered "fingerprint" field in the file cannot fool the check).
   */
  async function loadPrivateKeyFile(text) {
    var data;
    try {
      data = JSON.parse(text);
    } catch (e) {
      throw new Error('not-a-key-file');
    }
    if (!data || data.type !== 'safeintake-private-key' || typeof data.pkcs8 !== 'string') {
      throw new Error('not-a-key-file');
    }
    var pkcs8 = b64decode(data.pkcs8);
    var temporary = await subtle.importKey('pkcs8', pkcs8, RSA_IMPORT, true, ['decrypt']);
    var jwk = await subtle.exportKey('jwk', temporary);
    var publicKey = await subtle.importKey(
      'jwk',
      { kty: 'RSA', n: jwk.n, e: jwk.e, alg: 'RSA-OAEP-256', ext: true },
      RSA_IMPORT,
      true,
      ['encrypt']
    );
    var spki = new Uint8Array(await subtle.exportKey('spki', publicKey));
    var key = await subtle.importKey('pkcs8', pkcs8, RSA_IMPORT, false, ['decrypt']);
    pkcs8.fill(0);
    return { key: key, fingerprint: await fingerprint(spki) };
  }

  async function importPublicKey(spkiB64) {
    return subtle.importKey('spki', b64decode(spkiB64), RSA_IMPORT, false, ['encrypt']);
  }

  /* ---------- Reports ---------- */

  async function aesEncrypt(key, data, label) {
    var iv = global.crypto.getRandomValues(new Uint8Array(12));
    var ciphertext = await subtle.encrypt({ name: 'AES-GCM', iv: iv, additionalData: aad(label) }, key, data);
    return { iv: b64encode(iv), ciphertext: b64encode(ciphertext) };
  }

  async function encryptReport(publicKey, fields, fileBytes) {
    var aesKey = await subtle.generateKey({ name: 'AES-GCM', length: 256 }, true, ['encrypt']);
    var raw = new Uint8Array(await subtle.exportKey('raw', aesKey));
    var wrapped = await subtle.encrypt({ name: 'RSA-OAEP' }, publicKey, raw);
    raw.fill(0);

    var body = Object.assign({ v: VERSION }, fields);
    var payload = await aesEncrypt(aesKey, pad(encoder.encode(JSON.stringify(body))), 'payload');
    var attachment = fileBytes ? await aesEncrypt(aesKey, fileBytes, 'attachment') : null;

    return { wrapped_key: b64encode(wrapped), payload: payload, attachment: attachment };
  }

  async function openEnvelope(privateKey, wrappedKeyB64) {
    var raw = new Uint8Array(await subtle.decrypt({ name: 'RSA-OAEP' }, privateKey, b64decode(wrappedKeyB64)));
    var key = await subtle.importKey('raw', raw, { name: 'AES-GCM' }, false, ['decrypt']);
    raw.fill(0);
    return key;
  }

  async function decryptPart(aesKey, part, label) {
    var plain = await subtle.decrypt(
      { name: 'AES-GCM', iv: b64decode(part.iv), additionalData: aad(label) },
      aesKey,
      b64decode(part.ciphertext)
    );
    return new Uint8Array(plain);
  }

  async function decryptPayload(aesKey, part) {
    var bytes = await decryptPart(aesKey, part, 'payload');
    return JSON.parse(decoder.decode(unpad(bytes)));
  }

  async function decryptAttachment(aesKey, part) {
    return decryptPart(aesKey, part, 'attachment');
  }

  global.SafeCrypto = {
    isSupported: isSupported,
    b64encode: b64encode,
    b64decode: b64decode,
    fingerprint: fingerprint,
    generateOrganisationKeyPair: generateOrganisationKeyPair,
    privateKeyFile: privateKeyFile,
    loadPrivateKeyFile: loadPrivateKeyFile,
    importPublicKey: importPublicKey,
    encryptReport: encryptReport,
    openEnvelope: openEnvelope,
    decryptPayload: decryptPayload,
    decryptAttachment: decryptAttachment
  };
})(window);
