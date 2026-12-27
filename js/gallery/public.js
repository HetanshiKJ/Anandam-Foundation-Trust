// Public gallery: loads photos or albums a page at a time, with a full-screen viewer.
const root = document.getElementById('gallery');

function el(tag, props = {}, ...children) {
  const node = Object.assign(document.createElement(tag), props);
  node.append(...children);
  return node;
}

if (root) {
  const { view, album } = root.dataset;
  const list = el('div', { className: view === 'albums' ? 'album-grid' : 'groups' });
  const status = el('div', { className: 'state' });
  const sentinel = el('div', { className: 'sentinel' });
  status.setAttribute('role', 'status');
  root.append(list, status, sentinel);

  const photos = [];          // every photo loaded so far, in display order
  const seen = new Set();
  let offset = 0, more = true, pending = null, failed = false, lastGroup = null;

  function addAlbum(a) {
    list.append(el('a', { className: 'album-card', href: `album.php?id=${a.id}` },
      el('img', { src: a.cover, alt: '', loading: 'lazy' }),
      el('div', { className: 'album-info' },
        el('h2', { textContent: a.name }),
        el('p', { textContent: `${a.date} · ${a.count} ${a.count === 1 ? 'photo' : 'photos'}` }))));
  }

  function addPhoto(p) {
    const index = photos.push(p) - 1;
    if (!lastGroup || lastGroup.id !== p.albumId) {
      const grid = el('div', { className: 'photo-grid' });
      const section = el('section', { className: 'event-group' });
      if (view === 'all') {
        section.append(el('h2', {}, el('a', { href: `album.php?id=${p.albumId}`, textContent: p.event })),
          el('p', { className: 'group-date', textContent: p.date }));
      }
      section.append(grid);
      list.append(section);
      lastGroup = { id: p.albumId, grid };
    }
    const tile = el('button', { type: 'button', className: 'photo-tile' },
      el('img', { src: p.thumb, alt: p.caption || `Photo from ${p.event}`, loading: 'lazy' }));
    tile.addEventListener('click', () => openViewer(index));
    lastGroup.grid.append(tile);
  }

  function loadMore() {
    if (pending) return pending;
    if (!more) return Promise.resolve();
    status.replaceChildren(el('span', { className: 'spinner' }), ' Loading…');
    const query = new URLSearchParams({ view: view === 'albums' ? 'albums' : 'all', offset });
    if (album) query.set('album', album);

    pending = fetch(`api/gallery-public.php?${query}`)
      .then(async (res) => {
        const data = await res.json();
        if (!res.ok) throw new Error(data.error);
        for (const item of data.items) {
          if (seen.has(item.id)) continue;
          seen.add(item.id);
          view === 'albums' ? addAlbum(item) : addPhoto(item);
        }
        offset += data.items.length;
        more = data.more;
        failed = false;
        status.replaceChildren();
        if (!seen.size) status.textContent = 'No photos yet. Please check back after our next event.';
      })
      .catch(() => {
        failed = true;
        const retry = el('button', { type: 'button', className: 'retry', textContent: 'Try again' });
        retry.addEventListener('click', () => loadMore());
        status.replaceChildren('The gallery could not be loaded. ', retry);
      })
      .finally(() => {
        pending = null;
        // Keep filling while the bottom of the list is still on screen.
        if (more && !failed && sentinel.getBoundingClientRect().top < innerHeight + 400) loadMore();
      });
    return pending;
  }

  new IntersectionObserver((entries) => {
    if (entries[0].isIntersecting && !failed) loadMore();
  }, { rootMargin: '400px' }).observe(sentinel);
  loadMore();

  // ---- Full-screen viewer ----
  const button = (cls, icon, label) => {
    const b = el('button', { type: 'button', className: cls }, el('i', { className: icon }));
    b.setAttribute('aria-label', label);
    return b;
  };
  const image = el('img', { alt: '' });
  const caption = el('p', { className: 'viewer-caption' });
  const close = button('viewer-close', 'ri-close-line', 'Close');
  const prev = button('viewer-prev', 'ri-arrow-left-s-line', 'Previous photo');
  const next = button('viewer-next', 'ri-arrow-right-s-line', 'Next photo');
  const viewer = el('dialog', { className: 'viewer' }, close, prev, image, next, caption);
  viewer.setAttribute('aria-label', 'Photo viewer');
  document.body.append(viewer);
  let current = 0;

  function show(i) {
    current = i;
    const p = photos[i];
    image.src = p.src;
    image.alt = p.caption || `Photo from ${p.event}`;
    caption.textContent = [p.caption, p.event, `${i + 1} of ${photos.length}${more ? '+' : ''}`].filter(Boolean).join(' · ');
    prev.disabled = i === 0;
    next.disabled = i === photos.length - 1 && !more;
  }

  function openViewer(i) {
    show(i);
    viewer.showModal();
    document.body.style.overflow = 'hidden';
  }

  async function step(by) {
    const target = current + by;
    if (target >= photos.length && more) await loadMore();
    if (viewer.open && target >= 0 && target < photos.length) show(target);
  }

  prev.addEventListener('click', () => step(-1));
  next.addEventListener('click', () => step(1));
  close.addEventListener('click', () => viewer.close());
  viewer.addEventListener('close', () => { document.body.style.overflow = ''; });
  viewer.addEventListener('click', (e) => { if (e.target === viewer) viewer.close(); });
  viewer.addEventListener('keydown', (e) => {
    if (e.key === 'ArrowLeft') step(-1);
    if (e.key === 'ArrowRight') step(1);
  });
  let startX = null, startY = null;
  viewer.addEventListener('touchstart', (e) => {
    startX = e.touches.length === 1 ? e.touches[0].clientX : null;
    startY = e.touches[0].clientY;
  }, { passive: true });
  viewer.addEventListener('touchend', (e) => {
    if (startX === null) return;
    const dx = e.changedTouches[0].clientX - startX;
    const dy = e.changedTouches[0].clientY - startY;
    if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy)) step(dx < 0 ? 1 : -1);
    startX = null;
  });
}
