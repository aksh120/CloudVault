<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$outZip = $root . '/CloudVault-v1.0.0-Plesk.zip';

if (is_file($outZip)) {
    @unlink($outZip);
}

$excludePrefixes = [
    '.git/',
    '.github/',
    '.vscode/',
    'tests/.tmp/',
    'private/config.php',
    'private/data/install.lock',
    'private/data/install.token',
    'private/data/users.json',
    'private/data/settings.json',
    'private/data/statistics.json',
];

$excludeGlobs = [
    '#^private/data/(metadata|folders|shares|locks|rate-limits)/.+#',
    '#^private/storage/(users|temporary|trash|thumbnails|zip-cache)/.(?!gitkeep$)#',
    '#^private/logs/.+\.(log|jsonl)$#',
    '#^private/backups/.+\.(zip|json)$#',
    '#^httpdocs/assets/images/custom-.+#',
];

$includeRoots = ['httpdocs', 'private', 'README.md', 'INSTALL.md', 'DEPLOYMENT.md', 'SECURITY.md', 'CHANGELOG.md'];

if (class_exists('ZipArchive')) {
    $zip = new ZipArchive();
    if ($zip->open($outZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
        fwrite(STDERR, "Failed to create {$outZip}\n");
        exit(1);
    }

    $count = 0;
    foreach ($includeRoots as $item) {
        $full = $root . '/' . $item;
        if (is_file($full)) {
            $zip->addFile($full, $item);
            $count++;
            continue;
        }
        if (!is_dir($full)) {
            continue;
        }
        $it = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($full, RecursiveDirectoryIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST
        );
        foreach ($it as $f) {
            $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
            $skip = false;
            foreach ($excludePrefixes as $p) {
                if (str_starts_with($rel, $p)) {
                    $skip = true;
                    break;
                }
            }
            if (!$skip) {
                foreach ($excludeGlobs as $rx) {
                    if (preg_match($rx, $rel)) {
                        $skip = true;
                        break;
                    }
                }
            }
            if ($skip) {
                continue;
            }
            if ($f->isFile()) {
                $zip->addFile($f->getPathname(), $rel);
                $count++;
            }
        }
    }
    $zip->close();
    echo "Created {$outZip} ({$count} files, " . filesize($outZip) . " bytes).\n";
    exit(0);
}

// Fallback on Windows when php_zip.dll is not enabled in CLI php.ini (uses .NET ZipArchive with forward slashes '/')
if (DIRECTORY_SEPARATOR === '\\') {
    $stage = $root . '/tests/.tmp/pkg_' . bin2hex(random_bytes(4));
    @mkdir($stage, 0750, true);
    foreach ($includeRoots as $item) {
        $src = $root . '/' . $item;
        $dst = $stage . '/' . $item;
        if (is_file($src)) {
            copy($src, $dst);
        } elseif (is_dir($src)) {
            $it = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($src, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($it as $f) {
                $rel = str_replace('\\', '/', substr($f->getPathname(), strlen($root) + 1));
                $skip = false;
                foreach ($excludePrefixes as $p) {
                    if (str_starts_with($rel, $p)) { $skip = true; break; }
                }
                if (!$skip) {
                    foreach ($excludeGlobs as $rx) {
                        if (preg_match($rx, $rel)) { $skip = true; break; }
                    }
                }
                if ($skip) continue;
                $target = $stage . '/' . $rel;
                if ($f->isDir()) {
                    @mkdir($target, 0750, true);
                } else {
                    @mkdir(dirname($target), 0750, true);
                    copy($f->getPathname(), $target);
                }
            }
        }
    }
    $psScript = 'Add-Type -AssemblyName System.IO.Compression; Add-Type -AssemblyName System.IO.Compression.FileSystem; '
        . '$zip = [System.IO.Compression.ZipFile]::Open(' . var_export($outZip, true) . ', [System.IO.Compression.ZipArchiveMode]::Create); '
        . '$base = (Resolve-Path ' . var_export($stage, true) . ').Path; '
        . 'Get-ChildItem -Path $base -Recurse -File | ForEach-Object { '
        . '$rel = $_.FullName.Substring($base.Length + 1).Replace("\", "/"); '
        . '[System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $_.FullName, $rel, [System.IO.Compression.CompressionLevel]::Optimal) | Out-Null }; '
        . '$zip.Dispose()';
    $psCmd = 'powershell -NoProfile -Command ' . escapeshellarg($psScript);
    exec($psCmd, $out, $code);
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($stage, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($it as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
    @rmdir($stage);
    if ($code === 0 && is_file($outZip)) {
        echo "Created {$outZip} via .NET ZipArchive with POSIX '/' separators (" . filesize($outZip) . " bytes).\n";
        exit(0);
    }
}

fwrite(STDERR, "Unable to create ZIP archive: ZipArchive extension not available.\n");
exit(1);
