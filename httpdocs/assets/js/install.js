(() => {
  'use strict';

  function syncLogoMode() {
    const customBox = document.getElementById('cv-custom-logos');
    const selected = document.querySelector('input[name="logo_mode"]:checked');
    if (!customBox || !selected) return;
    customBox.style.display = selected.value === 'custom' ? 'grid' : 'none';
  }

  document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('input[name="logo_mode"]').forEach((radio) => {
      radio.addEventListener('change', syncLogoMode);
    });
    syncLogoMode();
  });
})();
