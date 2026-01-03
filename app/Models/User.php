<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'otp',
        'otp_expires_at',
        'email_verified_at',
        'phone_verified_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'otp',
        'otp_expires_at',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'otp_expires_at' => 'datetime',
    ];

    // Find user by email or phone
    public static function findByEmailOrPhone($identifier)
    {
        return self::where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();
    }

    // Check if OTP is valid
    public function isOtpValid($otp)
    {
        return $this->otp === $otp && 
               $this->otp_expires_at && 
               $this->otp_expires_at->isFuture();
    }

    // Generate and store OTP
    public function generateOtp($minutes = 10)
    {
        $this->otp = rand(100000, 999999);
        $this->otp_expires_at = now()->addMinutes($minutes);
        $this->save();
        
        return $this->otp;
    }

    // Clear OTP after verification
    public function clearOtp()
    {
        $this->otp = null;
        $this->otp_expires_at = null;
        $this->save();
    }
}