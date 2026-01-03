<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Otp extends Model
{
    use HasFactory;

    protected $fillable = [
        'identifier',
        'otp',
        'type',
        'expires_at',
        'verified'
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'verified' => 'boolean'
    ];

    // Check if OTP is valid
    public function isValid()
    {
        return !$this->verified && $this->expires_at->isFuture();
    }

    // Mark as verified
    public function markAsVerified()
    {
        $this->verified = true;
        $this->save();
    }

    // Clean up expired OTPs
    public static function cleanup()
    {
        self::where('expires_at', '<', now())->delete();
    }
}