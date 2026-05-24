<?php
/**
 * One-time seed: uploads sample products, branches, and vouchers to Firebase RTDB.
 * Run once in browser: http://localhost/landers2/tools/seed_firebase.php
 * Requires write access to your Realtime Database (open rules during seed, then lock down).
 */
require_once dirname(__DIR__) . '/includes/firebase_db.php';

header('Content-Type: text/plain; charset=utf-8');

$fb = new FirebaseDB();
$log = [];

function seedIfEmpty(FirebaseDB $fb, string $path, array $data, array &$log): void
{
    $existing = $fb->getValue($path);
    if (!empty($existing)) {
        $log[] = "SKIP $path (already has data)";
        return;
    }
    $fb->setValue($path, $data);
    $log[] = "OK   $path";
}

// Branches with legacy IDs for routing (1=Alabang, 2=Cebu, 3=Davao)
seedIfEmpty($fb, 'branches', [
    'branch_001' => [
        'legacyBranchId' => 1,
        'name' => 'Landers Alabang',
        'address' => 'Daang Hari Road',
        'city' => 'Las Pinas',
        'region' => 'Metro Manila',
        'contact' => '09171234567',
        'isActive' => 'Yes',
    ],
    'branch_002' => [
        'legacyBranchId' => 2,
        'name' => 'Landers Cebu',
        'address' => 'Cardinal Rosales Ave (Minore Park)',
        'city' => 'Cebu City',
        'region' => 'Cebu',
        'contact' => '09181234567',
        'isActive' => 'Yes',
    ],
    'branch_003' => [
        'legacyBranchId' => 3,
        'name' => 'Landers Davao',
        'address' => 'Torres St, Poblacion District',
        'city' => 'Davao City',
        'region' => 'Davao Region',
        'contact' => '09191234567',
        'isActive' => 'Yes',
    ],
], $log);

// Sample products (subset from database.sql)
$products = [
    ['id' => 1,  'name' => 'Kirkland Signature Paper Towels', 'description' => '12 Rolls, 160 Sheets per roll', 'category' => 'Household', 'brand' => 'Kirkland', 'price' => 1695, 'stockQty' => 100, 'imageUrl' => 'kirklandsignature.png'],
    ['id' => 2,  'name' => 'Members Mark Bath Tissue', 'description' => '45 Rolls, 2-Ply', 'category' => 'Household', 'brand' => 'Members Mark', 'price' => 1350, 'stockQty' => 80, 'imageUrl' => 'membermark.png'],
    ['id' => 3,  'name' => 'Spam Classic', 'description' => '12 oz Can', 'category' => 'Pantry', 'brand' => 'Hormel', 'price' => 215, 'stockQty' => 200, 'imageUrl' => 'spamclassic.png'],
    ['id' => 4,  'name' => 'Nutella Hazelnut Spread', 'description' => '35.2 oz Jar', 'category' => 'Pantry', 'brand' => 'Ferrero', 'price' => 585, 'stockQty' => 50, 'imageUrl' => 'nutella.png'],
    ['id' => 5,  'name' => 'Folgers Classic Roast Coffee', 'description' => '51 oz Canister', 'category' => 'Beverages', 'brand' => 'Folgers', 'price' => 1150, 'stockQty' => 40, 'imageUrl' => 'https://images.unsplash.com/photo-1559525839-b184a4d698c7?w=500'],
    ['id' => 6,  'name' => 'Tide PODS Laundry Detergent', 'description' => '112 Count', 'category' => 'Household', 'brand' => 'Tide', 'price' => 1850, 'stockQty' => 60, 'imageUrl' => 'tidepods.png'],
    ['id' => 7,  'name' => 'Quaker Oats Old Fashioned', 'description' => '10 lbs Box', 'category' => 'Pantry', 'brand' => 'Quaker', 'price' => 890, 'stockQty' => 70, 'imageUrl' => 'quakeroats.png'],
    ['id' => 8,  'name' => 'Skippy Peanut Butter Creamy', 'description' => '4 lbs Jar', 'category' => 'Pantry', 'brand' => 'Skippy', 'price' => 820, 'stockQty' => 85, 'imageUrl' => 'skippy.png'],
    ['id' => 9,  'name' => 'Lays Classic Potato Chips', 'description' => '15.25 oz Bag', 'category' => 'Snacks', 'brand' => 'Lays', 'price' => 325, 'stockQty' => 120, 'imageUrl' => 'laysclassic.png'],
    ['id' => 10, 'name' => 'Oreo Chocolate Sandwich Cookies', 'description' => '5.25 lbs Box', 'category' => 'Snacks', 'brand' => 'Nabisco', 'price' => 950, 'stockQty' => 90, 'imageUrl' => 'https://images.unsplash.com/photo-1558961363-fa8fdf82db35?w=500'],
];

$productNodes = [];
foreach ($products as $p) {
    $key = 'prod_' . str_pad((string)$p['id'], 3, '0', STR_PAD_LEFT);
    $productNodes[$key] = array_merge($p, ['isAvailable' => true, 'lastUpdated' => date('c')]);
}
seedIfEmpty($fb, 'products', $productNodes, $log);

seedIfEmpty($fb, 'vouchers', [
    'vou_001' => ['Vou_ID' => 1, 'Vou_Code' => 'WELCOME10', 'Vou_DisType' => 'Percentage', 'Vou_DisValue' => 10, 'Vou_MinOrderAmt' => 1000, 'Vou_ExpiryDate' => '2026-12-31', 'Vou_IsActive' => 'Yes', 'Vou_UsageLimit' => 100],
    'vou_002' => ['Vou_ID' => 2, 'Vou_Code' => 'MINUS500', 'Vou_DisType' => 'Fixed', 'Vou_DisValue' => 500, 'Vou_MinOrderAmt' => 3000, 'Vou_ExpiryDate' => '2026-12-31', 'Vou_IsActive' => 'Yes', 'Vou_UsageLimit' => 50],
    'vou_003' => ['Vou_ID' => 3, 'Vou_Code' => 'FREEGAS', 'Vou_DisType' => 'Fixed', 'Vou_DisValue' => 200, 'Vou_MinOrderAmt' => 1500, 'Vou_ExpiryDate' => '2026-12-31', 'Vou_IsActive' => 'Yes', 'Vou_UsageLimit' => 50],
], $log);

$fb->setValue('meta/counters', [
    'product'  => 10,
    'order'    => 0,
    'voucher'  => 3,
    'payment'  => 0,
    'delivery' => 0,
    'refund'   => 0,
]);

echo "Landers2 Firebase seed\n";
echo str_repeat('-', 40) . "\n";
echo implode("\n", $log) . "\n";
echo "\nDone. Delete or protect this file after seeding.\n";
