(function () {
  var root = document.getElementById('megao-license');
  if (!root || !window.megaoAdmin) return;

  var method = 'usdt';
  var state = null;

  function api(path, options) {
    options = options || {};
    options.headers = Object.assign({ 'X-WP-Nonce': megaoAdmin.nonce, 'Content-Type': 'application/json' }, options.headers || {});
    return fetch(megaoAdmin.root + path, options).then(function (res) {
      return res.json().then(function (body) {
        if (!res.ok) throw new Error(body.message || 'Request failed');
        return body;
      });
    });
  }

  function currentMethod() {
    var methods = (state && state.methods) || [];
    for (var i = 0; i < methods.length; i++) {
      if (methods[i].id === method) return methods[i];
    }
    return methods[0] || {};
  }

  function drawQr(text) {
    var box = document.getElementById('megao-qr');
    if (!box || !window.qrcode || !text) return;
    var qr = window.qrcode(0, 'M');
    qr.addData(text);
    qr.make();
    box.innerHTML = qr.createSvgTag(4, 0);
  }

  function copy(value, button) {
    if (!navigator.clipboard) return;
    navigator.clipboard.writeText(value).then(function () {
      button.textContent = megaoAdmin.i18n.copied;
    });
  }

  function render() {
    if (!state) return;
    if (state.active && !state.renewing) {
      var until = state.paid_until ? new Date(state.paid_until * 1000).toLocaleDateString() : '';
      root.innerHTML = '<p><strong>' + megaoAdmin.i18n.active + '</strong></p><p>' + megaoAdmin.i18n.until + ': ' + until + '</p><button type="button" class="button button-primary" id="megao-renew">' + megaoAdmin.i18n.renew + '</button>';
      document.getElementById('megao-renew').onclick = function () {
        api('/license/renew', { method: 'POST', body: '{}' }).then(function (next) {
          state = next;
          render();
        });
      };
      return;
    }
    var pay = currentMethod();
    root.innerHTML =
      '<div class="megao-tabs">' +
      '<button type="button" data-method="usdt">USDT · TRC20</button>' +
      '<button type="button" data-method="doge">DOGE · BEP20</button>' +
      '</div>' +
      '<p class="megao-warn"></p>' +
      '<div class="megao-pay"><div id="megao-qr" class="megao-qr"></div><div>' +
      '<p><strong>' + (pay.asset || '') + '</strong> · ' + (pay.network || '') + '</p>' +
      '<p class="megao-note"></p>' +
      '<label>' + megaoAdmin.i18n.amount + '<input readonly id="megao-amount"></label>' +
      '<button type="button" class="button megao-copy" data-copy="amount">' + megaoAdmin.i18n.copy + '</button>' +
      '<label>' + megaoAdmin.i18n.address + '<input readonly id="megao-wallet"></label>' +
      '<button type="button" class="button megao-copy" data-copy="wallet">' + megaoAdmin.i18n.copy + '</button>' +
      '<label>' + megaoAdmin.i18n.txid + '<input id="megao-txid" autocomplete="off"></label>' +
      '<p><button type="button" class="button button-primary" id="megao-check">' + megaoAdmin.i18n.check + '</button></p>' +
      '<p class="megao-status" id="megao-status"></p>' +
      '</div></div>';
    root.querySelector('.megao-warn').textContent = state.warning || '';
    root.querySelector('.megao-note').textContent = pay.note || '';
    document.getElementById('megao-amount').value = pay.amount || '';
    document.getElementById('megao-wallet').value = pay.wallet || '';
    root.querySelectorAll('.megao-tabs button').forEach(function (button) {
      if (button.getAttribute('data-method') === method) button.classList.add('is-active');
      button.onclick = function () {
        method = button.getAttribute('data-method');
        render();
      };
    });
    root.querySelectorAll('[data-copy]').forEach(function (button) {
      button.onclick = function () {
        var id = button.getAttribute('data-copy') === 'wallet' ? 'megao-wallet' : 'megao-amount';
        copy(document.getElementById(id).value, button);
      };
    });
    drawQr(pay.wallet || '');
    document.getElementById('megao-check').onclick = function () {
      var status = document.getElementById('megao-status');
      status.textContent = megaoAdmin.i18n.checking;
      api('/license/check', {
        method: 'POST',
        body: JSON.stringify({ txid: document.getElementById('megao-txid').value, method: method })
      }).then(function (next) {
        state = next;
        render();
      }).catch(function (err) {
        status.textContent = err.message;
      });
    };
  }

  api('/license').then(function (next) {
    state = next;
    render();
  }).catch(function (err) {
    root.textContent = err.message;
  });
})();
