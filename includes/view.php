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
