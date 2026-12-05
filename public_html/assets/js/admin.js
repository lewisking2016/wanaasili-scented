// WanaAsili Admin Workspace UX
document.addEventListener('DOMContentLoaded', () => {
  // 1. Mobile sidebar toggle
  const sidebar = document.querySelector('[data-adm-sidebar]');
  const mobBtn = document.querySelector('[data-adm-menu-btn]');
  if (mobBtn && sidebar) {
    mobBtn.addEventListener('click', () => sidebar.classList.toggle('is-open'));
  }

  // 2. Keyboard shortcut '/' or Ctrl+K to focus quick search
  const searchInp = document.querySelector('[data-adm-search]');
  document.addEventListener('keydown', (e) => {
    if ((e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA') || ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k')) {
      if (searchInp) {
        e.preventDefault();
        searchInp.focus();
      }
    }
  });

  // 3. Live client-side row filtering for fast lookup
  if (searchInp) {
    searchInp.addEventListener('input', () => {
      const q = searchInp.value.trim().toLowerCase();
      document.querySelectorAll('[data-searchable-row]').forEach((row) => {
        const hay = (row.dataset.searchableRow || row.textContent || '').toLowerCase();
        row.style.display = hay.includes(q) ? '' : 'none';
      });
    });
  }

  // 4. Slide-over Order Detail Drawer
  const orderBackdrop = document.querySelector('[data-order-drawer-backdrop]');
  const orderBody = document.querySelector('[data-order-drawer-body]');
  document.querySelectorAll('[data-open-order]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!orderBackdrop || !orderBody) return;
      const payload = JSON.parse(btn.dataset.openOrder || '{}');
      const itemsHtml = (payload.items || [])
        .map((it) => `<div style="display:flex;justify-content:space-between;padding:8px 0;border-bottom:1px solid var(--border-hairline);font-size:0.875rem;">
            <span>${esc(it.product_name)} (${esc(it.variant_label)}) &times; ${Number(it.quantity)}</span>
            <strong>${esc(payload.currency)} ${(Number(it.unit_price_minor) * Number(it.quantity) / 100).toLocaleString()}</strong>
          </div>`)
        .join('');

      orderBody.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;">
          <h3 class="adm-h2">Order ${esc(payload.order_number)}</h3>
          <button type="button" class="btn-outline no-print" onclick="window.print()">Print Packing Slip</button>
        </div>
        <div style="font-size:0.875rem;color:var(--ink-muted);margin-bottom:16px;">
          <div><strong>Customer:</strong> ${esc(payload.full_name)} (${esc(payload.email)})</div>
          <div><strong>Phone:</strong> ${esc(payload.phone || '—')}</div>
          <div><strong>Delivery:</strong> ${esc(payload.address_text || '—')}</div>
          <div><strong>Paystack Ref:</strong> ${esc(payload.payment_reference || '—')}</div>
        </div>
        <div style="margin-bottom:20px;">${itemsHtml || '<p style="color:var(--ink-muted);">No line items.</p>'}</div>
        <div style="display:flex;justify-content:space-between;font-size:1rem;padding-top:8px;">
          <strong>Total</strong>
          <strong>${esc(payload.currency)} ${(Number(payload.total_minor || 0) / 100).toLocaleString()}</strong>
        </div>
      `;
      orderBackdrop.classList.add('is-open');
    });
  });

  document.querySelectorAll('[data-drawer-close]').forEach((btn) => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('.adm-drawer-backdrop').forEach((d) => d.classList.remove('is-open'));
    });
  });

  // 5. Add Fragrance Slide-Over Drawer + Multi-Size (ml) Variant Builder
  const addProdBackdrop = document.querySelector('[data-add-product-backdrop]');
  document.querySelectorAll('[data-open-add-product]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (addProdBackdrop) addProdBackdrop.classList.add('is-open');
    });
  });

  const variantWrap = document.querySelector('[data-variant-rows]');
  const addVariantBtn = document.querySelector('[data-add-variant-row]');
  if (variantWrap && addVariantBtn) {
    addVariantBtn.addEventListener('click', () => {
      const row = document.createElement('div');
      row.style.cssText = 'display:grid;grid-template-columns:1fr 1fr 1fr auto;gap:8px;margin-bottom:8px;';
      row.innerHTML = `
        <input class="adm-input" type="number" name="variant_ml[]" placeholder="ml (e.g. 50)" min="2" required>
        <input class="adm-input" type="number" name="variant_kes[]" placeholder="KES (e.g. 6500)" min="100" required>
        <input class="adm-input" type="number" name="variant_stock[]" placeholder="Stock" value="20" min="0" required>
        <button type="button" class="btn-outline" style="padding:6px 10px;" onclick="this.parentElement.remove()">&times;</button>
      `;
      variantWrap.appendChild(row);
    });
  }

  function esc(s) {
    return String(s ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;');
  }
});

// Edit Fragrance Drawer (populates all fields, notes, photo, and ml variants)
document.addEventListener('DOMContentLoaded', () => {
  const editBackdrop = document.querySelector('[data-edit-product-backdrop]');
  const editForm = document.querySelector('[data-edit-product-form]');
  const editVarWrap = document.querySelector('[data-edit-variant-rows]');
  const addEditVarBtn = document.querySelector('[data-add-edit-variant-row]');

  function addVariantRow(container, ml, kes, compareKes, stock) {
    const row = document.createElement('div');
    row.style.cssText = 'display:grid;grid-template-columns:70px 1fr 1fr 75px auto;gap:6px;margin-bottom:8px;';
    row.innerHTML = `
      <input class="adm-input" type="number" name="variant_ml[]" value="${Number(ml || 50)}" min="2" placeholder="ml" required>
      <input class="adm-input" type="number" name="variant_kes[]" value="${Number(kes || 5000)}" min="100" placeholder="KES" required>
      <input class="adm-input" type="number" name="variant_compare_kes[]" value="${compareKes ? Number(compareKes) : ''}" min="0" placeholder="Old KES">
      <input class="adm-input" type="number" name="variant_stock[]" value="${Number(stock ?? 20)}" min="0" placeholder="Qty" required>
      <button type="button" class="btn-outline" style="padding:6px 10px;" data-remove-var>&times;</button>
    `;
    row.querySelector('[data-remove-var]').addEventListener('click', () => {
      if (container.children.length > 1) row.remove();
    });
    container.appendChild(row);
  }

  if (addEditVarBtn && editVarWrap) {
    addEditVarBtn.addEventListener('click', () => addVariantRow(editVarWrap, 50, 6500, '', 20));
  }

  document.querySelectorAll('[data-open-edit-product]').forEach((btn) => {
    btn.addEventListener('click', () => {
      if (!editBackdrop || !editForm) return;
      const p = JSON.parse(btn.dataset.openEditProduct || '{}');
      editForm.querySelector('[name="product_id"]').value = p.id || '';
      editForm.querySelector('[name="name"]').value = p.name || '';
      editForm.querySelector('[name="subtitle"]').value = p.subtitle || '';
      editForm.querySelector('[name="category"]').value = p.category || 'PERFUME';
      editForm.querySelector('[name="gender"]').value = p.gender || 'UNISEX';
      editForm.querySelector('[name="scent_family"]').value = p.scent_family || 'FLORAL';
      editForm.querySelector('[name="concentration"]').value = p.concentration || 'EDP';
      editForm.querySelector('[name="occasion"]').value = p.occasion || 'SIGNATURE';
      editForm.querySelector('[name="collection_tag"]').value = p.collection_tag || 'NEW_ARRIVAL';
      editForm.querySelector('[name="description"]').value = p.description || '';

      let notes = {};
      try { notes = JSON.parse(p.scent_profile_json || '{}') || {}; } catch {}
      editForm.querySelector('[name="note_top"]').value = notes.top || '';
      editForm.querySelector('[name="note_heart"]').value = notes.heart || '';
      editForm.querySelector('[name="note_base"]').value = notes.base || '';

      const resetChk = editForm.querySelector('[name="reset_image"]');
      if (resetChk) resetChk.checked = false;

      if (editVarWrap) {
        editVarWrap.innerHTML = '';
        const vars = Array.isArray(p.variants) && p.variants.length ? p.variants : [{ volume_ml: 50, price_kes: 6500, compare_at_kes: '', stock_qty: 20 }];
        vars.forEach((v) => addVariantRow(editVarWrap, v.volume_ml || 50, v.price_kes, v.compare_at_kes || '', v.stock_qty));
      }
      editBackdrop.classList.add('is-open');
    });
  });
});
