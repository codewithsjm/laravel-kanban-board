<?php

use App\Enums\Role;
use App\Models\Board;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->neema = User::factory()->create(['name' => 'Neema Mushi']);
    $this->daudi = User::factory()->create(['name' => 'Daudi Kweka', 'email' => 'daudi@ubao.test']);
    $this->rehema = User::factory()->create(['name' => 'Rehema Mbwana']);
    $this->board = Board::createFor($this->neema, 'Kilimanjaro Coffee website');
    $this->board->members()->attach($this->rehema, ['role' => Role::Viewer]);
    $this->card = $this->board->columns->first()->cards()->create(['title' => 'Design the home page']);
});

test('the policy follows the role', function () {
    $this->board->members()->attach($this->daudi, ['role' => Role::Editor]);
    $elia = User::factory()->create();

    expect($this->neema->can('manageMembers', $this->board))->toBeTrue()
        ->and($this->daudi->can('update', $this->board))->toBeTrue()
        ->and($this->daudi->can('manageMembers', $this->board))->toBeFalse()
        ->and($this->rehema->can('view', $this->board))->toBeTrue()
        ->and($this->rehema->can('update', $this->board))->toBeFalse()
        ->and($elia->can('view', $this->board))->toBeFalse();
});

test('a viewer cannot move cards or add columns', function () {
    Livewire::actingAs($this->rehema)->test('pages::board', ['board' => $this->board])
        ->call('moveCard', $this->card->id, 0, $this->board->columns->last()->id)
        ->assertForbidden();

    Livewire::actingAs($this->rehema)->test('pages::board', ['board' => $this->board])
        ->set('newColumn', 'Review')
        ->call('addColumn')
        ->assertForbidden();
});

test('a viewer sees a read-only card but can still comment', function () {
    Livewire::actingAs($this->rehema)->test('card-details', ['card' => $this->card])
        ->assertSee('You can view this board, but not change it.')
        ->set('comment', 'Nice!')
        ->call('addComment')
        ->assertHasNoErrors()
        ->set('title', 'Changed')
        ->assertForbidden();
});

test('the owner invites someone by email', function () {
    Livewire::actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->set('inviteEmail', 'daudi@ubao.test')
        ->set('inviteRole', 'editor')
        ->call('invite')
        ->assertHasNoErrors()
        ->assertSee('Daudi Kweka');

    expect($this->board->roleOf($this->daudi))->toBe(Role::Editor);
});

test('inviting an unknown email or a member again fails', function () {
    Livewire::actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->set('inviteEmail', 'nobody@ubao.test')->call('invite')
        ->assertHasErrors(['inviteEmail' => 'exists'])
        ->set('inviteEmail', $this->rehema->email)->call('invite')
        ->assertHasErrors('inviteEmail');
});

test('only the owner changes roles and removes members', function () {
    $this->board->members()->attach($this->daudi, ['role' => Role::Editor]);

    Livewire::actingAs($this->daudi)->test('pages::board', ['board' => $this->board])
        ->call('removeMember', $this->rehema->id)
        ->assertForbidden();

    Livewire::actingAs($this->neema)->test('pages::board', ['board' => $this->board])
        ->call('changeRole', $this->daudi->id, 'viewer')
        ->call('removeMember', $this->rehema->id);

    expect($this->board->roleOf($this->daudi))->toBe(Role::Viewer)
        ->and($this->board->hasMember($this->rehema))->toBeFalse();
});

test('only members can be assigned to a card', function () {
    $panel = Livewire::actingAs($this->neema)->test('card-details', ['card' => $this->card])
        ->call('toggleAssignee', $this->rehema->id);

    expect($this->card->assignees()->pluck('name')->all())->toBe(['Rehema Mbwana']);

    $panel->call('toggleAssignee', User::factory()->create()->id)->assertStatus(404);
});
