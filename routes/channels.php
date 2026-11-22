<?php

use App\Models\Board;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

// The same rule as the page: whoever may view the board may listen to it. Returning who they are (instead of true)
// also lets them join the board's presence channel, so everyone sees who else is here.
Broadcast::channel('board.{board}', function (User $user, Board $board) {
    if ($user->cannot('view', $board)) {
        return false;
    }

    return ['id' => $user->id, 'name' => $user->name, 'initials' => $user->initials()];
});
