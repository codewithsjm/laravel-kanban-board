<?php

use App\Models\Board;
use App\Models\Card;
use App\Models\User;
use Livewire\Livewire;

test('members see the board with its columns and cards', function () {
    $neema = User::factory()->create();
    $board = Board::createFor($neema, 'Kilimanjaro Coffee website');
    $board->columns->first()->cards()->create(['title' => 'Design the home page']);

    $this->actingAs($neema)->get(route('boards.show', $board))
        ->assertOk()
        ->assertSeeInOrder(['To do', 'Design the home page', 'Doing', 'Done']);
});

test('someone who is not a member gets a 403', function () {
    $board = Board::factory()->create();

    $this->actingAs(User::factory()->create())->get(route('boards.show', $board))->assertForbidden();
});

test('a new card goes to the bottom of its column', function () {
    $neema = User::factory()->create();
    $board = Board::createFor($neema, 'Kilimanjaro Coffee website');
    $todo = $board->columns->first();
    $todo->cards()->create(['title' => 'Write the About us page', 'position' => 0]);

    Livewire::actingAs($neema)->test('pages::board', ['board' => $board])
        ->set("newCard.{$todo->id}", 'Set up M-Pesa payments')
        ->call('addCard', $todo->id)
        ->assertHasNoErrors()
        ->assertSet("newCard.{$todo->id}", '');

    expect($todo->cards()->pluck('title')->all())->toBe(['Write the About us page', 'Set up M-Pesa payments'])
        ->and(Card::firstWhere('title', 'Set up M-Pesa payments')->position)->toBe(1);
});

test('columns can be added and renamed', function () {
    $neema = User::factory()->create();
    $board = Board::createFor($neema, 'Kilimanjaro Coffee website');

    Livewire::actingAs($neema)->test('pages::board', ['board' => $board])
        ->set('newColumn', 'Review')
        ->call('addColumn')
        ->call('renameColumn', $board->columns->first()->id, 'Ideas');

    expect($board->columns()->pluck('name')->all())->toBe(['Ideas', 'Doing', 'Done', 'Review']);
});

test('a card needs a title', function () {
    $neema = User::factory()->create();
    $board = Board::createFor($neema, 'Kilimanjaro Coffee website');
    $todo = $board->columns->first();

    Livewire::actingAs($neema)->test('pages::board', ['board' => $board])
        ->call('addCard', $todo->id)
        ->assertHasErrors(["newCard.{$todo->id}" => 'required']);
});
