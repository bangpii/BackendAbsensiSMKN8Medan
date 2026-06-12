<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AbsensiImageCompressing implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public $userId;
    public $progress;   // 0 - 100
    public $message;

    public function __construct(int $userId, int $progress, string $message = '')
    {
        $this->userId   = $userId;
        $this->progress = $progress;
        $this->message  = $message;
    }

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("absensi.compressing.{$this->userId}")
        ];
    }

    public function broadcastWith(): array
    {
        return [
            'progress' => $this->progress,
            'message'  => $this->message,
        ];
    }
}
