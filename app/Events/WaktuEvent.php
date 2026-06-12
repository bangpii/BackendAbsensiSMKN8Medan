<?php

namespace App\Events;

use App\Models\Waktu;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class WaktuEvent implements ShouldBroadcastNow
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public Waktu $waktu;
    public string $action;

    public function __construct(Waktu $waktu, string $action)
    {
        $this->waktu = $waktu;
        $this->action = $action;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('waktu-channel'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'waktu.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'action' => $this->action,
            'data' => $this->waktu->fresh(),
        ];
    }
}
