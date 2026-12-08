<?php

namespace App\Services\Ai;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class MealImageInspector
{
    public function contents(UploadedFile $file): string
    {
        $mime = strtolower((string) $file->getMimeType());
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw ValidationException::withMessages([
                'image' => 'الصورة لازم تكون JPG أو PNG أو WebP.',
            ]);
        }

        $binary = file_get_contents($file->getRealPath()) ?: '';
        $max = (int) config('mrcalorie.image_max_kb') * 1024;
        $webp = strlen($binary) >= 12 && str_starts_with($binary, 'RIFF') && substr($binary, 8, 4) === 'WEBP';
        if (strlen($binary) < 32 || strlen($binary) > $max || (@getimagesizefromstring($binary) === false && ! $webp)) {
            throw ValidationException::withMessages([
                'image' => 'الملف مش صورة صالحة بالحجم المسموح.',
            ]);
        }

        return $binary;
    }
}
