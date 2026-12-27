(() => {
  const es = document.documentElement.lang === 'es';
  const dollars = (amount, digits = 0) => amount.toLocaleString('en-US', {
    style: 'currency', currency: 'USD', minimumFractionDigits: digits, maximumFractionDigits: digits
  });
  const costs = document.querySelector('.costs');
  if (costs) {
    const [rent, start, deposit, fees] = costs.querySelectorAll('input');
    const total = costs.querySelector('output');
    const calculate = () => {
      if (!start.valueAsDate || !rent.value || ![rent, start, deposit, fees].every(field => field.validity.valid)) {
        total.textContent = es ? 'Ingresa una fecha e importes de cero o más.' : 'Enter a date and nonnegative dollar amounts.';
        return;
      }
      const date = start.valueAsDate;
      const days = new Date(Date.UTC(date.getUTCFullYear(), date.getUTCMonth() + 1, 0)).getUTCDate();
      const remaining = days - date.getUTCDate() + 1;
      const partial = Math.round(Number(rent.value) * 100 * remaining / days) / 100;
      const amount = dollars(partial + Number(deposit.value) + Number(fees.value), 2);
      total.textContent = es ? `${remaining} de ${days} días · ${dollars(partial, 2)} de renta · ${amount} en total (estimado)`
        : remaining + ' of ' + days + ' days · ' + dollars(partial, 2) +
        ' rent · ' + amount + ' estimated total';
    };
    costs.addEventListener('input', calculate);
    calculate();
    const openCalculator = () => {
      if (location.hash === '#move-in') costs.open = true;
    };
    window.addEventListener('hashchange', openCalculator);
    openCalculator();
    document.querySelector('a[href="#move-in"]')?.addEventListener('click', () => { costs.open = true; });
  }

  const bar = document.querySelector('.refine');
  if (!bar) return;
  const cards = [...document.querySelectorAll('.listing-card')];
  const controls = [...bar.querySelectorAll('[data-filter]')];
  for (const select of bar.querySelectorAll('select')) {
    const values = [...new Set(cards.map(card => card.dataset[select.dataset.filter]).filter(Boolean))];
    if (values.length < 2 && values.length && cards.every(c => c.dataset[select.dataset.filter])) {
      select.parentElement.hidden = true;
    }
    for (const value of values.sort()) select.add(new Option(value, value));
    if (!values.length) select.parentElement.hidden = true;
  }
  const update = () => {
    const matches = cards.filter(card => {
      const keep = controls.every(input => {
        const key = input.dataset.filter;
        if (!input.value) return true;
        return key === 'price' ? Number(card.dataset.price) <= Number(input.value) : card.dataset[key] === input.value;
      });
      card.hidden = !keep;
      return keep;
    });
    const prices = matches.map(c => Number(c.dataset.price)).sort((a, b) => a - b);
    const n = prices.length;
    bar.querySelector('output').textContent = es
      ? (n ? `${n} de ${cards.length} · ${dollars(prices[0])} a ${dollars(prices[n - 1])}` : 'Sin resultados. Prueba quitar los filtros.')
      : n ? n + ' of ' + cards.length + ' shown · ' +
      dollars(prices[0]) + ' to ' + dollars(prices[n - 1]) : 'No matches in this sample. Try resetting the filters.';
    for (const cell of document.querySelectorAll('[data-stat]')) {
      const rows = matches.filter(c => c.dataset.area === cell.dataset.area);
      const rents = rows.map(c => Number(c.dataset.price)).sort((a, b) => a - b);
      const size = rows.length;
      const field = cell.dataset.stat;
      if (field === 'count') cell.textContent = size;
      else if (!size) cell.textContent = '—';
      else if (field === 'min') cell.textContent = dollars(rents[0]);
      else if (field === 'max') cell.textContent = dollars(rents[size - 1]);
      else if (field === 'median') cell.textContent = dollars((rents[Math.floor((size - 1) / 2)] + rents[Math.floor(size / 2)]) / 2);
      else cell.textContent = rows.filter(c => c.dataset[field] === '1').length;
    }
  };
  bar.addEventListener('input', update);
  bar.querySelector('button').addEventListener('click', () => {
    controls.forEach(input => { input.value = ''; });
    update();
  });
  bar.hidden = false;
  update();
})();
