// Upload queue and the floating progress panel.
import { api, csrf, refreshToken } from './api.js';
import { compress } from './compress.js';

const CONCURRENCY = 3;
const items = [];
const listeners = [];
let running = 0;
let compressing = Promise.resolve(); // one photo at a time is decoded, to spare phone memory

export const onUploadChange = (fn) => listeners.push(fn);
const busy = (i) => ['queued', 'compressing', 'uploading'].includes(i.status);

const panel = document.createElement('section');
panel.className = 'uploads';
panel.hidden = true;
panel.setAttribute('aria-label', 'Upload progress');
panel.innerHTML = `
  <header>
    <strong class="uploads-count" role="status"></strong>
    <button type="button" class="uploads-min" aria-label="Minimize" aria-expanded="true"><i class="ri-subtract-line"></i></button>
    <button type="button" class="uploads-close" aria-label="Close"><i class="ri-close-line"></i></button>
  </header>
  <ul></ul>`;
document.body.append(panel);
const listEl = panel.querySelector('ul');
const countEl = panel.querySelector('.uploads-count');
const closeEl = panel.querySelector('.uploads-close');
const minEl = panel.querySelector('.uploads-min');

minEl.addEventListener('click', () => {
  const min = panel.classList.toggle('is-min');
  minEl.setAttribute('aria-expanded', String(!min));
  minEl.setAttribute('aria-label', min ? 'Expand' : 'Minimize');
  minEl.innerHTML = `<i class="${min ? 'ri-arrow-up-s-line' : 'ri-subtract-line'}"></i>`;
});
closeEl.addEventListener('click', () => {
  items.splice(0).forEach((i) => i.row.remove());
  panel.hidden = true;
});

window.addEventListener('beforeunload', (event) => {
  if (items.some(busy)) {
    event.preventDefault();
    event.returnValue = '';
  }
});

const newToken = () => ([1e7] + -1e3 + -4e3 + -8e3 + -1e11).replace(/[018]/g, (c) =>
  (c ^ (crypto.getRandomValues(new Uint8Array(1))[0] & (15 >> (c / 4)))).toString(16));

function summary() {
  const counted = items.filter((i) => i.status !== 'cancelled');
  const done = counted.filter((i) => i.status === 'done').length;
  const failed = counted.filter((i) => i.status === 'failed').length;
  countEl.textContent = `${done} of ${counted.length} uploaded${failed ? `, ${failed} failed` : ''}`;
  closeEl.hidden = items.some(busy);
}

function update(item, status, note = '') {
  item.status = status;
  item.row.dataset.status = status;
  const label = status[0].toUpperCase() + status.slice(1);
  item.row.querySelector('.up-status').textContent = note ? `${label}: ${note}` : label;
  item.row.querySelector('.up-cancel').hidden = !busy(item);
  item.row.querySelector('.up-retry').hidden = !['failed', 'cancelled'].includes(status);
  if (status === 'done') progress(item, 1);
  if (status === 'queued' || status === 'cancelled') progress(item, 0);
  summary();
  listeners.forEach((fn) => fn(item));
}

const progress = (item, part) => { item.row.querySelector('progress').value = part; };

export function addUploads(albumId, files) {
  for (const { file, preview } of files) {
    const item = { albumId, file, token: newToken(), status: 'queued', run: 0, xhr: null };
    item.row = document.createElement('li');
    item.row.innerHTML = `
      <img alt="">
      <div class="up-info">
        <span class="up-name"></span>
        <progress max="1" value="0"></progress>
        <span class="up-status"></span>
      </div>
      <button type="button" class="up-cancel" aria-label="Cancel upload"><i class="ri-close-line"></i></button>
      <button type="button" class="up-retry" aria-label="Retry upload"><i class="ri-refresh-line"></i></button>`;
    item.row.querySelector('img').src = preview;
    item.row.querySelector('img').onerror = (e) => { e.target.style.visibility = 'hidden'; }; // HEIC has no preview
    item.row.querySelector('.up-name').textContent = file.name;
    item.row.querySelector('.up-cancel').addEventListener('click', () => cancel(item));
    item.row.querySelector('.up-retry').addEventListener('click', () => retry(item));
    listEl.append(item.row);
    items.push(item);
    update(item, 'queued');
  }
  panel.hidden = false;
  pump();
}

function cancel(item) {
  const wasSending = item.status === 'uploading';
  item.run++; // anything still working on the old attempt will stop
  item.xhr?.abort();
  update(item, 'cancelled');
  // The server may already have the file, so ask it to throw it away.
  if (wasSending) api({ action: 'cancel_upload', token: item.token }).catch(() => {});
}

function retry(item) {
  // A cancelled token is blocked on the server, so a cancelled file needs a new one.
  if (item.status === 'cancelled') item.token = newToken();
  update(item, 'queued');
  pump();
}

function pump() {
  while (running < CONCURRENCY) {
    const item = items.find((i) => i.status === 'queued' && !i.active);
    if (!item) return;
    item.active = true;
    running++;
    process(item).finally(() => {
      item.active = false;
      running--;
      pump();
    });
  }
}

async function process(item) {
  const run = ++item.run;
  const stale = () => item.run !== run;
  try {
    const turn = compressing.then(async () => {
      if (stale()) return null;
      update(item, 'compressing');
      return compress(item.file);
    });
    compressing = turn.catch(() => {});
    const result = await turn;
    if (!result || stale()) return;

    update(item, 'uploading');
    await send(item, result);
    if (stale()) return;
    update(item, 'done', result.overTarget ? `${Math.round(result.photo.size / 1024)} KB, kept above 100 KB for clarity` : '');
  } catch (error) {
    if (!stale()) update(item, 'failed', error.message);
  }
}

function send(item, result, retried = false) {
  return new Promise((resolve, reject) => {
    const body = new FormData();
    body.append('action', 'add_photo');
    body.append('album_id', item.albumId);
    body.append('token', item.token);
    body.append('photo', result.photo, 'photo.webp');
    body.append('thumb', result.thumb, 'thumb.webp');

    const xhr = (item.xhr = new XMLHttpRequest());
    xhr.open('POST', 'api/gallery-admin.php');
    xhr.setRequestHeader('X-CSRF-Token', csrf());
    xhr.timeout = 120000;
    xhr.upload.onprogress = (e) => { if (e.lengthComputable) progress(item, (e.loaded / e.total) * 0.95); };
    xhr.onload = async () => {
      if (xhr.status === 200) return resolve();
      if (xhr.status === 403 && !retried) {
        await refreshToken().catch(() => {});
        return send(item, result, true).then(resolve, reject);
      }
      let message = 'The server could not save this photo.';
      if (xhr.status === 401) message = 'Session ended. Log in again in a new tab, then retry.';
      else try { message = JSON.parse(xhr.responseText).error || message; } catch { /* not JSON */ }
      reject(new Error(message));
    };
    xhr.onerror = xhr.ontimeout = () => reject(new Error('Network problem.'));
    xhr.onabort = () => reject(new Error('Cancelled.'));
    xhr.send(body);
  });
}
