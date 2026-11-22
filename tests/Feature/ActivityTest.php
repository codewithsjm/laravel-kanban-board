<?php

use App\Enums\Role;
use App\Events\BoardChanged;
use App\Models\Board;
use App\Models\User;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

beforeEach(function () {
    $this->neema = User::factory()->create(['name' => 'Neema Mushi']);
    $this->board = Board::createFor($this->neema, 'Kilimanjaro Coffee website');
    [$this->todo, $this->doing] = $this->board->columns;
    $this->card = $this->todo->cards()->create(['title' => 'Set up M-Pesa payments']);
});

test('moving a card to another column is recorded and broadcast', function () {
    Event::fake([BoardChanged::class]);

    Livewire::actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->call('moveCard', $this->card->id, 0, $this->doing->id);

    $activity = $this->board->activities()->sole();

    expect($activity->description)->toBe('moved “Set up M-Pesa payments” from To do to Doing')
        ->and($activity->user->is($this->neema))->toBeTrue()
        ->and($activity->card->is($this->card))->toBeTrue();

    Event::assertDispatched(BoardChanged::class, fn (BoardChanged $event) => $event->message === 'Neema Mushi moved “Set up M-Pesa payments” from To do to Doing');
});

test('moving a card inside its column is not recorded', function () {
    $this->todo->cards()->create(['title' => 'Swahili translation', 'position' => 1]);

    Livewire::actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->call('moveCard', $this->card->id, 1, $this->todo->id);

    expect($this->board->activities()->count())->toBe(0);
});

test('changes made in the card panel are recorded too', function () {
    $daudi = User::factory()->create(['name' => 'Daudi Kweka']);
    $this->board->members()->attach($daudi, ['role' => Role::Editor]);

    Livewire::actingAs($daudi)->test('card-details', ['card' => $this->card])
        ->set('comment', 'Till number is ready.')
        ->call('addComment')
        ->assertDispatched('card-updated', activity: 'commented on “Set up M-Pesa payments”', card: $this->card->id);

    Livewire::actingAs($daudi)->test('pages::board', ['board' => $this->board])
        ->call('refreshBoard', 'commented on “Set up M-Pesa payments”', $this->card->id)
        ->set('showActivity', true)
        ->assertSee('Daudi Kweka')
        ->assertSee('commented on “Set up M-Pesa payments”');
});

test('a change by someone else pops up as a toast', function () {
    Livewire::actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->call('boardChanged', ['message' => 'Daudi Kweka added “Bei za kahawa” to To do'])
        ->assertDispatched('toast-show');
});
