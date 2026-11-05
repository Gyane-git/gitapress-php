<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\CentralLogics\Helpers;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    public function login_page()
    {
        $landing_data = Helpers::get_landing_data();
        return view('auth.admin-login', compact('landing_data'));
    }

    public function login(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => Helpers::error_processor($validator)], 403);
        }

        if (Auth::guard()->attempt(['email' => $request->email, 'password' => $request->password])) {
            $user = Auth::guard('admin')->user();
            return redirect()->route('backend.dashboard');
        }

        return back()->with('error', 'Invalid credentials');
    }

    public function signin()
    {
        return redirect()->route('login');
    }

    public function reset_password(Request $request)
    {
        return redirect()->route('login');
    }

    public function showVerificationPage(Request $request)
    {
        return redirect()->route('frontend.index');
    }

}
