<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class BarcodeGeneratedEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public $barcode;

    public function __construct($barcode)
    {
        $this->barcode = [
            'id'            => $barcode->id,
            'siswa_id'      => $barcode->siswa_id,
            'barcode_value' => $barcode->barcode_value,
            'qr_image_url'  => $barcode->qr_image_url,
            'generated_at'  => $barcode->generated_at,
        ];
    }

    public function broadcastOn(): Channel
    {
        return new Channel('barcode-channel');
    }

    public function broadcastAs(): string
    {
        return 'barcode.generated';
    }
}
