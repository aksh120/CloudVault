window.CloudVaultUploader = (() => {
  'use strict';

  function create(options) {
    const dropZone = document.getElementById(options.dropZoneId);
    const fileInput = document.getElementById(options.fileInputId);
    const queueList = document.getElementById(options.queueListId);
    const maxConcurrent = options.maxConcurrent || 2;

    const queue = [];
    let activeCount = 0;

    function formatSpeed(bps) {
      if (!bps || bps <= 0) return '0 B/s';
      return window.CloudVault.formatBytes(bps) + '/s';
    }

    function formatEta(seconds) {
      if (!isFinite(seconds) || seconds <= 0) return '--';
      const s = Math.ceil(seconds);
      const m = Math.floor(s / 60);
      const rem = s % 60;
      return m > 0 ? `${m}m ${rem}s` : `${rem}s`;
    }

    function enqueueFiles(files) {
      for (const file of files) {
        const item = {
          id: Math.random().toString(36).slice(2, 10),
          file,
          status: 'queued',
          xhr: null,
          el: null,
        };
        renderItem(item);
        queue.push(item);
      }
      pump();
    }

    function renderItem(item) {
      if (!queueList) return;
      const el = document.createElement('div');
      el.className = 'glass-card';
      el.style.padding = '12px 14px';
      el.style.marginBottom = '8px';
      el.innerHTML = `
        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:6px;">
          <strong style="font-size:0.88rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">${window.CloudVault.escapeHtml(item.file.name)}</strong>
          <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
            <span class="badge" data-status>Queued</span>
            <button type="button" class="btn btn-sm btn-ghost" data-action="cancel">Cancel</button>
          </div>
        </div>
        <div class="progress-track"><div class="progress-fill" data-bar style="width:0%;"></div></div>
        <div style="display:flex;justify-content:space-between;font-size:0.78rem;color:var(--text-muted);margin-top:6px;">
          <span data-size>${window.CloudVault.formatBytes(item.file.size)}</span>
          <span data-meta>Waiting...</span>
        </div>
      `;
      el.querySelector('[data-action="cancel"]').onclick = () => {
        if (item.xhr) {
          item.xhr.abort();
        } else if (item.status === 'queued') {
          item.status = 'cancelled';
          updateStatus(item, 'Cancelled', 'badge-warning');
        }
      };
      item.el = el;
      queueList.prepend(el);
    }

    function updateStatus(item, text, badgeClass = '') {
      if (!item.el) return;
      const b = item.el.querySelector('[data-status]');
      b.textContent = text;
      b.className = 'badge ' + badgeClass;
    }

    function pump() {
      while (activeCount < maxConcurrent) {
        const next = queue.find((q) => q.status === 'queued');
        if (!next) break;
        startUpload(next);
      }
    }

    function startUpload(item) {
      item.status = 'uploading';
      activeCount++;
      updateStatus(item, 'Uploading');

      const formData = new FormData();
      formData.append('file', item.file);
      formData.append('csrf_token', window.CloudVault.getCsrf());
      if (typeof options.getExtraParams === 'function') {
        const extras = options.getExtraParams();
        for (const [k, v] of Object.entries(extras)) {
          if (v !== null && v !== undefined && v !== '') {
            formData.append(k, String(v));
          }
        }
      }

      const xhr = new XMLHttpRequest();
      item.xhr = xhr;
      const startedAt = Date.now();

      xhr.upload.addEventListener('progress', (e) => {
        if (!e.lengthComputable || !item.el) return;
        const pct = Math.round((e.loaded / e.total) * 100);
        item.el.querySelector('[data-bar]').style.width = pct + '%';
        const elapsed = (Date.now() - startedAt) / 1000;
        const bps = elapsed > 0 ? e.loaded / elapsed : 0;
        const eta = bps > 0 ? (e.total - e.loaded) / bps : 0;
        item.el.querySelector('[data-meta]').textContent = `${pct}% • ${formatSpeed(bps)} • ETA ${formatEta(eta)}`;
      });

      xhr.addEventListener('load', () => {
        activeCount--;
        item.xhr = null;
        let res = {};
        try { res = JSON.parse(xhr.responseText); } catch (_) {}
        if (xhr.status >= 200 && xhr.status < 300 && res.success) {
          item.status = 'done';
          if (item.el) {
            item.el.querySelector('[data-bar]').style.width = '100%';
            item.el.querySelector('[data-meta]').textContent = 'Completed';
            item.el.querySelector('[data-action="cancel"]').remove();
          }
          updateStatus(item, 'Done', 'badge-success');
          if (typeof options.onUploaded === 'function') options.onUploaded(res.data);
        } else {
          markFailed(item, res.message || `Error ${xhr.status}`);
        }
        pump();
      });

      xhr.addEventListener('error', () => {
        activeCount--;
        item.xhr = null;
        markFailed(item, 'Network error');
        pump();
      });

      xhr.addEventListener('abort', () => {
        activeCount--;
        item.xhr = null;
        item.status = 'cancelled';
        updateStatus(item, 'Cancelled', 'badge-warning');
        pump();
      });

      xhr.open('POST', '/api/upload.php', true);
      xhr.setRequestHeader('X-CSRF-Token', window.CloudVault.getCsrf());
      xhr.send(formData);
    }

    function markFailed(item, msg) {
      item.status = 'failed';
      updateStatus(item, 'Failed', 'badge-danger');
      if (!item.el) return;
      item.el.querySelector('[data-meta]').textContent = msg;
      const btn = item.el.querySelector('[data-action="cancel"]');
      if (btn) {
        btn.textContent = 'Retry';
        btn.onclick = () => {
          item.status = 'queued';
          updateStatus(item, 'Queued');
          item.el.querySelector('[data-bar]').style.width = '0%';
          btn.textContent = 'Cancel';
          btn.onclick = () => { if (item.xhr) item.xhr.abort(); };
          pump();
        };
      }
    }

    if (fileInput) {
      fileInput.addEventListener('change', (e) => {
        if (e.target.files && e.target.files.length) {
          enqueueFiles(e.target.files);
          fileInput.value = '';
        }
      });
    }

    if (dropZone) {
      ['dragenter', 'dragover'].forEach((evt) => {
        dropZone.addEventListener(evt, (e) => {
          e.preventDefault();
          dropZone.style.borderColor = 'var(--accent-primary)';
        });
      });
      ['dragleave', 'drop'].forEach((evt) => {
        dropZone.addEventListener(evt, (e) => {
          e.preventDefault();
          dropZone.style.borderColor = '';
        });
      });
      dropZone.addEventListener('drop', (e) => {
        if (e.dataTransfer && e.dataTransfer.files.length) {
          enqueueFiles(e.dataTransfer.files);
        }
      });
    }

    return { enqueueFiles };
  }

  return { create };
})();
