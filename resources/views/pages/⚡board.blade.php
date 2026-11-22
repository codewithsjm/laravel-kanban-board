<?php

use App\Models\Board;
use App\Models\Column;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Board')] class extends Component
{
    public Board $board;

    /** @var array<int, string> The title being typed in each column, by column id. */
    public array $newCard = [];

    public string $newColumn = '';

    public function mount(): void
    {
        // Only the board's members may open it.
        abort_unless($this->board->hasMember(auth()->user()), 403);
    }

    /** @return Collection<int, Column> */
    #[Computed]
    public function columns(): Collection
    {
        return $this->board->columns()->with('cards')->get();
    }

    public function addCard(int $columnId): void
    {
        $this->validate(["newCard.$columnId" => 'required|string|max:120'], attributes: ["newCard.$columnId" => 'title']);

        $column = $this->board->columns()->findOrFail($columnId);
        $column->cards()->create([
            'title' => $this->newCard[$columnId],
            'position' => $column->cards()->count(), // at the bottom
        ]);

        $this->newCard[$columnId] = '';
    }

    public function addColumn(): void
    {
        $this->validate(['newColumn' => 'required|string|max:40'], attributes: ['newColumn' => 'name']);

        $this->board->columns()->create([
            'name' => $this->newColumn,
            'position' => $this->board->columns()->count(), // on the right
        ]);

        $this->reset('newColumn');
    }
};
?>

<div class="flex flex-col gap-6">
    <div class="flex items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <span class="size-4 rounded-full {{ $board->swatch() }}"></span>
            <flux:heading size="xl">{{ $board->name }}</flux:heading>
        </div>

        <flux:avatar.group>
            @foreach ($board->members as $member)
                <flux:avatar circle size="sm" :name="$member->name" :initials="$member->initials()" />
            @endforeach
        </flux:avatar.group>
    </div>

    <div class="flex items-start gap-4 overflow-x-auto pb-4">
        @foreach ($this->columns as $column)
            <div wire:key="column-{{ $column->id }}" class="flex w-56 shrink-0 flex-col gap-3 rounded-xl bg-zinc-100 p-3 dark:bg-zinc-900">
                <div class="flex items-center justify-between gap-2 px-1">
                    <h3 class="text-sm font-semibold text-zinc-800 dark:text-white">{{ $column->name }}</h3>
                    <flux:badge size="sm">{{ $column->cards->count() }}</flux:badge>
                </div>

                <div class="flex min-h-2 flex-col gap-2">
                    @foreach ($column->cards as $card)
                        <div wire:key="card-{{ $card->id }}" class="rounded-lg bg-white p-3 text-sm text-zinc-800 shadow-xs ring-1 ring-zinc-950/5 dark:bg-zinc-800 dark:text-white dark:ring-white/10">
                            {{ $card->title }}
                        </div>
                    @endforeach
                </div>

                <div x-data="{ adding: false }">
                    <form x-show="adding" x-cloak wire:submit="addCard({{ $column->id }})" class="flex flex-col gap-2">
                        <flux:input wire:model="newCard.{{ $column->id }}" :placeholder="__('Card title')" x-on:keydown.escape="adding = false" />
                        <flux:error name="newCard.{{ $column->id }}" />
                        <div class="flex gap-2">
                            <flux:button type="submit" size="sm" variant="primary">{{ __('Add card') }}</flux:button>
                            <flux:button size="sm" variant="ghost" x-on:click="adding = false">{{ __('Cancel') }}</flux:button>
                        </div>
                    </form>

                    <flux:button
                        x-show="! adding"
                        x-on:click="adding = true; $nextTick(() => $root.querySelector('input').focus())"
                        size="sm"
                        variant="subtle"
                        icon="plus"
                        class="w-full justify-start!"
                    >
                        {{ __('Add a card') }}
                    </flux:button>
                </div>
            </div>
        @endforeach

        <form wire:submit="addColumn" class="flex w-56 shrink-0 flex-col gap-2 rounded-xl border border-dashed border-zinc-300 p-3 dark:border-zinc-700">
            <flux:input wire:model="newColumn" :placeholder="__('New column')" icon="plus" />
            <flux:error name="newColumn" />
        </form>
    </div>
</div>
