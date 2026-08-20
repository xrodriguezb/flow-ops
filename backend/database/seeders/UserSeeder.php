<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Infrastructure\Persistence\Eloquent\UserRecord;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        UserRecord::factory()->admin()->create([
            'name' => 'Dana Whitfield',
            'email' => 'admin@flowops.test',
        ]);

        UserRecord::factory()->manager()->create([
            'name' => 'Marcus Ibarra',
            'email' => 'manager@flowops.test',
        ]);

        UserRecord::factory()->manager()->create([
            'name' => 'Priya Nandakumar',
            'email' => 'priya.manager@flowops.test',
        ]);

        UserRecord::factory()->agent()->create([
            'name' => 'Sofia Torres',
            'email' => 'agent@flowops.test',
        ]);

        UserRecord::factory()->agent()->create([
            'name' => 'Jamal Whitfield',
            'email' => 'jamal.agent@flowops.test',
        ]);

        UserRecord::factory()->agent()->create([
            'name' => 'Elena Novak',
            'email' => 'elena.agent@flowops.test',
        ]);
    }
}
