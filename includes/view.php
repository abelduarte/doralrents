<?php
function h($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE); }
function money($value): string { return $value ? '$' . number_format((float) $value) : 'Price on request'; }

// Pass a root-relative local path. Only changes to this file invalidate its URL.
function asset_url(string $path): string
{
    $digest = hash_file('sha256', dirname(__DIR__) . $path);
    if ($digest === false) {
        throw new RuntimeException("Cannot version asset $path");
    }
    return $path . '?v=' . substr($digest, 0, 16);
}
