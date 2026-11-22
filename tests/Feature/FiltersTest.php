<?php

use App\Models\Board;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->neema = User::factory()->create();
    $this->daudi = User::factory()->create();
    $this->board = Board::createFor($this->neema, 'Kilimanjaro Coffee website');
    $this->board->members()->attach($this->daudi, ['role' => 'editor']);
    $todo = $this->board->columns->first();

    $this->design = $this->board->labels()->create(['name' => 'Design', 'color' => 'violet']);
    $home = $todo->cards()->create(['title' => 'Design the home page', 'due_on' => today()->addDays(3), 'position' => 0]);
    $home->labels()->attach($this->design);
    $home->assignees()->attach($this->daudi);
    $todo->cards()->create(['title' => 'Set up M-Pesa payments', 'due_on' => today()->subDay(), 'position' => 1,
        'description' => 'Lipa Na M-Pesa till for the shop']);
    $todo->cards()->create(['title' => 'Swahili translation', 'position' => 2]);
});

test('search matches titles and descriptions', function () {
    Livewire::actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->set('search', 'till')
        ->assertSee('Set up M-Pesa payments')
        ->assertDontSee('Swahili translation')
        ->assertSee('Showing 1 of 3 cards');
});

test('cards filter by label, person and due date', function () {
    Livewire::actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->set('label', $this->design->id)
        ->assertSee('Design the home page')->assertDontSee('Swahili translation')
        ->set('label', null)->set('person', $this->daudi->id)
        ->assertSee('Design the home page')->assertDontSee('Set up M-Pesa payments')
        ->set('person', null)->set('due', 'overdue')
        ->assertSee('Set up M-Pesa payments')->assertDontSee('Design the home page')
        ->set('due', 'week')
        ->assertSee('Design the home page')->assertDontSee('Set up M-Pesa payments')
        ->set('due', 'none')
        ->assertSee('Swahili translation')->assertDontSee('Design the home page');
});

test('filters are kept in the URL and can be cleared', function () {
    Livewire::withQueryParams(['search' => 'design'])
        ->actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->assertSet('search', 'design')
        ->assertDontSee('Swahili translation')
        ->call('clearFilters')
        ->assertSee('Swahili translation');
});

test('cards cannot be dragged while a filter is on', function () {
    $card = $this->board->cards()->where('cards.title', 'Swahili translation')->sole();

    Livewire::actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->set('search', 'swahili')
        ->call('moveCard', $card->id, 0, $this->board->columns->last()->id)
        ->assertStatus(422);
});
