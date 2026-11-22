<?php

namespace Database\Factories;

use App\Enums\Role;
use App\Models\Board;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Board>
 */
class BoardFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'name' => fake()->words(3, true),
            'color' => fake()->randomElement(['blue', 'emerald', 'amber', 'rose', 'violet']),
        ];
    }

    /**
     * The owner is always a member too.
     */
    public function configure(): static
    {
        return $this->afterCreating(fn (Board $board) => $board->members()->attach($board->user_id, ['role' => Role::Owner]));
    }
}
