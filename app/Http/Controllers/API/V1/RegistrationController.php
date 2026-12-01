<?php

namespace App\Http\Controllers\API\V1;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use App\Services\SMSService;

class RegistrationController extends Controller
{
    public function register(Request $request, SMSService $smsService)
    {
        $validator = Validator::make($request->all(), [
            'first_name' => 'required|string',
            'last_name' => 'required|string',
            'password' => 'required|string',
            'phone' => 'required|string|max:50',
            'email' => 'nullable|email|max:255'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $user = User::where('phone', $request->phone)->first();

        $emailValidator = Validator::make($request->all(), [
            'email' => [
                'nullable',
                'email',
                Rule::unique('users', 'email')->ignore($user?->id ?? 0),
            ],
        ]);

        if ($emailValidator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($emailValidator)], 403);
        }

        if (isset($user)) {
            if ($user->is_phone_verified === 1) {
                return response()->json([
                    'success' => true,
                    'message' => 'This number exists and is already verified.'
                ], 200);
            } else {
                $user = $user;
            }
        } else {
            // Create new user
            $user = new User();
        }

        $firstname = $request->first_name;
        $lastname = $request->last_name;
        $customer_name = $firstname . ' ' . $lastname;
        $user->full_name = $customer_name;
        $user->email = $request->email;
        $user->phone = $request->phone;
        $user->password = Hash::make($request->password);
        $user->login_medium = 'manual';
        $user->save();

        $code = rand(100000, 999999);
        $message = "Your registration OTP for Gita App is: " . $code . "\nRadhe Radhe!";

        DB::table('phone_verifications')->updateOrInsert(
            ['phone' => $request['phone']],
            [
                'token' => $code,
                'otp_hit_count' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        try {
            $smsResult = $smsService->send($request->phone, $message);    
            if ($smsResult['success']) {
                return response()->json(['success' => true, 'message' => 'Code sent successfully.', 'code' => $code, 'phone' => $request->phone], 200);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to send SMS.',
                    'error' => $smsResult['message']
                ], 500);
            }
        } catch (\Exception $e) {
            Log::error('Exception occurred while sending sms', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to send SMS.',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    public function VerifyAccount(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'number' => 'required',
            'user_verification_code' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $landing_data = Helpers::get_landing_data();
        $user = User::where('phone', $request->number)->first();

        if (isset($user)) {
            if ($user->is_phone_verified === 1) {
                return response()->json([
                    'success' => true,
                    'message' => 'Phone Number already verified.'
                ], 200);
            }
        } else {
            return response()->json([
                'success' => false,
                'message' => 'User not found.'
            ], 404);
        }

        $data = DB::table('phone_verifications')->where([
            'phone' => $request->number,
            'token' => $request->user_verification_code,
        ])->first();

        if (!$data) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid or expired verification code. Please try resending the code.'
            ], 400);
        }

        DB::table('phone_verifications')->where([
            'phone' => $request->number,
            'token' => $request->user_verification_code,
        ])->delete();

        $user->is_phone_verified = 1;
        $user->phone_verified_at = now();
        $user->save();

        return response()->json([
            'success' => true,
            'message' => 'Thank you for verifying your number.'
        ], 200);
    }

    public function ResendCode(Request $request, SMSService $smsService)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        $user = User::where('phone', $request->phone)->first();

        if (isset($user)) {
            if ($user->is_phone_verified === 1) {
                return response()->json([
                    'success' => true,
                    'message' => 'Phone Number already verified.'
                ], 200);
            }
        }

        $landing_data = Helpers::get_landing_data();
        $code = rand(100000, 999999);
        $message = "Your registration OTP for Gita App is: " . $code . "\nRadhe Radhe!";

        DB::table('phone_verifications')->updateOrInsert(
            ['phone' => $request['phone']],
            [
                'token' => $code,
                'otp_hit_count' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        try {
            $smsResult = $smsService->send($request->phone, $message);    
            if ($smsResult['success']) {
                return response()->json(['success' => true, 'message' => 'Code sent successfully.', 'code' => $code, 'phone' => $request->phone], 200);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to send SMS.',
                    'error' => $smsResult['message']
                ], 500);
            }
        } catch (\Exception $e) {
            Log::error('Exception occurred while sending sms', ['error' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to send SMS.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
