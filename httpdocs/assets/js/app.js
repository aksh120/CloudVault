window.CloudVault = (() => {
  'use strict';

  function getCsrf() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
  }

  function escapeHtml(str) {
    const div = document.createElement('div');
    div.textContent = String(str ?? '');
    return div.innerHTML;
  }

  function formatBytes(bytes) {
    bytes = Number(bytes || 0);
    if (bytes < 1024) return bytes + ' B';
    const units = ['KiB', 'MiB', 'GiB', 'TiB'];
    let i = -1;
    do {
      bytes /= 1024;
      i++;
    } while (bytes >= 1024 && i < units.length - 1);
    return bytes.toFixed(2) + ' ' + units[i];
  }

  function toast(message, type = 'info', duration = 3800) {
    let stack = document.getElementById('cv-toast-stack');
    if (!stack) {
      stack = document.createElement('div');
      stack.id = 'cv-toast-stack';
      stack.className = 'toast-stack';
      document.body.appendChild(stack);
    }
    const el = document.createElement('div');
    el.className = `toast toast-${type}`;
    el.innerHTML = `<span>${escapeHtml(message)}</span>`;
    const closeBtn = document.createElement('button');
    closeBtn.className = 'btn btn-sm btn-ghost';
    closeBtn.textContent = '×';
    closeBtn.onclick = () => el.remove();
    el.appendChild(closeBtn);
    stack.appendChild(el);
    if (duration > 0) {
      setTimeout(() => el.remove(), duration);
    }
  }

  async function api(url, options = {}) {
    const headers = Object.assign({
      'X-CSRF-Token': getCsrf(),
      'Accept': 'application/json',
    }, options.headers || {});

    if (options.body && !(options.body instanceof FormData) && typeof options.body === 'object') {
      headers['Content-Type'] = 'application/json';
      options.body = JSON.stringify(options.body);
    }

    const res = await fetch(url, Object.assign({}, options, { headers, credentials: 'same-origin' }));
    const data = await res.json().catch(() => ({ success: false, message: 'Invalid server response' }));
    if (!res.ok || !data.success) {
      throw new Error(data.message || `Request failed (${res.status})`);
    }
    return data;
  }

  function openModal(title, htmlContent) {
    let backdrop = document.getElementById('cv-modal-backdrop');
    if (!backdrop) {
      backdrop = document.createElement('div');
      backdrop.id = 'cv-modal-backdrop';
      backdrop.className = 'modal-backdrop';
      backdrop.innerHTML = `
        <div class="modal-dialog" role="dialog" aria-modal="true">
          <div class="modal-header">
            <h3 id="cv-modal-title"></h3>
            <button type="button" class="btn btn-icon" id="cv-modal-close" aria-label="Close">×</button>
          </div>
          <div id="cv-modal-body"></div>
        </div>
      `;
      document.body.appendChild(backdrop);
      backdrop.addEventListener('click', (e) => {
        if (e.target === backdrop) closeModal();
      });
      backdrop.querySelector('#cv-modal-close').addEventListener('click', closeModal);
    }
    backdrop.querySelector('#cv-modal-title').textContent = title;
    backdrop.querySelector('#cv-modal-body').innerHTML = htmlContent;
    backdrop.classList.add('open');
    return backdrop;
  }

  function closeModal() {
    const backdrop = document.getElementById('cv-modal-backdrop');
    if (backdrop) backdrop.classList.remove('open');
  }

  function confirmDialog(title, message) {
    return new Promise((resolve) => {
      const modal = openModal(title, `
        <p style="color:var(--text-secondary);margin:0 0 20px;">${escapeHtml(message)}</p>
        <div style="display:flex;justify-content:flex-end;gap:10px;">
          <button type="button" class="btn btn-ghost" id="cv-confirm-cancel">Cancel</button>
          <button type="button" class="btn btn-danger" id="cv-confirm-ok">Confirm</button>
        </div>
      `);
      modal.querySelector('#cv-confirm-cancel').onclick = () => { closeModal(); resolve(false); };
      modal.querySelector('#cv-confirm-ok').onclick = () => { closeModal(); resolve(true); };
    });
  }

  function initShell() {
    const sidebar = document.getElementById('cv-sidebar');
    const backdrop = document.getElementById('cv-mobile-backdrop');
    const toggleBtn = document.getElementById('cv-sidebar-toggle');
    if (toggleBtn && sidebar) {
      toggleBtn.addEventListener('click', () => {
        if (window.innerWidth <= 960) {
          sidebar.classList.toggle('open');
          if (backdrop) backdrop.classList.toggle('open');
        } else {
          sidebar.classList.toggle('collapsed');
          document.body.classList.toggle('sidebar-collapsed');
        }
      });
    }
    if (backdrop && sidebar) {
      backdrop.addEventListener('click', () => {
        sidebar.classList.remove('open');
        backdrop.classList.remove('open');
      });
    }

    const themeBtn = document.getElementById('cv-theme-toggle');
    if (themeBtn) {
      themeBtn.addEventListener('click', async () => {
        const html = document.documentElement;
        const next = html.getAttribute('data-theme') === 'light' ? 'dark' : 'light';
        html.setAttribute('data-theme', next);
        localStorage.setItem('cv_theme', next);
        try {
          await api('/api/profile', { method: 'POST', body: { action: 'theme', theme: next } });
        } catch (_) {}
      });
    }
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
      form.addEventListener('submit', (e) => {
        if (!window.confirm(form.getAttribute('data-confirm') || 'Are you sure?')) {
          e.preventDefault();
        }
      });
    });

    document.querySelectorAll('.cv-revoke-share').forEach((btn) => {
      btn.addEventListener('click', async () => {
        if (!await confirmDialog('Revoke link', 'Anyone with this link will immediately lose access.')) return;
        try {
          await api('/api/share', { method: 'POST', body: { action: 'revoke', share_id: btn.dataset.id } });
          window.location.reload();
        } catch (e) { toast(e.message, 'error'); }
      });
    });
  }

  document.addEventListener('DOMContentLoaded', initShell);

  return { api, toast, openModal, closeModal, confirmDialog, escapeHtml, formatBytes, getCsrf };
})();
