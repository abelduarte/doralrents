<?php
require_once __DIR__ . '/routes.php';
function h($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE); }
function money($value): string { return $value ? '$' . number_format((float) $value) : tr('Price on request'); }

// Pass a root-relative local path. Only changes to this file invalidate its URL.
function asset_url(string $path): string
{
    $digest = hash_file('sha256', dirname(__DIR__) . $path);
    if ($digest === false) {
        throw new RuntimeException("Cannot version asset $path");
    }
    return $path . '?v=' . substr($digest, 0, 16);
}

function rental_community_label(string $raw, array $communities): string
{
    $name = trim(explode(',', $raw)[0]);
    $best = '';
    $length = 0;
    foreach ($communities as $community) {
        foreach (explode('|', $community['terms']) as $term) {
            if (strlen($term) > $length && stripos($name, $term) === 0) {
                $best = $community['name'];
                $length = strlen($term);
            }
        }
    }
    return $best ?: ucwords(strtolower($name));
}

function tr(string $text): string
{
    if (!spanish_request()) return $text;
    static $translations;
    $translations ??= require __DIR__ . '/es.php';
    return $translations[$text] ?? $text;
}

function design_system(): void
{
    echo '<link rel="stylesheet" href="' . h(asset_url('/assets/design-system.css')) . '">';
}

// Callers supply the page-specific navigation and close the header.
function site_header(string $home): void
{
    ?>
    <header class="site-header">
      <a class="brand" href="<?= h($home) ?>" aria-label="<?= h(tr('Doral Rents home')) ?>">
        <img class="brand-logo" src="/assets/images/doralrents-logo.webp" alt="DoralRents.com">
      </a>
    <?php
}

function rental_price(array $listing): string
{
    return h(money($listing['price'] ?? null) . (!empty($listing['price']) ? tr('/mo') : ''));
}

function property_facts(array $listing, bool $focused = false): void
{
    $facts = [];
    if (is_numeric($listing['bedrooms'] ?? null)) $facts['bed'] = $listing['bedrooms'] . ' ' . tr('bd');
    if ($focused && isset($listing['fullBaths'], $listing['halfBaths'])) {
        $facts['bath'] = (int) $listing['fullBaths'] . ' ' . tr('full ba');
        if ($listing['halfBaths']) {
            $facts['bath'] .= ' + ' . (int) $listing['halfBaths'] . (spanish_request() ? ' medio baño' : ' half');
        }
    } elseif (is_numeric($listing['bathrooms'] ?? null)) {
        $facts['bath'] = $listing['bathrooms'] . ' ' . tr('ba');
    }
    if (!empty($listing['livingArea'])) $facts['area'] = number_format((float) $listing['livingArea']) . ' ' . tr('sqft');
    render_facts($facts);
}

function render_facts(array $facts): void
{
    if (!$facts) return;
    ?>
    <div class="listing-meta">
      <?php foreach ($facts as $icon => $label): ?>
        <span><svg aria-hidden="true"><use href="#<?= h($icon) ?>"/></svg><span data-fact="<?= h($icon) ?>"><?= h($label) ?></span></span>
      <?php endforeach; ?>
    </div>
    <?php
}

function mobile_actions(string $phone, string $sms, bool $owner = false, bool $ownerOnly = false): void
{
    ?>
    <div class="mobile-cta">
      <?php if ($ownerOnly): ?>
        <a class="button primary" href="#listings"><?= h(tr('By owner')) ?></a>
        <a class="button" href="/list-your-rental"><?= h(tr('List a home')) ?></a>
      <?php else: ?>
        <a class="button primary" href="<?= h($phone) ?>"><svg aria-hidden="true"><use href="#call"/></svg><?= h($owner ? tr('Call owner') : tr('Call now')) ?></a>
        <a class="button" href="<?= h($sms) ?>"><svg aria-hidden="true"><use href="#message"/></svg><?= h($owner ? tr('Text owner') : tr('Text')) ?></a>
      <?php endif; ?>
    </div>
    <?php
}
