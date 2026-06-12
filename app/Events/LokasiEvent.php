<?php

namespace App\Events;

use App\Models\Lokasi;
use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class LokasiEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public $lokasi;
    public $type;

    public function __construct(
        Lokasi $lokasi,
        string $type = 'updated'
    ) {
        $this->lokasi = [
            'id'          => $lokasi->id,
            'nama_lokasi' => $lokasi->nama_lokasi,
            'lat_min'     => $lokasi->lat_min,
            'lat_max'     => $lokasi->lat_max,
            'lng_min'     => $lokasi->lng_min,
            'lng_max'     => $lokasi->lng_max,
            'is_active'   => $lokasi->is_active,
            'updated_at'  => $lokasi->updated_at,
        ];

        $this->type = $type;
    }

    public function broadcastOn(): Channel
    {
        return new Channel('lokasi-channel');
    }

    public function broadcastAs(): string
    {
        return 'lokasi.event';
    }
}
