(() => {
  const MAX_BYTES = 2 * 1024 * 1024;
  const ALLOWED_EXT = ['png', 'webp', 'gif', 'webm'];

  const drop = document.getElementById('drop');
  const fileInput = document.getElementById('file');
  const browseBtn = document.getElementById('browse');
  const results = document.getElementById('results');

  // Prevent the browser from navigating away when files are dropped outside the zone.
  ['dragenter', 'dragover', 'drop'].forEach(evt => {
    window.addEventListener(evt, e => e.preventDefault());
  });

  drop.addEventListener('click', () => fileInput.click());
  drop.addEventListener('keydown', e => {
    if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); fileInput.click(); }
  });
  browseBtn.addEventListener('click', e => { e.stopPropagation(); fileInput.click(); });

  drop.addEventListener('dragover', e => {
    e.preventDefault();
    drop.classList.add('drag');
  });
  drop.addEventListener('dragleave', () => drop.classList.remove('drag'));
  drop.addEventListener('drop', e => {
    e.preventDefault();
    drop.classList.remove('drag');
    if (e.dataTransfer?.files?.length) handleFiles(e.dataTransfer.files);
  });
  fileInput.addEventListener('change', () => {
    if (fileInput.files?.length) handleFiles(fileInput.files);
    fileInput.value = '';
  });

  function handleFiles(list) {
    for (const f of list) uploadOne(f);
  }

  function extOf(name) {
    const i = name.lastIndexOf('.');
    return i >= 0 ? name.slice(i + 1).toLowerCase() : '';
  }

  function makeRow(file) {
    const li = document.createElement('li');
    li.className = 'result';

    const thumb = document.createElement('div');
    thumb.className = 'thumb';
    const ext = extOf(file.name);
    if (['png', 'webp', 'gif'].includes(ext)) {
      const img = document.createElement('img');
      img.src = URL.createObjectURL(file);
      img.onload = () => URL.revokeObjectURL(img.src);
      thumb.appendChild(img);
    } else {
      thumb.textContent = ext.toUpperCase() || 'FILE';
    }

    const meta = document.createElement('div');
    meta.className = 'meta';
    const fname = document.createElement('span');
    fname.className = 'fname';
    fname.textContent = file.name;
    const urlEl = document.createElement('span');
    urlEl.className = 'url';
    urlEl.textContent = 'uploading…';
    const bar = document.createElement('div');
    bar.className = 'bar';
    const barFill = document.createElement('span');
    bar.appendChild(barFill);
    meta.append(fname, urlEl, bar);

    const actions = document.createElement('div');
    actions.className = 'actions';

    li.append(thumb, meta, actions);
    results.prepend(li);
    return { li, urlEl, barFill, actions };
  }

  function renderError(row, message) {
    row.li.classList.add('err');
    row.urlEl.className = 'status-err';
    row.urlEl.textContent = message;
    row.barFill.style.width = '100%';
    row.barFill.style.background = 'var(--err)';
  }

  function renderSuccess(row, url) {
    row.urlEl.className = 'url';
    row.urlEl.textContent = url;
    row.barFill.style.width = '100%';

    const copyBtn = document.createElement('button');
    copyBtn.className = 'btn primary';
    copyBtn.type = 'button';
    copyBtn.textContent = 'Copy';
    copyBtn.addEventListener('click', async () => {
      try {
        await navigator.clipboard.writeText(url);
        copyBtn.textContent = 'Copied!';
        setTimeout(() => (copyBtn.textContent = 'Copy'), 1200);
      } catch {
        copyBtn.textContent = 'Err';
      }
    });

    const openLink = document.createElement('a');
    openLink.className = 'btn';
    openLink.href = url;
    openLink.target = '_blank';
    openLink.rel = 'noopener';
    openLink.textContent = 'Open';

    row.actions.append(copyBtn, openLink);
  }

  function uploadOne(file) {
    const row = makeRow(file);

    const ext = extOf(file.name);
    if (!ALLOWED_EXT.includes(ext)) {
      renderError(row, `Unsupported type .${ext || '?'}`);
      return;
    }
    if (file.size > MAX_BYTES) {
      renderError(row, `Too large (${(file.size / 1048576).toFixed(2)} MB, max 2 MB)`);
      return;
    }

    const xhr = new XMLHttpRequest();
    xhr.open('POST', 'upload.php');
    xhr.responseType = 'json';

    xhr.upload.addEventListener('progress', e => {
      if (e.lengthComputable) {
        row.barFill.style.width = ((e.loaded / e.total) * 100).toFixed(1) + '%';
      }
    });

    xhr.addEventListener('load', () => {
      const body = xhr.response;
      if (xhr.status >= 200 && xhr.status < 300 && body && body.ok) {
        renderSuccess(row, body.url);
      } else {
        renderError(row, (body && body.error) || `Upload failed (${xhr.status})`);
      }
    });
    xhr.addEventListener('error', () => renderError(row, 'Network error'));
    xhr.addEventListener('abort', () => renderError(row, 'Upload aborted'));

    const fd = new FormData();
    fd.append('file', file, file.name);
    xhr.send(fd);
  }
})();
