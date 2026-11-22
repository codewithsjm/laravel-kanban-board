<?php

use App\Enums\Role;
use App\Events\BoardChanged;
use App\Models\Activity;
use App\Models\Board;
use App\Models\Card;
use App\Models\Column;
use App\Models\User;
use Flux\Flux;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

new #[Title('Board')] class extends Component
{
    public Board $board;

    /** @var array<int, string> The title being typed in each column, by column id. */
    public array $newCard = [];

    public string $newColumn = '';

    public string $inviteEmail = '';

    public string $inviteRole = 'editor';

    /** The open card, kept in the URL (?card=12) so a link opens it too. */
    #[Url(as: 'card')]
    public ?int $cardId = null;

    public bool $showActivity = false;

    // Search and filters live in the URL: ?search=logo&label=2 can be bookmarked and shared.
    #[Url]
    public string $search = '';

    #[Url]
    public ?int $label = null;

    #[Url]
    public ?int $person = null;

    #[Url]
    public string $due = '';

    /** Goes up whenever someone else changes the board, so an open card panel loads again. */
    public int $version = 0;

    public function mount(): void
    {
        // Only the board's members may open it: BoardPolicy::view.
        $this->authorize('view', $this->board);
    }

    /** @return Collection<int, Column> */
    #[Computed]
    public function columns(): Collection
    {
        return $this->board->columns()->with(['cards' => fn ($cards) => $this->filter($cards)
            ->with(['labels', 'assignees'])
            ->withCount(['comments', 'checklistItems', 'checklistItems as done_items_count' => fn ($items) => $items->where('done', true)]),
        ])->get();
    }

    /**
     * Only the cards that match the search and every filter that is set.
     *
     * @param  HasMany<Card, Column>  $cards
     * @return HasMany<Card, Column>
     */
    private function filter(HasMany $cards): HasMany
    {
        return $cards
            ->when($this->search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->where('title', 'like', "%{$this->search}%")
                ->orWhere('description', 'like', "%{$this->search}%")))
            ->when($this->label, fn ($query) => $query->whereHas('labels', fn ($labels) => $labels->whereKey($this->label)))
            ->when($this->person, fn ($query) => $query->whereHas('assignees', fn ($people) => $people->whereKey($this->person)))
            ->when($this->due === 'overdue', fn ($query) => $query->whereDate('due_on', '<', today()))
            ->when($this->due === 'week', fn ($query) => $query->whereBetween('due_on', [today(), today()->addDays(7)]))
            ->when($this->due === 'none', fn ($query) => $query->whereNull('due_on'));
    }

    public function filtering(): bool
    {
        return $this->search !== '' || $this->label || $this->person || $this->due !== '';
    }

    public function clearFilters(): void
    {
        $this->reset('search', 'label', 'person', 'due');
    }

    /** @return Collection<int, Activity> */
    #[Computed]
    public function activities(): Collection
    {
        return $this->board->activities()->with('user')->limit(30)->get();
    }

    #[Computed]
    public function openCard(): ?Card
    {
        return $this->cardId ? $this->board->cards()->find($this->cardId) : null;
    }

    /**
     * Tell everyone else on this board that it changed. toOthers(): not back to this browser.
     */
    private function changed(?string $activity = null, ?Card $card = null): void
    {
        $message = null;

        if ($activity) {
            $this->board->log(auth()->user(), $activity, $card);
            $message = auth()->user()->name.' '.$activity;
        }

        broadcast(new BoardChanged($this->board, $message))->toOthers();
    }

    /**
     * Someone else changed the board: Reverb tells Echo, Echo tells Livewire, and handling it re-renders the board.
     */
    #[On('echo-private:board.{board.id},BoardChanged')]
    public function boardChanged(array $event = []): void
    {
        if ($event['message'] ?? null) {
            Flux::toast($event['message'], duration: 4000);
        }

        unset($this->openCard);
        $this->board->load('members');
        $this->version++;
    }

    #[On('card-updated')]
    public function refreshBoard(?string $activity = null, ?int $card = null): void
    {
        // Re-rendering shows the panel's change here; the others hear about it from Reverb.
        $this->changed($activity, $card ? $this->board->cards()->find($card) : null);
    }

    public function closeCard(): void
    {
        $this->cardId = null;
    }

    #[On('card-deleted')]
    public function cardDeleted(string $title): void
    {
        $this->closeCard();
        $this->changed("deleted “{$title}”");
    }

    public function addCard(int $columnId): void
    {
        $this->authorize('update', $this->board);
        $this->validate(["newCard.$columnId" => 'required|string|max:120'], attributes: ["newCard.$columnId" => 'title']);

        $column = $this->board->columns()->findOrFail($columnId);
        $card = $column->cards()->create([
            'title' => $this->newCard[$columnId],
            'position' => $column->cards()->count(), // at the bottom
        ]);

        $this->newCard[$columnId] = '';
        $this->changed("added “{$card->title}” to {$column->name}", $card);
    }

    public function addColumn(): void
    {
        $this->authorize('update', $this->board);
        $this->validate(['newColumn' => 'required|string|max:40'], attributes: ['newColumn' => 'name']);

        $this->board->columns()->create([
            'name' => $this->newColumn,
            'position' => $this->board->columns()->count(), // on the right
        ]);

        $this->changed("added the column {$this->newColumn}");
        $this->reset('newColumn');
    }

    /**
     * wire:sort calls this when a card is dropped: which card, where in the list, and which column's list.
     */
    public function invite(): void
    {
        $this->authorize('manageMembers', $this->board);

        $this->validate([
            'inviteEmail' => ['required', 'email', 'exists:users,email'],
            'inviteRole' => ['required', Rule::in([Role::Editor->value, Role::Viewer->value])],
        ], ['inviteEmail.exists' => __('Nobody with that email has an Ubao account yet.')]);

        $user = User::where('email', $this->inviteEmail)->sole();

        if ($this->board->hasMember($user)) {
            $this->addError('inviteEmail', __(':name is already on this board.', ['name' => $user->name]));

            return;
        }

        $this->board->members()->attach($user, ['role' => $this->inviteRole]);
        $this->board->load('members');
        $this->changed("added {$user->name} as ".Role::from($this->inviteRole)->label());
        $this->reset('inviteEmail', 'inviteRole');
    }

    public function changeRole(int $userId, string $role): void
    {
        $this->authorize('manageMembers', $this->board);

        $role = Role::from($role);
        abort_if($role === Role::Owner || $userId === $this->board->user_id, 403); // one owner, and they stay

        $this->board->members()->updateExistingPivot($userId, ['role' => $role]);
        $this->board->load('members');
        $this->changed();
    }

    public function removeMember(int $userId): void
    {
        $this->authorize('manageMembers', $this->board);
        abort_if($userId === $this->board->user_id, 403);

        $name = $this->board->members()->findOrFail($userId)->name;
        $this->board->members()->detach($userId);
        $this->board->load('members');
        $this->changed("removed {$name} from the board");
    }

    public function moveColumn(int $columnId, int $position): void
    {
        $this->authorize('update', $this->board);
        abort_if($this->filtering(), 422);
        $this->board->moveColumn($this->board->columns()->findOrFail($columnId), $position);
        $this->changed();
    }

    public function moveCard(int $cardId, int $position, int $columnId): void
    {
        $this->authorize('update', $this->board);
        abort_if($this->filtering(), 422);
        $card = $this->board->cards()->findOrFail($cardId);
        $column = $this->board->columns()->findOrFail($columnId);
        $from = $card->column;

        $card->moveTo($column, $position);

        // Moving a card up or down its own column isn't news; moving it to another column is.
        $this->changed($from->isNot($column) ? "moved “{$card->title}” from {$from->name} to {$column->name}" : null, $card);
    }

    public function renameColumn(int $columnId, string $name): void
    {
        $this->authorize('update', $this->board);
        $name = trim($name);

        $column = $this->board->columns()->findOrFail($columnId);

        if ($name !== '' && mb_strlen($name) <= 40 && $name !== $column->name) {
            $this->changed("renamed the column {$column->name} to {$name}");
            $column->update(['name' => $name]);
        }
    }
};
?>

<div class="flex flex-col gap-6">
    <div class="flex flex-wrap items-center gap-4">
        <div class="me-auto flex items-center gap-3">
            <span class="size-4 rounded-full {{ $board->swatch() }}"></span>
            <flux:heading size="xl">{{ $board->name }}</flux:heading>
        </div>

        <div x-data="boardPresence({{ $board->id }})" wire:ignore class="flex items-center gap-2" x-show="people.length > 1" x-cloak>
            <flux:text size="sm">{{ __('Here now') }}</flux:text>
            <template x-for="person in people" :key="person.id">
                <span
                    class="relative flex size-8 items-center justify-center rounded-full bg-blue-100 text-xs font-semibold text-blue-800 dark:bg-blue-500/20 dark:text-blue-200"
                    :title="person.name"
                >
                    <span x-text="person.initials"></span>
                    <span class="absolute -end-0.5 -bottom-0.5 size-3 rounded-full bg-emerald-500 ring-2 ring-white dark:ring-zinc-800"></span>
                </span>
            </template>
        </div>

        <flux:button size="sm" icon="bolt" wire:click="$toggle('showActivity')">{{ __('Activity') }}</flux:button>

        <flux:modal.trigger name="members">
            <button type="button" class="flex items-center gap-3" aria-label="{{ __('Members') }}">
                <flux:avatar.group>
                    @foreach ($board->members as $member)
                        <flux:avatar circle size="sm" :name="$member->name" :initials="$member->initials()" />
                    @endforeach
                </flux:avatar.group>
                <flux:badge size="sm" icon="users">{{ __('Members') }}</flux:badge>
            </button>
        </flux:modal.trigger>
    </div>

    @php($canEdit = auth()->user()->can('update', $board))
    @php($canSort = $canEdit && ! $this->filtering())

    <div class="flex flex-wrap items-center gap-2">
        <flux:input wire:model.live.debounce.300ms="search" icon="magnifying-glass" size="sm" :placeholder="__('Search cards')" class="max-w-56" clearable />

        <flux:select wire:model.live="label" size="sm" class="max-w-40">
            <flux:select.option value="">{{ __('Any label') }}</flux:select.option>
            @foreach ($board->labels as $boardLabel)
                <flux:select.option :value="$boardLabel->id">{{ $boardLabel->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="person" size="sm" class="max-w-40">
            <flux:select.option value="">{{ __('Anyone') }}</flux:select.option>
            @foreach ($board->members as $member)
                <flux:select.option :value="$member->id">{{ $member->name }}</flux:select.option>
            @endforeach
        </flux:select>

        <flux:select wire:model.live="due" size="sm" class="max-w-40">
            <flux:select.option value="">{{ __('Any due date') }}</flux:select.option>
            <flux:select.option value="overdue">{{ __('Overdue') }}</flux:select.option>
            <flux:select.option value="week">{{ __('Due this week') }}</flux:select.option>
            <flux:select.option value="none">{{ __('No due date') }}</flux:select.option>
        </flux:select>

        @if ($this->filtering())
            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="clearFilters">{{ __('Clear') }}</flux:button>
            <flux:text size="sm">
                {{ __('Showing :shown of :total cards', ['shown' => $this->columns->sum(fn ($column) => $column->cards->count()), 'total' => $board->cards()->count()]) }}
            </flux:text>
        @endif
    </div>

    <div wire:sort.ghost="moveColumn" wire:sort:config="{ forceFallback: true, disabled: {{ $canSort ? 'false' : 'true' }} }" class="flex items-start gap-4 overflow-x-auto pb-4 select-none">
        @foreach ($this->columns as $column)
            <div wire:key="column-{{ $column->id }}" wire:sort:item="{{ $column->id }}" class="flex w-56 shrink-0 flex-col gap-3 rounded-xl bg-zinc-100 p-3 dark:bg-zinc-900">
                <div wire:sort:handle x-data="{ editing: false, name: @js($column->name) }" class="flex cursor-grab items-center justify-between gap-2 px-1">
                    <h3
                        x-show="! editing"
                        x-on:dblclick="if (@js($canEdit)) { editing = true; $nextTick(() => $refs.name.select()) }"
                        class="cursor-text text-sm font-semibold text-zinc-800 dark:text-white"
                        title="{{ __('Double-click to rename') }}"
                    >
                        {{ $column->name }}
                    </h3>
                    <input
                        x-show="editing"
                        x-cloak
                        x-ref="name"
                        x-model="name"
                        x-on:keydown.enter="editing = false; $wire.renameColumn({{ $column->id }}, name)"
                        x-on:keydown.escape="editing = false"
                        x-on:blur="editing = false"
                        class="w-full rounded-md border border-zinc-300 bg-white px-2 py-1 text-sm font-semibold dark:border-zinc-600 dark:bg-zinc-800"
                    />
                    <flux:badge size="sm">{{ $column->cards->count() }}</flux:badge>
                </div>

                <div
                    wire:sort.ghost="moveCard"
                    wire:sort:config="{ forceFallback: true, disabled: {{ $canSort ? 'false' : 'true' }} }"
                    wire:sort:group="cards"
                    wire:sort:group-id="{{ $column->id }}"
                    class="flex min-h-10 flex-col gap-2"
                >
                    @foreach ($column->cards as $card)
                        <div wire:key="card-{{ $card->id }}" wire:sort:item="{{ $card->id }}" wire:click="$set('cardId', {{ $card->id }})" class="cursor-grab rounded-lg bg-white p-3 text-sm text-zinc-800 shadow-xs ring-1 ring-zinc-950/5 dark:bg-zinc-800 dark:text-white dark:ring-white/10">
                            @if ($card->labels->isNotEmpty())
                                <div class="mb-2 flex flex-wrap gap-1">
                                    @foreach ($card->labels as $label)
                                        <span class="rounded px-1.5 py-0.5 text-xs font-medium text-white {{ $label->swatch() }}">{{ $label->name }}</span>
                                    @endforeach
                                </div>
                            @endif

                            {{ $card->title }}

                            <div class="flex flex-wrap items-center gap-x-2">
                                @if ($card->due_on)
                                    <div @class([
                                        'mt-2 inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-xs font-medium',
                                        'bg-red-100 text-red-700 dark:bg-red-500/20 dark:text-red-300' => $card->isOverdue(),
                                        'bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300' => ! $card->isOverdue(),
                                    ])>
                                        <flux:icon.clock variant="micro" />
                                        {{ $card->due_on->format('j M') }}
                                    </div>
                                @endif

                                @if ($card->checklist_items_count)
                                    <div @class([
                                        'mt-2 inline-flex items-center gap-1 rounded px-1.5 py-0.5 text-xs font-medium',
                                        'bg-emerald-100 text-emerald-700 dark:bg-emerald-500/20 dark:text-emerald-300' => $card->done_items_count === $card->checklist_items_count,
                                        'bg-zinc-100 text-zinc-600 dark:bg-zinc-700 dark:text-zinc-300' => $card->done_items_count !== $card->checklist_items_count,
                                    ])>
                                        <flux:icon.check-circle variant="micro" />
                                        {{ $card->done_items_count }}/{{ $card->checklist_items_count }}
                                    </div>
                                @endif

                                @if ($card->comments_count)
                                    <div class="mt-2 inline-flex items-center gap-1 text-xs text-zinc-500 dark:text-zinc-400">
                                        <flux:icon.chat-bubble-left variant="micro" />
                                        {{ $card->comments_count }}
                                    </div>
                                @endif

                                @if ($card->assignees->isNotEmpty())
                                    <div class="mt-2 ms-auto flex -space-x-1">
                                        @foreach ($card->assignees as $person)
                                            <flux:avatar circle size="xs" :name="$person->name" :initials="$person->initials()" />
                                        @endforeach
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>

                @if ($canEdit)
                <div x-data="{ adding: false }" wire:sort:ignore>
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
                @endif
            </div>
        @endforeach

        @if ($canEdit)
        <form wire:submit="addColumn" class="flex w-56 shrink-0 flex-col gap-2 rounded-xl border border-dashed border-zinc-300 p-3 dark:border-zinc-700">
            <flux:input wire:model="newColumn" :placeholder="__('New column')" icon="plus" />
            <flux:error name="newColumn" />
        </form>
        @endif
    </div>

    @if ($showActivity)
        <aside class="fixed inset-y-0 end-0 z-40 flex w-full max-w-sm flex-col border-s border-zinc-200 bg-white shadow-xl dark:border-zinc-700 dark:bg-zinc-800">
            <div class="flex items-center justify-between border-b border-zinc-200 p-4 dark:border-zinc-700">
                <flux:heading size="lg">{{ __('Activity') }}</flux:heading>
                <flux:button variant="ghost" size="sm" icon="x-mark" wire:click="$set('showActivity', false)" :aria-label="__('Close')" />
            </div>

            <div class="flex-1 overflow-y-auto p-4">
                @forelse ($this->activities as $activity)
                    <div wire:key="activity-{{ $activity->id }}" class="flex gap-3 py-2">
                        <flux:avatar circle size="xs" :name="$activity->user->name" :initials="$activity->user->initials()" />
                        <div class="text-sm">
                            <span class="font-medium text-zinc-800 dark:text-white">{{ $activity->user->name }}</span>
                            <span class="text-zinc-600 dark:text-zinc-300">{{ $activity->description }}</span>
                            <div class="text-xs text-zinc-400">{{ $activity->created_at->diffForHumans() }}</div>
                        </div>
                    </div>
                @empty
                    <flux:text>{{ __('Nothing has happened yet.') }}</flux:text>
                @endforelse
            </div>
        </aside>
    @endif

    <flux:modal name="members" class="w-full md:w-[32rem]">
        <div class="flex flex-col gap-6">
            <div>
                <flux:heading size="lg">{{ __('Members') }}</flux:heading>
                <flux:text>{{ __('Owners and editors change cards. Viewers can look and comment.') }}</flux:text>
            </div>

            <div class="flex flex-col divide-y divide-zinc-200 dark:divide-zinc-700">
                @foreach ($board->members as $member)
                    <div wire:key="member-{{ $member->id }}" class="flex items-center gap-3 py-3">
                        <flux:avatar circle size="sm" :name="$member->name" :initials="$member->initials()" />
                        <div class="flex-1">
                            <div class="text-sm font-medium text-zinc-800 dark:text-white">{{ $member->name }}</div>
                            <flux:text size="sm">{{ $member->email }}</flux:text>
                        </div>
                        @if (auth()->user()->can('manageMembers', $board) && $member->id !== $board->user_id)
                            <flux:select size="sm" class="max-w-28" wire:change="changeRole({{ $member->id }}, $event.target.value)">
                                @foreach ([Role::Editor, Role::Viewer] as $role)
                                    <flux:select.option :value="$role->value" :selected="$member->pivot->role === $role->value">{{ $role->label() }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:button size="sm" variant="ghost" icon="x-mark" wire:click="removeMember({{ $member->id }})" wire:confirm="{{ __('Remove :name from this board?', ['name' => $member->name]) }}" :aria-label="__('Remove')" />
                        @else
                            <flux:badge size="sm">{{ Role::from($member->pivot->role)->label() }}</flux:badge>
                        @endif
                    </div>
                @endforeach
            </div>

            @can('manageMembers', $board)
                <form wire:submit="invite" class="flex flex-col gap-3">
                    <flux:heading>{{ __('Invite someone') }}</flux:heading>
                    <div class="flex gap-2">
                        <flux:input wire:model="inviteEmail" type="email" placeholder="salma@ubao.test" class="flex-1" />
                        <flux:select wire:model="inviteRole" class="max-w-32">
                            <flux:select.option value="editor">{{ __('Editor') }}</flux:select.option>
                            <flux:select.option value="viewer">{{ __('Viewer') }}</flux:select.option>
                        </flux:select>
                        <flux:button type="submit" variant="primary">{{ __('Invite') }}</flux:button>
                    </div>
                    <flux:error name="inviteEmail" />
                </form>
            @endcan
        </div>
    </flux:modal>

    @if ($this->openCard)
        <livewire:card-details :card="$this->openCard" :key="'card-'.$this->openCard->id.'-'.$version" />
    @endif
</div>
