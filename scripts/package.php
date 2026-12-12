<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$standardZip = $root . '/CloudVault-v1.0.0-Plesk.zip';
$subdomainZip = $root . '/CloudVault-v1.0.0-Plesk-Subdomain.zip';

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

function collectPackageFiles(string $root, array $includeRoots, array $excludePrefixes, array $excludeGlobs): array
{
    $files = [];
    foreach ($includeRoots as $item) {
        $full = $root . '/' . $item;
        if (is_file($full)) {
            $files[$item] = $full;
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
            if (!$skip && $f->isFile()) {
                $files[$rel] = $f->getPathname();
            }
        }
    }
    ksort($files);
    return $files;
}

function transformForSubdomain(string $rel, string $content): array
{
    if (str_starts_with($rel, 'httpdocs/')) {
        $targetRel = substr($rel, strlen('httpdocs/'));
        if ($targetRel === '.htaccess') {
            $content = str_replace(
                "RewriteRule ^assets/.*\\.(php|phtml|php[3-8]|phar)\$ - [F,L,NC]",
                "RewriteRule ^private/ - [F,L,NC]\n    RewriteRule ^assets/.*\\.(php|phtml|php[3-8]|phar)\$ - [F,L,NC]",
                $content
            );
        } elseif (str_ends_with($targetRel, '.php')) {
            if (str_contains($targetRel, '/')) {
                $content = str_replace(
                    "require_once dirname(__DIR__, 2) . '/private/includes/bootstrap.php';",
                    "require_once dirname(__DIR__) . '/private/includes/bootstrap.php';",
                    $content
                );
            } else {
                $content = str_replace(
                    "require_once dirname(__DIR__) . '/private/includes/bootstrap.php';",
                    "require_once __DIR__ . '/private/includes/bootstrap.php';",
                    $content
                );
            }
        }
        return [$targetRel, $content];
    }

    if ($rel === 'private/includes/bootstrap.php') {
        $content = str_replace("define('CLOUDVAULT_PUBLIC', CLOUDVAULT_ROOT . '/httpdocs');", "define('CLOUDVAULT_PUBLIC', CLOUDVAULT_ROOT);", $content);
    }

    return [$rel, $content];
}

function writeZipArchive(string $outZip, array $entries): void
{
    if (is_file($outZip)) {
        @unlink($outZip);
    }

    if (class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($outZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            fwrite(STDERR, "Failed to create {$outZip}\n");
            exit(1);
        }
        foreach ($entries as $rel => $contentOrPath) {
            if (str_starts_with($contentOrPath, '__RAW__:')) {
                $zip->addFromString($rel, substr($contentOrPath, 8));
            } else {
                $zip->addFile($contentOrPath, $rel);
            }
        }
        $zip->close();
        echo "Created {$outZip} (" . count($entries) . " files, " . filesize($outZip) . " bytes).\n";
        return;
    }

    if (DIRECTORY_SEPARATOR === '\\') {
        $stage = dirname(__DIR__) . '/tests/.tmp/pkg_' . bin2hex(random_bytes(4));
        @mkdir($stage, 0750, true);
        foreach ($entries as $rel => $contentOrPath) {
            $target = $stage . '/' . $rel;
            @mkdir(dirname($target), 0750, true);
            if (str_starts_with($contentOrPath, '__RAW__:')) {
                file_put_contents($target, substr($contentOrPath, 8));
            } else {
                copy($contentOrPath, $target);
            }
        }
        $psScript = 'Add-Type -AssemblyName System.IO.Compression; Add-Type -AssemblyName System.IO.Compression.FileSystem; '
            . '$zip = [System.IO.Compression.ZipFile]::Open(' . var_export($outZip, true) . ', [System.IO.Compression.ZipArchiveMode]::Create); '
            . '$base = (Resolve-Path ' . var_export($stage, true) . ').Path; '
            . 'Get-ChildItem -Path $base -Recurse -File | ForEach-Object { '
            . '$rel = $_.FullName.Substring($base.Length + 1).Replace("\", "/"); '
            . '[System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $_.FullName, $rel, [System.IO.Compression.CompressionLevel]::Optimal) | Out-Null }; '
            . '$zip.Dispose()';
        exec('powershell -NoProfile -Command ' . escapeshellarg($psScript), $out, $code);
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($stage, RecursiveDirectoryIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($it as $f) { $f->isDir() ? @rmdir($f->getPathname()) : @unlink($f->getPathname()); }
        @rmdir($stage);
        if ($code === 0 && is_file($outZip)) {
            echo "Created {$outZip} (" . count($entries) . " files, " . filesize($outZip) . " bytes).\n";
            return;
        }
    }

    fwrite(STDERR, "Unable to create ZIP archive: ZipArchive extension not available.\n");
    exit(1);
}

$files = collectPackageFiles($root, $includeRoots, $excludePrefixes, $excludeGlobs);
writeZipArchive($standardZip, $files);

$subEntries = [];
foreach ($files as $rel => $path) {
    $raw = file_get_contents($path);
    [$newRel, $newContent] = transformForSubdomain($rel, $raw !== false ? $raw : '');
    $subEntries[$newRel] = '__RAW__:' . $newContent;
}
writeZipArchive($subdomainZip, $subEntries);
