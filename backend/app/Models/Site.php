<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Site extends Model
{
    protected $fillable = [
        'name', 'url', 'owner_id', 'client', 'cms', 'stack', 'hosting', 'notes',
        'ssl_until', 'checks_enabled', 'interval_minutes', 'timeout_seconds',
        'expected_codes', 'crawl_enabled', 'page_limit',
    ];

    protected $casts = ['checks_enabled' => 'boolean', 'crawl_enabled' => 'boolean'];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(Domain::class);
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class)->select('id', 'name');
    }
}
