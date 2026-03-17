<?php
declare(strict_types=1);

namespace App\Services;

final class FileStorage
{
    private string $rootDir;

    public function __construct(string $projectRoot, string $uploadsDir)
    {
        $this->rootDir = rtrim($projectRoot, DIRECTORY_SEPARATOR);

        if (!is_dir($uploadsDir)) {
            @mkdir($uploadsDir, 0775, true);
        }
    }

    /**
     * @return array{path:string, kind:string, mime_type:string, file_size:int, filename:string}
     */
    public function storeUploaded(array $file, string $prefix, ?string $requestedKind = null): ?array
    {
        if (empty($file['name']) || empty($file['tmp_name']) || !is_uploaded_file((string)$file['tmp_name'])) {
            return null;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file((string)$file['tmp_name']);
        $size = (int)($file['size'] ?? 0);

        $allowed = [
            'image/jpeg' => ['ext' => 'jpg', 'max' => 8 * 1024 * 1024, 'kind' => 'image'],
            'image/png' => ['ext' => 'png', 'max' => 8 * 1024 * 1024, 'kind' => 'image'],
            'image/webp' => ['ext' => 'webp', 'max' => 8 * 1024 * 1024, 'kind' => 'image'],
            'image/gif' => ['ext' => 'gif', 'max' => 8 * 1024 * 1024, 'kind' => 'image'],
            'application/pdf' => ['ext' => 'pdf', 'max' => 25 * 1024 * 1024, 'kind' => 'file'],
            'text/plain' => ['ext' => 'txt', 'max' => 25 * 1024 * 1024, 'kind' => 'file'],
            'text/csv' => ['ext' => 'csv', 'max' => 25 * 1024 * 1024, 'kind' => 'file'],
            'application/zip' => ['ext' => 'zip', 'max' => 25 * 1024 * 1024, 'kind' => 'file'],
            'application/x-rar-compressed' => ['ext' => 'rar', 'max' => 25 * 1024 * 1024, 'kind' => 'file'],
            'application/vnd.rar' => ['ext' => 'rar', 'max' => 25 * 1024 * 1024, 'kind' => 'file'],
            'application/msword' => ['ext' => 'doc', 'max' => 25 * 1024 * 1024, 'kind' => 'file'],
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => ['ext' => 'docx', 'max' => 25 * 1024 * 1024, 'kind' => 'file'],
            'application/vnd.ms-excel' => ['ext' => 'xls', 'max' => 25 * 1024 * 1024, 'kind' => 'file'],
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet' => ['ext' => 'xlsx', 'max' => 25 * 1024 * 1024, 'kind' => 'file'],
            'audio/webm' => ['ext' => 'webm', 'max' => 10 * 1024 * 1024, 'kind' => 'voice'],
            'audio/ogg' => ['ext' => 'ogg', 'max' => 10 * 1024 * 1024, 'kind' => 'voice'],
            'audio/mpeg' => ['ext' => 'mp3', 'max' => 10 * 1024 * 1024, 'kind' => 'voice'],
            'audio/wav' => ['ext' => 'wav', 'max' => 10 * 1024 * 1024, 'kind' => 'voice'],
            'audio/x-wav' => ['ext' => 'wav', 'max' => 10 * 1024 * 1024, 'kind' => 'voice'],
            'audio/mp4' => ['ext' => 'm4a', 'max' => 10 * 1024 * 1024, 'kind' => 'voice'],
        ];

        if (!isset($allowed[$mime])) {
            return null;
        }

        $rule = $allowed[$mime];
        if ($size <= 0 || $size > (int)$rule['max']) {
            return null;
        }

        $kind = (string)$rule['kind'];
        if ($requestedKind === 'voice' && $kind !== 'voice') {
            return null;
        }

        if (!is_dir($this->rootDir . DIRECTORY_SEPARATOR . 'uploads')) {
            @mkdir($this->rootDir . DIRECTORY_SEPARATOR . 'uploads', 0775, true);
        }

        $safePrefix = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $prefix) ?: 'file';
        $storedFileName = $safePrefix . '_' . bin2hex(random_bytes(12)) . '.' . (string)$rule['ext'];
        $relativePath = 'uploads/' . $storedFileName;
        $absolutePath = $this->rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relativePath);

        if (!move_uploaded_file((string)$file['tmp_name'], $absolutePath)) {
            return null;
        }

        $originalName = (string)($file['name'] ?? 'file.' . $rule['ext']);

        return [
            'path' => $relativePath,
            'kind' => $kind,
            'mime_type' => $mime,
            'file_size' => $size,
            'filename' => $originalName,
        ];
    }

    public function absolutePath(string $relativePath): string
    {
        $safe = str_replace('\\', '/', ltrim($relativePath, '/\\'));
        return $this->rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $safe);
    }
}
