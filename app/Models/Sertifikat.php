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

        $this->resolvedPreviewDataUri = \App\Services\ImageService::toPdfSafeDataUri($raw, $ext);

        return $this->resolvedPreviewDataUri;
    }
}
