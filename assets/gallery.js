(() => {
  const gallery = document.querySelector('.gallery');
  if (!gallery) return;
  const es = document.documentElement.lang === 'es';
  const modal = gallery.querySelector('dialog');
  const photos = JSON.parse(modal.dataset.photos);
  const links = [...gallery.querySelectorAll('[data-photo]')];
  const main = links[0];
  const viewAll = gallery.querySelector('.view-all');
  const stage = modal.querySelector('.stage');
  const image = stage.querySelector('img');
  const missing = stage.querySelector('p');
  const strip = modal.querySelector('.filmstrip');
  const counter = modal.querySelector('.viewer-top span');
  let current = Number(main.dataset.photo);
  const wrap = index => (index + photos.length) % photos.length;

  function show(index) {
    current = wrap(index);
    const label = es ? `Foto ${current+1} de ${photos.length}` : `Photo ${current+1} of ${photos.length}`;
    counter.textContent = label;
    image.alt = label;
    image.hidden = missing.hidden = true;
    image.src = photos[current];
    for (const [i, button] of [...strip.children].entries()) {
      button.setAttribute('aria-pressed', String(i === current));
      if (i === current) button.scrollIntoView({block:'nearest',inline:'center'});
    }
  }
  image.onload = () => { image.hidden = false; };
  image.onerror = () => { missing.hidden = false; };

  function open(index) {
    if (!strip.children.length && photos.length > 1) {
      photos.forEach((src, i) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.setAttribute('aria-label', (es ? 'Mostrar foto ' : 'Show photo ') + (i + 1));
        const thumb = new Image();
        thumb.loading = 'lazy';
        thumb.alt = '';
        thumb.src = src;
        button.append(thumb);
        button.onclick = () => show(i);
        strip.append(button);
      });
    }
    modal.showModal();
    show(index);
  }
  if (viewAll) {
    viewAll.hidden = false;
    viewAll.onclick = () => open(0);
  }
  links.forEach(link => {
    link.onclick = event => {
      if (event.ctrlKey || event.metaKey || event.shiftKey) return;
      event.preventDefault();
      open(Number(link.dataset.photo));
    };
  });
  modal.querySelector('.viewer-top button').onclick = () => modal.close();
  modal.querySelectorAll('[data-step]').forEach(button => {
    button.onclick = () => show(current + Number(button.dataset.step));
  });
  modal.onkeydown = event => {
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
      event.preventDefault();
      show(current + (event.key === 'ArrowLeft' ? -1 : 1));
    }
  };

  function swipes(node, change) {
    let start;
    node.addEventListener('touchstart', event => {
      start = event.touches.length === 1 ? event.touches[0] : null;
    }, {passive:true});
    node.addEventListener('touchend', event => {
      if (!start) return;
      const dx = event.changedTouches[0].clientX - start.clientX;
      const dy = event.changedTouches[0].clientY - start.clientY;
      if (Math.abs(dx) > 42 && Math.abs(dx) > Math.abs(dy)*1.5) change(dx < 0 ? 1 : -1);
      start = null;
    }, {passive:true});
  }
  if (photos.length > 1) {
    swipes(stage, direction => show(current + direction));
    swipes(main, direction => {
      const index = wrap(Number(main.dataset.photo) + direction);
      main.dataset.photo = index;
      main.href = main.querySelector('img').src = photos[index];
      main.setAttribute('aria-label', es ? `Abrir foto ${index+1} de ${photos.length}` : `Open photo ${index+1} of ${photos.length}`);
      main.querySelector('img').alt = (es ? 'Foto de la vivienda ' : 'Rental photo ') + (index + 1);
      viewAll.textContent = (index + 1) + ' / ' + photos.length + (es ? ' · Ver todas' : ' · View all');
    });
  }
})();
