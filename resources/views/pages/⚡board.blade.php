<?php

use App\Models\Board;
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
</div>
