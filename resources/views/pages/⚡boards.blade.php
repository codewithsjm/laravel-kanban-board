<?php

use App\Models\Board;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Attributes\Validate;
use Livewire\Component;

new #[Title('Boards')] class extends Component
{
    #[Validate('required|string|max:60')]
    public string $name = '';

    #[Validate('required|in:blue,emerald,amber,rose,violet')]
    public string $color = 'blue';

    /** @return Collection<int, Board> */
    #[Computed]
    public function boards(): Collection
    {
        return auth()->user()->boards()
            ->withCount(['columns', 'cards'])
            ->with('members')
            ->orderBy('name')
            ->get();
    }

    public function create(): void
    {
        $this->validate();

        $board = Board::createFor(auth()->user(), $this->name, $this->color);

        $this->redirectRoute('boards.show', $board, navigate: true);
    }
};
?>

<div class="flex flex-col gap-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ __('Your boards') }}</flux:heading>
            <flux:text>{{ __('Every board you are a member of.') }}</flux:text>
        </div>

        <flux:modal.trigger name="new-board">
            <flux:button variant="primary" icon="plus">{{ __('New board') }}</flux:button>
        </flux:modal.trigger>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($this->boards as $board)
            <a href="{{ route('boards.show', $board) }}" wire:navigate wire:key="board-{{ $board->id }}" class="overflow-hidden rounded-xl border border-zinc-200 bg-white transition hover:shadow-md dark:border-zinc-700 dark:bg-zinc-900">
                <div class="h-16 {{ $board->swatch() }}"></div>
                <div class="flex flex-col gap-3 p-4">
                    <flux:heading size="lg">{{ $board->name }}</flux:heading>
                    <flux:text>
                        {{ trans_choice(':count column|:count columns', $board->columns_count) }}
                        · {{ trans_choice(':count card|:count cards', $board->cards_count) }}
                    </flux:text>
                    <flux:avatar.group>
                        @foreach ($board->members as $member)
                            <flux:avatar circle size="sm" :name="$member->name" :initials="$member->initials()" />
                        @endforeach
                    </flux:avatar.group>
                </div>
            </a>
        @empty
            <flux:text>{{ __('No boards yet. Create your first one.') }}</flux:text>
        @endforelse
    </div>

    <flux:modal name="new-board" class="md:w-96">
        <form wire:submit="create" class="flex flex-col gap-6">
            <flux:heading size="lg">{{ __('New board') }}</flux:heading>

            <flux:input wire:model="name" :label="__('Name')" placeholder="Tamasha la Bagamoyo" />

            <flux:field>
                <flux:label>{{ __('Colour') }}</flux:label>
                <div class="flex gap-3">
                    @foreach (Board::COLORS as $key => $swatch)
                        <button
                            type="button"
                            wire:click="$set('color', '{{ $key }}')"
                            aria-label="{{ $key }}"
                            @class([
                                "size-8 rounded-full $swatch",
                                'ring-2 ring-zinc-900 ring-offset-2 dark:ring-white dark:ring-offset-zinc-800' => $color === $key,
                            ])
                        ></button>
                    @endforeach
                </div>
            </flux:field>

            <div class="flex justify-end gap-2">
                <flux:modal.close>
                    <flux:button variant="ghost">{{ __('Cancel') }}</flux:button>
                </flux:modal.close>
                <flux:button type="submit" variant="primary">{{ __('Create board') }}</flux:button>
            </div>
        </form>
    </flux:modal>
</div>
