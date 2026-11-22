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
