<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AbsensiEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public $absensi;
    public $type;

    public function __construct($absensi, $type)
    {
        $this->absensi = [
            'id'                => $absensi->id,
            'waktu_id'          => $absensi->waktu_id,
            'user_id'           => $absensi->user_id,
            'siswa_id'          => $absensi->siswa_id,
            'tanggal'           => $absensi->tanggal,
            'jam_masuk'         => $absensi->jam_masuk,
            'jam_pulang'        => $absensi->jam_pulang,
            'status'            => $absensi->status,
            'keterangan'        => $absensi->keterangan,
            'scan_method'       => $absensi->media?->metadata['scan_method'] ?? 'camera',
            'bukti_url'         => $absensi->bukti_absensi_url,
            'bukti_url_pulang'  => $absensi->bukti_absensi_pulang_url,
            'tipe_absensi'      => $absensi->tipe_absensi,
        ];

        $this->type = $type; // masuk | pulang
    }

    public function broadcastOn(): Channel
    {
        return new Channel('absensi-channel');
    }

    public function broadcastAs(): string
    {
        return 'absensi.event';
    }
}
