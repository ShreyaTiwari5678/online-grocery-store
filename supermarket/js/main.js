/* ===================== UNIT HELPERS ===================== */
/**
 * Returns step, min, default value, and display label for each unit type.
 * Users enter:
 *   per_gram  → grams (e.g., 100, 250, 500)
 *   per_kg    → kg    (e.g., 0.5, 1, 1.5)
 *   per_liter → liters (e.g., 0.5, 1, 1.5)
 *   per_piece → pieces (e.g., 1, 2, 3)
 */
function getUnitConfig(unitType) {
  switch (unitType) {
    case 'per_gram':
      return { step: 50, min: 50, defaultVal: 100, label: 'g', displayFn: v => v + ' g' };
    case 'per_kg':
      return { step: 0.25, min: 0.25, defaultVal: 0.25, label: 'kg', displayFn: v => v + ' kg' };
    case 'per_liter':
      return { step: 0.25, min: 0.25, defaultVal: 0.25, label: 'L', displayFn: v => (v < 1 ? (v * 1000) + ' ml' : v + ' L') };
    default: // per_piece
      return { step: 1, min: 1, defaultVal: 1, label: 'pc', displayFn: v => v + (v > 1 ? ' pcs' : ' pc') };
  }
}

/**
 * Format qty for display in cart/product rows
 */
function formatQtyDisplay(qty, unitType) {
  const cfg = getUnitConfig(unitType || 'per_piece');
  return cfg.displayFn(qty);
}

/* ===================== CART LOGIC ===================== */
const Cart = {
  key: 'supermart_cart',

  get() {
    try { return JSON.parse(localStorage.getItem(this.key)) || {}; }
    catch (e) { return {}; }
  },

  save(cart) {
    localStorage.setItem(this.key, JSON.stringify(cart));
    this.updateBadge();
  },

  add(id, name, price, unit, emoji, qtyToAdd, unitType) {
    unitType = unitType || 'per_piece';
    const cfg = getUnitConfig(unitType);
    const cart = this.get();

    // Use provided qty or default
    const qToAdd = parseFloat(qtyToAdd) || cfg.defaultVal;

    if (cart[id]) {
      cart[id].qty = parseFloat((parseFloat(cart[id].qty) + qToAdd).toFixed(6));
    } else {
      cart[id] = { id, name, price: parseFloat(price), unit, emoji, unitType, qty: qToAdd };
    }

    this.save(cart);
    this.updateProductUI(id, cart[id].qty, unitType);
    
    // Catchy popup
    const emojiStr = emoji && emoji.includes('/images/') ? '<span style="font-size:24px">🛒</span>' : `<span style="font-size:32px;text-shadow:0 4px 12px rgba(0,0,0,0.3)">${emoji||'🛒'}</span>`;
    showToast(`<div style="display:flex;align-items:center;gap:14px">${emojiStr}<div><div style="font-size:12px;text-transform:uppercase;letter-spacing:1px;opacity:0.8;margin-bottom:2px">Added to cart</div><div style="font-size:16px;font-weight:800;line-height:1.2">${name} <span style="opacity:0.8;font-weight:600">(${formatQtyDisplay(qToAdd, unitType)})</span></div></div></div>`, 'success');
    
    // Bounce animation on cart badge
    const badge = document.querySelector('.nav-cart-btn');
    if (badge) {
      badge.style.transform = 'scale(1.15) translateY(-4px)';
      badge.style.transition = 'transform 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
      setTimeout(() => { badge.style.transform = ''; }, 300);
    }
  },

  setQty(id, exactQty) {
    const cart = this.get();
    if (!cart[id]) return;
    const unitType = cart[id].unitType || 'per_piece';
    const cfg = getUnitConfig(unitType);
    const finalQty = parseFloat(exactQty);
    if (finalQty < cfg.min || isNaN(finalQty)) {
      if (finalQty <= 0 || isNaN(finalQty)) {
        delete cart[id];
        this.save(cart);
        this.updateProductUI(id, 0, unitType);
      }
    } else {
      cart[id].qty = parseFloat(finalQty.toFixed(6));
      this.save(cart);
      this.updateProductUI(id, cart[id].qty, unitType);
    }
  },

  remove(id, qtyToRemove) {
    const cart = this.get();
    if (!cart[id]) return;
    const unitType = cart[id].unitType || 'per_piece';
    const cfg = getUnitConfig(unitType);
    const qToRemove = parseFloat(qtyToRemove) || cfg.step;

    cart[id].qty = parseFloat((parseFloat(cart[id].qty) - qToRemove).toFixed(6));
    if (cart[id].qty < cfg.min) delete cart[id];

    this.save(cart);
    this.updateProductUI(id, (cart[id] ? cart[id].qty : 0), unitType);
  },

  clear() {
    localStorage.removeItem(this.key);
    this.updateBadge();
  },

  count() {
    const cart = this.get();
    return Object.keys(cart).length; // count unique items
  },

  total() {
    const cart = this.get();
    return Object.values(cart).reduce((s, i) => s + (i.price * i.qty), 0).toFixed(2);
  },

  updateBadge() {
    const badges = document.querySelectorAll('.cart-count');
    const cnt = this.count();
    badges.forEach(b => {
      b.textContent = cnt;
      b.style.display = cnt > 0 ? 'flex' : 'none';
    });
  },

  updateProductUI(id, qty, unitType) {
    const addBtn = document.getElementById('add-' + id);
    const qtyCtrl = document.getElementById('qty-ctrl-' + id);
    const qtyDisplay = document.getElementById('qty-' + id);
    const cfg = getUnitConfig(unitType || 'per_piece');
    if (qty > 0) {
      if (addBtn) addBtn.style.display = 'none';
      if (qtyCtrl) qtyCtrl.style.display = 'flex';
      if (qtyDisplay) {
        if (qtyDisplay.tagName === 'INPUT') qtyDisplay.value = qty;
        else qtyDisplay.textContent = cfg.displayFn(qty);
      }
    } else {
      if (addBtn) addBtn.style.display = 'block';
      if (qtyCtrl) qtyCtrl.style.display = 'none';
    }
  }
};

/* ===================== INIT CART UI ===================== */
document.addEventListener('DOMContentLoaded', function () {
  Cart.updateBadge();

  // Restore qty controls for products already in cart
  const cart = Cart.get();
  Object.keys(cart).forEach(id => {
    Cart.updateProductUI(id, cart[id].qty, cart[id].unitType);
  });

  // Cart page: render items
  renderCartPage();
});

/* ===================== CART PAGE RENDER ===================== */
function renderCartPage() {
  const listEl = document.getElementById('cart-items-list');
  const emptyEl = document.getElementById('cart-empty');
  const summaryEl = document.getElementById('cart-summary');
  const layoutEl = document.getElementById('cart-layout');
  if (!listEl) return;

  const cart = Cart.get();
  const items = Object.values(cart);

  if (items.length === 0) {
    listEl.innerHTML = '';
    if (emptyEl)  emptyEl.style.display  = 'block';
    if (summaryEl) summaryEl.style.display = 'none';
    if (layoutEl) layoutEl.style.display  = 'none';
    return;
  }

  if (emptyEl)  emptyEl.style.display  = 'none';
  if (layoutEl) layoutEl.style.display  = 'grid';
  if (summaryEl) summaryEl.style.display = 'block';

  listEl.innerHTML = items.map(item => {
    const cfg = getUnitConfig(item.unitType || 'per_piece');
    let imgHtml = (item.emoji || '🛒');
    if (item.emoji && item.emoji.includes('/images/')) {
      imgHtml = `<img src="${item.emoji}" style="width:100%;height:100%;object-fit:cover;border-radius:8px">`;
    }
    const linePrice = (item.price * item.qty).toFixed(2);
    return `
    <div class="cart-item" id="cart-row-${item.id}">
      <div class="cart-item-img" style="${item.emoji && item.emoji.includes('/images/') ? 'padding:0;background:none;border:1px solid var(--border)' : ''}">${imgHtml}</div>
      <div class="cart-item-info">
        <div class="cart-item-name">${escHtml(item.name)}</div>
        <div class="cart-item-unit">${escHtml(item.unit)} · ${cfg.displayFn(item.qty)}</div>
      </div>
      <div class="qty-control" style="display:flex;align-items:center;gap:8px">
        <button class="qty-btn minus" onclick="cartPageMinus('${item.id}')">−</button>
        <span class="qty-display" id="cp-qty-${item.id}">${cfg.displayFn(item.qty)}</span>
        <button class="qty-btn plus" onclick="cartPagePlus('${item.id}')">+</button>
      </div>
      <div class="cart-item-price">₹${linePrice}</div>
    </div>
  `}).join('');

  updateCartTotals();

  // Write cart to hidden input for form submission
  const cartInput = document.getElementById('cart-data-input');
  if (cartInput) cartInput.value = JSON.stringify(cart);
}

function cartPagePlus(id) {
  const cart = Cart.get();
  if (!cart[id]) return;
  const cfg = getUnitConfig(cart[id].unitType || 'per_piece');
  cart[id].qty = parseFloat((parseFloat(cart[id].qty) + cfg.step).toFixed(6));
  Cart.save(cart);
  refreshCartRow(id, cart);
}

function cartPageMinus(id) {
  const cart = Cart.get();
  if (!cart[id]) return;
  const cfg = getUnitConfig(cart[id].unitType || 'per_piece');
  cart[id].qty = parseFloat((parseFloat(cart[id].qty) - cfg.step).toFixed(6));
  if (cart[id].qty < cfg.min) delete cart[id];
  Cart.save(cart);
  if (!cart[id]) {
    const row = document.getElementById('cart-row-' + id);
    if (row) { row.style.opacity = '0'; row.style.transform = 'translateX(30px)'; setTimeout(() => row.remove(), 250); }
  } else {
    refreshCartRow(id, cart);
  }
  updateCartTotals();
  if (Object.keys(Cart.get()).length === 0) setTimeout(renderCartPage, 300);
}

function refreshCartRow(id, cart) {
  const qtyEl = document.getElementById('cp-qty-' + id);
  const row = document.getElementById('cart-row-' + id);
  if (!cart[id] || !row) return;
  const cfg = getUnitConfig(cart[id].unitType || 'per_piece');
  if (qtyEl) qtyEl.textContent = cfg.displayFn(cart[id].qty);
  const priceEl = row.querySelector('.cart-item-price');
  if (priceEl) priceEl.textContent = '₹' + (cart[id].price * cart[id].qty).toFixed(2);

  // unit subtitle
  const unitEl = row.querySelector('.cart-item-unit');
  if (unitEl) unitEl.textContent = (cart[id].unit || '') + ' · ' + cfg.displayFn(cart[id].qty);

  Cart.updateBadge();
  updateCartTotals();
}

function updateCartTotals() {
  const cart = Cart.get();
  const items = Object.values(cart);
  const subtotal = items.reduce((s, i) => s + (i.price * i.qty), 0);
  const delivery = subtotal >= 199 ? 0 : 25;
  const total = subtotal + delivery;
  const itemCount = items.length;

  const setEl = (id, val) => { const el = document.getElementById(id); if (el) el.textContent = val; };
  setEl('cart-subtotal', '₹' + subtotal.toFixed(2));
  setEl('cart-delivery', delivery === 0 ? 'FREE 🎉' : '₹' + delivery.toFixed(2));
  setEl('cart-total', '₹' + total.toFixed(2));
  setEl('cart-item-count', itemCount + (itemCount === 1 ? ' item' : ' items'));

  const cartInput = document.getElementById('cart-data-input');
  if (cartInput) cartInput.value = JSON.stringify(cart);
  const totalInput = document.getElementById('total-amount-input');
  if (totalInput) totalInput.value = total.toFixed(2);
}

/* ===================== PAYMENT METHOD TOGGLE ===================== */
function selectPayment(method) {
  document.querySelectorAll('.pay-option').forEach(el => el.classList.remove('selected'));
  const el = document.getElementById('pay-' + method);
  if (el) el.classList.add('selected');
  document.querySelectorAll('.payment-form-section').forEach(s => s.style.display = 'none');
  const section = document.getElementById('payment-form-' + method);
  if (section) section.style.display = 'block';
  const input = document.getElementById('payment-method-input');
  if (input) input.value = method;
}

/* ===================== TOAST ===================== */
function showToast(msg, type = 'success') {
  let toast = document.getElementById('toast-container');
  if (!toast) {
    toast = document.createElement('div');
    toast.id = 'toast-container';
    toast.style.cssText = 'position:fixed;bottom:90px;right:20px;z-index:9999;display:flex;flex-direction:column;gap:8px;';
    document.body.appendChild(toast);
  }
  const colors = {
    success: 'linear-gradient(135deg,#00c853,#00a846)',
    error:   'linear-gradient(135deg,#ff5252,#c62828)',
    info:    'linear-gradient(135deg,#40c4ff,#0288d1)',
    warning: 'linear-gradient(135deg,#ffc107,#f57c00)'
  };
  const t = document.createElement('div');
  t.style.cssText = `background:${colors[type]||colors.success};color:#fff;padding:16px 20px;border-radius:16px;font-size:14px;font-weight:600;box-shadow:0 12px 36px rgba(0,0,0,0.4);animation:toastIn 0.4s cubic-bezier(.175,.885,.32,1.275);min-width:280px;backdrop-filter:blur(16px);border:1px solid rgba(255,255,255,0.15);`;
  t.innerHTML = msg;
  toast.appendChild(t);
  setTimeout(() => { t.style.opacity = '0'; t.style.transform = 'translateX(50px) scale(0.9)'; setTimeout(() => t.remove(), 300); }, 3000);
}

/* ===================== HELPERS ===================== */
function escHtml(str) {
  const d = document.createElement('div'); d.textContent = str; return d.innerHTML;
}

/* ===================== FORM VALIDATION ===================== */
function validateForm(formId) {
  const form = document.getElementById(formId);
  if (!form) return true;
  let valid = true;
  form.querySelectorAll('[required]').forEach(field => {
    if (!field.value.trim()) {
      field.style.borderColor = '#ff5252';
      field.style.boxShadow = '0 0 0 3px rgba(255,82,82,0.15)';
      valid = false;
    } else {
      field.style.borderColor = '';
      field.style.boxShadow = '';
    }
  });
  if (!valid) showToast('⚠️ Please fill all required fields.', 'error');
  return valid;
}

/* ===================== SEARCH FILTER ===================== */
function filterProducts() {
  const q = (document.getElementById('search-input')?.value || '').toLowerCase();
  document.querySelectorAll('.product-card').forEach(card => {
    const name = (card.dataset.name || '').toLowerCase();
    card.style.display = name.includes(q) ? '' : 'none';
  });
}

/* ===================== CSS ANIMATIONS ===================== */
const _style = document.createElement('style');
_style.textContent = `
  @keyframes toastIn    { from { transform:translateX(100%); opacity:0; } to { transform:translateX(0); opacity:1; } }
  @keyframes slideIn    { from { transform:translateX(100%); opacity:0; } to { transform:translateX(0); opacity:1; } }
  @keyframes fadeInUp   { from { transform:translateY(20px); opacity:0; } to { transform:translateY(0); opacity:1;  } }
  @keyframes pulse      { 0%,100%{transform:scale(1);}  50%{transform:scale(1.08);} }
  .add-btn:active       { transform: scale(0.95); }
  .qty-btn:active       { transform: scale(0.88); }
  .cart-item            { transition: opacity 0.25s, transform 0.25s; }
  .product-card         { animation: fadeInUp 0.4s ease both; }
`;
document.head.appendChild(_style);
