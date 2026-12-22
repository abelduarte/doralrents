// Record contact intent only. Never send a phone number, listing ID or full referrer.
(() => {
  let source = 'other';
  const page = location.pathname.startsWith('/rentals/') ? '/rentals' : location.pathname;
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
  document.addEventListener('click', event => {
    const link = event.target.closest('a[href^="tel:"], a[href^="sms:"]');
    if (!link || link.hasAttribute('data-owner') || !event.isTrusted) return;
    const method = link.protocol === 'tel:' ? 'call' : 'text';
    const data = { method, source, landing, page };
    (window.dataLayer ||= []).push({ event: 'contact_tap', ...data });
    fetch('/contact-event', {
      method: 'POST', body: new URLSearchParams(data), keepalive: true,
      referrerPolicy: 'no-referrer', credentials: 'omit'
    }).catch(() => {});
  });
})();
