import { api } from './api.js';
import { createPicker } from './picker.js';
import { addUploads, onUploadChange } from './uploader.js';

const albumId = document.body.dataset.album;
const list = document.getElementById('photo-list');
const selectAll = document.getElementById('select-all');
const deleteSelected = document.getElementById('delete-selected');
const refresh = document.getElementById('refresh');

// ---- Event details ----
const editForm = document.getElementById('edit-album');
const editMessage = editForm.querySelector('.form-message');
editForm.addEventListener('submit', async (event) => {
  event.preventDefault();
  editMessage.textContent = 'Saving…';
  try {
    await api({ action: 'update_album', album_id: albumId, ...Object.fromEntries(new FormData(editForm)) });
    editMessage.textContent = 'Saved.';
  } catch (error) {
    editMessage.textContent = error.message;
  }
});

document.getElementById('delete-album').addEventListener('click', async () => {
  if (!confirm('Delete this whole album and all its photos? This cannot be undone.')) return;
  try {
    await api({ action: 'delete_album', album_id: albumId });
    location.href = 'admin-dashboard.php';
  } catch (error) {
    alert(error.message);
  }
});

// ---- Add photos ----
const addForm = document.getElementById('add-photos');
const picker = createPicker(document.getElementById('picker'));
addForm.addEventListener('submit', (event) => {
  event.preventDefault();
  const message = addForm.querySelector('.form-message');
  message.textContent = picker.length ? '' : 'Add at least one photo.';
  if (picker.length) addUploads(albumId, picker.take());
});
onUploadChange((item) => { if (item.status === 'done') refresh.hidden = false; });
refresh.addEventListener('click', () => location.reload());

// ---- Photos ----
const checks = () => [...list.querySelectorAll('input[type="checkbox"]')];
const selected = () => checks().filter((c) => c.checked).map((c) => c.closest('li').dataset.id);
function syncSelection() {
  const n = selected().length;
  deleteSelected.disabled = !n;
  deleteSelected.textContent = n ? `Delete selected (${n})` : 'Delete selected';
  selectAll.checked = n > 0 && n === checks().length;
}
selectAll.addEventListener('change', () => {
  checks().forEach((c) => { c.checked = selectAll.checked; });
  syncSelection();
});
list.addEventListener('change', syncSelection);

async function remove(ids) {
  if (!confirm(`Delete ${ids.length === 1 ? 'this photo' : `${ids.length} photos`}? This cannot be undone.`)) return;
  try {
    for (let i = 0; i < ids.length; i += 500) {
      await api({ action: 'delete_photos', album_id: albumId, ids: ids.slice(i, i + 500) });
    }
    ids.forEach((id) => list.querySelector(`li[data-id="${id}"]`)?.remove());
    if (!list.querySelector('.is-cover')) list.firstElementChild?.classList.add('is-cover');
    document.getElementById('no-photos').hidden = list.children.length > 0;
    syncSelection();
  } catch (error) {
    alert(error.message);
  }
}
deleteSelected.addEventListener('click', () => remove(selected()));

async function saveCaption(li, button) {
  button.disabled = true;
  try {
    await api({ action: 'update_caption', photo_id: li.dataset.id, caption: li.querySelector('.caption').value });
    button.textContent = 'Saved';
    setTimeout(() => { button.textContent = 'Save caption'; }, 1500);
  } catch (error) {
    alert(error.message);
  } finally {
    button.disabled = false;
  }
}

list.addEventListener('click', async (event) => {
  const button = event.target.closest('button[data-act]');
  if (!button) return;
  const li = button.closest('li');
  if (button.dataset.act === 'delete') return remove([li.dataset.id]);
  if (button.dataset.act === 'caption') return saveCaption(li, button);
  try {
    await api({ action: 'set_cover', album_id: albumId, photo_id: li.dataset.id });
    list.querySelector('.is-cover')?.classList.remove('is-cover');
    li.classList.add('is-cover');
  } catch (error) {
    alert(error.message);
  }
});
list.addEventListener('keydown', (event) => {
  if (event.key === 'Enter' && event.target.classList.contains('caption')) {
    const li = event.target.closest('li');
    saveCaption(li, li.querySelector('[data-act="caption"]'));
  }
});
