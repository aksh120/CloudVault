<?php
declare(strict_types=1);

namespace CloudVault;

final class Response
{
    public static function json(bool $success, string $message, mixed $data = null, int $status = 200, ?string $errorCode = null): never
    {
        if (!headers_sent()) {
            http_response_code($status);
            header('Content-Type: application/json; charset=utf-8');
            header('Cache-Control: no-store, no-cache, must-revalidate');
        }
        $payload = [
            'success' => $success,
            'message' => $message,
        ];
        if ($success) {
            $payload['data'] = $data;
        } else {
            $payload['error_code'] = $errorCode ?? 'ERROR';
            if ($data !== null) {
                $payload['data'] = $data;
            }
        }
        echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function success(string $message, mixed $data = null, int $status = 200): never
    {
        self::json(true, $message, $data, $status);
    }

    public static function error(string $message, string $errorCode = 'BAD_REQUEST', int $status = 400, mixed $data = null): never
    {
        self::json(false, $message, $data, $status, $errorCode);
    }

    public static function redirect(string $location, int $status = 302): never
    {
        if (!headers_sent()) {
            header('Location: ' . $location, true, $status);
        }
        exit;
    }

    public static function jsonInput(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
