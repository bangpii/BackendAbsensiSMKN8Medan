<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CmsHomeUpdated implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $message;

    public function __construct($message = 'home-refreshed')
    {
        $this->message = $message;
    }

    public function broadcastOn(): array
    {
        return [new Channel('cms-home')];
    }

    public function broadcastAs()
    {
        return 'home.updated';
    }
}
