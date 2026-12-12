// shows form errors as you type (the server checks everything again)
(function () {
  var GH_PHONE = /^(?:\+?233|0)([235]\d{8})$/;
  var EMAIL = /^[^\s@]+@([a-z0-9]([a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,24}$/i;   // ending has to be letters, the server does the rest

  function pwChecks(pw, email) {
    var user = (email.split('@')[0] || '').toLowerCase();
    return {
      len: pw.length >= 8 && pw.length <= 64, upper: /[A-Z]/.test(pw), lower: /[a-z]/.test(pw),
      num: /\d/.test(pw), special: /[^A-Za-z0-9]/.test(pw), space: !/\s/.test(pw),
      user: !(user.length >= 3 && pw.toLowerCase().indexOf(user) !== -1)
    };
  }

  function message(input, form) {
    var v = input.value.trim(), rule = input.dataset.rule;
    if (rule === 'terms') return input.checked ? '' : 'Please accept the terms.';
    if (input.value.length && /^[\s\u200B\uFEFF]+$/.test(input.value)) return "This can't be just spaces.";
    if ((rule === 'email' || rule === 'password' || rule === 'confirm') && /\s/.test(input.value.trim())) return rule === 'email' ? 'Email addresses can\'t contain spaces.' : 'Passwords can\'t contain spaces.';
    if (rule === 'required') return v ? '' : 'This field is required.';
    if (rule === 'email') return EMAIL.test(v) ? '' : 'Enter a valid email address, like ama@gmail.com.';
    if (rule === 'phone') return GH_PHONE.test(v.replace(/[\s\-()]/g, '')) ? '' : 'Enter a valid Ghana number, like 024 123 4567 or +233 24 123 4567.';
    if (rule === 'password') {
      var emailEl = form.querySelector('[name=email]');
      var c = pwChecks(input.value, emailEl ? emailEl.value : '');
      return Object.keys(c).every(function (k) { return c[k]; }) ? '' : 'Please meet all the password requirements.';
    }
    if (rule === 'confirm') {
      var pw = form.querySelector('[name=password]');
      return pw && input.value === pw.value && input.value ? '' : 'Passwords do not match.';
    }
    return '';
  }

  function show(input, msg) {
    var box = input.closest('.form-group').querySelector('.js-error');
    if (box) box.textContent = msg;
    input.classList.toggle('is-invalid', !!msg);
  }

  document.querySelectorAll('form[data-validate]').forEach(function (form) {
    var list = document.getElementById('pw-rules');
    form.querySelectorAll('[data-rule]').forEach(function (input) {
      var evt = input.type === 'checkbox' ? 'change' : 'input';
      input.addEventListener('blur', function () { show(input, message(input, form)); });
      input.addEventListener(evt, function () {
        if (input.classList.contains('is-invalid')) show(input, message(input, form));
        if (input.dataset.rule === 'password' && list) {
          var emailEl = form.querySelector('[name=email]');
          var c = pwChecks(input.value, emailEl ? emailEl.value : '');
          list.querySelectorAll('li').forEach(function (li) { li.classList.toggle('ok', !!c[li.dataset.r]); });
        }
        if (input.dataset.rule === 'password') {
          var conf = form.querySelector('[data-rule=confirm]');
          if (conf && conf.value) show(conf, message(conf, form));
        }
      });
    });
    form.addEventListener('submit', function (ev) {
      var bad = null;
      form.querySelectorAll('[data-rule]').forEach(function (input) {
        var m = message(input, form); show(input, m);
        if (m && !bad) bad = input;
      });
      if (bad) { ev.preventDefault(); bad.focus(); }
      // the button spinner + "Creating..." label comes from main.js
    });
  });
})();
