/*
 * SafeIntake — public report form.
 * Encrypts every field (and the optional file) in the browser, then sends
 * only ciphertext. The server answers with a tracking code shown once.
 */
(function (global) {
  'use strict';

  var doc = global.document;
  var SI = global.SafeIntake;
  var C = global.SafeCrypto;

  var form = doc.getElementById('report-form');
  if (!form) {
    return;
  }

  var config = SI.readJson('si-config') || {};
  var orgKey = SI.readJson('si-org-key');
  var statusBox = doc.getElementById('report-status');
  var submit = doc.getElementById('report-submit');
  var receipt = doc.getElementById('report-receipt');

  function setStatus(message, kind) {
    statusBox.textContent = message;
    statusBox.className = 'notice' + (kind ? ' notice--' + kind : '');
    statusBox.hidden = !message;
  }

  if (!C.isSupported()) {
    setStatus(SI.t('js.unsupported'), 'error');
    submit.disabled = true;
    return;
  }
  if (!orgKey || !orgKey.public_key) {
    submit.disabled = true;
    return;
  }

  var publicKeyPromise = C.importPublicKey(orgKey.public_key);

  form.addEventListener('submit', async function (event) {
    event.preventDefault();
    setStatus('', null);

    var category = form.elements.category.value;
    var description = form.elements.description.value.trim();
    var fileInput = form.elements.attachment;
    var file = fileInput && fileInput.files.length ? fileInput.files[0] : null;

    if (!category || !description) {
      setStatus(SI.t('js.required'), 'error');
      (category ? form.elements.description : form.elements.category).focus();
      return;
    }
    if (file && file.size > config.max_file_bytes) {
      setStatus(SI.t('js.file_too_large', { size: Math.round(config.max_file_bytes / 1048576) }), 'error');
      fileInput.focus();
      return;
    }

    submit.disabled = true;
    setStatus(SI.t('js.encrypting'), 'info');

    try {
      var fields = {
        category: category,
        description: description,
        event_date: form.elements.event_date.value || null,
        location: form.elements.location.value.trim() || null,
        lang: config.lang || 'fr',
        attachment: file ? { name: file.name, type: file.type || 'application/octet-stream', size: file.size } : null
      };
      var fileBytes = file ? new Uint8Array(await file.arrayBuffer()) : null;
      var envelope = await C.encryptReport(await publicKeyPromise, fields, fileBytes);
      envelope.key_fingerprint = orgKey.fingerprint;

      setStatus(SI.t('js.sending'), 'info');
      var response = await global.fetch(config.submit_url, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify(envelope),
        credentials: 'omit',
        referrerPolicy: 'no-referrer',
        cache: 'no-store'
      });

      if (response.status === 409) {
        throw new Error('key-changed');
      }
      if (!response.ok) {
        throw new Error('server');
      }
      var result = await response.json();

      form.reset();
      form.hidden = true;
      setStatus('', null);
      doc.getElementById('receipt-code').textContent = result.tracking_code;
      receipt.hidden = false;
      receipt.focus();
    } catch (error) {
      submit.disabled = false;
      setStatus(SI.t(error.message === 'key-changed' ? 'js.key_changed' : 'js.failed'), 'error');
    }
  });

  var copyButton = doc.getElementById('receipt-copy');
  if (copyButton) {
    copyButton.addEventListener('click', async function () {
      var code = doc.getElementById('receipt-code').textContent;
      try {
        await global.navigator.clipboard.writeText(code);
        copyButton.textContent = SI.t('js.copied');
      } catch (e) {
        var range = doc.createRange();
        range.selectNodeContents(doc.getElementById('receipt-code'));
        global.getSelection().removeAllRanges();
        global.getSelection().addRange(range);
      }
    });
  }
})(window);
