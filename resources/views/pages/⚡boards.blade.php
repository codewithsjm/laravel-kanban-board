<?php

use App\Models\Board;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Boards')] class extends Component
{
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
};
?>

<div class="flex flex-col gap-6">
    <div class="flex items-center justify-between gap-4">
        <div>
            <flux:heading size="xl">{{ __('Your boards') }}</flux:heading>
            <flux:text>{{ __('Every board you are a member of.') }}</flux:text>
        </div>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse ($this->boards as $board)
            <div wire:key="board-{{ $board->id }}" class="overflow-hidden rounded-xl border border-zinc-200 bg-white dark:border-zinc-700 dark:bg-zinc-900">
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
            </div>
        @empty
            <flux:text>{{ __('No boards yet. Create your first one.') }}</flux:text>
        @endforelse
    </div>
</div>
