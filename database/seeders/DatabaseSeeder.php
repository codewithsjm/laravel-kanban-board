<?php

namespace Database\Seeders;

use App\Models\Board;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Pamoja Digital, a small agency in Dar es Salaam. Everyone's password is "password".
        $team = [
            'Neema Mushi' => 'neema@ubao.test',
            'Daudi Kweka' => 'daudi@ubao.test',
            'Halima Said' => 'halima@ubao.test',
            'Joseph Massawe' => 'joseph@ubao.test',
            'Rehema Mbwana' => 'rehema@ubao.test',
            'Salma Ngowi' => 'salma@ubao.test',
            'Elia Mrisho' => 'elia@ubao.test',
        ];

        $people = [];
        foreach ($team as $name => $email) {
            $people[strtok($name, ' ')] = User::factory()->create(['name' => $name, 'email' => $email]);
        }

        $this->board($people['Neema'], 'Kilimanjaro Coffee website', 'emerald', [
            $people['Daudi'], $people['Halima'], $people['Joseph'], $people['Rehema'],
        ], [
            'To do' => ['Write the About us page', 'Photos of the farm in Moshi', 'Set up M-Pesa payments', 'Swahili translation'],
            'Doing' => ['Design the home page', 'Coffee shop menu'],
            'Review' => ['Logo in three sizes'],
            'Done' => ['Buy the domain', 'Kick-off meeting in Moshi'],
        ]);

        $this->board($people['Neema'], 'Sabasaba stand 2027', 'amber', [$people['Halima'], $people['Salma']], [
            'To do' => ['Book the stand', 'Print the banners'],
            'Doing' => ['Plan the giveaways'],
            'Done' => ['Budget approved'],
        ]);

        $this->board($people['Daudi'], 'Office move to Mikocheni', 'violet', [$people['Neema'], $people['Joseph']], [
            'To do' => ['Internet for the new office', 'Move the servers'],
            'Doing' => ['Sign the lease'],
            'Done' => [],
        ]);
    }

    /**
     * A board with its members, and columns of cards in order.
     *
     * @param  array<int, User>  $members
     * @param  array<string, array<int, string>>  $columns
     */
    private function board(User $owner, string $name, string $color, array $members, array $columns): Board
    {
        $board = $owner->ownedBoards()->create(['name' => $name, 'color' => $color]);
        $board->members()->attach([$owner->id, ...array_map(fn (User $user) => $user->id, $members)]);

        foreach (array_keys($columns) as $position => $columnName) {
            $column = $board->columns()->create(['name' => $columnName, 'position' => $position]);

            foreach ($columns[$columnName] as $cardPosition => $title) {
                $column->cards()->create(['title' => $title, 'position' => $cardPosition]);
            }
        }

        return $board;
    }
}
