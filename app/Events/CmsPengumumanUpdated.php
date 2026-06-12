<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CmsPengumumanUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $action;
    public $pengumuman;

    public function __construct($action, $pengumuman)
    {
        $this->action = $action;
        $this->pengumuman = $pengumuman;
    }

    public function broadcastOn(): array
    {
        return [new Channel('cms-home')];
    }

    public function broadcastAs()
    {
        return 'pengumuman.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'type'   => 'pengumuman',
            'action' => $this->action,
            'data'   => $this->pengumuman
        ];
    }
}
