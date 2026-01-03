<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    protected $notificationService;
    
    public function __construct(NotificationService $notificationService)
    {
        $this->notificationService = $notificationService;
    }
    
    /**
     * Step 1: Check if user exists and send OTP
     * POST /api/auth/send-otp
     */
    public function sendOtp(Request $request)
    {
        // Validate input
        $validator = Validator::make($request->all(), [
            'identifier' => 'required|string' // email or phone
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }
        
        $identifier = $request->identifier;
        
        // Check if identifier is email or phone
        $isEmail = filter_var($identifier, FILTER_VALIDATE_EMAIL);
        
        if ($isEmail) {
            // Validate email format
            $validator = Validator::make(['email' => $identifier], [
                'email' => 'email'
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid email format'
                ], 422);
            }
        } else {
            // Validate phone format (basic validation)
            $validator = Validator::make(['phone' => $identifier], [
                'phone' => 'regex:/^[0-9]{10,15}$/'
            ]);
            
            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid phone number format. Use 10-15 digits.'
                ], 422);
            }
        }
        
        // Check if user exists
        $user = User::where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();
        
        // Determine if this is login or signup
        $type = $user ? 'login' : 'signup';
        
        // Generate and send OTP
        $otp = $this->notificationService->generateOtp($identifier, $type);
        
        return response()->json([
            'success' => true,
            'message' => 'OTP sent successfully',
            'user_exists' => $user ? true : false,
            'type' => $type, // 'login' or 'signup'
            'identifier' => $identifier,
            'otp' => $otp, // In production, remove this line!
            'debug_note' => 'In production, OTP would be sent via email/SMS'
        ]);
    }
    
    /**
     * Step 2: Verify OTP for login
     * POST /api/auth/login
     */
    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'identifier' => 'required|string',
            'otp' => 'required|string|size:6'
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }
        
        $identifier = $request->identifier;
        $otp = $request->otp;
        
        // Check if user exists
        $user = User::where('email', $identifier)
            ->orWhere('phone', $identifier)
            ->first();
        
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'User not found. Please sign up first.'
            ], 404);
        }
        
        // Verify OTP
        if (!$this->notificationService->verifyOtp($identifier, $otp)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired OTP'
            ], 400);
        }
        
        // Update verification status
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $user->email_verified_at = now();
        } else {
            $user->phone_verified_at = now();
        }
        $user->save();
        
        // Create token
        $token = $user->createToken('auth_token')->plainTextToken;
        
        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'email_verified_at' => $user->email_verified_at,
                'phone_verified_at' => $user->phone_verified_at
            ]
        ]);
    }
    
    /**
     * Step 3: Signup with OTP verification
     * POST /api/auth/signup
     */
    public function signup(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'nullable|email|unique:users,email',
            'phone' => 'nullable|string|unique:users,phone|regex:/^[0-9]{10,15}$/',
            'identifier' => 'required|string', // The email/phone used for OTP
            'otp' => 'required|string|size:6'
        ], [
            'email.unique' => 'This email is already registered',
            'phone.unique' => 'This phone number is already registered',
            'phone.regex' => 'Phone number must be 10-15 digits'
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }
        
        $identifier = $request->identifier;
        $otp = $request->otp;
        
        // Verify OTP first
        if (!$this->notificationService->verifyOtp($identifier, $otp)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired OTP'
            ], 400);
        }
        
        // Check if identifier matches provided email/phone
        $providedEmail = $request->email;
        $providedPhone = $request->phone;
        
        if ($providedEmail && $providedEmail !== $identifier) {
            return response()->json([
                'success' => false,
                'message' => 'Email must match the OTP recipient'
            ], 400);
        }
        
        if ($providedPhone && $providedPhone !== $identifier) {
            return response()->json([
                'success' => false,
                'message' => 'Phone must match the OTP recipient'
            ], 400);
        }
        
        // At least one contact method is required
        if (!$providedEmail && !$providedPhone) {
            return response()->json([
                'success' => false,
                'message' => 'Either email or phone is required'
            ], 422);
        }
        
        // Create user
        $userData = [
            'name' => $request->name,
            'email' => $providedEmail,
            'phone' => $providedPhone
        ];
        
        // Mark as verified based on identifier type
        if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
            $userData['email_verified_at'] = now();
        } else {
            $userData['phone_verified_at'] = now();
        }
        
        $user = User::create($userData);
        
        // Create token
        $token = $user->createToken('auth_token')->plainTextToken;
        
        return response()->json([
            'success' => true,
            'message' => 'Signup successful',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'email_verified_at' => $user->email_verified_at,
                'phone_verified_at' => $user->phone_verified_at
            ]
        ], 201);
    }
    
    /**
     * Check user existence
     * POST /api/auth/check-user
     */
    public function checkUser(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'identifier' => 'required|string'
        ]);
        
        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error'
            ], 422);
        }
        
        $user = User::where('email', $request->identifier)
            ->orWhere('phone', $request->identifier)
            ->first();
        
        return response()->json([
            'success' => true,
            'user_exists' => $user ? true : false,
            'message' => $user ? 'User exists' : 'User not found'
        ]);
    }
    
    /**
     * Logout
     * POST /api/auth/logout
     */
    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        
        return response()->json([
            'success' => true,
            'message' => 'Logged out successfully'
        ]);
    }
    
    /**
     * Get current user
     * GET /api/auth/me
     */
    public function me(Request $request)
    {
        return response()->json([
            'success' => true,
            'user' => $request->user()
        ]);
    }
}