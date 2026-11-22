<?php

use App\Models\Board;
use App\Models\Card;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->neema = User::factory()->create();
    $this->board = Board::createFor($this->neema, 'Kilimanjaro Coffee website');
    [$this->todo, $this->doing] = $this->board->columns;

    foreach (['Logo', 'Menu', 'Photos'] as $position => $title) {
        $this->todo->cards()->create(['title' => $title, 'position' => $position]);
    }
});

test('a card moves up inside its column', function () {
    Card::firstWhere('title', 'Photos')->moveTo($this->todo, 0);

    expect($this->todo->cards()->pluck('title')->all())->toBe(['Photos', 'Logo', 'Menu'])
        ->and($this->todo->cards()->pluck('position')->all())->toBe([0, 1, 2]);
});

test('a card moves to another column and both are numbered again', function () {
    $this->doing->cards()->create(['title' => 'Home page', 'position' => 0]);

    Livewire::actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->call('moveCard', Card::firstWhere('title', 'Logo')->id, 1, $this->doing->id);

    expect($this->doing->cards()->pluck('title')->all())->toBe(['Home page', 'Logo'])
        ->and($this->todo->cards()->pluck('title')->all())->toBe(['Menu', 'Photos'])
        ->and($this->todo->cards()->pluck('position')->all())->toBe([0, 1]);
});

test('columns can be reordered', function () {
    Livewire::actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->call('moveColumn', $this->board->columns->last()->id, 0);

    expect($this->board->columns()->pluck('name')->all())->toBe(['Done', 'To do', 'Doing']);
});

test('a card from another board cannot be moved here', function () {
    $stranger = Card::factory()->create();

    Livewire::actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->call('moveCard', $stranger->id, 0, $this->todo->id)
        ->assertStatus(404);

    expect($stranger->fresh()->column_id)->not->toBe($this->todo->id);
});
