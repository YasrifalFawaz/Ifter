<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Storage;

Schedule::call(function (): void {
    $disk = Storage::disk('local');
    foreach ($disk->files('presensi/preview') as $path) {
        if ($disk->lastModified($path) < now()->subHour()->timestamp) {
            $disk->delete($path);
        }
    }
})->hourly();

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
