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
  const photo = form.elements.photo;
  const image = form.querySelector('.upload img');
  let step = 0;
  let photoUrl;
  nav.hidden = false;
  form.noValidate = true;

  function review() {
    const values = new FormData(form);
    const get = key => String(values.get(key) || '').trim();
    const features = [...form.querySelectorAll('.checks :checked')].map(box => box.parentElement.textContent.trim());
    preview.hidden = false;
    preview.querySelector('img').src = photoUrl;
    preview.querySelector('strong').textContent = '$' + Number(get('rent')).toLocaleString('en-US') + '/mo';
    preview.querySelector('h3').textContent = get('address') + (get('unit') ? ' #' + get('unit').replace(/^#+/, '') : '') + ', Doral, FL';
    preview.querySelector('p').textContent = [
      [form.querySelector('.types :checked').parentElement.textContent.trim(), get('community'),
        +get('beds') ? get('beds') + ' bd' : 'Studio', (+get('baths') + get('half') / 2) + ' ba',
        get('size') && get('size') + ' sq ft'].filter(Boolean).join(' · '),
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
  photo.addEventListener('change', async () => {
    image.hidden = true;
    if (photoUrl) URL.revokeObjectURL(photoUrl);
    const file = photo.files[0];
    photo.setCustomValidity('');
    if (!file) return;
    if (file.size > 2097152 || !['image/jpeg','image/png','image/webp'].includes(file.type)) {
      photo.setCustomValidity('Choose a JPG, PNG or WebP up to 2 MB.');
    } else {
      photo.setCustomValidity('Please wait for your preview.');
      photoUrl = URL.createObjectURL(file);
      image.src = photoUrl;
      try {
        await image.decode();
        if (photo.files[0] !== file) return;
        if (image.naturalWidth * image.naturalHeight > 16000000) throw new Error();
        photo.setCustomValidity('');
        image.hidden = false;
      } catch {
        if (photo.files[0] !== file) return;
        photo.setCustomValidity('Choose a valid photo up to 16 megapixels.');
      }
    }
    photo.reportValidity();
  });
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
