<?php

use App\Enums\Role;
use App\Events\BoardChanged;
use App\Models\Board;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

test('moving a card tells the rest of the board', function () {
    Event::fake([BoardChanged::class]);
    $neema = User::factory()->create();
    $board = Board::createFor($neema, 'Kilimanjaro Coffee website');
    [$todo, $doing] = $board->columns;
    $card = $todo->cards()->create(['title' => 'Set up M-Pesa payments']);

    Livewire::actingAs($neema)->test('pages::board', ['board' => $board])
        ->call('moveCard', $card->id, 0, $doing->id);

    Event::assertDispatched(BoardChanged::class, function (BoardChanged $event) use ($board) {
        return $event->broadcastOn()[0]->name === "private-board.{$board->id}";
    });
});

test('only members may listen to a board', function () {
    $neema = User::factory()->create();
    $board = Board::createFor($neema, 'Kilimanjaro Coffee website');
    $rehema = User::factory()->create();
    $board->members()->attach($rehema, ['role' => Role::Viewer]);

    $canListen = Broadcast::driver()->getChannels()->get('board.{board}');

    expect($canListen($neema, $board))->toBeTruthy()
        ->and($canListen($rehema, $board))->toBeTruthy()
        ->and($canListen(User::factory()->create(), $board))->toBeFalsy();
});

test('joining the presence channel tells the others who you are', function () {
    $neema = User::factory()->create(['name' => 'Neema Mushi']);
    $board = Board::createFor($neema, 'Kilimanjaro Coffee website');

    $join = Broadcast::driver()->getChannels()->get('board.{board}');

    expect($join($neema, $board))->toBe(['id' => $neema->id, 'name' => 'Neema Mushi', 'initials' => 'NM']);
});

test('an open card shows changes made by someone else', function () {
    $neema = User::factory()->create();
    $board = Board::createFor($neema, 'Kilimanjaro Coffee website');
    $card = $board->columns->first()->cards()->create(['title' => 'Coffee shop menu']);

    $page = Livewire::actingAs($neema)->test('pages::board', ['board' => $board])->set('cardId', $card->id);

    $card->update(['title' => 'Coffee shop menu, in Swahili too']); // Daudi, in another browser

    $page->call('boardChanged')
        ->assertSet('version', 1)
        ->assertSee('Coffee shop menu, in Swahili too');
});
