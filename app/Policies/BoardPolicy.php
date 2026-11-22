<?php

namespace App\Policies;

use App\Enums\Role;
use App\Models\Board;
use App\Models\User;

class BoardPolicy
{
    /**
     * Members see the board.
     */
    public function view(User $user, Board $board): bool
    {
        return $board->roleOf($user) !== null;
    }

    /**
     * Owners and editors change cards, columns and labels.
     */
    public function update(User $user, Board $board): bool
    {
        return $board->roleOf($user)?->canEdit() ?? false;
    }

    /**
     * Only the owner invites people, changes roles and removes members.
     */
    public function manageMembers(User $user, Board $board): bool
    {
        return $board->roleOf($user) === Role::Owner;
    }
}
