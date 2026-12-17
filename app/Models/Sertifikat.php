<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Sertifikat extends Model
{
    use HasFactory;

    protected ?string $resolvedPreviewDataUri = null;
    protected bool $previewResolved = false;

    protected $fillable = [
        'alumni_id', 'nama', 'penerbit', 'jenis', 'nomor', 'tahun', 'berlaku_sampai', 'file_path', 'file_asli',
    ];

    protected $casts = [
        'berlaku_sampai' => 'date',
    ];

    public function alumni()
    {
        return $this->belongsTo(Alumni::class);
    }

    public function getIsPdfAttribute(): bool
    {
        return strtolower(pathinfo((string) $this->file_path, PATHINFO_EXTENSION)) === 'pdf';
    }

    public function getIsImageAttribute(): bool
    {
        return in_array(strtolower(pathinfo((string) $this->file_path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    }

    public function getFileSizeBytesAttribute(): int
    {
        if (! $this->file_path || ! Storage::disk('local')->exists($this->file_path)) {
            return 0;
        }

        return (int) Storage::disk('local')->size($this->file_path);
    }

    public function getFileSizeLabelAttribute(): string
    {
        $bytes = $this->file_size_bytes;
        if ($bytes <= 0) {
            return '-';
        }
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2, ',', '.').' MB';
        }

        return max(1, (int) round($bytes / 1024)).' KB';
    }

    public function getPreviewDataUriAttribute(): ?string
    {
        if ($this->previewResolved) {
            return $this->resolvedPreviewDataUri;
        }
        $this->previewResolved = true;

        if (! $this->is_image || ! $this->file_path || ! Storage::disk('local')->exists($this->file_path)) {
            return null;
        }

        $ext = strtolower(pathinfo($this->file_path, PATHINFO_EXTENSION));
        $raw = Storage::disk('local')->get($this->file_path);

        // Konversi WebP ke PNG in-memory agar DomPDF & seluruh browser bisa merender gambar sertifikat
        if ($ext === 'webp' && function_exists('imagecreatefromstring') && function_exists('imagepng')) {
            $img = @imagecreatefromstring($raw);
            if ($img) {
                ob_start();
                imagepng($img);
                $pngBytes = ob_get_clean();
                imagedestroy($img);
                if ($pngBytes) {
                    $this->resolvedPreviewDataUri = 'data:image/png;base64,'.base64_encode($pngBytes);

                    return $this->resolvedPreviewDataUri;
                }
            }
        }

        $mime = match ($ext) {
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            default => 'image/webp',
        };
        $this->resolvedPreviewDataUri = 'data:'.$mime.';base64,'.base64_encode($raw);

        return $this->resolvedPreviewDataUri;
    }
}
