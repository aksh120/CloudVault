(() => {
  'use strict';

  const container = document.getElementById('cv-file-container');
  if (!container) return;

  const mode = container.dataset.mode || 'files';
  let currentFolderId = container.dataset.folderId || '';
  let viewMode = localStorage.getItem('cv_view_mode') || 'grid';
  const selected = new Map(); // key: type:id -> {type, id}

  function updateBulkBar() {
    const bar = document.getElementById('cv-bulk-bar');
    const countEl = document.getElementById('cv-bulk-count');
    if (!bar) return;
    if (selected.size > 0) {
      bar.style.display = 'flex';
      if (countEl) countEl.textContent = `${selected.size} selected`;
    } else {
      bar.style.display = 'none';
    }
  }

  async function loadItems() {
    const search = document.getElementById('cv-search-input')?.value || '';
    const ext = document.getElementById('cv-ext-filter')?.value || '';
    const sortVal = document.getElementById('cv-sort-select')?.value || 'created_at:desc';
    const [sort, dir] = sortVal.split(':');

    const params = new URLSearchParams({
      folder_id: currentFolderId,
      trashed: mode === 'trash' ? '1' : '0',
      search,
      extension: ext,
      sort,
      dir,
    });

    try {
      const res = await window.CloudVault.api('/api/files.php?' + params.toString());
      renderBreadcrumbs(res.data.breadcrumbs || []);
      renderItems(res.data.folders || [], res.data.files || []);
    } catch (err) {
      window.CloudVault.toast(err.message, 'error');
    }
  }

  function renderBreadcrumbs(crumbs) {
    const el = document.getElementById('cv-breadcrumbs');
    if (!el) return;
    let html = `<a href="#" data-nav-folder="">My Files</a>`;
    for (const c of crumbs) {
      html += ` <span style="color:var(--text-muted);">/</span> <a href="#" data-nav-folder="${window.CloudVault.escapeHtml(c.id)}">${window.CloudVault.escapeHtml(c.name)}</a>`;
    }
    el.innerHTML = html;
    el.querySelectorAll('a[data-nav-folder]').forEach((a) => {
      a.onclick = (e) => {
        e.preventDefault();
        currentFolderId = a.dataset.navFolder || '';
        selected.clear();
        updateBulkBar();
        loadItems();
      };
    });
  }

  function renderItems(folders, files) {
    if (!folders.length && !files.length) {
      container.innerHTML = `<div class="glass-card empty-state"><h3>${mode === 'trash' ? 'Trash is empty' : 'No files or folders yet'}</h3><p>${mode === 'trash' ? 'Deleted items will appear here.' : 'Upload files or create a folder to get started.'}</p></div>`;
      return;
    }

    if (viewMode === 'list') {
      let rows = '';
      for (const f of folders) rows += renderRow('folder', f);
      for (const f of files) rows += renderRow('file', f);
      container.innerHTML = `<div class="glass-card table-wrap"><table class="table"><thead><tr><th style="width:36px;"></th><th>Name</th><th>Size</th><th>Modified</th><th>Actions</th></tr></thead><tbody>${rows}</tbody></table></div>`;
    } else {
      let cards = '';
      for (const f of folders) cards += renderCard('folder', f);
      for (const f of files) cards += renderCard('file', f);
      container.innerHTML = `<div class="file-grid">${cards}</div>`;
    }
    bindItemEvents();
  }

  function itemActionsHtml(type, item) {
    if (mode === 'trash') {
      return `
        <button class="btn btn-sm btn-ghost" data-act="restore" data-type="${type}" data-id="${item.id}">Restore</button>
        <button class="btn btn-sm btn-danger" data-act="purge" data-type="${type}" data-id="${item.id}">Delete</button>
      `;
    }
    if (type === 'folder') {
      return `
        <button class="btn btn-sm btn-ghost" data-act="rename" data-type="folder" data-id="${item.id}" data-name="${window.CloudVault.escapeHtml(item.name)}">Rename</button>
        <a class="btn btn-sm btn-ghost" href="/api/zip.php?folder_ids=${encodeURIComponent(item.id)}">ZIP</a>
        <button class="btn btn-sm btn-danger" data-act="trash" data-type="folder" data-id="${item.id}">Trash</button>
      `;
    }
    return `
      <a class="btn btn-sm btn-ghost" href="/preview.php?file=${encodeURIComponent(item.id)}">Preview</a>
      <button class="btn btn-sm btn-ghost" data-act="share" data-id="${item.id}" data-name="${window.CloudVault.escapeHtml(item.original_name)}">Share</button>
      <button class="btn btn-sm btn-ghost" data-act="rename" data-type="file" data-id="${item.id}" data-name="${window.CloudVault.escapeHtml(item.original_name)}">Rename</button>
      <button class="btn btn-sm btn-ghost" data-act="copy" data-type="file" data-id="${item.id}">Copy</button>
      <button class="btn btn-sm btn-danger" data-act="trash" data-type="file" data-id="${item.id}">Trash</button>
    `;
  }

  const folderIconSvg = '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>';

  function renderCard(type, item) {
    const key = `${type}:${item.id}`;
    const isSel = selected.has(key);
    const name = type === 'folder' ? item.name : item.original_name;
    const isImg = type === 'file' && ['jpg', 'jpeg', 'png', 'gif', 'webp'].includes((item.extension || '').toLowerCase());
    const thumb = type === 'folder'
      ? '<svg xmlns="http://www.w3.org/2000/svg" width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 20a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-7.9a2 2 0 0 1-1.69-.9L9.6 3.9A2 2 0 0 0 7.93 3H4a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2Z"/></svg>'
      : (isImg ? `<img src="/preview.php?file=${encodeURIComponent(item.id)}&raw=1" alt="">` : `<span class="mono-meta" style="font-weight:500;">${window.CloudVault.escapeHtml((item.extension || 'FILE').toUpperCase())}</span>`);

    return `
      <div class="file-card ${isSel ? 'selected' : ''}">
        <div style="display:flex;justify-content:space-between;align-items:center;">
          <input type="checkbox" class="cv-sel" data-type="${type}" data-id="${item.id}" ${isSel ? 'checked' : ''}>
          <span class="mono-meta" style="font-size:0.75rem;">${type === 'folder' ? 'Folder' : window.CloudVault.formatBytes(item.size)}</span>
        </div>
        <div class="file-thumb ${type === 'folder' ? 'cv-open-folder' : ''}" data-id="${item.id}" style="${type === 'folder' ? 'cursor:pointer;' : ''}">${thumb}</div>
        <div style="font-weight:500;font-size:0.875rem;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="${window.CloudVault.escapeHtml(name)}">${window.CloudVault.escapeHtml(name)}</div>
        <div style="display:flex;flex-wrap:wrap;gap:6px;">${itemActionsHtml(type, item)}</div>
      </div>
    `;
  }

  function renderRow(type, item) {
    const key = `${type}:${item.id}`;
    const isSel = selected.has(key);
    const name = type === 'folder' ? item.name : item.original_name;
    return `
      <tr>
        <td><input type="checkbox" class="cv-sel" data-type="${type}" data-id="${item.id}" ${isSel ? 'checked' : ''}></td>
        <td>${type === 'folder' ? `<a href="#" class="cv-open-folder" data-id="${item.id}" style="display:inline-flex;align-items:center;gap:8px;color:var(--text-primary);">${folderIconSvg}<span>${window.CloudVault.escapeHtml(name)}</span></a>` : window.CloudVault.escapeHtml(name)}</td>
        <td class="mono-meta">${type === 'folder' ? '--' : window.CloudVault.formatBytes(item.size)}</td>
        <td class="mono-meta">${window.CloudVault.escapeHtml((item.updated_at || '').slice(0, 10))}</td>
        <td><div style="display:flex;gap:6px;flex-wrap:wrap;">${itemActionsHtml(type, item)}</div></td>
      </tr>
    `;
  }

  function bindItemEvents() {
    container.querySelectorAll('.cv-sel').forEach((cb) => {
      cb.onchange = () => {
        const key = `${cb.dataset.type}:${cb.dataset.id}`;
        if (cb.checked) selected.set(key, { type: cb.dataset.type, id: cb.dataset.id });
        else selected.delete(key);
        updateBulkBar();
      };
    });
    container.querySelectorAll('.cv-open-folder').forEach((el) => {
      el.onclick = (e) => {
        e.preventDefault();
        if (mode === 'trash') return;
        currentFolderId = el.dataset.id;
        selected.clear();
        updateBulkBar();
        loadItems();
      };
    });
    container.querySelectorAll('[data-act]').forEach((btn) => {
      btn.onclick = async () => {
        const act = btn.dataset.act;
        const type = btn.dataset.type;
        const id = btn.dataset.id;
        if (act === 'rename') {
          const newName = prompt('Enter new name:', btn.dataset.name || '');
          if (!newName) return;
          try {
            await window.CloudVault.api('/api/rename.php', { method: 'POST', body: { type, id, name: newName } });
            window.CloudVault.toast('Renamed.', 'success');
            loadItems();
          } catch (e) { window.CloudVault.toast(e.message, 'error'); }
        } else if (act === 'copy') {
          try {
            await window.CloudVault.api('/api/copy.php', { method: 'POST', body: { type, id, target_folder_id: currentFolderId } });
            window.CloudVault.toast('Copied.', 'success');
            loadItems();
          } catch (e) { window.CloudVault.toast(e.message, 'error'); }
        } else if (act === 'trash') {
          try {
            await window.CloudVault.api('/api/delete.php', { method: 'POST', body: { type, id, permanent: false } });
            window.CloudVault.toast('Moved to Trash.', 'info');
            loadItems();
          } catch (e) { window.CloudVault.toast(e.message, 'error'); }
        } else if (act === 'restore') {
          try {
            await window.CloudVault.api('/api/restore.php', { method: 'POST', body: { type, id } });
            window.CloudVault.toast('Restored.', 'success');
            loadItems();
          } catch (e) { window.CloudVault.toast(e.message, 'error'); }
        } else if (act === 'purge') {
          const ok = await window.CloudVault.confirmDialog('Delete Permanently', 'This cannot be undone. Delete permanently?');
          if (!ok) return;
          try {
            await window.CloudVault.api('/api/delete.php', { method: 'POST', body: { type, id, permanent: true } });
            window.CloudVault.toast('Permanently deleted.', 'success');
            loadItems();
          } catch (e) { window.CloudVault.toast(e.message, 'error'); }
        } else if (act === 'share') {
          openShareModal(id, btn.dataset.name || 'File');
        }
      };
    });
  }

  function openShareModal(fileId, fileName) {
    const modal = window.CloudVault.openModal(`Share: ${fileName}`, `
      <form id="cv-share-form">
        <div class="field"><label>Custom Alias (optional)</label><input class="input" name="alias" placeholder="my-report"></div>
        <div class="field"><label>Password Protection (optional)</label><input class="input" name="password" type="password" placeholder="Leave blank for none"></div>
        <div class="field"><label>Expires In (hours, 0 = never)</label><input class="input" name="expires_hours" type="number" min="0" value="24"></div>
        <div class="field"><label><input type="checkbox" name="one_time" value="1"> One-time download link</label></div>
        <button class="btn btn-primary" type="submit" style="width:100%;">Create Share Link</button>
      </form>
      <div id="cv-share-result" style="margin-top:14px;"></div>
    `);
    modal.querySelector('#cv-share-form').onsubmit = async (e) => {
      e.preventDefault();
      const fd = new FormData(e.target);
      try {
        const res = await window.CloudVault.api('/api/share.php', {
          method: 'POST',
          body: {
            action: 'create',
            file_id: fileId,
            alias: fd.get('alias') || '',
            password: fd.get('password') || '',
            expires_hours: Number(fd.get('expires_hours') || 0),
            one_time: fd.get('one_time') === '1',
          },
        });
        const link = res.data.share;
        modal.querySelector('#cv-share-result').innerHTML = `
          <div class="alert alert-success">
            <div><strong>Share Link:</strong> <a href="${window.CloudVault.escapeHtml(link.share_url)}" target="_blank">${window.CloudVault.escapeHtml(link.share_url)}</a></div>
            <div style="margin-top:8px;">${link.qr_svg || ''}</div>
          </div>
        `;
      } catch (err) {
        window.CloudVault.toast(err.message, 'error');
      }
    };
  }

  if (window.CloudVaultUploader && document.getElementById('cv-drop-zone')) {
    window.CloudVaultUploader.create({
      dropZoneId: 'cv-drop-zone',
      fileInputId: 'cv-file-input',
      queueListId: 'cv-upload-queue',
      getExtraParams: () => ({ folder_id: currentFolderId }),
      onUploaded: () => loadItems(),
    });
  }

  document.getElementById('cv-new-folder-btn')?.addEventListener('click', async () => {
    const name = prompt('Folder name:');
    if (!name) return;
    try {
      await window.CloudVault.api('/api/folders.php', { method: 'POST', body: { name, parent_id: currentFolderId } });
      window.CloudVault.toast('Folder created.', 'success');
      loadItems();
    } catch (e) { window.CloudVault.toast(e.message, 'error'); }
  });

  document.getElementById('cv-view-toggle')?.addEventListener('click', () => {
    viewMode = viewMode === 'grid' ? 'list' : 'grid';
    localStorage.setItem('cv_view_mode', viewMode);
    loadItems();
  });

  document.getElementById('cv-search-input')?.addEventListener('input', loadItems);
  document.getElementById('cv-ext-filter')?.addEventListener('input', loadItems);
  document.getElementById('cv-sort-select')?.addEventListener('change', loadItems);

  document.getElementById('cv-bulk-clear')?.addEventListener('click', () => { selected.clear(); updateBulkBar(); loadItems(); });
  document.getElementById('cv-bulk-delete')?.addEventListener('click', async () => {
    await window.CloudVault.api('/api/delete.php', { method: 'POST', body: { items: Array.from(selected.values()), permanent: false } });
    selected.clear(); updateBulkBar(); loadItems();
  });
  document.getElementById('cv-bulk-restore')?.addEventListener('click', async () => {
    await window.CloudVault.api('/api/restore.php', { method: 'POST', body: { items: Array.from(selected.values()) } });
    selected.clear(); updateBulkBar(); loadItems();
  });
  document.getElementById('cv-bulk-purge')?.addEventListener('click', async () => {
    if (!await window.CloudVault.confirmDialog('Delete Permanently', 'Delete all selected items permanently?')) return;
    await window.CloudVault.api('/api/delete.php', { method: 'POST', body: { items: Array.from(selected.values()), permanent: true } });
    selected.clear(); updateBulkBar(); loadItems();
  });
  document.getElementById('cv-bulk-zip')?.addEventListener('click', () => {
    const fileIds = [];
    const folderIds = [];
    for (const item of selected.values()) {
      if (item.type === 'folder') folderIds.push(item.id);
      else fileIds.push(item.id);
    }
    window.location.href = `/api/zip.php?file_ids=${encodeURIComponent(fileIds.join(','))}&folder_ids=${encodeURIComponent(folderIds.join(','))}`;
  });

  loadItems();
})();
