/*
 * SafeIntake — organisation key setup.
 * The RSA-OAEP 4096 key pair is generated HERE, in the administrator's
 * browser. The private key is offered as a file download; only the public
 * key is posted to the server, and only after the administrator confirms
 * the private key file has been saved.
 */
(function (global) {
  'use strict';

  var doc = global.document;
  var SI = global.SafeIntake;
  var C = global.SafeCrypto;
  var config = SI.readJson('si-setup') || {};
  var csrf = doc.querySelector('meta[name="csrf-token"]').getAttribute('content');

  var generateBtn = doc.getElementById('key-generate');
  var panel = doc.getElementById('key-new');
  var fpBox = doc.getElementById('key-new-fingerprint');
  var downloadBtn = doc.getElementById('key-download');
  var savedBox = doc.getElementById('key-saved');
  var activateBtn = doc.getElementById('key-activate');
  var statusBox = doc.getElementById('key-status');

  var pair = null;

  function setStatus(message, kind) {
    statusBox.textContent = message;
    statusBox.className = 'notice' + (kind ? ' notice--' + kind : '');
    statusBox.hidden = !message;
  }

  function downloadPrivateKey() {
    var blob = new Blob([C.privateKeyFile(pair, config.organisation)], { type: 'application/json' });
    var url = URL.createObjectURL(blob);
    var a = doc.createElement('a');
    a.href = url;
    a.download = 'safeintake-private-key-' + pair.fingerprint.slice(0, 9).replace(':', '') + '.json';
    doc.body.appendChild(a);
    a.click();
    a.remove();
    global.setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
  }

  if (!C.isSupported()) {
    generateBtn.disabled = true;
    setStatus(SI.t('js.unsupported'), 'error');
    return;
  }

  generateBtn.addEventListener('click', async function () {
    generateBtn.disabled = true;
    setStatus(SI.t('js.generating'), 'info');
    try {
      pair = await C.generateOrganisationKeyPair();
      fpBox.textContent = pair.fingerprint;
      panel.hidden = false;
      downloadPrivateKey();
      setStatus(SI.t('js.generated'), 'success');
      savedBox.focus();
    } catch (e) {
      generateBtn.disabled = false;
      setStatus(SI.t('js.activate_failed'), 'error');
    }
  });

  downloadBtn.addEventListener('click', downloadPrivateKey);

  savedBox.addEventListener('change', function () {
    activateBtn.disabled = !savedBox.checked;
  });

  activateBtn.addEventListener('click', async function () {
    if (!pair || !savedBox.checked) {
      return;
    }
    var replace = false;
    if (config.has_key) {
      if (!global.confirm(SI.t('js.replace_confirm'))) {
        return;
      }
      replace = true;
    }
    activateBtn.disabled = true;
    try {
      var response = await global.fetch(config.key_url, {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'Accept': 'application/json',
          'X-CSRF-TOKEN': csrf
        },
        credentials: 'same-origin',
        body: JSON.stringify({ public_key: pair.publicKey, replace: replace })
      });
      if (!response.ok) {
        throw new Error('server');
      }
      var result = await response.json();
      if (result.fingerprint !== pair.fingerprint) {
        throw new Error('fingerprint');
      }
      pair = null;
      setStatus(SI.t('js.activated'), 'success');
      global.setTimeout(function () { global.location.reload(); }, 1200);
    } catch (e) {
      activateBtn.disabled = false;
      setStatus(SI.t('js.activate_failed'), 'error');
    }
  });
})(window);
