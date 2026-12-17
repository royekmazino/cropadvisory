<?php
/**
 * CLI smoke tests for CropAdvisory logic. Run: php tests/php_smoke.php
 * Exits 0 when all assertions pass, 1 otherwise.
 */
declare(strict_types=1);

require __DIR__ . '/../includes/helpers.php';
require __DIR__ . '/../includes/crops.php';

$passed = 0;
$failed = [];

function check(string $name, bool $ok, string $detail = ''): void {
    global $passed, $failed;
    if ($ok) {
        $passed++;
    } else {
        $failed[] = $name . ($detail !== '' ? " ($detail)" : '');
    }
}

// --- Core recommender -------------------------------------------------------
$top = rank_crops('clay', 'wet', 'high')[0];
check('rank_crops clay/wet/high top is rice', $top['code'] === 'rice', $top['code']);
check('rank_crops rice score is 100.0', $top['score'] === 100.0, (string)$top['score']);

$adv = build_advisory([
    'farmer_name' => 'Test Farmer', 'crop' => 'rice', 'stage' => 'vegetative',
    'soil' => 'clay', 'season' => 'wet', 'water' => 'high', 'problem' => 'none',
    'area_ha' => 1.0,
]);
check('build_advisory fertilizer rice vegetative 1ha is N48/P0/K18',
    $adv['fertilizer'] === ['N' => 48.0, 'P' => 0.0, 'K' => 18.0],
    json_encode($adv['fertilizer']));
check('build_advisory ranking has 8 crops', count($adv['ranking']) === 8, (string)count($adv['ranking']));
check('build_advisory chosen_score is 100.0', $adv['chosen_score'] === 100.0, (string)$adv['chosen_score']);

// --- Validation -------------------------------------------------------------
$valid = validate_advisory_input([
    'farmer_name' => 'Test', 'crop' => 'rice', 'stage' => 'vegetative',
    'soil' => 'clay', 'season' => 'wet', 'water' => 'high',
    'problem' => 'none', 'area_ha' => '1',
]);
check('validate_advisory_input accepts valid input', $valid['ok'] === true, implode('; ', $valid['errors']));
$invalid = validate_advisory_input([
    'farmer_name' => 'Test', 'crop' => 'rice', 'stage' => 'vegetative',
    'soil' => 'clay', 'season' => 'wet', 'water' => 'high',
    'problem' => 'none', 'area_ha' => '0',
]);
check('validate_advisory_input rejects area 0', $invalid['ok'] === false);

// --- Kaggle nearest-centroid ------------------------------------------------
$profiles = kaggle_profiles_data();
$riceMean = $profiles['crops']['rice']['mean'];
$kTop = kaggle_rank_crops($riceMean)[0];
check('kaggle_rank_crops rice centroid ranks rice first', $kTop['label'] === 'rice', $kTop['label']);

// --- Summary ----------------------------------------------------------------
$total = $passed + count($failed);
if ($failed === []) {
    echo "PASS {$passed}/{$total}\n";
    exit(0);
}
foreach ($failed as $f) {
    echo "FAIL: {$f}\n";
}
echo "FAIL " . count($failed) . "/{$total}\n";
exit(1);
