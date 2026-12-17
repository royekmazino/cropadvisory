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

// --- Helpers ----------------------------------------------------------------
check('enum_label problem low_yield', enum_label('problem', 'low_yield') === 'Low yield', enum_label('problem', 'low_yield'));
check('enum_label stage vegetative', enum_label('stage', 'vegetative') === 'Vegetative (leaf growth)', enum_label('stage', 'vegetative'));
check('enum_label unknown fallback', enum_label('x', 'foo_bar') === 'Foo bar', enum_label('x', 'foo_bar'));
check('valid_date accepts real date', valid_date('2026-12-18') === true);
check('valid_date rejects Feb 30', valid_date('2026-02-30') === false);
check('valid_date rejects month 13', valid_date('2026-13-01') === false);
check('valid_date rejects empty', valid_date('') === false);
check('csv_safe prefixes =', csv_safe('=1+1') === "'=1+1", csv_safe('=1+1'));
check('csv_safe keeps normal', csv_safe('Normal') === 'Normal');
check('csv_safe prefixes -', csv_safe('-2') === "'-2", csv_safe('-2'));
check('field_errors area_ha set on invalid area', !empty($invalid['field_errors']['area_ha']));
check('field_errors empty on valid input', ($valid['field_errors'] ?? null) === []);
$kvBad = validate_kaggle_input([
    'Nitrogen' => 80, 'phosphorus' => 40, 'potassium' => 40, 'temperature' => 26,
    'humidity' => 150, 'ph' => 6.5, 'rainfall' => 160,
]);
check('validate_kaggle_input flags humidity in field_errors', !empty($kvBad['field_errors']['humidity']));
set_flash('ok', 'Saved');
set_flash('error', 'Bad');
$fl = pull_flashes();
check('flash round-trip count 2', count($fl) === 2, (string)count($fl));
check('flash round-trip types', ($fl[0]['type'] ?? '') === 'ok' && ($fl[1]['type'] ?? '') === 'error');
check('pull_flashes clears', pull_flashes() === []);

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
