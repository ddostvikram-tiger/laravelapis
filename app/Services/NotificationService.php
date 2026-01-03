<?php

namespace App\Services;

use App\Models\Otp;
use Illuminate\Support\Facades\Log;

class NotificationService
{
    // Generate and store OTP
    public function generateOtp($identifier, $type = 'login')
    {
        // Clean old OTPs
        Otp::where('identifier', $identifier)->delete();
        
        // Generate 6-digit OTP
        $otp = str_pad(rand(0, 999999), 6, '0', STR_PAD_LEFT);
        
        // Save OTP
        Otp::create([
            'identifier' => $identifier,
            'otp' => $otp,
            'type' => $type,
            'expires_at' => now()->addMinutes(10),
            'verified' => false
        ]);
        
        // In real app, send via email/SMS
        // For demo, we'll log it
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            Log::info("Email OTP for {$identifier}: {$otp}");
        } else {
            Log::info("SMS OTP for {$identifier}: {$otp}");
        }
        
        return $otp;
    }
    
    // Verify OTP
    public function verifyOtp($identifier, $otp)
    {
        $otpRecord = Otp::where('identifier', $identifier)
            ->where('otp', $otp)
            ->where('verified', false)
            ->first();
            
        if (!$otpRecord) {
            return false;
        }
        
        if ($otpRecord->expires_at->isPast()) {
            return false;
        }
        
        // Mark as verified
        $otpRecord->update(['verified' => true]);
        
        return true;
    }
}