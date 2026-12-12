<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('domains', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('registrar')->nullable();
            $table->date('renew_on')->nullable();
            $table->string('source')->default('manual');
            $table->timestamps();
        });
        Schema::create('sites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('domain_id')->constrained();
            $table->foreignId('owner_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('url', 512)->unique();
            foreach (['client', 'cms', 'stack', 'hosting'] as $field) {
                $table->string($field)->nullable();
            }
            $table->text('notes')->nullable();
            $table->date('ssl_until')->nullable();
            $table->boolean('checks_enabled')->default(false);
            $table->unsignedInteger('interval_minutes')->default(5);
            $table->unsignedInteger('timeout_seconds')->default(10);
            $table->string('expected_codes')->default('200');
            $table->boolean('crawl_enabled')->default(false);
            $table->unsignedInteger('page_limit')->default(100);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sites');
        Schema::dropIfExists('domains');
    }
};
