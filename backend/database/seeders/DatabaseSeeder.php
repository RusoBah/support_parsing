<?php

namespace Database\Seeders;

use App\Models\Domain;
use App\Models\Site;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        foreach (range(1, 20) as $i) {
            $name = sprintf('demo%02d.test', $i);
            $domain = Domain::firstOrCreate(['name' => $name]);
            if (! Site::where('url', 'https://'.$name)->exists()) {
                $site = new Site(['name' => 'Демо '.$i, 'url' => 'https://'.$name]);
                $site->domain()->associate($domain);
                $site->save();
            }
        }
    }
}
