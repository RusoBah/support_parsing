<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class QueueProbe implements ShouldQueue
{
    use Queueable;

    public function __construct(public string $source) {}

    public function handle(): void
    {
        DB::select('SELECT 1');
        Cache::put('monitor:probe', $this->source.' '.now()->toIso8601String(), 300);
    }
}
