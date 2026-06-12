<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AuthUserEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public $user;
    public $type;

    public function __construct($user, $type)
    {
        $this->user = [
            'id'        => $user->id,
            'name'      => $user->name,
            'role'      => $user->role,
            'is_online' => (bool) $user->is_online,
            'last_seen' => optional($user->last_seen)->toDateTimeString(),
        ];

        $this->type = $type; // login | logout | online | offline
    }

    public function broadcastOn(): Channel
    {
        return new Channel('auth-channel');
    }

    public function broadcastAs(): string
    {
        return 'auth.event';
    }
}
