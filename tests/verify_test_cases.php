<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/config.php';
require_once __DIR__ . '/../src/FuzzySugeno.php';

$engine = new FuzzySugeno(getFuzzyVariablesConfig(), getFuzzyRuleBase());
$testCases = getTestCases();

echo "=== VERIFIKASI 10 SKENARIO UJI SIKEBAS (FUZZY SUGENO ORDE-NOL) ===" . PHP_EOL . PHP_EOL;

$allPassed = true;
foreach ($testCases as $tc) {
    $res = $engine->evaluate($tc['inputs']);
    $zPhp = $res['defuzzification']['weighted_average'];
    $firedCount = count($res['fired_rules']);

    echo sprintf(
        "[%s] %-48s | In=(%.2f, %.1f, %.0f) | Fired=%d | z*=%.4f (%s)",
        $tc['code'],
        $tc['category'],
        $tc['inputs']['ipk'],
        $tc['inputs']['penghasilan'],
        $tc['inputs']['prestasi'],
        $firedCount,
        $zPhp,
        $res['decision']['status']
    );

    if ($tc['is_manual'] && $tc['manual_z'] !== null) {
        $errPct = abs($zPhp - $tc['manual_z']) / $tc['manual_z'] * 100.0;
        $status = $errPct < 1.0 ? 'PASS' : 'FAIL';
        if ($errPct >= 1.0) {
            $allPassed = false;
        }
        echo sprintf(" | Manual=%.4f | Galat=%.6f%% [%s]", $tc['manual_z'], $errPct, $status);
    }

    echo PHP_EOL;
}

echo PHP_EOL . ($allPassed ? "SEMUA UJI VALIDASI MANUAL SUGENO LULUS (Galat < 1%)." : "ADA UJI VALIDASI YANG GAGAL!") . PHP_EOL;
exit($allPassed ? 0 : 1);
