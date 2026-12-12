<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$dirs = ['httpdocs', 'private', 'scripts', 'tests'];
$files = [];

foreach ($dirs as $dir) {
    $path = $root . '/' . $dir;
    if (!is_dir($path)) {
        continue;
    }
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path));
    foreach ($it as $file) {
        if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
            $files[] = $file->getPathname();
        }
    }
}

sort($files);
$failed = 0;
foreach ($files as $file) {
    $cmd = 'php -l ' . escapeshellarg($file) . ' 2>&1';
    exec($cmd, $out, $code);
    if ($code !== 0) {
        echo "[FAIL] {$file}\n" . implode("\n", $out) . "\n";
        $failed++;
    }
    $out = [];
}

echo sprintf("Checked %d PHP files: %d passed, %d failed.\n", count($files), count($files) - $failed, $failed);
exit($failed > 0 ? 1 : 0);
