<?php

use App\Models\Board;
use App\Models\Card;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    public Card $card;

    #[Validate('required|string|max:120')]
    public string $title = '';

    #[Validate('nullable|string|max:5000')]
    public string $description = '';

    #[Validate('nullable|date')]
    public ?string $dueOn = null;

    public string $labelName = '';

    public string $labelColor = 'blue';

    public string $newItem = '';

    public string $comment = '';

    public function mount(): void
    {
        $this->authorize('view', $this->card->column->board);

        $this->title = $this->card->title;
        $this->description = $this->card->description ?? '';
        $this->dueOn = $this->card->due_on?->format('Y-m-d');
    }

    public function updatedDueOn(): void
    {
        $this->authorize('update', $this->card->column->board);
        $this->validateOnly('dueOn');
        $this->card->update(['due_on' => $this->dueOn ?: null]);
        $this->dispatch('card-updated', activity: $this->dueOn
            ? "set “{$this->card->title}” due on {$this->card->due_on->format('j M')}"
            : "removed the due date of “{$this->card->title}”", card: $this->card->id);
    }

    // Saved as soon as the title field loses focus (wire:model.live.blur).
    public function updatedTitle(): void
    {
        $this->authorize('update', $this->card->column->board);
        $this->validateOnly('title');
        $this->card->update(['title' => $this->title]);
        $this->dispatch('card-updated');
    }

    public function toggleLabel(int $labelId): void
    {
        $this->authorize('update', $this->card->column->board);
        $label = $this->card->column->board->labels()->findOrFail($labelId);

        $this->card->labels()->toggle($label);
        $this->dispatch('card-updated');
    }

    public function toggleAssignee(int $userId): void
    {
        $this->authorize('update', $this->card->column->board);

        $member = $this->card->column->board->members()->findOrFail($userId); // members only
        $added = $this->card->assignees()->toggle($member)['attached'];

        $this->dispatch('card-updated', activity: $added
            ? "assigned {$member->name} to “{$this->card->title}”"
            : "took {$member->name} off “{$this->card->title}”", card: $this->card->id);
    }

    public function addLabel(): void
    {
        $this->authorize('update', $this->card->column->board);
        $this->validate([
            'labelName' => 'required|string|max:30',
            'labelColor' => 'required|in:'.implode(',', array_keys(Board::COLORS)),
        ], attributes: ['labelName' => 'label']);

        $label = $this->card->column->board->labels()->create(['name' => $this->labelName, 'color' => $this->labelColor]);
        $this->card->labels()->attach($label);

        $this->reset('labelName', 'labelColor');
        $this->dispatch('card-updated');
    }

    public function saveDescription(): void
    {
        $this->authorize('update', $this->card->column->board);
        $this->validateOnly('description');
        $this->card->update(['description' => $this->description ?: null]);
        $this->dispatch('card-updated');
    }

    public function addItem(): void
    {
        $this->authorize('update', $this->card->column->board);
        $this->validate(['newItem' => 'required|string|max:200'], attributes: ['newItem' => 'item']);

        $this->card->checklistItems()->create([
            'body' => $this->newItem,
            'position' => $this->card->checklistItems()->count(),
        ]);

        $this->reset('newItem');
        $this->dispatch('card-updated');
    }

    public function toggleItem(int $itemId): void
    {
        $this->authorize('update', $this->card->column->board);
        $item = $this->card->checklistItems()->findOrFail($itemId);
        $item->update(['done' => ! $item->done]);

        $this->dispatch('card-updated', activity: $item->done ? "completed “{$item->body}” on “{$this->card->title}”" : null, card: $this->card->id);
    }

    public function removeItem(int $itemId): void
    {
        $this->authorize('update', $this->card->column->board);
        $this->card->checklistItems()->findOrFail($itemId)->delete();

        $this->dispatch('card-updated');
    }

    public function addComment(): void
    {
        $this->validate(['comment' => 'required|string|max:2000']);

        $this->card->comments()->create([
            'user_id' => auth()->id(),
            'body' => $this->comment,
        ]);

        $this->reset('comment');
        $this->dispatch('card-updated', activity: "commented on “{$this->card->title}”", card: $this->card->id);
    }

    public function delete(): void
    {
        $this->authorize('update', $this->card->column->board);
        $column = $this->card->column;
        $this->card->delete();
        $column->renumber($column->cards()->pluck('id'));

        $this->dispatch('card-deleted', title: $this->card->title);
    }
};
?>

<div class="fixed inset-0 z-50 flex justify-end" x-on:keydown.escape.window="$wire.$parent.closeCard()">
    <div class="absolute inset-0 bg-zinc-900/40" wire:click="$parent.closeCard()"></div>

    <div class="relative flex h-full w-full max-w-lg flex-col gap-6 overflow-y-auto bg-white p-6 shadow-xl dark:bg-zinc-800">
        @php($canEdit = auth()->user()->can('update', $card->column->board))
        <div class="flex items-start justify-between gap-4">
            <div class="flex-1">
                <input
                    @disabled(! $canEdit)
                    wire:model.live.blur="title"
                    x-on:keydown.enter="$el.blur()"
                    class="w-full rounded-md border border-transparent bg-transparent px-1 py-0.5 text-xl font-semibold text-zinc-800 hover:border-zinc-200 focus:border-zinc-300 focus:outline-none dark:text-white dark:hover:border-zinc-600"
                    aria-label="{{ __('Title') }}"
                />
                <flux:error name="title" />
                <flux:text class="mt-1">{{ __('In') }} <strong>{{ $card->column->name }}</strong></flux:text>
            </div>

            <flux:button variant="ghost" icon="x-mark" wire:click="$parent.closeCard()" :aria-label="__('Close')" />
        </div>

        @unless ($canEdit)
            <flux:callout icon="eye" variant="secondary" :heading="__('You can view this board, but not change it.')" />
        @endunless

        <fieldset @disabled(! $canEdit) class="contents">
        <div class="flex flex-col gap-2">
            <flux:label>{{ __('Assigned to') }}</flux:label>
            <div class="flex flex-wrap gap-2">
                @foreach ($card->column->board->members as $member)
                    @php($assigned = $card->assignees->contains($member))
                    <button
                        type="button"
                        wire:click="toggleAssignee({{ $member->id }})"
                        wire:key="assignee-{{ $member->id }}"
                        @class([
                            'flex items-center gap-2 rounded-full py-1 ps-1 pe-3 text-sm transition',
                            'bg-blue-50 text-blue-800 ring-1 ring-blue-300 dark:bg-blue-500/20 dark:text-blue-200' => $assigned,
                            'text-zinc-500 hover:bg-zinc-100 dark:hover:bg-zinc-700' => ! $assigned,
                        ])
                    >
                        <flux:avatar circle size="xs" :name="$member->name" :initials="$member->initials()" />
                        {{ strtok($member->name, ' ') }}
                    </button>
                @endforeach
            </div>
        </div>

        <div class="flex flex-col gap-2">
            <flux:label>{{ __('Labels') }}</flux:label>
            <div class="flex flex-wrap gap-2">
                @foreach ($card->column->board->labels as $label)
                    @php($on = $card->labels->contains($label))
                    <button
                        type="button"
                        wire:click="toggleLabel({{ $label->id }})"
                        wire:key="label-{{ $label->id }}"
                        @class([
                            'rounded-md px-2.5 py-1 text-sm font-medium text-white transition',
                            $label->swatch(),
                            'opacity-30 hover:opacity-60' => ! $on,
                        ])
                    >
                        {{ $label->name }}
                    </button>
                @endforeach
            </div>

            <form wire:submit="addLabel" class="flex items-center gap-2">
                <flux:input wire:model="labelName" size="sm" :placeholder="__('New label')" class="max-w-40" />
                @foreach (Board::COLORS as $key => $swatch)
                    <button
                        type="button"
                        wire:click="$set('labelColor', '{{ $key }}')"
                        aria-label="{{ $key }}"
                        @class(["size-5 rounded-full $swatch", 'ring-2 ring-zinc-900 ring-offset-1 dark:ring-white' => $labelColor === $key])
                    ></button>
                @endforeach
                <flux:button type="submit" size="sm">{{ __('Add') }}</flux:button>
            </form>
            <flux:error name="labelName" />
        </div>

        <div class="w-48">
            <flux:input type="date" wire:model.live="dueOn" :label="__('Due date')" />
        </div>

        <form wire:submit="saveDescription" class="flex flex-col gap-2">
            <flux:textarea wire:model="description" :label="__('Description')" rows="4" :placeholder="__('Add more detail…')" />
            <div>
                <flux:button type="submit" size="sm" variant="primary">{{ __('Save') }}</flux:button>
            </div>
        </form>

        @php($items = $card->checklistItems)
        <div class="flex flex-col gap-3">
            <div class="flex items-center justify-between">
                <flux:label>{{ __('Checklist') }}</flux:label>
                @if ($items->isNotEmpty())
                    <flux:text size="sm">{{ $items->where('done', true)->count() }}/{{ $items->count() }}</flux:text>
                @endif
            </div>

            @if ($items->isNotEmpty())
                <div class="h-2 overflow-hidden rounded-full bg-zinc-200 dark:bg-zinc-700">
                    <div class="h-full rounded-full bg-emerald-500 transition-all" style="width: {{ round($items->where('done', true)->count() / $items->count() * 100) }}%"></div>
                </div>
            @endif

            <div class="flex flex-col gap-1">
                @foreach ($items as $item)
                    <div wire:key="item-{{ $item->id }}" class="group flex items-center gap-3 rounded-md px-1 py-1 hover:bg-zinc-50 dark:hover:bg-zinc-700/50">
                        <flux:checkbox :checked="$item->done" :disabled="! $canEdit" wire:click="toggleItem({{ $item->id }})" />
                        <span @class(['flex-1 text-sm', 'text-zinc-400 line-through' => $item->done, 'text-zinc-800 dark:text-white' => ! $item->done])>{{ $item->body }}</span>
                        <flux:button size="xs" variant="ghost" icon="x-mark" class="opacity-0 group-hover:opacity-100" wire:click="removeItem({{ $item->id }})" :aria-label="__('Remove')" />
                    </div>
                @endforeach
            </div>

            <form wire:submit="addItem">
                <flux:input wire:model="newItem" size="sm" icon="plus" :placeholder="__('Add an item')" />
                <flux:error name="newItem" />
            </form>
        </div>
        </fieldset>

        <div class="flex flex-col gap-3">
            <flux:label>{{ __('Comments') }}</flux:label>

            <form wire:submit="addComment" class="flex flex-col gap-2">
                <flux:textarea wire:model="comment" rows="2" :placeholder="__('Write a comment…')" />
                <flux:error name="comment" />
                <div>
                    <flux:button type="submit" size="sm">{{ __('Comment') }}</flux:button>
                </div>
            </form>

            @foreach ($card->comments()->with('user')->get() as $comment)
                <div wire:key="comment-{{ $comment->id }}" class="flex gap-3">
                    <flux:avatar circle size="sm" :name="$comment->user->name" :initials="$comment->user->initials()" />
                    <div class="flex-1">
                        <div class="flex items-baseline gap-2">
                            <span class="text-sm font-medium text-zinc-800 dark:text-white">{{ $comment->user->name }}</span>
                            <flux:text size="sm">{{ $comment->created_at->diffForHumans() }}</flux:text>
                        </div>
                        <p class="mt-1 rounded-lg bg-zinc-50 px-3 py-2 text-sm whitespace-pre-line text-zinc-700 dark:bg-zinc-700/50 dark:text-zinc-200">{{ $comment->body }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($canEdit)
        <div class="mt-auto border-t border-zinc-200 pt-4 dark:border-zinc-700">
            <flux:button variant="danger" size="sm" icon="trash" wire:click="delete" wire:confirm="{{ __('Delete this card?') }}">
                {{ __('Delete card') }}
            </flux:button>
        </div>
        @endif
    </div>
</div>
