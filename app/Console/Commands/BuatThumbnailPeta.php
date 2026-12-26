<?php

namespace App\Console\Commands;

use App\Models\PetaWilkerstat;
use App\Support\PetaThumbnail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class BuatThumbnailPeta extends Command
{
    protected $signature = 'peta:thumbnail {--ulang : Buat ulang thumbnail yang sudah ada}';

    protected $description = 'Buat thumbnail untuk peta wilkerstat yang belum memilikinya';

    public function handle(): int
    {
        $dibuat = 0;

        foreach (PetaWilkerstat::where('jenis_file', '!=', 'pdf')->lazyById() as $peta) {
            if (! $this->option('ulang')
                && Storage::disk(PetaWilkerstat::DISK)->exists(PetaThumbnail::path($peta->path_file))) {
                continue;
            }

            if (PetaThumbnail::buat($peta->path_file)) {
                $dibuat++;
            } else {
                $this->warn("Thumbnail tidak dapat dibuat: {$peta->path_file}");
            }
        }

        $this->info("{$dibuat} thumbnail dibuat.");

        return self::SUCCESS;
    }
}
