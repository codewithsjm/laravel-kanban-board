<?php

use App\Models\Board;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->neema = User::factory()->create();
    $this->board = Board::createFor($this->neema, 'Kilimanjaro Coffee website');
    $this->card = $this->board->columns->first()->cards()->create(['title' => 'Design the home page']);
});

test('checklist items are added, ticked and removed', function () {
    $panel = Livewire::actingAs($this->neema)->test('card-details', ['card' => $this->card])
        ->set('newItem', 'Hero photo of the farm')->call('addItem')
        ->set('newItem', 'Buy now button')->call('addItem')
        ->assertSee('0/2');

    [$photo, $button] = $this->card->checklistItems()->get();

    $panel->call('toggleItem', $photo->id)->assertSee('1/2');
    expect($photo->fresh()->done)->toBeTrue()
        ->and($button->position)->toBe(1);

    $panel->call('removeItem', $button->id)->assertSee('1/1');
});

test('the board shows checklist progress and comment counts', function () {
    $this->card->checklistItems()->create(['body' => 'Hero photo', 'done' => true]);
    $this->card->checklistItems()->create(['body' => 'Mobile layout', 'position' => 1]);
    $this->card->comments()->create(['user_id' => $this->neema->id, 'body' => 'Looks good']);

    Livewire::actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->assertSeeInOrder(['Design the home page', '1/2', '1']);
});

test('a comment is posted by whoever is signed in', function () {
    $daudi = User::factory()->create(['name' => 'Daudi Kweka']);
    $this->board->members()->attach($daudi);

    Livewire::actingAs($daudi)->test('card-details', ['card' => $this->card])
        ->set('comment', "I'll have a first version by Thursday.")
        ->call('addComment')
        ->assertHasNoErrors()
        ->assertSee('Daudi Kweka')
        ->assertSee('first version by Thursday');

    expect($this->card->comments()->sole()->user->is($daudi))->toBeTrue();
});

test('an empty comment is not posted', function () {
    Livewire::actingAs($this->neema)->test('card-details', ['card' => $this->card])
        ->call('addComment')
        ->assertHasErrors(['comment' => 'required']);
});
