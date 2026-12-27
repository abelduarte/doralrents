(() => {
  const copy = document.querySelector('#copy');
  if (copy && navigator.clipboard) {
    copy.hidden = false;
    copy.onclick = async () => {
      try {
        await navigator.clipboard.writeText(document.querySelector('code').textContent);
        copy.textContent = 'Code copied';
      } catch { copy.textContent = 'Select and copy the code above'; }
    };
  }
  const form = document.querySelector('#rental');
  if (!form) return;
  const sections = [...form.querySelectorAll('section')];
  const nav = document.querySelector('nav');
  const steps = [...nav.querySelectorAll('button')];
  const back = form.querySelector('#back');
  const next = form.querySelector('#next');
  const publish = form.querySelector('[value="submit"]');
  const preview = form.querySelector('#preview');
  const photo = form.querySelector('[type=file]');
  const list = form.querySelector('#photo-list');
  const status = form.querySelector('#photo-status');
  const photos = [];
  let cover;
  let busy = false;
  let step = 0;

  nav.hidden = false;
  form.noValidate = true;

  function review() {
    const values = new FormData(form);
    const get = key => String(values.get(key) || '').trim();
    const features = [...form.querySelectorAll('.checks :checked')].map(box => box.parentElement.textContent.trim());
    preview.hidden = false;
    preview.querySelector('img').src = cover.url;
    preview.querySelector('.preview-strip').replaceChildren(...photos.map((item, i) => {
      const thumb = new Image();
      thumb.src = item.url;
      thumb.alt = 'Gallery photo ' + (i + 1);
      return thumb;
    }));
    preview.querySelector('strong').textContent = '$' + Number(get('rent')).toLocaleString('en-US') + '/mo';
    preview.querySelector('h3').textContent = get('address') + (get('unit') ? ' #' + get('unit').replace(/^#+/, '') : '') + ', Doral, FL';
    preview.querySelector('[data-fact=bed]').textContent = +get('beds') ? get('beds') + ' bd' : 'Studio';
    preview.querySelector('[data-fact=bath]').textContent = (+get('baths') + get('half') / 2) + ' ba';
    const area = preview.querySelector('[data-fact=area]');
    area.parentElement.hidden = !get('size');
    area.textContent = Number(get('size')).toLocaleString('en-US') + ' sqft';
    preview.querySelector('p').textContent = [
      [form.querySelector('.types :checked').parentElement.textContent.trim(), get('community')].filter(Boolean).join(' · '),
      features.join(' · '), get('description'), 'Call or text ' + get('phone')
    ].filter(Boolean).join('\n\n');
  }

  function show(index, focus = true) {
    step = index;
    sections.forEach((section, i) => {
      section.hidden = i !== index;
      steps[i].disabled = i > index;
      steps[i].classList.toggle('done', i < index);
      steps[i].querySelector('span').textContent = i < index ? '✓' : i + 1;
      if (i === index) steps[i].setAttribute('aria-current', 'step');
      else steps[i].removeAttribute('aria-current');
    });
    back.hidden = !step;
    publish.hidden = step !== sections.length - 1;
    next.hidden = !publish.hidden;
    if (!publish.hidden) review();
    if (focus) {
      sections[index].querySelector('h2').focus({preventScroll:true});
      window.scrollTo(0, 0);
    }
  }
  function validate() {
    if (busy) return false;
    const phone = form.elements.phone;
    phone.setCustomValidity(/^(?:\+?1)?[2-9]\d{2}[2-9]\d{6}$/.test(phone.value.replace(/[ ().-]/g,'')) ? '' : 'Enter a 10-digit US phone number.');
    for (const key of ['address','description']) {
      const input = form.elements[key];
      input.setCustomValidity(input.value.trim() ? '' : 'Please fill out this field.');
    }
    for (let i=0; i<=step; i++) {
      const invalid = sections[i].querySelector(':invalid');
      if (invalid) {
        if (i !== step) show(i);
        invalid.reportValidity();
        return false;
      }
    }
    return true;
  }
  // Normalize on device, keeping the whole request below the server's 8 MB limit.
  async function prepare(file) {
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) throw new Error('Use a JPG, PNG or WebP image.');
    const url = URL.createObjectURL(file);
    const img = new Image();
    img.src = url;
    try {
      await img.decode();
      const canvas = document.createElement('canvas');
      const scale = Math.min(1, 1440 / Math.max(img.naturalWidth, img.naturalHeight));
      canvas.width = Math.max(1, Math.round(img.naturalWidth * scale));
      canvas.height = Math.max(1, Math.round(img.naturalHeight * scale));
      const context = canvas.getContext('2d');
      context.fillStyle = 'white';
      context.fillRect(0, 0, canvas.width, canvas.height);
      context.drawImage(img, 0, 0, canvas.width, canvas.height);
      for (const quality of [.9, .8, .68, .5, .32]) {
        const blob = await new Promise(resolve => canvas.toBlob(resolve, 'image/jpeg', quality));
        if (blob && blob.size <= 540000) {
          return {file: new File([blob], 'rental.jpg', {type:'image/jpeg'}), url: URL.createObjectURL(blob)};
        }
      }
      throw new Error('Try a smaller image.');
    } finally { URL.revokeObjectURL(url); }
  }

  function move(from, to) {
    if (busy || from === to || from < 0 || to < 0 || to >= photos.length) return;
    photos.splice(to, 0, photos.splice(from, 1)[0]);
    renderPhotos('Moved photo ' + (from + 1) + ' to position ' + (to + 1) + '.', to);
  }

  function renderPhotos(message = '', focus = null) {
    const transfer = new DataTransfer();
    for (const item of photos) transfer.items.add(item.file);
    photo.files = transfer.files;
    form.elements.cover.value = Math.max(0, photos.indexOf(cover));
    status.textContent = [message, photos.length ? photos.length + ' of 12 photos · Drag or use the arrows to reorder.' : ''].join(' ').trim();
    list.replaceChildren();
    let dragged;
    photos.forEach((item, i) => {
      const card = document.createElement('div');
      card.draggable = true;
      card.tabIndex = -1;
      card.className = 'shot';
      const img = new Image();
      img.src = item.url;
      img.alt = 'Rental photo ' + (i+1);
      img.draggable = false;
      card.append(img);
      const number = document.createElement('span');
      number.textContent = i + 1;
      card.append(number);
      function control(text, label, fn, disabled = false) {
        const button = document.createElement('button');
        button.type = 'button';
        button.textContent = text;
        button.setAttribute('aria-label', label);
        button.disabled = disabled;
        button.onclick = () => { if (!busy) fn(); };
        card.append(button);
        return button;
      }
      const pos = 'photo ' + (i+1);
      control('×', 'Remove ' + pos, () => {
        photos.splice(i, 1);
        URL.revokeObjectURL(item.url);
        if (cover === item) cover = photos[0];
        renderPhotos('Photo removed.', Math.min(i, photos.length - 1));
      }).className = 'remove';
      control('←', 'Move ' + pos + ' earlier', () => move(i, i-1), i===0);
      control(item===cover ? '✓ Cover' : 'Set cover', 'Set ' + pos + ' as cover', () => {
        cover = item;
        renderPhotos('Cover updated.', i);
      }).setAttribute('aria-pressed', String(item===cover));
      control('→', 'Move ' + pos + ' later', () => move(i, i+1), i===photos.length-1);
      card.ondragstart = event => {
        dragged = item;
        event.dataTransfer.setData('text/plain', String(i));
        event.dataTransfer.effectAllowed = 'move';
      };
      card.ondragend = () => { dragged = null; };
      card.ondragover = event => { if (dragged) event.preventDefault(); };
      card.ondrop = event => { event.preventDefault(); move(photos.indexOf(dragged), i); };
      list.append(card);
    });
    if (focus !== null) (list.children[focus] || photo).focus();
  }

  photo.addEventListener('change', async () => {
    const added = [...photo.files];
    busy = true;
    photo.disabled = next.disabled = true;
    const messages = [];
    try {
      for (const file of added) {
        if (photos.length >= 12) { messages.push('Limit reached. Remove a photo to add another.'); break; }
        status.textContent = 'Preparing photo ' + (photos.length + 1) + '…';
        try {
          const item = await prepare(file);
          photos.push(item);
          cover ||= item;
        } catch { messages.push('Could not add ' + file.name + '. Choose another JPG, PNG or WebP.'); }
      }
    } finally {
      busy = false;
      photo.disabled = next.disabled = false;
      renderPhotos(messages.join(' '));
    }
  });
  photo.addEventListener('cancel', () => renderPhotos());
  steps.forEach((button, i) => button.onclick = () => show(i));
  back.onclick = () => show(step - 1);
  next.onclick = () => { if (validate()) show(step + 1); };
  form.onsubmit = event => {
    if (publish.hidden) {
      event.preventDefault();
      next.click();
    } else if (!validate()) event.preventDefault();
  };
  show(0, false);
})();
