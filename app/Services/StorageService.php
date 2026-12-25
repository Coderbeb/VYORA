<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class StorageService
{
    public const MAX_IMAGE_BYTES = 5 * 1024 * 1024; // 5MB

    /**
     * Detect MIME type directly via finfo without relying on PHP is_readable(),
     * which can falsely return false on Windows ACL paths.
     */
    public static function detectMimeType(string $path): ?string
    {
        if (!is_file($path)) {
            return null;
        }
        $mime = null;
        if (class_exists(\finfo::class)) {
            $finfo = @new \finfo(\FILEINFO_MIME_TYPE);
            $detected = @$finfo->file($path);
            if (is_string($detected) && $detected !== '') {
                $mime = strtolower(trim(explode(';', $detected)[0]));
            }
        }
        if (!$mime) {
            $info = @getimagesize($path);
            if (is_array($info) && !empty($info['mime'])) {
                $mime = strtolower((string) $info['mime']);
            }
        }
        return $mime;
    }

    /**
     * Strictly validate an uploaded image using real bytes (finfo + getimagesize),
     * double-extension checks, and size limit.
     *
     * @return array{mime: string, extension: string, realPath: string}
     */
    public static function validateImageUpload(UploadedFile $file, int $maxBytes = self::MAX_IMAGE_BYTES): array
    {
        if (in_array($file->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) {
            $limit = ini_get('upload_max_filesize') ?: '2M';
            throw new \InvalidArgumentException("Image exceeds the server upload limit ({$limit}). Please choose a smaller image.");
        }

        if (!$file->isValid()) {
            throw new \InvalidArgumentException('No valid image file was uploaded.');
        }

        $realPath = $file->getRealPath() ?: $file->getPathname();
        if (!$realPath || !is_file($realPath)) {
            throw new \InvalidArgumentException('Uploaded image file could not be accessed.');
        }

        $size = @filesize($realPath);
        if ($size === false || $size <= 0) {
            throw new \InvalidArgumentException('Uploaded image file is empty.');
        }
        if ($size > $maxBytes) {
            $maxMb = round($maxBytes / (1024 * 1024), 1);
            throw new \InvalidArgumentException("Image size must be {$maxMb}MB or smaller.");
        }

        $origName = (string) $file->getClientOriginalName();
        if (preg_match('/\.(php\d*|phtml|phar|pl|py|cgi|sh|bash|exe|bat|cmd|vbs|js|mjs|svg|html?|msi)(\.|$)/i', $origName)) {
            throw new \InvalidArgumentException('Executable or unsafe files cannot be uploaded. Use PNG, JPG, WebP, or GIF.');
        }

        $extension = strtolower((string) $file->getClientOriginalExtension());
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'];
        if ($extension !== '' && !in_array($extension, $allowedExtensions, true)) {
            throw new \InvalidArgumentException('Supported image formats: PNG, JPG, WebP, GIF.');
        }

        $mime = self::detectMimeType($realPath);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!$mime || !in_array($mime, $allowedMimes, true)) {
            throw new \InvalidArgumentException('Only valid PNG, JPG, WebP, or GIF image files are allowed.');
        }

        $imgInfo = @getimagesize($realPath);
        if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1])) {
            throw new \InvalidArgumentException('The uploaded file is not a valid image.');
        }

        return [
            'mime' => $mime,
            'extension' => $extension,
            'realPath' => $realPath,
        ];
    }

    public static function uploadFile(UploadedFile $file): string
    {
        $provider = env('STORAGE_PROVIDER', 'local');

        $realPath = $file->getRealPath() ?: $file->getPathname();
        $extension = strtolower((string) $file->getClientOriginalExtension());
        $mime = self::detectMimeType($realPath);

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];

        if (!$mime || !in_array($mime, $allowedMimes, true) || ($extension !== '' && !in_array($extension, $allowedExtensions, true))) {
            throw new \InvalidArgumentException('Only PNG, JPG, WebP, GIF images (or PDF) are allowed for upload.');
        }

        // Prohibit dangerous double extensions or executable scripts anywhere in filename
        if (preg_match('/\.(php\d*|phtml|phar|pl|py|cgi|sh|bash|exe|bat|cmd|vbs|js|mjs|svg|html?|msi)(\.|$)/i', (string) $file->getClientOriginalName())) {
            throw new \InvalidArgumentException('Executable or unsafe files cannot be uploaded.');
        }

        // Verify actual image header for raster uploads
        if (str_starts_with($mime, 'image/')) {
            $imgInfo = @getimagesize($realPath);
            if (!is_array($imgInfo) || empty($imgInfo[0]) || empty($imgInfo[1])) {
                throw new \InvalidArgumentException('The uploaded file is not a valid image.');
            }
        }

        if ($provider === 'database') {
            $raw = @file_get_contents($realPath);
            if ($raw === false) {
                throw new \RuntimeException('Failed to read uploaded file.');
            }
            $base64 = base64_encode($raw);
            return "data:{$mime};base64,{$base64}";
        }

        // Default 'local' storage — generate strictly normalized UUID filename from validated MIME
        $mimeToExt = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'application/pdf' => 'pdf',
        ];
        $safeExt = $mimeToExt[$mime] ?? preg_replace('/[^a-z0-9]/', '', $extension);
        $filename = \Illuminate\Support\Str::uuid()->toString() . ($safeExt ? ".{$safeExt}" : '');

        $uploadDir = public_path('uploads');
        if (!is_dir($uploadDir) && !@mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            throw new \RuntimeException('Upload directory could not be created.');
        }

        $destPath = $uploadDir . DIRECTORY_SEPARATOR . $filename;
        $moved = false;
        try {
            $file->move($uploadDir, $filename);
            $moved = is_file($destPath);
        } catch (\Throwable $e) {
            $moved = false;
        }

        if (!$moved) {
            $raw = @file_get_contents($realPath);
            if ($raw === false || @file_put_contents($destPath, $raw) === false) {
                throw new \RuntimeException('Failed to save uploaded file to disk.');
            }
            @unlink($realPath);
        }

        return "/uploads/{$filename}";
    }
}
