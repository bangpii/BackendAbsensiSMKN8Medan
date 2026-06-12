<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class ResetPasswordEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public $user;
    public $type;

    public function __construct($user, $type)
    {
        $this->user = [
            'id'   => $user->id,
            'name' => $user->name,
        ];

        // 🔥 TYPE: otp_sent | verified | success | failed
        $this->type = $type;
    }

    public function broadcastOn(): Channel
    {
        return new Channel('reset-password-channel');
    }

    public function broadcastAs(): string
    {
        return 'reset.password';
    }
}
