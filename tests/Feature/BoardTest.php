<?php

use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;

test('the owner of a new board is a member', function () {
    $board = Board::factory()->create();

    expect($board->hasMember($board->owner))->toBeTrue()
        ->and($board->hasMember(User::factory()->create()))->toBeFalse();
});

test('columns and cards come in their saved order', function () {
    $board = Board::factory()->create();
    $done = Column::factory()->for($board)->create(['name' => 'Done', 'position' => 1]);
    $todo = Column::factory()->for($board)->create(['name' => 'To do', 'position' => 0]);
    Card::factory()->for($todo)->create(['title' => 'Second', 'position' => 1]);
    Card::factory()->for($todo)->create(['title' => 'First', 'position' => 0]);

    expect($board->columns->pluck('name')->all())->toBe(['To do', 'Done'])
        ->and($todo->cards->pluck('title')->all())->toBe(['First', 'Second'])
        ->and($done->cards)->toBeEmpty();
});

test('a board reaches its cards through its columns', function () {
    $board = Board::factory()->create();
    Card::factory()->count(2)->for(Column::factory()->for($board))->create();
    Card::factory()->create(); // on another board

    expect($board->cards)->toHaveCount(2);
});
