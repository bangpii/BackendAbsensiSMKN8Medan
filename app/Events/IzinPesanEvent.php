<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class IzinPesanEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public $pesan;
    public $type;

    /**
     * CREATE EVENT
     */
    public function __construct($pesan, $type = 'message')
    {
        $this->pesan = [
            'id'          => $pesan->id,
            'izin_id'     => $pesan->izin_id,
            'sender_id'   => $pesan->sender_id,
            'sender_type' => $pesan->sender_type,
            'pesan'       => $pesan->pesan,
            'is_read'     => $pesan->is_read,
            'read_at'     => $pesan->read_at,
            'created_at'  => $pesan->created_at,
        ];

        $this->type = $type; // message | read
    }

    /**
     * CHANNEL (REVERB)
     */
    public function broadcastOn(): Channel
    {
        // 🔥 PER IZIN (BIAR TIDAK CAMPUR SEMUA CHAT)
        return new Channel('izin.' . $this->pesan['izin_id']);
    }

    /**
     * NAMA EVENT DI FRONTEND
     */
    public function broadcastAs(): string
    {
        return 'izin.pesan';
    }
}
