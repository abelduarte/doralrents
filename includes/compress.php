<?php
// Public HTML only. Keep private forms and session tokens out of compressed pages.
if (function_exists('gzencode') && !ini_get('zlib.output_compression')) {
    header('Vary: Accept-Encoding', false);
    foreach (explode(',', $_SERVER['HTTP_ACCEPT_ENCODING'] ?? '') as $encoding) {
        if (preg_match('/^\s*gzip\s*(?:;\s*q=([01](?:\.\d+)?))?\s*$/i', $encoding, $match)
            && (float) ($match[1] ?? 1) > 0) {
            ob_start(static function (string $html): string {
                if (strlen($html) < 1024 || headers_sent()) return $html;
                $gzip = gzencode($html, 5);
                if ($gzip === false) return $html;
                header('Content-Encoding: gzip');
                return $gzip;
            });
            break;
        }
    }
}
