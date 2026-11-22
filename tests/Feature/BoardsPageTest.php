<?php

use App\Models\Board;
use App\Models\User;
use Livewire\Livewire;

test('guests are sent to the login page', function () {
    $this->get(route('boards'))->assertRedirect(route('login'));
});

test('the boards page lists only my boards', function () {
    $neema = User::factory()->create();
    Board::factory()->for($neema, 'owner')->create(['name' => 'Kilimanjaro Coffee website']);
    Board::factory()->create(['name' => 'Office move to Mikocheni']);

    $this->actingAs($neema)->get(route('boards'))
        ->assertOk()
        ->assertSee('Kilimanjaro Coffee website')
        ->assertDontSee('Office move to Mikocheni');
});

test('a new board starts with three columns', function () {
    $neema = User::factory()->create();

    Livewire::actingAs($neema)->test('pages::boards')
        ->set('name', 'Tamasha la Bagamoyo')
        ->set('color', 'rose')
        ->call('create')
        ->assertHasNoErrors();

    $board = $neema->boards()->sole();

    expect($board->name)->toBe('Tamasha la Bagamoyo')
        ->and($board->color)->toBe('rose')
        ->and($board->hasMember($neema))->toBeTrue()
        ->and($board->columns->pluck('name')->all())->toBe(['To do', 'Doing', 'Done']);
});

test('a board needs a name and a known colour', function () {
    Livewire::actingAs(User::factory()->create())->test('pages::boards')
        ->set('name', '')
        ->set('color', 'black')
        ->call('create')
        ->assertHasErrors(['name' => 'required', 'color' => 'in']);
});
