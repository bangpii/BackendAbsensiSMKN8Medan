<?php

namespace App\Events;

use App\Models\Libur;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LiburEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public $libur;
    public $action;

    public function __construct(Libur $libur, string $action)
    {
        $this->libur = [
            'id' => $libur->id,
            'tanggal' => $libur->tanggal,
            'tanggal_mulai' => $libur->tanggal_mulai,
            'tanggal_selesai' => $libur->tanggal_selesai,
            'nama' => $libur->nama,
            'keterangan' => $libur->keterangan,
            'tipe' => $libur->tipe,
            'is_active' => $libur->is_active,
            'created_at' => $libur->created_at,
            'updated_at' => $libur->updated_at,
        ];

        $this->action = $action;
    }

    public function broadcastOn(): array
    {
        return [
            new Channel('libur-channel'),
        ];
    }

    public function broadcastAs(): string
    {
        return 'libur.event';
    }
}
