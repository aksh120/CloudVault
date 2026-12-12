<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$tests = [
    $root . '/scripts/lint.php',
    $root . '/tests/unit/JsonStoreTest.php',
    $root . '/tests/unit/CoreTest.php',
    $root . '/tests/integration/InstallerTest.php',
    $root . '/tests/integration/AuthTest.php',
    $root . '/tests/integration/UploadTest.php',
    $root . '/tests/integration/FileManagerTest.php',
    $root . '/tests/integration/SharePreviewTest.php',
    $root . '/tests/integration/TempStatsTest.php',
    $root . '/tests/security/SecurityRegressionTest.php',
];

$failed = 0;
foreach ($tests as $test) {
    $rel = str_replace($root . DIRECTORY_SEPARATOR, '', $test);
    echo "==> Running {$rel}...\n";
    passthru('php ' . escapeshellarg($test), $code);
    if ($code !== 0) {
        echo "[FAIL] {$rel} exited with code {$code}\n";
        $failed++;
    }
}

echo "\nSummary: " . (count($tests) - $failed) . '/' . count($tests) . " suites passed.\n";
exit($failed > 0 ? 1 : 0);
