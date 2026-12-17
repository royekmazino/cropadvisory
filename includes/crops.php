<?php
/**
 * Crop knowledge base + computational logic.
 * Technique: weighted multi-criteria suitability scoring (Data Science /
 * recommendation) - soil 35% + season 35% + water availability 30%,
 * plus a stage-based fertilizer requirement calculation.
 * Scores per crop/factor are expert-assigned from general agronomy
 * references (PhilRice / DA crop guides) - NOT learned from a dataset.
 * The identical logic is mirrored in app.py for the Python preview.
 */

function crop_catalog(): array {
    return [
        'rice' => [
            'name' => 'Rice (Palay)', 'scientific' => 'Oryza sativa',
            'season_text' => 'Wet season (Jun-Nov) main crop; irrigated dry season also possible',
            'harvest_days' => '110-130 days', 'ph' => '5.5 - 6.5', 'temperature' => '25-35 C',
            'water' => 'Needs standing water 2-5 cm during vegetative stage', 'spacing' => '20 x 20 cm',
            'npk' => ['N' => 120, 'P' => 60, 'K' => 60], 'water_demand' => 'high',
            'soil_scores' => ['loamy' => 85, 'clay' => 100, 'sandy' => 40, 'clay_loam' => 95],
            'season_scores' => ['wet' => 100, 'dry' => 80, 'transition' => 85],
            'pests' => 'Brown planthopper, Stem borer, Rice black bug',
            'diseases' => 'Blast, Bacterial leaf blight, Tungro virus',
            'tips' => 'Level the field well for uniform water · Use certified NSIC varieties · Drain field 2 weeks before harvest',
        ],
        'corn' => [
            'name' => 'Corn (Mais)', 'scientific' => 'Zea mays',
            'season_text' => 'Dry season (Nov-Feb) and wet season (Jun-Aug) planting',
            'harvest_days' => '90-120 days', 'ph' => '5.5 - 7.0', 'temperature' => '21-30 C',
            'water' => 'Moderate; critical at silking stage', 'spacing' => '75 x 25 cm',
            'npk' => ['N' => 120, 'P' => 60, 'K' => 40], 'water_demand' => 'medium',
            'soil_scores' => ['loamy' => 100, 'clay' => 70, 'sandy' => 75, 'clay_loam' => 90],
            'season_scores' => ['wet' => 75, 'dry' => 100, 'transition' => 85],
            'pests' => 'Corn earworm, Fall armyworm, Cutworm',
            'diseases' => 'Downy mildew, Leaf blight, Smut',
            'tips' => 'Side-dress nitrogen at 30 and 60 days after planting · Avoid waterlogging',
        ],
        'tomato' => [
            'name' => 'Tomato (Kamatis)', 'scientific' => 'Solanum lycopersicum',
            'season_text' => 'Dry season (Oct-Jan) best; year-round with support',
            'harvest_days' => '70-90 days from transplanting', 'ph' => '6.0 - 6.8', 'temperature' => '20-30 C',
            'water' => 'Regular deep watering; avoid wetting leaves', 'spacing' => '50 x 60 cm, trellised',
            'npk' => ['N' => 90, 'P' => 60, 'K' => 90], 'water_demand' => 'medium',
            'soil_scores' => ['loamy' => 100, 'clay' => 60, 'sandy' => 85, 'clay_loam' => 90],
            'season_scores' => ['wet' => 45, 'dry' => 100, 'transition' => 70],
            'pests' => 'Fruit borer, Aphids, Whitefly',
            'diseases' => 'Bacterial wilt, Early blight, Damping-off',
            'tips' => 'Stake plants early · Mulch to prevent soil-splash diseases · Rotate with non-solanaceous crops',
        ],
        'banana' => [
            'name' => 'Banana (Saging)', 'scientific' => 'Musa spp.',
            'season_text' => 'Plant at start of rainy season (Jun-Jul)',
            'harvest_days' => '9-12 months', 'ph' => '5.5 - 6.5', 'temperature' => '26-30 C',
            'water' => 'High; at least 25 mm/week', 'spacing' => '3 x 3 m',
            'npk' => ['N' => 200, 'P' => 50, 'K' => 300], 'water_demand' => 'high',
            'soil_scores' => ['loamy' => 100, 'clay' => 85, 'sandy' => 60, 'clay_loam' => 90],
            'season_scores' => ['wet' => 95, 'dry' => 75, 'transition' => 90],
            'pests' => 'Banana weevil, Nematodes, Thrips',
            'diseases' => 'Panama disease, Sigatoka leaf spot, Moko disease',
            'tips' => 'Use clean tissue-cultured seedlings · Remove infected plants immediately',
        ],
        'mango' => [
            'name' => 'Mango (Mangga)', 'scientific' => 'Mangifera indica',
            'season_text' => 'Flowering induced Nov-Feb (dry, cool nights)',
            'harvest_days' => '120-150 days from flowering', 'ph' => '5.5 - 7.5', 'temperature' => '24-30 C',
            'water' => 'Low-moderate; dry spell before flowering helps induce blooms', 'spacing' => '8-10 x 8-10 m',
            'npk' => ['N' => 100, 'P' => 50, 'K' => 100], 'water_demand' => 'low',
            'soil_scores' => ['loamy' => 95, 'clay' => 75, 'sandy' => 100, 'clay_loam' => 85],
            'season_scores' => ['wet' => 50, 'dry' => 100, 'transition' => 80],
            'pests' => 'Mango hopper, Fruit fly, Mealybugs',
            'diseases' => 'Anthracnose, Powdery mildew, Stem-end rot',
            'tips' => 'Bag fruits to prevent fruit fly · Prune after harvest',
        ],
        'coconut' => [
            'name' => 'Coconut (Niyog)', 'scientific' => 'Cocos nucifera',
            'season_text' => 'Plant at onset of rains (Jun-Aug)',
            'harvest_days' => '6-7 years to first harvest, then year-round', 'ph' => '5.0 - 8.0', 'temperature' => '27-30 C',
            'water' => 'Moderate; tolerant to short drought once established', 'spacing' => '7-9 x 7-9 m (triangular)',
            'npk' => ['N' => 150, 'P' => 50, 'K' => 200], 'water_demand' => 'low',
            'soil_scores' => ['loamy' => 90, 'clay' => 80, 'sandy' => 100, 'clay_loam' => 80],
            'season_scores' => ['wet' => 85, 'dry' => 85, 'transition' => 90],
            'pests' => 'Rhinoceros beetle, Coconut scale insect',
            'diseases' => 'Lethal yellowing, Bud rot, Leaf blight',
            'tips' => 'Remove beetles from crown regularly · Plant cover crops between rows',
        ],
        'eggplant' => [
            'name' => 'Eggplant (Talong)', 'scientific' => 'Solanum melongena',
            'season_text' => 'Year-round; best in dry season (Nov-Feb)',
            'harvest_days' => '60-80 days from transplanting', 'ph' => '5.5 - 6.5', 'temperature' => '21-30 C',
            'water' => 'Keep soil consistently moist', 'spacing' => '50 x 60 cm',
            'npk' => ['N' => 90, 'P' => 60, 'K' => 60], 'water_demand' => 'medium',
            'soil_scores' => ['loamy' => 100, 'clay' => 65, 'sandy' => 85, 'clay_loam' => 90],
            'season_scores' => ['wet' => 55, 'dry' => 100, 'transition' => 75],
            'pests' => 'Fruit & shoot borer, Aphids, Leafhopper',
            'diseases' => 'Bacterial wilt, Phomopsis blight',
            'tips' => 'Use wilt-resistant varieties in problem areas · Harvest young fruits frequently',
        ],
        'okra' => [
            'name' => 'Okra', 'scientific' => 'Abelmoschus esculentus',
            'season_text' => 'Warm months; sow Feb-Jun and Aug-Oct',
            'harvest_days' => '45-60 days', 'ph' => '6.0 - 6.8', 'temperature' => '24-35 C',
            'water' => 'Moderate; critical at flowering', 'spacing' => '40 x 30 cm',
            'npk' => ['N' => 60, 'P' => 40, 'K' => 40], 'water_demand' => 'medium',
            'soil_scores' => ['loamy' => 100, 'clay' => 70, 'sandy' => 90, 'clay_loam' => 85],
            'season_scores' => ['wet' => 70, 'dry' => 95, 'transition' => 85],
            'pests' => 'Fruit borer, Aphids, Whitefly',
            'diseases' => 'Yellow vein mosaic virus, Powdery mildew',
            'tips' => 'Harvest every 2-3 days · Soak seeds overnight before sowing',
        ],
    ];
}

const WATER_MATCH = [
    'high'   => ['low' => 30, 'medium' => 60, 'high' => 100],
    'medium' => ['low' => 55, 'medium' => 100, 'high' => 90],
    'low'    => ['low' => 100, 'medium' => 90, 'high' => 70],
];

function stage_catalog(): array {
    return [
        'seedling'   => ['label' => 'Seedling / Early growth', 'N' => 0.4, 'P' => 1.0, 'K' => 0.3,
                         'advice' => 'Focus on phosphorus for root development. Apply basal fertilizer before/at transplanting.'],
        'vegetative' => ['label' => 'Vegetative (leaf growth)', 'N' => 0.4, 'P' => 0.0, 'K' => 0.3,
                         'advice' => 'Apply nitrogen now for canopy growth. Side-dress/broadcast before rain or irrigation.'],
        'flowering'  => ['label' => 'Flowering', 'N' => 0.2, 'P' => 0.0, 'K' => 0.4,
                         'advice' => 'Shift to potassium for flowering/fruit set. Avoid excess nitrogen.'],
        'fruiting'   => ['label' => 'Fruiting / Maturity', 'N' => 0.0, 'P' => 0.0, 'K' => 0.0,
                         'advice' => 'Little to no fertilizer now. Focus on consistent water and timely harvest.'],
    ];
}

function soil_advice_map(): array {
    return [
        'loamy'     => 'Loamy soil is ideal for most crops. Maintain with compost/manure.',
        'clay'      => 'Clay holds water/nutrients but drains poorly. Add organic matter, use raised beds, avoid working wet clay.',
        'sandy'     => 'Sandy soil drains fast and leaches nutrients. Fertilize in smaller frequent doses; add compost.',
        'clay_loam' => 'Clay loam is good but can compact. Add organic matter; avoid heavy equipment when wet.',
    ];
}

function season_advice_map(): array {
    return [
        'wet'        => 'Wet season (tag-ulan, Jun-Nov): open drainage canals, watch fungal diseases, avoid fertilizing right before heavy rain.',
        'dry'        => 'Dry season (tag-araw, Dec-May): irrigate early morning/late afternoon, mulch to conserve moisture.',
        'transition' => 'Transition months: weather is erratic - check forecasts daily and be ready to irrigate or drain.',
    ];
}

function problem_advice_map(): array {
    return [
        'none'      => 'No problem reported. Inspect leaves (incl. undersides) twice a week and keep a farm logbook.',
        'pests'     => 'Pests: identify first; start with neem/chili-garlic spray, sticky traps, handpicking; conserve beneficial insects. Use DA-registered pesticide at label dose with PPE only if severe, observing pre-harvest interval.',
        'disease'   => 'Disease: remove and destroy infected plants (do not compost), improve spacing/airflow, avoid overhead watering, rotate crops next season.',
        'yellowing' => 'Yellow leaves = nitrogen deficiency OR overwatering. Check soil moisture first, then side-dress nitrogen if dry and older leaves yellow first.',
        'wilting'   => 'Wilting in moist soil suggests bacterial wilt/root problems. Remove wilted plants with roots, disinfect tools, plant resistant varieties next season.',
        'low_yield' => 'Low-yield checklist: seed quality, spacing, planting date, soil-test nutrients, water stress at flowering, unmanaged pests at flowering/fruiting.',
    ];
}

function rating_label(float $score): string {
    if ($score >= 80) return 'Highly suitable';
    if ($score >= 60) return 'Moderately suitable';
    if ($score >= 40) return 'Marginally suitable';
    return 'Not suitable';
}

/** Weighted suitability score (0-100) for one crop under given conditions. */
function suitability_score(array $crop, string $soil, string $season, string $water): float {
    $s = $crop['soil_scores'][$soil] ?? 50;
    $e = $crop['season_scores'][$season] ?? 50;
    $w = WATER_MATCH[$crop['water_demand']][$water] ?? 60;
    return round(0.35 * $s + 0.35 * $e + 0.30 * $w, 1);
}

/** All crops ranked best-first for the given farm conditions. */
function rank_crops(string $soil, string $season, string $water): array {
    $ranked = [];
    foreach (crop_catalog() as $code => $crop) {
        $score = suitability_score($crop, $soil, $season, $water);
        $ranked[] = ['code' => $code, 'name' => $crop['name'], 'score' => $score, 'rating' => rating_label($score)];
    }
    usort($ranked, static function ($a, $b) {
        return ($b['score'] <=> $a['score']) ?: strcmp($a['name'], $b['name']);
    });
    return $ranked;
}

/**
 * Validate raw advisory input server-side.
 * @return array{ok:bool, errors:string[], data:array}
 */
function validate_advisory_input(array $in): array {
    $errors = [];
    $fieldErrors = [];
    $fail = static function (string $field, string $message) use (&$errors, &$fieldErrors): void {
        $errors[] = $message;
        $fieldErrors[$field][] = $message;
    };
    $data = [
        'farmer_name' => trim((string)($in['farmer_name'] ?? '')),
        'crop'        => (string)($in['crop'] ?? 'rice'),
        'stage'       => (string)($in['stage'] ?? 'vegetative'),
        'soil'        => (string)($in['soil'] ?? 'loamy'),
        'season'      => (string)($in['season'] ?? 'dry'),
        'water'       => (string)($in['water'] ?? 'medium'),
        'problem'     => (string)($in['problem'] ?? 'none'),
        'area_ha'     => filter_var($in['area_ha'] ?? null, FILTER_VALIDATE_FLOAT),
    ];
    if (mb_strlen($data['farmer_name']) > 100) $fail('farmer_name', 'Farmer name must be 100 characters or less.');
    if (!isset(crop_catalog()[$data['crop']])) $fail('crop', 'Please select a valid crop.');
    if (!isset(stage_catalog()[$data['stage']])) $fail('stage', 'Please select a valid growth stage.');
    if (!isset(soil_advice_map()[$data['soil']])) $fail('soil', 'Please select a valid soil type.');
    if (!isset(season_advice_map()[$data['season']])) $fail('season', 'Please select a valid season.');
    if (!isset(WATER_MATCH['high'][$data['water']])) $fail('water', 'Please select a valid water availability.');
    if (!isset(problem_advice_map()[$data['problem']])) $fail('problem', 'Please select a valid problem.');
    if ($data['area_ha'] === false || $data['area_ha'] < 0.01 || $data['area_ha'] > 1000) {
        $fail('area_ha', 'Farm area must be a number between 0.01 and 1000 hectares.');
        $data['area_ha'] = 1.0;
    }
    return ['ok' => $errors === [], 'errors' => $errors, 'data' => $data, 'field_errors' => $fieldErrors];
}

/** Build the full advisory (ranking + detailed advice) for validated input. */
function build_advisory(array $d): array {
    $crop  = crop_catalog()[$d['crop']];
    $stage = stage_catalog()[$d['stage']];
    $npk = [
        'N' => round($crop['npk']['N'] * $stage['N'] * $d['area_ha'], 1),
        'P' => round($crop['npk']['P'] * $stage['P'] * $d['area_ha'], 1),
        'K' => round($crop['npk']['K'] * $stage['K'] * $d['area_ha'], 1),
    ];
    $ranking = rank_crops($d['soil'], $d['season'], $d['water']);
    $chosen = null;
    foreach ($ranking as $r) { if ($r['code'] === $d['crop']) { $chosen = $r; break; } }
    return [
        'input' => $d, 'crop' => $crop, 'crop_code' => $d['crop'],
        'stage_label' => $stage['label'], 'stage_advice' => $stage['advice'],
        'soil_advice' => soil_advice_map()[$d['soil']],
        'season_advice' => season_advice_map()[$d['season']],
        'problem_advice' => problem_advice_map()[$d['problem']],
        'ranking' => $ranking, 'chosen_score' => $chosen['score'], 'chosen_rating' => $chosen['rating'],
        'fertilizer' => $npk,
        'fertilizer_note' => sprintf(
            'For %s ha at %s stage: approx. N %s kg, P2O5 %s kg, K2O %s kg. Convert to 50-kg bags of your fertilizer (e.g. urea 46-0-0, complete 14-14-14); confirm with a soil test if possible.',
            rtrim(rtrim(number_format($d['area_ha'], 2), '0'), '.'), $stage['label'], $npk['N'], $npk['P'], $npk['K']
        ),
    ];
}

/* ---------------------------------------------------------------------------
 * Kaggle dataset-based recommender (nearest centroid).
 * Profiles generated by prepare_data.py from data/Crop_recommendation.csv
 * (Kaggle "Crop Recommendation", 2,200 rows / 22 crops x 100).
 * Held-out accuracy (evaluation_kaggle.py): 381/440 = 86.6%.
 * ------------------------------------------------------------------------- */

function kaggle_profiles_data(): array {
    static $profiles = null;
    if ($profiles === null) {
        $profiles = require __DIR__ . '/kaggle_profiles.php';
    }
    return $profiles;
}

/**
 * Validate optional soil-test/weather inputs for the Kaggle recommender.
 * @return array{ok:bool, errors:string[], data:array<string,float>}
 */
function validate_kaggle_input(array $in): array {
    $ranges = [
        'Nitrogen' => [0, 500], 'phosphorus' => [0, 500], 'potassium' => [0, 500],
        'temperature' => [-10, 60], 'humidity' => [0, 100], 'ph' => [0, 14], 'rainfall' => [0, 2000],
    ];
    $errors = [];
    $fieldErrors = [];
    $data = [];
    foreach ($ranges as $feature => [$min, $max]) {
        $v = filter_var($in[$feature] ?? null, FILTER_VALIDATE_FLOAT);
        if ($v === false || $v < $min || $v > $max) {
            $msg = "Soil-test input '$feature' must be a number between $min and $max.";
            $errors[] = $msg;
            $fieldErrors[$feature][] = $msg;
        } else {
            $data[$feature] = $v;
        }
    }
    return ['ok' => $errors === [], 'errors' => $errors, 'data' => $data, 'field_errors' => $fieldErrors];
}

/** Rank all 22 Kaggle crops by standardized distance to their centroids. */
function kaggle_rank_crops(array $features): array {
    $profiles = kaggle_profiles_data();
    $names = ['Nitrogen', 'phosphorus', 'potassium', 'temperature', 'humidity', 'ph', 'rainfall'];
    $ranked = [];
    foreach ($profiles['crops'] as $label => $crop) {
        $sum = 0.0;
        foreach ($names as $f) {
            $diff = ((float)$features[$f] - $crop['mean'][$f]) / $profiles['std'][$f];
            $sum += $diff * $diff;
        }
        $d = sqrt($sum / count($names));
        $ranked[] = ['label' => $label, 'distance' => round($d, 3), 'score' => round(100 / (1 + $d), 1)];
    }
    usort($ranked, static function ($a, $b) {
        return ($a['distance'] <=> $b['distance']) ?: strcmp($a['label'], $b['label']);
    });
    return $ranked;
}

/** Typical days-to-harvest (midpoint of catalog range; null = perennial). */
function harvest_days_for(string $code): ?int {
    return [
        'rice' => 120, 'corn' => 105, 'tomato' => 80, 'banana' => 320,
        'mango' => 135, 'coconut' => null, 'eggplant' => 70, 'okra' => 52,
    ][$code] ?? null;
}

/** Expected harvest date (Y-m-d) for a planting/base date, or null. */
function expected_harvest_date(DateTimeImmutable $from, string $code): ?string {
    $days = harvest_days_for($code);
    if ($days === null) return null;
    return $from->modify("+{$days} days")->format('Y-m-d');
}

/** Create an in-app reminder notification for a user. */
function create_notification(PDO $pdo, int $userId, string $title, string $message, string $remindDate): void {
    try {
        $stmt = $pdo->prepare('INSERT INTO notifications (user_id, title, message, remind_date) VALUES (?, ?, ?, ?)');
        $stmt->execute([$userId, mb_substr($title, 0, 150), mb_substr($message, 0, 500), $remindDate]);
    } catch (PDOException $e) {
        error_log('CropAdvisory notification failed: ' . $e->getMessage());
    }
}
