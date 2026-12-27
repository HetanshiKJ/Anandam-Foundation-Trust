// Drag-and-drop or choose photos, preview them and remove any before uploading.
import { ACCEPT, MAX_INPUT_BYTES, sniff } from './compress.js';

export function createPicker(root) {
  let files = [];
  root.innerHTML = `
    <p class="picker-title"></p>
    <label class="dropzone">
      <i class="ri-upload-cloud-2-line"></i>
      <span>Drag photos here or <u>choose files</u></span>
      <small>JPG, PNG, WebP or HEIC, up to 50 MB each</small>
      <input type="file" multiple accept="${ACCEPT}" class="visually-hidden">
    </label>
    <p class="picker-note muted" role="status"></p>
    <ul class="previews"></ul>`;
  root.querySelector('.picker-title').textContent = root.dataset.label;
  const zone = root.querySelector('.dropzone');
  const input = root.querySelector('input');
  const note = root.querySelector('.picker-note');
  const list = root.querySelector('.previews');

  async function add(chosen) {
    const rejected = [];
    for (const file of chosen) {
      if (file.size > MAX_INPUT_BYTES || !(await sniff(file))) {
        rejected.push(file.name);
        continue;
      }
      const entry = { file, preview: URL.createObjectURL(file) };
      files.push(entry);

      const li = document.createElement('li');
      li.innerHTML = '<img alt=""><span></span><button type="button"><i class="ri-close-line"></i></button>';
      const img = li.querySelector('img');
      img.onerror = () => li.classList.add('no-preview');
      img.src = entry.preview;
      li.querySelector('span').textContent = file.name;
      const remove = li.querySelector('button');
      remove.setAttribute('aria-label', `Remove ${file.name}`);
      remove.addEventListener('click', () => {
        files = files.filter((f) => f !== entry);
        URL.revokeObjectURL(entry.preview);
        li.remove();
        count(rejected);
      });
      list.append(li);
    }
    count(rejected);
  }

  function count(rejected) {
    const parts = [];
    if (files.length) parts.push(`${files.length} selected`);
    if (rejected.length) parts.push(`Skipped (wrong type or too large): ${rejected.join(', ')}`);
    note.textContent = parts.join('. ');
  }

  input.addEventListener('change', () => {
    add([...input.files]);
    input.value = '';
  });
  // Stops the browser opening a photo that is dropped just outside the box.
  for (const type of ['dragover', 'drop']) window.addEventListener(type, (e) => e.preventDefault());
  zone.addEventListener('dragover', () => zone.classList.add('is-over'));
  zone.addEventListener('dragleave', () => zone.classList.remove('is-over'));
  zone.addEventListener('drop', (e) => {
    zone.classList.remove('is-over');
    add([...e.dataTransfer.files]);
  });

  return {
    /** Hands the chosen files to the uploader and empties the picker. */
    take() {
      const taken = files;
      files = [];
      list.replaceChildren();
      note.textContent = '';
      return taken;
    },
    get length() { return files.length; },
  };
}
