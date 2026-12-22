<?php
require __DIR__ . '/../includes/owners.php';
require __DIR__ . '/../includes/bridge.php';
require __DIR__ . '/../includes/inventory.php';
require __DIR__ . '/../includes/communities.php';

$home = owner_payload([
    'address'=>'Test unit', 'phone'=>'(305) 555-0101', 'consent'=>'yes', 'description'=>'Test',
    'type'=>'condo', 'rent'=>'2300', 'beds'=>'2', 'baths'=>'2', 'half'=>'0',
    'community'=>'Downtown Doral', 'furnished'=>'on',
], $doralCommunities);
if ($home['ownerPhone'] !== '+13055550101') throw new Exception('Phone normalization');
foreach ([['kind'=>'home'], ['beds'=>3], ['max_price'=>2299], ['community'=>'MIDTOWN DORAL'], ['feature'=>'pets']] as $filters) {
    if (owner_matches($home, $filters)) throw new Exception('Owner mismatch: ' . json_encode($filters));
}
$filters = ['kind'=>'apartment', 'beds'=>2, 'max_price'=>2300, 'community'=>'DOWNTOWN DORAL|URBANA', 'feature'=>'furnished'];
$failed = false;
$unavailable = fn()=>throw new Exception('Offline');
if (combined_sample($filters, $unavailable, 12, [$home], true, $failed) !== [$home] || $failed) throw new Exception('Owner-only search');
if (combined_sample($filters, $unavailable, 12, [$home], false, $failed) !== [$home] || !$failed) throw new Exception('Owner fallback');
$broker = ['id'=>'broker', 'price'=>2700];
$failed = false;
if (combined_sample([], fn()=>[$broker], 12, [$home], false, $failed) !== [$broker, $home]) throw new Exception('Mixed results');
echo "Owner filters and mixed inventory passed.\n";
