<?php
declare(strict_types=1);

class Upload
{
    public const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    public const DOC_MIMES = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
    ];

    
    public static function validate(array $file, bool $allowPdf = false, int $maxBytes = MAX_IMAGE_BYTES): ?string
    {
        $error = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            return match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Uploaded file exceeds the allowed size limit.',
                UPLOAD_ERR_NO_FILE => 'Please select a file to upload.',
                default => 'File upload failed. Please try again.',
            };
        }

        $tmpPath = (string)($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_file($tmpPath)) {
            return 'Uploaded file could not be verified.';
        }

        $size = (int)($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            $mb = round($maxBytes / (1024 * 1024), 1);
            return "File size must be between 1 byte and {$mb} MB.";
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmpPath);
        $allowed = $allowPdf ? self::DOC_MIMES : self::IMAGE_MIMES;

        if (!isset($allowed[$mime])) {
            return $allowPdf
                ? 'Only JPG, PNG, WEBP images or PDF documents are allowed.'
                : 'Only JPG, PNG, or WEBP images are allowed.';
        }

        $origExt = strtolower(pathinfo((string)($file['name'] ?? ''), PATHINFO_EXTENSION));
        $validExts = $allowPdf ? ['jpg', 'jpeg', 'png', 'webp', 'pdf'] : ['jpg', 'jpeg', 'png', 'webp'];
        if ($origExt !== '' && !in_array($origExt, $validExts, true)) {
            return 'File extension does not match an allowed file type.';
        }

        return null;
    }

    
    public static function store(array $file, string $subdir, bool $private = false, bool $allowPdf = false): string
    {
        $maxBytes = $allowPdf ? MAX_DOC_BYTES : MAX_IMAGE_BYTES;
        $err = self::validate($file, $allowPdf, $maxBytes);
        if ($err !== null) {
            throw new RuntimeException($err);
        }

        $tmpPath = (string)$file['tmp_name'];
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = (string)$finfo->file($tmpPath);
        $allowed = $allowPdf ? self::DOC_MIMES : self::IMAGE_MIMES;
        $ext = $allowed[$mime];

        $safeSubdir = trim(str_replace(['..', '\\'], ['', '/'], $subdir), '/');
        $baseDir = $private ? (STORAGE_ROOT . '/private/' . $safeSubdir) : (PUBLIC_ROOT . '/uploads/' . $safeSubdir);
        if (!is_dir($baseDir)) {
            mkdir($baseDir, 0775, true);
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $ext;
        $dest = $baseDir . '/' . $filename;

        $moved = is_uploaded_file($tmpPath)
            ? move_uploaded_file($tmpPath, $dest)
            : copy($tmpPath, $dest);

        if (!$moved) {
            throw new RuntimeException('Failed to save uploaded file.');
        }

        return $safeSubdir . '/' . $filename;
    }

    public static function delete(?string $relativePath, bool $private = false): void
    {
        if ($relativePath === null || $relativePath === '' || str_contains($relativePath, '..')) {
            return;
        }
        $base = $private ? (STORAGE_ROOT . '/private/') : (PUBLIC_ROOT . '/uploads/');
        $full = $base . ltrim($relativePath, '/');
        
        if (str_contains(basename($full), 'demo-') || str_contains(basename($full), 'sample')) {
            return;
        }
        if (is_file($full)) {
            @unlink($full);
        }
    }

    public static function hasFile(array $files, string $key): bool
    {
        return isset($files[$key]) && is_array($files[$key]) && ((int)($files[$key]['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE);
    }
}
