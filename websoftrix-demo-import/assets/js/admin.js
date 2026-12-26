(function () {
  'use strict';
  document.querySelectorAll('[data-demo-remove-form]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm('Remove only Websoftrix demo records? Customized and unrelated content will be retained.')) {
        event.preventDefault();
      }
    });
  });
  document.querySelectorAll('[data-demo-import-form]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var button = form.querySelector('button[type="submit"]');
      if (button) {
        button.disabled = true;
        button.textContent = 'Importing…';
      }
    });
  });
}());
