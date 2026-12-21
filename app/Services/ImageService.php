<?php

namespace App\Services;

use App\Jobs\OptimizePdfJob;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver as GdDriver;
use Intervention\Image\Encoders\WebpEncoder;
use Intervention\Image\ImageManager;
use Throwable;

class ImageService
{
    private ?ImageManager $manager = null;

    private function manager(): ImageManager
    {
        return $this->manager ??= ImageManager::usingDriver(GdDriver::class);
    }

    /**
     * Compress and store an uploaded image as WebP using Intervention Image.
     *
     * @return array{path:string,original_name:string,mime:string,original_size:int,compressed_size:int}
     */
    public function storeAsWebp(
        UploadedFile $file,
        string $dir,
        string $disk = 'public',
        int $maxWidth = 1200,
        int $quality = 80,
        ?int $targetMaxBytes = null,
        ?int $maxHeight = null,
    ): array {
        $maxWidth = $maxWidth > 0 ? $maxWidth : 1200;
        $maxHeight = ($maxHeight && $maxHeight > 0) ? $maxHeight : $maxWidth;
        $quality = max(10, min(100, $quality));
        $originalSize = (int) ($file->getSize() ?: 0);

        try {
            $rawBytes = @file_get_contents($file->getRealPath());
            if ($rawBytes === false || $rawBytes === '') {
                return $this->storeOriginal($file, $dir, $disk);
            }
            if ($originalSize === 0) {
                $originalSize = strlen($rawBytes);
            }

            $image = $this->manager()->decodeBinary($rawBytes);
            $image->orient();
            $image->fillTransparentAreas('#ffffff');
            $image->scaleDown(width: $maxWidth, height: $maxHeight);

            $encoded = $image->encode(new WebpEncoder(quality: $quality, strip: true));
            $binary = $encoded->toString();

            if ($targetMaxBytes !== null && strlen($binary) > $targetMaxBytes) {
                foreach ([min($quality - 12, 68), 55, 45] as $stepQuality) {
                    if ($stepQuality >= $quality || $stepQuality < 25) {
                        continue;
                    }
                    $candidate = $image->encode(new WebpEncoder(quality: $stepQuality, strip: true))->toString();
                    if (strlen($candidate) < strlen($binary)) {
                        $binary = $candidate;
                    }
                    if (strlen($binary) <= $targetMaxBytes) {
                        break;
                    }
                }

                if (strlen($binary) > $targetMaxBytes && $maxWidth > 1000) {
                    $image->scaleDown(width: 1000, height: 1000);
                    $candidate = $image->encode(new WebpEncoder(quality: 45, strip: true))->toString();
                    if (strlen($candidate) < strlen($binary)) {
                        $binary = $candidate;
                    }
                }
            }

            $filename = Str::uuid()->toString().'.webp';
            $path = trim($dir, '/').'/'.$filename;
            Storage::disk($disk)->put($path, $binary);

            return [
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'mime' => 'image/webp',
                'original_size' => $originalSize,
                'compressed_size' => strlen($binary),
            ];
        } catch (Throwable) {
            return $this->storeOriginal($file, $dir, $disk);
        }
    }

    /**
     * Store a document (image -> compressed WebP, PDF -> compressed PDF via Ghostscript when available).
     * When $asyncPdf is true, PDFs are saved immediately and queued for background Ghostscript optimization.
     *
     * @return array{path:string,original_name:string,mime:string,original_size:int,compressed_size:int}
     */
    public function storeDocument(
        UploadedFile $file,
        string $dir,
        string $disk = 'local',
        int $maxWidth = 1400,
        int $quality = 82,
        ?int $targetMaxBytes = 400_000,
        bool $asyncPdf = false,
    ): array {
        $ext = strtolower($file->getClientOriginalExtension());
        if (in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            return $this->storeAsWebp($file, $dir, $disk, $maxWidth, $quality, $targetMaxBytes);
        }

        if ($ext === 'pdf') {
            if ($asyncPdf) {
                $stored = $this->storeOriginal($file, $dir, $disk);
                if ($stored['compressed_size'] > 512_000) {
                    try {
                        OptimizePdfJob::dispatch($stored['path'], $disk);
                    } catch (Throwable) {
                        // Biarkan berkas asli tetap aman tersimpan bila antrean background tidak tersedia
                    }
                }

                return $stored;
            }

            return $this->storePdfCompressed($file, $dir, $disk);
        }

        return $this->storeOriginal($file, $dir, $disk);
    }

    /**
     * Store an uploaded PDF, optimizing it via Ghostscript if available on the host.
     *
     * @return array{path:string,original_name:string,mime:string,original_size:int,compressed_size:int}
     */
    public function storePdfCompressed(UploadedFile $file, string $dir, string $disk = 'local'): array
    {
        $originalSize = (int) ($file->getSize() ?: 0);
        $realPath = $file->getRealPath();

        if ($realPath) {
            $optBytes = $this->compressPdfBinary($realPath, $originalSize);
            if ($optBytes !== null) {
                $filename = Str::uuid()->toString().'.pdf';
                $path = trim($dir, '/').'/'.$filename;
                Storage::disk($disk)->put($path, $optBytes);

                return [
                    'path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                    'mime' => 'application/pdf',
                    'original_size' => $originalSize,
                    'compressed_size' => strlen($optBytes),
                ];
            }
        }

        return $this->storeOriginal($file, $dir, $disk);
    }

    /**
     * Optimalkan file PDF yang sudah tersimpan di disk tanpa mengubah path atau metadata DB.
     */
    public function optimizeStoredPdf(string $path, string $disk = 'local'): bool
    {
        $storage = Storage::disk($disk);
        if (! $storage->exists($path)) {
            return false;
        }

        $originalSize = (int) $storage->size($path);
        if ($originalSize <= 512_000) {
            return false;
        }

        $fullPath = $storage->path($path);
        if (! is_file($fullPath)) {
            return false;
        }

        $optBytes = $this->compressPdfBinary($fullPath, $originalSize);
        if ($optBytes === null) {
            return false;
        }

        return $storage->put($path, $optBytes);
    }

    /**
     * Jalankan kompresi Ghostscript ke file sementara lalu kembalikan biner hanya jika ukurannya lebih kecil.
     */
    private function compressPdfBinary(string $sourcePath, int $originalSize): ?string
    {
        $gsBinary = $this->findGhostscriptBinary();
        if (! $gsBinary || ! is_file($sourcePath) || ! function_exists('exec')) {
            return null;
        }

        $tmpOut = tempnam(sys_get_temp_dir(), 'pdfopt_').'.pdf';
        try {
            $cmd = escapeshellarg($gsBinary)
                .' -sDEVICE=pdfwrite -dCompatibilityLevel=1.4 -dPDFSETTINGS=/ebook'
                .' -dNOPAUSE -dQUIET -dBATCH -dDetectDuplicateImages=true -dCompressFonts=true'
                .' -sOutputFile='.escapeshellarg($tmpOut)
                .' '.escapeshellarg($sourcePath);
            @exec($cmd, $out, $code);

            if ($code === 0 && file_exists($tmpOut)) {
                $optBytes = @file_get_contents($tmpOut);
                if (is_string($optBytes) && str_starts_with($optBytes, '%PDF-') && ($originalSize === 0 || strlen($optBytes) < $originalSize)) {
                    return $optBytes;
                }
            }
        } finally {
            if (file_exists($tmpOut)) {
                @unlink($tmpOut);
            }
        }

        return null;
    }

    public function storeOriginal(UploadedFile $file, string $dir, string $disk = 'public'): array
    {
        try {
            $mime = (string) ($file->getMimeType() ?: $file->getClientMimeType() ?: 'application/octet-stream');
        } catch (Throwable) {
            $mime = (string) ($file->getClientMimeType() ?: 'application/octet-stream');
        }
        $originalSize = (int) ($file->getSize() ?: 0);
        $filename = Str::uuid()->toString().'.'.strtolower($file->getClientOriginalExtension() ?: 'bin');
        $path = $file->storeAs(trim($dir, '/'), $filename, $disk);
        $size = Storage::disk($disk)->exists($path) ? (int) Storage::disk($disk)->size($path) : $originalSize;

        return [
            'path' => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime' => $mime,
            'original_size' => $originalSize ?: $size,
            'compressed_size' => $size,
        ];
    }

    /**
     * Ubah biner gambar menjadi Data URI aman untuk DomPDF & browser.
     * Gambar WebP dikonversi ke PNG in-memory; bila GD host tidak mendukung WebP, kembalikan null agar PDF tidak error 500.
     */
    public static function toPdfSafeDataUri(string $raw, string $ext): ?string
    {
        $ext = strtolower(trim($ext));
        if ($ext === 'webp') {
            if (function_exists('imagecreatefromstring') && function_exists('imagepng')) {
                $img = @imagecreatefromstring($raw);
                if ($img) {
                    ob_start();
                    imagepng($img);
                    $pngBytes = ob_get_clean();
                    imagedestroy($img);
                    if (is_string($pngBytes) && $pngBytes !== '') {
                        return 'data:image/png;base64,'.base64_encode($pngBytes);
                    }
                }
            }

            // DomPDF membutuhkan imagecreatefromwebp() jika menerima data:image/webp
            if (! function_exists('imagecreatefromwebp')) {
                return null;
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

    private function findGhostscriptBinary(): ?string
    {
        foreach (['gswin64c', 'gswin32c', 'gs'] as $bin) {
            $check = PHP_OS_FAMILY === 'Windows' ? "where {$bin} 2>NUL" : "command -v {$bin} 2>/dev/null";
            $res = function_exists('exec') ? @exec($check, $lines, $code) : '';
            if (($code ?? 1) === 0 && is_string($res) && trim($res) !== '') {
                return trim($res);
            }
        }

        return null;
    }
}
