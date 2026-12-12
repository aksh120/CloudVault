<?php
declare(strict_types=1);

namespace CloudVault;

final class View
{
    public static function render(string $template, array $data = []): void
    {
        $file = CLOUDVAULT_PRIVATE . '/templates/' . ltrim($template, '/') . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException("Template not found: {$template}");
        }
        extract($data, EXTR_SKIP);
        require $file;
    }

    public static function partial(string $partial, array $data = []): void
    {
        self::render('partials/' . ltrim($partial, '/'), $data);
    }

    public static function asset(string $path): string
    {
        return '/assets/' . ltrim($path, '/');
    }
}
