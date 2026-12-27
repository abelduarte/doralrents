(() => {
  const form = document.querySelector('#sample');
  const result = form.querySelector('output');
  form.addEventListener('submit', event => {
    event.preventDefault();
    result.hidden = false;
  });
  form.addEventListener('reset', () => { result.hidden = true; });
})();
