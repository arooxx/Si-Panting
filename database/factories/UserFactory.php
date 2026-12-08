<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<User> */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'username' => fake()->unique()->userName(),
            'password' => 'password-uji-123', // di-hash otomatis oleh cast "hashed"
            'role' => 'ibu',
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function ibu(): static
    {
        return $this->state(['role' => 'ibu']);
    }

    public function kader(): static
    {
        return $this->state(['role' => 'kader']);
    }

    public function bidan(): static
    {
        return $this->state(['role' => 'bidan']);
    }

    public function nonaktif(): static
    {
        return $this->state(['is_active' => false]);
    }
}
