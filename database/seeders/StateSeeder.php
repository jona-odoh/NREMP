<?php

namespace Database\Seeders;

use App\Models\State;
use Database\Seeders\Data\NigeriaGazette;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class StateSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $rows = [];

        foreach (NigeriaGazette::states() as $state) {
            $rows[] = [
                'tenant_id' => null,
                'name' => $state['name'],
                'code' => $state['code'],
                'slug' => Str::slug($state['name']),
                'capital' => $state['capital'],
                'zone' => $state['zone'],
                'is_fct' => $state['is_fct'],
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        State::query()->upsert(
            $rows,
            ['code'],
            ['name', 'slug', 'capital', 'zone', 'is_fct', 'updated_at'],
        );

        Cache::forget('geo:states:all');
    }
}
