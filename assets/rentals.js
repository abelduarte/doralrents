(() => {
  const es = document.documentElement.lang === 'es';
  const menu = document.querySelector('.menu-button');
  const nav = document.querySelector('#navigation');
  menu.hidden = false;
  function setMenu(open) {
    menu.setAttribute('aria-expanded', String(open));
    nav.classList.toggle('expanded', open);
  }
  menu.onclick = () => setMenu(!nav.classList.contains('expanded'));
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') setMenu(false);
  });
  document.addEventListener('click', event => {
    if (!menu.contains(event.target) && !nav.contains(event.target)) setMenu(false);
  });

  const filters = document.querySelector('[aria-controls="extra"]');
  if (filters) {
    const extra = document.querySelector('#extra');
    filters.hidden = false;
    extra.hidden = filters.getAttribute('aria-expanded') !== 'true';
    filters.onclick = () => {
      extra.hidden = !extra.hidden;
      filters.setAttribute('aria-expanded', String(!extra.hidden));
    };
  }

  const sort = document.querySelector('#sort');
  if (sort) {
    const grid = document.querySelector('.listing-grid');
    const cards = [...grid.children];
    const price = card => Number(card.querySelector('.card-media').dataset.rent);
    sort.hidden = false;
    sort.onchange = () => {
      const ordered = cards.slice();
      if (+sort.value) ordered.sort((a, b) => (price(a) - price(b)) * sort.value);
      grid.append(...ordered);
    };
  }

  const savedButton = document.querySelector('.saved-button');
  const dialog = document.querySelector('#saved');
  const key = 'doral-saved-rentals';
  let saved = new Map();
  let persistent = true;
  function readSaved() {
    try {
      const entries = JSON.parse(localStorage.getItem(key) || '[]');
      saved = new Map(entries.filter(([path, name]) =>
        /^\/rentals\/[a-z0-9-]+\/[\w.-]+$/.test(path) && typeof name === 'string'));
    } catch { persistent = false; }
  }
  // Persist one key per rental, including favorites saved before Spanish URLs existed.
  const savedKey = path => path.replace(/^\/es\/alquiler\//, '/rentals/');
  function refresh() {
    savedButton.querySelector('span').textContent = saved.size || '';
    document.querySelectorAll('.save').forEach(button => {
      const path = button.parentElement.querySelector('a').pathname;
      button.setAttribute('aria-pressed', String(saved.has(savedKey(path))));
    });
    dialog.querySelector('p').textContent = es
      ? (saved.size ? '' : 'Toca el corazón para guardar un alquiler. ') +
        (persistent ? 'Se guarda en este navegador.' : 'Solo disponible mientras estés en esta página.')
      : (saved.size ? '' : 'Tap a heart to save a rental. ') +
      (persistent ? 'Saved on this browser.' : 'Available only until you leave this page.');
    const list = dialog.querySelector('ul');
    list.replaceChildren();
    for (const [path, name] of saved) {
      const item = document.createElement('li');
      const link = document.createElement('a');
      link.href = es ? path.replace('/rentals/', '/es/alquiler/') : path;
      link.textContent = name;
      const remove = document.createElement('button');
      remove.textContent = es ? 'Quitar' : 'Remove';
      remove.onclick = () => toggle(path, name);
      item.append(link, remove);
      list.append(item);
    }
  }
  function toggle(path, name) {
    if (persistent) readSaved();
    if (saved.has(path)) saved.delete(path);
    else saved.set(path, name);
    try { localStorage.setItem(key, JSON.stringify([...saved])); }
    catch { persistent = false; }
    refresh();
  }
  savedButton.hidden = false;
  savedButton.onclick = () => dialog.showModal();
  window.addEventListener('pageshow', () => {
    if (persistent) readSaved();
    refresh();
  });
  window.addEventListener('storage', event => {
    if (event.key === key) { readSaved(); refresh(); }
  });

  // Native lazy loading can fetch several screens of large MLS photos at once.
  const covers = 'IntersectionObserver' in window ? new IntersectionObserver(entries => {
    for (const { target, isIntersecting } of entries) {
      if (!isIntersecting) continue;
      covers.unobserve(target);
      if (!target.src) target.src = target.dataset.cover;
    }
  }, { rootMargin: '220px 0px' }) : null;

  document.querySelectorAll('.card-media').forEach(media => {
    const link = media.querySelector('a');
    const save = media.querySelector('.save');
    save.hidden = false;
    save.onclick = () => toggle(savedKey(link.pathname), link.getAttribute('aria-label'));
    const photos = JSON.parse(media.dataset.photos);
    if (!photos.length) return;
    const image = link.querySelector('img') || new Image();
    const unavailable = link.querySelector('span');
    image.onerror = () => { image.hidden = true; unavailable.hidden = false; };
    if (!image.src) {
      image.alt = link.getAttribute('aria-label');
      image.dataset.cover = photos[0];
      link.append(image);
      if (covers) covers.observe(image);
      else image.src = photos[0];
    } else if (image.complete && !image.naturalWidth) image.onerror();
    if (photos.length < 2) return;
    let index = 0;
    const position = media.querySelector('.position');
    function step(direction) {
      index = (index + direction + photos.length) % photos.length;
      unavailable.hidden = true;
      image.hidden = false;
      image.src = photos[index];
      position.textContent = (index + 1) + ' / ' + photos.length;
    }
    position.hidden = false;
    position.textContent = '1 / ' + photos.length;
    media.querySelectorAll('[data-direction]').forEach(button => {
      button.hidden = false;
      button.onclick = () => step(Number(button.dataset.direction));
    });
    let start;
    link.onpointerdown = event => { start = event; };
    link.onpointercancel = () => { start = null; };
    link.onpointerup = event => {
      if (!start || start.pointerId !== event.pointerId) return;
      const dx = event.clientX - start.clientX;
      if (Math.abs(dx) > Math.max(45, Math.abs(event.clientY - start.clientY))) {
        step(dx > 0 ? -1 : 1);
        link.onclick = e => e.preventDefault();
        setTimeout(() => { link.onclick = null; }, 350);
      }
      start = null;
    };
  });
  readSaved();
  refresh();
})();
