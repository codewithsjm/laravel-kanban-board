<?php

namespace App\Models;

use Database\Factories\CardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

#[Fillable(['title', 'description', 'due_on', 'position'])]
class Card extends Model
{
    /** @use HasFactory<CardFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'due_on' => 'date',
        ];
    }

    public function isOverdue(): bool
    {
        return $this->due_on !== null && $this->due_on->isBefore(today());
    }

    /** @return BelongsTo<Column, $this> */
    public function column(): BelongsTo
    {
        return $this->belongsTo(Column::class);
    }

    /** @return BelongsToMany<Label, $this> */
    public function labels(): BelongsToMany
    {
        return $this->belongsToMany(Label::class)->orderBy('name');
    }

    /**
     * The members working on this card.
     *
     * @return BelongsToMany<User, $this>
     */
    public function assignees(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->orderBy('name');
    }

    /** @return HasMany<ChecklistItem, $this> */
    public function checklistItems(): HasMany
    {
        return $this->hasMany(ChecklistItem::class)->orderBy('position');
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class)->latest();
    }

    /**
     * Put this card in a column (the same one or another), at a position counted from 0.
     */
    public function moveTo(Column $column, int $position): void
    {
        DB::transaction(function () use ($column, $position) {
            $from = $this->column;
            $this->column()->associate($column)->save();

            // The cards already there, with this one slotted in at its new position.
            $ids = $column->cards()->whereKeyNot($this->id)->pluck('id');
            $ids->splice($position, 0, [$this->id]);
            $column->renumber($ids);

            // The column it left closes the gap.
            if ($from->isNot($column)) {
                $from->renumber($from->cards()->pluck('id'));
            }
        });
    }
}
