<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;

class StorageService
{
    public static function uploadFile(UploadedFile $file): string
    {
        $provider = env('STORAGE_PROVIDER', 'local');

        $extension = strtolower($file->getClientOriginalExtension());
        $mime = $file->getMimeType();

        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'pdf'];
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf'];

        if (!in_array($extension, $allowedExtensions, true) || !in_array($mime, $allowedMimes, true)) {
            throw new \InvalidArgumentException('File type not allowed for upload.');
        }

        // Prohibit dangerous double extensions or executable scripts anywhere in filename
        if (preg_match('/\.(php\d*|phtml|phar|pl|py|cgi|sh|bash|exe|bat|cmd|vbs|js|mjs|svg|html?|msi)(\.|$)/i', $file->getClientOriginalName())) {
            throw new \InvalidArgumentException('Executable or unsafe files cannot be uploaded.');
        }

        if ($provider === 'database') {
            $base64 = base64_encode(file_get_contents($file->getRealPath()));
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
        if (!file_exists($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $file->move($uploadDir, $filename);

        return "/uploads/{$filename}";
    }
}
