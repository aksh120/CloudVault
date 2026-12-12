(() => {
  'use strict';

  document.addEventListener('DOMContentLoaded', () => {
    const presetEl = document.getElementById('cv-temp-expiry');
    const customWrap = document.getElementById('cv-custom-exp-wrap');
    const customEl = document.getElementById('cv-temp-custom');
    if (!presetEl) return;

    presetEl.addEventListener('change', () => {
      if (customWrap) {
        customWrap.style.display = presetEl.value === 'custom' ? 'block' : 'none';
      }
    });

    if (window.CloudVaultUploader) {
      window.CloudVaultUploader.create({
        dropZoneId: 'cv-temp-drop',
        fileInputId: 'cv-temp-input',
        queueListId: 'cv-temp-queue',
        getExtraParams: () => ({
          is_temporary: '1',
          expires_in_hours: presetEl.value === 'custom' ? '' : presetEl.value,
          custom_expires_at: presetEl.value === 'custom' && customEl ? customEl.value : '',
        }),
        onUploaded: () => window.location.reload(),
      });
    }

    function updateCountdowns() {
      const now = Date.now();
      document.querySelectorAll('.cv-countdown').forEach((el) => {
        const target = Date.parse(el.dataset.expires || '');
        const diff = Math.max(0, Math.floor((target - now) / 1000));
        if (diff <= 0) {
          el.textContent = 'Expired';
          return;
        }
        const d = Math.floor(diff / 86400);
        const h = Math.floor((diff % 86400) / 3600);
        const m = Math.floor((diff % 3600) / 60);
        const s = diff % 60;
        el.textContent = (d > 0 ? d + 'd ' : '') + `${h}h ${m}m ${s}s`;
      });
    }
    updateCountdowns();
    setInterval(updateCountdowns, 1000);

    document.querySelectorAll('.cv-temp-share').forEach((btn) => {
      btn.addEventListener('click', async () => {
        try {
          const res = await window.CloudVault.api('/api/share', {
            method: 'POST',
            body: { action: 'create', file_id: btn.dataset.id, one_time: btn.dataset.oneTime === '1', expires_hours: 24 },
          });
          const modal = window.CloudVault.openModal('Temporary share link', `<p style="color:var(--text-secondary);margin:0 0 8px;">Share URL</p><input id="cv-temp-share-url" class="input" value="${window.CloudVault.escapeHtml(res.data.share.share_url)}" readonly>`);
          const urlInput = modal.querySelector('#cv-temp-share-url');
          if (urlInput) urlInput.addEventListener('click', () => urlInput.select());
        } catch (e) { window.CloudVault.toast(e.message, 'error'); }
      });
    });

    document.querySelectorAll('.cv-temp-del').forEach((btn) => {
      btn.addEventListener('click', async () => {
        try {
          await window.CloudVault.api('/api/delete', { method: 'POST', body: { type: 'file', id: btn.dataset.id, permanent: true } });
          window.location.reload();
        } catch (e) { window.CloudVault.toast(e.message, 'error'); }
      });
    });
  });
})();
