<?php
function h($value): string { return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE); }
function money($value): string { return $value ? '$' . number_format((float) $value) : 'Price on request'; }
