<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class OtpCode extends Model
{
    protected $fillable = [
        'user_id',
        'login',
        'otp',
        'expired_at',
        'is_used',
    ];

    protected $casts = [
        'expired_at' => 'datetime',
        'is_used' => 'boolean',
    ];

    /**
     * 🔥 RELASI KE USER
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 🔥 CEK OTP EXPIRED
     */
    public function isExpired()
    {
        return $this->expired_at < now();
    }

    /**
     * 🔥 CEK OTP VALID
     */
    public function isValid()
    {
        return !$this->is_used && !$this->isExpired();
    }
}
