<?php

namespace App\Events;

use App\Models\Board;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BoardChanged implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(public Board $board, public ?string $message = null) {}

    /**
     * Everyone looking at this board listens on its private channel.
     *
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('board.'.$this->board->id),
        ];
    }

    /**
     * The browsers only need to know that something changed: they fetch the board again.
     *
     * @return array<string, mixed>
     */
    public function broadcastWith(): array
    {
        return ['board' => $this->board->id, 'message' => $this->message];
    }
}
