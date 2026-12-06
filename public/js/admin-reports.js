/*
 * SafeIntake — organisation report list.
 * The private key file is read in this page only (never uploaded). The
 * server sends ciphertext; decryption happens here. Report content comes
 * from anonymous people, so it is only ever inserted with textContent.
 */
(function (global) {
  'use strict';

  var doc = global.document;
  var SI = global.SafeIntake;
  var C = global.SafeCrypto;
  var config = SI.readJson('si-admin') || {};
  var csrf = doc.querySelector('meta[name="csrf-token"]').getAttribute('content');

  var keyInput = doc.getElementById('key-file');
  var forgetBtn = doc.getElementById('key-forget');
  var keyStatus = doc.getElementById('key-status');
  var rows = Array.prototype.slice.call(doc.querySelectorAll('[data-report]'));

  var privateKey = null;
  var keyFingerprint = null;
  var envelopes = new WeakMap(); // row -> AES key, kept in memory only

  function notice(box, message, kind) {
    box.textContent = message;
    box.className = 'notice' + (kind ? ' notice--' + kind : '');
    box.hidden = !message;
  }

  function field(row, name) {
    return row.querySelector('[data-field="' + name + '"]');
  }

  function fetchJson(url, options) {
    options = options || {};
    options.credentials = 'same-origin';
    options.headers = Object.assign({ 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, options.headers || {});
    return global.fetch(url, options).then(function (response) {
      if (!response.ok) {
        throw new Error('http-' + response.status);
      }
      return response.json();
    });
  }

  function lockRow(row) {
    envelopes.delete(row);
    row.querySelector('[data-locked]').hidden = false;
    row.querySelector('[data-body]').hidden = true;
    ['category', 'description', 'event_date', 'location', 'attachment_name'].forEach(function (name) {
      var el = field(row, name);
      if (el) {
        el.textContent = name === 'category' ? '—' : '';
      }
    });
    row.querySelector('[data-message]').textContent = '';
  }

  async function decryptRow(row) {
    var message = row.querySelector('[data-message]');
    if (row.dataset.fingerprint !== keyFingerprint) {
      message.textContent = SI.t('js.other_key', { fp: row.dataset.fingerprint });
      return;
    }
    try {
      var data = await fetchJson(row.dataset.payloadUrl);
      var aesKey = await C.openEnvelope(privateKey, data.wrapped_key);
      var report = await C.decryptPayload(aesKey, data.payload);
      envelopes.set(row, aesKey);

      var categories = config.categories || {};
      field(row, 'category').textContent = categories[report.category] || report.category || '—';
      field(row, 'description').textContent = report.description || '';
      field(row, 'event_date').textContent = report.event_date || SI.t('js.not_set');
      field(row, 'location').textContent = report.location || SI.t('js.not_set');
      var attachmentName = field(row, 'attachment_name');
      if (attachmentName && report.attachment) {
        attachmentName.textContent = report.attachment.name + ' (' + Math.ceil(report.attachment.size / 1024) + ' ' + SI.t('js.kb') + ') ';
        row.dataset.attachmentName = report.attachment.name;
      }
      row.querySelector('[data-locked]').hidden = true;
      row.querySelector('[data-body]').hidden = false;
      message.textContent = '';
    } catch (e) {
      message.textContent = SI.t('js.decrypt_error');
    }
  }

  keyInput.addEventListener('change', async function () {
    var file = keyInput.files[0];
    keyInput.value = '';
    if (!file) {
      return;
    }
    try {
      var loaded = await C.loadPrivateKeyFile(await file.text());
      privateKey = loaded.key;
      keyFingerprint = loaded.fingerprint;
      var matches = keyFingerprint === config.active_fingerprint;
      notice(keyStatus, SI.t(matches ? 'js.key_loaded' : 'js.key_mismatch', { fp: keyFingerprint }), matches ? 'success' : 'warning');
      forgetBtn.hidden = false;
      for (var i = 0; i < rows.length; i++) {
        await decryptRow(rows[i]);
      }
    } catch (e) {
      privateKey = null;
      keyFingerprint = null;
      notice(keyStatus, SI.t('js.key_invalid'), 'error');
    }
  });

  forgetBtn.addEventListener('click', function () {
    privateKey = null;
    keyFingerprint = null;
    rows.forEach(lockRow);
    forgetBtn.hidden = true;
    notice(keyStatus, '', null);
  });

  rows.forEach(function (row) {
    var message = row.querySelector('[data-message]');

    row.querySelector('[data-status]').addEventListener('change', async function (event) {
      try {
        await fetchJson(row.dataset.statusUrl, {
          method: 'PATCH',
          headers: { 'Content-Type': 'application/json' },
          body: JSON.stringify({ status: event.target.value })
        });
        message.textContent = SI.t('js.status_saved');
      } catch (e) {
        message.textContent = SI.t('js.status_failed');
      }
    });

    row.querySelector('[data-delete]').addEventListener('click', async function () {
      if (!global.confirm(SI.t('js.delete_confirm'))) {
        return;
      }
      try {
        await fetchJson(row.dataset.deleteUrl, { method: 'DELETE' });
        row.remove();
      } catch (e) {
        message.textContent = SI.t('js.status_failed');
      }
    });

    var download = row.querySelector('[data-download]');
    if (download) {
      download.addEventListener('click', async function () {
        var aesKey = envelopes.get(row);
        if (!aesKey) {
          return;
        }
        try {
          var part = await fetchJson(row.dataset.attachmentUrl);
          var bytes = await C.decryptAttachment(aesKey, part);
          // Always a download, never rendered in this page: the file comes
          // from an anonymous sender and could be hostile.
          var blob = new Blob([bytes], { type: 'application/octet-stream' });
          var url = URL.createObjectURL(blob);
          var a = doc.createElement('a');
          a.href = url;
          a.download = (row.dataset.attachmentName || 'attachment.bin').replace(/[\\/:*?"<>|\u0000-\u001f]/g, '_');
          doc.body.appendChild(a);
          a.click();
          a.remove();
          global.setTimeout(function () { URL.revokeObjectURL(url); }, 1000);
        } catch (e) {
          message.textContent = SI.t('js.decrypt_error');
        }
      });
    }
  });
})(window);
