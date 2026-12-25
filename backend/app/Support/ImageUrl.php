<?php

namespace App\Support;

class ImageUrl
{
    public static function resolve(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $trimmed = trim($path);
        if ($trimmed === '') {
            return null;
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        $normalized = ltrim($trimmed, '/');

        if (str_starts_with($normalized, 'uploads/')) {
            return asset($normalized);
        }

        return asset('storage/' . $normalized);
    }
}
