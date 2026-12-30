// Record contact intent and successful inquiries. Never send a phone number, listing ID or full referrer.
(() => {
  let source = 'other';
  const groups = ['/rentals', '/inquire', '/es/alquiler', '/es/consulta'];
  const page = groups.find(prefix => location.pathname.startsWith(prefix + '/')) || location.pathname;
  let landing = page;
  try {
    const referrer = document.referrer && new URL(document.referrer);
    if (referrer && referrer.origin === location.origin) {
      source = sessionStorage.getItem('dr-source') || source;
      landing = sessionStorage.getItem('dr-landing') || landing;
    } else {
      if (referrer && /^(www\.)?google\.com$/.test(referrer.hostname)
          && !/[?&](gclid|gbraid|wbraid|utm_medium=(cpc|paid))/i.test(location.search)) {
        source = 'google_referral';
      }
      sessionStorage.setItem('dr-source', source);
      sessionStorage.setItem('dr-landing', landing);
    }
  } catch {
    // Storage can be disabled.
  }
  function record(method) {
    const viewport = matchMedia('(max-width: 767px)').matches ? 'mobile' : 'wide';
    const data = { method, source, landing, page, viewport };
    // The success page already sends generate_lead via gtag. Keep the local record below.
    if (method !== 'lead') (window.dataLayer ||= []).push({ event: 'contact_tap', ...data });
    fetch('/contact-event', {
      method: 'POST', body: new URLSearchParams(data), keepalive: true,
      referrerPolicy: 'no-referrer', credentials: 'omit'
    }).catch(() => {});
  }
  if (document.querySelector('[data-lead-saved]')) record('lead');
  document.addEventListener('click', event => {
    const link = event.target.closest('a[href^="tel:"], a[href^="sms:"], a[href^="/inquire"], a[href^="/es/consulta"]');
    if (!link || link.hasAttribute('data-owner') || !event.isTrusted) return;
    record(link.protocol === 'tel:' ? 'call' : link.protocol === 'sms:' ? 'text' : 'inquiry_open');
  });
})();
