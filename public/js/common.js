/*
 * SafeIntake — shared helpers for every page.
 *   - Quick exit: button + Escape key. Uses location.replace() so the
 *     browser's Back button does not return to this page.
 *   - Translations: read from a JSON block rendered by the server
 *     (no inline script, so the Content-Security-Policy can forbid them).
 */
(function (global) {
  'use strict';

  var doc = global.document;

  function readJson(id) {
    var el = doc.getElementById(id);
    if (!el) {
      return null;
    }
    try {
      return JSON.parse(el.textContent);
    } catch (e) {
      return null;
    }
  }

  var strings = readJson('si-i18n') || {};

  /* Keys are written "js.name" in scripts, matching lang/xx/ui.php ('js' => [...]). */
  function t(key, replacements) {
    var name = key.replace(/^js\./, '');
    var text = Object.prototype.hasOwnProperty.call(strings, name) ? strings[name] : key;
    if (replacements) {
      Object.keys(replacements).forEach(function (name) {
        text = text.split(':' + name).join(String(replacements[name]));
      });
    }
    return text;
  }

  function quickExit(event) {
    if (event) {
      event.preventDefault();
    }
    var target = doc.body.getAttribute('data-exit-url') || 'https://www.google.com/';
    try {
      Array.prototype.forEach.call(doc.forms, function (form) { form.reset(); });
      doc.title = '';
      doc.body.innerHTML = '';
    } catch (e) {
      /* Leave as fast as possible whatever happens. */
    }
    global.location.replace(target);
  }

  if (doc.body.hasAttribute('data-quick-exit-enabled')) {
    Array.prototype.forEach.call(doc.querySelectorAll('[data-quick-exit]'), function (el) {
      el.addEventListener('click', quickExit);
    });
    doc.addEventListener('keydown', function (event) {
      if (event.key === 'Escape' && !event.isComposing) {
        quickExit(event);
      }
    });
  }

  global.SafeIntake = {
    t: t,
    readJson: readJson,
    quickExit: quickExit
  };
})(window);
