<?php
// Only measure production visits. Respect browser privacy signals before loading Google.
if (strtolower($_SERVER['HTTP_HOST'] ?? '') !== 'doralrents.com'
    || ($_SERVER['HTTP_SEC_GPC'] ?? '') === '1'
    || ($_SERVER['HTTP_DNT'] ?? '') === '1') return;
?>
<script<?= isset($analyticsNonce) ? ' nonce="' . h($analyticsNonce) . '"' : '' ?>>
(() => {
  if (navigator.globalPrivacyControl || navigator.doNotTrack === '1') return;
  const id = 'G-DENSJJ7HD4';
  const page = new URL(location.origin + location.pathname);
  const query = new URLSearchParams(location.search);
  for (const key of ['utm_source', 'utm_medium', 'utm_campaign', 'utm_content', 'utm_term']) {
    if (query.has(key)) page.searchParams.set(key, query.get(key));
  }
  window.dataLayer = window.dataLayer || [];
  function gtag() { window.dataLayer.push(arguments); }
  gtag('js', new Date());
  gtag('config', id, {
    page_location: page.href,
    page_referrer: document.referrer ? new URL(document.referrer).origin : '',
    allow_google_signals: false,
    allow_ad_personalization_signals: false
  });
  <?php if (!empty($sent)): ?>
  gtag('event', 'generate_lead');
  <?php endif; ?>
  const tag = document.createElement('script');
  if (document.currentScript.nonce) tag.nonce = document.currentScript.nonce;
  tag.async = true;
  tag.src = 'https://www.googletagmanager.com/gtag/js?id=' + id;
  document.head.appendChild(tag);
})();
</script>
