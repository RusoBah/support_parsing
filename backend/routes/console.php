<?php

use App\Jobs\QueueProbe;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('monitor:probe {--result}', function () {
    if ($this->option('result')) {
        $this->line(Cache::get('monitor:probe', 'pending'));

        return;
    }

    QueueProbe::dispatch('cli');
    $this->info('queued');
});

if (config('monitor.probe')) {
    Schedule::job(new QueueProbe('scheduler'))->everyMinute();
}
