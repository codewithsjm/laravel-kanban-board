<?php

namespace Database\Seeders;

use App\Enums\Role;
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

        $coffee = $this->board($people['Neema'], 'Kilimanjaro Coffee website', 'emerald', [
            $people['Daudi'], $people['Halima'], $people['Joseph'], $people['Rehema'],
        ], [
            'To do' => ['Write the About us page', 'Photos of the farm in Moshi', 'Set up M-Pesa payments', 'Swahili translation'],
            'Doing' => ['Design the home page', 'Coffee shop menu'],
            'Review' => ['Logo in three sizes'],
            'Done' => ['Buy the domain', 'Kick-off meeting in Moshi'],
        ]);

        $coffee->members()->updateExistingPivot($people['Rehema']->id, ['role' => Role::Viewer]);

        foreach (['Design' => 'violet', 'Content' => 'blue', 'Payments' => 'amber', 'Urgent' => 'rose'] as $name => $color) {
            $coffee->labels()->create(['name' => $name, 'color' => $color]);
        }

        $this->card($coffee, 'Design the home page', ['Design'], due: 3, people: [$people['Daudi'], $people['Halima']],
            description: 'Hero photo of the farm, the three coffees, and a "Buy now" button.');
        $this->card($coffee, 'Set up M-Pesa payments', ['Payments', 'Urgent'], due: -1, people: [$people['Joseph']],
            description: 'Lipa Na M-Pesa till for the online shop. Test with a small order first.');
        $this->card($coffee, 'Write the About us page', ['Content'], due: 7, people: [$people['Neema']]);
        $this->card($coffee, 'Swahili translation', ['Content']);
        $this->card($coffee, 'Logo in three sizes', ['Design']);

        $home = $coffee->cards()->where('cards.title', 'Design the home page')->sole();
        foreach (['Hero photo of the farm', 'The three coffees', 'Buy now button', 'Mobile layout'] as $position => $body) {
            $home->checklistItems()->create(['body' => $body, 'done' => $position < 2, 'position' => $position]);
        }
        $home->comments()->create(['user_id' => $people['Halima']->id, 'body' => 'Use the photos from our trip to Moshi.']);
        $home->comments()->create(['user_id' => $people['Daudi']->id, 'body' => "I'll have a first version by Thursday."]);

        $history = [
            [$people['Neema'], 'created the board', 26],
            [$people['Neema'], 'added Daudi Kweka as Editor', 25],
            [$people['Halima'], 'commented on “Design the home page”', 6],
            [$people['Joseph'], 'moved “Logo in three sizes” from Doing to Review', 4],
            [$people['Daudi'], 'commented on “Design the home page”', 2],
        ];
        foreach ($history as [$who, $what, $hoursAgo]) {
            $coffee->log($who, $what)->forceFill(['created_at' => now()->subHours($hoursAgo)])->save();
        }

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
     * Labels, a due date (days from today) and a description for one of the board's cards.
     *
     * @param  array<int, string>  $labels
     * @param  array<int, User>  $people
     */
    private function card(Board $board, string $title, array $labels = [], ?int $due = null, ?string $description = null, array $people = []): void
    {
        $card = $board->cards()->where('cards.title', $title)->sole();
        $card->update(['due_on' => $due === null ? null : today()->addDays($due), 'description' => $description]);
        $card->labels()->attach($board->labels()->whereIn('name', $labels)->pluck('id'));
        $card->assignees()->attach(array_map(fn (User $user) => $user->id, $people));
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
        $board->members()->attach($owner, ['role' => Role::Owner]);
        $board->members()->attach(array_map(fn (User $user) => $user->id, $members), ['role' => Role::Editor]);

        foreach (array_keys($columns) as $position => $columnName) {
            $column = $board->columns()->create(['name' => $columnName, 'position' => $position]);

            foreach ($columns[$columnName] as $cardPosition => $title) {
                $column->cards()->create(['title' => $title, 'position' => $cardPosition]);
            }
        }

        return $board;
    }
}
