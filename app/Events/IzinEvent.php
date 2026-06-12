<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class IzinEvent implements ShouldBroadcast
{
    use Dispatchable, SerializesModels;

    public $izin;
    public $type;

    public function __construct($izin, $type = 'created')
    {
        $this->izin = [
            'id'              => $izin->id,
            'user_id'         => $izin->user_id,
            'siswa_id'        => $izin->siswa_id,
            'nama_lengkap'    => $izin->nama_lengkap,
            'nisn'            => $izin->nisn,
            'kelas'           => $izin->kelas,
            'jurusan'         => $izin->jurusan,
            'tanggal_izin'    => $izin->tanggal_izin,
            'jenis_izin'      => $izin->jenis_izin,
            'keterangan'      => $izin->keterangan,
            'status'          => $izin->status,
            'disetujui_oleh'  => $izin->disetujui_oleh,
            'disetujui_pada'  => $izin->disetujui_pada,
        ];

        $this->type = $type; // created | approved | rejected | message
    }

    public function broadcastOn(): Channel
    {
        return new Channel('izin-channel');
    }

    public function broadcastAs(): string
    {
        return 'izin.event';
    }
}
