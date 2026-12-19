<?php

namespace App\Jobs;

use App\Services\ImageService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class OptimizePdfJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $timeout = 120;

    /**
     * Kompres berkas PDF tersimpan di background agar upload di jam sibuk tetap instan.
     */
    public function __construct(
        public string $path,
        public string $disk = 'local',
    ) {}

    public function handle(ImageService $images): void
    {
        $images->optimizeStoredPdf($this->path, $this->disk);
    }
}
