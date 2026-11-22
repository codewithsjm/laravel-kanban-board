<?php

use App\Models\Board;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (string) $user->id === (string) $id;
});

// The same rule as the page: whoever may view the board may listen to it.
Broadcast::channel('board.{board}', function (User $user, Board $board) {
    return $user->can('view', $board);
});
