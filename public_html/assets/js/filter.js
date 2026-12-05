// WanaAsili Floating Filter Bar & Multi-Facet Perfume Filter
document.addEventListener('DOMContentLoaded', () => {
  const toggleBtn = document.querySelector('[data-filter-toggle]');
  const popover = document.querySelector('[data-filter-popover]');
  const clearBtn = document.querySelector('[data-filter-clear]');
  const form = document.querySelector('[data-filter-form]');

  if (toggleBtn && popover) {
    toggleBtn.addEventListener('click', () => {
      const open = popover.classList.toggle('is-open');
      toggleBtn.textContent = open ? 'Close' : 'Filter';
      toggleBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
    });
  }

  if (form) {
    form.querySelectorAll('input[type="checkbox"], input[type="radio"]').forEach((inp) => {
      inp.addEventListener('change', () => form.submit());
    });
  }

  if (clearBtn) {
    clearBtn.addEventListener('click', () => {
      window.location.href = '/shop';
    });
  }
});
