<?php

use App\Models\Board;
use App\Models\Card;
use App\Models\Label;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->neema = User::factory()->create();
    $this->board = Board::createFor($this->neema, 'Kilimanjaro Coffee website');
    $this->card = $this->board->columns->first()->cards()->create(['title' => 'Design the home page']);
});

test('clicking a card opens its details', function () {
    Livewire::actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->assertDontSeeLivewire('card-details')
        ->set('cardId', $this->card->id)
        ->assertSeeLivewire('card-details');
});

test('the title, description and due date are saved', function () {
    Livewire::actingAs($this->neema)->test('card-details', ['card' => $this->card])
        ->set('title', 'Design the shop page')
        ->set('description', 'Three coffees and a Buy now button.')
        ->call('saveDescription')
        ->set('dueOn', '2026-12-01')
        ->assertHasNoErrors()
        ->assertDispatched('card-updated');

    $this->card->refresh();

    expect($this->card->title)->toBe('Design the shop page')
        ->and($this->card->description)->toBe('Three coffees and a Buy now button.')
        ->and($this->card->due_on->toDateString())->toBe('2026-12-01');
});

test('a card is overdue once its due date has passed', function () {
    expect(Card::factory()->make(['due_on' => today()->subDay()])->isOverdue())->toBeTrue()
        ->and(Card::factory()->make(['due_on' => today()])->isOverdue())->toBeFalse()
        ->and(Card::factory()->make(['due_on' => null])->isOverdue())->toBeFalse();
});

test('labels are toggled and created', function () {
    $design = $this->board->labels()->create(['name' => 'Design', 'color' => 'violet']);

    $panel = Livewire::actingAs($this->neema)->test('card-details', ['card' => $this->card])
        ->call('toggleLabel', $design->id);
    expect($this->card->labels()->pluck('name')->all())->toBe(['Design']);

    $panel->call('toggleLabel', $design->id);
    expect($this->card->labels()->count())->toBe(0);

    $panel->set('labelName', 'Urgent')->set('labelColor', 'rose')->call('addLabel');
    expect($this->card->labels()->pluck('name')->all())->toBe(['Urgent'])
        ->and($this->board->labels()->count())->toBe(2);
});

test('a label from another board cannot be used', function () {
    Livewire::actingAs($this->neema)->test('card-details', ['card' => $this->card])
        ->call('toggleLabel', Label::factory()->create()->id)
        ->assertStatus(404);
});

test('deleting a card closes the panel and closes the gap', function () {
    $column = $this->card->column;
    $column->cards()->create(['title' => 'Coffee shop menu', 'position' => 1]);

    Livewire::actingAs($this->neema)->test('card-details', ['card' => $this->card])
        ->call('delete')
        ->assertDispatched('card-deleted');

    expect($column->cards()->pluck('position', 'title')->all())->toBe(['Coffee shop menu' => 0]);
});
