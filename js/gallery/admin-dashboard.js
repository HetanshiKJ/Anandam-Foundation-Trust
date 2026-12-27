import { api } from './api.js';
import { createPicker } from './picker.js';
import { addUploads, onUploadChange } from './uploader.js';

const form = document.getElementById('create-album');
const picker = createPicker(document.getElementById('picker'));
const message = form.querySelector('.form-message');
const button = form.querySelector('[type="submit"]');
const list = document.getElementById('album-list');

form.addEventListener('submit', async (event) => {
  event.preventDefault();
  message.textContent = '';
  const data = Object.fromEntries(new FormData(form));
  if (!data.name?.trim() || !data.event_date || !data.description?.trim()) {
    message.textContent = 'Fill in the event name, date and description.';
    return;
  }
  if (!picker.length) {
    message.textContent = 'Add at least one photo.';
    return;
  }
  button.disabled = true;
  try {
    const { id } = await api({ action: 'create_album', ...data });
    addRow(id, data);
    addUploads(id, picker.take());
    form.reset();
  } catch (error) {
    message.textContent = error.message;
  } finally {
    button.disabled = false;
  }
});

function addRow(id, data) {
  const li = document.createElement('li');
  li.dataset.id = id;
  li.innerHTML = `<a><span class="no-cover"><i class="ri-image-line"></i></span>
    <span class="album-name"></span><span class="muted"><span class="date"></span> · <span class="count">0</span> photos</span></a>`;
  li.querySelector('a').href = `admin-album.php?id=${id}`;
  li.querySelector('.album-name').textContent = data.name.trim();
  li.querySelector('.date').textContent = new Date(`${data.event_date}T00:00`)
    .toLocaleDateString('en-IN', { day: 'numeric', month: 'long', year: 'numeric' });
  list.prepend(li);
  document.getElementById('no-albums').hidden = true;
}

onUploadChange((item) => {
  if (item.status !== 'done') return;
  const count = list.querySelector(`li[data-id="${item.albumId}"] .count`);
  if (count) count.textContent = Number(count.textContent) + 1;
});
