<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

class SiteSetting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function getValue(string $key, ?string $default = null): ?string
    {
        return static::where('key', $key)->value('value') ?? $default;
    }

    public static function setValue(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('bkk_site_settings');
    }

    public static function logoDataUri(string $configKey = 'logo_path'): ?string
    {
        $path = config("school.{$configKey}");
        if (! $path || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        $ext = strtolower(pathinfo($path, PATHINFO_EXTENSION));
        $raw = Storage::disk('public')->get($path);

        if ($ext === 'webp' && function_exists('imagecreatefromstring') && function_exists('imagepng')) {
            $img = @imagecreatefromstring($raw);
            if ($img) {
                ob_start();
                imagepng($img);
                $pngBytes = ob_get_clean();
                imagedestroy($img);
                if ($pngBytes) {
                    return 'data:image/png;base64,'.base64_encode($pngBytes);
                }
            }
        }

        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            default => 'image/webp',
        };

        return 'data:'.$mime.';base64,'.base64_encode($raw);
    }
}
