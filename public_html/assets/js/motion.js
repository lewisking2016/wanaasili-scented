// WanaAsili Motion & Lenis Smooth Scroll
document.addEventListener('DOMContentLoaded', () => {
  const prefersReduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  // 1. Lenis Smooth Scroll (matches arum.framer.wiki)
  if (!prefersReduced && typeof window.Lenis === 'function') {
    const lenis = new window.Lenis({
      duration: 1.15,
      smoothWheel: true,
      wheelMultiplier: 0.95,
    });
    function raf(time) {
      lenis.raf(time);
      requestAnimationFrame(raf);
    }
    requestAnimationFrame(raf);
  }

  // 2. Sticky Header Transparency Transition (Home hero -> Solid on scroll)
  const header = document.querySelector('.site-header.is-transparent');
  if (header) {
    const syncHeader = () => {
      header.classList.toggle('is-scrolled', window.scrollY > 36);
    };
    syncHeader();
    window.addEventListener('scroll', syncHeader, { passive: true });
  }

  // 3. LineMaskSplit & Editorial Scroll Reveals
  const revealEls = document.querySelectorAll('.line-mask, .reveal-up');
  if (prefersReduced || !('IntersectionObserver' in window)) {
    revealEls.forEach((el) => el.classList.add('is-visible'));
  } else {
    const io = new IntersectionObserver(
      (entries) => {
        entries.forEach((entry) => {
          if (entry.isIntersecting) {
            entry.target.classList.add('is-visible');
            io.unobserve(entry.target);
          }
        });
      },
      { threshold: 0.12, rootMargin: '0px 0px -24px 0px' }
    );
    revealEls.forEach((el) => io.observe(el));
  }

  // 4. Mobile Menu Drawer
  const menuBtn = document.querySelector('[data-mobile-menu-open]');
  const closeBtn = document.querySelector('[data-mobile-menu-close]');
  const drawer = document.querySelector('[data-mobile-drawer]');
  if (menuBtn && drawer) {
    menuBtn.addEventListener('click', () => drawer.classList.add('is-open'));
  }
  if (closeBtn && drawer) {
    closeBtn.addEventListener('click', () => drawer.classList.remove('is-open'));
  }

  // 5. Dual Currency Toggle (KES / USD)
  document.querySelectorAll('[data-currency-select]').forEach((sel) => {
    sel.addEventListener('change', (e) => {
      const val = e.target.value;
      document.cookie = `wa_currency=${encodeURIComponent(val)}; path=/; max-age=${86400 * 90}; SameSite=Lax`;
      window.location.reload();
    });
  });
});

// Toast helper & Newsletter subscription
window.WanaToast = function (msg) {
  const el = document.querySelector('[data-toast]');
  if (!el) return;
  el.textContent = msg;
  el.classList.add('is-visible');
  clearTimeout(window.__WA_TOAST_T);
  window.__WA_TOAST_T = setTimeout(() => el.classList.remove('is-visible'), 2600);
};

document.addEventListener('DOMContentLoaded', () => {
  const nlForm = document.querySelector('[data-newsletter-form]');
  if (nlForm) {
    nlForm.addEventListener('submit', async (e) => {
      e.preventDefault();
      const emailInput = nlForm.querySelector('input[name="email"]');
      const email = emailInput ? emailInput.value.trim() : '';
      if (!email) return;
      try {
        const res = await fetch('/api/newsletter.php', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-Token': window.__WA_CSRF__ || '',
          },
          body: JSON.stringify({ email }),
        });
        const data = await res.json();
        window.WanaToast(data.ok ? (data.message || 'Subscribed.') : (data.error || 'Try again.'));
        if (data.ok && emailInput) emailInput.value = '';
      } catch {
        window.WanaToast('Unable to subscribe right now.');
      }
    });
  }
});

// Password show/hide toggle
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-password-toggle]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const inp = document.getElementById(btn.dataset.passwordToggle);
      if (!inp) return;
      const showing = inp.type === 'text';
      inp.type = showing ? 'password' : 'text';
      btn.textContent = showing ? 'Show' : 'Hide';
      btn.setAttribute('aria-pressed', showing ? 'false' : 'true');
      btn.setAttribute('aria-label', showing ? 'Show password' : 'Hide password');
    });
  });
});
