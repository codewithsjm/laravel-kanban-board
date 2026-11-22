<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\BoardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['name', 'color'])]
class Board extends Model
{
    /** @use HasFactory<BoardFactory> */
    use HasFactory;

    /**
     * The colours a board can have, as Tailwind classes. Written out in full, so Tailwind finds them.
     */
    public const COLORS = [
        'blue' => 'bg-blue-500',
        'emerald' => 'bg-emerald-500',
        'amber' => 'bg-amber-500',
        'rose' => 'bg-rose-500',
        'violet' => 'bg-violet-500',
    ];

    public function swatch(): string
    {
        return self::COLORS[$this->color] ?? self::COLORS['blue'];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withPivot('role')->withTimestamps();
    }

    /**
     * The user's role on this board, or null when they aren't a member.
     */
    public function roleOf(User $user): ?Role
    {
        $role = $this->members()->whereKey($user->id)->value('role');

        return $role ? Role::from($role) : null;
    }

    /** @return HasMany<Column, $this> */
    public function columns(): HasMany
    {
        return $this->hasMany(Column::class)->orderBy('position');
    }

    /** @return HasMany<Activity, $this> */
    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class)->latest()->latest('id');
    }

    /**
     * Write down what someone did on this board.
     */
    public function log(User $user, string $description, ?Card $card = null): Activity
    {
        return $this->activities()->create([
            'user_id' => $user->id,
            'card_id' => $card?->id,
            'description' => $description,
        ]);
    }

    /** @return HasMany<Label, $this> */
    public function labels(): HasMany
    {
        return $this->hasMany(Label::class)->orderBy('name');
    }

    /** @return HasManyThrough<Card, Column, $this> */
    public function cards(): HasManyThrough
    {
        return $this->hasManyThrough(Card::class, Column::class);
    }

    /**
     * A new board: its owner is the first member, and it starts with three columns.
     */
    public static function createFor(User $owner, string $name, string $color = 'blue'): self
    {
        $board = $owner->ownedBoards()->create(['name' => $name, 'color' => $color]);
        $board->members()->attach($owner, ['role' => Role::Owner]);

        foreach (['To do', 'Doing', 'Done'] as $position => $column) {
            $board->columns()->create(['name' => $column, 'position' => $position]);
        }

        return $board;
    }

    /**
     * Put a column at a new position, and number the others around it.
     */
    public function moveColumn(Column $column, int $position): void
    {
        $ids = $this->columns()->whereKeyNot($column->id)->pluck('id');
        $ids->splice($position, 0, [$column->id]);

        foreach ($ids as $index => $id) {
            $this->columns()->whereKey($id)->update(['position' => $index]);
        }
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->whereKey($user->id)->exists();
    }
}
