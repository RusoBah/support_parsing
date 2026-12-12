<?php

use App\Jobs\QueueProbe;
use App\Models\User;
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

Artisan::command('team:create {email}', function () {
    $data = validator([
        'email' => $this->argument('email'),
        'name' => $this->ask('Имя сотрудника'),
        'password' => $this->secret('Пароль (минимум 12 символов)'),
    ], [
        'email' => 'required|email|max:255|unique:users',
        'name' => 'required|string|max:255',
        'password' => 'required|string|min:12',
    ])->validate();

    User::create($data);
    $this->info('Сотрудник создан');
});
