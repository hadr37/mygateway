<?php

use App\Models\Device;
use App\Services\Gowa;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('gateway:sync-devices {--webhooks : Also re-point each GOWA webhook at this app}', function (Gowa $gowa) {
    Device::query()->each(function (Device $device) use ($gowa) {
        try {
            if ($this->option('webhooks')) {
                $gowa->syncWebhook($device);
            }
            $gowa->refresh($device);
            $this->line("{$device->gowa_id}: {$device->status}");
        } catch (Throwable $e) {
            $this->warn("{$device->gowa_id}: {$e->getMessage()}");
        }
    });
})->purpose('Refresh device connection status from GOWA');

Schedule::command('gateway:sync-devices')->everyFiveMinutes()->withoutOverlapping();
