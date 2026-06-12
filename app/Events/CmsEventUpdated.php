<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CmsEventUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $action;
    public $event;

    public function __construct($action, $event)
    {
        $this->action = $action;
        $this->event = $event;
    }

    public function broadcastOn(): array
    {
        return [new Channel('cms-home')];
    }

    public function broadcastAs()
    {
        return 'event.updated';
    }

    public function broadcastWith(): array
    {
        return [
            'type'   => 'event',
            'action' => $this->action,
            'data'   => $this->event
        ];
    }
}
