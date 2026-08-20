<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Infrastructure\Persistence\Eloquent\UserRecord;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        UserRecord::factory()->admin()->create([
            'name' => 'Dana Whitfield',
            'email' => 'admin@flowops.test',
        ]);
    }
}
