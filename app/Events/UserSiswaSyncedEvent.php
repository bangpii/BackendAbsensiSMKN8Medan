<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class UserSiswaSyncedEvent implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $action;
    public array $data;

    public function __construct(string $action, array $data)
    {
        $this->action = $action;
        $this->data = $data;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('user-siswa'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'user.siswa.synced';
    }

    public function broadcastWith(): array
    {
        return [
            'action' => $this->action,
            'data' => $this->data,
        ];
    }
}
