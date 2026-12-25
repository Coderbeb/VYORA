<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Services\StorageService;
use Illuminate\Support\Facades\Log;

class UploadController extends Controller
{
    public function store(Request $request)
    {
        $file = $request->file('file');
        if (!$file) {
            // Post body may have been dropped by PHP post_max_size
            $contentLength = (int) $request->server('CONTENT_LENGTH', 0);
            if ($contentLength > 0) {
                $limit = ini_get('upload_max_filesize') ?: '2M';
                return response()->json([
                    'success' => false,
                    'error' => [
                        'code' => 'FILE_TOO_LARGE',
                        'message' => "Image exceeds the server upload limit ({$limit}). Please choose a smaller image."
                    ]
                ], 422);
            }
            return response()->json([
                'success' => false,
                'error' => ['code' => 'BAD_REQUEST', 'message' => 'Please select an image file to upload.']
            ], 422);
        }

        try {
            // Validate using finfo + getimagesize directly (avoids Windows is_readable() false-negatives in Symfony guesser)
            StorageService::validateImageUpload($file);
            $imageUrl = StorageService::uploadFile($file);
            return response()->json(['success' => true, 'url' => $imageUrl]);
        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'error' => ['code' => 'INVALID_FILE', 'message' => $e->getMessage()]
            ], 422);
        } catch (\Throwable $e) {
            Log::error('Upload error: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'error' => ['code' => 'SERVER_ERROR', 'message' => 'Failed to upload file']
            ], 500);
        }
    }
}
