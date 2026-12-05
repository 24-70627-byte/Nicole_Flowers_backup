// Nicole's Flowers & Greens - Main JS
document.addEventListener('DOMContentLoaded', function () {
  // Bootstrap tooltips
  if (window.bootstrap) {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function (tooltipTriggerEl) {
      return new bootstrap.Tooltip(tooltipTriggerEl);
    });
  }

  // Header search drawer
  var searchToggle = document.getElementById('searchToggle');
  var searchDrawer = document.getElementById('searchDrawer');
  if (searchToggle && searchDrawer) {
    searchToggle.addEventListener('click', function () {
      searchDrawer.classList.toggle('open');
      if (searchDrawer.classList.contains('open')) {
        var input = searchDrawer.querySelector('input');
        if (input) input.focus();
      }
    });
  }

  // Password show / hide
  document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = document.getElementById(button.getAttribute('data-toggle-password'));
      if (!input) return;
      var show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      var icon = button.querySelector('i');
      if (icon) {
        icon.classList.toggle('fa-eye', !show);
        icon.classList.toggle('fa-eye-slash', show);
      }
    });
  });

  // Character counters
  document.querySelectorAll('[data-char-count]').forEach(function (field) {
    var target = document.getElementById(field.getAttribute('data-char-count'));
    var update = function () {
      if (target) target.textContent = field.value.length;
    };
    field.addEventListener('input', update);
    update();
  });

  // Selectable radio cards
  document.querySelectorAll('.radio-card input[type="radio"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      var group = radio.closest('.radio-cards');
      if (!group) return;
      group.querySelectorAll('.radio-card').forEach(function (card) {
        card.classList.toggle('selected', card.contains(radio) && radio.checked);
      });
    });
  });

  // Row links use a real link inside; stop it firing twice from the row handler.
  document.querySelectorAll('tr[onclick] a').forEach(function (link) {
    link.addEventListener('click', function (event) {
      event.stopPropagation();
    });
  });

  // Auto-hide alerts after 6 seconds
  setTimeout(function () {
    var alerts = document.querySelectorAll('.alert');
    alerts.forEach(function (alert) {
      if (window.bootstrap) {
        var bsAlert = new bootstrap.Alert(alert);
        bsAlert.close();
      }
    });
  }, 6000);

  // AJAX add-to-cart: no page refresh / no jump to top
  function showCartToast(message, isError) {
    var toast = document.createElement('div');
    toast.className = 'alert ' + (isError ? 'alert-error' : 'alert-success');
    toast.textContent = message;
    toast.style.position = 'fixed';
    toast.style.top = '20px';
    toast.style.right = '20px';
    toast.style.zIndex = '9999';
    toast.style.minWidth = '220px';
    toast.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
    document.body.appendChild(toast);
    setTimeout(function () {
      toast.style.opacity = '0';
      toast.style.transition = 'opacity 0.3s';
      setTimeout(function () { toast.remove(); }, 300);
    }, 2500);
  }

  document.addEventListener('submit', function (e) {
    var form = e.target;
    if (!form || String(form.method).toLowerCase() !== 'post') return;
    var action = form.getAttribute('action') || '';
    if (action.indexOf('cart_action.php') === -1) return;
    var actionInput = form.querySelector('input[name="action"]');
    if (!actionInput || ['add', 'update', 'remove'].indexOf(actionInput.value) === -1) return;

    e.preventDefault();
    var cartAction = actionInput.value;
    var formData = new FormData(form);
    fetch(action, {
      method: 'POST',
      body: formData,
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      credentials: 'same-origin'
    })
      .then(function (res) { return res.json(); })
      .then(function (data) {
        if (data && data.redirect) {
          window.location.href = data.redirect;
          return;
        }
        if (data && data.success) {
          showCartToast(data.message || (cartAction === 'add' ? 'Added to cart.' : 'Cart updated.'), false);
          if (typeof data.cartCount !== 'undefined') {
            var badge = document.querySelector('.cart-count');
            if (badge) badge.textContent = '(' + data.cartCount + ')';
          }
          if (cartAction === 'update') {
            var qtySpan = form.querySelector('.qty-value');
            if (qtySpan && typeof data.quantity !== 'undefined') qtySpan.textContent = data.quantity;
          }
          if (cartAction === 'remove') {
            var item = form.closest('.cart-item');
            if (item) item.remove();
          }
          if (typeof data.subtotal !== 'undefined') {
            var money = '₱' + Number(data.subtotal).toLocaleString();
            var line = document.querySelector('.summary-line strong');
            if (line) line.textContent = money;
            var total = document.querySelector('.summary-total strong');
            if (total) total.textContent = money;
          }
          if (data.cartCount === 0) {
            window.location.reload();
          }
        } else {
          showCartToast((data && data.message) || 'Could not add to cart.', true);
        }
      })
      .catch(function () {
        // Fallback to normal submit if AJAX fails
        form.submit();
      });
  });
});
