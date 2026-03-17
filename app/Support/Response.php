<?php
declare(strict_types=1);

namespace App\Support;

final class Response
{
    public static function applySecurityHeaders(): void
    {
        if (headers_sent()) {
            return;
        }

        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; media-src 'self' blob:; style-src 'self' 'unsafe-inline'; script-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }

    public static function json(string $status, array $data = [], string $msg = '', ?string $errorCode = null, int $httpCode = 200): void
    {
        self::applySecurityHeaders();
        header('Content-Type: application/json; charset=utf-8');
        http_response_code($httpCode);

        $payload = [
            'status' => $status,
            'data' => $data,
        ];

        if ($msg === '' && isset($data['msg'])) {
            $msg = (string)$data['msg'];
            unset($payload['data']['msg']);
        }

        if ($msg !== '') {
            $payload['msg'] = $msg;
            $payload['message'] = $msg;
        }

        if ($errorCode !== null) {
            $payload['error_code'] = $errorCode;
        } elseif ($status === 'error') {
            $payload['error_code'] = 'unknown_error';
        }

        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function success(array $data = [], string $msg = ''): void
    {
        self::json('success', $data, $msg, null, 200);
    }

    public static function error(string $errorCode, string $msg, int $httpCode = 400, array $data = []): void
    {
        self::json('error', $data, $msg, $errorCode, $httpCode);
    }

    public static function file(string $absolutePath, string $downloadName, string $mimeType, bool $inline = false): void
    {
        self::applySecurityHeaders();

        if (!is_file($absolutePath)) {
            self::error('file_not_found', 'File not found.', 404);
        }

        $size = (int)filesize($absolutePath);
        $safeName = preg_replace('/[^a-zA-Z0-9._\-]/', '_', $downloadName) ?: 'download.bin';
        $disposition = $inline ? 'inline' : 'attachment';

        header('Content-Type: ' . $mimeType);
        header('Content-Length: ' . (string)$size);
        header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
        header('X-Accel-Buffering: no');

        readfile($absolutePath);
        exit;
    }
}
