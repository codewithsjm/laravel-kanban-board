<?php

use App\Models\Card;
use Livewire\Component;

new class extends Component
{
    public Card $card;
};
?>

<div class="fixed inset-0 z-50 flex justify-end" x-on:keydown.escape.window="$wire.$parent.closeCard()">
    <div class="absolute inset-0 bg-zinc-900/40" wire:click="$parent.closeCard()"></div>

    <div class="relative flex h-full w-full max-w-lg flex-col gap-6 overflow-y-auto bg-white p-6 shadow-xl dark:bg-zinc-800">
        <div class="flex items-start justify-between gap-4">
            <div class="flex-1">
                <flux:heading size="xl">{{ $card->title }}</flux:heading>
                <flux:text class="mt-1">{{ __('In') }} <strong>{{ $card->column->name }}</strong></flux:text>
            </div>

            <flux:button variant="ghost" icon="x-mark" wire:click="$parent.closeCard()" :aria-label="__('Close')" />
        </div>
    </div>
</div>
