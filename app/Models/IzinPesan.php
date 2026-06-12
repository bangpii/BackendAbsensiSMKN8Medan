<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class IzinPesan extends Model
{
    protected $fillable = [
        'izin_id',
        'sender_id',
        'sender_type',
        'pesan',
        'is_read',
        'read_at',
    ];

    protected $casts = [
        'is_read' => 'boolean',
        'read_at' => 'datetime',
    ];

    // 🔥 RELASI KE IZIN
    public function izin()
    {
        return $this->belongsTo(Izin::class);
    }

    // 🔥 RELASI KE USER (PENTING)
    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    // 🔥 HELPER
    public function markAsRead()
    {
        $this->update([
            'is_read' => true,
            'read_at' => now(),
        ]);
    }
}
