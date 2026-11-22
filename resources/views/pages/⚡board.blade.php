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
            </div>
        @endforeach
    </div>
</div>
