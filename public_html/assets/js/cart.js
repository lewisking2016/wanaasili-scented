// WanaAsili Cart Drawer + XSS-Safe DOM Rendering + Guest-to-Auth Sync
(function () {
  const STORAGE_KEY = 'wanaasili_guest_cart';

  function getGuestCart() {
    try {
      return JSON.parse(localStorage.getItem(STORAGE_KEY) || '[]');
    } catch {
      return [];
    }
  }

  function saveGuestCart(items) {
    localStorage.setItem(STORAGE_KEY, JSON.stringify(items));
  }

  function escapeHtml(str) {
    return String(str ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  window.WanaCart = {
    isAuthenticated: Boolean(window.__WA_USER__),
    currency: window.__WA_CURRENCY__ || 'KES',

    formatMoney(kes, usdCents) {
      if (this.currency === 'USD') {
        const d = usdCents / 100;
        return '$' + (usdCents % 100 === 0 ? d.toFixed(0) : d.toFixed(2));
      }
      return 'KES ' + Number(kes).toLocaleString('en-KE');
    },

    async add(item) {
      if (this.isAuthenticated) {
        const res = await fetch('/api/cart/add.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': window.__WA_CSRF__ || '',
          },
          body: JSON.stringify({ variant_id: item.variant_id, quantity: item.quantity || 1 }),
        });
        const data = await res.json();
        if (!data.ok && data.redirect) {
          window.location.href = data.redirect;
          return;
        }
        await this.refresh();
      } else {
        const cart = getGuestCart();
        const existing = cart.find((x) => Number(x.variant_id) === Number(item.variant_id));
        if (existing) {
          existing.quantity = Math.min(20, existing.quantity + (item.quantity || 1));
        } else {
          cart.push({ ...item, quantity: item.quantity || 1 });
        }
        saveGuestCart(cart);
        this.render(cart);
      }
      if (typeof window.WanaToast === 'function') {
        window.WanaToast('Added to bag');
      }
      this.openDrawer();
    },

    async updateQty(variantId, qty) {
      if (this.isAuthenticated) {
        await fetch('/api/cart/update.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': window.__WA_CSRF__ || '',
          },
          body: JSON.stringify({ variant_id: variantId, quantity: qty }),
        });
        await this.refresh();
      } else {
        let cart = getGuestCart();
        if (qty <= 0) {
          cart = cart.filter((x) => Number(x.variant_id) !== Number(variantId));
        } else {
          const item = cart.find((x) => Number(x.variant_id) === Number(variantId));
          if (item) item.quantity = Math.min(20, qty);
        }
        saveGuestCart(cart);
        this.render(cart);
      }
    },

    async refresh() {
      if (this.isAuthenticated) {
        try {
          const res = await fetch('/api/cart/index.php');
          const data = await res.json();
          if (data.ok) {
            this.render(data.items || []);
            return;
          }
        } catch {
          // fallback
        }
      }
      this.render(getGuestCart());
    },

    render(items) {
      const count = items.reduce((acc, it) => acc + Number(it.quantity || 0), 0);
      document.querySelectorAll('[data-cart-count]').forEach((el) => {
        el.textContent = String(count);
      });

      const listEls = document.querySelectorAll('[data-cart-items]');
      const totalEls = document.querySelectorAll('[data-cart-total]');
      if (!listEls.length) return;

      if (items.length === 0) {
        listEls.forEach((el) => {
          el.innerHTML = '<p style="color:var(--ink-muted);font-size:0.875rem;">Your bag is currently empty.</p>';
        });
        totalEls.forEach((el) => {
          el.textContent = this.formatMoney(0, 0);
        });
        return;
      }

      let sumKes = 0;
      let sumUsd = 0;
      const html = items
        .map((it) => {
          const q = Number(it.quantity);
          const vid = Number(it.variant_id);
          sumKes += Number(it.price_kes) * q;
          sumUsd += Number(it.price_usd_cents) * q;
          const priceStr = this.formatMoney(Number(it.price_kes) * q, Number(it.price_usd_cents) * q);
          return `
            <div style="display:flex;gap:12px;padding:12px 0;border-bottom:1px solid var(--border-hairline);align-items:center;">
              <img src="${escapeHtml(it.image_url || '/assets/images/products/default-bottle.svg')}" alt="" style="width:56px;height:68px;object-fit:cover;background:var(--bg-media);">
              <div style="flex:1;min-width:0;">
                <div style="font-size:0.875rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${escapeHtml(it.name)}</div>
                <div style="font-size:0.75rem;color:var(--ink-muted);">${escapeHtml(it.variant_label)}</div>
                <div style="display:flex;align-items:center;gap:8px;margin-top:6px;">
                  <button type="button" class="variant-pill" style="padding:2px 8px;" data-cart-qty data-vid="${vid}" data-qty="${q - 1}">-</button>
                  <span style="font-size:0.8125rem;">${q}</span>
                  <button type="button" class="variant-pill" style="padding:2px 8px;" data-cart-qty data-vid="${vid}" data-qty="${q + 1}">+</button>
                </div>
              </div>
              <div style="font-size:0.875rem;">${escapeHtml(priceStr)}</div>
            </div>`;
        })
        .join('');

      listEls.forEach((el) => {
        el.innerHTML = html;
      });
      totalEls.forEach((el) => {
        el.textContent = this.formatMoney(sumKes, sumUsd);
      });
    },

    openDrawer() {
      const el = document.querySelector('[data-cart-backdrop]');
      if (el) el.classList.add('is-open');
    },

    closeDrawer() {
      const el = document.querySelector('[data-cart-backdrop]');
      if (el) el.classList.remove('is-open');
    },
  };

  document.addEventListener('DOMContentLoaded', () => {
    document.addEventListener('click', (e) => {
      const qtyBtn = e.target.closest('[data-cart-qty]');
      if (qtyBtn) {
        window.WanaCart.updateQty(Number(qtyBtn.dataset.vid), Number(qtyBtn.dataset.qty));
      }
    });

    document.querySelectorAll('[data-cart-open]').forEach((btn) =>
      btn.addEventListener('click', () => window.WanaCart.openDrawer())
    );
    document.querySelectorAll('[data-cart-close]').forEach((btn) =>
      btn.addEventListener('click', () => window.WanaCart.closeDrawer())
    );
    const backdrop = document.querySelector('[data-cart-backdrop]');
    if (backdrop) {
      backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) window.WanaCart.closeDrawer();
      });
    }
    const guestInput = document.querySelector('input[name="guest_cart_json"]');
    if (guestInput) {
      guestInput.value = JSON.stringify(getGuestCart());
    }
    window.WanaCart.refresh();
  });
})();
