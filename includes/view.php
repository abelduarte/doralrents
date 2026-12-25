<?php
function h($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE); }
function money($value): string { return $value ? '$' . number_format((float) $value) : 'Price on request'; }

function stylesheet_url(): string
{
    // A new URL on CSS changes, even when deployment preserves file timestamps.
    return '/styles.css?v=' . substr(hash_file('sha256', __DIR__ . '/../styles.css'), 0, 16);
}
