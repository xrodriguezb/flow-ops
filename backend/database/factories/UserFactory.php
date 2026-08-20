<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Users\Enums\UserRole;
use App\Infrastructure\Persistence\Eloquent\UserRecord;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<UserRecord>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    protected $model = UserRecord::class;

    public function definition(): array
    {
        return [
            'id' => (string) Str::uuid(),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'role' => UserRole::Agent,
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(): static
    {
        return $this->state(fn (array $attributes) => ['role' => UserRole::Admin]);
    }

    public function manager(): static
    {
        return $this->state(fn (array $attributes) => ['role' => UserRole::Manager]);
    }

    public function agent(): static
    {
        return $this->state(fn (array $attributes) => ['role' => UserRole::Agent]);
    }
}
